<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>DATA LOGISTIK PASURUAN</title>
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<style>
body{font-family:'Segoe UI',Arial,sans-serif;background:#f1f5f9;margin:0;color:#1e293b;font-size:14px}
.container{margin-left:260px;padding:30px}
.card,.filter-box{background:#fff;padding:20px;border-radius:16px;box-shadow:0 4px 16px rgba(0,0,0,.08)}
.filter-box{margin:16px 0 20px}
form{display:flex;gap:12px;flex-wrap:wrap;align-items:center}
.filter-box select,.filter-box input[type=date],.ms-btn{height:44px;padding:0 14px;border:1px solid #cbd5e1;border-radius:10px;min-width:180px;background:#fff}
label.lbl{display:flex;gap:8px;align-items:center;font-weight:600;color:#475569}
#filterPeriode{border:2px solid #16a34a;font-weight:700}
.btn{display:inline-block;padding:11px 18px;border:0;border-radius:8px;background:#198754;color:#fff;font-weight:600;text-decoration:none;cursor:pointer}
button.btn.red{border-radius:10px}
.ms{position:relative}
.ms-btn{width:220px;text-align:left;cursor:pointer;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.ms-panel{display:none;position:absolute;top:48px;left:0;z-index:99;width:280px;max-height:300px;overflow:auto;background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:10px;box-shadow:0 10px 25px rgba(0,0,0,.2)}
.ms-panel label{display:block;padding:5px}
.ms-search{width:100%;box-sizing:border-box;padding:8px;margin-bottom:6px}
table.dataTable thead th{background:#03c03c;color:#fff;border:1px solid #dbeafe;white-space:nowrap;text-align:center;padding:13px}
table.dataTable tbody td{border:1px solid #e2e8f0;white-space:nowrap;padding:11px}
.btn-tujuan{color:#2563eb;font-weight:600;text-decoration:none}
.detail{margin:8px 0 8px 40px;border-collapse:collapse;background:#fff}
.detail td,.detail th{border:1px solid #cbd5e1;padding:8px 10px}
.detail th{background:#03c03c;color:#fff}
.detail tr.total th{background:#bae6fd;color:#0f172a}
.badge,.badge-status,.status-badge{display:inline-block;padding:7px 14px;border-radius:20px;font-size:13px;font-weight:700;color:#fff;text-align:center}
.green,.success,.badge-success,.badge-green,.status-sudah,.status-ontime{background:#16a34a}
.red,.badge-red,.badge-danger,.status-belum,.status-delay{background:#dc2626}
.orange,.badge-orange,.status-unloading{background:#f97316}
.blue,.badge-blue,.badge-info,.status-transit{background:#2563eb}
.yellow,.badge-yellow,.badge-warning{background:#facc15;color:#000}
.gray,.badge-secondary,.badge-default{background:#64748b}
.badge-purple{background:#8b5cf6}.badge-pink{background:#ec4899}.badge-cyan{background:#06b6d4}
.cr-value{color:#0056b3;font-weight:700}.text-muted{color:#94a3b8}
@media(max-width:768px){.container{margin-left:0;padding:15px}}
</style>
</head>
<body>
@include('template.sidebar')

<div class="container">
    <h2>📦 DATA LOGISTIK PASURUAN</h2>
    <a href="#" id="btnExport" class="btn">Export Excel</a>

    <div class="filter-box">
        <form id="filterForm" onsubmit="return false;">
            <label class="lbl">Periode Shipment
                <select id="filterPeriode">
                    @foreach($periodeList as $p)
                    <option value="{{ $p }}" @if($p === $periodeDefault) selected @endif>{{ $p }}</option>
                    @endforeach
                </select>
            </label>
            <select id="filterPlanner">
                <option value="">Semua Planner</option>
                @foreach($planners as $p)<option value="{{ $p }}">{{ $p }}</option>@endforeach
            </select>
            <div class="ms">
                <button type="button" class="ms-btn">Semua Area</button>
                <div class="ms-panel">
                    <input type="text" class="ms-search" placeholder="Cari area...">
                    <a href="#" class="ms-all">Pilih semua</a> | <a href="#" class="ms-clear">Hapus</a>
                    @foreach($areas as $a)
                    <label><input type="checkbox" class="ms-chk" value="{{ $a }}"> {{ $a }}</label>
                    @endforeach
                </div>
            </div>
            <select id="filterTglBasis">
                <option value="periode_shipment_pasuruan">Tanggal Shipment</option>
                <option value="tanggal_terima_po_pasuruan">Tanggal Naik Logistik</option>
                <option value="rencana_kirim_pasuruan">Rencana Kirim</option>
            </select>
            <label class="lbl">Dari <input type="date" id="filterDateFrom"></label>
            <label class="lbl">Sampai <input type="date" id="filterDateTo"></label>
            <select id="filterMonth">
                <option value="">Semua Bulan</option>
                @for($i = 1; $i <= 12; $i++)<option value="{{ $i }}">{{ $i }}</option>@endfor
            </select>
            <select id="filterYear">
                <option value="">Semua Tahun</option>
                @for($i = 2023; $i <= date('Y') + 1; $i++)<option value="{{ $i }}">{{ $i }}</option>@endfor
            </select>
            <button type="button" id="btnReset" class="btn red">Reset Filter</button>
        </form>
    </div>

    <div class="card"><table id="tableLogistik" class="display nowrap" style="width:100%"></table></div>
</div>

<script>
$(function () {
    // urutan judul = index array dari renderSalesPasuruanRow()
    const T = ('Tanggal Naik Logistik|Rencana Kirim|Lead Time|Planner|No Shipment|Update Posisi Mobil|Dist Channel|Tujuan|Area|Ketersediaan Unit|Mobil|Delivery Quantity|Nilai Muatan|Biaya Kirim|CR|CR Shipment|Kubikasi|Tonase|Total Kubik|Total Tonase|Hasil Kubik|Hasil Tonase|Pengiriman Optimal|Reason Pengiriman Optimal|Kategori Ekspedisi|Ekspedisi|Tanggal Dapat Unit|Lama Waktu Pencarian|SLA Dapat Mobil|'
        + 'Planning Loading Pasuruan|Tanggal Tiba Pasuruan|Tanggal Keluar Pasuruan|Planning Loading Puntir|Tanggal Tiba Puntir|Tanggal Keluar Puntir|'
        + 'PIC Monitoring|Nama Kapal|ETD|ETA|Alert|Urutan Bongkar|Actual Delivery Quantity|Selisih Quantity|Reason Selisih Quantity|Act PGI Date|ATD|ATA|Tanggal Estimasi|Tanggal Tiba|Lama Perjalanan|SLA Tiba|Tanggal Bongkar|Status Bongkar|Overstay|SLA Bongkar|Reason Tiba|Reason Bongkar|Status Akhir|Status Alert|Remarks|Route|Shipping Point|Pulau|Via Kirim|Kirim Kontribusi|Pengiriman Optimal Customer|Reason Optimal Customer|'
        + 'Periode Shipment|Kota|Sales Document|Customer Reference|PO Expired|No DO|No Delivery|Nama Driver|No Pol|Biaya Kuli|Total Biaya Kuli|Estimasi Tiba Di Customer|Ontime/Delay Admin').split('|');

    // urutan tampil: periode paling depan, kota & data DO setelah area
    const range = (a, b) => Array.from({ length: b - a + 1 }, (_, i) => a + i);
    const order = [67, ...range(0, 8), ...range(68, 73), ...range(9, 66), ...range(74, 79)];

    const areas = () => $('.ms-chk:checked').map((i, e) => e.value).get();
    const filters = () => ({
        periode: $('#filterPeriode').val(),
        planner: $('#filterPlanner').val(),
        area: areas(),
        tgl_basis: $('#filterTglBasis').val(),
        date_from: $('#filterDateFrom').val(),
        date_to: $('#filterDateTo').val(),
        month: $('#filterMonth').val(),
        year: $('#filterYear').val()
    });

    const table = $('#tableLogistik').DataTable({
        processing: true, serverSide: true, scrollX: true, ordering: false, autoWidth: false,
        columns: order.map(i => ({ title: T[i], data: i, defaultContent: '-' })),
        language: {
            processing: 'Memuat data...', search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ baris',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ baris', infoEmpty: 'Tidak ada data',
            zeroRecords: 'Data tidak ditemukan', paginate: { next: 'Berikutnya', previous: 'Sebelumnya' }
        },
        ajax: {
            url: "{{ route('sales.data.pasuruan.ajax') }}",
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: d => Object.assign(d, filters())
        }
    });

    const reload = () => {
        const a = areas();
        $('.ms-btn').text(!a.length ? 'Semua Area' : a.length <= 2 ? a.join(', ') : a.length + ' dipilih');
        table.ajax.reload();
    };

    $('.ms-btn').on('click', () => $('.ms-panel').toggle());
    $(document).on('click', e => { if (!$(e.target).closest('.ms').length) $('.ms-panel').hide(); });
    $('.ms-search').on('input', function () {
        const q = this.value.toLowerCase();
        $('.ms-panel label').each(function () { $(this).toggle($(this).text().toLowerCase().includes(q)); });
    });
    $('.ms-all, .ms-clear').on('click', function (e) {
        e.preventDefault();
        const all = $(this).hasClass('ms-all');
        $(all ? '.ms-panel label:visible .ms-chk' : '.ms-chk').prop('checked', all);
        reload();
    });
    $('#filterForm').on('change', 'select, input[type=date], .ms-chk', reload);
    $('#btnReset').on('click', () => {
        $('#filterForm')[0].reset();
        $('.ms-search').val('').trigger('input');
        reload();
    });

    // ===== rincian DO =====
    const esc = s => $('<div>').text(s ?? '-').html();
    const keys = ['sales_document', 'customer_reference', 'contract_end_date', 'no_delivery', 'qty', 'nilai_muatan', 'kirim_kontribusi', 'total_kubik', 'total_tonase'];
    const heads = ['Sales Document', 'Customer Reference', 'Contract End Date', 'No Delivery', 'Qty', 'Nilai Muatan', 'Kirim Kontribusi', 'Total Kubik', 'Total Tonase'];

    function detail(rows) {
        if (!rows.length) return 'Tidak ada rincian.';
        const total = rows.reduce((t, r) => t + (Number(r.kirim_kontribusi_raw) || 0), 0);
        return '<table class="detail"><tr>' + heads.map(h => '<th>' + h + '</th>').join('') + '</tr>' +
            rows.map(r => '<tr>' + keys.map(k => '<td>' + esc(r[k]) + '</td>').join('') + '</tr>').join('') +
            '<tr class="total"><th colspan="6">Total Kirim Kontribusi</th><th>Rp ' + Math.round(total).toLocaleString('id-ID') +
            '</th><th colspan="2"></th></tr></table>';
    }

    $('#tableLogistik').on('click', '.btn-tujuan', function (e) {
        e.preventDefault();
        const row = table.row($(this).closest('tr'));
        if (row.child.isShown()) return row.child.hide();
        row.child('Memuat rincian...').show();
        $.get("{{ route('sales.data.pasuruan.detail') }}", {
            no_shipment: $(this).attr('data-shipment'),
            tujuan: $(this).attr('data-tujuan'),
            periode: $('#filterPeriode').val()
        }).done(res => row.child(detail(res.data)).show())
          .fail(() => row.child('Gagal memuat rincian.').show());
    });

    // ===== export sesuai filter =====
    $('#btnExport').on('click', e => {
        e.preventDefault();
        const p = new URLSearchParams();
        Object.entries(filters()).forEach(([k, v]) => {
            if (k === 'area') v.forEach(a => p.append('area[]', a));
            else if (v) p.append(k === 'periode' ? 'periode[]' : k, v);
        });
        if (table.search()) p.append('search', table.search());
        location.href = "{{ route('pasuruan.export') }}?" + p;
    });
});
</script>
</body>
</html>