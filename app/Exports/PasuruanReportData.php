<?php

namespace App\Exports;

use App\Http\Controllers\Manager\ManagerController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * LogistikReportData untuk tabel logistik_pengiriman_pasuruan.
 * Kolom _pasuruan di-alias ke nama kolom Logistik lewat subquery, jadi
 * Summary / Dashboard / slicer injector Logistik dipakai apa adanya.
 */
class PasuruanReportData extends LogistikReportData
{
    public const TABLE = 'logistik_pengiriman_pasuruan';

    /** alias => kolom asli */
    private const PLAIN = [
        'tanggal_naik_logistik' => 'tanggal_terima_po_pasuruan',
        'rencana_kirim'         => 'rencana_kirim_pasuruan',
        'transport_lead_time'   => 'transport_lead_time_pasuruan',
        'planner'               => 'planner_pasuruan',
        'no_shipment'           => 'no_shipment_pasuruan',
        'tujuan'                => 'tujuan_pasuruan',
        'area'                  => 'area_pasuruan',
        'ketersediaan_unit'     => 'ketersediaan_unit_pasuruan',
        'mobil'                 => 'mobil_pasuruan',
        'perubahan_mobil'       => 'perubahan_mobil_pasuruan',
        'kategori_ekspedisi'    => 'kategori_ekspedisi_pasuruan',
        'ekpedisi'              => 'ekspedisi_pasuruan',
        'nama_kapal'            => 'nama_kapal_pasuruan',
        'etd' => 'etd_pasuruan', 'eta' => 'eta_pasuruan', 'atd' => 'atd_pasuruan', 'ata' => 'ata_pasuruan',
        'nama_driver'           => 'nama_driver_pasuruan',
        'no_pol'                => 'no_pol_pasuruan',
        'tanggal_dpt_unit'      => 'tanggal_dpt_unit_pasuruan',
        'lama_digudang'         => 'lama_digudang_pasuruan',
        'lama_waktu_pencarian'  => 'lama_waktu_pencarian_pasuruan',
        'sla_dapat_mobil'       => 'sla_dapat_mobil_pasuruan',
        'pic_monitoring'        => 'pic_monitoring_pasuruan',
        'status_kendaraan'      => 'status_kendaraan_pasuruan',
        'action_required'       => 'action_required_pasuruan',
        'act_urutan_bongkar'    => 'act_urutan_bongkar_pasuruan',
        'tanggal_tiba'          => 'tanggal_tiba_pasuruan',
        'lama_perjalanan'       => 'lama_perjalanan_pasuruan',
        'sla_tiba'              => 'sla_tiba_pasuruan',
        'tanggal_bongkar'       => 'tanggal_bongkar_pasuruan',
        'overstay_days'         => 'overstay_days_pasuruan',
        'sla_bongkar'           => 'sla_bongkar_pasuruan',
        'reason_tiba'           => 'reason_waktu_tiba_pasuruan',
        'reason_bongkar'        => 'reason_waktu_bongkar_pasuruan',
        'remarks'               => 'remarks_pasuruan',
        'dist_channel'          => 'dist_channel_pasuruan',
        'transport_laut'        => 'transport_laut_pasuruan',
        'act_pgi_date'          => 'act_pgi_date_pasuruan',
        'created_by'            => 'created_by_pasuruan',
        'route'                 => 'route_pasuruan',
        'shipping_point'        => 'shipping_point_pasuruan',
        'pulau'                 => 'pulau_pasuruan',
        'via_kirim'             => 'via_kirim_pasuruan',
        'estimasi_tiba'         => 'estimasi_tiba_pasuruan',
        'create_tgl'            => 'create_tgl_pasuruan',
        'qty_monitoring'        => 'qty_monitoring_pasuruan',
        'remarks_qty'           => 'reason_selisih_quantity_pasuruan',
        'pengiriman_optimal'          => 'pengiriman_optimal_pasuruan',
        'pengiriman_optimal_customer' => 'pengiriman_optimal_customer_pasuruan',
        'reason_optimal_customer'     => 'reason_pengiriman_optimal_customer_pasuruan',
        'reason_optimal'              => 'reason_pengiriman_optimal_pasuruan',
        'no_delivery'           => 'no_delivery_pasuruan',
        'customer_reference'    => 'customer_reference_pasuruan',
        'sales_document'        => 'sales_document_pasuruan',
        'contract_end_date'     => 'contract_end_date_pasuruan',
        'no_do'                 => 'no_do_pasuruan',
        'tanggal_shipment'      => 'tanggal_shipment_pasuruan',
        'periode_shipment'      => 'periode_shipment_pasuruan',
    ];

