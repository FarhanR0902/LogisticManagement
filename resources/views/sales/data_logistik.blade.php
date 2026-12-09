<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>DATA LOGISTIK</title>
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<style>
body{font-family:'Segoe UI',Arial,sans-serif;background:#f1f5f9;margin:0;color:#1e293b}
.container{margin-left:260px;padding:30px}
h2{font-size:34px;margin:0 0 20px}
.card,.filter-box{background:#fff;padding:20px;border-radius:16px;box-shadow:0 4px 16px rgba(0,0,0,.08)}
.filter-box{margin:16px 0 20px}
form{display:flex;gap:12px;flex-wrap:wrap;align-items:center}
.filter-box select,.filter-box input[type=date],.ms-btn{height:46px;padding:0 14px;border:1px solid #cbd5e1;border-radius:10px;font-size:16px;min-width:190px;background:#fff}
label.lbl{display:flex;gap:8px;align-items:center;font-weight:600;color:#475569}
#filterPeriode{border:2px solid #16a34a;font-weight:700}
.btn{display:inline-block;padding:12px 20px;border-radius:8px;background:#198754;color:#fff;font-weight:600;text-decoration:none}
.btn.red{border-radius:10px}
.ms{position:relative}
.ms-btn{width:220px;text-align:left;cursor:pointer;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.ms-panel{display:none;position:absolute;top:50px;left:0;z-index:99;width:280px;max-height:300px;overflow:auto;background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:10px;box-shadow:0 10px 25px rgba(0,0,0,.2)}
.ms-panel label{display:block;padding:5px}
.ms-search{width:100%;box-sizing:border-box;padding:8px;margin-bottom:6px}
table.dataTable thead th{background:#03c03c;color:#fff;border:1px solid #dbeafe;white-space:nowrap;text-align:center;padding:14px}
table.dataTable tbody td{border:1px solid #e2e8f0;white-space:nowrap;padding:12px}
.btn-tujuan{color:#2563eb;font-weight:600;text-decoration:none}
.detail{margin:8px 0 8px 40px;border-collapse:collapse;background:#fff}
.detail td,.detail th{border:1px solid #cbd5e1;padding:8px 12px}
.detail th{background:#03c03c;color:#fff}
.detail tr.total th{background:#bae6fd;color:#0f172a}
.badge,.badge-status,.status-badge{display:inline-block;padding:8px 15px;border-radius:20px;font-size:15px;font-weight:700;color:#fff;text-align:center}
.green,.bg-success,.badge-success,.badge-green,.status-sudah,.status-ontime{background:#16a34a}
.red,.badge-red,.badge-danger,.status-belum,.status-delay{background:#dc2626}
.orange,.badge-orange,.status-unloading{background:#f97316}
.blue,.badge-blue,.badge-info,.status-transit{background:#2563eb}
.yellow,.badge-yellow,.bg-warning,.badge-warning{background:#facc15;color:#000}
.gray,.bg-secondary,.badge-secondary,.badge-default{background:#64748b}
.badge-purple{background:#8b5cf6}.badge-pink{background:#ec4899}.badge-cyan{background:#06b6d4}
.pink{background:#00ffe1;color:#000}
@media(max-width:768px){.container{margin-left:0;padding:15px}}
</style>
</head>
<body>
@include('template.sidebar')

<div class="container">
    <h2>📦 DATA LOGISTIK</h2>
    <a href="#" class="btn btn-export" data-mode="">Export Data (cepat)</a>
    <a href="#" class="btn btn-export" data-mode="laporan">Laporan + Dashboard + Slicer</a>

    <div class="filter-box">
        <form id="filterForm" onsubmit="return false;">
            <label class="lbl">Periode Shipment
                <select id="filterPeriode">
                    @foreach($periodeList as $p)
                    <option value="{{ $p }}" @if($p === $periodeDefault) selected @endif>{{ $p }}</option>
                    @endforeach
                </select>
            </label>

            <div class="ms">
                <button type="button" class="ms-btn">Semua Area</button>
                <div class="ms-panel">
                    <input type="text" class="ms-search" placeholder="Cari area...">
                    <a href="#" class="ms-all">Pilih semua</a> | <a href="#" class="ms-clear">Hapus</a>
                    @foreach($areaList as $a)
                    <label><input type="checkbox" class="ms-chk" value="{{ $a }}"> {{ $a }}</label>
                    @endforeach
                </div>
            </div>

            <select id="filterTglBasis">
                <option value="tanggal_shipment">Tanggal Shipment</option>
                <option value="tanggal_naik_logistik">Tanggal Naik PO</option>
                <option value="rencana_kirim">Rencana Kirim</option>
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
            <a href="#" id="btnReset" class="btn red">Reset</a>
        </form>
    </div>

    <div class="card"><table id="tableLogistik" class="display nowrap" style="width:100%"></table></div>
</div>

<script>
$(function () {
    // [judul, data, bisaSort]
    const col = (title, data, sort = true) => ({
        title, data, orderable: sort, name: data.replace(/_(fmt|badge|html)$/, '')
    });
    const list = s => s.split('|').map(x => { const [t, d, n] = x.split(':'); return col(t, d, n !== 'x'); });

    const gudang = (nama, s, n) => {
        const f = n === 1 ? '_fmt' : '';
        return [
            col('Planning Loading ' + nama, 'planning_loading' + s + f),
            col('Tanggal Tiba ' + nama, 'tanggal_tiba_gudang' + s + f),
            col('Waktu Tiba ' + nama, 'waktu_tiba_gudang' + s + '_fmt'),
            col('Tanggal Keluar ' + nama, 'tanggal_keluar_gudang' + s + f),
            col('Waktu Keluar ' + nama, 'waktu_keluar_gudang' + s + '_fmt'),
            col('Reason Gudang ' + nama, 'reason_gudang' + s),
            col('Lama Di ' + nama, n === 1 ? 'durasi_gudang1_fmt' : 'lama_digudang' + s, false),
            col('Status ' + nama, 'status_gudang' + n + '_badge', false),
            col('SLA Loading ' + nama, 'sla_loading' + n + '_badge', false)
        ];
    };

    const columns = [
        ...list('Periode Shipment:periode_shipment_fmt|Tanggal Shipment:tanggal_shipment_fmt|Tanggal Naik PO:tanggal_naik_logistik_fmt|Rencana Kirim:rencana_kirim_fmt|Lead Time:transport_lead_time|Planner:planner|No Shipment:no_shipment|Update Posisi Mobil:status_pengiriman_badge:x|Dist Channel:dist_channel_badge|Tujuan:tujuan_html|Area:area|Kota:kota'),
        ...list('Sales Document:sales_document|Customer Reference:customer_reference|PO Expired:contract_end_date_fmt|No DO:no_do|Ketersediaan Unit:ketersediaan_unit_badge:x|Mobil:mobil|Delivery Quantity:total_do_qty_car|Nilai Muatan:nilai_muatan_fmt|Biaya Kirim:biaya_kirim_fmt|Kirim Kontribusi:kirim_kontribusi_fmt|CR:cr_fmt:x|CR Shipment:cr_shipment_fmt:x'),
        ...list('Kubikasi:kubikasi_fmt:x|Tonase:tonase_fmt:x|Total Kubik:total_kubik_fmt:x|Total Tonase:total_tonase_fmt:x|Hasil Kubik:hasil_kubik_fmt:x|Hasil Tonase:hasil_tonase_fmt:x|Pengiriman Optimal Shipment:pengiriman_optimal_badge:x|Reason Tidak Optimal Per Shipment:reason_optimal:x|Pengiriman Optimal Customer:pengiriman_optimal_customer_badge:x|Reason Optimal Customer:reason_optimal_customer:x'),
        ...list('Kategori Ekspedisi:kategori_ekspedisi_badge|Ekspedisi:ekpedisi|Tanggal Dapat Unit:tanggal_dpt_unit_fmt|Lama Waktu Pencarian:lama_waktu_pencarian:x|SLA Dapat Mobil:sla_dapat_mobil_badge'),
        ...gudang('KACS', '', 1), ...gudang('Sentul', '_2', 2), ...gudang('CCIE', '_3', 3),
        ...gudang('P5', '_4', 4), ...gudang('Vivatex', '_5', 5),
        ...list('PIC Monitoring:pic_monitoring|Nama Kapal:nama_kapal|ETD:etd|ETA:eta|Monitoring Alert:status_kendaraan_badge:x|Alert:alert_badge:x|Urutan Bongkar:act_urutan_bongkar|Actual Delivery Quantity:qty_monitoring|Biaya Kuli:biaya_kuli|Total Biaya Kuli:total_biaya_kuli|Selisih Quantity:selisih_qty|Reason Selisih Quantity:remarks_qty'),
        ...list('Act PGI Date:act_pgi_date|ATD:atd|ATA:ata|Tanggal Estimasi:estimasi_tiba_fmt:x|Tanggal Tiba:tanggal_tiba_fmt|Waktu Tiba:waktu_tiba_fmt:x|Lama Perjalanan:lama_perjalanan|SLA Tiba:sla_tiba_badge|Tanggal Bongkar:tanggal_bongkar_fmt|Waktu Bongkar:waktu_bongkar_fmt:x|Status Bongkar:status_bongkar_badge:x|Overstay:overstay_days|SLA Bongkar:sla_bongkar_badge'),
        ...list('Reason Tiba:reason_tiba|Reason Bongkar:reason_bongkar|Status Akhir:status_akhir_badge:x|Status Alert:status_alert_badge:x|Remarks:remarks|Nama Driver:nama_driver|No Pol:no_pol|Route:route|Shipping Point:route_awal:x|Pulau:pulau|Via Kirim:via_kirim|Estimasi Tiba Di Customer:estimasi_admin_fmt:x|Ontime/Delay Admin:estimasi_admin_status_badge:x|Create On:create_on_fmt|No Delivery:no_delivery')
    ];

    const areas = () => $('.ms-chk:checked').map((i, e) => e.value).get();
    const filters = () => ({
        area: areas(),
        periode: $('#filterPeriode').val(),
        tgl_basis: $('#filterTglBasis').val(),
        date_from: $('#filterDateFrom').val(),
        date_to: $('#filterDateTo').val(),
        month: $('#filterMonth').val(),
        year: $('#filterYear').val()
    });

    const table = $('#tableLogistik').DataTable({
        processing: true, serverSide: true, deferRender: true, scrollX: true,
        order: [[6, 'asc']],
        columns,
        columnDefs: [{ targets: '_all', defaultContent: '-' }],
        language: {
            processing: 'Memuat data...', search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ data',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data', infoEmpty: 'Tidak ada data',
            paginate: { next: 'Selanjutnya', previous: 'Sebelumnya' }
        },
        ajax: {
            url: "{{ route('sales.logistik.ajax') }}",
            type: 'POST',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            data: d => Object.assign(d, filters())
        }
    });

    const reload = () => {
        const n = areas().length;
        $('.ms-btn').text(n === 0 ? 'Semua Area' : n <= 2 ? areas().join(', ') : n + ' dipilih');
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
    $('.ms-chk, #filterPeriode, #filterTglBasis, #filterDateFrom, #filterDateTo, #filterMonth, #filterYear').on('change', reload);
    $('#btnReset').on('click', e => {
        e.preventDefault();
        $('#filterForm')[0].reset();
        $('.ms-search').val('').trigger('input');
        reload();
    });

    // ===== rincian DO =====
    const esc = s => $('<div>').text(s ?? '-').html();
    const keys = ['sales_document', 'customer_reference', 'contract_end_date', 'no_do', 'qty', 'nilai_muatan', 'kirim_kontribusi', 'total_kubik', 'total_tonase'];
    const heads = ['Sales Order', 'Customer Reference', 'PO Expired', 'NO DO', 'Qty Barang', 'Nilai Muatan', 'Kirim Kontribusi', 'Total Kubik', 'Total Tonase'];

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
        $.get("{{ route('sales.logistik.detail') }}", {
            no_shipment: $(this).attr('data-shipment'),
            tujuan: $(this).attr('data-tujuan'),
            periode: $('#filterPeriode').val()
        }).done(res => row.child(detail(res.data)).show())
          .fail(() => row.child('Gagal memuat rincian.').show());
    });

    // ===== export sesuai filter =====
    $('.btn-export').on('click', function (e) {
        e.preventDefault();
        const mode = $(this).attr('data-mode');
        const p = new URLSearchParams();
        Object.entries(filters()).forEach(([k, v]) => {
            if (k === 'area') v.forEach(a => p.append('area[]', a));
            else if (v) p.append(k === 'periode' ? 'periode[]' : k, v);
        });
        if (table.search()) p.append('search[value]', table.search());

        const url = m => "{{ route('sales.logistik.export') }}?" + p + (m ? '&mode=' + m : '');
        if (!mode) return location.href = url('');

        $.getJSON(url('cek')).done(r => {
            if (r.rows > r.max) {
                if (confirm('Data melebihi batas laporan. Download Export Data (cepat) saja?')) location.href = url('');
            } else {
                location.href = url('laporan');
                alert('Laporan sedang dibuat, mohon tunggu dan jangan klik lagi.');
            }
        }).fail(() => alert('Gagal mengecek jumlah data.'));
    });
});
</script>
</body>
</html>