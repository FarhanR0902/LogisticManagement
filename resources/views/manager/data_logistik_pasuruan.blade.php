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
        /* ================= CSS HALAMAN (tidak diubah) ================= */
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
        #tableLogistik thead th,
        .dataTables_scrollHead table.dataTable thead th,
        .dataTables_scrollHead table.dataTable thead td {
            text-align: center !important;
            vertical-align: middle !important;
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
        .btn-tujuan, .btn-ship { color:#2563eb; font-weight:600; text-decoration:none; }
        .btn-tujuan:hover, .btn-ship:hover { text-decoration:underline; }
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
                        <th>Kota</th>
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
                        <th>Periode Shipment</th>
                        <th>Nama Driver</th>
                        <th>No Pol</th>
                        <th>Estimasi Admin</th>
                        <th>Ontime/Delay Admin</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- SENGAJA KOSONG: diisi via AJAX oleh DataTables -->
                </tbody>
            </table>
        </div>

    </div>

    <script>
        $(document).ready(function() {

            // ===== AREA MULTI-SELECT =====
            function getAreas() {
                return $('#filterArea .ms-chk:checked').map(function() { return this.value; }).get();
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
                $('#lblDari').text(isPeriode ?
                    'Tgl Shipment Dari' :
                    $('#filterTglBasis option:selected').text() + ' Dari');
            }

            var table;

            var reloadTimer;
            function reloadDebounced() {
                clearTimeout(reloadTimer);
                reloadTimer = setTimeout(function() { table.draw(); }, 400);
            }

            (function initAreaDropdown() {
                var dd = $('#filterArea'), panel = dd.find('.ms-dd-panel'),
                    search = dd.find('.ms-search'), empty = dd.find('.ms-empty');

                dd.find('.ms-dd-btn').on('click', function(e) {
                    e.stopPropagation();
                    var willOpen = panel.is(':hidden');
                    panel.toggle(willOpen);
                    if (willOpen) search.trigger('focus');
                });
                panel.on('click', function(e) { e.stopPropagation(); });
                $(document).on('click', function() { panel.hide(); });

                search.on('input', function() {
                    var q = this.value.toLowerCase().trim(), shown = 0;
                    dd.find('.ms-dd-item').each(function() {
                        var ok = $(this).text().toLowerCase().indexOf(q) !== -1;
                        $(this).toggle(ok);
                        if (ok) shown++;
                    });
                    empty.toggle(shown === 0);
                });

                dd.find('.ms-chk').on('change', function() { updateLabel(dd); reloadDebounced(); });

                dd.find('.ms-all').on('click', function(e) {
                    e.preventDefault();
                    dd.find('.ms-dd-item:visible .ms-chk').prop('checked', true);
                    updateLabel(dd); reloadDebounced();
                });
                dd.find('.ms-clear').on('click', function(e) {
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
                    data: function(d) {
                        d._token = "{{ csrf_token() }}";
                        d.planner = $('#filterPlanner').val();
                        d.area = getAreas();
                        d.tgl_basis = $('#filterTglBasis').val();
                        d.periode = $('#filterPeriode').val();
                        d.date_from = $('#filterDateFrom').val();
                        d.date_to = $('#filterDateTo').val();
                        d.month = $('#filterMonth').val();
                        d.year = $('#filterYear').val();
                    }
                },

                // urutan HARUS sama persis dengan <thead> dan key dari dataLogistikPasuruanAjax()
                columns: [
                    { data: 'tanggal_terima_po_fmt' },
                    { data: 'rencana_kirim_fmt' },
                    { data: 'transport_lead_time' },
                    { data: 'planner' },
                    // No Shipment bisa diklik -> popup semua tujuan
                    {
                        data: 'no_shipment',
                        render: function(v, type) {
                            return type === 'display' && v ?
                                '<a href="#" class="btn-ship" data-shipment="' + String(v).replace(/"/g, '&quot;') + '">' + v + '</a>' : v;
                        }
                    },
                    { data: 'status_pengiriman_badge' },
                    { data: 'dist_channel_badge' },
                    { data: 'tujuan_html' },
                    { data: 'area' },
                    { data: 'kota' },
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
                    { data: 'periode_shipment' },
                    { data: 'nama_driver' },
                    { data: 'no_pol' },
                    { data: 'estimasi_admin_fmt' },
                    { data: 'status_estimasi_admin_badge' }
                ]
            });

            // ===== EVENT FILTER =====
            $('#filterTglBasis').on('change', function() {
                $('#filterDateFrom, #filterDateTo').val('');
                if ($(this).val() !== 'periode_shipment_pasuruan') $('#filterPeriode').val('');
                toggleBasis();
                table.draw();
            });

            $('#filterPlanner, #filterPeriode, #filterDateFrom, #filterDateTo, #filterMonth, #filterYear')
                .on('change', function() { table.draw(); });

            $('#btnResetFilter').on('click', function(e) {
                e.preventDefault();
                $('#filterForm')[0].reset();
                $('#filterArea .ms-chk').prop('checked', false);
                $('#filterArea .ms-search').val('').trigger('input');
                updateLabel($('#filterArea'));
                toggleBasis();
                table.draw();
            });

            $(window).on('resize', function() { table.columns.adjust(); });

            // ===== EXPORT SESUAI FILTER AKTIF =====
            $('#btnExportExcel').on('click', function(e) {
                e.preventDefault();
                var p = [];
                getAreas().forEach(function(a) { p.push(['area[]', a]); });
                function add(k, v) { if (v) p.push([k, v]); }
                add('planner', $('#filterPlanner').val());
                add('tgl_basis', $('#filterTglBasis').val());
                add('periode[]', $('#filterPeriode').val());
                add('date_from', $('#filterDateFrom').val());
                add('date_to', $('#filterDateTo').val());
                add('month', $('#filterMonth').val());
                add('year', $('#filterYear').val());

                var qs = new URLSearchParams(p).toString();
                window.location.href = "{{ route('pasuruan.export') }}" + (qs ? '?' + qs : '');
            });

        });
    </script>

    {{-- ======================================================================
         POPUP DETAIL SHIPMENT (versi Pasuruan)
         - klik No Shipment / Tujuan -> kartu langsung muncul dari data baris tabel
         - tujuan lain di shipment yang sama dimuat lewat exact_shipment
         ====================================================================== --}}

    <style>
        .drawer-mask,.all-mask{position:fixed;inset:0;background:rgba(15,31,46,.5);opacity:0;pointer-events:none;transition:opacity .25s;z-index:10000}
        .all-mask{z-index:10020;background:rgba(15,31,46,.6)}
        .drawer-mask.open,.all-mask.open{opacity:1;pointer-events:auto}
        .drawer,.all-modal{--ink:#0f1f2e;--mute:#64748b;--line:#e2e8f0;--bad:#dc2626;--bad-bg:#fef2f2;--warn:#d97706;--warn-bg:#fffbeb;--ok:#16a34a;--ok-bg:#f0fdf4;--none-bg:#f1f5f9;position:fixed;top:50%;left:50%;background:#fff;color:var(--ink);font-size:14px;line-height:1.4;border-radius:14px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.3);display:flex;flex-direction:column;opacity:0;visibility:hidden;transform:translate(-50%,-48%) scale(.97);transition:opacity .2s,transform .2s,visibility .2s}
        .drawer{width:min(760px,94vw);max-height:90vh;z-index:10001}
        .all-modal{width:min(1180px,96vw);max-height:92vh;z-index:10021}
        .drawer.open,.all-modal.open{opacity:1;visibility:visible;transform:translate(-50%,-50%)}
        .drawer *,.all-modal *{box-sizing:border-box}

        .dr-head{padding:18px 22px;background:#12303f;color:#fff;display:flex;justify-content:space-between;gap:12px}
        .dr-head h3{margin:0;font-size:18px;display:flex;align-items:center;gap:10px;flex-wrap:wrap}
        .dr-head p{margin:4px 0 0;color:#9fc1d1;font-size:13px}
        .dr-close{border:0;background:rgba(255,255,255,.12);color:#fff;width:34px;height:34px;border-radius:50%;font-size:18px;cursor:pointer;flex:none}
        .dr-close:hover{background:rgba(255,255,255,.22)}
        .dr-body{flex:1;min-height:0;overflow-y:auto;padding:18px 22px 30px}

        .cp{border:1px solid var(--line);background:#fff;color:var(--mute);border-radius:6px;padding:1px 8px;margin-left:6px;font:inherit;font-size:12px;font-weight:600;cursor:pointer;vertical-align:middle}
        .cp:hover{color:var(--ink);border-color:#94a3b8}
        .cp.done{color:var(--ok);border-color:var(--ok)}
        .dr-head .cp{background:rgba(255,255,255,.12);border-color:transparent;color:#cfe3ec;margin-left:0}
        .dr-head .cp:hover{background:rgba(255,255,255,.22);color:#fff}

        .verdict{display:flex;gap:12px;padding:14px 16px;border-radius:10px;border-left:4px solid;margin-bottom:16px}
        .verdict .v-ico{flex:none;width:26px;height:26px;border-radius:50%;color:#fff;display:grid;place-items:center;font-weight:800;font-size:14px}
        .verdict .v-title{font-weight:800;font-size:15px}
        .verdict .v-cap{margin-top:2px;font-size:12.5px;color:#475569}
        .verdict ul{margin:6px 0 0;padding-left:18px}
        .verdict li{margin:2px 0}
        .verdict li.bad::marker{color:var(--bad)}
        .verdict li.warn::marker{color:var(--warn)}
        .verdict li.ok::marker{color:var(--ok)}
        .verdict li.note::marker,.verdict li.info::marker{color:#94a3b8}
        .verdict li.note,.verdict li.info{color:#475569}
        .verdict .v-text{margin:4px 0 0;color:#334155}
        .verdict.bad{background:var(--bad-bg);border-color:var(--bad)}
        .verdict.bad .v-ico{background:var(--bad)}
        .verdict.warn{background:var(--warn-bg);border-color:var(--warn)}
        .verdict.warn .v-ico{background:var(--warn)}
        .verdict.good{background:var(--ok-bg);border-color:var(--ok)}
        .verdict.good .v-ico{background:var(--ok)}
        .verdict.none,.verdict.load{background:var(--none-bg);border-color:#94a3b8}
        .verdict.none .v-ico,.verdict.load .v-ico{background:#94a3b8}

        .ship-strip{border:1px solid var(--line);background:#f8fafc;border-radius:10px;padding:12px 14px;margin-bottom:16px}
        .ship-top{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:10px}
        .btn-all{border:0;background:#12303f;color:#fff;border-radius:8px;padding:6px 12px;font:inherit;font-size:13px;font-weight:600;cursor:pointer;white-space:nowrap}
        .btn-all:hover{background:#1b4558}
        .ship-chips{display:flex;gap:8px;flex-wrap:wrap}
        .ship-chip{border:1px solid #cbd5e1;background:#fff;border-radius:8px;padding:6px 10px;text-align:left;font:inherit;color:var(--ink);cursor:pointer;max-width:100%}
        .ship-chip b{display:block;font-size:13px;font-weight:700}
        .ship-chip small{display:block;color:var(--mute);font-size:12px}
        .ship-chip.on{border-color:#12303f;background:#e8f1f5;cursor:default}
        .ship-chip:not(.on):hover{border-color:#12303f}

        .dr-badges{display:flex;gap:18px;flex-wrap:wrap;margin-bottom:4px}
        .dr-badges>div>span{display:block;font-size:12px;color:var(--mute);margin-bottom:3px}
        .drawer .badge,.drawer .badge-status,.drawer .status-badge,.all-modal .badge,.all-modal .badge-status,.all-modal .status-badge{padding:6px 12px;font-size:12.5px;min-width:0;box-shadow:none}
        .drawer span[class*="badge"],.all-modal span[class*="badge"]{color:#fff !important;padding:4px 10px}
        .drawer span.badge-warning,.drawer span.badge-yellow,.drawer span.yellow,.all-modal span.badge-warning,.all-modal span.badge-yellow,.all-modal span.yellow{background:#d97706 !important}
        .reason{margin-top:8px;padding:8px 10px;border-radius:8px;background:var(--warn-bg);color:#92400e}
        .reason.empty{background:var(--none-bg);color:var(--mute);font-style:italic}

        .sec{padding:16px 0;border-bottom:1px solid var(--line)}
        .sec:last-child{border-bottom:0;padding-bottom:0}
        .sec.first{padding-top:0}
        .sec-row{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:12px}
        .dr-sec{font-size:14px;font-weight:700;margin:0;color:#334155}
        .dr-sec small{font-weight:400;color:var(--mute);margin-left:6px}
        .qty{font-size:15px;color:#334155;white-space:nowrap}
        .qty b{font-size:28px;font-weight:800;color:var(--ink);line-height:1;margin-right:4px;font-variant-numeric:tabular-nums}
        .info-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px 16px}
        .info-grid>div>span{display:block;font-size:12px;color:var(--mute)}
        .info-grid b{font-weight:500}
        .info-grid b.hl{font-weight:800;font-size:15px}
        .kpis{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}
        .kpi{border:1px solid var(--line);border-radius:10px;padding:10px 12px}
        .kpi span{display:block;font-size:12px;color:var(--mute)}
        .kpi b{display:block;font-size:18px;font-weight:800;margin-top:2px;font-variant-numeric:tabular-nums}
        .kpi small{display:block;margin-top:2px;font-size:12px;color:var(--mute)}
        .kpi.bad{background:var(--bad-bg);border-color:#fecaca}
        .kpi.bad b{color:var(--bad)}

        .lb+.lb{margin-top:14px}
        .lb-top{display:flex;justify-content:space-between;align-items:baseline;margin-bottom:5px}
        .lb-top b{font-weight:700}
        .lb-top b small{font-weight:400;color:var(--mute);margin-left:6px}
        .lb-top span{font-weight:800}
        .lb-top span.bad{color:var(--bad)}
        .lb-top span.warn{color:var(--warn)}
        .lb-top span.ok{color:var(--ok)}
        .lb-top span.na{color:var(--mute);font-size:12px;font-weight:600}
        .lb-sub{margin-top:4px;font-size:12px;color:var(--mute)}
        .bar{height:10px;background:#e2e8f0;border-radius:99px;overflow:hidden}
        .bar i{display:block;height:100%;min-width:3px;border-radius:99px;transition:width .6s cubic-bezier(.2,.8,.2,1)}
        .bar i.bad{background:var(--bad)}
        .bar i.warn{background:var(--warn)}
        .bar i.ok{background:var(--ok)}
        .bar i.ink{background:#12303f}
        .stat-note{font-size:12px;color:var(--mute);font-style:italic}

        .do-head{margin-bottom:10px;color:#475569}
        .do-head b{color:var(--ink);font-weight:800}
        .do{border:1px solid var(--line);border-radius:10px;padding:12px 14px;margin-bottom:10px}
        .do-top{display:flex;justify-content:space-between;align-items:baseline;gap:10px}
        .do-no{font-weight:800;font-size:15px}
        .do-qty{font-size:13px;color:#475569;white-space:nowrap}
        .do-qty b{font-size:22px;font-weight:800;color:var(--ink);margin-right:3px}
        .do-bars,.do-figs,.do .info-grid{margin-top:10px;padding-top:10px;border-top:1px dashed var(--line)}
        .do-figs{display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:10px}
        .do-figs span{display:block;font-size:12px;color:var(--mute)}
        .do-figs b{font-weight:800;font-size:14px;font-variant-numeric:tabular-nums}
        .do .info-grid{font-size:13px}
        .skeleton{color:var(--mute)}

        .all-top{display:flex;gap:24px;flex-wrap:wrap;align-items:flex-start;margin-bottom:14px}
        .all-prog,.all-bars{flex:1;min-width:260px}
        .prog-bar{display:flex;height:10px;border-radius:99px;overflow:hidden;background:#e2e8f0;gap:2px}
        .prog-bar i{display:block;height:100%}
        .prog-bar i.ok{background:var(--ok)}
        .prog-bar i.bad{background:var(--bad)}
        .prog-bar i.warn{background:var(--warn)}
        .prog-bar i.run{background:#3b82f6}
        .prog-bar i.wait{background:#94a3b8}
        .prog-txt{margin:6px 0 0;font-weight:700}
        .prog-legend{display:flex;gap:14px;flex-wrap:wrap;font-size:12px;color:var(--mute);margin-top:4px}
        .prog-legend b{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:4px}

        .tj-rows{overflow-x:auto;border:1px solid var(--line);border-radius:10px;margin-bottom:16px;background:#fff}
        .tjr{display:grid;grid-template-columns:220px 290px 260px 300px 190px 300px 150px;min-width:max-content;border-bottom:1px solid var(--line);border-left:5px solid #94a3b8}
        .tjr:last-child{border-bottom:0}
        .tjr.ok{border-left-color:var(--ok)}
        .tjr.bad{border-left-color:var(--bad)}
        .tjr.warn{border-left-color:var(--warn)}
        .tjr.run{border-left-color:#3b82f6}
        .tjr.wait{border-left-color:#94a3b8}
        .tjr>div{padding:12px 14px;border-right:1px dashed var(--line);min-width:0;background:#fff}
        .tjr>div:first-child{position:sticky;left:0;z-index:1}
        .tjr>div:last-child{border-right:0;display:flex;align-items:center}
        .tjr.on>div{background:#f3f8fa}
        .tjr.head{border-left-color:#12303f}
        .tjr.head>div{background:#12303f;color:#fff;padding:8px 14px;font-size:11.5px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;border-right-color:rgba(255,255,255,.15)}
        .tjr .tj-say{margin:6px 0 0}
        .tjr .tj-btn{margin-top:0}
        .tjr .tl{margin-top:0}
        .tjr .lb+.lb{margin-top:10px}
        .tjr .tj-facts+.tj-why{margin-top:8px}
        .tj span[class*="badge"],.tjr span[class*="badge"],.tj .badge,.tjr .badge,.tj .status-badge,.tjr .status-badge{display:inline-block;white-space:nowrap;border-radius:999px;line-height:1.3;font-size:12.5px;padding:5px 12px;min-width:0}
        .tjr .tj-facts.one{grid-template-columns:1fr;gap:10px}
        .tjr .lb-top{font-size:12.5px;gap:10px}
        .tjr .lb-top span,.tjr .lb-top b{white-space:nowrap}
        .tjr .lb-top b small{margin-left:4px}
        .tjr>div:first-child .tj-name{margin-bottom:2px}
        .tjr>div:first-child span[class*="badge"]{margin-top:2px}

        .view-toggle{display:flex;align-items:center;gap:8px;margin-bottom:12px;font-size:13px;color:var(--mute)}
        .view-toggle button{border:1px solid #cbd5e1;background:#fff;color:var(--ink);border-radius:8px;padding:5px 12px;font:inherit;font-size:13px;font-weight:600;cursor:pointer}
        .view-toggle button.on{background:#12303f;border-color:#12303f;color:#fff}
        .tj-grid.side{display:flex;gap:12px;overflow-x:auto;padding-bottom:10px;align-items:flex-start;scroll-snap-type:x proximity}
        .tj-grid.side .tj{flex:0 0 320px;scroll-snap-align:start}
        .tj{border:1px solid var(--line);border-left:5px solid #94a3b8;border-radius:10px;padding:12px 14px;background:#fff}
        .tj.ok{border-left-color:var(--ok)}
        .tj.bad{border-left-color:var(--bad)}
        .tj.warn{border-left-color:var(--warn)}
        .tj.run{border-left-color:#3b82f6}
        .tj.wait{border-left-color:#94a3b8}
        .tj.wait .tj-say{color:#475569}
        .tj.on{box-shadow:0 0 0 2px #12303f33}
        .tj-name{font-weight:800;font-size:14px}
        .tj-place{font-size:12px;color:var(--mute);margin-bottom:8px}
        .tj-say{margin:8px 0;font-size:13.5px;font-weight:600}
        .tj.ok .tj-say{color:var(--ok)}
        .tj.bad .tj-say{color:var(--bad)}
        .tj.warn .tj-say{color:var(--warn)}
        .tj.run .tj-say{color:#2563eb}
        .tj-why{font-size:12.5px;background:var(--warn-bg);color:#92400e;border-radius:8px;padding:6px 9px;margin-top:6px}
        .tj-sub{font-size:11.5px;font-weight:800;color:#334155;margin:12px 0 6px;padding-top:10px;border-top:1px dashed var(--line);text-transform:uppercase;letter-spacing:.3px}
        .tj .lb+.lb{margin-top:8px}
        .tj .lb-top{font-size:12.5px}

        .tl{display:flex;margin:10px 0 4px}
        .tl .st{flex:1;text-align:center;position:relative;font-size:11.5px;color:var(--mute)}
        .tl .st::before{content:"";position:absolute;top:7px;left:-50%;width:100%;height:3px;background:#e2e8f0}
        .tl .st:first-child::before{display:none}
        .tl .st i{position:relative;z-index:1;display:block;width:16px;height:16px;border-radius:50%;margin:0 auto 4px;background:#e2e8f0;border:2px solid #fff;box-shadow:0 0 0 1px #cbd5e1}
        .tl .st.done i,.tl .st.done::before{background:var(--ok)}
        .tl .st.late i,.tl .st.late::before{background:var(--bad)}
        .tl .st.now i{background:#3b82f6;box-shadow:0 0 0 4px #3b82f633}
        .tl .st b{display:block;color:var(--ink);font-size:12px}

        .tj-facts{display:grid;grid-template-columns:1fr 1fr;gap:8px 12px;font-size:12.5px}
        .tj-facts span{display:block;font-size:11.5px;color:var(--mute)}
        .tj-facts b{font-weight:700}
        .tj-btn{margin-top:12px;width:100%;border:1px solid var(--line);background:#f8fafc;border-radius:8px;padding:7px;font:inherit;font-size:12.5px;font-weight:600;cursor:pointer}
        .tj-btn:hover{background:#e8f1f5}

        .toast{position:absolute;left:50%;bottom:18px;transform:translate(-50%,12px);background:#12303f;color:#fff;padding:8px 14px;border-radius:99px;font-size:13px;opacity:0;pointer-events:none;transition:opacity .2s,transform .2s;max-width:90%;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;z-index:5}
        .toast.show{opacity:1;transform:translate(-50%,0)}

        @media (max-width:560px){.info-grid,.kpis{grid-template-columns:1fr 1fr}.kpis .kpi:last-child{grid-column:1/-1}}
        @media (prefers-reduced-motion:reduce){.drawer,.all-modal,.drawer-mask,.all-mask,.bar i,.toast{transition:none}}
    </style>

    {{-- Drawer: detail satu tujuan + rincian DO --}}
    <div class="drawer-mask" id="drawerMask"></div>
    <aside class="drawer" id="drawer" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="drTitle">
        <div class="dr-head">
            <div>
                <h3>
                    <span id="drTitle">Shipment</span>
                    <button type="button" class="cp" id="drCopy" data-copy="" title="Salin nomor shipment">Salin</button>
                </h3>
                <p id="drSub"></p>
            </div>
            <button type="button" class="dr-close" id="drClose" aria-label="Tutup">✕</button>
        </div>
        <div class="dr-body" id="drBody"></div>
        <div class="toast" id="drToast" role="status"></div>
    </aside>

    {{-- Layar shipment: kartu semua tujuan --}}
    <div class="all-mask" id="allMask"></div>
    <aside class="all-modal" id="allModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="allTitle">
        <div class="dr-head">
            <div>
                <h3>
                    <span id="allTitle">Shipment</span>
                    <button type="button" class="cp" id="allCopy" data-copy="" title="Salin nomor shipment">Salin</button>
                </h3>
                <p id="allSub"></p>
            </div>
            <button type="button" class="dr-close" id="allClose" aria-label="Tutup">✕</button>
        </div>
        <div class="dr-body" id="allBody"></div>
        <div class="toast" id="allToast" role="status"></div>
    </aside>

    <script>
        $(function() {
            // ===== PENGATURAN =====
            const CFG = {
                CR_LIMIT: 10, // CR (%) di atas ini ditandai merah
                FILL_LOW: 30, // muatan terisi di bawah ini (%) = sangat longgar
                FILL_OK: 70 // muatan terisi di bawah ini (%) = longgar, di atasnya = pas
            };

            // ===== helper =====
            const esc = s => String(s == null ? '-' : s).replace(/[&<>"']/g, c => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            } [c]));
            const has = v => !!v && v !== '-';
            const val = v => has(v) || v === 0 ? v : '-';
            const plain = h => $('<div>').html(h == null ? '' : h).text().trim();
            const badge = b => b && !['', '-'].includes(plain(b)) ? b : '';
            // Pasuruan: badge optimal tertulis "Belum Optimal" / "Tidak Optimal"
            const isNotOpt = b => /tidak|belum/.test(plain(b).toLowerCase());
            // "2.091,8367%" -> 2091.8367 | "Rp 1.764.000" -> 1764000 | "33,92" -> 33.92
            const num = v => {
                const t = plain(v).replace(/[^0-9,.\-]/g, '');
                return t ? parseFloat(t.replace(/\./g, '').replace(',', '.')) : NaN;
            };
            const fmt = (n, dec = 2) => n.toLocaleString('id-ID', { maximumFractionDigits: dec });
            const fine = Number.isFinite;
            const grade = p => p > 100 ? 'over' : p < CFG.FILL_LOW ? 'bad' : p < CFG.FILL_OK ? 'warn' : 'ok';
            const level = p => grade(p) === 'over' ? 'bad' : grade(p);
            const GRADE_TXT = { over: 'Melebihi kapasitas', bad: 'Sangat longgar', warn: 'Longgar', ok: 'Pas' };
            const cp = t => has(t) ? '<button type="button" class="cp" data-copy="' + esc(t) + '" title="Salin">Salin</button>' : '';
            // nama tujuan diambil dari atribut data-tujuan di link kolom Tujuan
            const tujuanOf = r => {
                const a = $('<div>').html(r.tujuan_html || '').find('.btn-tujuan').attr('data-tujuan');
                return a != null ? String(a) : plain(r.tujuan_html);
            };

            let request = null,
                toastTimer,
                shipToken = 0,
                allToken = 0,
                currentShip = null,
                allRows = [];
            const shipCache = {};
            // 'row' = baris melebar, 'side' = kartu ke samping. Diingat di browser.
            let viewMode = 'row',
                lastFocus = '';
            try {
                viewMode = localStorage.getItem('tjView') === 'side' ? 'side' : 'row';
            } catch (e) {}
            $(document).on('click', '.view-toggle button', function() {
                viewMode = $(this).data('view') === 'side' ? 'side' : 'row';
                try { localStorage.setItem('tjView', viewMode); } catch (e) {}
                if (allRows.length > 1) renderAll(allRows, lastFocus);
            });
            // data tabel berubah (filter, import ulang) -> buang cache shipment
            $('#tableLogistik').on('xhr.dt', () => {
                Object.keys(shipCache).forEach(k => delete shipCache[k]);
            });

            // ===== toast + salin =====
            function toast(msg) {
                const $t = $('#drToast, #allToast').text(msg).addClass('show');
                clearTimeout(toastTimer);
                toastTimer = setTimeout(() => $t.removeClass('show'), 1600);
            }

            function copyText(t) {
                if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(t);
                return new Promise((ok, no) => {
                    const $ta = $('<textarea>').val(t).css({ position: 'fixed', opacity: 0 }).appendTo('body');
                    $ta[0].select();
                    try { document.execCommand('copy') ? ok() : no(); } catch (e) { no(); }
                    $ta.remove();
                });
            }
            $(document).on('click', '.drawer .cp, .all-modal .cp', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const $b = $(this),
                    t = String($b.attr('data-copy') || '');
                if (!t) return;
                copyText(t).then(() => {
                    $b.addClass('done').text('✓');
                    toast('Disalin: ' + t);
                    setTimeout(() => $b.removeClass('done').text('Salin'), 1200);
                }).catch(() => toast('Gagal menyalin'));
            });

            // ===== ambil SEMUA tujuan dalam satu no_shipment =====
            function fetchShipment(shipment) {
                if (shipCache[shipment]) return $.Deferred().resolve(shipCache[shipment]).promise();
                const dt = $('#tableLogistik').DataTable();
                const p = $.extend(true, {}, dt.ajax.params());
                p.start = 0;
                p.length = 200;
                p.search = { value: '', regex: false };
                p.exact_shipment = String(shipment);
                p.area = [];
                ['dist_channel', 'periode', 'date_from', 'date_to', 'month', 'year'].forEach(k => p[k] = '');
                return $.ajax({
                    url: dt.ajax.url(),
                    type: 'POST',
                    data: p,
                    headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') }
                }).then(res => {
                    const rows = (res.data || []).filter(r => String(r.no_shipment) === String(shipment));
                    shipCache[shipment] = rows;
                    return rows;
                });
            }

            // ===== isi muatan: kubik = volume (m3), tonase = berat (ton) =====
            function loadRows(d) {
                const mk = (label, hint, unit, usedTxt, capRaw, hasilTxt) => {
                    // di Pasuruan kubikasi/tonase diberi akhiran %, buang untuk tampilan
                    const capTxt = has(capRaw) ? plain(capRaw).replace(/\s*%$/, '') : capRaw;
                    const used = num(usedTxt),
                        cap = num(capTxt);
                    const pct = fine(used) && fine(cap) && cap > 0 ? used / cap * 100 : num(hasilTxt);
                    return { label, hint, unit, usedTxt, capTxt, used, cap, pct };
                };
                return [
                    mk('Kubik', 'volume', 'm³', d.total_kubik_fmt, d.kubikasi_fmt, d.hasil_kubik_fmt),
                    mk('Tonase', 'berat', 'ton', d.total_tonase_fmt, d.tonase_fmt, d.hasil_tonase_fmt)
                ];
            }

            // muatan SELURUH shipment = jumlah semua tujuan / kapasitas mobil
            function shipLoad(rows) {
                const sum = k => {
                    const v = rows.map(r => num(r[k])).filter(fine);
                    return v.length ? v.reduce((a, b) => a + b, 0) : NaN;
                };
                const cap = k => {
                    const v = rows.map(r => num(r[k])).filter(x => fine(x) && x > 0);
                    return v.length ? Math.max(...v) : NaN;
                };
                const t = n => fine(n) ? fmt(n, 4) : '-';
                return loadRows({
                    total_kubik_fmt: t(sum('total_kubik_fmt')),
                    kubikasi_fmt: t(cap('kubikasi_fmt')),
                    total_tonase_fmt: t(sum('total_tonase_fmt')),
                    tonase_fmt: t(cap('tonase_fmt'))
                });
            }

            // ===== analisa muatan, biaya, optimal (dipakai drawer) =====
            function analyze(d, ship) {
                const loading = ship === undefined,
                    failed = ship === false;
                const n = Array.isArray(ship) ? ship.length : 1;
                const rows = loading ? [] : Array.isArray(ship) ? shipLoad(ship) : loadRows(d);
                const cr = num(d.cr_fmt),
                    nilai = num(d.nilai_muatan_fmt),
                    biaya = num(d.biaya_kirim_fmt);
                const notOptShip = isNotOpt(d.pengiriman_optimal_badge);
                const notOptCust = isNotOpt(d.pengiriman_optimal_customer_badge);
                const items = [];
                const sisa = r => fine(r.used) && fine(r.cap) ? fmt(Math.abs(r.cap - r.used)) + ' ' + r.unit : '';

                const known = rows.filter(r => fine(r.pct));
                const eff = known.length ? Math.max(...known.map(r => r.pct)) : NaN;
                const full = fine(eff) && eff >= CFG.FILL_OK;

                rows.forEach(r => {
                    const nm = r.label + ' (' + r.hint + ')';
                    if (fine(r.pct)) {
                        const g = grade(r.pct),
                            s = sisa(r);
                        if ((g === 'bad' || g === 'warn') && full) {
                            const other = known.find(x => x !== r);
                            items.push(['ok', nm + ' ' + fmt(r.pct) + '%, masih ringan' + (s ? ', sisa ' + s : '') +
                                (eff <= 100 && other ? ', tidak masalah karena ' + other.hint + ' sudah pas.' : '.')
                            ]);
                            return;
                        }
                        if (g === 'over') items.push(['bad', nm + ' melebihi kapasitas ' + fmt(r.pct - 100) + '%' + (s ? ', lebih ' + s : '') + '.']);
                        else if (g === 'bad') items.push(['bad', nm + ' baru ' + fmt(r.pct) + '%, sangat longgar' + (s ? ', masih kosong ' + s : '') + '.']);
                        else if (g === 'warn') items.push(['warn', nm + ' ' + fmt(r.pct) + '%, masih longgar' + (s ? ', sisa ' + s : '') + '.']);
                        else items.push(['ok', nm + ' ' + fmt(r.pct) + '%, sudah pas.']);
                    } else if (has(r.usedTxt)) {
                        items.push(['info', nm + ' belum bisa dinilai karena kapasitas mobil belum diisi.']);
                    }
                });

                if (fine(cr) && cr > CFG.CR_LIMIT) {
                    const x = fine(nilai) && nilai > 0 && fine(biaya) ? biaya / nilai : 0;
                    items.push(['bad', x >= 2 ?
                        'Biaya kirim sekitar ' + fmt(x, 1) + 'x nilai barang (CR tujuan ini ' + fmt(cr) + '%).' :
                        'CR tujuan ini ' + fmt(cr) + '%, tinggi.'
                    ]);
                }

                if (notOptShip) items.push(['warn', has(d.reason_optimal) ?
                    'Shipment tidak optimal: ' + d.reason_optimal :
                    'Shipment tidak optimal, alasan belum diisi.'
                ]);
                if (notOptCust) items.push(['warn', notOptShip ?
                    'Pengiriman ke customer ini juga tidak optimal.' :
                    'Shipment secara keseluruhan optimal, tapi pengiriman ke customer ini tidak optimal.'
                ]);

                if (loading) items.push(['info', 'Menghitung muatan seluruh shipment...']);
                if (failed) items.push(['note', 'Tujuan lain di shipment ini gagal dimuat, jadi muatan hanya dihitung dari tujuan ini.']);

                const rank = { bad: 0, warn: 1, ok: 2, note: 3, info: 4 };
                items.sort((a, b) => rank[a[0]] - rank[b[0]]);

                const has2 = ty => items.some(i => i[0] === ty);
                const lvl = has2('bad') ? 'bad' : has2('warn') ? 'warn' :
                    loading ? 'load' : has2('ok') && !has2('info') ? 'good' : 'none';
                return {
                    cr, notOptShip, notOptCust, items, lvl,
                    caption: n > 1 ? 'Muatan dihitung dari seluruh shipment (' + n + ' tujuan). Biaya dan CR dari tujuan ini.' : ''
                };
            }

            const VERDICT = {
                bad: ['!', 'Perlu ditinjau'],
                warn: ['!', 'Perlu diperhatikan'],
                good: ['✓', 'Shipment sehat'],
                none: ['?', 'Belum bisa dinilai penuh'],
                load: ['…', 'Memeriksa shipment']
            };

            function verdictHtml(a) {
                const [ico, title] = VERDICT[a.lvl];
                const body = a.items.length ?
                    '<ul>' + a.items.map(([l, t]) => '<li class="' + l + '">' + esc(t) + '</li>').join('') + '</ul>' :
                    '<p class="v-text">Data kapasitas dan biaya belum lengkap untuk dinilai.</p>';
                return '<div class="verdict ' + a.lvl + '"><div class="v-ico">' + ico + '</div><div><div class="v-title">' + title + '</div>' +
                    (a.caption ? '<div class="v-cap">' + esc(a.caption) + '</div>' : '') + body + '</div></div>';
            }

            // ===== potongan tampilan =====
            const grid = items => {
                const cells = items.filter(([, v]) => has(v))
                    .map(([label, v, tebal]) => '<div><span>' + label + '</span><b' + (tebal ? ' class="hl"' : '') + '>' + v + '</b></div>');
                return cells.length ? '<div class="info-grid">' + cells.join('') + '</div>' : '';
            };
            const section = (title, body, first, right = '') =>
                '<section class="sec' + (first ? ' first' : '') + '"><div class="sec-row"><div class="dr-sec">' + title + '</div>' + right + '</div>' + body + '</section>';

            // compact = bar milik DO: persen dari kapasitas saja
            function bar(r, compact) {
                const ok = fine(r.pct);
                const lv = ok ? (compact ? 'ink' : level(r.pct)) : '';
                const right = !ok ? 'kapasitas belum diisi' : fmt(r.pct) + '%' + (compact ? ' dari kapasitas' : ' · ' + GRADE_TXT[grade(r.pct)]);
                return '<div class="lb"><div class="lb-top"><b>' + r.label + '<small>' + r.hint + '</small></b>' +
                    '<span class="' + (!ok ? 'na' : compact ? '' : lv) + '">' + right + '</span></div>' +
                    '<div class="bar"><i class="' + lv + '" style="width:0" data-w="' + (ok ? Math.max(0, Math.min(100, r.pct)) : 0) + '"></i></div>' +
                    '<div class="lb-sub">' + esc(has(r.usedTxt) ? r.usedTxt : '-') + ' dari kapasitas ' + esc(r.capTxt) + '</div></div>';
            }

            const animateBars = scope => requestAnimationFrame(() => requestAnimationFrame(() =>
                $(scope).find('.bar i[data-w]').each(function() {
                    this.style.width = this.dataset.w + '%';
                })));

            // ===================== DRAWER: detail satu tujuan =====================
            function shipStrip(rows, shipment, tujuan) {
                if (rows.length < 2) return '';
                const chips = rows.map((r, i) => {
                    const tj = tujuanOf(r);
                    return '<button type="button" class="ship-chip' + (tj === tujuan ? ' on' : '') + '" data-i="' + i + '"><b>' + esc(tj) + '</b>' +
                        '<small>' + esc([r.kota, r.area].filter(has).join(' · ')) + '</small></button>';
                }).join('');
                return '<div class="ship-strip"><div class="ship-top"><span><b>' + rows.length + ' tujuan</b> dalam shipment ini</span>' +
                    '<button type="button" class="btn-all" data-shipment="' + esc(shipment) + '">Lihat semua tujuan</button></div>' +
                    '<div class="ship-chips">' + chips + '</div></div>';
            }

            function loadShipment(d, shipment, tujuan) {
                const token = ++shipToken;
                currentShip = null;
                fetchShipment(shipment).done(rows => {
                    if (token !== shipToken) return;
                    currentShip = { shipment, rows };
                    $('#drVerdict').html(verdictHtml(analyze(d, rows)));
                    $('#drShip').html(shipStrip(rows, shipment, tujuan));
                }).fail(() => {
                    if (token !== shipToken) return;
                    $('#drVerdict').html(verdictHtml(analyze(d, false)));
                });
            }

            function openDrawer(d, shipment, tujuan) {
                const a = analyze(d);
                $('#drTitle').text('Shipment ' + (shipment || '-'));
                $('#drCopy').attr('data-copy', shipment || '');
                $('#drSub').text(tujuan + (d.area ? ' · ' + d.area : ''));

                const chips = [
                    ['Status alert', badge(d.status_alert_badge)],
                    ['Optimal per shipment <small>(semua tujuan)</small>', badge(d.pengiriman_optimal_badge)],
                    ['Optimal per customer <small>(tujuan ini)</small>', badge(d.pengiriman_optimal_customer_badge)]
                ].filter(c => c[1]).map(([l, b]) => '<div><span>' + l + '</span>' + b + '</div>').join('');
                const reason = a.notOptShip ?
                    (has(d.reason_optimal) ?
                        '<div class="reason">Alasan shipment tidak optimal: ' + esc(d.reason_optimal) + '</div>' :
                        '<div class="reason empty">Alasan belum diisi</div>') : '';
                const status = chips ? '<div class="dr-badges">' + chips + '</div>' + reason : '';

                const crPlain = plain(d.cr_fmt);
                const crBad = fine(a.cr) && a.cr > CFG.CR_LIMIT;
                const crShip = plain(d.cr_shipment_fmt);
                const kpis = '<div class="kpis">' +
                    '<div class="kpi"><span>Nilai muatan</span><b>' + esc(val(d.nilai_muatan_fmt)) + '</b></div>' +
                    '<div class="kpi"><span>Biaya kirim</span><b>' + esc(val(d.biaya_kirim_fmt)) + '</b></div>' +
                    '<div class="kpi' + (crBad ? ' bad' : '') + '"><span>CR tujuan ini</span><b>' + esc(val(crPlain)) + '</b>' +
                    (has(crShip) ? '<small>CR shipment ' + esc(crShip) + '</small>' : '') + '</div></div>';

                const lr = loadRows(d).filter(r => has(r.usedTxt) || fine(r.pct));
                const muatan = lr.length ? lr.map(r => bar(r)).join('') : '<div class="stat-note">Data muatan belum ada.</div>';
                const qty = has(d.total_do_qty_car) ? '<div class="qty"><b>' + esc(d.total_do_qty_car) + '</b> qty</div>' : '';

                const sections = [
                    ['Status', status],
                    ['Biaya', kpis],
                    ['Isi muatan <small>tujuan ini</small>', muatan, qty],
                    ['Tujuan dan rute', grid([
                        ['Kota', esc(d.kota), true],
                        ['Route', esc(d.route), true],
                        ['Rencana kirim', esc(d.rencana_kirim_fmt), true],
                        ['Pulau', esc(d.pulau)],
                        ['Via kirim', esc(d.via_kirim)],
                        ['Lead time', esc(d.transport_lead_time)]
                    ])],
                    ['Armada dan tim', grid([
                        ['Mobil', esc(d.mobil)],
                        ['Ekspedisi', esc(d.ekpedisi)],
                        ['Kategori', badge(d.kategori_ekspedisi_badge)],
                        ['Planner', esc(d.planner)],
                        ['PIC monitoring', esc(d.pic_monitoring)]
                    ])],
                    ['Barang yang dikirim', '<div id="drDO" class="skeleton">Memuat rincian...</div>']
                ].filter(s => s[1]).map((s, i) => section(s[0], s[1], i === 0, s[2] || '')).join('');

                $('#drBody').html('<div id="drVerdict">' + verdictHtml(a) + '</div><div id="drShip"></div>' + sections).scrollTop(0);
                animateBars('#drBody');

                $('#drawerMask').addClass('open');
                $('#drawer').addClass('open').attr('aria-hidden', 'false');
                $('#drClose').trigger('focus');

                loadShipment(d, shipment, tujuan);
            }

            function loadDetail(shipment, tujuan, d) {
                if (request) request.abort();

                request = $.get("{{ route('manager.pasuruan.detail') }}", {
                    no_shipment: shipment,
                    tujuan: tujuan
                }).done(function(res) {
                    if (!res.data.length) return $('#drDO').removeClass('skeleton').text('Tidak ada rincian DO.');

                    const item = (label, v, salin) => has(v) ?
                        '<div><span>' + label + '</span><b>' + esc(v) + (salin ? cp(v) : '') + '</b></div>' : '';
                    const total = res.data.reduce((s, r) => s + (Number(r.kirim_kontribusi_raw) || 0), 0);

                    const cards = res.data.map(r => {
                        const figs = [
                            ['Biaya kirim', r.kirim_kontribusi],
                            ['Nilai barang', r.nilai_muatan]
                        ].filter(f => has(f[1])).map(([l, v]) => '<div><span>' + l + '</span><b>' + esc(v) + '</b></div>').join('');
                        const refs = item('Nomor Sales Order', r.sales_document, true) +
                            item('Nomor PO pelanggan', r.customer_reference) +
                            item('PO berlaku sampai', r.contract_end_date);
                        const dobars = loadRows({
                            total_kubik_fmt: r.total_kubik,
                            kubikasi_fmt: d.kubikasi_fmt,
                            total_tonase_fmt: r.total_tonase,
                            tonase_fmt: d.tonase_fmt
                        }).filter(x => has(x.usedTxt)).map(x => bar(x, true)).join('');

                        return '<div class="do">' +
                            '<div class="do-top"><span class="do-no">DO ' + esc(r.no_do) + cp(r.no_do) + '</span>' +
                            '<span class="do-qty"><b>' + esc(r.qty) + '</b> qty</span></div>' +
                            (dobars ? '<div class="do-bars">' + dobars + '</div>' : '') +
                            (figs ? '<div class="do-figs">' + figs + '</div>' : '') +
                            (refs ? '<div class="info-grid">' + refs + '</div>' : '') +
                            '</div>';
                    }).join('');

                    $('#drDO').removeClass('skeleton').html(
                        '<div class="do-head"><b>' + res.data.length + ' DO</b> di tujuan ini, total biaya kirim <b>Rp ' +
                        Math.round(total).toLocaleString('id-ID') + '</b></div>' + cards
                    );
                    animateBars('#drDO');
                }).fail(function(xhr, status) {
                    if (status !== 'abort') $('#drDO').removeClass('skeleton').text('Gagal memuat rincian DO. Tutup lalu klik tujuannya lagi.');
                });
            }

            // ===================== LAYAR SHIPMENT: kartu per tujuan =====================
            // Status posisi mobil Pasuruan (badgeStatusPosisiMobilPasuruanManager):
            //   MENCARI UNIT / PERJALANAN KE <GUDANG> / DI GUDANG <GUDANG> -> tahap 0 (keluar gudang)
            //   PERJALANAN KE TUJUAN -> tahap 1 | TIBA DI TUJUAN -> tahap 2 | SUDAH SELESAI -> tahap 3
            function tujuanInfo(r) {
                // gudang terakhir yang sudah keluar: Puntir dulu, baru Pasuruan
                const keluar = [r.tanggal_keluar_gudang_puntir_fmt, r.tanggal_keluar_gudang_fmt].find(has) || null;
                const tiba = has(r.tanggal_tiba_fmt) ? r.tanggal_tiba_fmt : null;
                const bongkar = has(r.tanggal_bongkar_fmt) ? r.tanggal_bongkar_fmt : null;
                const sla = b => {
                    const t = plain(b).toLowerCase();
                    return !has(t) ? '' : t === 'on time' ? 'ok' : 'late';
                };
                const sTiba = sla(r.sla_tiba_badge),
                    sBongkar = sla(r.sla_bongkar_badge);
                const over = plain(r.overstay_days);
                const est = /^\d/.test(r.estimasi_tiba_fmt || '') ? r.estimasi_tiba_fmt : null;

                // ===== posisi mobil =====
                const posisi = plain(r.status_pengiriman_badge).toUpperCase();
                const keCustomer = /^PERJALANAN KE (TUJUAN|CUSTOMER)/.test(posisi);
                const sudahTiba = /^(TIBA DI TUJUAN|SUDAH TIBA)/.test(posisi);
                const sudahBongkar = /^(SUDAH SELESAI|SUDAH BONGKAR)/.test(posisi);
                const posPre = /^(MENCARI UNIT|DI GUDANG|PERJALANAN KE (?!TUJUAN|CUSTOMER))/.test(posisi);
                const posStage = sudahBongkar ? 3 : sudahTiba ? 2 : keCustomer ? 1 : posPre ? 0 : null;

                // tanggal terisi = bukti, selalu menang atas status
                const stage = (bongkar || sudahBongkar) ? 3 :
                    (tiba || sudahTiba) ? 2 :
                    (keCustomer || (!posPre && keluar)) ? 1 : 0;
                const stale = posStage !== null && stage > posStage;

                const pre = stage === 0;
                let state, text;

                if (pre) {
                    state = 'wait';
                    const gd = posisi.replace(/^(PERJALANAN KE|DI GUDANG)\s*/, '');
                    const gdTxt = gd && gd !== 'GUDANG' ? 'gudang ' + gd : 'gudang';
                    if (/^MENCARI UNIT/.test(posisi)) text = 'Belum berangkat, masih mencari unit.';
                    else if (/^DI GUDANG/.test(posisi)) text = 'Belum berangkat, sedang di ' + gdTxt + '.';
                    else if (/^PERJALANAN KE/.test(posisi)) text = 'Belum berangkat, unit menuju ' + gdTxt + '.';
                    else text = 'Belum berangkat.';
                } else if (stage === 1) {
                    state = 'run';
                    text = 'Masih di perjalanan' + (est ? ', estimasi tiba ' + est : '') + '.';
                } else if (stage === 2) {
                    state = sTiba === 'late' ? 'bad' : 'warn';
                    text = 'Sudah tiba' + (tiba ? ' ' + tiba : '') +
                        (sTiba === 'late' ? ' (terlambat)' : sTiba === 'ok' ? ' (tepat waktu)' : '') +
                        ', menunggu dibongkar.';
                } else if (sTiba === 'late' || sBongkar === 'late') {
                    state = 'bad';
                    const p = [];
                    if (sTiba === 'late') p.push('Tiba terlambat');
                    if (sBongkar === 'late') p.push('Bongkar terlambat' + (has(over) && over !== '0 Hari' ? ', overstay ' + over : ''));
                    text = p.join(' dan ') + '.';
                } else {
                    state = 'ok';
                    text = 'Selesai tepat waktu.' + (tiba ? ' Tiba ' + tiba + ',' : '') +
                        (bongkar ? ' selesai bongkar ' + bongkar + '.' : '');
                }

                // ===== timeline =====
                const now0 = /^MENCARI UNIT/.test(posisi) ? 'mencari kendaraan' :
                    /^DI GUDANG/.test(posisi) ? 'kendaraan di gudang' : 'menuju gudang';
                const labels = ['Keluar gudang', 'Tiba di customer', 'Selesai bongkar'];
                const dates = [keluar, tiba, bongkar];
                const slas = ['', sTiba, sBongkar];
                const nows = [now0, 'menuju customer', 'menunggu bongkar'];
                const steps = labels.map((label, i) => {
                    const date = dates[i];
                    const cls = i < stage ? (slas[i] === 'late' ? 'late' : 'done') :
                        (i === stage && stage < 3 ? 'now' : '');
                    const show = date || (i < stage ? 'selesai' : cls === 'now' ? nows[i] : '-');
                    return { label, date, cls, show };
                });

                return { state, pre, stale, text, steps };
            }

            // bagian-bagian tampilan satu tujuan (dipakai kartu dan baris)
            function parts(r) {
                const x = tujuanInfo(r),
                    tj = tujuanOf(r);
                const f = (l, v) => v && has(plain(v)) ? '<div><span>' + l + '</span><b>' + v + '</b></div>' : '';

                const why = [r.reason_tiba, r.reason_bongkar].filter(has)
                    .map(w => '<div class="tj-why">Alasan: ' + esc(w) + '</div>').join('') +
                    (x.stale ? '<div class="tj-why">Status posisi mobil belum diperbarui, tanggal sudah terisi. Mohon dikoreksi tim monitoring.</div>' : '');
                const steps = '<div class="tl">' + x.steps.map(s =>
                    '<div class="st ' + s.cls + '"><i></i><b>' + s.label + '</b>' + esc(s.show) + '</div>').join('') + '</div>';

                const qty = has(r.qty_monitoring) ? esc(fmt(Number(r.qty_monitoring), 0)) : esc(r.total_do_qty_car);
                const pengiriman = f('Qty terkirim', qty) + f('Biaya kirim', esc(r.biaya_kirim_fmt)) +
                    f('Nilai barang', esc(r.nilai_muatan_fmt)) + f('CR tujuan ini', esc(plain(r.cr_fmt))) +
                    f('CR shipment', esc(plain(r.cr_shipment_fmt)));

                const muatan = loadRows(r).filter(m => has(m.usedTxt) || fine(m.pct)).map(m => bar(m)).join('');

                const reasonOpt = isNotOpt(r.pengiriman_optimal_badge) && has(r.reason_optimal) ?
                    '<div class="tj-why">Alasan shipment tidak optimal: ' + esc(r.reason_optimal) + '</div>' : '';
                const optimal = f('Optimal shipment', badge(r.pengiriman_optimal_badge)) +
                    f('Optimal customer', badge(r.pengiriman_optimal_customer_badge));

                const armada = f('Ekspedisi', esc(r.ekpedisi)) + f('Kategori', badge(r.kategori_ekspedisi_badge)) +
                    f('Mobil', esc(r.mobil)) + f('No Pol', esc(r.no_pol)) + f('Driver', esc(r.nama_driver)) +
                    f('Planner / PIC', esc([r.planner, r.pic_monitoring].filter(has).join(' / ')));

                const head = '<div class="tj-name">' + esc(tj) + '</div>' +
                    '<div class="tj-place">' + esc([r.kota, r.area].filter(has).join(' · ')) + '</div>' +
                    ((x.pre ? badge(r.status_pengiriman_badge) : badge(r.status_akhir_badge)) || '') +
                    '<div class="tj-say">' + esc(x.text) + '</div>';

                return { x, tj, steps, why, pengiriman, muatan, reasonOpt, optimal, armada, head };
            }

            // satu kartu lengkap untuk satu tujuan
            function cardHtml(r, i, focus) {
                const p = parts(r);
                return '<div class="tj ' + p.x.state + (p.tj === focus ? ' on' : '') + '">' + p.head + p.steps + p.why +
                    (p.pengiriman ? '<div class="tj-sub">Pengiriman</div><div class="tj-facts">' + p.pengiriman + '</div>' : '') +
                    (p.muatan ? '<div class="tj-sub">Muatan</div>' + p.muatan : '') +
                    (p.optimal ? '<div class="tj-sub">Optimal</div><div class="tj-facts">' + p.optimal + '</div>' + p.reasonOpt : '') +
                    (p.armada ? '<div class="tj-sub">Armada dan tim</div><div class="tj-facts">' + p.armada + '</div>' : '') +
                    '<button type="button" class="tj-btn ship-open" data-i="' + i + '">Lihat detail & rincian DO</button></div>';
            }

            // satu tujuan = satu baris melebar (kolom ke kanan)
            function rowHtml(r, i, focus) {
                const p = parts(r);
                return '<div class="tjr ' + p.x.state + (p.tj === focus ? ' on' : '') + '">' +
                    '<div>' + p.head + '</div>' +
                    '<div>' + p.steps + p.why + '</div>' +
                    '<div><div class="tj-facts">' + p.pengiriman + '</div></div>' +
                    '<div>' + (p.muatan || '<div class="stat-note">Data muatan belum ada.</div>') + '</div>' +
                    '<div><div class="tj-facts one">' + p.optimal + '</div>' + p.reasonOpt + '</div>' +
                    '<div><div class="tj-facts">' + p.armada + '</div></div>' +
                    '<div><button type="button" class="tj-btn ship-open" data-i="' + i + '">Lihat detail & rincian DO</button></div></div>';
            }

            // daftar semua tujuan sesuai mode tampilan
            function listHtml(rows, focus) {
                if (viewMode === 'side')
                    return '<div class="tj-grid side">' + rows.map((r, i) => cardHtml(r, i, focus)).join('') + '</div>';
                const head = '<div class="tjr head">' + ['Tujuan', 'Perjalanan', 'Pengiriman', 'Muatan', 'Optimal', 'Armada dan tim', 'Detail']
                    .map(t => '<div>' + t + '</div>').join('') + '</div>';
                return '<div class="tj-rows">' + head + rows.map((r, i) => rowHtml(r, i, focus)).join('') + '</div>';
            }

            // d = baris tabel yang diklik (kalau ada) -> kartu langsung tampil tanpa menunggu request
            function openAll(shipment, focus, d) {
                const token = ++allToken;
                lastFocus = focus;
                $('#allTitle').text('Shipment ' + shipment);
                $('#allCopy').attr('data-copy', shipment);
                $('#allMask').addClass('open');
                $('#allModal').addClass('open').attr('aria-hidden', 'false');
                $('#allClose').trigger('focus');

                if (d) {
                    allRows = [d];
                    $('#allSub').text(tujuanOf(d));
                    $('#allBody').html(listHtml([d], focus) +
                        '<div class="skeleton" id="allMore">Memeriksa tujuan lain dalam shipment ini...</div>').scrollTop(0);
                    animateBars('#allBody');
                } else {
                    $('#allSub').text('Memuat...');
                    $('#allBody').html('<div class="skeleton">Memuat semua tujuan...</div>').scrollTop(0);
                }

                fetchShipment(shipment).done(rows => {
                    if (token !== allToken) return;
                    if (!rows.length && d) rows = [d];
                    if (rows.length > 1 || !d) renderAll(rows, focus);
                    else $('#allMore').remove();
                }).fail(() => {
                    if (token !== allToken) return;
                    if (d) $('#allMore').text('Tujuan lain gagal dimuat.');
                    else $('#allBody').html('<div class="skeleton">Gagal memuat data shipment. Tutup lalu coba lagi.</div>');
                });
            }

            function renderAll(rows, focus) {
                if (!rows.length) {
                    $('#allSub').text('');
                    return $('#allBody').html('<div class="skeleton">Data shipment tidak ditemukan.</div>');
                }
                // kartu yang diklik selalu paling depan
                rows = rows.slice().sort((a, b) => (tujuanOf(b) === focus) - (tujuanOf(a) === focus));
                allRows = rows;
                $('#allSub').text(rows.length + ' tujuan dalam 1 shipment');

                lastFocus = focus;
                const cards = listHtml(rows, focus);
                const toggle = '<div class="view-toggle"><span>Tampilan:</span>' +
                    '<button type="button" data-view="row"' + (viewMode === 'row' ? ' class="on"' : '') + '>↔ Baris melebar</button>' +
                    '<button type="button" data-view="side"' + (viewMode === 'side' ? ' class="on"' : '') + '>→ Kartu ke samping</button></div>';
                if (rows.length < 2) {
                    $('#allBody').html(cards);
                    return animateBars('#allBody');
                }

                const info = rows.map(tujuanInfo);
                const cnt = s => info.filter(x => x.state === s).length;
                const selesai = info.filter(x => x.steps[2].date).length;
                const bermasalah = rows.map((r, i) => info[i].state === 'bad' ? tujuanOf(r) + ': ' + info[i].text : null).filter(Boolean);
                const qtys = rows.map(r => num(r.total_do_qty_car)).filter(fine);
                const qty = qtys.length ? '<div class="qty"><b>' + fmt(qtys.reduce((a, b) => a + b, 0), 0) + '</b> total qty</div>' : '';
                const seg = s => cnt(s) ? '<i class="' + s + '" style="flex:' + cnt(s) + '"></i>' : '';

                const top = '<div class="all-top">' + qty +
                    '<div class="all-prog"><div class="prog-bar">' + seg('ok') + seg('bad') + seg('warn') + seg('run') + seg('wait') + '</div>' +
                    '<p class="prog-txt">' + selesai + ' dari ' + rows.length + ' tujuan sudah selesai dibongkar</p>' +
                    '<div class="prog-legend"><span><b style="background:var(--ok)"></b>Tepat waktu ' + cnt('ok') + '</span>' +
                    '<span><b style="background:var(--bad)"></b>Terlambat ' + cnt('bad') + '</span>' +
                    '<span><b style="background:var(--warn)"></b>Menunggu bongkar ' + cnt('warn') + '</span>' +
                    '<span><b style="background:#3b82f6"></b>Di perjalanan ' + cnt('run') + '</span>' +
                    '<span><b style="background:#94a3b8"></b>Belum berangkat ' + cnt('wait') + '</span></div></div>' +
                    '<div class="all-bars">' + shipLoad(rows).map(r => bar(r)).join('') + '</div></div>';

                const alert = bermasalah.length ?
                    '<div class="verdict bad"><div class="v-ico">!</div><div><div class="v-title">Perlu perhatian</div><ul>' +
                    bermasalah.map(t => '<li class="bad">' + esc(t) + '</li>').join('') + '</ul></div></div>' : '';

                $('#allBody').html(top + alert + toggle + cards);
                animateBars('#allBody');
            }

            // ===================== EVENT =====================
            // dari kartu -> drawer detail + rincian DO
            $(document).on('click', '.ship-open', function(e) {
                e.preventDefault();
                const r = allRows[$(this).data('i')];
                if (!r) return;
                closeAll();
                const tj = tujuanOf(r),
                    sh = String(r.no_shipment);
                openDrawer(r, sh, tj);
                loadDetail(sh, tj, r);
            });

            // pindah ke tujuan lain (chip di drawer)
            $(document).on('click', '.ship-chip:not(.on)', function() {
                if (!currentShip) return;
                const r = currentShip.rows[$(this).data('i')];
                if (!r) return;
                const tj = tujuanOf(r);
                openDrawer(r, currentShip.shipment, tj);
                loadDetail(currentShip.shipment, tj, r);
            });
            $(document).on('click', '.btn-all', function() {
                openAll(String($(this).attr('data-shipment')), $('#drSub').text().split(' · ')[0]);
            });

            // klik Tujuan di tabel -> kartu langsung muncul dari data baris
            $(document).on('click', '#tableLogistik .btn-tujuan', function(e) {
                e.preventDefault();
                const $a = $(this);
                const d = $('#tableLogistik').DataTable().row($a.closest('tr')).data();
                if (!d) return;
                openAll(String($a.attr('data-shipment')), String($a.attr('data-tujuan')), d);
            });
            // klik No Shipment di tabel -> sama
            $(document).on('click', '#tableLogistik .btn-ship', function(e) {
                e.preventDefault();
                const d = $('#tableLogistik').DataTable().row($(this).closest('tr')).data();
                openAll(String($(this).attr('data-shipment')), d ? tujuanOf(d) : '', d);
            });

            function closeDrawer() {
                if (request) request.abort();
                shipToken++;
                $('#drawerMask').removeClass('open');
                $('#drawer').removeClass('open').attr('aria-hidden', 'true');
            }

            function closeAll() {
                allToken++;
                $('#allMask').removeClass('open');
                $('#allModal').removeClass('open').attr('aria-hidden', 'true');
            }

            $('#drClose, #drawerMask').on('click', closeDrawer);
            $('#allClose, #allMask').on('click', closeAll);
            $(document).on('keydown', e => {
                if (e.key !== 'Escape') return;
                if ($('#allModal').hasClass('open')) closeAll();
                else closeDrawer();
            });
        });
    </script>

</body>

</html>