<?php

namespace App\Imports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\{ToCollection, WithHeadingRow};
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * Template: Transportation Planning Point | Shipment Number | Shipment Date |
 * Delivery No. | DO Date | Ship-to Number | Ship-to Party
 */
class ShipmentPlanningImport implements ToCollection, WithHeadingRow
{
    public array $periode = [];
    public ?string $tanggal = null;
    public int $baru = 0;
    public int $update = 0;
    public int $dilewati = 0;
    public array $tanpaChannel = [];   // tujuan yang dist_channel-nya tidak ketemu
    private array $sudah = [];         // shipment + tujuan + tanggal yang sudah diproses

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
                    // 'Planner'      => $meruya->pluck('Planner')->filter()->first(),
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
        // header Excel otomatis jadi snake_case, mis. "Ship-to Party" -> ship_to_party
        $no     = trim((string) ($r['shipment_number'] ?? ''));
        $tujuan = trim((string) ($r['ship_to_party'] ?? ''));
        $tgl    = $this->tanggal($r['shipment_date'] ?? null);

        if ($no === '' || $tujuan === '' || !$tgl) {
            $this->dilewati++;
            return;
        }

        // 1 shipment + tujuan punya banyak Delivery No, cukup diproses sekali
        $key = $no . '|' . mb_strtoupper($tujuan) . '|' . $tgl->format('Y-m-d');
        if (isset($this->sudah[$key])) return;
        $this->sudah[$key] = true;

        $this->periode[$tgl->format('m-Y')] = true;
        $this->tanggal = max($this->tanggal ?? '', $tgl->format('Y-m-d'));

        $pp      = trim((string) ($r['transportation_planning_point'] ?? '')) ?: null;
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
            foreach (['planner' => $planner, 'dist_channel' => $channel, 'planning_point' => $pp] as $kol => $val) {
                if ($val) {
                    (clone $asli)->whereRaw("TRIM(COALESCE({$kol},'')) = ''")->update([$kol => $val]);
                }
            }

            $row = (clone $asli)->first();

            // tetap dicatat di input awal supaya tampil & terhitung per PIC
            DB::table('shipment_awal')->insert($kunci + [
                'planner'               => $planner ?? ($row->planner ?: null),
                'planning_point'        => $pp,
                'dist_channel'          => $channel,
                'tanggal_naik_logistik' => $row->tanggal_naik_logistik ?: null,
                'rencana_kirim'         => $row->rencana_kirim ?: null,
                'tanggal_dpt_unit'      => $row->tanggal_dpt_unit ?: null,
                'pindah_at'             => now(),   // supaya tidak disembunyikan dari Data Planner
                'updated_at'            => now(),
            ]);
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