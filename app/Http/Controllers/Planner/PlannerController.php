<?php

namespace App\Http\Controllers\Planner;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Controllers\Spv\SpvPlannerController;
use App\Exports\PlannerSlicerExport;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Models\LogistikPengiriman;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\PlannerExport;
use App\Exports\{PlannerReportExport, XlsxSlicerInjector};
use Illuminate\Support\Facades\Storage;
use App\Exports\PlannerFastExport;


class PlannerController extends Controller
{
    private const PULAU_MAP = [
        'JAWA'       => ['JABODEBEK', 'BANTEN', 'JAWA_BARAT', 'JAWA_TENGAH', 'JAWA_TIMUR', 'YOGYAKARTA'],
        'SUMATERA'   => ['ACEH', 'SUMATERA_UTARA', 'SUMATERA_BARAT', 'RIAU', 'KEP._RIAU', 'JAMBI', 'SUMATERA_SELATAN', 'BENGKULU', 'LAMPUNG', 'KEP._BANGKA_BELITUNG'],
        'KALIMANTAN' => ['KALIMANTAN_BARAT', 'KALIMANTAN_TENGAH', 'KALIMANTAN_SELATAN', 'KALIMANTAN_TIMUR', 'KALIMANTAN_UTARA'],
        'SULAWESI'   => ['SULAWESI_UTARA', 'SULAWESI_TENGAH', 'SULAWESI_SELATAN', 'SULAWESI_TENGGARA', 'SULAWESI_BARAT', 'GORONTALO'],
        'BALI_NUSRA' => ['PROV._BALI', 'NUSA_TENGGARA_BARAT', 'NUSA_TENGGARA_TIMUR'],
        'MALUKU'     => ['PROV._MALUKU', 'PROV._MALUKU_UTARA'],
        'PAPUA'      => ['PROV._PAPUA', 'PAPUA_BARAT', 'PAPUA_BARAT_DAYA', 'PAPUA_SELATAN', 'PAPUA_TENGAH'],
    ];

    // kunci per shipment saja (tanpa tujuan). Baris tanpa no_shipment dianggap berdiri sendiri.
    private const SHIPMENT_KEY = "COALESCE(NULLIF(TRIM(no_shipment),''), CONCAT('id', id))";
    // kunci grup = no_shipment + tujuan (baris tanpa no_shipment dianggap grup sendiri)
    private const GROUP_KEY = "COALESCE(NULLIF(TRIM(no_shipment),''), CONCAT('id', id)), COALESCE(tujuan,'')";

    // suffix kolom => nama gudang. Tambah gudang baru cukup di sini.
    private const GUDANG = [
        ''   => 'KACS',
        '_2' => 'SENTUL',
        '_3' => 'CCIE',
        '_4' => 'P5',
        '_5' => 'FIFATEX',
    ];
    private const AREA_LEAD_TIME = [
        'ACEH' => 5,
        'BANTEN' => 1,
        'BENGKULU' => 3,
        'JABODEBEK' => 1,
        'JABODETABEK' => 1,
        'JAMBI' => 3,
        'JAWA_BARAT' => 1,
        'JAWA_TENGAH' => 2,
        'JAWA_TIMUR' => 3,
        'KALIMANTAN_BARAT' => 6,
        'KEP._BANGKA_BELITUNG' => 3,
        'KEP._RIAU' => 6,
        'LAMPUNG' => 2,
        'RIAU' => 3,
        'SULAWESI_SELATAN' => 6,
        'SULAWESI_UTARA' => 14,
        'SUMATERA_BARAT' => 3,
        'SUMATERA_SELATAN' => 2,
        'SUMATERA_UTARA' => 5,
        'YOGYAKARTA' => 2,
    ];

    /** Aturan urutan hanya berlaku untuk tanggal_shipment >= ini (null = semua data). */
    private const URUTAN_MULAI = null;   // contoh: '2026-11-01'

    /** true = blocker harus periode_shipment yang sama. false = semua tanggal sebelumnya ikut mengunci. */
    private const URUTAN_PAKAI_PERIODE = false;

    /** lama cache (detik) */
    private const CACHE_DASHBOARD = 120;
    private const CACHE_TOTAL     = 60;
    private const CACHE_BLOKER    = 60;

    private function gudangSuffixes(): array
    {
        return array_keys(self::GUDANG);
    }

    /** [planning, tiba, keluar] per gudang */
    private function gudangCycles(): array
    {
        return array_map(
            fn($s) => ["planning_loading{$s}", "tanggal_tiba_gudang{$s}", "tanggal_keluar_gudang{$s}"],
            $this->gudangSuffixes()
        );
    }

    /** Semua field gudang untuk update/autosave */
    private function gudangPayload(Request $request, array $rumus): array
    {
        $out = [];
        foreach ($this->gudangSuffixes() as $s) {
            $out["planning_loading{$s}"]      = $request->{"planning_loading{$s}"};
            $out["tanggal_tiba_gudang{$s}"]   = $request->{"tanggal_tiba_gudang{$s}"};
            $out["tanggal_keluar_gudang{$s}"] = $request->{"tanggal_keluar_gudang{$s}"};
            $out["waktu_tiba_gudang{$s}"]     = $this->cleanTime($request->{"waktu_tiba_gudang{$s}"});
            $out["waktu_keluar_gudang{$s}"]   = $this->cleanTime($request->{"waktu_keluar_gudang{$s}"});
            $out["reason_gudang{$s}"]         = ($rumus["status_gudang{$s}"] ?? null) === 'Delay'
                ? ($request->{"reason_gudang{$s}"} ?: null) : null;
            $out["lama_digudang{$s}"] = $rumus["lama_digudang{$s}"] ?? null;
            $out["status_gudang{$s}"] = $rumus["status_gudang{$s}"] ?? null;
            $out["sla_loading{$s}"]   = $rumus["sla_loading{$s}"] ?? null;
        }
        return $out;
    }

    /* =====================================================================
     |  CACHE: hapus saat data berubah
     * ===================================================================== */
    private function forgetCaches(?string $periode = null): void
    {
        Cache::forget('planner.bloker');
        Cache::forget('planner.periodes');
        Cache::forever('planner.total.ver', microtime(true));
    }


