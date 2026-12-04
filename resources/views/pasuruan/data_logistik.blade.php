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

        /* ================= CONTAINER ================= */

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

        /* ================= CARD ================= */

        .card {
            background: #fff;
            padding: 20px;
            border-radius: 16px;
            overflow: auto;
            box-shadow: 0 4px 20px rgba(0, 0, 0, .08);
        }

        /* ================= TABLE ================= */

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 16px;
        }

        th {
            background: #03c03c;
            color: #fff;
            padding: 16px 14px;
            white-space: nowrap;
            font-size: 16px;
            font-weight: 600;
            text-align: center;
            border: 1px solid #dbeafe;
        }

        td {
            padding: 14px 12px;
            border: 1px solid #e2e8f0;
            white-space: nowrap;
            text-align: left;
            vertical-align: middle;
            font-size: 16px;
        }

        /* Zebra */

        tbody tr:nth-child(even) {
            background: #f8fafc;
        }

        tbody tr:hover {
            background: #dbeafe;
            transition: .2s;
        }

        /* ================= FILTER ================= */

        .filter-box {
            background: #fff;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, .08);
            margin-bottom: 20px;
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

        .filter-box button {
            padding: 13px 20px;
            background: #22c55e;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }

        .filter-box button:hover {
            background: #16a34a;
        }

        .filter-box a {
            padding: 13px 20px;
            background: #ef4444;
            color: white;
            border-radius: 10px;
            text-decoration: none;
            font-size: 16px;
            font-weight: 600;
        }

        .filter-box a:hover {
            background: #dc2626;
        }

        /* ================= IMPORT BOX ================= */

        .import-box {
            background: #fff;
            padding: 20px;
            border-radius: 16px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, .08);
            margin-bottom: 20px;
        }

        .import-box form {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }

        .import-box input[type=file] {
            padding: 13px;
            border: 2px dashed #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            font-size: 16px;
        }

        .import-box input[type=file]:hover {
            border-color: #2563eb;
        }

        .import-box button {
            padding: 13px 20px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
        }

        .import-box button:hover {
            transform: translateY(-2px);
        }

        /* ================= ARCHIVE / DELETE BUTTONS ================= */

        .action-bar {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin: 20px 0;
            align-items: center;
        }

        .archive-btn {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: .3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        }

        .archive-btn:hover {
            transform: translateY(-2px);
            background: linear-gradient(135deg, #1d4ed8, #1e40af);
            box-shadow: 0 8px 18px rgba(37, 99, 235, 0.35);
        }

        .archive-btn:active {
            transform: scale(0.98);
        }

        .delete-btn {
            background: linear-gradient(135deg, #dc2626, #ef4444);
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.25);
        }

        .delete-btn:hover {
            background: linear-gradient(135deg, #b91c1c, #dc2626);
            box-shadow: 0 8px 18px rgba(220, 38, 38, 0.35);
        }

        .filter-info-badge {
            font-size: 14px;
            font-weight: 600;
            color: #475569;
            background: #f1f5f9;
            border: 1px dashed #cbd5e1;
            padding: 10px 16px;
            border-radius: 10px;
        }

        .btn-tujuan {
            color: #2563eb;
            font-weight: 600;
            text-decoration: none;
        }

        .btn-tujuan:hover {
            text-decoration: underline;
        }

        /* ================= BADGE ================= */

        .badge {
            padding: 9px 16px;
            border-radius: 20px;
            color: white;
            font-size: 15px;
            font-weight: 600;
            display: inline-block;
        }

        .green {
            background: #22c55e;
        }

        .red {
            background: #ef4444;
        }

        .gray {
            background: #64748b;
        }

        .orange {
            background: #f97316;
        }

        .blue {
            background: #2563eb;
        }

        .yellow {
            background: #facc15;
            color: #000;
        }

        .badge-mp {
            background: #16a34a;
        }

        .badge-cmd {
            background: #2563eb;
        }

        .badge-jess {
            background: #f59e0b;
        }

        .badge-default {
            background: #64748b;
        }

        .badge-green {
            background: #22c55e;
        }

        .badge-red {
            background: #ef4444;
        }

        .badge-gray {
            background: #64748b;
        }

        .badge-orange {
            background: #f97316;
        }

        .bg-success {
            background: #22c55e !important;
        }

        .bg-warning {
            background: #ef4444 !important;
            color: #ffffff !important;
        }

        .bg-secondary {
            background: #64748b !important;
        }

        /* ================= SMALL COLUMN ================= */

        .col-small {
            width: 110px !important;
            min-width: 110px !important;
            max-width: 130px !important;
            font-size: 15px;
            text-align: center;
        }

        /* ================= DATATABLE ================= */

        .dataTables_wrapper {
            font-size: 16px;
        }

        .dataTables_filter input {
            padding: 9px 14px !important;
            border-radius: 8px !important;
            font-size: 16px !important;
        }

        .dataTables_length select {
            padding: 7px 12px !important;
            font-size: 16px !important;
        }

        /* ================= RESPONSIVE ================= */

        @media(max-width:768px) {

            .container {
                margin-left: 0;
                padding: 15px;
            }

            h2 {
                font-size: 26px;
            }

            table {
                font-size: 15px;
            }

            th {
                font-size: 15px;
                padding: 12px;
            }

            td {
                font-size: 15px;
                padding: 10px;
            }

            .filter-box form,
            .import-box form {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-box input,
            .filter-box select,
            .filter-box button,
            .import-box button {
                width: 100%;
            }


            .action-bar {
                flex-direction: column;
                align-items: stretch;
            }

            .action-bar .archive-btn {
                width: 100%;
                justify-content: center;
            }
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 16px;
            border-radius: 999px;
            font-size: 15px;
            font-weight: 700;
            color: #fff;
            letter-spacing: .3px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .15);
        }

        /* Hijau */
        .badge-success {
            background: linear-gradient(135deg, #16a34a, #22c55e);
        }

        /* Kuning */
        .badge-warning {
            background: linear-gradient(135deg, #f59e0b, #fbbf24);
            color: #222;
        }

        /* Biru */
        .badge-info {
            background: linear-gradient(135deg, #2563eb, #3b82f6);
        }

        /* Merah */
        .badge-danger {
            background: linear-gradient(135deg, #dc2626, #ef4444);
        }

        /* Abu */
        .badge-secondary {
            background: linear-gradient(135deg, #00e5ff, #9ca3af);
        }

        .badge-green {
            background: #22c55e;
        }

        .badge-red {
            background: #ef4444;
        }

        .badge-gray {
            background: #6b7280;
        }

        .badge-orange {
            background: #f97316;
        }

        .badge.gray {
            background: #9ca3af;
        }

        .badge.blue {
            background: #3b82f6;
        }

        .badge.yellow {
            background: #facc15;
            color: #000;
        }

        .badge.orange {
            background: #f97316;
        }

        .badge.success {
            background: #028e31;
        }

        /* ================= DATATABLES XL ================= */

        .dataTables_wrapper {
            font-size: 16px !important;
        }

        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            font-size: 16px !important;
            font-weight: 500;
        }

        /* Show entries */
        .dataTables_length select {
            font-size: 16px !important;
            padding: 10px 14px !important;
            min-width: 90px;
            height: 42px;
        }

        /* Search box */
        .dataTables_filter input {
            font-size: 16px !important;
            padding: 10px 14px !important;
            min-width: 280px;
            height: 42px;
            border-radius: 10px !important;
        }

        /* Info text */
        .dataTables_info {
            font-size: 16px !important;
            padding-top: 15px !important;
        }

        /* Pagination */
        .dataTables_paginate .paginate_button {
            font-size: 15px !important;
            padding: 8px 14px !important;
            margin: 0 3px !important;
            border-radius: 8px !important;
        }

        /* Table font lebih besar */
        #tableLogistik td {
            font-size: 15px !important;
        }

        #tableLogistik th {
            font-size: 15px !important;
        }

        /* Badge ikut membesar */
        .badge,
        .badge-status {
            font-size: 14px !important;
            padding: 8px 12px !important;
        }

        /* Responsive */
        @media (min-width: 1600px) {

            .dataTables_wrapper {
                font-size: 17px !important;
            }

            #tableLogistik td {
                font-size: 16px !important;
            }

            #tableLogistik th {
                font-size: 16px !important;
            }

            .dataTables_filter input {
                min-width: 350px;
            }
        }

        .badge-green {
            background: #22c55e;
            color: white;
        }

        .badge-blue {
            background: #3b82f6;
            color: white;
        }

        .badge-orange {
            background: #f97316;
            color: white;
        }

        .badge-red {
            background: #ef4444;
            color: white;
        }

        .badge-purple {
            background: #8b5cf6;
            color: white;
        }

        .badge-pink {
            background: #ec4899;
            color: white;
        }

        .badge-cyan {
            background: #06b6d4;
            color: white;
        }

        .badge-yellow {
            background: #eab308;
            color: black;
        }

        .badge-status {
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-block;
        }

        .status-belum {
            background: #ef4444;
            color: white;
        }

        .status-perjalanan {
            background: #f59e0b;
            color: white;
        }

        .status-sudah {
            background: #22c55e;
            color: white;
        }

        .status-default {
            background: #64748b;
            color: white;
        }

        .status-badge {
            display: inline-block;
            padding: 8px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            text-align: center;
            line-height: 1.3;
            min-width: 170px;
            color: #fff;
        }

        .status-transit {
            background: #2563eb;
            /* Biru */
        }

        .status-unloading {
            background: #f59e0b;
            /* Orange */
            color: #fff;
        }

        .status-ontime {
            background: #16a34a;
            /* Hijau */
        }

        .status-delay {
            background: #dc2626;
            /* Merah */
        }

        .status-ontime {
            background: linear-gradient(135deg, #16a34a, #22c55e);
        }

        .status-delay {
            background: linear-gradient(135deg, #dc2626, #ef4444);
        }

        .status-wait {
            background: linear-gradient(135deg, #6b7280, #9ca3af);
        }

        .btn-export {
            display: inline-flex;
            align-items: center;
            gap: 8px;

            padding: 10px 18px;

            background: #198754;
            color: #fff !important;

            border: none;
            border-radius: 8px;

            font-size: 14px;
            font-weight: 600;

            text-decoration: none;
            cursor: pointer;

            transition: all .25s ease;
            box-shadow: 0 3px 10px rgba(25, 135, 84, .25);
        }

        .btn-export:hover {
            background: #157347;
            color: #fff !important;

            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(25, 135, 84, .35);
        }

        .btn-export:active {
            transform: scale(.98);
        }

        .btn-export i {
            font-size: 16px;
        }

        /* Loading overlay saat DataTables ambil data dari server */
        #tableLogistik_processing {
            background: rgba(255, 255, 255, .85) !important;
            color: #2563eb !important;
            font-weight: 700 !important;
            font-size: 16px !important;
            border-radius: 12px;
            padding: 14px 20px !important;
            box-shadow: 0 4px 20px rgba(0, 0, 0, .12);
        }

        /* ===== MULTI SELECT DROPDOWN (area) ===== */
        .ms-dd {
            position: relative;
            width: 220px;
            flex: 0 0 220px
        }

        .filter-box .ms-dd-btn {
            width: 100%;
            height: 46px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            background: #fff;
            color: #1e293b;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 0 16px;
            font-size: 16px;
            font-weight: 400;
            cursor: pointer
        }

        .filter-box .ms-dd-btn:hover {
            background: #fff;
            border-color: #3b82f6
        }

        .ms-dd-btn .ms-label {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap
        }

        .ms-dd.has-value .ms-dd-btn {
            border-color: #3b82f6;
            background: #eff6ff
        }

        .ms-dd.has-value .ms-label {
            font-weight: 600;
            color: #1e40af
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
            padding: 10px
        }

        .filter-box .ms-dd-panel .ms-search {
            width: 100%;
            box-sizing: border-box;
            min-width: 0;
            padding: 9px 12px;
            font-size: 15px;
            margin-bottom: 4px
        }

        .ms-dd-actions {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            margin: 6px 2px
        }

        .filter-box .ms-dd-actions a {
            background: none;
            padding: 0;
            border-radius: 0;
            font-size: 14px;
            color: #2563eb;
            font-weight: 600;
            text-decoration: none
        }

        .filter-box .ms-dd-actions a:hover {
            background: none;
            text-decoration: underline
        }

        .ms-dd-list {
            max-height: 260px;
            overflow-y: auto
        }

        .ms-dd-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px;
            margin: 0;
            font-size: 15px;
            cursor: pointer
        }

        .ms-dd-item:hover {
            background: #f1f5f9;
            border-radius: 6px
        }

        .filter-box .ms-dd-item input {
            width: auto;
            min-width: 0;
            margin: 0;
            padding: 0
        }

        .ms-empty {
            padding: 8px;
            font-size: 14px;
            color: #94a3b8;
            display: none
        }

        .tgl-lbl {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
            font-weight: 600;
            color: #475569
        }

        .tgl-lbl input {
            min-width: 170px
        }

        @media(max-width:768px) {
            .ms-dd {
                width: 100%;
                flex: 1 1 100%
            }

            .ms-dd-panel {
                width: 100%
            }
        }
    </style>

</head>

<body>

    @include('template.sidebar')

    <div class="container">

        <h2>📦 DATA LOGISTIK</h2>

        {{-- ================= NOTIFIKASI ================= --}}
        @if(session('success'))
        <div style="background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;padding:16px 20px;border-radius:12px;margin-bottom:20px;">
            ✅ {{ session('success') }}
        </div>
        @endif

        {{-- ===== CATATAN UPDATE (dari tombol Update Qty / PGI) ===== --}}
        @if(session('not_found_list'))
        <details style="background:#fffbeb;border:1px solid #fde68a;color:#92400e;padding:14px 20px;border-radius:12px;margin-bottom:20px;">
            <summary style="cursor:pointer;font-weight:600;">Catatan update ({{ count(session('not_found_list')) }})</summary>
            <div style="max-height:260px;overflow:auto;margin-top:8px;font-size:14px;">
                @foreach(session('not_found_list') as $n)
                <div>• {{ $n }}</div>
                @endforeach
            </div>
        </details>
        @endif

        @if(session('error') || session('import_error'))
        <div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:16px 20px;border-radius:12px;margin-bottom:20px;">
            ❌ {{ \Illuminate\Support\Str::limit(session('error') ?? session('import_error'), 300) }}
        </div>
        @endif

        {{-- ================= HASIL IMPORT ================= --}}
        @if($r = session('import_result'))
        <div style="background:#fff;border-radius:16px;padding:20px;margin-bottom:20px;box-shadow:0 4px 16px rgba(0,0,0,.08);
            border-left:6px solid {{ ($r['failed'] ?? 0) > 0 ? '#f59e0b' : '#16a34a' }};">

            <div style="font-size:20px;font-weight:700;margin-bottom:12px;">
                {{ ($r['failed'] ?? 0) > 0 ? '⚠️ Import selesai, sebagian gagal' : '✅ Import berhasil' }}
            </div>

            <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:12px;">
                <span class="badge green">✅ {{ number_format($r['success'] ?? 0) }} data berhasil</span>
                <span class="badge blue">➕ {{ number_format($r['inserted'] ?? 0) }} baru</span>
                <span class="badge orange">🔄 {{ number_format($r['updated'] ?? 0) }} diperbarui</span>
                <span class="badge gray">🟰 {{ number_format($r['unchanged'] ?? 0) }} tidak berubah</span>
                <span class="badge gray">⏭ {{ number_format($r['skipped'] ?? 0) }} dilewati</span>
                @if(($r['failed'] ?? 0) > 0)
                <span class="badge red">❌ {{ number_format($r['failed']) }} gagal</span>
                @endif
            </div>

            <div style="font-size:14px;color:#64748b;">
                Dilewati = No Shipment kosong.<br>
                Tidak berubah = DO sudah ada dan datanya sama persis dengan Excel.
            </div>

            @if(!empty($r['skipped_rows']))
            <details style="margin-top:14px;">
                <summary style="font-weight:600;color:#64748b;cursor:pointer;">
                    Baris yang dilewati ({{ count($r['skipped_rows']) }}{{ ($r['skipped'] ?? 0) > count($r['skipped_rows']) ? ' dari ' . $r['skipped'] : '' }})
                </summary>
                <div style="max-height:260px;overflow:auto;margin-top:6px;">
                    <table style="font-size:14px;">
                        <thead>
                            <tr>
                                <th>No Shipment (raw)</th>
                                <th>Tujuan</th>
                                <th>Sales Document</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($r['skipped_rows'] as $s)
                            <tr>
                                <td>{{ $s['no_shipment_raw'] ?? '-' }}</td>
                                <td>{{ $s['tujuan'] ?? '-' }}</td>
                                <td>{{ $s['sales_document'] ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
            @endif

            @if(($r['failed'] ?? 0) > 0)
            <div style="margin-top:14px;font-weight:600;color:#dc2626;">Baris yang gagal:</div>
            <div style="max-height:260px;overflow:auto;margin-top:6px;">
                <table style="font-size:14px;">
                    <thead>
                        <tr>
                            <th>No Shipment</th>
                            <th>Tujuan</th>
                            <th>Alasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($r['failed_list'] as $f)
                        <tr>
                            <td>{{ $f['no_shipment'] }}</td>
                            <td>{{ $f['tujuan'] }}</td>
                            <td style="white-space:normal;">{{ \Illuminate\Support\Str::limit($f['error'], 160) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($r['failed'] > count($r['failed_list']))
            <div style="font-size:13px;color:#64748b;margin-top:6px;">
                Menampilkan {{ count($r['failed_list']) }} dari {{ $r['failed'] }} baris gagal. Selengkapnya ada di log.
            </div>
            @endif
            @endif

            @if(!empty($r['unmatched_tujuan']))
            <div style="margin-top:12px;color:#b45309;">
                ⚠️ Tujuan tidak ada di master tujuan: <b>{{ implode(', ', $r['unmatched_tujuan']) }}</b>
            </div>
            @endif

            @if(!empty($r['no_lead_time']))
            <div style="margin-top:8px;color:#b45309;">
                ⚠️ Lead time tidak ditemukan (estimasi tiba tidak dihitung): <b>{{ implode(', ', $r['no_lead_time']) }}</b>
            </div>
            @endif

            @if(!empty($r['biaya_conflict']))
            <div style="margin-top:8px;color:#b45309;">
                ⚠️ Biaya kirim di Excel beda-beda dalam 1 shipment (dipakai baris pertama): <b>{{ implode(', ', $r['biaya_conflict']) }}</b>
            </div>
            @endif

            @if(!empty($r['ignored_headers']))
            <details style="margin-top:8px;color:#64748b;">
                <summary>Header Excel yang diabaikan ({{ count($r['ignored_headers']) }})</summary>
                {{ implode(', ', $r['ignored_headers']) }}
            </details>
            @endif
        </div>
        @endif

        <div class="import-box">
            <form action="{{ route('pasuruan.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="file" name="file" required accept=".xlsx,.xls,.csv">
                <button type="submit">📤 Import Excel</button>
            </form>

            <form action="{{ route('pasuruan.updateQtyPgi') }}" method="POST" enctype="multipart/form-data" style="margin-top:12px;">
                @csrf
                <input type="file" name="file" required accept=".xlsx,.xls,.csv">
                <button type="submit" style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                    🔄 Update Qty / PGI / Kubik-Tonase
                </button>
            </form>
        </div>
        <a href="#" id="btnExportExcel" class="btn-export" data-mode="">
            <i class="fa-solid fa-file-excel"></i> Export Data (cepat)
        </a>
        <a href="#" id="btnExportLaporan" class="btn-export" data-mode="laporan">
            <i class="fa-solid fa-chart-column"></i> Laporan + Dashboard + Slicer
        </a>
        <!-- ================= ARCHIVE / HAPUS SESUAI FILTER ================= -->
        <div class="action-bar">
            <button type="button" id="btnArchiveFiltered" class="archive-btn">
                📦 Archive Sesuai Filter
            </button>
            <button type="button" id="btnDeleteFiltered" class="archive-btn delete-btn">
                🗑️ Hapus Sesuai Filter
            </button>
            <span id="filterInfoBadge" class="filter-info-badge">Tanpa filter aktif (akan berlaku ke SEMUA data)</span>
        </div>
        <form id="archiveFilteredForm" action="{{ route('pasuruan.archiveFiltered') }}" method="POST" style="display:none;">
            @csrf
        </form>
        <form id="deleteFilteredForm" action="{{ route('pasuruan.deleteFiltered') }}" method="POST" style="display:none;">
            @csrf
            @method('DELETE')
        </form>

        <form id="deleteFilteredForm" action="{{ route('pasuruan.deleteFiltered') }}" method="POST" style="display:none;">
            @csrf
            @method('DELETE')
            <input type="hidden" name="planner" id="deletePlanner">
            <input type="hidden" name="area" id="deleteArea">
            <input type="hidden" name="date" id="deleteDate">
            <input type="hidden" name="month" id="deleteMonth">
            <input type="hidden" name="year" id="deleteYear">
            <input type="hidden" name="search" id="deleteSearch">
            <input type="hidden" name="dist_channel" id="deleteDist"> <!-- BARU -->
            <input type="hidden" name="pulau" id="deletePulau">
        </form>
        <div class="filter-box">
            <form id="filterForm" onsubmit="return false;">

                <select id="filterPlanner" name="planner">
                    <option value="">Semua Planner</option>
                    @foreach($planners as $p)
                    <option value="{{ $p }}">{{ $p }}</option>
                    @endforeach
                </select>

                <!-- AREA MULTI SELECT -->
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
                    <span id="lblSampai">Sampai</span>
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
                        <th>CR</th>
                        <th>CR Shipment</th>
                        <th>Kubikasi </th>
                        <th>Tonase</th>
                        <th>Total Kubik</th>
                        <th>Total Tonase</th>
                        <th>Hasil Kubik</th>
                        <th>Hasil Tonase</th>
                        <th>Pengiriman Optimal</th>
                        <th>Reason Pengiriman Optimal</th> <!-- BARU -->
                        <th>Kategori Ekspedisi</th>
                     <th>Ekspedisi</th>
<th>Nama Driver</th>   <!-- BARU -->
<th>No Pol</th>        <!-- BARU -->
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
<th>Biaya Kuli</th>         <!-- BARU -->
<th>Total Biaya Kuli</th>   <!-- BARU -->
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
                    </tr>
                </thead>

                <tbody>
                    <!-- Data diisi otomatis oleh DataTables via AJAX (server-side) -->
                </tbody>

            </table>
        </div>

    </div>

    <script>
        $(document).ready(function() {

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            const initial = @json($activeFilters);

            if (/^\d{4}-\d{2}$/.test(initial.month || '')) {
                initial.year = initial.year || initial.month.substring(0, 4);
                initial.month = String(parseInt(initial.month.substring(5, 7), 10));
            }

            // ===== AREA MULTI-SELECT =====
            function getAreas() {
                return $('#filterArea .ms-chk:checked').map(function() {
                    return this.value;
                }).get();
            }

            function updateLabel(dd) {
                var vals = getAreas(),
                    label = dd.attr('data-default');
                if (vals.length === 1 || vals.length === 2) label = vals.join(', ');
                else if (vals.length > 2) label = vals.length + ' dipilih';
                dd.find('.ms-label').text(label);
                dd.toggleClass('has-value', vals.length > 0);
            }

            function toggleBasis() {
                var basis = $('#filterTglBasis').val();
                var isPeriode = basis === 'periode_shipment_pasuruan';
                $('.basis-periode').toggle(isPeriode); // dropdown periode hanya untuk basis periode
                $('#lblDari').text(isPeriode ? 'Tgl Shipment Dari' :
                    $('#filterTglBasis option:selected').text() + ' Dari');
            }

            var reloadTimer;

            function reloadDebounced() {
                clearTimeout(reloadTimer);
                reloadTimer = setTimeout(function() {
                    table.ajax.reload();
                    updateFilterInfoBadge();
                }, 400);
            }

            (function initAreaDropdown() {
                var dd = $('#filterArea'),
                    panel = dd.find('.ms-dd-panel'),
                    search = dd.find('.ms-search'),
                    empty = dd.find('.ms-empty');

                dd.find('.ms-dd-btn').on('click', function(e) {
                    e.stopPropagation();
                    var willOpen = panel.is(':hidden');
                    panel.toggle(willOpen);
                    if (willOpen) search.trigger('focus');
                });
                panel.on('click', function(e) {
                    e.stopPropagation();
                });
                $(document).on('click', function() {
                    panel.hide();
                });

                search.on('input', function() {
                    var q = this.value.toLowerCase().trim(),
                        shown = 0;
                    dd.find('.ms-dd-item').each(function() {
                        var ok = $(this).text().toLowerCase().indexOf(q) !== -1;
                        $(this).toggle(ok);
                        if (ok) shown++;
                    });
                    empty.toggle(shown === 0);
                });

                dd.find('.ms-chk').on('change', function() {
                    updateLabel(dd);
                    reloadDebounced();
                });

                dd.find('.ms-all').on('click', function(e) {
                    e.preventDefault();
                    dd.find('.ms-dd-item:visible .ms-chk').prop('checked', true);
                    updateLabel(dd);
                    reloadDebounced();
                });
                dd.find('.ms-clear').on('click', function(e) {
                    e.preventDefault();
                    dd.find('.ms-chk').prop('checked', false);
                    updateLabel(dd);
                    reloadDebounced();
                });
            })();

            // ===== NILAI AWAL (dari link dashboard / query string) =====
            const initAreas = [].concat(initial.area || []).filter(Boolean);
            $('#filterArea .ms-chk').each(function() {
                this.checked = initAreas.includes(this.value);
            });
            updateLabel($('#filterArea'));

            $('#filterTglBasis').val(initial.tgl_basis || 'periode_shipment_pasuruan');
            if (!$('#filterTglBasis').val()) $('#filterTglBasis').val('periode_shipment_pasuruan');
            $('#filterTglBasis').val(initial.tgl_basis || 'periode_shipment_pasuruan');
            if (!$('#filterTglBasis').val()) $('#filterTglBasis').val('periode_shipment_pasuruan');
            toggleBasis();
            $('#filterPeriode').val([].concat(initial.periode || [])[0] ||
                '');
            $('#filterDateFrom').val(initial.date_from || initial.date || '');
            $('#filterDateTo').val(initial.date_to || initial.date || '');
            $('#filterMonth').val(initial.month || '');
            $('#filterYear').val(initial.year || '');
            let table = $('#tableLogistik').DataTable({
                processing: true,
                serverSide: true,
                scrollX: true,
                pageLength: 10,
                lengthMenu: [10, 25, 50, 100],
                autoWidth: false,
                order: [
                    [0, 'desc']
                ],

                ajax: {
                    url: "{{ route('pasuruan.dataLogistikAjax') }}",
                    type: 'POST',
                    data: function(d) {
                        d.planner = $('#filterPlanner').val();
                        d.area = getAreas(); // dikirim sebagai area[]
                        d.tgl_basis = $('#filterTglBasis').val();
                        d.periode = $('#filterPeriode').val();
                        d.date_from = $('#filterDateFrom').val();
                        d.date_to = $('#filterDateTo').val();
                        d.month = $('#filterMonth').val();
                        d.year = $('#filterYear').val();
                        d.dist_channel = initial.dist_channel || '';
                        d.pulau = initial.pulau || '';
                    }
                },

                // Urutan kolom di bawah ini HARUS SAMA PERSIS dengan urutan <th> di atas,
                // dan HARUS SAMA PERSIS dengan urutan key yang dikembalikan controller
                // (PasuruanController::dataLogistikAjaxPasuruan -> $data->map(...)).
                columns: [{
                        data: 'tanggal_naik_fmt'
                    },
                    {
                        data: 'rencana_kirim_fmt'
                    },
                    {
                        data: 'lead_time'
                    },
                    {
                        data: 'planner'
                    },
                    {
                        data: 'no_shipment'
                    },
                    {
                        data: 'posisi_mobil_badge'
                    },
                    {
                        data: 'dist_channel_badge'
                    },
                    {
                        data: 'tujuan_html'
                    },
                    {
                        data: 'area'
                    },
                    {
                        data: 'kota'
                    },
                    {
                        data: 'ketersediaan_badge'
                    },
                    {
                        data: 'mobil'
                    },
                    {
                        data: 'delivery_qty'
                    },
                    {
                        data: 'nilai_muatan_fmt'
                    },
                    {
                        data: 'biaya_kirim_fmt'
                    },
                    {
                        data: 'cr_fmt'
                    },
                    {
                        data: 'cr_shipment_fmt',
                        orderable: false
                    },
                    {
                        data: 'kubikasi_pasuruan'
                    },
                    {
                        data: 'tonase_pasuruan'
                    },
                    {
                        data: 'total_kubik_fmt'
                    },
                    {
                        data: 'total_tonase_fmt'
                    },
                    {
                        data: 'hasil_kubik_fmt'
                    },
                    {
                        data: 'hasil_tonase_fmt'
                    },
                    {
                        data: 'pengiriman_optimal_badge'
                    },
                    {
                        data: 'reason_optimal'
                    },
                    {
                        data: 'kategori_ekspedisi_badge'
                    },
                    {
                        data: 'ekspedisi'
                    },
                    { data: 'nama_driver' },   // BARU
{ data: 'no_pol' },        // BARU
                    {
                        data: 'tanggal_dpt_fmt'
                    },
                    {
                        data: 'lama_pencarian'
                    },
                    {
                        data: 'sla_dapat_mobil_badge'
                    },
                    {
                        data: 'planning_loading_fmt'
                    },
                    {
                        data: 'tiba_gudang_fmt'
                    },
                    {
                        data: 'keluar_gudang_fmt'
                    },
                    {
                        data: 'planning_loading_puntir_fmt'
                    },
                    {
                        data: 'tiba_gudang_puntir_fmt'
                    },
                    {
                        data: 'keluar_gudang_puntir_fmt'
                    },
                    {
                        data: 'pic_monitoring'
                    },
                    {
                        data: 'nama_kapal'
                    },
                    {
                        data: 'etd'
                    },
                    {
                        data: 'eta'
                    },
                    {
                        data: 'alert_badge'
                    },
                    {
                        data: 'urutan_bongkar'
                    },
                    {
                        data: 'actual_delivery_qty'
                    },
                    {
                        data: 'selisih_qty_badge'
                    },
                    {
                        data: 'reason_selisih_qty'
                    },
                    { data: 'biaya_kuli_fmt' },         // BARU
{ data: 'total_biaya_kuli_fmt' },   // BARU
                    {
                        data: 'act_pgi_fmt'
                    },
                    {
                        data: 'atd_fmt'
                    },
                    {
                        data: 'ata_fmt'
                    },
                    {
                        data: 'estimasi_fmt'
                    },
                    {
                        data: 'tiba_fmt'
                    },
                    {
                        data: 'lama_perjalanan'
                    },
                    {
                        data: 'sla_tiba_badge'
                    },
                    {
                        data: 'bongkar_fmt'
                    },
                    {
                        data: 'status_bongkar_badge'
                    },
                    {
                        data: 'overstay_badge'
                    },
                    {
                        data: 'sla_bongkar_badge'
                    },
                    {
                        data: 'reason_tiba'
                    },
                    {
                        data: 'reason_bongkar'
                    },
                    {
                        data: 'status_akhir_badge'
                    },
                    {
                        data: 'status_alert_badge'
                    },
                    {
                        data: 'remarks'
                    },
                    {
                        data: 'route'
                    },
                    {
                        data: 'shipping_point'
                    },
                    {
                        data: 'pulau'
                    },
                    {
                        data: 'via_kirim'
                    },
                    // HAPUS: customer_reference, sales_document, contract_end_date_fmt, no_do

                    {
                        data: 'kirim_kontribusi_fmt'
                    },
                    {
                        data: 'pengiriman_optimal_customer_badge'
                    },
                    {
                        data: 'reason_optimal_customer'
                    },
                ],

                language: {
                    processing: "Memuat data...",
                    emptyTable: "Tidak ada data",
                    zeroRecords: "Data tidak ditemukan",
                    search: "Cari:",
                    lengthMenu: "Tampilkan _MENU_ baris",
                    info: "Menampilkan _START_ - _END_ dari _TOTAL_ baris",
                    infoEmpty: "Menampilkan 0 baris",
                    infoFiltered: "(disaring dari _MAX_ total baris)",
                    paginate: {
                        first: "Awal",
                        last: "Akhir",
                        next: "Berikutnya",
                        previous: "Sebelumnya"
                    }
                }


                // CATATAN: drawCallback penghitung CR (2-pass parsing DOM) SUDAH
                // DIHAPUS. CR sekarang dihitung di server (kolom cr_fmt) dan
                // di-cache 5 menit lewat Cache::remember('pasuruan_shipment_agg', ...)
                // di PasuruanController, jadi tidak perlu dihitung ulang di browser
                // tiap kali table di-draw / ganti halaman / filter.
            });
            // filter dari link dashboard (query string)

            function esc(s) {
                return String(s ?? '-').replace(/[&<>"']/g, c => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    '"': '&quot;',
                    "'": '&#39;'
                } [c]));
            }

            function buildDetail(rows) {
                if (!rows.length) return '<div style="padding:10px">Tidak ada rincian.</div>';

                var total = 0;
                var h = '<table style="margin:8px 0 8px 40px;width:auto;background:#fff">' +
                    '<thead><tr>' +
                    '<th>Sales Document</th><th>Customer Reference</th><th>Contract End Date</th>' +
                    '<th>No DO</th>' +
                    '<th>Qty</th><th>Nilai Muatan</th><th>Kirim Kontribusi</th>' +
                    '<th>Total Kubik</th><th>Total Tonase</th>' +
                    '</tr></thead><tbody>';

                rows.forEach(function(r) {
                    total += Number(r.kirim_kontribusi_raw) || 0;
                    h += '<tr>' +
                        '<td>' + esc(r.sales_document) + '</td>' +
                        '<td>' + esc(r.customer_reference) + '</td>' +
                        '<td>' + esc(r.contract_end_date) + '</td>' +
                        '<td>' + esc(r.no_do) + '</td>' +
                        '<td>' + esc(r.qty) + '</td>' +
                        '<td>' + esc(r.nilai_muatan) + '</td>' +
                        '<td>' + esc(r.kirim_kontribusi) + '</td>' +
                        '<td>' + esc(r.total_kubik) + '</td>' +
                        '<td>' + esc(r.total_tonase) + '</td>' +
                        '</tr>';
                });

                h += '<tr style="font-weight:700;background:#f1f5f9">' +
                    '<td colspan="7" style="text-align:right">Total Kirim Kontribusi</td>' +
                    '<td>Rp ' + Math.round(total).toLocaleString('id-ID') + '</td>' +
                    '<td colspan="2"></td></tr>';

                return h + '</tbody></table>';
            }
            $('#tableLogistik tbody').on('click', '.btn-tujuan', function(e) {
                e.preventDefault();
                var $a = $(this),
                    tr = $a.closest('tr'),
                    row = table.row(tr);

                if (row.child.isShown()) {
                    row.child.hide();
                    $a.html($a.html().replace('▼', '▶'));
                    return;
                }

                row.child('<div style="padding:10px">Memuat rincian...</div>').show();
                $a.html($a.html().replace('▶', '▼'));

                $.get("{{ route('pasuruan.detail') }}", {
                    no_shipment: $a.data('shipment'),
                    tujuan: $a.data('tujuan')
                }).done(function(res) {
                    row.child(buildDetail(res.data)).show();
                }).fail(function() {
                    row.child('<div style="padding:10px;color:#dc2626">Gagal memuat rincian.</div>').show();
                });
            });

            // ==========================================
            // ==========================================
            // ===== HELPER FILTER AKTIF =====
            function getActiveFilters() {
                return {
                    area: getAreas(),
                    periode: $('#filterPeriode').val() || '',
                    date_from: $('#filterDateFrom').val() || '',
                    planner: $('#filterPlanner').val() || '',
                    date_to: $('#filterDateTo').val() || '',
                    month: $('#filterMonth').val() || '',
                    year: $('#filterYear').val() || '',
                    dist_channel: initial.dist_channel || '',
                    pulau: initial.pulau || '',
                    search: table.search() || ''
                };
            }

            function hasActiveFilter(f) {
                return !!(f.area.length || f.periode || f.date_from || f.date_to || f.month || f.planner ||
                    f.year || f.dist_channel || f.pulau || f.search);
            }

            function describeFilter(f) {
                var p = [];
                if (f.area.length) p.push('Area: ' + f.area.join(', '));
                if (f.periode) p.push('Periode: ' + f.periode);
                if (f.planner) p.push('Planner: ' + f.planner);
                if (f.date_from || f.date_to) {
                    var b = $('#filterTglBasis').val() === 'periode_shipment_pasuruan' ?
                        'Tgl Shipment' :
                        $('#filterTglBasis option:selected').text();
                    p.push(b + ': ' + (f.date_from || '…') + ' s/d ' + (f.date_to || '…'));
                }
                if (f.month) p.push('Bulan: ' + f.month);
                if (f.year) p.push('Tahun: ' + f.year);
                if (f.dist_channel) p.push('Dist. channel: ' + f.dist_channel);
                if (f.pulau) p.push('Pulau: ' + f.pulau);
                if (f.search) p.push('Pencarian: "' + f.search + '"');
                return p.length ? p.join(', ') : 'Tanpa filter (SEMUA DATA)';
            }

            function updateFilterInfoBadge() {
                var f = getActiveFilters();
                $('#filterInfoBadge').text(
                    hasActiveFilter(f) ?
                    'Filter aktif -> ' + describeFilter(f) :
                    'Tanpa filter aktif (akan berlaku ke SEMUA data)'
                );
            }

            // parameter filter yang sama untuk export, archive, dan hapus
            function buildParams() {
                var p = [];
                getAreas().forEach(function(a) {
                    p.push(['area[]', a]);
                });

                function add(k, v) {
                    if (v) p.push([k, v]);
                }
                add('tgl_basis', $('#filterTglBasis').val());
                add('periode[]', $('#filterPeriode').val());
                add('planner', $('#filterPlanner').val());
                add('date_from', $('#filterDateFrom').val());
                add('date_to', $('#filterDateTo').val());
                add('month', $('#filterMonth').val());
                add('year', $('#filterYear').val());
                add('search', table.search());
                add('dist_channel', initial.dist_channel);
                add('pulau', initial.pulau);
                return p;
            }

            function submitFilterForm(sel) {
                var $f = $(sel);
                $f.find('input.dyn').remove();
                buildParams().forEach(function(kv) {
                    $f.append($('<input type="hidden" class="dyn">').attr('name', kv[0]).val(kv[1]));
                });
                $f.trigger('submit');
            }

            // ===== EVENT FILTER =====
            $('#filterTglBasis').on('change', function() {
                $('#filterDateFrom, #filterDateTo').val('');
                if ($(this).val() !== 'periode_shipment_pasuruan') {
                    $('#filterPeriode').val('');
                }
                toggleBasis();
                table.ajax.reload();
                updateFilterInfoBadge();
            });

            $('#filterPlanner, #filterPeriode, #filterDateFrom, #filterDateTo, #filterMonth, #filterYear')
                .on('change', function() {
                    table.ajax.reload();
                    updateFilterInfoBadge();
                });

            table.on('search.dt', updateFilterInfoBadge);

            $('#btnResetFilter').on('click', function(e) {
                e.preventDefault();
                $('#filterForm')[0].reset();

                toggleBasis();
                $('#filterArea .ms-search').val('').trigger('input');
                updateLabel($('#filterArea'));
                initial.dist_channel = '';
                initial.pulau = '';
                table.search('');
                table.ajax.reload();
                updateFilterInfoBadge();
            });

            updateFilterInfoBadge();

            // ===== ARCHIVE SESUAI FILTER =====
            $('#btnArchiveFiltered').on('click', function() {
                var f = getActiveFilters();
                var msg = hasActiveFilter(f) ?
                    'Arsipkan data dengan filter berikut ke Storage?\n\n' + describeFilter(f) :
                    'Tidak ada filter aktif. Ini akan mengarsipkan SEMUA data ke Storage. Lanjutkan?';
                if (!confirm(msg)) return;
                submitFilterForm('#archiveFilteredForm');
            });

            // ===== HAPUS SESUAI FILTER (permanen) =====
            $('#btnDeleteFiltered').on('click', function() {
                var f = getActiveFilters();
                if (!hasActiveFilter(f)) {
                    if (!confirm('Tidak ada filter aktif. Ini akan MENGHAPUS PERMANEN SEMUA data. Lanjutkan?')) return;
                    if (!confirm('Konfirmasi sekali lagi: HAPUS SEMUA DATA tanpa filter secara permanen?')) return;
                } else if (!confirm('HAPUS PERMANEN data dengan filter berikut?\n\n' + describeFilter(f) + '\n\nData tidak dapat dikembalikan!')) {
                    return;
                }
                submitFilterForm('#deleteFilteredForm');
            });

            // ===== EXPORT SESUAI FILTER AKTIF =====
            $('#btnExportExcel, #btnExportLaporan').on('click', function(e) {
                e.preventDefault();
                var laporan = $(this).data('mode') === 'laporan';
                var qs = new URLSearchParams(buildParams()).toString();
                var url = laporan ? "{{ route('pasuruan.export.report') }}" : "{{ route('pasuruan.export.full') }}";
                window.location.href = url + (qs ? '?' + qs : '');

                if (laporan) {
                    var $b = $(this);
                    alert('Laporan sedang dibuat di server. Download muncul otomatis, mohon tunggu beberapa menit dan jangan klik lagi.');
                    $b.css({
                        pointerEvents: 'none',
                        opacity: .6
                    });
                    setTimeout(function() {
                        $b.css({
                            pointerEvents: '',
                            opacity: ''
                        });
                    }, 120000);
                }
            });

        }); // <- penutup $(document).ready
    </script>

</body>

</html>