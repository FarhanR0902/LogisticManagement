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

    private int   $skippedExisting = 0;   // DO sudah ada, dilewati (mode default)
    private array $shipmentsSeen   = [];  // no_shipment unik di file
    private array $byDate          = [];  // 'Y-m-d' => [baru, diperbarui, tidak_berubah, sudah_ada]
    private array $changes         = [];  // daftar perubahan (maks 200 ditampilkan)
    private int   $changesTotal    = 0;
        private array $newRows      = [];   // DO baru
    private int   $newRowsTotal = 0;
    private array $missingRows  = [];   // ada di DB, tidak ada di Excel
    private int   $missingTotal = 0;
    private int   $differCount  = 0;    // beda di Excel tapi tidak ditimpa
    private array $seenIds      = [];   // id baris DB yang tersentuh file ini
        private int   $rowNo             = 0;     // nomor baris Excel yang sedang diproses
    private array $rowWarnings       = [];    // baris masuk tapi data kurang/janggal
    private int   $rowWarningsTotal  = 0;
    private array $seenKeys          = [];    // deteksi duplikat di dalam file
    private array $noBiaya           = [];    // shipment tanpa biaya kirim di Excel

    public function getInsertedCount(): int { return $this->inserted; }
    public function getUpdatedCount(): int { return $this->updated; }
        public function getRowWarnings(): array { return $this->rowWarnings; }
    public function getRowWarningsTotal(): int { return $this->rowWarningsTotal; }
    public function getNoBiaya(): array { return array_slice($this->noBiaya, 0, 50); }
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

    public function getSkippedExistingCount(): int { return $this->skippedExisting; }
    public function getShipmentsCount(): int { return count($this->shipmentsSeen); }
    public function getChanges(): array { return $this->changes; }
    public function getChangesTotal(): int { return $this->changesTotal; }

    // ===== TAMBAHAN BARU =====
    public function getNewRows(): array { return $this->newRows; }
    public function getNewRowsTotal(): int { return $this->newRowsTotal; }
    public function getMissingRows(): array { return $this->missingRows; }
    public function getMissingTotal(): int { return $this->missingTotal; }
    public function getDifferCount(): int { return $this->differCount; }

    /** tanggal shipment terbaru dulu, format d-m-Y */


    /** tanggal shipment terbaru dulu, format d-m-Y */
    public function getByDate(): array
    {
        $src = $this->byDate;
        krsort($src);

        $out = [];
        foreach ($src as $tgl => $c) {
            $out[] = ['tanggal' => $tgl === '-' ? '-' : date('d-m-Y', strtotime($tgl))] + $c;
        }
        return $out;
    }

       private function countDate(?string $tgl, string $kolom): void
    {
        $key = $tgl ?: '-';
        $this->byDate[$key] ??= [
            'baru' => 0, 'diperbarui' => 0, 'berbeda' => 0,
            'tidak_berubah' => 0, 'sudah_ada' => 0,
        ];
        $this->byDate[$key][$kolom]++;
    }

    private function noteChange(string $noShipment, ?string $tujuan, ?string $doKey, ?string $tgl, array $alasan, bool $saved): void
    {
        $this->changesTotal++;

        if (count($this->changes) < 300) {
            $this->changes[] = [
                'no_shipment'      => $noShipment,
                'tujuan'           => $tujuan,
                'sales_document'   => $doKey,
                'tanggal_shipment' => $tgl ? date('d-m-Y', strtotime($tgl)) : '-',
                'saved'            => $saved,
                'alasan'           => $alasan,   // [['kolom','lama','baru'], ...]
            ];
        }
    }

    private function noteNew(string $noShipment, ?string $tujuan, ?string $doKey, ?string $tgl): void
    {
        $this->newRowsTotal++;

        if (count($this->newRows) < 300) {
            $this->newRows[] = [
                'tanggal_shipment' => $tgl ? date('d-m-Y', strtotime($tgl)) : '-',
                'tgl_sort'         => $tgl ?: '',
                'no_shipment'      => $noShipment,
                'tujuan'           => $tujuan,
                'sales_document'   => $doKey,
            ];
        }
    }

    /** DO yang ada di DB (untuk shipment yang ada di file) tapi tidak ada di Excel. */
    private function findMissing(): void
    {
        $ships = array_map('strval', array_keys($this->shipmentsSeen));

        foreach (array_chunk($ships, 500) as $chunk) {
            $rows = DB::table(self::TABLE)
                ->whereIn('no_shipment_pasuruan', $chunk)
                ->select('id', 'no_shipment_pasuruan', 'tujuan_pasuruan', 'sales_document_pasuruan', 'tanggal_shipment_pasuruan')
                ->get();

            foreach ($rows as $r) {
                if (isset($this->seenIds[$r->id])) continue;

                $this->missingTotal++;
                if (count($this->missingRows) < 300) {
                    $this->missingRows[] = [
                        'tanggal_shipment' => $r->tanggal_shipment_pasuruan ? date('d-m-Y', strtotime($r->tanggal_shipment_pasuruan)) : '-',
                        'no_shipment'      => $r->no_shipment_pasuruan,
                        'tujuan'           => $r->tujuan_pasuruan,
                        'sales_document'   => $r->sales_document_pasuruan,
                    ];
                }
            }
        }
    }
    public function __construct(private bool $updateExisting = true)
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
        foreach (array_chunk($prepared, self::BATCH_ROWS, true) as $chunk) {
            DB::transaction(function () use ($chunk) {
                foreach ($chunk as $i => $row) {
                    $this->rowNo = $i + 2;   // baris 1 = header
                    $this->processRow($row);
                }
            });
        }

        // shipment yang di Excel tidak punya biaya kirim (kirim_kontribusi)
        foreach (array_keys($this->shipmentsSeen) as $s) {
            if (!isset($this->groupBiaya[$s])) $this->noBiaya[] = (string) $s;
        }

        // biaya 1 mobil di Excel beda dengan yang tersimpan -> shipment ikut dihitung ulang
        // (hanya mode "timpa"; kalau tidak, shipment yang barisnya dilewati ikut berubah)
        if ($this->updateExisting) {
            $this->markBiayaChanged();
                    $this->findMissing();
        }
        
    }

    private function processRow(array $row): void
    {
        $noShipment = $this->cleanText($row['no_shipment_pasuruan'] ?? null);

               if (empty($noShipment)) {
            $this->skipped++;

            if (count($this->skippedRows) < 100) {
                $this->skippedRows[] = [
                    'row'             => $this->rowNo,
                    'no_shipment_raw' => $row['no_shipment_pasuruan'] ?? '(kolom tidak ada)',
                    'tujuan'          => $row['tujuan_pasuruan'] ?? null,
                    'sales_document'  => $row['sales_document_pasuruan'] ?? null,
                    'alasan'          => 'No Shipment kosong / tidak terbaca (cek header kolom no_shipment)',
                ];
            }
            return;
        }

        $this->shipmentsSeen[(string) $noShipment] = true;

        $tujuan = $this->cleanText($row['tujuan_pasuruan'] ?? null);

             try {
            $doKey = $this->cleanText($this->pick($row, [
                'sales_document_pasuruan',
                'no_delivery_pasuruan',
                'no_do_pasuruan',
            ]));
                        $this->checkRow($row, $noShipment, $tujuan, $doKey);

            $attributes = array_filter(
                $this->buildAttributes($row, $noShipment, $tujuan),
                fn($v) => $v !== null
            );
            $attributes = array_intersect_key($attributes, self::$dbColumns);

            if ($doKey !== null) {
                $attributes['sales_document_pasuruan'] = $doKey;
            }

            $tgl = $attributes['tanggal_shipment_pasuruan'] ?? null;

            $newDefaults = [
                'biaya_kirim_pasuruan'       => 0,
                'ketersediaan_unit_pasuruan' => 'BELUM DAPAT',
                'create_tgl_pasuruan'        => date('Y-m-d H:i:s'),
            ];

            $alasan = [];
            $model  = null;

            if ($doKey !== null) {
                $model = LogistikPengirimanPasuruan::firstOrNew([
                    'no_shipment_pasuruan'    => $noShipment,
                    'tujuan_pasuruan'         => $tujuan,
                    'sales_document_pasuruan' => $doKey,
                ]);

                if (!$model->exists) {
                    $model->forceFill($attributes + $newDefaults)->save();
                    $status = 'baru';
                } else {
                    // selalu dibandingkan, supaya perbedaan Excel vs DB kelihatan
                    [$toSave, $alasan] = $this->mergeExisting($model, $attributes);

                    if ($this->updateExisting) {
                        if ($toSave) {
                            $model->forceFill($toSave)->save();
                            $status = 'diperbarui';
                        } else {
                            $status = 'tidak_berubah';
                        }
                    } else {
                        $status = $toSave ? 'berbeda' : 'sudah_ada';   // tidak disimpan
                    }
                }
            } else {
                [$status, $model, $alasan] = $this->saveWithoutDoKey($noShipment, $tujuan, $attributes, $newDefaults);
            }

            if ($model && $model->id) {
                $this->seenIds[$model->id] = true;
            }

            // tanggal shipment: dari Excel, kalau kosong pakai yang ada di DB
            if (!$tgl && $model) {
                $raw = $model->getRawOriginal('tanggal_shipment_pasuruan');
                $tgl = $raw ? substr((string) $raw, 0, 10) : null;
            }

            $this->countDate($tgl, $status);

            switch ($status) {
                case 'baru':
                    $this->inserted++;
                    $this->touchedShipments[(string) $noShipment] = true;
                    $this->noteNew($noShipment, $tujuan, $doKey, $tgl);
                    break;

                case 'diperbarui':
                    $this->updated++;
                    $this->touchedShipments[(string) $noShipment] = true;
                    $this->noteChange($noShipment, $tujuan, $doKey, $tgl, $alasan, true);
                    break;

                case 'berbeda':
                    $this->skippedExisting++;
                    $this->differCount++;
                    $this->noteChange($noShipment, $tujuan, $doKey, $tgl, $alasan, false);
                    break;

                case 'tidak_berubah':
                    $this->unchanged++;
                    break;

                case 'sudah_ada':
                    $this->skippedExisting++;
                    break;
            }
              } catch (\Throwable $e) {
            $this->failed++;
            $this->failedList[] = [
                'row'            => $this->rowNo,
                'no_shipment'    => $noShipment,
                'tujuan'         => $tujuan,
                'sales_document' => $doKey ?? null,
                'alasan'         => $this->friendlyError($e->getMessage()),
                'error'          => $e->getMessage(),
            ];

            logger()->error('PASURUAN IMPORT GAGAL PER BARIS', [
                'row'         => $this->rowNo,
                'no_shipment' => $noShipment,
                'tujuan'      => $tujuan,
                'error'       => $e->getMessage(),
                'line'        => $e->getLine(),
            ]);
        }
    }

    /**
     * ID DO kosong: baris ke-N di file (shipment + tujuan yang sama) dicocokkan
     * dengan baris ke-N di DB (urut id) yang sales_document-nya kosong.
     * Return: [status, model, alasan]
     */
    private function saveWithoutDoKey(string $noShipment, ?string $tujuan, array $attributes, array $newDefaults = []): array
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
            [$toSave, $alasan] = $this->mergeExisting($existing, $attributes);

            if (!$this->updateExisting) {
                return [$toSave ? 'berbeda' : 'sudah_ada', $existing, $alasan];
            }
            if (!$toSave) {
                return ['tidak_berubah', $existing, []];
            }

            $existing->forceFill($toSave)->save();
            return ['diperbarui', $existing, $alasan];
        }
        $model = new LogistikPengirimanPasuruan();
        $model->forceFill(array_merge([
            'no_shipment_pasuruan' => $noShipment,
            'tujuan_pasuruan'      => $tujuan,
        ], $newDefaults, $attributes))->save();

        return ['baru', $model, []];
    }

    /**
     * Baris yang sudah ada:
     *  - kolom ALWAYS_OVERWRITE : ditulis kalau nilainya beda
     *  - kolom lain             : hanya diisi kalau di DB masih kosong
     * Return [kolom yang perlu ditulis, daftar alasan perubahan]
     */
      private function mergeExisting($model, array $attrs): array
    {
        $out    = [];
        $alasan = [];

        foreach ($attrs as $col => $v) {
            $cur      = $model->getRawOriginal($col);
            $curEmpty = $cur === null || trim((string) $cur) === '';
            $label    = preg_replace('/_pasuruan$/', '', $col);

            $catat = function () use (&$out, &$alasan, $col, $v, $cur, $curEmpty, $label) {
                $out[$col] = $v;
                $alasan[]  = [
                    'kolom' => $label,
                    'lama'  => $curEmpty ? null : trim((string) $cur),
                    'baru'  => (string) $v,
                ];
            };

            if (in_array($col, self::ALWAYS_OVERWRITE, true)) {
                if (!$this->sameValue($cur, $v, $col)) $catat();
            } elseif ($curEmpty) {
                $catat();
            }
        }

        return [$out, $alasan];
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
        private function noteWarn(?string $noShipment, ?string $tujuan, ?string $doKey, array $masalah): void
    {
        if (!$masalah) return;

        $this->rowWarningsTotal++;
        if (count($this->rowWarnings) < 300) {
            $this->rowWarnings[] = [
                'row'            => $this->rowNo,
                'no_shipment'    => $noShipment,
                'tujuan'         => $tujuan,
                'sales_document' => $doKey,
                'masalah'        => $masalah,
            ];
        }
    }

    /** Cek 1 baris Excel: kenapa datanya bisa kosong / janggal di web. */
    private function checkRow(array $row, string $noShipment, ?string $tujuan, ?string $doKey): void
    {
        $w = [];

        $filled = function ($v) {
            if ($v === null || $v instanceof \DateTimeInterface) return $v !== null;
            $s = trim((string) $v);
            return $s !== '' && $s !== '-' && !in_array($s, self::ERR_VALUES, true);
        };

        // tanggal: ada isinya tapi tidak terbaca
        foreach (['tanggal_shipment', 'contract_end_date', 'rencana_kirim', 'tanggal_terima_po', 'tanggal_dpt_unit', 'act_pgi_date'] as $k) {
            $v = $row[$k . '_pasuruan'] ?? null;
            if ($filled($v) && !($v instanceof \DateTimeInterface) && $this->convertDate($v) === null) {
                $w[] = "{$k}: isi '{$v}' tidak terbaca sebagai tanggal (kolom dikosongkan)";
            }
        }

        // periode & tanggal shipment (dipakai filter di halaman data)
        $per = $row['periode_shipment_pasuruan'] ?? null;
        if (!$filled($per)) {
            $w[] = 'periode_shipment kosong → data tidak muncul di filter periode';
        } elseif (!($per instanceof \DateTimeInterface) && $this->convertPeriode($per) === null) {
            $w[] = "periode_shipment: isi '{$per}' tidak terbaca (format harus MM-YYYY, contoh 12-2026)";
        }
        if (!$filled($row['tanggal_shipment_pasuruan'] ?? null)) {
            $w[] = 'tanggal_shipment kosong → tidak muncul di filter tanggal shipment';
        }

        // kolom wajib
        foreach (['tujuan' => 'Tujuan', 'route' => 'Route', 'mobil' => 'Mobil', 'ekspedisi' => 'Ekspedisi',
                  'area' => 'Area', 'dist_channel' => 'Dist channel', 'planner' => 'Planner'] as $k => $label) {
            if (!$filled($row[$k . '_pasuruan'] ?? null)) $w[] = "{$label} kosong";
        }

        // angka
        if ($this->cleanNumber($row['nilai_muatan_pasuruan'] ?? null) <= 0) {
            $w[] = 'Nilai muatan kosong/0 → CR tidak terhitung';
        }
        if ($this->cleanNumber($row['total_do_pasuruan'] ?? null) <= 0) {
            $w[] = 'Total DO qty kosong/0';
        }
        $kub = $this->cleanDecimal($row['total_kubik_pasuruan'] ?? null);
        if ($kub === null || $kub <= 0) {
            $w[] = 'Total kubik kosong/0 → biaya kirim dibagi rata antar DO, hasil kubik tidak terhitung';
        }

        // tarif / kapasitas
        $route = $this->cleanText($row['route_pasuruan'] ?? null);
        $mobil = $this->cleanText($row['mobil_pasuruan'] ?? null);
        $eks   = $this->cleanText($row['ekspedisi_pasuruan'] ?? null);
        if ($route && $mobil
            && !$this->findTarif($route, $eks, $mobil)
            && $this->cleanDecimal($row['kubikasi_pasuruan'] ?? null) === null) {
            $w[] = "Tarif tidak ketemu untuk route '{$route}' + mobil '{$mobil}' → kubikasi/tonase kosong, hasil kubik/tonase & status optimal tidak terhitung";
        }

        // master tujuan
        if ($tujuan) {
            $key = preg_replace('/\s+/', ' ', trim(strtolower($tujuan)));
            if (!isset(self::$tujuanAll[$key])) $w[] = "Tujuan '{$tujuan}' tidak ada di master tujuan";
        }

        // ID DO
        if ($doKey === null) {
            $w[] = 'Sales document / No delivery / No DO kosong → dicocokkan berdasarkan urutan baris';
        } else {
            $k = $noShipment . '|' . (string) $tujuan . '|' . $doKey;
            if (isset($this->seenKeys[$k])) {
                $w[] = "DUPLIKAT di file: DO {$doKey} sama dengan baris Excel {$this->seenKeys[$k]} (tidak dimasukkan dua kali)";
            } else {
                $this->seenKeys[$k] = $this->rowNo;
            }
        }

        $this->noteWarn($noShipment, $tujuan, $doKey, $w);
    }

    /** Pesan error database -> bahasa yang mudah dibaca. */
    private function friendlyError(string $msg): string
    {
        if (preg_match("/Out of range value for column '([^']+)'/", $msg, $m))
            return "Angka terlalu besar untuk kolom {$m[1]}";
        if (preg_match("/Data too long for column '([^']+)'/", $msg, $m))
            return "Teks terlalu panjang untuk kolom {$m[1]}";
        if (preg_match("/Incorrect (?:datetime|date) value: '([^']*)' for column '([^']+)'/", $msg, $m))
            return "Tanggal tidak valid '{$m[1]}' di kolom {$m[2]}";
        if (preg_match("/Incorrect (?:decimal|integer|double) value: '([^']*)' for column '([^']+)'/", $msg, $m))
            return "Angka tidak valid '{$m[1]}' di kolom {$m[2]}";
        if (preg_match("/Column '([^']+)' cannot be null/", $msg, $m))
            return "Kolom {$m[1]} wajib diisi";
        if (preg_match("/Duplicate entry '([^']*)'/", $msg, $m))
            return "Data duplikat ({$m[1]})";
        if (preg_match("/Unknown column '([^']+)'/", $msg, $m))
            return "Kolom {$m[1]} tidak ada di tabel database";
        if (stripos($msg, 'Deadlock') !== false || stripos($msg, 'Lock wait') !== false)
            return 'Database sedang dipakai proses lain, coba import ulang';

        return 'Error: ' . mb_substr($msg, 0, 160);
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