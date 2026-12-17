<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DATA LOGISTIK</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f1f5f9;
            margin: 0;
            color: #1e293b;
            font-size: 16px;
        }

        .container {
            margin-left: 260px;
            padding: 30px;
        }

        h2 {
            font-size: 34px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #0f172a;
        }

        .card,
        .filter-box {
            background: #fff;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, .08);
        }

        .card {
            overflow: auto;
        }

        .filter-box {
            margin: 16px 0 20px;
        }

        .filter-box form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            align-items: center;
        }

        .filter-box input,
        .filter-box select {
            padding: 13px 16px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 16px;
            min-width: 190px;
            outline: none;
        }

        .filter-box input:focus,
        .filter-box select:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, .15);
        }

        #btnResetFilter {
            padding: 13px 20px;
            background: #ef4444;
            color: #fff;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
        }

        .tgl-lbl {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
            font-weight: 600;
            color: #475569;
        }

        .btn-export {
            display: inline-block;
            padding: 12px 20px;
            background: #198754;
            color: #fff;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
        }

        .btn-export:hover {
            background: #157347;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        #tableLogistik th,
        .dataTables_scrollHead th {
            background: #03c03c;
            color: #fff;
            padding: 16px 26px !important;
            white-space: nowrap;
            text-align: center !important;
            vertical-align: middle !important;
            border: 1px solid #dbeafe;
        }

        #tableLogistik td {
            padding: 14px 12px;
            border: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        #tableLogistik tbody tr:hover {
            background: #dbeafe;
        }

        .dataTables_scrollBody #tableLogistik thead th {
            padding-top: 0 !important;
            padding-bottom: 0 !important;
            border-top-width: 0;
            border-bottom-width: 0;
        }

        .col-small {
            min-width: 110px;
            text-align: center;
        }

        .dataTables_length select {
            height: 46px;
            min-width: 100px;
        }

        .dataTables_filter input {
            height: 46px;
            min-width: 300px;
            border-radius: 10px !important;
        }

        .dataTables_processing {
            font-weight: 700 !important;
        }

        .btn-tujuan {
            color: #2563eb;
            font-weight: 600;
            text-decoration: none;
        }

        .btn-tujuan:hover {
            text-decoration: underline;
        }

        .ms-dd {
            position: relative;
            width: 220px;
        }

        .ms-dd-btn {
            width: 100%;
            height: 46px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 0 16px;
            font-size: 16px;
            cursor: pointer;
        }

        .ms-dd-btn .ms-label {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .ms-dd.has-value .ms-dd-btn {
            border-color: #3b82f6;
            background: #eff6ff;
            color: #1e40af;
            font-weight: 600;
        }

        .ms-dd-panel {
            position: absolute;
            top: 50px;
            left: 0;
            z-index: 9999;
            width: 280px;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, .2);
            padding: 10px;
        }

        .filter-box .ms-search {
            width: 100%;
            box-sizing: border-box;
            min-width: 0;
            padding: 9px 12px;
        }

        .ms-dd-actions {
            display: flex;
            justify-content: space-between;
            margin: 6px 2px;
            font-size: 14px;
        }

        .ms-dd-list {
            max-height: 260px;
            overflow-y: auto;
        }

        .ms-dd-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px;
            font-size: 15px;
            cursor: pointer;
        }

        .filter-box .ms-dd-item input {
            min-width: 0;
        }

        .ms-empty {
            padding: 8px;
            color: #94a3b8;
            display: none;
        }

        .badge,
        .badge-status,
        .status-badge {
            display: inline-block;
            padding: 9px 16px;
            border-radius: 999px;
            font-size: 15px;
            font-weight: 700;
            color: #fff;
            text-align: center;
        }

        .status-badge {
            min-width: 180px;
        }

        .green,
        .badge-green,
        .bg-success,
        .badge-success,
        .status-ontime,
        .status-sudah {
            background: #16a34a !important;
        }

        .red,
        .badge-red,
        .badge-danger,
        .status-delay,
        .status-belum {
            background: #dc2626 !important;
            color: #fff !important;
        }

        .bg-warning,
        .badge-warning {
            background: #fbbf24 !important;
            color: #222 !important;
        }

        .status-unloading {
            background: #f59e0b;
        }

        .orange,
        .badge-orange {
            background: #f97316 !important;
        }

        .blue,
        .badge-blue,
        .badge-info,
        .status-transit {
            background: #2563eb !important;
        }

        .yellow,
        .badge-yellow {
            background: #facc15 !important;
            color: #000 !important;
        }

        .gray,
        .badge-gray,
        .bg-secondary,
        .badge-secondary {
            background: #64748b !important;
        }

        .badge-purple {
            background: #8b5cf6 !important;
        }

        .pink,
        .badge-pink {
            background: #00ffe1 !important;
            color: #000 !important;
        }

        .badge-cyan {
            background: #06b6d4 !important;
        }

        @media (max-width: 768px) {
            .container {
                margin-left: 0;
                padding: 15px;
            }

            .filter-box form {
                flex-direction: column;
                align-items: stretch;
            }

            .ms-dd,
            .ms-dd-panel {
                width: 100%;
            }
        }
    </style>
