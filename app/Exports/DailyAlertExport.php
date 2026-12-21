<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\{FromArray, WithHeadings, ShouldAutoSize, WithStrictNullComparison};

class DailyAlertExport implements FromArray, WithHeadings, ShouldAutoSize, WithStrictNullComparison
{
    public function __construct(private array $rows) {}

    public function headings(): array
    {
        return ['No. Shipment', 'Planning Point', 'Tujuan', 'Planner', 'Umur Keterlambatan (hari)', 'Jenis Alert'];
    }

    public function array(): array
    {
        return array_map(fn ($r) => [
            $r['no_shipment'],
            $r['planning_point'],
            collect($r['tujuan'])->map(fn ($t, $i) => ($i + 1) . '. ' . $t)->implode(' | '),
            $r['planner'],
            $r['umur'],
            $r['jenis'] === 'unit' ? 'Wajib Input Unit' : 'Belum Keluar Gudang',
        ], $this->rows);
    }
}