    public function pilihPeriode()
    {
        $periodes = Cache::remember('planner.periodes', 60, function () {
            $kunci = "COALESCE(NULLIF(TRIM(periode_shipment),''),'__KOSONG__')";
            $sel   = $this->selesaiGudangSql();

            return $this->repQuery()
                ->selectRaw("{$kunci} AS periode, COUNT(*) AS total,
                     SUM(CASE WHEN {$sel} = 0 THEN 1 ELSE 0 END) AS belum,
                     MAX(tanggal_shipment) AS terakhir")
                ->groupByRaw($kunci)
                ->orderByDesc('terakhir')
                ->get();
        });

        return view('planner.pilih_periode', compact('periodes'));
    }


    private function totalKey(?string $periode): string
    {
        return 'planner.total.' . Cache::get('planner.total.ver', 0) . '.' . md5((string) $periode);
    }
    public function exportPlannerReport(Request $request)
    {
        $filters = array_filter([
            'periode'          => $request->input('periode'),
            'planner'          => $this->multiInput($request, 'planner_filter', 'planner'),
            'area'             => $this->multiInput($request, 'area_filter', 'area'),
            'dist_channel'     => $this->multiInput($request, 'dist_channel_filter', 'dist_channel'),
            'tanggal_shipment' => $request->input('tanggal_shipment_filter'),
        ]);

        $name = 'Laporan_Planner_' . date('Ymd_His') . '.xlsx';
        $path = storage_path('app/private/' . $name);
        @mkdir(dirname($path), 0775, true);

        // build() sudah membuat tabel tblLogistik + chart di Ringkasan
        (new PlannerSlicerExport($filters))->build($path);

        // slicer di sheet Ringkasan, mengontrol tabel tblLogistik (sheet Data)
        $wanted = ['Nama Planner', 'Area', 'Dist Channel', 'Periode Shipment', 'Pulau', 'Ekspedisi', 'Mobil'];
        XlsxSlicerInjector::inject($path, 'Ringkasan', $wanted, PlannerSlicerExport::slicerSlots(count($wanted)));

        return response()->download($path, $name)->deleteFileAfterSend(true);
    }
    public function store(Request $request)
    {
        $rumus = $this->hitungSla($request);

        $data = $request->only([
            'create_tgl',
            'no_shipment',
            'kubikasi',
            'planner',
            'waktu_tiba_gudang',
            'waktu_keluar_gudang',
            'waktu_tiba_gudang_2',
            'waktu_keluar_gudang_2',
            'waktu_tiba_gudang_3',
            'waktu_keluar_gudang_3',
            'planning_loading_4',
            'tanggal_tiba_gudang_4',
            'tanggal_keluar_gudang_4',
            'reason_gudang_4',
            'planning_loading_5',
            'tanggal_tiba_gudang_5',
            'tanggal_keluar_gudang_5',
            'reason_gudang_5',
            'dist_channel',
            'transport_lead_time',
            'tujuan',
            'reason_optimal',
            'area',
            'ketersediaan_unit',
            'mobil',
            'perubahan_mobil',
            'nilai_muatan',
            'biaya_kirim',
            'cr',
            'kategori_ekspedisi',
            'ekpedisi',

            'tanggal_naik_logistik',
            'rencana_kirim',
            'tanggal_dpt_unit',
            'planning_loading',
            'tanggal_tiba_gudang',
            'tanggal_keluar_gudang',
            'reason_gudang',
            'reason_gudang_2',
            'reason_gudang_3',
            'planning_loading_2',
            'tanggal_tiba_gudang_2',
            'tanggal_keluar_gudang_2',
            'tanggal_tiba_gudang_3',
            'planning_loading_3',
            'tanggal_keluar_gudang_3',
            'keterangan',
            'route',
            'pulau',
            'via_kirim'
        ]);

        // jam gudang 1..5 dibersihkan sekali lewat daftar gudang
        foreach ($this->gudangSuffixes() as $s) {
            foreach (['waktu_tiba_gudang', 'waktu_keluar_gudang'] as $f) {
                $data[$f . $s] = $this->cleanTime($request->{$f . $s});
            }
        }

        $data['total_kubik']  = $this->cleanDecimalPlanner($request->total_kubik);
        $data['total_tonase'] = $this->cleanDecimalPlanner($request->total_tonase);

        $p = $request->input('periode_shipment');
        if ($p && $p !== '__KOSONG__') {
            $data['periode_shipment'] = $p;
        }

        $payload = array_merge($data, $rumus);

        if ($err = array_merge($this->cekInput($request, true), $this->cekKolom(array_keys($payload), true))) {
            return $this->gagal($request, $err);
        }

        try {
            LogistikPengiriman::create($payload);
            $this->hitungEstimasiShipment($payload['no_shipment'] ?? null);
            // LogistikPengiriman::syncRep([$payload['no_shipment'] ?? null]);
        } catch (\Throwable $e) {
            report($e);
            return $this->gagal($request, [$this->pesanDb($e)], 500, 'Gagal menyimpan ke database');
        }

        $this->forgetCaches($data['periode_shipment'] ?? null);

        return back()->with('success', 'Data berhasil disimpan');
    }

    /* =====================================================================
     |  DASHBOARD
     |  Semua hitungan dilakukan di MySQL (bukan menarik seluruh tabel ke PHP)
     |  dan hasilnya di-cache 2 menit per kombinasi filter.
     * ===================================================================== */
    public function dashboard(Request $request)
    {
        $key  = 'planner.dashboard.' . md5(json_encode($request->query()));
        $data = Cache::remember($key, self::CACHE_DASHBOARD, fn() => $this->dashboardData($request));

        return view('planner.dashboard', $data);
    }

    /** 1 baris wakil (MIN id) per no_shipment, dihitung di SQL */

    // {
    //     return DB::table('logistik_pengiriman as l')->joinSub(
    //         DB::table('logistik_pengiriman')
    //             ->selectRaw('MIN(id) AS id')
    //             ->groupByRaw("COALESCE(no_shipment,'')"),
    //         'r',
    //         'r.id',
    //         '=private function repShipment()',
    //         'l.id'
    //     );
    // }

    private function dashboardData(Request $request): array
    {
        // ===== kartu angka: 1 query =====
        $filled = fn($c) => "NULLIF(TRIM(l.{$c}), '') IS NOT NULL";

        $adaTiba = '(' . implode(' OR ', array_map(
            fn($s) => $filled("tanggal_tiba_gudang{$s}"),
            $this->gudangSuffixes()
        )) . ')';

        $agg = $this->repShipment()->selectRaw("
            COUNT(*) AS total_data,
            SUM(CASE WHEN {$filled('rencana_kirim')} AND {$filled('tanggal_dpt_unit')} THEN 1 ELSE 0 END) AS armada,
            SUM(CASE WHEN {$adaTiba} THEN 1 ELSE 0 END) AS ontime,
            SUM(CASE WHEN {$filled('tanggal_dpt_unit')} AND NOT {$adaTiba} THEN 1 ELSE 0 END) AS delay
        ")->first();

        $total_data   = (int) $agg->total_data;
        $armada       = (int) $agg->armada;
        $belum_armada = $total_data - $armada;
        $ontime       = (int) $agg->ontime;
        $delay        = (int) $agg->delay;

        $summary_area = $this->repShipment()
            ->selectRaw("COALESCE(l.area,'') AS area, COUNT(*) AS total")
            ->groupByRaw("COALESCE(l.area,'')")
            ->orderByDesc('total')
            ->limit(10)
            ->pluck('total', 'area');

        // per no_shipment (duplikat tetap dihitung 1)
        $total_in_transit = $this->applyFilter($this->inTransitQuery(), $request)->distinct()->count('no_shipment');
        $total_in_gudang  = $this->applyFilter($this->inGudangQuery(), $request)->distinct()->count('no_shipment');

        $lk = $this->lastKeluarKosongSql();

        // ringkasan per planner (per no_shipment + tujuan, sama dengan halaman alert)
        [$lastTiba, $lastPlanning] = $this->lastTibaPlanningSql();

        $summary_planner = $this->repQuery()
            ->selectRaw("planner,
                COUNT(*) AS total,
                SUM(CASE WHEN NULLIF(TRIM(rencana_kirim),'') IS NULL
                           OR NULLIF(TRIM(tanggal_dpt_unit),'') IS NULL THEN 1 ELSE 0 END) AS total_belum_armada,
                SUM(CASE WHEN ({$lastPlanning}) IS NOT NULL AND ({$lastTiba}) IS NOT NULL
                           AND DATE({$lastTiba}) <= DATE({$lastPlanning}) THEN 1 ELSE 0 END) AS total_ontime,
                SUM(CASE WHEN ({$lastPlanning}) IS NOT NULL AND ({$lastTiba}) IS NOT NULL
                           AND DATE({$lastTiba}) > DATE({$lastPlanning}) THEN 1 ELSE 0 END) AS total_delay")
            ->whereNotNull('planner')->where('planner', '!=', '')
            ->groupBy('planner')
            ->orderByDesc('total')
            ->get();

        // alert per planner per periode: keluar gudang terakhir belum diinput
        $alert_planner = $this->repQuery()
            ->selectRaw('planner AS nama, periode_shipment, COUNT(*) AS total')
            ->whereNotNull('planner')->where('planner', '!=', '')
            ->whereRaw("({$lk}) = 1")
            ->groupBy('planner', 'periode_shipment')
            ->orderByRaw('RIGHT(periode_shipment, 4), LEFT(periode_shipment, 2)')
            ->get()
            ->groupBy('nama');

        return compact(
            'total_data',
            'ontime',
            'total_in_transit',
            'total_in_gudang',
            'delay',
            'armada',
            'belum_armada',
            'summary_area',
            'summary_planner',
            'alert_planner'
        );
    }

    private function inTransitQuery()
    {
        $filled = fn($c) => "NULLIF(TRIM({$c}), '') IS NOT NULL";
        $empty  = fn($c) => "NULLIF(TRIM({$c}), '') IS NULL";

        $q = $this->repQuery()->whereRaw($empty('tanggal_tiba'));

        $q->whereRaw('(' . implode(' OR ', array_map(
            fn($s) => $filled("tanggal_keluar_gudang{$s}"),
            $this->gudangSuffixes()
        )) . ')');

        foreach ($this->gudangCycles() as [$planning, $tiba, $keluar]) {
            $q->whereRaw('NOT ((' . $filled($planning) . ' OR ' . $filled($tiba) . ') AND ' . $empty($keluar) . ')');
        }

        return $q;
    }

    private function inTransitEstimasiSql(): string
    {
        $keluar = implode(",\n", array_map(
            fn($s) => "COALESCE(tanggal_keluar_gudang{$s},'1900-01-01')",
            $this->gudangSuffixes()
        ));

        return "COALESCE(estimasi_tiba, DATE_ADD(
            GREATEST({$keluar}),
            INTERVAL CAST(COALESCE(NULLIF(TRIM(transport_lead_time),''),0) AS UNSIGNED) DAY
        ))";
    }

    public function inTransit(Request $request)
    {
        $today   = date('Y-m-d');
        $todayTs = strtotime($today);
        $soon    = date('Y-m-d', strtotime('+3 days'));
        $est     = $this->inTransitEstimasiSql();

        $base = $this->inTransitQuery();

        // filter dari dashboard (tanggal/bulan/tahun/area/channel/pulau) ikut terbawa
        $this->applyFilter($base, $request);

        if ($request->filled('pic_monitoring')) {
            $base->where('pic_monitoring', $request->input('pic_monitoring'));
        }
        if ($request->filled('q')) {
            $s = trim($request->input('q'));
            $base->where(function ($q) use ($s) {
                foreach (['no_shipment', 'tujuan', 'ekpedisi', 'nama_driver', 'no_pol', 'mobil'] as $col) {
                    $q->orWhere($col, 'like', "%{$s}%");
                }
            });
        }

        // ===== ringkasan =====
        $sum = (clone $base)->selectRaw("
            COUNT(*) AS total,
            SUM(CASE WHEN DATE({$est}) < ? THEN 1 ELSE 0 END) AS overdue,
            SUM(CASE WHEN DATE({$est}) BETWEEN ? AND ? THEN 1 ELSE 0 END) AS soon,
            SUM(CASE WHEN DATE({$est}) > ? THEN 1 ELSE 0 END) AS ontrack
        ", [$today, $today, $soon, $soon])->first();

        $summary = [
            'total'   => (int) ($sum->total ?? 0),
            'overdue' => (int) ($sum->overdue ?? 0),
            'soon'    => (int) ($sum->soon ?? 0),
            'ontrack' => (int) ($sum->ontrack ?? 0),
        ];

        // ===== data tabel =====
        $list = (clone $base)
            ->orderByRaw("DATE({$est}) ASC")
            ->orderBy('no_shipment')
            ->paginate(50)
            ->withQueryString();

        $list->getCollection()->transform(function ($r) use ($todayTs) {
            $keluar = null;
            $asal   = '-';

            // gudang keluar terbaru (seri -> gudang yang lebih akhir)
            foreach (self::GUDANG as $s => $nama) {
                $tgl = $r->{"tanggal_keluar_gudang{$s}"};
                if (!empty($tgl)) {
                    $ts = strtotime($tgl);
                    if ($keluar === null || $ts >= $keluar) {
                        $keluar = $ts;
                        $asal = $nama;
                    }
                }
            }

            $lead     = (int) ($r->transport_lead_time ?? 0);
            $keluarD  = $keluar ? strtotime(date('Y-m-d', $keluar)) : null;
            $estimasi = !empty($r->estimasi_tiba)
                ? strtotime($r->estimasi_tiba)
                : ($keluarD ? strtotime("+{$lead} days", $keluarD) : null);

            $alert = '-';
            $cls   = 'gray';
            if ($estimasi) {
                $sisa = floor(($estimasi - $todayTs) / 86400);
                if ($sisa < 0) {
                    $alert = 'Pending Tiba H+' . abs($sisa);
                    $cls = 'red';
                } elseif ($sisa <= 1) {
                    $alert = 'H-' . $sisa;
                    $cls = 'red';
                } elseif ($sisa <= 3) {
                    $alert = 'H-' . $sisa;
                    $cls = 'orange';
                } elseif ($sisa <= 7) {
                    $alert = 'H-' . $sisa;
                    $cls = 'blue';
                } else {
                    $alert = 'ON TRACK';
                    $cls = 'green';
                }
            }

            $r->gudang_asal    = $asal;
            $r->keluar_label   = $keluar ? date('d-m-Y', $keluar) : '-';
            $r->hari_transit   = $keluarD ? max(0, floor(($todayTs - $keluarD) / 86400)) : null;
            $r->estimasi_label = $estimasi ? date('d-m-Y', $estimasi) : '-';
            $r->alert_label    = $alert;
            $r->alert_class    = $cls;

            return $r;
        });

        // angka (qty, nilai muatan, kubik, tonase, CR, hasil) = totalan per no_shipment + tujuan
        $this->withGroupTotals($list->getCollection());

        $areaList = Cache::remember('planner.area_list', 600, fn() =>
        DB::table('logistik_pengiriman')
            ->whereNotNull('area')->distinct()->orderBy('area')->pluck('area'));

        $picList = Cache::remember('planner.pic_list', 600, fn() =>
        DB::table('logistik_pengiriman')
            ->whereNotNull('pic_monitoring')->distinct()->orderBy('pic_monitoring')->pluck('pic_monitoring'));

        $formRoute = route('planner.intransit');

        return view('monitoring.in_transit', compact('list', 'summary', 'areaList', 'picList', 'formRoute'));
    }


    private function applyFilter($query, $request)
    {
        if ($request->area) {
            $query->where('area', $request->area);
        }

        if ($request->dist_channel) {
            $query->where('dist_channel', $request->dist_channel);
        }

        if ($request->filled('pulau') && isset(self::PULAU_MAP[$request->pulau])) {
            $query->whereIn('area', self::PULAU_MAP[$request->pulau]);
        }

        if ($request->date) {
            $query->whereDate('tanggal_naik_logistik', $request->date);
        }

        if ($request->month) {
            $query->whereMonth('tanggal_naik_logistik', substr($request->month, 5, 2));
            $query->whereYear('tanggal_naik_logistik', substr($request->month, 0, 4));
        }

        if ($request->year) {
            $query->whereYear('tanggal_naik_logistik', $request->year);
        }

        return $query;
    }


    /**
     * =====================================================
     * UPDATE (form penuh dari halaman planner)
     * =====================================================
     */
    public function update(Request $request, $id)
    {
        $old = DB::table('logistik_pengiriman')->where('id', $id)->first();
        if ($msg = $this->pesanUrutan($old)) {
            return $this->gagal($request, [$msg], 422, 'Urutan shipment');
        }
        if ($err = $this->cekInput($request, true, $old)) {
            return $this->gagal($request, $err);
        }

        $rumus = $this->hitungSla($request);

        $newNoShipment = $request->no_shipment;
        $shipment      = $newNoShipment ?: $old->no_shipment;

        // PER SHIPMENT
        $updateShipment = array_merge([
            'tanggal_naik_logistik' => $request->tanggal_naik_logistik,
            'rencana_kirim'         => $request->rencana_kirim,
            'planner'               => $request->planner,
            'no_shipment'           => $newNoShipment,
            'perubahan_mobil'       => $request->perubahan_mobil,
            'kategori_ekspedisi'    => $request->kategori_ekspedisi,
            'keterangan'            => $request->keterangan,
            'ekpedisi'              => $request->ekpedisi,
            'mobil'                 => $request->mobil,
            'tanggal_dpt_unit'      => $request->tanggal_dpt_unit,
            'via_kirim'             => $request->via_kirim,
            'nama_driver'           => $request->nama_driver,
            'no_pol'                => $request->no_pol,
            'dist_channel'          => $request->dist_channel,
            'lama_waktu_pencarian'  => $rumus['lama_waktu_pencarian'] ?? null,
            'sla_dapat_mobil'       => $rumus['sla_dapat_mobil'] ?? null,
            'status_pengiriman'     => $rumus['status_pengiriman'] ?? null,
            'updated_at'            => now(),
        ], $this->gudangPayload($request, $rumus));

        if ($err = $this->cekKolom(array_keys($updateShipment))) {
            return $this->gagal($request, $err, 500, 'Struktur database belum siap');
        }

        try {
            DB::transaction(function () use ($updateShipment, $old, $newNoShipment, $shipment, $request) {
                $this->shipmentScope(DB::table('logistik_pengiriman'), $old, $newNoShipment)
                    ->update($updateShipment);

                // PER TUJUAN
                $this->groupScope($old, $shipment)->update([
                    'area'                    => $request->area,
                    'route'                   => $request->route,
                    'pulau'                   => $request->pulau,
                    'transport_lead_time'     => $request->transport_lead_time,
                    'reason_optimal'          => $request->reason_optimal ?: null,
                    'reason_optimal_customer' => $request->reason_optimal_customer ?: null,
                    'updated_at'              => now(),
                ]);
            }, 3);
        } catch (\Throwable $e) {
            report($e);
            return $this->gagal($request, [$this->pesanDb($e)], 500, 'Gagal menyimpan ke database');
        }

        $this->hitungEstimasiShipment($shipment);
        if ($old->no_shipment && $old->no_shipment !== $shipment) {
            $this->hitungEstimasiShipment($old->no_shipment);
        }
        $this->forgetCaches($old->periode_shipment ?? null);

        return back()->with('success', 'Data berhasil diperbarui');
    }

    /** Subquery: 1 id wakil (MIN id) per shipment+tujuan dari query yang sudah terfilter */
    private function groupIdsQuery($query)
    {
        return (clone $query)
            ->select(DB::raw('MIN(id) as id'))
            ->groupByRaw(self::GROUP_KEY);
    }

    private function countGroups($query): int
    {
        return DB::query()->fromSub($this->groupIdsQuery($query), 'g')->count();
    }

    /**
     * Query dasar 1 baris wakil (MIN id) per no_shipment + tujuan.
     * Dipakai semua halaman supaya hitungannya per grup, bukan per rincian DO.
     */
    // private function repQuery()
    // {
    //     return DB::table('logistik_pengiriman')->whereIn('id', function ($sub) {
    //         $sub->from('logistik_pengiriman')
    //             ->selectRaw('MIN(id)')
    //             ->groupByRaw(self::GROUP_KEY);
    //     });
    // }

    /** isi totalan grup (no_shipment + tujuan) ke 1 baris wakil */
    private function applyGroupTotals($r, $g, array $shipOpt = []): void
    {
        $r->jml_do       = (int) $g->jml_do;
        $r->nilai_muatan = $g->sum_nilai;
        $r->biaya_kirim  = $g->sum_biaya;
        $r->total_kubik  = $g->sum_kubik;
        $r->total_tonase = $g->sum_tonase;

        // kapasitas ikut grup (bukan baris wakil)
        $r->kubikasi = $g->kap_kubik;
        $r->tonase   = $g->kap_tonase;

        $q = (float) $g->sum_qty;
        $r->total_do_qty_car = floor($q) == $q ? (int) $q : $q;

        $r->cr = (float) $g->sum_nilai > 0
            ? ((float) $g->sum_biaya / (float) $g->sum_nilai) * 100
            : 0;

        $h = $this->hitungHasilOptimal($g->sum_kubik, $g->kap_kubik, $g->sum_tonase, $g->kap_tonase);
        $r->hasil_kubik  = $h['hasil_kubik'];
        $r->hasil_tonase = $h['hasil_tonase'];

        // customer: satu per satu (hasil grup ini saja)
        $r->pengiriman_optimal_customer = $h['pengiriman_optimal'];

        // internal: gabungan seluruh shipment
        $r->pengiriman_optimal = $shipOpt[$r->no_shipment] ?? $h['pengiriman_optimal'];
    }

    /** terapkan totalan grup ke sekumpulan baris (collection) */
    private function withGroupTotals($rows)
    {
        $agg = $this->plannerGroupAgg($rows);
        $opt = $this->optimalPerShipment($agg);

        foreach ($rows as $r) {
            $g = $agg[$r->no_shipment . '|' . ($r->tujuan ?? '')] ?? null;

            if ($g && trim((string) $r->no_shipment) !== '') {
                $this->applyGroupTotals($r, $g, $opt);
            }
        }

        return $rows;
    }

    /** Total per shipment+tujuan untuk baris yang tampil di halaman ini */
    private function plannerGroupAgg($rows): array
    {
        $shipments = $rows->pluck('no_shipment')
            ->filter(fn($v) => trim((string) $v) !== '')
            ->unique()->values();

        if ($shipments->isEmpty()) return [];

        return $this->sembunyikanAwal(LogistikPengiriman::query())
            ->whereIn('no_shipment', $shipments)
            ->selectRaw("no_shipment,
                COALESCE(tujuan,'') AS tujuan_key,
                COUNT(*) AS jml_do,
                SUM(COALESCE(nilai_muatan,0))     AS sum_nilai,
                SUM(COALESCE(total_kubik,0))      AS sum_kubik,
                MAX(COALESCE(biaya_kirim,0))      AS sum_biaya,
                SUM(COALESCE(total_tonase,0))     AS sum_tonase,
                SUM(COALESCE(total_do_qty_car,0)) AS sum_qty,
                MAX(kubikasi)                     AS kap_kubik,
                MAX(tonase)                       AS kap_tonase")
            ->groupBy('no_shipment', 'tujuan_key')
            ->get()
            ->keyBy(fn($g) => $g->no_shipment . '|' . $g->tujuan_key)
            ->all();
    }

    /** Sama dengan selesaiGudangSql(), tapi dicek di PHP untuk 1 baris */
    private function gudangSelesai($row): bool
    {
        $ada = false;

        foreach ($this->gudangCycles() as [$plan, $tiba, $keluar]) {
            $started = trim((string) ($row->$plan ?? '')) !== '' || trim((string) ($row->$tiba ?? '')) !== '';
            $done    = trim((string) ($row->$keluar ?? '')) !== '';

            if ($done) {
                $ada = true;
            }
            if ($started && !$done) {
                return false;   // ada gudang yang menggantung
            }
        }

        return $ada;
    }

    /* =====================================================================
     |  KUNCI URUTAN SHIPMENT
     |  - Simpan (update / autosave): cek live per 1 baris (pemblokUrutan).
     |  - Tampilan tabel: 1 query untuk SEMUA planner (blokerMap), di-cache 60 dtk
     |    dan dihapus tiap ada simpan, bukan 1 query berat per baris.
     * ===================================================================== */

    /** Shipment paling awal milik planner yang sama yang belum selesai. Null = tidak terkunci. */
    private function pemblokUrutan($row)
    {
        if (!SpvPlannerController::lockUrutanAktif()) return null;
        if (trim((string) $row->planner) === '' || empty($row->tanggal_shipment)) {
            return null;
        }
        if ($this->gudangSelesai($row)) {
            return null;   // baris ini sudah selesai, boleh dikoreksi
        }

        $tgl = date('Y-m-d', strtotime($row->tanggal_shipment));

        $q = $this->repQuery()
            ->whereRaw('UPPER(TRIM(planner)) = ?', [strtoupper(trim($row->planner))])
            ->whereRaw("UPPER(TRIM(COALESCE(dist_channel,''))) = ?", [strtoupper(trim((string) $row->dist_channel))])
            ->whereDate('tanggal_shipment', '<', $tgl)
            ->whereRaw($this->selesaiGudangSql() . ' = 0');

        if (self::URUTAN_PAKAI_PERIODE) {
            $q->whereRaw("COALESCE(periode_shipment,'') = ?", [(string) $row->periode_shipment]);
        }

        if (self::URUTAN_MULAI) {
            $q->whereDate('tanggal_shipment', '>=', self::URUTAN_MULAI);
        }

        return $q->orderBy('tanggal_shipment')
            ->orderByRaw('CAST(no_shipment AS UNSIGNED)')
            ->first(['id', 'no_shipment', 'tujuan', 'tanggal_shipment']);
    }

    // private function pemblokUrutan($row)
    // {
    //     if (trim((string) $row->planner) === '' || empty($row->tanggal_shipment)) {
    //         return null;
    //     }
    //     if ($this->gudangSelesai($row)) {
    //         return null;   // baris ini sudah selesai, boleh dikoreksi
    //     }

    //     $tgl = date('Y-m-d', strtotime($row->tanggal_shipment));

    //     $q = $this->repQuery()
    //         ->whereRaw('UPPER(TRIM(planner)) = ?', [strtoupper(trim($row->planner))])
    //         ->whereRaw("UPPER(TRIM(COALESCE(dist_channel,''))) = ?", [strtoupper(trim((string) $row->dist_channel))])
    //         ->whereDate('tanggal_shipment', '<', $tgl)
    //         ->whereRaw($this->selesaiGudangSql() . ' = 0');

    //     if (self::URUTAN_PAKAI_PERIODE) {
    //         $q->whereRaw("COALESCE(periode_shipment,'') = ?", [(string) $row->periode_shipment]);
    //     }

    //     if (self::URUTAN_MULAI) {
    //         $q->whereDate('tanggal_shipment', '>=', self::URUTAN_MULAI);
    //     }

    //     return $q->orderBy('tanggal_shipment')
    //         ->orderByRaw('CAST(no_shipment AS UNSIGNED)')
    //         ->first(['id', 'no_shipment', 'tujuan', 'tanggal_shipment']);
    // }

    private function pesanUrutan($row): ?string
    {
        $b = $this->pemblokUrutan($row);
        if (!$b) return null;

        $dc = trim((string) $row->dist_channel);

        return 'Selesaikan dulu shipment ' . $b->no_shipment . ' (' . $b->tujuan . ') tanggal '
            . date('d-m-Y', strtotime($b->tanggal_shipment))
            . ' untuk planner ' . trim($row->planner) . ($dc !== '' ? ' / channel ' . $dc : '')
            . ' sampai tanggal keluar gudang terakhir, sebelum mengisi shipment tanggal '
            . date('d-m-Y', strtotime($row->tanggal_shipment)) . '.';
    }

    /** [PLANNER_UPPER => [periode => tanggal_shipment paling awal yang belum selesai]] */
    /** [PLANNER_UPPER => [CHANNEL_UPPER => [periode => tanggal_shipment paling awal yang belum selesai]]] */
    private function blokerMap(): array
    {
        return Cache::remember('planner.bloker', self::CACHE_BLOKER, function () {
            $q = $this->repQuery()
                ->whereNotNull('tanggal_shipment')
                ->whereRaw("TRIM(COALESCE(planner,'')) <> ''")
                ->whereRaw($this->selesaiGudangSql() . ' = 0');

            if (self::URUTAN_MULAI) {
                $q->whereDate('tanggal_shipment', '>=', self::URUTAN_MULAI);
            }

            $rows = $q->selectRaw("UPPER(TRIM(planner)) AS p,
                               UPPER(TRIM(COALESCE(dist_channel,''))) AS dc,
                               COALESCE(periode_shipment,'') AS per,
                               MIN(DATE(tanggal_shipment)) AS tgl")
                ->groupByRaw("UPPER(TRIM(planner)), UPPER(TRIM(COALESCE(dist_channel,''))), COALESCE(periode_shipment,'')")
                ->get();

            $map = [];
            foreach ($rows as $r) {
                $map[$r->p][$r->dc][$r->per] = $r->tgl;
            }
            return $map;
        });
    }
    private function pesanBlokirBaris($r, array $map): ?string
    {
        if (!SpvPlannerController::lockUrutanAktif()) return null;
        $p  = strtoupper(trim((string) $r->planner));
        $dc = strtoupper(trim((string) $r->dist_channel));

        if ($p === '' || empty($r->tanggal_shipment) || !isset($map[$p][$dc])) return null;
        if ($this->gudangSelesai($r)) return null;

        $tglR = date('Y-m-d', strtotime($r->tanggal_shipment));

        $vals = self::URUTAN_PAKAI_PERIODE
            ? array_filter([$map[$p][$dc][(string) $r->periode_shipment] ?? null])
            : array_values($map[$p][$dc]);

        $min = $vals ? min($vals) : null;
        if (!$min || $min >= $tglR) return null;

        $dcLabel = trim((string) $r->dist_channel);

        return 'Selesaikan dulu shipment tanggal ' . date('d-m-Y', strtotime($min))
            . ($dcLabel !== '' ? ' (channel ' . $dcLabel . ')' : '')
            . ' sampai tanggal keluar gudang terakhir, sebelum mengisi shipment tanggal '
            . date('d-m-Y', strtotime($tglR)) . '.';
    }
    private function leadTimeArea(?string $area, $fallback = null): ?int
    {
        $key = strtoupper(str_replace(' ', '_', trim((string) $area)));
        if (isset(self::AREA_LEAD_TIME[$key])) return self::AREA_LEAD_TIME[$key];
        return is_numeric($fallback) ? (int) $fallback : null;
    }

    public function hitungEstimasiShipment(?string $noShipment): void
    {
        if (trim((string) $noShipment) === '') return;

        $rows = DB::table('logistik_pengiriman')->where('no_shipment', $noShipment)->get();
        if ($rows->isEmpty()) return;

        $suffix = $this->gudangSuffixes();

        $acuan = $rows->flatMap(fn($r) => array_map(fn($s) => $r->{"tanggal_keluar_gudang{$s}"} ?? null, $suffix))
            ->filter()->max()
            ?: $rows->pluck('tanggal_dpt_unit')->filter()->max()
            ?: $rows->pluck('rencana_kirim')->filter()->max()
            ?: $rows->pluck('tanggal_naik_logistik')->filter()->max();

        // 1 drop = 1 tujuan
        $drops = $rows->groupBy(fn($r) => (string) ($r->tujuan ?? ''))
            ->map(function ($g) {
                $first = $g->sortBy('id')->first();
                $urut  = $g->pluck('act_urutan_bongkar')->filter(fn($v) => is_numeric($v))->min();
                $tiba  = $g->pluck('tanggal_tiba')->filter(fn($v) => trim((string) $v) !== '')->max();

                return (object) [
                    'tujuan' => (string) ($first->tujuan ?? ''),
                    'area'   => strtoupper(str_replace(' ', '_', trim((string) $first->area))),
                    'urutan' => $urut ?? PHP_INT_MAX,
                    'lead'   => $this->leadTimeArea($first->area, $first->transport_lead_time),
                    'tiba'   => $tiba ? date('Y-m-d', strtotime($tiba)) : null,
                    'id'     => $first->id,
                ];
            });

        // tiap area dihitung sendiri-sendiri
        foreach ($drops->groupBy('area') as $list) {
            $prev = null;   // tanggal selesai bongkar drop sebelumnya (area yang sama)

            foreach ($list->sortBy([['urutan', 'asc'], ['id', 'asc']])->values() as $i => $d) {
                if ($i === 0) {
                    $estimasi = ($acuan && $d->lead !== null)
                        ? date('Y-m-d', strtotime("+{$d->lead} days", strtotime($acuan)))
                        : null;
                } else {
                    $estimasi = $prev
                        ? date('Y-m-d', strtotime('+1 day', strtotime($prev)))
                        : null;
                }

                $set = ['estimasi_tiba' => $estimasi];
                if (isset(self::AREA_LEAD_TIME[$d->area])) {
                    $set['transport_lead_time'] = self::AREA_LEAD_TIME[$d->area];
                }

                DB::table('logistik_pengiriman')
                    ->where('no_shipment', $noShipment)
                    ->whereRaw("COALESCE(tujuan,'') = ?", [$d->tujuan])
                    ->update($set);

                $prev = $d->tiba ?: $estimasi;
            }
        }

        DB::table('logistik_pengiriman')
            ->where('no_shipment', $noShipment)
            ->whereRaw("NULLIF(TRIM(tanggal_tiba),'') IS NOT NULL")
            ->whereNotNull('estimasi_tiba')
            ->update(['sla_tiba' => DB::raw("CASE WHEN DATE(tanggal_tiba) <= DATE(estimasi_tiba) THEN 'On Time' ELSE 'Delay' END")]);
    }
    /** Scope semua DO dalam 1 grup (no_shipment + tujuan) */
    private function groupScope($row, ?string $shipment = null)
    {
        $shipment = $shipment ?: $row->no_shipment;
        $q = DB::table('logistik_pengiriman');

        if (trim((string) $shipment) === '') {
            return $q->where('id', $row->id);
        }
        return $q->where('no_shipment', $shipment)
            ->whereRaw("COALESCE(tujuan,'') = ?", [(string) $row->tujuan]);
    }

    /**
     * =====================================================
     * AUTOSAVE ROW (inline edit per-cell)
     * =====================================================
     */
    public function autosaveRow(Request $request, $id)
    {
        $old = DB::table('logistik_pengiriman')->where('id', $id)->first();
        if ($msg = $this->pesanUrutan($old)) {
            return $this->gagal($request, [$msg], 422, 'Urutan shipment');
        }
        if ($err = $this->cekInput($request, false, $old)) {
            return $this->gagal($request, $err);
        }
        // tepat setelah $old = ...->first();
        if (!$old) {
            return $this->gagal($request, ['Data sudah dihapus. Refresh halaman.'], 404);
        }
        $newNoShipment = $request->no_shipment;
        $shipment      = $newNoShipment ?: $old->no_shipment;

        $rumus = $this->hitungSla($request);

        // PER SHIPMENT (1 truk, semua tujuan ikut)
        $updateShipment = array_merge([
            'planner'               => $request->planner,
            'no_shipment'           => $newNoShipment,
            'tanggal_naik_logistik' => $request->tanggal_naik_logistik,
            'rencana_kirim'         => $request->rencana_kirim,
            'tanggal_dpt_unit'      => $request->tanggal_dpt_unit,
            'via_kirim'             => $request->via_kirim,
            'dist_channel'          => $request->dist_channel,
            'kategori_ekspedisi'    => $request->kategori_ekspedisi,
            'ekpedisi'              => $request->ekpedisi,
            'nama_driver'           => $request->nama_driver,
            'no_pol'                => $request->no_pol,
            'mobil'                 => $request->mobil,
            'lama_waktu_pencarian'  => $rumus['lama_waktu_pencarian'] ?? null,
            'sla_dapat_mobil'       => $rumus['sla_dapat_mobil'] ?? null,
            'status_pengiriman'     => $rumus['status_pengiriman'] ?? null,
            'updated_at'            => now(),
        ], $this->gudangPayload($request, $rumus));

        if ($err = $this->cekKolom(array_keys($updateShipment))) {
            return $this->gagal($request, $err, 500, 'Struktur database belum siap');
        }

        try {
            DB::transaction(function () use ($updateShipment, $old, $newNoShipment, $shipment, $request) {
                $this->shipmentScope(DB::table('logistik_pengiriman'), $old, $newNoShipment)
                    ->update($updateShipment);

                // PER TUJUAN (no_shipment + tujuan)
                $this->groupScope($old, $shipment)->update([
                    'area'                    => $request->area,
                    'route'                   => $request->route,
                    'pulau'                   => $request->pulau,
                    // di update PER TUJUAN, di bawah 'pulau' => $request->pulau,
                    'transport_lead_time' => $request->transport_lead_time,
                    'reason_optimal'          => $request->reason_optimal ?: null,
                    'reason_optimal_customer' => $request->reason_optimal_customer ?: null,
                    'updated_at'              => now(),
                ]);
            }, 3);
        } catch (\Throwable $e) {
            report($e);
            return $this->gagal($request, [$this->pesanDb($e)], 500, 'Gagal menyimpan ke database');
        }

        // hitung ulang estimasi + lead time per area
        $this->hitungEstimasiShipment($shipment);
        if ($old->no_shipment && $old->no_shipment !== $shipment) {
            $this->hitungEstimasiShipment($old->no_shipment);
        }

        $this->forgetCaches($old->periode_shipment ?? null);

        $row = DB::table('logistik_pengiriman')->where('id', $id)->first(['biaya_kirim', 'cr', 'estimasi_tiba']);

        return response()->json([
            'success'       => true,
            'biaya_kirim'   => $row->biaya_kirim ?? null,
            'cr'            => $row->cr ?? null,
            'estimasi_tiba' => $row->estimasi_tiba ?? null,
            'sla'           => $rumus,
        ]);
    }

    public function exportCepat(Request $request)
    {
        $filters = array_filter([
            'periode'          => $request->input('periode'),
            'planner'          => $this->multiInput($request, 'planner_filter', 'planner'),
            'area'             => $this->multiInput($request, 'area_filter', 'area'),
            'dist_channel'     => $this->multiInput($request, 'dist_channel_filter', 'dist_channel'),
            'tanggal_shipment' => $request->input('tanggal_shipment_filter'),
        ]);

        return (new PlannerFastExport($filters))
            ->download('Data_Planner_' . date('Ymd_His') . '.xlsx');
    }


    public function searchReasonOptimal(Request $request)
    {
        $q = trim((string) $request->get('q', ''));

        $items = DB::table('akurasi3')
            ->whereNotNull('reason_optimal')
            ->where('reason_optimal', '!=', '')
            ->when($q !== '', fn($query) => $query->where('reason_optimal', 'like', "%{$q}%"))
            ->distinct()
            ->orderBy('reason_optimal')
            ->limit(50)
            ->pluck('reason_optimal');

        return response()->json(
            $items->map(fn($v) => ['id' => $v, 'text' => $v])->values()
        );
    }

    private function cleanCr($value)
    {
        if (!$value) return null;
        $value = preg_replace('/[^0-9.]/', '', $value);
        return is_numeric($value) ? (float) $value : null;
    }

    private function cleanPersen($value)
    {
        if ($value === null || $value === '') return null;

        // buang simbol % dan karakter selain angka & titik
        $value = str_replace(',', '.', $value);
        $value = preg_replace('/[^0-9.]/', '', $value);

        if (!is_numeric($value)) return null;

        $value = (float) $value;

        // clamp 0 - 100
        if ($value < 0) $value = 0;
        if ($value > 100) $value = 100;

        return round($value, 2);
    }

    private function cleanMoney($value)
    {
        if (!$value) return null;
        return (int) preg_replace('/[^0-9]/', '', $value);
    }

    /**
     * =====================================================
     * HALAMAN DATA PLANNER
     * View mengambil data lewat DataTables server-side (dataAjax()).
     * Di sini hanya kirim list dropdown untuk filter & modal "Add New Shipment".
     * =====================================================
     */

    // Tempel di dalam class PlannerController (yang melayani halaman Data Planner)
    public function dailyAlert()
    {
        $today  = now()->startOfDay();
        $filled = fn($v) => trim((string) $v) !== '';
        $kolom = [
            'no_shipment',
            'tujuan',
            'planner',
            'planning_point',
            'tanggal_shipment',
            'tanggal_dpt_unit',
            'dist_channel'
        ];
        // $kolom = ['no_shipment', 'tujuan', 'planner', 'planning_point', 'tanggal_shipment', 'tanggal_dpt_unit'];
        foreach ($this->gudangCycles() as $cycle) {
            $kolom = array_merge($kolom, $cycle);
        }

        $data = $this->sembunyikanAwal(DB::table('logistik_pengiriman'))
            ->whereRaw("TRIM(COALESCE(no_shipment,'')) <> ''")
            ->get($kolom)
            ->filter(fn($r) => $this->cocokChannel($r->dist_channel))   // tambahkan ini
            ->groupBy(fn($r) => trim((string) $r->no_shipment))
            ->map(function ($group, $no) use ($today, $filled) {
                // gudang terakhir yang terpakai (sama dengan Alert Control)
                $terakhir = null;
                foreach ($this->gudangSuffixes() as $s) {
                    if ($group->contains(
                        fn($r) =>
                        $filled($r->{"planning_loading{$s}"})
                            || $filled($r->{"tanggal_tiba_gudang{$s}"})
                            || $filled($r->{"tanggal_keluar_gudang{$s}"})
                    )) {
                        $terakhir = $s;
                    }
                }

                // gudang terakhir sudah keluar = selesai
                if (
                    $terakhir !== null
                    && $group->contains(fn($r) => $filled($r->{"tanggal_keluar_gudang{$terakhir}"}))
                ) {
                    return null;
                }

                $tglRaw = $group->pluck('tanggal_shipment')->filter()->min();
                $tgl    = $tglRaw ? \Carbon\Carbon::parse($tglRaw)->startOfDay() : null;

                return [
                    'tanggal_shipment' => $tgl?->format('Y-m-d'),
                    'planning_point' => $group->pluck('planning_point')->filter()->unique()->implode(', '),
                    'no_shipment' => (string) $no,
                    'tujuan' => $group->pluck('tujuan')
                        ->map(fn($t) => trim((string) $t))
                        ->filter()
                        ->unique(fn($t) => mb_strtoupper($t))
                        ->values(),
                    'planner'     => $group->pluck('planner')->map(fn($p) => trim((string) $p))->filter()->first() ?? '',
                    'umur'        => $tgl && $tgl->lt($today) ? (int) abs($today->diffInDays($tgl)) : 0,
                    'jenis'       => $group->contains(fn($r) => $filled($r->tanggal_dpt_unit)) ? 'gudang' : 'unit',
                ];
            })
            ->filter()
            ->sortByDesc('umur')
            ->values();

        return response()->json($data);
    }
    public function dataLogistik(Request $request)
    {
        // belum pilih periode -> balik ke halaman pilih periode
        if (!$request->filled('periode')) {
            return redirect()->route('planner.periode');
        }
        $periode = $this->periodeKey($request);

        // list planner cuma dari periode yang dipilih
        $planners = Cache::remember('planner.planners.v2.' . md5($periode), 300, fn() =>
        $this->filterPeriode(DB::table('logistik_pengiriman'), $request)
            ->whereNotNull('planner')->where('planner', '!=', '')
            ->distinct()->orderBy('planner')->pluck('planner'));

        // tarif dipakai JS untuk auto biaya kirim (di-cache, jarang berubah)
        $tarifPengiriman = Cache::remember('planner.tarif', 600, fn() =>
        DB::table('tarif_pengiriman')
            ->select('route', 'mobil', 'ekpedisi', 'biaya_kirim')
            ->whereNotNull('route')
            ->whereNotNull('mobil')
            ->get());

        // tanggal_shipment paling baru di periode yang dipilih
        $shipmentTerakhir = $this->filterPeriode($this->repQuery(), $request)->max('tanggal_shipment');

        // 9 list dropdown master diambil dari cache
        return view(
            'planner.data_planner',
            array_merge(
                $this->masterLists(),
                compact('planners', 'tarifPengiriman', 'periode', 'shipmentTerakhir')
            )
        );
    }
    public function exportDailyAlert(Request $request)
    {
        $planner = $request->input('planner');
        $jenis   = $request->input('jenis');

        $rows = collect($this->dailyAlert()->getData(true))
            ->filter(fn($r) => (!$planner || ($r['planner'] ?: '__KOSONG__') === $planner)
                && (!$jenis || $r['jenis'] === $jenis))
            ->values()->all();

        return Excel::download(new \App\Exports\DailyAlertExport($rows), 'Daily_Alert_' . date('Ymd_His') . '.xlsx');
    }
    public function importDailyAlert(Request $request)
    {
        if ($p = $this->pasuruan()) return $p->inputAwalImport($request);
        $file = $request->file('file');
        if (!$file || !in_array(strtolower($file->getClientOriginalExtension()), ['xlsx', 'xls', 'csv'])) {
            return back()->with('error', 'Pilih file .xlsx, .xls, atau .csv.');
        }

        set_time_limit(300);
        $import = new \App\Imports\ShipmentPlanningImport;

        try {
            Excel::import($import, $file);
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Import gagal: ' . $this->pesanDb($e));
        }

        $this->forgetCaches();

        $pesan = "{$import->baru} masuk input awal, {$import->update} sudah ada, {$import->dilewati} baris dilewati.";
        if ($import->tanpaChannel) {
            $pesan .= ' Tanpa dist channel: ' . implode(', ', array_keys($import->tanpaChannel));
        }

        return back()->with('import_ok', $pesan);
    }
    public function inputAwal()
    {
        if ($p = $this->pasuruan()) return $p->inputAwal();
        return view('planner.input_awal');
    }

    private function exportInputAwal(Request $request)
    {
        $master = \App\Imports\ShipmentPlanningImport::master();
        $tgl    = fn($v) => $v ? date('d-m-Y', strtotime($v)) : '';

        // filter multi-pilih dari halaman; kosong = semua
        $cocok = function (string $key, array $nilai) use ($request) {
            $pilih = (array) $request->input($key, []);
            return !$pilih || array_intersect($pilih, $nilai ?: ['(Kosong)']);
        };

        $data = [[
            'Tanggal Shipment',
            'Nama Planner',
            'Planning Point',
            'No Shipment',
            'Tujuan',
            'Dist Channel',
            'Area',
            'Tanggal Terima Dari Admin',
            'Rencana Kirim',
            'Tanggal Dapat Unit',
            'Ketersediaan Unit',
        ]];

        $grup = $this->awalRows(DB::table('shipment_awal')
            ->orderByRaw('tanggal_dpt_unit IS NOT NULL')
            ->orderBy('tanggal_shipment')->orderBy('no_shipment')->orderBy('tujuan'))
            ->groupBy('no_shipment');

        foreach ($grup as $no => $g) {
            $first   = $g->first();
            $planner = $g->pluck('planner')->filter()->first();
            $dpt     = $g->pluck('tanggal_dpt_unit')->filter()->first();
            $status  = $dpt ? 'SUDAH DAPAT' : 'BELUM DAPAT';
            $info    = $this->infoTujuan($g, $master);

            if (
                !$cocok('planner', array_filter([$planner]))
                || !$cocok('dist_channel', $info['dist_channel'])
                || !$cocok('area', $info['area'])
                || !$cocok('jenis', [$status])
            ) continue;

            foreach ($info['tujuan'] as $i => $tujuan) {
                $satu = $this->infoTujuan($g->where('tujuan', $tujuan), $master);
                $dc   = implode(', ', $satu['dist_channel']);
                $area = implode(', ', $satu['area']);

                $data[] = $i === 0
                    ? [
                        $tgl($first->tanggal_shipment),
                        $planner,
                        $g->pluck('planning_point')->filter()->unique()->implode(', '),
                        (string) $no,
                        $tujuan,
                        $dc,
                        $area,
                        $tgl($first->tanggal_naik_logistik),
                        $tgl($first->rencana_kirim),
                        $tgl($dpt),
                        $status,
                    ]
                    : ['', '', '', '', $tujuan, $dc, $area, '', '', '', ''];
            }
        }

        $export = new class($data) implements
            \Maatwebsite\Excel\Concerns\FromArray,
            \Maatwebsite\Excel\Concerns\ShouldAutoSize {
            public function __construct(private array $data) {}

            public function array(): array
            {
                return $this->data;
            }
        };

        return Excel::download($export, 'Input_Awal_' . date('Ymd_His') . '.xlsx');
    }


    /** tujuan, dist channel, area, dan alasan kalau channel kosong untuk 1 shipment */
    private function infoTujuan($g, $master): array
    {
        $channel = $area = $masalah = [];

        foreach ($g as $r) {
            $m  = $master->get(\App\Imports\ShipmentPlanningImport::normalTujuan($r->tujuan));
            $dc = $m?->dist_channel ?: trim((string) ($r->dist_channel ?? ''));

            if ($dc !== '') $channel[] = $dc;
            else $masalah[] = $m ? 'Channel kosong di master' : 'Tidak ada di master';

            if ($m?->area) $area[] = $m->area;
        }

        return [
            'tujuan'       => $g->pluck('tujuan')->unique()->values()->all(),
            'dist_channel' => array_values(array_unique($channel)),
            'area'         => array_values(array_unique($area)),
            'masalah'      => array_values(array_unique($masalah)),
        ];
    }
    /** [TUJUAN => dist_channel] dari master */

    /** [TUJUAN => dist_channel] dari master (dipakai juga oleh pindahkanAwal) */
    private function mapDistChannel(): array
    {
        return \App\Imports\ShipmentPlanningImport::master()
            ->map(fn($m) => $m->dist_channel)->filter()->all();
    }

    public function inputAwalData(Request $request)
    {
        if ($p = $this->pasuruan()) return $p->inputAwalData($request);   // hanya Pasuruan

        if ($this->lihatGabungan() && !$request->boolean('export')) {
            return $this->gabungInputAwal($request);
        }

        return $this->dataInputAwalKantor($request);                      // hanya planner
    }

    private function lihatGabungan(): bool
    {
        $role = preg_replace('/[^a-z]/', '', strtolower((string) auth()->user()?->role));

        return in_array($role, ['manager', 'spvplanner', 'spvmonitoring'], true);
    }

    private function gabungInputAwal(Request $request)
    {
        $kantor = collect($this->dataInputAwalKantor($request)->getData(true))
            ->map(fn($r) => $r + ['sumber' => 'HO']);

        $pas = $request->boolean('alert')
            ? collect()
            : collect(app(\App\Http\Controllers\PasuruanController::class)
                ->inputAwalData($request)->getData(true))
            ->map(fn($r) => $r + ['sumber' => 'PASURUAN']);

        $data = $kantor->concat($pas);

        if ($request->boolean('pic')) {
            // planner yang sama di dua sumber dijadikan 1 baris
            $data = $data->groupBy('planner')->map(fn($g, $nama) => [
                'planner'     => $nama,
                'total'       => $g->sum('total'),
                'sudah'       => $g->sum('sudah'),
                'last_update' => $g->max('last_update'),
                'sumber'      => $g->pluck('sumber')->unique()->implode(', '),
            ])->sortBy('planner');
        } elseif ($request->boolean('alert')) {
            $data = $data->sortByDesc('umur');
        } else {
            $data = $data->sortBy(fn($r) => [empty($r['tanggal_dpt_unit']) ? 0 : 1, $r['tanggal_shipment'] ?? '']);
        }

        return response()->json($data->values());
    }


    /** channel yang dikunci, null = tidak dikunci */
    /** channel yang dikunci, null = tidak dikunci */
    private function channelSales(): ?array
    {
        $u = auth()->user();
        if (!$u) return null;

        if (
            strtolower((string) $u->username) === 'modern_market'
            || strtoupper((string) $u->dist_channel) === 'MODERN_MARKET'
        ) {
            return ['MODERN_MARKET'];
        }

        if (strtolower(trim((string) $u->role)) !== 'sales') return null;

        $v = session('dist_channel') ?: $u->dist_channel;

        return array_values(array_filter(
            array_map(fn($x) => strtoupper(trim((string) $x)), (array) $v),
            'strlen'
        ));
    }

    private function cocokChannel(?string $dc): bool
    {
        $list = $this->channelSales();
        if ($list === null) return true;

        $dc = strtoupper(trim((string) $dc));
        $mm = ['MT - MINIMARKET', 'MT - SUPERMARKET', 'MT - LOKAL', 'MT - HYPERMARKET', 'MT - ECOMMERCE'];

        foreach ($list as $c) {
            if ($c === 'ALL' || $c === $dc) return true;
            if ($c === 'MT' && str_starts_with($dc, 'MT -')) return true;
            if ($c === 'MODERN_MARKET' && in_array($dc, $mm, true)) return true;
        }
        return false;
    }

    private function awalRows($query)
    {
        $rows = $query->get();
        if ($this->channelSales() === null) return $rows;

        $master = \App\Imports\ShipmentPlanningImport::master();

        return $rows->filter(function ($r) use ($master) {
            $m = $master->get(\App\Imports\ShipmentPlanningImport::normalTujuan($r->tujuan));
            return $this->cocokChannel($m?->dist_channel ?: ($r->dist_channel ?? ''));
        })->values();
    }
    public function dataInputAwalKantor(Request $request)
    {
        if ($p = $this->pasuruan()) return $p->dataInputAwalKantor($request);
        if ($request->boolean('pic'))    return $this->picInputAwal();
        if ($request->boolean('export')) return $this->exportInputAwal($request);
        if ($request->boolean('alert'))  return $this->alertInputAwal();

        $master = \App\Imports\ShipmentPlanningImport::master();

        $rows = $this->awalRows(DB::table('shipment_awal')
            ->orderBy('tanggal_shipment')->orderBy('no_shipment')->orderBy('tujuan'))
            ->groupBy('no_shipment')
            ->map(function ($g) use ($master) {
                $first = $g->first();

                return [
                    'id'                    => $first->id,
                    'no_shipment'           => $first->no_shipment,
                    'tanggal_shipment'      => $first->tanggal_shipment,
                    'planner'               => $g->pluck('planner')->filter()->first(),
                    'planning_point'        => $g->pluck('planning_point')->filter()->unique()->implode(', '),
                    'tanggal_naik_logistik' => $g->pluck('tanggal_naik_logistik')->filter()->first(),
                    'rencana_kirim'         => $g->pluck('rencana_kirim')->filter()->first(),
                    'tanggal_dpt_unit'      => $g->pluck('tanggal_dpt_unit')->filter()->first(),
                    'remarks'               => $g->pluck('remarks')->filter()->first(),
                    'last_update_at'        => $g->max('last_update_at'),
                ] + $this->infoTujuan($g, $master);
            })
            ->sortBy(fn($r) => $r['tanggal_dpt_unit'] ? 1 : 0)
            ->values();

        return response()->json($rows);
    }

    private function picInputAwal()
    {
        return response()->json(
            $this->awalRows(DB::table('shipment_awal'))
                ->filter(fn($r) => trim((string) $r->planner) !== '')
                ->groupBy('planner')->sortKeys()
                ->map(fn($g, $nama) => [
                    'planner'     => $nama,
                    'total'       => $g->pluck('no_shipment')->unique()->count(),
                    'sudah'       => $g->whereNotNull('tanggal_dpt_unit')->pluck('no_shipment')->unique()->count(),
                    'last_update' => $g->max('last_update_at'),
                ])->values()
        );
    }
    private function alertInputAwal()
    {
        $today = now()->startOfDay();

        $awal = $this->awalRows(DB::table('shipment_awal')->whereNull('pindah_at'))
            ->groupBy('no_shipment')
            ->map(function ($g, $no) use ($today) {
                $tgl = \Carbon\Carbon::parse($g->min('tanggal_shipment'))->startOfDay();

                return [
                    'tanggal_shipment' => $tgl->format('Y-m-d'),
                    'no_shipment'    => (string) $no,
                    'planning_point' => $g->pluck('planning_point')->filter()->unique()->implode(', '),
                    'tujuan'         => $g->pluck('tujuan')->unique()->values()->all(),
                    'planner'        => (string) $g->pluck('planner')->filter()->first(),
                    'umur'           => $tgl->lt($today) ? (int) abs($today->diffInDays($tgl)) : 0,
                    'jenis'          => $g->pluck('tanggal_dpt_unit')->filter()->isNotEmpty() ? 'gudang' : 'unit',
                ];
            })
            ->values();

        // gabung dengan alert Data Planner, 1 baris per no_shipment
        $data = $awal->concat($this->dailyAlert()->getData(true))
            ->groupBy('no_shipment')
            ->map(fn($g) => array_merge($g->first(), [
                'tujuan' => $g->pluck('tujuan')->flatten()->unique()->values(),
                'umur'   => $g->max('umur'),
                'jenis'  => $g->contains('jenis', 'gudang') ? 'gudang' : 'unit',
            ]))
            ->sortByDesc('umur')
            ->values();

        return response()->json($data);
    }
    /** periode dari data lain dengan tanggal_shipment sama, kalau tidak ada pakai bulan-tahunnya */
    private function cariPeriode($tanggalShipment): string
    {
        $tgl = date('Y-m-d', strtotime($tanggalShipment));

        $periode = DB::table('logistik_pengiriman')
            ->whereDate('tanggal_shipment', $tgl)
            ->whereRaw("TRIM(COALESCE(periode_shipment,'')) <> ''")
            ->groupBy('periode_shipment')
            ->orderByRaw('COUNT(*) DESC')
            ->value('periode_shipment');

        return $periode ?: date('m-Y', strtotime($tgl));
    }

    /** sekali jalan, untuk data yang sudah terlanjur pindah tanpa periode */
    public function isiPeriodeKosong(): int
    {
        $n = 0;
        foreach (DB::table('shipment_awal')->whereNotNull('pindah_at')->get() as $a) {
            $n += DB::table('logistik_pengiriman')
                ->where('no_shipment', $a->no_shipment)
                ->whereRaw('TRIM(tujuan) = ?', [trim((string) $a->tujuan)])
                ->whereDate('tanggal_shipment', date('Y-m-d', strtotime($a->tanggal_shipment)))
                ->whereRaw("TRIM(COALESCE(periode_shipment,'')) = ''")
                ->update(['periode_shipment' => $this->cariPeriode($a->tanggal_shipment)]);
        }
        $this->forgetCaches();

        return $n;
    }
    public function simpanInputAwal(Request $request, $id)
    {
        if ($p = $this->pasuruan()) return $p->inputAwalSimpan($request, $id);
        $old = DB::table('shipment_awal')->where('id', $id)->first();
        if (!$old) {
            return $this->gagal($request, ['Data tidak ditemukan. Refresh halaman.'], 404);
        }
        if ($this->lihatGabungan() || $this->channelSales() !== null) {
            return $this->gagal($request, ['Akun ini hanya bisa melihat Input Awal.'], 403);
        }
        $tanggal = 'nullable|date_format:Y-m-d|after_or_equal:2020-01-01|before_or_equal:2100-12-31';
        $v = $request->validate([
            'remarks'               => 'nullable|string|max:500',
            'planner'               => 'nullable|string|max:100',
            'tanggal_naik_logistik' => $tanggal,
            'rencana_kirim'         => $tanggal,
            'tanggal_dpt_unit'      => $tanggal,
        ]);

        $q = DB::table('shipment_awal')->where('no_shipment', $old->no_shipment);
        if (
            empty($v['tanggal_dpt_unit'])
            && (clone $q)->whereNotNull('pindah_at')->whereNotNull('tanggal_dpt_unit')->exists()
        ) {
            return $this->gagal($request, ['Tanggal Dapat Unit tidak boleh dikosongkan, datanya sudah masuk Data Planner.']);
        }

        $q->update($v + ['last_update_at' => now(), 'updated_at' => now()]);
        $pindah = $this->pindahkanAwal((string) $old->no_shipment);

        return response()->json(['success' => true, 'pindah' => $pindah]);
    }
    /** pindahkan baris input awal yang sudah dapat unit DAN sudah ada di logistik_pengiriman */
    private function pindahkanAwal(string $no): int
    {
        $siap = DB::table('shipment_awal')->where('no_shipment', $no)
            ->whereNotNull('tanggal_dpt_unit')->get();

        $n  = 0;
        $dc = $this->mapDistChannel();

        DB::transaction(function () use ($siap, $dc, &$n) {
            foreach ($siap as $a) {
                $q = DB::table('logistik_pengiriman')
                    ->where('no_shipment', $a->no_shipment)
                    ->whereRaw('TRIM(tujuan) = ?', [trim((string) $a->tujuan)])
                    ->whereDate('tanggal_shipment', date('Y-m-d', strtotime($a->tanggal_shipment)));

                $row = (clone $q)->first();
                if (!$row) continue;   // belum diimport, tetap di input awal

                $sla = $this->hitungSla(new Request([
                    'rencana_kirim'    => $a->rencana_kirim ?: $row->rencana_kirim,
                    'tanggal_dpt_unit' => $a->tanggal_dpt_unit,

                    'area'             => $row->area,
                ]));

                // isian kosong tidak menimpa data hasil import
                $isi = array_filter([
                    'planner'               => $a->planner,
                    'tanggal_naik_logistik' => $a->tanggal_naik_logistik,
                    'rencana_kirim'         => $a->rencana_kirim,
                    'keterangan'            => $a->remarks,
                    'tanggal_dpt_unit'      => $a->tanggal_dpt_unit,
                    'lama_waktu_pencarian'  => $sla['lama_waktu_pencarian'],
                    'sla_dapat_mobil'       => $sla['sla_dapat_mobil'],
                    'status_pengiriman'     => $sla['status_pengiriman'],
                ], fn($x) => $x !== null && $x !== '');

                $q->update($isi + ['updated_at' => now()]);

                // isi periode hanya untuk baris yang masih kosong
                (clone $q)->whereRaw("TRIM(COALESCE(periode_shipment,'')) = ''")
                    ->update(['periode_shipment' => $this->cariPeriode($a->tanggal_shipment)]);
                if ($channel = $dc[\App\Imports\ShipmentPlanningImport::normalTujuan($a->tujuan)] ?? null) {
                    (clone $q)->whereRaw("TRIM(COALESCE(dist_channel,'')) = ''")
                        ->update(['dist_channel' => $channel]);
                }
                DB::table('shipment_awal')->where('id', $a->id)
                    ->update(['pindah_at' => now(), 'updated_at' => now()]);
                $n++;
            }
        });

        if ($n) {
            $this->hitungEstimasiShipment($no);
            $this->forgetCaches();
        }

        return $n;
    }
    // Ganti method analisaLoading() yang lama di PlannerController dengan ini.
    public function analisaLoading(Request $request)
    {

        if ($request->has('tes')) {
            return response('CONTROLLER BARU AKTIF, memory=' . ini_get('memory_limit'));
        }
        ini_set('memory_limit', '512M');
        set_time_limit(120);
        // menangkap error fatal (memory habis, timeout)
        register_shutdown_function(function () {
            $e = error_get_last();
            if ($e && in_array($e['type'], [E_ERROR, E_COMPILE_ERROR])) {
                echo "\nDEBUG FATAL: " . $e['message'];
            }
        });

        try {
            $hasil = $this->analisaLoadingData($request);

            // render di sini supaya error di blade ikut tertangkap
            return $hasil instanceof \Illuminate\View\View ? response($hasil->render()) : $hasil;
        } catch (\Throwable $e) {
            return response('DEBUG: ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine(), 500);
        }
    }
    private function analisaLoadingData(Request $request)
    {
        if (!$request->ajax()) {
            $periodes = DB::table('logistik_pengiriman')
                ->whereNotNull('periode_shipment')->where('periode_shipment', '!=', '')->distinct()
                ->orderByRaw('RIGHT(periode_shipment,4) DESC, LEFT(periode_shipment,2) DESC')
                ->pluck('periode_shipment');

            return view('planner.analisa_loading', compact('periodes'));
        }
        if (!$request->filled('periode')) {
            $terbaru = DB::table('logistik_pengiriman')
                ->where('periode_shipment', '!=', '')
                ->orderByRaw('RIGHT(periode_shipment,4) DESC, LEFT(periode_shipment,2) DESC')
                ->value('periode_shipment');
            $request->merge(['periode' => $terbaru]);
        }

        $kolom = [
            'id',
            'no_shipment',
            'tujuan',
            'tanggal_shipment',
            'planner',
            'ekpedisi',
            'total_kubik',
            'total_tonase'
        ];
        foreach ($this->gudangSuffixes() as $s) {
            foreach (
                [
                    'planning_loading',
                    'tanggal_tiba_gudang',
                    'tanggal_keluar_gudang',
                    'waktu_tiba_gudang',
                    'waktu_keluar_gudang',
                    'reason_gudang'
                ] as $f
            ) {
                $kolom[] = $f . $s;
            }
        }

        $rows = $this->filterPeriode(DB::table('logistik_pengiriman'), $request)->get($kolom);
        // $rows    = $this->filterPeriode(DB::table('logistik_pengiriman'), $request)->get();
        $hariIni = date('Y-m-d');
        $tgl     = fn($v) => $v ? date('Y-m-d', strtotime($v)) : null;
        $detail  = [];
        $belum   = [];

        foreach ($rows->groupBy(fn($r) => trim((string) $r->no_shipment) ?: 'id' . $r->id) as $g) {
            $satu = fn($c) => $g->pluck($c)->filter()->first();

            $tglShipment = $tgl($g->pluck('tanggal_shipment')->filter()->min());
            $adaGudang   = false;

            foreach (self::GUDANG as $s => $gudang) {
                $plan   = $tgl($satu("planning_loading{$s}"));
                $tiba   = $tgl($satu("tanggal_tiba_gudang{$s}"));
                $keluar = $tgl($satu("tanggal_keluar_gudang{$s}"));
                if (!$plan && !$tiba && !$keluar) continue;
                $adaGudang = true;

                $jamTiba   = $satu("waktu_tiba_gudang{$s}");
                $jamKeluar = $satu("waktu_keluar_gudang{$s}");

                // telat muat & lead time: rumus yang sama dengan Data Planner
                $info = $this->hitungGudang($tiba, $jamTiba, $keluar, $jamKeluar);
                $jam  = $info
                    ? round(max(0, strtotime($keluar . ' ' . ($this->cleanTime($jamKeluar) ?: '00:00'))
                        - strtotime($tiba . ' ' . ($this->cleanTime($jamTiba) ?: '00:00'))) / 3600, 2)
                    : null;

                // telat datang: tanggal tiba dibandingkan tanggal planning
                $belumDatang = $plan && !$tiba && !$keluar && $hariIni > $plan;

                $detail[] = [
                    'no_shipment'  => (string) $g->first()->no_shipment,
                    'gudang'       => $gudang,
                    'tanggal_shipment' => $tglShipment,
                    'tujuan'       => $g->pluck('tujuan')->filter()->unique()->implode(', '),
                    'planner'      => $satu('planner'),
                    'ekspedisi'    => $satu('ekpedisi'),
                    'planning'     => $plan,
                    'tiba'         => $tiba,
                    'keluar'       => $keluar,
                    'jam_tiba'     => $this->cleanTime($jamTiba),
                    'jam_keluar'   => $this->cleanTime($jamKeluar),
                    'lead_time'    => $info['text'] ?? null,
                    'jam'          => $jam,
                    'kubik'        => $g->sum(fn($r) => (float) $r->total_kubik),
                    'tonase'       => $g->sum(fn($r) => (float) $r->total_tonase),
                    'telat_datang' => $belumDatang || ($plan && $tiba && $tiba > $plan),
                    'telat_muat'   => $info['delay'] ?? false,
                    'belum_datang' => $belumDatang,
                    'data_kurang'  => !$plan || (!$tiba && (bool) $keluar),
                    'reason'       => $satu("reason_gudang{$s}"),
                ];
            }

            // belum diinput sama sekali di gudang mana pun
            if (!$adaGudang) {
                $belum[] = [
                    'gudang'           => 'Belum diinput',
                    'tanggal_shipment' => $tglShipment,
                    'planner'          => $satu('planner'),
                    'ekspedisi'        => $satu('ekpedisi'),
                    'planning'         => null,
                    'keluar'           => null,
                    'jam'              => null,
                    'telat_datang'     => false,
                    'telat_muat'       => false,
                ];
            }
        }

        return response()->json(['detail' => $detail, 'belum' => $belum]);
    }
    // Di LogistikController: GANTI method ringkasanUnitCustomer yang lama dengan 2 method ini

    public function ringkasanUnitCustomer(Request $request)
    {
        // daftar periode yang memang ada datanya (terbaru di atas)
        $periodeList = $this->batasPeriode(DB::table('logistik_pengiriman'))
            ->whereNotNull('periode_shipment')->where('periode_shipment', '!=', '')->distinct()
            ->orderByRaw('RIGHT(periode_shipment,4) DESC, LEFT(periode_shipment,2) DESC')
            ->pluck('periode_shipment');

        // default: bulan ini kalau ada datanya, kalau tidak periode terbaru
        $periode = $periodeList->contains($request->periode) ? $request->periode
            : ($periodeList->contains(date('m-Y')) ? date('m-Y') : $periodeList->first());

        $noShipment = trim((string) $request->no_shipment);
        $tujuan     = trim((string) $request->tujuan);

        // cari No Shipment = semua periode. dash dummy supaya filter lama di URL tidak ikut
        $request->merge([
            'periode' => $noShipment !== '' ? $periodeList->all() : $periode,
            'dash'    => ['_' => 1],
        ]);

        $cols = [
            'id',
            'no_shipment',
            'tujuan',
            'dist_channel',
            'area',
            'planner',
            'ekpedisi',
            'rencana_kirim',
            'tanggal_dpt_unit',
            'tanggal_tiba',
            'tanggal_bongkar',
            'estimasi_tiba',
            'sla_tiba',
            'sla_bongkar'
        ];
        foreach ($this->gudangSuffixes() as $s) {
            array_push($cols, "planning_loading{$s}", "tanggal_tiba_gudang{$s}", "tanggal_keluar_gudang{$s}");
        }

        $query = $this->baseFilteredQuery($request);
        if ($noShipment !== '') $query->where('no_shipment', 'like', "%{$noShipment}%");
        if ($tujuan !== '')     $query->where('tujuan', 'like', "%{$tujuan}%");
        $rows  = $this->newQuery()->whereIn('id', $this->groupIdsQuery($query))->get($cols);

        $hari  = strtotime(date('Y-m-d'));
        $ts    = fn($v) => trim((string) $v) === '' ? null : (strtotime(date('Y-m-d', strtotime($v))) ?: null);
        $tepat = fn($v) => trim((string) $v) === '' ? null : in_array(strtoupper(trim($v)), ['ON TIME', 'ONTIME', 'H+0']);

        foreach ($rows as $r) {
            $posisi = strip_tags($this->badgeStatusPengiriman($r));   // sama dengan Data Logistik
            $akhir  = fn($pre) => collect($this->gudangSuffixes())->map(fn($s) => $ts($r->{$pre . $s}))->filter()->max();

            // tanggal tiba/bongkar yang sudah terisi menang atas status posisi
            $r->tahap = match (true) {
                (bool) $ts($r->tanggal_bongkar)     => 'selesai',
                (bool) $ts($r->tanggal_tiba)        => 'bongkar',
                $posisi === 'MENCARI UNIT'          => 'unit',
                str_starts_with($posisi, 'DI GUDANG') => 'gudang',
                $posisi === 'PERJALANAN KE TUJUAN'  => 'jalan',
                default                             => 'ke_gudang',
            };
            $sejak = match ($r->tahap) {
                'unit'      => $ts($r->rencana_kirim),
                'ke_gudang' => $ts($r->tanggal_dpt_unit),
                'gudang'    => $akhir('tanggal_tiba_gudang'),
                'jalan'     => $akhir('tanggal_keluar_gudang'),
                'bongkar'   => $ts($r->tanggal_tiba),
                default     => null,
            };
            $r->posisi      = $posisi;
            $r->umur        = $sejak ? max(0, (int) floor(($hari - $sejak) / 86400)) : 0;
            $r->lewat       = !in_array($r->tahap, ['bongkar', 'selesai']) && $ts($r->estimasi_tiba) && $ts($r->estimasi_tiba) < $hari;
            $r->ok_tiba     = $tepat($r->sla_tiba);
            $r->ok_bongkar  = $tepat($r->sla_bongkar);
        }

        $persen = function ($c, $f) {
            $isi = $c->filter(fn($r) => $r->$f !== null);
            return $isi->count() ? round($isi->filter(fn($r) => $r->$f)->count() / $isi->count() * 100) . '%' : '-';
        };

        // daftar: filter tahap + pencarian, yang belum selesai & paling lama di atas
        $daftar = $rows
            ->when($request->tahap, fn($c) => $c->where('tahap', $request->tahap))
            ->sortBy([fn($a, $b) => [$a->tahap === 'selesai', $b->umur] <=> [$b->tahap === 'selesai', $a->umur]])
            ->values();

        $page  = max(1, (int) $request->input('page', 1));
        $jmlHal = max(1, (int) ceil($daftar->count() / 25));
        $page  = min($page, $jmlHal);

        return view('ringkasan_unit_customer', [
            'total'   => $rows->count(),
            'jumlah'  => $rows->countBy('tahap'),
            'lewat'   => $rows->where('lewat', true)->count(),
            'slaTiba' => $persen($rows, 'ok_tiba'),
            'slaBongkar' => $persen($rows, 'ok_bongkar'),
            'items'   => $this->detailRingkasan($daftar->forPage($page, 25)),
            'ditemukan' => $daftar->count(),
            'page'    => $page,
            'jmlHal'  => $jmlHal,
            'periode' => $periode,
            'periodeList' => $periodeList,
            'areaList' => $this->cachedList('area'),
            'channelList' => $this->cachedList('dist_channel'),
        ]);
    }

    /** Data lengkap hanya untuk baris yang tampil di halaman ini */
    private function detailRingkasan($daftar)
    {
        $full = $this->newQuery()->whereIn('id', $daftar->pluck('id'))->get()->keyBy('id');
        $agg  = $this->newQuery()
            ->whereIn('no_shipment', $daftar->pluck('no_shipment')->filter()->unique())
            ->selectRaw("no_shipment, COALESCE(tujuan,'') AS tk, COUNT(*) AS jml_do,
            SUM(nilai_muatan) AS nilai, MAX(biaya_kirim) AS biaya, SUM(kirim_kontribusi) AS kontribusi,
            SUM(total_do_qty_car) AS qty, SUM(selisih_qty) AS selisih,
            SUM(total_kubik) AS kubik, SUM(total_tonase) AS tonase")
            ->groupBy('no_shipment', 'tk')->get()
            ->keyBy(fn($g) => $g->no_shipment . '|' . $g->tk);

        $rp    = fn($v) => $v ? 'Rp ' . number_format((float) $v, 0, ',', '.') : null;
        $isi   = fn($a) => array_filter($a, fn($v) => $v !== null && $v !== '' && $v !== '-');
        $angka = fn($v) => $v ? number_format((float) $v, 2, ',', '.') : null;

        return $daftar->map(function ($d) use ($full, $agg, $rp, $isi, $angka) {
            $r = $full[$d->id];
            $g = $agg[$r->no_shipment . '|' . ($r->tujuan ?? '')] ?? null;
            $biaya = $g ? (float) ($g->kontribusi ?? $g->biaya) : (float) $r->biaya_kirim;
            $nilai = (float) ($g->nilai ?? $r->nilai_muatan);
            $waktu = fn($t, $j = null) => $this->fmtDate($t) === '-' ? null
                : $this->fmtDate($t) . ($j ? ' ' . $this->fmtWaktu($j) : '');

            // alur: [judul, tanggal, keterangan]
            $alur = [
                ['Rencana kirim', $waktu($r->rencana_kirim), null],
                ['Dapat unit', $waktu($r->tanggal_dpt_unit), $r->lama_waktu_pencarian],
            ];
            foreach (self::GUDANG as $s => $nama) {
                $plan = $waktu($r->{"planning_loading{$s}"});
                $tiba = $waktu($r->{"tanggal_tiba_gudang{$s}"}, $r->{"waktu_tiba_gudang{$s}"});
                $out  = $waktu($r->{"tanggal_keluar_gudang{$s}"}, $r->{"waktu_keluar_gudang{$s}"});
                if (!$plan && !$tiba && !$out) continue;
                $alur[] = ["Tiba di {$nama}", $tiba, $plan ? "Planning {$plan}" : null];
                $alur[] = ["Keluar {$nama}", $out, $r->{"reason_gudang{$s}"}];
            }
            $alur[] = ['Tiba di customer', $waktu($r->tanggal_tiba, $r->waktu_tiba), $r->reason_tiba];
            $alur[] = ['Bongkar', $waktu($r->tanggal_bongkar, $r->waktu_bongkar), $r->reason_bongkar];

            $d->alur = $alur;
            $d->info = [
                'Armada' => $isi([
                    'Ekspedisi' => $r->ekpedisi,
                    'Mobil' => $r->mobil,
                    'No Pol' => $r->no_pol,
                    'Driver' => $r->nama_driver,
                    'Kapal' => $r->nama_kapal,
                    'ETD' => $r->etd,
                    'ETA' => $r->eta,
                ]),
                'Muatan dan biaya' => $isi([
                    'Jumlah DO' => $g->jml_do ?? 1,
                    'Qty' => $g->qty ?? $r->total_do_qty_car,
                    'Selisih qty' => ($g && (float) $g->selisih) ? (float) $g->selisih : null,
                    'Nilai muatan' => $rp($nilai),
                    'Biaya kirim' => $rp($biaya),
                    'CR' => $nilai > 0 ? number_format($biaya / $nilai * 100, 2, ',', '.') . '%' : null,
                    'Kubik' => $angka($g->kubik ?? $r->total_kubik),
                    'Tonase' => $angka($g->tonase ?? $r->total_tonase),
                ]),
                'Lainnya' => $isi([
                    'Planner' => $r->planner,
                    'PIC monitoring' => $r->pic_monitoring,
                    'Channel' => $r->dist_channel,
                    'Kota' => $r->kota,
                    'Route' => $r->route,
                    'Estimasi tiba' => $waktu($r->estimasi_tiba),
                    'Remarks' => $r->remarks,
                ]),
            ];
            return $d;
        });
    }

    /** sekali jalan, untuk data yang sudah terlanjur nyangkut */
    public function pindahkanSemuaAwal(): int
    {
        return DB::table('shipment_awal')->whereNull('pindah_at')->whereNotNull('tanggal_dpt_unit')
            ->distinct()->pluck('no_shipment')
            ->sum(fn($no) => $this->pindahkanAwal((string) $no));
    }
    private function multiInput(Request $request, string ...$keys): array
    {
        foreach ($keys as $key) {
            $vals = array_values(array_filter(
                (array) $request->input($key, []),
                fn($v) => $v !== null && $v !== ''
            ));
            if (!empty($vals)) return $vals;
        }
        return [];
    }

    private function cleanTime($value): ?string
    {
        $value = trim((string) $value);
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value) ? $value : null;
    }

    /** Validasi isian. $old = data lama saat update (null = data baru). $ketat=false untuk autosave. */
    private function cekInput(Request $request, bool $ketat = true, $old = null): array
    {
        $err = [];

        // #5 No Shipment kosong
        if (trim((string) $request->no_shipment) === '') {
            if ($old === null) {
                $err[] = 'No Shipment wajib diisi untuk data baru.';
            } elseif (trim((string) $old->no_shipment) !== '') {
                $err[] = 'No Shipment tidak boleh dikosongkan, karena akan melepas semua tujuan dari shipment ini.';
            }
        }

        // #6 Lead Time
        $lt = $request->input('transport_lead_time');
        if ($lt !== null && $lt !== '' && (!is_numeric($lt) || $lt < 0)) {
            $err[] = "Lead Time harus angka 0 atau lebih (diisi: {$lt}).";
        }

        // #1 tanggal: tahun 4 digit dan tanggal nyata
        $cekTgl = function ($v, $label) use (&$err) {
            if ($v === null || $v === '') return;
            $ok = preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m)
                && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                && $m[1] >= 2020 && $m[1] <= 2100;
            if (!$ok) $err[] = "{$label}: tanggal tidak valid ({$v}). Tahun harus 4 digit, contoh 2026.";
        };

        $cekTgl($request->input('tanggal_naik_logistik'), 'Tanggal Naik');
        $cekTgl($request->input('rencana_kirim'), 'Rencana Kirim');
        $cekTgl($request->input('tanggal_dpt_unit'), 'Tanggal Dapat Unit');

        foreach (self::GUDANG as $s => $nama) {
            $plan    = $request->input("planning_loading{$s}");
            $tiba    = $request->input("tanggal_tiba_gudang{$s}");
            $keluar  = $request->input("tanggal_keluar_gudang{$s}");
            $wTiba   = $request->input("waktu_tiba_gudang{$s}");
            $wKeluar = $request->input("waktu_keluar_gudang{$s}");

            $cekTgl($plan,   "Planning Loading {$nama}");
            $cekTgl($tiba,   "Tanggal Tiba {$nama}");
            $cekTgl($keluar, "Tanggal Keluar {$nama}");

            // #1 jam
            foreach ([[$wTiba, 'Jam Tiba'], [$wKeluar, 'Jam Keluar']] as [$w, $label]) {
                if (trim((string) $w) !== '' && $this->cleanTime($w) === null) {
                    $err[] = "{$label} {$nama} harus format HH:MM, contoh 08:30 (diisi: {$w}).";
                }
            }

            if ($tiba && $keluar) {
                $a = strtotime(date('Y-m-d', strtotime($tiba))   . ' ' . ($this->cleanTime($wTiba)   ?: '00:00:00'));
                $b = strtotime(date('Y-m-d', strtotime($keluar)) . ' ' . ($this->cleanTime($wKeluar) ?: '00:00:00'));

                if ($b < $a) {                                                          // #2
                    $err[] = "Gudang {$nama}: waktu keluar lebih awal dari waktu tiba.";
                } elseif (
                    $ketat && $this->hitungGudang($tiba, $wTiba, $keluar, $wKeluar)['delay']
                    && trim((string) $request->input("reason_gudang{$s}")) === ''
                ) {    // #4
                    $err[] = "Gudang {$nama}: Delay (lebih dari 24 jam), Reason Gudang wajib diisi.";
                }
            }

            if ($ketat && $keluar && !$tiba) {                                          // #3
                $err[] = "Gudang {$nama}: Tanggal Keluar diisi tapi Tanggal Tiba masih kosong.";
            }
        }

        return $err;
    }

    /** #8: kolom harus ada di DB (dan di $fillable kalau lewat create()) */
    private function cekKolom(array $keys, bool $cekFillable = false): array
    {
        $err    = [];
        // daftar kolom di-cache: Schema::getColumnListing() itu query ke information_schema
        $kolom  = Cache::remember('planner.columns', 3600, fn() => Schema::getColumnListing('logistik_pengiriman'));
        $hilang = array_diff($keys, $kolom);

        if ($hilang) {
            // mungkin baru migrasi: cek ulang sekali tanpa cache sebelum menolak
            $kolom  = Schema::getColumnListing('logistik_pengiriman');
            Cache::put('planner.columns', $kolom, 3600);
            $hilang = array_diff($keys, $kolom);
        }

        if ($hilang) {
            $err[] = 'Kolom belum ada di database: ' . implode(', ', $hilang) . '. Hubungi admin untuk menjalankan migrasi.';
        }

        if ($cekFillable) {
            $fill  = (new LogistikPengiriman)->getFillable();
            $tolak = $fill ? array_diff($keys, $fill) : [];
            if ($tolak) {
                $err[] = 'Kolom belum didaftarkan di $fillable model: ' . implode(', ', $tolak) . '. Hubungi admin.';
            }
        }
        return $err;
    }

    /** #5: scope update aman. Shipment kosong -> hanya baris itu sendiri (by id). */
    private function shipmentScope($q, $old, $newNoShipment)
    {
        $ships = array_values(array_unique(array_filter(
            [trim((string) $old->no_shipment), trim((string) $newNoShipment)],
            'strlen'
        )));

        return $ships ? $q->whereIn('no_shipment', $ships) : $q->where('id', $old->id);
    }

    /** JSON untuk autosave, flash + redirect untuk form biasa */
    private function gagal(Request $request, array $errors, int $status = 422, string $title = 'Data gagal disimpan')
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'title' => $title, 'errors' => $errors], $status);
        }
        return back()->withInput()->with('save_error', ['title' => $title, 'errors' => $errors]);
    }

