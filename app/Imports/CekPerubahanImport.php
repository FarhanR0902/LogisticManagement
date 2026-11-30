<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;

/**
 * HANYA MEMBACA. Tidak ada insert/update/delete.
 *
 * Aturan sama persis dengan UpdateQtyPgiImport:
 *   - ekpedisi, route, mobil     : dibandingkan per SHIPMENT
 *   - area, kota, dist_channel   : dibandingkan per SHIPMENT + TUJUAN
 *   - tiap kolom dibandingkan sendiri-sendiri
 *   - sel kosong di Excel tidak dicek (tidak akan menimpa DB)
 *   - nilai pertama yang terisi di Excel dipakai (sama seperti import update)
 */
class CekPerubahanImport implements ToCollection, WithHeadingRow, WithCalculatedFormulas
{
    private const TABLE = 'logistik_pengiriman';

    // harus sama dengan UpdateQtyPgiImport::CASE_SENSITIVE
    private const CASE_SENSITIVE = true;

    private const COLS_SHIPMENT = ['ekpedisi', 'route', 'mobil'];
    private const COLS_TUJUAN   = ['area', 'kota', 'dist_channel'];

    private const ROUTE_ALIASES = ['jabodetabek' => 'Sentul-Jabodetabek'];

    private const SOURCE_ALIASES = [
        'ekpedisi' => ['ekpedisi', 'vendor'],
        'route'    => ['route', 'route_name'],
        'mobil'    => ['mobil', 'shipping_type'],
    ];

    /** @var array<int,array> kolom yang berbeda */
    public array $diffs = [];

    /** @var array<int,array> shipment / tujuan yang tidak ada di DB */
    public array $notFound = [];

    public int $rowsChecked = 0;       // baris Excel yang punya no_shipment
    public int $groupsChecked = 0;     // jumlah (shipment) + (shipment+tujuan) yang dicek
    public int $groupsSame = 0;        // grup yang semua kolomnya sama

    public function collection(Collection $rows)
    {
        $shipShared   = [];   // sh => [kolom => [nilai, baris_excel]]
        $tujuanShared = [];   // sh => [tujuan => [kolom => [nilai, baris_excel]]]

        foreach ($rows as $i => $row) {
            $sh = $this->clean($row['no_shipment'] ?? ($row['nomer_shipment'] ?? null));
            if (!$sh) continue;

            $this->rowsChecked++;
            $excelRow = $i + 2; // + baris header

            foreach (self::COLS_SHIPMENT as $col) {
                $v = $this->src($row, $col);
                if ($v !== null && !isset($shipShared[$sh][$col])) {
                    $shipShared[$sh][$col] = [$v, $excelRow];
                }
            }

            $tujuan = $this->clean($row['tujuan'] ?? ($row['sold_to_party_name'] ?? null));
            if ($tujuan) {
                // pastikan shipment tercatat walau semua kolom shipment kosong
                $shipShared[$sh] ??= [];

                foreach (self::COLS_TUJUAN as $col) {
                    $v = $this->src($row, $col);
                    if ($v !== null && !isset($tujuanShared[$sh][$tujuan][$col])) {
                        $tujuanShared[$sh][$tujuan][$col] = [$v, $excelRow];
                    }
                }
                $tujuanShared[$sh][$tujuan] ??= [];
            }
        }

        $this->compareShipment($shipShared);
        $this->compareTujuan($tujuanShared);
    }

    // ---------- per shipment ----------
    private function compareShipment(array $data): void
    {
        $cols = $this->existingCols(self::COLS_SHIPMENT);

        foreach ($data as $sh => $vals) {
            $dbRows = DB::table(self::TABLE)->where('no_shipment', (string) $sh)->get();

            if ($dbRows->isEmpty()) {
                $this->notFound[] = ['level' => 'shipment', 'no_shipment' => (string) $sh, 'tujuan' => null];
                continue;
            }

            $this->groupsChecked++;
            $beda = false;

            foreach ($cols as $col) {
                if (!isset($vals[$col])) continue;
                [$excelVal, $excelRow] = $vals[$col];

                if ($this->addDiff('shipment', (string) $sh, null, $col, $excelVal, $excelRow, $dbRows)) {
                    $beda = true;
                }
            }

            if (!$beda) $this->groupsSame++;
        }
    }

