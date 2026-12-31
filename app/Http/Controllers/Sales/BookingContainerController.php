<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class BookingContainerController extends Controller
{
    private const TABEL = 'booking_container';

    /** [min, max] ctn per 1 unit */
    public const BATAS = [
        '20FT'  => [1500, 1900],
        '40FT'  => [3000, 4000],
        '10TON' => [1500, 1600],
        '15TON' => [2500, 2600],
    ];
    public const JENIS   = ['Chiller', 'Frozen', 'Dry'];
    public const LOADING = ['KACS', 'JK', 'CCIE', 'SENTUL', 'P5', 'FIFATEX'];

    /** Tabel dibuat otomatis saat halaman pertama kali dibuka */
    public function __construct()
    {
        if (Schema::hasTable(self::TABEL)) return;

        Schema::create(self::TABEL, function (Blueprint $t) {
            $t->id();
            $t->string('no_book', 30)->unique();
            $t->text('nama_cust');
            $t->string('jenis_container', 30);
            $t->unsignedInteger('kuantiti');
            $t->unsignedSmallInteger('jumlah_unit')->default(1);
            $t->string('kapasitas', 10);
            $t->unsignedSmallInteger('jumlah_bongkaran')->default(1);
            $t->date('tgl_stuffing');
            $t->string('via_stuffing', 30)->nullable();
            $t->date('etd')->nullable();
            $t->date('eta')->nullable();
            $t->string('kapal', 100)->nullable();
            $t->string('ekspedisi', 100)->nullable();
            $t->string('suhu', 30)->nullable();
            $t->text('loading')->nullable();
            $t->text('note')->nullable();
            $t->string('dist_channel', 50)->nullable()->index();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->unsignedBigInteger('acc_by')->nullable();
            $t->timestamp('acc_at')->nullable();
            $t->timestamps();
        });
    }

    /** Tambahkan info batas ke 1 baris */
    private function hias(object $r): object
    {
        [$min, $max] = self::BATAS[$r->kapasitas];
        $r->min     = $min * $r->jumlah_unit;
        $r->max     = $max * $r->jumlah_unit;
        $r->luar    = $r->kuantiti < $r->min || $r->kuantiti > $r->max;
        $r->loading = json_decode($r->loading ?? '[]', true) ?: [];
        return $r;
    }

    private function cari(int $id): object
    {
        $r = $this->query()->where('id', $id)->first();
        abort_if(!$r, 404);
        return $r;
    }

    private function role(): string
    {
        return strtolower(trim((string) auth()->user()->role));
    }

    private function channel(): string
    {
        $u = auth()->user();
        return trim((string) $u->dist_channel) ?: (string) $u->username;
    }

    /** Sales hanya boleh lihat/ubah data channel miliknya */
    private function query()
    {
        return DB::table(self::TABEL)
            ->when($this->role() === 'sales', fn($q) => $q->where('dist_channel', $this->channel()));
    }

    /** Urutan per user: PUR21-DS/13, PUR21-PT/13, dst. */
    private function noBookBerikutnya(): string
    {
        $user = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) auth()->user()->username));
        $awalan = 'PUR21-' . substr($user, 0, 18) . '/';

        $max = DB::table(self::TABEL)->where('user_id', auth()->id())->pluck('no_book')
            ->map(fn($n) => preg_match('#/(\d+)$#', $n, $m) ? (int) $m[1] : 0)
            ->max();

        return $awalan . (max(12, (int) $max) + 1);
    }

    public function index(Request $request)
    {
        $s = trim((string) $request->input('q'));

        $list = $this->query()
            ->when($s !== '', fn($q) => $q->where(function ($w) use ($s) {
                foreach (['no_book', 'nama_cust', 'kapal', 'ekspedisi'] as $c) {
                    $w->orWhere($c, 'like', "%{$s}%");
                }
            }))
            ->orderByDesc('tgl_stuffing')->orderByDesc('id')
            ->simplePaginate(20)->withQueryString();
        $list->getCollection()->transform(fn($r) => $this->hias($r));

        // ringkasan dari semua data yang boleh dilihat user (bukan hanya halaman ini)
        $semua = $this->query()->get()->map(fn($r) => $this->hias($r));
        $awal  = now()->toDateString();
        $akhir = now()->addDays(7)->toDateString();

        return view('sales.booking_container', [
            'ringkas' => [
                'total'   => $semua->count(),
                'ctn'     => $semua->sum('kuantiti'),
                'tunggu'  => $semua->filter(fn($r) => $r->luar && !$r->acc_at)->count(),
                'minggu'  => $semua->whereBetween('tgl_stuffing', [$awal, $akhir])->count(),
            ],
            'list'    => $list,
            'bisaAcc' => $this->role() === 'manager',
            'noBerikut' => $this->noBookBerikutnya(),
        ]);
    }

    private function validated(Request $request, ?int $id = null): array
    {
        $data = $request->validate([
            'no_book'          => ['required', 'max:30', Rule::unique(self::TABEL)->ignore($id)],
            'nama_cust'        => 'required|string',
            'jenis_container'  => ['required', Rule::in(self::JENIS)],
            'kuantiti'         => 'required|integer|min:1',
            'jumlah_unit'      => 'required|integer|min:1|max:100',
            'kapasitas'        => ['required', Rule::in(array_keys(self::BATAS))],
            'jumlah_bongkaran' => 'required|integer|min:1|max:100',
            'tgl_stuffing'     => 'required|date',
            'via_stuffing'     => 'nullable|max:30',
            'etd'              => 'nullable|date|after_or_equal:tgl_stuffing',
            'eta'              => ['nullable', 'date', $request->filled('etd') ? 'after_or_equal:etd' : 'after_or_equal:tgl_stuffing'],
            'kapal'            => 'nullable|max:100',
            'ekspedisi'        => 'nullable|max:100',
            'suhu'             => 'nullable|max:30',
            'loading'          => 'nullable|array',
            'loading.*'        => [Rule::in(self::LOADING)],
            'note'             => 'nullable|string',
        ]);
        $data['loading'] = json_encode($data['loading'] ?? []);

        return $data;
    }

    private function pesan(int $id): string
    {
        $b = $this->hias(DB::table(self::TABEL)->find($id));
        if (!$b->luar || $b->acc_at) return "Booking {$b->no_book} tersimpan.";

        return "Booking {$b->no_book} tersimpan, menunggu ACC: {$b->kuantiti} ctn di luar batas {$b->min}-{$b->max}.";
    }

    public function store(Request $request)
    {
        // nomor otomatis tidak diubah user -> hitung ulang, agar tidak bentrok dengan user lain
        if ($request->filled('no_auto') && $request->input('no_book') === $request->input('no_auto')) {
            $request->merge(['no_book' => $this->noBookBerikutnya()]);
        }

        $id = DB::table(self::TABEL)->insertGetId($this->validated($request) + [
            'user_id'      => auth()->id(),
            'dist_channel' => $this->channel(),
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        return back()->with('ok', $this->pesan($id));
    }

    public function update(Request $request, int $id)
    {
        $lama = $this->cari($id);
        $data = $this->validated($request, $id);

        // muatan berubah -> ACC lama batal
        if ($lama->kuantiti != $data['kuantiti'] || $lama->jumlah_unit != $data['jumlah_unit']
            || $lama->kapasitas !== $data['kapasitas']) {
            $data['acc_by'] = null;
            $data['acc_at'] = null;
        }

        DB::table(self::TABEL)->where('id', $id)->update($data + ['updated_at' => now()]);

        return back()->with('ok', $this->pesan($id));
    }

    public function destroy(int $id)
    {
        $this->cari($id);
        DB::table(self::TABEL)->where('id', $id)->delete();
        return back()->with('ok', 'Booking dihapus.');
    }

    public function acc(int $id)
    {
        abort_unless($this->role() === 'manager', 403);

        $b = $this->cari($id);
        DB::table(self::TABEL)->where('id', $id)->update(['acc_by' => auth()->id(), 'acc_at' => now()]);

        return back()->with('ok', "Booking {$b->no_book} di-ACC.");
    }
}