    /** #9: terjemahkan error database jadi kalimat yang bisa dibaca */
    private function pesanDb(\Throwable $e): string
    {
        $kode = $e instanceof \Illuminate\Database\QueryException ? ($e->errorInfo[0] ?? '') : '';
        $msg  = $e->getMessage();

        if (preg_match("/Incorrect (?:datetime|date|integer|decimal) value: '([^']*)' for column '([^']+)'/", $msg, $m)) {
            return 'Kolom ' . ucwords(str_replace('_', ' ', $m[2])) . " berisi nilai yang salah: '{$m[1]}'. Untuk tanggal, pastikan tahun 4 digit (contoh 2026).";
        }
        if (preg_match("/Data too long for column '([^']+)'/", $msg, $m)) {
            return 'Isian ' . ucwords(str_replace('_', ' ', $m[1])) . ' terlalu panjang. Persingkat lalu simpan lagi.';
        }
        if (preg_match("/Unknown column '([^']+)'/", $msg, $m)) {
            return "Kolom {$m[1]} belum ada di database. Hubungi admin untuk menjalankan migrasi.";
        }

        return match (true) {
            $kode === '40001' => 'Data sedang dipakai user lain. Coba simpan lagi.',
            default           => 'Terjadi kesalahan di server. Hubungi admin. (kode: ' . ($kode ?: $e->getCode()) . ')',
        };
    }

