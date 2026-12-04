<?php

namespace App\Imports;

use App\Http\Controllers\Manager\ManagerController;
use App\Models\LogistikPengirimanPasuruan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Events\AfterImport;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * Import data pengiriman Pasuruan.
 *
 * KUNCI BARIS (1 baris = 1 DO):
 *   no_shipment_pasuruan + tujuan_pasuruan + sales_document_pasuruan
 *   (kalau sales_document kosong, dipakai no_delivery, lalu no_do)
 *
 * KALAU SEMUA ID DO KOSONG:
 *   baris ke-N di file (untuk shipment + tujuan yang sama) dicocokkan dengan
 *   baris ke-N di DB (urut id) yang sales_document-nya kosong.
 *
 * IMPORT ULANG (tidak dobel, tidak menghapus input manual):
 *   - baris belum ada            -> di-insert
 *   - baris sudah ada, sama      -> dilewati ("tidak berubah")
 *   - kolom di ALWAYS_OVERWRITE  -> diganti kalau nilai Excel beda dengan DB
 *   - kolom lain                 -> hanya diisi kalau di DB masih kosong
 *   - sel kosong di Excel tidak pernah menghapus data lama
 *
 * BIAYA KIRIM:
 *   kirim_kontribusi di Excel = biaya 1 mobil per no_shipment (dihitung 1x dari
 *   baris pertama yang terisi), dibagi ke tiap DO sesuai total_kubik.
 *   Dihitung di recalcShipments() hanya untuk shipment yang berubah.
 *
 * PERIODE:
 *   tanggal_shipment_pasuruan (date) dan periode_shipment_pasuruan (teks "MM-YYYY").
 */
class LogistikPasuruanImport implements ToCollection, WithHeadingRow, WithCalculatedFormulas, WithEvents
{
    private const TABLE       = 'logistik_pengiriman_pasuruan';
    private const TARIF_TABLE = 'tarif_pengiriman';
    private const BATCH_ROWS  = 500;

    // regex angka polos untuk kolom varchar (tanpa tanda tanya / backslash supaya aman di PDO)
    private const NUM_RE = '^[-]{0,1}[0-9]+([.][0-9]+){0,1}$';

    // nilai error Excel yang dianggap kosong
    private const ERR_VALUES = ['#VALUE!', '#N/A', '#REF!', '#DIV/0!', '#NAME?', '#NUM!', '#NULL!'];

    // alias header Excel -> nama kolom standar (selain aturan otomatis "+_pasuruan")
    private const HEADER_ALIASES = [
        'ekpedisi_pasuruan'         => 'ekspedisi_pasuruan',
        'total_do_qty_car_pasuruan' => 'total_do_pasuruan',
        'total_kubikasi_pasuruan'   => 'total_kubik_pasuruan',
        'nilai_muatan_rp_pasuruan'  => 'nilai_muatan_pasuruan',
        'via_pasuruan'              => 'via_kirim_pasuruan',
    ];

    private const SKIP_COLUMNS = ['id', 'created_at', 'updated_at'];

    // kolom hasil hitung ulang, tidak boleh diisi mentah dari Excel
    private const RECALC_COLUMNS = [
        'kirim_kontribusi_pasuruan',
        'biaya_kirim_pasuruan',
        'cr_pasuruan',
        'hasil_kubik_pasuruan',
        'hasil_tonase_pasuruan',
        'pengiriman_optimal_pasuruan',
        'pengiriman_optimal_customer_pasuruan',
        'pic_monitoring_pasuruan', 
    ];

    // kolom angka bertipe varchar: hanya diisi lewat jalur angka (bukan teks mentah)
    private const NUMERIC_TEXT_COLUMNS = [
        'kubikasi_pasuruan',
        'tonase_pasuruan',
        'total_kubik_pasuruan',
        'total_tonase_pasuruan',
    ];

    // kolom yang ditimpa kalau nilai di Excel beda dengan DB; sisanya hanya diisi kalau DB kosong
    private const ALWAYS_OVERWRITE = [
        'no_shipment_pasuruan', 'tujuan_pasuruan', 'sales_document_pasuruan',
        'no_do_pasuruan', 'no_delivery_pasuruan', 'customer_reference_pasuruan',
        'contract_end_date_pasuruan',
        'ekspedisi_pasuruan', 'route_pasuruan', 'mobil_pasuruan',
        'kubikasi_pasuruan', 'tonase_pasuruan',
        'total_kubik_pasuruan', 'total_tonase_pasuruan',
        'nilai_muatan_pasuruan', 'total_do_pasuruan',
        'area_pasuruan', 'kota_pasuruan', 'pulau_pasuruan',
        'dist_channel_pasuruan', 'kategori_ekspedisi_pasuruan',
        'tanggal_shipment_pasuruan', 'periode_shipment_pasuruan', 'pic_monitoring_pasuruan',    
    ];

    // area => transport_lead_time (hari). Dipakai kalau lead time di Excel kosong / 0.
    private const AREA_LEAD_TIME_PASURUAN = [
        'KALIMANTAN_TIMUR'    => 8,
        'PROV._MALUKU_UTARA'  => 21,
        'KALIMANTAN_SELATAN'  => 8,
        'KALIMANTAN_TENGAH'   => 8,
        'SULAWESI_TENGAH'     => 14,
        'SULAWESI_SELATAN'    => 14,
        'KALIMANTAN_UTARA'    => 8,
        'GORONTALO'           => 14,
        'SULAWESI_TENGGARA'   => 14,
        'PROV._MALUKU'        => 21,
        'PROV._PAPUA'         => 21,
        'NUSA_TENGGARA_TIMUR' => 8,
        'PAPUA_SELATAN'       => 21,
        'SULAWESI_BARAT'      => 14,
        'PAPUA_BARAT_DAYA'    => 21,
        'PAPUA_TENGAH'        => 21,
        'PAPUA_BARAT'         => 21,
        'JAWA_TIMUR'          => 1,
        'JAWA_TENGAH'         => 2,
        'JABODEBEK'           => 2,
        'PROV._BALI'          => 2,
        'YOGYAKARTA'          => 2,
        'NUSA_TENGGARA_BARAT' => 3,
        'JAWA_BARAT'          => 2,
        'SULAWESI_UTARA'      => 14,
    ];

    private static $customerMap  = null;
    private static $tarifByRoute = null;
    private static $dbColumns    = null;   // [kolom => tipe: date|int|decimal|string]
private static $tujuanAll    = null;   // semua tujuan di tujuanfillterr, tanpa filter Div
    // ===== hasil proses =====
    private int $inserted  = 0;
    private int $updated   = 0;
    private int $unchanged = 0;
    private int $skipped   = 0;
    private int $failed    = 0;
    private array $failedList      = [];
    private array $skippedRows     = [];
    private array $noLeadTime      = [];
    private array $unmatchedTujuan = [];
    private array $ignoredHeaders  = [];

