{{-- resources/views/ringkasan_unit_customer.blade.php --}}
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Ringkasan Unit ke Customer</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap">
    <style>
        /* token: ubah warna brand cukup di sini */
        :root {
            --biru: #0a3a82;
            --merah: #c8102e;
            --teks: #1c2430;
            --redup: #4b5563;
            --garis: #d5dae1;
            --latar: #f4f5f7
        }

        body {
            background: var(--latar);
            font: 15px/1.5 'IBM Plex Sans', system-ui, sans-serif;
            color: var(--teks)
        }

        .isi {
            margin-left: 260px;
            padding: 24px;
            min-width: 0
        }

        .ship.banyak {
            border-color: var(--biru);
            border-width: 2px;
            background: #eaf0fa
        }

        .ship {
            padding: 0 12px 4px;
            margin: 14px 0;
            border: 2px solid var(--garis)
        }

        .ship.banyak {
            border-color: var(--biru);
            background: #eaf0fa
        }

        .ship .grup {
            margin: 10px 0 8px
        }

        .pita {
            background: var(--biru);
            color: #fff;
            border-bottom: 5px solid var(--merah);
            border-radius: 8px;
            padding: 18px 22px;
            margin-bottom: 16px
        }

        .pita h4 {
            margin: 0;
            font-weight: 700;
            font-size: 26px
        }

        .sek {
            font-size: 17px;
            font-weight: 700;
            color: var(--biru);
            margin: 0 0 8px
        }

        .kotak,
        .kartu,
        .ship,
        .unit {
            background: #fff;
            border: 1px solid var(--garis);
            border-radius: 8px
        }

        .kotak {
            padding: 14px
        }

        .btn,
        .form-control,
        .form-select {
            border-radius: 6px
        }

        .btn-primary {
            background: var(--biru);
            border-color: var(--biru)
        }

        .angka {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(135px, 1fr));
            gap: 8px;
            margin-bottom: 18px
        }

        .kartu {
            padding: 10px 14px;
            text-decoration: none;
            color: var(--teks);
            font-weight: 600
        }

        .kartu b {
            display: block;
            font-size: 32px;
            line-height: 1.2;
            color: var(--biru)
        }

        .kartu.aktif {
            border: 2px solid var(--biru);
            background: #eaf0fa
        }

        .kartu.urgen {
            background: var(--merah);
            border-color: var(--merah);
            color: #fff;
            grid-column: span 2
        }

        .kartu.urgen b {
            color: #fff;
            font-size: 40px
        }

        .kartu.urgen.aktif {
            outline: 3px solid var(--teks)
        }

        .multi {
            position: relative
        }

        .multi summary {
            list-style: none
        }

        .multi>div {
            position: absolute;
            z-index: 20;
            min-width: 100%;
            max-height: 260px;
            overflow: auto;
            background: #fff;
            border: 1px solid var(--garis);
            border-radius: 6px;
            padding: 8px 12px;
            white-space: nowrap
        }

        @media(max-width:992px) {
            .isi {
                margin-left: 0;
                padding: 12px
            }
        }

        .grup {
            font-weight: 700;
            color: var(--biru);
            margin: 16px 0 6px
        }

        .grup span {
            font-weight: 500;
            color: var(--redup);
            margin-left: 8px
        }

        .baris {
            display: grid;
            grid-template-columns: 44px 2fr 1.3fr 1fr 1fr 190px;
            gap: 14px;
            align-items: center;
            width: 100%;
            text-align: left;
            background: #fff;
            border: 1px solid var(--garis);
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 8px;
            color: var(--teks)
        }

        .baris:hover,
        .baris:focus-visible {
            border-color: var(--biru);
            background: #f7f9fd
        }

        .baris b,
        .baris small {
            display: block
        }

        .baris small {
            color: var(--redup);
            font-size: 13px
        }

        .bulat {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: #eaf0fa;
            color: var(--biru);
            border: 2px solid var(--garis)
        }

        .bulat svg {
            width: 20px;
            height: 20px;
            fill: none;
            stroke: currentColor;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round
        }

        .tombol {
            display: block;
            text-align: center;
            background: var(--c);
            color: #fff;
            border-radius: 7px;
            padding: 8px;
            font-weight: 600
        }

        .isi.detail {
            padding: 0
        }

        .isi.detail>:not(dialog) {
            display: none !important
        }

        .isi>dialog[open] {
            position: static;
            display: block;
            width: 100%;
            max-width: none;
            max-height: none;
            min-height: 100vh;
            margin: 0;
            border: 0;
            padding: 0;
            background: var(--latar);
            color: var(--teks)
        }

        .atas {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            background: var(--biru);
            color: #fff;
            border-bottom: 4px solid var(--merah);
            padding: 14px 18px;
            position: sticky;
            top: 0;
            z-index: 2
        }

        .badan {
            padding: 20px 24px
        }

        .tahapan {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            text-align: center;
            font-size: 13px;
            margin-bottom: 20px
        }

        .tahapan>div {
            color: var(--redup)
        }

        .tahapan .lewat {
            color: var(--teks)
        }

        .tahapan .lewat .bulat {
            background: var(--biru);
            border-color: var(--biru);
            color: #fff
        }

        .tahapan .kini {
            color: var(--teks);
            font-weight: 700
        }

        .tahapan .kini .bulat {
            border: 3px solid var(--merah);
            color: var(--merah);
            background: #fff
        }

        .riwayat {
            list-style: none;
            margin: 0 0 20px;
            padding: 14px 18px;
            background: #fff;
            border: 1px solid var(--garis);
            border-radius: 10px
        }

        .riwayat li {
            display: grid;
            grid-template-columns: 120px 1fr 1.6fr
        }

        .riwayat time {
            font-size: 13px;
            color: var(--redup);
            padding: 0 14px 18px 0
        }

        .riwayat time b,
        .riwayat span {
            display: block
        }

        .riwayat div {
            border-left: 2px solid var(--garis);
            padding: 0 14px 18px 22px;
            position: relative
        }

        .riwayat div::before {
            content: '';
            position: absolute;
            left: -7px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--biru)
        }

        .riwayat li:first-child div::before {
            background: var(--merah);
            box-shadow: 0 0 0 4px #fbe3e7
        }

        .riwayat p {
            margin: 0;
            padding-bottom: 18px
        }

        .rincian {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 18px
        }

        @media(max-width:992px) {
            .baris {
                grid-template-columns: 44px 1fr 150px
            }

            .baris .opsi {
                display: none
            }
        }

        @media(max-width:600px) {
            .baris {
                grid-template-columns: 1fr
            }

            .baris .bulat {
                display: none
            }

            .tahapan {
                grid-template-columns: repeat(3, 1fr);
                gap: 12px
            }

            .riwayat li {
                grid-template-columns: 90px 1fr
            }

            .riwayat p {
                grid-column: 2;
                padding-left: 24px
            }
        }

        .chips {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
            margin-top: 5px
        }

        .chip {
            display: inline-block;
            border-radius: 6px;
            padding: 1px 8px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid
        }

        .chip.ontime {
            color: #15803d;
            background: #f0fdf4;
            border-color: #86efac
        }

        .chip.delay {
            color: #fff;
            background: var(--merah);
            border-color: var(--merah)
        }

        .chip.netral {
            color: var(--redup);
            background: #fff;
            border-color: var(--garis)
        }

        .sla {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 8px;
            margin-bottom: 20px
        }

        .sla>div {
            border: 1px solid var(--garis);
            border-radius: 8px;
            padding: 10px 12px
        }

        .sla>div>b {
            display: block
        }

        .tahapan>div {
            position: relative
        }

        .tahapan>div:not(:first-child)::before {
            content: '';
            position: absolute;
            top: 20px;
            right: calc(50% + 21px);
            width: calc(100% - 42px);
            border-top: 2px solid var(--garis)
        }

        .tahapan .bulat {
            margin-bottom: 6px
        }

        @media(max-width:600px) {
            .tahapan>div::before {
                display: none
            }
        }

        .judul {
            font-weight: 700;
            font-size: 16px;
            color: var(--biru);
            border-bottom: 2px solid var(--biru);
            padding-bottom: 4px;
            margin-bottom: 10px
        }

        .telat {
            background: var(--merah);
            color: #fff;
            border-radius: 6px;
            padding: 8px 12px;
            font-weight: 600;
            margin-bottom: 12px
        }

        .kecil {
            color: var(--redup);
            font-size: 14px
        }

        dl {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin: 0
        }

        dt {
            font-weight: 500;
            color: var(--redup);
            font-size: 13px
        }

        dd {
            margin: 0;
            font-weight: 700
        }

        .bar {
            height: 8px;
            background: var(--garis);
            border-radius: 4px;
            overflow: hidden;
            margin: 3px 0
        }

        .bar i {
            display: block;
            height: 100%;
            background: var(--biru)
        }

        .tahapan {
            background: #fff;
            border: 1px solid var(--garis);
            border-radius: 10px;
            padding: 16px 8px
        }

        .sla {
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr))
        }

        .sla>div,
        .rincian>div {
            background: #fff;
            border: 1px solid var(--garis);
            border-radius: 10px;
            padding: 14px 16px
        }

        .riwayat li {
            grid-template-columns: 140px 1fr 1.5fr
        }

        @media(max-width:600px) {
            .badan {
                padding: 12px
            }

            .riwayat li {
                grid-template-columns: 90px 1fr
            }
        }
    </style>