    /**
     * =====================================================
     * ENDPOINT SERVER-SIDE UNTUK DATATABLES
     * Hanya ambil & render baris yang benar-benar tampil.
     * =====================================================
     */
    public function dataAjax(Request $request)
    {
        $draw        = (int) $request->input('draw', 1);
        $start       = max(0, (int) $request->input('start', 0));
        $length      = (int) $request->input('length', 10);
        $length      = $length > 0 ? min($length, 200) : 25;
        $searchValue = trim((string) $request->input('search.value', ''));
        $periode = $this->periodeKey($request);

        // GROUP BY hanya untuk periode yang dipilih (dulu seluruh tabel, semua periode, di setiap request)
        $repScope = fn($q) => $q->whereIn('id', function ($sub) use ($request) {
            $sub->from('logistik_pengiriman')->selectRaw('MIN(id)');
            $this->filterPeriode($sub, $request);
            $sub->groupByRaw(self::GROUP_KEY);
        });

        $baseQuery = $repScope(LogistikPengiriman::query());
        $this->filterPeriode($baseQuery, $request);

        $totalRecords = Cache::remember(
            $this->totalKey($periode),
            self::CACHE_TOTAL,
            fn() => $this->filterPeriode($repScope(LogistikPengiriman::query()), $request)->count()
        );
        $adaFilter = false;

        if ($vals = $this->multiInput($request, 'planner_filter')) {
            $baseQuery->whereIn('planner', $vals);
            $adaFilter = true;
        }
        if ($vals = $this->multiInput($request, 'area_filter')) {
            $baseQuery->whereIn('area', $vals);
            $adaFilter = true;
        }
        if ($vals = $this->multiInput($request, 'dist_channel_filter')) {
            $baseQuery->whereIn('dist_channel', $vals);
            $adaFilter = true;
        }
        if ($request->filled('tanggal_shipment_filter')) {
            $baseQuery->whereDate('tanggal_shipment', $request->input('tanggal_shipment_filter'));
            $adaFilter = true;
        }
        if ($request->filled('tgl_dari') && $request->filled('tgl_sampai')) {
            $baseQuery->whereDate('tanggal_shipment', '>=', $request->input('tgl_dari'))
                ->whereDate('tanggal_shipment', '<=', $request->input('tgl_sampai'));
            $adaFilter = true;
        }
        if ($searchValue !== '') {
            $baseQuery->where(function ($q) use ($searchValue) {
                foreach (
                    [
                        'no_shipment',
                        'tujuan',
                        'planner',
                        'area',
                        'dist_channel',
                        'ekpedisi',
                        'nama_driver',
                        'no_pol',
                        'mobil'
                    ] as $col
                ) {
                    $q->orWhere($col, 'like', "%{$searchValue}%");
                }
            });
            $adaFilter = true;
        }

        $recordsFiltered = $adaFilter ? (clone $baseQuery)->count() : $totalRecords;

        $rows = (clone $baseQuery)
            ->orderByRaw($this->selesaiGudangSql() . ' ASC')
            ->orderBy('tanggal_shipment', 'ASC')
            ->orderByRaw('CAST(no_shipment AS UNSIGNED) ASC')
            ->orderBy('id', 'ASC')
            ->skip($start)
            ->take($length)
            ->get();

        $groupAgg = $this->plannerGroupAgg($rows);
        $shipOpt  = $this->optimalPerShipment($groupAgg);

        $lists  = array_fill_keys([
            'reasonGudangList',
            'routeList',
            'pulauList',
            'areas',
            'distChannelList',
            'ekpedisiList',
            'mobilList',
            'reasonOptimalList',
        ], []);
        $bloker = SpvPlannerController::lockUrutanAktif() ? $this->blokerMap() : []; // global, tidak ikut filter, jadi lock tetap benar

        $data = [];
        foreach ($rows as $r) {
            $r->jml_do = 1;
            $g = $groupAgg[$r->no_shipment . '|' . ($r->tujuan ?? '')] ?? null;

            if ($g && trim((string) $r->no_shipment) !== '') {
                $this->applyGroupTotals($r, $g, $shipOpt);
            }

            $pesanKunci = $this->pesanBlokirBaris($r, $bloker);
            $cols = $this->renderRowColumns($r, $lists);

            if ($pesanKunci) {
                $last = array_pop($cols);   // kolom Hapus jangan ikut di-disable
                $cols = array_map(fn($c) => is_string($c)
                    ? str_replace(['<input ', '<select '], ['<input disabled ', '<select disabled '], $c)
                    : $c, $cols);
                $cols[] = $last;
                $cols[0] .= '<div class="badge red" title="' . e($pesanKunci) . '">🔒 Isi tanggal Shipment Sebelumnya</div>';
            }

            $data[] = $cols;
        }

        return response()->json([
            'draw'            => $draw,
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
            'lockAktif'       => SpvPlannerController::lockUrutanAktif(),
        ]);
    }
    /** 1 = keluar gudang di gudang terakhir yang terisi masih kosong */
    private function lastKeluarKosongSql(): string
    {
        $f = fn($c) => "NULLIF(TRIM({$c}), '') IS NOT NULL";
        $e = fn($c) => "NULLIF(TRIM({$c}), '') IS NULL";

        $sql = 'CASE ';
        foreach (array_reverse($this->gudangSuffixes()) as $s) {
            $sql .= 'WHEN (' . $f("planning_loading{$s}")
                . ' OR ' . $f("tanggal_tiba_gudang{$s}")
                . ' OR ' . $f("tanggal_keluar_gudang{$s}")
                . ') THEN (' . $e("tanggal_keluar_gudang{$s}") . ') ';
        }
        return $sql . 'ELSE 1 END';
    }

