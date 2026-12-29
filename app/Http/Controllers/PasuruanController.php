<?php

namespace App\Http\Controllers;

use App\Exports\PasuruanExportFull;
use App\Http\Controllers\Manager\ManagerController;
use App\Imports\LogistikPasuruanImport;
use App\Imports\UpdateQtyPgiPasuruanImport;
use App\Models\LogistikPengirimanPasuruan;
use App\Models\ShipmentPasuruanArchive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Exports\LogistikReportDashboard;
use App\Exports\PasuruanReportData;
use App\Exports\PasuruanReportExport;
use App\Exports\XlsxSlicerInjector;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class PasuruanController extends Controller
{
    /**
     * Kolom gudang (planning/tiba/keluar) TIDAK ditulis di sini:
     * diambil otomatis dari ManagerController::GUDANG_PASURUAN lewat gudangColsAll().
     */
    private array $fillableFields = [
        'planner_pasuruan',
        'customer_reference_pasuruan',
        'sales_document_pasuruan',
        'contract_end_date_pasuruan',
        'no_do_pasuruan',
        'no_delivery_pasuruan',
        'kirim_kontribusi_pasuruan',
        'no_shipment_pasuruan',
        'biaya_kuli_pasuruan',
        'total_biaya_kuli_pasuruan',
        'reason_pengiriman_optimal_pasuruan',
        'reason_pengiriman_optimal_customer_pasuruan',
        'pengiriman_optimal_customer_pasuruan',
        'hasil_kubik_pasuruan',
        'hasil_tonase_pasuruan',
        'pengiriman_optimal_pasuruan',

        // kapasitas & muatan (hasil_* / pengiriman_optimal dihitung per shipment
        // lewat recalculateHasilKubikTonase(), BUKAN dari input grid)
        'kubikasi_pasuruan',
        'tonase_pasuruan',
        'total_kubik_pasuruan',
        'total_tonase_pasuruan',

        'tanggal_terima_po_pasuruan',
        'rencana_kirim_pasuruan',
        'transport_lead_time_pasuruan',

        'tujuan_pasuruan',
        'area_pasuruan',
        'kota_pasuruan',      // BARU
        'pulau_pasuruan',

        'ketersediaan_unit_pasuruan',
        'mobil_pasuruan',
        'perubahan_mobil_pasuruan',

        'kategori_pengiriman_pasuruan',

        'nilai_muatan_pasuruan',
        'biaya_kirim_pasuruan',

        'kategori_ekspedisi_pasuruan',
        'ekspedisi_pasuruan',

        'no_pol_pasuruan',
        'nama_driver_pasuruan',

        'tanggal_dpt_unit_pasuruan',

        'lama_digudang_pasuruan',
        'sla_ketepatan_loading_pasuruan',
        'keterangan_loading_pasuruan',
        'keterangan_loading2_pasuruan',

        'lama_waktu_pencarian_pasuruan',
        'sla_dapat_mobil_pasuruan',

        'sla_ketibaan_gudang_muat_pasuruan',
        'keterangan_ketibaan_gudang_pasuruan',

        'pic_monitoring_pasuruan',
        'status_kendaraan_pasuruan',
        'monitoring_alert_pasuruan',
        'action_required_pasuruan',

        'tanggal_tiba_pasuruan',
        'lama_perjalanan_pasuruan',
        'sla_tiba_pasuruan',
        'keterangan_waktu_tiba_pasuruan',

        'tanggal_bongkar_pasuruan',
        'overstay_days_pasuruan',
        'sla_bongkar_pasuruan',

        'keterangan_waktu_bongkar_pasuruan',
        'reason_waktu_tiba_pasuruan',
        'reason_waktu_bongkar_pasuruan',
        'remarks_pasuruan',

        'keterangan_monitoring_pasuruan',
        'route_pasuruan',
        'via_kirim_pasuruan',
        'total_do_pasuruan',
        'dist_channel_pasuruan',

        'act_urutan_bongkar_pasuruan',
        'tanggal_tiba_estimasi_pasuruan',
        'status_akhir_pasuruan',
        'act_pgi_date_pasuruan',

        'nama_kapal_pasuruan',
        'etd_pasuruan',
        'eta_pasuruan',
        'atd_pasuruan',
        'ata_pasuruan',

        'actual_delivery_quantity_pasuruan',
        'selisih_quantity_pasuruan',
        'biaya_kuli_pasuruan',
        'total_biaya_kuli_pasuruan',
        'reason_selisih_quantity_pasuruan',

        'transport_laut_pasuruan',
        'estimasi_tiba_pasuruan',
        'shipping_point_pasuruan',

        'created_by_pasuruan',
        'qty_monitoring_pasuruan',
        'remarks_qty_pasuruan',
        'selisih_qty_pasuruan',
        'create_tgl_pasuruan',
    ];

    private const MODERN_MARKET_CHANNELS = [
        'MT - Minimarket',
        'MT - Supermarket',
        'MT - Lokal',
        'MT - Hypermarket',
    ];

    private const PULAU_MAP = [
        'JAWA'       => ['JABODEBEK', 'BANTEN', 'JAWA_BARAT', 'JAWA_TENGAH', 'JAWA_TIMUR', 'YOGYAKARTA'],
        'SUMATERA'   => ['ACEH', 'SUMATERA_UTARA', 'SUMATERA_BARAT', 'RIAU', 'KEP._RIAU', 'JAMBI', 'SUMATERA_SELATAN', 'BENGKULU', 'LAMPUNG', 'KEP._BANGKA_BELITUNG'],
        'KALIMANTAN' => ['KALIMANTAN_BARAT', 'KALIMANTAN_TENGAH', 'KALIMANTAN_SELATAN', 'KALIMANTAN_TIMUR', 'KALIMANTAN_UTARA'],
        'SULAWESI'   => ['SULAWESI_UTARA', 'SULAWESI_TENGAH', 'SULAWESI_SELATAN', 'SULAWESI_TENGGARA', 'SULAWESI_BARAT', 'GORONTALO'],
        'BALI_NUSRA' => ['PROV._BALI', 'NUSA_TENGGARA_BARAT', 'NUSA_TENGGARA_TIMUR'],
        'MALUKU'     => ['PROV._MALUKU', 'PROV._MALUKU_UTARA'],
        'PAPUA'      => ['PROV._PAPUA', 'PAPUA_BARAT', 'PAPUA_BARAT_DAYA', 'PAPUA_SELATAN', 'PAPUA_TENGAH'],
    ];

    // =====================================================
    // GUDANG (daftar di ManagerController::GUDANG_PASURUAN)
    // =====================================================
    /** $field: planning | tiba | keluar */
    private function gudangCols(string $field): array
    {
        return array_column(ManagerController::GUDANG_PASURUAN, $field);
    }

    private function gudangColsAll(): array
    {
        return array_merge($this->gudangCols('planning'), $this->gudangCols('tiba'), $this->gudangCols('keluar'));
    }

    private function namaGudangPasuruan(): array
    {
        return array_keys(ManagerController::GUDANG_PASURUAN);
    }

    private function sqlFilled(string $c): string
    {
        return "NULLIF(TRIM({$c}), '') IS NOT NULL";
    }
    private function sqlEmpty(string $c): string
    {
        return "NULLIF(TRIM({$c}), '') IS NULL";
    }

    private function sqlAnyFilled(string $field): string
    {
        return '(' . implode(' OR ', array_map(fn($c) => $this->sqlFilled($c), $this->gudangCols($field))) . ')';
    }

    private function sqlAllEmpty(string $field): string
    {
        return '(' . implode(' AND ', array_map(fn($c) => $this->sqlEmpty($c), $this->gudangCols($field))) . ')';
    }

    private function sqlTerbaru(string $field): string
    {
        $p = array_map(
            fn($c) => "COALESCE(NULLIF(TRIM({$c}),''),'1900-01-01')",
            $this->gudangCols($field)
        );
        return count($p) > 1 ? 'GREATEST(' . implode(',', $p) . ')' : $p[0];
    }

    private function inTransitEstimasiSqlPasuruan(): string
    {
        return "COALESCE(estimasi_tiba_pasuruan, DATE_ADD(
            " . $this->sqlTerbaru('keluar') . ",
            INTERVAL CAST(COALESCE(NULLIF(TRIM(transport_lead_time_pasuruan),''),0) AS UNSIGNED) DAY
        ))";
    }

    /** Asal = gudang dengan tanggal keluar terbaru. Seri -> gudang yang lebih akhir di urutan. */
    private function inTransitAsalSqlPasuruan(): string
    {
        $g    = ManagerController::GUDANG_PASURUAN;
        $k    = fn($c) => "COALESCE(NULLIF(TRIM({$c}),''),'1900-01-01')";
        $nama = array_keys($g);
        $sql  = 'CASE';

        foreach (array_reverse($nama) as $n) {
            $mine  = $k($g[$n]['keluar']);
            $conds = ["{$mine} > '1900-01-01'"];
            foreach ($nama as $other) {
                if ($other !== $n) $conds[] = "{$mine} >= " . $k($g[$other]['keluar']);
            }
            $sql .= ' WHEN ' . implode(' AND ', $conds) . " THEN '{$n}'";
        }

        return $sql . " ELSE '{$nama[0]}' END";
    }

    /** Syarat in transit: belum tiba, minimal 1 gudang sudah keluar, tidak ada gudang menggantung. */
    private function whereInTransitPasuruan($q)
    {
        $q->whereRaw($this->sqlEmpty('tanggal_tiba_pasuruan'))
            ->whereRaw($this->sqlAnyFilled('keluar'));

        foreach (ManagerController::GUDANG_PASURUAN as $g) {
            $q->whereRaw('NOT ((' . $this->sqlFilled($g['planning']) . ' OR ' . $this->sqlFilled($g['tiba'])
                . ') AND ' . $this->sqlEmpty($g['keluar']) . ')');
        }

        return $q;
    }
    /**
 * Shipment dianggap "sudah sampai keluar gudang terakhir" kalau:
 * minimal 1 gudang sudah isi tanggal keluar, DAN tidak ada gudang yang
 * masih menggantung (sudah planning/tiba tapi keluar masih kosong).
 * Jadi shipment yang lewat Pasuruan lalu lanjut ke Puntir baru turun
 * ke belakang setelah keluar Puntir diisi.
 */
