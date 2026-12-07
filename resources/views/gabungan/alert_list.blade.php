@include('template.sidebar')
@php
    $d = fn($v) => $v ? date('d-m-Y', strtotime($v)) : '-';
    $labelPeriode = $periode === 'KOSONG' ? 'Tanpa periode' : ($periode ?: 'Semua periode');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Alert {{ $nama }}</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body{background:#f2f4f9;font-family:'Segoe UI',sans-serif;color:#0f172a;margin:0}
  .wrap{margin-left:260px;width:calc(100% - 260px);padding:28px 32px;box-sizing:border-box}
    .box{background:#fff;border:1px solid #e6e9f0;border-radius:14px;padding:20px;overflow-x:auto}
    h2{margin:0 0 4px} .sub{color:#64748b;font-size:13.5px;margin-bottom:16px}
   .back{margin-right:12px}
    table{width:100%;border-collapse:collapse;font-size:13px}
    th{background:#f1f3f7;color:#64748b;text-transform:uppercase;font-size:11.5px;padding:10px;text-align:left;white-space:nowrap}
    td{padding:9px 10px;border-bottom:1px solid #e6e9f0;white-space:nowrap}
    .pager{margin-top:14px}
    .pager nav > div:first-child { display: none; }   /* sembunyikan teks "Showing x to y" kalau mengganggu */
.pager .pagination { margin: 0; }
</style>
</head>
<body>
<div class="wrap">
<a class="back" href="{{ $backUrl }}">← Kembali ke dashboard</a>
<a href="{{ route('manager.gabungan.alert.export', array_merge(['tipe' => $tipe], request()->query())) }}"
   class="btn btn-success">
    ⬇ Export Excel
</a>
    <div class="box">
     <h2>{{ $tipe === 'planner' ? 'Planner' : 'PIC Monitoring' }}: {{ $nama }}</h2>
     <div class="sub">
    Periode shipment: <b>{{ $labelPeriode }}</b> ·
    @switch($tipe)
        @case('planner') Tanggal keluar gudang terakhir belum diinput @break
        @case('monitoring_belum') Belum input sama sekali (belum keluar gudang, tgl tiba kosong) @break
        @case('monitoring_sudah') Sudah keluar gudang, tgl tiba belum diinput @break
    @endswitch
    · Total: <b>{{ number_format($rows->total()) }}</b>
</div>

        <table>
            <thead>
            <tr>
                <th>No</th><th>Sumber</th><th>Periode</th><th>Tgl Shipment</th>
                <th>Planner</th><th>PIC Monitoring</th><th>No Shipment</th><th>Tujuan</th>
                <th>Area</th><th>Mobil</th><th>Rencana Kirim</th><th>Dapat Unit</th>
                <th>Keluar Gudang Terakhir</th><th>Tgl Tiba</th><th>Tgl Bongkar</th>
            </tr>
            </thead>
            <tbody>
            @forelse($rows as $i => $r)
                @php
                    $keluar = null;
                    foreach ($gudang as $s) {
                        $v = $r->{'tanggal_keluar_gudang' . $s} ?? null;
                        if (!empty($v) && ($keluar === null || strtotime($v) > $keluar)) $keluar = strtotime($v);
                    }
                @endphp
                <tr>
                    <td>{{ $rows->firstItem() + $i }}</td>
                    <td>{{ $r->sumber }}</td>
                    <td>{{ $r->periode_shipment ?: '-' }}</td>
                    <td>{{ $d($r->tanggal_shipment) }}</td>
                    <td>{{ $r->planner }}</td>
                    <td>{{ $r->pic_monitoring }}</td>
                    <td>{{ $r->no_shipment ?: '-' }}</td>
                    <td>{{ $r->tujuan }}</td>
                    <td>{{ $r->area }}</td>
                    <td>{{ $r->mobil }}</td>
                    <td>{{ $d($r->rencana_kirim) }}</td>
                    <td>{{ $d($r->tanggal_dpt_unit) }}</td>
                    <td>{{ $keluar ? date('d-m-Y', $keluar) : '-' }}</td>
                    <td>{{ $d($r->tanggal_tiba) }}</td>
                      <td>{{ $d($r->tanggal_bongkar) }}</td>
                </tr>
            @empty
                <tr><td colspan="14" style="text-align:center;color:#94a3b8;padding:22px">Tidak ada data</td></tr>
            @endforelse
            </tbody>
        </table>

       <div class="pager">{{ $rows->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
</body>
</html>