    /** [SQL tiba gudang terakhir, SQL planning gudang yang sama] */
    private function lastTibaPlanningSql(): array
    {
        $suffix = $this->gudangSuffixes();
        $tiba   = array_map(fn($s) => "tanggal_tiba_gudang{$s}", $suffix);
        $plan   = array_map(fn($s) => "planning_loading{$s}", $suffix);

        $greatest = 'GREATEST(' . implode(',', array_map(
            fn($c) => "COALESCE({$c},'1900-01-01')",
            $tiba
        )) . ')';

        $whenT = $whenP = '';
        foreach (array_reverse(array_keys($tiba)) as $i) {
            $cond = $i === 0
                ? "{$tiba[0]} IS NOT NULL"
                : "{$tiba[$i]} IS NOT NULL AND {$tiba[$i]} = {$greatest}";
            $whenT .= "WHEN {$cond} THEN {$tiba[$i]} ";
            $whenP .= "WHEN {$cond} THEN {$plan[$i]} ";
        }

        return ["CASE {$whenT} ELSE NULL END", "CASE {$whenP} ELSE NULL END"];
    }


    private function repQuery()
    {
        $q = DB::table('logistik_pengiriman')->whereIn('id', function ($sub) {
            $sub->from('logistik_pengiriman')->selectRaw('MIN(id)')->groupByRaw(self::GROUP_KEY);
        });

        return $this->sembunyikanAwal($q);
    }