</head>

<body>
    @include('template.sidebar')

    <div class="container">
        <h2>📦 DATA LOGISTIK</h2>
        <a href="#" id="btnExportExcel" class="btn-export" data-mode="">Export Data (cepat)</a>
        <a href="#" id="btnExportLaporan" class="btn-export" data-mode="laporan">Laporan + Dashboard + Slicer</a>

        <div class="filter-box">
            <form id="filterForm" onsubmit="return false;">
                <div class="ms-dd" id="filterArea">
                    <button type="button" class="ms-dd-btn"><span class="ms-label">Semua Area</span><span>▾</span></button>
                    <div class="ms-dd-panel" style="display:none;">
                        <input type="text" class="ms-search" placeholder="Cari area..." autocomplete="off">
                        <div class="ms-dd-actions"><a href="#" class="ms-all">Pilih semua</a><a href="#" class="ms-clear">Hapus</a></div>
                        <div class="ms-dd-list">
                            @foreach($areaList as $a)
                            <label class="ms-dd-item"><input type="checkbox" class="ms-chk" name="area[]" value="{{ $a }}"><span>{{ $a }}</span></label>
                            @endforeach
                            <div class="ms-empty">Tidak ditemukan</div>
                        </div>
                    </div>
                </div>
                <select id="filterDistChannel">
                    <option value="">Semua Dist Channel</option>
                    @foreach($distChannelList as $dc)
                    <option value="{{ $dc }}">{{ $dc }}</option>
                    @endforeach
                </select>
                <select id="filterTglBasis">
                    <option value="tanggal_shipment" selected>Tanggal Shipment</option>
                    <option value="tanggal_naik_logistik">Tanggal Naik PO</option>
                    <option value="rencana_kirim">Rencana Kirim</option>
                </select>
                <select id="filterPeriode">
                    <option value="">Semua Periode Shipment</option>
                    @foreach($periodeList as $p)
                    <option value="{{ $p }}">{{ $p }}</option>
                    @endforeach
                </select>
                <label class="tgl-lbl">Dari <input type="date" id="filterDateFrom"></label>
                <label class="tgl-lbl">Sampai <input type="date" id="filterDateTo"></label>
                <select id="filterMonth">
                    <option value="">Semua Bulan</option>
                    @for($i = 1; $i <= 12; $i++)
                        <option value="{{ $i }}">{{ $i }}</option>
                        @endfor
                </select>
                <select id="filterYear">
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
                <thead></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>

    <script>
        $(function() {
            // Format: 'Judul|data|flag'  (n = tidak bisa sort, s = tidak dicari, d = default '-', c = kolom kecil)
            const defs = [
                'Tanggal Naik PO|tanggal_naik_logistik_fmt', 'Rencana Kirim|rencana_kirim_fmt', 'Lead Time|transport_lead_time|c',
                'Planner|planner', 'No Shipment|no_shipment', 'Update Posisi Mobil|status_pengiriman_badge|ns',
                'Tujuan|tujuan_html', 'Dist Channel|dist_channel_badge', 'Area|area', 'Kota|kota|d',
                'Ketersediaan Unit|ketersediaan_unit_badge|ns', 'Mobil|mobil', 'Delivery Quantity|total_do_qty_car',
                'Nilai Muatan|nilai_muatan_fmt', 'Biaya Kirim|biaya_kirim_fmt', 'CR|cr_fmt|ns', 'CR Shipment|cr_shipment_fmt|s',
                'Kubikasi|kubikasi_fmt|ns', 'Tonase|tonase_fmt|ns', 'Total Kubik|total_kubik_fmt|ns', 'Total Tonase|total_tonase_fmt|ns',
                'Hasil Kubik|hasil_kubik_fmt|ns', 'Hasil Tonase|hasil_tonase_fmt|ns',
                'Pengiriman Optimal Shipment|pengiriman_optimal_badge|ns', 'Reason Tidak Optimal Per Shipment|reason_optimal|ns',
                'Pengiriman Optimal Customer|pengiriman_optimal_customer_badge|ns',
                'Kategori Ekspedisi|kategori_ekspedisi_badge', 'Ekspedisi|ekpedisi', 'Tanggal Dapat Unit|tanggal_dpt_unit_fmt',
                'Lama Waktu Pencarian|lama_waktu_pencarian|nd', 'SLA Dapat Mobil|sla_dapat_mobil_badge',
                'Planning Loading KACS|planning_loading_fmt', 'Tanggal Tiba KACS|tanggal_tiba_gudang_fmt',
                'Waktu Tiba KACS|waktu_tiba_gudang_fmt', 'Tanggal Keluar KACS|tanggal_keluar_gudang_fmt',
                'Waktu Keluar KACS|waktu_keluar_gudang_fmt', 'Reason Gudang KACS|reason_gudang|d',
                'Lama Di KACS|durasi_gudang1_fmt|ns', 'Status KACS|status_gudang1_badge|ns', 'SLA Loading KACS|sla_loading1_badge|ns'
            ];

            [
                ['Sentul', 2],
                ['CCIE', 3],
                ['P5', 4],
                ['Vivatex', 5]
            ].forEach(([g, n]) => defs.push(
                `Planning Loading ${g}|planning_loading_${n}`, `Tanggal Tiba ${g}|tanggal_tiba_gudang_${n}`,
                `Waktu Tiba ${g}|waktu_tiba_gudang_${n}_fmt`, `Tanggal Keluar ${g}|tanggal_keluar_gudang_${n}`,
                `Waktu Keluar ${g}|waktu_keluar_gudang_${n}_fmt`, `Reason Gudang ${g}|reason_gudang_${n}|d`,
                `Lama Di ${g}|lama_digudang_${n}|d`, `SLA Loading ${g}|sla_loading${n}_badge|ns`,
                `Status ${g}|status_gudang${n}_badge|ns`
            ));

            defs.push(
                'PIC Monitoring|pic_monitoring', 'Nama Kapal|nama_kapal', 'ETD|etd', 'ETA|eta',
                'Monitoring Alert|status_kendaraan_badge|ns', 'Alert|alert_badge|ns', 'Urutan Bongkar|act_urutan_bongkar|c',
                'Actual Delivery Quantity|qty_monitoring', 'Biaya Kuli|biaya_kuli', 'Total Biaya Kuli|total_biaya_kuli',
                'Selisih Quantity|selisih_qty', 'Reason Selisih Quantity|remarks_qty', 'Act PGI Date|act_pgi_date',
                'ATD|atd', 'ATA|ata', 'Tanggal Estimasi|estimasi_tiba_fmt|n', 'Tanggal Tiba|tanggal_tiba_fmt',
                'Waktu Tiba|waktu_tiba_fmt|ns', 'Lama Perjalanan|lama_perjalanan|d', 'SLA Tiba|sla_tiba_badge',
                'Tanggal Bongkar|tanggal_bongkar_fmt', 'Waktu Bongkar|waktu_bongkar_fmt|ns',
                'Status Bongkar|status_bongkar_badge|ns', 'Overstay|overstay_days', 'SLA Bongkar|sla_bongkar_badge',
                'Reason Tiba|reason_tiba', 'Reason Bongkar|reason_bongkar', 'Status Akhir|status_akhir_badge|ns',
                'Status Alert|status_alert_badge|ns', 'Remarks|remarks', 'Nama Driver|nama_driver', 'No Pol|no_pol',
                'Route|route', 'Shipping Point|route_awal|ns', 'Pulau|pulau', 'Via Kirim|via_kirim',
                'Estimasi Tiba Di Customer|estimasi_admin_fmt|n', 'Ontime/Delay Admin|estimasi_admin_status_badge|ns',
                'Create On|create_on_fmt', 'No Delivery|no_delivery|d'
            );

            // Data dari import (selain tanggal): tidak tampil di tabel, pindah ke panel samping.
            // Mau munculin lagi di tabel? Hapus namanya dari daftar ini.
            const IMPORT_COLS = [
                'transport_lead_time', 'planner', 'pic_monitoring',
                'area', 'kota', 'pulau', 'route', 'via_kirim', 'mobil', 'no_pol', 'nama_driver',
                'kategori_ekspedisi_badge', 'ekpedisi', 'total_do_qty_car', 'nilai_muatan_fmt', 'biaya_kirim_fmt',
                'cr_fmt', 'cr_shipment_fmt', 'kubikasi_fmt', 'tonase_fmt', 'total_kubik_fmt', 'total_tonase_fmt',
                'hasil_kubik_fmt', 'hasil_tonase_fmt', 'pengiriman_optimal_badge', 'pengiriman_optimal_customer_badge',
                'biaya_kuli', 'no_delivery', 'reason_optimal'
            ];
            const columns = defs.map(s => {
                const [, data, f = ''] = s.split('|');
                const col = {
                    data: data,
                    visible: !IMPORT_COLS.includes(data),
                    name: data.replace(/(_fmt|_badge|_html)$/, ''),
                    orderable: !f.includes('n'),
                    searchable: !f.includes('s'),
                    className: f.includes('c') ? 'col-small' : ''
                };
                if (f.includes('d')) col.defaultContent = '-';
                return col;
            });
            $('#tableLogistik thead').html('<tr>' + defs.map(s => '<th>' + s.split('|')[0] + '</th>').join('') + '</tr>');

            const filters = {
                dist_channel: '#filterDistChannel',
                tgl_basis: '#filterTglBasis',
                periode: '#filterPeriode',
                date_from: '#filterDateFrom',
                date_to: '#filterDateTo',
                month: '#filterMonth',
                year: '#filterYear'
            };
            const getAreas = () => $('#filterArea .ms-chk:checked').map((i, el) => el.value).get();

            const table = $('#tableLogistik').DataTable({
                processing: true,
                serverSide: true,
                deferRender: true,
                scrollX: true,
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                order: [
                    [columns.findIndex(c => c.data === 'no_shipment'), 'asc']
                ],
                language: {
                    processing: 'Memuat data...',
                    search: 'Cari:',
                    lengthMenu: 'Tampilkan _MENU_ data',
                    info: 'Menampilkan _START_ - _END_ dari _TOTAL_ data',
                    infoEmpty: 'Tidak ada data',
                    infoFiltered: '(difilter dari _MAX_ total data)',
                    paginate: {
                        first: 'Awal',
                        last: 'Akhir',
                        next: 'Selanjutnya',
                        previous: 'Sebelumnya'
                    }
                },
                ajax: {
                    url: "{{ route('logistik.ajax') }}",
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    data: function(d) {
                        d.area = getAreas();
                        $.each(filters, (k, id) => d[k] = $(id).val());
                    }
                },
                columns: columns
            });

            // ===== FILTER =====
            const dd = $('#filterArea'),
                panel = dd.find('.ms-dd-panel');
            let timer;

            function areaChanged() {
                const v = getAreas();
                dd.find('.ms-label').text(!v.length ? 'Semua Area' : v.length <= 2 ? v.join(', ') : v.length + ' dipilih');
                dd.toggleClass('has-value', v.length > 0);
                clearTimeout(timer);
                timer = setTimeout(() => table.ajax.reload(), 400);
            }
            dd.find('.ms-dd-btn').on('click', e => {
                e.stopPropagation();
                panel.toggle();
            });
            panel.on('click', e => e.stopPropagation());
            $(document).on('click', () => panel.hide());
            dd.find('.ms-search').on('input', function() {
                const q = this.value.toLowerCase().trim();
                let shown = 0;
                dd.find('.ms-dd-item').each(function() {
                    const ok = $(this).text().toLowerCase().includes(q);
                    $(this).toggle(ok);
                    if (ok) shown++;
                });
                dd.find('.ms-empty').toggle(!shown);
            });
            dd.find('.ms-chk').on('change', areaChanged);
            dd.find('.ms-all').on('click', e => {
                e.preventDefault();
                dd.find('.ms-dd-item:visible .ms-chk').prop('checked', true);
                areaChanged();
            });
            dd.find('.ms-clear').on('click', e => {
                e.preventDefault();
                dd.find('.ms-chk').prop('checked', false);
                areaChanged();
            });

            $(Object.values(filters).join(',')).on('change', () => table.ajax.reload());
            $('#btnResetFilter').on('click', function(e) {
                e.preventDefault();
                $('#filterForm')[0].reset();
                dd.find('.ms-search').val('').trigger('input');
                areaChanged();
            });

            // ===== EXPORT sesuai filter aktif =====
            $('#btnExportExcel, #btnExportLaporan').on('click', function(e) {
                e.preventDefault();
                const params = new URLSearchParams();
                getAreas().forEach(a => params.append('area[]', a));
                $.each(filters, (k, id) => {
                    const v = $(id).val();
                    if (v) params.append(k === 'periode' ? 'periode[]' : k, v);
                });
                if (table.search()) params.append('search[value]', table.search());

                const base = "{{ route('logistik.export') }}",
                    $btn = $(this);
                const url = mode => {
                    const p = new URLSearchParams(params);
                    if (mode) p.append('mode', mode);
                    return base + '?' + p.toString();
                };
                const unlock = () => $btn.css({
                    pointerEvents: '',
                    opacity: ''
                });

                if ($btn.data('mode') !== 'laporan') {
                    window.location.href = url();
                    return;
                }

                $btn.css({
                    pointerEvents: 'none',
                    opacity: .6
                });
                $.getJSON(url('cek')).done(function(r) {
                    if (r.rows > r.max) {
                        if (confirm('Data ' + r.rows.toLocaleString('id-ID') + ' baris melebihi batas laporan (' +
                                r.max.toLocaleString('id-ID') + ').\nDownload Export Data (cepat) saja?')) {
                            window.location.href = url();
                        }
                        unlock();
                    } else {
                        window.location.href = url('laporan');
                        alert('Laporan sedang dibuat di server. Download akan muncul otomatis, mohon tunggu beberapa menit dan jangan klik lagi.');
                        setTimeout(unlock, 120000);
                    }
                }).fail(function() {
                    alert('Gagal mengecek jumlah data.');
                    unlock();
                });
            });
        });
    </script>

    {{-- Popup detail shipment. Dibuka saat kolom Tujuan diklik. --}}
    <style>
        .drawer-mask {
            position: fixed;
            inset: 0;
            background: rgba(15, 31, 46, .45);
            opacity: 0;
            pointer-events: none;
            transition: opacity .25s;
            z-index: 10000;
        }

        .drawer-mask.open {
            opacity: 1;
            pointer-events: auto;
        }

        .drawer {
            position: fixed;
            top: 50%;
            left: 50%;
            width: min(760px, 94vw);
            max-height: 90vh;
            background: #fff;
            color: #0f1f2e;
            font-size: 14px;
            z-index: 10001;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .3);
            display: flex;
            flex-direction: column;
            opacity: 0;
            visibility: hidden;
            transform: translate(-50%, -48%) scale(.97);
            transition: opacity .2s, transform .2s, visibility .2s;
        }

        .drawer.open {
            opacity: 1;
            visibility: visible;
            transform: translate(-50%, -50%);
        }

        .drawer * {
            box-sizing: border-box;
        }

        .dr-head {
            padding: 18px 22px;
            background: #12303f;
            color: #fff;
            display: flex;
            justify-content: space-between;
            gap: 12px;
        }

        .dr-head h3 {
            margin: 0;
            font-size: 18px;
        }

        .dr-head p {
            margin: 4px 0 0;
            color: #9fc1d1;
            font-size: 13px;
        }

        .dr-close {
            border: 0;
            background: rgba(255, 255, 255, .12);
            color: #fff;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            font-size: 18px;
            cursor: pointer;
            flex: none;
        }

        .dr-body {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            padding: 18px 22px 30px;
        }

        .dr-badges {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }

        .drawer .badge,
        .drawer .badge-status,
        .drawer .status-badge {
            padding: 6px 12px;
            font-size: 12.5px;
            min-width: 0;
            box-shadow: none;
        }

        .dr-sec {
            font-size: 15px;
            font-weight: 800;
            margin: 20px 0 10px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px 16px;
        }

        .sec {
            padding: 14px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .sec:first-child {
            padding-top: 0;
        }

        .sec:last-child {
            border-bottom: 0;
        }

        .sec .dr-sec {
            margin: 0 0 10px;
        }

        .note {
            margin-top: 10px;
            background: #fef3c7;
            color: #92400e;
            padding: 8px 10px;
            border-radius: 8px;
        }

        .drawer .load {
            width: 100%;
            border-collapse: collapse;
        }

        .drawer .load th,
        .drawer .load td {
            background: none;
            color: #0f1f2e;
            border: 0;
            border-bottom: 1px solid #f1f5f9;
            padding: 7px 0;
            font-size: 14px;
            text-align: right;
        }

        .drawer .load thead th {
            color: #64748b;
            font-size: 12px;
            font-weight: 400;
        }

        .drawer .load th:first-child {
            text-align: left;
        }

        .drawer .load td {
            font-weight: 600;
        }

        .drawer span[class*="badge"] {
            color: #fff !important;
            padding: 4px 10px;
        }

        .drawer span.bg-warning,
        .drawer span.badge-warning,
        .drawer span.badge-yellow {
            background: #d97706 !important;
        }

        @media (max-width: 560px) {
            .info-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        .info-grid>div>span {
            display: block;
            font-size: 12px;
            color: #64748b;
        }

        .info-grid b {
            font-weight: 600;
        }
        .info-grid b.hl,
.do-sum b {
    font-weight: 800;
    font-size: 16px;
    color: #020617;
}

        .do-sum {
            color: #475569;
            margin-bottom: 10px;
        }

        .do-card {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 10px;
        }

        .do-top {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 10px;
            font-weight: 800;
        }
    </style>

    <div class="drawer-mask" id="drawerMask"></div>
    <aside class="drawer" id="drawer" aria-hidden="true">
        <div class="dr-head">
            <div>
                <h3 id="drTitle">Shipment</h3>
                <p id="drSub"></p>
            </div>
            <button type="button" class="dr-close" id="drClose" aria-label="Tutup">✕</button>
        </div>
        <div class="dr-body" id="drBody"></div>
    </aside>

    <script>
        $(function() {
            const esc = s => String(s == null ? '-' : s).replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));
            const has = v => !!v && v !== '-';
            // badge dari controller yang isinya cuma "-" tidak perlu ditampilkan
            const badge = b => b && $('<div>').html(b).text().trim() !== '-' ? b : '';
            let request = null;

            function openDrawer(d, shipment, tujuan) {
                $('#drTitle').text('Shipment ' + (shipment || '-'));
                $('#drSub').text(tujuan + (d.area ? ' · ' + d.area : ''));

                // _badge dan CR dikirim controller sebagai HTML, jadi tidak di-escape
                const val = v => has(v) || v === 0 ? v : '-';
              const grid = items => '<div class="info-grid">' + items.map(([label, v, tebal]) =>
    '<div><span>' + label + '</span><b' + (tebal ? ' class="hl"' : '') + '>' + val(v) + '</b></div>').join('') + '</div>';
                const section = (title, body) => '<section class="sec"><div class="dr-sec">' + title + '</div>' + body + '</section>';
                const row = (label, ...cells) => '<tr><th>' + label + '</th>' + cells.map(v => '<td>' + val(v) + '</td>').join('') + '</tr>';

                $('#drBody').html(
                    section('Status', grid([
                        ['Status alert', badge(d.status_alert_badge)],
                        ['Optimal per shipment', badge(d.pengiriman_optimal_badge)],
                        ['Optimal per customer', badge(d.pengiriman_optimal_customer_badge)]
                    ]) + (has(d.reason_optimal) ? '<div class="note">Alasan tidak optimal: ' + d.reason_optimal + '</div>' : '')) +

section('Tujuan dan rute', grid([
    ['Area', d.area, true],
    ['Kota', d.kota, true],
    ['Pulau', d.pulau],
    ['Route', d.route, true],
    ['Via kirim', d.via_kirim],
    ['Lead time', d.transport_lead_time],
    ['Rencana kirim', d.rencana_kirim_fmt, true]
])) +

                    section('Armada dan tim', grid([
                        ['Mobil', d.mobil],
                        ['Ekspedisi', d.ekpedisi],
                        ['Kategori', badge(d.kategori_ekspedisi_badge)],
                        ['Planner', d.planner],
                        ['PIC monitoring', d.pic_monitoring]
                    ])) +

                    section('Isi muatan (qty ' + val(d.total_do_qty_car) + ')',
                        '<table class="load"><thead><tr><th></th><th>Kapasitas mobil</th><th>Total muatan</th><th>Terisi</th></tr></thead><tbody>' +
                        row('Kubik', d.kubikasi_fmt, d.total_kubik_fmt, d.hasil_kubik_fmt) +
                        row('Tonase', d.tonase_fmt, d.total_tonase_fmt, d.hasil_tonase_fmt) +
                        '</tbody></table>') +

                    section('Biaya', grid([
                        ['Nilai muatan', d.nilai_muatan_fmt, true],
                        ['Biaya kirim', d.biaya_kirim_fmt, true],
                        ['CR tujuan ini', d.cr_fmt, true],
                        ['CR shipment', d.cr_shipment_fmt, true]
                    ])) +

                    section('Barang yang dikirim (per DO)', '<div id="drDO">Memuat rincian...</div>')
                ).scrollTop(0);

                $('#drawerMask').addClass('open');
                $('#drawer').addClass('open').attr('aria-hidden', 'false');
            }

            function loadDetail(shipment, tujuan) {
                if (request) request.abort(); // cegah hasil klik sebelumnya menimpa

                request = $.get("{{ route('logistik.detail') }}", {
                    no_shipment: shipment,
                    tujuan: tujuan
                }).done(function(res) {
                    if (!res.data.length) return $('#drDO').text('Tidak ada rincian.');

                  const item = (label, v, tebal) => '<div><span>' + label + '</span><b' + (tebal ? ' class="hl"' : '') + '>' + esc(v || '-') + '</b></div>';
                    let total = 0;
                    const cards = res.data.map(r => {
                        total += Number(r.kirim_kontribusi_raw) || 0;
                        return '<div class="do-card">' +
                            '<div class="do-top"><span>DO ' + esc(r.no_do) + '</span><span>Qty ' + esc(r.qty) + '</span></div>' +
                            '<div class="info-grid">' +
                            item('Nomor Sales Order', r.sales_document) +
                            item('Nomor PO pelanggan', r.customer_reference) +
                            item('PO berlaku sampai', r.contract_end_date) +
                 item('Nilai barang', r.nilai_muatan, true) +
item('Biaya kirim untuk DO ini', r.kirim_kontribusi, true) +
item('Kubik / Tonase', (r.total_kubik || '-') + ' / ' + (r.total_tonase || '-'), true) +
                            '</div></div>';
                    }).join('');

$('#drDO').html(
    '<div class="do-sum"><b>' + res.data.length + ' DO</b> di tujuan ini, total biaya kirim <b>Rp ' +
    Math.round(total).toLocaleString('id-ID') + '</b></div>' + cards
);
                }).fail(function(xhr, status) {
                    if (status !== 'abort') $('#drDO').text('Gagal memuat rincian DO.');
                });
            }

            $(document).on('click', '#tableLogistik .btn-tujuan', function(e) {
                e.preventDefault();
                const $a = $(this);
                const d = $('#tableLogistik').DataTable().row($a.closest('tr')).data();
                if (!d) return;

                // ambil dari atribut data-, BUKAN dari teks link (teksnya ikut berisi "2 DO")
                const shipment = $a.data('shipment');
                const tujuan = String($a.data('tujuan'));

                openDrawer(d, shipment, tujuan);
                loadDetail(shipment, tujuan);
            });

            function closeDrawer() {
                $('#drawerMask').removeClass('open');
                $('#drawer').removeClass('open').attr('aria-hidden', 'true');
            }

            $('#drClose, #drawerMask').on('click', closeDrawer);
            $(document).on('keydown', e => {
                if (e.key === 'Escape') closeDrawer();
            });
        });
    </script>

</body>

</html>