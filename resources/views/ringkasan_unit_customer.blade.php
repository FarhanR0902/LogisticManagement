{{-- resources/views/ringkasan_unit_customer.blade.php --}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ringkasan Unit ke Customer</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap">
<style>
:root{--tinta:#10243e;--redup:#66758a;--garis:#e3e9f1}
body{background:#eef2f7;font:14px/1.5 'Plus Jakarta Sans',system-ui,sans-serif;color:var(--tinta)}
.isi{margin-left:260px;padding:24px}
h4{background:var(--tinta);color:#fff;border-radius:16px;padding:22px 24px 58px;margin:0;font-weight:800;font-size:24px}
form{background:#fff;border-radius:14px;padding:6px 10px 14px;margin:-38px 14px 18px!important;box-shadow:0 8px 24px rgba(16,36,62,.12)}
label{font-size:12px;color:var(--redup)}
.form-control,.form-select,.btn{border-radius:9px}
.kartu{background:#fff;border:1px solid var(--garis);border-radius:14px;padding:12px 16px}
.tahap{display:block;height:100%;text-decoration:none;color:var(--tinta);position:relative;overflow:hidden}
.tahap::after{content:'';position:absolute;left:0;right:0;bottom:0;height:5px;background:var(--w)}
.tahap b{display:block;font-size:32px;font-weight:800;color:var(--w)}
.tahap:hover,.tahap:focus-visible{border-color:var(--w);color:var(--tinta)}
.tahap.aktif{border:2px solid var(--w);background:color-mix(in srgb,var(--w) 10%,#fff)}
.item{background:#fff;border:1px solid var(--garis);border-radius:16px;margin-bottom:12px;overflow:hidden}
.baris{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,1.5fr) minmax(0,1fr) minmax(0,1fr)}
.baris>div{padding:16px;border-left:1px solid var(--garis)}
.baris>div:first-child{border:0;border-left:6px solid var(--w);background:color-mix(in srgb,var(--w) 7%,#fff)}
.baris>div:first-child>b{display:block;font-size:16px;font-weight:800}
.badge{border-radius:99px;padding:6px 11px}
.langkah{display:grid;grid-template-columns:repeat(3,1fr);text-align:center;font-size:12px;font-weight:700;margin:6px 0 10px}
.langkah div{border-top:4px solid var(--garis);padding-top:14px;position:relative}
.langkah div::before{content:'';position:absolute;top:-11px;left:calc(50% - 9px);width:18px;height:18px;border-radius:50%;background:#fff;border:4px solid #cbd5e1}
.langkah .done{border-color:#16a34a}.langkah .done::before{border-color:#16a34a;background:#16a34a;box-shadow:inset 0 0 0 3px #fff}
.langkah .late{border-color:#dc2626}.langkah .late::before{border-color:#dc2626;background:#dc2626;box-shadow:inset 0 0 0 3px #fff}
.alasan{background:#fff7e6;border-radius:8px;padding:5px 10px;font-size:12px;margin-top:5px}
.angka{display:grid;grid-template-columns:1fr 1fr;gap:8px;align-content:start}
.angka b{font-variant-numeric:tabular-nums}
.progress{background:var(--garis);border-radius:99px}
.multi{position:relative;border:0;padding:0}
.multi summary{list-style:none;color:var(--tinta);font-weight:500;font-size:14px}
.multi>div{position:absolute;z-index:20;left:0;min-width:100%;max-height:260px;overflow:auto;background:#fff;border:1px solid var(--garis);border-radius:10px;padding:8px 12px;box-shadow:0 8px 24px rgba(16,36,62,.15);white-space:nowrap}
details{border-top:1px solid var(--garis);padding:8px 16px}
summary{cursor:pointer;color:#0b66c3;font-weight:700;font-size:13px}
.alur{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;margin:12px 0}
.alur>div{background:#f6f8fb;border-radius:10px;border-top:4px solid var(--garis);padding:8px}
.alur>div.ada{border-color:#16a34a}
.kecil{display:block;color:var(--redup);font-size:12px;font-weight:500}
@media(max-width:1300px){.baris{grid-template-columns:1fr 1fr}}
@media(max-width:992px){.isi{margin-left:0;padding:12px}}
@media(max-width:600px){.baris{grid-template-columns:1fr}}
.item{border-left:6px solid var(--w)}
.atas{display:flex;flex-wrap:wrap;justify-content:space-between;gap:6px 20px;padding:14px 18px 0}
.atas b{font-size:16px;font-weight:800}
.posisi{font-size:18px;font-weight:800;color:var(--w)}
.jejak{display:grid;grid-template-columns:repeat(6,1fr);list-style:none;margin:0;padding:16px 8px 12px;text-align:center;font-size:12px;color:var(--redup)}
.jejak li{border-top:5px solid var(--garis);padding:16px 2px 0;position:relative}
.jejak li::before{content:'';position:absolute;top:-10px;left:calc(50% - 8px);width:15px;height:15px;border-radius:50%;background:#cbd5e1}
.jejak .lewat{border-color:#16a34a;color:var(--tinta)}.jejak .lewat::before{background:#16a34a}
.jejak .kini{border-color:#16a34a;color:var(--tinta);font-weight:800}
.jejak .kini::before{content:'🚚';top:-17px;left:calc(50% - 15px);width:30px;height:30px;line-height:25px;font-size:15px;background:#fff;border:3px solid var(--w)}
@media(max-width:600px){.jejak{font-size:10px}}
.item{border:2px solid var(--s);border-left-width:10px;box-shadow:0 4px 14px rgba(16,36,62,.07)}
.atas{background:color-mix(in srgb,var(--s) 8%,#fff);padding:16px 18px;border-bottom:1px solid var(--garis)}
.atas b{font-size:19px}
.atas .sub{display:block;font-size:15px;font-weight:800;color:var(--tinta);margin-top:2px}
.atas .badge{background:var(--s);font-size:12px}
.hari{display:block;font-size:14px;font-weight:700}
details{padding:12px 18px}
.alur>div{background:#fff;border:1px solid var(--garis);border-radius:12px;padding:10px 12px}
.alur>div.ada{background:#f0fdf4;border-color:#86efac}
.alur b{display:block;font-size:15px}
.panel{background:#f6f8fb;border-radius:12px;padding:12px 14px;height:100%}
.panel h6{font-weight:800;margin-bottom:8px}
.panel dl{display:grid;grid-template-columns:auto 1fr;gap:6px 14px;margin:0}
.panel dt{font-weight:500;color:var(--redup)}
.panel dd{margin:0;text-align:right;font-weight:700}
.kartu-baris>.col{flex:1 1 0;min-width:130px}
</style>
</head>
<body>
@include('template.sidebar')
@php
    $label = [
        'unit'      => ['Cari mobil', '#ef4444'],
        'ke_gudang' => ['Ke gudang', '#f97316'],
        'gudang'    => ['Di gudang', '#eab308'],
        'jalan'     => ['Perjalanan Ke customer', '#0284c7'],
        'bongkar'   => ['Tiba Di Customer', '#7c3aed'],
        'selesai'   => ['Selesai bongkar', '#22c55e'],
    ];
    $url = fn($q) => request()->fullUrlWithQuery($q);
@endphp
<div class="isi">
    <h4 class="fw-bold">Ringkasan Unit ke Customer</h4>

 <form method="GET" id="filter" class="row g-2 mb-3">
    <input type="hidden" name="tahap" value="{{ request('tahap') }}">
    <div class="col-md-3"><label class="fw-bold">Cari</label>
        <input name="cari" value="{{ request('cari') }}" class="form-control" placeholder="Shipment, DO, SO, ref (pisah koma)">
    </div>
    @foreach([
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

<script>
const f = document.getElementById('filter'), cari = f.elements.cari;
let timer;
cari.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(() => f.requestSubmit(), 800);
});
if (cari.value) { cari.focus(); cari.setSelectionRange(cari.value.length, cari.value.length); }

f.querySelectorAll('.multi').forEach(d => {
    let berubah = false;
    d.addEventListener('change', () => berubah = true);
    d.addEventListener('toggle', () => { if (!d.open && berubah) f.requestSubmit(); });
});
document.addEventListener('click', e => {
    f.querySelectorAll('.multi[open]').forEach(d => { if (!d.contains(e.target)) d.open = false; });
});
</script>

<div class="row g-2 mb-3 kartu-baris">
    <div class="col">
        <a class="kartu tahap {{ request('tahap') ? '' : 'aktif' }}" style="--w:#10243e"
           href="{{ $url(['tahap' => null, 'page' => null]) }}">Total data<b>{{ $total }}</b></a>
    </div>
    @foreach($label as $k => [$nama, $warna])
        <div class="col">
            <a class="kartu tahap {{ request('tahap') === $k ? 'aktif' : '' }}" style="--w:{{ $warna }}"
               href="{{ $url(['tahap' => $k, 'page' => null]) }}">{{ $nama }}<b>{{ $jumlah[$k] ?? 0 }}</b></a>
        </div>
    @endforeach
</div>
 
    @forelse($items as $m)
        @php
            $x = $m->x;
            $kini = array_search($m->tahap, array_keys($label));
            $gd = trim(preg_replace('/^(PERJALANAN KE|DI GUDANG)/', '', $m->posisi));
            $teks = [
                'unit'      => 'Belum ada mobil',
                'ke_gudang' => 'Mobil menuju gudang' . ($gd === 'GUDANG' ? '' : " {$gd}"),
                'gudang'    => "Mobil masih di gudang {$gd}",
                'jalan'     => 'Mobil perjalanan ke customer' . ($x['estimasi'] ? ", estimasi tiba {$x['estimasi']}" : ''),
                'bongkar'   => 'Sudah tiba, belum dibongkar',
                'selesai'   => 'Sudah selesai bongkar' . ($x['bongkar'] ? " {$x['bongkar']}" : ''),
            ][$m->tahap];
            $alur = collect($m->alur);
$tgl = fn($awalan) => ($v = $alur->first(fn($a) => str_starts_with($a[0], $awalan))[1] ?? null)
    ? \Carbon\Carbon::createFromFormat('d-m-Y', substr($v, 0, 10))->startOfDay()
    : null;

$keluar = $tgl('Keluar');
$akhir = $m->tahap === 'selesai' ? $tgl('Bongkar') : today();
$hari = $keluar && $akhir ? (int) $keluar->diffInDays($akhir, false) : null;
$bongkarTelat = $m->tahap === 'selesai' && $m->ok_bongkar === false;
$telat = $m->lewat || $m->ok_tiba === false || $bongkarTelat;
$ontime = !$telat && ($m->ok_tiba === true || $m->ok_bongkar === true);
[$status, $s] = $telat ? ['Telat', '#dc2626']
    : ($ontime ? ['On time', '#16a34a'] : ['Dalam proses', '#94a3b8']);
        @endphp
      <div class="item" style="--w:{{ $label[$m->tahap][1] }};--s:{{ $s }}">
    <div class="atas">
        <div>
            <b>{{ $m->tujuan }}</b>
            <span class="sub">{{ $m->no_shipment ?: '-' }} · {{ $m->area }} · {{ $m->info['Armada']['Ekspedisi'] ?? 'Ekspedisi belum ada' }} {{ $m->info['Armada']['No Pol'] ?? '' }}</span>
        </div>
        <div class="text-md-end">
            <div class="posisi">{{ $teks }}</div>
            <span class="hari">
                @if($hari === null) {{ $keluar ? 'Tanggal bongkar belum ada' : 'Belum keluar gudang' }}
                @elseif($m->tahap === 'selesai') {{ $hari }} hari dari keluar gudang sampai bongkar
                @else Sudah {{ $hari }} hari sejak keluar gudang
                @endif
            </span>
            <span class="badge">{{ $status }}</span>
            @if($m->lewat)<span class="badge">Lewat estimasi tiba</span>@endif
            @if($m->ok_tiba === false)<span class="badge">Tiba telat</span>@endif
       @if($bongkarTelat)<span class="badge">Bongkar telat</span>@endif
        </div>
    </div>
    <ol class="jejak">
        @foreach(array_values($label) as $n => [$nama])
            <li class="{{ $n < $kini || $m->tahap === 'selesai' ? 'lewat' : ($n === $kini ? 'kini' : '') }}">{{ $nama }}</li>
        @endforeach
    </ol>
    <details>
        <summary>Lihat detail</summary>
        @foreach($x['alasan'] as $a)<div class="alasan">Alasan: {{ $a }}</div>@endforeach
        <div class="alur">
            @foreach($m->alur as [$judul, $tanggal, $ket])
                <div class="{{ $tanggal ? 'ada' : '' }}"><span class="kecil">{{ $judul }}</span><b>{{ $tanggal ?: '-' }}</b><span class="kecil">{{ $ket }}</span></div>
            @endforeach
        </div>
        <div class="row g-2">
            @foreach($m->info as $grup => $isi)
                <div class="col-md-4">
                    <div class="panel">
                        <h6>{{ $grup }}</h6>
                        <dl>
                            @foreach($isi as $k => $v)<dt>{{ $k }}</dt><dd>{{ $v }}</dd>@endforeach
                        </dl>
                    </div>
                </div>
            @endforeach
        </div>
    </details>
</div>
    @empty
        <div class="kartu">Tidak ada shipment yang cocok. Ganti periode, kosongkan pencarian, atau klik Reset.</div>
    @endforelse

    <div class="d-flex justify-content-between align-items-center mt-3">
        <span class="text-muted">{{ $ditemukan }} data, halaman {{ $page }} dari {{ $jmlHal }}</span>
        <div>
            @if($page > 1)<a class="btn btn-outline-primary btn-sm" href="{{ $url(['page' => $page - 1]) }}">Sebelumnya</a>@endif
            @if($page < $jmlHal)<a class="btn btn-outline-primary btn-sm" href="{{ $url(['page' => $page + 1]) }}">Berikutnya</a>@endif
        </div>
    </div>
</div>
</body>
</html>