    private function repShipment()
    {
        // disaring di subquery, supaya tujuan lain di shipment yang sama tetap terhitung
        $sub = $this->sembunyikanAwal(DB::table('logistik_pengiriman'))
            ->selectRaw('MIN(id) AS id')
            ->groupByRaw("COALESCE(no_shipment,'')");

        return DB::table('logistik_pengiriman as l')->joinSub($sub, 'r', 'r.id', '=', 'l.id');
    }

    private function filterPeriode($q, Request $request)
    {
        $this->sembunyikanAwal($q);

        $list = $this->periodeList($request->input('periode'));
        if ($list === null) return $q;

        return $q->where(function ($w) use ($list) {
            $real = array_values(array_diff($list, ['__KOSONG__']));
            if ($real) {
                $w->whereIn('periode_shipment', $real);
            }
            if (in_array('__KOSONG__', $list, true)) {
                $w->orWhereRaw("COALESCE(NULLIF(TRIM(periode_shipment),''),'') = ''");
            }
        });
    }
    // private function selesaiGudangSql(): string
    // {
    //     $f = fn($c) => "NULLIF(TRIM({$c}), '') IS NOT NULL";
    //     $e = fn($c) => "NULLIF(TRIM({$c}), '') IS NULL";

    //     $menggantung = [];
    //     foreach ($this->gudangCycles() as [$p, $t, $k]) {
    //         $menggantung[] = '((' . $f($p) . ' OR ' . $f($t) . ') AND ' . $e($k) . ')';
    //     }

    //     $adaKeluar = '(' . implode(' OR ', array_map(
    //         fn($s) => $f("tanggal_keluar_gudang{$s}"), $this->gudangSuffixes()
    //     )) . ')';

    //     return "CASE WHEN {$adaKeluar} AND NOT (" . implode(' OR ', $menggantung) . ") THEN 1 ELSE 0 END";
    // }

    /**
     * Bangun 1 baris (array kolom, index harus sinkron dengan
     * thead di data_planner.blade.php) dalam bentuk HTML string.
     *
     * PERFORMA: <select> hanya memuat option yang sedang terpilih.
     * Daftar option lengkap diisi di browser saat select diklik (lihat JS di Blade),
     * jadi HTML 25 baris x 9 select jauh lebih kecil.
     */
    private function renderRowColumns($r, array $lists)
    {
        $id = $r->id;
        $formAttr = 'form="form-update-' . $id . '"';

        $dateInput = function ($name, $value) use ($formAttr) {
            $val = $value ? date('Y-m-d', strtotime($value)) : '';
            return '<input type="date" ' . $formAttr . ' name="' . $name . '" value="' . e($val) . '">';
        };

        $timeInput = function ($name, $value) use ($formAttr) {
            $val = $value ? substr($value, 0, 5) : '';   // 08:30:00 -> 08:30
            return '<input type="text" ' . $formAttr . ' name="' . $name . '" class="input-jam" '
                . 'placeholder="HH:MM" maxlength="5" inputmode="numeric" autocomplete="off" value="' . e($val) . '">';
        };

        $dateTimeInput = function ($dateName, $dateVal, $timeName, $timeVal) use ($dateInput, $timeInput) {
            return $dateInput($dateName, $dateVal) . '<br>' . $timeInput($timeName, $timeVal);
        };

        $formattedPersen = function ($angka) {
            if ($angka === null || $angka === '') return '';
            return number_format((float) $angka, 2, ',', '.') . '%';
        };

        $textInput = function ($name, $value, $extraClass = '') use ($formAttr) {
            return '<input type="text" ' . $formAttr . ' name="' . $name . '" class="' . $extraClass . '" value="' . e($value) . '">';
        };

        $fmtDec = fn($v) => ($v === null || $v === '')
            ? '' : rtrim(rtrim(number_format((float) $v, 4, ',', ''), '0'), ',');

        $roInput = fn($name, $value, $cls = '') =>
        '<input type="text" ' . $formAttr . ' name="' . $name . '" class="' . $cls . '" readonly '
            . 'style="background:#f1f5f9;" value="' . e($value) . '">';

        // select ringan: hanya option terpilih. $options sengaja tidak dipakai (diisi lazy di browser).
        $buildSelect = function ($name, $selected, $options, $extraClass = '', $required = false) use ($formAttr) {
            $sel  = (string) $selected;
            $html = '<select ' . $formAttr . ' name="' . $name . '" class="' . $extraClass . ' select2-row">';
            $html .= '<option value="">-- Pilih --</option>';
            if ($sel !== '') {
                $html .= '<option value="' . e($sel) . '" selected>' . e($sel) . '</option>';
            }
            return $html . '</select>';
        };

        // ===== Status Mobil =====
        if (!empty($r->tanggal_dpt_unit)) {
            $statusMobilHtml = '<span class="badge-status bg-success text-white">SUDAH DAPAT</span>';
        } else {
            $statusMobilHtml = '<span class="badge-status bg-danger text-white">BELUM DAPAT</span>';
        }

        // ===== SLA Dapat Mobil =====
        if ($r->rencana_kirim && $r->tanggal_dpt_unit) {
            $area = strtoupper(trim($r->area ?? ''));
            $rencana = strtotime(date('Y-m-d', strtotime($r->rencana_kirim)));
            $dptUnit = strtotime(date('Y-m-d', strtotime($r->tanggal_dpt_unit)));
            $selisihHari = floor(($dptUnit - $rencana) / 86400);

            if (in_array($area, ['JABODEBEK', 'JABODETABEK', 'BANTEN'])) {
                $batasHari = 0;
            } elseif (in_array($area, ['JAWA_BARAT', 'JAWA BARAT'])) {
                $batasHari = 1;
            } else {
                $batasHari = 2;
            }

            $text = $selisihHari > $batasHari ? 'H+' . ($selisihHari - $batasHari) : 'Sesuai SLA';
            $slaMobilHtml = '<span class="badge-status ' . (str_contains($text, 'H+') ? 'bg-danger text-white' : 'bg-success text-white') . '">' . $text . '</span>';
        } else {
            $slaMobilHtml = '<span class="badge-status bg-secondary text-white">-</span>';
        }

        // ===== Kelengkapan Data (5 field wajib) =====
        $requiredFields = [
            'mobil'       => 'Mobil',
            'ekpedisi'    => 'Ekspedisi',
            'route'       => 'Route',
            'nama_driver' => 'Nama Driver',
            'no_pol'      => 'No Pol',
        ];
        $missing = [];
        foreach ($requiredFields as $col => $label) {
            if (trim((string) ($r->$col ?? '')) === '') {
                $missing[] = $label;
            }
        }
        if (count($missing) === 0) {
            $kelengkapanHtml = '<span class="badge completeness-badge green" title="Data lengkap">✅ Lengkap</span>';
        } else {
            $emptyCount = count($missing);
            $cls = $emptyCount === 1 ? 'yellow' : ($emptyCount <= 3 ? 'orange' : 'red');
            $text = '❌ ' . implode(', ', $missing);
            $kelengkapanHtml = '<span class="badge completeness-badge ' . $cls . '" title="' . e($text) . '">' . e($text) . '</span>';
        }

        $formattedRupiah = function ($angka) {
            if (!$angka) return '';
            $stringMurni = explode('.', (string) $angka)[0];
            $angkaMurni = preg_replace('/[^0-9]/', '', $stringMurni);
            return $angkaMurni ? 'Rp ' . number_format((float) $angkaMurni, 0, ',', '.') : '';
        };

        $tanggalImportText = $r->create_tgl ? \Carbon\Carbon::parse($r->create_tgl)->format('d/m/Y H:i') : '-';

        $hiddenForm = '<form class="d-none" id="form-update-' . $id . '" action="' . route('planner.update', $id) . '" method="POST">'
            . csrf_field() . method_field('PUT') . '</form>';

        $cols = [
            // 0
            $hiddenForm . $tanggalImportText,
            // 1
            $textInput('planner', $r->planner),
            // 2 no shipment
            '<span class="fw-medium">' . e($r->no_shipment) . '</span>'
                . '<input type="hidden" ' . $formAttr . ' name="no_shipment" value="' . e($r->no_shipment) . '">',
            // 3 tanggal shipment (hanya tampil, tidak bisa diedit)
            '<span class="fw-medium">' . ($r->tanggal_shipment ? date('d-m-Y', strtotime($r->tanggal_shipment)) : '-') . '</span>',

            // tanggal umum
            $dateInput('tanggal_naik_logistik', $r->tanggal_naik_logistik),
            $dateInput('rencana_kirim', $r->rencana_kirim),
            $dateInput('tanggal_dpt_unit', $r->tanggal_dpt_unit),

            // KACS
            $dateInput('planning_loading', $r->planning_loading),
            $dateTimeInput('tanggal_tiba_gudang',   $r->tanggal_tiba_gudang,   'waktu_tiba_gudang',   $r->waktu_tiba_gudang),
            $dateTimeInput('tanggal_keluar_gudang', $r->tanggal_keluar_gudang, 'waktu_keluar_gudang', $r->waktu_keluar_gudang),
            $buildSelect('reason_gudang', $r->reason_gudang, $lists['reasonGudangList'], 'row-reason-gudang'),

            // SENTUL
            $dateInput('planning_loading_2', $r->planning_loading_2),
            $dateTimeInput('tanggal_tiba_gudang_2',   $r->tanggal_tiba_gudang_2,   'waktu_tiba_gudang_2',   $r->waktu_tiba_gudang_2),
            $dateTimeInput('tanggal_keluar_gudang_2', $r->tanggal_keluar_gudang_2, 'waktu_keluar_gudang_2', $r->waktu_keluar_gudang_2),
            $buildSelect('reason_gudang_2', $r->reason_gudang_2, $lists['reasonGudangList'], 'row-reason-gudang'),

            // CCIE
            $dateInput('planning_loading_3', $r->planning_loading_3),
            $dateTimeInput('tanggal_tiba_gudang_3',   $r->tanggal_tiba_gudang_3,   'waktu_tiba_gudang_3',   $r->waktu_tiba_gudang_3),
            $dateTimeInput('tanggal_keluar_gudang_3', $r->tanggal_keluar_gudang_3, 'waktu_keluar_gudang_3', $r->waktu_keluar_gudang_3),
            $buildSelect('reason_gudang_3', $r->reason_gudang_3, $lists['reasonGudangList'], 'row-reason-gudang'),

            // P5
            $dateInput('planning_loading_4', $r->planning_loading_4),
            $dateTimeInput('tanggal_tiba_gudang_4',   $r->tanggal_tiba_gudang_4,   'waktu_tiba_gudang_4',   $r->waktu_tiba_gudang_4),
            $dateTimeInput('tanggal_keluar_gudang_4', $r->tanggal_keluar_gudang_4, 'waktu_keluar_gudang_4', $r->waktu_keluar_gudang_4),
            $buildSelect('reason_gudang_4', $r->reason_gudang_4, $lists['reasonGudangList'], 'row-reason-gudang'),

            // FIFATEX
            $dateInput('planning_loading_5', $r->planning_loading_5),
            $dateTimeInput('tanggal_tiba_gudang_5',   $r->tanggal_tiba_gudang_5,   'waktu_tiba_gudang_5',   $r->waktu_tiba_gudang_5),
            $dateTimeInput('tanggal_keluar_gudang_5', $r->tanggal_keluar_gudang_5, 'waktu_keluar_gudang_5', $r->waktu_keluar_gudang_5),
            $buildSelect('reason_gudang_5', $r->reason_gudang_5, $lists['reasonGudangList'], 'row-reason-gudang'),

            // tujuan
            '<span class="fw-medium">' . e($r->tujuan) . '</span>'
                . '<input type="hidden" ' . $formAttr . ' name="tujuan" value="' . e($r->tujuan) . '">',
            // route (required)
            $buildSelect('route', $r->route, $lists['routeList'], 'row-route'),
            // pulau
            $buildSelect('pulau', $r->pulau, $lists['pulauList'], 'row-pulau'),
            // area
            $buildSelect('area', $r->area, $lists['areas'], 'row-area'),
            // via kirim
            $textInput('via_kirim', $r->via_kirim),
            // dist channel
            $buildSelect('dist_channel', $r->dist_channel, $lists['distChannelList'], 'row-dist-channel'),
            // kategori ekspedisi
            $textInput('kategori_ekspedisi', $r->kategori_ekspedisi),
            // ekpedisi (required)
            $buildSelect('ekpedisi', $r->ekpedisi, $lists['ekpedisiList'], 'row-ekpedisi'),
            // lead time
            $textInput('transport_lead_time', $r->transport_lead_time),
            // nama driver (required)
            $textInput('nama_driver', $r->nama_driver),
            // no pol (required)
            $textInput('no_pol', $r->no_pol),
            // mobil (required)
            $buildSelect('mobil', $r->mobil, $lists['mobilList'], 'row-mobil'),
            // total qty
            $roInput('total_do_qty_car', $r->total_do_qty_car),
            $roInput('nilai_muatan', $formattedRupiah($r->nilai_muatan), 'row-nilai-muatan input-rupiah'),
            $roInput('biaya_kirim',  $formattedRupiah($r->biaya_kirim),  'row-biaya-kirim input-rupiah'),

            // cr
            '<input type="text" ' . $formAttr . ' name="cr" class="row-cr" readonly style="background:#f1f5f9;color:#0284c7;font-weight:600;" value="' . e(is_numeric($r->cr) ? number_format((float) $r->cr, 4) : $r->cr) . '">',
            // kubikasi: text input, diformat pakai helper
            $textInput('kubikasi', $formattedPersen($r->kubikasi), 'row-kubikasi'),
            // tonase (readonly, hasil lookup tarif)
            '<input type="text" readonly style="background:#f1f5f9;" value="' . e($r->tonase !== null ? number_format((float)$r->tonase, 2, ',', '.') . '%' : '-') . '">',

            // total kubik / tonase (manual)
            $roInput('total_kubik',  $fmtDec($r->total_kubik),  'row-total-kubikasi'),
            $roInput('total_tonase', $fmtDec($r->total_tonase), 'row-total-tonase'),

            // hasil kubik
            '<span>' . e($r->hasil_kubik !== null ? number_format((float)$r->hasil_kubik, 2, ',', '.') . '%' : '-') . '</span>',

            // hasil tonase
            '<span>' . e($r->hasil_tonase !== null ? number_format((float)$r->hasil_tonase, 2, ',', '.') . '%' : '-') . '</span>',

            // pengiriman optimal badge
            $r->pengiriman_optimal === 'OPTIMAL'
                ? '<span class="badge green">✅ Optimal</span>'
                : ($r->pengiriman_optimal ? '<span class="badge orange">⚠️ Tidak Optimal</span>' : '<span class="badge gray">-</span>'),
            $buildSelect('reason_optimal', $r->reason_optimal, $lists['reasonOptimalList'], 'row-reason-optimal'),

            // pengiriman optimal customer
            strtoupper(trim((string) $r->pengiriman_optimal_customer)) === 'OPTIMAL'
                ? '<span class="badge green">✅ Optimal</span>'
                : (trim((string) $r->pengiriman_optimal_customer) !== ''
                    ? '<span class="badge orange">⚠️ Tidak Optimal</span>'
                    : '<span class="badge gray">-</span>'),

            // reason optimal customer (sumber sama: akurasi3.reason_optimal)
            $buildSelect('reason_optimal_customer', $r->reason_optimal_customer, $lists['reasonOptimalList'], 'row-reason-optimal-customer'),

            // status mobil
            $statusMobilHtml,
            // lama waktu pencarian
            '<span class="text-primary fw-medium">' . e($r->lama_waktu_pencarian) . '</span>',
            // sla dapat mobil
            $slaMobilHtml,
            // lama / status / SLA per gudang
            ...$this->gudangCells($r, ''),
            ...$this->gudangCells($r, '_2'),
            ...$this->gudangCells($r, '_3'),
            ...$this->gudangCells($r, '_4'),
            ...$this->gudangCells($r, '_5'),
            // shipping point
            $r->route ? explode('-', trim($r->route))[0] : '-',
            // kelengkapan data
            $kelengkapanHtml,
            // hapus
            // hapus
            '<div class="btn-action">'
                . '<input type="checkbox" class="chk-row form-check-input" value="' . $id . '" title="Pilih untuk hapus massal">'
                . '<a href="' . route('planner.delete', $id) . '" data-id="' . $id . '" class="btn btn-danger btn-sm px-2 d-flex align-items-center gap-1 btn-del-row"><i class="fa-solid fa-trash"></i> Del</a>'
                . '</div>',
        ];

        // angka = posisi di $cols, diurutkan sesuai <thead> di blade
        $urutan = array_merge(
            [3, 1, 35, 2, 27],   // tgl shipment, planner, lead time, no shipment, tujuan
            range(4, 26),        // tanggal umum + 5 gudang
            range(28, 34),       // route s/d ekspedisi
            range(36, 72),       // driver s/d kelengkapan
            [0, 73]              // tanggal import, hapus
        );

        return array_map(fn($i) => $cols[$i], $urutan);
    }

    /** Filter periode_shipment. '__KOSONG__' = data yang periodenya belum diisi */
    // private function filterPeriode($q, Request $request)
    // {
    //     $list = $this->periodeList($request->input('periode'));
    //     if ($list === null) return $q;

    //     return $q->where(function ($w) use ($list) {
    //         $real = array_values(array_diff($list, ['__KOSONG__']));
    //         if ($real) {
    //             $w->whereIn('periode_shipment', $real);
    //         }
    //         if (in_array('__KOSONG__', $list, true)) {
    //             $w->orWhereRaw("COALESCE(NULLIF(TRIM(periode_shipment),''),'') = ''");
    //         }
    //     });
    // }
    /** null = semua periode. Terima "11-2026,12-2026", array, atau "__SEMUA__" */
    private function periodeList($p): ?array
    {
        $list = is_array($p) ? $p : explode(',', (string) $p);
        $list = array_values(array_unique(array_filter(
            array_map('trim', $list),
            fn($v) => $v !== ''
        )));

        return (!$list || in_array('__SEMUA__', $list, true)) ? null : $list;
    }

    /** string kunci periode (untuk cache & dikirim ke view) */
    private function periodeKey(Request $request): string
    {
        $l = $this->periodeList($request->input('periode'));
        if ($l === null) return '__SEMUA__';
        sort($l);
        return implode(',', $l);
    }

    /** Halaman pilih periode: ringkasan per periode */
    // public function pilihPeriode()
    // {
    //     $sel = $this->selesaiGudangSql();
    //     $kunci = "COALESCE(NULLIF(TRIM(periode_shipment),''),'__KOSONG__')";

    //     $periodes = $this->repQuery()
    //         ->selectRaw("{$kunci} AS periode,
    //                      COUNT(*) AS total,
    //                      SUM(CASE WHEN {$sel} = 0 THEN 1 ELSE 0 END) AS belum,
    //                      MAX(tanggal_shipment) AS terakhir")
    //         ->groupByRaw($kunci)
    //         ->orderByDesc('terakhir')
    //         ->get();

    //     return view('planner.pilih_periode', compact('periodes'));
    // }

    /** Dropdown master: jarang berubah, cache 10 menit */
    private function masterLists(): array
    {
        return Cache::remember('planner.master_lists', 600, function () {
            $d = fn($t, $c) => DB::table($t)->whereNotNull($c)->where($c, '!=', '')
                ->distinct()->orderBy($c)->pluck($c);
            return [
                'tujuanList'        => $d('tujuanfillterr', 'tujuan'),
                'pulauList'         => $d('tujuanfillterr', 'pulau'),
                'areas'             => $d('tujuanfillterr', 'area'),
                'distChannelList'   => $d('tujuanfillterr', 'dist_channel'),
                'ekpedisiList'      => $d('tarif_pengiriman', 'ekpedisi'),
                'mobilList'         => $d('tarif_pengiriman', 'mobil'),
                'routeList'         => $d('tarif_pengiriman', 'route'),
                'reasonOptimalList' => $d('akurasi3', 'reason_optimal'),
                'reasonGudangList'  => $d('akurasi3', 'reason_gudang'),
            ];
        });
    }

