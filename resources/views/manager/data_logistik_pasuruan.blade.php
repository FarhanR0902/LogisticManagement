<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>DATA LOGISTIK</title>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <style>
        /* ================= SEMUA CSS DI BAWAH INI TIDAK DIUBAH ================= */
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f1f5f9; margin: 0; color: #1e293b; }
        .container { margin-left: 260px; padding: 30px; }
        h2 { font-size: 32px; font-weight: 700; margin-bottom: 20px; color: #0f172a; }
        .card { background: #fff; padding: 20px; border-radius: 16px; overflow: auto; box-shadow: 0 4px 20px rgba(0,0,0,.08); }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { background: #03c03c; color: #fff; padding: 14px 12px; white-space: nowrap; font-size: 14px; font-weight: 600; text-align: center; border: 1px solid #dbeafe; }
        td { padding: 12px 10px; border: 1px solid #e2e8f0; white-space: nowrap; text-align: left; vertical-align: middle; font-size: 14px; }
        tbody tr:nth-child(even) { background: #f8fafc; }
        tbody tr:hover { background: #dbeafe; transition: .2s; }
        .cr-col, .cr-cell { min-width: 120px !important; max-width: 120px !important; width: 120px !important; text-align: center; }
        .filter-box { background: #fff; padding: 20px; border-radius: 16px; box-shadow: 0 4px 16px rgba(0,0,0,.08); margin-bottom: 20px; }
        .filter-box form { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
        .filter-box input, .filter-box select { padding: 12px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 14px; min-width: 180px; outline: none; }
        .filter-box input:focus, .filter-box select:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,.15); }
        .badge { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 999px; font-size: 13px; font-weight: 700; color: #fff; letter-spacing: .3px; box-shadow: 0 2px 8px rgba(0,0,0,.15); }
        .badge.green, .badge-green { background: #22c55e; }
        .badge.red, .badge-red { background: #ef4444; }
        /* semua header tabel rata tengah (horizontal + vertikal) */
#tableLogistik thead th,
.dataTables_scrollHead table.dataTable thead th,
.dataTables_scrollHead table.dataTable thead td {
    text-align: center !important;
    vertical-align: middle !important;
    /* kiri = kanan supaya teks benar-benar di tengah, ruang kanan tetap cukup untuk ikon sort */
    padding-left: 26px !important;
    padding-right: 26px !important;
}
        .badge.gray, .badge-gray { background: #64748b; }
        .badge.orange, .badge-orange { background: #f97316; }
        .badge.blue, .badge-blue { background: #2563eb; }
        .badge.yellow, .badge-yellow { background: #facc15; color:#000; }
        .badge-purple { background: #8b5cf6; } .badge-pink { background: #ec4899; }
        .badge-cyan { background: #06b6d4; } .badge-default { background: #64748b; }
        .badge-success { background: linear-gradient(135deg,#16a34a,#22c55e); }
        .badge-warning { background: linear-gradient(135deg,#f59e0b,#fbbf24); color:#222; }
        .badge-info { background: linear-gradient(135deg,#2563eb,#3b82f6); }
       .badge.cream, .badge-cream { background: #e8d5b0; color: #5b4636; }
        .badge-danger { background: linear-gradient(135deg,#dc2626,#ef4444); }
        .badge-secondary { background: linear-gradient(135deg,#00e5ff,#9ca3af); }
        .cr-value { color: #0056b3; font-weight: 700; font-size: 14px; }
        .badge-status { display: inline-block; padding: 8px 14px; border-radius: 20px; font-size: 13px; font-weight: 700; color: #fff; }
        .status-belum { background: #ef4444; } .status-sudah { background: #22c55e; }
        .status-badge { display: inline-block; padding: 8px 14px; border-radius: 20px; font-size: 13px; font-weight: 700; text-align: center; line-height: 1.3; min-width: 170px; color: #fff; }
        .status-transit { background: #2563eb; } .status-unloading { background: #f59e0b; }
        .status-ontime { background: linear-gradient(135deg,#16a34a,#22c55e); }
        .status-delay { background: linear-gradient(135deg,#dc2626,#ef4444); }
        .status-bongkar { font-size: 13px; }
        .dataTables_wrapper { font-size: 16px !important; }
        .dataTables_filter input { padding: 10px 14px !important; border-radius: 10px !important; min-width: 280px; }
        .btn-export {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 18px; margin-bottom: 15px;
            background: #198754; color: #fff !important;
            border: none; border-radius: 8px;
            font-size: 14px; font-weight: 600;
            text-decoration: none; cursor: pointer;
            transition: all .25s ease;
            box-shadow: 0 3px 10px rgba(25,135,84,.25);
        }
.filter-box a#btnResetFilter{padding:12px 20px;background:#ef4444;color:#fff;border-radius:10px;text-decoration:none;font-size:14px;font-weight:600}
.ms-dd{position:relative;width:220px;flex:0 0 220px}
.filter-box .ms-dd-btn{width:100%;height:44px;display:flex;justify-content:space-between;align-items:center;gap:8px;background:#fff;color:#1e293b;border:1px solid #cbd5e1;border-radius:10px;padding:0 14px;font-size:14px;cursor:pointer}
.filter-box .ms-dd-btn:hover{border-color:#3b82f6}
.ms-dd-btn .ms-label{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ms-dd.has-value .ms-dd-btn{border-color:#3b82f6;background:#eff6ff}
.ms-dd.has-value .ms-label{font-weight:600;color:#1e40af}
.ms-dd-panel{position:absolute;top:48px;left:0;z-index:9999;width:280px;background:#fff;border:1px solid #cbd5e1;border-radius:10px;box-shadow:0 10px 25px rgba(0,0,0,.2);padding:10px}
.filter-box .ms-dd-panel .ms-search{width:100%;box-sizing:border-box;min-width:0;padding:9px 12px;font-size:14px;margin-bottom:4px}
.ms-dd-actions{display:flex;justify-content:space-between;font-size:13px;margin:6px 2px}
.filter-box .ms-dd-actions a{color:#2563eb;font-weight:600;text-decoration:none}
.ms-dd-list{max-height:260px;overflow-y:auto}
.ms-dd-item{display:flex;align-items:center;gap:8px;padding:6px;margin:0;font-size:14px;cursor:pointer}
.ms-dd-item:hover{background:#f1f5f9;border-radius:6px}
.filter-box .ms-dd-item input{width:auto;min-width:0;margin:0;padding:0}
.ms-empty{padding:8px;font-size:13px;color:#94a3b8;display:none}
.tgl-lbl{display:flex;align-items:center;gap:8px;font-size:14px;font-weight:600;color:#475569}
.tgl-lbl input{min-width:160px}
        .btn-tujuan { color:#2563eb; font-weight:600; text-decoration:none; }
.btn-tujuan:hover { text-decoration:underline; }
        .btn-export:hover { background: #157347; color:#fff !important; transform: translateY(-2px); }
        @media(max-width:768px){ .container{margin-left:0;padding:15px;} }
    </style>
</head>

<body>

    @include('template.sidebar')

    <div class="container">

        <h2>📦 DATA LOGISTIK</h2>

        <a href="#" id="btnExportExcel" class="btn-export">
            <i class="fa fa-file-excel"></i>
            Export Excel
        </a>

       <div class="filter-box">
    <form id="filterForm" onsubmit="return false;">


        <div class="ms-dd" id="filterArea" data-default="Semua Area">
            <button type="button" class="ms-dd-btn">
                <span class="ms-label">Semua Area</span> <span>▾</span>
            </button>
            <div class="ms-dd-panel" style="display:none">
                <input type="text" class="ms-search" placeholder="Cari area...">
                <div class="ms-dd-actions">
                    <a href="#" class="ms-all">Pilih semua</a>
                    <a href="#" class="ms-clear">Hapus</a>
                </div>
                <div class="ms-dd-list">
                    @foreach($areas as $a)
                        <label class="ms-dd-item">
                            <input type="checkbox" class="ms-chk" value="{{ $a }}"> {{ $a }}
                        </label>
                    @endforeach
                    <div class="ms-empty">Tidak ditemukan</div>
                </div>
            </div>
        </div>

        <select id="filterTglBasis">
            <option value="periode_shipment_pasuruan">Periode Shipment</option>
            <option value="tanggal_terima_po_pasuruan">Tanggal Naik Logistik</option>
            <option value="rencana_kirim_pasuruan">Rencana Kirim</option>
        </select>

        <select id="filterPeriode" class="basis-periode">
            <option value="">Semua Periode</option>
            @foreach($periodeList as $pr)
                <option value="{{ $pr }}">{{ $pr }}</option>
            @endforeach
        </select>

        <label class="tgl-lbl">
            <span id="lblDari">Tgl Shipment Dari</span>
            <input type="date" id="filterDateFrom">
        </label>
        <label class="tgl-lbl">
            <span>Sampai</span>
            <input type="date" id="filterDateTo">
        </label>

        <select id="filterMonth" name="month">
            <option value="">Semua Bulan</option>
            @for($i=1;$i<=12;$i++)
                <option value="{{ $i }}">{{ $i }}</option>
            @endfor
        </select>

        <select id="filterYear" name="year">
            <option value="">Semua Tahun</option>
            @for($i = 2023; $i <= date('Y') + 1; $i++)
                <option value="{{ $i }}">{{ $i }}</option>
            @endfor
        </select>

        <a href="#" id="btnResetFilter">Reset</a>
    </form>
</div>

        <div class="card">
            <table id="tableLogistik" class="display nowrap" style="width:100%">
           <thead>
    <tr>
        <th>Tanggal Naik Logistik</th>
        <th>Rencana Kirim</th>
        <th class="col-small">Lead Time</th>
        <th>Planner</th>
        <th>No Shipment</th>
        <th>Update Posisi Mobil</th>
        <th>Dist Channel</th>
        <th>Tujuan</th>
      <th>Area</th>
<th>Kota</th>          {{-- BARU --}}
<th>Ketersediaan Unit</th>
        <th>Mobil</th>
        <th>Delivery Quantity</th>
        <th>Nilai Muatan</th>
        <th>Biaya Kirim</th>
        <th class="cr-col">CR</th>
        <th class="cr-col">CR Shipment</th>
        <th>Kubikasi</th>
        <th>Tonase</th>
        <th>Total Kubik</th>
        <th>Total Tonase</th>
        <th>Hasil Kubik</th>
        <th>Hasil Tonase</th>
        <th>Pengiriman Optimal</th>
        <th>Reason Pengiriman Optimal</th>
        <th>Kategori Ekspedisi</th>
        <th>Ekspedisi</th>
        <th>Tanggal Dapat Unit</th>
        <th>Lama Waktu Pencarian</th>
        <th>SLA Dapat Mobil</th>
        <th>Planning Loading Pasuruan</th>
        <th>Tanggal Tiba Pasuruan</th>
        <th>Tanggal Keluar Pasuruan</th>
        <th>Planning Loading Puntir</th>
        <th>Tanggal Tiba Puntir</th>
        <th>Tanggal Keluar Puntir</th>
        <th>PIC Monitoring</th>
        <th>Nama Kapal</th>
        <th>ETD</th>
        <th>ETA</th>
        <th>Alert</th>
        <th class="col-small">Urutan Bongkar</th>
        <th>Actual Delivery Quantity</th>
        <th>Selsih quantity</th>
        <th>Reason Selisih Quantity</th>
        <th>Act PGI Date</th>
        <th>ATD</th>
        <th>ATA</th>
        <th>Tanggal Estimasi</th>
        <th>Tanggal Tiba</th>
        <th>Lama Perjalanan</th>
        <th>SLA Tiba</th>
        <th>Tanggal Bongkar</th>
        <th>Status Bongkar</th>
        <th>Overstay</th>
        <th>SLA Bongkar</th>
        <th>Reason Tiba</th>
        <th>Reason Bongkar</th>
        <th>Status Akhir</th>
        <th>Status Alert</th>
        <th>Remarks</th>
        <th>Route</th>
        <th>Shipping Point</th>
        <th>Pulau</th>
        <th>Via Kirim</th>
        <th>Kirim Kontribusi</th>
        <th>Pengiriman Optimal Customer</th>
        <th>Reason Optimal Customer</th>
     <th>Biaya Kuli</th>
<th>Total Biaya Kuli</th>
<th>Periode Shipment</th>       <!-- BARU -->
<th>Nama Driver</th>            <!-- BARU -->
<th>No Pol</th>                 <!-- BARU -->
<th>Estimasi Admin</th>         <!-- BARU -->
<th>Ontime/Delay Admin</th>     <!-- BARU -->
    </tr>
</thead>
                <tbody>
                    <!-- SENGAJA KOSONG: diisi via AJAX oleh DataTables -->
                </tbody>
            </table>
        </div>

    </div>

  <script>
$(document).ready(function () {

    // ===== AREA MULTI-SELECT =====
    function getAreas() {
        return $('#filterArea .ms-chk:checked').map(function () { return this.value; }).get();
    }

    function updateLabel(dd) {
        var vals = getAreas(), label = dd.attr('data-default');
        if (vals.length === 1 || vals.length === 2) label = vals.join(', ');
        else if (vals.length > 2) label = vals.length + ' dipilih';
        dd.find('.ms-label').text(label);
        dd.toggleClass('has-value', vals.length > 0);
    }

    // ===== BASIS TANGGAL =====
    function toggleBasis() {
        var isPeriode = $('#filterTglBasis').val() === 'periode_shipment_pasuruan';
        $('.basis-periode').toggle(isPeriode);
        $('#lblDari').text(isPeriode
            ? 'Tgl Shipment Dari'
            : $('#filterTglBasis option:selected').text() + ' Dari');
    }

    var table;   // dideklarasikan di atas supaya aman dipakai fungsi lain

    var reloadTimer;
    function reloadDebounced() {
        clearTimeout(reloadTimer);
        reloadTimer = setTimeout(function () { table.draw(); }, 400);
    }

    (function initAreaDropdown() {
        var dd = $('#filterArea'), panel = dd.find('.ms-dd-panel'),
            search = dd.find('.ms-search'), empty = dd.find('.ms-empty');

        dd.find('.ms-dd-btn').on('click', function (e) {
            e.stopPropagation();
            var willOpen = panel.is(':hidden');
            panel.toggle(willOpen);
            if (willOpen) search.trigger('focus');
        });
        panel.on('click', function (e) { e.stopPropagation(); });
        $(document).on('click', function () { panel.hide(); });

        search.on('input', function () {
            var q = this.value.toLowerCase().trim(), shown = 0;
            dd.find('.ms-dd-item').each(function () {
                var ok = $(this).text().toLowerCase().indexOf(q) !== -1;
                $(this).toggle(ok);
                if (ok) shown++;
            });
            empty.toggle(shown === 0);
        });

        dd.find('.ms-chk').on('change', function () { updateLabel(dd); reloadDebounced(); });

        dd.find('.ms-all').on('click', function (e) {
            e.preventDefault();
            dd.find('.ms-dd-item:visible .ms-chk').prop('checked', true);
            updateLabel(dd); reloadDebounced();
        });
        dd.find('.ms-clear').on('click', function (e) {
            e.preventDefault();
            dd.find('.ms-chk').prop('checked', false);
            updateLabel(dd); reloadDebounced();
        });
    })();

    toggleBasis();

    // ===== DATATABLE =====
    table = $('#tableLogistik').DataTable({
        serverSide: true,
        processing: true,
        scrollX: true,
        pageLength: 10,
        autoWidth: false,
        scrollCollapse: true,
        order: [[0, 'desc']],

        ajax: {
            url: "{{ route('manager.pasuruan.ajax') }}",
            type: 'POST',
            data: function (d) {
                d._token    = "{{ csrf_token() }}";
                d.planner   = $('#filterPlanner').val();
                d.area      = getAreas();                 // terkirim sebagai area[]
                d.tgl_basis = $('#filterTglBasis').val();
                d.periode   = $('#filterPeriode').val();
                d.date_from = $('#filterDateFrom').val();
                d.date_to   = $('#filterDateTo').val();
                d.month     = $('#filterMonth').val();
                d.year      = $('#filterYear').val();
            }
        },

        // urutan HARUS sama persis dengan <thead> dan key dari dataLogistikPasuruanAjax()
        columns: [
            { data: 'tanggal_terima_po_fmt' },
            { data: 'rencana_kirim_fmt' },
            { data: 'transport_lead_time' },
            { data: 'planner' },
            { data: 'no_shipment' },
            { data: 'status_pengiriman_badge' },
            { data: 'dist_channel_badge' },
            { data: 'tujuan_html' },
           { data: 'area' },
{ data: 'kota' },                 // BARU
{ data: 'ketersediaan_unit_badge' },
            { data: 'mobil' },
            { data: 'total_do' },
            { data: 'nilai_muatan_fmt' },
            { data: 'biaya_kirim_fmt' },
            { data: 'cr_fmt', className: 'cr-cell' },
            { data: 'cr_shipment_fmt', className: 'cr-cell', orderable: false },
            { data: 'kubikasi_fmt' },
            { data: 'tonase_fmt' },
            { data: 'total_kubik_fmt' },
            { data: 'total_tonase_fmt' },
            { data: 'hasil_kubik_fmt' },
            { data: 'hasil_tonase_fmt' },
            { data: 'pengiriman_optimal_badge' },
            { data: 'reason_optimal' },
            { data: 'kategori_ekspedisi_badge' },
            { data: 'ekspedisi' },
            { data: 'tanggal_dpt_unit_fmt' },
            { data: 'lama_waktu_pencarian' },
            { data: 'sla_dapat_mobil_badge' },
            { data: 'planning_loading_fmt' },
            { data: 'tanggal_tiba_gudang_fmt' },
            { data: 'tanggal_keluar_gudang_fmt' },
            { data: 'planning_loading_puntir_fmt' },
            { data: 'tanggal_tiba_gudang_puntir_fmt' },
            { data: 'tanggal_keluar_gudang_puntir_fmt' },
            { data: 'pic_monitoring' },
            { data: 'nama_kapal' },
            { data: 'etd' },
            { data: 'eta' },
            { data: 'alert_badge' },
            { data: 'act_urutan_bongkar' },
            { data: 'actual_delivery_quantity' },
            { data: 'selisih_qty_badge' },
            { data: 'reason_selisih_quantity' },
            { data: 'act_pgi_date_fmt' },
            { data: 'atd_fmt' },
            { data: 'ata_fmt' },
            { data: 'estimasi_tiba_fmt' },
            { data: 'tanggal_tiba_fmt' },
            { data: 'lama_perjalanan' },
            { data: 'sla_tiba_badge' },
            { data: 'tanggal_bongkar_fmt' },
            { data: 'status_bongkar_badge' },
            { data: 'overstay_badge' },
            { data: 'sla_bongkar_badge' },
            { data: 'reason_tiba' },
            { data: 'reason_bongkar' },
            { data: 'status_akhir_badge' },
            { data: 'status_alert_badge' },
            { data: 'remarks' },
            { data: 'route' },
            { data: 'shipping_point' },
            { data: 'pulau' },
            { data: 'via_kirim' },
            { data: 'kirim_kontribusi_fmt' },
            { data: 'pengiriman_optimal_customer_badge' },
            { data: 'reason_optimal_customer' },
{ data: 'biaya_kuli' },
{ data: 'total_biaya_kuli' },
{ data: 'periode_shipment' },            // BARU
{ data: 'nama_driver' },                 // BARU
{ data: 'no_pol' },                      // BARU
{ data: 'estimasi_admin_fmt' },          // BARU
{ data: 'status_estimasi_admin_badge' }  // BARU
        ]
    });

    // ===== DETAIL DO (klik tujuan) =====
    function esc(s) {
        return String(s ?? '-').replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
    }

    function buildDetail(rows) {
        if (!rows.length) return '<div style="padding:10px">Tidak ada rincian.</div>';

        var total = 0;
        var h = '<table style="margin:8px 0 8px 40px;width:auto;background:#fff">'
              + '<thead><tr>'
              + '<th>Sales Document</th><th>Customer Reference</th><th>Contract End Date</th>'
              + '<th>No Delivery</th><th>Qty</th><th>Nilai Muatan</th><th>Kirim Kontribusi</th>'
              + '<th>Total Kubik</th><th>Total Tonase</th>'
              + '</tr></thead><tbody>';

        rows.forEach(function (r) {
            total += Number(r.kirim_kontribusi_raw) || 0;
            h += '<tr>'
               + '<td>' + esc(r.sales_document) + '</td>'
               + '<td>' + esc(r.customer_reference) + '</td>'
               + '<td>' + esc(r.contract_end_date) + '</td>'
              + '<td>' + esc(r.no_do) + '</td>'
               + '<td>' + esc(r.qty) + '</td>'
               + '<td>' + esc(r.nilai_muatan) + '</td>'
               + '<td>' + esc(r.kirim_kontribusi) + '</td>'
               + '<td>' + esc(r.total_kubik) + '</td>'
               + '<td>' + esc(r.total_tonase) + '</td>'
               + '</tr>';
        });

        h += '<tr style="font-weight:700;background:#f1f5f9">'
           + '<td colspan="6" style="text-align:right">Total Kirim Kontribusi</td>'
           + '<td>Rp ' + Math.round(total).toLocaleString('id-ID') + '</td>'
           + '<td colspan="2"></td></tr>';

        return h + '</tbody></table>';
    }

    $('#tableLogistik tbody').on('click', '.btn-tujuan', function (e) {
        e.preventDefault();
        var $a = $(this), tr = $a.closest('tr'), row = table.row(tr);

        if (row.child.isShown()) {
            row.child.hide();
            $a.html($a.html().replace('▼', '▶'));
            return;
        }

        row.child('<div style="padding:10px">Memuat rincian...</div>').show();
        $a.html($a.html().replace('▶', '▼'));

        $.get("{{ route('manager.pasuruan.detail') }}", {
            no_shipment: $a.data('shipment'),
            tujuan: $a.data('tujuan')
        }).done(function (res) {
            row.child(buildDetail(res.data)).show();
        }).fail(function () {
            row.child('<div style="padding:10px;color:#dc2626">Gagal memuat rincian.</div>').show();
        });
    });

    // ===== EVENT FILTER =====
    $('#filterTglBasis').on('change', function () {
        $('#filterDateFrom, #filterDateTo').val('');
        if ($(this).val() !== 'periode_shipment_pasuruan') $('#filterPeriode').val('');
        toggleBasis();
        table.draw();
    });

    $('#filterPlanner, #filterPeriode, #filterDateFrom, #filterDateTo, #filterMonth, #filterYear')
        .on('change', function () { table.draw(); });

    $('#btnResetFilter').on('click', function (e) {
        e.preventDefault();
        $('#filterForm')[0].reset();
        $('#filterArea .ms-chk').prop('checked', false);
        $('#filterArea .ms-search').val('').trigger('input');
        updateLabel($('#filterArea'));
        toggleBasis();
        table.draw();
    });

    $(window).on('resize', function () { table.columns.adjust(); });

    // ===== EXPORT SESUAI FILTER AKTIF =====
    $('#btnExportExcel').on('click', function (e) {
        e.preventDefault();
        var p = [];
        getAreas().forEach(function (a) { p.push(['area[]', a]); });
        function add(k, v) { if (v) p.push([k, v]); }
        add('planner',   $('#filterPlanner').val());
        add('tgl_basis', $('#filterTglBasis').val());
        add('periode[]', $('#filterPeriode').val());
        add('date_from', $('#filterDateFrom').val());
        add('date_to',   $('#filterDateTo').val());
        add('month',     $('#filterMonth').val());
        add('year',      $('#filterYear').val());

        var qs = new URLSearchParams(p).toString();
        window.location.href = "{{ route('pasuruan.export') }}" + (qs ? '?' + qs : '');
    });

});   // <- satu-satunya penutup $(document).ready
</script>

</body>

</html>