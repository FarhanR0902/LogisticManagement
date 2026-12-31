<?php

namespace App\Http\Controllers\Monitoring;

use App\Exports\XlsxSlicerInjector;
    use App\Exports\InTransitExport;
    // use App\Exports\MonitoringExport;
    use App\Exports\MonitoringSlicerExport;
    use App\Exports\MonitoringFastExport;
    use Maatwebsite\Excel\Concerns\FromCollection;
    use Maatwebsite\Excel\Concerns\WithHeadings;
    use App\Http\Controllers\Controller;
    use App\Models\LogistikPengiriman;
    use App\Traits\LogsInput;
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Cache;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Validation\ValidationException;
    use Maatwebsite\Excel\Facades\Excel;

    class MonitoringController extends Controller
    {
        use LogsInput;

        private const GUDANG = [
            ''   => 'KACS',
            '_2' => 'SENTUL',
            '_3' => 'CCIE',
            '_4' => 'P5',
            '_5' => 'FIFATEX',
        ];
        private const AREA_LEAD_TIME = [
            'ACEH' => 5,
            'BANTEN' => 1,
            'BENGKULU' => 3,
            'JABODEBEK' => 1,
            'JABODETABEK' => 1,
            'JAMBI' => 3,
            'JAWA_BARAT' => 1,
            'JAWA_TENGAH' => 2,
            'JAWA_TIMUR' => 3,
            'KALIMANTAN_BARAT' => 6,
            'KEP._BANGKA_BELITUNG' => 3,
            'KEP._RIAU' => 6,
            'LAMPUNG' => 2,
            'RIAU' => 3,
            'SULAWESI_SELATAN' => 6,
            'SULAWESI_UTARA' => 14,
            'SUMATERA_BARAT' => 3,
            'SUMATERA_SELATAN' => 2,
            'SUMATERA_UTARA' => 5,
            'YOGYAKARTA' => 2,
        ];
        /** Key area dari kota dulu (area di Excel kadang ikut area shipment), fallback ke kolom area */
        private function areaKeyFromRow(object $r): ?string
        {
            $norm = fn($v) => strtoupper(str_replace(' ', '_', trim((string) $v)));

            $kota = $norm($r->kota ?? '');
            if ($kota !== '') {
                if (isset(self::AREA_LEAD_TIME[$kota])) return $kota;

                // "LAMPUNG_UTARA" -> LAMPUNG ; key terpanjang dicek dulu (KEP._RIAU sebelum RIAU)
                $keys = array_keys(self::AREA_LEAD_TIME);
                usort($keys, fn($a, $b) => strlen($b) <=> strlen($a));
                foreach ($keys as $k) {
                    if (str_contains($kota, $k)) return $k;
                }
            }

            $area = $norm($r->area ?? '');
            return isset(self::AREA_LEAD_TIME[$area]) ? $area : null;
        }

        private function leadTimeRow(object $r): ?int
        {
            $key = $this->areaKeyFromRow($r);
            if ($key !== null) return self::AREA_LEAD_TIME[$key];

            return is_numeric($r->transport_lead_time ?? null) ? (int) $r->transport_lead_time : null;
        }
        public function hitungEstimasiShipment(?string $noShipment): void
        {
            if (trim((string) $noShipment) === '') return;

            $rows = DB::table('logistik_pengiriman')->where('no_shipment', $noShipment)->get();
            if ($rows->isEmpty()) return;

            $keluarCols = array_map(fn($s) => "tanggal_keluar_gudang{$s}", $this->gudangSuffixes());

            // acuan: keluar gudang terakhir -> dapat unit -> rencana kirim -> naik logistik
            $acuan = $rows->flatMap(fn($r) => array_map(fn($c) => $r->$c ?? null, $keluarCols))
                ->filter()->max()
                ?: $rows->pluck('tanggal_dpt_unit')->filter()->max()
                ?: $rows->pluck('rencana_kirim')->filter()->max()
                ?: $rows->pluck('tanggal_naik_logistik')->filter()->max();

            $drops = $rows->groupBy(fn($r) => (string) ($r->tujuan ?? ''))
                ->map(function ($g) {
                    $first = $g->sortBy('id')->first();
                    $urut  = $g->pluck('act_urutan_bongkar')->filter(fn($v) => is_numeric($v))->min();
                    return (object) [
                        'tujuan' => (string) ($first->tujuan ?? ''),
                        'urutan' => $urut ?? PHP_INT_MAX,
                        'lead'   => $this->leadTimeRow($first),
                        'id'     => $first->id,
                    ];
                })
                ->sortBy([['urutan', 'asc'], ['lead', 'asc'], ['id', 'asc']])
                ->values();

            foreach ($drops as $i => $d) {
                $upd = [];

                if ($d->lead !== null) {
                    $upd['transport_lead_time'] = $d->lead;               // dasar per area: 2, 3, dst
                    if ($acuan) {
                        $upd['estimasi_tiba'] = date('Y-m-d', strtotime('+' . ($d->lead + $i) . ' days', strtotime($acuan)));
                    }
                }

                if (!$upd) continue;   // acuan/lead kosong -> JANGAN timpa estimasi lama dengan NULL

                DB::table('logistik_pengiriman')
                    ->where('no_shipment', $noShipment)
                    ->whereRaw("COALESCE(tujuan,'') = ?", [$d->tujuan])
                    ->update($upd);
            }
            // SLA tiba ikut estimasi baru (baris yang tanggal tiba-nya sudah diisi)
            DB::table('logistik_pengiriman')
                ->where('no_shipment', $noShipment)
                ->whereRaw("NULLIF(TRIM(tanggal_tiba),'') IS NOT NULL")
                ->whereNotNull('estimasi_tiba')
                ->update(['sla_tiba' => DB::raw("CASE WHEN DATE(tanggal_tiba) <= DATE(estimasi_tiba) THEN 'On Time' ELSE 'Delay' END")]);

            DB::table('logistik_pengiriman')
                ->where('no_shipment', $noShipment)
                ->whereRaw("NULLIF(TRIM(tanggal_tiba),'') IS NOT NULL")
                ->get(['id', 'sla_tiba', 'sla_bongkar'])
                ->each(function ($r) {
                    $l = $this->generateStatusAlert($r->sla_tiba, $r->sla_bongkar ?: '-');
                    DB::table('logistik_pengiriman')->where('id', $r->id)
                        ->update(['status_akhir' => $l['status_akhir'], 'monitoring_alert' => $l['alert']]);
                });
        }

        /** no_shipment berawalan ini tidak ditampilkan di halaman Data Monitoring */
        private const SHIPMENT_DIKECUALIKAN = ['45'];
        /** tujuan yang mengandung teks ini tidak ditampilkan di semua halaman monitoring */
        private const TUJUAN_DIKECUALIKAN = ['MACROSENTRA NIAGA BOGA'];

        private function kecualikanTujuan($query): void
        {
            foreach (self::TUJUAN_DIKECUALIKAN as $nama) {
                $query->whereRaw("UPPER(COALESCE(tujuan,'')) NOT LIKE ?", ['%' . strtoupper($nama) . '%']);
            }
        }

        private function kecualikanShipment($query): void
        {
            foreach (self::SHIPMENT_DIKECUALIKAN as $prefix) {
                $query->whereRaw("COALESCE(TRIM(no_shipment),'') NOT LIKE ?", [$prefix . '%']);
            }
            $this->kecualikanTujuan($query);   // <-- tambah
        }

        /** [planning, tiba, keluar] per gudang */
        private function gudangCycles(): array
        {
            return array_map(
                fn($s) => ["planning_loading{$s}", "tanggal_tiba_gudang{$s}", "tanggal_keluar_gudang{$s}"],
                $this->gudangSuffixes()
            );
        }

        /** SQL: ada siklus gudang menggantung (sudah planning/tiba, belum keluar) */
        private function blockedSql(): string
        {
            $filled = fn($c) => "NULLIF(TRIM({$c}), '') IS NOT NULL";
            $empty  = fn($c) => "NULLIF(TRIM({$c}), '') IS NULL";

            $parts = [];
            foreach ($this->gudangCycles() as [$p, $t, $k]) {
                $parts[] = '((' . $filled($p) . ' OR ' . $filled($t) . ') AND ' . $empty($k) . ')';
            }
            return '(' . implode(' OR ', $parts) . ')';
        }

        /** 1 = keluar gudang di gudang terakhir yang terisi masih kosong */
        private function lastKeluarKosongSql(): string
        {
            $filled = fn($c) => "NULLIF(TRIM({$c}), '') IS NOT NULL";
            $empty  = fn($c) => "NULLIF(TRIM({$c}), '') IS NULL";

            $sql = 'CASE ';
            foreach (array_reverse($this->gudangSuffixes()) as $s) {
                $sql .= 'WHEN (' . $filled("planning_loading{$s}")
                    . ' OR ' . $filled("tanggal_tiba_gudang{$s}")
                    . ' OR ' . $filled("tanggal_keluar_gudang{$s}")
                    . ') THEN (' . $empty("tanggal_keluar_gudang{$s}") . ') ';
            }
            return $sql . 'ELSE 1 END';
        }

        public function exportReport(Request $request)
        {
            $filters = $request->only([
                'periode',
                'tanggal_shipment',
                'pic_monitoring',
                'dist_channel',
                'area',
                'bulan',
                'tahun',
                'keluar_gudang_dari',
                'keluar_gudang_sampai',
                'tgl_dari',
                'tgl_sampai',
                'col_filter',
                'col_sort_key',
                'col_sort_dir',   // <-- tambah
            ]);
            $name = 'Monitoring_Dashboard_' . date('Ymd_His') . '.xlsx';
            $dir  = storage_path('app/private');
            if (!is_dir($dir)) mkdir($dir, 0775, true);
            $path = $dir . '/' . $name;


            (new MonitoringSlicerExport($filters))->build($path);


            $wanted = MonitoringSlicerExport::SLICER_HEADS;
            XlsxSlicerInjector::inject(
                $path,
                'Dashboard',
                $wanted,
                MonitoringSlicerExport::slicerSlots(count($wanted))
            );

            return response()->download($path, $name)->deleteFileAfterSend(true);
        }

        private function gudangSuffixes(): array
        {
            return array_keys(self::GUDANG);
        }

        // =====================================================
        // DASHBOARD
        // =====================================================
        public function dashboard()
        {
            $total_data = $this->countGroups(LogistikPengiriman::query());

            $total_tiba_ontime = $this->countGroups(LogistikPengiriman::where('sla_tiba', 'On Time'));
            $total_tiba_delay  = $this->countGroups(LogistikPengiriman::where('sla_tiba', 'Delay'));

            $total_bongkar_ontime = $this->countGroups(LogistikPengiriman::where('sla_bongkar', 'On Time'));
            $total_bongkar_delay  = $this->countGroups(LogistikPengiriman::where('sla_bongkar', 'Delay'));

            $total_ontime_total       = $this->countGroups(LogistikPengiriman::where('status_akhir', 'On Time Total'));
            $total_delay_perjalanan   = $this->countGroups(LogistikPengiriman::where('status_akhir', 'Delay Perjalanan'));
            $total_delay_pembongkaran = $this->countGroups(LogistikPengiriman::where('status_akhir', 'Delay Pembongkaran'));
            $total_delay_total        = $this->countGroups(LogistikPengiriman::where('status_akhir', 'Delay Total'));

            $total_in_transit = $this->countGroups($this->inTransitQuery());

            $delivered_ontime = $this->countGroups(LogistikPengiriman::where('monitoring_alert', 'Delivered On Time'));
            $delivered_delay  = $this->countGroups(LogistikPengiriman::where('monitoring_alert', 'Delivered Delay'));

            $belum_tiba = $this->countGroups(LogistikPengiriman::whereNull('tanggal_tiba'));
            $belum_bongkar = $this->countGroups(
                LogistikPengiriman::whereNotNull('tanggal_tiba')->whereNull('tanggal_bongkar')
            );

            // summary area: hitung per grup (shipment + tujuan), bukan per DO
            $summary_area = DB::table('logistik_pengiriman')
                ->whereIn('id', $this->groupIdsQuery(DB::table('logistik_pengiriman')))
                ->select('area', DB::raw('COUNT(*) as total'))
                ->groupBy('area')
                ->orderByDesc('total')
                ->get();

            $grouped = DB::table('logistik_pengiriman')
                ->whereIn('id', $this->groupIdsQuery(DB::table('logistik_pengiriman')));

            $summary_pic_monitoring = (clone $grouped)
                ->select(
                    'pic_monitoring',
                    DB::raw('COUNT(*) as total'),
                    DB::raw("SUM(CASE WHEN tanggal_tiba IS NOT NULL AND estimasi_tiba IS NOT NULL AND DATEDIFF(DATE(tanggal_tiba), DATE(estimasi_tiba)) <= 0 THEN 1 ELSE 0 END) as total_ontime"),
                    DB::raw("SUM(CASE WHEN tanggal_tiba IS NOT NULL AND estimasi_tiba IS NOT NULL AND DATEDIFF(DATE(tanggal_tiba), DATE(estimasi_tiba)) > 0 THEN 1 ELSE 0 END) as total_delay"),
                    DB::raw("SUM(CASE WHEN NULLIF(TRIM(tanggal_tiba), '') IS NULL THEN 1 ELSE 0 END) as total_belum_tiba"),
                    DB::raw("SUM(CASE WHEN NULLIF(TRIM(tanggal_tiba), '') IS NULL AND estimasi_tiba IS NOT NULL AND DATE(estimasi_tiba) < CURDATE() THEN 1 ELSE 0 END) as total_lewat_estimasi")
                )
                ->whereNotNull('pic_monitoring')
                ->where('pic_monitoring', '!=', '')
                ->groupBy('pic_monitoring')
                ->orderByDesc('total')
                ->get();

            $emptyTiba        = "NULLIF(TRIM(tanggal_tiba), '') IS NULL";
            $lastKeluarKosong = $this->lastKeluarKosongSql();

            $alertPerPeriode = function (callable $kondisi) use ($grouped) {
                $q = (clone $grouped)
                    ->selectRaw('pic_monitoring AS nama, periode_shipment, COUNT(*) AS total')
                    ->whereNotNull('pic_monitoring')
                    ->where('pic_monitoring', '!=', '');

                return $kondisi($q)
                    ->groupBy('pic_monitoring', 'periode_shipment')
                    ->orderByRaw('RIGHT(periode_shipment, 4), LEFT(periode_shipment, 2)')
                    ->get()
                    ->groupBy('nama');
            };

            $alert_pic_belum = $alertPerPeriode(fn($q) => $q
                ->whereRaw($emptyTiba)
                ->whereRaw("({$lastKeluarKosong}) = 1"));

            $alert_pic_sudah = $alertPerPeriode(fn($q) => $q
                ->whereRaw($emptyTiba)
                ->whereRaw("({$lastKeluarKosong}) = 0"));

            return view('monitoring.dashboard', compact(
                'total_data',
                'total_tiba_ontime',
                'total_tiba_delay',
                'total_in_transit',
                'total_bongkar_ontime',
                'total_bongkar_delay',
                'total_ontime_total',
                'total_delay_perjalanan',
                'total_delay_pembongkaran',
                'total_delay_total',
                'delivered_ontime',
                'delivered_delay',
                'belum_tiba',
                'belum_bongkar',
                'summary_area',
                'summary_pic_monitoring',
                'alert_pic_belum',
                'alert_pic_sudah'
            ));
        }
        private function alertDetailQuery(Request $request): array
        {
            $tipe    = (string) $request->input('tipe');
            $nama    = (string) $request->input('nama');
            $periode = (string) $request->input('periode_shipment');

            abort_unless(in_array($tipe, ['monitoring_belum', 'monitoring_sudah'], true), 404);

            // sama persis dengan $grouped di dashboard()
            $grouped = DB::table('logistik_pengiriman')
                ->whereIn('id', $this->groupIdsQuery(DB::table('logistik_pengiriman')));

            $q = (clone $grouped)
                ->selectRaw("logistik_pengiriman.*, NULLIF(DATE(" . $this->keluarTerakhirSql() . "), '1900-01-01') AS keluar_terakhir")
                ->where('pic_monitoring', $nama)
                ->whereRaw("NULLIF(TRIM(tanggal_tiba), '') IS NULL")
                ->whereRaw('(' . $this->lastKeluarKosongSql() . ') = ' . ($tipe === 'monitoring_belum' ? 1 : 0));

            if ($periode === 'KOSONG') {
                $q->whereRaw("NULLIF(TRIM(periode_shipment), '') IS NULL");
            } elseif ($periode !== 'SEMUA') {
                $q->where('periode_shipment', $periode);
            }
            $judul = $tipe === 'monitoring_belum'
                ? 'Belum input sama sekali (belum keluar gudang, tgl tiba kosong)'
                : 'Sudah keluar gudang, tgl tiba belum diinput';

            return [$q->orderBy('no_shipment')->orderBy('tujuan'), $nama, $periode, $judul];
        }

        public function alertDetail(Request $request)
        {
            [$q, $nama, $periode, $judul] = $this->alertDetailQuery($request);

            $list = $q->paginate(50)->withQueryString();
            $back = $request->input('back', route('monitoring.dashboard', [], false));

            return view('monitoring.alert_detail', compact('list', 'nama', 'periode', 'judul', 'back'));
        }

        public function alertDetailExport(Request $request)
        {
            [$q, $nama, $periode] = $this->alertDetailQuery($request);

            $d = fn($v) => $v ? date('d-m-Y', strtotime($v)) : '';

            $rows = $q->get()->values()->map(fn($r, $i) => [
                $i + 1,
                $r->periode_shipment,
                $d($r->tanggal_shipment),
                $r->planner,
                $r->pic_monitoring,
                $r->no_shipment,
                $r->tujuan,
                $r->area,
                $r->mobil,
                $d($r->rencana_kirim),
                $d($r->tanggal_dpt_unit),
                $d($r->keluar_terakhir),
                $d($r->tanggal_tiba),
                $d($r->tanggal_bongkar),
            ]);

            $head = [
                'No',
                'Periode',
                'Tgl Shipment',
                'Planner',
                'PIC Monitoring',
                'No Shipment',
                'Tujuan',
                'Area',
                'Mobil',
                'Rencana Kirim',
                'Dapat Unit',
                'Keluar Gudang Terakhir',
                'Tgl Tiba',
                'Tgl Bongkar'
            ];

            $export = new class($rows, $head) implements FromCollection, WithHeadings {
                private $rows;
                private $head;
                public function __construct($rows, $head)
                {
                    $this->rows = $rows;
                    $this->head = $head;
                }
                public function collection()
                {
                    return $this->rows;
                }
                public function headings(): array
                {
                    return $this->head;
                }
            };

            $file = 'Alert_' . preg_replace('/[^A-Za-z0-9]+/', '_', $nama) . '_' . ($periode ?: 'semua') . '_' . date('Ymd_His') . '.xlsx';

            return Excel::download($export, $file);
        }

        /** Validasi isian monitoring. Kembalikan daftar pesan (kosong = lolos). */
        private function cekMonitoring(array $d, LogistikPengiriman $l): array
        {
            $err = [];

            // tanggal: tahun 4 digit + tanggal nyata. Return timestamp hari, atau null.
            $tgl = function ($v, $label) use (&$err) {
                $v = is_string($v) ? trim($v) : $v;
                if ($v === null || $v === '') return null;
                if (
                    !preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m)
                    || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])
                    || $m[1] < 2020 || $m[1] > 2100
                ) {
                    $err[] = "{$label}: tanggal tidak valid ({$v}). Tahun harus 4 digit, contoh 2026.";
                    return null;
                }
                return strtotime(substr($v, 0, 10));
            };

            $jam = function ($v, $label) use (&$err) {
                $v = trim((string) ($v ?? ''));
                if ($v === '') return null;
                if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(:[0-5]\d)?$/', $v, $m)) {
                    $err[] = "{$label} harus format HH:MM, contoh 08:30 (diisi: {$v}).";
                    return null;
                }
                return ((int) $m[1] * 3600) + ((int) $m[2] * 60);
            };

            $tiba    = $tgl($d['tanggal_tiba']    ?? null, 'Tanggal Tiba');
            $bongkar = $tgl($d['tanggal_bongkar'] ?? null, 'Tanggal Bongkar');
            $tgl($d['act_pgi_date'] ?? null, 'Act PGI Date');
            $etd = $tgl($d['etd'] ?? null, 'ETD');
            $eta = $tgl($d['eta'] ?? null, 'ETA');
            $atd = $tgl($d['atd'] ?? null, 'ATD');
            $ata = $tgl($d['ata'] ?? null, 'ATA');

            $jTiba    = $jam($d['waktu_tiba']    ?? null, 'Jam Tiba');
            $jBongkar = $jam($d['waktu_bongkar'] ?? null, 'Jam Bongkar');

            // jam tanpa tanggal
            if (empty($d['tanggal_tiba'])    && trim((string) ($d['waktu_tiba'] ?? ''))    !== '') $err[] = 'Jam Tiba diisi tapi Tanggal Tiba kosong.';
            if (empty($d['tanggal_bongkar']) && trim((string) ($d['waktu_bongkar'] ?? '')) !== '') $err[] = 'Jam Bongkar diisi tapi Tanggal Bongkar kosong.';

            // bongkar tanpa tiba
            if ($bongkar && !$tiba && empty($d['tanggal_tiba'])) {
                $err[] = 'Tanggal Bongkar diisi tapi Tanggal Tiba masih kosong.';
            }

            // bongkar lebih awal dari tiba (tanggal + jam)
            if ($tiba && $bongkar) {
                $a = $tiba + ($jTiba ?? 0);
                $b = $bongkar + ($jBongkar ?? 0);
                if ($b < $a) $err[] = 'Waktu Bongkar lebih awal dari waktu Tiba.';
            }

            // tiba lebih awal dari keluar gudang terakhir
            $keluar = $this->getKeluarGudangInfo($l)['keluar'];
            if ($tiba && $keluar && $tiba < strtotime(date('Y-m-d', $keluar))) {
                $err[] = 'Tanggal Tiba (' . date('d-m-Y', $tiba) . ') lebih awal dari tanggal keluar gudang (' . date('d-m-Y', $keluar) . ').';
            }

            // transport laut
            if ($etd && $eta && $eta < $etd) $err[] = 'ETA lebih awal dari ETD.';
            if ($atd && $ata && $ata < $atd) $err[] = 'ATA lebih awal dari ATD.';

            // angka
            foreach (['selisih_qty' => 'Selisih Qty', 'biaya_kuli' => 'Biaya Kuli', 'act_urutan_bongkar' => 'Urutan Bongkar'] as $k => $label) {
                $v = $d[$k] ?? null;
                if ($v !== null && $v !== '' && !is_numeric($v)) $err[] = "{$label} harus angka (diisi: {$v}).";
            }
            if (isset($d['biaya_kuli']) && is_numeric($d['biaya_kuli']) && $d['biaya_kuli'] < 0) {
                $err[] = 'Biaya Kuli tidak boleh negatif.';
            }
            if (isset($d['act_urutan_bongkar']) && is_numeric($d['act_urutan_bongkar']) && $d['act_urutan_bongkar'] < 0) {
                $err[] = 'Urutan Bongkar tidak boleh negatif.';
            }

            // selisih qty tidak boleh melebihi total DO satu grup
            if (isset($d['selisih_qty']) && is_numeric($d['selisih_qty']) && $d['selisih_qty'] > 0) {
                $total = (float) LogistikPengiriman::where('no_shipment', $l->no_shipment)
                    ->whereRaw("COALESCE(tujuan,'') = ?", [(string) $l->tujuan])
                    ->sum('total_do_qty_car');
                if ($total > 0 && $d['selisih_qty'] > $total) {
                    $err[] = "Selisih Qty ({$d['selisih_qty']}) lebih besar dari Total DO Qty ({$total}).";
                }
            }

            return $err;
        }

        /** Terjemahkan exception jadi daftar kalimat yang bisa dibaca user */
        private function pesanList(\Throwable $e): array
        {
            if ($e instanceof ValidationException) {
                return $e->errors()['input'] ?? array_merge(...array_values($e->errors()));
            }
            if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                return ['Data tidak ditemukan. Kemungkinan sudah dihapus user lain. Refresh halaman.'];
            }

            $msg = $e->getMessage();

            if (preg_match("/Incorrect (?:datetime|date|time|integer|decimal) value: '([^']*)' for column '([^']+)'/", $msg, $m)) {
                return ['Kolom ' . ucwords(str_replace('_', ' ', $m[2])) . " berisi nilai yang salah: '{$m[1]}'. Untuk tanggal, pastikan tahun 4 digit (contoh 2026)."];
            }
            if (preg_match("/Data too long for column '([^']+)'/", $msg, $m)) {
                return ['Isian ' . ucwords(str_replace('_', ' ', $m[1])) . ' terlalu panjang. Persingkat lalu simpan lagi.'];
            }
            if (preg_match("/Unknown column '([^']+)'/", $msg, $m)) {
                return ["Kolom {$m[1]} belum ada di database. Hubungi admin untuk menjalankan migrasi."];
            }
            if (preg_match("/Out of range value for column '([^']+)'/", $msg, $m)) {
                return ['Angka di kolom ' . ucwords(str_replace('_', ' ', $m[1])) . ' di luar batas.'];
            }
            if (stripos($msg, 'Deadlock') !== false || stripos($msg, 'Lock wait timeout') !== false) {
                return ['Data sedang dipakai user lain. Coba simpan lagi.'];
            }

            return ['Terjadi kesalahan di server. Hubungi admin. (' . mb_substr($msg, 0, 120) . ')'];
        }

        private function friendlyError(\Throwable $e): string
        {
            return implode(' ', $this->pesanList($e));
        }

        // =====================================================
        // ATURAN PIC MONITORING (otomatis dari no_shipment + planner)
        //  1. no_shipment diawali 42000  -> Dani (planner siapa pun, termasuk Devin / Nova)
        //  2. selain 42000 (mis. 45000)  -> PIC = nama plannernya sendiri
        //     (hanya untuk Rico, Dhea, Fadel, Devin, Nova; Dani TIDAK dipakai untuk 4500)
        //  3. planner lain / kosong      -> null (PIC tidak diubah)
        // =====================================================
        private const PIC_BY_SHIPMENT_PREFIX = ['42000' => 'Dani'];
        private const PIC_SELF_PLANNERS      = ['rico', 'dhea', 'fadel', 'devin', 'nova'];

        private function resolvePic(?string $noShipment, ?string $planner): ?string
        {
            $sh = trim((string) $noShipment);

            foreach (self::PIC_BY_SHIPMENT_PREFIX as $prefix => $pic) {
                if ($sh !== '' && str_starts_with($sh, (string) $prefix)) {
                    return $pic;
                }
            }

            $key = mb_strtolower(trim((string) $planner));

            return in_array($key, self::PIC_SELF_PLANNERS, true) ? ucfirst($key) : null;
        }

        /**
         * Isi pic_monitoring di database sesuai aturan di atas.
         * $force = false : hanya yang masih kosong. $force = true : timpa semua.
         * Return jumlah baris yang diupdate.
         */
        private function fillPicMonitoring(bool $force = false): int
        {
            $combos = DB::table('logistik_pengiriman')
                ->selectRaw('LEFT(TRIM(no_shipment), 5) AS pref, planner')
                ->whereNotNull('no_shipment')
                ->groupByRaw('LEFT(TRIM(no_shipment), 5), planner')
                ->get();

            $total = 0;

            foreach ($combos as $c) {
                $pic = $this->resolvePic($c->pref, $c->planner);
                if ($pic === null) {
                    continue;
                }

                $u = DB::table('logistik_pengiriman')
                    ->whereRaw('LEFT(TRIM(no_shipment), 5) = ?', [$c->pref]);

                $c->planner === null ? $u->whereNull('planner') : $u->where('planner', $c->planner);

                if (!$force) {
                    $u->where(fn($w) => $w->whereNull('pic_monitoring')->orWhere('pic_monitoring', ''));
                }

                $total += $u->update(['pic_monitoring' => $pic]);
            }

            return $total;
        }

        /** Endpoint manual: POST /monitoring/fill-pic  (tambah force=1 untuk menimpa semua) */
        public function fillPic(Request $request)
        {
            $n = $this->fillPicMonitoring($request->boolean('force'));
            Cache::forget('monitoring_pic_list');

            return response()->json([
                'status'  => 'success',
                'updated' => $n,
                'message' => "{$n} baris diupdate",
            ]);
        }

        public function export(Request $request)
        {
            $filters = $request->only([
                'periode',
                'tanggal_shipment',
                'pic_monitoring',
                'dist_channel',
                'area',
                'bulan',
                'tahun',
                'keluar_gudang_dari',
                'keluar_gudang_sampai',
                'tgl_dari',
                'tgl_sampai',
                'col_filter',
                'col_sort_key',
                'col_sort_dir',   // <-- tambah
            ]);

            return (new MonitoringFastExport($filters))
                ->download('Monitoring_Logistik_' . date('Ymd_His') . '.xlsx');
        }


        /** Filter + sort dari menu header. Dipakai tabel dan export. Panggil SEBELUM orderBy lain. */
        /** Filter dari menu header (aman untuk query yang di-group) */
        public function applyHeaderFilter($query, array $filters): void
        {
            $this->applyKolomFilter($query, (array) ($filters['col_filter'] ?? []));
        }

        /** Sort dari menu header (hanya untuk query baris data). Return true kalau ada sort. */
        public function applyHeaderSort($query, array $filters): bool
        {
            $key = (string) ($filters['col_sort_key'] ?? '');
            $dir = strtolower((string) ($filters['col_sort_dir'] ?? ''));
            $cfg = $this->kolomFilter();

            if (!isset($cfg[$key]) || !in_array($dir, ['asc', 'desc'], true)) return false;

            $query->orderByRaw('(' . ($cfg[$key]['sort'] ?? $cfg[$key]['expr']) . ') ' . strtoupper($dir));
            return true;
        }
        // =====================================================
        // HALAMAN DATA MONITORING
        // View ambil data lewat DataTables server-side (dataAjax()).
        // Di sini hanya kirim dropdown list (di-cache 1 jam).
        // Daftar shipment untuk modal laut diambil lazy lewat shipmentList().
        // =====================================================
        public function dataLogistik(Request $request)
        {
            // belum pilih periode -> ke halaman pilih periode
            $periode = $this->multiInput($request, 'periode');
            if (empty($periode)) {
                return redirect()->route('monitoring.periode');
            }

            $areaList = Cache::remember('monitoring_area_list', 3600, fn() =>
            LogistikPengiriman::whereNotNull('area')->distinct()->orderBy('area')->pluck('area'));

            $distChannelList = Cache::remember('monitoring_dist_channel_list', 3600, fn() =>
            LogistikPengiriman::whereNotNull('dist_channel')->where('dist_channel', '!=', '')
                ->distinct()->orderBy('dist_channel')->pluck('dist_channel'));

            $picList = Cache::remember('monitoring_pic_list', 3600, fn() =>
            LogistikPengiriman::whereNotNull('pic_monitoring')
                ->distinct()->orderBy('pic_monitoring')->pluck('pic_monitoring'));

            // tanggal_shipment paling baru di periode yang dipilih (sama dengan halaman Pilih Periode)
            $q = DB::table('logistik_pengiriman');
            $this->kecualikanShipment($q);
            $shipmentTerakhir = $q
                ->whereIn(DB::raw("COALESCE(NULLIF(TRIM(periode_shipment),''),'__kosong__')"), $periode)
                ->max('tanggal_shipment');

            return view('monitoring.data_monitoring', compact(
                'periode',
                'areaList',
                'picList',
                'distChannelList',
                'shipmentTerakhir'
            ));
        }

        /** Daftar shipment (periode terpilih) untuk modal Shipment Laut. Dipanggil saat modal dibuka. */
        public function shipmentList(Request $request)
        {
            if (empty($this->multiInput($request, 'periode'))) {
                return response()->json([]);
            }

            $q = LogistikPengiriman::query()->whereNotNull('no_shipment');
            $this->applyCommonFilters($q, $request);

            $rows = $q
                ->selectRaw('no_shipment, MAX(tujuan) as tujuan, MAX(nama_kapal) as nama_kapal,
                            MAX(etd) as etd, MAX(eta) as eta, MAX(atd) as atd, MAX(ata) as ata')
                ->groupBy('no_shipment')
                ->orderBy('no_shipment')
                ->get();

            $d = fn($v) => $v ? date('Y-m-d', strtotime($v)) : '';

            return response()->json($rows->map(fn($s) => [
                'no_shipment' => $s->no_shipment,
                'tujuan'      => $s->tujuan,
                'nama_kapal'  => $s->nama_kapal,
                'etd'         => $d($s->etd),
                'eta'         => $d($s->eta),
                'atd'         => $d($s->atd),
                'ata'         => $d($s->ata),
            ])->values());
        }

        public function updateTransportLaut(Request $request)
        {
            $request->validate(['no_shipment' => 'required']);

            $data = array_filter([
                'nama_kapal' => $request->nama_kapal,
                'etd'        => $request->etd,
                'eta'        => $request->eta,
                'atd'        => $request->atd,
                'ata'        => $request->ata,
            ], fn($v) => $v !== null && $v !== '');

            if (empty($data)) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Tidak ada data yang diisi',
                ], 422);
            }

            $err = [];
            foreach (['etd' => 'ETD', 'eta' => 'ETA', 'atd' => 'ATD', 'ata' => 'ATA'] as $k => $label) {
                $v = $request->$k;
                if ($v && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1]) || $m[1] < 2020 || $m[1] > 2100)) {
                    $err[] = "{$label}: tanggal tidak valid ({$v}). Tahun harus 4 digit.";
                }
            }
            if ($request->etd && $request->eta && $request->eta < $request->etd) $err[] = 'ETA lebih awal dari ETD.';
            if ($request->atd && $request->ata && $request->ata < $request->atd) $err[] = 'ATA lebih awal dari ATD.';
            if ($err) {
                return response()->json(['status' => 'error', 'title' => 'Data gagal disimpan', 'message' => implode("\n", $err), 'errors' => $err], 422);
            }

            try {
                LogistikPengiriman::where('no_shipment', $request->no_shipment)->update($data);
            } catch (\Throwable $e) {
                report($e);
                $errs = $this->pesanList($e);
                return response()->json(['status' => 'error', 'title' => 'Gagal menyimpan', 'message' => implode("\n", $errs), 'errors' => $errs], 500);
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'Data transport laut berhasil diupdate',
            ]);
        }

        /** 1 id wakil (MIN id) per shipment + tujuan dari query yang sudah terfilter */
        private function groupIdsQuery($query)
        {
            $q = (clone $query);
            $this->kecualikanTujuan($q);

            return $q
                ->select(DB::raw('MIN(id) as id'))
                ->groupByRaw("COALESCE(NULLIF(TRIM(no_shipment),''), CONCAT('id', id)), COALESCE(tujuan,'')");
        }

        private function countGroups($query): int
        {
            return DB::query()->fromSub($this->groupIdsQuery($query), 'g')->count();
        }

        /** jumlah per shipment + tujuan untuk baris yang tampil di halaman ini */
        private function groupAgg($rows): array
        {
            $shipments = $rows->pluck('no_shipment')
                ->filter(fn($v) => trim((string) $v) !== '')->unique()->values();

            if ($shipments->isEmpty()) return [];

            return LogistikPengiriman::query()
                ->whereIn('no_shipment', $shipments)
                ->select(
                    'no_shipment',
                    DB::raw("COALESCE(tujuan,'') as tujuan_key"),
                    DB::raw('COUNT(*) as jml_do'),
                    DB::raw('SUM(COALESCE(total_do_qty_car,0)) as sum_qty'),
                    DB::raw('SUM(COALESCE(selisih_qty,0)) as sum_selisih'),
                    DB::raw('SUM(COALESCE(qty_monitoring,0)) as sum_qty_mon'),
                    DB::raw('SUM(COALESCE(total_biaya_kuli,0)) as sum_kuli')
                )
                ->groupBy('no_shipment', 'tujuan_key')
                ->get()
                ->keyBy(fn($g) => $g->no_shipment . '|' . $g->tujuan_key)
                ->all();
        }

        private function multiInput(Request $request, string $key): array
        {
            return array_values(array_filter(
                (array) $request->input($key, []),
                fn($v) => $v !== null && $v !== ''
            ));
        }

        private function applyCommonFilters($query, Request $request): void
        {
            $this->kecualikanShipment($query);

            $periode = $this->multiInput($request, 'periode');
            if ($request->filled('tanggal_shipment')) {
                $query->whereDate('tanggal_shipment', $request->input('tanggal_shipment'));
            }
            if (!empty($periode)) {
                $kosong = in_array('__kosong__', $periode, true);
                $vals   = array_values(array_filter($periode, fn($v) => $v !== '__kosong__'));

                $query->where(function ($q) use ($vals, $kosong) {
                    if ($vals) {
                        $q->whereIn('periode_shipment', $vals);
                    }
                    if ($kosong) {
                        $q->orWhereNull('periode_shipment')->orWhere('periode_shipment', '');
                    }
                });
            }
            if ($request->filled('jenis')) {
                $query->where('transportasi', strtoupper($request->input('jenis')));
            }

            foreach (['area', 'pic_monitoring', 'dist_channel'] as $col) {
                $vals = $this->multiInput($request, $col);
                if (!empty($vals)) {
                    $query->whereIn($col, $vals);
                }
            }

            // semua filter tanggal keluar gudang memakai keluar TERAKHIR dari semua gudang
            $keluarTerakhir = $this->keluarTerakhirSql();

            foreach (['bulan' => 'MONTH', 'tahun' => 'YEAR'] as $key => $fn) {
                $vals = array_map('intval', $this->multiInput($request, $key));
                if (!empty($vals)) {
                    $ph = implode(',', array_fill(0, count($vals), '?'));
                    $query->whereRaw("{$fn}({$keluarTerakhir}) IN ({$ph})", $vals);
                }
            }

            if ($request->filled('keluar_gudang_dari')) {
                $query->whereRaw("DATE({$keluarTerakhir}) >= ?", [$request->input('keluar_gudang_dari')]);
            }
            if ($request->filled('keluar_gudang_sampai')) {
                $query->whereRaw("DATE({$keluarTerakhir}) <= ?", [$request->input('keluar_gudang_sampai')]);
            }
        }

        // =====================================================
        // ENDPOINT SERVER-SIDE DATATABLES
        // =====================================================
        public function dataAjax(Request $request)
        {
            $draw        = (int) $request->input('draw', 1);
            $start       = (int) $request->input('start', 0);
            $length      = (int) $request->input('length', 10);
            $searchValue = trim((string) $request->input('search.value', ''));
            // jalur pendek khusus klik alert
if ($request->filled('alert_shipment')) {
    $rows = LogistikPengiriman::where('no_shipment', $request->input('alert_shipment'))
        ->orderBy('id')
        ->get()
        ->reject(fn($r) => \Illuminate\Support\Str::contains(strtoupper((string) $r->tujuan), self::TUJUAN_DIKECUALIKAN))
        ->groupBy(fn($r) => (string) $r->tujuan)
        ->map(function ($g) {
            $r = $g->first();
            $r->jml_do = $g->count();
            foreach (['total_do_qty_car', 'qty_monitoring', 'total_biaya_kuli'] as $k) {
                $r->$k = $g->sum(fn($x) => (float) $x->$k);
            }
            $r->selisih_qty = $g->sum(fn($x) => (float) $x->selisih_qty) ?: null;
            return $r;
        })
        ->sortKeys()
        ->values();

    return $this->responTabel($rows, $draw, $rows->count(), $rows->count());
}

            $baseQuery = LogistikPengiriman::query();

            // ================= FILTER =================
            $this->applyCommonFilters($baseQuery, $request);
            if ($request->filled('alert_shipment')) {
        $baseQuery->where('no_shipment', $request->input('alert_shipment'));
    }

            $kelFilter = array_filter((array) $request->input('kelengkapan', []));
            if (!empty($kelFilter)) {
                $levelMap = [
                    'lengkap'           => [1],
                    'sampai_tujuan'     => [2],
                    'belum_lengkap'     => [3],
                    'belum_jatuh_tempo' => [0],
                ];
                $levels = [];
                foreach ($kelFilter as $f) {
                    if (is_string($f) && isset($levelMap[$f])) {
                        $levels = array_merge($levels, $levelMap[$f]);
                    }
                }
                $levels = array_values(array_unique($levels));

                if (!empty($levels) && count($levels) < 4) {
                    $baseQuery->whereRaw('(' . $this->kelengkapanSql() . ') IN (' . implode(',', $levels) . ')');
                }
            }

            // hitung jumlah GRUP (shipment + tujuan), bukan jumlah baris DO.
            // Di-cache 60 detik per kombinasi filter (ganti halaman / urutan / search tidak menghitung ulang).
            $this->applyKolomFilter($baseQuery, (array) $request->input('col_filter', []));
            $kunciTotal = 'monitoring.total.' . md5(json_encode(
                $request->except(['draw', 'start', 'length', 'order', 'columns', 'search', '_', 'kelengkapan_sort', 'col_sort_key', 'col_sort_dir'])
            ));
            $totalRecords = Cache::remember($kunciTotal, 60, fn() => $this->countGroups($baseQuery));

            // ================= GLOBAL SEARCH =================
            if ($searchValue !== '') {
                $baseQuery->where(function ($q) use ($searchValue) {
                    foreach (['no_shipment', 'tujuan', 'area', 'ekpedisi', 'dist_channel', 'pic_monitoring', 'remarks'] as $col) {
                        $q->orWhere($col, 'like', "%{$searchValue}%");
                    }
                });

                $recordsFiltered = $this->countGroups($baseQuery);
            } else {
                // tanpa search -> sama dengan total, hemat 1 query GROUP BY berat
                $recordsFiltered = $totalRecords;
            }

            // 1 baris wakil per shipment + tujuan.
            $query = LogistikPengiriman::query()
                ->whereIn('id', $this->groupIdsQuery($baseQuery));

            $orderColumnMap = [
                0 => 'tanggal_keluar_gudang',
                1 => 'act_pgi_date',
                2 => 'dist_channel',
                3 => 'area',
                4 => 'no_shipment',
                5 => 'tujuan',
                6 => 'ekpedisi',
                7 => 'pic_monitoring',
                8 => 'status_kendaraan',
                10 => 'act_urutan_bongkar',
                11 => 'estimasi_tiba',
                12 => 'tanggal_tiba',
                13 => 'tanggal_bongkar',
                14 => 'reason_tiba',
                15 => 'reason_bongkar',
                16 => 'etd',
                17 => 'eta',
                18 => 'atd',
                19 => 'ata',
                20 => 'nama_kapal',
                21 => 'remarks',
                22 => 'lama_perjalanan',
                23 => 'sla_tiba',
                25 => 'overstay_days',
                26 => 'sla_bongkar',
                27 => 'total_do_qty_car',
                28 => 'selisih_qty',
                29 => 'biaya_kuli',
                30 => 'total_biaya_kuli',
                31 => 'qty_monitoring',
                32 => 'remarks_qty',
            ];

            $orderCol = $request->input('order.0.column');
            $orderDir = strtolower($request->input('order.0.dir', 'asc')) === 'desc' ? 'DESC' : 'ASC';

            $kelSort = strtolower((string) $request->input('kelengkapan_sort', ''));
            if (in_array($kelSort, ['asc', 'desc'], true)) {
                $query->orderByRaw('(' . $this->kelengkapanSql() . ') ' . strtoupper($kelSort));
            }

            $colKey = (string) $request->input('col_sort_key', '');
            $colDir = strtolower((string) $request->input('col_sort_dir', ''));
            $cfgKol = $this->kolomFilter();
            if (isset($cfgKol[$colKey]) && in_array($colDir, ['asc', 'desc'], true)) {
                $query->orderByRaw('(' . ($cfgKol[$colKey]['sort'] ?? $cfgKol[$colKey]['expr']) . ') ' . strtoupper($colDir));
            }

            $query->orderByRaw("CASE WHEN NULLIF(TRIM(tanggal_bongkar), '') IS NOT NULL THEN 1 ELSE 0 END ASC");
            $query->orderByRaw('(' . $this->prioritasTampilSql() . ') ASC');

            if ($orderCol !== null && (int) $orderCol === 0) {
                $query->orderByRaw($this->keluarTerakhirSql() . " {$orderDir}");
            } elseif ($orderCol !== null && isset($orderColumnMap[$orderCol])) {
                $query->orderBy($orderColumnMap[$orderCol], $orderDir);
            } else {
                $query->orderByRaw($this->keluarTerakhirSql() . ' ASC');
            }

            // tujuan ikut diurutkan supaya tujuan dalam 1 shipment berdekatan
            $query->orderBy('no_shipment', 'ASC')
                ->orderBy('tujuan', 'ASC')
                ->orderBy('act_urutan_bongkar', 'ASC');

            $rows = $query->skip($start)->take($length)->get();

            // ============ jumlahkan angka per shipment + tujuan ============
            $groupAgg = $this->groupAgg($rows);

            foreach ($rows as $r) {
                $r->jml_do = 1;
                $g = $groupAgg[$r->no_shipment . '|' . ($r->tujuan ?? '')] ?? null;

                if ($g) {
                    $r->jml_do           = (int) $g->jml_do;
                    $r->total_do_qty_car = $g->sum_qty;
                    $r->selisih_qty      = ((float) $g->sum_selisih) ?: null;
                    $r->qty_monitoring   = $g->sum_qty_mon;
                    $r->total_biaya_kuli = $g->sum_kuli;
                }
            }

              return $this->responTabel($rows, $draw, $totalRecords, $recordsFiltered);

        }

        private function responTabel($rows, int $draw, int $total, int $filtered)
{
    foreach ($rows->groupBy('no_shipment') as $items) {
        $info     = $this->getKeluarGudangInfo($items->first());
        $keluar   = $info['keluar'];
        $blocked  = $info['blocked'];
        $lead     = (int) ($items->first()->transport_lead_time ?? 0);
        $estimasi = (!$blocked && $keluar) ? strtotime("+{$lead} days", $keluar) : null;

        foreach ($items as $r) {
            $r->_keluar           = $keluar;
            $r->_blocked          = $blocked;
            $r->_blocked_status   = $info['blocked_status'];
            $r->_tanggal_estimasi = $r->estimasi_tiba ? strtotime($r->estimasi_tiba) : $estimasi;
        }
    }

    $opsi = function (string $cache, string $kolom, string $placeholder) {
        $list = Cache::remember($cache, 3600, fn() => DB::table('akurasi3')->distinct()->pluck($kolom));
        $html = '<option value="">' . e($placeholder) . '</option>';
        foreach ($list as $o) {
            $html .= '<option value="' . e($o) . '">' . e($o) . '</option>';
        }
        return $html;
    };

    $lists = [
        'optQty'     => $opsi('monitoring_akurasi_qty', 'remarks_qty', 'Pilih Reason Qty'),
        'optTiba'    => $opsi('monitoring_akurasi_tiba', 'akurasi_waktu_tiba', 'Pilih Reason Tiba'),
        'optBongkar' => $opsi('monitoring_akurasi_bongkar', 'akurasi_waktu_bongkar', 'Pilih Reason Bongkar'),
    ];

    return response()->json([
        'draw'            => $draw,
        'recordsTotal'    => $total,
        'recordsFiltered' => $filtered,
        'data'            => $rows->map(fn($r) => $this->renderRowColumns($r, $lists))->values(),
    ]);
}

        /** Daftar kolom yang bisa di-sort/filter dari header. expr = nilai yang difilter, sort = (opsional) ekspresi urutan */
        private function kolomFilter(): array
        {
            $filled = fn($c) => "NULLIF(TRIM({$c}), '') IS NOT NULL";
            $keluar = $this->keluarTerakhirSql();
            $lead   = "CAST(COALESCE(NULLIF(TRIM(transport_lead_time),''),0) AS UNSIGNED)";
            $est    = "DATE(COALESCE(NULLIF(TRIM(estimasi_tiba),''),
                    CASE WHEN {$keluar} > '1900-01-01' THEN DATE_ADD({$keluar}, INTERVAL {$lead} DAY) END))";
            $blocked = $this->blockedSql();
            $sisa    = "DATEDIFF({$est}, CURDATE())";

            // angka grup (shipment + tujuan), sama seperti yang tampil di tabel
            $sumGrup = fn($col) => "(SELECT SUM(COALESCE(x.{$col},0)) FROM logistik_pengiriman x
            WHERE x.no_shipment = logistik_pengiriman.no_shipment
            AND COALESCE(x.tujuan,'') = COALESCE(logistik_pengiriman.tujuan,''))";

            $alert = "CASE
            WHEN {$filled('tanggal_bongkar')} THEN 'Sudah Selesai'
            WHEN {$filled('tanggal_tiba')} THEN 'Tiba (Belum Bongkar)'
            WHEN {$blocked} THEN 'Di Gudang Berikutnya'
            WHEN {$est} IS NULL THEN NULL
            WHEN {$sisa} < 0 THEN CONCAT('Pending Tiba H+', ABS({$sisa}))
            WHEN {$sisa} <= 7 THEN CONCAT('H-', {$sisa})
            ELSE 'ON TRACK' END";

            $alertSort = "CASE
            WHEN {$filled('tanggal_bongkar')} THEN 100000
            WHEN {$filled('tanggal_tiba')} THEN 99999
            WHEN {$blocked} THEN 99998
            ELSE COALESCE({$sisa}, 99997) END";

            $statusBongkar = "CASE
            WHEN {$filled('tanggal_bongkar')} THEN 'Sudah Bongkar'
            WHEN {$filled('tanggal_tiba')} THEN CONCAT('Pending Bongkar H+', GREATEST(0, DATEDIFF(CURDATE(), DATE(tanggal_tiba))))
            ELSE NULL END";

            $statusBongkarSort = "CASE
            WHEN {$filled('tanggal_bongkar')} THEN -1
            WHEN {$filled('tanggal_tiba')} THEN GREATEST(0, DATEDIFF(CURDATE(), DATE(tanggal_tiba)))
            ELSE -2 END";

            return [
                'keluar_gudang'    => ['expr' => "NULLIF(DATE({$keluar}),'1900-01-01')", 'type' => 'date', 'sort' => $keluar],
                'dist_channel'     => ['expr' => 'dist_channel'],
                'area'             => ['expr' => 'area'],
                'no_shipment'      => ['expr' => 'no_shipment'],
                'tujuan'           => ['expr' => 'tujuan'],
                'ekpedisi'         => ['expr' => 'ekpedisi'],
                'alert'            => ['expr' => $alert, 'sort' => $alertSort],
                'estimasi_tiba'    => ['expr' => $est, 'type' => 'date'],
                'lama_perjalanan'  => ['expr' => 'lama_perjalanan'],
                'sla_tiba'         => ['expr' => 'sla_tiba'],
                'status_bongkar'   => ['expr' => $statusBongkar, 'sort' => $statusBongkarSort],
                'overstay_days'    => ['expr' => 'overstay_days'],
                'sla_bongkar'      => ['expr' => 'sla_bongkar'],
                'total_do_qty_car' => ['expr' => $sumGrup('total_do_qty_car')],
                'total_biaya_kuli' => ['expr' => $sumGrup('total_biaya_kuli')],
                'qty_monitoring'   => ['expr' => $sumGrup('qty_monitoring')],
            ];
        }

        /** nilai kolom jadi string seragam; kosong -> '__kosong__' */
        private function kolomVal(string $expr): string
        {
            return "COALESCE(NULLIF(TRIM(CAST(({$expr}) AS CHAR)),''),'__kosong__')";
        }

        private function applyKolomFilter($query, array $filters): void
        {
            $cfg = $this->kolomFilter();

            foreach ($filters as $key => $vals) {
                if (!isset($cfg[$key]) || !is_array($vals)) continue;

                $vals = array_values(array_filter($vals, fn($v) => is_scalar($v) && $v !== ''));
                if (!$vals) continue;

                $ph = implode(',', array_fill(0, count($vals), '?'));
                $query->whereRaw($this->kolomVal($cfg[$key]['expr']) . " IN ({$ph})", array_map('strval', $vals));
            }
        }

        /** Isi checklist filter header: nilai distinct kolom (ikut periode + filter atas) */
        public function columnValues(Request $request)
        {
            $cfg = $this->kolomFilter()[(string) $request->input('key')] ?? null;
            if (!$cfg) return response()->json([], 404);
            if (empty($this->multiInput($request, 'periode'))) return response()->json([]);

            $q = DB::table('logistik_pengiriman');
            $this->applyCommonFilters($q, $request);

            $vals = $q->selectRaw($this->kolomVal($cfg['expr']) . ' AS v')
                ->distinct()->limit(1000)->pluck('v')
                ->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();

            // '(Kosong)' di paling bawah
            $vals = $vals->reject(fn($v) => $v === '__kosong__')->values()
                ->when($vals->contains('__kosong__'), fn($c) => $c->push('__kosong__'));

            $isDate = ($cfg['type'] ?? '') === 'date';

            return response()->json($vals->map(fn($v) => [
                'v' => $v,
                'l' => $v === '__kosong__' ? '(Kosong)' : ($isDate ? date('d-m-Y', strtotime($v)) : $v),
            ])->values());
        }
        /**
         * Bangun 1 baris (array kolom, index HARUS sinkron dengan
         * <thead> di data_monitoring.blade.php).
         */
        private function renderRowColumns($r, array $lists)
        {
            $id = $r->id;

            $textInput = function ($name, $value) {
                return '<input type="text" name="' . $name . '" value="' . e($value) . '">';
            };

            $numberInput = function ($name, $value) {
                return '<input type="number" name="' . $name . '" value="' . e($value) . '">';
            };

            // $optionsHtml sudah jadi (lihat dataAjax); cukup tandai option yang terpilih
            $selectBox = function ($name, $selected, $optionsHtml, $placeholder) {
                $selected = (string) $selected;
                if ($selected !== '') {
                    $needle = 'value="' . e($selected) . '"';
                    $pos = strpos($optionsHtml, $needle);
                    if ($pos !== false) {
                        $optionsHtml = substr_replace($optionsHtml, $needle . ' selected', $pos, strlen($needle));
                    } else {
                        // nilai lama yang tidak ada di daftar tetap ditampilkan
                        $optionsHtml .= '<option value="' . e($selected) . '" selected>' . e($selected) . '</option>';
                    }
                }
                return '<select name="' . $name . '" class="reason-select searchable-select" data-placeholder="' . e($placeholder) . '">'
                    . $optionsHtml . '</select>';
            };

            $keluar        = $r->_keluar ?? null;
            $blocked       = $r->_blocked ?? false;
            $estimasi      = $r->_tanggal_estimasi ?? null;
            $blockedStatus = $r->_blocked_status ?? null;

            $tiba = $r->tanggal_tiba ? strtotime($r->tanggal_tiba) : null;
            $blockedLabel = $blockedStatus === 'sedang'
                ? 'Sedang di Gudang Berikutnya'
                : 'Menuju Gudang Berikutnya';

            $lama_perjalanan = '-';
            if ($tiba && $keluar) {
                $lama_perjalanan = floor(($tiba - $keluar) / 86400);
            }

            $estimasi_show = '-';
            $alert = '';
            $alertClass = 'gray';

            if ($blocked) {
                $estimasi_show = $blockedLabel;
                $alertClass = 'gray';
            } else {
                $estimasi_show = $estimasi ? date('d-m-Y', $estimasi) : '-';

                // Hitung H- hanya kalau belum tiba
                if (!$r->tanggal_tiba && $estimasi) {
                    $today = strtotime(date('Y-m-d'));
                    $hariSisa = floor(($estimasi - $today) / 86400);

                    if ($hariSisa < 0) {
                        $alert = 'Pending Tiba  H+' . abs($hariSisa);
                        $alertClass = 'red';
                    } elseif ($hariSisa == 0) {
                        $alert = 'H-0';
                        $alertClass = 'red';
                    } elseif ($hariSisa == 1) {
                        $alert = 'H-1';
                        $alertClass = 'red';
                    } elseif ($hariSisa == 2) {
                        $alert = 'H-2';
                        $alertClass = 'orange';
                    } elseif ($hariSisa == 3) {
                        $alert = 'H-3';
                        $alertClass = 'orange';
                    } elseif ($hariSisa <= 7) {
                        $alert = 'H-' . $hariSisa;
                        $alertClass = 'blue';
                    } else {
                        $alert = 'ON TRACK';
                        $alertClass = 'green';
                    }
                }
            }

            // Prioritas: Selesai (bongkar) > Tiba > Alert H-
            if ($r->tanggal_bongkar) {
                $alertHtml = '<span class="badge green">✅ Sudah Selesai</span>';
            } elseif ($r->tanggal_tiba) {
                $alertHtml = '<span class="badge blue">🚚 Tiba (Belum Bongkar)</span>';
            } else {
                $alertHtml = '<span class="badge ' . $alertClass . '">' . e($alert) . '</span>';
            }

            $sla_tiba = $r->sla_tiba ?? '-';
            $sla_tiba_html = $sla_tiba == '-'
                ? '-'
                : ($sla_tiba == 'On Time'
                    ? '<span class="badge green">On Time</span>'
                    : '<span class="badge red">' . e($sla_tiba) . '</span>');

            $sla_bongkar = $r->sla_bongkar ?? '-';
            $sla_bongkar_html = $sla_bongkar == '-'
                ? '-'
                : ($sla_bongkar == 'On Time'
                    ? '<span class="badge green">On Time</span>'
                    : '<span class="badge red">' . e($sla_bongkar) . '</span>');

            $statusBongkar = '-';
            $statusBongkarClass = '';
            if ($r->tanggal_bongkar) {
                $statusBongkar = 'Sudah Bongkar';
                $statusBongkarClass = 'green';
            } elseif ($r->tanggal_tiba) {
                $tanggalTiba = strtotime(date('Y-m-d', strtotime($r->tanggal_tiba)));
                $today = strtotime(date('Y-m-d'));
                $hariBongkar = floor(($today - $tanggalTiba) / 86400);
                $statusBongkar = 'Pending Bongkar H+' . max(0, $hariBongkar);
                $statusBongkarClass = $hariBongkar == 0 ? 'orange' : 'red';
            }
            $statusBongkarHtml = $statusBongkar != '-'
                ? '<span class="badge ' . $statusBongkarClass . '">' . e($statusBongkar) . '</span>'
                : '-';

            // ===== Kelengkapan Data =====
            $today     = strtotime(date('Y-m-d'));
            $isOverdue = ($estimasi && !$blocked) ? ($estimasi < $today) : false;

            $tibaEmpty     = trim((string) $r->tanggal_tiba) === '';
            $wTibaEmpty    = trim((string) $r->waktu_tiba) === '';
            $bongkarEmpty  = trim((string) $r->tanggal_bongkar) === '';
            $wBongkarEmpty = trim((string) $r->waktu_bongkar) === '';

            if (!$tibaEmpty && !$wTibaEmpty && !$bongkarEmpty && !$wBongkarEmpty) {
                $kelengkapanHtml = '<span class="badge completeness-badge green" title="Data tiba & bongkar lengkap">✅ Lengkap</span>';
            } elseif (!$tibaEmpty) {
                $kelengkapanHtml = '<span class="badge completeness-badge blue" title="Sudah sampai tujuan, data bongkar belum lengkap">🚚 Sampai Tujuan</span>';
            } elseif ($isOverdue) {
                $kelengkapanHtml = '<span class="badge completeness-badge red" title="Sudah lewat estimasi tiba, Tanggal Tiba belum diinput">❌ Belum Lengkap</span>';
            } else {
                $kelengkapanHtml = '<span class="badge completeness-badge gray" title="Belum jatuh tempo estimasi tiba">-</span>';
            }

            // PIC: pakai yang tersimpan, kalau kosong tampilkan hasil aturan (no_shipment + planner)
            $picValue = $r->pic_monitoring ?: $this->resolvePic($r->no_shipment, $r->planner);

            $cols = [
                // 0 Tanggal Keluar Gudang
                $blocked
                    ? '<span class="badge red">' . e($blockedLabel) . '</span>'
                    : ($keluar ? '<span class="badge green">' . date('d-m-Y', $keluar) . '</span>' : '-'),
                // 1 Act PGI Date (editable)
                '<input type="date" name="act_pgi_date" value="' . ($r->act_pgi_date ? date('Y-m-d', strtotime($r->act_pgi_date)) : '') . '">',
                // 2 Dist Channel
                e($r->dist_channel),
                // 3 Area
                e($r->area),
                // 4 No Shipment
                e($r->no_shipment),
                // 5 Tujuan
                '<span class="fw-medium">' . e($r->tujuan)
                    . (($r->jml_do ?? 1) > 1 ? ' <span class="badge gray">' . $r->jml_do . ' DO</span>' : '')
                    . '</span>',
                // 6 Ekspedisi
                e($r->ekpedisi),
                // 7 PIC (editable)
                $textInput('pic_monitoring', $picValue),
                // 8 Status (editable select)
                '<select name="status_kendaraan" class="form-select status-select">'
                    . '<option value="On Track"' . ($r->status_kendaraan == 'On Track' ? ' selected' : '') . '>🟢 On Track</option>'
                    . '<option value="Potential Delay"' . ($r->status_kendaraan == 'Potential Delay' ? ' selected' : '') . '>🔴 Potential Delay</option>'
                    . '</select>',
                // 9 Alert
                $alertHtml,
                // 10 Total DO Qty
                e($r->total_do_qty_car),
                // 11 Selisih Qty Do (editable)
                '<input type="number" name="selisih_qty" class="row-selisih-qty" data-total-do="' . e($r->total_do_qty_car) . '" value="' . e($r->selisih_qty) . '">',
                // 12 Biaya Kuli (editable)
                '<input type="number" name="biaya_kuli" class="row-biaya-kuli" value="' . e($r->biaya_kuli) . '">',
                // 13 Total Biaya Kuli
                '<input type="text" name="total_biaya_kuli" class="row-total-biaya-kuli" value="Rp ' . number_format($r->total_biaya_kuli ?? 0, 0, ',', '.') . '" readonly>',
                // 14 Qty Actual Do
                '<input type="number" name="qty_monitoring" class="row-qty-monitoring" value="' . e($r->qty_monitoring) . '" readonly style="background:#f1f5f9;color:#0284c7;font-weight:600;">',
                // 15 Reason Qty (editable select)
                $selectBox('remarks_qty', $r->remarks_qty, $lists['optQty'], 'Pilih Reason Qty'),
                // 16 Urutan Bongkar (editable)
                $numberInput('act_urutan_bongkar', $r->act_urutan_bongkar),
                // 17 Estimasi Tiba
                e($estimasi_show),
                // 18 Tanggal Tiba (tanggal + jam terpisah)
                '<div class="dt-pair">'
                    . '<input type="text" class="flatpickr-date" name="tanggal_tiba" data-required="true" data-label="Tgl Tiba" placeholder="ddmmyyyy" value="' . ($r->tanggal_tiba ? date('Y-m-d', strtotime($r->tanggal_tiba)) : '') . '">'
                    . '<input type="text" class="input-jam" name="waktu_tiba" placeholder="HH:MM" maxlength="5" inputmode="numeric" autocomplete="off" value="' . ($r->waktu_tiba ? substr($r->waktu_tiba, 0, 5) : '') . '">'
                    . '</div>',
                // 19 Lama Perjalanan
                e($lama_perjalanan),
                // 20 SLA Tiba
                $sla_tiba_html,
                // 21 Tanggal Bongkar (tanggal + jam terpisah)
                '<div class="dt-pair">'
                    . '<input type="text" class="flatpickr-date" name="tanggal_bongkar" data-required="true" data-label="Tgl Bongkar" placeholder="ddmmyyyy" value="' . ($r->tanggal_bongkar ? date('Y-m-d', strtotime($r->tanggal_bongkar)) : '') . '">'
                    . '<input type="text" class="input-jam" name="waktu_bongkar" placeholder="HH:MM" maxlength="5" inputmode="numeric" autocomplete="off" value="' . ($r->waktu_bongkar ? substr($r->waktu_bongkar, 0, 5) : '') . '">'
                    . '</div>',
                // 22 Status Bongkar
                $statusBongkarHtml,
                // 23 Overstay
                e($r->overstay_days ?? '-'),
                // 24 SLA Bongkar
                $sla_bongkar_html,
                // 25 Reason Tiba (editable select)
                $selectBox('reason_tiba', $r->reason_tiba, $lists['optTiba'], 'Pilih Reason Tiba'),
                // 26 Reason Bongkar (editable select)
                $selectBox('reason_bongkar', $r->reason_bongkar, $lists['optBongkar'], 'Pilih Reason Bongkar'),
                // 27 Remarks (editable)
                $textInput('remarks', $r->remarks),
                // 28 Nama Kapal (editable)
                $textInput('nama_kapal', $r->nama_kapal),
                // 29 ETD
                '<input type="date" name="etd" value="' . ($r->etd ? date('Y-m-d', strtotime($r->etd)) : '') . '">',
                // 30 ETA
                '<input type="date" name="eta" value="' . ($r->eta ? date('Y-m-d', strtotime($r->eta)) : '') . '">',
                // 31 ATD
                '<input type="date" name="atd" value="' . ($r->atd ? date('Y-m-d', strtotime($r->atd)) : '') . '">',
                // 32 ATA
                '<input type="date" name="ata" value="' . ($r->ata ? date('Y-m-d', strtotime($r->ata)) : '') . '">',
                // 33 Kelengkapan Data
                $kelengkapanHtml,
                // 34 Action
                '<span class="save-status"></span><button type="button" class="save-btn" data-id="' . $id . '" onclick="saveRow(this)">SAVE</button>',
            ];

            // urutan tampil kolom (angka = nomor kolom di atas)
            $urutan = [
                0,
                1,
                2,
                3,
                4,
                5,
                6,
                7,
                8,
                9,
                16,
                17,
                18,
                21,
                25,
                26,      // urutan bongkar, ESTIMASI, tgl tiba, tgl bongkar, reason
                29,
                30,
                31,
                32,
                28,
                27,      // ETD, ETA, ATD, ATA, nama kapal, remarks
                19,
                20,
                22,
                23,
                24,          // SLA
                10,
                11,
                12,
                13,
                14,
                15,      // total DO qty dst
                33,
                34,
            ];

            return array_map(fn($i) => $cols[$i], $urutan);
        }

        public function updateMonitoring(Request $request, $id)
        {
            if (!LogistikPengiriman::whereKey($id)->exists()) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Data tidak ditemukan (mungkin sudah dihapus)',
                ], 404);
            }

            try {
                $this->loggedSave('monitoring', 'single', $id, $request->all(), function () use ($id, $request) {
                    DB::transaction(function () use ($id, $request) {
                        $logistik = LogistikPengiriman::findOrFail($id);
                        $this->applyMonitoringUpdate($logistik, $request->all());
                    });
                });
            } catch (\Throwable $e) {
                report($e);
                $errs = $this->pesanList($e);
                return response()->json([
                    'status'  => 'error',
                    'title'   => 'Data gagal disimpan',
                    'message' => implode(' ', $errs),
                    'errors'  => $errs,
                ], 422);
            }

            return response()->json([
                'status'  => 'success',
                'message' => 'Data transport laut berhasil diupdate',
            ]);
        }

        // ================================================================
        // Batch update: terima array baris sekaligus. Kalau ada 1 baris gagal,
        // baris lain tetap lanjut; hasilnya dilaporkan per baris.
        // ================================================================
        public function updateMonitoringBatch(Request $request)
        {
            $rows = $request->input('rows', []);

            if (!is_array($rows) || empty($rows)) {
                return response()->json([
                    'status'  => 'error',
                    'title'   => 'Tidak ada data',
                    'message' => 'Tidak ada data yang dikirim untuk disimpan',
                    'errors'  => ['Tidak ada data yang dikirim untuk disimpan'],
                ], 422);
            }

            $results      = [];
            $failedCount  = 0;
            $successCount = 0;

            foreach ($rows as $rowData) {
                $id = $rowData['id'] ?? null;

                if (empty($id)) {
                    $failedCount++;
                    $this->writeInputLog('monitoring', 'batch', null, null, 'failed', 'ID baris kosong', $rowData);
                    $results[] = [
                        'id'          => null,
                        'no_shipment' => null,
                        'status'      => 'error',
                        'message'     => 'ID baris kosong',
                        'errors'      => ['ID baris kosong'],
                    ];
                    continue;
                }

                $noShipment = LogistikPengiriman::where('id', $id)->value('no_shipment');

                try {
                    $this->loggedSave('monitoring', 'batch', $id, $rowData, function () use ($id, $rowData) {
                        DB::transaction(function () use ($id, $rowData) {
                            $logistik = LogistikPengiriman::findOrFail($id);
                            $this->applyMonitoringUpdate($logistik, $rowData);
                        }, 3);
                    });

                    $successCount++;
                    $results[] = [
                        'id'          => $id,
                        'no_shipment' => $noShipment,
                        'status'      => 'success',
                    ];
                } catch (\Throwable $e) {
                    report($e);
                    $failedCount++;
                    $errs = $this->pesanList($e);
                    $results[] = [
                        'id'          => $id,
                        'no_shipment' => $noShipment,
                        'status'      => 'error',
                        'message'     => implode(' ', $errs),
                        'errors'      => $errs,
                    ];
                }
            }

            return response()->json([
                'status'        => $failedCount === 0 ? 'success' : ($successCount === 0 ? 'error' : 'partial'),
                'message'       => "{$successCount} baris tersimpan" . ($failedCount > 0 ? ", {$failedCount} gagal" : ''),
                'success_count' => $successCount,
                'failed_count'  => $failedCount,
                'results'       => $results,
            ]);
        }

        // ================================================================
        // Logic simpan satu baris monitoring (sumber data: array $data).
        // ================================================================
        private function applyMonitoringUpdate(LogistikPengiriman $logistik, array $data): void
        {
            if ($err = $this->cekMonitoring($data, $logistik)) {
                throw ValidationException::withMessages(['input' => $err]);
            }

            $gudangInfo = $this->getKeluarGudangInfo($logistik);
            $keluar  = $gudangInfo['keluar'];
            $blocked = $gudangInfo['blocked'];

            $tanggalTibaInput = !empty($data['tanggal_tiba']) ? $data['tanggal_tiba'] : null;
            $tiba = $tanggalTibaInput
                ? strtotime(date('Y-m-d', strtotime($tanggalTibaInput)))
                : null;

            $tanggalBongkarInput = !empty($data['tanggal_bongkar']) ? $data['tanggal_bongkar'] : null;
            $bongkar = $tanggalBongkarInput
                ? strtotime(date('Y-m-d', strtotime($tanggalBongkarInput)))
                : null;

            $leadtime = (int) ($logistik->transport_lead_time ?? 0);

            $estimasi = $logistik->estimasi_tiba
                ? strtotime($logistik->estimasi_tiba)
                : (
                    (!$blocked && $keluar)
                    ? strtotime("+{$leadtime} days", $keluar)
                    : null
                );

            $lama_perjalanan = ($keluar && $tiba)
                ? max(0, floor(($tiba - $keluar) / 86400))
                : null;

            $sla_tiba = ($tiba && $estimasi)
                ? (($tiba <= $estimasi) ? 'On Time' : 'Delay')
                : '-';

            // ---- Overstay & SLA Bongkar berdasarkan tanggal + jam ----
            $tibaDT = ($tanggalTibaInput && !empty($data['waktu_tiba']))
                ? strtotime(date('Y-m-d', strtotime($tanggalTibaInput)) . ' ' . $data['waktu_tiba'])
                : null;

            $bongkarDT = ($tanggalBongkarInput && !empty($data['waktu_bongkar']))
                ? strtotime(date('Y-m-d', strtotime($tanggalBongkarInput)) . ' ' . $data['waktu_bongkar'])
                : null;

            $overstay = null;

            if ($tiba && $bongkar) {
                if ($tibaDT && $bongkarDT) {
                    // jam lengkap: pakai selisih jam sebenarnya
                    $selisihJam = ($bongkarDT - $tibaDT) / 3600;
                    $overstay   = $selisihJam <= 24 ? 0 : (int) floor($selisihJam / 24);
                } else {
                    // jam belum diisi: fallback ke aturan lama (per tanggal)
                    $overstay = max(0, floor(($bongkar - $tiba) / 86400));
                }
            }

            $sla_bongkar = ($tiba && $bongkar)
                ? (($overstay <= 0) ? 'On Time' : 'Delay')
                : '-';

            $logic = $this->generateStatusAlert($sla_tiba, $sla_bongkar);

            $logistik->status_akhir = $logic['status_akhir'];
            $logistik->monitoring_alert = $logic['alert'];

            $logistik->sla_tiba = $sla_tiba;
            $logistik->sla_bongkar = $sla_bongkar;
            $logistik->overstay_days   = $overstay;
            $logistik->lama_perjalanan = $lama_perjalanan;

            if (empty($logistik->estimasi_tiba)) {
                if (!$logistik->tanggal_bongkar && empty($logistik->estimasi_tiba)) {
                    $logistik->estimasi_tiba = (!$blocked && $estimasi)
                        ? date('Y-m-d', $estimasi)
                        : null;
                }
            }

            $logistik->reason_tiba    = $data['reason_tiba'] ?? null;
            $logistik->tujuan         = $data['tujuan'] ?? $logistik->tujuan;
            $logistik->reason_bongkar = $data['reason_bongkar'] ?? null;

            // PIC: pakai isian user; kalau kosong, isi otomatis dari aturan no_shipment + planner
            $pic = trim((string) ($data['pic_monitoring'] ?? ''));
            $logistik->pic_monitoring = $pic !== ''
                ? $pic
                : $this->resolvePic($logistik->no_shipment, $logistik->planner);

            $logistik->status_kendaraan = $data['status_kendaraan'] ?? null;
            $logistik->remarks_qty      = $data['remarks_qty'] ?? null;
            $logistik->action_required  = $data['action_required'] ?? null;

            $logistik->act_urutan_bongkar = $data['act_urutan_bongkar'] ?? null;

            // total_do_qty_car per DO tidak diubah dari grid
            $logistik->selisih_qty      = $data['selisih_qty'] ?? null;
            $logistik->biaya_kuli       = $data['biaya_kuli'] ?? null;

            $logistik->qty_monitoring = ($logistik->total_do_qty_car ?? 0) - ($logistik->selisih_qty ?? 0);
            $logistik->total_biaya_kuli = ($logistik->qty_monitoring ?? 0) * ($logistik->biaya_kuli ?? 0);

            $logistik->tanggal_tiba = $tanggalTibaInput;
            $logistik->waktu_tiba   = ($tanggalTibaInput && !empty($data['waktu_tiba'])) ? $data['waktu_tiba'] : null;

            $logistik->tanggal_bongkar = $tanggalBongkarInput;
            $logistik->waktu_bongkar   = ($tanggalBongkarInput && !empty($data['waktu_bongkar'])) ? $data['waktu_bongkar'] : null;

            $logistik->remarks      = $data['remarks'] ?? null;
            $logistik->act_pgi_date = $data['act_pgi_date'] ?? null;
            $logistik->created_by   = $data['created_by'] ?? null;
            if (array_key_exists('action_required', $data)) {
                $logistik->action_required = $data['action_required'];
            }
            // hapus baris $logistik->created_by = ...

            if (!empty($data['nama_kapal'])) {
                $logistik->nama_kapal = $data['nama_kapal'];
            }
            if (!empty($data['etd'])) {
                $logistik->etd = $data['etd'];
            }
            if (!empty($data['eta'])) {
                $logistik->eta = $data['eta'];
            }
            if (!empty($data['atd'])) {
                $logistik->atd = $data['atd'];
            }
            if (!empty($data['ata'])) {
                $logistik->ata = $data['ata'];
            }

            $logistik->save();

            $this->propagateToGroup($logistik, $data);
            $this->sebarkanTanggalGrup($logistik->no_shipment);
            $this->hitungEstimasiShipment($logistik->no_shipment);   // BARU
            $picSimpan = trim((string) $logistik->pic_monitoring);
if ($picSimpan !== '') {
    Cache::forever('monitoring_last_update:' . $picSimpan, now()->format('Y-m-d H:i:s'));
}

            // propagasi estimasi ke baris lain dalam shipment yang sama (belum tiba): 1 query, bukan save() per baris
            // $baseEstimasi = (!$blocked && $keluar)
            //     ? strtotime("+{$leadtime} days", $keluar)
            //     : null;

            // $lastBongkar = LogistikPengiriman::where('no_shipment', $logistik->no_shipment)
            //     ->whereNotNull('tanggal_bongkar')
            //     ->max('tanggal_bongkar');

            // $nextEstimasi = $lastBongkar
            //     ? date('Y-m-d', strtotime($lastBongkar . ' +1 day'))
            //     : ($baseEstimasi ? date('Y-m-d', $baseEstimasi) : null);

            // LogistikPengiriman::where('no_shipment', $logistik->no_shipment)
            //     ->whereRaw("NULLIF(TRIM(tanggal_tiba), '') IS NULL")
            //     ->update(['estimasi_tiba' => $nextEstimasi]);
        }

        /**
         * Sebarkan hasil ke semua DO dalam grup (shipment + tujuan) dengan 3 query UPDATE,
         * bukan fill()+save() per baris.
         */

        /**
         * Isi DO yang tanggal tiba-nya kosong dengan data dari DO wakil di grup yang sama
         * (shipment + tujuan). Dipakai setelah import / hitung ulang.
         * $noShipment null = semua shipment.
         */
        public function sebarkanTanggalGrup(?string $noShipment = null): int
        {
            $where = $noShipment !== null ? 'AND k.no_shipment = ?' : '';
            $bind  = $noShipment !== null ? [$noShipment] : [];

            return DB::update("
            UPDATE logistik_pengiriman k
            JOIN (
                SELECT no_shipment, COALESCE(tujuan,'') AS tj, MIN(id) AS rid
                FROM logistik_pengiriman
                WHERE NULLIF(TRIM(tanggal_tiba),'') IS NOT NULL
                GROUP BY no_shipment, COALESCE(tujuan,'')
            ) r ON r.no_shipment = k.no_shipment AND r.tj = COALESCE(k.tujuan,'')
            JOIN logistik_pengiriman s ON s.id = r.rid
            SET k.tanggal_tiba      = s.tanggal_tiba,
                k.waktu_tiba        = s.waktu_tiba,
                k.tanggal_bongkar   = s.tanggal_bongkar,
                k.waktu_bongkar     = s.waktu_bongkar,
                k.sla_tiba          = s.sla_tiba,
                k.sla_bongkar       = s.sla_bongkar,
                k.overstay_days     = s.overstay_days,
                k.lama_perjalanan   = s.lama_perjalanan,
                k.status_akhir      = s.status_akhir,
                k.monitoring_alert  = s.monitoring_alert
            WHERE NULLIF(TRIM(k.tanggal_tiba),'') IS NULL {$where}
        ", $bind);
        }
        private function propagateToGroup(LogistikPengiriman $logistik, array $data): void
        {
            $group = fn() => LogistikPengiriman::where('no_shipment', $logistik->no_shipment)
                ->whereRaw("COALESCE(tujuan,'') = ?", [(string) $logistik->tujuan]);

            $repId = $group()->orderBy('id')->value('id');   // selisih qty ditaruh di 1 baris saja
            if (!$repId) return;

            $shared = $logistik->only([
                'tanggal_tiba',
                'waktu_tiba',
                'tanggal_bongkar',
                'waktu_bongkar',
                'sla_tiba',
                'sla_bongkar',
                'overstay_days',
                'lama_perjalanan',
                'status_akhir',
                'monitoring_alert',
                'reason_tiba',
                'reason_bongkar',
                'remarks',
                'remarks_qty',
                'pic_monitoring',
                'status_kendaraan',
                'act_urutan_bongkar',
                'act_pgi_date',
                'biaya_kuli',
                'action_required',
            ]);

            $selisih = (isset($data['selisih_qty']) && is_numeric($data['selisih_qty']))
                ? $data['selisih_qty']
                : null;

            // 1) kolom bersama; selisih dikosongkan dulu
            $group()->update($shared + ['selisih_qty' => null]);

            // 2) selisih hanya di baris wakil
            $group()->where('id', $repId)->update(['selisih_qty' => $selisih]);

            // 3) hitung ulang qty & biaya kuli per baris langsung di SQL
            $group()->update([
                'qty_monitoring'   => DB::raw('COALESCE(total_do_qty_car,0) - COALESCE(selisih_qty,0)'),
                'total_biaya_kuli' => DB::raw('(COALESCE(total_do_qty_car,0) - COALESCE(selisih_qty,0)) * COALESCE(biaya_kuli,0)'),
            ]);
        }

        /**
         * ===========================================================================
         * routes/web.php (dekat route monitoring.update yang lama):
         *
         * Route::post('/monitoring/update-batch', [MonitoringController::class, 'updateMonitoringBatch'])
         *     ->name('monitoring.update.batch');
         *
         * Route::get('/monitoring/shipment-list', [MonitoringController::class, 'shipmentList'])
         *     ->name('monitoring.shipmentList');
         * ===========================================================================
         */

        // =====================================================
        // ALERT CONTROL — hanya shipment yang sudah lewat/sama dengan estimasi_tiba
        // dan Tgl Tiba/Tgl Bongkar belum diisi.
        // =====================================================

        // status per tanggal_shipment untuk kalender (ikut periode + filter lain)
        public function shipmentDates(Request $request)
        {
            // belum pilih periode -> jangan load apa pun
            if (empty($this->multiInput($request, 'periode'))) {
                return response()->json((object) []);
            }

            $filter = DB::table('logistik_pengiriman')->whereNotNull('tanggal_shipment');
            $this->applyCommonFilters($filter, $request);

            // 1 baris wakil per shipment + tujuan
            $rows = DB::table('logistik_pengiriman')
                ->whereIn('id', $this->groupIdsQuery($filter))
                ->selectRaw("DATE(tanggal_shipment) AS tgl,
                            COUNT(*) AS total,
                            SUM(CASE WHEN NULLIF(TRIM(tanggal_bongkar),'') IS NULL THEN 1 ELSE 0 END) AS belum")
                ->groupByRaw('DATE(tanggal_shipment)')
                ->get();

            return response()->json(
                $rows->mapWithKeys(fn($r) => [
                    $r->tgl => ['total' => (int) $r->total, 'belum' => (int) $r->belum],
                ])
            );
        }

        public function pilihPeriode()
        {
            $kunci = "COALESCE(NULLIF(TRIM(periode_shipment),''),'__kosong__')";

            $dasar = DB::table('logistik_pengiriman');
            $this->kecualikanShipment($dasar);

            $periodes = DB::table('logistik_pengiriman')
                ->whereIn('id', $this->groupIdsQuery($dasar))
                ->selectRaw("{$kunci} AS periode,
                        COUNT(*) AS total,
                        SUM(CASE WHEN NULLIF(TRIM(tanggal_bongkar),'') IS NULL THEN 1 ELSE 0 END) AS belum,
                        MAX(tanggal_shipment) AS terakhir")
                ->groupByRaw($kunci)
                ->orderByDesc('terakhir')
                ->get();

            return view('monitoring.pilih_periode', compact('periodes'));
        }

        public function alerts(Request $request)
        {
            // estimasi: pakai yang tersimpan, kalau kosong hitung keluar terakhir + lead time (sama seperti tabel)
            $keluar = $this->keluarTerakhirSql();
            $lead   = "CAST(COALESCE(NULLIF(TRIM(transport_lead_time),''),0) AS UNSIGNED)";
            $est    = "DATE(COALESCE(NULLIF(TRIM(estimasi_tiba),''),
                    CASE WHEN {$keluar} > '1900-01-01' THEN DATE_ADD({$keluar}, INTERVAL {$lead} DAY) END))";

            $tibaKosong    = "NULLIF(TRIM(tanggal_tiba),'') IS NULL";
            $bongkarKosong = "NULLIF(TRIM(tanggal_bongkar),'') IS NULL";

            $filter = DB::table('logistik_pengiriman')
                ->whereRaw('NOT ' . $this->blockedSql())          // yang masih di gudang berikutnya tidak dihitung
                ->whereRaw("{$est} IS NOT NULL")
                ->whereRaw("{$est} <= CURDATE()")                 // H+0 dan yang sudah lewat
                ->whereRaw("({$tibaKosong} OR {$bongkarKosong})");
            $this->applyCommonFilters($filter, $request);

            $groupIds = $this->groupIdsQuery($filter);

            $limit = 200;

            $rows = DB::table('logistik_pengiriman')
                ->select('id', 'no_shipment', 'pic_monitoring', 'area', 'tujuan', 'tanggal_tiba', 'tanggal_bongkar')
                ->selectRaw("{$est} AS estimasi_hitung")
                ->whereIn('id', $groupIds)
                ->orderBy('estimasi_hitung')
                ->limit($limit)
                ->get();

            $alertList = [];
            $missingSummary = [];

            foreach ($rows as $r) {
                $missing = [];
                if (trim((string) $r->tanggal_tiba) === '') {
                    $missing[] = 'Tgl Tiba';
                    $missingSummary['Tgl Tiba']    = ($missingSummary['Tgl Tiba'] ?? 0) + 1;
                }
                if (trim((string) $r->tanggal_bongkar) === '') {
                    $missing[] = 'Tgl Bongkar';
                    $missingSummary['Tgl Bongkar'] = ($missingSummary['Tgl Bongkar'] ?? 0) + 1;
                }

                $alertList[] = [
                    'id'             => $r->id,
                    'shipment'       => $r->no_shipment,
                    'tujuan'         => $r->tujuan,
                    'area'           => $r->area,
                    'pic_monitoring' => $r->pic_monitoring,
                    'missing'        => $missing,
                    'emptyCount'     => count($missing),
                    'estimasi'       => $r->estimasi_hitung,
                ];
            }

            $totalAlert = $rows->count() < $limit
                ? $rows->count()
                : $this->countGroups($filter);
                $pics = DB::table('logistik_pengiriman')->whereRaw("TRIM(COALESCE(pic_monitoring,'')) <> ''");
$this->applyCommonFilters($pics, $request);

$lastUpdate = $pics
    ->selectRaw('TRIM(pic_monitoring) AS pic')
    ->distinct()
    ->pluck('pic')
    ->map(fn($pic) => [
        'pic'      => $pic,
        'terakhir' => Cache::get('monitoring_last_update:' . $pic),
    ])
    ->sortByDesc('terakhir')
    ->map(fn($r) => [
        'pic'   => $r['pic'],
        'waktu' => $r['terakhir'] ? date('d-m-Y H:i', strtotime($r['terakhir'])) : '-',
    ])
    ->values();

            return response()->json([
                'alerts'         => $alertList,
                'missingSummary' => $missingSummary,
                'totalAlert'     => $totalAlert,
                'lastUpdate' => $lastUpdate,
            ]);
        }    // =====================================================
        // IN TRANSIT: sudah keluar gudang (max), belum ada tanggal_tiba
        // =====================================================
        private function inTransitQuery()
        {
            $filled = fn($c) => "NULLIF(TRIM({$c}), '') IS NOT NULL";
            $empty  = fn($c) => "NULLIF(TRIM({$c}), '') IS NULL";

            $q = DB::table('logistik_pengiriman')->whereRaw($empty('tanggal_tiba'));

            // minimal 1 gudang sudah keluar
            $q->whereRaw('(' . implode(' OR ', array_map(
                fn($s) => $filled("tanggal_keluar_gudang{$s}"),
                $this->gudangSuffixes()
            )) . ')');

            // tidak boleh ada siklus yang menggantung
            foreach ($this->gudangCycles() as [$planning, $tiba, $keluar]) {
                $q->whereRaw('NOT ((' . $filled($planning) . ' OR ' . $filled($tiba) . ') AND ' . $empty($keluar) . ')');
            }

            return $q;
        }

        private function inTransitFiltered(Request $request)
        {
            $base = $this->inTransitQuery();

            $areas = array_values(array_filter((array) $request->input('area', []), 'strlen'));
            if (!empty($areas)) {
                $base->whereIn('area', $areas);
            }

            $pics = array_values(array_filter((array) $request->input('pic_monitoring', []), 'strlen'));
            if (!empty($pics)) {
                $base->whereIn('pic_monitoring', $pics);
            }

            $asal = array_values(array_filter((array) $request->input('gudang_asal', []), 'strlen'));
            if (!empty($asal)) {
                $placeholders = implode(',', array_fill(0, count($asal), '?'));
                $base->whereRaw('(' . $this->inTransitAsalSql() . ") IN ({$placeholders})", $asal);
            }

            if ($request->filled('q')) {
                $this->applyInTransitSearch($base, $request->input('q'));
            }

            return $base;
        }

        private function inTransitAsalSql(): string
        {
            $k = [];
            foreach (self::GUDANG as $s => $nama) {
                $k[$s] = "COALESCE(NULLIF(TRIM(tanggal_keluar_gudang{$s}),''),'1900-01-01')";
            }

            // tanggal terbaru menang; kalau sama, gudang yang belakang menang
            $whens = [];
            foreach (array_reverse(array_keys(self::GUDANG)) as $s) {
                if ($s === '') continue; // KACS = ELSE
                $cmp = [];
                foreach ($k as $s2 => $expr) {
                    if ($s2 !== $s) $cmp[] = "{$k[$s]} >= {$expr}";
                }
                $whens[] = "WHEN {$k[$s]} > '1900-01-01' AND " . implode(' AND ', $cmp)
                    . " THEN '" . self::GUDANG[$s] . "'";
            }

            return 'CASE ' . implode(' ', $whens) . " ELSE '" . self::GUDANG[''] . "' END";
        }

        private function applyInTransitSearch($base, string $s)
        {
            $s = trim($s);
            if ($s === '') {
                return $base;
            }
            $like = "%{$s}%";

            $est    = $this->inTransitEstimasiSql();
            $keluar = $this->keluarTerakhirSql();
            $asal   = $this->inTransitAsalSql();

            $sisa = "DATEDIFF(DATE({$est}), CURDATE())";

            $alert = "CASE
                WHEN {$sisa} < 0 THEN CONCAT('Pending Tiba H+', ABS({$sisa}))
                WHEN {$sisa} <= 7 THEN CONCAT('H-', {$sisa})
                ELSE 'ON TRACK' END";

            $exprs = [
                $asal,                                                      // Keluar Dari
                "DATE_FORMAT({$keluar}, '%d-%m-%Y')",                       // Tanggal Keluar
                "CONCAT(DATEDIFF(CURDATE(), DATE({$keluar})), ' Hari')",    // Lama Di Jalan
                "DATE_FORMAT({$est}, '%d-%m-%Y')",                          // Estimasi Tiba
                $alert,                                                     // Alert
            ];

            $cols = [
                'no_shipment',
                'tujuan',
                'area',
                'dist_channel',
                'ekpedisi',
                'mobil',
                'nama_driver',
                'no_pol',
                'pic_monitoring',
                'remarks',
            ];

            return $base->where(function ($q) use ($cols, $exprs, $like) {
                foreach ($cols as $col) {
                    $q->orWhere($col, 'like', $like);
                }
                foreach ($exprs as $expr) {
                    $q->orWhereRaw("({$expr}) LIKE ?", [$like]);
                }
            });
        }

        private function decorateInTransitRow($r, $todayTs)
        {
            $keluar = null;
            $asal   = '-';
            foreach (self::GUDANG as $s => $nama) {
                $tgl = $r->{"tanggal_keluar_gudang{$s}"} ?? null;
                if (!empty($tgl)) {
                    $ts = strtotime($tgl);
                    if ($keluar === null || $ts >= $keluar) {
                        $keluar = $ts;
                        $asal   = $nama;
                    }
                }
            }
            $lead     = (int) ($r->transport_lead_time ?? 0);
            $keluarD  = $keluar ? strtotime(date('Y-m-d', $keluar)) : null;
            $estimasi = !empty($r->estimasi_tiba)
                ? strtotime($r->estimasi_tiba)
                : ($keluarD ? strtotime("+{$lead} days", $keluarD) : null);

            $alert = '-';
            $cls   = 'gray';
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

            $r->gudang_asal     = $asal;
            $r->keluar_label    = $keluar ? date('d-m-Y', $keluar) : '-';
            $r->hari_transit    = $keluarD ? max(0, floor(($todayTs - $keluarD) / 86400)) : null;
            $r->estimasi_label  = $estimasi ? date('d-m-Y', $estimasi) : '-';
            $r->alert_label     = $alert;
            $r->alert_class     = $cls;

            return $r;
        }

        public function exportInTransit(Request $request)
        {
            $todayTs = strtotime(date('Y-m-d'));
            $base    = $this->inTransitFiltered($request);

            $rows = DB::table('logistik_pengiriman')
                ->whereIn('id', $this->groupIdsQuery($base))
                ->orderBy('no_shipment')
                ->orderBy('tujuan')
                ->get()
                ->map(fn($r) => $this->decorateInTransitRow($r, $todayTs));

            return Excel::download(new InTransitExport($rows), 'In_Transit_' . date('Ymd_His') . '.xlsx');
        }

        private function prioritasTampilSql(): string
        {
            $filled = fn($c) => "NULLIF(TRIM({$c}), '') IS NOT NULL";

            return "CASE
                WHEN {$filled('tanggal_bongkar')} THEN 3
                WHEN " . $this->blockedSql() . " THEN 1
                WHEN " . $this->keluarTerakhirSql() . " > '1900-01-01' THEN 0
                ELSE 2
            END";
        }

        private function keluarTerakhirSql(): string
        {
            $cols = array_map(
                fn($s) => "COALESCE(NULLIF(TRIM(tanggal_keluar_gudang{$s}),''),'1900-01-01')",
                $this->gudangSuffixes()
            );
            return 'GREATEST(' . implode(",\n", $cols) . ')';
        }

        // 0 = belum jatuh tempo, 1 = lengkap, 2 = sampai tujuan, 3 = belum lengkap
        private function kelengkapanSql(): string
        {
            $filled = fn($c) => "NULLIF(TRIM({$c}), '') IS NOT NULL";

            $keluar = $this->keluarTerakhirSql();
            $lead   = "CAST(COALESCE(NULLIF(TRIM(transport_lead_time),''),0) AS UNSIGNED)";

            $estimasi = "COALESCE(NULLIF(TRIM(estimasi_tiba),''),
                CASE WHEN {$keluar} > '1900-01-01' THEN DATE_ADD({$keluar}, INTERVAL {$lead} DAY) END)";

            $overdue = "(NOT " . $this->blockedSql() . " AND DATE({$estimasi}) < CURDATE())";

            return "CASE
                WHEN {$filled('tanggal_tiba')} AND {$filled('waktu_tiba')} AND {$filled('tanggal_bongkar')} AND {$filled('waktu_bongkar')} THEN 1
                WHEN {$filled('tanggal_tiba')} THEN 2
                WHEN COALESCE({$overdue}, 0) = 0 THEN 0
                ELSE 3
            END";
        }

        // estimasi tiba: pakai yang tersimpan, kalau kosong hitung keluar terakhir + lead time
        private function inTransitEstimasiSql(): string
        {
            return "COALESCE(estimasi_tiba, DATE_ADD(
                " . $this->keluarTerakhirSql() . ",
                INTERVAL CAST(COALESCE(NULLIF(TRIM(transport_lead_time),''),0) AS UNSIGNED) DAY
            ))";
        }

        public function inTransit(Request $request)
        {
            $today   = date('Y-m-d');
            $todayTs = strtotime($today);
            $soon    = date('Y-m-d', strtotime('+3 days'));
            $est     = $this->inTransitEstimasiSql();

            $base    = $this->inTransitFiltered($request);
            $grouped = DB::table('logistik_pengiriman')->whereIn('id', $this->groupIdsQuery($base));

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
                ->orderBy('no_shipment')
                ->orderBy('tujuan')
                ->paginate(50)
                ->withQueryString();

            $list->getCollection()->transform(fn($r) => $this->decorateInTransitRow($r, $todayTs));

            $areaList = Cache::remember('monitoring_area_list', 3600, function () {
                return LogistikPengiriman::whereNotNull('area')
                    ->distinct()->orderBy('area')->pluck('area');
            });

            $picList = Cache::remember('monitoring_pic_list', 3600, function () {
                return LogistikPengiriman::whereNotNull('pic_monitoring')
                    ->distinct()->orderBy('pic_monitoring')->pluck('pic_monitoring');
            });

            return view('monitoring.in_transit', compact('list', 'summary', 'areaList', 'picList'));
        }

        private function getKeluarGudangInfo($r)
        {
            $blocked = false;
            $blockedStatus = null; // 'menuju' | 'sedang'
            $keluarTimestamps = [];

            foreach ($this->gudangSuffixes() as $s) {
                $planning = $r->{"planning_loading{$s}"} ?? null;
                $tiba     = $r->{"tanggal_tiba_gudang{$s}"} ?? null;
                $keluar   = $r->{"tanggal_keluar_gudang{$s}"} ?? null;

                $started = !empty($planning) || !empty($tiba);
                $selesai = !empty($keluar);

                if ($started && !$selesai) {
                    $blocked = true;
                    $blockedStatus = !empty($tiba) ? 'sedang' : 'menuju';
                }
                if ($selesai) {
                    $keluarTimestamps[] = strtotime($keluar);
                }
            }

            return [
                'blocked'        => $blocked,
                'blocked_status' => $blockedStatus,
                'keluar'         => !empty($keluarTimestamps) ? max($keluarTimestamps) : null,
            ];
        }

        private function generateStatusAlert($sla_tiba, $sla_bongkar)
        {
            $sla_tiba = strtolower(trim($sla_tiba ?? '-'));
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

        public function bongkarDelay(Request $request)
        {
            $filter = DB::table('logistik_pengiriman')
                ->where(function ($q) {
                    $q->whereIn('sla_bongkar', ['Delay', 'Critical Delay'])
                        ->orWhere('overstay_days', '>', 0);
                })
                ->whereNotNull('tanggal_bongkar')
                ->where('tanggal_bongkar', '!=', '1899-12-31 00:00:00');

            if ($request->filled('tanggal_bongkar')) $filter->whereDate('tanggal_bongkar', $request->tanggal_bongkar);
            if ($request->filled('area'))            $filter->where('area', $request->area);

            $list = DB::table('logistik_pengiriman')
                ->whereIn('id', $this->groupIdsQuery($filter))
                ->orderByDesc('tanggal_bongkar')
                ->orderBy('no_shipment')
                ->orderBy('tujuan')
                ->paginate(50)
                ->withQueryString();

            return view('monitoring.bongkar_delay', compact('list'));
        }

        public function bongkarOntime(Request $request)
        {
            $filter = DB::table('logistik_pengiriman')
                ->whereNotNull('tanggal_bongkar')
                ->whereNotNull('tanggal_tiba')
                ->where('tanggal_bongkar', '!=', '1899-12-31 00:00:00')
                ->whereRaw("DATEDIFF(DATE(tanggal_bongkar), DATE(tanggal_tiba)) <= 0");

            if ($request->filled('tanggal_bongkar')) $filter->whereDate('tanggal_bongkar', $request->tanggal_bongkar);
            if ($request->filled('area'))            $filter->where('area', $request->area);

            $list = DB::table('logistik_pengiriman')
                ->selectRaw("logistik_pengiriman.*, 'On Time' AS sla_bongkar")
                ->whereIn('id', $this->groupIdsQuery($filter))
                ->orderByDesc('tanggal_bongkar')
                ->orderBy('no_shipment')
                ->orderBy('tujuan')
                ->paginate(50)
                ->withQueryString();

            return view('monitoring.bongkar_ontime', compact('list'));
        }

        public function slaOntime(Request $request)
        {
            // 1) kondisi filter (tanpa select)
            $filter = DB::table('logistik_pengiriman')
                ->whereNotNull('tanggal_tiba')
                ->whereNotNull('estimasi_tiba')
                ->whereRaw("DATEDIFF(DATE(tanggal_tiba), DATE(estimasi_tiba)) <= 0");

            if ($request->filled('bulan')) {
                $filter->whereMonth('tanggal_tiba', $request->bulan);
            }
            if ($request->filled('tahun')) {
                $filter->whereYear('tanggal_tiba', $request->tahun);
            }

            // 2) tampilkan hanya 1 baris wakil per shipment + tujuan
            $logistik = DB::table('logistik_pengiriman')
                ->selectRaw("
                    logistik_pengiriman.*,
                    estimasi_tiba AS tanggal_estimasi,
                    CASE
                        WHEN DATEDIFF(DATE(tanggal_tiba), DATE(estimasi_tiba)) <= 0
                        THEN 'On Time' ELSE 'Delay'
                    END AS sla_tiba
                ")
                ->whereIn('id', $this->groupIdsQuery($filter))
                ->orderByDesc('tanggal_tiba')
                ->orderBy('no_shipment')
                ->orderBy('tujuan')
                ->paginate(50)
                ->withQueryString();

            return view('monitoring.sla_ontime', compact('logistik'));
        }

        public function slaDelay(Request $request)
        {
            $filter = DB::table('logistik_pengiriman')
                ->whereNotNull('tanggal_tiba')
                ->whereNotNull('estimasi_tiba')
                ->whereRaw("DATEDIFF(DATE(tanggal_tiba), DATE(estimasi_tiba)) > 0");

            if ($request->filled('bulan')) $filter->whereMonth('tanggal_tiba', $request->bulan);
            if ($request->filled('tahun')) $filter->whereYear('tanggal_tiba', $request->tahun);

            $logistik = DB::table('logistik_pengiriman')
                ->selectRaw("
                    logistik_pengiriman.*,
                    estimasi_tiba AS tanggal_estimasi,
                    'Delay' AS sla_tiba
                ")
                ->whereIn('id', $this->groupIdsQuery($filter))
                ->orderByDesc('tanggal_tiba')
                ->orderBy('no_shipment')
                ->orderBy('tujuan')
                ->paginate(50)
                ->withQueryString();

            return view('monitoring.sla_delay', compact('logistik'));
        }
        /** Hitung ulang SLA tiba dst. untuk baris yang tanggal tiba-nya sudah diisi monitoring. */
        public function recalcSla($query = null): array
        {
            $query = $query ?: LogistikPengiriman::query();
            $query->whereRaw("NULLIF(TRIM(tanggal_tiba),'') IS NOT NULL");

            $dicek = $diperbarui = $menunggu = 0;

            $query->orderBy('id')->chunkById(500, function ($rows) use (&$dicek, &$diperbarui, &$menunggu) {
                foreach ($rows as $r) {
                    $dicek++;

                    $info    = $this->getKeluarGudangInfo($r);
                    $keluar  = $info['keluar'];
                    $blocked = $info['blocked'];
                    $lead    = (int) ($r->transport_lead_time ?? 0);

                    // sama seperti applyMonitoringUpdate(): pakai estimasi tersimpan, kalau kosong hitung dari keluar gudang
                    $estimasi = $r->estimasi_tiba
                        ? strtotime($r->estimasi_tiba)
                        : ((!$blocked && $keluar) ? strtotime("+{$lead} days", $keluar) : null);

                    $tiba = strtotime(date('Y-m-d', strtotime($r->tanggal_tiba)));

                    $slaTiba = ($tiba && $estimasi) ? (($tiba <= $estimasi) ? 'On Time' : 'Delay') : '-';
                    if ($slaTiba === '-') $menunggu++;

                    $logic = $this->generateStatusAlert($slaTiba, $r->sla_bongkar ?: '-');

                    $baru = [
                        'sla_tiba'         => $slaTiba,
                        'lama_perjalanan'  => ($keluar && $tiba) ? max(0, floor(($tiba - $keluar) / 86400)) : null,
                        'status_akhir'     => $logic['status_akhir'],
                        'monitoring_alert' => $logic['alert'],
                    ];
                    if (empty($r->estimasi_tiba) && $estimasi) {
                        $baru['estimasi_tiba'] = date('Y-m-d', $estimasi);
                    }

                    $dirty = [];
                    foreach ($baru as $k => $v) {
                        if ((string) $r->$k !== (string) $v) $dirty[$k] = $v;
                    }
                    if ($dirty) {
                        DB::table('logistik_pengiriman')->where('id', $r->id)->update($dirty);
                        $diperbarui++;
                    }
                }
            });

            return compact('dicek', 'diperbarui', 'menunggu');
        }

        /** Endpoint tombol: ikut filter yang sedang aktif di halaman (periode, area, PIC, dst). */
        public function hitungUlangSla(Request $request)
        {
            if (empty($this->multiInput($request, 'periode'))) {
                return response()->json(['status' => 'error', 'message' => 'Pilih periode dulu.'], 422);
            }

            try {
                $q = LogistikPengiriman::query();
                $this->applyCommonFilters($q, $request);
                $this->sebarkanTanggalGrup();
                $h = $this->recalcSla($q);
            } catch (\Throwable $e) {
                report($e);
                return response()->json(['status' => 'error', 'message' => $this->friendlyError($e)], 500);
            }

            return response()->json([
                'status'  => 'success',
                'message' => "{$h['dicek']} baris dicek, {$h['diperbarui']} diperbarui, {$h['menunggu']} masih menunggu planner (keluar gudang belum diisi).",
            ] + $h);
        }
        public function summaryArea()
        {
            $summary_area = DB::table('logistik_pengiriman')
                ->whereIn('id', $this->groupIdsQuery(DB::table('logistik_pengiriman')))
                ->select('area', DB::raw('COUNT(*) as total'))
                ->groupBy('area')
                ->orderByDesc('total')
                ->get();

            return view('monitoring.summary_area', compact('summary_area'));
        }

        public function summaryAreaDetail(Request $request)
        {
            $area   = $request->area;
            $filter = DB::table('logistik_pengiriman')->where('area', $area);

            $logistik = DB::table('logistik_pengiriman')
                ->whereIn('id', $this->groupIdsQuery($filter))
                ->orderBy('no_shipment')
                ->orderBy('tujuan')
                ->paginate(50)
                ->withQueryString();

            return view('monitoring.summary_area_detail', compact('logistik', 'area'));
        }
    }
