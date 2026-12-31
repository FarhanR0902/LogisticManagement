<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Monitoring input</title>
<style>
body{margin:0;background:#f4f6fb;color:#0f1f3d;font:14px/1.5 "Segoe UI",system-ui,sans-serif}
main.isi{margin-left:260px;padding:24px 32px}
h1{margin:0 0 4px;font-size:24px}h2{font-size:16px;margin:24px 0 8px}
.kotak{background:#fff;border:1px solid #e1e6f0;border-radius:10px;overflow:auto}
table{width:100%;border-collapse:collapse}th,td{padding:9px 14px;text-align:left;border-bottom:1px solid #e1e6f0}
th{background:#f8f9fd;color:#5b6780;font-size:13px}
.grid{display:grid;gap:16px;grid-template-columns:repeat(auto-fit,minmax(240px,1fr))}
.c{padding:2px 10px;border-radius:99px;font-weight:600;font-size:12px}
.s0{background:#fdecea;color:#b42318}.s1{background:#fdf0dc;color:#a45a00}.s2{background:#e6f5ee;color:#14724a}
input{padding:7px 10px;border:1px solid #e1e6f0;border-radius:6px}
@media(max-width:800px){.sidebar{position:static!important;width:100%!important;height:auto!important}main.isi{margin-left:0;padding:16px}}
</style>
</head>
<body>
@include('template.sidebar')
<main class="isi">
    <h1>Monitoring input</h1>
    <form method="GET">Periode <input name="periode" value="{{ $periode }}" placeholder="MM-YYYY" pattern="\d{2}-\d{4}"> <button>Tampilkan</button></form>

    <h2>Keaktifan input (5 hari kerja terakhir)</h2>
    <div class="kotak"><table>
        <tr><th>Nama</th><th>Role</th><th>Input terakhir</th><th>Shipment hari ini</th><th>Status</th></tr>
        @forelse($aktif as $u)
            <tr><td>{{ $u->name }}</td><td>{{ $u->role }}</td>
                <td>{{ $u->terakhir ? date('d-m-Y H:i', strtotime($u->terakhir)) : 'Belum pernah tercatat' }}</td>
                <td>{{ $u->hari_ini }}</td>
                <td><span class="c s{{ $u->urut }}">{{ $u->status }}</span></td></tr>
        @empty
            <tr><td colspan="5">Belum ada user planner atau monitoring.</td></tr>
        @endforelse
    </table></div>

    <h2>Data belum lengkap, periode {{ $periode }} (klik nama untuk rinciannya)</h2>
    <div class="grid">
        @foreach($tunggakan as $judul => [$jenis, $rows])
            <div class="kotak"><table>
                <tr><th>{{ $judul }}</th><th>Shipment</th></tr>
                @forelse($rows as $r)
                    <tr><td><a href="{{ request()->fullUrlWithQuery(['jenis' => $jenis, 'nama' => $r->nama, 'periode' => $periode]) }}#rincian">{{ $r->nama }}</a></td><td>{{ $r->jml }}</td></tr>
                @empty
                    <tr><td colspan="2">Tidak ada tunggakan.</td></tr>
                @endforelse
            </table></div>
        @endforeach
    </div>

    @if($detail)
        <h2 id="rincian">Rincian {{ request('nama') }}</h2>
        <div class="kotak"><table>
            <tr><th>No shipment</th><th>Tujuan</th><th>Belum diisi</th></tr>
            @foreach($detail as $d)
                <tr><td>{{ $d['shipment'] }}</td><td>{{ $d['tujuan'] }}</td><td>{{ $d['kosong'] }}</td></tr>
            @endforeach
        </table></div>
    @endif

    <h2>Ketelatan import logistik_pengiriman</h2>
    <p>
        @if($import['terakhir'])
            Data baru terakhir masuk {{ date('d-m-Y H:i', strtotime($import['terakhir'])) }},
            <span class="c s{{ $import['hari'] > 1 ? 0 : 2 }}">{{ $import['hari'] }} hari lalu</span>
        @else
            Belum ada data.
        @endif
    </p>
    <div class="kotak"><table>
        <tr><th>Tanggal shipment</th><th>Pertama kali masuk</th><th>Telat</th></tr>
        @foreach($import['baris'] as $b)
            <tr><td>{{ date('d-m-Y', strtotime($b->tgl)) }}</td><td>{{ $b->masuk ? date('d-m-Y', strtotime($b->masuk)) : '-' }}</td>
                <td><span class="c s{{ $b->telat > 1 ? 0 : ($b->telat == 1 ? 1 : 2) }}">{{ $b->telat ?? '-' }} hari</span></td></tr>
        @endforeach
    </table></div>
</main>
</body>
</html>