    // no_shipment yang benar-benar ditambah / berubah -> dihitung ulang di AfterImport
    private array $touchedShipments = [];

    // no_shipment => [no_shipment, biaya 1 mobil]  (baris PERTAMA yang terisi)
    private array $groupBiaya = [];
    // no_shipment => true kalau angka biaya di Excel beda-beda dalam 1 shipment
    private array $biayaConflict = [];

    // urutan kemunculan baris tanpa ID DO: "no_shipment|tujuan" => jumlah baris yang sudah diproses
    private array $nullDoSeen = [];

    public function getInsertedCount(): int { return $this->inserted; }
    public function getUpdatedCount(): int { return $this->updated; }
    public function getUnchangedCount(): int { return $this->unchanged; }
    public function getImportedCount(): int { return $this->inserted + $this->updated; }
    public function getSkippedCount(): int { return $this->skipped; }
    public function getSkippedRows(): array { return $this->skippedRows; }
    public function getFailedCount(): int { return $this->failed; }
    public function getFailedList(): array { return $this->failedList; }
    public function getNoLeadTime(): array { return $this->noLeadTime; }
    public function getUnmatchedTujuan(): array { return $this->unmatchedTujuan; }
    public function getIgnoredHeaders(): array { return array_values(array_unique($this->ignoredHeaders)); }
    public function getBiayaConflict(): array { return array_map('strval', array_keys($this->biayaConflict)); }

    public function __construct()
    {
        // Master tarif: route -> kandidat (ekpedisi, mobil, kapasitas)
        if (self::$tarifByRoute === null) {
            self::$tarifByRoute = DB::table(self::TARIF_TABLE)
                ->select('ekpedisi', 'route', 'mobil', 'kubikasi', 'tonase')
                ->get()
                ->groupBy(fn($row) => $this->normalize($row->route));
        }

        // Master tujuan: WAJIB difilter Div = 'Pasuruan'
        if (self::$customerMap === null) {
            self::$customerMap = DB::table('tujuanfillterr')
                ->select('tujuan', 'dist_channel', 'transport_lead_time', 'pulau', 'area', 'kota', 'Planner', 'biaya_kuli', 'Monitoring')
                ->where('Div', 'Pasuruan')
                ->get()
                ->keyBy(fn($row) => preg_replace('/\s+/', ' ', trim(strtolower($row->tujuan))));
        }
        // Semua tujuan yang ada di master, apa pun Div-nya (hanya untuk cek "tidak ada di master")
if (self::$tujuanAll === null) {
    self::$tujuanAll = DB::table('tujuanfillterr')
        ->select('tujuan')
        ->get()
        ->mapWithKeys(fn($row) => [
            preg_replace('/\s+/', ' ', trim(strtolower((string) $row->tujuan))) => true,
        ])
        ->all();
}

        // Kolom tabel (di luar kolom generated dan SKIP_COLUMNS)
        if (self::$dbColumns === null) {
            self::$dbColumns = [];
            foreach (DB::select('SHOW COLUMNS FROM `' . self::TABLE . '`') as $c) {
                if (stripos((string) $c->Extra, 'GENERATED') !== false) continue;
                if (in_array($c->Field, self::SKIP_COLUMNS, true)) continue;
                self::$dbColumns[$c->Field] = $this->kindOf(strtolower($c->Type));
            }
        }
    }

    // ================= MAIN =================

    public function collection(Collection $rows)
    {
        DB::disableQueryLog();

        // rapikan header sekali di awal
        $prepared = [];
        foreach ($rows as $rc) {
            $prepared[] = $this->normalizeRow($rc->toArray());
        }
        unset($rows);

        // ---- PASS 1: biaya 1 mobil per no_shipment (baris pertama yang terisi) ----
        foreach ($prepared as $r) {
            $no = $this->cleanText($r['no_shipment_pasuruan'] ?? null);
            if (empty($no)) continue;

            $kk = $this->cleanDecimal($r['kirim_kontribusi_pasuruan'] ?? null);
            if ($kk !== null && $kk > 0) {
                if (isset($this->groupBiaya[$no]) && abs($this->groupBiaya[$no][1] - $kk) > 0.01) {
                    $this->biayaConflict[$no] = true;
                }
                $this->groupBiaya[$no] ??= [$no, $kk];
            }
        }

        // ---- PASS 2: simpan per DO, commit per batch (urutan baris tetap sama) ----
        foreach (array_chunk($prepared, self::BATCH_ROWS) as $chunk) {
            DB::transaction(function () use ($chunk) {
                foreach ($chunk as $row) {
                    $this->processRow($row);
                }
            });
        }

        // biaya 1 mobil di Excel beda dengan yang tersimpan -> shipment ikut dihitung ulang
        $this->markBiayaChanged();
    }

    private function processRow(array $row): void
    {
        $noShipment = $this->cleanText($row['no_shipment_pasuruan'] ?? null);

        if (empty($noShipment)) {
            $this->skipped++;

            if (count($this->skippedRows) < 50) {
                $this->skippedRows[] = [
                    'no_shipment_raw' => $row['no_shipment_pasuruan'] ?? '(kolom tidak ada)',
                    'tujuan'          => $row['tujuan_pasuruan'] ?? null,
                    'sales_document'  => $row['sales_document_pasuruan'] ?? null,
                ];
            }
            if ($this->skipped <= 30) {
                logger()->info('PASURUAN SKIP', [
                    'no_shipment_raw' => $row['no_shipment_pasuruan'] ?? '(kolom tidak ada)',
                    'tujuan'          => $row['tujuan_pasuruan'] ?? null,
                    'sales_document'  => $row['sales_document_pasuruan'] ?? null,
                ]);
            }
            return;
        }

        $tujuan = $this->cleanText($row['tujuan_pasuruan'] ?? null);

        try {
            // identitas DO: sales_document -> no_delivery -> no_do
            $doKey = $this->cleanText($this->pick($row, [
                'sales_document_pasuruan',
                'no_delivery_pasuruan',
                'no_do_pasuruan',
            ]));

            $attributes = array_filter(
                $this->buildAttributes($row, $noShipment, $tujuan),
                fn($v) => $v !== null
            );
            // hanya kolom yang benar-benar ada di tabel (forceFill tidak menyaring sendiri)
            $attributes = array_intersect_key($attributes, self::$dbColumns);

            if ($doKey !== null) {
                $attributes['sales_document_pasuruan'] = $doKey;
            }

            // default HANYA untuk baris baru
            $newDefaults = [
                'biaya_kirim_pasuruan'       => 0,
                'ketersediaan_unit_pasuruan' => 'BELUM DAPAT',
                'create_tgl_pasuruan'        => date('Y-m-d H:i:s'),
            ];

            if ($doKey !== null) {
                $model = LogistikPengirimanPasuruan::firstOrNew([
                    'no_shipment_pasuruan'    => $noShipment,
                    'tujuan_pasuruan'         => $tujuan,
                    'sales_document_pasuruan' => $doKey,
                ]);

                if ($model->exists) {
                    [$toSave, $changed] = $this->mergeExisting($model, $attributes);

                    if (!$changed) {
                        $this->unchanged++;
                        return;   // sama persis, lewati
                    }

                    $model->forceFill($toSave)->save();
                } else {
                    $model->forceFill($attributes + $newDefaults)->save();   // nilai Excel tetap menang
                }
            } else {
                $model = $this->saveWithoutDoKey($noShipment, $tujuan, $attributes, $newDefaults);

                if ($model === null) {   // baris lama tidak berubah
                    $this->unchanged++;
                    return;
                }
            }

            if ($model->wasRecentlyCreated) {
                $this->inserted++;
            } else {
                $this->updated++;
            }

            $this->touchedShipments[(string) $noShipment] = true;
        } catch (\Throwable $e) {
            $this->failed++;
            $this->failedList[] = [
                'no_shipment' => $noShipment,
                'tujuan'      => $tujuan,
                'error'       => $e->getMessage(),
                'line'        => $e->getLine(),
            ];

            logger()->error('PASURUAN IMPORT GAGAL PER BARIS', [
                'no_shipment' => $noShipment,
                'tujuan'      => $tujuan,
                'error'       => $e->getMessage(),
                'file'        => $e->getFile(),
                'line'        => $e->getLine(),
            ]);
        }
    }

