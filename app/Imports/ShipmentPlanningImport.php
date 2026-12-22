<?php

namespace App\Imports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\{ToCollection, WithHeadingRow};
use PhpOffice\PhpSpreadsheet\Shared\Date;

class ShipmentPlanningImport implements ToCollection, WithHeadingRow
{
    public array $periode = [];
    public ?string $tanggal = null;
    public int $baru = 0;
    public int $update = 0;
    public int $dilewati = 0;
    public array $tanpaChannel = [];   // tujuan yang dist_channel-nya tidak ketemu

    /** samakan penulisan tujuan: spasi aneh/dobel dibuang, huruf besar */
        public static function normalTujuan($v): string
    {
        return preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtoupper((string) $v)) ?? '';
    }
 public static function master(): Collection
    {
        return DB::table('tujuanfillterr')->get()
            ->groupBy(fn($m) => self::normalTujuan($m->tujuan))
            ->map(function ($g) {
                $meruya = $g->filter(fn($m) => self::normalTujuan($m->Div ?? '') === 'HOMERUYA');

                // utamakan HO Meruya; Div lain dipakai hanya kalau isinya cuma satu macam
                $ambil = function (string $kol) use ($g, $meruya) {
                    $isi = fn($c) => $c->map(fn($m) => trim((string) ($m->$kol ?? '')))->filter()->unique()->values();
                    if ($v = $isi($meruya)->first()) return $v;
                    $lain = $isi($g);
                    return $lain->count() === 1 ? $lain->first() : null;
                };

                return (object) [
                    'dist_channel' => $ambil('dist_channel'),
                    'area'         => $ambil('area'),
                    'Planner'      => $meruya->pluck('Planner')->filter()->first(),
                ];
            });
    }

  public function collection(Collection $rows)
    {
        $master = self::master();

        DB::transaction(function () use ($rows, $master) {
            foreach ($rows as $r) {
                $this->simpanBaris($r, $master);
            }
        });
    }
    private function simpanBaris($r, Collection $master): void
    {
        $no     = trim((string) ($r['no_shipment'] ?? ''));
        $tujuan = trim((string) ($r['tujuan'] ?? ''));
        $tgl    = $this->tanggal($r['tanggal_shipment'] ?? null);

        if ($no === '' || $tujuan === '' || !$tgl) {
            $this->dilewati++;
            return;
        }

        $this->periode[$tgl->format('m-Y')] = true;
        $this->tanggal = max($this->tanggal ?? '', $tgl->format('Y-m-d'));

        $pp      = trim((string) ($r['planning_point'] ?? '')) ?: null;
        $planner = trim((string) ($r['planner'] ?? $r['nama_planner'] ?? '')) ?: null;
        $kunci   = ['no_shipment' => $no, 'tujuan' => $tujuan, 'tanggal_shipment' => $tgl->format('Y-m-d')];

        // data master sesuai tujuan
        $m       = $master->get(self::normalTujuan($tujuan));
        $channel = trim((string) ($m->dist_channel ?? '')) ?: null;
        if (!$channel) {
            $this->tanpaChannel[$tujuan] = true;
        }

        // sudah ada di input awal: lengkapi planner, planning point, dist channel
        if ($lama = DB::table('shipment_awal')->where($kunci)->first()) {
            $isi = array_filter(['planner' => $planner, 'planning_point' => $pp]);

            if ($channel && empty($lama->dist_channel)) {
                $isi['dist_channel'] = $channel;
            }
            if ($isi && !$lama->pindah_at) {
                DB::table('shipment_awal')->where('id', $lama->id)->update($isi);
            }
            $this->update++;
            return;
        }

        // data asli sudah masuk lewat LogistikImport
        $asli = DB::table('logistik_pengiriman')
            ->where('no_shipment', $no)->where('tujuan', $tujuan)
            ->whereDate('tanggal_shipment', $tgl->format('Y-m-d'))
            ->whereRaw("TRIM(COALESCE(no_do,'')) <> ''");

        if ((clone $asli)->exists()) {
            if ($channel) {
                $asli->whereRaw("TRIM(COALESCE(dist_channel,'')) = ''")
                    ->update(['dist_channel' => $channel]);
            }
            $this->update++;
            return;
        }

        DB::table('shipment_awal')->insert($kunci + [
            'planner'        => $planner ?? ($m->Planner ?? null),
            'planning_point' => $pp,
            'dist_channel'   => $channel,
            'updated_at'     => now(),
        ]);
        $this->baru++;
    }

   private function tanggal($v): ?Carbon
{
    if (is_numeric($v)) return Carbon::instance(Date::excelToDateTimeObject($v));

    $v = trim((string) $v);
    foreach (['d.m.Y', 'm/d/Y', 'd-m-Y', 'Y-m-d'] as $f) {
        $d = \DateTime::createFromFormat('!' . $f, $v);
        $e = \DateTime::getLastErrors();
        if ($d && (!$e || (!$e['warning_count'] && !$e['error_count']))) {
            return Carbon::instance($d);
        }
    }
    return null;

    }
}