    private function gudangCells($r, string $s): array
    {
        $n    = $s === '' ? 1 : (int) ltrim($s, '_');
        $info = $this->hitungGudang(
            $r->{'tanggal_tiba_gudang' . $s},
            $r->{'waktu_tiba_gudang' . $s},
            $r->{'tanggal_keluar_gudang' . $s},
            $r->{'waktu_keluar_gudang' . $s}
        );

        if (!$info) {
            $durasi = '-';
            $status = '<span class="badge gray">-</span>';
            $sla    = '<span class="badge bg-secondary">-</span>';
        } else {
            $durasi = e($info['text']);
            $status = $info['delay']
                ? '<span class="badge red">Delay</span>'
                : '<span class="badge green">On Time</span>';
            $sla = $info['delay']
                ? '<span class="badge red">H+' . $info['hari'] . '</span>'
                : '<span class="badge bg-success">Sesuai SLA</span>';
        }

        return [
            '<span class="g' . $n . '-durasi">' . $durasi . '</span>',
            '<span class="g' . $n . '-status">' . $status . '</span>',
            '<span class="g' . $n . '-sla">'    . $sla    . '</span>',
        ];
    }

    private function cariKapasitasTarif($route, $mobil, $ekpedisi = null)
    {
        if (!$route || !$mobil) {
            return ['kubikasi' => null, 'tonase' => null];
        }

        $normalize = function ($v) {
            if (!$v) return '';
            $v = str_replace("\xc2\xa0", ' ', $v);
            $v = preg_replace('/\s*-\s*/', '-', $v);
            $v = preg_replace('/\s+/', ' ', trim($v));
            return mb_strtolower($v);
        };

        $routeKey    = $normalize($route);
        $mobilKey    = $normalize($mobil);
        $ekpedisiKey = $ekpedisi ? $normalize($ekpedisi) : '';

        $candidates = DB::table('tarif_pengiriman')
            ->whereNotNull('route')
            ->whereNotNull('mobil')
            ->get()
            ->filter(fn($t) => $normalize($t->route) === $routeKey);

        if ($candidates->isEmpty()) {
            return ['kubikasi' => null, 'tonase' => null];
        }

        $match = null;

        if ($ekpedisiKey !== '') {
            $match = $candidates->first(function ($t) use ($normalize, $ekpedisiKey, $mobilKey) {
                return $normalize($t->ekpedisi) === $ekpedisiKey
                    && str_starts_with($normalize($t->mobil), $mobilKey);
            });
        }

        if (!$match) {
            $match = $candidates->first(fn($t) => str_starts_with($normalize($t->mobil), $mobilKey));
        }

        return [
            'kubikasi' => $match->kubikasi ?? null,
            'tonase'   => $match->tonase ?? null,
        ];
    }

    private function statusOptimal($hasilKubik, $hasilTonase): ?string
    {
        if ($hasilKubik === null && $hasilTonase === null) return null;

        return (($hasilKubik ?? 0) >= 85 || ($hasilTonase ?? 0) >= 85)
            ? 'OPTIMAL'
            : 'TIDAK OPTIMAL';
    }

    /** Status optimal per no_shipment: hasil_kubik & hasil_tonase semua grup (tujuan) dijumlah dulu */
    private function optimalPerShipment(array $groupAgg): array
    {
        $k = [];
        $t = [];

        foreach ($groupAgg as $g) {
            $h  = $this->hitungHasilOptimal($g->sum_kubik, $g->kap_kubik, $g->sum_tonase, $g->kap_tonase);
            $no = $g->no_shipment;

            if ($h['hasil_kubik']  !== null) $k[$no] = ($k[$no] ?? 0) + $h['hasil_kubik'];
            if ($h['hasil_tonase'] !== null) $t[$no] = ($t[$no] ?? 0) + $h['hasil_tonase'];
        }

        $out = [];
        foreach (array_unique(array_merge(array_keys($k), array_keys($t))) as $no) {
            $out[$no] = $this->statusOptimal($k[$no] ?? null, $t[$no] ?? null);
        }
        return $out;
    }

    private function hitungHasilOptimal($totalKubik, $kubikasi, $totalTonase, $tonase)
    {
        $hasilKubik  = null;
        $hasilTonase = null;

        if ($kubikasi !== null && (float) $kubikasi > 0 && $totalKubik !== null) {
            $hasilKubik = round(((float) $totalKubik / (float) $kubikasi) * 100, 2);
        }

        if ($tonase !== null && (float) $tonase > 0 && $totalTonase !== null) {
            $hasilTonase = round(((float) $totalTonase / (float) $tonase) * 100, 2);
        }

        $pengirimanOptimal = $this->statusOptimal($hasilKubik, $hasilTonase);

        return [
            'hasil_kubik'         => $hasilKubik,
            'hasil_tonase'        => $hasilTonase,
            'pengiriman_optimal'  => $pengirimanOptimal,
        ];
    }

    private function cleanDecimalPlanner($value): ?float
    {
        if ($value === null || $value === '' || $value === '-') return null;

        if (is_numeric($value)) return (float) $value;

        $value = trim((string) $value);

        if (preg_match('/^\d+,\d+$/', $value)) {
            $value = str_replace(',', '.', $value);
        } else {
            $value = str_replace(',', '', $value);
        }

        return is_numeric($value) ? (float) $value : null;
    }

    /**
     * =====================================================
     * ALERT CONTROL (ringkasan field kosong)
     * =====================================================
     */
    /**
     * =====================================================
     * ALERT CONTROL
     * Shipment yang belum diinput sampai tanggal keluar gudang terakhir.
     * Gudang dianggap terpakai kalau planning / tiba / keluar-nya terisi,
     * dan setiap gudang terpakai wajib punya tanggal tiba + keluar.
     * =====================================================
     */
    public function alerts(Request $request)
    {
        $q = DB::table('logistik_pengiriman')
            ->whereRaw("TRIM(COALESCE(no_shipment,'')) <> ''");

        $this->filterPeriode($q, $request);

        if ($vals = $this->multiInput($request, 'planner_filter')) {
            $q->whereIn('planner', $vals);
        }
        if ($vals = $this->multiInput($request, 'area_filter')) {
            $q->whereIn('area', $vals);
        }
        if ($vals = $this->multiInput($request, 'dist_channel_filter')) {
            $q->whereIn('dist_channel', $vals);
        }
        $lastUpdate = (clone $q)
            ->whereRaw("TRIM(COALESCE(planner,'')) <> ''")
            ->selectRaw('TRIM(planner) AS planner, MAX(updated_at) AS last_update')
            ->groupByRaw('TRIM(planner)')
            ->orderByDesc('last_update')
            ->get()
            ->map(function ($r) {
                $t = $r->last_update ? \Carbon\Carbon::parse($r->last_update) : null;
                return [
                    'planner' => $r->planner,
                    'waktu'   => $t ? $t->format('d-m-Y H:i') : '-',
                    'lalu'    => $t ? $t->locale('id')->diffForHumans() : 'Belum pernah',
                    'lama'    => !$t || $t->lt(now()->subDay()),   // merah kalau > 24 jam
                ];
            });

        $kolom = ['id', 'no_shipment', 'tujuan', 'tanggal_shipment'];
        foreach ($this->gudangCycles() as $cycle) {
            $kolom = array_merge($kolom, $cycle);
        }

        $filled = fn($v) => trim((string) $v) !== '';

        $alerts         = [];
        $missingSummary = [];

        // grup per no_shipment + tujuan
        // grup per no_shipment saja (1 shipment = 1 alert)
        $groups = $q->get($kolom)->groupBy(
            fn($r) => trim((string) $r->no_shipment)
        );

        foreach ($groups as $group) {
            $first = $group->first();

            // gudang terakhir yang terpakai (planning / tiba / keluar terisi)
            $terakhir = null;
            foreach (self::GUDANG as $s => $nama) {
                $dipakai = $group->contains(
                    fn($r) =>
                    $filled($r->{"planning_loading{$s}"})
                        || $filled($r->{"tanggal_tiba_gudang{$s}"})
                        || $filled($r->{"tanggal_keluar_gudang{$s}"})
                );
                if ($dipakai) {
                    $terakhir = [$s, $nama];
                }
            }

            if ($terakhir === null) {
                $label = 'Belum input gudang';
            } else {
                [$s, $nama] = $terakhir;
                $sudahKeluar = $group->contains(fn($r) => $filled($r->{"tanggal_keluar_gudang{$s}"}));
                if ($sudahKeluar) continue;   // gudang terakhir sudah keluar -> lengkap
                $label = "Belum keluar {$nama}";
            }
            $tujuan = $group->map(fn($r) => trim((string) ($r->tujuan ?? '')))
                ->filter()->unique()->values();

            $labelTujuan = $tujuan->first() ?: '-';
            if ($tujuan->count() > 1) {
                $labelTujuan .= ' (+' . ($tujuan->count() - 1) . ' tujuan lain)';
            }
            $tglRaw = $group->pluck('tanggal_shipment')->filter()->min();

            $missingSummary[$label] = ($missingSummary[$label] ?? 0) + 1;
            $alerts[] = [
                'id'               => $group->min('id'),   // sama dengan baris wakil di tabel
                'shipment'         => trim((string) $first->no_shipment),
                'tujuan'           => $labelTujuan,
                'tanggal_shipment' => $tglRaw ? date('d-m-Y', strtotime($tglRaw)) : '-',
                'tgl_sort'         => $tglRaw ? date('Y-m-d', strtotime($tglRaw)) : '9999-12-31',
                'emptyCount'       => 1,
                'missing'          => [$label],
            ];
        }

        // paling lama (tanggal shipment paling awal) di atas
        usort(
            $alerts,
            fn($a, $b) =>
            [$a['tgl_sort'], (int) $a['shipment']] <=> [$b['tgl_sort'], (int) $b['shipment']]
        );
        arsort($missingSummary);

        return response()->json([
            'lastUpdate'     => $lastUpdate,
            'missingSummary' => $missingSummary,
            'alerts'         => $alerts,
        ]);
    }

    /** Dipakai migration untuk generated column */
    public function selesaiGudangExpr(): string
    {
        $f = fn($c) => "NULLIF(TRIM({$c}), '') IS NOT NULL";
        $e = fn($c) => "NULLIF(TRIM({$c}), '') IS NULL";

        $menggantung = [];
        foreach ($this->gudangCycles() as [$p, $t, $k]) {
            $menggantung[] = '((' . $f($p) . ' OR ' . $f($t) . ') AND ' . $e($k) . ')';
        }
        $adaKeluar = '(' . implode(' OR ', array_map(
            fn($s) => $f("tanggal_keluar_gudang{$s}"),
            $this->gudangSuffixes()
        )) . ')';

        return "CASE WHEN {$adaKeluar} AND NOT (" . implode(' OR ', $menggantung) . ") THEN 1 ELSE 0 END";
    }

    /**
     * Pakai kolom generated `selesai_gudang` kalau sudah ada di tabel (bisa di-index, tidak dihitung
     * ulang per baris). Isinya identik dengan selesaiGudangExpr(). Belum di-migrate -> pakai CASE lama.
     */
    private function selesaiGudangSql(): string
    {
        $adaKolom = Cache::remember(
            'planner.has_selesai_gudang',
            600,
            fn() => Schema::hasColumn('logistik_pengiriman', 'selesai_gudang')
        );

        return $adaKolom ? 'selesai_gudang' : '(' . $this->selesaiGudangExpr() . ')';
    }
    private function hitungBiayaKirimRow($totalKubik, $kubikasi, $biayaTarif): float
    {
        $biayaTarif = (float) $biayaTarif;

        if ((float) $kubikasi > 0 && (float) $totalKubik > 0) {
            return round(((float) $totalKubik / (float) $kubikasi) * $biayaTarif, 2);
        }
        return $biayaTarif;
    }

    private function cariBiayaKirimOtomatis($route, $mobil, $ekpedisi = null)
    {
        if (!$route || !$mobil) {
            return null;
        }

        $normalize = function ($v) {
            if (!$v) return '';
            $v = str_replace("\xc2\xa0", ' ', $v);
            $v = preg_replace('/\s*-\s*/', '-', $v);
            $v = preg_replace('/\s+/', ' ', trim($v));
            return mb_strtolower($v);
        };

        $routeKey    = $normalize($route);
        $mobilKey    = $normalize($mobil);
        $ekpedisiKey = $ekpedisi ? $normalize($ekpedisi) : '';

        $candidates = DB::table('tarif_pengiriman')
            ->whereNotNull('route')
            ->whereNotNull('mobil')
            ->get()
            ->filter(fn($t) => $normalize($t->route) === $routeKey);

        if ($candidates->isEmpty()) {
            return null;
        }

        if ($ekpedisiKey !== '') {
            $strict = $candidates->first(function ($t) use ($normalize, $ekpedisiKey, $mobilKey) {
                return $normalize($t->ekpedisi) === $ekpedisiKey
                    && str_starts_with($normalize($t->mobil), $mobilKey);
            });

            if ($strict) {
                return $strict->biaya_kirim;
            }
        }

        $fallback = $candidates->first(fn($t) => str_starts_with($normalize($t->mobil), $mobilKey));

        return $fallback->biaya_kirim ?? null;
    }

    private function getTibaGudangTerdekatRequest($request)
    {
        return collect(array_map(
            fn($s) => $request->{"tanggal_tiba_gudang{$s}"},
            $this->gudangSuffixes()
        ))->filter()->sort()->first();
    }

    private function getKeluarGudangInfoRequest($request)
    {
        $cycles = [];
        foreach ($this->gudangSuffixes() as $s) {
            $cycles[] = [
                'planning' => $request->{"planning_loading{$s}"},
                'tiba'     => $request->{"tanggal_tiba_gudang{$s}"},
                'keluar'   => $request->{"tanggal_keluar_gudang{$s}"},
            ];
        }

        $blocked = false;
        $keluarTimestamps = [];

        foreach ($cycles as $c) {
            $started = !empty($c['planning']) || !empty($c['tiba']);
            $selesai = !empty($c['keluar']);

            if ($started && !$selesai) {
                $blocked = true;
            }

            if ($selesai) {
                $keluarTimestamps[] = strtotime($c['keluar']);
            }
        }

        return [
            'blocked' => $blocked,
            'keluar'  => !empty($keluarTimestamps) ? max($keluarTimestamps) : null,
        ];
    }

    private function hitungSla($request)
    {
        $data = [
            'lama_waktu_pencarian' => null,
            'sla_dapat_mobil'      => null,
            'status_pengiriman'    => null,

            'lama_digudang'        => null,
            'status_gudang'        => null,
            'sla_loading'          => null,
            'lama_digudang_4' => null,
            'status_gudang_4' => null,
            'sla_loading_4' => null,
            'lama_digudang_5' => null,
            'status_gudang_5' => null,
            'sla_loading_5' => null,

            'lama_digudang_2'      => null,
            'status_gudang_2'      => null,
            'sla_loading_2'        => null,

            'lama_digudang_3'      => null,
            'status_gudang_3'      => null,
            'sla_loading_3'        => null,
        ];

        $hitungSelisih = function ($start, $end) {

            if (!$start || !$end) return null;

            $awal  = new \DateTime($start);
            $akhir = new \DateTime($end);

            if ($akhir < $awal) {
                return [
                    'text' => '0 Menit',
                    'days' => 0,
                    'hours' => 0,
                    'minutes' => 0,
                ];
            }

            $selisih = $akhir->getTimestamp() - $awal->getTimestamp();

            $days    = floor($selisih / 86400);
            $hours   = floor(($selisih % 86400) / 3600);
            $minutes = floor(($selisih % 3600) / 60);

            $text = '';

            if ($days > 0) {
                $text .= $days . ' Hari ';
            }

            if ($hours > 0) {
                $text .= $hours . ' Jam ';
            }

            $text .= $minutes . ' Menit';

            return [
                'text'    => trim($text),
                'days'    => $days,
                'hours'   => $hours,
                'minutes' => $minutes
            ];
        };

        $start = $request->rencana_kirim
            ? date('Y-m-d H:i:s', strtotime($request->rencana_kirim))
            : null;

        $end = $request->tanggal_dpt_unit
            ? date('Y-m-d H:i:s', strtotime($request->tanggal_dpt_unit))
            : null;

        $diff = $hitungSelisih($start, $end);

        $data['lama_waktu_pencarian'] = $diff['text'] ?? null;

        if ($start && $end) {

            $area = strtoupper(trim($request->area ?? ''));

            $tanggalRencana = strtotime(date('Y-m-d', strtotime($start)));
            $tanggalDptUnit = strtotime(date('Y-m-d', strtotime($end)));

            $selisihHari = floor(
                ($tanggalDptUnit - $tanggalRencana) / 86400
            );

            if (
                $area == 'JABODETABEK' ||
                $area == 'JABODEBEK' ||
                $area == 'BANTEN'
            ) {
                $batasHari = 0;
            } elseif ($area == 'JAWA_BARAT' || $area == 'JAWA BARAT') {
                $batasHari = 1;
            } else {
                $batasHari = 2;
            }

            if ($selisihHari > $batasHari) {
                $data['sla_dapat_mobil']   = 'Delay';
                $data['status_pengiriman'] = 'Terlambat';
            } else {
                $data['sla_dapat_mobil']   = 'On Time';
                $data['status_pengiriman'] = 'Sudah Dapat';
            }
        } else {
            $data['sla_dapat_mobil']   = null;
            $data['status_pengiriman'] = null;
        }

        foreach ($this->gudangSuffixes() as $s) {
            $info = $this->hitungGudang(
                $request->{'tanggal_tiba_gudang' . $s},
                $request->{'waktu_tiba_gudang' . $s},
                $request->{'tanggal_keluar_gudang' . $s},
                $request->{'waktu_keluar_gudang' . $s}
            );

            if ($info) {
                $data['lama_digudang' . $s] = $info['text'];
                $data['status_gudang' . $s] = $info['delay'] ? 'Delay' : 'On Time';
                $data['sla_loading' . $s]   = $info['delay'] ? 'H+' . $info['hari'] : 'Sesuai SLA';
            }
        }

        return $data;
    }

    public function slaOntime(Request $request)
    {
        // 1 baris per no_shipment + tujuan
        $tibaCols = array_map(fn($s) => "tanggal_tiba_gudang{$s}", $this->gudangSuffixes());

        $query = $this->repQuery()->where(function ($q) use ($tibaCols) {
            foreach ($tibaCols as $c) $q->orWhereNotNull($c);
        });
        if ($request->filled('bulan')) {
            $query->where(function ($q) use ($request, $tibaCols) {
                foreach ($tibaCols as $c) $q->orWhereMonth($c, $request->bulan);
            });
        }
        if ($request->filled('tahun')) {
            $query->where(function ($q) use ($request, $tibaCols) {
                foreach ($tibaCols as $c) $q->orWhereYear($c, $request->tahun);
            });
        }

        if ($request->filled('area')) {
            $query->where('area', $request->area);
        }

        $list = $query->get()
            ->map(function ($row) {

                $sla = $this->hitungSla($row);
                $row->lama_waktu_pencarian = $sla['lama_waktu_pencarian'];
                $row->sla_dapat_mobil      = $sla['sla_dapat_mobil'];
                $row->status_pengiriman    = $sla['status_pengiriman'];

                $gudang = [];
                $keluar = [];
                foreach ($this->gudangSuffixes() as $s) {
                    $n = $s === '' ? 1 : (int) ltrim($s, '_');
                    $row->{"lama_digudang{$s}"} = $sla["lama_digudang{$s}"];
                    $row->{"status_gudang{$s}"} = $sla["status_gudang{$s}"];
                    $row->{"sla_loading{$s}"}   = $sla["sla_loading{$s}"];
                    if (!empty($row->{"tanggal_tiba_gudang{$s}"}))   $gudang[$n] = strtotime($row->{"tanggal_tiba_gudang{$s}"});
                    if (!empty($row->{"tanggal_keluar_gudang{$s}"})) $keluar[$n] = strtotime($row->{"tanggal_keluar_gudang{$s}"});
                }
                $row->gudang_sla             = count($gudang) ? array_search(min($gudang), $gudang) : null;
                $row->gudang_keluar_terakhir = count($keluar) ? array_search(max($keluar), $keluar) : null;
                return $row;
            })
            ->values();

        $list_area = Cache::remember('planner.area_group', 600, fn() =>
        DB::table('logistik_pengiriman')
            ->select('area')
            ->whereNotNull('area')
            ->groupBy('area')
            ->orderBy('area')
            ->get());

        return view('planner.sla_ontime', compact('list', 'list_area'));
    }

