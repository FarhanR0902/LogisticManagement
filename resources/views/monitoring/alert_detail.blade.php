@include('template.sidebar')
@php
    $d = fn($v) => $v ? date('d-m-Y', strtotime($v)) : '-';
   $labelPeriode = $periode === 'KOSONG' ? 'Tanpa periode'
    : ($periode === 'SEMUA' ? 'Semua periode' : ($periode ?: 'Semua periode'));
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
    .pager nav > div:first-child { display: none; }
    .pager .pagination { margin: 0; }
</style>
</head>
<body>
<div class="wrap">
    <a class="back" href="{{ $back }}">← Kembali ke dashboard</a>
    <a href="{{ route('monitoring.alertDetail.export', request()->query()) }}" class="btn btn-success">
        ⬇ Export Excel
    </a>

    <div class="box mt-3">
        <h2>PIC Monitoring: {{ $nama }}</h2>
        <div class="sub">
            Periode shipment: <b>{{ $labelPeriode }}</b> · {{ $judul }}
            · Total: <b>{{ number_format($list->total()) }}</b>
        </div>

        <table>
            <thead>
            <tr>
                <th>No</th><th>Periode</th><th>Tgl Shipment</th>
                <th>Planner</th><th>PIC Monitoring</th><th>No Shipment</th><th>Tujuan</th>
                <th>Area</th><th>Mobil</th><th>Rencana Kirim</th><th>Dapat Unit</th>
                <th>Keluar Gudang Terakhir</th><th>Tgl Tiba</th><th>Tgl Bongkar</th>
            </tr>
            </thead>
            <tbody>
            @forelse($list as $i => $r)
                <tr>
                    <td>{{ $list->firstItem() + $i }}</td>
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
                    <td>{{ $d($r->keluar_terakhir) }}</td>
                    <td>{{ $d($r->tanggal_tiba) }}</td>
                    <td>{{ $d($r->tanggal_bongkar) }}</td>
                </tr>
            @empty
                <tr><td colspan="14" style="text-align:center;color:#94a3b8;padding:22px">Tidak ada data</td></tr>
            @endforelse
            </tbody>
        </table>

        <div class="pager">{{ $list->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
</body>
</html>