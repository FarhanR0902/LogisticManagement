<?php

namespace App\Imports;

use App\Models\LogistikPengiriman;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterImport;
use PhpOffice\PhpSpreadsheet\Shared\Date;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;

/**
 * Import update rincian DO.
 *
 * MODE (parameter constructor):
 *   'koreksi' : HANYA koreksi data
 *                 - per shipment        : ekpedisi, route, mobil
 *                 - per shipment+tujuan : area, kota, dist_channel
 *   'do'      : HANYA data per DO
 *                 no_do, sales_document, customer_reference, contract_end_date,
 *                 nilai_muatan, total_do_qty_car, total_kubik, total_tonase
 *               (kirim_kontribusi/biaya_kirim/cr/hasil_* ikut dihitung ulang kalau total_kubik berubah)
 *   'semua'   : perilaku lengkap seperti sebelumnya (default):
 *               koreksi + data DO + act_pgi_date + kolom gudang + kirim_kontribusi dari Excel
 *
 * 1 baris Excel = 1 DO = 1 baris di logistik_pengiriman.
 * Kunci: no_shipment + tujuan + no_do.
 *   - Baris lama yang no_do-nya masih kosong dipakai untuk DO pertama di tujuan itu.
 *   - DO berikutnya jadi baris baru (data shipment disalin dari baris saudaranya).
 *   - Tujuan yang belum ada di DB dibuat baris baru, seperti import biasa.
 *
 * Nilai kosong di Excel tidak menimpa data lama.
 *
 * KOREKSI DATA (Excel menang, dibandingkan PER KOLOM, hanya kolom yang BEDA yang diubah):
 *   - per shipment         : ekpedisi, route, mobil           (semua baris di shipment itu)
 *   - per shipment+tujuan  : area, kota, dist_channel         (semua baris di tujuan itu)
 *
 * kirim_kontribusi per DO = biaya 1 mobil x total_kubik DO / SUM total_kubik shipment
 * biaya_kirim per tujuan  = SUM kirim_kontribusi DO di tujuan itu
 *
 * UPDATE KIRIM_KONTRIBUSI SAJA (mode 'semua'):
 *   Template cukup berisi kolom no_shipment + kirim_kontribusi (kolom tujuan TIDAK diperlukan).
 */
class UpdateQtyPgiImport implements ToCollection, WithHeadingRow, WithEvents, WithCalculatedFormulas
{
    private const TABLE = 'logistik_pengiriman';

    public const MODE_SEMUA   = 'semua';
    public const MODE_KOREKSI = 'koreksi';
    public const MODE_DO      = 'do';

    // true  = "Bandar Lampung" dan "BANDAR LAMPUNG" dianggap BEDA (akan ditimpa)
    // false = dianggap sama (tidak diubah)
    private const CASE_SENSITIVE = true;

    // tabel master tujuan
    private const MASTER_TABLE      = 'tujuanfillterr';
    private const MASTER_TUJUAN_COL = 'tujuan';

    // kolom_di_master => kolom_di_logistik_pengiriman (hanya mengisi yang kosong pada baris BARU)
    private const MASTER_MAP = [
        'pulau'               => 'pulau',
        'area'                => 'area',
        'planner'             => 'planner',
        'monitoring'          => 'pic_monitoring',
        'transport_lead_time' => 'transport_lead_time',
        'dist_channel'        => 'dist_channel',
    ];

    private const TARIF_TABLE = 'tarif_pengiriman';

    private const ROUTE_ALIASES = [
        'jabodetabek' => 'Sentul-Jabodetabek',
    ];
    private const EKSPEDISI_ALIASES = [
        // 'namadiexcel' => 'PT Nama Di Master',
    ];

    // Excel menang kalau beda (berlaku ke semua baris di shipment itu)
    private const OVERWRITE_SHIPMENT = ['ekpedisi', 'route', 'mobil'];

    // Excel menang kalau beda (berlaku ke semua baris di shipment + tujuan itu)
    private const OVERWRITE_TUJUAN = ['area', 'kota', 'dist_channel'];

    // kolom gudang: 1=KACS, 2=SENTUL, 3=CCIE, 4=P5, 5=FIFATEX
    private const GUDANG_SUFFIX = ['', '_2', '_3', '_4', '_5'];
    private const GUDANG_BASE   = ['planning_loading', 'tanggal_tiba_gudang', 'tanggal_keluar_gudang'];

    // hanya diisi kalau di DB masih kosong (area/kota/dist_channel di baris yang SUDAH ada
    // ditangani processTujuanFields, bukan di sini)
    private const FILL_IF_EMPTY = [
        'pulau',
        'area',
        'kota',
        'dist_channel',
        'via_kirim',
        'kategori_ekspedisi',
        'nama_driver',
        'no_pol',
    ];

    // header Excel alternatif (file pivot)
    private const SOURCE_ALIASES = [
        'ekpedisi'  => ['ekpedisi', 'vendor'],
        'route'     => ['route', 'route_name'],
        'mobil'     => ['mobil', 'shipping_type'],
        'via_kirim' => ['via_kirim', 'via'],
        'no_pol'    => ['no_pol', 'nopol'],
    ];

    // header Excel yang membawa data per DO (butuh tujuan untuk menentukan barisnya)
    private const PER_DO_HEADERS = [
        'no_do',
        'sales_document',
        'customer_reference',
        'contract_end_date',
        'nilai_muatan_rp',
        'nilai_muatan',
        'sum_of_nilai_do',
        'total_do_qty_car',
        'sum_of_qty_do',
        'total_kubik',
        'sum_of_kubikasi2',
        'total_tonase',
        'sum_of_tonase3',
    ];

    private static $masterByTujuan = null;   // tujuan ternormalisasi => rows master
    private static $tarifByRoute   = null;   // route => rows tarif

    private string $mode = self::MODE_SEMUA;

    private array $tujuanNotInMaster = [];
    private array $ekspedisiResolved = [];   // cache "route|ekspedisi" => nama di master
    private array $colExists         = [];   // cache Schema::hasColumn
    private ?array $generatedColsCache = null;

    private bool $hasOptimalCustomer       = false;
    private bool $hasReasonOptimalCustomer = false;
    private bool $hasKirimKontribusi       = false;
    private bool $hasCreatedAt             = false;
    private bool $hasUpdatedAt             = false;

    // ===== hasil proses qty / kubik-tonase (per DO) =====
    private int $qtyUpdated = 0;
    private array $qtyNotFound = [];
    private array $qtyAmbiguous = [];
    private int $qtySkipped = 0;

    // ===== hasil proses act_pgi_date (kunci: no_shipment) =====
    private int $pgiUpdated = 0;
    private array $pgiNotFound = [];
    private int $pgiSkipped = 0;

    private int $kubikTonaseUpdated = 0;
    private array $kubikTonaseNotFound = [];
    private int $kubikTonaseSkipped = 0;

    // ===== hasil proses GENERAL (per DO) =====
    private int $generalCreated = 0;
    private int $generalUpdated = 0;
    private int $generalUnchanged = 0;
    private array $generalAmbiguous = [];
    private int $generalSkipped = 0;

    // ===== hasil recalc biaya =====
    private int $biayaKirimUpdated = 0;
    private int $kontribusiRowsUpdated = 0;
    private array $biayaSkipped = [];
    private array $tarifNotFound = [];
    private array $tarifAmbiguous = [];

    private array $pgiProcessed = [];

    // no_shipment yang tersentuh import ini
    private array $touchedShipments = [];

    // no_shipment => biaya 1 mobil dari Excel
    private array $groupBiaya = [];

    // no_shipment yang total_kubik-nya berubah
    private array $kubikChanged = [];

    // no_shipment => [tujuan (huruf kecil) => true] yang ada di Excel
    private array $shipmentTujuan = [];

    // no_shipment => [ekpedisi/route/mobil] dari Excel
    private array $shipmentShared = [];

    // no_shipment => [tujuan => [area/kota/dist_channel]] dari Excel
    private array $tujuanShared = [];

    // kolom => jumlah baris DB yang benar-benar berubah (koreksi data)
    private array $changedCols = [];

    // no_shipment yang kapasitasnya perlu diambil ulang dari tarif
    private array $capacityRefresh = [];

    // kolom gudang yang benar-benar ada di tabel
    private array $gudangCols = [];

    // no_shipment => [kolom => datetime] dari Excel
    private array $shipmentGudang = [];

