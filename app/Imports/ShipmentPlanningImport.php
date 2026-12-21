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
        $v = str_replace("\xc2\xa0", ' ', (string) $v);
        return mb_strtoupper(trim(preg_replace('/\s+/u', ' ', $v)));
    }

    public function collection(Collection $rows)
    {
        $master = DB::table('tujuanfillterr')->where('Div', 'HO Meruya')->get()
            // baris yang dist_channel-nya terisi ditaruh belakangan supaya menang di keyBy
            ->sortBy(fn($m) => trim((string) $m->dist_channel) === '' ? 0 : 1)
            ->keyBy(fn($m) => self::normalTujuan($m->tujuan));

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
        try {
            if (is_numeric($v)) return Carbon::instance(Date::excelToDateTimeObject($v));
            return $v ? Carbon::createFromFormat('m/d/Y', trim($v)) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}