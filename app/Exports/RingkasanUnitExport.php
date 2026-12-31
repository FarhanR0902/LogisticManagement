<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Chart\{Chart, DataSeries, DataSeriesValues, Layout, PlotArea, Title};
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PhpOffice\PhpSpreadsheet\Worksheet\Table\TableStyle;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Laporan Ringkasan Unit Customer: sheet Dashboard (KPI, grafik, slicer), Pivot (PivotTable) + Data */
class RingkasanUnitExport
{
    private const KOLOM = [
        'Periode', 'No Shipment', 'Tujuan', 'Area', 'Dist Channel', 'Ekspedisi', 'Planner', 'Status',
        'Rencana Kirim', 'Tgl Tiba', 'Umur (Hari)', 'SLA Tiba', 'Terlambat', 'Qty', 'Nilai Muatan', 'Biaya Kirim',
    ];

    private const STATUS = ['Mencari Unit', 'Menuju Gudang', 'Di Gudang', 'Perjalanan', 'Bongkar', 'Selesai'];

    private const SLICER = ['Periode', 'Area', 'Dist Channel', 'Ekspedisi', 'Planner', 'Status'];

    private const BIRU = '14273D';

    /** @param array $rows tiap baris berurutan sesuai self::KOLOM (tanggal = angka Excel atau null) */
    public static function buat(array $rows, string $info, string $path): void
    {
        $book = new Spreadsheet();
        $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
        $dash = $book->getActiveSheet()->setTitle('Dashboard');
        $pivot = $book->createSheet()->setTitle('Pivot');
        $pivot->setCellValue('A1', 'PIVOT PENGIRIMAN PER AREA DAN TUJUAN');
        $pivot->getStyle('A1')->getFont()->setSize(14)->setBold(true)->getColor()->setRGB(self::BIRU);
        foreach (['A' => 38, 'B' => 18, 'C' => 16, 'D' => 22, 'E' => 22] as $c => $lebar) {
            $pivot->getColumnDimension($c)->setWidth($lebar);
        }
        $data = $book->createSheet()->setTitle('Data');

        $akhir = self::isiData($data, $rows);
        self::isiDashboard($dash, $rows, $info, $akhir);
        $book->setActiveSheetIndex(0);

        $writer = new Xlsx($book);
        $writer->setIncludeCharts(true);
        // rumus dihitung Excel saat file dibuka; dihitung di PHP bisa sampai timeout
        $writer->setPreCalculateFormulas(false);
        $writer->save($path);
        $book->disconnectWorksheets();

        $slot = [];
        foreach (self::SLICER as $i => $nama) {
            $slot[] = [$i * 2, 0, $i * 2 + 2, 0, 6, 15];
        }
        XlsxSlicerInjector::inject($path, 'Dashboard', self::SLICER, $slot);

        if ($rows) {
            self::pasangPivot($path, $rows);
        }
    }

    private static function isiData($s, array $rows): int
    {
        $s->fromArray(self::KOLOM, null, 'A1');
        $s->setCellValue('Q1', 'Tampil');

        $n = 1;
        foreach ($rows as $row) {
            $n++;
            foreach (array_values($row) as $i => $v) {
                if ($v === null || $v === '') {
                    continue;
                }
                $sel = Coordinate::stringFromColumnIndex($i + 1) . $n;
                is_string($v)
                    ? $s->setCellValueExplicit($sel, $v, DataType::TYPE_STRING)
                    : $s->setCellValue($sel, $v);
            }
            // 1 = baris lolos filter/slicer, 0 = tersembunyi
            $s->setCellValue("Q{$n}", "=SUBTOTAL(103,B{$n})");
        }
        $akhir = max($n, 2);

        $tabel = new Table("A1:Q{$akhir}", 'tblLogistik');
        $tabel->setStyle((new TableStyle(TableStyle::TABLE_STYLE_MEDIUM2))->setShowRowStripes(true));
        $s->addTable($tabel);

        $s->getStyle("I2:J{$akhir}")->getNumberFormat()->setFormatCode('dd-mm-yyyy');
        $s->getStyle("N2:N{$akhir}")->getNumberFormat()->setFormatCode('#,##0');
        $s->getStyle("O2:P{$akhir}")->getNumberFormat()->setFormatCode('"Rp "#,##0');

        foreach ([11, 16, 30, 16, 16, 24, 16, 16, 14, 12, 12, 11, 11, 10, 18, 16, 8] as $i => $lebar) {
            $s->getColumnDimensionByColumn($i + 1)->setWidth($lebar);
        }
        $s->getColumnDimension('Q')->setVisible(false);
        $s->freezePane('C2');

        return $akhir;
    }