    private int $gudangUpdated = 0;
        // ===== LAPORAN HASIL =====
    private int    $rowNo = 0;
    private string $lastTarifMiss = '';
    private array  $rowReport      = ['updated' => [], 'created' => [], 'skipped' => [], 'failed' => []];
    private array  $rowReportTotal = ['updated' => 0, 'created' => 0, 'unchanged' => 0, 'skipped' => 0, 'failed' => 0];
    private array  $shipReport  = [];
    private array  $shipSummary = ['berhasil' => 0, 'peringatan' => 0, 'gagal' => 0];
    private array  $stepErrors  = [];
    private array  $snap        = [];   // kondisi awal hasil per shipment + tujuan

    public function getRowReport(): array { return $this->rowReport; }
    public function getRowReportTotal(): array { return $this->rowReportTotal; }
    public function getShipSummary(): array { return $this->shipSummary; }
    public function getStepErrors(): array { return $this->stepErrors; }

    /** maksimal 300 per status; yang gagal ditampilkan dulu */
    public function getShipReport(): array
    {
        $per = ['gagal' => [], 'peringatan' => [], 'berhasil' => []];
        foreach ($this->shipReport as $rep) {
            $st = $rep['status'] ?? 'berhasil';
            if (isset($per[$st]) && count($per[$st]) < 300) $per[$st][] = $rep;
        }
        return array_merge($per['gagal'], $per['peringatan'], $per['berhasil']);
    }

    private function noteRow(string $status, ?string $sh, ?string $tujuan, ?string $noDo, array $changes = [], array $alasan = []): void
    {
        $this->rowReportTotal[$status]++;
        if ($status === 'unchanged') return;
        if (count($this->rowReport[$status]) >= 300) return;

        $this->rowReport[$status][] = [
            'row' => $this->rowNo, 'no_shipment' => $sh, 'tujuan' => $tujuan,
            'no_do' => $noDo, 'changes' => $changes, 'alasan' => $alasan,
        ];
    }

    /** catat 1 perubahan lama -> baru untuk sebuah shipment */
    private function chg(string $sh, string $kolom, $lama, $baru): void
    {
        if ($baru === null || $baru === '') return;
        $lama = $this->isBlank($lama) ? null : trim((string) $lama);
        if ($this->valuesEqual($lama, $baru)) return;

        $list = &$this->shipReport[$sh]['perubahan'];
        $list ??= [];
        $key = $kolom . '|' . $lama . '|' . $baru;
        if (isset($list[$key]) || count($list) >= 80) return;

        $list[$key] = ['kolom' => $kolom, 'lama' => $lama, 'baru' => (string) $baru];
    }

