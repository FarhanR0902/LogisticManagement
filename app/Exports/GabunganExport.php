<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class GabunganExport implements FromQuery, WithHeadings, WithMapping, ShouldAutoSize
{
    public function __construct(private $query) {}

    public function query()
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            'Sumber',
            'Tanggal Shipment',
            'Rencana Kirim',
            'Lead Time',
            'Planner',
            'PIC Monitoring',
            'No Shipment',
            'Dist Channel',
            'Tujuan',
            'Jumlah DO',
            'Area',
            'Pulau',
            'Mobil',
            'Qty',
            'Kubikasi',
            'Tonase',
            'Total Kubik',
            'Total Tonase',
            'Hasil Kubik',
            'Hasil Tonase',
            'Nilai Muatan',
            'Biaya Kirim',
            'CR (%)',
            'Pengiriman Optimal',
            'Kategori Ekspedisi',
            'Ekspedisi',
            'Tgl Dapat Unit',
            'Tgl Keluar Gudang (Terakhir)',
            'Estimasi Tiba',
            'Tgl Tiba',
            'SLA Tiba',
            'Tgl Bongkar',
            'SLA Bongkar',
        ];
    }

    public function map($r): array
    {
        $d = fn($v) => $v ? date('d-m-Y', strtotime($v)) : '';
        $nilai = (float) $r->nilai_muatan;
        $biaya = (float) $r->biaya_kirim;

        return [
            $r->sumber,
            $d($r->tanggal_shipment),
            $d($r->rencana_kirim),
            $r->lead_time,
            $r->planner,
            $r->pic_monitoring,
            str_starts_with((string) $r->sh, 'id') && !is_numeric($r->sh) ? '' : $r->sh,
            $r->dist_channel,
            $r->tj,
            $r->jml_do,
            $r->area,
            $r->pulau,
            $r->mobil,
            (float) $r->qty,
            $r->kubikasi,
            $r->tonase,
            (float) $r->total_kubik,
            (float) $r->total_tonase,
            $r->hasil_kubik,
            $r->hasil_tonase,
            $nilai,
            $biaya,
            $nilai > 0 ? round($biaya / $nilai * 100, 4) : 0,
            $r->pengiriman_optimal,
            $r->kategori,
            $r->ekspedisi,
            $d($r->tgl_dapat_unit),
            $d($r->tgl_keluar_gudang),
            $d($r->tgl_estimasi),
            $d($r->tgl_tiba),
            $r->sla_tiba,
            $d($r->tgl_bongkar),
            $r->sla_bongkar,
        ];
    }
}
