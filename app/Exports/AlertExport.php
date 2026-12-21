<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class AlertExport implements FromCollection, WithHeadings, WithEvents, ShouldAutoSize
{
    private array $merge = [];

    public function __construct(private Collection $rows, private array $gudang) {}

    public function collection()
    {
        $this->merge = [];
        $hasil = collect();
        $baris = 2;   // baris 1 = judul
        $no = 0;

        $grup = $this->rows->groupBy(
            fn($r) => trim((string) $r->no_shipment) ?: 'tanpa-' . spl_object_id($r)
        );

        foreach ($grup as $g) {
            $no++;

            $data = $g->unique(fn($r) => mb_strtoupper(trim((string) $r->tujuan)))
                ->values()
                ->map(fn($r) => $this->isiBaris($r, $no))
                ->all();

            $jumlah = count($data);

            if ($jumlah > 1) {
                foreach (array_keys($data[0]) as $i) {
                    if ($i === 3) continue;   // kolom Tujuan tetap list ke bawah

                    // gabung hanya kalau isinya sama untuk semua tujuan
                    $isi = array_map(fn($d) => (string) $d[$i], $data);
                    if (count(array_unique($isi)) > 1) continue;

                    $kolom = Coordinate::stringFromColumnIndex($i + 1);
                    $this->merge[] = $kolom . $baris . ':' . $kolom . ($baris + $jumlah - 1);

                    for ($n = 1; $n < $jumlah; $n++) {
                        $data[$n][$i] = null;
                    }
                }
            }

            foreach ($data as $d) {
                $hasil->push($d);
            }
            $baris += $jumlah;
        }

        return $hasil;
    }

    private function isiBaris($r, int $no): array
    {
        $row = [
            $no, $r->sumber, $r->no_shipment, $r->tujuan, $r->area, $r->periode_shipment,
            $r->planner, $r->pic_monitoring, $r->ekpedisi, $r->mobil, $r->no_pol, $r->nama_driver,
            $r->rencana_kirim, $r->tanggal_dpt_unit, $r->tanggal_shipment,
        ];

        foreach ($this->gudang as $s) {
            $row[] = $r->{'tanggal_tiba_gudang' . $s} ?? null;
            $row[] = $r->{'tanggal_keluar_gudang' . $s} ?? null;
        }

        return array_merge($row, [$r->estimasi_tiba, $r->tanggal_tiba]);
    }

    public function headings(): array
    {
        $h = ['No', 'Sumber', 'No Shipment', 'Tujuan', 'Area', 'Periode Shipment',
              'Planner', 'PIC Monitoring', 'Ekspedisi', 'Mobil', 'No Pol', 'Driver',
              'Rencana Kirim', 'Tgl Dapat Unit', 'Tanggal Shipment'];

        foreach (array_values($this->gudang) as $i => $s) {
            $h[] = 'Tiba Gudang ' . ($i + 1);
            $h[] = 'Keluar Gudang ' . ($i + 1);
        }

        return array_merge($h, ['Estimasi Tiba', 'Tanggal Tiba']);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $e) {
                $sheet = $e->sheet->getDelegate();

                foreach ($this->merge as $range) {
                    $sheet->mergeCells($range);
                }

                $semua = 'A1:' . $sheet->getHighestColumn() . $sheet->getHighestRow();
                $sheet->getStyle($semua)->getAlignment()->setVertical('top');
                $sheet->getStyle($semua)->getBorders()->getAllBorders()->setBorderStyle('thin');
                $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->getFont()->setBold(true);
            },
        ];
    }
}