private function sqlSelesaiKeluarPasuruan(): string
{
    $menggantung = array_map(
        fn($g) => '((' . $this->sqlFilled($g['planning']) . ' OR ' . $this->sqlFilled($g['tiba'])
            . ') AND ' . $this->sqlEmpty($g['keluar']) . ')',
        ManagerController::GUDANG_PASURUAN
    );

    return 'CASE WHEN ' . $this->sqlAnyFilled('keluar')
        . ' AND NOT (' . implode(' OR ', $menggantung) . ') THEN 1 ELSE 0 END';
}

    /** Tanggal keluar terbaru dari N gudang. Seri -> yang terakhir. */
    private function tanggalKeluarTerakhirPasuruan(...$tgls): ?string
    {
        $best = null;
        $bestTs = null;
        foreach ($tgls as $t) {
            if (empty($t)) continue;
            $ts = strtotime($t);
            if ($bestTs === null || $ts >= $bestTs) {
                $best = $t;
                $bestTs = $ts;
            }
        }
        return $best;
    }

    /** [nama gudang asal, timestamp keluar] 1 baris */
    private function gudangAsalRow($r): array
    {
        $asal = '-';
        $ts = null;
        foreach (ManagerController::GUDANG_PASURUAN as $nama => $g) {
            $v = $r->{$g['keluar']} ?? null;
            if (!empty($v)) {
                $t = strtotime($v);
                if ($ts === null || $t >= $ts) {
                    $ts = $t;
                    $asal = $nama;
                }
            }
        }
        return [$asal, $ts];
    }

    /** Key AJAX per gudang: '' -> planning_loading_fmt, '_puntir' -> planning_loading_puntir_fmt, dst. */
    private function gudangCellsPasuruan($r): array
    {
        $fmt = fn($v) => $v ? date('d-m-Y', strtotime($v)) : '-';
        $out = [];
        foreach (ManagerController::GUDANG_PASURUAN as $g) {
            $k = $g['key'];
            $out["planning_loading{$k}_fmt"] = $fmt($r->{$g['planning']});
            $out["tiba_gudang{$k}_fmt"]      = $fmt($r->{$g['tiba']});
            $out["keluar_gudang{$k}_fmt"]    = $fmt($r->{$g['keluar']});
        }
        return $out;
    }

    /** Posisi mobil: loop semua gudang sesuai urutan */
    private function badgeStatusPosisiMobilPasuruan($r): string
    {
        $ada = fn($v) => trim((string) $v) !== '';

        if (!$ada($r->tanggal_dpt_unit_pasuruan)) {
            return '<span class="badge red">MENCARI UNIT</span>';
        }

        $dipakai = false;
        foreach (ManagerController::GUDANG_PASURUAN as $nama => $g) {
            $p = $ada($r->{$g['planning']});
            $t = $ada($r->{$g['tiba']});
            $k = $ada($r->{$g['keluar']});
            if (!$p && !$t && !$k) continue;
            $dipakai = true;

            if (!$t) return '<span class="badge orange">' . e("PERJALANAN KE {$nama}") . '</span>';
            if (!$k) return '<span class="badge blue">'   . e("DI GUDANG {$nama}")      . '</span>';
        }

        if (!$dipakai && !$ada($r->tanggal_tiba_pasuruan)) return '<span class="badge orange">PERJALANAN KE GUDANG</span>';
        if (!$ada($r->tanggal_tiba_pasuruan))              return '<span class="badge yellow">PERJALANAN KE TUJUAN</span>';
        if (!$ada($r->tanggal_bongkar_pasuruan))           return '<span class="badge success">TIBA DI TUJUAN</span>';
        return '<span class="badge green">SUDAH SELESAI</span>';
    }

    // =====================================================
    // CHANNEL USER
    // =====================================================
    private function resolveDistChannel()
    {
        $u = auth()->user();

        if ($u && (
            strtolower((string) $u->username) === 'modern_market'
            || strtoupper((string) $u->dist_channel) === 'MODERN_MARKET'
        )) {
            return 'MODERN_MARKET';
        }

        return session('dist_channel');
    }

    private function limitToUserChannel($query)
    {
        $this->sembunyikanAwalPasuruan($query);
        $col = 'dist_channel_pasuruan';
        $v   = $this->resolveDistChannel();

        if (is_array($v)) {
            $v = array_values(array_filter($v, 'strlen'));
            return empty($v) ? $query : $query->whereIn($col, $v);
        }

        $v = trim((string) $v);

        if ($v === '' || strtoupper($v) === 'ALL') {
            return $query;
        }
        if (strtoupper($v) === 'MODERN_MARKET') {
            return $query->whereIn($col, self::MODERN_MARKET_CHANNELS);
        }
        if (strtoupper($v) === 'MT') {
            return $query->where($col, 'like', 'MT -%');
        }

        return $query->whereRaw("LOWER(TRIM({$col})) = ?", [strtolower($v)]);
    }

    // =====================================================
    // MONITORING (dipakai update & autosave)
    // $logistik = baris di DB: dipakai sebagai fallback kalau autosave tidak kirim tanggal keluar
    // =====================================================
    private function generateMonitoringPasuruan(array &$data, $logistik = null)
    {
        $keluarRaw = $this->tanggalKeluarTerakhirPasuruan(
            ...array_map(fn($c) => $data[$c] ?? ($logistik->{$c} ?? null), $this->gudangCols('keluar'))
        );
        $keluar = $keluarRaw ? strtotime($keluarRaw) : null;

        $tiba = !empty($data['tanggal_tiba_pasuruan'])
            ? strtotime($data['tanggal_tiba_pasuruan'])
            : null;

        $bongkar = !empty($data['tanggal_bongkar_pasuruan'])
            ? strtotime($data['tanggal_bongkar_pasuruan'])
            : null;

        $leadtime = isset($data['transport_lead_time_pasuruan'])
            ? (int) $data['transport_lead_time_pasuruan']
            : 0;

        // ---- Estimasi Tiba ----
        $estimasi = !empty($data['estimasi_tiba_pasuruan'])
            ? strtotime($data['estimasi_tiba_pasuruan'])
            : null;

        if (!$estimasi && $keluar && $leadtime > 0) {
            $estimasi = strtotime("+{$leadtime} days", $keluar);
        }

        // ---- Lama Perjalanan ----
        if ($keluar && $tiba) {
            $keluarDate = strtotime(date('Y-m-d', $keluar));
            $tibaDate   = strtotime(date('Y-m-d', $tiba));

            $data['lama_perjalanan_pasuruan'] = max(0, (int) (($tibaDate - $keluarDate) / 86400));
        }

        // ---- SLA Tiba ----
        if ($tiba && $estimasi) {
            $tibaDate     = strtotime(date('Y-m-d', $tiba));
            $estimasiDate = strtotime(date('Y-m-d', $estimasi));

            $data['sla_tiba_pasuruan'] = ($tibaDate <= $estimasiDate) ? 'On Time' : 'Delay';
        }

        // ---- Overstay: baru Delay kalau tiba -> bongkar lebih dari 24 jam ----
        if ($tiba && $bongkar) {
            $jam      = max(0, ($bongkar - $tiba) / 3600);
            $overstay = $jam <= 24 ? 0 : (int) ceil(($jam - 24) / 24);

            $data['overstay_days_pasuruan'] = $overstay;
            $data['sla_bongkar_pasuruan']   = $overstay <= 0 ? 'On Time' : 'Delay';
        }

        // ---- Alert Monitoring ----
        if ($bongkar) {
            $data['monitoring_alert_pasuruan'] = 'SELESAI';
        } elseif ($tiba) {
            $data['monitoring_alert_pasuruan'] = 'TIBA DI TUJUAN';
        } elseif ($estimasi) {
            $today   = strtotime(date('Y-m-d'));
            $selisih = ceil(($estimasi - $today) / 86400);

            if ($selisih < 0) {
                $data['monitoring_alert_pasuruan'] = 'TERLAMBAT';
            } elseif ($selisih <= 2) {
                $data['monitoring_alert_pasuruan'] = 'WARNING H-2';
            } else {
                $data['monitoring_alert_pasuruan'] = 'AMAN';
            }
        }

        // ---- Action Required ----
        switch ($data['monitoring_alert_pasuruan'] ?? '') {
            case 'TERLAMBAT':
                $data['action_required_pasuruan'] = 'Follow Up Driver';
                break;
            case 'WARNING H-2':
                $data['action_required_pasuruan'] = 'Monitoring';
                break;
            case 'TIBA DI TUJUAN':
                $data['action_required_pasuruan'] = 'Menunggu Bongkar';
                break;
            case 'SELESAI':
                $data['action_required_pasuruan'] = 'Closed';
                break;
            default:
                $data['action_required_pasuruan'] = '-';
                break;
        }
    }
    public function exportReport(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2G');

        // filter jalan di tabel asli (kolom _pasuruan), hasilnya cuma ID.
        // applyFilter sudah termasuk limitToUserChannel.
        $filtered = DB::table('logistik_pengiriman_pasuruan');
        $this->applyFilter($filtered, $request);

        $builder = PasuruanReportData::base()->whereIn('id', $filtered->select('id'));

        $info = collect([
            'Area'    => $request->area,
            'Pulau'   => $request->pulau,
            'Channel' => $request->dist_channel,
            'Periode' => $request->periode,
            'Bulan'   => $request->month,
            'Tahun'   => $request->year,
        ])->filter()->map(fn($v, $k) => "{$k}=" . (is_array($v) ? implode('|', $v) : $v))->implode(', ');

        $name = 'Laporan_Pasuruan_' . date('Ymd_His') . '.xlsx';

        Excel::store(
            new PasuruanReportExport($builder, $info ? "Filter: {$info}" : '', $request->boolean('ringan')),
            "exports/{$name}",
            'local'
        );
        $full = Storage::disk('local')->path("exports/{$name}");

        XlsxSlicerInjector::inject($full, 'Dashboard', [
            'Rk Area',
            'Rk Dist Channel',
            'Rk Ekspedisi',
            'Rk Tujuan',
            'Rk Planner',
            'Rk PIC Monitoring',
            'Tahun Shipment',
            'Bulan Shipment',
        ], LogistikReportDashboard::slicerSlots());

        return response()->download($full)->deleteFileAfterSend(true);
    }
    /** Selisih jam tiba -> bongkar; null kalau salah satu kosong. */
    private function jamTibaKeBongkarPasuruan($tiba, $bongkar): ?float
    {
        if (empty($tiba) || empty($bongkar)) return null;

        $t = strtotime($tiba);
        $b = strtotime($bongkar);
        if (!$t || !$b) return null;

        return max(0, ($b - $t) / 3600);
    }

    // =====================================================
    // IN TRANSIT
    // =====================================================
    public function inTransit(Request $request)
    {
        $today   = date('Y-m-d');
        $todayTs = strtotime($today);
        $soon    = date('Y-m-d', strtotime('+3 days'));
        $est     = $this->inTransitEstimasiSqlPasuruan();
        $asalSql = $this->inTransitAsalSqlPasuruan();

        $reqInTransit = $request->duplicate();
        $reqInTransit->merge(['status' => 'in_transit']);

        $base = DB::table('logistik_pengiriman_pasuruan');
        $this->applyFilter($base, $reqInTransit);

        $pics = array_values(array_filter((array) $request->input('pic_monitoring', []), 'strlen'));
        if ($pics) $base->whereIn('pic_monitoring_pasuruan', $pics);

        $asal = array_values(array_filter((array) $request->input('gudang_asal', []), 'strlen'));
        if ($asal) {
            $base->whereRaw("({$asalSql}) IN (" . implode(',', array_fill(0, count($asal), '?')) . ')', $asal);
        }

        if ($request->filled('q')) {
            $s = trim($request->input('q'));
            $base->where(function ($q) use ($s) {
                foreach (
                    [
                        'no_shipment_pasuruan',
                        'tujuan_pasuruan',
                        'ekspedisi_pasuruan',
                        'nama_driver_pasuruan',
                        'no_pol_pasuruan',
                        'mobil_pasuruan'
                    ] as $col
                ) {
                    $q->orWhere($col, 'like', "%{$s}%");
                }
            });
        }

        // 1 baris per shipment + tujuan
        $grouped = DB::table('logistik_pengiriman_pasuruan')
            ->whereIn('id', $this->groupIdsQueryPasuruan($base));

        $sum = (clone $grouped)->selectRaw("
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

        $list = (clone $grouped)
            ->orderByRaw("DATE({$est}) ASC")
            ->orderBy('no_shipment_pasuruan')
            ->orderBy('tujuan_pasuruan')
            ->paginate(50)
            ->withQueryString();

        $list->getCollection()->transform(function ($r) use ($todayTs) {
            [$asal, $keluar] = $this->gudangAsalRow($r);

            $lead     = (int) ($r->transport_lead_time_pasuruan ?? 0);
            $keluarD  = $keluar ? strtotime(date('Y-m-d', $keluar)) : null;
            $estimasi = !empty($r->estimasi_tiba_pasuruan)
                ? strtotime($r->estimasi_tiba_pasuruan)
                : ($keluarD ? strtotime("+{$lead} days", $keluarD) : null);

            $alert = '-';
            $cls = 'gray';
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

            return (object) [
                'no_shipment'    => $r->no_shipment_pasuruan,
                'tujuan'         => $r->tujuan_pasuruan,
                'area'           => $r->area_pasuruan,
                'dist_channel'   => $r->dist_channel_pasuruan,
                'ekpedisi'       => $r->ekspedisi_pasuruan,
                'mobil'          => $r->mobil_pasuruan,
                'nama_driver'    => $r->nama_driver_pasuruan,
                'no_pol'         => $r->no_pol_pasuruan,
                'pic_monitoring' => $r->pic_monitoring_pasuruan,
                'remarks'        => $r->remarks_pasuruan,
                'gudang_asal'    => $asal,
                'keluar_label'   => $keluar ? date('d-m-Y', $keluar) : '-',
                'hari_transit'   => $keluarD ? max(0, floor(($todayTs - $keluarD) / 86400)) : null,
                'estimasi_label' => $estimasi ? date('d-m-Y', $estimasi) : '-',
                'alert_label'    => $alert,
                'alert_class'    => $cls,
            ];
        });

        $areaList = DB::table('logistik_pengiriman_pasuruan')
            ->whereNotNull('area_pasuruan')->distinct()->orderBy('area_pasuruan')->pluck('area_pasuruan');
        $picList = DB::table('logistik_pengiriman_pasuruan')
            ->whereNotNull('pic_monitoring_pasuruan')->distinct()->orderBy('pic_monitoring_pasuruan')->pluck('pic_monitoring_pasuruan');

        return view('monitoring.in_transit', [
            'list'           => $list,
            'summary'        => $summary,
            'areaList'       => $areaList,
            'picList'        => $picList,
            'formRoute'      => route('pasuruan.intransit'),
            'gudangAsalList' => $this->namaGudangPasuruan(),
        ]);
    }

    public function exportFull(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '1G');

        $query = DB::table('logistik_pengiriman_pasuruan');
        $this->applyFilter($query, $request);


        return Excel::download(
            new PasuruanExportFull($query),
            'Data_Pasuruan_Full_' . date('Ymd_His') . '.xlsx'
        );
    }

    public function export(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '1G');

        $q = DB::table('logistik_pengiriman_pasuruan');
        $this->applyFilter($q, $request);


        return Excel::download(
            new PasuruanExportFull($q),
            'Data_Logistik_Pasuruan_' . date('Ymd_His') . '.xlsx'
        );
    }
    /**
     * Lengkapi laporan update per shipment dengan:
     *  - rincian kirim kontribusi per DO (diambil dari DB setelah import)
     *  - ringkasan level shipment untuk rumus Optimal
     */
    private function enrichUpdateReport(array $ships): array
    {
        $names = array_values(array_filter(
            array_map(fn($s) => (string) ($s['no_shipment'] ?? ''), $ships),
            'strlen'
        ));
        if (!$names) return $ships;

        $n = fn($c) => "COALESCE(CAST(NULLIF(TRIM({$c}), '') AS DECIMAL(18,4)), 0)";

        $byShip = [];
        foreach (array_chunk($names, 500) as $chunk) {
            $rows = DB::table('logistik_pengiriman_pasuruan')
                ->whereIn('no_shipment_pasuruan', $chunk)
                ->selectRaw("
                    no_shipment_pasuruan AS ns,
                    COALESCE(tujuan_pasuruan,'') AS tj,
                    COALESCE(NULLIF(TRIM(no_delivery_pasuruan),''),'-') AS no_do,
                    {$n('total_kubik_pasuruan')} AS kubik,
                    {$n('kirim_kontribusi_pasuruan')} AS kk
                ")
                ->orderBy('id')
                ->get();

            foreach ($rows as $r) {
                $byShip[(string) $r->ns][] = $r;
            }
        }

        foreach ($ships as $i => $s) {
            $ns   = (string) ($s['no_shipment'] ?? '');
            $rows = collect($byShip[$ns] ?? []);

            // ---- rincian kontribusi per DO ----
            $totalKubik = (float) $rows->sum('kubik');
            $cnt        = max(1, $rows->count());
            $detail     = [];
            foreach ($rows as $r) {
                $detail[] = [
                    'tujuan'     => (string) $r->tj,
                    'no_do'      => (string) $r->no_do,
                    'kubik'      => (float) $r->kubik,
                    'share'      => $totalKubik > 0 ? (float) $r->kubik / $totalKubik : 1 / $cnt,
                    'kontribusi' => (float) $r->kk,
                ];
            }
            $ships[$i]['rincian'] = [
                'total_kubik'  => $totalKubik,
                'jml_do'       => $rows->count(),
                'detail'       => array_slice($detail, 0, 80),
                'detail_total' => count($detail),
            ];

            // ---- ringkasan level shipment (dasar Optimal) ----
            $hasil      = $s['hasil'] ?? [];
            $sumKubik   = array_sum(array_column($hasil, 'sum_kubik'));
            $sumTonase  = array_sum(array_column($hasil, 'sum_tonase'));
            $kubikasi   = $hasil ? max(array_map(fn($h) => (float) ($h['kubikasi'] ?? 0), $hasil)) : 0;
            $tonaseCap  = $hasil ? max(array_map(fn($h) => (float) ($h['tonase'] ?? 0), $hasil)) : 0;
            $pctK = $kubikasi > 0 ? $sumKubik / $kubikasi * 100 : null;
            $pctT = $tonaseCap > 0 ? $sumTonase / $tonaseCap * 100 : null;

            $ships[$i]['ringkas'] = [
                'sum_kubik'  => $sumKubik,
                'sum_tonase' => $sumTonase,
                'kubikasi'   => $kubikasi,
                'tonase'     => $tonaseCap,
                'pct_kubik'  => $pctK,
                'pct_tonase' => $pctT,
                'optimal'    => ($pctK !== null && $pctK >= 85) || ($pctT !== null && $pctT >= 85),
            ];
        }

        return $ships;
    }

    // =====================================================
    // IMPORT
    // =====================================================
    public function updateQtyPgi(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2G');
        DB::disableQueryLog();

        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        $import = new UpdateQtyPgiPasuruanImport();

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            report($e);
            return redirect()->back()->with('import_error', 'Update gagal total: ' . $e->getMessage());
        }

        Cache::forget('pasuruan_shipment_agg');

        $this->pindahkanAwalPasuruan();

        $message = "Update selesai. "
            . "Baru ditambahkan: {$import->getGeneralCreated()} baris. "
            . "Diupdate: {$import->getGeneralUpdated()} baris "
            . "(tidak berubah: {$import->getGeneralUnchanged()}, dilewati: {$import->getGeneralSkipped()}). "
            . "Total DO: {$import->getQtyUpdated()} baris diupdate. "
            . "Act PGI Date: {$import->getPgiUpdated()} baris diupdate. "
            . "Kubikasi/Tonase: {$import->getKubikTonaseUpdated()} baris diupdate. "
            . "Kirim kontribusi: {$import->getKontribusiRowsUpdated()} baris diupdate. "
            . "Biaya kirim dihitung ulang: {$import->getBiayaKirimUpdated()} shipment.";

        $notFound = array_merge(
            array_map(fn($x) => "Baru ditambahkan: {$x}", array_slice($import->getInsertedList(), 0, 50)),
            array_map(fn($x) => "Dilewati / ambigu / error: {$x}", $import->getGeneralAmbiguous()),
            array_map(fn($x) => "PGI tidak ketemu: {$x}", $import->getPgiNotFound()),
            array_map(fn($x) => "Biaya kirim dilewati: {$x}", $import->getBiayaSkipped()),
            array_map(fn($x) => "Tarif tidak ketemu: {$x}", $import->getTarifNotFound()),
            array_map(fn($x) => "Tujuan tidak ada di master: {$x}", $import->getTujuanNotInMaster()),
            array_map(fn($x) => "Kolom tidak ada di tabel (tidak ke-insert): {$x}", $import->getDroppedCols())
        );

        return redirect()->back()
            ->with('success', $message)
            ->with('not_found_list', $notFound)
            ->with('update_result', [
                'row_total'    => $import->getRowReportTotal(),
                'rows'         => $import->getRowReport(),
                'shipments'    => $this->enrichUpdateReport($import->getShipReport()),
                'ship_summary' => $import->getShipSummary(),
                'step_errors'  => $import->getStepErrors(),
                'dropped_cols' => $import->getDroppedCols(),
                'tarif_miss'   => array_slice($import->getTarifNotFound(), 0, 100),
            ]);
    }

    public function import(Request $request)
    {
        set_time_limit(0);
        ini_set('memory_limit', '2G');

        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
        ]);

        // checkbox "Timpa data yang sudah ada": tidak dicentang = DO yang sudah ada dilewati
        $import = new LogistikPasuruanImport($request->boolean('update_existing'));

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            report($e);
            return redirect()
                ->route('pasuruan.dataLogistik')
                ->with('import_error', 'Import gagal: ' . $e->getMessage());
        }

        $this->pindahkanAwalPasuruan();
        $this->invalidatePlannerAreaCachePasuruan();
        Cache::forget('pasuruan_shipment_agg');

        return redirect()
            ->route('pasuruan.dataLogistik')
            ->with('import_result', [
                'row_warnings'       => $import->getRowWarnings(),
                'row_warnings_total' => $import->getRowWarningsTotal(),
                'no_biaya'           => $import->getNoBiaya(),
                'berbeda'          => $import->getDifferCount(),
                'new_rows'         => $import->getNewRows(),
                'new_rows_total'   => $import->getNewRowsTotal(),
                'missing_rows'     => $import->getMissingRows(),
                'missing_total'    => $import->getMissingTotal(),
                'success'          => $import->getImportedCount(),
                'inserted'         => $import->getInsertedCount(),
                'updated'          => $import->getUpdatedCount(),
                'unchanged'        => $import->getUnchangedCount(),
                'skipped'          => $import->getSkippedCount(),
                'skipped_existing' => $import->getSkippedExistingCount(),   // BARU
                'shipments'        => $import->getShipmentsCount(),         // BARU
                'by_date'          => $import->getByDate(),                 // BARU
                'changes'          => $import->getChanges(),                // BARU
                'changes_total'    => $import->getChangesTotal(),           // BARU
                'skipped_rows'     => $import->getSkippedRows(),
                'failed'           => $import->getFailedCount(),
                'failed_list'      => array_slice($import->getFailedList(), 0, 100),
                'no_lead_time'     => array_slice($import->getNoLeadTime(), 0, 50),
                'unmatched_tujuan' => array_slice(array_values($import->getUnmatchedTujuan()), 0, 50),
                'ignored_headers'  => $import->getIgnoredHeaders(),
                'biaya_conflict'   => array_slice($import->getBiayaConflict(), 0, 50),
            ]);
    }

    // ============================================================
    // FILTER TERPUSAT
    // ============================================================
    private function applyPeriod($query, Request $request)
    {
        // default = periode shipment (juga untuk nilai tgl_basis yang kosong / tidak dikenal)
        $basis = match ($request->input('tgl_basis')) {
            'rencana_kirim_pasuruan'                              => 'rencana_kirim_pasuruan',
            'tanggal_terima_po_pasuruan', 'tanggal_naik_logistik' => 'tanggal_terima_po_pasuruan',
            default                                               => 'periode_shipment_pasuruan',
        };
        // periode: bulan/tahun -> periode_shipment_pasuruan, dari-sampai -> tanggal_shipment_pasuruan
        if ($basis === 'periode_shipment_pasuruan') {
            $this->applyPeriodeShipmentPasuruan($query, $request);
            return $query;
        }

        // basis lain: kolom tanggal biasa
        $col = $basis;

        if ($request->filled('date')) {
            $query->whereDate($col, $request->date);
        }

        $from = $request->input('date_from');
        $to   = $request->input('date_to');
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        if ($from) $query->whereDate($col, '>=', $from);
        if ($to)   $query->whereDate($col, '<=', $to);

        $month = (string) $request->input('month', '');
        $year  = (string) $request->input('year', '');

        if (preg_match('/^(\d{4})-(\d{2})$/', $month, $m)) {
            $query->whereYear($col, $m[1])->whereMonth($col, $m[2]);
        } else {
            if (ctype_digit($month) && (int) $month >= 1 && (int) $month <= 12) {
                $query->whereMonth($col, (int) $month);
            }
            if (ctype_digit($year)) {
                $query->whereYear($col, (int) $year);
            }
        }

        return $query;
    }

    public function ringkasanUnitCustomer(Request $request)
{
    $t = 'logistik_pengiriman_pasuruan';
    $periodeList = DB::table($t)->whereNotNull('periode_shipment_pasuruan')->where('periode_shipment_pasuruan', '!=', '')
        ->distinct()->orderByRaw('RIGHT(periode_shipment_pasuruan,4) DESC, LEFT(periode_shipment_pasuruan,2) DESC')
        ->pluck('periode_shipment_pasuruan');
    $periode = $periodeList->intersect((array) $request->input('periode'))->values()->all()
        ?: [$periodeList->contains(date('m-Y')) ? date('m-Y') : $periodeList->first()];
    $kata = array_filter(array_map('trim', preg_split('/[,;]+/', (string) $request->input('cari'))), 'strlen');

    $q = DB::table($t);
    $this->limitToUserChannel($q);
    foreach (['area' => 'area_pasuruan', 'dist_channel' => 'dist_channel_pasuruan'] as $input => $kolom) {
        if ($v = array_filter((array) $request->input($input))) $q->whereIn($kolom, $v);
    }
    if ($kata) {
        $q->where(function ($w) use ($kata) {
            foreach ($kata as $k) {
                foreach (['no_shipment', 'customer_reference', 'sales_document', 'no_do', 'no_delivery'] as $c) {
                    $w->orWhere("{$c}_pasuruan", 'like', "%{$k}%");
                }
                $w->orWhereRaw("DATE_FORMAT(contract_end_date_pasuruan, '%d-%m-%Y') LIKE ?", ["%{$k}%"]);
            }
        });
    } else {
        $q->whereIn('periode_shipment_pasuruan', $periode);
    }

    $rows = DB::table($t)->whereIn('id', $this->groupIdsQueryPasuruan($q))->get();
    $hari = strtotime(date('Y-m-d'));
    $ts = fn($v) => trim((string) $v) === '' ? null : (strtotime(date('Y-m-d', strtotime($v))) ?: null);
    $tepat = fn($v) => trim((string) $v) === '' ? null : strtoupper(trim($v)) === 'ON TIME';
    $akhir = fn($r, $f) => collect($this->gudangCols($f))->map(fn($c) => $ts($r->$c))->filter()->max();

    foreach ($rows as $r) {
        $r->posisi = strip_tags($this->badgeStatusPosisiMobilPasuruan($r));
        $r->tahap = match (true) {
            (bool) $ts($r->tanggal_bongkar_pasuruan) => 'selesai',
            (bool) $ts($r->tanggal_tiba_pasuruan) => 'bongkar',
            $r->posisi === 'MENCARI UNIT' => 'unit',
            str_starts_with($r->posisi, 'DI GUDANG') => 'gudang',
            $r->posisi === 'PERJALANAN KE TUJUAN' => 'jalan',
            default => 'ke_gudang',
        };
        $sejak = match ($r->tahap) {
            'unit' => $ts($r->rencana_kirim_pasuruan),
            'ke_gudang' => $ts($r->tanggal_dpt_unit_pasuruan),
            'gudang' => $akhir($r, 'tiba'),
            'jalan' => $akhir($r, 'keluar'),
            'bongkar' => $ts($r->tanggal_tiba_pasuruan),
            default => null,
        };
        $r->umur = $sejak ? max(0, (int) floor(($hari - $sejak) / 86400)) : 0;
    }

    $daftar = $rows->when($request->tahap, fn($c) => $c->where('tahap', $request->tahap))
        ->sortBy([fn($a, $b) => [$a->tahap === 'selesai', $b->umur] <=> [$b->tahap === 'selesai', $a->umur]])->values();
    $jmlHal = max(1, (int) ceil($daftar->count() / 25));
    $page = min(max(1, (int) $request->input('page', 1)), $jmlHal);
    $tampil = $daftar->forPage($page, 25);
    $agg = $this->adminGroupAggPasuruan($tampil);
    $tgl = fn($v) => $ts($v) ? date('d-m-Y', $ts($v)) : null;

    $items = $tampil->map(function ($r) use ($agg, $tgl, $ts, $tepat, $hari) {
        $g = $agg[$r->no_shipment_pasuruan . '|' . ($r->tujuan_pasuruan ?? '')] ?? null;
        $alur = [['Rencana kirim', $tgl($r->rencana_kirim_pasuruan), null], ['Dapat unit', $tgl($r->tanggal_dpt_unit_pasuruan), null]];
        foreach (ManagerController::GUDANG_PASURUAN as $nama => $c) {
            $plan = $tgl($r->{$c['planning']});
            $tiba = $tgl($r->{$c['tiba']});
            $keluar = $tgl($r->{$c['keluar']});
            if (!$plan && !$tiba && !$keluar) continue;
            $alur[] = ["Tiba di {$nama}", $tiba, $plan ? "Planning {$plan}" : null];
            $alur[] = ["Keluar {$nama}", $keluar, null];
        }
        $alur[] = ['Tiba di customer', $tgl($r->tanggal_tiba_pasuruan), $r->reason_waktu_tiba_pasuruan];
        $alur[] = ['Bongkar', $tgl($r->tanggal_bongkar_pasuruan), $r->reason_waktu_bongkar_pasuruan];
        $est = $ts($r->estimasi_tiba_pasuruan);

        return (object) [
            'tujuan' => $r->tujuan_pasuruan, 'no_shipment' => $r->no_shipment_pasuruan, 'area' => $r->area_pasuruan,
            'tahap' => $r->tahap, 'posisi' => $r->posisi, 'umur' => $r->umur, 'alur' => $alur,
            'lewat' => !in_array($r->tahap, ['bongkar', 'selesai']) && $est && $est < $hari,
            'ok_tiba' => $tepat($r->sla_tiba_pasuruan),
            'ok_bongkar' => $r->tahap === 'selesai' ? $tepat($r->sla_bongkar_pasuruan) : null,
            'x' => [
                'estimasi' => $tgl($r->estimasi_tiba_pasuruan),
                'bongkar' => $tgl($r->tanggal_bongkar_pasuruan),
                'alasan' => array_filter([$r->reason_waktu_tiba_pasuruan, $r->reason_waktu_bongkar_pasuruan]),
            ],
            'info' => [
                'Armada' => array_filter(['Ekspedisi' => $r->ekspedisi_pasuruan, 'Mobil' => $r->mobil_pasuruan,
                    'No Pol' => $r->no_pol_pasuruan, 'Driver' => $r->nama_driver_pasuruan]),
                'Muatan dan biaya' => [
                    'Jumlah DO' => $g->jml_do ?? 1,
                    'Nilai muatan' => 'Rp ' . number_format((float) ($g->sum_nilai ?? $r->nilai_muatan_pasuruan), 0, ',', '.'),
                ],
                'Lainnya' => array_filter(['Planner' => $r->planner_pasuruan, 'PIC monitoring' => $r->pic_monitoring_pasuruan,
                    'Channel' => $r->dist_channel_pasuruan, 'Route' => $r->route_pasuruan]),
            ],
        ];
    });

    return view('ringkasan_unit_customer', [
        'total' => $rows->count(), 'jumlah' => $rows->countBy('tahap'), 'items' => $items,
        'ditemukan' => $daftar->count(), 'page' => $page, 'jmlHal' => $jmlHal,
        'periode' => $periode, 'periodeList' => $periodeList,
        'areaList' => $this->cachedListPasuruan('area_pasuruan'),
        'channelList' => $this->cachedListPasuruan('dist_channel_pasuruan'),
    ]);
}