    public function slaDelay(Request $request)
    {
        // 1 baris per no_shipment + tujuan
        $query = $this->repQuery()
            ->whereNotNull('rencana_kirim')
            ->whereRaw("TRIM(rencana_kirim) <> ''")
            ->whereNotNull('tanggal_dpt_unit')
            ->whereRaw("TRIM(tanggal_dpt_unit) <> ''");

        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal_naik_logistik', $request->bulan);
        }

        if ($request->filled('tahun')) {
            $query->whereYear('tanggal_naik_logistik', $request->tahun);
        }

        if ($request->filled('area')) {
            $query->where('area', $request->area);
        }

        $list = $query
            ->orderBy('tanggal_naik_logistik', 'DESC')
            ->paginate(10)
            ->withQueryString();

        $list_area = Cache::remember('planner.area_group', 600, fn() =>
        DB::table('logistik_pengiriman')
            ->select('area')
            ->whereNotNull('area')
            ->groupBy('area')
            ->orderBy('area')
            ->get());

        return view('planner.sla_delay', [
            'title' => 'SLA DELAY',
            'list' => $list,
            'list_area' => $list_area
        ]);
    }

    public function updateGudang23(Request $request)
    {
        $request->validate([
            'no_shipment' => 'required'
        ]);

        $sla = $this->hitungSla($request);

        $data = [

            'tanggal_tiba_gudang_2'   => $request->tanggal_tiba_gudang_2,
            'tanggal_keluar_gudang_2' => $request->tanggal_keluar_gudang_2,

            'tanggal_tiba_gudang_3'   => $request->tanggal_tiba_gudang_3,
            'tanggal_keluar_gudang_3' => $request->tanggal_keluar_gudang_3,

            'lama_digudang_2' => $sla['lama_digudang_2'],
            'status_gudang_2' => $sla['status_gudang_2'],
            'sla_loading_2'   => $sla['sla_loading_2'],

            'lama_digudang_3' => $sla['lama_digudang_3'],
            'status_gudang_3' => $sla['status_gudang_3'],
            'sla_loading_3'   => $sla['sla_loading_3'],

            'updated_at' => now()
        ];

        LogistikPengiriman::where(
            'no_shipment',
            $request->no_shipment
        )->update($data);

        $this->forgetCaches();

        return response()->json([
            'status' => 'success',
            'message' => 'Data Gudang 2 & Gudang 3 berhasil diupdate'
        ]);
    }

    public function summaryArea()
    {
        // 1 baris per no_shipment + tujuan, dihitung di SQL
        $summary_area = $this->repQuery()
            ->selectRaw("COALESCE(area,'') AS area, COUNT(*) AS total")
            ->groupByRaw("COALESCE(area,'')")
            ->orderByDesc('total')
            ->get();

        return view('planner.summary_area', compact('summary_area'));
    }

    private function getTibaGudangTerdekat($row)
    {
        return collect(array_map(
            fn($s) => $row->{"tanggal_tiba_gudang{$s}"},
            $this->gudangSuffixes()
        ))->filter()->sort()->values()->first();
    }

    public function armada(Request $request)
    {
        // 1 baris per no_shipment + tujuan
        $query = $this->repQuery()
            ->whereNotNull('rencana_kirim')
            ->whereRaw("TRIM(rencana_kirim) <> ''")
            ->whereNotNull('tanggal_dpt_unit')
            ->whereRaw("TRIM(tanggal_dpt_unit) <> ''");

        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal_naik_logistik', $request->bulan);
        }

        if ($request->filled('tahun')) {
            $query->whereYear('tanggal_naik_logistik', $request->tahun);
        }

        $logistik = $query
            ->orderBy('tanggal_naik_logistik', 'DESC')
            ->get()
            ->map(function ($row) {

                if ($row->rencana_kirim && $row->tanggal_dpt_unit) {

                    $awal = new \DateTime(
                        date('Y-m-d H:i:s', strtotime($row->rencana_kirim))
                    );

                    $akhir = new \DateTime(
                        date('Y-m-d H:i:s', strtotime($row->tanggal_dpt_unit))
                    );

                    $awalCek  = (clone $awal)->setTime(0, 0, 0);
                    $akhirCek = (clone $akhir)->setTime(0, 0, 0);

                    if ($akhir >= $awal) {
                        $diff = $awal->diff($akhir);

                        $row->lama_waktu_pencarian = $diff->days > 0
                            ? "{$diff->days} Hari {$diff->h} Jam {$diff->i} Menit"
                            : "{$diff->h} Jam {$diff->i} Menit";

                        $row->sla_dapat_mobil   = $akhirCek > $awalCek ? 'Delay' : 'On Time';
                        $row->status_pengiriman = $akhirCek > $awalCek ? 'Terlambat' : 'Sudah Dapat';
                    } else {
                        $row->lama_waktu_pencarian = "0 Jam 0 Menit";
                        $row->sla_dapat_mobil      = 'On Time';
                        $row->status_pengiriman    = 'Sudah Dapat';
                    }
                } else {
                    $row->lama_waktu_pencarian = '-';
                    $row->sla_dapat_mobil      = '-';
                    $row->status_pengiriman    = '-';
                }

                return $row;
            });

        return view('planner.armada', compact('logistik'));
    }

    private function inGudangQuery()
    {
        // per no_shipment + tujuan
        return $this->repQuery()
            ->whereRaw($this->selesaiGudangSql() . ' = 0');
    }

    public function inGudang(Request $request)
    {
        $base = $this->inGudangQuery();
        $this->applyFilter($base, $request);

        if ($request->filled('q')) {
            $s = trim($request->input('q'));
            $base->where(function ($q) use ($s) {
                foreach (['no_shipment', 'tujuan', 'ekpedisi', 'nama_driver', 'no_pol', 'mobil', 'planner'] as $col) {
                    $q->orWhere($col, 'like', "%{$s}%");
                }
            });
        }
        if ($request->filled('planner')) {
            $base->where('planner', $request->input('planner'));
        }

        // ===== ringkasan =====
        $kolomGudang = array_merge(...$this->gudangCycles());

        $total   = (clone $base)->count();
        $qBelum  = clone $base;
        foreach ($kolomGudang as $c) {
            $qBelum->whereRaw("NULLIF(TRIM({$c}), '') IS NULL");
        }
        $belumInput = $qBelum->count();

        $summary = [
            'total'       => $total,
            'belum_input' => $belumInput,
            'sedang'      => $total - $belumInput,
        ];

        $belumSql   = implode(' AND ', array_map(fn($c) => "NULLIF(TRIM({$c}), '') IS NULL", $kolomGudang));
        $selesaiSql = implode(' + ', array_map(
            fn($s) => "(NULLIF(TRIM(tanggal_keluar_gudang{$s}), '') IS NOT NULL)",
            $this->gudangSuffixes()
        ));
        $sortMap = [
            'no_shipment'    => 'CAST(no_shipment AS UNSIGNED)',
            'planner'        => 'planner',
            'tujuan'         => 'tujuan',
            'area'           => 'area',
            'dist_channel'   => 'dist_channel',
            'rencana_kirim'  => 'rencana_kirim',
            'ekpedisi'       => 'ekpedisi',
            'driver'         => 'nama_driver',
            'gudang_selesai' => "({$selesaiSql})",
            'posisi'         => "(CASE WHEN {$belumSql} THEN 1 ELSE 0 END)",
        ];

        $sort = $request->input('sort');
        $dir  = strtolower($request->input('dir', 'asc')) === 'desc' ? 'DESC' : 'ASC';

        $q = clone $base;

        if ($sort && isset($sortMap[$sort])) {
            $q->orderByRaw("{$sortMap[$sort]} {$dir}");
        }

        // fallback / tie-breaker supaya urutan antar halaman stabil
        $list = $q->orderBy('tanggal_naik_logistik', 'ASC')
            ->orderByRaw('CAST(no_shipment AS UNSIGNED) ASC')
            ->orderBy('id', 'ASC')
            ->paginate(50)
            ->withQueryString();

        $cycles = [];
        foreach (self::GUDANG as $s => $nama) {
            $cycles[] = [$nama, "planning_loading{$s}", "tanggal_tiba_gudang{$s}", "tanggal_keluar_gudang{$s}"];
        }

        $list->getCollection()->transform(function ($r) use ($cycles) {
            $selesai     = [];
            $menggantung = [];

            foreach ($cycles as [$nama, $plan, $tiba, $keluar]) {
                $started = !empty($r->$plan) || !empty($r->$tiba);
                $done    = !empty($r->$keluar);

                if ($done) {
                    $selesai[] = $nama;
                }

                if ($started && !$done) {
                    $menggantung[] = empty($r->$tiba)
                        ? "Planning loading {$nama}, belum tiba"
                        : "Di gudang {$nama}, belum keluar";
                }
            }

            if ($menggantung) {
                $r->posisi_label = implode(' | ', $menggantung);
                $r->posisi_class = 'orange';
            } else {
                $r->posisi_label = 'Belum diinput';
                $r->posisi_class = 'red';
            }

            $r->gudang_selesai = $selesai ? implode(', ', $selesai) : '-';
            return $r;
        });

        // angka (qty, nilai muatan, kubik, tonase, CR, hasil) = totalan per no_shipment + tujuan
        $this->withGroupTotals($list->getCollection());

        $areaList = Cache::remember('planner.area_list', 600, fn() =>
        DB::table('logistik_pengiriman')->whereNotNull('area')->distinct()->orderBy('area')->pluck('area'));

        $plannerList = Cache::remember('planner.planner_list', 600, fn() =>
        DB::table('logistik_pengiriman')->whereNotNull('planner')->where('planner', '!=', '')
            ->distinct()->orderBy('planner')->pluck('planner'));

        $channelList = Cache::remember('planner.channel_list', 600, fn() =>
        DB::table('logistik_pengiriman')
            ->whereNotNull('dist_channel')->where('dist_channel', '!=', '')
            ->distinct()->orderBy('dist_channel')->pluck('dist_channel'));

        return view('planner.in_gudang', compact('list', 'summary', 'areaList', 'plannerList', 'channelList'));
    }

    public function importDates(Request $request)
    {
        // 1 baris wakil (MIN id) per no_shipment, tujuan tidak ikut dihitung
        $q = DB::table('logistik_pengiriman')
            ->whereIn('id', function ($sub) {
                $sub->from('logistik_pengiriman')
                    ->selectRaw('MIN(id)')
                    ->groupByRaw(self::SHIPMENT_KEY);
            })
            ->whereNotNull('tanggal_shipment');

        if ($vals = $this->multiInput($request, 'planner_filter')) {
            $q->whereIn('planner', $vals);
        }
        if ($vals = $this->multiInput($request, 'area_filter')) {
            $q->whereIn('area', $vals);
        }
        if ($vals = $this->multiInput($request, 'dist_channel_filter')) {
            $q->whereIn('dist_channel', $vals);
        }

        $this->filterPeriode($q, $request);

        $sel = $this->selesaiGudangSql();

        $rows = $q->selectRaw(
            "DATE(tanggal_shipment) AS tgl, COUNT(*) AS total, "
                . "SUM(CASE WHEN {$sel} = 0 THEN 1 ELSE 0 END) AS belum"
        )
            ->groupByRaw('DATE(tanggal_shipment)')
            ->orderByRaw('DATE(tanggal_shipment) DESC')
            ->get();

        return response()->json(
            $rows->mapWithKeys(fn($r) => [
                $r->tgl => ['total' => (int) $r->total, 'belum' => (int) $r->belum],
            ])
        );
    }

    public function armadaDelay(Request $request)
    {
        // 1 baris per no_shipment + tujuan
        $query = $this->repQuery()
            ->whereNotNull('tanggal_dpt_unit')
            ->where(function ($q) {
                foreach ($this->gudangSuffixes() as $s) {
                    $q->orWhereNotNull("tanggal_tiba_gudang{$s}");
                }
            });

        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal_naik_logistik', $request->bulan);
        }

        if ($request->filled('tahun')) {
            $query->whereYear('tanggal_naik_logistik', $request->tahun);
        }

        $logistik = $query
            ->orderBy('tanggal_naik_logistik', 'DESC')
            ->get()
            ->map(function ($row) {

                $tibaGudang = $this->getTibaGudangTerdekat($row);

                if ($row->tanggal_dpt_unit && $tibaGudang) {

                    $awal = new \DateTime(
                        date('Y-m-d H:i:s', strtotime($row->tanggal_dpt_unit))
                    );

                    $akhir = new \DateTime(
                        date('Y-m-d H:i:s', strtotime($tibaGudang))
                    );

                    $awalCek  = (clone $awal)->setTime(0, 0, 0);
                    $akhirCek = (clone $akhir)->setTime(0, 0, 0);

                    if ($akhir >= $awal) {
                        $diff = $awal->diff($akhir);

                        $row->lama_waktu_pencarian = $diff->days > 0
                            ? "{$diff->days} Hari {$diff->h} Jam {$diff->i} Menit"
                            : "{$diff->h} Jam {$diff->i} Menit";

                        $row->sla_dapat_mobil   = $akhirCek > $awalCek ? 'Delay' : 'On Time';
                        $row->status_pengiriman = $akhirCek > $awalCek ? 'Terlambat' : 'Sudah Dapat';
                    } else {
                        $row->lama_waktu_pencarian = "0 Jam 0 Menit";
                        $row->sla_dapat_mobil      = 'On Time';
                        $row->status_pengiriman    = 'Sudah Dapat';
                    }
                } else {
                    $row->lama_waktu_pencarian = '-';
                    $row->sla_dapat_mobil      = '-';
                    $row->status_pengiriman    = '-';
                }

                return $row;
            })
            ->filter(fn($row) => $row->sla_dapat_mobil === 'Delay');

        return view('planner.armada_delay', compact('logistik'));
    }

    public function belumArmada(Request $request)
    {
        // 1 baris per no_shipment + tujuan
        $query = $this->repQuery()
            ->where(function ($q) {
                $q->whereNull('rencana_kirim')
                    ->orWhere('rencana_kirim', '')
                    ->orWhereNull('tanggal_dpt_unit')
                    ->orWhere('tanggal_dpt_unit', '');
            });

        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal_naik_logistik', $request->bulan);
        }

        if ($request->filled('tahun')) {
            $query->whereYear('tanggal_naik_logistik', $request->tahun);
        }

        $logistik = $query
            ->orderBy('tanggal_naik_logistik', 'DESC')
            ->get();

        return view('planner.belum_armada', compact('logistik'));
    }

    public function baelumArmada(Request $request)
    {
        $query = DB::table('logistik_pengiriman')
            ->where(function ($q) {
                $q->whereIn('status_pengiriman', ['Belum Dapat', 'Pending', 'PENDING'])
                    ->orWhereIn('status_kendaraan', ['Belum Dapat', 'Pending', 'PENDING']);
            });

        if ($request->filled('bulan')) {
            $query->whereMonth('tanggal_naik_logistik', $request->bulan);
        }

        if ($request->filled('tahun')) {
            $query->whereYear('tanggal_naik_logistik', $request->tahun);
        }

        $logistik = $query->orderBy('tanggal_naik_logistik', 'DESC')->get();

        return view('planner.belum_armada', compact('logistik'));
    }

    public function deleteBulk(Request $request)
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', (array) $request->input('ids', [])),
            fn($v) => $v > 0
        )));

        if (!$ids) {
            return $this->gagal($request, ['Tidak ada data yang dipilih.']);
        }
        if (count($ids) > 200) {
            return $this->gagal($request, ['Maksimal 200 data sekali hapus.']);
        }

        // perluas: semua DO dalam grup no_shipment + tujuan yang sama ikut dihapus
        $semua = collect($ids);
        foreach (DB::table('logistik_pengiriman')->whereIn('id', $ids)->get(['id', 'no_shipment', 'tujuan']) as $r) {
            if (trim((string) $r->no_shipment) === '') continue;   // tanpa shipment = berdiri sendiri
            $semua = $semua->merge(
                DB::table('logistik_pengiriman')
                    ->where('no_shipment', $r->no_shipment)
                    ->whereRaw("COALESCE(tujuan,'') = ?", [(string) $r->tujuan])
                    ->pluck('id')
            );
        }
        $semua = $semua->unique()->values()->all();

        try {
            $deleted = DB::transaction(function () use ($semua) {
                $n = 0;
                foreach (LogistikPengiriman::whereIn('id', $semua)->get() as $row) {
                    $row->delete();
                    $n++;
                }
                return $n;
            });
        } catch (\Throwable $e) {
            report($e);
            return $this->gagal($request, [$this->pesanDb($e)], 500, 'Gagal menghapus data');
        }

        $this->forgetCaches();

        return response()->json(['success' => true, 'deleted' => $deleted]);
    }

    public function delete($id)
    {
        $row = LogistikPengiriman::findOrFail($id);
        $periode = $row->periode_shipment ?? null;
        $row->delete();

        $this->forgetCaches($periode);

        return redirect()
            ->back()
            ->with('success', 'Data berhasil dihapus');
    }
    /** sembunyikan data yang masih menunggu di input awal */
    private function sembunyikanAwal($query, string $tabel = 'logistik_pengiriman')
    {
        return $query->whereNotExists(function ($s) use ($tabel) {
            $s->selectRaw('1')->from('shipment_awal as sa')
                ->whereNull('sa.pindah_at')
                ->whereRaw("sa.no_shipment = {$tabel}.no_shipment
                AND TRIM(sa.tujuan) = TRIM({$tabel}.tujuan)
                AND sa.tanggal_shipment = DATE({$tabel}.tanggal_shipment)");
        });
    }
    private function pasuruan(): ?\App\Http\Controllers\PasuruanController
    {
        return auth()->user()?->role === 'admin_pasuruan'
            ? app(\App\Http\Controllers\PasuruanController::class)
            : null;
    }

    /**
     * Hitung durasi di gudang (tanggal + jam).
     * Delay jika > 24 jam (1440 menit). Jam kosong dianggap 00:00.
     */
    private function hitungGudang($tglTiba, $wTiba, $tglKeluar, $wKeluar): ?array
    {
        if (empty($tglTiba) || empty($tglKeluar)) return null;

        $dTiba   = date('Y-m-d', strtotime($tglTiba));
        $dKeluar = date('Y-m-d', strtotime($tglKeluar));
        $jTiba   = $this->cleanTime($wTiba);
        $jKeluar = $this->cleanTime($wKeluar);

        $menit = max(0, intdiv(
            strtotime($dKeluar . ' ' . ($jKeluar ?: '00:00')) - strtotime($dTiba . ' ' . ($jTiba ?: '00:00')),
            60
        ));
        $hariTgl = max(0, (int) round((strtotime($dKeluar) - strtotime($dTiba)) / 86400));
        $adaJam  = $jTiba && $jKeluar;   // jam harus lengkap, kalau tidak pakai tanggal

        $hari = intdiv($menit, 1440);
        $jam  = intdiv($menit % 1440, 60);
        $mnt  = $menit % 60;

        return [
            'text'  => trim(($hari ? "{$hari} Hari " : '') . ($jam ? "{$jam} Jam " : '') . "{$mnt} Menit"),
            'delay' => $adaJam ? $menit > 1440 : $hariTgl >= 1,
            'hari'  => $adaJam ? $hari : $hariTgl,
        ];
    }
}
