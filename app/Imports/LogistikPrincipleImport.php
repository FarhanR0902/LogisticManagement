<?php

namespace App\Imports;

use App\Models\LogistikPrinciple;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class LogistikPrincipleImport implements ToCollection
{
    public int $baru = 0;
    public int $diupdate = 0;
    public int $dilewati = 0;     // baris berisi tapi No DN kosong
    public int $kosong = 0;       // baris kosong total
    public array $userTidakKetemu = [];
    public ?string $headerDitemukan = null;
    public array $headerTerbaca = [];

    private array $userCache = [];

    /** nama kolom di file (dinormalisasi) -> kolom DB */
    private const MAP = [
        'user'                   => 'user',
        'tanggalkirim'           => 'tanggal_kirim',
        'nodn'                   => 'no_dn',
        'nopr'                   => 'no_pr',
        'noshipment'             => 'no_shipment',
        'noposap'                => 'no_po_sap',
        'area'                   => 'area',
        'namacustomer'           => 'nama_customer',
        'jenisarmada'            => 'jenis_armada',
        'kapasitaskendaraan'     => 'kapasitas_kendaraan',
        'karakteristikkendaraan' => 'karakteristik_kendaraan',
        'ekspedisifix'           => 'ekspedisi_fix',
        'kontrakoncall'          => 'kontrak_oncall',
        'biayasewa'              => 'biaya_sewa',
        'nomobil'                => 'no_mobil',
        'lokasiloading'          => 'lokasi_loading',
        'keterangan'             => 'keterangan',
    ];

    private function norm($v): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower((string) $v));
    }

    public function collection(Collection $rows)
    {
        // 1. cari baris header (yang mengandung kolom "No DN") di 20 baris pertama
        $headerIdx = null;
        $kolom = [];   // index kolom -> nama kolom DB

        foreach ($rows->take(20) as $i => $row) {
            $tmp = [];
            foreach ($row as $c => $cell) {
                $k = $this->norm($cell);
                if (isset(self::MAP[$k])) $tmp[$c] = self::MAP[$k];
            }
            if (in_array('no_dn', $tmp, true)) {
                $headerIdx = $i;
                $kolom = $tmp;
                $this->headerDitemukan = 'baris ' . ($i + 1);
                break;
            }
        }

        if ($headerIdx === null) {
            $this->headerTerbaca = $rows->first() ? array_map('strval', $rows->first()->toArray()) : [];
            return;
        }

        // 2. proses baris di bawah header
        foreach ($rows->slice($headerIdx + 1) as $row) {
            $d = [];
            foreach ($kolom as $c => $namaDb) {
                $d[$namaDb] = $row[$c] ?? null;
            }

            $semuaKosong = collect($row)->every(fn($v) => trim((string) $v) === '');
            if ($semuaKosong) { $this->kosong++; continue; }

            $dn = $this->txt($d['no_dn'] ?? null);
            if ($dn === null) { $this->dilewati++; continue; }

            $userTxt = $this->txt($d['user'] ?? null);

            $m = LogistikPrinciple::updateOrCreate(
                ['no_dn' => $dn],
                [
                    'user_id'                 => $this->cariUserId($userTxt),
                    'user'                    => $userTxt,
                    'tanggal_kirim'           => $this->tgl($d['tanggal_kirim'] ?? null),
                    'no_pr'                   => $this->txt($d['no_pr'] ?? null),
                    'no_shipment'             => $this->txt($d['no_shipment'] ?? null),
                    'no_po_sap'               => $this->txt($d['no_po_sap'] ?? null),
                    'area'                    => $this->txt($d['area'] ?? null),
                    'nama_customer'           => $this->txt($d['nama_customer'] ?? null),
                    'jenis_armada'            => $this->txt($d['jenis_armada'] ?? null),
                    'kapasitas_kendaraan'     => $this->txt($d['kapasitas_kendaraan'] ?? null),
                    'karakteristik_kendaraan' => $this->txt($d['karakteristik_kendaraan'] ?? null),
                    'ekspedisi_fix'           => $this->txt($d['ekspedisi_fix'] ?? null),
                    'kontrak_oncall'          => $this->txt($d['kontrak_oncall'] ?? null),
                    'biaya_sewa'              => $this->rupiah($d['biaya_sewa'] ?? null),
                    'no_mobil'                => $this->txt($d['no_mobil'] ?? null),
                    'lokasi_loading'          => $this->txt($d['lokasi_loading'] ?? null),
                    'keterangan'              => $this->txt($d['keterangan'] ?? null),
                ]
            );

            $m->wasRecentlyCreated ? $this->baru++ : $this->diupdate++;
        }
    }

    private function cariUserId(?string $nama): ?int
    {
        if ($nama === null) return null;
        $k = strtolower($nama);

        if (!array_key_exists($k, $this->userCache)) {
            $id = User::whereRaw('LOWER(TRIM(name)) = ?', [$k])
                ->orWhereRaw('LOWER(TRIM(username)) = ?', [$k])
                ->value('id');
            $this->userCache[$k] = $id;
            if (!$id) $this->userTidakKetemu[] = $nama;
        }
        return $this->userCache[$k];
    }

    private function txt($v): ?string
    {
        if (is_float($v) && floor($v) == $v) $v = (string) (int) $v;   // 2100066201.0 -> "2100066201"
        $v = trim((string) $v);
        return $v === '' ? null : $v;
    }

    private function rupiah($v): float
    {
        return (float) preg_replace('/[^0-9]/', '', (string) $v);
    }

    private function tgl($v): ?string
    {
        if ($v === null || $v === '') return null;
        try {
            if (is_numeric($v)) return Date::excelToDateTimeObject($v)->format('Y-m-d');
            return Carbon::parse(trim((string) $v))->format('Y-m-d');   // "16-Sep-2026"
        } catch (\Throwable $e) {
            return null;
        }
    }
}