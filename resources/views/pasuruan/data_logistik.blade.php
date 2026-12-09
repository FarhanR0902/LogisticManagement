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

            .filter-box form {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-box input,
            .filter-box select,
            .filter-box button {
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

        .badge-success {
            background: linear-gradient(135deg, #16a34a, #22c55e);
        }

        .badge-warning {
            background: linear-gradient(135deg, #f59e0b, #fbbf24);
            color: #222;
        }

        .badge-info {
            background: linear-gradient(135deg, #2563eb, #3b82f6);
        }

        .badge-danger {
            background: linear-gradient(135deg, #dc2626, #ef4444);
        }

        .badge-secondary {
            background: linear-gradient(135deg, #00e5ff, #9ca3af);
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

        .dataTables_length select {
            font-size: 16px !important;
            padding: 10px 14px !important;
            min-width: 90px;
            height: 42px;
        }

        .dataTables_filter input {
            font-size: 16px !important;
            padding: 10px 14px !important;
            min-width: 280px;
            height: 42px;
            border-radius: 10px !important;
        }

        .dataTables_info {
            font-size: 16px !important;
            padding-top: 15px !important;
        }

        .dataTables_paginate .paginate_button {
            font-size: 15px !important;
            padding: 8px 14px !important;
            margin: 0 3px !important;
            border-radius: 8px !important;
        }

        #tableLogistik td {
            font-size: 15px !important;
        }

        #tableLogistik th {
            font-size: 15px !important;
        }

        .badge,
        .badge-status {
            font-size: 14px !important;
            padding: 8px 12px !important;
        }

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

        .badge-gray {
            background: #6b7280;
            color: white;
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
        }

        .status-unloading {
            background: #f59e0b;
            color: #fff;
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

        /* ===== IMPORT ===== */
        .tools-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .tool-card {
            background: #fff;
            border-radius: 16px;
            padding: 20px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, .08);
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .tool-title {
            margin: 0;
            font-size: 17px;
            font-weight: 700;
            color: #0f172a;
        }

        .tool-sub {
            margin: 0;
            font-size: 13px;
            line-height: 1.5;
            color: #64748b;
        }

        .tool-card form {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }

        .tool-card input[type=file] {
            flex: 1 1 220px;
            min-width: 0;
            padding: 11px;
            border: 2px dashed #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            font-size: 15px;
        }

        .tool-card input[type=file]:hover {
            border-color: #2563eb;
        }

        .btn-primary-x {
            height: 44px;
            padding: 0 20px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
        }

        .btn-primary-x:hover {
            transform: translateY(-2px);
        }

        .btn-primary-x:disabled {
            opacity: .7;
            cursor: wait;
            transform: none;
        }

        .btn-warn-x {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }

        .chk-lbl {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            cursor: pointer;
            color: #475569;
            flex-basis: 100%;
        }

        .chk-lbl input {
            width: 16px;
            height: 16px;
            margin: 0;
        }

        @media (max-width: 1100px) {
            .tools-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {

            .tool-card form,
            .btn-primary-x {
                width: 100%;
            }
        }
    </style>

</head>

<body>

    @include('template.sidebar')

    <div class="container">

        <h2>📦 DATA LOGISTIK</h2>

        {{-- NOTIFIKASI --}}
        @if(session('success'))
        <div style="background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;padding:16px 20px;border-radius:12px;margin-bottom:20px;">
            ✅ {{ session('success') }}
        </div>
        @endif

        {{-- CATATAN UPDATE (dari tombol Update Qty / PGI) --}}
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

        {{-- HASIL IMPORT --}}
        @if($r = session('import_result'))
        <div style="background:#fff;border-radius:16px;padding:20px;margin-bottom:20px;box-shadow:0 4px 16px rgba(0,0,0,.08);
            border-left:6px solid {{ ($r['failed'] ?? 0) > 0 ? '#f59e0b' : '#16a34a' }};">

            <div style="font-size:20px;font-weight:700;margin-bottom:12px;">
                {{ ($r['failed'] ?? 0) > 0 ? '⚠️ Import selesai, sebagian gagal' : '✅ Import selesai' }}
            </div>

            <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:12px;">
                <span class="badge blue">➕ {{ number_format($r['inserted'] ?? 0) }} data baru</span>
                <span class="badge orange">🔄 {{ number_format($r['updated'] ?? 0) }} diperbarui</span>
                <span class="badge yellow">⚡ {{ number_format($r['berbeda'] ?? 0) }} beda di Excel (belum ditimpa)</span>
                <span class="badge gray">🟰 {{ number_format($r['unchanged'] ?? 0) }} tidak berubah</span>
                <span class="badge badge-default">♻️ {{ number_format($r['skipped_existing'] ?? 0) }} sudah ada</span>
                <span class="badge red">📭 {{ number_format($r['missing_total'] ?? 0) }} ada di DB, tidak ada di Excel</span>
                <span class="badge gray">⏭ {{ number_format($r['skipped'] ?? 0) }} dilewati (No Shipment kosong)</span>
                @if(($r['failed'] ?? 0) > 0)
                <span class="badge red">❌ {{ number_format($r['failed']) }} gagal</span>
                @endif
                <span class="badge badge-default">📦 {{ number_format($r['shipments'] ?? 0) }} no shipment</span>
            </div>

            {{-- 1. RINGKASAN PER TANGGAL SHIPMENT --}}
            @if(!empty($r['by_date']))
            <div style="margin-top:14px;font-weight:600;color:#2563eb;">Ringkasan per Tanggal Shipment</div>
            <div style="max-height:320px;overflow:auto;margin-top:6px;">
                <table style="font-size:14px;">
                    <thead>
                        <tr>
                            <th>Tanggal Shipment</th>
                            <th>➕ Baru</th>
                            <th>🔄 Diperbarui</th>
                            <th>⚡ Beda (belum ditimpa)</th>
                            <th>🟰 Tidak Berubah</th>
                            <th>♻️ Sudah Ada</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($r['by_date'] as $d)
                        <tr>
                            <td><b>{{ $d['tanggal'] }}</b></td>
                            <td style="{{ $d['baru'] > 0 ? 'font-weight:700;color:#2563eb;' : '' }}">{{ number_format($d['baru']) }}</td>
                            <td style="{{ $d['diperbarui'] > 0 ? 'font-weight:700;color:#d97706;' : '' }}">{{ number_format($d['diperbarui']) }}</td>
                            <td style="{{ ($d['berbeda'] ?? 0) > 0 ? 'font-weight:700;color:#b45309;' : '' }}">{{ number_format($d['berbeda'] ?? 0) }}</td>
                            <td>{{ number_format($d['tidak_berubah']) }}</td>
                            <td>{{ number_format($d['sudah_ada']) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @endif

            {{-- 2. DATA BARU --}}
            @if(!empty($r['new_rows']))
            <details open style="margin-top:14px;">
                <summary style="font-weight:600;color:#2563eb;cursor:pointer;">
                    ➕ Data baru ({{ number_format($r['new_rows_total'] ?? count($r['new_rows'])) }} DO)
                </summary>
                <div style="max-height:300px;overflow:auto;margin-top:6px;">
                    <table style="font-size:14px;">
                        <thead>
                            <tr>
                                <th>Tanggal Shipment</th>
                                <th>No Shipment</th>
                                <th>Tujuan</th>
                                <th>Sales Document</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach(collect($r['new_rows'])->sortByDesc('tgl_sort') as $n)
                            <tr>
                                <td>{{ $n['tanggal_shipment'] }}</td>
                                <td>{{ $n['no_shipment'] }}</td>
                                <td>{{ $n['tujuan'] }}</td>
                                <td>{{ $n['sales_document'] ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if(($r['new_rows_total'] ?? 0) > count($r['new_rows']))
                <div style="font-size:13px;color:#64748b;margin-top:6px;">Menampilkan {{ count($r['new_rows']) }} dari {{ $r['new_rows_total'] }}.</div>
                @endif
            </details>
            @endif

            {{-- 3. PERUBAHAN: LAMA -> BARU --}}
            @if(!empty($r['changes']))
            <details open style="margin-top:14px;">
                <summary style="font-weight:600;color:#d97706;cursor:pointer;">
                    🔄 Data berbeda dengan Excel ({{ number_format($r['changes_total'] ?? count($r['changes'])) }} DO)
                </summary>
                <div style="font-size:13px;color:#64748b;margin:6px 0;">
                    <b>Sudah diubah</b> = tersimpan ke database (mode "Timpa"). <b>Belum ditimpa</b> = database tetap, hanya info perbedaan Excel.
                </div>
                <div style="max-height:400px;overflow:auto;">
                    <table style="font-size:14px;">
                        <thead>
                            <tr>
                                <th>Tgl Shipment</th>
                                <th>No Shipment</th>
                                <th>Tujuan</th>
                                <th>Sales Doc</th>
                                <th>Status</th>
                                <th>Kolom</th>
                                <th>Sebelumnya</th>
                                <th>Menjadi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($r['changes'] as $c)
                            @foreach($c['alasan'] as $i => $a)
                            <tr>
                                @if($i === 0)
                                <td rowspan="{{ count($c['alasan']) }}">{{ $c['tanggal_shipment'] }}</td>
                                <td rowspan="{{ count($c['alasan']) }}">{{ $c['no_shipment'] }}</td>
                                <td rowspan="{{ count($c['alasan']) }}">{{ $c['tujuan'] }}</td>
                                <td rowspan="{{ count($c['alasan']) }}">{{ $c['sales_document'] ?? '-' }}</td>
                                <td rowspan="{{ count($c['alasan']) }}">
                                    {!! $c['saved'] ? '<span class="badge orange">Sudah diubah</span>' : '<span class="badge yellow">Belum ditimpa</span>' !!}
                                </td>
                                @endif
                                <td><b>{{ $a['kolom'] }}</b></td>
                                <td style="color:#dc2626;">{{ $a['lama'] === null ? '(kosong)' : \Illuminate\Support\Str::limit($a['lama'], 60) }}</td>
                                <td style="color:#16a34a;font-weight:600;">{{ \Illuminate\Support\Str::limit($a['baru'], 60) }}</td>
                            </tr>
                            @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if(($r['changes_total'] ?? 0) > count($r['changes']))
                <div style="font-size:13px;color:#64748b;margin-top:6px;">Menampilkan {{ count($r['changes']) }} dari {{ $r['changes_total'] }} DO.</div>
                @endif
            </details>
            @endif

            {{-- 4. KETINGGALAN: ADA DI DB, TIDAK ADA DI EXCEL --}}
            @if(!empty($r['missing_rows']))
            <details style="margin-top:14px;">
                <summary style="font-weight:600;color:#dc2626;cursor:pointer;">
                    📭 Ada di database tapi tidak ada di Excel ({{ number_format($r['missing_total'] ?? count($r['missing_rows'])) }} DO)
                </summary>
                <div style="font-size:13px;color:#64748b;margin:6px 0;">
                    Shipment-nya ada di file, tapi DO ini tidak. Cek apakah DO ini memang dihapus/pindah, atau Excel-nya kurang baris.
                </div>
                <div style="max-height:300px;overflow:auto;">
                    <table style="font-size:14px;">
                        <thead>
                            <tr>
                                <th>Tanggal Shipment</th>
                                <th>No Shipment</th>
                                <th>Tujuan</th>
                                <th>Sales Document</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($r['missing_rows'] as $m)
                            <tr>
                                <td>{{ $m['tanggal_shipment'] }}</td>
                                <td>{{ $m['no_shipment'] }}</td>
                                <td>{{ $m['tujuan'] }}</td>
                                <td>{{ $m['sales_document'] ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if(($r['missing_total'] ?? 0) > count($r['missing_rows']))
                <div style="font-size:13px;color:#64748b;margin-top:6px;">Menampilkan {{ count($r['missing_rows']) }} dari {{ $r['missing_total'] }}.</div>
                @endif
            </details>
            @endif

            {{-- 5. BARIS MASUK TAPI DATA KURANG / JANGGAL --}}
            @if(!empty($r['row_warnings']))
            <details open style="margin-top:14px;">
                <summary style="font-weight:600;color:#b45309;cursor:pointer;">
                    ⚠️ Baris yang masuk tapi datanya kurang/janggal ({{ number_format($r['row_warnings_total'] ?? count($r['row_warnings'])) }} baris)
                </summary>
                <div style="max-height:320px;overflow:auto;margin-top:6px;">
                    <table style="font-size:14px;">
                        <thead>
                            <tr>
                                <th>Baris Excel</th>
                                <th>No Shipment</th>
                                <th>Tujuan</th>
                                <th>Sales Doc</th>
                                <th>Masalah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($r['row_warnings'] as $w)
                            <tr>
                                <td>{{ $w['row'] }}</td>
                                <td>{{ $w['no_shipment'] }}</td>
                                <td>{{ $w['tujuan'] }}</td>
                                <td>{{ $w['sales_document'] ?? '-' }}</td>
                                <td style="white-space:normal;">
                                    @foreach($w['masalah'] as $m)
                                    <div>• {{ $m }}</div>
                                    @endforeach
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if(($r['row_warnings_total'] ?? 0) > count($r['row_warnings']))
                <div style="font-size:13px;color:#64748b;margin-top:6px;">Menampilkan {{ count($r['row_warnings']) }} dari {{ $r['row_warnings_total'] }} baris.</div>
                @endif
            </details>
            @endif

            @if(!empty($r['no_biaya']))
            <div style="margin-top:8px;color:#b45309;">
                ⚠️ Shipment tanpa kolom <b>kirim_kontribusi</b> di Excel (biaya kirim memakai data yang sudah tersimpan, kalau belum ada maka 0):
                <b>{{ implode(', ', $r['no_biaya']) }}</b>
            </div>
            @endif

            {{-- Baris dilewati --}}
            @if(!empty($r['skipped_rows']))
            <details style="margin-top:14px;">
                <summary style="font-weight:600;color:#64748b;cursor:pointer;">
                    Baris yang dilewati / No Shipment kosong ({{ count($r['skipped_rows']) }}{{ ($r['skipped'] ?? 0) > count($r['skipped_rows']) ? ' dari ' . $r['skipped'] : '' }})
                </summary>
                <div style="max-height:260px;overflow:auto;margin-top:6px;">
                    <table style="font-size:14px;">
                        <thead>
                            <tr>
                                <th>Baris Excel</th>
                                <th>No Shipment (raw)</th>
                                <th>Tujuan</th>
                                <th>Sales Document</th>
                                <th>Alasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($r['skipped_rows'] as $s)
                            <tr>
                                <td>{{ $s['row'] ?? '-' }}</td>
                                <td>{{ $s['no_shipment_raw'] ?? '-' }}</td>
                                <td>{{ $s['tujuan'] ?? '-' }}</td>
                                <td>{{ $s['sales_document'] ?? '-' }}</td>
                                <td style="white-space:normal;color:#b45309;">{{ $s['alasan'] ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
            @endif

            {{-- Gagal --}}
            @if(($r['failed'] ?? 0) > 0)
            <div style="margin-top:14px;font-weight:600;color:#dc2626;">Baris yang gagal:</div>
            <div style="max-height:260px;overflow:auto;margin-top:6px;">
                <table style="font-size:14px;">
                    <thead>
                        <tr>
                            <th>Baris Excel</th>
                            <th>No Shipment</th>
                            <th>Tujuan</th>
                            <th>Sales Doc</th>
                            <th>Alasan gagal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($r['failed_list'] as $f)
                        <tr>
                            <td>{{ $f['row'] ?? '-' }}</td>
                            <td>{{ $f['no_shipment'] }}</td>
                            <td>{{ $f['tujuan'] }}</td>
                            <td>{{ $f['sales_document'] ?? '-' }}</td>
                            <td style="white-space:normal;">
                                <b style="color:#dc2626;">{{ $f['alasan'] ?? $f['error'] }}</b>
                                @if(!empty($f['alasan']) && !empty($f['error']))
                                <div style="font-size:12px;color:#94a3b8;">{{ \Illuminate\Support\Str::limit($f['error'], 200) }}</div>
                                @endif
                            </td>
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

            {{-- Peringatan --}}
            @if(!empty($r['unmatched_tujuan']))
            <div style="margin-top:12px;color:#b45309;">⚠️ Tujuan tidak ada di master tujuan: <b>{{ implode(', ', $r['unmatched_tujuan']) }}</b></div>
            @endif
            @if(!empty($r['no_lead_time']))
            <div style="margin-top:8px;color:#b45309;">⚠️ Lead time tidak ditemukan (estimasi tiba tidak dihitung): <b>{{ implode(', ', $r['no_lead_time']) }}</b></div>
            @endif
            @if(!empty($r['biaya_conflict']))
            <div style="margin-top:8px;color:#b45309;">⚠️ Biaya kirim di Excel beda-beda dalam 1 shipment (dipakai baris pertama): <b>{{ implode(', ', $r['biaya_conflict']) }}</b></div>
            @endif
            @if(!empty($r['ignored_headers']))
            <details style="margin-top:8px;color:#64748b;">
                <summary>Header Excel yang diabaikan ({{ count($r['ignored_headers']) }})</summary>
                {{ implode(', ', $r['ignored_headers']) }}
            </details>
            @endif
        </div>
        @endif

        {{-- HASIL UPDATE QTY / PGI / KUBIK-TONASE --}}
        @if($u = session('update_result'))
        @php $ico = fn($o) => $o === true ? '✅' : ($o === false ? '❌' : '➖'); @endphp
        <div style="background:#fff;border-radius:16px;padding:20px;margin-bottom:20px;box-shadow:0 4px 16px rgba(0,0,0,.08);
            border-left:6px solid {{ (($u['ship_summary']['gagal'] ?? 0) > 0 || ($u['row_total']['failed'] ?? 0) > 0 || !empty($u['step_errors'])) ? '#f59e0b' : '#16a34a' }};">

            <div style="font-size:20px;font-weight:700;margin-bottom:12px;">🔄 Hasil Update Qty / PGI / Kubik-Tonase</div>

            <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:12px;">
                <span class="badge green">✅ {{ $u['ship_summary']['berhasil'] ?? 0 }} shipment berhasil</span>
                <span class="badge yellow">⚠️ {{ $u['ship_summary']['peringatan'] ?? 0 }} shipment ada peringatan</span>
                <span class="badge red">❌ {{ $u['ship_summary']['gagal'] ?? 0 }} shipment ada bagian gagal</span>
                <span class="badge orange">🔄 {{ $u['row_total']['updated'] ?? 0 }} DO diupdate</span>
                <span class="badge blue">➕ {{ $u['row_total']['created'] ?? 0 }} DO baru</span>
                <span class="badge gray">🟰 {{ $u['row_total']['unchanged'] ?? 0 }} tidak berubah</span>
                <span class="badge gray">⏭ {{ $u['row_total']['skipped'] ?? 0 }} baris dilewati</span>
                @if(($u['row_total']['failed'] ?? 0) > 0)
                <span class="badge red">❌ {{ $u['row_total']['failed'] }} baris error</span>
                @endif
            </div>

            <div style="font-size:13px;color:#64748b;line-height:1.7;background:#f8fafc;border-radius:10px;padding:10px 14px;">
                <b>Rumus yang dipakai:</b><br>
                • Kirim kontribusi DO = biaya 1 mobil × total kubik DO ÷ total kubik shipment (kalau total kubik 0, dibagi rata)<br>
                • Biaya kirim tujuan = jumlah kirim kontribusi DO di tujuan itu<br>
                • CR = biaya kirim tujuan ÷ jumlah nilai muatan tujuan × 100<br>
                • Hasil kubik = total kubik tujuan ÷ kubikasi × 100, hasil tonase = total tonase tujuan ÷ tonase × 100<br>
                • Optimal = total kubik shipment ≥ 85% kubikasi, atau total tonase ≥ 85% tonase
            </div>

            {{-- LANGKAH YANG ERROR --}}
            @if(!empty($u['step_errors']))
            <div style="margin-top:14px;background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:12px 16px;color:#991b1b;">
                <b>❌ Ada langkah perhitungan yang gagal (hasilnya mungkin belum lengkap):</b>
                @foreach($u['step_errors'] as $se)
                <div>• {{ $se }}</div>
                @endforeach
            </div>
            @endif

                    {{-- PER SHIPMENT: dipisah box GAGAL / PERINGATAN / BERHASIL --}}
            @php
                $f  = fn($v, $d = 2) => number_format((float) $v, $d, ',', '.');
                $rp = fn($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
                $grp = collect($u['shipments'] ?? [])->groupBy('status');
                $boxes = [
                    ['gagal',      '❌ Shipment GAGAL (ada bagian yang tidak terhitung)', '#dc2626', '#fef2f2', '#fecaca'],
                    ['peringatan', '⚠️ Shipment BERHASIL dengan PERINGATAN',               '#d97706', '#fffbeb', '#fde68a'],
                    ['berhasil',   '✅ Shipment BERHASIL',                                  '#16a34a', '#f0fdf4', '#bbf7d0'],
                ];
            @endphp

            @foreach($boxes as [$key, $title, $color, $bg, $bd])
            @php $list = $grp[$key] ?? collect(); @endphp
            @if($list->count())
            <div style="margin-top:16px;background:{{ $bg }};border:2px solid {{ $bd }};border-left:8px solid {{ $color }};border-radius:14px;padding:14px 16px;">
                <div style="font-size:17px;font-weight:700;color:{{ $color }};margin-bottom:10px;">{{ $title }} ({{ $list->count() }})</div>

                <div style="max-height:700px;overflow:auto;">
                @foreach($list as $s)
                @php
                    $k  = $s['kontribusi'] ?? [];
                    $rc = $s['rincian'] ?? [];
                    $rg = $s['ringkas'] ?? null;
                    $pr = $s['perubahan'] ?? [];
                @endphp

                <details {{ $key === 'gagal' ? 'open' : '' }}
                    style="background:#fff;border:1px solid #e2e8f0;border-left:6px solid {{ $color }};border-radius:10px;margin-bottom:10px;padding:10px 14px;">
                    <summary style="cursor:pointer;font-weight:700;font-size:15px;">
                        📦 {{ $s['no_shipment'] }}
                        <span style="font-weight:500;color:#64748b;font-size:13px;">
                            — {{ count($s['hasil'] ?? []) }} tujuan
                            @if(($k['ok'] ?? null) === true) · biaya 1 mobil {{ $rp($k['pool'] ?? 0) }} @endif
                        </span>
                    </summary>

                    {{-- STATUS LANGKAH --}}
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:8px;margin:10px 0;font-size:13px;">
                        <div style="background:#f8fafc;border-radius:8px;padding:8px 10px;">
                            <b>{{ $ico($k['ok'] ?? null) }} Kirim Kontribusi</b>
                            <div style="color:{{ ($k['ok'] ?? null) === false ? '#dc2626' : '#64748b' }};">
                                @if(($k['ok'] ?? null) === true)
                                    {{ $rp($k['pool'] ?? 0) }} ({{ $k['sumber'] ?? '' }}, {{ $k['jml_do'] ?? '' }} DO, {{ $k['metode'] ?? '' }})
                                @endif
                                {{ $k['alasan'] ?? '' }}
                            </div>
                        </div>
                        <div style="background:#f8fafc;border-radius:8px;padding:8px 10px;">
                            <b>{{ $ico($s['kapasitas']['ok'] ?? null) }} Kapasitas (Tarif)</b>
                            <div style="color:{{ ($s['kapasitas']['ok'] ?? null) === false ? '#dc2626' : '#64748b' }};">{{ $s['kapasitas']['alasan'] ?? '' }}</div>
                        </div>
                        <div style="background:#f8fafc;border-radius:8px;padding:8px 10px;">
                            <b>{{ $ico($s['pgi']['ok'] ?? null) }} Act PGI</b> {{ $s['pgi']['tanggal'] ?? '' }}
                            <div style="color:{{ ($s['pgi']['ok'] ?? null) === false ? '#dc2626' : '#64748b' }};">{{ $s['pgi']['alasan'] ?? '' }}</div>
                        </div>
                        <div style="background:#f8fafc;border-radius:8px;padding:8px 10px;">
                            <b>{{ $ico($s['tanggal']['ok'] ?? null) }} Tanggal/Periode</b>
                            <div style="color:{{ ($s['tanggal']['ok'] ?? null) === false ? '#dc2626' : '#64748b' }};">{{ $s['tanggal']['alasan'] ?? '' }}</div>
                        </div>
                    </div>

                    {{-- ① KIRIM KONTRIBUSI PER DO --}}
                    @if(($k['ok'] ?? null) === true && !empty($rc['detail']))
                    <div style="font-weight:700;color:#2563eb;margin-top:6px;">① Kirim Kontribusi per DO</div>
                    <div style="font-size:12.5px;color:#64748b;margin-bottom:4px;">
                        Rumus: biaya 1 mobil × total kubik DO ÷ total kubik shipment
                        ({{ $rp($k['pool']) }} ÷ {{ $f($rc['total_kubik'], 4) }})
                    </div>
                    <div style="overflow:auto;max-height:280px;">
                        <table style="font-size:13px;">
                            <thead><tr>
                                <th>Tujuan</th><th>No DO</th><th>Total Kubik DO</th><th>Porsi</th><th>Hitungan</th><th>Kirim Kontribusi</th>
                            </tr></thead>
                            <tbody>
                            @foreach($rc['detail'] as $d)
                                <tr>
                                    <td>{{ $d['tujuan'] ?: '-' }}</td>
                                    <td>{{ $d['no_do'] }}</td>
                                    <td>{{ $f($d['kubik'], 4) }}</td>
                                    <td>{{ $f($d['share'] * 100, 2) }}%</td>
                                    <td style="white-space:normal;">
                                        @if(($rc['total_kubik'] ?? 0) > 0)
                                            {{ $rp($k['pool']) }} × {{ $f($d['kubik'], 4) }} ÷ {{ $f($rc['total_kubik'], 4) }}
                                        @else
                                            {{ $rp($k['pool']) }} ÷ {{ $rc['jml_do'] }} DO (dibagi rata)
                                        @endif
                                    </td>
                                    <td><b>{{ $rp($d['kontribusi']) }}</b></td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if(($rc['detail_total'] ?? 0) > count($rc['detail']))
                    <div style="font-size:12px;color:#64748b;">Menampilkan {{ count($rc['detail']) }} dari {{ $rc['detail_total'] }} DO.</div>
                    @endif
                    <div style="font-size:12px;color:#64748b;margin-top:2px;">
                        DO terakhir mengambil sisa pembulatan supaya total = {{ $rp($k['pool']) }}
                        @if(!empty($k['total_db'])) (tersimpan di database: {{ $rp($k['total_db']) }}) @endif
                    </div>
                    @endif

                    {{-- ② HITUNGAN PER TUJUAN --}}
                    <div style="font-weight:700;color:#2563eb;margin-top:12px;">② Hitungan per Tujuan</div>
                    @foreach($s['hasil'] ?? [] as $h)
                    <div style="margin:8px 0;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:13.5px;line-height:1.75;">
                        <b style="font-size:14.5px;">{{ $h['tujuan'] ?: '(tanpa tujuan)' }}</b> — {{ $h['jml_do'] }} DO

                        <div><b>Biaya kirim</b> = Σ kirim kontribusi DO di tujuan ini
                            = <b>{{ $rp($h['kontribusi'] > 0 ? $h['kontribusi'] : $h['biaya_kirim']) }}</b></div>

                        <div><b>CR</b> = biaya kirim ÷ nilai muatan × 100
                            = {{ $rp($h['biaya_kirim']) }} ÷ {{ $rp($h['sum_nilai']) }} × 100
                            = <b>{{ $f($h['cr'], 4) }}%</b></div>

                        <div><b>Hasil kubik</b> = total kubik ÷ kubikasi × 100
                            @if(($h['kubikasi'] ?? 0) > 0)
                                = {{ $f($h['sum_kubik'], 4) }} ÷ {{ $f($h['kubikasi'], 2) }} × 100
                                = <b>{{ $f($h['hasil_kubik'] ?? 0, 2) }}%</b>
                            @else
                                = <span style="color:#dc2626;">kubikasi kosong, tidak terhitung</span>
                            @endif
                        </div>

                        <div><b>Hasil tonase</b> = total tonase ÷ tonase × 100
                            @if(($h['tonase'] ?? 0) > 0)
                                = {{ $f($h['sum_tonase'], 4) }} ÷ {{ $f($h['tonase'], 2) }} × 100
                                = <b>{{ $f($h['hasil_tonase'] ?? 0, 2) }}%</b>
                            @else
                                = <span style="color:#dc2626;">tonase kosong, tidak terhitung</span>
                            @endif
                        </div>

                        @foreach($h['warn'] as $x)
                        <div style="color:#b45309;">⚠️ {{ $x }}</div>
                        @endforeach
                    </div>
                    @endforeach

                    {{-- ③ OPTIMAL (LEVEL SHIPMENT) --}}
                    @if($rg)
                    <div style="font-weight:700;color:#2563eb;margin-top:12px;">③ Pengiriman Optimal (level shipment)</div>
                    <div style="margin:6px 0;padding:10px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:13.5px;line-height:1.75;">
                        <div>Kubik: {{ $f($rg['sum_kubik'], 4) }} ÷ {{ $f($rg['kubikasi'], 2) }} × 100
                            = <b>{{ $rg['pct_kubik'] !== null ? $f($rg['pct_kubik'], 2) . '%' : '-' }}</b>
                            {{ ($rg['pct_kubik'] ?? 0) >= 85 ? '(≥ 85% ✅)' : '(< 85%)' }}</div>
                        <div>Tonase: {{ $f($rg['sum_tonase'], 4) }} ÷ {{ $f($rg['tonase'], 2) }} × 100
                            = <b>{{ $rg['pct_tonase'] !== null ? $f($rg['pct_tonase'], 2) . '%' : '-' }}</b>
                            {{ ($rg['pct_tonase'] ?? 0) >= 85 ? '(≥ 85% ✅)' : '(< 85%)' }}</div>
                        <div>Hasil:
                            @if($rg['pct_kubik'] === null && $rg['pct_tonase'] === null)
                                <span class="badge gray">Tidak bisa dihitung (kapasitas kosong)</span>
                            @elseif($rg['optimal'])
                                <span class="badge green">✅ OPTIMAL</span>
                            @else
                                <span class="badge orange">⚠️ TIDAK OPTIMAL</span>
                            @endif
                            <span style="color:#64748b;">(optimal jika kubik ≥ 85% atau tonase ≥ 85%)</span>
                        </div>
                    </div>
                    @endif

                    {{-- ④ PERUBAHAN LAMA → BARU --}}
                    @if(count($pr))
                    <details style="margin-top:10px;">
                        <summary style="cursor:pointer;color:#d97706;font-weight:600;">🔄 {{ count($pr) }} perubahan (lama → baru)</summary>
                        <div style="overflow:auto;max-height:320px;">
                            <table style="font-size:13px;margin-top:6px;">
                                <thead><tr><th>Kolom</th><th>Sebelumnya</th><th>Menjadi</th></tr></thead>
                                <tbody>
                                @foreach($pr as $c)
                                    <tr>
                                        <td><b>{{ $c['kolom'] }}</b></td>
                                        <td style="color:#dc2626;">{{ $c['lama'] === null ? '(kosong)' : \Illuminate\Support\Str::limit($c['lama'], 40) }}</td>
                                        <td style="color:#16a34a;font-weight:600;">{{ \Illuminate\Support\Str::limit($c['baru'], 40) }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                    @else
                    <div style="color:#64748b;font-size:13px;margin-top:8px;">Tidak ada nilai yang berubah</div>
                    @endif

                    @foreach($s['warnings'] ?? [] as $w)
                    <div style="color:#b45309;font-size:13px;">⚠️ {{ $w }}</div>
                    @endforeach
                </details>
                @endforeach
                </div>
            </div>
            @endif
            @endforeach

            @if(count($u['shipments'] ?? []) >= 300)
            <div style="font-size:13px;color:#64748b;margin-top:6px;">Menampilkan 300 shipment (yang bermasalah ditampilkan dulu).</div>
            @endif

            {{-- BARIS ERROR --}}
            @if(!empty($u['rows']['failed']))
            <details open style="margin-top:14px;">
                <summary style="font-weight:600;color:#dc2626;cursor:pointer;">❌ Baris Excel yang error ({{ $u['row_total']['failed'] }})</summary>
                <div style="max-height:300px;overflow:auto;margin-top:6px;">
                    <table style="font-size:14px;">
                        <thead>
                            <tr>
                                <th>Baris Excel</th>
                                <th>No Shipment</th>
                                <th>Tujuan</th>
                                <th>No DO</th>
                                <th>Alasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($u['rows']['failed'] as $f)
                            <tr>
                                <td>{{ $f['row'] }}</td>
                                <td>{{ $f['no_shipment'] }}</td>
                                <td>{{ $f['tujuan'] }}</td>
                                <td>{{ $f['no_do'] ?? '-' }}</td>
                                <td style="white-space:normal;color:#dc2626;font-weight:600;">{{ implode('; ', $f['alasan']) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
            @endif

            {{-- DO DIUPDATE: LAMA -> BARU --}}
            @if(!empty($u['rows']['updated']))
            <details style="margin-top:14px;">
                <summary style="font-weight:600;color:#d97706;cursor:pointer;">🔄 DO yang diupdate: nilai lama → baru ({{ $u['row_total']['updated'] }})</summary>
                <div style="max-height:400px;overflow:auto;margin-top:6px;">
                    <table style="font-size:14px;">
                        <thead>
                            <tr>
                                <th>Baris</th>
                                <th>No Shipment</th>
                                <th>Tujuan</th>
                                <th>No DO</th>
                                <th>Kolom</th>
                                <th>Sebelumnya</th>
                                <th>Menjadi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($u['rows']['updated'] as $ur)
                            @foreach($ur['changes'] as $i => $c)
                            <tr>
                                @if($i === 0)
                                <td rowspan="{{ count($ur['changes']) }}">{{ $ur['row'] }}</td>
                                <td rowspan="{{ count($ur['changes']) }}">{{ $ur['no_shipment'] }}</td>
                                <td rowspan="{{ count($ur['changes']) }}">{{ $ur['tujuan'] }}</td>
                                <td rowspan="{{ count($ur['changes']) }}">{{ $ur['no_do'] ?? '-' }}</td>
                                @endif
                                <td><b>{{ $c['kolom'] }}</b></td>
                                <td style="color:#dc2626;">{{ $c['lama'] === null ? '(kosong)' : \Illuminate\Support\Str::limit($c['lama'], 50) }}</td>
                                <td style="color:#16a34a;font-weight:600;">{{ \Illuminate\Support\Str::limit($c['baru'], 50) }}</td>
                            </tr>
                            @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
            @endif

            {{-- DO BARU --}}
            @if(!empty($u['rows']['created']))
            <details style="margin-top:14px;">
                <summary style="font-weight:600;color:#2563eb;cursor:pointer;">➕ DO baru ({{ $u['row_total']['created'] }})</summary>
                <div style="max-height:300px;overflow:auto;margin-top:6px;">
                    <table style="font-size:14px;">
                        <thead>
                            <tr>
                                <th>Baris</th>
                                <th>No Shipment</th>
                                <th>Tujuan</th>
                                <th>No DO</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($u['rows']['created'] as $cr)
                            <tr>
                                <td>{{ $cr['row'] }}</td>
                                <td>{{ $cr['no_shipment'] }}</td>
                                <td>{{ $cr['tujuan'] }}</td>
                                <td>{{ $cr['no_do'] ?? '-' }}</td>
                                <td style="white-space:normal;">{{ implode('; ', $cr['alasan']) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
            @endif

            {{-- BARIS DILEWATI --}}
            @if(!empty($u['rows']['skipped']))
            <details style="margin-top:14px;">
                <summary style="font-weight:600;color:#64748b;cursor:pointer;">⏭ Baris yang dilewati ({{ $u['row_total']['skipped'] }})</summary>
                <div style="max-height:300px;overflow:auto;margin-top:6px;">
                    <table style="font-size:14px;">
                        <thead>
                            <tr>
                                <th>Baris Excel</th>
                                <th>No Shipment</th>
                                <th>Tujuan</th>
                                <th>No DO</th>
                                <th>Alasan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($u['rows']['skipped'] as $sr)
                            <tr>
                                <td>{{ $sr['row'] }}</td>
                                <td>{{ $sr['no_shipment'] ?? '-' }}</td>
                                <td>{{ $sr['tujuan'] ?? '-' }}</td>
                                <td>{{ $sr['no_do'] ?? '-' }}</td>
                                <td style="white-space:normal;color:#b45309;">{{ implode('; ', $sr['alasan']) }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
            @endif

            {{-- PERINGATAN LAIN --}}
            @if(!empty($u['tarif_miss']))
            <details style="margin-top:10px;color:#b45309;">
                <summary style="cursor:pointer;">⚠️ Tarif tidak ketemu ({{ count($u['tarif_miss']) }})</summary>
                @foreach($u['tarif_miss'] as $tm)<div>• {{ $tm }}</div>@endforeach
            </details>
            @endif
            @if(!empty($u['dropped_cols']))
            <div style="margin-top:8px;color:#b45309;">⚠️ Kolom ini tidak ada di tabel, jadi tidak tersimpan: <b>{{ implode(', ', $u['dropped_cols']) }}</b></div>
            @endif
        </div>
        @endif

        {{-- IMPORT --}}
        <div class="tools-grid">

            <div class="tool-card">
                <h3 class="tool-title">📤 Import Data Logistik Pasuruan</h3>
                <form action="{{ route('pasuruan.import') }}" method="POST" enctype="multipart/form-data" id="formImport">
                    @csrf
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" required>
                    <button type="submit" id="btnImport" class="btn-primary-x">Import Excel</button>
                    <label class="chk-lbl">
                        <input type="checkbox" name="update_existing" value="1">
                        Timpa data yang sudah ada
                    </label>
                </form>
                <p class="tool-sub">
                    Default: DO yang sudah ada di database tidak diubah. Perbedaan dengan Excel tetap ditampilkan.
                    Centang "Timpa" hanya kalau memang mau memperbarui data lama.
                </p>
            </div>

            <div class="tool-card">
                <h3 class="tool-title">🔄 Update Qty / PGI / Kubik-Tonase</h3>
                <form action="{{ route('pasuruan.updateQtyPgi') }}" method="POST" enctype="multipart/form-data" id="formUpdateQty">
                    @csrf
                    <input type="file" name="file" accept=".xlsx,.xls,.csv" required>
                    <button type="submit" id="btnUpdateQty" class="btn-primary-x btn-warn-x">Update Data</button>
                </form>
                <p class="tool-sub">
                    Memperbarui Total DO (qty), Act PGI Date, kubikasi / tonase, kirim kontribusi,
                    lalu menghitung ulang biaya kirim per shipment.
                </p>
            </div>

        </div>

        <a href="#" id="btnExportExcel" class="btn-export" data-mode="">
            <i class="fa-solid fa-file-excel"></i> Export Data (cepat)
        </a>
        <a href="#" id="btnExportLaporan" class="btn-export" data-mode="laporan">
            <i class="fa-solid fa-chart-column"></i> Laporan + Dashboard + Slicer
        </a>

        <!-- ARCHIVE / HAPUS SESUAI FILTER -->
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
                    @for($i = 1; $i <= 12; $i++)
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
                        <th>Reason Pengiriman Optimal</th>
                        <th>Kategori Ekspedisi</th>
                        <th>Ekspedisi</th>
                        <th>Nama Driver</th>
                        <th>No Pol</th>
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
                        <th>Biaya Kuli</th>
                        <th>Total Biaya Kuli</th>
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

            // tombol import dikunci supaya tidak terkirim dua kali (import besar bisa beberapa menit)
            $('#formImport').on('submit', function() {
                $('#btnImport').prop('disabled', true).text('⏳ Mengimpor... jangan tutup halaman');
            });
            $('#formUpdateQty').on('submit', function() {
                $('#btnUpdateQty').prop('disabled', true).text('⏳ Memproses... jangan tutup halaman');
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
                $('.basis-periode').toggle(isPeriode);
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
            toggleBasis();
            $('#filterPeriode').val([].concat(initial.periode || [])[0] || '');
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

                // Urutan kolom HARUS SAMA PERSIS dengan urutan <th> di atas
                // dan dengan key yang dikembalikan controller (dataLogistikAjaxPasuruan).
                columns: [
                    { data: 'tanggal_naik_fmt' },
                    { data: 'rencana_kirim_fmt' },
                    { data: 'lead_time' },
                    { data: 'planner' },
                    { data: 'no_shipment' },
                    { data: 'posisi_mobil_badge' },
                    { data: 'dist_channel_badge' },
                    { data: 'tujuan_html' },
                    { data: 'area' },
                    { data: 'kota' },
                    { data: 'ketersediaan_badge' },
                    { data: 'mobil' },
                    { data: 'delivery_qty' },
                    { data: 'nilai_muatan_fmt' },
                    { data: 'biaya_kirim_fmt' },
                    { data: 'cr_fmt' },
                    { data: 'cr_shipment_fmt', orderable: false },
                    { data: 'kubikasi_pasuruan' },
                    { data: 'tonase_pasuruan' },
                    { data: 'total_kubik_fmt' },
                    { data: 'total_tonase_fmt' },
                    { data: 'hasil_kubik_fmt' },
                    { data: 'hasil_tonase_fmt' },
                    { data: 'pengiriman_optimal_badge' },
                    { data: 'reason_optimal' },
                    { data: 'kategori_ekspedisi_badge' },
                    { data: 'ekspedisi' },
                    { data: 'nama_driver' },
                    { data: 'no_pol' },
                    { data: 'tanggal_dpt_fmt' },
                    { data: 'lama_pencarian' },
                    { data: 'sla_dapat_mobil_badge' },
                    { data: 'planning_loading_fmt' },
                    { data: 'tiba_gudang_fmt' },
                    { data: 'keluar_gudang_fmt' },
                    { data: 'planning_loading_puntir_fmt' },
                    { data: 'tiba_gudang_puntir_fmt' },
                    { data: 'keluar_gudang_puntir_fmt' },
                    { data: 'pic_monitoring' },
                    { data: 'nama_kapal' },
                    { data: 'etd' },
                    { data: 'eta' },
                    { data: 'alert_badge' },
                    { data: 'urutan_bongkar' },
                    { data: 'actual_delivery_qty' },
                    { data: 'selisih_qty_badge' },
                    { data: 'reason_selisih_qty' },
                    { data: 'biaya_kuli_fmt' },
                    { data: 'total_biaya_kuli_fmt' },
                    { data: 'act_pgi_fmt' },
                    { data: 'atd_fmt' },
                    { data: 'ata_fmt' },
                    { data: 'estimasi_fmt' },
                    { data: 'tiba_fmt' },
                    { data: 'lama_perjalanan' },
                    { data: 'sla_tiba_badge' },
                    { data: 'bongkar_fmt' },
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
                    { data: 'reason_optimal_customer' }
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
            });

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

                // 6 + 1 + 2 = 9 kolom, total jatuh tepat di bawah "Kirim Kontribusi"
                h += '<tr style="font-weight:700;background:#f1f5f9">' +
                    '<td colspan="6" style="text-align:right">Total Kirim Kontribusi</td>' +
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
                $('#filterArea .ms-chk').prop('checked', false);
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

        }); // penutup $(document).ready
    </script>

</body>

</html>