    /**
     * ID DO kosong: baris ke-N di file (shipment + tujuan yang sama) dicocokkan
     * dengan baris ke-N di DB (urut id) yang sales_document-nya kosong.
     * Return: model (baru / diupdate), atau null kalau baris lama tidak berubah.
     */
    private function saveWithoutDoKey(string $noShipment, ?string $tujuan, array $attributes, array $newDefaults = [])
    {
        $k   = $noShipment . '|' . (string) $tujuan;
        $nth = $this->nullDoSeen[$k] = ($this->nullDoSeen[$k] ?? 0) + 1;

        $q = LogistikPengirimanPasuruan::where('no_shipment_pasuruan', $noShipment);

        $tujuan === null
            ? $q->whereNull('tujuan_pasuruan')
            : $q->where('tujuan_pasuruan', $tujuan);

        $q->where(fn($x) => $x->whereNull('sales_document_pasuruan')
                              ->orWhere('sales_document_pasuruan', ''));

        $existing = $q->orderBy('id')->skip($nth - 1)->take(1)->first();

        if ($existing) {
            [$toSave, $changed] = $this->mergeExisting($existing, $attributes);

            if (!$changed) return null;

            $existing->forceFill($toSave)->save();
            return $existing;
        }

        $model = new LogistikPengirimanPasuruan();
        $model->forceFill(array_merge([
            'no_shipment_pasuruan' => $noShipment,
            'tujuan_pasuruan'      => $tujuan,
        ], $newDefaults, $attributes))->save();

        return $model;
    }

    /**
     * Baris yang sudah ada:
     *  - kolom ALWAYS_OVERWRITE : ditulis kalau nilainya beda
     *  - kolom lain             : hanya diisi kalau di DB masih kosong
     * Return [kolom yang perlu ditulis, ada perubahan?]
     */
    private function mergeExisting($model, array $attrs): array
    {
        $out = [];

        foreach ($attrs as $col => $v) {
            $cur      = $model->getRawOriginal($col);
            $curEmpty = $cur === null || trim((string) $cur) === '';

            if (in_array($col, self::ALWAYS_OVERWRITE, true)) {
                if (!$this->sameValue($cur, $v, $col)) {
                    $out[$col] = $v;
                }
            } elseif ($curEmpty) {
                $out[$col] = $v;
            }
        }

        return [$out, !empty($out)];
    }

