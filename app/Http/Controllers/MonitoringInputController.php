<?php

namespace App\Http\Controllers;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MonitoringInputController extends Controller
{
    private const JKT = 'logistik_pengiriman';
    private const PSR = 'logistik_pengiriman_pasuruan';

    /** jenis => [judul, tabel, kolom nama, akhiran kolom] */
    private const JENIS = [
        'planner'     => ['Planner Jakarta', self::JKT, 'planner', ''],
        'pic'         => ['PIC monitoring Jakarta', self::JKT, 'pic_monitoring', ''],
        'planner_psr' => ['Planner Pasuruan', self::PSR, 'planner_pasuruan', '_pasuruan'],
        'pic_psr'     => ['PIC monitoring Pasuruan', self::PSR, 'pic_monitoring_pasuruan', '_pasuruan'],
    ];

    public function __construct()
    {
        if (Schema::hasTable('input_logs')) return;

        Schema::create('input_logs', function (Blueprint $t) {
            $t->id();
            $t->string('module', 30);
            $t->string('action', 50);
            $t->unsignedBigInteger('user_id')->nullable();
            $t->unsignedBigInteger('logistik_id')->nullable();
            $t->string('no_shipment', 50)->nullable();
            $t->string('status', 20);
            $t->text('error_message')->nullable();
            foreach (['payload_keys', 'payload', 'changes', 'nulled_fields'] as $c) $t->longText($c)->nullable();
            $t->unsignedInteger('rows_affected')->default(0);
            $t->string('ip', 45)->nullable();
            $t->timestamp('created_at')->nullable();
            $t->index(['user_id', 'created_at']);
        });
    }

    public function index(Request $request)
    {
        $periode = preg_match('/^\d{2}-\d{4}$/', (string) $request->periode) ? $request->periode : now()->format('m-Y');

        $tunggakan = [];
        foreach (self::JENIS as $k => [$judul, , $kolom]) {
            $tunggakan[$judul] = [$k, $this->belum($k, $periode)
                ->selectRaw("COALESCE(NULLIF(TRIM({$kolom}),''),'(belum ada nama)') AS nama, " . $this->sk($k) . ' AS jml')
                ->groupBy('nama')->orderByDesc('jml')->get()];
        }

        $detail = null;
        if (isset(self::JENIS[$request->jenis]) && $request->filled('nama')) {
            [, , $kolom, $s] = self::JENIS[$request->jenis];
            $nama = $request->nama;
            $detail = $this->belum($request->jenis, $periode)
                ->when($nama === '(belum ada nama)',
                    fn($q) => $q->whereRaw("NULLIF(TRIM({$kolom}),'') IS NULL"),
                    fn($q) => $q->whereRaw("TRIM({$kolom}) = ?", [$nama]))
                ->limit(200)->get()
                ->map(fn($r) => [
                    'shipment' => $r->{"no_shipment{$s}"} ?: '-',
                    'tujuan'   => $r->{"tujuan{$s}"},
                    'kosong'   => implode(', ', array_filter($this->wajib($request->jenis), fn($c) => blank($r->{$c . $s} ?? null))),
                ])->unique()->values();
        }

        return view('monitoring_input', compact('periode', 'tunggakan', 'detail')
            + ['aktif' => $this->keaktifan(), 'import' => $this->import($periode)]);
    }

    /** nama kolom tanpa akhiran _pasuruan */
    private function wajib(string $jenis): array
    {
        if (str_starts_with($jenis, 'pic')) return ['tanggal_tiba', 'tanggal_bongkar'];

        return ['no_shipment', 'rencana_kirim', 'tanggal_dpt_unit', 'mobil',
            $jenis === 'planner' ? 'ekpedisi' : 'ekspedisi', 'nama_driver', 'no_pol'];
    }

    private function belum(string $jenis, string $periode)
    {
        [, $tabel, , $s] = self::JENIS[$jenis];
        $q = DB::table($tabel)->where("periode_shipment{$s}", $periode);
        $hariIni = now()->toDateString();

        if (str_starts_with($jenis, 'pic')) {
            // lewat estimasi tapi belum tiba, atau sudah tiba kemarin/sebelumnya tapi belum bongkar
            return $q->where(fn($w) => $w
                ->where(fn($a) => $a->whereNull("tanggal_tiba{$s}")->whereDate("estimasi_tiba{$s}", '<', $hariIni))
                ->orWhere(fn($b) => $b->whereNull("tanggal_bongkar{$s}")->whereDate("tanggal_tiba{$s}", '<', $hariIni)));
        }

        return $q->where(function ($w) use ($jenis, $s) {
            foreach ($this->wajib($jenis) as $c) {
                str_starts_with($c, 'tanggal') || $c === 'rencana_kirim'
                    ? $w->orWhereNull($c . $s)
                    : $w->orWhereRaw("NULLIF(TRIM({$c}{$s}),'') IS NULL");
            }
        });
    }

    private function sk(string $jenis): string
    {
        $s = self::JENIS[$jenis][3];
        return "COUNT(DISTINCT COALESCE(NULLIF(TRIM(no_shipment{$s}),''), CONCAT('#', id)))";
    }

    private function keaktifan()
    {
        $hari = [];
        for ($d = now(); count($hari) < 5; $d = $d->subDay()) {
            if ($d->isWeekday()) $hari[] = $d->toDateString();
        }

        $log = DB::table('input_logs')->where('status', '!=', 'failed')->where('created_at', '>=', end($hari))
            ->selectRaw('user_id, DATE(created_at) AS tgl, no_shipment')->distinct()->get()->groupBy('user_id');
        $terakhir = DB::table('input_logs')->where('status', '!=', 'failed')
            ->selectRaw('user_id, MAX(created_at) AS t')->groupBy('user_id')->pluck('t', 'user_id');

        return DB::table('users')->whereIn('role', ['planner', 'monitoring', 'admin_pasuruan'])->get(['id', 'name', 'role'])
            ->map(function ($u) use ($log, $terakhir, $hari) {
                $l = $log->get($u->id, collect());
                $u->hari_ini = $l->where('tgl', $hari[0])->whereNotNull('no_shipment')->unique('no_shipment')->count();
                $u->lima = $l->whereNotNull('no_shipment')->unique('no_shipment')->count();
                $u->hari_aktif = $l->whereIn('tgl', $hari)->unique('tgl')->count();
                $u->terakhir = $terakhir[$u->id] ?? null;
                [$u->urut, $u->status] = !$l->contains('tgl', $hari[0]) ? [0, 'Belum input']
                    : ($u->hari_aktif < 3 ? [1, 'Jarang'] : [2, 'Aktif']);
                return $u;
            })->sortBy([['urut', 'asc'], ['hari_aktif', 'asc']]);
    }

    private function import(string $periode): array
    {
        $masuk = 'COALESCE(create_tgl, created_at)';
        $terakhir = DB::table(self::JKT)->max(DB::raw($masuk));

        $baris = DB::table(self::JKT)->where('periode_shipment', $periode)->whereNotNull('tanggal_shipment')
            ->selectRaw("DATE(tanggal_shipment) AS tgl, DATE(MIN({$masuk})) AS masuk,
                GREATEST(DATEDIFF(MIN({$masuk}), MIN(tanggal_shipment)), 0) AS telat")
            ->groupByRaw('DATE(tanggal_shipment)')->orderByDesc('tgl')->limit(14)->get();

        return [
            'terakhir' => $terakhir,
            'hari'     => $terakhir ? (int) abs(now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($terakhir)->startOfDay())) : null,
            'baris'    => $baris,
        ];
    }
}