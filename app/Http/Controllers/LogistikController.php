<?php

namespace App\Http\Controllers;

use App\Exports\LogistikReportData;
use App\Exports\LogistikStreamExport;
use App\Exports\XlsxSlicerInjector;
use App\Http\Controllers\Manager\ManagerController;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use App\Exports\LogistikExportFull;
use App\Models\LogistikPengiriman;
use Illuminate\Support\Facades\DB;
use App\Imports\LogistikFastImport;
use Illuminate\Support\Facades\Cache;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\LogistikImport;
use App\Exports\LogistikExport;
use App\Exports\LogistikReportSummary;
use Carbon\Carbon;

class LogistikController extends Controller
{
    private const PERIODE_SALES = '12-2026';

    private const PULAU_MAP = [
        'JAWA'       => ['JABODEBEK', 'BANTEN', 'JAWA_BARAT', 'JAWA_TENGAH', 'JAWA_TIMUR', 'YOGYAKARTA'],
        'SUMATERA'   => ['ACEH', 'SUMATERA_UTARA', 'SUMATERA_BARAT', 'RIAU', 'KEP._RIAU', 'JAMBI', 'SUMATERA_SELATAN', 'BENGKULU', 'LAMPUNG', 'KEP._BANGKA_BELITUNG'],
        'KALIMANTAN' => ['KALIMANTAN_BARAT', 'KALIMANTAN_TENGAH', 'KALIMANTAN_SELATAN', 'KALIMANTAN_TIMUR', 'KALIMANTAN_UTARA'],
        'SULAWESI'   => ['SULAWESI_UTARA', 'SULAWESI_TENGAH', 'SULAWESI_SELATAN', 'SULAWESI_TENGGARA', 'SULAWESI_BARAT', 'GORONTALO'],
        'BALI_NUSRA' => ['PROV._BALI', 'NUSA_TENGGARA_BARAT', 'NUSA_TENGGARA_TIMUR'],
        'MALUKU'     => ['PROV._MALUKU', 'PROV._MALUKU_UTARA'],
        'PAPUA'      => ['PROV._PAPUA', 'PAPUA_BARAT', 'PAPUA_BARAT_DAYA', 'PAPUA_SELATAN', 'PAPUA_TENGAH'],
    ];
    private const GUDANG = [
        ''   => 'KACS',
        '_2' => 'SENTUL',
        '_3' => 'CCIE',
        '_4' => 'P5',
        '_5' => 'FIFATEX',
    ];
    private bool $pasuruan = false;

private const GUDANG_SLOT = ['', '_2', '_3', '_4', '_5'];

private function role(): string
{
    return strtolower(trim((string) optional(auth()->user())->role));
}

private function sumberList(): array
{
    return in_array($this->role(), ['sales', 'manager'], true) ? ['Jakarta', 'Pasuruan'] : ['Jakarta'];
}

private function pakaiSumber(string $sumber): static
{
    $this->pasuruan = $sumber === 'Pasuruan';
    return $this;
}

private function namaGudang(?string $sumber): array
{
    if ($sumber !== 'Pasuruan') return self::GUDANG;

    $out = [];
    foreach (array_keys(ManagerController::GUDANG_PASURUAN) as $i => $nama) {
        $out[self::GUDANG_SLOT[$i]] = $nama;
    }
    return $out;
}

/** tabel Pasuruan dengan nama kolom yang sama seperti Jakarta */
private function subPasuruan()
{
    $sama = ['no_shipment', 'tujuan', 'dist_channel', 'area', 'planner', 'rencana_kirim', 'tanggal_dpt_unit',
        'tanggal_tiba', 'tanggal_bongkar', 'estimasi_tiba', 'sla_tiba', 'sla_bongkar', 'periode_shipment',
        'tanggal_shipment', 'pic_monitoring', 'customer_reference', 'sales_document', 'no_do', 'contract_end_date',
        'overstay_days', 'biaya_kirim', 'nilai_muatan', 'kubikasi', 'tonase', 'mobil', 'no_pol', 'nama_driver',
        'nama_kapal', 'etd', 'eta', 'kategori_ekspedisi', 'total_kubik', 'total_tonase', 'kota', 'route', 'remarks'];

    $select = array_map(fn($c) => "{$c}_pasuruan AS {$c}", $sama);

    array_push($select,
        'id',
        'ekspedisi_pasuruan AS ekpedisi',
        'tanggal_terima_po_pasuruan AS tanggal_naik_logistik',
        'total_do_pasuruan AS total_do_qty_car',
        'selisih_quantity_pasuruan AS selisih_qty',
        'reason_waktu_tiba_pasuruan AS reason_tiba',
        'reason_waktu_bongkar_pasuruan AS reason_bongkar',
        DB::raw('NULLIF(kirim_kontribusi_pasuruan, 0) AS kirim_kontribusi'),
        DB::raw('NULL AS create_tgl'),
        DB::raw('NULL AS lama_waktu_pencarian'),
        DB::raw('NULL AS waktu_tiba'),
        DB::raw('NULL AS waktu_bongkar')
    );

    $gudang = array_values(ManagerController::GUDANG_PASURUAN);
    foreach (self::GUDANG_SLOT as $i => $s) {
        $g = $gudang[$i] ?? null;
        foreach (['planning_loading' => 'planning', 'tanggal_tiba_gudang' => 'tiba', 'tanggal_keluar_gudang' => 'keluar'] as $kolom => $key) {
            $select[] = DB::raw(($g ? $g[$key] : 'NULL') . " AS {$kolom}{$s}");
        }
        foreach (['waktu_tiba_gudang', 'waktu_keluar_gudang', 'reason_gudang'] as $kolom) {
            $select[] = DB::raw("NULL AS {$kolom}{$s}");
        }
    }

    return DB::table('logistik_pengiriman_pasuruan')->select($select);
}

private function listGabung(string $col)
{
    return collect($this->sumberList())->flatMap(function ($s) use ($col) {
        $this->pakaiSumber($s);
        return $this->kunciSales($this->newQuery())
            ->whereNotNull($col)->where($col, '!=', '')->distinct()->pluck($col);
    })->unique()->sort()->values();
}

    private string $table = 'logistik_pengiriman';

    /** Dipakai StorageController: storage pakai logic & kolom yang sama persis */
    public function useStorage(): static
    {
        $this->table = 'logistik_storage';
        return $this;
    }

private function newQuery()
{
    if ($this->pasuruan) {
        return LogistikPengiriman::query()->fromSub($this->subPasuruan(), 'logistik_pengiriman');
    }

    $model = $this->table === 'logistik_storage'
        ? new \App\Models\LogistikStorage
        : new LogistikPengiriman;

    return $model->newQuery();
}

private function channelTerkunci(): string|array|null
{
    $u = auth()->user();
    if (!$u) return null;

    if (strtolower((string) $u->username) === 'modern_market'
        || strtoupper((string) $u->dist_channel) === 'MODERN_MARKET') {
        return 'MODERN_MARKET';
    }

    $v = session('dist_channel') ?: trim((string) $u->dist_channel);

    return match ($this->role()) {
        'sales'   => $v,
        'manager' => $v ?: null,   // manager tanpa channel melihat semua
        default   => null,
    };
}

private function kunciSales($query)
{
    $c = $this->channelTerkunci();
    if ($c === null) return $query;
    if (is_array($c)) return $query->whereIn('dist_channel', $c);
    if ($c === '') return $query->whereRaw('1 = 0');

    return match (strtoupper($c)) {
        'ALL'           => $query,
        'MODERN_MARKET' => $query->whereIn('dist_channel', self::MODERN_MARKET_CHANNELS),
        'MT'            => $query->where('dist_channel', 'like', 'MT -%'),
        default         => $query->where('dist_channel', $c),
    };
}
    private function gudangSuffixes(): array
    {
        return array_keys(self::GUDANG);
    }

    /* =========================================================
     * HELPER FILTER TANGGAL
     * ========================================================= */

    /**
     * Tentukan kolom tanggal dari pilihan "tgl_basis".
     * 'periode_shipment' di DB berisi string bulan-tahun (mis. 11-2026),
     * bukan tanggal -> dialihkan ke kolom tanggal_shipment.
     */
    private function resolveTanggalColumn(?string $basis): string
    {
        return match ($basis) {
            'rencana_kirim'         => 'rencana_kirim',
            'tanggal_naik_logistik' => 'tanggal_naik_logistik',
            'periode_shipment',
            'tanggal_shipment'      => 'tanggal_shipment',
            default                 => 'create_tgl',
        };
    }

    /**
     * Ekspresi SQL tanggal yang tahan format: Y-m-d (DATE/DATETIME) ATAU d-m-Y (string).
     */
    private function dateExpr(string $col): string
    {
        return "COALESCE(DATE(`{$col}`), STR_TO_DATE(`{$col}`, '%d-%m-%Y'))";
    }

    /**
     * Terapkan filter from/to/month/year pada kolom tanggal terpilih.
     */
    private function applyDateRange($query, string $col, $from, $to, $month = null, $year = null)
    {
        $expr = $this->dateExpr($col);

        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        if ($from) {
            $query->whereRaw("{$expr} >= ?", [$from]);
        }
        if ($to) {
            $query->whereRaw("{$expr} <= ?", [$to]);
        }
        if ($month) {
            $query->whereRaw("MONTH({$expr}) = ?", [(int) $month]);
        }
        if ($year) {
            $query->whereRaw("YEAR({$expr}) = ?", [(int) $year]);
        }

        return $query;
    }

    private function gudangExtraCells($r): array
    {
        $out = [];
        foreach (['_4', '_5'] as $s) {
            $n      = ltrim($s, '_');
            $tiba   = $r->{"tanggal_tiba_gudang{$s}"};
            $keluar = $r->{"tanggal_keluar_gudang{$s}"};

            $out["planning_loading{$s}"]        = $this->fmtDate($r->{"planning_loading{$s}"});
            $out["tanggal_tiba_gudang{$s}"]     = $this->fmtDate($tiba);
            $out["waktu_tiba_gudang{$s}_fmt"]   = $this->fmtWaktu($r->{"waktu_tiba_gudang{$s}"});
            $out["tanggal_keluar_gudang{$s}"]   = $this->fmtDate($keluar);
            $out["waktu_keluar_gudang{$s}_fmt"] = $this->fmtWaktu($r->{"waktu_keluar_gudang{$s}"});
            $out["reason_gudang{$s}"]           = $r->{"reason_gudang{$s}"} ?: '-';
            $out["lama_digudang{$s}"]           = $this->computeDurasiGudang($tiba, $keluar);
            $out["status_gudang{$n}_badge"]     = $this->badgeStatusOnTimeDelayByDate($tiba, $keluar);
            $out["sla_loading{$n}_badge"]       = $this->badgeSlaLoadingClean($tiba, $keluar);
        }
        return $out;
    }


    /**
     * Filter dari dashboard manager (dikirim sebagai dash[...] / query string).
     * Logikanya HARUS sama dengan ManagerController::applyFilter().
     */
    private function applyDashboardFilter($query, array $f)
    {
        $areas = array_values(array_filter((array) ($f['area'] ?? []), 'strlen'));
        if (!empty($areas)) {
            $query->whereIn('area', $areas);
        }

        if (!empty($f['dist_channel'])) {
            $query->where('dist_channel', $f['dist_channel']);
        }

        if (!empty($f['pulau']) && isset(self::PULAU_MAP[$f['pulau']])) {
            $query->whereIn('area', self::PULAU_MAP[$f['pulau']]);
        }

        $basis = $f['tgl_basis'] ?? 'periode_shipment';   // default sama dengan Manager
        $from  = $f['date_from'] ?? null;
        $to    = $f['date_to'] ?? null;
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }

        // ===== Basis PERIODE SHIPMENT (sama dengan ManagerController::applyFilter) =====
        if (in_array($basis, ['periode_shipment', 'tanggal_shipment'], true)) {
            if (!empty($f['month']) && preg_match('/^(\d{4})-(\d{2})$/', $f['month'], $m)) {
                $query->where('periode_shipment', $m[2] . '-' . $m[1]);
            }
            if (!empty($f['year']) && ctype_digit((string) $f['year'])) {
                $query->where('periode_shipment', 'like', '%-' . $f['year']);
            }
            if (!empty($f['date']))  $query->whereDate('tanggal_shipment', $f['date']);
            if ($from) $query->whereDate('tanggal_shipment', '>=', $from);
            if ($to)   $query->whereDate('tanggal_shipment', '<=', $to);

            return $query;
        }

        // ===== Basis lain (rencana_kirim / tanggal_naik_logistik) =====
        $col = $this->resolveTanggalColumn($basis);

        $month = $yearFromMonth = null;
        if (!empty($f['month'])) {
            $yearFromMonth = substr($f['month'], 0, 4);
            $month         = substr($f['month'], 5, 2);
        }

        $this->applyDateRange($query, $col, $from, $to, $month, $yearFromMonth);

        if (!empty($f['year'])) {
            $query->whereRaw('YEAR(' . $this->dateExpr($col) . ') = ?', [(int) $f['year']]);
        }

