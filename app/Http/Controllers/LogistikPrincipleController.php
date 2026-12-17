<?php

namespace App\Http\Controllers;

use App\Imports\LogistikPrincipleImport;
use App\Models\LogistikPrinciple;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class LogistikPrincipleController extends Controller
{
    private const KOLOM_CARI = [
        'user', 'no_dn', 'no_pr', 'no_shipment', 'no_po_sap', 'area',
        'nama_customer', 'ekspedisi_fix', 'no_mobil', 'lokasi_loading', 'keterangan',
    ];
    // daftar kolom yang boleh difilter (whitelist, biar aman dari SQL injection)
private const FILTERABLE = [
    'tanggal_kirim', 'no_dn', 'no_pr', 'no_shipment', 'no_po_sap', 'area',
    'nama_customer', 'jenis_armada', 'kapasitas_kendaraan', 'karakteristik_kendaraan',
    'ekspedisi_fix', 'kontrak_oncall', 'biaya_sewa', 'no_mobil', 'lokasi_loading',
    // 'user',  // aktifkan kalau 'user' adalah kolom asli di tabel
];

// ===== HALAMAN INPUT (edit inline) =====
private const EDITABLE = [
    'tanggal_kirim', 'no_dn', 'no_pr', 'no_shipment', 'no_po_sap', 'area',
    'nama_customer', 'jenis_armada', 'kapasitas_kendaraan', 'karakteristik_kendaraan',
    'ekspedisi_fix', 'kontrak_oncall', 'biaya_sewa', 'no_mobil', 'lokasi_loading', 'keterangan',
];

// kolom yang punya dropdown cari
private const OPSI = [
    'area', 'nama_customer', 'jenis_armada', 'kapasitas_kendaraan',
    'karakteristik_kendaraan', 'ekspedisi_fix', 'kontrak_oncall', 'lokasi_loading',
];
public function inputIndex()
{
    return view('principle.input', [
        'areas'          => $this->daftar('area'),
        'ekspedisis'     => $this->daftar('ekspedisi_fix'),
        'lokasiLoadings' => $this->daftar('lokasi_loading'),
    ]);
}

public function inputAjax(Request $request)
{
    $q = LogistikPrinciple::query();
    $this->filter($q, $request);

    $total = (clone $q)->count();

    $cari = trim((string) $request->input('search.value'));
    if ($cari !== '') {
        $q->where(function ($x) use ($cari) {
            foreach (self::KOLOM_CARI as $c) {
                $x->orWhere($c, 'like', "%{$cari}%");
            }
        });
    }
    $filtered = $cari !== '' ? (clone $q)->count() : $total;

    $start  = max(0, (int) $request->input('start', 0));
    $length = (int) $request->input('length', 50);
    $length = $length > 0 ? min($length, 200) : 50;

    $rows = $q->orderByDesc('tanggal_kirim')->orderByDesc('id')
        ->skip($start)->take($length)->get();

    $data = $rows->map(function ($r) {
        $d = ['id' => $r->id];
        foreach (self::EDITABLE as $c) {
            $d[$c] = $c === 'tanggal_kirim'
                ? $r->tanggal_kirim?->format('Y-m-d')
                : ($c === 'biaya_sewa' ? (int) $r->biaya_sewa : $r->{$c});
        }
        return $d;
    });

    return response()->json([
        'draw'            => (int) $request->input('draw', 1),
        'recordsTotal'    => $total,
        'recordsFiltered' => $filtered,
        'data'            => $data,
    ]);
}

/** sumber dropdown cari: nilai unik dari tabel Principle sendiri */
public function inputOptions(Request $request)
{
    $col = $request->query('column');
    abort_unless(in_array($col, self::OPSI, true), 422);

    $q = trim((string) $request->query('q', ''));

    $vals = DB::table('logistik_principle')
        ->whereNotNull($col)->where($col, '!=', '')
        ->when($q !== '', fn($x) => $x->where($col, 'like', "%{$q}%"))
        ->distinct()->orderBy($col)->limit(50)
        ->pluck($col);

    return response()->json(
        $vals->map(fn($v) => ['id' => $v, 'text' => $v])->values()
    );
}

/** simpan: hanya kolom yang berubah per baris */
public function inputSave(Request $request)
{
    $rows   = (array) $request->input('rows', []);
    $saved  = [];
    $errors = [];

    foreach ($rows as $id => $fields) {
        $row = LogistikPrinciple::find($id);
        if (!$row) {
            $errors[$id][] = 'Data tidak ditemukan (mungkin sudah dihapus).';
            continue;
        }

        $fields = array_intersect_key((array) $fields, array_flip(self::EDITABLE));
        if (!$fields) continue;

        $rules = array_intersect_key($this->aturan(), $fields);
        if (isset($rules['no_dn'])) {
            $rules['no_dn'] = ['required', 'string', 'max:30',
                Rule::unique('logistik_principle', 'no_dn')->ignore($id)];
        }

        $v = Validator::make($fields, $rules, [
            'no_dn.unique' => 'No DN sudah dipakai data lain.',
        ]);
        if ($v->fails()) {
            $errors[$id] = $v->errors()->all();
            continue;
        }

        if (array_key_exists('biaya_sewa', $fields)) {
            $fields['biaya_sewa'] = (float) preg_replace('/[^0-9]/', '', (string) $fields['biaya_sewa']);
        }

        try {
            $row->update($fields);
            $saved[] = (int) $id;
        } catch (\Throwable $e) {
            report($e);
            $errors[$id][] = 'Gagal menyimpan ke database.';
        }
    }

    $this->forgetCache();

    return response()->json(['saved' => $saved, 'errors' => $errors]);
}

public function inputDelete(Request $request)
{
    $ids = array_values(array_unique(array_filter(
        array_map('intval', (array) $request->input('ids', [])),
        fn($v) => $v > 0
    )));

    if (!$ids) return response()->json(['message' => 'Tidak ada data yang dipilih.'], 422);
    if (count($ids) > 200) return response()->json(['message' => 'Maksimal 200 data sekali hapus.'], 422);

    $n = LogistikPrinciple::whereIn('id', $ids)->delete();
    $this->forgetCache();

    return response()->json(['deleted' => $n]);
}

// helper: panggil di method ajax() sebelum count/paginate
private function applyColumnFilters($query, Request $request)
{
    foreach ((array) $request->input('col_filters', []) as $col => $vals) {
        if (!in_array($col, self::FILTERABLE, true) || !is_array($vals) || !count($vals)) {
            continue;
        }

        $query->where(function ($q) use ($col, $vals) {
            $real = array_values(array_filter($vals, fn($v) => $v !== '__EMPTY__'));
            if ($real) {
                $q->whereIn($col, $real);
            }
            if (in_array('__EMPTY__', $vals, true)) {
                $q->orWhereNull($col)->orWhere($col, '');
            }
        });
    }
    return $query;
}

public function filterValues(Request $request)
{
    $col = $request->query('column');
    abort_unless(in_array($col, self::FILTERABLE, true), 422);

    $q = trim((string) $request->query('q', ''));

    $vals = DB::table('logistik_principle')
        ->when($q !== '', fn($x) => $x->where($col, 'like', "%{$q}%"))
        ->select($col)->distinct()->orderBy($col)->limit(500)
        ->pluck($col)
        ->map(fn($v) => $v === null ? '' : (string) $v)
        ->unique()->values();

    return response()->json($vals);
}
    public function index()
    {
        $areas = $this->daftar('area');
        $ekspedisis = $this->daftar('ekspedisi_fix');

        return view('principle.index', compact('areas', 'ekspedisis'));
    }

    private function daftar(string $kolom)
    {
        return Cache::remember("principle_list_{$kolom}", 3600, fn() =>
            DB::table('logistik_principle')
                ->whereNotNull($kolom)->where($kolom, '!=', '')
                ->distinct()->orderBy($kolom)->pluck($kolom));
    }

    private function forgetCache(): void
    {
        Cache::forget('principle_list_area');
        Cache::forget('principle_list_ekspedisi_fix');
        Cache::forget('principle_list_lokasi_loading');
    }
private function filter($q, Request $r)
{
    foreach (['area', 'ekspedisi_fix', 'lokasi_loading'] as $col) {
        $vals = array_filter((array) $r->input($col), fn($v) => $v !== null && $v !== '');
        if ($vals) $q->whereIn($col, $vals);
    }
    if ($r->filled('date_from')) $q->where('tanggal_kirim', '>=', $r->date_from . ' 00:00:00');
    if ($r->filled('date_to'))   $q->where('tanggal_kirim', '<=', $r->date_to . ' 23:59:59');
    return $q;
}

    // ===== DataTables server-side =====
    public function ajax(Request $request)
{
    $q = LogistikPrinciple::query();

    $this->filter($q, $request);
    $this->applyColumnFilters($q, $request);   // filter pop-up header

    // total: cache 60 detik per kombinasi filter, jadi paging/sorting tidak hitung ulang
    $sig   = md5(json_encode($request->only(['area','ekspedisi_fix','date_from','date_to','col_filters'])));
    $total = Cache::remember("principle_total_{$sig}", 60, fn() => (clone $q)->count());

    $cari = trim((string) $request->input('search.value'));
    if ($cari !== '') {
        $q->where(function ($x) use ($cari) {
            foreach (self::KOLOM_CARI as $c) {
                $x->orWhere($c, 'like', "%{$cari}%");
            }
        });
        $filtered = (clone $q)->count();
    } else {
        $filtered = $total;   // tanpa search, tidak perlu count kedua
    }

    $map = [
        0 => 'tanggal_kirim', 1 => 'user', 2 => 'no_dn', 3 => 'no_pr', 4 => 'no_shipment',
        5 => 'no_po_sap', 6 => 'area', 7 => 'nama_customer', 8 => 'jenis_armada',
        9 => 'kapasitas_kendaraan', 10 => 'karakteristik_kendaraan', 11 => 'ekspedisi_fix',
        12 => 'kontrak_oncall', 13 => 'biaya_sewa', 14 => 'no_mobil', 15 => 'lokasi_loading',
    ];
    $kolom = $map[(int) $request->input('order.0.column', 0)] ?? 'tanggal_kirim';
    $arah  = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
    $q->orderBy($kolom, $arah)->orderByDesc('id');

    $start  = max(0, (int) $request->input('start', 0));
    $length = (int) $request->input('length', 25);
    $length = $length > 0 ? min($length, 200) : 200;

    $rows = $q->with('user:id,name')->skip($start)->take($length)->get();

    $data = $rows->map(fn($r) => [
        'tanggal_kirim'           => $r->tanggal_kirim?->format('d-m-Y') ?? '-',
        'user'                    => $r->user?->name ?? $r->getRawOriginal('user') ?? '-',
        'no_dn'                   => $r->no_dn,
        'no_pr'                   => $r->no_pr,
        'no_shipment'             => $r->no_shipment,
        'no_po_sap'               => $r->no_po_sap,
        'area'                    => $r->area,
        'nama_customer'           => $r->nama_customer,
        'jenis_armada'            => $r->jenis_armada,
        'kapasitas_kendaraan'     => $r->kapasitas_kendaraan,
        'karakteristik_kendaraan' => $r->karakteristik_kendaraan,
        'ekspedisi_fix'           => $r->ekspedisi_fix,
        'kontrak_oncall'          => $r->kontrak_oncall,
        'biaya_sewa'              => 'Rp ' . number_format((float) $r->biaya_sewa, 0, ',', '.'),
        'no_mobil'                => $r->no_mobil,
        'lokasi_loading'          => $r->lokasi_loading,
        'keterangan'              => $r->keterangan,
        'aksi'                    => $this->tombolAksi($r),
    ]);

    return response()->json([
        'draw'            => (int) $request->input('draw', 1),
        'recordsTotal'    => $total,
        'recordsFiltered' => $filtered,
        'data'            => $data,
    ]);
}


    private function tombolAksi(LogistikPrinciple $r): string
    {
        $json = e(json_encode([
            'id'                      => $r->id,
            'tanggal_kirim'           => $r->tanggal_kirim?->format('Y-m-d'),
            'no_dn'                   => $r->no_dn,
            'no_pr'                   => $r->no_pr,
            'no_shipment'             => $r->no_shipment,
            'no_po_sap'               => $r->no_po_sap,
            'area'                    => $r->area,
            'nama_customer'           => $r->nama_customer,
            'jenis_armada'            => $r->jenis_armada,
            'kapasitas_kendaraan'     => $r->kapasitas_kendaraan,
            'karakteristik_kendaraan' => $r->karakteristik_kendaraan,
            'ekspedisi_fix'           => $r->ekspedisi_fix,
            'kontrak_oncall'          => $r->kontrak_oncall,
            'biaya_sewa'              => (int) $r->biaya_sewa,
            'no_mobil'                => $r->no_mobil,
            'lokasi_loading'          => $r->lokasi_loading,
            'keterangan'              => $r->keterangan,
        ]));

        return '<button type="button" class="btn-edit" data-row="' . $json . '">Edit</button> '
             . '<button type="button" class="btn-hapus" data-id="' . $r->id . '">Hapus</button>';
    }

    // ===== CRUD =====
    private function aturan(): array
    {
        return [
            'tanggal_kirim'           => 'nullable|date',
            'no_dn'                   => 'required|string|max:30',
            'no_pr'                   => 'nullable|string|max:30',
            'no_shipment'             => 'nullable|string|max:30',
            'no_po_sap'               => 'nullable|string|max:30',
            'area'                    => 'nullable|string|max:50',
            'nama_customer'           => 'nullable|string|max:150',
            'jenis_armada'            => 'nullable|string|max:50',
            'kapasitas_kendaraan'     => 'nullable|string|max:30',
            'karakteristik_kendaraan' => 'nullable|string|max:50',
            'ekspedisi_fix'           => 'nullable|string|max:50',
            'kontrak_oncall'          => 'nullable|string|max:50',
            'biaya_sewa'              => 'nullable|string',
            'no_mobil'                => 'nullable|string|max:30',
            'lokasi_loading'          => 'nullable|string|max:100',
            'keterangan'              => 'nullable|string',
        ];
    }

    private function bersihkan(array $d): array
    {
        $d['biaya_sewa'] = (float) preg_replace('/[^0-9]/', '', (string) ($d['biaya_sewa'] ?? ''));
        return $d;
    }

    public function store(Request $request)
    {
        $d = $this->bersihkan($request->validate($this->aturan()));
        $d['user_id'] = auth()->id();
        $d['user']    = auth()->user()->name;

        LogistikPrinciple::create($d);
        $this->forgetCache();

        return back()->with('success', 'Data berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $row = LogistikPrinciple::findOrFail($id);
        $row->update($this->bersihkan($request->validate($this->aturan())));
        $this->forgetCache();

        return back()->with('success', 'Data berhasil diupdate.');
    }

    public function destroy($id)
    {
        LogistikPrinciple::findOrFail($id)->delete();
        $this->forgetCache();

        return response()->json(['message' => 'Data berhasil dihapus.']);
    }

    // ===== IMPORT =====
    public function import(Request $request)
    {
        set_time_limit(0);
        $request->validate(['file' => 'required|mimes:xlsx,xls,csv']);

       $import = new LogistikPrincipleImport;
try {
    Excel::import($import, $request->file('file'));
} catch (\Throwable $e) {
    report($e);
    return back()->with('error', 'Import gagal: ' . $e->getMessage());
}
$this->forgetCache();

if ($import->headerDitemukan === null) {
    return back()->with('error',
        'Kolom "NO DN" tidak ditemukan di 20 baris pertama sheet pertama. Header yang terbaca di baris 1: '
        . implode(' | ', array_filter($import->headerTerbaca)));
}

$msg = "Import selesai (header di {$import->headerDitemukan}). Baru: {$import->baru}, diupdate: {$import->diupdate}, "
     . "dilewati (No DN kosong): {$import->dilewati}, baris kosong diabaikan: {$import->kosong}.";
if ($import->userTidakKetemu) {
    $msg .= ' User tidak ada di tabel users: ' . implode(', ', array_unique($import->userTidakKetemu)) . '.';
}

return back()->with('success', $msg);
    }

    // =====================================================================
    // TEMPEL method-method di bawah ini ke dalam class LogistikPrincipleController
    // (di bawah method index(), di atas "DataTables server-side").
    // Semua import (DB, Request, dll) sudah ada di controller kamu.
    // =====================================================================

    // ===== DASHBOARD =====
    public function dashboard()
    {
        $areas      = $this->daftar('area');
        $ekspedisis = $this->daftar('ekspedisi_fix');

        return view('principle.dashboard', compact('areas', 'ekspedisis'));
    }

    // query dasar dashboard: memakai filter() yang sama dengan tabel data
    private function dashQuery(Request $r)
    {
        $q = DB::table('logistik_principle');
        $this->filter($q, $r);

        if ($r->filled('kontrak_oncall')) {
            $q->where('kontrak_oncall', $r->kontrak_oncall);
        }

        return $q;
    }

    // hitung jumlah baris per nilai kolom (kolom hanya dipanggil dari dalam class, bukan dari input user)
    private function grupkan(Request $r, string $kolom, int $limit = 10)
    {
        return $this->dashQuery($r)
            ->selectRaw("COALESCE(NULLIF(`{$kolom}`, ''), '-') as nama, COUNT(*) as total")
            ->groupBy('nama')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();
    }
    public function dashboardData(Request $r)
    {
        // normalisasi "On Call" / "Oncall" / "ON CALL" -> oncall
        $isOncall  = "REPLACE(LOWER(kontrak_oncall), ' ', '') = 'oncall'";
        $isKontrak = "LOWER(kontrak_oncall) = 'kontrak'";

        $ringkas = $this->dashQuery($r)->selectRaw("
            COUNT(*)                      as total,
            COUNT(DISTINCT nama_customer) as customer,
            COUNT(DISTINCT ekspedisi_fix) as ekspedisi,
            SUM(CASE WHEN {$isKontrak} THEN 1 ELSE 0 END) as kontrak,
            SUM(CASE WHEN {$isOncall} THEN 1 ELSE 0 END) as oncall,
            COALESCE(SUM(CASE WHEN {$isOncall} THEN biaya_sewa ELSE 0 END), 0) as biaya_oncall,
            COALESCE(AVG(CASE WHEN {$isKontrak} THEN biaya_sewa END), 0) as tarif_kontrak,
            COALESCE(SUM(biaya_sewa), 0) as biaya_total,
            COALESCE(SUM(CASE WHEN {$isKontrak} THEN biaya_sewa ELSE 0 END), 0) as biaya_kontrak
        ")->first();

        $tren = $this->dashQuery($r)
            ->whereNotNull('tanggal_kirim')
            ->selectRaw('DATE(tanggal_kirim) as tgl, COUNT(*) as total')
            ->groupBy('tgl')->orderBy('tgl')->get();

        $ekspedisi = $this->dashQuery($r)
            ->selectRaw("
                COALESCE(NULLIF(ekspedisi_fix, ''), '-') as nama,
                COUNT(*) as total,
                SUM(CASE WHEN {$isKontrak} THEN 1 ELSE 0 END) as kontrak,
                SUM(CASE WHEN {$isOncall} THEN 1 ELSE 0 END) as oncall,
                COALESCE(SUM(CASE WHEN {$isOncall} THEN biaya_sewa ELSE 0 END), 0) as biaya_oncall,
                COALESCE(SUM(biaya_sewa), 0) as biaya_total
            ")
            ->groupBy('nama')->orderByDesc('total')->limit(15)->get();

        return response()->json([
            'ringkas'     => $ringkas,
            'tren'        => $tren,
            'ekspedisi'   => $ekspedisi,
            'area'        => $this->grupkan($r, 'area', 10),
            'customer'    => $this->grupkan($r, 'nama_customer', 10),
            'armada'      => $this->grupkan($r, 'jenis_armada', 8),
            'karakter'    => $this->grupkan($r, 'karakteristik_kendaraan', 8),
            'kapasitas'   => $this->grupkan($r, 'kapasitas_kendaraan', 8),
            'loading'     => $this->grupkan($r, 'lokasi_loading', 8),
            'user'        => $this->grupkan($r, 'user', 10),
            'kontrak_pie' => $this->grupkan($r, 'kontrak_oncall', 5),
        ]);
    }
}