// ================= INPUT AWAL PASURUAN =================
    // Tempel di dalam class PasuruanController, sebelum kurung tutup } paling bawah

    private function cekRoleAwal(): void
    {
        abort_unless(in_array(auth()->user()?->role, ['admin_pasuruan', 'developer'], true), 403);
    }

    public function inputAwal()
    {
        $this->cekRoleAwal();
        return view('planner.input_awal');   // blade yang sama dengan logistik
    }

    /** format JSON sama dengan PlannerController::inputAwalData() */
    public function inputAwalData(Request $request)
    {
      $role = preg_replace('/[^a-z]/', '', strtolower((string) auth()->user()?->role));
abort_unless(in_array($role, ['adminpasuruan', 'developer', 'manager', 'spvplanner', 'spvmonitoring'], true), 403);

        if ($request->boolean('pic')) {
            return response()->json(DB::table('shipment_awal_pasuruan')
                ->whereRaw("TRIM(COALESCE(planner,'')) <> ''")
                ->selectRaw('planner, COUNT(DISTINCT no_shipment) AS total,
                    COUNT(DISTINCT CASE WHEN tanggal_dpt_unit IS NOT NULL THEN no_shipment END) AS sudah,
                    MAX(last_update_at) AS last_update')
                ->groupBy('planner')->orderBy('planner')->get());
        }

        $rows = $this->daftarAwal();

        return $request->boolean('export') ? $this->exportAwal($request, $rows) : response()->json($rows);
    }

    private function daftarAwal(): \Illuminate\Support\Collection
    {
        $master = \App\Imports\ShipmentPlanningImport::master();

        return DB::table('shipment_awal_pasuruan')->orderBy('tanggal_shipment')->orderBy('no_shipment')->get()
            ->groupBy('no_shipment')
            ->map(function ($g, $no) use ($master) {
                $m = $g->map(fn($r) => $master->get(\App\Imports\ShipmentPlanningImport::normalTujuan($r->tujuan)));
                $isi = fn($c) => $g->pluck($c)->filter()->first();
                $dc = $m->pluck('dist_channel')->filter()->unique()->values()->all();

                return (object) [
                    'id' => $g->first()->id, 'no_shipment' => (string) $no,
                    'tanggal_shipment' => $isi('tanggal_shipment'), 'planner' => $isi('planner'),
                    'planning_point' => $isi('planning_point'),
                    'tujuan' => $g->pluck('tujuan')->unique()->values()->all(),
                    'dist_channel' => $dc, 'area' => $m->pluck('area')->filter()->unique()->values()->all(),
                    'tanggal_naik_logistik' => $isi('tanggal_naik_logistik'),
                    'rencana_kirim' => $isi('rencana_kirim'), 'tanggal_dpt_unit' => $isi('tanggal_dpt_unit'),
                    'remarks' => $isi('remarks'), 'last_update_at' => $g->max('last_update_at'),
                    'masalah' => $dc ? [] : ['Channel kosong'],
                ];
            })
            ->sortBy(fn($r) => $r->tanggal_dpt_unit ? 1 : 0)->values();
    }

    private function exportAwal(Request $request, \Illuminate\Support\Collection $rows)
    {
        $cocok = fn($key, array $nilai) => !($p = (array) $request->input($key, []))
            || array_intersect($p, $nilai ?: ['(Kosong)']);
        $tgl = fn($v) => $v ? date('d-m-Y', strtotime($v)) : '';

        $data = [['Tanggal Shipment', 'Nama Planner', 'Planning Point', 'No Shipment', 'Tujuan', 'Dist Channel', 'Area',
            'Tanggal Terima Dari Admin', 'Rencana Kirim', 'Tanggal Dapat Unit', 'Ketersediaan Unit', 'Remarks']];

        foreach ($rows as $r) {
            $status = $r->tanggal_dpt_unit ? 'SUDAH DAPAT' : 'BELUM DAPAT';
            if (!$cocok('planner', array_filter([$r->planner])) || !$cocok('dist_channel', $r->dist_channel)
                || !$cocok('area', $r->area) || !$cocok('jenis', [$status])) continue;

            $data[] = [$tgl($r->tanggal_shipment), $r->planner, $r->planning_point, (string) $r->no_shipment,
                implode(', ', $r->tujuan), implode(', ', $r->dist_channel), implode(', ', $r->area),
                $tgl($r->tanggal_naik_logistik), $tgl($r->rencana_kirim), $tgl($r->tanggal_dpt_unit), $status, $r->remarks];
        }

        $file = new class($data) implements \Maatwebsite\Excel\Concerns\FromArray, \Maatwebsite\Excel\Concerns\ShouldAutoSize {
            public function __construct(private array $d) {}
            public function array(): array { return $this->d; }
        };

        return Excel::download($file, 'Input_Awal_Pasuruan_' . date('Ymd_His') . '.xlsx');
    }

    public function inputAwalImport(Request $request)
    {
        $this->cekRoleAwal();
        $request->validate(['file' => 'required|mimes:xlsx,xls,csv']);
        set_time_limit(0);
        ini_set('memory_limit', '1G');

        try {
            $sheet = Excel::toArray(new class implements \Maatwebsite\Excel\Concerns\WithHeadingRow {}, $request->file('file'))[0] ?? [];
            [$baru, $update, $dilewati] = $this->prosesImportAwal(collect($sheet));
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Import gagal: ' . mb_substr($e->getMessage(), 0, 200));
        }
        $this->bersihkanCacheAwal();

        return back()->with('import_ok', "{$baru} DO baru, {$update} diperbarui, {$dilewati} dilewati.");
    }

    public function inputAwalSimpan(Request $request, $id)
    {
        $this->cekRoleAwal();
        $v = $request->validate([
            'planner'               => 'nullable|string|max:100',
            'tanggal_naik_logistik' => 'nullable|date',
            'rencana_kirim'         => 'nullable|date',
            'tanggal_dpt_unit'      => 'nullable|date',
            'remarks'               => 'nullable|string|max:500',
        ]);
        $no = DB::table('shipment_awal_pasuruan')->where('id', $id)->value('no_shipment');
        abort_unless($no, 404);
        $q = DB::table('shipment_awal_pasuruan')->where('no_shipment', $no);

        if (empty($v['tanggal_dpt_unit'])
            && (clone $q)->whereNotNull('pindah_at')->whereNotNull('tanggal_dpt_unit')->exists()) {
            return response()->json(['errors' => ['tanggal_dpt_unit' => [
                'Tanggal Dapat Unit tidak boleh dikosongkan, datanya sudah masuk Data Admin.']]], 422);
        }

        $q->update($v + ['last_update_at' => now(), 'updated_at' => now()]);
        $this->pindahkanAwalPasuruan($no);
        $this->bersihkanCacheAwal();

        return response()->json(['success' => true]);
    }

    /** sama seperti ShipmentPlanningImport (HO): hanya masuk ke tabel input awal */
    private function prosesImportAwal(\Illuminate\Support\Collection $rows): array
    {
        $baru = $update = $dilewati = 0;
        $teks = fn($r, ...$keys) => collect($keys)->map(fn($k) => trim((string) ($r[$k] ?? '')))->first(fn($v) => $v !== '');

        DB::transaction(function () use ($rows, $teks, &$baru, &$update, &$dilewati) {
            $sudah = [];
            foreach ($rows as $r) {
                $no = $teks($r, 'shipment_number', 'no_shipment');
                $tujuan = $teks($r, 'ship_to_party', 'tujuan');
                $tgl = $this->tanggalAwal($r['shipment_date'] ?? $r['tanggal_shipment'] ?? null);
                if (!$no || !$tujuan || !$tgl) {
                    $dilewati++;
                    continue;
                }
                if (isset($sudah["{$no}|{$tujuan}|{$tgl}"])) continue;   // banyak DO, cukup 1 baris
                $sudah["{$no}|{$tujuan}|{$tgl}"] = true;

                $key = ['no_shipment' => $no, 'tujuan' => $tujuan, 'tanggal_shipment' => $tgl];
                $data = array_filter([
                    'planning_point' => $teks($r, 'transportation_planning_point', 'planning_point'),
                    'planner' => $teks($r, 'planner', 'nama_planner'),
                ]) + ['updated_at' => now()];

                $q = DB::table('shipment_awal_pasuruan')->where($key);
                if ((clone $q)->exists()) {
                    $q->update($data);
                    $update++;
                    continue;
                }

                // data lengkap sudah ada dari import Data Pasuruan: tandai sudah pindah, jangan disembunyikan
                $asli = DB::table('logistik_pengiriman_pasuruan')
                    ->where('no_shipment_pasuruan', $no)->where('tujuan_pasuruan', $tujuan)
                    ->whereDate('tanggal_shipment_pasuruan', $tgl)
                    ->whereNotNull('nilai_muatan_pasuruan')->first();

                if ($asli) {
                    $data += array_filter([
                        'planner' => $asli->planner_pasuruan,
                        'tanggal_naik_logistik' => $asli->tanggal_terima_po_pasuruan,
                        'rencana_kirim' => $asli->rencana_kirim_pasuruan,
                        'tanggal_dpt_unit' => $asli->tanggal_dpt_unit_pasuruan,
                    ]) + ['pindah_at' => now()];
                    $update++;
                } else {
                    $baru++;
                }

                DB::table('shipment_awal_pasuruan')->insert($key + $data);
            }
        });

        return [$baru, $update, $dilewati];
    }

    private function sembunyikanAwalPasuruan($query)
    {
        return $query->whereNotExists(fn($s) => $s->selectRaw('1')->from('shipment_awal_pasuruan as sa')
            ->whereNull('sa.pindah_at')
            ->whereRaw('sa.no_shipment = logistik_pengiriman_pasuruan.no_shipment_pasuruan
                AND TRIM(sa.tujuan) = TRIM(logistik_pengiriman_pasuruan.tujuan_pasuruan)
                AND sa.tanggal_shipment = DATE(logistik_pengiriman_pasuruan.tanggal_shipment_pasuruan)'));
    }

    /** salin tanggal input awal ke data Pasuruan, hanya yang sudah dapat unit dan datanya sudah ada */
    private function pindahkanAwalPasuruan(?string $no = null): void
    {
        $siap = DB::table('shipment_awal_pasuruan')->whereNotNull('tanggal_dpt_unit')
            ->when($no, fn($q) => $q->where('no_shipment', $no), fn($q) => $q->whereNull('pindah_at'))
            ->get();

        foreach ($siap as $a) {
            $q = DB::table('logistik_pengiriman_pasuruan')
                ->where('no_shipment_pasuruan', $a->no_shipment)
                ->whereRaw('TRIM(tujuan_pasuruan) = ?', [trim((string) $a->tujuan)])
                ->whereDate('tanggal_shipment_pasuruan', $a->tanggal_shipment);

            if (!(clone $q)->exists()) continue;   // data belum diimport

            $isi = array_filter([
                'planner_pasuruan'           => $a->planner,
                'tanggal_terima_po_pasuruan' => $a->tanggal_naik_logistik,
                'rencana_kirim_pasuruan'     => $a->rencana_kirim,
                'tanggal_dpt_unit_pasuruan'  => $a->tanggal_dpt_unit,
                'remarks_pasuruan'           => $a->remarks,
            ]);
            if ($a->rencana_kirim) {
                $hari = (int) round((strtotime($a->tanggal_dpt_unit) - strtotime($a->rencana_kirim)) / 86400);
                $isi['lama_waktu_pencarian_pasuruan'] = max(0, $hari);
                $isi['sla_dapat_mobil_pasuruan'] = $hari <= 0 ? 'On Time' : 'Delay';
            }

            $q->update($isi + ['updated_at' => now()]);
            DB::table('shipment_awal_pasuruan')->where('id', $a->id)->update(['pindah_at' => now()]);
        }
    }

    /** serial Excel, atau teks m/d/Y (format SAP), d-m-Y, d.m.Y, Y-m-d */
    private function tanggalAwal($v): ?string
    {
        if (is_numeric($v)) return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($v)->format('Y-m-d');
        foreach (['m/d/Y', 'd-m-Y', 'd.m.Y', 'Y-m-d'] as $f) {
            $d = \DateTime::createFromFormat('!' . $f, trim((string) $v));
            if ($d && $d->format('Y') >= 2020) return $d->format('Y-m-d');
        }
        return null;
    }

    private function bersihkanCacheAwal(): void
    {
        foreach (['planner_pasuruan', 'area_pasuruan', 'dist_channel_pasuruan', 'periode_shipment_pasuruan'] as $c) {
            Cache::forget("pasuruan_list_{$c}");
        }
        Cache::forget('pasuruan_shipment_agg');
    }
    // filter dasar: dipakai dashboard, halaman list KPI, dan AJAX tabel data
    private function applyBaseFilter($query, Request $request)
    {
        $this->limitToUserChannel($query);
            if ($request->filled('dist_channel')) {                               // ⬅️ BARU
        $query->where('dist_channel_pasuruan', $request->dist_channel);
    }

        if ($request->filled('planner')) {
            $query->where('planner_pasuruan', $request->planner);
        }
        $areas = array_values(array_filter((array) $request->input('area', []), 'strlen'));
        if ($areas) {
            $query->whereIn('area_pasuruan', $areas);
        }

        $basis = $request->input('tgl_basis') ?: 'periode_shipment_pasuruan';

        $periode = array_values(array_filter((array) $request->input('periode', []), 'strlen'));
        if ($periode) {   // sebelumnya: if ($periode && $basis === 'periode_shipment_pasuruan')
            $query->whereIn('periode_shipment_pasuruan', $periode);
        }

        return $this->applyPeriod($query, $request);
    }

    private function applyFilter($query, Request $request)
    {
        $this->applyBaseFilter($query, $request);

        if ($request->input('status') === 'in_transit') {
            $this->whereInTransitPasuruan($query);
        }

        $search = $request->input('search');
        if (is_string($search) && trim($search) !== '') {
            $searchValue = trim($search);
            $query->where(function ($q) use ($searchValue) {
                foreach (
                    [
                        'planner_pasuruan',
                        'no_shipment_pasuruan',
                        'tujuan_pasuruan',
                        'route_pasuruan',
                        'pulau_pasuruan',
                        'area_pasuruan',
                        'via_kirim_pasuruan',
                        'dist_channel_pasuruan',
                        'kategori_ekspedisi_pasuruan',
                        'ekspedisi_pasuruan',
                        'mobil_pasuruan',
                    ] as $col
                ) {
                    $q->orWhere($col, 'like', "%{$searchValue}%");
                }
            });
        }

        return $query;
    }

    // kondisi tiap KPI: SATU definisi, dipakai dashboard (count) dan halaman list
    private function applyKpi($q, string $kpi)
    {
        switch ($kpi) {
            case 'gudang-ontime':   // sudah tiba di minimal 1 gudang
                $q->whereRaw($this->sqlAnyFilled('tiba'));
                break;

            case 'gudang-delay':    // sudah dapat unit, belum tiba di gudang manapun
                $q->whereNotNull('rencana_kirim_pasuruan')
                    ->whereRaw("TRIM(rencana_kirim_pasuruan) <> ''")
                    ->whereNotNull('tanggal_dpt_unit_pasuruan')
                    ->whereRaw("TRIM(tanggal_dpt_unit_pasuruan) <> ''")
                    ->whereRaw($this->sqlAllEmpty('tiba'));
                break;

            case 'customer-ontime':
                $q->whereNotNull('tanggal_tiba_pasuruan')
                    ->whereNotNull('estimasi_tiba_pasuruan')
                    ->whereRaw('DATEDIFF(DATE(tanggal_tiba_pasuruan), DATE(estimasi_tiba_pasuruan)) <= 0');
                break;

            case 'customer-delay':
                $q->whereNotNull('tanggal_tiba_pasuruan')
                    ->whereNotNull('estimasi_tiba_pasuruan')
                    ->whereRaw('DATEDIFF(DATE(tanggal_tiba_pasuruan), DATE(estimasi_tiba_pasuruan)) > 0');
                break;

            case 'bongkar-ontime':
                $q->whereNotNull('tanggal_bongkar_pasuruan')
                    ->where('tanggal_bongkar_pasuruan', '!=', '1899-12-31 00:00:00')
                    ->where(fn($x) => $x->whereNull('overstay_days_pasuruan')
                        ->orWhere('overstay_days_pasuruan', 0));
                break;

            case 'bongkar-delay':
                $q->whereNotNull('tanggal_bongkar_pasuruan')
                    ->where('tanggal_bongkar_pasuruan', '!=', '1899-12-31 00:00:00')
                    ->where('overstay_days_pasuruan', '>', 0);
                break;
        }

        return $q;
    }

    private function kpiLinksPasuruan(Request $request): array
    {
        $f = array_filter(
            $request->only(['tgl_basis', 'date', 'date_from', 'date_to', 'month', 'year', 'area', 'dist_channel', 'pulau']),
            fn($v) => $v !== null && $v !== ''
        );

        return [
            'total'           => route('pasuruan.dataLogistik', $f),
            'in_transit'      => route('pasuruan.intransit', $f),
            'gudang_ontime'   => route('pasuruan.gudang.ontime', $f),
            'gudang_delay'    => route('pasuruan.gudang.delay', $f),
            'customer_ontime' => route('pasuruan.tujuan.ontime', $f),
            'customer_delay'  => route('pasuruan.tujuan.delay', $f),
            'bongkar_ontime'  => route('pasuruan.bongkar.ontime', $f),
            'bongkar_delay'   => route('pasuruan.bongkar.delay', $f),
        ];
    }

    private function invalidatePlannerAreaCachePasuruan(): void
    {
        Cache::forget('pasuruan_list_planner_pasuruan');
        Cache::forget('pasuruan_list_area_pasuruan');
        Cache::forget('pasuruan_list_dist_channel_pasuruan');
        Cache::forget('pasuruan_list_periode_shipment_pasuruan');
    }

    public function archiveFiltered(Request $request)
    {
        $rows = $this->applyFilter(
            LogistikPengirimanPasuruan::query(),
            $request
        )->get();

        foreach ($rows as $row) {
            ShipmentPasuruanArchive::create($row->toArray());
            $row->delete();
        }

        Cache::forget('pasuruan_shipment_agg');

        return redirect()->back()->with(
            'success',
            $rows->count() . ' data berhasil diarsipkan.'
        );
    }

    public function deleteFiltered(Request $request)
    {
        $query = $this->applyFilter(
            LogistikPengirimanPasuruan::query(),
            $request
        );

        $count = $query->count();
        $query->delete();

        Cache::forget('pasuruan_shipment_agg');

        return redirect()->back()->with(
            'success',
            $count . ' data berhasil dihapus permanen.'
        );
    }

    // ============================================================
    // RECALC PER SHIPMENT
    // ============================================================
    private function refreshShipmentCalc(?string $noShipment): float
    {
        if (empty($noShipment)) {
            return 0;
        }

        $cr = $this->recalculateCr($noShipment);
        $this->recalculateHasilKubikTonase($noShipment);
        $this->recalculateOptimalCustomerPasuruan($noShipment);

        Cache::forget('pasuruan_shipment_agg');

        return $cr;
    }

    // =====================================================
    // LOCK SHIPMENT (ANTI DEADLOCK) - panggil DI DALAM DB::transaction()
    // =====================================================
    private function lockShipments(array $noShipments): void
    {
        $keys = array_values(array_unique(array_filter(
            array_map(fn($v) => trim((string) $v), $noShipments),
            fn($v) => $v !== ''
        )));
        sort($keys);

        foreach ($keys as $ns) {
            DB::table('logistik_pengiriman_pasuruan')
                ->where('no_shipment_pasuruan', $ns)
                ->orderBy('id')
                ->lockForUpdate()
                ->pluck('id');
        }
    }

    /** Subquery: 1 id wakil (MIN id) per shipment+tujuan dari query yang sudah terfilter */
    private function groupIdsQueryPasuruan($query)
    {
        return (clone $query)
            ->select(DB::raw('MIN(id) as id'))
            ->groupByRaw("COALESCE(NULLIF(TRIM(no_shipment_pasuruan),''), CONCAT('id', id)), COALESCE(tujuan_pasuruan,'')");
    }

    private function adminGroupAggPasuruan($rows): array
    {
        $n = fn($c) => "COALESCE(CAST(NULLIF(TRIM({$c}), '') AS DECIMAL(18,4)), 0)";

        $shipments = $rows->pluck('no_shipment_pasuruan')
            ->filter(fn($v) => trim((string) $v) !== '')->unique()->values();

        if ($shipments->isEmpty()) return [];

        return LogistikPengirimanPasuruan::query()
            ->whereIn('no_shipment_pasuruan', $shipments)
            ->select(
                'no_shipment_pasuruan',
                DB::raw("COALESCE(tujuan_pasuruan,'') as tujuan_key"),
                DB::raw('COUNT(*) as jml_do'),
                DB::raw('SUM(' . $n('nilai_muatan_pasuruan') . ') as sum_nilai'),
                DB::raw('SUM(' . $n('total_kubik_pasuruan') . ') as sum_kubik'),
                DB::raw('SUM(' . $n('total_tonase_pasuruan') . ') as sum_tonase'),
                DB::raw('SUM(' . $n('total_do_pasuruan') . ') as sum_qty'),
                DB::raw('SUM(' . $n('kirim_kontribusi_pasuruan') . ') as sum_kontribusi'),
                DB::raw('SUM(' . $n('selisih_quantity_pasuruan') . ') as sum_selisih'),
                DB::raw("SUM(CASE WHEN NULLIF(TRIM(selisih_quantity_pasuruan),'') IS NOT NULL THEN 1 ELSE 0 END) as jml_selisih"),
                DB::raw('MAX(' . $n('biaya_kuli_pasuruan') . ') as max_kuli'),
                DB::raw('IF(SUM(' . $n('kirim_kontribusi_pasuruan') . ') > 0,
                            SUM(' . $n('biaya_kirim_pasuruan') . '),
                            MAX(' . $n('biaya_kirim_pasuruan') . ')) as sum_biaya')
            )
            ->groupBy('no_shipment_pasuruan', 'tujuan_key')
            ->get()
            ->keyBy(fn($g) => $g->no_shipment_pasuruan . '|' . $g->tujuan_key)
            ->all();
    }

    /**
     * Selisih, actual, dan biaya kuli dihitung per grup (shipment + tujuan):
     *   actual = total semua DO - total selisih
     * Hanya menimpa objek di memori (tidak disimpan ke DB).
     */
    private function applyGroupQtyKuliPasuruan($r, $g): void
    {
        $totalDo = (float) $g->sum_qty;
        $kuli    = (float) $g->max_kuli;

        $r->biaya_kuli_pasuruan = $kuli;

        if ((int) $g->jml_selisih > 0) {
            $sel    = (float) $g->sum_selisih;
            $actual = $totalDo - $sel;

            $r->selisih_quantity_pasuruan         = $sel != 0 ? $sel : null;
            $r->actual_delivery_quantity_pasuruan = floor($actual) == $actual ? (int) $actual : $actual;
            $r->total_biaya_kuli_pasuruan         = $actual * $kuli;
        } else {
            $r->selisih_quantity_pasuruan         = null;
            $r->actual_delivery_quantity_pasuruan = null;
            $r->total_biaya_kuli_pasuruan         = 0;
        }
    }

    private function countGroupsPasuruan($query): int
    {
        return DB::query()->fromSub($this->groupIdsQueryPasuruan($query), 'g')->count();
    }

    /** Endpoint rincian DO per shipment + tujuan (dipanggil saat klik tujuan) */
    public function dataLogistikDetailPasuruan(Request $request)
    {
        $request->validate([
            'no_shipment' => 'required|string',
            'tujuan'      => 'nullable|string',
        ]);

        $q = LogistikPengirimanPasuruan::query()
            ->where('no_shipment_pasuruan', $request->no_shipment);

        $tujuan = (string) $request->tujuan;
        $tujuan !== ''
            ? $q->where('tujuan_pasuruan', $tujuan)
            : $q->where(fn($x) => $x->whereNull('tujuan_pasuruan')->orWhere('tujuan_pasuruan', ''));

        $fmtDate = fn($v) => $v ? date('d-m-Y', strtotime($v)) : '-';

        $data = $q->orderBy('sales_document_pasuruan')->orderBy('id')->get()->map(fn($r) => [
            'sales_document'       => $r->sales_document_pasuruan ?: '-',
            'customer_reference'   => $r->customer_reference_pasuruan ?: '-',
            'contract_end_date'    => $fmtDate($r->contract_end_date_pasuruan),
            'no_do'                => $r->no_do_pasuruan ?: '-',
            'no_delivery'          => $r->no_delivery_pasuruan ?: '-',
            'qty'                  => $r->total_do_pasuruan,
            'nilai_muatan'         => 'Rp ' . number_format((float) $r->nilai_muatan_pasuruan, 0, ',', '.'),
            'kirim_kontribusi'     => $r->kirim_kontribusi_pasuruan !== null
                ? 'Rp ' . number_format((float) $r->kirim_kontribusi_pasuruan, 0, ',', '.') : '-',
            'kirim_kontribusi_raw' => (float) $r->kirim_kontribusi_pasuruan,
            'total_kubik'          => $this->formatDesimalPasuruan($r->total_kubik_pasuruan),
            'total_tonase'         => $this->formatDesimalPasuruan($r->total_tonase_pasuruan),
        ]);

        return response()->json(['data' => $data]);
    }

    // =====================================================
    // CR per baris: SATU query UPDATE (bukan satu per baris)
    // =====================================================
    private function recalculateCr(string $noShipment): float
    {
        $rows = LogistikPengirimanPasuruan::where('no_shipment_pasuruan', $noShipment)->get();

        if ($rows->isEmpty()) {
            return 0;
        }

        $totalMuatan = (float) $rows->sum(fn($row) => (float) $row->nilai_muatan_pasuruan);

        $adaKontribusi = $rows->sum(fn($r) => (float) $r->kirim_kontribusi_pasuruan) > 0;

        $biayaKirim = $adaKontribusi
            ? (float) $rows->sum(fn($r) => (float) $r->biaya_kirim_pasuruan)
            : (float) optional(
                $rows->filter(fn($row) => (float) $row->biaya_kirim_pasuruan > 0)
                    ->sortByDesc('id')->first()
            )->biaya_kirim_pasuruan;

        $lastCr = 0;

        if ($totalMuatan > 0 && $biayaKirim > 0) {
            $totalCR = ($biayaKirim / $totalMuatan) * 100;

            // sprintf supaya angka tidak jadi notasi ilmiah (1.0E+6) di SQL
            $muatanSql = sprintf('%.4F', $totalMuatan);
            $crSql     = sprintf('%.8F', $totalCR);

            LogistikPengirimanPasuruan::where('no_shipment_pasuruan', $noShipment)
                ->update([
                    'cr_pasuruan' => DB::raw(
                        "ROUND(COALESCE(nilai_muatan_pasuruan, 0) / {$muatanSql} * {$crSql}, 4)"
                    ),
                ]);

            $last      = $rows->sortBy('id')->last();
            $nilaiLast = (float) $last->nilai_muatan_pasuruan;
            $lastCr    = $nilaiLast > 0 ? round(($nilaiLast / $totalMuatan) * $totalCR, 4) : 0;
        } else {
            LogistikPengirimanPasuruan::where('no_shipment_pasuruan', $noShipment)
                ->update(['cr_pasuruan' => 0]);
        }

        return $lastCr;
    }

    /**
     * hasil_kubik   = SUM(total_kubik per shipment+tujuan)  / kubikasi * 100
     * hasil_tonase  = SUM(total_tonase per shipment+tujuan) / tonase   * 100
     * optimal (shipment) = salah satu >= 85
     */
    private function recalculateHasilKubikTonase(?string $noShipment): void
    {
        if (empty($noShipment)) {
            return;
        }

        $n  = fn($c) => "COALESCE(CAST(NULLIF(TRIM({$c}), '') AS DECIMAL(18,4)), 0)";
        $tk = $n('total_kubik_pasuruan');
        $tt = $n('total_tonase_pasuruan');

        DB::update("
            UPDATE logistik_pengiriman_pasuruan lp
            JOIN (
                SELECT no_shipment_pasuruan AS ns,
                       SUM({$tk}) AS sum_kubik,
                       SUM({$tt}) AS sum_tonase,
                       MAX(CAST(NULLIF(TRIM(kubikasi_pasuruan), '') AS DECIMAL(18,4))) AS kubikasi,
                       MAX(CAST(NULLIF(TRIM(tonase_pasuruan), '')   AS DECIMAL(18,4))) AS tonase
                FROM logistik_pengiriman_pasuruan
                WHERE no_shipment_pasuruan = ?
                GROUP BY no_shipment_pasuruan
            ) s ON lp.no_shipment_pasuruan = s.ns
            JOIN (
                SELECT no_shipment_pasuruan AS ns,
                       COALESCE(tujuan_pasuruan, '') AS tj,
                       SUM({$tk}) AS t_kubik,
                       SUM({$tt}) AS t_tonase
                FROM logistik_pengiriman_pasuruan
                WHERE no_shipment_pasuruan = ?
                GROUP BY no_shipment_pasuruan, COALESCE(tujuan_pasuruan, '')
            ) t ON lp.no_shipment_pasuruan = t.ns
               AND COALESCE(lp.tujuan_pasuruan, '') = t.tj
            SET
                lp.hasil_kubik_pasuruan = CASE WHEN s.kubikasi > 0
                    THEN ROUND(t.t_kubik / s.kubikasi * 100, 2) ELSE NULL END,
                lp.hasil_tonase_pasuruan = CASE WHEN s.tonase > 0
                    THEN ROUND(t.t_tonase / s.tonase * 100, 2) ELSE NULL END,
                lp.pengiriman_optimal_pasuruan = CASE
                    WHEN (s.kubikasi > 0 AND (s.sum_kubik  / s.kubikasi * 100) >= 85)
                      OR (s.tonase   > 0 AND (s.sum_tonase / s.tonase   * 100) >= 85) THEN 'OPTIMAL'
                    WHEN s.kubikasi > 0 OR s.tonase > 0 THEN 'TIDAK OPTIMAL'
                    ELSE NULL END
            WHERE lp.no_shipment_pasuruan = ?
        ", [$noShipment, $noShipment, $noShipment]);
    }

    /**
     * Optimal per customer (shipment + tujuan): kubik >= 85% ATAU tonase >= 85%.
     */
    private function recalculateOptimalCustomerPasuruan(?string $noShipment): void
    {
        if (empty($noShipment)) {
            return;
        }

        $n   = fn($c) => "COALESCE(CAST(NULLIF(TRIM({$c}), '') AS DECIMAL(18,4)), 0)";
        $kub = $n('kubikasi_pasuruan');
        $ton = $n('tonase_pasuruan');
        $tk  = $n('total_kubik_pasuruan');
        $tt  = $n('total_tonase_pasuruan');

        DB::update("
            UPDATE logistik_pengiriman_pasuruan lp
            JOIN (
                SELECT no_shipment_pasuruan AS ns,
                       COALESCE(tujuan_pasuruan, '') AS tj,
                       SUM({$tk})  AS sum_kubik,
                       SUM({$tt})  AS sum_tonase,
                       MAX({$kub}) AS kubikasi,
                       MAX({$ton}) AS tonase
                FROM logistik_pengiriman_pasuruan
                WHERE no_shipment_pasuruan = ?
                GROUP BY no_shipment_pasuruan, COALESCE(tujuan_pasuruan, '')
            ) x ON lp.no_shipment_pasuruan = x.ns
               AND COALESCE(lp.tujuan_pasuruan, '') = x.tj
            SET lp.pengiriman_optimal_customer_pasuruan = CASE
                WHEN x.kubikasi <= 0 AND x.tonase <= 0 THEN NULL
                WHEN (x.kubikasi > 0 AND x.sum_kubik  / x.kubikasi * 100 >= 85)
                  OR (x.tonase   > 0 AND x.sum_tonase / x.tonase   * 100 >= 85) THEN 'OPTIMAL'
                ELSE 'TIDAK OPTIMAL'
            END
            WHERE lp.no_shipment_pasuruan = ?
        ", [$noShipment, $noShipment]);
    }

    // =====================================================
    // HALAMAN LIST KPI
    // =====================================================
    public function gudangOntimePasuruan(Request $r)
    {
        return $this->kpiList($r, 'gudang-ontime',   'pasuruan.gudang_ontime');
    }
    public function gudangDelayPasuruan(Request $r)
    {
        return $this->kpiList($r, 'gudang-delay',    'pasuruan.gudang_delay');
    }
    public function tujuanOntimePasuruan(Request $r)
    {
        return $this->kpiList($r, 'customer-ontime', 'pasuruan.tujuan_ontime');
    }
    public function tujuanDelayPasuruan(Request $r)
    {
        return $this->kpiList($r, 'customer-delay',  'pasuruan.tujuan_delay');
    }
    public function bongkarOntimePasuruan(Request $r)
    {
        return $this->kpiList($r, 'bongkar-ontime',  'pasuruan.bongkar_ontime');
    }
    public function bongkarDelayPasuruan(Request $r)
    {
        return $this->kpiList($r, 'bongkar-delay',   'pasuruan.bongkar_delay');
    }

    private function kpiList(Request $request, string $kpi, string $view)
    {
        // form lama di halaman list masih kirim bulan/tahun
        if ($request->filled('bulan') && !$request->filled('month')) {
            $request->merge(['month' => $request->bulan]);
        }
        if ($request->filled('tahun') && !$request->filled('year')) {
            $request->merge(['year' => $request->tahun]);
        }

        $query = DB::table('logistik_pengiriman_pasuruan');

        if (in_array($kpi, ['customer-ontime', 'customer-delay'], true)) {
            $query->selectRaw("
                logistik_pengiriman_pasuruan.*,
                estimasi_tiba_pasuruan AS tanggal_estimasi,
                CASE WHEN DATEDIFF(DATE(tanggal_tiba_pasuruan), DATE(estimasi_tiba_pasuruan)) > 0
                     THEN 'Delay' ELSE 'On Time' END AS sla_tiba
            ");
        } elseif (in_array($kpi, ['bongkar-ontime', 'bongkar-delay'], true)) {
            $query->selectRaw("
                logistik_pengiriman_pasuruan.*,
                CASE WHEN COALESCE(overstay_days_pasuruan, 0) > 0
                     THEN 'Delay' ELSE 'On Time' END AS sla_bongkar
            ");
        }

        $this->applyBaseFilter($query, $request);   // filter SAMA dengan dashboard
        $this->applyKpi($query, $kpi);              // kondisi SAMA dengan dashboard

        if ($request->filled('tanggal_bongkar')) {
            $query->whereDate('tanggal_bongkar_pasuruan', $request->tanggal_bongkar);
        }

        if ($kpi === 'customer-delay') {
            $query->orderBy('no_shipment_pasuruan')->orderBy('estimasi_tiba_pasuruan')->orderBy('id');
        } elseif ($kpi === 'gudang-ontime') {
            $query->orderByRaw($this->sqlTerbaru('tiba') . ' DESC');
        } else {
            $query->orderByDesc(match ($kpi) {
                'gudang-delay'    => 'tanggal_terima_po_pasuruan',
                'customer-ontime' => 'tanggal_tiba_pasuruan',
                default           => 'tanggal_bongkar_pasuruan',
            });
        }

        $list = $query->get();

        $list_area = DB::table('logistik_pengiriman_pasuruan')
            ->select('area_pasuruan')
            ->whereNotNull('area_pasuruan')
            ->distinct()
            ->orderBy('area_pasuruan')
            ->get();

        return view($view, compact('list', 'list_area'));
    }

    public function updateTransportLaut(Request $request)
    {
        LogistikPengirimanPasuruan::where(
            'no_shipment_pasuruan',
            $request->no_shipment_pasuruan
        )->update([
            'nama_kapal_pasuruan' => $request->nama_kapal_pasuruan,
            'etd_pasuruan'        => $request->etd_pasuruan,
            'eta_pasuruan'        => $request->eta_pasuruan,
            'atd_pasuruan'        => $request->atd_pasuruan,
            'ata_pasuruan'        => $request->ata_pasuruan,
        ]);

        return back()->with('success', 'Transport Laut berhasil diupdate.');
    }

    // =====================================================
    // DASHBOARD
    // =====================================================
    public function dashboard(Request $request)
    {
        $base = DB::table('logistik_pengiriman_pasuruan');
        $this->applyBaseFilter($base, $request);

        $total_data = (clone $base)->count();     // jumlah baris DO, tetap jadi penyebut persentase
        $total_shipment = $this->countGroupsPasuruan(
            $this->applyBaseFilter(LogistikPengirimanPasuruan::query(), $request)
        );
        $cnt = fn(string $kpi) => $this->applyKpi(clone $base, $kpi)->count();

        $gudang_ontime   = $cnt('gudang-ontime');
        $gudang_delay    = $cnt('gudang-delay');
        $customer_ontime = $cnt('customer-ontime');
        $customer_delay  = $cnt('customer-delay');
        $bongkar_ontime  = $cnt('bongkar-ontime');
        $bongkar_delay   = $cnt('bongkar-delay');

        // ================= ARMADA =================
        $planner_armada = (clone $base)
            ->whereNotNull('rencana_kirim_pasuruan')
            ->whereRaw("TRIM(rencana_kirim_pasuruan) <> ''")
            ->whereNotNull('tanggal_dpt_unit_pasuruan')
            ->whereRaw("TRIM(tanggal_dpt_unit_pasuruan) <> ''")
            ->count();

        $planner_belum_armada = (clone $base)
            ->where(function ($q) {
                $q->whereNull('rencana_kirim_pasuruan')
                    ->orWhere('rencana_kirim_pasuruan', '')
                    ->orWhereNull('tanggal_dpt_unit_pasuruan')
                    ->orWhere('tanggal_dpt_unit_pasuruan', '');
            })
            ->count();

        $list_dist_channel = DB::table('logistik_pengiriman_pasuruan')
            ->select('dist_channel_pasuruan')
            ->whereNotNull('dist_channel_pasuruan')
            ->where('dist_channel_pasuruan', '!=', '')
            ->distinct()
            ->orderBy('dist_channel_pasuruan')
            ->get();

        // ================= PLANNER =================
        $planner_ontime = (clone $base)
            ->whereNotNull('rencana_kirim_pasuruan')
            ->whereNotNull('tanggal_dpt_unit_pasuruan')
            ->whereRaw('DATE(tanggal_dpt_unit_pasuruan) <= DATE(rencana_kirim_pasuruan)')
            ->count();

        $planner_delay = (clone $base)
            ->whereNotNull('rencana_kirim_pasuruan')
            ->whereNotNull('tanggal_dpt_unit_pasuruan')
            ->whereRaw('DATE(tanggal_dpt_unit_pasuruan) > DATE(rencana_kirim_pasuruan)')
            ->count();

        // ================= TOTAL NILAI MUATAN =================
        $totalNilaiMuatan = (clone $base)->sum('nilai_muatan_pasuruan');

        $totalBiayaKirim = (clone $base)
            ->selectRaw("SUM(biaya_kirim_pasuruan) as total")
            ->value('total');

        // ================= SUMMARY AREA =================
        $summary_area = (clone $base)
            ->select(
                'area_pasuruan',
                DB::raw('COUNT(*) as total_shipment'),
                DB::raw('SUM(IFNULL(biaya_kirim_pasuruan, 0)) as total_biaya'),
                DB::raw('SUM(IFNULL(nilai_muatan_pasuruan, 0)) as total_muatan')
            )
            ->whereNotNull('area_pasuruan')
            ->groupBy('area_pasuruan')
            ->orderByDesc('total_shipment')
            ->get();

        // ================= SUMMARY TUJUAN =================
        $summary_tujuan = (clone $base)
            ->select(
                'tujuan_pasuruan',
                DB::raw('COUNT(*) as total_shipment'),
                DB::raw('SUM(IFNULL(biaya_kirim_pasuruan, 0)) as total_biaya'),
                DB::raw('SUM(IFNULL(nilai_muatan_pasuruan, 0)) as total_muatan')
            )
            ->whereNotNull('tujuan_pasuruan')
            ->groupBy('tujuan_pasuruan')
            ->orderByDesc('total_shipment')
            ->get();

        // ================= EKSPEDISI =================
        $ekspedisi = (clone $base)
            ->select(
                'kategori_ekspedisi_pasuruan',
                DB::raw('COUNT(*) as total')
            )
            ->whereNotNull('kategori_ekspedisi_pasuruan')
            ->groupBy('kategori_ekspedisi_pasuruan')
            ->get();

        $label = $ekspedisi->pluck('kategori_ekspedisi_pasuruan');
        $value = $ekspedisi->pluck('total');

        // ================= RATIO =================
        $total_status = $planner_ontime + $planner_delay;

        $ontime_rate = $total_status > 0 ? ($planner_ontime / $total_status) * 100 : 0;
        $delay_rate  = $total_status > 0 ? ($planner_delay / $total_status) * 100 : 0;

        $total_armada = $planner_armada + $planner_belum_armada;

        $armada_rate   = $total_armada > 0 ? ($planner_armada / $total_armada) * 100 : 0;
        $pending_rate  = $total_armada > 0 ? ($planner_belum_armada / $total_armada) * 100 : 0;

        // ================= MONITORING =================
        $summary_monitoring = [
            'tiba_ontime'    => $total_data > 0 ? ($customer_ontime / $total_data) * 100 : 0,
            'tiba_delay'     => $total_data > 0 ? ($customer_delay / $total_data) * 100 : 0,
            'bongkar_ontime' => $total_data > 0 ? ($bongkar_ontime / $total_data) * 100 : 0,
            'bongkar_delay'  => $total_data > 0 ? ($bongkar_delay / $total_data) * 100 : 0,
        ];

        $list_area = DB::table('logistik_pengiriman_pasuruan')
            ->select('area_pasuruan as area')
            ->whereNotNull('area_pasuruan')
            ->where('area_pasuruan', '!=', '')
            ->groupBy('area_pasuruan')
            ->orderBy('area_pasuruan')
            ->get();

        $kpiLinks = $this->kpiLinksPasuruan($request);

        $reqInTransit = $request->duplicate();
        $reqInTransit->merge(['status' => 'in_transit']);

        $total_in_transit = $this->applyFilter(
            DB::table('logistik_pengiriman_pasuruan'),
            $reqInTransit
        )->count();

        return view('pasuruan.dashboard', compact(
            'total_data',
            'gudang_ontime',
            'gudang_delay',
            'total_shipment',
            'kpiLinks',
            'total_in_transit',
            'customer_ontime',
            'customer_delay',
            'bongkar_ontime',
            'bongkar_delay',
            'summary_area',
            'summary_tujuan',
            'totalNilaiMuatan',
            'totalBiayaKirim',
            'ekspedisi',
            'label',
            'value',
            'planner_ontime',
            'planner_delay',
            'planner_armada',
            'planner_belum_armada',
            'ontime_rate',
            'delay_rate',
            'armada_rate',
            'pending_rate',
            'summary_monitoring',
            'list_dist_channel',
            'list_area'
        ));
    }

    public function archiveAll()
    {
        LogistikPengirimanPasuruan::truncate();

        Cache::forget('pasuruan_shipment_agg');

        return redirect()
            ->route('pasuruan.dataLogistik')
            ->with('success', 'Semua data Pasuruan berhasil dihapus.');
    }

    // =====================================================
    // DATA LOGISTIK (READ-ONLY DISPLAY)
    // =====================================================
    public function dataLogistik()
    {
        $planners     = $this->cachedListPasuruan('planner_pasuruan');
        $areas        = $this->cachedListPasuruan('area_pasuruan');
        $distChannels = $this->cachedListPasuruan('dist_channel_pasuruan');

        // periode format "MM-YYYY", urut terbaru dulu
        $periodeList = Cache::remember('pasuruan_list_periode_shipment_pasuruan', 3600, function () {
            return DB::table('logistik_pengiriman_pasuruan')
                ->select('periode_shipment_pasuruan')
                ->whereNotNull('periode_shipment_pasuruan')
                ->where('periode_shipment_pasuruan', '!=', '')
                ->groupBy('periode_shipment_pasuruan')
                ->orderByRaw("STR_TO_DATE(CONCAT('01-', periode_shipment_pasuruan), '%d-%m-%Y') DESC")
                ->pluck('periode_shipment_pasuruan');
        });

        $activeFilters = [
            'area'         => request('area'),
            'pulau'        => request('pulau'),
            'dist_channel' => request('dist_channel'),
            'tgl_basis'    => request('tgl_basis'),
            'periode'      => request('periode'),
            'date'         => request('date'),
            'date_from'    => request('date_from'),
            'date_to'      => request('date_to'),
            'month'        => request('month'),
            'year'         => request('year'),
        ];

        return view('pasuruan.data_logistik', compact('planners', 'areas', 'distChannels', 'periodeList', 'activeFilters'));
    }

    private function cachedListPasuruan(string $column)
    {
        return Cache::remember("pasuruan_list_{$column}", 3600, function () use ($column) {
            return DB::table('logistik_pengiriman_pasuruan')
                ->select($column)
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->distinct()
                ->orderBy($column)
                ->pluck($column);
        });
    }

    /* =========================================================
     * DATA LOGISTIK — ENDPOINT AJAX (SERVER-SIDE, READ-ONLY)
     * ========================================================= */
    public function dataLogistikAjaxPasuruan(Request $request)
    {
        $query = LogistikPengirimanPasuruan::query();
        $this->applyBaseFilter($query, $request);

        // jumlah GRUP (shipment + tujuan), bukan jumlah DO
        $recordsTotal = $this->countGroupsPasuruan($query);
        $searchValue  = trim((string) $request->input('search.value'));

        if ($searchValue !== '') {
            $query->where(function ($q) use ($searchValue) {
                foreach (
                    [
                        'planner_pasuruan',
                        'no_shipment_pasuruan',
                        'tujuan_pasuruan',
                        'route_pasuruan',
                        'pulau_pasuruan',
                        'area_pasuruan',
                        'kota_pasuruan',
                        'via_kirim_pasuruan',
                        'dist_channel_pasuruan',
                        'kategori_ekspedisi_pasuruan',
                        'ekspedisi_pasuruan',
                        'customer_reference_pasuruan',
                        'sales_document_pasuruan',
                        'no_do_pasuruan',
                        'no_delivery_pasuruan',
                        'mobil_pasuruan',
                    ] as $col
                ) {
                    $q->orWhere($col, 'like', "%{$searchValue}%");
                }
            });
        }

        $recordsFiltered = $this->countGroupsPasuruan($query);

        // 1 baris wakil per shipment + tujuan
        $query = LogistikPengirimanPasuruan::query()
            ->whereIn('id', $this->groupIdsQueryPasuruan($query));

        // sorting: pakai columns[i][name] (whitelist), fallback ke index
        $indexMap = [
            0  => 'tanggal_terima_po_pasuruan',
            1  => 'rencana_kirim_pasuruan',
            2  => 'transport_lead_time_pasuruan',
            3  => 'planner_pasuruan',
            4  => 'no_shipment_pasuruan',
            7  => 'tujuan_pasuruan',
            8  => 'area_pasuruan',
            9  => 'kota_pasuruan',            // BARU
            11 => 'mobil_pasuruan',           // dulu 10
            12 => 'total_do_pasuruan',        // dulu 11
            13 => 'nilai_muatan_pasuruan',    // dulu 12
            14 => 'biaya_kirim_pasuruan',     // dulu 13
        ];
        $whitelist = array_merge(array_values($indexMap), $this->gudangColsAll());

        $orderColIndex = (int) $request->input('order.0.column', 4);
        $orderName     = (string) $request->input("columns.{$orderColIndex}.name", '');
        $orderDir      = strtolower($request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';
        $orderColumn   = in_array($orderName, $whitelist, true)
            ? $orderName
            : ($indexMap[$orderColIndex] ?? 'no_shipment_pasuruan');

        if ($orderColumn === 'no_shipment_pasuruan') {
            $query->orderByRaw("CAST(no_shipment_pasuruan AS UNSIGNED) {$orderDir}")
                ->orderBy('no_shipment_pasuruan', $orderDir);
        } else {
            $query->orderBy($orderColumn, $orderDir)
                ->orderByRaw('CAST(no_shipment_pasuruan AS UNSIGNED) ASC')
                ->orderBy('no_shipment_pasuruan');
        }
        $query->orderBy('tujuan_pasuruan')->orderBy('id');

        $start  = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 25);
        $length = $length > 0 ? min($length, 200) : max(1, min($recordsFiltered, 200));

        $rows = $query->skip($start)->take($length)->get();

        // penjumlahan per shipment + tujuan (nilai, kontribusi, kubik, tonase, qty)
        $groupAgg = $this->adminGroupAggPasuruan($rows);

        // CR per shipment: jumlahkan semua tujuan dalam 1 shipment, lalu hitung CR-nya
        $crShipment = [];
        foreach ($groupAgg as $g) {
            $ns    = $g->no_shipment_pasuruan;
            $biaya = (float) $g->sum_kontribusi > 0 ? (float) $g->sum_kontribusi : (float) $g->sum_biaya;

            $crShipment[$ns]['biaya']  = ($crShipment[$ns]['biaya']  ?? 0) + $biaya;
            $crShipment[$ns]['muatan'] = ($crShipment[$ns]['muatan'] ?? 0) + (float) $g->sum_nilai;
        }

        $data = $rows->map(function ($r) use ($groupAgg, $crShipment) {

            $g = $groupAgg[$r->no_shipment_pasuruan . '|' . ($r->tujuan_pasuruan ?? '')] ?? null;

            if ($g && trim((string) $r->no_shipment_pasuruan) !== '') {
                $r->nilai_muatan_pasuruan     = $g->sum_nilai;
                $r->total_kubik_pasuruan      = $g->sum_kubik;
                $r->total_tonase_pasuruan     = $g->sum_tonase;
                $r->kirim_kontribusi_pasuruan = $g->sum_kontribusi;
                $r->biaya_kirim_pasuruan      = (float) $g->sum_kontribusi > 0 ? $g->sum_kontribusi : $g->sum_biaya;

                $q = (float) $g->sum_qty;
                $r->total_do_pasuruan = floor($q) == $q ? (int) $q : $q;

                $this->applyGroupQtyKuliPasuruan($r, $g);
            }

            $lamaSla = $this->computeLamaPencarianDanSla($r);
            $estAdmin = $this->estimasiAdminPasuruan($r);   // BARU

            $cs = $crShipment[$r->no_shipment_pasuruan] ?? null;
            $crShipmentVal = ($cs && $cs['muatan'] > 0)
                ? ($cs['biaya'] / $cs['muatan']) * 100
                : ((float) $r->nilai_muatan_pasuruan > 0
                    ? ((float) $r->biaya_kirim_pasuruan / (float) $r->nilai_muatan_pasuruan) * 100
                    : 0);

            return [
                'tanggal_naik_fmt'  => $r->tanggal_terima_po_pasuruan ? date('d-m-Y', strtotime($r->tanggal_terima_po_pasuruan)) : '-',
                'rencana_kirim_fmt' => $r->rencana_kirim_pasuruan ? date('d-m-Y', strtotime($r->rencana_kirim_pasuruan)) : '-',
                'lead_time'         => $r->transport_lead_time_pasuruan,
                'planner'           => $r->planner_pasuruan,
                'kubikasi_pasuruan' => $r->kubikasi_pasuruan !== null ? number_format((float) $r->kubikasi_pasuruan, 2, ',', '.') . '%' : '-',
                'tonase_pasuruan'   => $r->tonase_pasuruan !== null ? number_format((float) $r->tonase_pasuruan, 2, ',', '.') . '%' : '-',
                'total_kubik_fmt'   => $this->formatDesimalPasuruan($r->total_kubik_pasuruan ?? null),
                'total_tonase_fmt'  => $this->formatDesimalPasuruan($r->total_tonase_pasuruan ?? null),
                'hasil_kubik_fmt'   => $this->formatHasilPersenPasuruan($r->hasil_kubik_pasuruan !== null ? (float) $r->hasil_kubik_pasuruan : null),
                'hasil_tonase_fmt'  => $this->formatHasilPersenPasuruan($r->hasil_tonase_pasuruan !== null ? (float) $r->hasil_tonase_pasuruan : null),
                'pengiriman_optimal_badge' => $this->badgePengirimanOptimalPasuruan($r),
                'reason_optimal'    => $r->reason_pengiriman_optimal_pasuruan,

                'no_shipment'       => $r->no_shipment_pasuruan,
                'tujuan'            => $r->tujuan_pasuruan,
                'tujuan_html'       => $r->no_shipment_pasuruan
                    ? '<a href="#" class="btn-tujuan" data-shipment="' . e($r->no_shipment_pasuruan)
                    . '" data-tujuan="' . e($r->tujuan_pasuruan) . '">▶ '
                    . e($r->tujuan_pasuruan)
                    . ($g && $g->jml_do > 1 ? ' <span class="badge gray">' . $g->jml_do . ' DO</span>' : '')
                    . '</a>'
                    : e($r->tujuan_pasuruan),
                'posisi_mobil_badge' => $this->badgeStatusPosisiMobilPasuruan($r),
                'dist_channel_badge' => $this->badgeDistChannelPasuruan($r->dist_channel_pasuruan),
                'area'               => $r->area_pasuruan,
                'kota'               => $r->kota_pasuruan,     // BARU
                'ketersediaan_badge' => $this->badgeKetersediaanUnitPasuruan($r),
                'mobil'              => $r->mobil_pasuruan,
                'delivery_qty'       => $r->total_do_pasuruan,
                'nilai_muatan_fmt'   => 'Rp ' . number_format((float) $r->nilai_muatan_pasuruan, 0, ',', '.'),
                'biaya_kirim_fmt'    => 'Rp ' . number_format((float) $r->biaya_kirim_pasuruan, 0, ',', '.'),
                'cr_fmt'             => $this->formatCR(
                    (float) $r->nilai_muatan_pasuruan > 0
                        ? ((float) $r->biaya_kirim_pasuruan / (float) $r->nilai_muatan_pasuruan) * 100
                        : 0
                ),
                'cr_shipment_fmt'    => $this->formatCR((float) $crShipmentVal),
                'kategori_ekspedisi_badge' => $this->badgeKategoriEkspedisiPasuruan($r->kategori_ekspedisi_pasuruan),
                'ekspedisi'          => $r->ekspedisi_pasuruan,
                'tanggal_dpt_fmt'    => $r->tanggal_dpt_unit_pasuruan ? date('d-m-Y', strtotime($r->tanggal_dpt_unit_pasuruan)) : '-',
                'lama_pencarian'     => $lamaSla['lama'],
                'sla_dapat_mobil_badge' => $lamaSla['sla_badge'],

                // semua gudang (Pasuruan, Puntir, ...) dari daftar tunggal
                ...$this->gudangCellsPasuruan($r),

                'pic_monitoring'        => $r->pic_monitoring_pasuruan,
                'nama_kapal'            => $r->nama_kapal_pasuruan,
                'etd'                   => $r->etd_pasuruan,
                'eta'                   => $r->eta_pasuruan,
                'alert_badge'           => $this->badgeAlertPasuruan($r),
                'urutan_bongkar'        => $r->act_urutan_bongkar_pasuruan,
                'actual_delivery_qty'   => $r->actual_delivery_quantity_pasuruan,
                'selisih_qty_badge'     => $this->badgeSelisihQtyPasuruan($r),
                'reason_selisih_qty'    => $r->reason_selisih_quantity_pasuruan,
                'act_pgi_fmt'           => $r->act_pgi_date_pasuruan ? date('d-m-Y', strtotime($r->act_pgi_date_pasuruan)) : '-',
                'atd_fmt'               => $r->atd_pasuruan ? date('d-m-Y', strtotime($r->atd_pasuruan)) : '-',
                'ata_fmt'               => $r->ata_pasuruan ? date('d-m-Y', strtotime($r->ata_pasuruan)) : '-',
                'estimasi_fmt'          => $r->estimasi_tiba_pasuruan ? date('d-m-Y', strtotime($r->estimasi_tiba_pasuruan)) : '-',
                'tiba_fmt'              => $r->tanggal_tiba_pasuruan ? date('d-m-Y h:i A', strtotime($r->tanggal_tiba_pasuruan)) : '-',
                'lama_perjalanan'       => $r->lama_perjalanan_pasuruan ?? '-',
                'sla_tiba_badge'        => $this->badgeSlaGeneric($r->sla_tiba_pasuruan),
                'bongkar_fmt'           => $r->tanggal_bongkar_pasuruan ? date('d-m-Y h:i A', strtotime($r->tanggal_bongkar_pasuruan)) : '-',
                'status_bongkar_badge'  => $this->badgeStatusBongkarPasuruan($r),
                'overstay_badge'        => $this->badgeOverstayPasuruan($r),
                'sla_bongkar_badge'     => $this->badgeSlaBongkarPasuruan($r),
                'reason_tiba'           => $r->reason_waktu_tiba_pasuruan,
                'reason_bongkar'        => $r->reason_waktu_bongkar_pasuruan,
                'status_akhir_badge'    => $this->badgeStatusAkhirPasuruan($r),
                'status_alert_badge'    => $this->badgeStatusAlertPasuruan($r),
                'remarks'               => $r->remarks_pasuruan,
                'route'                 => $r->route_pasuruan,
                'shipping_point'        => $r->route_pasuruan ? explode('-', trim($r->route_pasuruan))[0] : '-',
                'pulau'                 => $r->pulau_pasuruan,
                'via_kirim'             => $r->via_kirim_pasuruan,
                'kirim_kontribusi_fmt'  => $r->kirim_kontribusi_pasuruan !== null
                    ? 'Rp ' . number_format((float) $r->kirim_kontribusi_pasuruan, 0, ',', '.') : '-',
                'pengiriman_optimal_customer_badge' => $this->badgePengirimanOptimalCustomerPasuruan($r),
                'reason_optimal_customer'           => $r->reason_pengiriman_optimal_customer_pasuruan ?: '-',
                'periode_shipment'            => $r->periode_shipment_pasuruan ?: '-',
                'nama_driver'                 => $r->nama_driver_pasuruan,
                'no_pol'                      => $r->no_pol_pasuruan,
                'biaya_kuli_fmt'              => 'Rp ' . number_format((float) $r->biaya_kuli_pasuruan, 0, ',', '.'),
                'total_biaya_kuli_fmt'        => 'Rp ' . number_format((float) $r->total_biaya_kuli_pasuruan, 0, ',', '.'),
                'estimasi_admin_fmt'          => $estAdmin['label'],
                'status_estimasi_admin_badge' => $estAdmin['badge'],
            ];
        });

        return response()->json([
            'draw'            => (int) $request->input('draw', 1),
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data,
        ]);
    }

    private function applyPeriodeShipmentPasuruan($query, $request): void
    {
        $month = (string) $request->input('month', '');
        $year  = (string) $request->input('year', '');

        if (preg_match('/^(\d{4})-(\d{2})$/', $month, $m)) {          // <input type="month">
            $query->where('periode_shipment_pasuruan', $m[2] . '-' . $m[1]);
        } elseif (ctype_digit($month) && (int) $month >= 1 && (int) $month <= 12) {   // form lama (angka 1-12)
            $query->where('periode_shipment_pasuruan', 'like', sprintf('%02d-', (int) $month) . '%');
        }

        if (ctype_digit($year)) {
            $query->where('periode_shipment_pasuruan', 'like', '%-' . $year);
        }

        if ($request->filled('date')) {
            $query->whereDate('tanggal_shipment_pasuruan', $request->date);
        }

        $from = $request->input('date_from');
        $to   = $request->input('date_to');
        if ($from && $to && $from > $to) {
            [$from, $to] = [$to, $from];
        }
        if ($from) $query->whereDate('tanggal_shipment_pasuruan', '>=', $from);
        if ($to)   $query->whereDate('tanggal_shipment_pasuruan', '<=', $to);
    }

    /* =========================================================
     * HELPER — FORMAT & BADGE
     * ========================================================= */
    private function badgePengirimanOptimalCustomerPasuruan($r): string
    {
        $v = strtoupper(trim((string) ($r->pengiriman_optimal_customer_pasuruan ?? '')));

        if ($v === '') return '<span class="badge gray">-</span>';

        return $v === 'OPTIMAL'
            ? '<span class="badge green">✅ Optimal</span>'
            : '<span class="badge orange">⚠️ Tidak Optimal</span>';
    }

    private function formatCR(float $cr): string
    {
        return $cr > 0
            ? '<span class="cr-value">' . number_format($cr, 4, ',', '.') . '%</span>'
            : '<span class="text-muted">0,0000%</span>';
    }

    private function formatDesimalPasuruan($value): string
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return '-';
        }
        return number_format((float) $value, 2, ',', '.');
    }

    private function formatHasilPersenPasuruan(?float $value): string
    {
        if ($value === null) {
            return '-';
        }
        return number_format($value, 2, ',', '.') . '%';
    }

    private function badgePengirimanOptimalPasuruan($r): string
    {
        $v = strtoupper(trim((string) ($r->pengiriman_optimal_pasuruan ?? '')));

        if ($v === '') return '<span class="badge gray">-</span>';

        return $v === 'OPTIMAL'
            ? '<span class="badge green">✅ Optimal</span>'
            : '<span class="badge orange">⚠️ Belum Optimal</span>';
    }

    private function badgeDistChannelPasuruan($channel): string
    {
        $channel    = trim((string) $channel);
        $classes    = ['badge-green', 'badge-blue', 'badge-orange', 'badge-red', 'badge-purple', 'badge-pink', 'badge-cyan', 'badge-yellow'];
        $badgeClass = $channel ? $classes[abs(crc32($channel)) % count($classes)] : 'badge-default';

        return '<span class="badge ' . $badgeClass . '">' . e($channel ?: '-') . '</span>';
    }

    private function badgeKetersediaanUnitPasuruan($r): string
    {
        return !empty($r->tanggal_dpt_unit_pasuruan)
            ? '<span class="badge-status status-sudah">Sudah Dapat Unit</span>'
            : '<span class="badge-status status-belum">Belum Dapat Unit</span>';
    }

    private function badgeKategoriEkspedisiPasuruan($kategori): string
    {
        $kategori = $kategori ?? '-';

        if (empty($kategori) || $kategori === '-') return '<span class="badge gray">-</span>';
        if (strtolower($kategori) === 'kontrak') return '<span class="badge yellow">Kontrak</span>';
        if (strtolower($kategori) === 'oncall') return '<span class="badge blue">Oncall</span>';

        return '<span class="badge orange">' . e($kategori) . '</span>';
    }

    private function estimasiAdminPasuruan($r): array
    {
        $estimasi = null;
        if (!empty($r->rencana_kirim_pasuruan) && !empty($r->transport_lead_time_pasuruan)) {
            $estimasi = \Carbon\Carbon::parse($r->rencana_kirim_pasuruan)
                ->addDays((int) $r->transport_lead_time_pasuruan);
        }

        $status = '-';
        if ($estimasi && !empty($r->tanggal_tiba_pasuruan)) {
            $status = \Carbon\Carbon::parse($r->tanggal_tiba_pasuruan)->lte($estimasi) ? 'On Time' : 'Delay';
        } elseif ($estimasi) {
            $status = now()->startOfDay()->gt($estimasi->copy()->startOfDay()) ? 'Delay' : 'Belum Tiba';
        }

        $map = ['On Time' => 'green', 'Delay' => 'red', 'Belum Tiba' => 'orange'];

        return [
            'label' => $estimasi ? $estimasi->format('d-m-Y') : '-',
            'badge' => isset($map[$status])
                ? '<span class="badge ' . $map[$status] . '">' . $status . '</span>'
                : '<span class="badge gray">-</span>',
        ];
    }

    private function computeLamaPencarianDanSla($r): array
    {
        $lama = '-';
        $sla  = null;

        if (!empty($r->rencana_kirim_pasuruan) && !empty($r->tanggal_dpt_unit_pasuruan)) {
            $rencana = strtotime(date('Y-m-d', strtotime($r->rencana_kirim_pasuruan)));
            $dapat   = strtotime(date('Y-m-d', strtotime($r->tanggal_dpt_unit_pasuruan)));
            $selisih = floor(($dapat - $rencana) / 86400);

            $lama = $selisih <= 0 ? 'H+0' : 'H+' . $selisih;
            $sla  = $selisih <= 0 ? 'On Time' : 'Delay';
        }

        $slaBadge = $sla === 'On Time'
            ? '<span class="badge green">On Time</span>'
            : ($sla === 'Delay' ? '<span class="badge red">Delay</span>' : '<span class="badge gray">-</span>');

        return ['lama' => $lama, 'sla_badge' => $slaBadge];
    }

    private function badgeAlertPasuruan($r): string
    {
        if (!empty($r->tanggal_tiba_pasuruan)) {
            return '<span class="badge badge-success">✓ Tiba</span>';
        }

        if (empty($r->estimasi_tiba_pasuruan)) {
            return '<span class="badge badge-secondary">-</span>';
        }

        $estimasi = strtotime(date('Y-m-d', strtotime($r->estimasi_tiba_pasuruan)));
        $today    = strtotime(date('Y-m-d'));
        $sisa     = floor(($estimasi - $today) / 86400);

        if ($sisa < 0) return '<span class="badge badge-danger">OVERDUE</span>';
        if ($sisa == 0) return '<span class="badge badge-danger">H-0</span>';
        if ($sisa == 1) return '<span class="badge badge-danger">H-1</span>';
        if ($sisa == 2 || $sisa == 3) return '<span class="badge badge-warning">H-' . $sisa . '</span>';
        if ($sisa <= 7) return '<span class="badge badge-info">H-' . $sisa . '</span>';

        return '<span class="badge badge-success">ON TRACK</span>';
    }

    private function badgeSelisihQtyPasuruan($r): string
    {
        $totalDo    = is_numeric($r->total_do_pasuruan) ? (float) $r->total_do_pasuruan : 0;
        $actualRaw  = $r->actual_delivery_quantity_pasuruan;
        $belumDiisi = ($actualRaw === null || $actualRaw === '' || (float) $actualRaw == 0);

        if ($belumDiisi) {
            return '<span class="badge badge-secondary">-</span>';
        }

        $actual  = (float) $actualRaw;
        $selisih = $totalDo - $actual;

        if ($selisih == 0) return '<span class="badge badge-success">Sesuai (0)</span>';
        if ($selisih > 0) return '<span class="badge badge-danger">Berkurang ' . number_format($selisih, 0, ',', '.') . '</span>';

        return '<span class="badge badge-warning">Lebih ' . number_format(abs($selisih), 0, ',', '.') . '</span>';
    }

    private function badgeOverstayPasuruan($r): string
    {
        $jam = $this->jamTibaKeBongkarPasuruan($r->tanggal_tiba_pasuruan, $r->tanggal_bongkar_pasuruan);
        if ($jam === null) return '<span class="badge gray">-</span>';

        $overstay = $jam <= 24 ? 0 : (int) ceil(($jam - 24) / 24);
        $text     = $overstay == 0 ? '0 Hari' : 'H+' . $overstay . ' Hari';

        return '<span class="badge ' . ($overstay == 0 ? 'green' : 'red') . '">' . $text . '</span>';
    }

    private function badgeSlaBongkarPasuruan($r): string
    {
        $jam = $this->jamTibaKeBongkarPasuruan($r->tanggal_tiba_pasuruan, $r->tanggal_bongkar_pasuruan);
        if ($jam === null) return '<span class="badge gray">-</span>';

        return $jam <= 24
            ? '<span class="badge green">On Time</span>'
            : '<span class="badge red">Delay</span>';
    }

    private function badgeStatusBongkarPasuruan($r): string
    {
        if (!empty($r->tanggal_bongkar_pasuruan)) {
            return '<span class="badge status-bongkar green">Telah Bongkar</span>';
        }

        if (!empty($r->tanggal_tiba_pasuruan)) {
            // sudah tiba tapi belum bongkar: masih wajar sampai 24 jam
            $jam   = max(0, (time() - strtotime($r->tanggal_tiba_pasuruan)) / 3600);
            $hari  = $jam <= 24 ? 0 : (int) ceil(($jam - 24) / 24);
            $class = $hari == 0 ? 'orange' : 'red';

            return '<span class="badge status-bongkar ' . $class . '">H+' . $hari . '</span>';
        }

        return '<span class="badge status-bongkar gray">-</span>';
    }

    private function badgeSlaGeneric($value): string
    {
        $value = trim((string) $value);

        if ($value === '') return '<span class="badge gray">-</span>';
        if (strtolower($value) === 'on time') return '<span class="badge green">' . e($value) . '</span>';
        if (strtolower($value) === 'delay') return '<span class="badge red">' . e($value) . '</span>';

        return '<span class="badge gray">' . e($value) . '</span>';
    }

    private function badgeStatusAkhirPasuruan($r): string
    {
        $slaTiba    = strtoupper(trim($r->sla_tiba_pasuruan ?? ''));
        $slaBongkar = strtoupper(trim($r->sla_bongkar_pasuruan ?? ''));

        if (empty($r->tanggal_tiba_pasuruan)) {
            return '<span class="status-badge status-transit">🚚 Dalam Perjalanan</span>';
        }

        if (!empty($r->tanggal_tiba_pasuruan) && empty($r->tanggal_bongkar_pasuruan)) {
            return '<span class="status-badge status-unloading">📦 Sudah Tiba<br>Dalam Pembongkaran</span>';
        }

        if ($slaTiba === 'ON TIME' && $slaBongkar === 'ON TIME') {
            return '<span class="status-badge status-ontime">✅ Pengiriman On Time</span>';
        }

        return '<span class="status-badge status-delay">🚨 Pengiriman Delay</span>';
    }

    private function badgeStatusAlertPasuruan($r): string
    {
        $slaTiba    = strtoupper(trim($r->sla_tiba_pasuruan ?? ''));
        $slaBongkar = strtoupper(trim($r->sla_bongkar_pasuruan ?? ''));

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

    // =====================================================
    // INPUT CLEANING
    // =====================================================
    private function cleanDesimalPasuruan($value): ?float
    {
        if ($value === null || $value === '' || $value === '-') return null;

        $value = str_replace(['%', ' ', "\xc2\xa0"], '', (string) $value);

        // "1.234,56" (format ID) -> "1234.56"
        if (str_contains($value, ',')) {
            $value = str_replace('.', '', $value);
            $value = str_replace(',', '.', $value);
        }

        $value = preg_replace('/[^0-9.]/', '', $value);

        return is_numeric($value) ? round((float) $value, 2) : null;
    }

    private function applyKubikTonasePasuruan(array &$data, $logistik = null): void
    {
        foreach (['kubikasi_pasuruan', 'tonase_pasuruan', 'total_kubik_pasuruan', 'total_tonase_pasuruan'] as $f) {
            if (array_key_exists($f, $data)) {
                $data[$f] = $this->cleanDesimalPasuruan($data[$f]);
            }
        }
    }

    private function parseRupiah($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $clean = preg_replace('/[^0-9]/', '', (string) $value);

        return $clean === '' ? null : (float) $clean;
    }

    private function cariBiayaKirimOtomatisPasuruan($route, $mobil, $ekspedisi = null)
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

        $routeKey     = $normalize($route);
        $mobilKey     = $normalize($mobil);
        $ekspedisiKey = $ekspedisi ? $normalize($ekspedisi) : '';

        $candidates = DB::table('tarif_pengiriman')
            ->whereNotNull('route')
            ->whereNotNull('mobil')
            ->get()
            ->filter(fn($t) => $normalize($t->route) === $routeKey);

        if ($candidates->isEmpty()) {
            return null;
        }

        if ($ekspedisiKey !== '') {
            $strict = $candidates->first(function ($t) use ($normalize, $ekspedisiKey, $mobilKey) {
                return $normalize($t->ekpedisi) === $ekspedisiKey
                    && str_starts_with($normalize($t->mobil), $mobilKey);
            });

            if ($strict) {
                return $strict->biaya_kirim;
            }
        }

        $fallback = $candidates->first(fn($t) => str_starts_with($normalize($t->mobil), $mobilKey));

        return $fallback->biaya_kirim ?? null;
    }

    // =====================================================
    // CRUD
    // =====================================================
    public function index()
    {
        $logistik = LogistikPengirimanPasuruan::orderBy('id', 'desc')->get();

        return view('pasuruan.index', compact('logistik'));
    }

    public function admin(Request $request)
    {
        $reasonTiba = DB::table('akurasi3')
            ->whereNotNull('akurasi_waktu_tiba')
            ->where('akurasi_waktu_tiba', '<>', '')
            ->distinct()
            ->orderBy('akurasi_waktu_tiba')
            ->pluck('akurasi_waktu_tiba');

        $reasonBongkar = DB::table('akurasi3')
            ->whereNotNull('akurasi_waktu_bongkar')
            ->where('akurasi_waktu_bongkar', '<>', '')
            ->distinct()
            ->orderBy('akurasi_waktu_bongkar')
            ->pluck('akurasi_waktu_bongkar');

        $reasonSelisihQty = DB::table('akurasi3')
            ->whereNotNull('remarks_qty')
            ->where('remarks_qty', '<>', '')
            ->distinct()
            ->orderBy('remarks_qty')
            ->pluck('remarks_qty');

        $planners = LogistikPengirimanPasuruan::whereNotNull('planner_pasuruan')
            ->distinct()
            ->orderBy('planner_pasuruan')
            ->pluck('planner_pasuruan');

        $areas = LogistikPengirimanPasuruan::whereNotNull('area_pasuruan')
            ->distinct()
            ->orderBy('area_pasuruan')
            ->pluck('area_pasuruan');

        $tujuans = LogistikPengirimanPasuruan::whereNotNull('tujuan_pasuruan')
            ->distinct()
            ->orderBy('tujuan_pasuruan')
            ->pluck('tujuan_pasuruan');

        $tarifPengiriman = DB::table('tarif_pengiriman')
            ->select('route', 'mobil', 'ekpedisi', 'biaya_kirim')
            ->whereNotNull('route')
            ->whereNotNull('mobil')
            ->get();

        $routeOptions     = $tarifPengiriman->pluck('route')->filter()->unique()->sort()->values();
        $mobilOptions     = $tarifPengiriman->pluck('mobil')->filter()->unique()->sort()->values();
        $ekspedisiOptions = $tarifPengiriman->pluck('ekpedisi')->filter()->unique()->sort()->values();

        return view('pasuruan.data_admin', compact(
            'reasonTiba',
            'reasonBongkar',
            'reasonSelisihQty',
            'planners',
            'areas',
            'tujuans',
            'tarifPengiriman',
            'routeOptions',
            'mobilOptions',
            'ekspedisiOptions'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate(array_merge([
            'planner_pasuruan'               => 'nullable|string|max:100',
            'no_shipment_pasuruan'           => 'nullable|string|max:50',
            'kubikasi_pasuruan'              => 'nullable|string',
            'tonase_pasuruan'                => 'nullable|string',
            'total_kubik_pasuruan'           => 'nullable|string',
            'total_tonase_pasuruan'          => 'nullable|string',
            'dist_channel_pasuruan'          => 'nullable|string|max:100',
            'transport_lead_time_pasuruan'   => 'nullable|numeric',
            'tujuan_pasuruan'                => 'nullable|string|max:150',
            'area_pasuruan'   => 'nullable|string|max:100',
            'kota_pasuruan'   => 'nullable|string|max:150',   // BARU
            'route_pasuruan'                 => 'nullable|string|max:150',
            'mobil_pasuruan'                 => 'nullable|string|max:100',
            'nilai_muatan_pasuruan'          => 'nullable|string',
            'biaya_kirim_pasuruan'           => 'nullable|string',
            'kategori_ekspedisi_pasuruan'    => 'nullable|string|max:100',
            'ekspedisi_pasuruan'             => 'nullable|string|max:100',
            'tanggal_terima_po_pasuruan'     => 'nullable|date',
            'rencana_kirim_pasuruan'         => 'nullable|date',
            'tanggal_dpt_unit_pasuruan'      => 'nullable|date',
            'biaya_kuli_pasuruan'            => 'nullable|string',
            'keterangan_pasuruan'            => 'nullable|string',
            'create_tgl_pasuruan'            => 'nullable|date',
            'tanggal_shipment_pasuruan' => 'nullable|date',
            'periode_shipment_pasuruan' => 'nullable|string|max:7',
        ], array_fill_keys($this->gudangColsAll(), 'nullable|date')));

        $validated['nilai_muatan_pasuruan'] = $this->parseRupiah($validated['nilai_muatan_pasuruan'] ?? null);
        $validated['biaya_kuli_pasuruan']   = $this->parseRupiah($validated['biaya_kuli_pasuruan'] ?? null);
        // periode: terima "YYYY-MM" (input month) atau "MM-YYYY", simpan "MM-YYYY"
        $p = trim((string) ($validated['periode_shipment_pasuruan'] ?? ''));
        if (preg_match('/^(\d{4})-(\d{2})$/', $p, $m)) {
            $p = $m[2] . '-' . $m[1];
        }
        // kosong: isi otomatis dari tanggal shipment
        if ($p === '' && !empty($validated['tanggal_shipment_pasuruan'])) {
            $p = date('m-Y', strtotime($validated['tanggal_shipment_pasuruan']));
        }
        $validated['periode_shipment_pasuruan'] = $p !== '' ? $p : null;
        $this->applyKubikTonasePasuruan($validated);

        // BIAYA KIRIM OTOMATIS (Route + Mobil + Ekspedisi), fallback ke input manual
        $autoBiayaKirim = $this->cariBiayaKirimOtomatisPasuruan(
            $validated['route_pasuruan'] ?? null,
            $validated['mobil_pasuruan'] ?? null,
            $validated['ekspedisi_pasuruan'] ?? null
        );

        $validated['biaya_kirim_pasuruan'] = $autoBiayaKirim !== null
            ? $this->parseRupiah($autoBiayaKirim)
            : $this->parseRupiah($validated['biaya_kirim_pasuruan'] ?? null);

        $validated['total_biaya_kuli_pasuruan'] =
            ((float) ($validated['actual_delivery_quantity_pasuruan'] ?? 0))
            * ((float) $validated['biaya_kuli_pasuruan']);
        unset($validated['keterangan_pasuruan']);

        $logistik = LogistikPengirimanPasuruan::create($validated);

        $this->refreshShipmentCalc($logistik->no_shipment_pasuruan);
        $this->invalidatePlannerAreaCachePasuruan();

        return redirect()
            ->route('pasuruan.admin')
            ->with('success', 'Data berhasil ditambahkan.');
    }

    public function edit($id)
    {
        $logistik = LogistikPengirimanPasuruan::findOrFail($id);

        return view('pasuruan.edit', compact('logistik'));
    }

    // =====================================================
    // UPDATE (form biasa / ajax) - anti deadlock
    // =====================================================
    public function update(Request $request, $id)
    {
        try {
            return DB::transaction(function () use ($request, $id) {
                [$logistik, $cr] = $this->saveRowCore($request, $id, true);
                $this->invalidatePlannerAreaCachePasuruan();

                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json(['message' => 'Data berhasil diupdate.', 'cr' => $cr]);
                }
                return redirect()->route('pasuruan.admin')->with('success', 'Data berhasil diupdate.');
            }, 5);
        } catch (\Throwable $e) {
            report($e);
            $errs = $this->pesanList($e);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => implode(' ', $errs), 'errors' => $errs], 422);
            }
            return back()->with('save_error', ['title' => 'Data gagal disimpan', 'errors' => $errs]);
        }
    }

    public function autosaveRow(Request $request, $id)
    {
        try {
            return DB::transaction(function () use ($request, $id) {
                [$logistik, $cr] = $this->saveRowCore($request, $id, false);
                return response()->json(['message' => 'Auto-save berhasil.', 'id' => $logistik->id, 'cr' => $cr]);
            }, 5);
        } catch (\Throwable $e) {
            report($e);
            $errs = $this->pesanList($e);
            return response()->json(['status' => 'error', 'message' => implode(' ', $errs), 'errors' => $errs], 422);
        }
    }

    // =====================================================
    // LOGIKA SIMPAN BERSAMA (update + autosave)
    // $withEstimasi = true -> sebar field shipment + hitung ulang estimasi tiba per shipment
    // return: [$logistik, $cr]
    // =====================================================
    private function saveRowCore(Request $request, $id, bool $withEstimasi): array
    {
        $logistik = LogistikPengirimanPasuruan::findOrFail($id);

        $oldShipmentNo = $logistik->no_shipment_pasuruan;

        // ---- kunci dulu semua baris shipment terkait ----
        $this->lockShipments([$oldShipmentNo, $request->input('no_shipment_pasuruan')]);

        // baca ulang setelah lock
        $logistik->refresh();

        $data = $request->only(array_merge($this->fillableFields, $this->gudangColsAll()));
        if ($err = $this->cekPasuruan($data, $logistik)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['input' => $err]);
        }

        // hasil jumlahan grup: tidak boleh ditulis balik dari grid
        unset(
            $data['nilai_muatan_pasuruan'],
            $data['total_kubik_pasuruan'],
            $data['total_tonase_pasuruan'],
            $data['total_do_pasuruan'],
            $data['biaya_kirim_pasuruan'],
            $data['kirim_kontribusi_pasuruan']
        );

        // ---- selisih / actual per GRUP (shipment + tujuan), bukan per DO ----
        $groupTujuan = (string) $logistik->tujuan_pasuruan;

        $groupTotalDo = (float) $logistik->total_do_pasuruan;
        if (!empty($oldShipmentNo)) {
            $groupTotalDo = (float) LogistikPengirimanPasuruan::where('no_shipment_pasuruan', $oldShipmentNo)
                ->whereRaw("COALESCE(tujuan_pasuruan,'') = ?", [$groupTujuan])
                ->sum(DB::raw("COALESCE(CAST(NULLIF(TRIM(total_do_pasuruan),'') AS DECIMAL(18,4)),0)"));
        }

        if (array_key_exists('selisih_quantity_pasuruan', $data)) {
            $selisihQty = $data['selisih_quantity_pasuruan'];
        } else {
            // field tidak dikirim (mis. autosave parsial): pakai total selisih grup yang sudah ada
            $selisihQty = null;
            if (!empty($oldShipmentNo)) {
                $existing = LogistikPengirimanPasuruan::where('no_shipment_pasuruan', $oldShipmentNo)
                    ->whereRaw("COALESCE(tujuan_pasuruan,'') = ?", [$groupTujuan])
                    ->whereNotNull('selisih_quantity_pasuruan')
                    ->whereRaw("TRIM(selisih_quantity_pasuruan) <> ''")
                    ->selectRaw("COUNT(*) as jml, SUM(CAST(selisih_quantity_pasuruan AS DECIMAL(18,4))) as total")
                    ->first();

                if ($existing && (int) $existing->jml > 0) {
                    $selisihQty = (float) $existing->total;
                }
            }
        }

        if ($selisihQty !== null && $selisihQty !== '' && $groupTotalDo > 0 && (float) $selisihQty > $groupTotalDo) {
            throw \Illuminate\Validation\ValidationException::withMessages(['input' => [
                "Selisih Qty ({$selisihQty}) lebih besar dari Total DO Qty ({$groupTotalDo})."
            ]]);
        }

        if ($selisihQty !== null && $selisihQty !== '') {
            $data['selisih_quantity_pasuruan']         = (float) $selisihQty;
            $data['actual_delivery_quantity_pasuruan'] = $groupTotalDo - (float) $selisihQty;
        } else {
            $data['selisih_quantity_pasuruan']         = null;
            $data['actual_delivery_quantity_pasuruan'] = null;
        }

        $actualQtyForKuli = $data['actual_delivery_quantity_pasuruan'];
        $biayaKuli        = $data['biaya_kuli_pasuruan'] ?? $logistik->biaya_kuli_pasuruan;

        $data['biaya_kuli_pasuruan']       = $this->parseRupiah($biayaKuli);
        $data['total_biaya_kuli_pasuruan'] = ((float) $actualQtyForKuli) * ((float) $data['biaya_kuli_pasuruan']);

        if (array_key_exists('nilai_muatan_pasuruan', $data)) {
            $data['nilai_muatan_pasuruan'] = $this->parseRupiah($data['nilai_muatan_pasuruan']);
        }

        $this->applyKubikTonasePasuruan($data, $logistik);

        // monitoring: tanggal keluar fallback ke nilai di DB kalau tidak dikirim
        $this->generateMonitoringPasuruan($data, $logistik);

        // ---- field level-shipment: disebarkan ke semua baris dengan no_shipment yang sama (khusus update) ----
        if ($withEstimasi) {
            $shipmentFields = array_merge([
                'planner_pasuruan',
                'tanggal_terima_po_pasuruan',
                'rencana_kirim_pasuruan',
                'transport_lead_time_pasuruan',
                'route_pasuruan',
                'pulau_pasuruan',
                'area_pasuruan',
                'via_kirim_pasuruan',
                'pic_monitoring_pasuruan',

                'ketersediaan_unit_pasuruan',
                'mobil_pasuruan',
                'perubahan_mobil_pasuruan',

                'kategori_pengiriman_pasuruan',
                'kategori_ekspedisi_pasuruan',
                'ekspedisi_pasuruan',

                'no_pol_pasuruan',
                'nama_driver_pasuruan',

                'tanggal_dpt_unit_pasuruan',

                'nama_kapal_pasuruan',
                'etd_pasuruan',
                'eta_pasuruan',
                'atd_pasuruan',
                'ata_pasuruan',
            ], $this->gudangColsAll());

            $shipmentData = array_intersect_key($data, array_flip($shipmentFields));

            if (!empty($shipmentData) && !empty($oldShipmentNo)) {
                LogistikPengirimanPasuruan::where('no_shipment_pasuruan', $oldShipmentNo)
                    ->update($shipmentData);
            }
        }

        // ---- field level-grup (shipment + tujuan) ----
        $groupFields = [
            'tanggal_tiba_pasuruan',
            'tanggal_bongkar_pasuruan',
            'lama_perjalanan_pasuruan',
            'sla_tiba_pasuruan',
            'overstay_days_pasuruan',
            'sla_bongkar_pasuruan',
            'monitoring_alert_pasuruan',
            'action_required_pasuruan',
            'reason_waktu_tiba_pasuruan',
            'reason_waktu_bongkar_pasuruan',
            'remarks_pasuruan',
            'act_urutan_bongkar_pasuruan',
            'reason_pengiriman_optimal_customer_pasuruan',
            'biaya_kuli_pasuruan',   // tarif kuli sama untuk semua DO dalam grup
        ];
        $groupData = array_intersect_key($data, array_flip($groupFields));

        if (!empty($groupData) && !empty($oldShipmentNo)) {
            LogistikPengirimanPasuruan::where('no_shipment_pasuruan', $oldShipmentNo)
                ->whereRaw("COALESCE(tujuan_pasuruan,'') = ?", [$groupTujuan])
                ->update($groupData);
        }

        // reason optimal = level SHIPMENT: isi di satu baris, semua tujuan ikut
        if (array_key_exists('reason_pengiriman_optimal_pasuruan', $data) && !empty($oldShipmentNo)) {
            $baru = trim((string) $data['reason_pengiriman_optimal_pasuruan']);
            $lama = trim((string) $logistik->reason_pengiriman_optimal_pasuruan);

            if ($baru !== $lama) {
                LogistikPengirimanPasuruan::where('no_shipment_pasuruan', $oldShipmentNo)
                    ->update(['reason_pengiriman_optimal_pasuruan' => $baru !== '' ? $baru : null]);
            }
        }

        $logistik->update($data);
        $logistik->refresh();

        // selisih/actual/total kuli hanya hidup di 1 baris per tujuan, DO lain dikosongkan
        if (!empty($oldShipmentNo)) {
            LogistikPengirimanPasuruan::where('no_shipment_pasuruan', $oldShipmentNo)
                ->whereRaw("COALESCE(tujuan_pasuruan,'') = ?", [$groupTujuan])
                ->where('id', '!=', $logistik->id)
                ->update([
                    'selisih_quantity_pasuruan'         => null,
                    'actual_delivery_quantity_pasuruan' => null,
                    'total_biaya_kuli_pasuruan'         => 0,
                ]);
        }

        // CR + hasil kubik/tonase/optimal per shipment
        $cr = $this->refreshShipmentCalc($logistik->no_shipment_pasuruan);

        if ($oldShipmentNo && $oldShipmentNo !== $logistik->no_shipment_pasuruan) {
            $this->refreshShipmentCalc($oldShipmentNo);
        }

        // ---- estimasi tiba per shipment (khusus update) ----
        if ($withEstimasi) {
            $shipment = LogistikPengirimanPasuruan::where(
                'no_shipment_pasuruan',
                $logistik->no_shipment_pasuruan
            )->get();

            // tanggal keluar terbaru dari SEMUA baris & SEMUA gudang
            $keluar = null;
            foreach ($shipment as $s) {
                $cand = $this->tanggalKeluarTerakhirPasuruan(
                    ...array_map(fn($c) => $s->{$c}, $this->gudangCols('keluar'))
                );
                if ($cand && ($keluar === null || strtotime($cand) > strtotime($keluar))) {
                    $keluar = $cand;
                }
            }

            $leadtime = (int) $shipment->pluck('transport_lead_time_pasuruan')->filter()->first();

            $baseEstimasi = $keluar
                ? date('Y-m-d', strtotime($keluar . " +{$leadtime} days"))
                : null;

            $lastBongkar = $shipment
                ->whereNotNull('tanggal_bongkar_pasuruan')
                ->max('tanggal_bongkar_pasuruan');

            $nextEstimasi = $lastBongkar
                ? date('Y-m-d', strtotime($lastBongkar . ' +1 day'))
                : $baseEstimasi;

            LogistikPengirimanPasuruan::where('no_shipment_pasuruan', $logistik->no_shipment_pasuruan)
                ->whereNull('tanggal_bongkar_pasuruan')
                ->update(['estimasi_tiba_pasuruan' => $nextEstimasi]);
        }

        return [$logistik, $cr];
    }

    public function destroy($id)
    {
        $logistik = LogistikPengirimanPasuruan::findOrFail($id);

        $noShipment = $logistik->no_shipment_pasuruan;

        $logistik->delete();

        $this->refreshShipmentCalc($noShipment);
        $this->invalidatePlannerAreaCachePasuruan();

        return redirect()->route('pasuruan.admin')
            ->with('success', 'Data berhasil dihapus.');
    }

    public function listNoShipmentPasuruan()
    {
        $list = LogistikPengirimanPasuruan::select('no_shipment_pasuruan', 'tujuan_pasuruan')
            ->whereNotNull('no_shipment_pasuruan')
            ->where('no_shipment_pasuruan', '!=', '')
            ->distinct()
            ->orderBy('no_shipment_pasuruan')
            ->get();

        return response()->json($list);
    }

    // =====================================================
    // DATA ADMIN (EDITABLE GRID, SERVER-SIDE)
    // =====================================================
    public function dataAjaxPasuruan(Request $request)
    {
        $draw        = (int) $request->input('draw', 1);
        $start       = (int) $request->input('start', 0);
        $length      = (int) $request->input('length', 25);
        $searchValue = trim((string) $request->input('search.value', ''));

        $baseQuery = $this->sembunyikanAwalPasuruan(LogistikPengirimanPasuruan::query());

        $totalRecords = $this->countGroupsPasuruan(clone $baseQuery);

        if ($request->filled('planner_filter')) {
            $baseQuery->where('planner_pasuruan', $request->input('planner_filter'));
        }
        if ($request->filled('area_filter')) {
            $baseQuery->where('area_pasuruan', $request->input('area_filter'));
        }
        // kompatibel dengan view lama yang masih kirim create_tgl_filter
        if ($request->filled('create_tgl_filter') && !$request->filled('date')) {
            $request->merge(['date' => $request->input('create_tgl_filter')]);
        }
        // month  -> periode_shipment_pasuruan ("MM-YYYY")
        // year   -> periode_shipment_pasuruan
        // date / date_from / date_to -> tanggal_shipment_pasuruan
        $this->applyPeriodeShipmentPasuruan($baseQuery, $request);
$lastUpdate = (clone $baseQuery)
    ->whereRaw("TRIM(COALESCE(planner_pasuruan,'')) <> ''")
    ->selectRaw('TRIM(planner_pasuruan) AS planner, MAX(updated_at) AS last_update')
    ->groupByRaw('TRIM(planner_pasuruan)')
    ->orderByDesc('last_update')
    ->toBase()
    ->get()
    ->map(function ($r) {
        $t = $r->last_update ? \Carbon\Carbon::parse($r->last_update) : null;
        return [
            'planner' => $r->planner,
            'waktu'   => $t ? $t->format('d-m-Y H:i') : '-',
            'lalu'    => $t ? $t->locale('id')->diffForHumans() : 'Belum pernah',
            'lama'    => !$t || $t->lt(now()->subDay()),
        ];
    });
        if ($searchValue !== '') {
            $baseQuery->where(function ($q) use ($searchValue) {
                $cols = [
                    'planner_pasuruan',
                    'no_shipment_pasuruan',
                    'tujuan_pasuruan',
                    'route_pasuruan',
                    'pulau_pasuruan',
                    'area_pasuruan',
                    'via_kirim_pasuruan',
                    'dist_channel_pasuruan',
                    'kategori_ekspedisi_pasuruan',
                    'ekspedisi_pasuruan',
                    'nama_driver_pasuruan',
                    'reason_pengiriman_optimal_pasuruan',
                    'no_pol_pasuruan',
                    'mobil_pasuruan',
                ];
                foreach ($cols as $col) {
                    $q->orWhere($col, 'like', "%{$searchValue}%");
                }
            });
        }

        $recordsFiltered = $this->countGroupsPasuruan($baseQuery);
        $orderDir = strtolower($request->input('order.0.dir', 'asc')) === 'desc' ? 'desc' : 'asc';

   $rows = LogistikPengirimanPasuruan::query()
    ->whereIn('id', $this->groupIdsQueryPasuruan($baseQuery))
    ->orderByRaw($this->sqlSelesaiKeluarPasuruan() . ' ASC')   // ⬅️ BARU: yang sudah selesai ke belakang
    // baris tanpa no_shipment taruh paling bawah
    ->orderByRaw("(no_shipment_pasuruan IS NULL OR TRIM(no_shipment_pasuruan) = '') ASC")
    ->orderByRaw("CAST(no_shipment_pasuruan AS UNSIGNED) {$orderDir}")
    ->orderBy('no_shipment_pasuruan', $orderDir)
    ->orderBy('tujuan_pasuruan')
    ->orderBy('id')
    ->skip($start)
    ->take($length)
    ->get();

        $groupAgg = $this->adminGroupAggPasuruan($rows);

        $routeOptions     = DB::table('tarif_pengiriman')->whereNotNull('route')->distinct()->orderBy('route')->pluck('route');
        $mobilOptions     = DB::table('tarif_pengiriman')->whereNotNull('mobil')->distinct()->orderBy('mobil')->pluck('mobil');
        $ekspedisiOptions = DB::table('tarif_pengiriman')->whereNotNull('ekpedisi')->distinct()->orderBy('ekpedisi')->pluck('ekpedisi');

        $reasonOptimal = DB::table('akurasi3')
            ->whereNotNull('reason_optimal')
            ->where('reason_optimal', '<>', '')
            ->distinct()
            ->orderBy('reason_optimal')
            ->pluck('reason_optimal');

        $reasonTiba       = DB::table('akurasi3')->whereNotNull('akurasi_waktu_tiba')->where('akurasi_waktu_tiba', '<>', '')->distinct()->pluck('akurasi_waktu_tiba');
        $reasonBongkar    = DB::table('akurasi3')->whereNotNull('akurasi_waktu_bongkar')->where('akurasi_waktu_bongkar', '<>', '')->distinct()->pluck('akurasi_waktu_bongkar');
        $reasonSelisihQty = DB::table('akurasi3')->whereNotNull('remarks_qty')->where('remarks_qty', '<>', '')->distinct()->pluck('remarks_qty');

        $lists = compact('routeOptions', 'mobilOptions', 'ekspedisiOptions', 'reasonTiba', 'reasonBongkar', 'reasonSelisihQty', 'reasonOptimal');

        $data = [];
        foreach ($rows as $r) {
            $r->jml_do = 1;
            $g = $groupAgg[$r->no_shipment_pasuruan . '|' . ($r->tujuan_pasuruan ?? '')] ?? null;

            if ($g && trim((string) $r->no_shipment_pasuruan) !== '') {
                $r->jml_do                    = (int) $g->jml_do;
                $r->nilai_muatan_pasuruan     = $g->sum_nilai;
                $r->total_kubik_pasuruan      = $g->sum_kubik;
                $r->total_tonase_pasuruan     = $g->sum_tonase;
                $r->kirim_kontribusi_pasuruan = $g->sum_kontribusi;
                $r->biaya_kirim_pasuruan      = $g->sum_biaya;

                $q = (float) $g->sum_qty;
                $r->total_do_pasuruan = floor($q) == $q ? (int) $q : $q;

                $this->applyGroupQtyKuliPasuruan($r, $g);

                $r->cr_pasuruan = (float) $g->sum_nilai > 0
                    ? ((float) $g->sum_biaya / (float) $g->sum_nilai) * 100
                    : 0;
            }

            $data[] = $this->renderRowColumnsPasuruan($r, $lists);
        }

        return response()->json([
            'draw'            => $draw,
            'recordsTotal'    => $totalRecords,
            'recordsFiltered' => $recordsFiltered,
            'lastUpdate'      => $lastUpdate,
            'data'            => $data,
        ]);
    }
    private function pesanList(\Throwable $e): array
    {
        if ($e instanceof \Illuminate\Validation\ValidationException) {
            return $e->errors()['input'] ?? array_merge(...array_values($e->errors()));
        }
        if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
            return ['Data tidak ditemukan, mungkin sudah dihapus user lain. Refresh halaman.'];
        }
        $msg = $e->getMessage();
        if (preg_match("/Incorrect (?:datetime|date|time|integer|decimal) value: '([^']*)' for column '([^']+)'/", $msg, $m)) {
            return ['Kolom ' . ucwords(str_replace('_', ' ', $m[2])) . " berisi nilai salah: '{$m[1]}'. Untuk tanggal, tahun harus 4 digit."];
        }
        if (preg_match("/Data too long for column '([^']+)'/", $msg, $m)) {
            return ['Isian ' . ucwords(str_replace('_', ' ', $m[1])) . ' terlalu panjang.'];
        }
        if (stripos($msg, 'Deadlock') !== false || stripos($msg, 'Lock wait timeout') !== false) {
            return ['Data sedang dipakai user lain. Coba simpan lagi.'];
        }
        return ['Terjadi kesalahan server. Hubungi admin. (' . mb_substr($msg, 0, 120) . ')'];
    }

    private function cekPasuruan(array $d, $l): array
    {
        $err = [];

        $tgl = function ($k, $label) use ($d, &$err) {
            $v = trim((string) ($d[$k] ?? ''));
            if ($v === '') return null;
            if (
                !preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m)
                || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                || $m[1] < 2020 || $m[1] > 2100
            ) {
                $err[] = "{$label}: tanggal tidak valid ({$v}). Tahun harus 4 digit, contoh 2026.";
                return null;
            }
            return strtotime($v);   // datetime-local ikut terbaca (jam ikut dihitung)
        };

        $tiba    = $tgl('tanggal_tiba_pasuruan', 'Tanggal Tiba');
        $bongkar = $tgl('tanggal_bongkar_pasuruan', 'Tanggal Bongkar');

        foreach (
            [
                'act_pgi_date_pasuruan'     => 'Act PGI Date',
                'tanggal_terima_po_pasuruan' => 'Tanggal Terima',
                'rencana_kirim_pasuruan'    => 'Rencana Kirim',
                'tanggal_dpt_unit_pasuruan' => 'Tanggal Dapat Unit',
            ] as $k => $label
        ) {
            $tgl($k, $label);
        }
        foreach ($this->gudangColsAll() as $c) {
            $tgl($c, ucwords(str_replace('_', ' ', $c)));
        }

        $etd = $tgl('etd_pasuruan', 'ETD');
        $eta = $tgl('eta_pasuruan', 'ETA');
        $atd = $tgl('atd_pasuruan', 'ATD');
        $ata = $tgl('ata_pasuruan', 'ATA');

        if ($bongkar && !$tiba)                    $err[] = 'Tanggal Bongkar diisi tapi Tanggal Tiba masih kosong.';
        if ($tiba && $bongkar && $bongkar < $tiba) $err[] = 'Waktu Bongkar lebih awal dari waktu Tiba.';
        if ($etd && $eta && $eta < $etd)           $err[] = 'ETA lebih awal dari ETD.';
        if ($atd && $ata && $ata < $atd)           $err[] = 'ATA lebih awal dari ATD.';

        $keluar = $this->tanggalKeluarTerakhirPasuruan(
            ...array_map(fn($c) => $d[$c] ?? ($l->{$c} ?? null), $this->gudangCols('keluar'))
        );
        if ($tiba && $keluar && $tiba < strtotime(date('Y-m-d', strtotime($keluar)))) {
            $err[] = 'Tanggal Tiba (' . date('d-m-Y', $tiba) . ') lebih awal dari tanggal keluar gudang (' . date('d-m-Y', strtotime($keluar)) . ').';
        }

        foreach (['selisih_quantity_pasuruan' => 'Selisih Qty', 'act_urutan_bongkar_pasuruan' => 'Urutan Bongkar'] as $k => $label) {
            $v = $d[$k] ?? null;
            if ($v !== null && $v !== '' && !is_numeric($v)) $err[] = "{$label} harus angka (diisi: {$v}).";
        }

        return $err;
    }
    private function renderRowColumnsPasuruan($r, array $lists)
    {

        $id       = $r->id;
        $formAttr = 'form="form-update-' . $id . '"';

        $dateInput = function ($name, $value, $readonly = false) use ($formAttr) {
            $val = $value ? date('Y-m-d', strtotime($value)) : '';
            $ro  = $readonly ? 'readonly style="background:#f1f5f9;"' : '';
            return '<input type="date" ' . $formAttr . ' name="' . $name . '" value="' . e($val) . '" ' . $ro . '>';
        };

        $datetimeInput = function ($name, $value) use ($formAttr) {
            $val = $value ? date('Y-m-d\TH:i', strtotime($value)) : '';
            return '<input type="datetime-local" ' . $formAttr . ' name="' . $name . '" value="' . e($val) . '">';
        };

        $textInput = function ($name, $value, $extraClass = '', $readonly = false) use ($formAttr) {
            $ro = $readonly ? 'readonly style="background:#f1f5f9;"' : '';
            return '<input type="text" ' . $formAttr . ' name="' . $name . '" class="' . $extraClass . '" value="' . e($value) . '" ' . $ro . '>';
        };

        $buildSelect = function ($name, $selected, $options, $extraClass = '') use ($formAttr) {
            $selectedStr = trim((string) $selected);
            $found = false;

            $html  = '<select ' . $formAttr . ' name="' . $name . '" class="' . $extraClass . '">';
            $html .= '<option value="">-- Pilih --</option>';

            foreach ($options as $opt) {
                // cocokkan tanpa peduli spasi di ujung dan huruf besar/kecil
                $isSel = $selectedStr !== ''
                    && mb_strtolower(trim((string) $opt)) === mb_strtolower($selectedStr);

                if ($isSel) $found = true;

                $html .= '<option value="' . e($opt) . '" ' . ($isSel ? 'selected' : '') . '>' . e($opt) . '</option>';
            }

            // nilai di DB belum ada di master: tetap tampil & terpilih supaya tidak terhapus saat disimpan
            if ($selectedStr !== '' && !$found) {
                $html .= '<option value="' . e($selectedStr) . '" selected>' . e($selectedStr) . '</option>';
            }

            return $html . '</select>';
        };

        $formattedRupiah = function ($angka) {
            if (!$angka) return '';
            $angkaMurni = preg_replace('/[^0-9]/', '', explode('.', (string) $angka)[0]);
            return $angkaMurni ? 'Rp ' . number_format((float) $angkaMurni, 0, ',', '.') : '';
        };

        $formattedDesimalPasuruan = function ($angka) {
            if ($angka === null || $angka === '') return '';
            return number_format((float) $angka, 2, ',', '.');
        };

        // input tanggal semua gudang: urutan kolom = planning, tiba, keluar per gudang
        $gudangInputs = [];
        foreach (ManagerController::GUDANG_PASURUAN as $g) {
            foreach (['planning', 'tiba', 'keluar'] as $f) {
                $gudangInputs[] = $dateInput($g[$f], $r->{$g[$f]});
            }
        }

        // hasil per shipment: baca langsung dari kolom database
        $hasilKubikRow  = $r->hasil_kubik_pasuruan  !== null ? (float) $r->hasil_kubik_pasuruan  : null;
        $hasilTonaseRow = $r->hasil_tonase_pasuruan !== null ? (float) $r->hasil_tonase_pasuruan : null;

        $statusMobilHtml = !empty($r->tanggal_dpt_unit_pasuruan)
            ? '<span class="badge-status bg-success text-white">SUDAH DAPAT</span>'
            : '<span class="badge-status bg-danger text-white">BELUM DAPAT</span>';

        $slaMobilHtml = '<span class="badge-status bg-secondary text-white">-</span>';
        if ($r->rencana_kirim_pasuruan && $r->tanggal_dpt_unit_pasuruan) {
            $area    = strtoupper(trim($r->area_pasuruan ?? ''));
            $rencana = strtotime(date('Y-m-d', strtotime($r->rencana_kirim_pasuruan)));
            $dpt     = strtotime(date('Y-m-d', strtotime($r->tanggal_dpt_unit_pasuruan)));
            $selisih = floor(($dpt - $rencana) / 86400);
            $batas   = ($area == 'JABODEBEK' || $area == 'JABODETABEK') ? 0 : ($area == 'JAWA_BARAT' ? 1 : 2);
            $text    = $selisih > $batas ? 'H+' . ($selisih - $batas) : 'Sesuai SLA';
            $slaMobilHtml = '<span class="badge-status ' . (str_contains($text, 'H+') ? 'bg-danger text-white' : 'bg-success text-white') . '">' . $text . '</span>';
        }

        $statusBongkarHtml = $this->badgeStatusBongkarPasuruan($r);

        $estimasiAdmin = null;
        if (!empty($r->rencana_kirim_pasuruan) && !empty($r->transport_lead_time_pasuruan)) {
            $estimasiAdmin = \Carbon\Carbon::parse($r->rencana_kirim_pasuruan)->addDays((int) $r->transport_lead_time_pasuruan);
        }

        $statusEstimasiAdmin = '-';
        if ($estimasiAdmin && !empty($r->tanggal_tiba_pasuruan)) {
            $statusEstimasiAdmin = \Carbon\Carbon::parse($r->tanggal_tiba_pasuruan)->lte($estimasiAdmin) ? 'On Time' : 'Delay';
        } elseif ($estimasiAdmin) {
            $statusEstimasiAdmin = now()->startOfDay()->gt($estimasiAdmin->copy()->startOfDay()) ? 'Delay' : 'Belum Tiba';
        }

        $badgeMap = ['On Time' => 'green', 'Delay' => 'red', 'Belum Tiba' => 'orange'];
        $estimasiAdminBadge = isset($badgeMap[$statusEstimasiAdmin])
            ? '<span class="badge ' . $badgeMap[$statusEstimasiAdmin] . '">' . $statusEstimasiAdmin . '</span>'
            : '<span class="badge gray">-</span>';

        $hiddenForm = '<form class="d-none" id="form-update-' . $id . '" action="'
            . route('pasuruan.update', $id) . '" method="POST">'
            . csrf_field() . method_field('PUT') . '</form>';

        return [
            $hiddenForm . e($r->tanggal_shipment_pasuruan ? date('d-m-Y', strtotime($r->tanggal_shipment_pasuruan)) : '-'),
            $textInput('planner_pasuruan', $r->planner_pasuruan),
            $textInput('transport_lead_time_pasuruan', $r->transport_lead_time_pasuruan),

            '<span class="fw-medium">' . e($r->no_shipment_pasuruan) . '</span>'
                . '<input type="hidden" ' . $formAttr . ' name="no_shipment_pasuruan" value="' . e($r->no_shipment_pasuruan) . '">',
            '<span class="fw-medium">' . e($r->tujuan_pasuruan)
                . (($r->jml_do ?? 1) > 1 ? ' <span class="badge gray">' . $r->jml_do . ' DO</span>' : '') . '</span>'
                . '<input type="hidden" ' . $formAttr . ' name="tujuan_pasuruan" value="' . e($r->tujuan_pasuruan) . '">',
            $dateInput('tanggal_terima_po_pasuruan', $r->tanggal_terima_po_pasuruan),
            $dateInput('rencana_kirim_pasuruan', $r->rencana_kirim_pasuruan),
            $dateInput('tanggal_dpt_unit_pasuruan', $r->tanggal_dpt_unit_pasuruan),

            ...$gudangInputs,

            $buildSelect('route_pasuruan', $r->route_pasuruan, $lists['routeOptions'], 'row-route select-tarif-row'),
            $textInput('pulau_pasuruan', $r->pulau_pasuruan),
            $textInput('area_pasuruan', $r->area_pasuruan),
            $textInput('via_kirim_pasuruan', $r->via_kirim_pasuruan),
            $textInput('dist_channel_pasuruan', $r->dist_channel_pasuruan),
            $textInput('kategori_ekspedisi_pasuruan', $r->kategori_ekspedisi_pasuruan),
            $buildSelect('ekspedisi_pasuruan', $r->ekspedisi_pasuruan, $lists['ekspedisiOptions'], 'row-ekspedisi select-tarif-row'),
            $buildSelect('mobil_pasuruan', $r->mobil_pasuruan, $lists['mobilOptions'], 'row-mobil select-tarif-row'),
            $textInput('nama_driver_pasuruan', $r->nama_driver_pasuruan),
            $textInput('no_pol_pasuruan', $r->no_pol_pasuruan),
            '<input type="number" ' . $formAttr . ' name="total_do_pasuruan" value="' . e($r->total_do_pasuruan) . '" readonly style="background:#f1f5f9;">',

            $textInput('nilai_muatan_pasuruan', $formattedRupiah($r->nilai_muatan_pasuruan), 'row-nilai-muatan input-rupiah', true),
            $textInput('kubikasi_pasuruan',     $formattedDesimalPasuruan($r->kubikasi_pasuruan), 'row-kubik-tonase'),
            $textInput('tonase_pasuruan',       $formattedDesimalPasuruan($r->tonase_pasuruan),   'row-kubik-tonase'),
            $textInput('total_kubik_pasuruan',  $formattedDesimalPasuruan($r->total_kubik_pasuruan),  'row-kubik-tonase', true),
            $textInput('total_tonase_pasuruan', $formattedDesimalPasuruan($r->total_tonase_pasuruan), 'row-kubik-tonase', true),
            '<input type="text" ' . $formAttr . ' name="hasil_kubik_pasuruan" class="row-hasil-kubik-pasuruan" readonly style="background:#f1f5f9;color:#0284c7;font-weight:600;" value="' . e($this->formatHasilPersenPasuruan($hasilKubikRow)) . '">',
            '<input type="text" ' . $formAttr . ' name="hasil_tonase_pasuruan" class="row-hasil-tonase-pasuruan" readonly style="background:#f1f5f9;color:#0284c7;font-weight:600;" value="' . e($this->formatHasilPersenPasuruan($hasilTonaseRow)) . '">',
            '<span class="row-optimal-pasuruan">' . $this->badgePengirimanOptimalPasuruan($r) . '</span>',

            $buildSelect(
                'reason_pengiriman_optimal_pasuruan',
                $r->reason_pengiriman_optimal_pasuruan,
                $lists['reasonOptimal'],
                'reason-optimal-select select-search'
            ),

            // optimal customer (per tujuan, baca kolom DB)
            $this->badgePengirimanOptimalCustomerPasuruan($r),
            $buildSelect(
                'reason_pengiriman_optimal_customer_pasuruan',
                $r->reason_pengiriman_optimal_customer_pasuruan,
                $lists['reasonOptimal'],
                'reason-optimal-customer-select select-search'
            ),

            $textInput('biaya_kirim_pasuruan', $formattedRupiah($r->biaya_kirim_pasuruan), 'row-biaya-kirim input-rupiah', true),
            '<input type="text" ' . $formAttr . ' name="cr_pasuruan" class="row-cr" readonly style="background:#f1f5f9;color:#0284c7;font-weight:600;" value="' . e(is_numeric($r->cr_pasuruan) ? number_format((float) $r->cr_pasuruan, 4) . '%' : $r->cr_pasuruan) . '">',
            $statusMobilHtml,
            '<span class="text-primary fw-medium">' . e($r->lama_waktu_pencarian_pasuruan) . '</span>',
            $slaMobilHtml,
            $r->route_pasuruan ? explode('-', trim($r->route_pasuruan))[0] : '-',
            $textInput('pic_monitoring_pasuruan', $r->pic_monitoring_pasuruan),
            $dateInput('act_pgi_date_pasuruan', $r->act_pgi_date_pasuruan),
            '<input type="number" ' . $formAttr . ' name="act_urutan_bongkar_pasuruan" value="' . e($r->act_urutan_bongkar_pasuruan) . '">',
            '<input type="number" ' . $formAttr . ' name="selisih_quantity_pasuruan" value="' . e(($r->selisih_quantity_pasuruan === null || (float) $r->selisih_quantity_pasuruan === 0.0) ? '' : $r->selisih_quantity_pasuruan) . '">',
            '<input type="number" ' . $formAttr . ' name="actual_delivery_quantity_pasuruan" value="' . e($r->actual_delivery_quantity_pasuruan) . '" readonly style="background:#f1f5f9;">',
            '<input type="text" ' . $formAttr . ' name="biaya_kuli_pasuruan" class="rupiah-input" value="' . e($r->biaya_kuli_pasuruan ? number_format($r->biaya_kuli_pasuruan, 0, ',', '.') : '') . '">',
            '<input type="text" ' . $formAttr . ' name="total_biaya_kuli_pasuruan" value="Rp ' . number_format($r->total_biaya_kuli_pasuruan ?? 0, 0, ',', '.') . '" readonly>',
            $buildSelect('reason_selisih_quantity_pasuruan', $r->reason_selisih_quantity_pasuruan, $lists['reasonSelisihQty'], 'reason-selisih-select'),
            $dateInput('estimasi_tiba_pasuruan', $r->estimasi_tiba_pasuruan, true),
            $datetimeInput('tanggal_tiba_pasuruan', $r->tanggal_tiba_pasuruan),
            '<input type="number" step="0.01" ' . $formAttr . ' name="lama_perjalanan_pasuruan" value="' . e($r->lama_perjalanan_pasuruan) . '" readonly style="background:#f1f5f9;">',
            $textInput('sla_tiba_pasuruan', $r->sla_tiba_pasuruan, '', true),
            $datetimeInput('tanggal_bongkar_pasuruan', $r->tanggal_bongkar_pasuruan),
            $statusBongkarHtml,
            '<input type="number" step="0.01" ' . $formAttr . ' name="overstay_days_pasuruan" value="' . e($r->overstay_days_pasuruan) . '" readonly style="background:#f1f5f9;">',
            $textInput('sla_bongkar_pasuruan', $r->sla_bongkar_pasuruan, '', true),
            $buildSelect('reason_waktu_tiba_pasuruan', $r->reason_waktu_tiba_pasuruan, $lists['reasonTiba'], 'reason-tiba-select'),
            $buildSelect('reason_waktu_bongkar_pasuruan', $r->reason_waktu_bongkar_pasuruan, $lists['reasonBongkar'], 'reason-bongkar-select'),
            $textInput('remarks_pasuruan', $r->remarks_pasuruan),
            $textInput('nama_kapal_pasuruan', $r->nama_kapal_pasuruan),
            $dateInput('etd_pasuruan', $r->etd_pasuruan),
            $dateInput('eta_pasuruan', $r->eta_pasuruan),
            $dateInput('atd_pasuruan', $r->atd_pasuruan),
            $dateInput('ata_pasuruan', $r->ata_pasuruan),
            $estimasiAdmin ? $estimasiAdmin->format('d-m-Y') : '-',
            $estimasiAdminBadge,
            '<div class="btn-action"><a href="' . route('pasuruan.destroy', $id) . '" class="btn btn-danger btn-sm px-2 d-flex align-items-center gap-1" onclick="return confirm(\'Hapus data ini?\')"><i class="fa-solid fa-trash"></i> Del</a></div>',
        ];
    }
}