    /** alias => kolom asli, di-CAST ke angka supaya SUM() aman */
    private const NUM = [
        'nilai_muatan' => 'nilai_muatan_pasuruan', 'biaya_kirim' => 'biaya_kirim_pasuruan',
        'biaya_kuli' => 'biaya_kuli_pasuruan', 'total_biaya_kuli' => 'total_biaya_kuli_pasuruan',
        'kirim_kontribusi' => 'kirim_kontribusi_pasuruan', 'cr' => 'cr_pasuruan',
        'kubikasi' => 'kubikasi_pasuruan', 'tonase' => 'tonase_pasuruan',
        'total_kubik' => 'total_kubik_pasuruan', 'total_tonase' => 'total_tonase_pasuruan',
        'hasil_kubik' => 'hasil_kubik_pasuruan', 'hasil_tonase' => 'hasil_tonase_pasuruan',
        'total_do_qty_car' => 'total_do_pasuruan',
        'selisih_qty' => 'selisih_quantity_pasuruan',
    ];

    private static ?array $exprMap = null;

    /** alias => ekspresi SQL (hanya kolom yang benar-benar ada di tabel) */
    private static function exprMap(): array
    {
        if (self::$exprMap !== null) {
            return self::$exprMap;
        }

        $have = array_flip(Schema::getColumnListing(self::TABLE));
        $m    = [];

        foreach (['id', 'created_at', 'updated_at'] as $c) {
            if (isset($have[$c])) $m[$c] = "`{$c}`";
        }
        foreach (self::PLAIN as $alias => $src) {
            if (isset($have[$src])) $m[$alias] = "`{$src}`";
        }
        foreach (self::NUM as $alias => $src) {
            if (isset($have[$src])) $m[$alias] = "CAST(NULLIF(TRIM(`{$src}`),'') AS DECIMAL(18,4))";
        }

        // gudang: urutan GUDANG_PASURUAN -> '', _2, _3 (Pasuruan = 1, Puntir = 2)
        foreach (array_values(ManagerController::GUDANG_PASURUAN) as $i => $g) {
            $s = $i === 0 ? '' : '_' . ($i + 1);
            foreach (['planning' => 'planning_loading', 'tiba' => 'tanggal_tiba_gudang', 'keluar' => 'tanggal_keluar_gudang'] as $k => $alias) {
                if (isset($have[$g[$k]])) $m[$alias . $s] = "`{$g[$k]}`";
            }
        }

        // status_akhir & monitoring_alert dihitung dari SLA (di Pasuruan tidak disimpan)
        if (isset($have['sla_tiba_pasuruan'], $have['sla_bongkar_pasuruan'])) {
            $t  = 'LOWER(TRIM(`sla_tiba_pasuruan`))';
            $b  = 'LOWER(TRIM(`sla_bongkar_pasuruan`))';
            $ok = "{$t} IN ('on time','delay') AND {$b} IN ('on time','delay')";

            $m['status_akhir'] = "CASE WHEN NOT ({$ok}) THEN NULL
                WHEN {$t}='on time' AND {$b}='on time' THEN 'On Time Total'
                WHEN {$t}='delay'   AND {$b}='on time' THEN 'Delay Perjalanan'
                WHEN {$t}='on time' AND {$b}='delay'   THEN 'Delay Pembongkaran'
                ELSE 'Delay Total' END";

            $m['monitoring_alert'] = "CASE WHEN NOT ({$ok}) THEN NULL
                WHEN {$t}='on time' AND {$b}='on time' THEN 'Delivered On Time'
                ELSE 'Delivered Delay' END";
        }

        return self::$exprMap = $m;
    }

    /** subquery: tabel Pasuruan dengan nama kolom Logistik */
    private static function aliased()
    {
        $parts = [];
        foreach (self::exprMap() as $alias => $expr) {
            $parts[] = "{$expr} AS `{$alias}`";
        }
        return DB::table(self::TABLE)->selectRaw(implode(', ', $parts));
    }

    /** builder dasar untuk laporan; controller tinggal ->whereIn('id', ...) */
    public static function base()
    {
        return DB::query()->fromSub(self::aliased(), 'p');
    }

    // ---- override: jangan baca Schema tabel, pakai daftar alias ----
    protected function tblHas(string $c): bool
    {
        return isset(self::exprMap()[$c]);
    }

    public function hasColumn(string $col): bool
    {
        return isset(self::exprMap()[$col]);
    }

    protected function source(string $alias)
    {
        return DB::query()->fromSub(self::aliased(), $alias);
    }

    // ---- Pasuruan cuma 2 gudang (Pasuruan, Puntir) ----
    protected function baseColumns(): array
    {
        return array_values(array_filter(
            parent::baseColumns(),
            fn($c) => !preg_match('/^\[Hitung\] (Lama Di|Status|SLA Loading) (CCIE|P5|FIFATEX)$/', $c[0])
        ));
    }

    public function headings(): array
    {
        return array_map(
            fn($h) => str_replace(['KACS', 'Sentul'], ['Pasuruan', 'Puntir'], $h),
            parent::headings()
        );
    }
}