    // ---------- per shipment + tujuan ----------
    private function compareTujuan(array $data): void
    {
        $cols = $this->existingCols(self::COLS_TUJUAN);

        foreach ($data as $sh => $byTujuan) {
            foreach ($byTujuan as $tujuan => $vals) {
                $dbRows = DB::table(self::TABLE)
                    ->where('no_shipment', (string) $sh)
                    ->where('tujuan', (string) $tujuan)
                    ->get();

                if ($dbRows->isEmpty()) {
                    $this->notFound[] = ['level' => 'tujuan', 'no_shipment' => (string) $sh, 'tujuan' => (string) $tujuan];
                    continue;
                }

                $this->groupsChecked++;
                $beda = false;

                foreach ($cols as $col) {
                    if (!isset($vals[$col])) continue;
                    [$excelVal, $excelRow] = $vals[$col];

                    if ($this->addDiff('tujuan', (string) $sh, (string) $tujuan, $col, $excelVal, $excelRow, $dbRows)) {
                        $beda = true;
                    }
                }

                if (!$beda) $this->groupsSame++;
            }
        }
    }

    /** catat 1 temuan per (grup, kolom). Return true kalau ada baris DB yang beda. */
    private function addDiff(string $level, string $sh, ?string $tujuan, string $col, string $excelVal, int $excelRow, $dbRows): bool
    {
        $dbValues = [];
        $jumlah   = 0;

        foreach ($dbRows as $r) {
            $dbVal = $this->clean($r->{$col} ?? null);

            if (!$this->same($dbVal, $excelVal)) {
                $jumlah++;
                $dbValues[$dbVal ?? '(kosong)'] = true;
            }
        }

        if ($jumlah === 0) return false;

        $this->diffs[] = [
            'level'       => $level,
            'no_shipment' => $sh,
            'tujuan'      => $tujuan,
            'kolom'       => $col,
            'nilai_db'    => implode(' | ', array_keys($dbValues)),
            'nilai_excel' => $excelVal,
            'baris_db'    => $jumlah,       // jumlah baris DB yang akan berubah
            'baris_excel' => $excelRow,
        ];

        return true;
    }

    // ---------- helpers ----------
    private function existingCols(array $cols): array
    {
        return array_values(array_filter($cols, fn($c) => Schema::hasColumn(self::TABLE, $c)));
    }

    private function same(?string $db, ?string $excel): bool
    {
        $db    = (string) $db;
        $excel = (string) $excel;

        return self::CASE_SENSITIVE ? strcmp($db, $excel) === 0 : strcasecmp($db, $excel) === 0;
    }

    private function src($row, string $col): ?string
    {
        $v = null;
        foreach (self::SOURCE_ALIASES[$col] ?? [$col] as $k) {
            if (isset($row[$k]) && $row[$k] !== '' && $row[$k] !== '-') {
                $v = $this->clean($row[$k]);
                break;
            }
        }

        if ($col === 'route' && $v !== null) {
            $key = strtolower(preg_replace('/\s+/', ' ', trim($v)));
            $v   = self::ROUTE_ALIASES[$key] ?? $v;
        }

        return $v;
    }

    private function clean($v): ?string
    {
        if ($v === null || $v === '' || $v == '-') return null;
        if (is_float($v) && floor($v) == $v && abs($v) < 1e15) return (string) (int) $v;

        $v = preg_replace('/\s+/', ' ', trim(str_replace("\xC2\xA0", ' ', (string) $v)));

        return ($v === '' || stripos($v, '(blank)') !== false) ? null : $v;
    }
}