    private function sameValue($a, $b, string $col = ''): bool
    {
        $a = $a === null ? '' : trim((string) $a);
        $b = $b === null ? '' : trim((string) $b);

        if ($a === $b) return true;

        // tanggal: bandingkan bagian tanggalnya saja
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $a) && preg_match('/^\d{4}-\d{2}-\d{2}/', $b)) {
            return substr($a, 0, 10) === substr($b, 0, 10);
        }

        // angka (mis. total_kubik varchar "0.44712" vs 0.44712)
        if (is_numeric($a) && is_numeric($b)) {
            $tol = $col === 'nilai_muatan_pasuruan' ? 0.005 : 0.000001;
            return abs((float) $a - (float) $b) < $tol;
        }

        return false;
    }

    /** Biaya 1 mobil di Excel beda dengan total kontribusi tersimpan -> tandai shipment untuk dihitung ulang. */
    private function markBiayaChanged(): void
    {
        if (empty($this->groupBiaya)) return;

        $ships = array_map(fn($p) => (string) $p[0], array_values($this->groupBiaya));

        foreach (array_chunk($ships, 500) as $chunk) {
            $in   = implode(',', array_fill(0, count($chunk), '?'));
            $rows = DB::select(
                "SELECT no_shipment_pasuruan AS ns, SUM(COALESCE(kirim_kontribusi_pasuruan, 0)) AS total
                 FROM " . self::TABLE . "
                 WHERE no_shipment_pasuruan IN ($in)
                 GROUP BY no_shipment_pasuruan",
                $chunk
            );

            foreach ($rows as $r) {
                $pool = $this->groupBiaya[$r->ns][1] ?? null;
                if ($pool !== null && abs($pool - (float) $r->total) > 1.0) {
                    $this->touchedShipments[(string) $r->ns] = true;
                }
            }
        }
    }

    /**
     * Header Excel boleh "sales_document" ATAU "sales_document_pasuruan".
     * Semua key tanpa suffix otomatis dibuatkan versi "_pasuruan".
     */
    private function normalizeRow(array $row): array
    {
        foreach ($row as $k => $v) {
            if (!is_string($k) || str_ends_with($k, '_pasuruan')) continue;
            if (!array_key_exists($k . '_pasuruan', $row)) {
                $row[$k . '_pasuruan'] = $v;
            }
        }

        foreach (self::HEADER_ALIASES as $from => $to) {
            if (isset($row[$from]) && $row[$from] !== '' && (!isset($row[$to]) || $row[$to] === '')) {
                $row[$to] = $row[$from];
            }
        }

        return $row;
    }

    private function buildAttributes(array $row, string $noShipment, ?string $tujuan): array
    {
        // ================= DATE =================
        $tanggalTerimaPo     = $this->convertDate($row['tanggal_terima_po_pasuruan'] ?? null);
        $tanggalShipment     = $this->convertDate($row['tanggal_shipment_pasuruan'] ?? null);
        $periodeShipment     = $this->convertPeriode($row['periode_shipment_pasuruan'] ?? null);
        $rencanaKirim        = $this->convertDate($row['rencana_kirim_pasuruan'] ?? null);
        $tanggalDptUnit      = $this->convertDate($row['tanggal_dpt_unit_pasuruan'] ?? null);
        $planningLoading     = $this->convertDate($row['planning_loading_pasuruan'] ?? null);
        $tanggalTibaGudang   = $this->convertDate($row['tanggal_tiba_gudang_pasuruan'] ?? null);
        $tanggalKeluarGudang = $this->convertDate($row['tanggal_keluar_gudang_pasuruan'] ?? null);
        $tanggalTiba         = $this->convertDate($row['tanggal_tiba_pasuruan'] ?? null);
        $tanggalBongkar      = $this->convertDate($row['tanggal_bongkar_pasuruan'] ?? null);

        $etd = $this->convertDate($row['etd_pasuruan'] ?? null);
        $eta = $this->convertDate($row['eta_pasuruan'] ?? null);
        $atd = $this->convertDate($row['atd_pasuruan'] ?? null);
        $ata = $this->convertDate($row['ata_pasuruan'] ?? null);

        $actPgiDate      = $this->convertDate($row['act_pgi_date_pasuruan'] ?? null);
        $contractEndDate = $this->convertDate($row['contract_end_date_pasuruan'] ?? null);

        // ================= TEXT =================
        $viaKirim           = $this->cleanText($row['via_kirim_pasuruan'] ?? null);
        $shippingPoint      = $this->cleanText($row['shipping_point_pasuruan'] ?? null);
        $ketersediaanUnit   = $this->cleanText($row['ketersediaan_unit_pasuruan'] ?? null);
        $perubahanMobil     = $this->cleanText($row['perubahan_mobil_pasuruan'] ?? null);
        $statusKendaraan    = $this->cleanText($row['status_kendaraan_pasuruan'] ?? null);
        $namaKapal          = $this->cleanText($row['nama_kapal_pasuruan'] ?? null);
        $transportLaut      = $this->cleanText($row['transport_laut_pasuruan'] ?? null);
        $reasonSelisihQty   = $this->cleanText($row['reason_selisih_quantity_pasuruan'] ?? null);
        $reasonWaktuTiba    = $this->cleanText($row['reason_waktu_tiba_pasuruan'] ?? null);
        $reasonWaktuBongkar = $this->cleanText($row['reason_waktu_bongkar_pasuruan'] ?? null);
        $remarks            = $this->cleanText($row['remarks_pasuruan'] ?? null);
        $remarksQty         = $this->cleanText($row['remarks_qty_pasuruan'] ?? null);
        $createdBy          = $this->cleanText($row['created_by_pasuruan'] ?? null);
        $noPol              = $this->cleanText($row['no_pol_pasuruan'] ?? null);
        $namaDriver         = $this->cleanText($row['nama_driver_pasuruan'] ?? null);
        $kategoriEkspedisi  = $this->cleanText($row['kategori_ekspedisi_pasuruan'] ?? null)
                              ?? $this->getKategoriEkspedisi($noShipment);

        // identitas per-DO
        $customerReference = $this->cleanText($row['customer_reference_pasuruan'] ?? null);
        $noDelivery        = $this->cleanText($row['no_delivery_pasuruan'] ?? null);
        $noDo              = $this->cleanText($row['no_do_pasuruan'] ?? null);

        // ================= NUMBER =================
        $num = function ($v) {
            if ($v === null || $v === '' || $v === '-') return null;
            if (is_string($v) && str_starts_with(trim($v), '#')) return null;   // #N/A dst
            return $this->cleanNumber($v);
        };

        $leadTimeFromFile = (int) $this->cleanNumber($row['transport_lead_time_pasuruan'] ?? 0);
        $nilaiMuatan      = $num($row['nilai_muatan_pasuruan'] ?? null);
        $totalDo          = $num($row['total_do_pasuruan'] ?? null);
        $actUrutanBongkar = $num($row['act_urutan_bongkar_pasuruan'] ?? null);
        $qtyMonitoring    = $num($row['qty_monitoring_pasuruan'] ?? null);

        // actual qty: hanya dianggap terisi kalau memang ada di Excel
        $actualDeliveryQty = $num($row['actual_delivery_quantity_pasuruan'] ?? null);

        // total kubik/tonase per DO apa adanya, dijumlahkan di recalc
        $totalKubik  = $this->cleanDecimal($row['total_kubik_pasuruan'] ?? null);
        $totalTonase = $this->cleanDecimal($row['total_tonase_pasuruan'] ?? null);

        // ================= ROUTE / MOBIL / EKSPEDISI (apa adanya dari baris Excel) =================
        $route     = $this->cleanText($row['route_pasuruan'] ?? null);
        $mobil     = $this->cleanText($row['mobil_pasuruan'] ?? null);
        $ekspedisi = $this->cleanText($row['ekspedisi_pasuruan'] ?? null);

        // ================= KAPASITAS DARI TARIF (kubikasi & tonase saja) =================
        $tarifRow = $this->findTarif($route, $ekspedisi, $mobil);
        $kubikasi = $tarifRow ? $this->cleanDecimal($tarifRow->kubikasi ?? null) : null;
        $tonase   = $tarifRow ? $this->cleanDecimal($tarifRow->tonase ?? null)   : null;

        // Excel diprioritaskan, tarif jadi cadangan
        $kubikasi = $this->cleanDecimal($row['kubikasi_pasuruan'] ?? null) ?? $kubikasi;
        $tonase   = $this->cleanDecimal($row['tonase_pasuruan']   ?? null) ?? $tonase;

        // kirim_kontribusi & biaya_kirim TIDAK diisi di sini (lihat recalcShipments)

        // ================= LOOKUP MASTER (Div = Pasuruan) =================
     $tujuanKey = preg_replace('/\s+/', ' ', trim(strtolower((string) $tujuan)));

// hanya dilaporkan kalau tujuan tidak ada di tujuanfillterr sama sekali (Div apa pun)
if ($tujuan && !isset(self::$tujuanAll[$tujuanKey])) {
    $this->unmatchedTujuan[$tujuan] = $tujuan;
}

        $distChannel   = $this->cleanText($row['dist_channel_pasuruan'] ?? null);
        $area          = $this->cleanText($row['area_pasuruan'] ?? null);
        $kota          = $this->cleanText($row['kota_pasuruan'] ?? null);
        $pulau         = $this->cleanText($row['pulau_pasuruan'] ?? null);
        $planner       = $this->cleanText($row['planner_pasuruan'] ?? null);
        $picMonitoring = $this->cleanText($row['pic_monitoring_pasuruan'] ?? null);

        // lead time: kolom Excel dulu, cadangan peta area
        $areaKey  = str_replace(' ', '_', strtoupper(trim((string) $area)));
        $leadTime = $leadTimeFromFile > 0
            ? $leadTimeFromFile
            : (self::AREA_LEAD_TIME_PASURUAN[$areaKey] ?? 0);

        if ($leadTime <= 0 && $tanggalKeluarGudang) {
            $this->noLeadTime[] = "{$noShipment} - {$tujuan}";
        }

        // ================= NORMALISASI KETERSEDIAAN UNIT =================
        if ($ketersediaanUnit !== null) {
            $ketersediaanUnit = strtoupper(trim($ketersediaanUnit));
            if (in_array($ketersediaanUnit, ['SUDAH DAPAT MOBIL', 'READY MOBIL', 'READY'])) $ketersediaanUnit = 'SUDAH DAPAT';
            if (in_array($ketersediaanUnit, ['BELUM DAPAT MOBIL', 'PENDING']))             $ketersediaanUnit = 'BELUM DAPAT';
        }

        // ================= SLA DAPAT MOBIL =================
        $lamaWaktuPencarian = null;
        $slaDapatMobil      = null;

        if ($rencanaKirim && $tanggalDptUnit) {
            $selisihCariMobil = (int) date_diff(
                date_create($rencanaKirim),
                date_create($tanggalDptUnit)
            )->format('%a');

            $lamaWaktuPencarian = $selisihCariMobil;
            $slaDapatMobil      = ($selisihCariMobil <= 0) ? 'On Time' : 'Delay';
        }

        // ================= SLA LOADING / LAMA DI GUDANG =================
        $lamaDigudang = null;
        $slaLoading   = null;

        if ($tanggalTibaGudang && $tanggalKeluarGudang) {
            $selisihGudang = (int) date_diff(
                date_create($tanggalTibaGudang),
                date_create($tanggalKeluarGudang)
            )->format('%a');

            $lamaDigudang = $selisihGudang;
            $slaLoading   = $selisihGudang > 0 ? 'H+' . $selisihGudang : 'Sesuai SLA';
        }

        // ================= ESTIMASI, PERJALANAN, SLA TIBA, OVERSTAY, SLA BONGKAR =================
        $keluarTs = [];
        foreach (array_column(ManagerController::GUDANG_PASURUAN, 'keluar') as $c) {
            $d = $this->convertDate($row[$c] ?? null);
            if ($d) $keluarTs[] = strtotime($d);
        }
        $keluar  = $keluarTs ? max($keluarTs) : ($tanggalKeluarGudang ? strtotime($tanggalKeluarGudang) : null);
        $tiba    = $tanggalTiba ? strtotime($tanggalTiba) : null;
        $bongkar = $tanggalBongkar ? strtotime($tanggalBongkar) : null;

        $estimasi = ($keluar && $leadTime > 0)
            ? strtotime("+{$leadTime} days", $keluar)
            : null;

        $lamaPerjalanan = ($keluar && $tiba)
            ? max(0, ceil(($tiba - $keluar) / 86400))
            : null;

        $slaTiba = ($tiba && $estimasi)
            ? (($tiba <= $estimasi) ? 'On Time' : 'Delay')
            : null;

        $overstay = ($tiba && $bongkar)
            ? max(0, ceil(($bongkar - $tiba) / 86400))
            : null;

        $slaBongkar = ($tiba && $bongkar)
            ? (($overstay <= 0) ? 'On Time' : 'Delay')
            : null;

        // ================= STATUS AKHIR / MONITORING ALERT =================
        $logic           = $this->generateStatusAlert($slaTiba, $slaBongkar);
        $statusAkhir     = $logic['status_akhir'];
        $monitoringAlert = $logic['alert'];

        switch ($monitoringAlert) {
            case 'TERLAMBAT':
                $actionRequired = 'Follow Up Driver';
                break;
            case 'WARNING H-2':
                $actionRequired = 'Monitoring';
                break;
            case 'TIBA DI TUJUAN':
                $actionRequired = 'Menunggu Bongkar';
                break;
            case 'SELESAI':
            case 'On Time Total':
            case 'Delay Total':
                $actionRequired = 'Closed';
                break;
            default:
                $actionRequired = '-';
                break;
        }

        if ($statusAkhir === '-')     $statusAkhir = null;
        if ($monitoringAlert === '-') $monitoringAlert = null;
        if ($actionRequired === '-')  $actionRequired = null;

        // ================= SELISIH QTY DO =================
        // hanya diisi kalau Excel memang punya actual qty
        $selisihQty = $actualDeliveryQty !== null
            ? (float) $totalDo - (float) $actualDeliveryQty
            : null;

        $attrs = [
            // ================= BASIC =================
            'transport_lead_time_pasuruan' => $leadTime > 0 ? $leadTime : null,
            'planner_pasuruan'             => $planner,
            'dist_channel_pasuruan'        => $distChannel,
            'area_pasuruan'                => $area,
            'kota_pasuruan'                => $kota,
            'pulau_pasuruan'               => $pulau,

            'route_pasuruan'     => $route,
            'via_kirim_pasuruan' => $viaKirim,
            'total_do_pasuruan'  => $totalDo,

            'ketersediaan_unit_pasuruan' => $ketersediaanUnit,
            'mobil_pasuruan'             => $mobil,
            'perubahan_mobil_pasuruan'   => $perubahanMobil,

            'nilai_muatan_pasuruan' => $nilaiMuatan,
            'kubikasi_pasuruan'     => $this->decStr($kubikasi),
            'tonase_pasuruan'       => $this->decStr($tonase),
            'total_kubik_pasuruan'  => $this->decStr($totalKubik),
            'total_tonase_pasuruan' => $this->decStr($totalTonase),

            'kategori_ekspedisi_pasuruan' => $kategoriEkspedisi,
            'ekspedisi_pasuruan'          => $ekspedisi,

            'no_pol_pasuruan'      => $noPol,
            'nama_driver_pasuruan' => $namaDriver,

            // ================= DATE =================
            'tanggal_terima_po_pasuruan'     => $tanggalTerimaPo,
            'tanggal_shipment_pasuruan'      => $tanggalShipment,
            'periode_shipment_pasuruan'      => $periodeShipment,
            'rencana_kirim_pasuruan'         => $rencanaKirim,
            'tanggal_dpt_unit_pasuruan'      => $tanggalDptUnit,
            'planning_loading_pasuruan'      => $planningLoading,
            'tanggal_tiba_gudang_pasuruan'   => $tanggalTibaGudang,
            'tanggal_keluar_gudang_pasuruan' => $tanggalKeluarGudang,
            'tanggal_tiba_pasuruan'          => $tanggalTiba,
            'tanggal_bongkar_pasuruan'       => $tanggalBongkar,

            // ================= GUDANG =================
            'lama_digudang_pasuruan'         => $lamaDigudang,
            'sla_ketepatan_loading_pasuruan' => $slaLoading,
            'lama_waktu_pencarian_pasuruan'  => $lamaWaktuPencarian,
            'sla_dapat_mobil_pasuruan'       => $slaDapatMobil,

            // ================= MONITORING =================
            'pic_monitoring_pasuruan'   => $picMonitoring,
            'status_kendaraan_pasuruan' => $statusKendaraan,
            'monitoring_alert_pasuruan' => $monitoringAlert,
            'action_required_pasuruan'  => $actionRequired,

            'estimasi_tiba_pasuruan'    => $estimasi ? date('Y-m-d', $estimasi) : null,
            'tanggal_estimasi_pasuruan' => $estimasi ? date('Y-m-d', $estimasi) : null,

            'lama_perjalanan_pasuruan' => $lamaPerjalanan,
            'sla_tiba_pasuruan'        => $slaTiba,

            'overstay_days_pasuruan' => $overstay,
            'sla_bongkar_pasuruan'   => $slaBongkar,

            'status_akhir_pasuruan' => $statusAkhir,

            // ================= KAPAL =================
            'nama_kapal_pasuruan'     => $namaKapal,
            'etd_pasuruan'            => $etd,
            'eta_pasuruan'            => $eta,
            'atd_pasuruan'            => $atd,
            'ata_pasuruan'            => $ata,
            'transport_laut_pasuruan' => $transportLaut,

            // ================= DELIVERY =================
            'actual_delivery_quantity_pasuruan' => $actualDeliveryQty,
            'selisih_quantity_pasuruan'         => $selisihQty,
            'reason_selisih_quantity_pasuruan'  => $reasonSelisihQty,

            // ================= REASON =================
            'reason_waktu_tiba_pasuruan'    => $reasonWaktuTiba,
            'reason_waktu_bongkar_pasuruan' => $reasonWaktuBongkar,
            'remarks_pasuruan'              => $remarks,
            'remarks_qty_pasuruan'          => $remarksQty,
            'selisih_qty_pasuruan'          => $selisihQty,

            // ================= PER-DO =================
            'customer_reference_pasuruan' => $customerReference,
            'contract_end_date_pasuruan'  => $contractEndDate,
            'no_delivery_pasuruan'        => $noDelivery,
            'no_do_pasuruan'              => $noDo,

            // ================= OTHER =================
            'act_pgi_date_pasuruan'       => $actPgiDate,
            'act_urutan_bongkar_pasuruan' => $actUrutanBongkar,
            'shipping_point_pasuruan'     => $shippingPoint,
            'qty_monitoring_pasuruan'     => $qtyMonitoring,
            'created_by_pasuruan'         => $createdBy,
        ];

        // ================= SISA HEADER EXCEL (kolom tabel yang belum diisi di atas) =================
        foreach ($row as $header => $value) {
            if (!is_string($header) || !str_ends_with($header, '_pasuruan')) continue;

            if (!isset(self::$dbColumns[$header])) {
                if (!isset(self::HEADER_ALIASES[$header])) {
                    $this->ignoredHeaders[] = substr($header, 0, -9);
                }
                continue;
            }

            if (in_array($header, self::RECALC_COLUMNS, true)) continue;
            if (in_array($header, self::NUMERIC_TEXT_COLUMNS, true)) continue;
            if (($attrs[$header] ?? null) !== null) continue;

            $v = $this->convertByKind($value, self::$dbColumns[$header]);
            if ($v !== null) $attrs[$header] = $v;
        }

        return $attrs;
    }

    // ================= AFTER IMPORT =================

    public function registerEvents(): array
    {
        return [
            AfterImport::class => function () {
                $this->recalcShipments();
            },
        ];
    }

    private function recalcShipments(): void
    {
        if (empty($this->touchedShipments)) return;

        $table     = self::TABLE;
        $shipments = array_map('strval', array_keys($this->touchedShipments));

        // kolom varchar: hanya di-CAST kalau isinya benar-benar angka (#N/A, "-", teks => 0 / NULL)
        $cast = fn($c) => "CAST(IF(TRIM({$c}) REGEXP '" . self::NUM_RE . "', TRIM({$c}), NULL) AS DECIMAL(18,6))";
        $vc   = fn($c) => "IFNULL(" . $cast($c) . ", 0)";
        // kolom decimal: cukup COALESCE
        $dec  = fn($c) => "COALESCE({$c}, 0)";

        $tk  = $vc('total_kubik_pasuruan');
        $tt  = $vc('total_tonase_pasuruan');
        $nm  = $dec('nilai_muatan_pasuruan');
        $bk  = $dec('biaya_kirim_pasuruan');
        $kk  = $dec('kirim_kontribusi_pasuruan');
        $kub = 'MAX(' . $cast('kubikasi_pasuruan') . ')';
        $ton = 'MAX(' . $cast('tonase_pasuruan') . ')';

        // bungkus tiap UPDATE dengan label supaya ketahuan kalau ada yang gagal
        $run = function (string $label, string $sql, array $bind) {
            try {
                DB::update($sql, $bind);
            } catch (\Throwable $e) {
                logger()->error("RECALC GAGAL: {$label}", ['error' => $e->getMessage()]);
                throw $e;
            }
        };

        foreach (array_chunk($shipments, 500) as $chunk) {
            $in = implode(',', array_fill(0, count($chunk), '?'));
            $b2 = array_merge($chunk, $chunk);
            $b3 = array_merge($chunk, $chunk, $chunk);

            // ---- KIRIM KONTRIBUSI per DO + BIAYA KIRIM per baris ----
            // pool (biaya 1 mobil) dibagi sesuai porsi total_kubik DO di shipment itu.
            $tkLp = $vc('lp.total_kubik_pasuruan');

            $share = "CASE WHEN g.sum_kubik > 0
                           THEN ROUND(CAST(? AS DECIMAL(18,2)) * {$tkLp} / g.sum_kubik, 2)
                           ELSE ROUND(CAST(? AS DECIMAL(18,2)) / g.cnt, 2) END";

            // kirim_kontribusi kolomnya decimal(10,2): dibatasi supaya tidak out of range
            $shareKk = "LEAST(99999999.99, {$share})";

            $pools = [];
            foreach ($this->groupBiaya as [$sh, $pool]) {
                $pools[(string) $sh] = $pool;
            }

            // shipment tanpa biaya di Excel: pakai total kontribusi yang sudah tersimpan
            $missing = array_values(array_diff($chunk, array_keys($pools)));
            if ($missing) {
                $inM   = implode(',', array_fill(0, count($missing), '?'));
                $saved = DB::select("
                    SELECT no_shipment_pasuruan AS ns, SUM({$kk}) AS pool
                    FROM {$table}
                    WHERE no_shipment_pasuruan IN ({$inM})
                    GROUP BY no_shipment_pasuruan
                    HAVING SUM({$kk}) > 0
                ", $missing);

                foreach ($saved as $s) {
                    $pools[(string) $s->ns] = (float) $s->pool;
                }
            }

            foreach ($pools as $sh => $pool) {
                $sh = (string) $sh;
                if (!in_array($sh, $chunk, true)) continue;

                $run('kontribusi', "
                    UPDATE {$table} lp
                    CROSS JOIN (
                        SELECT SUM({$tk}) AS sum_kubik, COUNT(*) AS cnt
                        FROM {$table}
                        WHERE no_shipment_pasuruan = ?
                    ) g
                    SET lp.kirim_kontribusi_pasuruan = {$shareKk},
                        lp.biaya_kirim_pasuruan      = {$share}
                    WHERE lp.no_shipment_pasuruan = ?
                ", [$sh, $pool, $pool, $pool, $pool, $sh]);
            }

            // ---- CR: per baris sesuai kontribusi nilai_muatan ----
            $run('cr', "
                UPDATE {$table} lp
                JOIN (
                    SELECT ns,
                           IF(SUM(kk) > 0, SUM(sb), SUM(mb)) AS biaya,
                           SUM(nm) AS muatan
                    FROM (
                        SELECT no_shipment_pasuruan AS ns,
                               COALESCE(tujuan_pasuruan, '') AS tj,
                               SUM({$kk}) AS kk,
                               SUM({$bk}) AS sb,
                               MAX({$bk}) AS mb,
                               SUM({$nm}) AS nm
                        FROM {$table}
                        WHERE no_shipment_pasuruan IN ($in)
                        GROUP BY no_shipment_pasuruan, COALESCE(tujuan_pasuruan, '')
                    ) t
                    GROUP BY ns
                ) x ON lp.no_shipment_pasuruan = x.ns
                SET lp.cr_pasuruan = IF(
                    x.muatan = 0 OR COALESCE(lp.nilai_muatan_pasuruan, 0) <= 0,
                    0,
                    ROUND((COALESCE(lp.nilai_muatan_pasuruan, 0) * COALESCE(x.biaya, 0)) / (x.muatan * x.muatan) * 100, 4)
                )
                WHERE lp.no_shipment_pasuruan IN ($in)
            ", $b2);

            // ---- hasil kubik/tonase (per shipment + tujuan) & pengiriman optimal (per shipment) ----
            $run('hasil', "
                UPDATE {$table} lp
                JOIN (
                    SELECT no_shipment_pasuruan AS ns,
                           SUM({$tk}) AS sum_kubik,
                           SUM({$tt}) AS sum_tonase,
                           {$kub} AS kubikasi,
                           {$ton} AS tonase
                    FROM {$table}
                    WHERE no_shipment_pasuruan IN ($in)
                    GROUP BY no_shipment_pasuruan
                ) s ON lp.no_shipment_pasuruan = s.ns
                JOIN (
                    SELECT no_shipment_pasuruan AS ns,
                           COALESCE(tujuan_pasuruan, '') AS tj,
                           SUM({$tk}) AS t_kubik,
                           SUM({$tt}) AS t_tonase
                    FROM {$table}
                    WHERE no_shipment_pasuruan IN ($in)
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
                WHERE lp.no_shipment_pasuruan IN ($in)
            ", $b3);

            // ---- optimal per customer (per shipment + tujuan) ----
            $run('optimal_customer', "
                UPDATE {$table} lp
                JOIN (
                    SELECT no_shipment_pasuruan AS ns,
                           COALESCE(tujuan_pasuruan, '') AS tj,
                           SUM({$tk}) AS sum_kubik,
                           SUM({$tt}) AS sum_tonase,
                           COALESCE({$kub}, 0) AS kubikasi,
                           COALESCE({$ton}, 0) AS tonase
                    FROM {$table}
                    WHERE no_shipment_pasuruan IN ($in)
                    GROUP BY no_shipment_pasuruan, COALESCE(tujuan_pasuruan, '')
                ) x ON lp.no_shipment_pasuruan = x.ns
                   AND COALESCE(lp.tujuan_pasuruan, '') = x.tj
                SET lp.pengiriman_optimal_customer_pasuruan = CASE
                    WHEN x.kubikasi <= 0 AND x.tonase <= 0 THEN NULL
                    WHEN (x.kubikasi > 0 AND x.sum_kubik  / x.kubikasi * 100 >= 85)
                      OR (x.tonase   > 0 AND x.sum_tonase / x.tonase   * 100 >= 85) THEN 'OPTIMAL'
                    ELSE 'TIDAK OPTIMAL'
                END
                WHERE lp.no_shipment_pasuruan IN ($in)
            ", $b2);
        }
    }

    // ================= TIPE KOLOM =================

    private function kindOf(string $type): string
    {
        if (preg_match('/^(datetime|timestamp|date)/', $type))               return 'date';
        if (preg_match('/^(tinyint|smallint|mediumint|int|bigint)/', $type)) return 'int';
        if (preg_match('/^(decimal|numeric|float|double)/', $type))          return 'decimal';
        return 'string';
    }

    private function convertByKind($v, string $kind)
    {
        if ($v === null || (is_string($v) && trim($v) === '')) return null;

        switch ($kind) {
            case 'date':
                return $this->convertDate($v);
            case 'int':
                $n = $this->cleanDecimal($v);
                return $n === null ? null : (int) round($n);
            case 'decimal':
                return $this->cleanDecimal($v);
            default:
                return $this->cleanText($v);
        }
    }

    // ================= BUSINESS HELPERS =================

    private function getKategoriEkspedisi(?string $noShipment): ?string
    {
        $no = trim((string) $noShipment);

        if (str_starts_with($no, '45')) return 'Kontrak';
        if (str_starts_with($no, '42')) return 'Oncall';

        return null;
    }

    private function generateStatusAlert($sla_tiba, $sla_bongkar)
    {
        $sla_tiba    = strtolower(trim($sla_tiba ?? '-'));
        $sla_bongkar = strtolower(trim($sla_bongkar ?? '-'));

        if ($sla_tiba == '-' || $sla_bongkar == '-') {
            return ['status_akhir' => '-', 'alert' => '-'];
        }
        if ($sla_tiba == 'on time' && $sla_bongkar == 'on time') {
            return ['status_akhir' => 'On Time Total', 'alert' => 'Delivered On Time'];
        }
        if ($sla_tiba == 'delay' && $sla_bongkar == 'on time') {
            return ['status_akhir' => 'Delay Perjalanan', 'alert' => 'Delay Perjalanan'];
        }
        if ($sla_tiba == 'on time' && $sla_bongkar == 'delay') {
            return ['status_akhir' => 'Delay Pembongkaran', 'alert' => 'Delay Pembongkaran'];
        }
        return ['status_akhir' => 'Delay Total', 'alert' => 'Delivered Delay'];
    }

    /**
     * Cari baris tarif: Route (exact setelah normalisasi) + Ekpedisi (exact,
     * kalau terisi) + Mobil (PREFIX match karena kolom Excel sering kepotong).
     * Fallback: abaikan Ekpedisi, cukup Route + Mobil prefix.
     */
    private function findTarif(?string $route, ?string $ekpedisi, ?string $mobil)
    {
        $routeKey    = $this->normalize($route);
        $mobilExcel  = $this->normalizeMobil($mobil);
        $ekpedisiKey = $ekpedisi !== null ? $this->normalize($ekpedisi) : '';

        $candidates = self::$tarifByRoute[$routeKey] ?? null;

        if (!$candidates || $mobilExcel === '') {
            return null;
        }

        if ($ekpedisiKey !== '') {
            $strict = $candidates->first(function ($row) use ($ekpedisiKey, $mobilExcel) {
                $mobilMaster = $this->normalizeMobil($row->mobil);
                return $this->normalize($row->ekpedisi) === $ekpedisiKey
                    && str_starts_with($mobilMaster, $mobilExcel);
            });

            if ($strict) {
                return $strict;
            }
        }

        return $candidates->first(function ($row) use ($mobilExcel) {
            $mobilMaster = $this->normalizeMobil($row->mobil);
            return str_starts_with($mobilMaster, $mobilExcel);
        });
    }

    // ================= GENERIC HELPERS =================

    /** Nilai pertama yang terisi dari beberapa kemungkinan nama header. */
    private function pick(array $row, array $keys)
    {
        foreach ($keys as $k) {
            if (isset($row[$k]) && $row[$k] !== '' && $row[$k] !== '-') {
                return $row[$k];
            }
        }
        return null;
    }

    private function cleanText($value)
    {
        if ($value === null || $value === '' || $value === '-') return null;
        if (is_array($value)) return null;

        if (is_string($value) && in_array(trim($value), self::ERR_VALUES, true)) return null;

        // angka dari Excel (mis. 1201222007) jangan jadi notasi ilmiah / desimal
        if (is_float($value) && floor($value) == $value) {
            $value = (string) (int) $value;
        }

        $value = str_replace("\xC2\xA0", ' ', (string) $value);
        $value = trim(preg_replace('/\s+/', ' ', $value));

        if ($value === '' || str_contains($value, '=')) return null;
        if (in_array($value, self::ERR_VALUES, true)) return null;

        return $value;
    }

    private function cleanNumber($value)
    {
        if ($value === null || $value === '' || $value == '-') return 0;

        if (is_numeric($value)) return (float) $value;

        $value = str_replace(['Rp', 'rp', ' '], '', (string) $value);
        $value = str_replace(['.', ','], '', $value);

        return (float) $value;
    }

    /**
     * Angka desimal polos (bukan persen, bukan Rupiah).
     * Dipakai untuk total kubik/tonase, kirim kontribusi, dan kapasitas kubikasi/tonase.
     */
    private function cleanDecimal($value): ?float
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

    /** float -> teks angka polos tanpa notasi ilmiah (untuk kolom varchar angka) */
    private function decStr(?float $v): ?string
    {
        if ($v === null) return null;

        $s = rtrim(rtrim(sprintf('%.6F', $v), '0'), '.');

        return ($s === '' || $s === '-0') ? '0' : $s;
    }

    /**
     * Tanggal: serial Excel, atau teks.
     * Teks "a/b/Y": kalau a > 12 dianggap d/m/Y, selain itu m/d/Y.
     */
    private function convertDate($value)
    {
        if (!$value || $value == '-') return null;

        if (is_string($value) && in_array(trim($value), self::ERR_VALUES, true)) return null;

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_numeric($value)) {
            return Date::excelToDateTimeObject($value)->format('Y-m-d');
        }

        $value = trim((string) $value);

        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})#', $value, $m)) {
            [$a, $b, $y] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            [$month, $day] = $a > 12 ? [$b, $a] : [$a, $b];

            return checkdate($month, $day, $y)
                ? Carbon::create($y, $month, $day)->format('Y-m-d')
                : null;
        }

        $timestamp = strtotime(str_replace('/', '-', $value));

        return $timestamp ? date('Y-m-d', $timestamp) : null;
    }

    /** Periode selalu disimpan sebagai teks "MM-YYYY" */
    private function convertPeriode($value): ?string
    {
        if ($value === null || $value === '' || $value === '-') return null;

        if (is_string($value) && in_array(trim($value), self::ERR_VALUES, true)) return null;

        if ($value instanceof \DateTimeInterface) {
            return $value->format('m-Y');
        }

        // Excel kadang mengubah "10-2026" jadi serial tanggal
        if (is_numeric($value)) {
            return Date::excelToDateTimeObject($value)->format('m-Y');
        }

        $value = trim((string) $value);

        if (preg_match('/^(\d{1,2})[-\/](\d{4})$/', $value, $m)) {      // 10-2026 / 10/2026
            return sprintf('%02d-%s', $m[1], $m[2]);
        }
        if (preg_match('/^(\d{4})[-\/](\d{1,2})$/', $value, $m)) {      // 2026-10
            return sprintf('%02d-%s', $m[2], $m[1]);
        }

        $ts = strtotime($value);
        return $ts ? date('m-Y', $ts) : null;
    }

    /**
     * Normalisasi Route: hapus NBSP, rapikan spasi di sekitar "-",
     * collapse spasi ganda, lowercase.
     */
    private function normalize(?string $value): string
    {
        $value = (string) $value;
        $value = str_replace("\xC2\xA0", ' ', $value);
        $value = preg_replace('/\s*-\s*/', '-', $value);
        $value = preg_replace('/\s+/', ' ', trim($value));

        return strtolower($value);
    }

    /** Normalisasi Mobil: sama seperti normalize() tapi tanpa menyentuh "-". */
    private function normalizeMobil(?string $value): string
    {
        $value = (string) $value;
        $value = str_replace("\xC2\xA0", ' ', $value);
        $value = preg_replace('/\s+/', ' ', trim($value));

        return strtolower($value);
    }
}