    private function takeSnapshot(string $sh): void
    {
        try {
            $this->snap[$sh] = DB::table(self::TABLE)
                ->where('no_shipment', $sh)
                ->selectRaw("COALESCE(tujuan,'') AS tj, MAX(hasil_kubik) AS hk, MAX(hasil_tonase) AS ht,
                             MAX(pengiriman_optimal) AS po, MAX(biaya_kirim) AS bk, MAX(cr) AS cr")
                ->groupByRaw("COALESCE(tujuan,'')")
                ->get()->keyBy('tj')->all();
        } catch (\Throwable $e) {
            $this->snap[$sh] = [];
        }
    }

    private function diffSnapshot(string $ns, array $hasilRows): void
    {
        foreach ($hasilRows as $r) {
            $old = $this->snap[$ns][(string) $r->tj] ?? null;
            $p   = $r->tj !== '' ? $r->tj . ' | ' : '';
            $this->chg($ns, $p . 'Hasil kubik',        $old->hk ?? null, $r->hasil_kubik);
            $this->chg($ns, $p . 'Hasil tonase',       $old->ht ?? null, $r->hasil_tonase);
            $this->chg($ns, $p . 'Pengiriman optimal', $old->po ?? null, $r->optimal);
            $this->chg($ns, $p . 'Biaya kirim',        $old->bk ?? null, $r->biaya_kirim);
            $this->chg($ns, $p . 'CR',                 $old->cr ?? null, $r->cr);
        }
    }

    private function friendlyError(string $msg): string
    {
        if (preg_match("/Out of range value for column '([^']+)'/", $msg, $m)) return "Angka terlalu besar untuk kolom {$m[1]}";
        if (preg_match("/Data too long for column '([^']+)'/", $msg, $m))       return "Teks terlalu panjang untuk kolom {$m[1]}";
        if (preg_match("/Incorrect (?:datetime|date) value: '([^']*)' for column '([^']+)'/", $msg, $m)) return "Tanggal tidak valid '{$m[1]}' di kolom {$m[2]}";
        if (preg_match("/Incorrect (?:decimal|integer|double) value: '([^']*)' for column '([^']+)'/", $msg, $m)) return "Angka tidak valid '{$m[1]}' di kolom {$m[2]}";
        if (preg_match("/Unknown column '([^']+)'/", $msg, $m)) return "Kolom {$m[1]} tidak ada di tabel database";
        if (stripos($msg, 'Deadlock') !== false || stripos($msg, 'Lock wait') !== false) return 'Database sedang dipakai proses lain, coba ulang';
        return 'Error: ' . mb_substr($msg, 0, 160);
    }

    // ================= GETTERS =================
    public function getMode(): string
    {
        return $this->mode;
    }
    public function getQtyUpdated(): int
    {
        return $this->qtyUpdated;
    }
    public function getQtyNotFound(): array
    {
        return $this->qtyNotFound;
    }
    public function getQtyAmbiguous(): array
    {
        return $this->qtyAmbiguous;
    }
    public function getQtySkipped(): int
    {
        return $this->qtySkipped;
    }

    public function getPgiUpdated(): int
    {
        return $this->pgiUpdated;
    }
    public function getPgiNotFound(): array
    {
        return $this->pgiNotFound;
    }
    public function getPgiSkipped(): int
    {
        return $this->pgiSkipped;
    }

    public function getKubikTonaseUpdated(): int
    {
        return $this->kubikTonaseUpdated;
    }
    public function getKubikTonaseNotFound(): array
    {
        return $this->kubikTonaseNotFound;
    }
    public function getKubikTonaseSkipped(): int
    {
        return $this->kubikTonaseSkipped;
    }

    public function getGeneralCreated(): int
    {
        return $this->generalCreated;
    }
    public function getGeneralUpdated(): int
    {
        return $this->generalUpdated;
    }
    public function getGeneralUnchanged(): int
    {
        return $this->generalUnchanged;
    }
    public function getGeneralAmbiguous(): array
    {
        return $this->generalAmbiguous;
    }
    public function getGeneralSkipped(): int
    {
        return $this->generalSkipped;
    }

    public function getBiayaKirimUpdated(): int
    {
        return $this->biayaKirimUpdated;
    }
    public function getKontribusiRowsUpdated(): int
    {
        return $this->kontribusiRowsUpdated;
    }
    public function getBiayaSkipped(): array
    {
        return $this->biayaSkipped;
    }
    public function getTarifNotFound(): array
    {
        return $this->tarifNotFound;
    }
    public function getTarifAmbiguous(): array
    {
        return $this->tarifAmbiguous;
    }
    public function getTujuanNotInMaster(): array
    {
        return $this->tujuanNotInMaster;
    }
    public function getGudangUpdated(): int
    {
        return $this->gudangUpdated;
    }

    /** contoh: ['ekpedisi' => 12, 'route' => 12, 'area' => 3] */
    public function getChangedCols(): array
    {
        return $this->changedCols;
    }

    public function __construct(string $mode = self::MODE_SEMUA)
    {
        $this->mode = in_array($mode, [self::MODE_KOREKSI, self::MODE_DO], true)
            ? $mode
            : self::MODE_SEMUA;

        $this->hasOptimalCustomer       = $this->hasCol('pengiriman_optimal_customer');
        $this->hasReasonOptimalCustomer = $this->hasCol('reason_optimal_customer');
        $this->hasKirimKontribusi       = $this->hasCol('kirim_kontribusi');
        $this->hasCreatedAt             = $this->hasCol('created_at');
        $this->hasUpdatedAt             = $this->hasCol('updated_at');

        foreach (self::GUDANG_BASE as $b) {
            foreach (self::GUDANG_SUFFIX as $s) {
                if ($this->hasCol($b . $s)) {
                    $this->gudangCols[] = $b . $s;
                }
            }
        }

        if (self::$tarifByRoute === null) {
            self::$tarifByRoute = DB::table(self::TARIF_TABLE)
                ->select('ekpedisi', 'route', 'mobil', 'biaya_kirim', 'kubikasi', 'tonase')
                ->get()
                ->groupBy(fn($row) => $this->normalize($row->route));
        }

        if (self::$masterByTujuan === null) {
            self::$masterByTujuan = Schema::hasTable(self::MASTER_TABLE)
                ? DB::table(self::MASTER_TABLE)->get()
                ->groupBy(fn($r) => $this->normalizeTujuan($r->{self::MASTER_TUJUAN_COL}))
                : collect();
        }
    }

    // ================= MODE HELPERS =================

    /** mode yang menjalankan koreksi ekpedisi/route/mobil + area/kota/dist_channel */
    private function doKoreksi(): bool
    {
        return in_array($this->mode, [self::MODE_SEMUA, self::MODE_KOREKSI], true);
    }

    /** mode yang menjalankan upsert data per DO */
    private function doPerDo(): bool
    {
        return in_array($this->mode, [self::MODE_SEMUA, self::MODE_DO], true);
    }

    /** act_pgi_date, gudang, dan kirim_kontribusi dari Excel: hanya mode semua */
    private function doExtras(): bool
    {
        return $this->mode === self::MODE_SEMUA;
    }

    /** cache Schema::hasColumn supaya tidak query information_schema berulang */
    private function hasCol(string $col): bool
    {
        return $this->colExists[$col] ??= Schema::hasColumn(self::TABLE, $col);
    }

    /**
     * Kolom generated (mis. selesai_gudang) dihitung otomatis oleh MySQL.
     * Kalau ikut di-insert/update, MySQL menolak (error 3105), jadi harus dibuang dari payload.
     */
    private function generatedCols(): array
    {
        if ($this->generatedColsCache !== null) {
            return $this->generatedColsCache;
        }

        $cols = ['selesai_gudang']; // jaga-jaga kalau information_schema tidak bisa dibaca

        try {
            $found = DB::table('information_schema.COLUMNS')
                ->whereRaw('TABLE_SCHEMA = DATABASE()')
                ->where('TABLE_NAME', self::TABLE)
                ->whereRaw("GENERATION_EXPRESSION IS NOT NULL AND GENERATION_EXPRESSION <> ''")
                ->pluck('COLUMN_NAME')
                ->all();

            $cols = array_values(array_unique(array_merge($cols, $found)));
        } catch (\Throwable $e) {
            logger()->warning('Gagal membaca kolom generated', ['error' => $e->getMessage()]);
        }

        return $this->generatedColsCache = $cols;
    }

    /** huruf kecil, tanda baca dan spasi ganda dibuang, supaya "Ada Swalayan - Bogor" = "ADA SWALAYAN BOGOR" */
    private function normalizeTujuan(?string $v): string
    {
        $v = strtolower((string) $v);
        return trim(preg_replace('/[^a-z0-9]+/', ' ', $v));
    }

    private function masterAttributes(string $tujuan): array
    {
        $rows = self::$masterByTujuan[$this->normalizeTujuan($tujuan)] ?? null;

        if (!$rows) {
            if (!in_array($tujuan, $this->tujuanNotInMaster, true)) {
                $this->tujuanNotInMaster[] = $tujuan;
            }
            return [];
        }

        $master = $rows->first();
        $out = [];
        foreach (self::MASTER_MAP as $src => $dst) {
            $v = $this->cleanText($master->{$src} ?? null);
            if ($v !== null) {
                $out[$dst] = $v;
            }
        }
        return $out;
    }

    // ================= EVENTS =================

       public function registerEvents(): array
    {
        return [
            AfterImport::class => function () {
                $shipments = array_map('strval', array_keys($this->touchedShipments));

                $steps = [];
                if ($this->doKoreksi()) {
                    $steps['Ekspedisi / route / mobil'] = fn() => $this->processShipmentFields();
                    $steps['Area / kota / dist channel'] = fn() => $this->processTujuanFields();
                }
                if ($this->doExtras()) {
                    $steps['Tanggal gudang'] = fn() => $this->processGudang();
                }
                $steps['Kapasitas dari tarif'] = fn() => $this->recalcTarifCapacity($shipments);
                if ($this->doPerDo()) {
                    $steps['Kirim kontribusi & biaya'] = fn() => $this->recalcBiayaKontribusi();
                }
                $steps['CR, hasil kubik/tonase'] = fn() => $this->recalcShipments($shipments);
                $steps['Menyusun laporan']       = fn() => $this->buildReport($shipments);

                foreach ($steps as $name => $step) {
                    try {
                        $step();
                    } catch (\Throwable $e) {
                        $this->stepErrors[] = "{$name}: " . $this->friendlyError($e->getMessage());
                        logger()->error("UPDATE IMPORT {$name} GAGAL", [
                            'mode' => $this->mode, 'error' => $e->getMessage(), 'line' => $e->getLine(),
                        ]);
                    }
                }
            },
        ];
    }

    // ================= MAIN =================

        public function collection(Collection $rows)
    {
        $koreksi = $this->doKoreksi();
        $perDo   = $this->doPerDo();
        $extras  = $this->doExtras();

        foreach ($rows as $i => $row) {

            $this->rowNo = ((int) $i) + 2;   // baris 1 = header

            $noShipment = $this->cleanText($this->pick($row, ['no_shipment', 'nomer_shipment']));

            if (empty($noShipment)) {
                $this->generalSkipped++;
                $this->pgiSkipped++;
                $this->qtySkipped++;
                $this->kubikTonaseSkipped++;
                $this->noteRow(
                    'skipped', null,
                    $this->cleanText($this->pick($row, ['tujuan', 'sold_to_party_name'])),
                    $this->cleanText($row['no_do'] ?? null),
                    [], ['No Shipment kosong / header kolom no_shipment tidak terbaca']
                );
                continue;
            }

            $noShipment = (string) $noShipment;
            if (!isset($this->snap[$noShipment])) $this->takeSnapshot($noShipment);
            $this->touchedShipments[$noShipment] = true;

            if ($extras) {
                $this->collectGudang($row, $noShipment);

                $pool = $this->parseNumber($this->pick($row, ['biaya_kirim', 'biaya_kirim_rp', 'kirim_kontribusi']));
                if ($pool !== null && $pool > 0) {
                    if (isset($this->groupBiaya[$noShipment]) && abs($this->groupBiaya[$noShipment] - $pool) > 0.005) {
                        $this->biayaSkipped[] = "[peringatan] {$noShipment} (nilai kirim_kontribusi berbeda antar baris, dipakai yang terakhir: {$pool})";
                        $this->shipReport[$noShipment]['warn_pool'] =
                            "Biaya 1 mobil di Excel berbeda antar baris, dipakai yang terakhir ({$pool})";
                    }
                    $this->groupBiaya[$noShipment] = $pool;
                }
            }

            $tujuan = $this->cleanText($this->pick($row, ['tujuan', 'sold_to_party_name']));
            $noDoRaw = $this->cleanText($row['no_do'] ?? null);

            if (empty($tujuan)) {
                if ($perDo && $this->hasPerDoData($row)) {
                    $this->generalSkipped++;
                    $this->generalAmbiguous[] = "{$noShipment} (tujuan kosong, data DO dilewati)";
                    $this->noteRow('skipped', $noShipment, null, $noDoRaw, [], [
                        'Tujuan kosong → data DO tidak bisa dicocokkan (koreksi, PGI, dan biaya shipment tetap diproses)',
                    ]);
                }
                if ($koreksi) {
                    $this->collectShared($row, $noShipment);
                }
            } else {
                if ($perDo) {
                    $this->shipmentTujuan[$noShipment][strtolower($tujuan)] = true;
                }
                if ($koreksi) {
                    $this->collectShared($row, $noShipment);
                    $this->collectTujuanFields($row, $noShipment, $tujuan);
                }
                if ($perDo) {
                    try {
                        $this->processGeneral($row, $noShipment, $tujuan);
                    } catch (\Throwable $e) {
                        $this->generalAmbiguous[] = "{$noShipment} - {$tujuan} (ERROR: " . mb_substr($e->getMessage(), 0, 120) . ')';
                        $this->noteRow('failed', $noShipment, $tujuan, $noDoRaw, [], [$this->friendlyError($e->getMessage())]);
                        logger()->error('UPDATE IMPORT GAGAL PER BARIS', [
                            'row' => $this->rowNo, 'mode' => $this->mode, 'no_shipment' => $noShipment,
                            'tujuan' => $tujuan, 'error' => $e->getMessage(), 'line' => $e->getLine(),
                        ]);
                    }
                }
            }

            // ACT PGI DATE (kunci: no_shipment) - hanya mode semua
            if ($extras) {
                $pgiRaw  = $row['act_pgi_date'] ?? null;
                $pgiDate = $this->convertDate($pgiRaw);

                if ($pgiDate !== null && !isset($this->pgiProcessed[$noShipment])) {
                    $exists = LogistikPengiriman::where('no_shipment', $noShipment)->exists();

                    if (!$exists) {
                        $this->pgiNotFound[] = $noShipment;
                        $this->shipReport[$noShipment]['pgi'] = ['ok' => false, 'alasan' => 'Shipment tidak ada di database'];
                    } else {
                        $oldPgi   = LogistikPengiriman::where('no_shipment', $noShipment)->value('act_pgi_date');
                        $affected = LogistikPengiriman::where('no_shipment', $noShipment)
                            ->update(['act_pgi_date' => $pgiDate]);

                        if ($affected > 0) {
                            $this->pgiUpdated += $affected;
                            $this->chg($noShipment, 'Act PGI Date', $oldPgi, $pgiDate);
                        }
                        $this->shipReport[$noShipment]['pgi'] = [
                            'ok' => true,
                            'tanggal' => date('d-m-Y', strtotime($pgiDate)),
                            'alasan' => $affected > 0 ? "{$affected} baris diupdate" : 'Sudah sama, tidak berubah',
                        ];
                    }
                    $this->pgiProcessed[$noShipment] = true;
                } elseif ($pgiDate === null) {
                    $this->pgiSkipped++;
                    if (!isset($this->shipReport[$noShipment]['pgi'])) {
                        $blank = $this->isBlank($pgiRaw);
                        $this->shipReport[$noShipment]['pgi'] = [
                            'ok' => $blank ? null : false,
                            'alasan' => $blank
                                ? 'Tidak ada Act PGI Date di Excel (tidak diubah)'
                                : "Isi '{$pgiRaw}' tidak terbaca sebagai tanggal",
                        ];
                    }
                }
            }
        }
    }
    /** sumber nilai Excel untuk sebuah kolom (dengan alias header) */
    private function src($row, string $col)
    {
        $v = $this->cleanText($this->pick($row, self::SOURCE_ALIASES[$col] ?? [$col]));

        return $col === 'route' ? $this->applyRouteAlias($v) : $v;
    }

    /** ekpedisi/route/mobil dari Excel per shipment (nilai pertama yang terisi) */
    private function collectShared($row, string $sh): void
    {
        foreach (self::OVERWRITE_SHIPMENT as $col) {
            $v = $this->src($row, $col);
            if ($v !== null) {
                $this->shipmentShared[$sh][$col] ??= $v;
            }
        }
    }

    /** area/kota/dist_channel dari Excel per shipment + tujuan (nilai pertama yang terisi) */
    private function collectTujuanFields($row, string $sh, string $tujuan): void
    {
        foreach (self::OVERWRITE_TUJUAN as $col) {
            $v = $this->src($row, $col);
            if ($v !== null) {
                $this->tujuanShared[$sh][$tujuan][$col] ??= $v;
            }
        }
    }

    private function isBlank($v): bool
    {
        return $v === null || trim((string) $v) === '';
    }

    /** apakah baris membawa data per DO yang butuh tujuan untuk menentukan barisnya */
    private function hasPerDoData($row): bool
    {
        return $this->pick($row, self::PER_DO_HEADERS) !== null;
    }

    // ================= KOREKSI DATA: Excel menang, PER KOLOM =================

    /**
     * Update 1 kolom hanya pada baris yang nilainya BEDA (atau masih kosong/NULL).
     * Kolom yang sama tidak disentuh, dan updated_at hanya berubah kalau memang ada perubahan.
     * Nama kolom hanya berasal dari konstanta di atas (bukan input user), jadi aman di raw query.
     */
    private function updateIfDifferent(array $where, string $col, $new): int
    {
        if ($new === null || !$this->hasCol($col)) {
            return 0;
        }

        $q = DB::table(self::TABLE);
        foreach ($where as $k => $v) {
            $q->where($k, $v);
        }

        $cmp = self::CASE_SENSITIVE
            ? "BINARY TRIM(`{$col}`) <> BINARY ?"
            : "TRIM(`{$col}`) <> ?";

        $q->where(function ($q) use ($col, $cmp, $new) {
            $q->whereNull($col)->orWhereRaw($cmp, [$new]);
        });

           $payload = [$col => $new];
        if ($this->hasUpdatedAt) {
            $payload['updated_at'] = now();
        }

        $old      = (clone $q)->value($col);   // nilai lama pertama yang berbeda
        $affected = $q->update($payload);

        if ($affected > 0) {
            $this->changedCols[$col] = ($this->changedCols[$col] ?? 0) + $affected;

            if (isset($where['no_shipment'])) {
                $prefix = isset($where['tujuan']) ? $where['tujuan'] . ' | ' : '';
                $this->chg((string) $where['no_shipment'], $prefix . ucfirst($col), $old, $new);
            }
        }

        return $affected;
    }

    /** ekpedisi / route / mobil: per shipment, tiap kolom dibandingkan sendiri-sendiri */
    private function processShipmentFields(): void
    {
        foreach ($this->shipmentShared as $sh => $vals) {
            foreach ($vals as $col => $v) {
                $affected = $this->updateIfDifferent(['no_shipment' => (string) $sh], $col, $v);

                // ekpedisi / route / mobil berubah -> kubikasi & tonase diambil ulang dari tarif
                if ($affected > 0) {
                    $this->capacityRefresh[(string) $sh] = true;
                }
            }
        }
    }

    /** area / kota / dist_channel: per shipment + tujuan, tiap kolom dibandingkan sendiri-sendiri */
    private function processTujuanFields(): void
    {
        foreach ($this->tujuanShared as $sh => $byTujuan) {
            foreach ($byTujuan as $tujuan => $vals) {
                foreach ($vals as $col => $v) {
                    $this->updateIfDifferent(
                        ['no_shipment' => (string) $sh, 'tujuan' => (string) $tujuan],
                        $col,
                        $v
                    );
                }
            }
        }
    }

    // ================= UPSERT PER DO =================

    private function processGeneral($row, string $noShipment, string $tujuan): void
    {
        $noDo = $this->cleanText($row['no_do'] ?? null);
        $qty  = $this->parseNumber($this->pick($row, ['total_do_qty_car', 'sum_of_qty_do']));

        // field per DO (kubik & tonase apa adanya)
        $perDo = [
            'sales_document'     => $this->cleanText($row['sales_document'] ?? null),
            'customer_reference' => $this->cleanText($row['customer_reference'] ?? null),
            'contract_end_date'  => $this->convertDateUs($row['contract_end_date'] ?? null),
            'no_do'              => $noDo,
            'nilai_muatan'       => $this->parseNumber($this->pick($row, ['nilai_muatan_rp', 'nilai_muatan', 'sum_of_nilai_do'])),
            'total_do_qty_car'   => $qty !== null ? (int) round($qty) : null,
            'total_kubik'        => $this->parseNumber($this->pick($row, ['total_kubik', 'sum_of_kubikasi2'])),
            'total_tonase'       => $this->parseNumber($this->pick($row, ['total_tonase', 'sum_of_tonase3'])),
        ];

        // field milik shipment / tujuan (hanya kolom yang ada di tabel)
        $shared = [];
        foreach (array_merge(self::OVERWRITE_SHIPMENT, self::FILL_IF_EMPTY) as $col) {
            if ($this->hasCol($col)) {
                $shared[$col] = $this->src($row, $col);
            }
        }

        $base = DB::table(self::TABLE)
            ->where('no_shipment', $noShipment)
            ->where('tujuan', $tujuan);

        // cari baris DO ini
        if ($noDo !== null) {
            $existing = (clone $base)->where('no_do', $noDo)->first()
                // baris lama yang no_do-nya masih kosong dipakai untuk DO pertama
                ?? (clone $base)->where(fn($q) => $q->whereNull('no_do')->orWhere('no_do', ''))
                ->orderBy('id')->first();
        } else {
                      if ((clone $base)->count() > 1) {
                $this->generalAmbiguous[] = "{$noShipment} - {$tujuan} (no_do kosong, banyak baris)";
                $this->generalSkipped++;
                $this->noteRow('skipped', $noShipment, $tujuan, null, [], ['No DO kosong dan tujuan ini punya banyak baris → tidak bisa ditentukan DO yang mana']);
                return;
            }
            $existing = (clone $base)->first();
        }

        // ===== UPDATE =====
        if ($existing) {
            $payload = [];

            foreach ($perDo as $col => $new) {
                if ($new === null) continue;
                if (!$this->valuesEqual($existing->{$col} ?? null, $new)) {
                    $payload[$col] = $new;
                }
            }

            // field lain: hanya isi kalau di DB masih kosong.
            // ekpedisi/route/mobil -> processShipmentFields; area/kota/dist_channel -> processTujuanFields
            // Mode 'do' tidak menyentuh kolom-kolom ini sama sekali.
            if ($this->mode !== self::MODE_DO) {
                foreach (self::FILL_IF_EMPTY as $col) {
                    if (in_array($col, self::OVERWRITE_TUJUAN, true)) continue;

                    $new = $shared[$col] ?? null;
                    if ($new !== null && $this->isBlank($existing->{$col} ?? null)) {
                        $payload[$col] = $new;
                    }
                }
            }

            if (isset($payload['total_kubik'])) $this->kubikChanged[$noShipment] = true;
            if (isset($payload['total_do_qty_car'])) $this->qtyUpdated++;
            if (isset($payload['total_kubik']) || isset($payload['total_tonase'])) $this->kubikTonaseUpdated++;

                    if (!empty($payload)) {
                $changes = [];
                foreach ($payload as $col => $new) {
                    $old = $existing->{$col} ?? null;
                    $changes[] = [
                        'kolom' => $col,
                        'lama'  => $this->isBlank($old) ? null : trim((string) $old),
                        'baru'  => (string) $new,
                    ];
                }

                if ($this->hasUpdatedAt) $payload['updated_at'] = now();
                DB::table(self::TABLE)->where('id', $existing->id)->update($payload);
                $this->generalUpdated++;

                foreach ($changes as $ch) {
                    $this->chg($noShipment, "{$tujuan} | DO " . ($noDo ?? '-') . ' | ' . $ch['kolom'], $ch['lama'], $ch['baru']);
                }
                $this->noteRow('updated', $noShipment, $tujuan, $noDo, $changes, ['Data DO diperbarui']);
            } else {
                $this->generalUnchanged++;
                $this->noteRow('unchanged', $noShipment, $tujuan, $noDo);
            }
            return;
        }

        // ===== INSERT DO BARU =====
        $sibling = (clone $base)->orderBy('id')->first();
        $now     = now();

        if ($sibling) {
            // tujuan sudah ada -> salin data shipment (tanggal, gudang, driver, dst) dari baris saudara,
            // supaya grup shipment + tujuan tetap seragam, lalu timpa field per DO
            // kolom generated (selesai_gudang, dll) dibuang, MySQL yang mengisi sendiri
            $new = array_diff_key((array) $sibling, array_flip($this->generatedCols()));
            foreach (
                [
                    'id',
                    'created_at',
                    'updated_at',
                    'sales_document',
                    'customer_reference',
                    'contract_end_date',
                    'no_do',
                    'nilai_muatan',
                    'total_do_qty_car',
                    'total_kubik',
                    'total_tonase',
                    'kirim_kontribusi',
                    'hasil_kubik',
                    'hasil_tonase',
                    'cr',
                ] as $k
            ) {
                unset($new[$k]);
            }

            // mode 'do': field shipment/tujuan murni disalin dari baris saudara, tidak ditimpa Excel
            $sharedForInsert = $this->mode === self::MODE_DO ? [] : $shared;

            $new = array_merge($new, array_filter($sharedForInsert + $perDo, fn($v) => $v !== null));

            if ($this->hasCreatedAt) $new['created_at'] = $now;
            if ($this->hasUpdatedAt) $new['updated_at'] = $now;

            DB::table(self::TABLE)->insert($new);
        } else {
            $fromExcel = array_filter(
                ['no_shipment' => $noShipment, 'tujuan' => $tujuan, 'create_tgl' => Carbon::now()]
                    + $shared + $perDo,
                fn($v) => $v !== null
            );

            // isi Excel menang; master hanya mengisi yang kosong
            // (pastikan 'kota' ada di $fillable model LogistikPengiriman)
            LogistikPengiriman::create($fromExcel + $this->masterAttributes($tujuan));
        }

        $this->capacityRefresh[$noShipment] = true;
        if ($perDo['total_kubik'] !== null) $this->kubikChanged[$noShipment] = true;
        if ($perDo['total_do_qty_car'] !== null) $this->qtyUpdated++;
        if ($perDo['total_kubik'] !== null || $perDo['total_tonase'] !== null) $this->kubikTonaseUpdated++;

             $this->generalCreated++;

        $created = [];
        foreach ($perDo as $col => $v) {
            if ($v !== null) $created[] = ['kolom' => $col, 'lama' => null, 'baru' => (string) $v];
        }
        $this->noteRow('created', $noShipment, $tujuan, $noDo, $created, [
            $sibling
                ? 'DO baru di tujuan yang sudah ada (data shipment disalin dari baris saudaranya)'
                : 'Shipment/tujuan baru, dibuat dari Excel + master tujuan',
        ]);
        foreach ($created as $ch) {
            $this->chg($noShipment, "{$tujuan} | DO " . ($noDo ?? '-') . ' | ' . $ch['kolom'] . ' (baru)', null, $ch['baru']);
        }
    }

    // ================= GUDANG =================

    /** planning / tiba / keluar gudang dari Excel per shipment (nilai terisi pertama) */
    private function collectGudang($row, string $sh): void
    {
        foreach ($this->gudangCols as $col) {
            $v = $this->convertDateTime($row[$col] ?? null);
            if ($v !== null) {
                $this->shipmentGudang[$sh][$col] ??= $v;
            }
        }
    }

    /** Excel menang kalau terisi; sel kosong tidak menimpa data lama. Berlaku ke semua baris shipment. */
    private function processGudang(): void
    {
        foreach ($this->shipmentGudang as $sh => $vals) {
            if (!$vals) continue;

            $payload = $vals;
            if ($this->hasUpdatedAt) $payload['updated_at'] = now();

            $affected = DB::table(self::TABLE)
                ->where('no_shipment', (string) $sh)
                ->where(function ($q) use ($vals) {
                    foreach ($vals as $col => $v) {
                        $q->orWhereNull($col)->orWhere($col, '!=', $v);
                    }
                })
                ->update($payload);

            $this->gudangUpdated += $affected;
        }
    }

    /** tanggal + jam (d/m/Y H:i, Y-m-d H:i:s, serial Excel) -> "Y-m-d H:i:s" */
    private function convertDateTime($value): ?string
    {
        if ($value === null || $value === '' || $value == '-') return null;

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_numeric($value)) {
            if ((float) $value < 1) return null;
            return Date::excelToDateTimeObject($value)->format('Y-m-d H:i:s');
        }

        $v = trim((string) $value);
        if ($v === '' || stripos($v, 'blank') !== false) return null;

        // d/m/Y atau d-m-Y (+ jam) -> Y-m-d
        if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})(.*)$#', $v, $m)) {
            $v = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]) . $m[4];
        }

        $ts = strtotime($v);
        return $ts ? date('Y-m-d H:i:s', $ts) : null;
    }

    // ================= RECALC SETELAH IMPORT =================

    /** kubikasi & tonase dari tarif (nama ekspedisi/mobil TIDAK diubah ke master) */
       private function recalcTarifCapacity(array $shipments): void
    {
        foreach (array_chunk($shipments, 500) as $chunk) {
            $rows = DB::table(self::TABLE)
                ->select('id', 'no_shipment', 'ekpedisi', 'route', 'mobil', 'kubikasi', 'tonase')
                ->whereIn('no_shipment', $chunk)
                ->get();

            foreach ($rows as $r) {
                $ns = (string) $r->no_shipment;

                $refresh = isset($this->capacityRefresh[$ns])
                    || $this->isBlank($r->kubikasi)
                    || $this->isBlank($r->tonase);
                if (!$refresh) continue;

                $tarif = $this->findTarif($this->applyRouteAlias($r->route), $r->ekpedisi, $r->mobil);

                if (!$tarif) {
                    if (($this->shipReport[$ns]['kapasitas']['ok'] ?? null) !== true) {
                        $this->shipReport[$ns]['kapasitas'] = [
                            'ok' => false,
                            'alasan' => 'Tarif tidak ketemu: ' . $this->lastTarifMiss,
                        ];
                    }
                    continue;
                }

                $kub = $this->parseNumber($tarif->kubikasi ?? null);
                $ton = $this->parseNumber($tarif->tonase ?? null);
                $payload = array_filter(['kubikasi' => $kub, 'tonase' => $ton], fn($v) => $v !== null);

                if ($payload) {
                    $this->chg($ns, 'Kubikasi (kapasitas)', $r->kubikasi, $kub);
                    $this->chg($ns, 'Tonase (kapasitas)',   $r->tonase, $ton);

                    DB::table(self::TABLE)->where('id', $r->id)->update($payload);
                    $this->shipReport[$ns]['kapasitas'] = [
                        'ok' => true,
                        'alasan' => "Dari tarif ({$tarif->ekpedisi} | {$tarif->route} | {$tarif->mobil})",
                    ];
                }
            }
        }
    }

    /**
     * kirim_kontribusi per DO = biaya 1 mobil x total_kubik DO / SUM total_kubik shipment
     * biaya_kirim per tujuan  = SUM kirim_kontribusi DO di tujuan itu
     */
     private function recalcBiayaKontribusi(): void
    {
        foreach ($this->groupBiaya as $sh => $pool) {
            $this->distributeBiaya((string) $sh, (float) $pool, 'excel');
        }

        $need = array_diff(
            array_map('strval', array_keys($this->kubikChanged)),
            array_map('strval', array_keys($this->groupBiaya))
        );

        foreach ($need as $sh) {
            $pool = (float) DB::table(self::TABLE)
                ->where('no_shipment', $sh)
                ->select('tujuan', DB::raw('MAX(COALESCE(biaya_kirim,0)) AS b'))
                ->groupBy('tujuan')
                ->get()
                ->sum('b');

            if ($pool > 0) {
                $this->distributeBiaya($sh, $pool, 'database');
            } else {
                $this->shipReport[$sh]['kontribusi'] = [
                    'ok' => false,
                    'alasan' => 'Total kubik berubah, tapi tidak ada biaya kirim di Excel maupun di database → kontribusi tidak bisa dihitung',
                ];
            }
        }
    }

    private function distributeBiaya(string $sh, float $pool, string $sumber = 'excel'): void
    {
        $sel = ['id', 'tujuan', 'total_kubik', 'no_do'];
        if ($this->hasKirimKontribusi) $sel[] = 'kirim_kontribusi as kk_old';

        $rows = DB::table(self::TABLE)->select($sel)
            ->where('no_shipment', $sh)->orderBy('id')->get()->values();

        if ($rows->isEmpty()) {
            $this->biayaSkipped[] = $sh;
            $this->shipReport[$sh]['kontribusi'] = ['ok' => false, 'pool' => $pool, 'alasan' => 'Shipment tidak ada di database'];
            return;
        }

        $excel = $this->shipmentTujuan[$sh] ?? null;
        if ($excel !== null) {
            $missing = $rows->pluck('tujuan')->unique()
                ->filter(fn($t) => !isset($excel[strtolower((string) $t)]))
                ->values()->all();

            if ($missing) {
                $list = implode('; ', array_map('strval', $missing));
                $this->biayaSkipped[] = $sh . ' (tujuan tidak ada di Excel: ' . $list . ')';
                $this->shipReport[$sh]['kontribusi'] = [
                    'ok' => false, 'pool' => $pool,
                    'alasan' => "DIBATALKAN: tujuan ada di database tapi tidak ada di Excel → {$list}. Biaya hanya dibagi kalau SEMUA tujuan shipment ada di file.",
                ];
                return;
            }
        }

        $totalKubik = (float) $rows->sum('total_kubik');
        $n          = $rows->count();

        $lastIdx = $n - 1;
        if ($totalKubik > 0) {
            foreach ($rows as $i => $r) {
                if ((float) ($r->total_kubik ?? 0) > 0) $lastIdx = $i;
            }
        }

        $remaining = $pool;
        $perTujuan = [];

        foreach ($rows as $i => $r) {
            $share = $totalKubik > 0 ? ((float) ($r->total_kubik ?? 0)) / $totalKubik : 1 / $n;
            $val   = ($i === $lastIdx) ? round($remaining, 2) : round($pool * $share, 2);
            $remaining -= $val;

            if ($this->hasKirimKontribusi) {
                $this->chg($sh, "{$r->tujuan} | DO " . ($r->no_do ?: '-') . ' | Kirim kontribusi', $r->kk_old ?? null, $val);
                DB::table(self::TABLE)->where('id', $r->id)->update(['kirim_kontribusi' => $val]);
                $this->kontribusiRowsUpdated++;
            }

            $t = (string) $r->tujuan;
            $perTujuan[$t]['sum']   = ($perTujuan[$t]['sum'] ?? 0) + $val;
            $perTujuan[$t]['ids'][] = $r->id;
        }

        foreach ($perTujuan as $t) {
            DB::table(self::TABLE)->whereIn('id', $t['ids'])->update(['biaya_kirim' => round($t['sum'], 2)]);
        }

        $this->biayaKirimUpdated++;

        $this->shipReport[$sh]['kontribusi'] = [
            'ok'     => true,
            'pool'   => $pool,
            'sumber' => $sumber,
            'metode' => $totalKubik > 0 ? 'dibagi sesuai porsi total kubik tiap DO' : 'total kubik 0 → dibagi rata antar DO',
            'jml_do' => $n,
            'alasan' => $this->hasKirimKontribusi ? null : 'Kolom kirim_kontribusi tidak ada di tabel, hanya biaya_kirim yang ditulis',
        ];
    }

    /** ambil nilai pertama yang terisi dari beberapa kemungkinan header */
    private function pick($row, array $keys)
    {
        foreach ($keys as $k) {
            if (isset($row[$k]) && $row[$k] !== '' && $row[$k] !== '-') {
                return $row[$k];
            }
        }
        return null;
    }

    /**
     * CR            : biaya_kirim tujuan / SUM nilai_muatan tujuan x 100.
     * Hasil kubik   : per baris = total_kubik / kubikasi x 100.
     * Hasil tonase  : per baris = total_tonase / tonase x 100.
     * Pengiriman optimal: per shipment (SUM total / kapasitas >= 85%).
     */
        private function buildReport(array $shipments): void
    {
        $kk = $this->hasKirimKontribusi ? 'SUM(COALESCE(kirim_kontribusi,0))' : '0';
        $hasil = [];
        $doRows = [];

        foreach (array_chunk($shipments, 500) as $chunk) {
            $rows = DB::table(self::TABLE)->whereIn('no_shipment', $chunk)->selectRaw("
                    no_shipment AS ns, COALESCE(tujuan,'') AS tj, COUNT(*) AS jml_do,
                    SUM(COALESCE(total_kubik,0)) AS sum_kubik, SUM(COALESCE(total_tonase,0)) AS sum_tonase,
                    SUM(COALESCE(nilai_muatan,0)) AS sum_nilai, {$kk} AS sum_kk,
                    MAX(COALESCE(biaya_kirim,0)) AS biaya_kirim, MAX(COALESCE(cr,0)) AS cr,
                    MAX(kubikasi) AS kubikasi, MAX(tonase) AS tonase,
                    MAX(hasil_kubik) AS hasil_kubik, MAX(hasil_tonase) AS hasil_tonase,
                    MAX(pengiriman_optimal) AS optimal
                ")
                ->groupByRaw("no_shipment, COALESCE(tujuan,'')")
                ->get();
            foreach ($rows as $r) $hasil[(string) $r->ns][] = $r;

            $det = DB::table(self::TABLE)->whereIn('no_shipment', $chunk)
                ->selectRaw("no_shipment AS ns, COALESCE(tujuan,'') AS tj,
                             COALESCE(NULLIF(TRIM(no_do),''),'-') AS no_do,
                             COALESCE(total_kubik,0) AS kubik, " . ($this->hasKirimKontribusi ? 'COALESCE(kirim_kontribusi,0)' : '0') . " AS kk")
                ->orderBy('id')->get();
            foreach ($det as $d) $doRows[(string) $d->ns][] = $d;
        }

        foreach ($shipments as $ns) {
            $ns = (string) $ns;
            $this->diffSnapshot($ns, $hasil[$ns] ?? []);

            $rep = $this->shipReport[$ns] ?? [];
            $rep['no_shipment'] = $ns;
            $warn = [];

            if (isset($rep['warn_pool'])) { $warn[] = $rep['warn_pool']; unset($rep['warn_pool']); }

            $rep['pgi'] ??= ['ok' => null, 'alasan' => $this->doExtras()
                ? 'Tidak ada Act PGI Date di Excel (tidak diubah)'
                : 'Tidak diproses pada mode ini'];

            $tujuanRows = [];
            $sumKkAll = 0.0;
            $adaKapasitas = false;
            $sumKubik = $sumTonase = 0.0;
            $maxKub = $maxTon = 0.0;

            foreach ($hasil[$ns] ?? [] as $r) {
                $sumKkAll  += (float) $r->sum_kk;
                $sumKubik  += (float) $r->sum_kubik;
                $sumTonase += (float) $r->sum_tonase;
                $maxKub = max($maxKub, (float) $r->kubikasi);
                $maxTon = max($maxTon, (float) $r->tonase);
                if ((float) $r->kubikasi > 0 || (float) $r->tonase > 0) $adaKapasitas = true;

                $w = [];
                if ((float) $r->sum_kubik <= 0)   $w[] = 'Total kubik 0 → hasil kubik 0, biaya dibagi rata antar DO';
                if ((float) $r->kubikasi <= 0)    $w[] = 'Kubikasi (kapasitas) kosong → hasil kubik tidak terhitung';
                if ((float) $r->tonase <= 0)      $w[] = 'Tonase (kapasitas) kosong → hasil tonase tidak terhitung';
                if ($r->optimal === null)         $w[] = 'Status optimal kosong (kubikasi & tonase sama-sama kosong)';
                if ((float) $r->sum_nilai <= 0)   $w[] = 'Nilai muatan 0 → CR 0';
                if ((float) $r->biaya_kirim <= 0) $w[] = 'Biaya kirim 0 → CR 0';

                $tujuanRows[] = [
                    'tujuan' => (string) $r->tj, 'jml_do' => (int) $r->jml_do,
                    'sum_kubik' => (float) $r->sum_kubik, 'sum_tonase' => (float) $r->sum_tonase,
                    'sum_nilai' => (float) $r->sum_nilai, 'kontribusi' => (float) $r->sum_kk,
                    'biaya_kirim' => (float) $r->biaya_kirim, 'cr' => (float) $r->cr,
                    'kubikasi' => $r->kubikasi !== null ? (float) $r->kubikasi : null,
                    'tonase'   => $r->tonase !== null ? (float) $r->tonase : null,
                    'hasil_kubik'  => $r->hasil_kubik !== null ? (float) $r->hasil_kubik : null,
                    'hasil_tonase' => $r->hasil_tonase !== null ? (float) $r->hasil_tonase : null,
                    'optimal' => $r->optimal, 'warn' => $w,
                ];
                foreach ($w as $x) $warn[] = ($r->tj !== '' ? $r->tj . ': ' : '') . $x;
            }

            if (!isset($rep['kapasitas'])) {
                $rep['kapasitas'] = $adaKapasitas
                    ? ['ok' => true, 'alasan' => 'Sudah terisi sebelumnya, tidak perlu diperbarui']
                    : ['ok' => false, 'alasan' => 'Kubikasi & tonase kosong, dan tarif tidak dicari/ketemu'];
            }

            if (!isset($rep['kontribusi'])) {
                $rep['kontribusi'] = ['ok' => null, 'alasan' => $this->doPerDo()
                    ? 'Tidak dihitung ulang: tidak ada biaya kirim di Excel dan total kubik tidak berubah'
                    : 'Tidak diproses pada mode ini'];
            }

            if (($rep['kontribusi']['ok'] ?? null) === true && $this->hasKirimKontribusi) {
                $pool = (float) ($rep['kontribusi']['pool'] ?? 0);
                $rep['kontribusi']['total_db'] = round($sumKkAll, 2);
                if (abs($sumKkAll - $pool) > 1) {
                    $warn[] = 'Jumlah kirim kontribusi ' . number_format($sumKkAll, 2, ',', '.')
                        . ' ≠ biaya 1 mobil ' . number_format($pool, 2, ',', '.');
                }
            }

            // rincian kontribusi per DO
            $dl = $doRows[$ns] ?? [];
            $tot = array_sum(array_map(fn($d) => (float) $d->kubik, $dl));
            $cnt = max(1, count($dl));
            $rep['rincian'] = [
                'total_kubik' => $tot, 'jml_do' => count($dl), 'detail_total' => count($dl),
                'detail' => array_map(fn($d) => [
                    'tujuan' => (string) $d->tj, 'no_do' => (string) $d->no_do,
                    'kubik' => (float) $d->kubik,
                    'share' => $tot > 0 ? (float) $d->kubik / $tot : 1 / $cnt,
                    'kontribusi' => (float) $d->kk,
                ], array_slice($dl, 0, 80)),
            ];

            // ringkasan level shipment (dasar Optimal)
            $pctK = $maxKub > 0 ? $sumKubik / $maxKub * 100 : null;
            $pctT = $maxTon > 0 ? $sumTonase / $maxTon * 100 : null;
            $rep['ringkas'] = [
                'sum_kubik' => $sumKubik, 'sum_tonase' => $sumTonase,
                'kubikasi' => $maxKub, 'tonase' => $maxTon,
                'pct_kubik' => $pctK, 'pct_tonase' => $pctT,
                'optimal' => ($pctK !== null && $pctK >= 85) || ($pctT !== null && $pctT >= 85),
            ];

            $fail = false;
            foreach (['kontribusi', 'kapasitas', 'pgi'] as $p) {
                if (($rep[$p]['ok'] ?? null) === false) $fail = true;
            }

            $rep['perubahan'] = array_values($rep['perubahan'] ?? []);
            $rep['hasil']     = array_slice($tujuanRows, 0, 30);
            $rep['warnings']  = array_values(array_unique($warn));
            $rep['status']    = $fail ? 'gagal' : ($rep['warnings'] ? 'peringatan' : 'berhasil');

            $this->shipSummary[$rep['status']]++;
            $this->shipReport[$ns] = $rep;
        }
    }
    private function recalcShipments(array $shipments): void
    {
        foreach (array_chunk($shipments, 500) as $chunk) {
            $in       = implode(',', array_fill(0, count($chunk), '?'));
            $bindings = array_merge($chunk, $chunk);

            // ---- CR per shipment + tujuan ----
            DB::update("
                UPDATE logistik_pengiriman lp
                JOIN (
                    SELECT no_shipment, COALESCE(tujuan,'') AS tj,
                           SUM(COALESCE(nilai_muatan,0)) AS sum_nilai
                    FROM logistik_pengiriman
                    WHERE no_shipment IN ($in)
                    GROUP BY no_shipment, COALESCE(tujuan,'')
                ) g ON lp.no_shipment = g.no_shipment AND COALESCE(lp.tujuan,'') = g.tj
                SET lp.cr = IF(g.sum_nilai <= 0, 0,
                               ROUND(COALESCE(lp.biaya_kirim,0) / g.sum_nilai * 100, 4))
                WHERE lp.no_shipment IN ($in)
            ", $bindings);

                      // ---- HASIL KUBIK / TONASE per TUJUAN + OPTIMAL per SHIPMENT ----
            DB::update("
                UPDATE logistik_pengiriman lp
                JOIN (
                    SELECT no_shipment, COALESCE(tujuan,'') AS tj,
                           SUM(COALESCE(total_kubik, 0))  AS t_kubik,
                           SUM(COALESCE(total_tonase, 0)) AS t_tonase
                    FROM logistik_pengiriman
                    WHERE no_shipment IN ($in)
                    GROUP BY no_shipment, COALESCE(tujuan,'')
                ) t ON lp.no_shipment = t.no_shipment AND COALESCE(lp.tujuan,'') = t.tj
                JOIN (
                    SELECT no_shipment,
                           SUM(COALESCE(total_kubik, 0))  AS sum_kubik,
                           SUM(COALESCE(total_tonase, 0)) AS sum_tonase,
                           MAX(kubikasi) AS kubikasi,
                           MAX(tonase)   AS tonase
                    FROM logistik_pengiriman
                    WHERE no_shipment IN ($in)
                    GROUP BY no_shipment
                ) x ON lp.no_shipment = x.no_shipment
                SET
                    lp.hasil_kubik = CASE
                        WHEN x.kubikasi > 0 THEN ROUND(t.t_kubik / x.kubikasi * 100, 2)
                        ELSE lp.hasil_kubik
                    END,
                    lp.hasil_tonase = CASE
                        WHEN x.tonase > 0 THEN ROUND(t.t_tonase / x.tonase * 100, 2)
                        ELSE lp.hasil_tonase
                    END,
                    lp.pengiriman_optimal = CASE
                        WHEN (x.kubikasi > 0 AND (x.sum_kubik  / x.kubikasi * 100) >= 85)
                          OR (x.tonase   > 0 AND (x.sum_tonase / x.tonase   * 100) >= 85) THEN 'OPTIMAL'
                        WHEN x.kubikasi > 0 OR x.tonase > 0 THEN 'TIDAK OPTIMAL'
                        ELSE lp.pengiriman_optimal
                    END
                WHERE lp.no_shipment IN ($in)
            ", array_merge($chunk, $chunk, $chunk));
            // ---- OPTIMAL PER CUSTOMER (per baris) ----
            if ($this->hasOptimalCustomer) {
                DB::update("
                    UPDATE logistik_pengiriman lp
                    SET lp.pengiriman_optimal_customer = CASE
                        WHEN COALESCE(lp.hasil_kubik, 0)  >= 85
                          OR COALESCE(lp.hasil_tonase, 0) >= 85 THEN 'OPTIMAL'
                        WHEN lp.hasil_kubik IS NOT NULL
                          OR lp.hasil_tonase IS NOT NULL THEN 'TIDAK OPTIMAL'
                        ELSE NULL
                    END
                    WHERE lp.no_shipment IN ($in)
                ", $chunk);
            }

            // ---- REASON OPTIMAL CUSTOMER (otomatis hanya kalau kosong) ----
            if ($this->hasReasonOptimalCustomer && $this->hasOptimalCustomer) {
                DB::update("
                    UPDATE logistik_pengiriman lp
                    SET lp.reason_optimal_customer = CONCAT(
                        'Isi kubik ', COALESCE(lp.hasil_kubik, 0),
                        '%, tonase ', COALESCE(lp.hasil_tonase, 0),
                        '% (di bawah 85%)'
                    )
                    WHERE lp.no_shipment IN ($in)
                      AND lp.pengiriman_optimal_customer = 'TIDAK OPTIMAL'
                      AND NULLIF(TRIM(lp.reason_optimal_customer), '') IS NULL
                ", $chunk);
            }
        }
    }

    // ================= TARIF LOOKUP (sama dengan LogistikImport) =================

    private function applyRouteAlias(?string $route): ?string
    {
        if ($route === null || $route === '') return $route;

        return self::ROUTE_ALIASES[$this->normalize($route)] ?? $route;
    }

    private function normalize(?string $value): string
    {
        $value = (string) $value;
        $value = str_replace("\xC2\xA0", ' ', $value);
        $value = preg_replace('/\s*-\s*/', '-', $value);
        $value = preg_replace('/\s+/', ' ', trim($value));
        return strtolower($value);
    }

    private function normalizeMobil(?string $value): string
    {
        $value = str_replace("\xC2\xA0", ' ', (string) $value);
        return strtolower(preg_replace('/\s+/', ' ', trim($value)));
    }

    /** huruf kecil, buang badan usaha di depan (PT/CV/UD/PD), buang spasi, titik, tanda baca */
    private function ekspedisiKey(?string $v): string
    {
        $k = strtolower($this->normalize($v));
        $k = preg_replace('/^(pt|cv|ud|pd)\b[\s\.]*/', '', $k);
        return preg_replace('/[^a-z0-9]+/', '', $k);
    }

    /** cari nama ekspedisi di master (khusus route ini) yang paling mirip dengan nama di data */
    private function resolveEkspedisiName(?string $name, $candidates): ?string
    {
        $key = $this->ekspedisiKey($name);
        if ($key === '') return null;

        if (isset(self::EKSPEDISI_ALIASES[$key])) {
            return self::EKSPEDISI_ALIASES[$key];
        }

        $best = null;
        $bestScore = 0.0;
        $second = 0.0;

        foreach ($candidates->pluck('ekpedisi')->filter()->unique() as $master) {
            $mk = $this->ekspedisiKey($master);
            if ($mk === '') continue;

            if ($mk === $key) return $master;

            similar_text($key, $mk, $pct);
            $score = $pct / 100;

            if (
                min(strlen($key), strlen($mk)) >= 6
                && (str_contains($mk, $key) || str_contains($key, $mk))
            ) {
                $score = max($score, 0.9);
            }

            if ($score > $bestScore) {
                $second = $bestScore;
                $bestScore = $score;
                $best = $master;
            } elseif ($score > $second) {
                $second = $score;
            }
        }

        return ($best !== null && $bestScore >= 0.85 && ($bestScore - $second) >= 0.05) ? $best : null;
    }

    private function findTarif(?string $route, ?string $ekpedisi, ?string $mobil)
    {
        $mobilKey   = $this->normalizeMobil($mobil);
        $routeKey   = $this->normalize($route);
        $candidates = self::$tarifByRoute[$routeKey] ?? null;

        if (!$candidates || $mobilKey === '' || $this->ekspedisiKey($ekpedisi) === '') {
            $why = !$candidates ? 'route tidak ada di tabel tarif' : ($mobilKey === '' ? 'mobil kosong' : 'ekpedisi kosong');
            $this->lastTarifMiss = "{$ekpedisi} | {$route} | {$mobil} [{$why}]";
            return null;
        }

        $cacheKey = $routeKey . '|' . $ekpedisi;
        if (!array_key_exists($cacheKey, $this->ekspedisiResolved)) {
            $this->ekspedisiResolved[$cacheKey] = $this->resolveEkspedisiName($ekpedisi, $candidates);
        }

        $master = $this->ekspedisiResolved[$cacheKey];
        $found  = null;

        if ($master !== null) {
            $found = $candidates->first(
                fn($t) =>
                $t->ekpedisi === $master
                    && str_starts_with($this->normalizeMobil($t->mobil), $mobilKey)
            );
        }

        if (!$found) {
                        $this->lastTarifMiss = "{$ekpedisi} | {$route} | {$mobil} [ekspedisi/mobil tidak cocok]";
            $key = "{$ekpedisi} | {$route} | {$mobil}";
            if (!in_array($key, $this->tarifNotFound, true)) {
                $this->tarifNotFound[] = $key;
            }
        }

        return $found;
    }

    /** Bandingkan nilai lama vs baru, toleran terhadap tipe data. */
    private function valuesEqual($old, $new): bool
    {
        if ($old === null && $new === null) {
            return true;
        }
        if ($old === null || $new === null) {
            return false;
        }
        if (is_numeric($old) && is_numeric($new)) {
            return abs((float) $old - (float) $new) < 0.0001;
        }
        return trim((string) $old) === trim((string) $new);
    }

    // ================= HELPERS =================

    /** parser angka: Rp, 76,559,246 / 76.559.246,5 / 12,5 */
    private function parseNumber($value): ?float
    {
        if ($value === null) return null;
        if (is_int($value) || is_float($value)) return (float) $value;

        $s = trim(str_ireplace(['Rp', ' ', '%'], '', (string) $value));
        if ($s === '' || $s === '-') return null;

        if (preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $s)) {
            $s = str_replace(',', '', $s);
        } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $s)) {
            $s = str_replace(['.', ','], ['', '.'], $s);
        } elseif (preg_match('/^-?\d+,\d+$/', $s)) {
            $s = str_replace(',', '.', $s);
        } else {
            $s = str_replace(',', '', $s);
        }

        return is_numeric($s) ? (float) $s : null;
    }

    private function cleanText($value)
    {
        if ($value === null || $value === '' || $value == '-') return null;

        if (is_float($value) && floor($value) == $value && abs($value) < 1e15) {
            return (string) (int) $value;   // 4200067817.0 -> "4200067817"
        }

        $value = (string) $value;
        $value = str_replace("\xC2\xA0", ' ', $value);
        $value = preg_replace('/\s+/', ' ', trim($value));

        if ($value === '' || stripos($value, '(blank)') !== false) return null;

        return $value;
    }

    /** tanggal format d-m-Y / Y-m-d / serial Excel (untuk act_pgi_date) */
    private function convertDate($value)
    {
        if (!$value || $value == '-') return null;

        if (is_numeric($value)) {
            return Date::excelToDateTimeObject($value)->format('Y-m-d');
        }

        $timestamp = strtotime(str_replace('/', '-', trim($value)));
        return $timestamp ? date('Y-m-d', $timestamp) : null;
    }

    /** tanggal format US m/d/Y (Contract End Date), "(blank)" -> null */
    private function convertDateUs($value)
    {
        if (!$value || $value == '-' || stripos((string) $value, 'blank') !== false) return null;

        if (is_numeric($value)) {
            return Date::excelToDateTimeObject($value)->format('Y-m-d');
        }

        $v = trim((string) $value);
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $v, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[1], $m[2]);   // m/d/Y
        }

        $ts = strtotime($v);
        return $ts ? date('Y-m-d', $ts) : null;
    }
}