</head>

<body>
    @include('template.sidebar')
    @php
    $label = [
    'unit' => ['Cari mobil', '#dc2626', 'Kami masih mencari mobil.'],
    'ke_gudang' => ['Ke gudang', '#ea580c', 'Mobil sedang menuju gudang.'],
    'gudang' => ['Di gudang', '#a16207', 'Mobil ada di gudang untuk muat.'],
    'jalan' => ['Di perjalanan', '#0284c7', 'Barang sedang dikirim ke customer.'],
    'bongkar' => ['Tiba di customer', '#7c3aed', 'Sudah tiba, menunggu dibongkar.'],
    'selesai' => ['Selesai bongkar', '#16a34a', 'Barang sudah diterima.'],
    ];
    $bulan = [1 => 'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $tg = fn($v) => preg_replace_callback('/(\d{2})-(\d{2})-(\d{4})/', fn($d) => $d[1].' '.($bulan[(int) $d[2]] ?? $d[2]).' '.$d[3], (string) $v);
    $gaya = [ // warna dan ikon tiap tahap
    'unit' => ['#c8102e', 'M11 4a7 7 0 1 0 0 14a7 7 0 0 0 0-14zM16 16l5 5'],
    'ke_gudang' => ['#c2410c', 'M4 12h15M13 6l6 6-6 6'],
    'gudang' => ['#8a6100', 'M3 21V9l9-6 9 6v12M8 21v-7h8v7'],
    'jalan' => ['#0a3a82', 'M2 6h11v10H2zM13 10h5l3 3v3h-8M7 19h.01M17 19h.01'],
    'bongkar' => ['#6d28d9', 'M12 3v12M7 10l5 5 5-5M4 21h16'],
    'selesai' => ['#15803d', 'M4 12l5 5L20 6'],
    ];
    $seru = 'M12 4v10M12 19h.01';
    $centang = 'M4 12l5 5L20 6';
    $jam = 'M12 3a9 9 0 1 0 0 18a9 9 0 0 0 0-18zM12 7v5l3 2';
    $url = fn($q) => request()->fullUrlWithQuery($q);
    $angka = fn($v, $d = 2) => number_format((float) $v, $d, ',', '.');
    // bar kapasitas: [terpakai, kapasitas]
    $muat = function ($nama, $p) use ($angka) {
    [$isi, $kap] = $p;
    if ($kap <= 0) return "<div class='kecil'>{$nama}: kapasitas belum diisi</div>" ;
        $x=$isi / $kap * 100;
        [$ket, $w]=$x> 100 ? ['Kelebihan', '#c8102e'] : ($x >= 85 ? ['Penuh', '#1c2430']
        : ($x >= 50 ? ['Masih longgar', '#1c2430'] : ['Sangat longgar', '#1c2430']));
        return "<div class='d-flex justify-content-between'><b>{$nama}</b><b style='color:{$w}'>{$angka($x)}% · {$ket}</b></div>"
        . "<div class='bar'><i style='width:" . min($x, 100) . "%'></i></div>"
        . "<div class='kecil'>{$angka($isi)} dari kapasitas {$angka($kap)}</div>";
        };
        $optimal = fn($kubik, $ton) => ($kubik[1] > 0 && $kubik[0] / $kubik[1] >= .85) || ($ton[1] > 0 && $ton[0] / $ton[1] >= .85);
        $tanda = fn($ok, $ada) => !$ada ? "<span>Belum bisa dinilai</span>" : ($ok ? "<span>Optimal</span>" : "<span>Belum optimal</span>");
        @endphp
        <div class="isi">
            <header class="pita">
                <h4>Ringkasan Unit ke Customer</h4>
                <div>Posisi mobil Per Customer</div>
            </header>
            <h2 class="sek">Cari shipment</h2>

            <form method="GET" id="filter" class="kotak row g-2 mx-0 mb-3">
                <input type="hidden" name="tahap" value="{{ request('tahap') }}">
                <div class="col-md-3"><label class="fw-bold">Cari</label>
                    <input name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Shipment, DO, SO, ref (pisah koma)">
                </div>
                @foreach([
                ...(count($sumberList) > 1 ? ['sumber' => ['Sumber', $sumberList, $sumberDipilih]] : []),
                'periode' => ['Periode Shipment', $periodeList, (array) $periode],
                'dist_channel' => ['Dist Channel', $channelList, (array) request('dist_channel')],
                'area' => ['Area', $areaList, (array) request('area')],
                ] as $nama => [$judul, $opsi, $dipilih])
                <div class="col-md-2"><label class="fw-bold">{{ $judul }}</label>
                    <details class="multi">
                        <summary class="form-select text-truncate">{{ implode(', ', array_filter($dipilih)) ?: 'Semua' }}</summary>
                        <div>
                            @foreach($opsi as $o)
                            <label class="d-block py-1"><input type="checkbox" class="form-check-input me-2" name="{{ $nama }}[]" value="{{ $o }}" @checked(in_array($o, $dipilih))>{{ $o }}</label>
                            @endforeach
                        </div>
                    </details>
                </div>
                @endforeach
                <div class="col-auto align-self-end"><button class="btn btn-primary">Cari</button> <a href="{{ url()->current() }}" class="btn btn-outline-secondary">Reset</a></div>
            </form>

            <h2 class="sek">Data Customer</h2>
            <div class="angka">
                <a class="kartu {{ request('tahap') ? '' : 'aktif' }}" href="{{ $url(['tahap' => null, 'page' => null]) }}">Total tujuan<b>{{ $total }}</b></a>
                <a class="kartu {{ request('tahap') === 'kontrak' ? 'aktif' : '' }}" href="{{ $url(['tahap' => 'kontrak', 'page' => null]) }}">Mobil kontrak<b>{{ $jumlah['kontrak'] ?? 0 }}</b></a>
                @foreach($label as $k => [$nama])
                <a class="kartu {{ request('tahap') === $k ? 'aktif' : '' }}" href="{{ $url(['tahap' => $k, 'page' => null]) }}">{{ $nama }}<b>{{ $jumlah[$k] ?? 0 }}</b></a>
                @endforeach
            </div>

            <h2 class="sek">Daftar shipment</h2>

            @forelse($items->groupBy(fn($m) => $m->sumber.'|'.($m->no_shipment ?: 'id'.$m->id)) as $grup)
            <div class="ship {{ $grup->count() > 1 ? 'banyak' : '' }}">
                <div class="grup">Shipment {{ $grup->first()->no_shipment ?: '(belum ada nomor)' }} <span class="chip netral">{{ $grup->first()->sumber }}</span><span>{{ $grup->count() }} tujuan, {{ $grup->where('tahap', 'selesai')->count() }} selesai</span></div>

                @foreach($grup as $m)
                @php
                $x = $m->x;
                [$nama, , $pesan] = $label[$m->tahap];
                [$warna, $ikon] = $gaya[$m->tahap];
                $cek = $m->lewat ? 'Lewat perkiraan tiba' : ($m->ok_tiba === false ? 'Tiba terlambat'
                : ($m->ok_bongkar === false ? 'Bongkar terlambat' : ($m->ok_tiba || $m->ok_bongkar ? 'Tepat waktu' : 'Dalam proses')));
                $telat = str_contains($cek, 'lambat') || $m->lewat;
                $kini = array_search($m->tahap, array_keys($label));
                $diMon = in_array($m->tahap, ['jalan', 'bongkar', 'selesai']);

                // riwayat: hanya langkah yang sudah terjadi, terbaru di atas
                $alur = collect($m->alur);
                // [judul, waktu, tim, lokasi, keterangan]
                $eks = $m->info['Armada']['Ekspedisi'] ?? 'ekspedisi';
                // gudang terakhir = urutan tiba (yang belum tiba di urutan belakang), lalu planning
                $gudangAkhir = substr($alur->filter(fn($a) => str_starts_with($a[0], 'Tiba di ') && $a[0] !== 'Tiba di customer')
                ->sortBy(fn($a) => [$a[1] ? strtotime($a[1]) : PHP_INT_MAX, $a[2] ? strtotime(substr($a[2], 9)) : PHP_INT_MAX])
                ->last()[0] ?? '', 8);
                $riwayat = $alur->slice(0, -2)->map(function ($a) use ($eks, $m, $gudangAkhir) {
                [$judul, $waktu, $ket] = $a;
                if ($judul === 'Rencana kirim') return [$judul, $waktu, 'Planner', $m->tujuan, 'Pengiriman dijadwalkan.'];
                if ($judul === 'Dapat unit') return ['Dapat mobil', $waktu, 'Planner', $eks, 'Mobil sudah didapat.'];
                $tiba = str_starts_with($judul, 'Tiba di ');
                $gd = substr($judul, $tiba ? 8 : 7);
                return [$judul, $waktu, 'Planner', "Gudang {$gd}", $tiba ? 'Mobil sedang dimuat.'
                : ($gd === $gudangAkhir ? 'Mobil selesai muat dan keluar gudang.' : 'Mobil selesai dimuat dan sedang menuju gudang berikutnya.').($ket ? " Alasan: {$ket}" : '')];
                })->values()
                ->push(['Perjalanan ke customer', $diMon ? $x['keluar'] : null, 'Monitoring', $m->tujuan, 'Barang dalam perjalanan ke customer.'])
                ->push(['Tiba di customer', $x['tiba'], 'Monitoring', $m->tujuan, 'Mobil sampai di customer. '.($alur->keyBy(0)['Tiba di customer'][2] ?? '')])
                ->push(['Selesai bongkar', $x['bongkar'], 'Monitoring', $m->tujuan, 'Barang sudah dibongkar dan diterima. '.($alur->keyBy(0)['Bongkar'][2] ?? '')])
                ->filter(fn($a) => $a[1])->reverse()->sortByDesc(fn($a) => strtotime($a[1]));
                $tim = [
                'Planner' => [$m->info['Lainnya']['Planner'] ?? 'belum ada', $m->upd_planner ?? null],
                'Monitoring' => [$m->info['Lainnya']['PIC monitoring'] ?? 'belum ada', $m->upd_monitoring ?? null],
                ];

                // on time / delay: [titik, hasil, keterangan]
                $per = $alur->keyBy(0);
                $sla = $alur->filter(fn($a) => str_starts_with($a[0], 'Keluar '))->map(function ($a) use ($per, $tg) {
                $gd = substr($a[0], 7);
                $masuk = $per['Tiba di '.$gd][1] ?? null;
                $keluar = $a[1];
                if (!$masuk) return [$gd, 'Belum dinilai', 'Belum tiba di gudang'];
                $hari = (int) round((strtotime($keluar ? substr($keluar, 0, 10) : date('d-m-Y')) - strtotime(substr($masuk, 0, 10))) / 86400);
                $ket = 'Tiba '.$tg($masuk).', '.($keluar ? 'keluar '.$tg($keluar) : 'belum keluar');
                return [$gd, $hari > 0 ? "Delay H+{$hari}" : ($keluar ? 'On time' : 'Belum dinilai'), $ket];
                })->values();
                foreach (['Tiba customer' => [$m->ok_tiba, $x['tiba']], 'Bongkar' => [$m->ok_bongkar, $x['bongkar']]] as $titik => [$ok, $tanggal]) {
                $sla->push([$titik, $ok === null ? 'Belum dinilai' : ($ok ? 'On time' : 'Delay'), $tanggal ? $tg($tanggal) : 'Belum terjadi']);
                }
                $rona = fn($h) => str_starts_with($h, 'Delay') ? 'delay' : ($h === 'On time' ? 'ontime' : 'netral');
                @endphp
                <button type="button" class="baris" onclick="location.hash = 'd{{ $m->sumber }}{{ $m->id }}'">

                    <span class="bulat"><svg viewBox="0 0 24 24">
                            <path d="{{ $ikon }}" />
                        </svg></span>
                    <span><b>{{ $m->tujuan }}</b><small>{{ $m->info['Lainnya']['Kota'] ?? '' }} {{ $m->area }}</small>
                        <span class="chips">@foreach($sla as [$titik, $hasil])<span class="chip {{ $rona($hasil) }}">{{ $titik }}: {{ $hasil }}</span>@endforeach</span></span>
                    <span class="opsi"><b>{{ $m->info['Armada']['Ekspedisi'] ?? 'Ekspedisi belum ada' }}</b><small>{{ $m->info['Armada']['Mobil'] ?? '' }} {{ $m->info['Armada']['No Pol'] ?? '' }}</small></span>
                    <span class="opsi"><small>Rencana kirim</small><b>{{ $tg($m->alur[0][1]) ?: 'Belum diisi' }}</b></span>
                    <span class="opsi"><small>{{ $x['tiba'] ? 'Sudah tiba' : 'Perkiraan tiba' }}</small><b>{{ $tg($x['tiba'] ?: $x['estimasi']) ?: 'Belum ada' }}</b></span>
                    <span><span class="tombol" style="--c:{{ $warna }}">{{ $nama }}</span><small class="text-center" @if($telat) style="color:var(--merah);font-weight:700" @endif>{{ $cek }}</small></span>
                </button>

                <dialog id="d{{ $m->sumber }}{{ $m->id }}">
                    <div class="atas">
                        <div><b>{{ $m->tujuan }}</b>
                            <div>Shipment {{ $m->no_shipment ?: '-' }} · {{ $pesan }}</div>
                        </div>
                        <button type="button" class="btn btn-light btn-sm align-self-center" onclick="history.back()">&larr; Kembali ke daftar</button>
                    </div>
                    <div class="badan">
                        @if($telat)<div class="telat">{{ $cek }}</div>@endif
                        <div class="tahapan">
                            @foreach($label as $k => [$judul])
                            <div class="{{ $loop->index < $kini || $m->tahap === 'selesai' ? 'lewat' : ($loop->index === $kini ? 'kini' : '') }}">
                                <span class="bulat"><svg viewBox="0 0 24 24">
                                        <path d="{{ $gaya[$k][1] }}" />
                                    </svg></span>
                                <div>{{ $judul }}</div>
                            </div>
                            @endforeach
                        </div>

                        <div class="judul">On time / delay</div>
                        <div class="sla">
                            @foreach($sla as [$titik, $hasil, $ket])
                            <div><b>{{ $titik }}</b><span class="chip {{ $rona($hasil) }}">{{ $hasil }}</span>
                                <div class="kecil">{{ $ket }}</div>
                            </div>
                            @endforeach
                        </div>

                        <div class="judul">Info tracking</div>
                        <ul class="riwayat">
                            @forelse($riwayat as [$judul, $waktu, $siapa, $lokasi, $ket])
                            <li>
                                <time><b>{{ $tg(substr($waktu, 0, 10)) }}</b>{{ substr($waktu, 11) }}</time>
                                <div><b>{{ $judul }}</b><span class="kecil">{{ $lokasi }}</span></div>
                                <p>{{ $ket }}<span class="kecil">Tim {{ $siapa }}: {{ $tim[$siapa][0] }}</span></p>
                            </li>
                            @empty
                            <li class="kecil">Belum ada riwayat.</li>
                            @endforelse
                        </ul>
                        @foreach($tim as $siapa => [$pic, $update])
                        <div class="kecil">Update terakhir {{ $siapa }}: {{ $update ? $tg(date('d-m-Y H:i', strtotime($update))) : 'belum ada perubahan' }}</div>
                        @endforeach

                        <div class="rincian mt-3">
                            @foreach(['Armada' => $m->info['Armada'], 'Pengiriman' => $x['kirim'], 'Lainnya' => $m->info['Lainnya']] as $judul => $isi)
                            <div>
                                <div class="judul">{{ $judul }}</div>
                                <dl>@foreach($isi as $k => $v)<div>
                                        <dt>{{ $k }}</dt>
                                        <dd>{{ $tg($v) }}</dd>
                                    </div>@endforeach</dl>
                            </div>
                            @endforeach
                            <div>
                                <div class="judul">Muatan</div>{!! $muat('Kubik', $x['muat']['Kubik']) !!}{!! $muat('Tonase', $x['muat']['Tonase']) !!}
                            </div>
                        </div>
                        @foreach($x['alasan'] as $al)<div class="mt-2"><b>Alasan:</b> {{ $al }}</div>@endforeach
                    </div>
                </dialog>
                @endforeach
                @if($grup->first()->kontrak) <span class="chip netral">Mobil kontrak</span>@endif
            </div>
            @empty
            <div class="kotak">Tidak ada shipment yang cocok. Ganti periode, kosongkan pencarian, atau klik Reset.</div>
            @endforelse


            <div class="d-flex justify-content-between align-items-center mt-3">
                <span class="text-muted">{{ $ditemukan }} shipment, halaman {{ $page }} dari {{ $jmlHal }}</span>
                <div>
                    @if($page > 1)<a class="btn btn-outline-primary btn-sm" href="{{ $url(['page' => $page - 1]) }}">Sebelumnya</a>@endif
                    @if($page < $jmlHal)<a class="btn btn-outline-primary btn-sm" href="{{ $url(['page' => $page + 1]) }}">Berikutnya</a>@endif
                </div>
            </div>
        </div>
        <script>
            const f = document.getElementById('filter'),
                cari = f.elements.cari;
            let timer;
            cari.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(() => f.requestSubmit(), 800);
            });
            if (cari.value) {
                cari.focus();
                cari.setSelectionRange(cari.value.length, cari.value.length);
            }
            f.querySelectorAll('.multi').forEach(d => {
                let berubah = false;
                d.addEventListener('change', () => berubah = true);
                d.addEventListener('toggle', () => {
                    if (!d.open && berubah) f.requestSubmit();
                });
            });
            document.addEventListener('click', e => {
                f.querySelectorAll('.multi[open]').forEach(d => {
                    if (!d.contains(e.target)) d.open = false;
                });
            });
            // klik baris = tracking menggantikan daftar (sidebar tetap), Back = kembali
            const isi = document.querySelector('.isi');
            document.querySelectorAll('.ship dialog').forEach(d => isi.appendChild(d));
            let posisi = 0;

            function tampil() {
                const d = /^#d[A-Za-z]*\d+$/.test(location.hash) && document.querySelector(location.hash);
                if (d && !isi.classList.contains('detail')) posisi = scrollY;
                document.querySelectorAll('dialog[open]').forEach(x => x.close());
                const tadi = isi.classList.contains('detail');
                isi.classList.toggle('detail', !!d);
                if (d) {
                    d.show();
                    scrollTo(0, 0);
                } else if (tadi) scrollTo(0, posisi);
            }
            addEventListener('hashchange', tampil);
            addEventListener('keydown', e => {
                if (e.key === 'Escape' && isi.classList.contains('detail')) history.back();
            });
            tampil();
        </script>
</body>

</html>