        return $query;
    }

    /**
     * Filter tanggal dari dropdown halaman: periode + bulan + tahun.
     */
    private function applyTanggalFilter($query, Request $request)
    {
        $col   = $this->resolveTanggalColumn($request->input('tgl_basis'));
        $month = $request->input('month');
        $year  = $request->input('year');

        // dukung "2026-11" (input type=month) maupun "11"
        if ($month && preg_match('/^(\d{4})-(\d{2})$/', $month, $m)) {
            $year  = $year ?: $m[1];
            $month = $m[2];
        }

        // ===== FILTER PERIODE SHIPMENT (string "MM-YYYY"), boleh satu atau banyak =====
        $periode = array_values(array_filter(
            (array) $request->input('periode', []),
            fn($p) => is_string($p) && preg_match('/^\d{2}-\d{4}$/', $p)
        ));
        if (!empty($periode)) {
            $query->whereIn('periode_shipment', $periode);
        }

        return $this->applyDateRange(
            $query,
            $col,
            $request->input('date_from'),
            $request->input('date_to'),
            $month ?: null,
            $year ?: null
        );
    }
    /* =========================================================
     * ROLE SALES
     * ========================================================= */
    private function isSales(): bool
    {
        return strtolower(trim((string) optional(auth()->user())->role)) === 'sales';
    }

    // private function channelTerkunci(): ?string
    // {
    //     $u = auth()->user();
    //     if (!$u) return null;

    //     if (
    //         strtolower((string) $u->username) === 'modern_market'
    //         || strtoupper((string) $u->dist_channel) === 'MODERN_MARKET'
    //     ) {
    //         return 'MODERN_MARKET';
    //     }

    //     return $this->isSales() ? trim((string) $u->dist_channel) : null;
    // }

    // private function kunciSales($query)
    // {
    //     $c = $this->channelTerkunci();
    //     if ($c === null || strtoupper($c) === 'ALL') return $query;

    //     if ($c === '') return $query->whereRaw('1 = 0');   // sales tanpa channel
    //     if (strtoupper($c) === 'MODERN_MARKET') return $query->whereIn('dist_channel', self::MODERN_MARKET_CHANNELS);
    //     if (strtoupper($c) === 'MT') return $query->where('dist_channel', 'like', 'MT -%');

    //     return $query->where('dist_channel', $c);
    // }

    private function listUser(string $col)
    {
        if ($this->channelTerkunci() === null) return $this->cachedList($col);

        return $this->kunciSales(DB::table('logistik_pengiriman'))
            ->whereNotNull($col)->where($col, '!=', '')->distinct()->orderBy($col)->pluck($col);
    }
    private function isSpvPlanner(): bool
    {
        $role = strtolower((string) optional(auth()->user())->role);
        return preg_replace('/[^a-z]/', '', $role) === 'spvplanner';
    }

    private function filterPeriodeSales($query)
    {
        if (!$this->isSales()) return $query;

        $p = array_filter(
            (array) request('periode'),
            fn($v) => is_string($v) && preg_match('/^\d{2}-\d{4}$/', $v)
        );

        return $query->whereIn('periode_shipment', $p ?: [self::PERIODE_SALES]);
    }

    /* =========================================================
     * DIST CHANNEL SESSION FILTER
     * ========================================================= */
    private const MODERN_MARKET_CHANNELS = [
        'MT - Minimarket',
        'MT - Supermarket',
        'MT - Lokal',
        'MT - Hypermarket',
        'MT - Ecommerce',
    ];

    private function filterByDistChannel($query)
    {
        $this->batasPeriode($query);

        $u = auth()->user();

        $isMM = $u && (
            strtolower((string) $u->username) === 'modern_market'
            || strtoupper((string) $u->dist_channel) === 'MODERN_MARKET'
        );

        $channel = $isMM ? 'MODERN_MARKET' : session('dist_channel');

        if (is_array($channel)) {
            $channel = array_values(array_filter($channel, 'strlen'));
            if (!empty($channel)) $query->whereIn('dist_channel', $channel);
        } elseif ($channel && strtoupper(trim((string) $channel)) !== 'ALL') {
            $c = strtoupper(trim((string) $channel));

            if ($c === 'MODERN_MARKET') {
                $query->whereIn('dist_channel', self::MODERN_MARKET_CHANNELS);
            } elseif ($c === 'MT') {
                $query->where('dist_channel', 'like', 'MT -%');
            } else {
                $query->whereRaw('LOWER(TRIM(dist_channel)) = ?', [strtolower(trim((string) $channel))]);
            }
        }

        return $this->filterPeriodeSales($query);   // filterByOwner dimatikan dulu
    }
    /* =========================================================
     * DASHBOARD
     * ========================================================= */
    public function dashboard(Request $request)
    {
        $bulan = $request->month ? date('m', strtotime($request->month)) : null;
        $tahun = $request->year;
        $area  = $request->area;
        $date  = $request->date;

        $query = LogistikPengiriman::query();

        if ($date) {
            $query->whereDate('tanggal_naik_logistik', $date);
        }

        if ($bulan && $tahun) {
            $query->whereMonth('tanggal_naik_logistik', $bulan)
                ->whereYear('tanggal_naik_logistik', $tahun);
        }

        if ($area) {
            $query->where('area', $area);
        }

        $total_data = (clone $query)->count();

        $total_loading_ontime = (clone $query)
            ->whereIn('status_akhir', ['On Time', 'Ontime'])
            ->count();

        $total_loading_delay = (clone $query)
            ->whereIn('status_akhir', ['Delay', 'Critical Delay'])
            ->count();

        $armada = (clone $query)
            ->where('ketersediaan_unit', 'Sudah Dapat')
            ->count();

        $belum_armada = (clone $query)
            ->where('ketersediaan_unit', 'Belum Dapat')
            ->count();

        $process = (clone $query)
            ->where('status_pengiriman', 'like', '%process%')
            ->count();

        $totalNilaiMuatan = (clone $query)->sum('nilai_muatan');
        $totalBiayaKirim  = (clone $query)->sum('biaya_kirim');

        $summary_area = (clone $query)
            ->select(
                'area',
                DB::raw('COUNT(*) as total_shipment'),
                DB::raw('SUM(biaya_kirim) as total_biaya'),
                DB::raw('SUM(nilai_muatan) as total_muatan')
            )
            ->groupBy('area')
            ->orderByDesc('total_shipment')
            ->get();

        $summary_tujuan = (clone $query)
            ->select(
                'tujuan',
                DB::raw('COUNT(*) as total_shipment'),
                DB::raw('SUM(biaya_kirim) as total_biaya'),
                DB::raw('SUM(nilai_muatan) as total_muatan')
            )
            ->groupBy('tujuan')
            ->orderByDesc('total_shipment')
            ->get();

        $list_area = $this->cachedList('area');
        $list_dist_channel = $this->cachedList('dist_channel');

        $gudang_ontime = (clone $query)
            ->where(function ($q) {
                $q->where('sla_loading', 'H+0')
                    ->orWhere('status_gudang', 'On Time')
                    ->orWhere('status_gudang', 'ONTIME');
            })
            ->count();

        $gudang_delay = (clone $query)
            ->where(function ($q) {
                $q->where('sla_loading', 'H+1')
                    ->orWhere('sla_loading', 'H+2')
                    ->orWhere('sla_loading', 'H>2')
                    ->orWhere('status_gudang', 'Delay')
                    ->orWhere('status_gudang', 'DELAY');
            })
            ->count();

        $customer_ontime = (clone $query)
            ->where(function ($q) {
                $q->where('sla_tiba', 'H+0')
                    ->orWhere('sla_tiba', 'On Time')
                    ->orWhere('sla_tiba', 'ONTIME');
            })
            ->count();

        $customer_delay = (clone $query)
            ->where(function ($q) {
                $q->where('sla_tiba', 'H+1')
                    ->orWhere('sla_tiba', 'H+2')
                    ->orWhere('sla_tiba', 'H>2')
                    ->orWhere('sla_tiba', 'Delay')
                    ->orWhere('sla_tiba', 'Critical Delay');
            })
            ->count();

        $bongkar_ontime = (clone $query)
            ->where(function ($q) {
                $q->where('sla_bongkar', 'H+0')
                    ->orWhere('sla_bongkar', 'On Time')
                    ->orWhere('sla_bongkar', 'ONTIME');
            })
            ->count();

        $bongkar_delay = (clone $query)
            ->where(function ($q) {
                $q->where('sla_bongkar', 'H+1')
                    ->orWhere('sla_bongkar', 'H+2')
                    ->orWhere('sla_bongkar', 'H>2')
                    ->orWhere('sla_bongkar', 'Delay')
                    ->orWhere('sla_bongkar', 'Critical Delay');
            })
            ->count();

        $total_tiba = $customer_ontime + $customer_delay;
        $total_bongkar = $bongkar_ontime + $bongkar_delay;

        $summary_monitoring = [
            'tiba_ontime'    => $total_tiba ? ($customer_ontime / $total_tiba) * 100 : 0,
            'tiba_delay'     => $total_tiba ? ($customer_delay / $total_tiba) * 100 : 0,
            'bongkar_ontime' => $total_bongkar ? ($bongkar_ontime / $total_bongkar) * 100 : 0,
            'bongkar_delay'  => $total_bongkar ? ($bongkar_delay / $total_bongkar) * 100 : 0,
        ];

        $planner_ontime = $total_loading_ontime;
        $planner_delay  = $total_loading_delay;

        $total_planner = $planner_ontime + $planner_delay;

        $ontime_rate = $total_planner ? ($planner_ontime / $total_planner) * 100 : 0;
        $delay_rate  = $total_planner ? ($planner_delay / $total_planner) * 100 : 0;

        $planner_armada = $armada;
        $planner_belum_armada = $belum_armada;

        $armada_rate = ($armada + $belum_armada)
            ? ($armada / ($armada + $belum_armada)) * 100
            : 0;

        $label = [];
        $value = [];

        return view('dashboard', compact(
            'total_data',
            'total_loading_ontime',
            'total_loading_delay',
            'armada',
            'belum_armada',
            'process',
            'totalNilaiMuatan',
            'totalBiayaKirim',
            'summary_area',
            'summary_tujuan',
            'list_area',
            'gudang_ontime',
            'list_dist_channel',
            'gudang_delay',
            'customer_ontime',
            'customer_delay',
            'bongkar_ontime',
            'bongkar_delay',
            'summary_monitoring',
            'planner_ontime',
            'planner_delay',
            'ontime_rate',
            'delay_rate',
            'planner_armada',
            'planner_belum_armada',
            'armada_rate',
            'label',
            'value'
        ));
    }


    public function import(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '1G');

        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        // default: lewati no_do yang sudah ada di DB.
        // centang "update_existing" di form kalau mau menimpa data lama (mode update).
        $import = new LogistikImport(!$request->boolean('update_existing'));

        $file = $request->file('file');
        $t0   = microtime(true);

        try {
            if (strtolower($file->getClientOriginalExtension()) === 'xlsx') {
                LogistikFastImport::run($file->getRealPath(), $import);   // cepat (streaming)
            } else {
                Excel::import($import, $file);                            // xls / csv jalur lama
            }
            logger()->info('IMPORT TOTAL: ' . round(microtime(true) - $t0, 1) . 's');
        } catch (\Throwable $e) {
            logger()->error('LOGISTIK IMPORT GAGAL TOTAL', ['error' => $e->getMessage()]);
            return back()->with('import_error', 'Import gagal total: ' . mb_substr($e->getMessage(), 0, 200));
        }

        // data baru bisa mengubah agregat & daftar dropdown, jadi cache-nya dibuang
        Cache::forget('logistik_shipment_agg');
        foreach (['area', 'dist_channel', 'pic_monitoring'] as $c) {
            Cache::forget("list_{$c}");
        }

        return back()->with('import_result', [
            'inserted'         => $import->getInsertedCount(),
            'changes'       => array_slice($import->getChangeLog(), 0, 300),
            'changes_total' => count($import->getChangeLog()),
            'unchanged'     => $import->getUnchangedCount(),
            'by_date'          => $import->getByDate(),
            'updated'          => $import->getUpdatedCount(),
            'success'          => $import->getImportedCount(),
            'skipped'          => $import->getSkippedCount(),
            'skipped_existing' => $import->getSkippedExistingCount(),
            'failed'           => $import->getFailedCount(),
            'failed_list'      => array_slice($import->getFailedList(), 0, 100),
            'shipments'        => count(array_unique($import->getAllNoShipmentInFile())),
            'ignored_headers'  => $import->getIgnoredHeaders(),
            'missing_columns'  => $import->getMissingColumns(),
            'unknown_planner'  => $import->getUnknownPlannerCodes(),
        ]);
    }


    /// IMport lama

    /* =========================================================
     * IMPORT EXCEL
     * ========================================================= */
    // public function import(Request $request)
    // {
    //     $request->validate([
    //         'file' => 'required|mimes:xlsx,xls,csv',
    //     ]);

    //     $import = new LogistikImport();

    //     try {
    //         Excel::import($import, $request->file('file'));
    //     } catch (\Throwable $e) {
    //         logger()->error('LOGISTIK IMPORT GAGAL TOTAL', ['error' => $e->getMessage()]);
    //         return back()->with('import_error', 'Import gagal total: ' . mb_substr($e->getMessage(), 0, 200));
    //     }

    //     return back()->with('import_result', [
    //         'inserted'        => $import->getInsertedCount(),
    //         'updated'         => $import->getUpdatedCount(),
    //         'success'         => $import->getImportedCount(),
    //         'skipped'         => $import->getSkippedCount(),
    //         'failed'          => $import->getFailedCount(),
    //         'failed_list'     => array_slice($import->getFailedList(), 0, 100),
    //         'shipments'       => count(array_unique($import->getAllNoShipmentInFile())),
    //         'ignored_headers' => $import->getIgnoredHeaders(),
    //         'missing_columns' => $import->getMissingColumns(),
    //         'unknown_planner' => $import->getUnknownPlannerCodes(),
    //     ]);
    // }

    /* =========================================================
     * EXPORT EXCEL
     * ========================================================= */
    //     public function export(Request $request)
    //     {
    //         set_time_limit(0);

    //         // ---------- 1. BANGUN QUERY + SEMUA FILTER ----------
    //         $query = $this->newQuery();

    //         $this->filterByDistChannel($query);        // hak akses user
    //         $this->applyTanggalFilter($query, $request); // date_from, date_to, month, year, tgl_basis

    //         if ($request->filled('pic_monitoring')) {
    //             $query->where('pic_monitoring', $request->pic_monitoring);
    //         }

    //         $areas = array_values(array_filter((array) $request->input('area', []), 'strlen'));
    //         if (!empty($areas)) {
    //             $query->whereIn('area', $areas);
    //         }

    //         if ($request->filled('dist_channel')) {
    //             $query->where('dist_channel', $request->dist_channel);
    //         }

    //         if ($request->filled('pulau') && isset(self::PULAU_MAP[$request->pulau])) {
    //             $query->whereIn('area', self::PULAU_MAP[$request->pulau]);
    //         }

    //         // ---------- 2. MODE LAPORAN (Ringkasan + slicer), hanya untuk data kecil ----------
    //         if ($request->input('mode') === 'laporan') {
    //             if ((clone $query)->count() <= 25000) {
    //                 return $this->exportLaporan($query);
    //             }
    //             // data terlalu besar -> jatuh ke export streaming di bawah
    //         }

    //         // ---------- 3. EXPORT FULL (streaming, memori konstan) ----------
    //         // toBase() = baris stdClass biasa (tanpa model Eloquent), lebih cepat dan hemat memori
    //         $export = new LogistikExportFull($query->toBase());

    //         return (new \App\Exports\LogistikStreamExport($export))
    //             ->download('data_logistik_full_' . date('Ymd_His') . '.xlsx');
    //     }

    //     /** Laporan lama (Ringkasan + slicer), dipindah apa adanya jadi method sendiri */
    //    /** Laporan (Dashboard + Ringkasan + Data) dengan slicer */
    // private function exportLaporan($query)
    // {
    //     ini_set('memory_limit', '2G');

    //     $name = 'laporan_logistik_' . date('Ymd_His') . '.xlsx';
    //     $rel  = 'exports/' . $name;

    //     // storage punya tabel sendiri; Data/Ringkasan harus join ke tabel yang sama dengan $query
    //     $tabel = $this->table === 'logistik_storage' ? 'logistik_storage' : null;

    //     Excel::store(
    //         new \App\Exports\LogistikReportExport($query, 'Filter dari halaman Data Logistik', $tabel),
    //         $rel,
    //         'local'
    //     );
    //     $path = Storage::disk('local')->path($rel);

    //     $headings = (new LogistikReportData($query))->headings();
    //     $norm     = fn($s) => preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $s));

    //     // urutan di sini = urutan slot slicer di Dashboard (kolom A-C)
    //     $wanted = [];
    // foreach ([
    //     'Tahun Shipment', 'Bulan Shipment',
    //     'Area', 'Ekpedisi', 'Dist Channel', 'Planner', 'PIC Monitoring',
    // ] as $w) {
    //         $found = collect($headings)->first(fn($h) => $norm($h) === $norm($w));
    //         $found ? $wanted[] = $found : logger()->warning("Slicer: heading '{$w}' tidak ketemu di sheet Data");
    //     }

    //     $ok = XlsxSlicerInjector::inject(
    //         $path,
    //         'Dashboard',
    //         $wanted,
    //         \App\Exports\LogistikReportDashboard::slicerSlots()
    //     );
    //     logger()->info('Slicer inject: ' . ($ok ? 'OK' : 'GAGAL'), ['sheet' => 'Dashboard', 'kolom' => $wanted]);

    //     return response()->download($path, $name)->deleteFileAfterSend(true);
    // }


    private const LAPORAN_MAX_ROWS = 40000;

    /**
     * Laporan (Dashboard + Ringkasan + Data + slicer) dibangun lewat PhpSpreadsheet: tiap sel = 1 objek di memori.
     * Di atas batas ini otomatis dipakai mode RINGAN (sheet Data hanya kolom inti + kolom Rk, tanpa [Hitung]).
     * Paksa dengan ?ringan=1 / ?ringan=0.
     */
    private const LAPORAN_RINGAN_MULAI = 5000;
    public function export(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '1G');

        $query = $this->baseFilteredQuery($request);

        // search box dipakai HANYA kalau diisi (applySearch = CAST LIKE ke semua kolom, berat)
        if (trim((string) $request->input('search.value')) !== '') {
            $query = $this->applySearch($query, $request);
        }

        $mode = $request->input('mode');

        if ($mode === 'cek') {
            return response()->json([
                'rows'    => $this->exportCount($query, $request, true),   // jumlah grup (batas laporan)
                'do_rows' => $this->exportCount($query, $request, false),  // jumlah DO (download penuh)
                'max'     => self::LAPORAN_MAX_ROWS,
            ]);
        }

        if ($mode === 'laporan') {
            $grup = $this->exportCount($query, $request, true);

            if ($grup <= self::LAPORAN_MAX_ROWS) {
                $ringan = $request->has('ringan')
                    ? $request->boolean('ringan')
                    : $grup > self::LAPORAN_RINGAN_MULAI;

                return $this->exportLaporan($query, $ringan);
            }
        }

        // ---------- EXPORT FULL ----------
        $export           = new LogistikExportFull($query->toBase());
        $export->tabel    = $this->table === 'logistik_storage' ? 'logistik_storage' : null;
        $export->skipCalc = $request->boolean('lite');

        if ($request->input('format') === 'csv') {
            return $this->exportCsv($export);
        }

        $name = 'data_logistik_full_' . date('Ymd_His') . '.xlsx';
        Storage::disk('local')->makeDirectory('exports');
        $path = Storage::disk('local')->path('exports/' . $name);

        $export->writeXlsx($path);   // streaming XML + zip, tanpa PhpSpreadsheet

        return response()->download($path, $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /** count di-cache 2 menit, supaya cek -> laporan/export tidak count berulang */
    /** count di-cache 2 menit, key dari SQL + binding sehingga semua filter ikut terhitung */
    private function exportCount($query, Request $request, bool $groups = false): int
    {
        $key = 'cnt' . ($groups ? 'g_' : '_')
            . md5($query->toSql() . '|' . json_encode($query->getBindings()));

        return (int) Cache::remember($key, 120, fn() => $groups
            ? $this->countGroups($query)
            : (clone $query)->count());
    }

    /** CSV streaming: mulai download di detik pertama, memori konstan */
    private function exportCsv(LogistikExportFull $export)
    {
        $export->csv = true;                      // tanggal jadi teks d-m-Y
        $name = 'data_logistik_' . date('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($export) {
            set_time_limit(0);

            $types = $export->colTypes();
            $ftext = [];
            foreach ($types as $i => $t) {
                if ($t === 'ftext') {
                    $ftext[] = $i;               // no_shipment, no_pol, no_do, dst: jaga angka 0 di depan
                }
            }

            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");         // BOM supaya Excel baca UTF-8
            fputcsv($out, $export->headings(), ';');

            $n = 0;
            foreach ($export->rows() as $r) {
                $row = $export->map($r);

                foreach ($ftext as $i) {
                    if ($row[$i] !== '') {
                        $row[$i] = '="' . $row[$i] . '"';
                    }
                }
                foreach ($row as $i => $v) {
                    if (is_float($v)) {
                        $row[$i] = str_replace('.', ',', (string) $v);   // desimal koma (Excel Indonesia)
                    }
                }

                fputcsv($out, $row, ';');

                if (++$n % 5000 === 0) {
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    flush();
                }
            }
            fclose($out);
        }, $name, [
            'Content-Type'      => 'text/csv; charset=UTF-8',
            'X-Accel-Buffering' => 'no',          // nginx jangan buffer
        ]);
    }
    private function exportLaporan($query, bool $ringan = false)
    {
        set_time_limit(0);
        ini_set('memory_limit', '-1');


        $name  = 'laporan_logistik_' . date('Ymd_His') . '.xlsx';
        $rel   = 'exports/' . $name;
        $tabel = $this->table === 'logistik_storage' ? 'logistik_storage' : null;

        Excel::store(
            new \App\Exports\LogistikReportExport($query, 'Filter dari halaman Data Logistik', $tabel, $ringan),
            $rel,
            'local'
        );
        $path = Storage::disk('local')->path($rel);

        $rep = new LogistikReportData($query);
        $rep->tabel  = $tabel;
        $rep->ringan = $ringan;
        $headings = $rep->headings();
        $norm = fn($s) => preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $s));

        $wanted = [];
        foreach (['Tahun Shipment', 'Bulan Shipment', 'Area', 'Ekpedisi', 'Dist Channel', 'Planner', 'PIC Monitoring'] as $w) {
            $found = collect($headings)->first(fn($h) => $norm($h) === $norm($w));
            $found ? $wanted[] = $found : logger()->warning("Slicer: heading '{$w}' tidak ketemu di sheet Data");
        }

        $ok = XlsxSlicerInjector::inject($path, 'Dashboard', $wanted, \App\Exports\LogistikReportDashboard::slicerSlots());
        logger()->info('Slicer inject: ' . ($ok ? 'OK' : 'GAGAL'), ['sheet' => 'Dashboard', 'kolom' => $wanted]);

        return response()->download($path, $name)->deleteFileAfterSend(true);
    }
    /* =========================================================
     * DATA LOGISTIK — HALAMAN
     * ========================================================= */
    public function dataLogistik(Request $request)
    {
        $picList         = $this->cachedList('pic_monitoring');
        $areaList        = $this->listUser('area');
        $distChannelList = $this->listUser('dist_channel');

        $periodeList = $this->kunciSales(DB::table('logistik_pengiriman'))
            ->whereNotNull('periode_shipment')
            ->where('periode_shipment', '!=', '')   // ini yang ditambah
            ->distinct()
            ->orderByRaw('RIGHT(periode_shipment,4) DESC, LEFT(periode_shipment,2) DESC')
            ->pluck('periode_shipment');

        $role = strtolower(trim((string) optional(auth()->user())->role));
        if (in_array($role, ['sales', 'manager'], true)) {
            $periodeList = $periodeList->filter(fn($p) => substr($p, 3) . substr($p, 0, 2) >= '202612')->values();
        }
        $showTrend = $this->isSpvPlanner();
        return view('data_logistik', compact('picList', 'areaList', 'periodeList', 'distChannelList', 'showTrend'));
    }
    /** Tren per periode shipment (12 bulan terakhir). Khusus role spvplanner. */
    public function trendBulanan(Request $request)
    {
        abort_unless($this->isSpvPlanner(), 403);

        // filter area/dist channel ikut halaman; filter tanggal sengaja tidak ikut supaya tren tetap terlihat
        $q = $this->newQuery();
        $this->filterByDistChannel($q);

        $areas = array_values(array_filter((array) $request->input('area', []), 'strlen'));
        if (!empty($areas)) {
            $q->whereIn('area', $areas);
        }
        if ($request->filled('dist_channel')) {
            $q->where('dist_channel', $request->dist_channel);
        }
        $q->whereNotNull('periode_shipment')->where('periode_shipment', '!=', '');

        $c = $this->kpiConds();

        $rows = $this->newQuery()
            ->whereIn('id', $this->groupIdsQuery($q))
            ->selectRaw("periode_shipment AS periode,
            COUNT(*) AS total,
            SUM(CASE WHEN {$c['ontime']} THEN 1 ELSE 0 END) AS ontime,
            SUM(CASE WHEN {$c['delay']}  THEN 1 ELSE 0 END) AS telat")
            ->groupBy('periode_shipment')
            ->orderByRaw('RIGHT(periode_shipment,4) DESC, LEFT(periode_shipment,2) DESC')
            ->limit(12)
            ->get();

        $nilai = (clone $q)
            ->selectRaw('periode_shipment AS periode, SUM(nilai_muatan) AS nilai')
            ->groupBy('periode_shipment')
            ->pluck('nilai', 'periode');

        return response()->json(
            $rows->reverse()->values()->map(fn($r) => [
                'periode' => $r->periode,
                'total'   => (int) $r->total,
                'ontime'  => (int) $r->ontime,
                'telat'   => (int) $r->telat,
                'nilai'   => (float) ($nilai[$r->periode] ?? 0),
            ])
        );
    }
    /* =========================================================
     * DATA LOGISTIK — ENDPOINT AJAX (SERVER-SIDE PAGINATION)
     * ========================================================= */
    public function dataLogistikAjax(Request $request)
    {
        $query = $this->baseFilteredQuery($request);

        $recordsTotal = $this->countGroups($query);

        $query = $this->applySearch($query, $request);

        $recordsFiltered = $this->countGroups($query);

        $query = $this->newQuery()->whereIn('id', $this->groupIdsQuery($query));

        // ---------- SORTING ----------


        $orderColIndex = (int) $request->input('order.0.column', 0);
        $orderDir      = strtolower($request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $orderColumn   = (string) $request->input("columns.{$orderColIndex}.name", '');


        // pastikan kolom benar-benar ada di tabel (hindari SQL error)
        if (!in_array($orderColumn, $this->searchableCols(), true)) {
            $orderColumn = 'tanggal_naik_logistik';
        }

        if ($orderColumn === 'no_shipment') {
            $query->orderByRaw("CAST(no_shipment AS UNSIGNED) {$orderDir}");
        } else {
            $query->orderBy($orderColumn, $orderDir)
                ->orderByRaw('CAST(no_shipment AS UNSIGNED) ASC');
        }

        $query->orderBy('tujuan')->orderBy('id');

        // ---------- PAGINATION ----------
        $start  = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 25);
        $length = $length > 0 ? min($length, 200) : 200;

        $rows = $query->skip($start)->take($length)->get();

        $shipments = $rows->pluck('no_shipment')->filter()->unique()->values();

        $groupAgg = $this->kunciSales($this->newQuery())   // sebelumnya $this->newQuery()
            ->whereIn('no_shipment', $shipments)
            ->select(
                'no_shipment',
                DB::raw("COALESCE(tujuan,'') as tujuan_key"),
                DB::raw('COUNT(*) as jml_do'),
                DB::raw('SUM(COALESCE(nilai_muatan,0)) as sum_nilai'),
                DB::raw('SUM(COALESCE(total_kubik,0)) as sum_kubik'),
                DB::raw('SUM(COALESCE(total_tonase,0)) as sum_tonase'),
                DB::raw('SUM(COALESCE(total_do_qty_car,0)) as sum_qty'),
                DB::raw('SUM(kirim_kontribusi) as sum_kontribusi'),
                DB::raw('MAX(COALESCE(biaya_kirim,0)) as sum_biaya'),
                DB::raw('SUM(COALESCE(selisih_qty,0)) as sum_selisih'),
                DB::raw('MAX(COALESCE(biaya_kuli,0)) as max_kuli')
            )
            ->groupBy('no_shipment', 'tujuan_key')
            ->get()
            ->keyBy(fn($g) => $g->no_shipment . '|' . $g->tujuan_key);

        // CR per shipment: jumlahkan semua tujuan dalam 1 shipment, lalu hitung CR-nya
        $crShipment = $groupAgg
            ->groupBy(fn($g) => $g->no_shipment)
            ->map(function ($grp) {
                $biaya  = $grp->sum(fn($g) => (float) ($g->sum_kontribusi ?? $g->sum_biaya));
                $muatan = $grp->sum(fn($g) => (float) $g->sum_nilai);

                return $muatan > 0 ? ($biaya / $muatan) * 100 : 0;
            });

        $shipmentAgg = Cache::remember(
            $this->table === 'logistik_storage' ? 'storage_shipment_agg' : 'logistik_shipment_agg',
            300,
            fn() => $this->shipmentAggregates()
        );

        // ---------- BANGUN BARIS OUTPUT ----------
        $data = $rows->map(function ($r) use ($shipmentAgg, $groupAgg, $crShipment) {

            $g = $groupAgg[$r->no_shipment . '|' . ($r->tujuan ?? '')] ?? null;
            if ($g) {
                $r->nilai_muatan     = $g->sum_nilai;
                $r->total_kubik      = $g->sum_kubik;
                $r->total_tonase     = $g->sum_tonase;
                $r->kirim_kontribusi = $g->sum_kontribusi;
                $r->biaya_kirim      = $g->sum_biaya;

                $q = (float) $g->sum_qty;
                $r->total_do_qty_car = floor($q) == $q ? (int) $q : $q;

                $sumSelisih          = (float) $g->sum_selisih;
                $r->selisih_qty      = $sumSelisih != 0 ? $sumSelisih : null;
                $r->qty_monitoring   = $q - $sumSelisih;
                $biayaKuli           = (float) $g->max_kuli;
                $r->biaya_kuli       = $biayaKuli;
                $r->total_biaya_kuli = $r->qty_monitoring * $biayaKuli;
            }

            $estimasi      = $this->computeEstimasiDanAlert($r);
            $estimasiAdmin = $this->computeEstimasiAdmin($r);

            return [
                'tanggal_naik_logistik_fmt'   => $this->fmtDate($r->tanggal_naik_logistik),
                'rencana_kirim_fmt'           => $this->fmtDate($r->rencana_kirim),
                'transport_lead_time'         => $r->transport_lead_time,
                'nama_driver'                 => $r->nama_driver,
                'no_pol'                      => $r->no_pol,
                'planner'                     => $r->planner,
                'no_shipment'                 => $r->no_shipment,
                'status_pengiriman_badge'     => $this->badgeStatusPengiriman($r),
                'dist_channel_badge'          => $this->badgeDistChannel($r->dist_channel),
                'tujuan_html' => $r->no_shipment
                    ? '<a href="#" class="btn-tujuan" data-shipment="' . e($r->no_shipment) . '" data-tujuan="' . e($r->tujuan) . '">▶ '
                    . e($r->tujuan) . ($g && $g->jml_do > 1 ? ' <span class="badge gray">' . $g->jml_do . ' DO</span>' : '') . '</a>'
                    : e($r->tujuan),

                'area'                        => $r->area,
                'kota'                        => $r->kota,
                'ketersediaan_unit_badge'     => $this->badgeKetersediaanUnit($r),
                'mobil'                       => $r->mobil,
                'total_do_qty_car'            => $r->total_do_qty_car,
                'nilai_muatan_fmt'            => 'Rp ' . number_format((float) $r->nilai_muatan, 0, ',', '.'),
                'kirim_kontribusi_fmt'        => $r->kirim_kontribusi !== null
                    ? 'Rp ' . number_format((float) $r->kirim_kontribusi, 0, ',', '.') : '-',
                'biaya_kirim_fmt'             => 'Rp ' . number_format((float) $r->biaya_kirim, 0, ',', '.'),
                'cr_fmt'                      => $this->formatCR($this->computeCR($r, $shipmentAgg)),
                'cr_shipment_fmt'             => $this->formatCR((float) ($crShipment[$r->no_shipment] ?? 0)),
                'kubikasi_fmt'                => $this->formatKubik($r->kubikasi ?? null),
                'tonase_fmt'                  => $this->formatTonase($r->tonase ?? null),
                'total_kubik_fmt'             => $this->formatKubik($r->total_kubik ?? null),
                'total_tonase_fmt'            => $this->formatTonase($r->total_tonase ?? null),
                'hasil_kubik_fmt'             => $this->formatHasilPersen($this->computeHasilKubik($r)),
                'hasil_tonase_fmt'            => $this->formatHasilPersen($this->computeHasilTonase($r)),
                'pengiriman_optimal_badge'    => $this->badgePengirimanOptimal($r, $shipmentAgg),
                'reason_optimal'              => $r->reason_optimal,
                'pengiriman_optimal_customer_badge' => $this->badgePengirimanOptimalCustomer($r),
                'reason_optimal_customer'     => $r->reason_optimal_customer ?: '-',
                'kategori_ekspedisi_badge'    => $this->badgeKategoriEkspedisi($r->kategori_ekspedisi),
                'ekpedisi'                    => $r->ekpedisi,
                'tanggal_dpt_unit_fmt'        => $this->fmtDate($r->tanggal_dpt_unit),
                'lama_waktu_pencarian'        => $r->lama_waktu_pencarian ?? '-',
                'sla_dapat_mobil_badge'       => $this->badgeSlaDapatMobil($r->sla_dapat_mobil),

                // GUDANG 1 (KACS)
                'planning_loading_fmt'        => $this->fmtDate($r->planning_loading),
                'tanggal_tiba_gudang_fmt'     => $this->fmtDate($r->tanggal_tiba_gudang),
                'waktu_tiba_gudang_fmt'       => $this->fmtWaktu($r->waktu_tiba_gudang),
                'tanggal_keluar_gudang_fmt'   => $this->fmtDate($r->tanggal_keluar_gudang),
                'waktu_keluar_gudang_fmt'     => $this->fmtWaktu($r->waktu_keluar_gudang),
                'reason_gudang'               => $r->reason_gudang ?: '-',
                'durasi_gudang1_fmt'          => $this->computeDurasiGudang($r->tanggal_tiba_gudang, $r->tanggal_keluar_gudang),
                'status_gudang1_badge'        => $this->badgeStatusOnTimeDelayByDate($r->tanggal_tiba_gudang, $r->tanggal_keluar_gudang),
                'sla_loading1_badge'          => $this->badgeSlaLoadingClean($r->tanggal_tiba_gudang, $r->tanggal_keluar_gudang),

                // GUDANG 2 (SENTUL)
                'planning_loading_2'          => $this->fmtDate($r->planning_loading_2 ?? null),
                'tanggal_tiba_gudang_2'       => $this->fmtDate($r->tanggal_tiba_gudang_2 ?? null),
                'waktu_tiba_gudang_2_fmt'     => $this->fmtWaktu($r->waktu_tiba_gudang_2),
                'tanggal_keluar_gudang_2'     => $this->fmtDate($r->tanggal_keluar_gudang_2 ?? null),
                'waktu_keluar_gudang_2_fmt'   => $this->fmtWaktu($r->waktu_keluar_gudang_2),
                'reason_gudang_2'             => $r->reason_gudang_2 ?: '-',
                'lama_digudang_2'             => $this->computeDurasiGudang($r->tanggal_tiba_gudang_2, $r->tanggal_keluar_gudang_2),
                'status_gudang2_badge'        => $this->badgeStatusOnTimeDelayByDate($r->tanggal_tiba_gudang_2, $r->tanggal_keluar_gudang_2),
                'sla_loading2_badge'          => $this->badgeSlaLoadingClean($r->tanggal_tiba_gudang_2, $r->tanggal_keluar_gudang_2),

                // GUDANG 3 (CCIE)
                ...$this->gudangExtraCells($r),
                'planning_loading_3'          => $this->fmtDate($r->planning_loading_3 ?? null),
                'tanggal_tiba_gudang_3'       => $this->fmtDate($r->tanggal_tiba_gudang_3 ?? null),
                'waktu_tiba_gudang_3_fmt'     => $this->fmtWaktu($r->waktu_tiba_gudang_3),
                'tanggal_keluar_gudang_3'     => $this->fmtDate($r->tanggal_keluar_gudang_3 ?? null),
                'waktu_keluar_gudang_3_fmt'   => $this->fmtWaktu($r->waktu_keluar_gudang_3),
                'reason_gudang_3'             => $r->reason_gudang_3 ?: '-',
                'lama_digudang_3'             => $this->computeDurasiGudang($r->tanggal_tiba_gudang_3, $r->tanggal_keluar_gudang_3),
                'status_gudang3_badge'        => $this->badgeStatusOnTimeDelayByDate($r->tanggal_tiba_gudang_3, $r->tanggal_keluar_gudang_3),
                'sla_loading3_badge'          => $this->badgeSlaLoadingClean($r->tanggal_tiba_gudang_3, $r->tanggal_keluar_gudang_3),

                'pic_monitoring'              => $r->pic_monitoring,
                'nama_kapal'                  => $r->nama_kapal,
                'etd'                         => $r->etd,
                'eta'                         => $r->eta,
                'status_kendaraan_badge'      => $this->badgeStatusKendaraan($r->status_kendaraan ?? null),
                'alert_badge'                 => $estimasi['alert_html'],

                'act_urutan_bongkar'          => $r->act_urutan_bongkar,
                'qty_monitoring'              => $r->qty_monitoring,
                'biaya_kuli'                  => $r->biaya_kuli ? 'Rp ' . number_format($r->biaya_kuli, 0, ',', '.') : '',
                'total_biaya_kuli'            => $r->total_biaya_kuli ? 'Rp ' . number_format($r->total_biaya_kuli, 0, ',', '.') : '',
                'selisih_qty'                 => $r->selisih_qty,
                'remarks_qty'                 => $r->remarks_qty,
                'act_pgi_date'                => $r->act_pgi_date ? Carbon::parse($r->act_pgi_date)->format('d/m/Y') : '-',

                'atd'                         => $r->atd,
                'ata'                         => $r->ata,
                'estimasi_tiba_fmt'           => $estimasi['estimasi_show'],
                'tanggal_tiba_fmt'            => $this->fmtDate($r->tanggal_tiba),
                'waktu_tiba_fmt'              => $this->fmtWaktu($r->waktu_tiba ?? null),
                'lama_perjalanan'             => $this->computeLamaPerjalananSimple($r),

                'sla_tiba_badge'              => $this->badgeOnTimeDelay($r->sla_tiba),
                'tanggal_bongkar_fmt'         => $this->fmtDate($r->tanggal_bongkar),
                'waktu_bongkar_fmt'           => $this->fmtWaktu($r->waktu_bongkar ?? null),
                'status_bongkar_badge'        => $this->badgeStatusBongkar($r),
                'overstay_days'               => $this->formatHari($r->overstay_days),
                'sla_bongkar_badge'           => $this->badgeOnTimeDelay($r->sla_bongkar),
                'reason_tiba'                 => $r->reason_tiba,
                'reason_bongkar'              => $r->reason_bongkar,
                'status_akhir_badge'          => $this->badgeStatusAkhir($r),
                'status_alert_badge'          => $this->badgeStatusAlert($r),

                'remarks'                     => $r->remarks,
                'route'                       => $r->route,
                'route_awal'                  => $r->route ? explode('-', trim($r->route))[0] : '-',
                'pulau'                       => $r->pulau,
                'via_kirim'                   => $r->via_kirim,
                'estimasi_admin_fmt'          => $estimasiAdmin ? $estimasiAdmin->format('d-m-Y') : '-',
                'estimasi_admin_status_badge' => $this->badgeEstimasiAdmin($r),
                'create_on_fmt'               => $this->fmtDate($r->create_on),
                'no_delivery'                 => e($r->no_delivery) ?: '-',
                'customer_reference'          => e($r->customer_reference) ?: '-',
                'sales_document'              => e($r->sales_document) ?: '-',
                'contract_end_date_fmt'       => $this->fmtDate($r->contract_end_date),
                'no_do'                       => e($r->no_do) ?: '-',
                'tanggal_shipment_fmt'        => $this->fmtDate($r->tanggal_shipment),
                // periode_shipment berisi string "MM-YYYY", tampilkan apa adanya
                'periode_shipment_fmt'        => $r->periode_shipment ?: '-',
            ];
        });

        return response()->json([
            'draw'            => (int) $request->input('draw', 1),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }
    // Tempel di dalam class LogistikController
    // Di LogistikController: GANTI method ringkasanUnitCustomer yang lama dengan 2 method ini

    // Di LogistikController: GANTI method ringkasanUnitCustomer yang lama dengan 2 method ini

    public function ringkasanUnitCustomer(Request $request)
    {
        // daftar periode yang memang ada datanya (terbaru di atas)
       $periodeList = collect($this->sumberList())->flatMap(function ($s) {
    $this->pakaiSumber($s);
    return $this->batasPeriode($this->kunciSales($this->newQuery()))
        ->whereNotNull('periode_shipment')->where('periode_shipment', '!=', '')
        ->distinct()->pluck('periode_shipment');
})->unique()->sortByDesc(fn($p) => substr($p, 3) . substr($p, 0, 2))->values();
        // default: bulan ini kalau ada datanya, kalau tidak periode terbaru
        $periode = $periodeList->intersect((array) $request->input('periode'))->values()->all()
            ?: [$periodeList->contains(date('m-Y')) ? date('m-Y') : $periodeList->first()];

        $kata = array_filter(array_map('trim', preg_split('/[,;]+/', (string) $request->input('cari'))), 'strlen');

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
$sumberDipilih = array_values(array_intersect($this->sumberList(), (array) $request->input('sumber')))
    ?: $this->sumberList();
$asli = $request->query();
$request->merge(['periode' => $kata ? $periodeList->all() : $periode]);
$rows = collect($sumberDipilih)->flatMap(function ($s) use ($request, $kata, $cols) {
    $this->pakaiSumber($s);
        $query = $this->baseFilteredQuery($request);
    $this->batasPeriode($query);   // tambahkan baris ini

    if ($kata) {
        $query->where(function ($w) use ($kata) {
            $tgl = $this->dateExpr('contract_end_date');
            foreach ($kata as $k) {
                foreach (['no_shipment', 'customer_reference', 'sales_document', 'no_do'] as $kolom) {
                    $w->orWhere($kolom, 'like', "%{$k}%");
                }
                $w->orWhereRaw("DATE_FORMAT({$tgl}, '%d-%m-%Y') LIKE ?", ["%{$k}%"]);
            }
        });
    }

    return $this->newQuery()->whereIn('id', $this->groupIdsQuery($query))->get($cols)
        ->each(fn($r) => $r->sumber = $s);
})->values();

$request->query->replace($asli);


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
            $r->lewat = $r->tahap === 'jalan' && $ts($r->estimasi_tiba) && $ts($r->estimasi_tiba) < $hari;
            $r->ok_tiba     = $tepat($r->sla_tiba);
            $r->ok_bongkar  = $r->tahap === 'selesai' ? $tepat($r->sla_bongkar) : null;
            $r->kontrak = str_starts_with(trim((string) $r->no_shipment), '4500');
        }

        $persen = function ($c, $f) {
            $isi = $c->filter(fn($r) => $r->$f !== null);
            return $isi->count() ? round($isi->filter(fn($r) => $r->$f)->count() / $isi->count() * 100) . '%' : '-';
        };

        $grup = $rows
            ->sortBy([fn($a, $b) => [$a->tahap === 'selesai', $b->umur] <=> [$b->tahap === 'selesai', $a->umur]])
            ->groupBy(fn($r) => $r->sumber . '|' . ($r->no_shipment ?: 'id' . $r->id));

      if ($request->tahap) {
    $grup = $grup->filter(fn($g) => $g->contains(fn($r) => match ($request->tahap) {
        'kontrak' => $r->kontrak,
        'lewat'   => $r->lewat,
        default   => !$r->kontrak && $r->tahap === $request->tahap,
    }));
}

        $page   = max(1, (int) $request->input('page', 1));
        $jmlHal = max(1, (int) ceil($grup->count() / 10));
        $page   = min($page, $jmlHal);
$halaman = $grup->forPage($page, 10)->flatten(1)->values();
$halaman->groupBy('sumber')->each(fn($d, $s) => $this->pakaiSumber($s)->detailRingkasan($d->values()));
        return view('ringkasan_unit_customer', [
            'total'   => $rows->count(),
           'jumlah'  => $rows->countBy(fn($r) => $r->kontrak ? 'kontrak' : $r->tahap),
            'lewat'   => $rows->where('lewat', true)->count(),
            'slaTiba' => $persen($rows, 'ok_tiba'),
            'slaBongkar' => $persen($rows, 'ok_bongkar'),
            'ditemukan' => $grup->count(),
            'page'    => $page,
            'jmlHal'  => $jmlHal,
            'periode' => $periode,
            'periodeList' => $periodeList,
         'items'       => $halaman,
'areaList'    => $this->listGabung('area'),
'channelList' => $this->listGabung('dist_channel'),
'sumberList'    => $this->sumberList(),
'sumberDipilih' => $sumberDipilih,
        ]);
    }

    /** Data lengkap hanya untuk baris yang tampil di halaman ini */
    private function detailRingkasan($daftar)
    {
        $full = $this->newQuery()->whereIn('id', $daftar->pluck('id'))->get()->keyBy('id');
        $agg = $this->kunciSales($this->newQuery())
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
            if (!in_array($d->tahap, ['jalan', 'bongkar', 'selesai'])) {
                $r->estimasi_tiba = null;
            }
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
          foreach ($this->namaGudang($d->sumber) as $s => $nama) {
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
            // total semua tujuan dalam 1 shipment, untuk CR shipment
            $semua       = $agg->filter(fn($x) => (string) $x->no_shipment === (string) $r->no_shipment);
            $biayaShip   = $semua->sum(fn($x) => (float) ($x->kontribusi ?? $x->biaya));
            $nilaiShip   = $semua->sum(fn($x) => (float) $x->nilai);
            $persenCr    = fn($b, $n) => $n > 0 ? number_format($b / $n * 100, 2, ',', '.') . '%' : '-';
            $keluarAkhir = collect($this->gudangSuffixes())
                ->map(fn($s) => $r->{"tanggal_keluar_gudang{$s}"})->filter()->max();

            $d->x = [
                'keluar'   => $waktu($keluarAkhir),
                'tiba'     => $waktu($r->tanggal_tiba),
                'bongkar'  => $waktu($r->tanggal_bongkar),
                'estimasi' => $waktu($r->estimasi_tiba),
                'overstay' => (int) $r->overstay_days,
                'alasan'   => array_filter([$r->reason_tiba, $r->reason_bongkar]),
                'kirim'    => [
                    'Qty terkirim'  => $g->qty ?? $r->total_do_qty_car ?? '-',
                    'Biaya kirim'   => $rp($biaya) ?? '-',
                    'Nilai barang'  => $rp($nilai) ?? '-',
                    'CR tujuan ini' => $persenCr($biaya, $nilai),
                    'CR shipment'   => $persenCr($biayaShip, $nilaiShip),
                ],
                'muat'     => [
                    'Kubik'  => [(float) ($g->kubik ?? $r->total_kubik), (float) $r->kubikasi],
                    'Tonase' => [(float) ($g->tonase ?? $r->total_tonase), (float) $r->tonase],
                ],
            ];
            $d->info = [
                'Armada' => $isi([
                    'Ekspedisi' => $r->ekpedisi,
                    'Mobil' => $r->mobil,
                    'No Pol' => $r->no_pol,
                    'Driver' => $r->nama_driver,
                    'Kapal' => $r->nama_kapal,
                    'ETD' => $r->etd,
                    'ETA' => $r->eta,
                    'Kategori' => $r->kategori_ekspedisi,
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
    public function dataLogistikDetail(Request $request)
    {
        $request->validate([
            'no_shipment' => 'required|string',
            'tujuan'      => 'nullable|string',
        ]);

        $q = $this->newQuery()->where('no_shipment', $request->no_shipment);
        $this->isSales() ? $this->batasPeriode($q) : $this->filterByDistChannel($q);
        $this->kunciSales($q);

        $tujuan = (string) $request->tujuan;
        $tujuan !== ''
            ? $q->where('tujuan', $tujuan)
            : $q->where(fn($x) => $x->whereNull('tujuan')->orWhere('tujuan', ''));

        $data = $q->orderBy('sales_document')->orderBy('id')->get()->map(fn($r) => [
            'sales_document'       => $r->sales_document ?: '-',
            'customer_reference'   => $r->customer_reference ?: '-',
            'contract_end_date'    => $this->fmtDate($r->contract_end_date),
            'no_do'                => $r->no_do ?: '-',
            'qty'                  => $r->total_do_qty_car,
            'nilai_muatan'         => 'Rp ' . number_format((float) $r->nilai_muatan, 0, ',', '.'),
            'kirim_kontribusi'     => $r->kirim_kontribusi !== null
                ? 'Rp ' . number_format((float) $r->kirim_kontribusi, 0, ',', '.') : '-',
            'kirim_kontribusi_raw' => (float) $r->kirim_kontribusi,
            'total_kubik'          => $this->formatKubik($r->total_kubik),
            'total_tonase'         => $this->formatTonase($r->total_tonase),
        ]);

        return response()->json(['data' => $data]);
    }

    /** Daftar kolom asli tabel (cache 1 jam) */
    private function searchableCols(): array
    {
        return Cache::remember('logistik_searchable_cols_' . $this->table, 3600, function () {
            return array_values(array_diff(
                Schema::getColumnListing($this->table),
                ['id', 'created_at', 'updated_at']
            ));
        });
    }

    /** Filter dasar: hak akses + dropdown + dash[...] (tanpa search box) */
    private function baseFilteredQuery(Request $request)
    {

        $query = $this->newQuery();
        $this->kunciSales($query);   // tambahkan ini

        $this->applyTanggalFilter($query, $request);

        if ($request->filled('pic_monitoring')) {
            $query->where('pic_monitoring', $request->pic_monitoring);
        }
        if ($request->filled('dist_channel')) {
            $query->whereIn('dist_channel', (array) $request->dist_channel);
        }

        $areas = array_values(array_filter((array) $request->input('area', []), 'strlen'));
        if (!empty($areas)) {
            $query->whereIn('area', $areas);
        }
        if ($request->filled('dist_channel')) {                         // ⬅️ BARU
            $query->where('dist_channel', $request->dist_channel);
        }

        $dash = $request->input('dash');
        if (!is_array($dash) || empty($dash)) {
            $dash = [];
            $refQuery = parse_url((string) $request->headers->get('referer'), PHP_URL_QUERY);
            if ($refQuery) {
                parse_str($refQuery, $dash);
            }
        }

        $dash = array_intersect_key($dash, array_flip([
            'tgl_basis',
            'date',
            'date_from',
            'date_to',
            'month',
            'year',
            'area',
            'dist_channel',
            'pulau',
        ]));
        $dash = array_filter($dash, fn($v, $k) => $k === 'area' ? (is_scalar($v) || is_array($v)) : is_scalar($v), ARRAY_FILTER_USE_BOTH);

        if (
            $request->filled('date_from') || $request->filled('date_to')
            || $request->filled('month') || $request->filled('year')
            || $request->filled('periode')
        ) {
            unset($dash['tgl_basis'], $dash['date_from'], $dash['date_to'], $dash['month'], $dash['year']);
        }
        if (!empty($areas)) {
            unset($dash['area']);
        }
        if ($request->filled('dist_channel')) {                         // ⬅️ BARU
            unset($dash['dist_channel']);
        }

        return $query;
    }
    private function kpiConds(): array
    {
        $e = fn($c) => "NULLIF(TRIM(`{$c}`), '') IS NULL";
        $f = fn($c) => "NULLIF(TRIM(`{$c}`), '') IS NOT NULL";

        return [
            'ontime'          => "UPPER(TRIM(sla_tiba)) = 'ON TIME' AND UPPER(TRIM(sla_bongkar)) = 'ON TIME'",
            'delay'           => "(UPPER(TRIM(sla_tiba)) = 'DELAY' OR UPPER(TRIM(sla_bongkar)) = 'DELAY')",
            'jalan'           => $e('tanggal_tiba'),
            'pending_bongkar' => $f('tanggal_tiba') . ' AND ' . $e('tanggal_bongkar'),
            'belum_unit'      => '(' . $e('rencana_kirim') . ' OR ' . $e('tanggal_dpt_unit') . ')',
        ];
    }

    /** Filter tabel saat kartu KPI diklik (?kpi=delay dst) */
    private function applyKpi($query, $key)
    {
        $conds = $this->kpiConds();

        if ($key && isset($conds[$key])) {
            $query->whereRaw('(' . $conds[$key] . ')');
        }

        return $query;
    }

    /** Endpoint angka kartu KPI. Filter sama persis dengan tabel; hitungan per shipment+tujuan (sama seperti tabel). */
    public function kpiCards(Request $request)
    {
        $query = $this->baseFilteredQuery($request);

        $sel = [];
        foreach ($this->kpiConds() as $k => $sql) {
            $sel[] = "COALESCE(SUM(CASE WHEN {$sql} THEN 1 ELSE 0 END), 0) AS {$k}";
        }

        $row = $this->newQuery()
            ->whereIn('id', $this->groupIdsQuery($query))
            ->selectRaw('COUNT(*) AS total, ' . implode(', ', $sel))
            ->first();

        return response()->json([
            'total'           => (int) $row->total,
            'ontime'          => (int) $row->ontime,
            'delay'           => (int) $row->delay,
            'jalan'           => (int) $row->jalan,
            'pending_bongkar' => (int) $row->pending_bongkar,
            'belum_unit'      => (int) $row->belum_unit,
            'nilai'           => (float) (clone $query)->sum('nilai_muatan'),
        ]);
    }

    /** Search box DataTables */
    private function applySearch($query, Request $request)
    {
        $searchValue = trim((string) $request->input('search.value'));
        if ($searchValue === '') {
            return $query;
        }

        $cols = $this->searchableCols();

        $variants = [$searchValue];
        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $searchValue, $m)) {
            $variants[] = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        $f = fn($c) => "NULLIF(TRIM({$c}), '') IS NOT NULL";
        $e = fn($c) => "NULLIF(TRIM({$c}), '') IS NULL";

        $sisa = "DATEDIFF(DATE(estimasi_tiba), CURDATE())";
        $num  = fn($c) => "CAST(COALESCE(NULLIF(TRIM({$c}),''),0) AS DECIMAL(20,4))";
        $estAdmin = "DATE_ADD(rencana_kirim, INTERVAL (CAST(COALESCE(NULLIF(TRIM(transport_lead_time),''),0) AS UNSIGNED)
         + CASE WHEN LOWER(TRIM(area)) = 'jawa barat' THEN 1 ELSE 0 END) DAY)";

        $posisi = "CASE WHEN " . $e('tanggal_dpt_unit') . " THEN 'MENCARI UNIT'"
            . " WHEN " . implode(' AND ', array_map(fn($s) => $e("planning_loading{$s}"), $this->gudangSuffixes()))
            . " AND " . $e('tanggal_tiba') . " THEN 'PERJALANAN KE GUDANG'";
        foreach (self::GUDANG as $s => $nama) {
            $posisi .= " WHEN " . $f("planning_loading{$s}") . " AND " . $e("tanggal_tiba_gudang{$s}")
                . " THEN 'PERJALANAN KE {$nama}'";
            $posisi .= " WHEN " . $f("planning_loading{$s}") . " AND " . $f("tanggal_tiba_gudang{$s}")
                . " AND " . $e("tanggal_keluar_gudang{$s}") . " THEN 'DI GUDANG {$nama}'";
        }
        $posisi .= " WHEN " . $e('tanggal_tiba') . " THEN 'PERJALANAN KE TUJUAN'"
            . " WHEN " . $f('tanggal_bongkar') . " THEN 'SUDAH SELESAI'"
            . " ELSE 'SUDAH TIBA TUJUAN' END";

        $computed = [
            "CASE WHEN {$e('rencana_kirim')} OR {$e('tanggal_dpt_unit')} THEN 'BELUM DAPAT' ELSE 'SUDAH DAPAT' END",
            $posisi,
            "CASE WHEN {$f('tanggal_tiba')} THEN 'TIBA'
              WHEN {$e('estimasi_tiba')} THEN ''
              WHEN {$sisa} < 0 THEN CONCAT('Pending Tiba H+', ABS({$sisa}))
              WHEN {$sisa} <= 7 THEN CONCAT('H-', {$sisa})
              ELSE 'ON TRACK' END",
            "CASE WHEN {$f('tanggal_bongkar')} THEN 'Sudah Bongkar'
              WHEN {$f('tanggal_tiba')} THEN CONCAT('Pending Bongkar H+', GREATEST(0, DATEDIFF(CURDATE(), DATE(tanggal_tiba))))
              ELSE '' END",
            "CASE WHEN {$e('tanggal_tiba')} THEN 'Dalam Perjalanan'
              WHEN {$e('tanggal_bongkar')} THEN 'Sudah Tiba Dalam Pembongkaran'
              WHEN UPPER(TRIM(sla_tiba)) = 'ON TIME' AND UPPER(TRIM(sla_bongkar)) = 'ON TIME' THEN 'Pengiriman On Time'
              ELSE 'Pengiriman Delay' END",
            "CASE WHEN UPPER(TRIM(sla_tiba)) = 'ON TIME' AND UPPER(TRIM(sla_bongkar)) = 'ON TIME' THEN 'Delivered Ontime'
              WHEN UPPER(TRIM(sla_tiba)) = 'DELAY'   AND UPPER(TRIM(sla_bongkar)) = 'ON TIME' THEN 'Delay Perjalanan'
              WHEN UPPER(TRIM(sla_tiba)) = 'ON TIME' AND UPPER(TRIM(sla_bongkar)) = 'DELAY'   THEN 'Delay Pembongkaran'
              WHEN UPPER(TRIM(sla_tiba)) = 'DELAY'   AND UPPER(TRIM(sla_bongkar)) = 'DELAY'   THEN 'Delivered Delay'
              ELSE 'Belum Selesai' END",
            "CASE WHEN {$num('kubikasi')} <= 0 AND {$num('tonase')} <= 0 THEN ''
              WHEN ({$num('kubikasi')} > 0 AND {$num('total_kubik')} / {$num('kubikasi')} * 100 >= 85)
                OR ({$num('tonase')}   > 0 AND {$num('total_tonase')} / {$num('tonase')}   * 100 >= 85) THEN 'Optimal'
              ELSE 'Tidak Optimal' END",
            "CASE WHEN {$e('rencana_kirim')} THEN ''
              WHEN {$f('tanggal_tiba')} THEN CASE WHEN tanggal_tiba <= {$estAdmin} THEN 'On Time' ELSE 'Delay' END
              WHEN CURDATE() > DATE({$estAdmin}) THEN 'Delay'
              ELSE 'Belum Tiba' END",
            "CASE WHEN {$e('rencana_kirim')} THEN '' ELSE DATE_FORMAT({$estAdmin}, '%d-%m-%Y') END",
        ];

        $query->where(function ($q) use ($variants, $cols, $computed) {
            foreach ($variants as $v) {
                $like = "%{$v}%";
                foreach ($cols as $c) {
                    $q->orWhereRaw("CAST(`{$c}` AS CHAR) LIKE ?", [$like]);
                }
                foreach ($computed as $x) {
                    $q->orWhereRaw("({$x}) LIKE ?", [$like]);
                }
            }
        });

        return $query;
    }

    /** Subquery: 1 id wakil (MIN id) per shipment+tujuan dari query yang sudah terfilter */
    private function groupIdsQuery($query)
    {
        return (clone $query)
            ->select(DB::raw('MIN(id) as id'))
            ->groupByRaw("COALESCE(NULLIF(TRIM(no_shipment),''), CONCAT('id', id)), COALESCE(tujuan,'')");
    }

    private function countGroups($query): int
    {
        return DB::query()->fromSub($this->groupIdsQuery($query), 'g')->count();
    }

    private function fmtWaktu($value): string
    {
        if (empty($value)) {
            return '-';
        }
        return substr((string) $value, 0, 5);
    }

    private function formatHari($value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        return $value . ' Hari';
    }

    /* =========================================================
     * ARCHIVE / DELETE ALL
     * ========================================================= */
    public function archiveAll()
    {
        $cols = array_values(array_diff(
            array_intersect(
                Schema::getColumnListing('logistik_pengiriman'),
                Schema::getColumnListing('logistik_storage')
            ),
            ['id']
        ));
        $list = '`' . implode('`,`', $cols) . '`';

        $moved = 0;

        DB::transaction(function () use ($list, &$moved) {
            DB::insert("INSERT INTO logistik_storage ({$list}) SELECT {$list} FROM logistik_pengiriman");
            $moved = DB::table('logistik_pengiriman')->delete();
        });

        Cache::forget('logistik_shipment_agg');
        Cache::forget('storage_shipment_agg');
        Cache::forget('storage_list_area');
        foreach (['area', 'dist_channel', 'pic_monitoring'] as $c) {
            Cache::forget("list_{$c}");
        }

        return back()->with('success', "{$moved} baris berhasil dipindahkan ke Storage");
    }

    public function archiveByPeriode(Request $request)
    {
        $request->validate(['periode' => ['required', 'regex:/^\d{2}-\d{4}$/']]); // MM-YYYY
        $periode = $request->periode;

        $cols = array_values(array_diff(
            array_intersect(
                Schema::getColumnListing('logistik_pengiriman'),
                Schema::getColumnListing('logistik_storage')
            ),
            ['id']
        ));

        if (!in_array('periode_shipment', $cols, true)) {
            return back()->with('error', "Kolom periode_shipment belum ada di tabel logistik_storage.");
        }

        $list = '`' . implode('`,`', $cols) . '`';

        $moved = 0;

        DB::transaction(function () use ($list, $periode, &$moved) {
            DB::insert(
                "INSERT INTO logistik_storage ({$list})
             SELECT {$list} FROM logistik_pengiriman WHERE periode_shipment = ?",
                [$periode]
            );
            $moved = DB::table('logistik_pengiriman')->where('periode_shipment', $periode)->delete();
        });

        if ($moved === 0) {
            return back()->with('error', "Tidak ada data untuk periode {$periode}.");
        }

        Cache::forget('logistik_shipment_agg');
        Cache::forget('storage_shipment_agg');
        Cache::forget('storage_list_area');
        foreach (['area', 'dist_channel', 'pic_monitoring'] as $c) {
            Cache::forget("list_{$c}");
        }

        return back()->with('success', "{$moved} baris periode {$periode} berhasil dipindahkan ke Storage");
    }

    public function deleteAll()
    {
        DB::table('logistik_pengiriman')->delete();

        return back()->with('success', 'Semua data berhasil dihapus');
    }

    public function monitoring()
    {
        $logistik = LogistikPengiriman::latest()->get();
        $areaList = $this->cachedList('area');

        return view('monitoring.data_monitoring', compact('logistik', 'areaList'));
    }

    /* =========================================================
     * ARMADA
     * ========================================================= */
    public function armada(Request $request)
    {
        $query = DB::table('logistik_pengiriman')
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
                $tibaGudang = $this->getTibaGudangTerdekat($row);

                if ($row->tanggal_dpt_unit && $tibaGudang) {
                    $awal = new \DateTime(date('Y-m-d H:i:s', strtotime($row->tanggal_dpt_unit)));
                    $akhir = new \DateTime(date('Y-m-d H:i:s', strtotime($tibaGudang)));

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

    public function edit($id)
    {
        $data['logistik'] = LogistikPengiriman::findOrFail($id);
        return view('edit', $data);
    }

    public function update(Request $request, $id)
    {
        $logistik = LogistikPengiriman::findOrFail($id);
        $logistik->update($request->all());

        return redirect('/logistik')->with('success', 'Data berhasil diupdate');
    }

    public function destroy($id)
    {
        LogistikPengiriman::findOrFail($id)->delete();
        return redirect('/logistik')->with('success', 'Data berhasil dihapus');
    }

    public function belumArmada(Request $request)
    {
        $query = DB::table('logistik_pengiriman')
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

        $logistik = $query->orderBy('tanggal_naik_logistik', 'DESC')->get();

        return view('planner.belum_armada', compact('logistik'));
    }

    public function store(Request $request)
    {
        LogistikPengiriman::create($request->all());
        return back()->with('success', 'Data berhasil ditambah');
    }

    public function delete($id)
    {
        LogistikPengiriman::findOrFail($id)->delete();
        return back()->with('success', 'Data dihapus');
    }

    public function chartStatus()
    {
        return LogistikPengiriman::select('status_akhir', DB::raw('COUNT(*) as total'))
            ->groupBy('status_akhir')
            ->get();
    }

    public function slaOntime(Request $request)
    {
        $query = LogistikPengiriman::query();

        if ($request->bulan) {
            $query->whereMonth('tanggal_naik_logistik', $request->bulan);
        }

        if ($request->tahun) {
            $query->whereYear('tanggal_naik_logistik', $request->tahun);
        }

        if ($request->area) {
            $query->where('area', $request->area);
        }

        $list = $query->where('status_akhir', 'On Time')->get();
        $list_area = $this->cachedList('area');
        $title = "SLA ONTIME";

        return view('sla_ontime', compact('list', 'list_area', 'title'));
    }

    public function index()
    {
        $total = LogistikPengiriman::count();

        $ontime = LogistikPengiriman::whereIn('status_akhir', ['On Time', 'Ontime'])->count();
        $delay  = LogistikPengiriman::whereIn('status_akhir', ['Delay', 'Critical Delay'])->count();

        $summary_area = LogistikPengiriman::select('area', DB::raw('COUNT(*) as total'))
            ->groupBy('area')
            ->orderByDesc('total')
            ->get();

        return view('dashboard', compact('total', 'ontime', 'delay', 'summary_area'));
    }

    public function slaDelay(Request $request)
    {
        $query = LogistikPengiriman::query();

        if ($request->bulan) {
            $query->whereMonth('tanggal_naik_logistik', $request->bulan);
        }

        if ($request->tahun) {
            $query->whereYear('tanggal_naik_logistik', $request->tahun);
        }

        if ($request->area) {
            $query->where('area', $request->area);
        }

        $list = $query->whereIn('status_akhir', ['Delay', 'Critical Delay'])->get();
        $list_area = $this->cachedList('area');
        $title = "SLA DELAY";

        return view('sla_delay', compact('list', 'list_area', 'title'));
    }

    public function dashboardPlanner()
    {
        $total = DB::table('logistik_pengiriman')->count();

        $ontime = DB::table('logistik_pengiriman')
            ->whereIn('status_akhir', ['On Time', 'Ontime'])
            ->count();

        $delay = DB::table('logistik_pengiriman')
            ->whereIn('status_akhir', ['Delay', 'Critical Delay'])
            ->count();

        return view('planner.dashboard', compact('total', 'ontime', 'delay'));
    }

    public function ontimeCustomer(Request $request)
    {
        $bulan = $request->bulan;
        $tahun = $request->tahun;

        $query = DB::table('logistik_pengiriman_new');

        if ($bulan) {
            $query->whereMonth('tanggal_tiba', $bulan);
        }

        if ($tahun) {
            $query->whereYear('tanggal_tiba', $tahun);
        }

        $logistik = $query->get();

        foreach ($logistik as $row) {
            $row->status_customer = 'DELAY';

            if (!empty($row->rencana_kirim) && !empty($row->tanggal_tiba)) {
                if (strtotime($row->tanggal_tiba) <= strtotime($row->rencana_kirim)) {
                    $row->status_customer = 'ONTIME';
                }
            }
        }

        return view('logistik.ontime_customer', compact('logistik'));
    }

    public static function kpi($query)
    {
        return [
            'total_data' => (clone $query)->count(),

            'gudang_ontime' => (clone $query)->where(function ($q) {
                $q->where('sla_loading', 'H+0')->orWhere('status', 'On Time');
            })->count(),

            'gudang_delay' => (clone $query)->where(function ($q) {
                $q->where('sla_loading', 'H+1')->orWhere('status', 'Delay');
            })->count(),
        ];
    }

    public static function summaryArea($query)
    {
        return (clone $query)
            ->select(
                'area',
                DB::raw('COUNT(*) as total_shipment'),
                DB::raw('SUM(biaya_kirim) as total_biaya'),
                DB::raw('SUM(nilai_muatan) as total_muatan')
            )
            ->groupBy('area')
            ->get();
    }

    public function dashboardSpv()
    {
        $data = LogistikPengiriman::all();
        return view('spv.dashboard', compact('data'));
    }

    public function dashboardManager(Request $request)
    {
        $date  = $request->date;
        $month = $request->month;
        $year  = $request->year;

        $base = DB::table('logistik_pengiriman');

        if ($date) {
            $base->whereDate('created_at', $date);
        }

        if ($month) {
            $base->whereMonth('created_at', substr($month, 5, 2))
                ->whereYear('created_at', substr($month, 0, 4));
        }

        if ($year) {
            $base->whereYear('created_at', $year);
        }

        $total_data = (clone $base)->count();

        $gudang_ontime = (clone $base)->whereRaw("LOWER(status) LIKE '%on%'")->count();
        $gudang_delay  = (clone $base)->whereRaw("LOWER(status) LIKE '%delay%'")->count();

        $customer_ontime = (clone $base)
            ->whereNotNull('tanggal_tiba')
            ->where('tanggal_tiba', '!=', '')
            ->whereIn('status_akhir', ['On Time', 'ONTIME'])
            ->count();

        $customer_delay = (clone $base)
            ->whereNotNull('tanggal_tiba')
            ->where('tanggal_tiba', '!=', '')
            ->whereIn('status_akhir', ['Delay', 'DELAY', 'Critical Delay'])
            ->count();

        $bongkar_ontime = (clone $base)
            ->whereNotNull('tanggal_bongkar')
            ->where('tanggal_bongkar', '!=', '')
            ->where('sla_bongkar', 'H+0')
            ->count();

        $bongkar_delay = (clone $base)
            ->whereNotNull('tanggal_bongkar')
            ->where('tanggal_bongkar', '!=', '')
            ->whereRaw("
                LOWER(sla_bongkar) LIKE '%delay%'
                OR LOWER(sla_bongkar) LIKE '%h+1%'
                OR LOWER(sla_bongkar) LIKE '%h+2%'
                OR LOWER(sla_bongkar) LIKE '%h>2%'
            ")
            ->count();

        $summary_area = (clone $base)
            ->select(
                'area',
                DB::raw('COUNT(*) as total_shipment'),
                DB::raw("SUM(CASE WHEN biaya_kirim IS NULL THEN 0 ELSE biaya_kirim END) as total_biaya"),
                DB::raw("SUM(CASE WHEN nilai_muatan IS NULL THEN 0 ELSE nilai_muatan END) as total_muatan")
            )
            ->groupBy('area')
            ->get();

        $summary_tujuan = (clone $base)
            ->select(
                'tujuan',
                DB::raw('COUNT(*) as total_shipment'),
                DB::raw("SUM(biaya_kirim) as total_biaya"),
                DB::raw("SUM(nilai_muatan) as total_muatan")
            )
            ->groupBy('tujuan')
            ->get();

        $ekspedisi = (clone $base)
            ->select('kategori_ekspedisi', DB::raw('COUNT(*) as total'))
            ->groupBy('kategori_ekspedisi')
            ->get();

        $label = $ekspedisi->pluck('kategori_ekspedisi');
        $value = $ekspedisi->pluck('total');

        $totalNilaiMuatan = (clone $base)->sum('nilai_muatan');
        $totalBiayaKirim  = (clone $base)->sum('biaya_kirim');

        $planner_ontime = $gudang_ontime;
        $planner_delay  = $gudang_delay;
        $planner_armada = (clone $base)->whereNotNull('mobil')->count();
        $planner_belum_armada = (clone $base)->whereNull('mobil')->count();

        $total_tiba = (clone $base)
            ->whereNotNull('tanggal_tiba')
            ->where('tanggal_tiba', '!=', '')
            ->count();

        $total_bongkar = (clone $base)
            ->whereNotNull('tanggal_bongkar')
            ->where('tanggal_bongkar', '!=', '')
            ->count();

        $summary_monitoring = [
            'tiba_ontime'    => $total_tiba ? round(($customer_ontime / $total_tiba) * 100, 2) : 0,
            'tiba_delay'     => $total_tiba ? round(($customer_delay / $total_tiba) * 100, 2) : 0,
            'bongkar_ontime' => $total_bongkar ? round(($bongkar_ontime / $total_bongkar) * 100, 2) : 0,
            'bongkar_delay'  => $total_bongkar ? round(($bongkar_delay / $total_bongkar) * 100, 2) : 0,
        ];

        return view('manager.dashboard', compact(
            'total_data',
            'gudang_ontime',
            'gudang_delay',
            'customer_ontime',
            'customer_delay',
            'bongkar_ontime',
            'bongkar_delay',
            'summary_area',
            'summary_tujuan',
            'totalNilaiMuatan',
            'totalBiayaKirim',
            'label',
            'value',
            'planner_ontime',
            'planner_delay',
            'planner_armada',
            'planner_belum_armada',
            'summary_monitoring'
        ));
    }

    private function dashboardData()
    {
        return [
            'total' => DB::table('logistik_pengiriman')->count(),
            'ontime' => DB::table('logistik_pengiriman')
                ->whereIn('status_akhir', ['On Time', 'Ontime'])->count(),
            'delay' => DB::table('logistik_pengiriman')
                ->whereIn('status_akhir', ['Delay', 'Critical Delay'])->count(),
        ];
    }

    /* =========================================================================
     *  HELPER / PRESENTER METHODS
     * ========================================================================= */

    /** Cache dropdown list 1 jam */
    private function cachedList(string $column)
    {
        return Cache::remember("list_{$column}", 3600, function () use ($column) {
            return DB::table('logistik_pengiriman')
                ->select($column)
                ->whereNotNull($column)
                ->distinct()
                ->orderBy($column)
                ->pluck($column);
        });
    }

    private function fmtDate($value, string $format = 'd-m-Y')
    {
        if (empty($value) || $value === 'mm/dd/yyyy') {
            return '-';
        }
        $ts = strtotime((string) $value);
        return $ts === false ? (string) $value : date($format, $ts);
    }

    /** Agregat per no_shipment (dipakai untuk Cost Ratio & optimal). */
    private function shipmentAggregates(): array
    {
        return DB::table($this->table)
            ->select(
                'no_shipment',
                DB::raw('SUM(nilai_muatan) as total_muatan'),
                DB::raw('MAX(biaya_kirim) as total_biaya'),
                DB::raw('SUM(COALESCE(total_kubik, 0)) as sum_kubik'),
                DB::raw('SUM(COALESCE(total_tonase, 0)) as sum_tonase'),
                DB::raw('MAX(kubikasi) as kubikasi'),
                DB::raw('MAX(tonase) as tonase')
            )
            ->whereNotNull('no_shipment')
            ->where('no_shipment', '!=', '')
            ->groupBy('no_shipment')
            ->get()
            ->keyBy('no_shipment')
            ->map(fn($g) => [
                'total_muatan' => (float) $g->total_muatan,
                'total_biaya'  => (float) $g->total_biaya,
                'sum_kubik'    => (float) $g->sum_kubik,
                'sum_tonase'   => (float) $g->sum_tonase,
                'kubikasi'     => (float) $g->kubikasi,
                'tonase'       => (float) $g->tonase,
            ])
            ->toArray();
    }

    private function computeCR($r, array $shipmentAgg): float
    {
        $muatan = (float) $r->nilai_muatan;
        $biaya  = (float) ($r->kirim_kontribusi ?? $r->biaya_kirim);

        return $muatan > 0 ? ($biaya / $muatan) * 100 : 0;
    }

    private function formatPersen($value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        return number_format((float) $value, 2, ',', '.') . '%';
    }

    private function formatKubik($value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        return number_format((float) $value, 2, ',', '.');
    }

    private function formatTonase($value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }
        return number_format((float) $value, 2, ',', '.');
    }

    private function computeHasilKubik($r): ?float
    {
        $totalMuatan = (float) ($r->total_kubik ?? 0);
        $kapasitas   = (float) ($r->kubikasi ?? 0);

        if ($kapasitas <= 0) {
            return null;
        }

        return ($totalMuatan / $kapasitas) * 100;
    }

    private function computeHasilTonase($r): ?float
    {
        $totalMuatan = (float) ($r->total_tonase ?? 0);
        $kapasitas   = (float) ($r->tonase ?? 0);

        if ($kapasitas <= 0) {
            return null;
        }

        return ($totalMuatan / $kapasitas) * 100;
    }

    private function formatHasilPersen(?float $value): string
    {
        if ($value === null) {
            return '-';
        }
        return number_format($value, 2, ',', '.') . '%';
    }

    /**
     * PER SHIPMENT: hasil kubik/tonase semua baris di no_shipment yang sama dijumlahkan.
     * Optimal jika salah satunya >= 85%.
     */
    private function badgePengirimanOptimal($r, array $shipmentAgg = []): string
    {
        $no  = trim((string) $r->no_shipment);
        $agg = ($no !== '' && isset($shipmentAgg[$no])) ? $shipmentAgg[$no] : null;

        if ($agg && isset($agg['sum_kubik'])) {
            $kapKubik    = $agg['kubikasi'];
            $kapTonase   = $agg['tonase'];
            $hasilKubik  = $kapKubik  > 0 ? ($agg['sum_kubik']  / $kapKubik)  * 100 : null;
            $hasilTonase = $kapTonase > 0 ? ($agg['sum_tonase'] / $kapTonase) * 100 : null;
        } else {
            $hasilKubik  = $this->computeHasilKubik($r);
            $hasilTonase = $this->computeHasilTonase($r);
        }

        if ($hasilKubik === null && $hasilTonase === null) {
            return '<span class="badge gray">-</span>';
        }

        $isOptimal = ($hasilKubik !== null && $hasilKubik >= 85)
            || ($hasilTonase !== null && $hasilTonase >= 85);

        return $isOptimal
            ? '<span class="badge green">✅ Optimal</span>'
            : '<span class="badge orange">⚠️ Tidak Optimal</span>';
    }

    /** PER CUSTOMER (per baris/tujuan) */
    private function badgePengirimanOptimalCustomer($r): string
    {
        $hasilKubik  = $this->computeHasilKubik($r);
        $hasilTonase = $this->computeHasilTonase($r);

        if ($hasilKubik === null && $hasilTonase === null) {
            return '<span class="badge gray">-</span>';
        }

        $isOptimal = ($hasilKubik !== null && $hasilKubik >= 85)
            || ($hasilTonase !== null && $hasilTonase >= 85);

        return $isOptimal
            ? '<span class="badge green">✅ Optimal</span>'
            : '<span class="badge orange">⚠️ Tidak Optimal</span>';
    }

    private function formatCR(float $cr): string
    {
        return $cr > 0
            ? '<span class="text-primary font-weight-bold" style="color:#0056b3;font-weight:bold;">' . number_format($cr, 4, ',', '.') . '%</span>'
            : '<span class="text-muted" style="color:#9e9e9e;font-size:11px;">0,0000%</span>';
    }

    private function badgeSLA($sla): string
    {
        $sla = trim((string) $sla);

        if ($sla === '' || $sla === '-' || $sla === 'null') {
            return '<span class="badge badge-gray">-</span>';
        }

        $slaLower = strtolower($sla);

        if (in_array($slaLower, ['sesuai sla', 'on time', 'ontime', 'h+0'])) {
            return '<span class="badge badge-green">' . e($sla) . '</span>';
        }

        if (preg_match('/^h\+1$/i', $sla)) {
            return '<span class="badge badge-orange">' . e($sla) . '</span>';
        }

        if (preg_match('/^h\+\d+$/i', $sla)) {
            return '<span class="badge badge-red">' . e($sla) . '</span>';
        }

        return '<span class="badge badge-gray">' . e($sla) . '</span>';
    }

    private function badgeOnTimeDelay($value): string
    {
        $value = trim((string) $value);

        if ($value === '' || $value === '-') {
            return '-';
        }

        if (strtolower($value) === 'on time') {
            return '<span class="badge green">On Time</span>';
        }

        return '<span class="badge red">' . e($value) . '</span>';
    }

    private function badgeSlaDapatMobil($sla): string
    {
        $sla = trim((string) $sla);

        if (empty($sla)) {
            return '<span class="badge gray">-</span>';
        }

        if (strtolower($sla) === 'on time' || strtoupper($sla) === 'H+0') {
            return '<span class="badge green">' . e($sla) . '</span>';
        }

        if (strtolower($sla) === 'delay') {
            return '<span class="badge red">Delay</span>';
        }

        if (preg_match('/h\+1/i', $sla)) {
            return '<span class="badge orange">' . e($sla) . '</span>';
        }

        if (preg_match('/h\+/i', $sla)) {
            return '<span class="badge red">' . e($sla) . '</span>';
        }

        return '<span class="badge gray">' . e($sla) . '</span>';
    }

    private function badgeDistChannel($channel): string
    {
        $channel = trim((string) $channel);

        $classes = [
            'badge-green',
            'badge-blue',
            'badge-orange',
            'badge-red',
            'badge-purple',
            'badge-pink',
            'badge-cyan',
            'badge-yellow',
        ];

        $badgeClass = $channel
            ? $classes[abs(crc32($channel)) % count($classes)]
            : 'badge-default';

        return '<span class="badge ' . $badgeClass . '">' . e($channel ?: '-') . '</span>';
    }

    private function badgeKetersediaanUnit($r): string
    {
        if (empty($r->rencana_kirim) || empty($r->tanggal_dpt_unit)) {
            return '<span class="badge-status status-belum">BELUM DAPAT</span>';
        }

        return '<span class="badge-status status-sudah">SUDAH DAPAT</span>';
    }

    private function badgeKategoriEkspedisi($kategori): string
    {
        $kategori = $kategori ?? '-';

        if (empty($kategori) || $kategori === '-') {
            return '<span class="badge gray">-</span>';
        }

        if (strtolower($kategori) === 'kontrak') {
            return '<span class="badge yellow">Kontrak</span>';
        }

        if (strtolower($kategori) === 'oncall') {
            return '<span class="badge blue">Oncall</span>';
        }

        return '<span class="badge orange">' . e($kategori) . '</span>';
    }
    private function gudangList($r): array
    {
        $out = [];
    foreach ($this->namaGudang($r->sumber ?? null) as $s => $nama) {
            $out[] = [
                'nama'     => $nama,
                'planning' => $r->{"planning_loading{$s}"},
                'tiba'     => $r->{"tanggal_tiba_gudang{$s}"},
                'keluar'   => $r->{"tanggal_keluar_gudang{$s}"},
            ];
        }
        return $out;
    }
    private function badgeStatusPengiriman($r): string
    {
        $dpt = $r->tanggal_dpt_unit;
        $tibaAkhir = $r->tanggal_tiba;
        $bongkarAkhir = $r->tanggal_bongkar;

        $gudang = collect($this->gudangList($r))
            ->filter(fn($g) => !empty($g['planning']))
            ->sortBy(fn($g) => strtotime($g['planning']))
            ->values();

        $adaPlanningGudang = $gudang->count() > 0;

        $adaPlanningGudang = $gudang->count() > 0;
        $statusGudang = null;

        foreach ($gudang as $g) {
            if (empty($g['tiba'])) {
                $statusGudang = ['status' => 'PERJALANAN KE ' . $g['nama'], 'badge' => 'yellow'];
                break;
            }

            if (!empty($g['tiba']) && empty($g['keluar'])) {
                $statusGudang = ['status' => 'DI GUDANG ' . $g['nama'], 'badge' => 'blue'];
                break;
            }
        }

        if (empty($dpt)) {
            $status = 'MENCARI UNIT';
            $badge = 'red';
        } elseif (!$adaPlanningGudang && empty($tibaAkhir)) {
            $status = 'PERJALANAN KE GUDANG';
            $badge = 'orange';
        } elseif ($statusGudang) {
            $status = $statusGudang['status'];
            $badge = $statusGudang['badge'];
        } elseif (empty($tibaAkhir)) {
            $status = 'PERJALANAN KE TUJUAN';
            $badge = 'yellow';
        } elseif (!empty($tibaAkhir) && !empty($bongkarAkhir)) {
            $status = 'SUDAH SELESAI';
            $badge = 'green';
        } elseif (!empty($tibaAkhir)) {
            $status = 'SUDAH TIBA TUJUAN';
            $badge = 'pink';
        } else {
            $status = '-';
            $badge = 'gray';
        }

        return '<span class="badge ' . $badge . '">' . e($status) . '</span>';
    }

    private function getStatusGudangAktif($r): ?array
    {
        $gudang = collect($this->gudangList($r))
            ->filter(fn($g) => !empty($g['planning']))
            ->sortBy(fn($g) => strtotime($g['planning']))
            ->values();

        foreach ($gudang as $g) {
            if (empty($g['tiba'])) {
                return ['status' => 'PERJALANAN KE ' . $g['nama']];
            }
        }

        return null;
    }

    private function computeEstimasiDanAlert($r): array
    {
        $statusGudang = $this->getStatusGudangAktif($r);

        if ($statusGudang) {
            return [
                'estimasi_show' => $statusGudang['status'],
                'alert_html' => '<span class="badge gray">-</span>',
            ];
        }
        $posisi = strip_tags($this->badgeStatusPengiriman($r));

        // belum keluar gudang terakhir: estimasi dan alert disembunyikan
        if (empty($r->tanggal_tiba) && $posisi !== 'PERJALANAN KE TUJUAN') {
            return [
                'estimasi_show' => $posisi,
                'alert_html'    => '<span class="badge gray">-</span>',
            ];
        }

        $estimasi = !empty($r->estimasi_tiba) ? strtotime($r->estimasi_tiba) : null;
        $estimasiShow = $estimasi ? date('d-m-Y', $estimasi) : '-';

        if ($r->tanggal_tiba) {
            return [
                'estimasi_show' => $estimasiShow,
                'alert_html' => '<span class="badge green">✅ TIBA</span>',
            ];
        }

        if (!$estimasi) {
            return [
                'estimasi_show' => $estimasiShow,
                'alert_html' => '<span class="badge gray">-</span>',
            ];
        }

        $today = strtotime(date('Y-m-d'));
        $hariSisa = floor(($estimasi - $today) / 86400);

        if ($hariSisa < 0) {
            $alertText = 'Pending Tiba H+' . abs($hariSisa);
            $alertClass = 'red';
        } elseif ($hariSisa == 0) {
            $alertText = 'H-0';
            $alertClass = 'red';
        } elseif ($hariSisa == 1) {
            $alertText = 'H-1';
            $alertClass = 'red';
        } elseif ($hariSisa == 2 || $hariSisa == 3) {
            $alertText = 'H-' . $hariSisa;
            $alertClass = 'orange';
        } elseif ($hariSisa <= 7) {
            $alertText = 'H-' . $hariSisa;
            $alertClass = 'blue';
        } else {
            $alertText = 'ON TRACK';
            $alertClass = 'green';
        }

        return [
            'estimasi_show' => $estimasiShow,
            'alert_html' => '<span class="badge ' . $alertClass . '">' . e($alertText) . '</span>',
        ];
    }

    private function badgeStatusBongkar($r): string
    {
        if ($r->tanggal_bongkar) {
            return '<span class="badge green">Sudah Bongkar</span>';
        }

        if ($r->tanggal_tiba) {
            $tanggalTiba = strtotime(date('Y-m-d', strtotime($r->tanggal_tiba)));
            $today = strtotime(date('Y-m-d'));
            $hariBongkar = max(0, floor(($today - $tanggalTiba) / 86400));

            $class = $hariBongkar == 0 ? 'orange' : 'red';

            return '<span class="badge ' . $class . '">Pending Bongkar H+' . $hariBongkar . '</span>';
        }

        return '-';
    }

    private function badgeStatusAkhir($r): string
    {
        $slaTiba = strtoupper(trim($r->sla_tiba ?? ''));
        $slaBongkar = strtoupper(trim($r->sla_bongkar ?? ''));

        if (empty($r->tanggal_tiba)) {
            return '<span class="status-badge status-transit">🚚 Dalam Perjalanan</span>';
        }

        if (!empty($r->tanggal_tiba) && empty($r->tanggal_bongkar)) {
            return '<span class="status-badge status-unloading">📦 Sudah Tiba<br>Dalam Pembongkaran</span>';
        }

        if ($slaTiba === 'ON TIME' && $slaBongkar === 'ON TIME') {
            return '<span class="status-badge status-ontime">✅ Pengiriman On Time</span>';
        }

        return '<span class="status-badge status-delay">🚨 Pengiriman Delay</span>';
    }

    private function badgeStatusAlert($r): string
    {
        $slaTiba = strtoupper(trim($r->sla_tiba ?? ''));
        $slaBongkar = strtoupper(trim($r->sla_bongkar ?? ''));

        if ($slaTiba === 'ON TIME' && $slaBongkar === 'ON TIME') {
            return '<span class="badge badge-success">🟢 Delivered Ontime</span>';
        }

        if ($slaTiba === 'DELAY' && $slaBongkar === 'ON TIME') {
            return '<span class="badge badge-warning">🚚 Delay Perjalanan</span>';
        }

        if ($slaTiba === 'ON TIME' && $slaBongkar === 'DELAY') {
            return '<span class="badge badge-info">📦 Delay Pembongkaran</span>';
        }

        if ($slaTiba === 'DELAY' && $slaBongkar === 'DELAY') {
            return '<span class="badge badge-danger">🔥 Delivered Delay</span>';
        }

        return '<span class="badge badge-secondary">⏳ Belum Selesai</span>';
    }

    private function computeEstimasiAdmin($r): ?Carbon
    {
        if (empty($r->rencana_kirim)) {
            return null;
        }

        $estimasiAdmin = Carbon::parse($r->rencana_kirim)
            ->addDays((int) ($r->transport_lead_time ?? 0));

        if (strtolower(trim($r->area ?? '')) === 'jawa barat') {
            $estimasiAdmin->addDay();
        }

        return $estimasiAdmin;
    }

    private function badgeEstimasiAdmin($r): string
    {
        $estimasiAdmin = $this->computeEstimasiAdmin($r);

        if (!$estimasiAdmin) {
            return '<span class="badge gray">-</span>';
        }

        if (!empty($r->tanggal_tiba)) {
            $tanggalTiba = Carbon::parse($r->tanggal_tiba);
            return $tanggalTiba->lte($estimasiAdmin)
                ? '<span class="badge green">On Time</span>'
                : '<span class="badge red">Delay</span>';
        }

        $isLate = now()->startOfDay()->gt($estimasiAdmin->copy()->startOfDay());

        return $isLate
            ? '<span class="badge red">Delay</span>'
            : '<span class="badge orange">Belum Tiba</span>';
    }

    private function formatLamaPerjalananRaw($value): string
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return '-';
        }
        return (string) round((float) $value);
    }

    private function computeLamaPerjalananSimple($r): string
    {
        if (empty($r->tanggal_tiba)) {
            return '-';
        }

        $keluarCandidates = array_filter(array_map(
            fn($s) => $r->{"tanggal_keluar_gudang{$s}"} ?? null,
            $this->gudangSuffixes()
        ));

        if (empty($keluarCandidates)) {
            return '-';
        }

        $keluar = max(array_map('strtotime', $keluarCandidates));
        $tiba = strtotime($r->tanggal_tiba);

        $hari = max(0, floor(($tiba - $keluar) / 86400));

        return $hari . ' Hari';
    }

    private function computeDurasiGudang($planning, $tiba): string
    {
        if (empty($planning) || empty($tiba)) {
            return '-';
        }

        $start = Carbon::parse($planning);
        $end = Carbon::parse($tiba);

        $totalMenit = $start->diffInMinutes($end);
        $desimalHari = $totalMenit / 1440;

        $hari = floor($desimalHari);
        $jam = round(($desimalHari - $hari) * 24);

        if ($jam == 24) {
            $jam = 0;
            $hari += 1;
        }

        if ($hari > 0 && $jam > 0) return "{$hari} Hari {$jam} Jam";
        if ($hari > 0) return "{$hari} Hari";
        if ($jam > 0) return "{$jam} Jam";
        return "0 Jam";
    }

    private function badgeStatusOnTimeDelayByDate($planning, $tiba): string
    {
        if (empty($planning) || empty($tiba)) {
            return '<span class="badge gray">-</span>';
        }

        $startDay = Carbon::parse($planning)->startOfDay();
        $endDay = Carbon::parse($tiba)->startOfDay();

        return $endDay->gt($startDay)
            ? '<span class="badge red">Delay</span>'
            : '<span class="badge green">On Time</span>';
    }

    private function badgeSlaLoadingClean($planning, $tiba): string
    {
        if (empty($planning) || empty($tiba)) {
            return '<span class="badge bg-secondary">-</span>';
        }

        $start = Carbon::parse($planning)->startOfDay();
        $end = Carbon::parse($tiba)->startOfDay();

        if ($end->gt($start)) {
            $selisihHari = $start->diffInDays($end);
            return '<span class="badge bg-warning text-dark">H+' . $selisihHari . '</span>';
        }

        return '<span class="badge bg-success">Sesuai SLA</span>';
    }

    private function badgeStatusGudangRaw($status): string
    {
        if (empty($status)) {
            return '<span class="badge gray">-</span>';
        }

        $s = strtolower($status);

        if ($s === 'on time') return '<span class="badge green">On Time</span>';
        if ($s === 'delay') return '<span class="badge red">Delay</span>';
        if ($s === 'on site') return '<span class="badge orange">On Site</span>';

        return '<span class="badge gray">' . e($status) . '</span>';
    }

    private function badgeStatusKendaraan($status): string
    {
        $status = trim((string) $status);

        if ($status === 'On Track') return '<span class="badge green">🟢 On Track</span>';
        if ($status === 'Potential Delay') return '<span class="badge red">🔴 Potential Delay</span>';

        return '<span class="badge gray">-</span>';
    }

    private function getTibaGudangTerdekat($row)
    {
        foreach ($this->gudangSuffixes() as $s) {
            $t = $row->{"tanggal_tiba_gudang{$s}"} ?? null;
            if (!empty($t)) return $t;
        }
        return null;
    }

    /** Sales & Manager: data mulai periode shipment Desember 2026 */
    private function batasPeriode($query)
    {
        $role = strtolower(trim((string) optional(auth()->user())->role));

        if (in_array($role, ['sales', 'manager'], true)) {
            $query->whereRaw("STR_TO_DATE(CONCAT('01-', periode_shipment), '%d-%m-%Y') >= '2026-12-01'");
        }

        return $query;
    }
}