    private static function isiDashboard($s, array $rows, string $info, int $akhir): void
    {
        $kol = fn (string $c) => "Data!\${$c}\$2:\${$c}\${$akhir}";
        // SUMPRODUCT x kolom Tampil = hanya baris yang lolos slicer
        $t = $kol('Q');
        $hitung = fn (string $c, string $nilai) => "SUMPRODUCT(({$kol($c)}={$nilai})*{$t})";

        foreach (range('A', 'L') as $c) {
            $s->getColumnDimension($c)->setWidth(15);
        }
        $s->setShowGridlines(false);

        $s->mergeCells('A1:L1')->setCellValue('A1', 'LOGISTICS PERFORMANCE DASHBOARD');
        $s->getStyle('A1')->getFont()->setSize(16)->setBold(true)->getColor()->setRGB('FFFFFF');
        $s->getStyle('A1:L1')->getFill()->setFillType('solid')->getStartColor()->setRGB(self::BIRU);
        $s->getRowDimension(1)->setRowHeight(30);
        $s->mergeCells('A2:L2')->setCellValueExplicit('A2', $info, DataType::TYPE_STRING);

        // ---------- kartu KPI (ikut slicer) ----------
        $kpi = [
            ['A', 'Pengiriman', "=SUM({$t})", '#,##0'],
            ['C', 'Total Qty', "=SUMPRODUCT({$kol('N')},{$t})", '#,##0'],
            ['E', 'Biaya Kirim', "=SUMPRODUCT({$kol('P')},{$t})", '"Rp "#,##0'],
            ['G', 'Cost Ratio', "=IFERROR(E5/SUMPRODUCT({$kol('O')},{$t}),0)", '0.00%'],
            ['I', 'On Time Tiba', "=IFERROR({$hitung('L', '"On Time"')}/({$hitung('L', '"On Time"')}+{$hitung('L', '"Late"')}),0)", '0.0%'],
            ['K', 'Terlambat di Jalan', "=" . $hitung('M', '"Ya"'), '#,##0'],
        ];
        foreach ($kpi as [$c, $judul, $rumus, $format]) {
            $d = chr(ord($c) + 1);
            $s->mergeCells("{$c}4:{$d}4")->setCellValue("{$c}4", $judul);
            $s->mergeCells("{$c}5:{$d}5")->setCellValue("{$c}5", $rumus);
            $s->getStyle("{$c}5")->getNumberFormat()->setFormatCode($format);
            $s->getStyle("{$c}5")->getFont()->setSize(18)->setBold(true)->getColor()->setRGB(self::BIRU);
            $s->getStyle("{$c}4:{$d}5")->getFill()->setFillType('solid')->getStartColor()->setRGB('EAF0F8');
            $s->getStyle("{$c}4:{$d}5")->getAlignment()->setHorizontal('center')->setVertical('center');
            $s->getStyle("{$c}4:{$d}5")->getBorders()->getOutline()->setBorderStyle('medium')->getColor()->setRGB('FFFFFF');
        }
        $s->getRowDimension(5)->setRowHeight(32);

        // baris 7-15 ditempati slicer
        $judulTabel = function (string $range, array $isi) use ($s) {
            $s->fromArray($isi, null, explode(':', $range)[0]);
            $s->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $s->getStyle($range)->getFill()->setFillType('solid')->getStartColor()->setRGB(self::BIRU);
        };

        // ---------- per status ----------
        $judulTabel('A17:B17', ['Status', 'Pengiriman']);
        $n = 18;
        foreach (self::STATUS as $st) {
            $s->setCellValue("A{$n}", $st);
            $s->setCellValue("B{$n}", "=" . $hitung('H', "A{$n}"));
            $n++;
        }
        self::grafik($s, 'status', 'Posisi Pengiriman', 'A', 'B', 18, $n - 1, 'C17', 'L32');

        // ---------- per area (terbanyak di atas) ----------
        $area = array_count_values(array_map(fn ($r) => (string) array_values($r)[3], $rows));
        arsort($area);
        $judulTabel('A34:E34', ['Area', 'Pengiriman', 'On Time', 'Biaya Kirim', 'Cost Ratio']);
        $n = 35;
        foreach (array_keys($area) as $nama) {
            $s->setCellValueExplicit("A{$n}", (string) $nama, DataType::TYPE_STRING);
            $ar = "({$kol('D')}=A{$n})*{$t}";
            $ok = "SUMPRODUCT(({$kol('L')}=\"On Time\")*{$ar})";
            $s->setCellValue("B{$n}", "=SUMPRODUCT({$ar})");
            $s->setCellValue("C{$n}", "=IFERROR({$ok}/({$ok}+SUMPRODUCT(({$kol('L')}=\"Late\")*{$ar})),0)");
            $s->setCellValue("D{$n}", "=SUMPRODUCT({$kol('P')},--({$kol('D')}=A{$n}),{$t})");
            $s->setCellValue("E{$n}", "=IFERROR(D{$n}/SUMPRODUCT({$kol('O')},--({$kol('D')}=A{$n}),{$t}),0)");
            $n++;
        }
        if ($n > 35) {
            $z = $n - 1;
            $s->getStyle("C35:C{$z}")->getNumberFormat()->setFormatCode('0.0%');
            $s->getStyle("D35:D{$z}")->getNumberFormat()->setFormatCode('"Rp "#,##0');
            $s->getStyle("E35:E{$z}")->getNumberFormat()->setFormatCode('0.00%');
            $s->getStyle("A34:E{$z}")->getBorders()->getHorizontal()->setBorderStyle('thin')->getColor()->setRGB('DDE4EC');
            self::grafik($s, 'area', 'Pengiriman per Area', 'A', 'B', 35, min($z, 44), 'F34', 'L50');
        }

        $s->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0);
    }

    /** PivotTable ditulis langsung ke XML; Excel menghitung isinya saat file dibuka */
    private static function pasangPivot(string $path, array $rows): void
    {
        $baris  = [3, 2];               // Area lalu Tujuan
        $filter = [0, 7, 4, 5, 6];      // Periode, Status, Dist Channel, Ekspedisi, Planner
        $angka  = [                     // [kolom, judul, fungsi]
            [1, 'Jumlah Kirim', 'count'],
            [13, 'Total Qty', 'sum'],
            [14, 'Total Nilai Muatan', 'sum'],
            [15, 'Total Biaya Kirim', 'sum'],
        ];
        $x = fn ($v) => htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $v), ENT_QUOTES | ENT_XML1);

        $fields = '';
        $pivotFields = '';
        foreach (array_merge(self::KOLOM, ['Tampil']) as $i => $nama) {
            $sumbu = in_array($i, $baris, true) ? 'axisRow' : (in_array($i, $filter, true) ? 'axisPage' : null);

            if ($sumbu) {
                $unik = [];
                foreach ($rows as $r) {
                    $v = (string) array_values($r)[$i];
                    $unik[mb_strtolower($v)] ??= $v;
                }
                ksort($unik);

                $isi = implode('', array_map(fn ($v) => $v === '' ? '<m/>' : '<s v="' . $x($v) . '"/>', $unik));
                $kosong = isset($unik['']) ? ' containsBlank="1"' : '';
                $fields .= '<cacheField name="' . $x($nama) . '" numFmtId="0"><sharedItems' . $kosong . ' count="' . count($unik) . '">' . $isi . '</sharedItems></cacheField>';

                $item = '';
                for ($n = 0; $n < count($unik); $n++) {
                    $item .= '<item x="' . $n . '"/>';
                }
                $pivotFields .= '<pivotField axis="' . $sumbu . '" showAll="0"><items count="' . (count($unik) + 1) . '">' . $item . '<item t="default"/></items></pivotField>';
            } else {
                $fields .= '<cacheField name="' . $x($nama) . '" numFmtId="0"><sharedItems/></cacheField>';
                $data = in_array($i, array_column($angka, 0), true) ? ' dataField="1"' : '';
                $pivotFields .= '<pivotField' . $data . ' showAll="0"/>';
            }
        }

        $ns   = 'xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"';
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $tipe = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/';
        $rels = fn ($id, $jenis, $target) => '<Relationship Id="' . $id . '" Type="' . $tipe . $jenis . '" Target="' . $target . '"/>';
        $bungkus = fn ($isi) => $head . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $isi . '</Relationships>';

        $cache = $head . "<pivotCacheDefinition {$ns} saveData=\"0\" refreshOnLoad=\"1\" createdVersion=\"6\" refreshedVersion=\"6\" minRefreshableVersion=\"3\">"
            . '<cacheSource type="worksheet"><worksheetSource name="tblLogistik"/></cacheSource>'
            . '<cacheFields count="' . (count(self::KOLOM) + 1) . '">' . $fields . '</cacheFields></pivotCacheDefinition>';

        $tabel = $head . "<pivotTableDefinition {$ns} name=\"PivotPengiriman\" cacheId=\"1\" dataCaption=\"Nilai\" createdVersion=\"6\" updatedVersion=\"6\" minRefreshableVersion=\"3\" useAutoFormatting=\"1\" itemPrintTitles=\"1\" indent=\"0\" outline=\"1\" outlineData=\"1\" applyNumberFormats=\"1\" rowHeaderCaption=\"Area / Tujuan\">"
            . '<location ref="A9:E10" firstHeaderRow="0" firstDataRow="1" firstDataCol="1" rowPageCount="' . count($filter) . '" colPageCount="1"/>'
            . '<pivotFields count="' . (count(self::KOLOM) + 1) . '">' . $pivotFields . '</pivotFields>'
            . '<rowFields count="2"><field x="' . $baris[0] . '"/><field x="' . $baris[1] . '"/></rowFields>'
            . '<colFields count="1"><field x="-2"/></colFields>'
            . '<pageFields count="' . count($filter) . '">' . implode('', array_map(fn ($i) => '<pageField fld="' . $i . '" hier="-1"/>', $filter)) . '</pageFields>'
            . '<dataFields count="' . count($angka) . '">' . implode('', array_map(fn ($a) => '<dataField name="' . $a[1] . '" fld="' . $a[0] . '" subtotal="' . $a[2] . '" baseField="0" baseItem="0" numFmtId="3"/>', $angka)) . '</dataFields>'
            . '<pivotTableStyleInfo name="PivotStyleMedium2" showRowHeaders="1" showColHeaders="1" showRowStripes="0" showColStripes="0" showLastColumn="1"/>'
            . '</pivotTableDefinition>';

        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('xlsx tidak bisa dibuka untuk pivot');
        }

        // cari file XML milik sheet "Pivot"
        $wb     = $zip->getFromName('xl/workbook.xml');
        $wbRels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        preg_match('/<sheet\b[^>]*\bname="Pivot"[^>]*\br:id="([^"]+)"/', $wb, $m);
        preg_match('/<Relationship\b[^>]*\bId="' . $m[1] . '"[^>]*>/', $wbRels, $rel);
        preg_match('/Target="([^"]+)"/', $rel[0], $t);
        $relSheet = 'xl/worksheets/_rels/' . basename($t[1]) . '.rels';

        $lama = $zip->getFromName($relSheet) ?: $bungkus('');
        $lama = preg_replace('#<Relationships([^>]*)/>#', '<Relationships$1></Relationships>', $lama);
        $zip->addFromString($relSheet, str_replace('</Relationships>', $rels('rIdPivot', 'pivotTable', '../pivotTables/pivotTable1.xml') . '</Relationships>', $lama));

        $zip->addFromString('xl/pivotCache/pivotCacheDefinition1.xml', $cache);
        $zip->addFromString('xl/pivotTables/pivotTable1.xml', $tabel);
        $zip->addFromString('xl/pivotTables/_rels/pivotTable1.xml.rels', $bungkus($rels('rId1', 'pivotCacheDefinition', '../pivotCache/pivotCacheDefinition1.xml')));

        $zip->addFromString('xl/_rels/workbook.xml.rels', str_replace('</Relationships>', $rels('rIdPivotCache', 'pivotCacheDefinition', 'pivotCache/pivotCacheDefinition1.xml') . '</Relationships>', $wbRels));

        // <pivotCaches> harus sebelum <extLst> milik workbook
        $daftar = '<pivotCaches><pivotCache cacheId="1" r:id="rIdPivotCache"/></pivotCaches>';
        $posisi = strpos($wb, '<extLst');
        $posisi = $posisi === false ? strpos($wb, '</workbook>') : $posisi;
        $zip->addFromString('xl/workbook.xml', substr_replace($wb, $daftar, $posisi, 0));

        $jenis = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
        $zip->addFromString('[Content_Types].xml', str_replace('</Types>',
            '<Override PartName="/xl/pivotCache/pivotCacheDefinition1.xml" ContentType="' . $jenis . 'pivotCacheDefinition+xml"/>'
            . '<Override PartName="/xl/pivotTables/pivotTable1.xml" ContentType="' . $jenis . 'pivotTable+xml"/></Types>',
            $zip->getFromName('[Content_Types].xml')));

        $zip->close();
    }

    private static function grafik($s, $id, $judul, $label, $nilai, $dari, $sampai, $kiriAtas, $kananBawah): void
    {
        $jml = $sampai - $dari + 1;
        $seri = new DataSeries(
            DataSeries::TYPE_BARCHART,
            DataSeries::GROUPING_CLUSTERED,
            [0],
            [],
            [new DataSeriesValues('String', "Dashboard!\${$label}\${$dari}:\${$label}\${$sampai}", null, $jml)],
            [new DataSeriesValues('Number', "Dashboard!\${$nilai}\${$dari}:\${$nilai}\${$sampai}", null, $jml, [], null, '1D5FD1')]
        );
        $seri->setPlotDirection(DataSeries::DIRECTION_COL);
        $layout = (new Layout())->setShowVal(true);
        $chart = new Chart($id, new Title($judul), null, new PlotArea($layout, [$seri]));
        $chart->getChartAxisY()->setAxisOption('minimum', '0');
        $chart->setTopLeftPosition($kiriAtas)->setBottomRightPosition($kananBawah);
        $s->addChart($chart);
    }
}