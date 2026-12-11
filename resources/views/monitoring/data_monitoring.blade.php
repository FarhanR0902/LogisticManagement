@include('template.sidebar')

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>DATA MONITORING</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">

    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <style>
        body { background: #f3f4f6; font-family: 'Segoe UI'; margin: 0; }

        .container-fluid { margin-left: 250px; width: calc(100% - 250px); padding: 20px; }

        .title { font-size: 24px; font-weight: bold; margin-bottom: 20px; color: #111827; }

        .card {
            background: #fff; padding: 15px; border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08); overflow: auto; width: 100%;
        }

        .d-none { display: none !important; }

        .filter-box {
            display: flex; gap: 10px; flex-wrap: nowrap; align-items: center;
            margin-bottom: 15px; overflow-x: visible;
        }
        .filter-box form { display: flex; gap: 10px; align-items: center; flex-wrap: nowrap; }
        .filter-box select { min-width: 180px; white-space: nowrap; }

        table { width: 100%; border-collapse: collapse; font-size: 20px; white-space: nowrap; }

        th { background: #111827; color: #fff; padding: 14px; font-size: 15px; text-align: center; }
        th.editable { background: linear-gradient(135deg, #2563eb, #1e40af); }

        td { border: 1px solid #e5e7eb; padding: 10px; font-size: 14px; }

        input, select {
            width: 100%; font-size: 14px; padding: 8px; border: 1px solid #d1d5db; border-radius: 5px;
        }

        .save-btn { background: #22c55e; border: none; color: #fff; padding: 7px 12px; border-radius: 6px; }

        .badge { padding: 5px 8px; border-radius: 20px; color: #fff; font-size: 11px; display: inline-block; }

        .green { background: #22c55e; }
        .red { background: #ef4444; }
        .orange { background: #f59e0b; }
        .blue { background: #2563eb; }
        .gray { background: #9ca3af; }

        #tableMonitoring { width: 100% !important; }
        #tableMonitoring th { text-align: left; vertical-align: middle; }
        #tableMonitoring td { vertical-align: middle; white-space: nowrap; }
        #tableMonitoring input[type=text] { min-width: 120px; }
        #tableMonitoring input[type=number] { width: 70px; }
        #tableMonitoring .dt-pair { display: flex; gap: 6px; }
        #tableMonitoring td > input.flatpickr-date,
        #tableMonitoring td > input.flatpickr-date + input { width: 120px; }
        #tableMonitoring .dt-pair input[type=text].flatpickr-date { width: 100px; }
        #tableMonitoring .dt-pair input[type=text].flatpickr-time { width: 75px; }
        #tableMonitoring .save-btn { width: 70px; }
        #tableMonitoring .badge { display: inline-block; min-width: 70px; text-align: center; }

        /* semua baris sama tinggi */
        #tableMonitoring tbody td {
            height: 56px;
            padding: 6px 10px;
            vertical-align: middle;
            white-space: nowrap;
            overflow: hidden;
        }
        #tableMonitoring tbody td .badge {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            vertical-align: middle;
        }
        #tableMonitoring tbody td input,
        #tableMonitoring tbody td select {
            height: 36px;
            box-sizing: border-box;
        }
        #tableMonitoring .dt-pair { align-items: center; }

        .select2-container { min-width: 140px !important; }
        /* tabel & select biasa tetap 32px */
        .select2-container--default .select2-selection--single { height: 32px !important; }

        .dataTables_wrapper { width: 100%; }
        .dataTables_scrollBody { border-bottom: 1px solid #e5e7eb; }
        .card:has(#tableMonitoring) { overflow: visible; }

        .input-filled { background: #bbf7d0 !important; border: 2px solid #16a34a !important; }
        .input-empty { background: #fecaca !important; border: 2px solid #dc2626 !important; }

        .toast-container { position: fixed; top: 20px; right: 20px; width: 350px; z-index: 99999; }

        .toast {
            background: #111827; color: #fff; padding: 12px 14px; border-radius: 10px;
            margin-bottom: 10px; box-shadow: 0 10px 25px rgba(0, 0, 0, .3);
            animation: slideIn .3s ease; border-left: 5px solid #f59e0b; font-size: 12px;
        }
        .toast strong { display: block; margin-bottom: 5px; color: #fbbf24; }

        @keyframes slideIn {
            from { transform: translateX(120%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        #kelengkapanMenu {
            position: fixed; z-index: 99998; width: 250px;
            background: #fff; border: 1px solid #d1d5db; border-radius: 10px;
            padding: 8px; box-shadow: 0 10px 25px rgba(0,0,0,.2);
        }
        .kel-btn {
            display: block; width: 100%; text-align: left; margin-bottom: 4px;
            background: #f3f4f6; border: 1px solid #e5e7eb; border-radius: 6px;
            padding: 7px 10px; font-size: 13px; cursor: pointer;
        }
        .kel-btn:hover { background: #e5e7eb; }

        /* ===== KALENDER TANGGAL SHIPMENT (badge status per tanggal) ===== */
        .flatpickr-day.ship-done { background:#dcfce7; border-color:#22c55e; color:#166534; font-weight:700; position:relative; }
        .flatpickr-day.ship-pending { background:#fee2e2; border-color:#ef4444; color:#991b1b; font-weight:700; position:relative; }
        .flatpickr-day.ship-done.selected { background:#16a34a; border-color:#16a34a; color:#fff; }
        .flatpickr-day.ship-pending.selected { background:#dc2626; border-color:#dc2626; color:#fff; }
        .ship-badge {
            position:absolute; top:-3px; right:-3px; min-width:20px; height:20px; line-height:20px;
            padding:0 5px; border-radius:10px; background:#dc2626; color:#fff;
            font-size:12px; font-weight:700; text-align:center; z-index:2; box-shadow:0 0 0 1.5px #fff;
        }

        .summary-row { display: flex; gap: 15px; flex-wrap: wrap; margin-bottom: 15px; align-items: flex-start; }
        .missing-field-box { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }

        #alertControlBox { width: 100%; }
        #alertControlBox .box-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        #alertControlBox .box-header b { font-size: 15px; color: #111827; }

        #alertControlList { max-height: 260px; overflow-y: auto; }

        .alert-item {
            background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 10px;
            padding: 10px 12px; margin-bottom: 8px; cursor: pointer; transition: all .15s ease;
        }
        #tableMonitoring .dt-pair input.input-jam { width: 75px; text-align: center; }
        #tableMonitoring .dt-pair .flatpickr-date,
        #tableMonitoring .dt-pair input.form-control { width: 100px; }
        .input-jam.is-invalid { border-color: #ef4444 !important; background: #fee2e2; }
        .kel-check { display: flex; align-items: center; gap: 8px; font-size: 13px; padding: 4px 6px; cursor: pointer; margin: 0; }
        .kel-check:hover { background: #f3f4f6; border-radius: 6px; }
        .kel-check input[type=checkbox] { width: auto; padding: 0; margin: 0; }
        .alert-item:hover { background: #f3f4f6; transform: translateY(-1px); }
        .alert-item .alert-top { display: flex; justify-content: space-between; align-items: center; }
        .alert-item .alert-missing { font-size: 12px; color: #6b7280; margin-top: 4px; white-space: normal; }

        .highlight-row td { background: #fde68a !important; transition: background-color .3s ease; }

        .completeness-badge {
            white-space: nowrap;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            vertical-align: middle;
            line-height: 1.4;
        }
        .ms-dd { position: relative; width: 200px; flex: 0 0 200px; }
        .ms-dd-sm { width: 130px; flex: 0 0 130px; }
        .ms-dd-btn {
            width: 100%; height: 38px; display: flex; justify-content: space-between; align-items: center;
            background: #fff; border: 1px solid #d1d5db; border-radius: 5px; padding: 0 10px;
            font-size: 14px; cursor: pointer;
        }
        .ms-dd-btn .ms-dd-label { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ms-dd-panel {
            position: absolute; top: 42px; left: 0; z-index: 9999; width: 260px;
            background: #fff; border: 1px solid #d1d5db; border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,.2); padding: 8px;
        }
        /* sel yang sedang aktif diberi garis biru, mirip Excel */
        #tableMonitoring tbody td:focus-within { outline: 2px solid #2563eb; outline-offset: -2px; }
        .ms-dd-search { margin-bottom: 4px; }
        .ms-dd-actions { display: flex; justify-content: space-between; font-size: 12px; margin: 6px 2px; }
        .ms-dd-list { max-height: 260px; overflow-y: auto; }
        .ms-dd-item { display: flex; align-items: center; gap: 8px; padding: 4px 6px; margin: 0; font-size: 13px; cursor: pointer; }
        .ms-dd-item:hover { background: #f3f4f6; border-radius: 6px; }
        .ms-dd-item input { width: auto; padding: 0; margin: 0; }
        /* ===== AREA DROPDOWN (checklist + search) ===== */
        .area-dd { position: relative; width: 220px; flex: 0 0 220px; }
        .area-dd-btn {
            width: 100%; height: 38px; display: flex; justify-content: space-between; align-items: center;
            background: #fff; border: 1px solid #d1d5db; border-radius: 5px; padding: 0 10px;
            font-size: 14px; cursor: pointer;
        }
        .area-dd-btn span:first-child { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .area-dd-panel {
            position: absolute; top: 42px; left: 0; z-index: 9999; width: 260px;
            background: #fff; border: 1px solid #d1d5db; border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,.2); padding: 8px;
        }
        #areaDDSearch { margin-bottom: 4px; }
        .area-dd-actions { display: flex; justify-content: space-between; font-size: 12px; margin: 6px 2px; }
        .area-dd-list { max-height: 260px; overflow-y: auto; }
        .area-dd-item { display: flex; align-items: center; gap: 8px; padding: 4px 6px; margin: 0; font-size: 13px; cursor: pointer; }
        .area-dd-item:hover { background: #f3f4f6; border-radius: 6px; }
        .area-dd-item input { width: auto; padding: 0; margin: 0; }

        #tableMonitoring select.status-select { min-width: 160px !important; width: 160px !important; }
        #tableMonitoring td:has(select.status-select) { min-width: 160px; }

        /* indikator baris yang sudah diedit tapi belum disimpan */
        tr.row-dirty td { background: #fef9c3 !important; }
        tr.row-dirty .save-btn { background: #f59e0b; }

        #btnSaveAll .badge { color: #111827; }

        #colMenu {
    position: fixed; z-index: 99998; width: 260px;
    background: #fff; border: 1px solid #d1d5db; border-radius: 10px;
    padding: 8px; box-shadow: 0 10px 25px rgba(0,0,0,.2);
}
th.th-colmenu { cursor: pointer; }
    </style>

</head>

<body>

    <!-- MODAL SHIPMENT LAUT (daftar shipment dimuat saat modal dibuka) -->
    <div class="modal fade" id="shipModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form action="/monitoring/update-transport-laut" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title">Shipment Laut</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <label>No Shipment</label>
                                <select name="no_shipment" id="shipNoShipment" class="form-select searchable">
                                    <option value="">Memuat daftar shipment...</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-2">
                                <label>Nama Kapal</label>
                                <input type="text" name="nama_kapal" id="shipNamaKapal" class="form-control">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label>ETD</label>
                                <input type="date" name="etd" id="shipEtd" class="form-control">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label>ETA</label>
                                <input type="date" name="eta" id="shipEta" class="form-control">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label>ATD</label>
                                <input type="date" name="atd" id="shipAtd" class="form-control">
                            </div>
                            <div class="col-md-6 mb-2">
                                <label>ATA</label>
                                <input type="date" name="ata" id="shipAta" class="form-control">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button class="btn btn-success">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="toast-container" id="toastContainer"></div>

    <div id="kelengkapanMenu" style="display:none;">
        <button type="button" id="btnKelSort" class="kel-btn">↕ Sort</button>
        <button type="button" id="btnKelFilter" class="kel-btn">🔍 Filter</button>
        <div id="kelFilterPanel" style="display:none; margin-top:6px;">
            <label class="kel-check"><input type="checkbox" class="kel-chk" value="lengkap"> ✅ Lengkap</label>
            <label class="kel-check"><input type="checkbox" class="kel-chk" value="belum_lengkap"> ❌ Belum lengkap (sudah lewat estimasi)</label>
            <label class="kel-check"><input type="checkbox" class="kel-chk" value="belum_jatuh_tempo"> ➖ Belum jatuh tempo</label>
            <label class="kel-check"><input type="checkbox" class="kel-chk" value="sampai_tujuan"> 🚚 Sampai Tujuan (belum bongkar)</label>
        </div>
    </div>
    
    <div id="colMenu" style="display:none;">
        <button type="button" id="btnColSort" class="kel-btn">↕ Sort</button>
        <button type="button" id="btnColFilter" class="kel-btn">🔍 Filter</button>
        <div id="colFilterPanel" style="display:none; margin-top:6px;">
            <input type="text" id="colFilterSearch" placeholder="Cari..." autocomplete="off" style="margin-bottom:4px;">
            <div class="ms-dd-actions"><a href="#" id="colFilterAll">Pilih semua</a><a href="#" id="colFilterClear">Hapus</a></div>
            <div class="ms-dd-list" id="colFilterList"></div>
        </div>
    </div>



    <div class="container-fluid px-3">
        @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="title">🚚 DATA MONITORING</div>

        <div class="mb-3 d-flex align-items-center gap-2">
          <button type="button" id="btnExport" class="btn btn-success"
        data-url="{{ route('monitoring.export') }}">Export Excel</button>
<button type="button" id="btnExportReport" class="btn btn-warning"
        data-url="{{ route('monitoring.exportReport') }}">📊 Export Dashboard + Slicer</button>

            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#shipModal">
                + Shipment Laut
            </button>
            <button type="button" id="btnHitungUlang" class="btn btn-primary">🔄 Hitung Ulang SLA</button>

            <button id="btnSaveAll" type="button" class="btn btn-primary">
                <span id="btnSaveAllLabel">💾 Simpan Semua</span>
                <span class="badge bg-light" id="dirtyCount">0</span>
                <small class="ms-1">(<span id="editedCount">0</span> data diedit)</small>
            </button>

            {{-- Ganti periode = balik ke halaman pilih periode --}}
            <a href="{{ route('monitoring.periode') }}" class="btn btn-outline-primary">📅 Ganti Periode</a>
            <span id="periodeLabel" class="fw-bold"></span>
        </div>

        <div class="filter-box">

            {{-- PIC --}}
            <div class="ms-dd" data-key="pic_monitoring" data-label="PIC Monitoring">
                <button type="button" class="ms-dd-btn"><span class="ms-dd-label">PIC Monitoring</span><span>▾</span></button>
                <div class="ms-dd-panel" style="display:none;">
                    <input type="text" class="ms-dd-search" placeholder="Cari..." autocomplete="off">
                    <div class="ms-dd-actions"><a href="#" class="ms-dd-all">Pilih semua</a><a href="#" class="ms-dd-clear">Hapus</a></div>
                    <div class="ms-dd-list">
                        @foreach($picList as $pic)
                        <label class="ms-dd-item"><input type="checkbox" class="ms-chk" value="{{ $pic }}"><span>{{ $pic }}</span></label>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- DIST CHANNEL --}}
            <div class="ms-dd" data-key="dist_channel" data-label="DIST CHANNEL">
                <button type="button" class="ms-dd-btn"><span class="ms-dd-label">DIST CHANNEL</span><span>▾</span></button>
                <div class="ms-dd-panel" style="display:none;">
                    <input type="text" class="ms-dd-search" placeholder="Cari..." autocomplete="off">
                    <div class="ms-dd-actions"><a href="#" class="ms-dd-all">Pilih semua</a><a href="#" class="ms-dd-clear">Hapus</a></div>
                    <div class="ms-dd-list">
                        @foreach($distChannelList as $dc)
                        <label class="ms-dd-item"><input type="checkbox" class="ms-chk" value="{{ $dc }}"><span>{{ $dc }}</span></label>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- AREA --}}
            <div class="area-dd" id="areaDD">
                <button type="button" class="area-dd-btn" id="areaDDBtn">
                    <span id="areaDDLabel">AREA</span> <span>▾</span>
                </button>
                <div class="area-dd-panel" id="areaDDPanel" style="display:none;">
                    <input type="text" id="areaDDSearch" placeholder="Cari area..." autocomplete="off">
                    <div class="area-dd-actions">
                        <a href="#" id="areaDDAll">Pilih semua</a>
                        <a href="#" id="areaDDClear">Hapus</a>
                    </div>
                    <div class="area-dd-list" id="areaDDList">
                        @foreach($areaList as $area)
                        <label class="area-dd-item">
                            <input type="checkbox" class="area-chk" value="{{ $area }}">
                            <span>{{ $area }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- BULAN --}}
            <div class="ms-dd ms-dd-sm" data-key="bulan" data-label="BULAN">
                <button type="button" class="ms-dd-btn"><span class="ms-dd-label">BULAN</span><span>▾</span></button>
                <div class="ms-dd-panel" style="display:none;">
                    <div class="ms-dd-actions"><a href="#" class="ms-dd-all">Pilih semua</a><a href="#" class="ms-dd-clear">Hapus</a></div>
                    <div class="ms-dd-list">
                        @for($i=1; $i<=12; $i++)
                        <label class="ms-dd-item"><input type="checkbox" class="ms-chk" value="{{ $i }}"><span>{{ $i }}</span></label>
                        @endfor
                    </div>
                </div>
            </div>

            {{-- TAHUN --}}
            <div class="ms-dd ms-dd-sm" data-key="tahun" data-label="TAHUN">
                <button type="button" class="ms-dd-btn"><span class="ms-dd-label">TAHUN</span><span>▾</span></button>
                <div class="ms-dd-panel" style="display:none;">
                    <div class="ms-dd-actions"><a href="#" class="ms-dd-all">Pilih semua</a><a href="#" class="ms-dd-clear">Hapus</a></div>
                    <div class="ms-dd-list">
                        @for($i=2023; $i<=2030; $i++)
                        <label class="ms-dd-item"><input type="checkbox" class="ms-chk" value="{{ $i }}"><span>{{ $i }}</span></label>
                        @endfor
                    </div>
                </div>
            </div>

            {{-- RESET --}}
            <button type="button" class="btn btn-secondary btn-sm" id="btnResetFilter" style="height:38px;">
                🔄 Reset Filter
            </button>
        </div>

        <div class="d-flex gap-3 mb-3 align-items-end">
            <div>
                <label class="form-label fw-bold">Filter Tanggal Shipment</label>
                <div class="input-group" style="min-width:260px;">
                    <input type="text" id="filterTglShipment" class="form-control" placeholder="Pilih tanggal shipment">
                    <button type="button" class="btn btn-outline-secondary" id="btnResetTglShipment" title="Hapus filter">X</button>
                </div>
            </div>
            <div>
                <label class="form-label fw-bold">Filter Tanggal Keluar Gudang</label>
                <input type="text" id="filterKeluarGudangTgl" class="form-control"
                       placeholder="Pilih rentang tanggal" style="min-width:260px;">
            </div>
            <div>
                <label class="form-label fw-bold">Export: Dari Tanggal</label>
                <input type="date" id="exportTglDari" class="form-control">
            </div>
            <div>
                <label class="form-label fw-bold">Sampai Tanggal</label>
                <input type="date" id="exportTglSampai" class="form-control">
            </div>
        </div>

        {{-- ===== SUMMARY: FIELD YANG PALING BANYAK KOSONG ===== --}}
        <div class="card mb-3">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                <b style="font-size:14px; color:#374151;">📋 Field belum lengkap:</b>
            </div>
            <div class="missing-field-box" id="missingFieldSummary">
                <span class="badge gray">Menghitung...</span>
            </div>
        </div>

        {{-- ===== ALERT CONTROL BOX ===== --}}
        <div class="card mb-3" id="alertControlBox">
            <div class="box-header">
                <b>🔔 Alert Control — Lewat Estimasi Tiba</b>
                <span class="badge red" id="alertControlCount">0 Alert</span>
            </div>
            <div id="alertControlList">
                <div class="p-2" style="color:#6b7280; font-size:13px;">Memuat data...</div>
            </div>
        </div>

        <div class="card">
            <table id="tableMonitoring" class="display nowrap">
           <thead>
    <tr>
        <th class="th-colmenu" data-key="keluar_gudang">Tanggal Keluar Gudang <span class="col-ind"></span></th>
        <th class="editable">Act PGI Date</th>
        <th class="th-colmenu" data-key="dist_channel">Dist Channel <span class="col-ind"></span></th>
        <th class="th-colmenu" data-key="area">Area <span class="col-ind"></span></th>
        <th class="th-colmenu" data-key="no_shipment">No Shipment <span class="col-ind"></span></th>
        <th class="th-colmenu" data-key="tujuan">Tujuan <span class="col-ind"></span></th>
        <th class="th-colmenu" data-key="ekpedisi">Ekspedisi <span class="col-ind"></span></th>
        <th class="editable">PIC</th>
        <th class="editable">Status</th>
        <th class="th-colmenu" data-key="alert">Alert <span class="col-ind"></span></th>

        <th class="editable">Urutan Bongkar</th>
        <th class="th-colmenu" data-key="estimasi_tiba">Estimasi Tiba <span class="col-ind"></span></th>

        <th class="editable">Tanggal Tiba</th>
        <th class="editable">Tanggal Bongkar</th>
        <th class="editable">Reason Tiba</th>
        <th class="editable">Reason Bongkar</th>
        <th class="editable">ETD</th>
        <th class="editable">ETA</th>
        <th class="editable">ATD</th>
        <th class="editable">ATA</th>
        <th class="editable">Nama Kapal</th>
        <th class="editable">Remarks</th>

        <th class="th-colmenu" data-key="lama_perjalanan">Lama Perjalanan <span class="col-ind"></span></th>
        <th class="th-colmenu" data-key="sla_tiba">SLA Tiba <span class="col-ind"></span></th>
        <th class="th-colmenu" data-key="status_bongkar">Status Bongkar <span class="col-ind"></span></th>
        <th class="th-colmenu" data-key="overstay_days">Overstay <span class="col-ind"></span></th>
        <th class="th-colmenu" data-key="sla_bongkar">SLA Bongkar <span class="col-ind"></span></th>

        <th class="th-colmenu" data-key="total_do_qty_car">Total DO Qty <span class="col-ind"></span></th>
        <th class="editable">Selisih Qty Do</th>
        <th class="editable">Biaya Kuli</th>
        <th class="th-colmenu" data-key="total_biaya_kuli">Total Biaya kuli <span class="col-ind"></span></th>
        <th class="th-colmenu" data-key="qty_monitoring">Qty Actual Do <span class="col-ind"></span></th>
        <th class="editable">Reason Qty</th>

        <th class="th-kelengkapan" style="cursor:pointer;">Kelengkapan Data <span class="kel-ind"></span></th>
        <th>Action</th>
    </tr>
</thead>
                <tbody></tbody>
            </table>

            <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

            <script>
                // periode dipilih di halaman "Pilih Periode" lalu dikirim lewat URL (?periode[]=11-2026)
                let periodeAktif = @json($periode);

                function updatePeriodeLabel() {
                    $('#periodeLabel').text(
                        periodeAktif.length
                            ? 'Periode: ' + periodeAktif.map(v => v === '__kosong__' ? '(Tanpa periode)' : v).join(', ')
                            : ''
                    );
                }

                let table;
                let keluarFp = null;
                let kelSort = '';     // '', 'desc', 'asc'
                let kelFilter = [];
                let lastOrderStr = null;
                let editedRowIds = new Set(); // id baris yang PERNAH diedit selama sesi ini
let colFilters = {};                    // { key: [nilai, ...] }
let colSort = { key: '', dir: '' };
let colActiveKey = null;
let colValuesReq = null;
let colTimer = null;
                // ================= FILTER TANGGAL SHIPMENT (kalender + badge) =================
                let tglShipmentFilter = '';
                let shipmentDates = {};   // { 'YYYY-MM-DD': {total, belum} }
                let fpShip = null;

                // "10-2026" -> 1 Okt 2026; '__kosong__' diabaikan. Kalau multi periode, ambil yang paling awal.
                function periodeAwal() {
                    const list = periodeAktif
                        .map(p => /^(\d{2})-(\d{4})$/.exec(p))
                        .filter(Boolean)
                        .map(m => new Date(+m[2], +m[1] - 1, 1))
                        .sort((a, b) => a - b);
                    return list[0] || null;
                }

                function jumpKePeriode(instance) {
                    const d = periodeAwal();
                    if (d && instance.selectedDates.length === 0) instance.jumpToDate(d, true);
                }

                // ---- Data kalender diambil LAZY: hanya saat kalender dibuka, dan hanya kalau filter berubah ----
                let shipmentDatesStale = true;
                let shipmentDatesReq = null;

                function markShipmentDatesStale() {
                    shipmentDatesStale = true;
                    if (fpShip && fpShip.isOpen) fetchShipmentDates();   // kalau kebetulan sedang terbuka
                }

                function fetchShipmentDates() {
                    if (!periodeAktif.length) { shipmentDates = {}; shipmentDatesStale = false; if (fpShip) fpShip.redraw(); return; }
                    shipmentDatesStale = false;
                    if (shipmentDatesReq) shipmentDatesReq.abort();

                    // tanggal_shipment sengaja TIDAK dikirim, supaya kalender tetap menampilkan semua tanggal di periode
                    shipmentDatesReq = $.getJSON("{{ route('monitoring.shipmentDates') }}", {
                        periode: periodeAktif,
                        pic_monitoring: getMulti('pic_monitoring'),
                        dist_channel: getMulti('dist_channel'),
                        area: getSelectedAreas(),
                        bulan: getMulti('bulan'),
                        tahun: getMulti('tahun'),
                        keluar_gudang_dari: getKeluarRange().dari,
                        keluar_gudang_sampai: getKeluarRange().sampai
                    }, function (res) {
                        shipmentDates = res || {};
                        if (fpShip) { fpShip.redraw(); jumpKePeriode(fpShip); }
                    }).fail(function (xhr, st) {
                        if (st !== 'abort') shipmentDatesStale = true;
                    });
                }

                // ================= MULTI-SELECT GENERIK (PIC, Dist Channel, Bulan, Tahun) =================
                function getMulti(key) {
                    return $('.ms-dd[data-key="' + key + '"] .ms-chk:checked').map(function() { return this.value; }).get();
                }
                function getKeluarRange() {
                    if (!keluarFp || !keluarFp.selectedDates.length) return { dari: '', sampai: '' };
                    const s = keluarFp.selectedDates;
                    const fmt = d => keluarFp.formatDate(d, 'Y-m-d');
                    return { dari: fmt(s[0]), sampai: fmt(s[s.length - 1]) };
                }

                function updateMultiLabel($dd) {
                    const vals = $dd.find('.ms-chk:checked').map(function() { return this.value; }).get();
                    let label = $dd.data('label');
                    if (vals.length === 1) label = vals[0];
                    else if (vals.length === 2) label = vals.join(', ');
                    else if (vals.length > 2) label = vals.length + ' dipilih';
                    $dd.find('.ms-dd-label').text(label).css('font-weight', vals.length ? '600' : '400');
                }

                let msTimer = null;
                function applyMultiFilter($dd) {
                    updateMultiLabel($dd);
                    clearTimeout(msTimer);
                    msTimer = setTimeout(function() {
                        table.draw();
                        loadAlertControl(false);
                    }, 300);
                }

                // buka/tutup panel (tutup panel lain)
                $(document).on('click', '.ms-dd-btn', function(e) {
                    e.stopPropagation();
                    const $panel = $(this).siblings('.ms-dd-panel');
                    $('.ms-dd-panel').not($panel).hide();
                    $('#areaDDPanel').hide();
                    $panel.toggle();
                    if ($panel.is(':visible')) $panel.find('.ms-dd-search').trigger('focus');
                });
                $(document).on('click', '.ms-dd-panel', function(e) { e.stopPropagation(); });
                $(document).on('click', function(e) {
                    if (!$(e.target).closest('.ms-dd').length) $('.ms-dd-panel').hide();
                });

                // search dalam panel
                $(document).on('input', '.ms-dd-search', function() {
                    const q = $(this).val().toLowerCase().trim();
                    $(this).closest('.ms-dd-panel').find('.ms-dd-item').each(function() {
                        $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1);
                    });
                });

                $(document).on('change', '.ms-chk', function() { applyMultiFilter($(this).closest('.ms-dd')); });

                $(document).on('click', '.ms-dd-all', function(e) {
                    e.preventDefault();
                    const $dd = $(this).closest('.ms-dd');
                    $dd.find('.ms-dd-item:visible .ms-chk').prop('checked', true);
                    applyMultiFilter($dd);
                });
                $(document).on('click', '.ms-dd-clear', function(e) {
                    e.preventDefault();
                    const $dd = $(this).closest('.ms-dd');
                    $dd.find('.ms-chk').prop('checked', false);
                    applyMultiFilter($dd);
                });

                // ================= AREA DROPDOWN (checklist + search) =================
                function getSelectedAreas() {
                    return $('.area-chk:checked').map(function() { return this.value; }).get();
                }

                function updateAreaLabel() {
                    const vals = getSelectedAreas();
                    let label = 'AREA';
                    if (vals.length === 1) label = vals[0];
                    else if (vals.length === 2) label = vals.join(', ');
                    else if (vals.length > 2) label = vals.length + ' area dipilih';
                    $('#areaDDLabel').text(label).css('font-weight', vals.length ? '600' : '400');
                }

                let areaTimer = null;
                function applyAreaFilter() {
                    updateAreaLabel();
                    clearTimeout(areaTimer);
                    areaTimer = setTimeout(function() { // debounce supaya klik cepat tidak banjir request
                        table.draw();
                        loadAlertControl(false);
                    }, 300);
                }

                // buka / tutup panel
                $(document).on('click', '#areaDDBtn', function(e) {
                    e.stopPropagation();
                    $('#areaDDPanel').toggle();
                    if ($('#areaDDPanel').is(':visible')) $('#areaDDSearch').trigger('focus');
                });

                // klik di dalam panel jangan menutup panel
                $(document).on('click', '#areaDDPanel', function(e) { e.stopPropagation(); });

                // klik di luar -> tutup
                $(document).on('click', function(e) {
                    if (!$(e.target).closest('#areaDD').length) $('#areaDDPanel').hide();
                });

                // search di dalam dropdown
                $(document).on('input', '#areaDDSearch', function() {
                    const q = $(this).val().toLowerCase().trim();
                    $('.area-dd-item').each(function() {
                        $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1);
                    });
                });

                // centang / hapus centang satu area
                $(document).on('change', '.area-chk', applyAreaFilter);

                // pilih semua (hanya yang tampil sesuai hasil search)
                $(document).on('click', '#areaDDAll', function(e) {
                    e.preventDefault();
                    $('.area-dd-item:visible .area-chk').prop('checked', true);
                    applyAreaFilter();
                });

                // hapus semua
                $(document).on('click', '#areaDDClear', function(e) {
                    e.preventDefault();
                    $('.area-chk').prop('checked', false);
                    applyAreaFilter();
                });

                // ================= MODAL SHIPMENT LAUT: daftar shipment dimuat saat modal dibuka =================
                let shipListLoaded = false;

                function loadShipmentList() {
                    $('#shipNoShipment').html('<option value="">Memuat daftar shipment...</option>');
                    $.getJSON("{{ route('monitoring.shipmentList') }}", { periode: periodeAktif }, function(res) {
                        let html = '<option value="">Pilih Shipment</option>';
                        (res || []).forEach(function(s) {
                            html += '<option value="' + esc(s.no_shipment) + '"'
                                + ' data-nama-kapal="' + esc(s.nama_kapal) + '"'
                                + ' data-etd="' + esc(s.etd) + '"'
                                + ' data-eta="' + esc(s.eta) + '"'
                                + ' data-atd="' + esc(s.atd) + '"'
                                + ' data-ata="' + esc(s.ata) + '">'
                                + esc(s.no_shipment) + ' - ' + esc(s.tujuan) + '</option>';
                        });
                        $('#shipNoShipment').html(html).val('').trigger('change');
                        shipListLoaded = true;
                    }).fail(function() {
                        $('#shipNoShipment').html('<option value="">Gagal memuat, tutup lalu buka lagi</option>');
                    });
                }

                // Bootstrap 5 memicu event native (bukan event jQuery), jadi pakai addEventListener
                document.addEventListener('DOMContentLoaded', function() {
                    const el = document.getElementById('shipModal');
                    if (el) el.addEventListener('show.bs.modal', function() {
                        if (!shipListLoaded) loadShipmentList();
                    });
                });

                // ================= PENGINIT BERTAHAP (supaya tabel langsung tampil, plugin menyusul) =================
                let pickerToken = 0;   // dinaikkan tiap draw -> loop lama otomatis berhenti

                function runChunked(items, size, fn, token) {
                    let i = 0;
                    (function step() {
                        if (token !== pickerToken) return;
                        const end = Math.min(i + size, items.length);
                        for (; i < end; i++) fn(items[i]);
                        if (i < items.length) setTimeout(step, 0);
                    })();
                }

                $(document).ready(function() {

                    // failsafe: paksa tombol Simpan Semua selalu bisa diklik
                    $('#btnSaveAll').prop('disabled', false);

                    // ================= DATATABLES SERVER-SIDE =================
                    table = $('#tableMonitoring').DataTable({
                        processing: true,
                        serverSide: true,
                        autoWidth: false,
                        searchDelay: 600,
                        ajax: {
                            url: "{{ route('monitoring.datalogistik.ajax') }}",
                            data: function(d) {
                                d.periode        = periodeAktif;
                                d.pic_monitoring = getMulti('pic_monitoring');
                                d.dist_channel   = getMulti('dist_channel');
                                d.area           = getSelectedAreas();
                                d.bulan          = getMulti('bulan');
                                d.tahun          = getMulti('tahun');
                                const kg = getKeluarRange();
                                d.keluar_gudang_dari   = kg.dari;
                                d.keluar_gudang_sampai = kg.sampai;
                                d.tanggal_shipment = tglShipmentFilter;

                                                              // kalau user klik sort kolom editable, sort kelengkapan & sort header otomatis dilepas
                                let curOrder = JSON.stringify(d.order);
                                if (lastOrderStr !== null && curOrder !== lastOrderStr) {
                                    if (kelSort) { kelSort = ''; updateKelIndicator(); }
                                    if (colSort.key) { colSort = { key: '', dir: '' }; updateColIndicators(); }
                                }
                                lastOrderStr = curOrder;

                                d.kelengkapan = kelFilter;
                                d.kelengkapan_sort = kelSort;
                                d.col_filter = colFilters;
                                d.col_sort_key = colSort.key;
                                d.col_sort_dir = colSort.dir;
                            }
                        },
                        scrollX: true,
                        scrollY: 'calc(100vh - 220px)',
                        scrollCollapse: true,
                        pageLength: 25,
                        lengthMenu: [25, 50, 100, 200],
                        ordering: true,
                        order: [[4, 'asc']], // default: No Shipment ascending
                        deferRender: true,
                        language: {
                            search: "Cari:",
                            lengthMenu: "Tampilkan _MENU_ data",
                            info: "Menampilkan _START_ - _END_ dari _TOTAL_ data",
                            processing: "Memuat data...",
                            paginate: { previous: "«", next: "»" }
                        },
                    columnDefs: [
    { width: "120px", targets: [0, 1, 2, 6, 9] },
    { width: "160px", targets: [8] },
    { width: "140px", targets: [3] },
    { width: "350px", targets: 4 },
    { width: "150px", targets: [5] },
    { width: "180px", targets: [27, 30] },
{ width: "185px", targets: [12, 13] },
    { width: "220px", targets: [33] },
    // kolom badge/HTML hasil kalkulasi -> tidak bisa di-sort
{ orderable: false, targets: [0, 2, 3, 4, 5, 6, 9, 11, 22, 23, 24, 25, 26, 27, 30, 31, 33, 34] },
],
                        createdRow: function(row, data, dataIndex) {
                            let $btn = $(row).find('.save-btn');
                            $(row).attr('data-id', $btn.data('id'));
                        }
                    });

                    keluarFp = flatpickr('#filterKeluarGudangTgl', {
                        mode: 'range',
                        dateFormat: 'Y-m-d',
                        altInput: true,
                        altFormat: 'd-m-Y',
                        locale: { rangeSeparator: ' s/d ' },
                        onChange: function(selectedDates) {
                            // reload hanya kalau rentang sudah lengkap (2 tanggal) atau dikosongkan
                            if (selectedDates.length === 2 || selectedDates.length === 0) {
                                table.draw();
                                loadAlertControl(false);
                            }
                        }
                    });

                    // kalender tanggal shipment (badge merah = masih ada yang belum bongkar)
                    fpShip = flatpickr('#filterTglShipment', {
                        dateFormat: 'Y-m-d',
                        altInput: true,
                        altFormat: 'd/m/Y',
                        onReady: (s, d, inst) => jumpKePeriode(inst),
                        onOpen: (s, d, inst) => {
                            jumpKePeriode(inst);
                            if (shipmentDatesStale) fetchShipmentDates();   // baru request saat kalender dibuka
                        },
                        onDayCreate: function (dObj, dStr, instance, dayElem) {
                            const info = shipmentDates[instance.formatDate(dayElem.dateObj, 'Y-m-d')];
                            if (!info) return;

                            if (info.belum > 0) {
                                dayElem.classList.add('ship-pending');
                                dayElem.title = info.belum + ' dari ' + info.total + ' shipment belum bongkar';
                                const b = document.createElement('span');
                                b.className = 'ship-badge';
                                b.textContent = info.belum;
                                dayElem.appendChild(b);
                            } else {
                                dayElem.classList.add('ship-done');
                                dayElem.title = 'Semua ' + info.total + ' shipment sudah selesai';
                            }
                        },
                        onChange: function (sel, dateStr) {
                            tglShipmentFilter = dateStr;      // '' kalau dihapus
                            table.draw();
                            loadAlertControl(false);
                        }
                    });

                    $('#btnResetTglShipment').on('click', function () { fpShip.clear(); });

                    $('#shipNoShipment').on('change', function() {
                        let opt = $(this).find('option:selected');
                        $('#shipNamaKapal').val(opt.data('nama-kapal') || '');
                        $('#shipEtd').val(opt.data('etd') || '');
                        $('#shipEta').val(opt.data('eta') || '');
                        $('#shipAtd').val(opt.data('atd') || '');
                        $('#shipAta').val(opt.data('ata') || '');
                    });

                    $('#btnResetFilter').on('click', function() {
                        $('.ms-chk').prop('checked', false);
                        $('.ms-dd').each(function() { updateMultiLabel($(this)); });
                        $('.ms-dd-search').val('');
                        $('.ms-dd-item').show();
                        $('.area-chk').prop('checked', false);
                        $('#areaDDSearch').val('');
                        $('.area-dd-item').show();
                        updateAreaLabel();

                        keluarFp.clear(false);
                        fpShip.clear(false);
                        tglShipmentFilter = '';

                                            kelSort = ''; kelFilter = [];
                        $('.kel-chk').prop('checked', false);
                        updateKelIndicator();

                        colFilters = {}; colSort = { key: '', dir: '' };   // <-- tambah
                        updateColIndicators();                              // <-- tambah

                        table.draw();
                        loadAlertControl(false);
                    });

                    $('.filter-box .searchable').select2({ width: '180px' });
                    $('#shipModal .searchable').select2({ width: '100%', dropdownParent: $('#shipModal') });

                    $('#shipModal form').on('submit', function(e) {
                        e.preventDefault();
                        $.ajax({
                            url: $(this).attr('action'),
                            type: 'POST',
                            data: $(this).serialize(),
                            success: function(res) {
                                // bootstrap 5: plugin jQuery .modal() tidak ada (bootstrap dimuat sebelum jQuery)
                                bootstrap.Modal.getOrCreateInstance(document.getElementById('shipModal')).hide();
                                $('#shipModal form')[0].reset();
                                shipListLoaded = false;   // data kapal berubah -> muat ulang saat modal dibuka lagi
                                alert(res.message);
                                table.draw(false);
                            },
                            error: function() { alert('Gagal update data'); }
                        });
                    });

                    // setelah tiap draw: plugin diinisialisasi BERTAHAP supaya browser tidak freeze
                    table.on('draw.dt', function() {
                        pickerToken++;
                        initReasonSelect(pickerToken);
                        initDateTimePickers(pickerToken);
                        setTimeout(function() {
                            table.columns.adjust();
                        }, 0);
                        updateDirtyCount();
                    });

                    $(window).on('resize', function() {
                        if (table) {
                            table.columns.adjust();
                        }
                    });

                    // ================= INIT HALAMAN =================
                    updatePeriodeLabel();

                    // Alert Control dimuat SETELAH tabel utama tampil (tidak berebut dengan request tabel).
                    // Kalender tanggal shipment tidak dimuat di sini, baru saat kalender dibuka.
                    table.one('draw.dt', function() {
                        setTimeout(function() { loadAlertControl(true); }, 300);
                    });
                });   // <-- penutup $(document).ready
// ================= HEADER MENU (sort & filter kolom non-editable) =================
function updateColIndicators() {
    $('th.th-colmenu').each(function () {
        const key = $(this).data('key');
        let t = '';
        if (colSort.key === key) t += colSort.dir === 'asc' ? ' ⬆' : ' ⬇';
        const n = (colFilters[key] || []).length;
        if (n) t += ' 🔍' + n;
        $(this).find('.col-ind').text(t);
    });
}

function updateColSortBtn() {
    $('#btnColSort').text(
        colSort.key === colActiveKey && colSort.dir === 'asc'  ? '⬆ Sort: Kecil → Besar (A-Z)' :
        colSort.key === colActiveKey && colSort.dir === 'desc' ? '⬇ Sort: Besar → Kecil (Z-A)' : '↕ Sort'
    );
}

// klik header -> buka menu
$(document).on('click', 'th.th-colmenu', function (e) {
    e.stopPropagation();
    const key = $(this).data('key');
    const $m = $('#colMenu');

    if ($m.is(':visible') && colActiveKey === key) { $m.hide(); return; }

    colActiveKey = key;
    $('#kelengkapanMenu').hide();
    $('#colFilterPanel').hide();
    $('#colFilterList').empty();
    $('#colFilterSearch').val('');
    updateColSortBtn();

    const r = this.getBoundingClientRect();
    $m.css({ top: r.bottom + 4, left: Math.max(8, Math.min(r.left, window.innerWidth - 280)) }).show();
});

// klik di luar -> tutup
$(document).on('click', function (e) {
    if (!$(e.target).closest('#colMenu').length) $('#colMenu').hide();
});

// Sort: off -> asc -> desc -> off
$('#btnColSort').on('click', function () {
    const k = colActiveKey;
    const next = colSort.key === k ? (colSort.dir === 'asc' ? 'desc' : '') : 'asc';
    colSort = next ? { key: k, dir: next } : { key: '', dir: '' };

    if (colSort.key) { kelSort = ''; updateKelIndicator(); }   // satu sort aktif saja
    updateColIndicators();
    $('#colMenu').hide();
    table.draw();
});

// Filter: tampilkan checklist
$('#btnColFilter').on('click', function () {
    const $p = $('#colFilterPanel');
    $p.toggle();
    if ($p.is(':visible')) loadColValues(colActiveKey);
});

function loadColValues(key) {
    const $list = $('#colFilterList').html('<div style="font-size:13px;color:#6b7280;padding:6px;">Memuat...</div>');
    if (colValuesReq) colValuesReq.abort();

    const kg = getKeluarRange();
    colValuesReq = $.getJSON("{{ route('monitoring.columnValues') }}", {
        key: key,
        periode: periodeAktif,
        tanggal_shipment: tglShipmentFilter,
        pic_monitoring: getMulti('pic_monitoring'),
        dist_channel: getMulti('dist_channel'),
        area: getSelectedAreas(),
        bulan: getMulti('bulan'),
        tahun: getMulti('tahun'),
        keluar_gudang_dari: kg.dari,
        keluar_gudang_sampai: kg.sampai
    }, function (res) {
        const sel = new Set(colFilters[key] || []);
        if (!res.length) { $list.html('<div style="font-size:13px;color:#6b7280;padding:6px;">Tidak ada data</div>'); return; }
        $list.html(res.map(function (o) {
            return '<label class="ms-dd-item"><input type="checkbox" class="col-chk" value="' + esc(o.v) + '"'
                + (sel.has(o.v) ? ' checked' : '') + '><span>' + esc(o.l) + '</span></label>';
        }).join(''));
    }).fail(function (xhr, st) {
        if (st !== 'abort') $list.html('<div style="font-size:13px;color:#ef4444;padding:6px;">Gagal memuat</div>');
    });
}

function applyColFilter() {
    const key = colActiveKey;
    const vals = $('#colFilterList .col-chk:checked').map(function () { return this.value; }).get();
    if (vals.length) colFilters[key] = vals; else delete colFilters[key];
    updateColIndicators();
    clearTimeout(colTimer);
    colTimer = setTimeout(function () { table.draw(); }, 300);
}

$(document).on('change', '.col-chk', applyColFilter);

$('#colFilterSearch').on('input', function () {
    const q = $(this).val().toLowerCase().trim();
    $('#colFilterList .ms-dd-item').each(function () {
        $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1);
    });
});

$('#colFilterAll').on('click', function (e) {
    e.preventDefault();
    $('#colFilterList .ms-dd-item:visible .col-chk').prop('checked', true);
    applyColFilter();
});
$('#colFilterClear').on('click', function (e) {
    e.preventDefault();
    $('#colFilterList .col-chk').prop('checked', false);
    applyColFilter();
});
                function esc(s) {
                    return String(s ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#39;');
                }

                // ================= ALERT CONTROL =================
                // fromSave = true -> dipanggil setelah simpan (kalender hanya ditandai kedaluwarsa)
                let alertReq = null;
                function loadAlertControl(showToastIfAny, fromSave) {
                    markShipmentDatesStale();

                    if (alertReq) alertReq.abort();   // request lama dibatalkan kalau filter berubah cepat

                    alertReq = $.ajax({
                        url: "{{ route('monitoring.alerts') }}",
                        type: 'GET',
                        data: {
                            periode: periodeAktif,
                            tanggal_shipment: tglShipmentFilter,
                            pic_monitoring: getMulti('pic_monitoring'),
                            dist_channel: getMulti('dist_channel'),
                            area: getSelectedAreas(),
                            bulan: getMulti('bulan'),
                            tahun: getMulti('tahun'),
                            keluar_gudang_dari:   getKeluarRange().dari,
                            keluar_gudang_sampai: getKeluarRange().sampai,
                        },
                        success: function(res) {
                            renderMissingFieldSummary(res.missingSummary);
                            renderAlertControl(res.alerts, res.totalAlert);

                            if (showToastIfAny && res.alerts.length > 0) {
                                showToastMsg('⚠ ' + res.totalAlert + ' shipment sudah lewat estimasi tiba, tapi Tgl Tiba/Tgl Bongkar belum diisi');
                            }
                        }
                    });
                }

                // setelah SAVE: alert control di-refresh dengan debounce supaya tidak tiap edit memicu query berat
                let alertSaveTimer = null;
                function loadAlertControlDebounced() {
                    clearTimeout(alertSaveTimer);
                    alertSaveTimer = setTimeout(function() { loadAlertControl(false, true); }, 1500);
                }

                function renderMissingFieldSummary(missingSummary) {
                    let entries = Object.entries(missingSummary || {}).sort((a, b) => b[1] - a[1]);

                    if (entries.length === 0) {
                        $('#missingFieldSummary').html('<span class="badge green">✅ Semua data lengkap</span>');
                        return;
                    }

                    let html = entries.map(function(e) {
                        return '<span class="badge red">' + e[0] + ': ' + e[1] + '</span>';
                    }).join(' ');

                    $('#missingFieldSummary').html(html);
                }

                function renderAlertControl(alertList, totalAlert) {
                    $('#alertControlCount').text((totalAlert ?? alertList.length) + ' Alert');

                    if (!alertList || alertList.length === 0) {
                        $('#alertControlList').html('<div class="p-2" style="color:#22c55e;">✅ Tidak ada shipment yang lewat estimasi tiba</div>');
                        return;
                    }

                    let html = alertList.map(function(a) {
                        let sev = a.emptyCount === 2 ? 'red' : 'orange';
                        let estimasiInfo = a.estimasi ? (' • Estimasi ' + esc(a.estimasi)) : '';
                        return '' +
                            '<div class="alert-item" data-shipment="' + esc(a.shipment) + '">' +
                                '<div class="alert-top">' +
                                    '<b style="font-size:17px;">🚚 ' + esc(a.shipment) + '</b>' +
                                    '<span class="badge ' + sev + '">' + a.emptyCount + ' kosong</span>' +
                                '</div>' +
                                '<div style="font-size:16px;margin-top:2px;">' +
                                    '<b>' + esc(a.tujuan || '-') + '</b>' +
                                    '<b> • ' + esc(a.area || '-') + '</b>' +
                                    '<b> • ' + esc(a.pic_monitoring || '-') + '</b>' +
                                '</div>' +
                                '<div class="alert-missing">Belum diisi: ' + a.missing.join(', ') + estimasiInfo + '</div>' +
                            '</div>';
                    }).join('');

                    $('#alertControlList').html(html);
                }

                // Klik item alert -> filter tabel by no_shipment (server-side search)
                $(document).on('click', '.alert-item', function() {
                    let shipment = $(this).data('shipment');
                    table.search(shipment).draw();
                    $('html, body').animate({ scrollTop: $('#tableMonitoring').offset().top - 80 }, 400);
                });

                function showToastMsg(msg) {
                    let toast = $('<div class="toast"><strong>Perhatian</strong>' + msg + '</div>');
                    $('#toastContainer').append(toast);
                    setTimeout(function() {
                        toast.fadeOut(400, function() { toast.remove(); });
                    }, 6000);
                }

                // ================= KELENGKAPAN: sort & filter =================
                function updateKelIndicator() {
                    let t = '';
                    if (kelSort === 'desc') t += ' ⬇';
                    if (kelSort === 'asc')  t += ' ⬆';
                    if (kelFilter.length) t += ' 🔍' + kelFilter.length;
                    $('.kel-ind').text(t);

                    $('#btnKelSort').text(
                        kelSort === 'desc' ? '⬇ Sort: Paling banyak kosong dulu' :
                        kelSort === 'asc'  ? '⬆ Sort: Lengkap dulu' : '↕ Sort'
                    );
                }

                // klik header -> buka menu (Sort & Filter)
                 $(document).on('click', 'th.th-kelengkapan', function(e) {
                    e.stopPropagation();
                    $('#colMenu').hide();            // <-- tambah baris ini
                    let $m = $('#kelengkapanMenu');

                    if ($m.is(':visible')) { $m.hide(); return; }
                    let r = this.getBoundingClientRect();
                    $('#kelFilterPanel').hide();
                    $m.css({ top: r.bottom + 4, left: Math.max(8, Math.min(r.left, window.innerWidth - 260)) }).show();
                });

                // klik di luar menu -> tutup
                $(document).on('click', function(e) {
                    if (!$(e.target).closest('#kelengkapanMenu').length) {
                        $('#kelengkapanMenu').hide();
                    }
                });

                // tombol Sort: off -> desc -> asc -> off
              $('#btnKelSort').on('click', function() {
    kelSort = kelSort === '' ? 'desc' : (kelSort === 'desc' ? 'asc' : '');
    if (kelSort) { colSort = { key: '', dir: '' }; updateColIndicators(); }   // <-- tambah
    updateKelIndicator();
    $('#kelengkapanMenu').hide();
    table.draw();
});

                // tombol Filter: tampilkan pilihan
                $('#btnKelFilter').on('click', function() {
                    $('#kelFilterPanel').toggle();
                });

                $(document).on('change', '.kel-chk', function() {
                    kelFilter = $('.kel-chk:checked').map(function() { return this.value; }).get();
                    updateKelIndicator();
                    table.draw();
                });

                function formatRupiah(angka) {
                    return 'Rp ' + Number(angka).toLocaleString('id-ID');
                }

                $(document).on('input', 'input[name="qty_monitoring"], input[name="biaya_kuli"]', function() {
                    let row = $(this).closest('tr');
                    let qty = parseInt(row.find('input[name="qty_monitoring"]').val()) || 0;
                    let biaya = parseInt(row.find('input[name="biaya_kuli"]').val()) || 0;
                    row.find('input[name="total_biaya_kuli"]').val(formatRupiah(qty * biaya));
                });

                $(document).on('input', '[name="total_do_qty_car"], [name="selisih_qty"]', function() {
                    let row = $(this).closest('tr');
                    let total = parseFloat(row.find('[name="total_do_qty_car"]').val()) || 0;
                    let selisih = parseFloat(row.find('[name="selisih_qty"]').val()) || 0;
                    row.find('[name="qty_monitoring"]').val(total - selisih).trigger('input');
                });

                // ================= kumpulkan data 1 baris jadi object =================
                function getRowData(row) {
                    return {
                        id: row.attr('data-id'),
                        pic_monitoring: row.find('[name="pic_monitoring"]').val(),
                        status_kendaraan: row.find('[name="status_kendaraan"]').val(),
                        waktu_tiba: row.find('[name="waktu_tiba"]').val(),
                        waktu_bongkar: row.find('[name="waktu_bongkar"]').val(),
                        action_required: row.find('[name="action_required"]').val(),
                        act_urutan_bongkar: row.find('[name="act_urutan_bongkar"]').val(),
                        tanggal_tiba: row.find('[name="tanggal_tiba"]').val(),
                        tujuan: row.find('[name="tujuan"]').val(),
                        tanggal_bongkar: row.find('[name="tanggal_bongkar"]').val(),
                        reason_tiba: row.find('[name="reason_tiba"]').val(),
                        reason_bongkar: row.find('[name="reason_bongkar"]').val(),
                        remarks_qty: row.find('[name="remarks_qty"]').val(),
                        remarks: row.find('[name="remarks"]').val(),
                        act_pgi_date: row.find('[name="act_pgi_date"]').val(),
                        total_do_qty_car: row.find('[name="total_do_qty_car"]').val(),
                        qty_monitoring: row.find('[name="qty_monitoring"]').val(),
                        selisih_qty: row.find('[name="selisih_qty"]').val(),
                        biaya_kuli: row.find('[name="biaya_kuli"]').val(),
                        nama_kapal: row.find('[name="nama_kapal"]').val(),
                        etd: row.find('[name="etd"]').val(),
                        eta: row.find('[name="eta"]').val(),
                        atd: row.find('[name="atd"]').val(),
                        ata: row.find('[name="ata"]').val(),
                    };
                }

                // jumlah baris dirty (belum tersimpan saat ini)
                function updateDirtyCount() {
                    let n = $('#tableMonitoring tbody tr.row-dirty').length;
                    $('#dirtyCount').text(n);
                }

                // jumlah data yang PERNAH diedit di sesi ini
                function updateEditedCount() {
                    $('#editedCount').text(editedRowIds.size);
                }

                function saveRow(btnEl) {
                    let row = $(btnEl).closest('tr');

                    $.ajax({
                        url: '/monitoring/update/' + row.attr('data-id'),
                        type: 'POST',
                        data: Object.assign(
                            { _token: '{{ csrf_token() }}', _method: 'PUT' },
                            getRowData(row)
                        ),
                        beforeSend: function() {
                            row.find('.save-btn').prop('disabled', true).text('Saving...');
                            row.find('.save-status').html('⏳ Saving...');
                        },
                        success: function() {
                            row.find('.save-btn').prop('disabled', false).text('SAVE');
                            row.find('.save-status').html('✅ Saved');
                            row.removeClass('row-dirty');
                            updateDirtyCount();
                            setTimeout(function() { row.find('.save-status').html(''); }, 2000);
                            loadAlertControlDebounced();
                        },
                        error: function() {
                            row.find('.save-btn').prop('disabled', false).text('SAVE');
                            row.find('.save-status').html('❌ Error');
                        }
                    });
                }

                // ================= Simpan Semua (batch) =================
                $(document).on('click', '#btnSaveAll', function() {
                    let $btn = $(this);
                    let $dirtyRows = $('#tableMonitoring tbody tr.row-dirty');

                    if ($dirtyRows.length === 0) {
                        $dirtyRows = $('#tableMonitoring tbody tr');
                    }
                    if ($dirtyRows.length === 0) {
                        showToastMsg('Tidak ada data untuk disimpan.');
                        return;
                    }

                    let rows = [];
                    $dirtyRows.each(function() { rows.push(getRowData($(this))); });

                    $btn.prop('disabled', true);
                    $('#btnSaveAllLabel').text('Menyimpan...');
                    $dirtyRows.find('.save-status').html('⏳ Saving...');

                    $.ajax({
                        url: "{{ route('monitoring.update.batch') }}",
                        type: 'POST',
                        data: { _token: '{{ csrf_token() }}', rows: rows },
                        success: function(res) {
                            (res.results || []).forEach(function(r) {
                                let row = $dirtyRows.filter('[data-id="' + r.id + '"]');
                                if (r.status === 'success') {
                                    row.removeClass('row-dirty');
                                    row.find('.save-status').html('✅ Saved');
                                    setTimeout(function() { row.find('.save-status').html(''); }, 2000);
                                } else {
                                    row.find('.save-status').html('❌ Gagal');
                                }
                            });
                            tampilHasilBatch(res);
                            updateDirtyCount();
                            loadAlertControlDebounced();
                        },
                        error: function(xhr, textStatus) {
                            $dirtyRows.find('.save-status').html('❌ Error');
                            popupGagal('Data gagal disimpan', pesanXhr(xhr, textStatus));
                        },
                        complete: function() {
                            $btn.prop('disabled', false);
                            $('#btnSaveAllLabel').text('💾 Simpan Semua');
                        }
                    });
                });

                // ================= input/select berubah -> LANGSUNG save =================
                $(document).on('change', '#tableMonitoring input, #tableMonitoring select', function() {
                    // abaikan altInput flatpickr & kotak search select2 (keduanya tidak punya atribut name)
                    if (!$(this).attr('name')) return;

                    let row = $(this).closest('tr');
                    row.addClass('row-dirty');

                    let id = row.attr('data-id');
                    if (id) {
                        editedRowIds.add(id);
                    }
                    updateEditedCount();

                    updateDirtyCount();
                    saveRow(row.find('.save-btn')[0]);
                });

                // select2 diinisialisasi per potongan (10 select per tick), bukan semuanya sekaligus
                function initReasonSelect(token) {
                    const els = $('#tableMonitoring tbody .searchable-select')
                        .filter(function() { return !$(this).hasClass('select2-hidden-accessible'); })
                        .get();

                    runChunked(els, 10, function(el) {
                        const $el = $(el);
                        if ($el.hasClass('select2-hidden-accessible')) return;
                        $el.select2({
                            width: 'resolve',
                            placeholder: $el.data('placeholder') || 'Pilih...',
                            allowClear: true,
                            dropdownParent: $('body')
                        });
                    }, token);
                }

                // "07102026" / "071026" / "2026-10-07" -> Date (null kalau tidak valid)
                function parseTypedDate(str) {
                    if (!str) return null;
                    str = String(str).trim();

                    if (/^\d{4}-\d{2}-\d{2}$/.test(str)) {
                        const [y, m, d] = str.split('-').map(Number);
                        return new Date(y, m - 1, d);
                    }

                    const digits = str.replace(/\D/g, '');
                    let d, m, y;
                    if (digits.length === 8)      { d = +digits.slice(0, 2); m = +digits.slice(2, 4); y = +digits.slice(4); }
                    else if (digits.length === 6) { d = +digits.slice(0, 2); m = +digits.slice(2, 4); y = 2000 + +digits.slice(4); }
                    else return null;

                    const dt = new Date(y, m - 1, d);
                    return (dt.getFullYear() === y && dt.getMonth() === m - 1 && dt.getDate() === d) ? dt : null;
                }

                // "1435" -> "14:35", "935" -> "09:35", "9" -> "09:00", tidak valid -> ""
                function normalizeJam(raw) {
                    const d = String(raw || '').replace(/\D/g, '');
                    if (d === '') return '';
                    let h, m;
                    if (d.length <= 2)       { h = +d; m = 0; }
                    else if (d.length === 3) { h = +d.slice(0, 1); m = +d.slice(1); }
                    else                     { h = +d.slice(0, 2); m = +d.slice(2, 4); }
                    if (h > 23 || m > 59) return '';
                    return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0');
                }

                function initDateTimePickers(token) {

                    // input type=date bawaan -> jadi text bertipe flatpickr (murah, sinkron)
                    $('#tableMonitoring tbody input[type="date"]').each(function () {
                        this.type = 'text';
                        this.placeholder = 'ddmmyyyy';
                        $(this).addClass('flatpickr-date');
                    });

                    // ---- JAM: ketik 1435 -> 14:35 (murah, sinkron) ----
                    $('#tableMonitoring tbody .input-jam').each(function () {
                        if (this.dataset.jamInit) return;
                        this.dataset.jamInit = '1';
                        const el = this;

                        // saat mengetik: sisipkan ":" otomatis
                        el.addEventListener('input', function () {
                            const d = el.value.replace(/\D/g, '').slice(0, 4);
                            el.value = d.length > 2 ? d.slice(0, 2) + ':' + d.slice(2) : d;
                        });

                        el.dataset.lastOk = el.value;   // nilai valid terakhir

                        // normalisasi SEBELUM handler auto-save (change terpicu lebih dulu daripada blur)
                        el.addEventListener('change', function (e) {
                            const hasil = normalizeJam(el.value);

                            if (el.value !== '' && hasil === '') {
                                // jam salah: tampilkan popup, kembalikan nilai lama, JANGAN auto-save
                                e.stopPropagation();
                                const salah = el.value;
                                el.value = el.dataset.lastOk || '';
                                el.classList.add('is-invalid');
                                setTimeout(function () { el.classList.remove('is-invalid'); }, 1500);
                                popupGagal('Jam tidak valid', ['Jam "' + salah + '" tidak valid. Isi format HH:MM (00:00 sampai 23:59), contoh 14:35.'], 'warning');
                                return;
                            }

                            el.value = hasil;
                            el.dataset.lastOk = hasil;
                        });

                        // Enter = keluar dari input supaya tersimpan
                        el.addEventListener('keydown', function (e) { if (e.key === 'Enter') el.blur(); });
                    });

                    // ---- TANGGAL: flatpickr (mahal) -> bertahap, 20 input per tick ----
                    const els = $('#tableMonitoring tbody .flatpickr-date')
                        .filter(function () { return !this._flatpickr; })
                        .get();

                    runChunked(els, 20, function (el) {
                        if (el._flatpickr) return;
                        flatpickr(el, {
                            dateFormat: 'Y-m-d',          // nilai yang dikirim ke server
                            altInput: true,
                            altFormat: 'd-m-Y',           // tampilan
                            allowInput: true,
                            parseDate: function (str) { return parseTypedDate(str); },
                            onReady: function (sel, val, fp) {
                                fp.altInput.placeholder = 'ddmmyyyy';
                                fp.altInput.setAttribute('inputmode', 'numeric');
                            }
                        });
                    }, token);
                }

                // ================= EXPORT =================
              $(document).on('click', '#btnExport, #btnExportReport', function() {
    if (!periodeAktif.length) { showToastMsg('Pilih periode dulu.'); return; }

    const params = new URLSearchParams();
    const add = (k, v) => { if (v) params.append(k, v); };

    periodeAktif.forEach(p => params.append('periode[]', p));
    add('tanggal_shipment', tglShipmentFilter);

    ['pic_monitoring', 'dist_channel', 'bulan', 'tahun'].forEach(function(k) {
        getMulti(k).forEach(v => params.append(k + '[]', v));
    });
    getSelectedAreas().forEach(a => params.append('area[]', a));

    const kg = getKeluarRange();
    add('keluar_gudang_dari',   kg.dari);
    add('keluar_gudang_sampai', kg.sampai);
    add('tgl_dari',   $('#exportTglDari').val());
    add('tgl_sampai', $('#exportTglSampai').val());

    window.location.href = $(this).data('url') + '?' + params.toString();
});
                // ================= HITUNG ULANG SLA (tiba, estimasi, status) =================
$(document).on('click', '#btnHitungUlang', function () {
    const $btn = $(this);

    // ada baris yang masih proses simpan -> tunggu dulu
    if ($('#tableMonitoring tbody tr.row-dirty').length) {
        showToastMsg('Masih ada baris yang belum tersimpan. Tunggu sampai tersimpan, lalu coba lagi.');
        return;
    }

    Swal.fire({
        icon: 'question',
        title: 'Hitung ulang SLA?',
        text: 'Semua baris yang sudah punya Tanggal Tiba, sesuai filter saat ini, akan dihitung ulang (estimasi tiba, SLA Tiba, lama perjalanan, status).',
        showCancelButton: true,
        confirmButtonText: 'Ya, hitung ulang',
        cancelButtonText: 'Batal'
    }).then(function (r) {
        if (!r.isConfirmed) return;

        const kg = getKeluarRange();
        $btn.prop('disabled', true).text('Menghitung...');

        $.ajax({
            url: "{{ route('monitoring.hitungUlangSla') }}",
            type: 'POST',
            timeout: 0,   // override ajaxSetup 30 detik: proses ini bisa lebih lama
            data: {
                _token: '{{ csrf_token() }}',
                periode: periodeAktif,
                tanggal_shipment: tglShipmentFilter,
                pic_monitoring: getMulti('pic_monitoring'),
                dist_channel: getMulti('dist_channel'),
                area: getSelectedAreas(),
                bulan: getMulti('bulan'),
                tahun: getMulti('tahun'),
                keluar_gudang_dari: kg.dari,
                keluar_gudang_sampai: kg.sampai
            },
            success: function (res) {
                Swal.fire({ icon: 'success', title: 'Selesai', text: res.message });
                table.draw(false);          // muat ulang tabel, tetap di halaman yang sama
                loadAlertControl(false);    // refresh kotak alert
            },
            error: function (xhr, textStatus) {
                popupGagal('Gagal menghitung ulang', pesanXhr(xhr, textStatus));
            },
            complete: function () {
                $btn.prop('disabled', false).text('🔄 Hitung Ulang SLA');
            }
        });
    });
});

                // ================= NAVIGASI PANAH ALA EXCEL =================
                (function () {
                    let editableCols = null;
                    function getEditableCols() {
                        if (editableCols) return editableCols;
                        const set = new Set();
                        table.columns().every(function (i) {
                            if ($(this.header()).hasClass('editable')) set.add(i);
                        });
                        editableCols = set;
                        return set;
                    }

                    function rowFields(tr) {
                        const out = [];
                        const editable = getEditableCols();

                        $(tr).children('td').each(function (ti) {
                            if (!editable.has(ti)) return;

                            let fi = 0;
                            $(this).find('input, select').each(function () {
                                const $el = $(this);
                                let el = this, kind;

                                if ($el.is('.select2-search__field')) return;

                                if ($el.is('select.select2-hidden-accessible')) {
                                    el = $el.next('.select2-container').find('.select2-selection')[0];
                                    kind = 'select2';
                                    if (!el) return;
                                } else if ($el.is('select')) {
                                    kind = 'select';
                                } else {
                                    if (this.type === 'hidden' || this.readOnly || this.disabled || !$el.is(':visible')) return;
                                    const prev = this.previousElementSibling;
                                    if (prev && prev._flatpickr) {
                                        kind = 'fdate';   // input tampilan flatpickr
                                    } else {
                                        kind = this.type === 'number' ? 'number' : (this.type === 'date' ? 'date' : 'text');
                                    }
                                }
                                out.push({ el: el, td: ti, fi: fi++, kind: kind });
                            });
                        });
                        return out;
                    }

                    function goTo(f) {
                        f.el.focus();
                        if ((f.kind === 'text' || f.kind === 'number' || f.kind === 'fdate') && f.el.select) {
                            try { f.el.select(); } catch (e) {}
                        }
                    }

                    document.addEventListener('keydown', function (e) {
                        if (!['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', 'Enter'].includes(e.key)) return;
                        if (e.shiftKey || e.altKey || e.metaKey || e.isComposing) return;

                        const tr = e.target.closest && e.target.closest('#tableMonitoring tbody tr');
                        if (!tr) return;

                        const fields = rowFields(tr);
                        const cur = fields.find(f => f.el === e.target);
                        if (!cur) return;

                        const ctrl = e.ctrlKey;
                        const el = cur.el;
                        const isTextLike = cur.kind === 'text' || cur.kind === 'number' || cur.kind === 'fdate';
                        let dir = null;

                        if (e.key === 'Enter') {
                            if (ctrl) return;
                            if (cur.kind === 'select2') {
                                e.preventDefault();
                                e.stopPropagation();
                                $(cur.el).closest('.select2-container').prev('select').select2('open');
                                return;
                            }
                            if (!isTextLike) return;
                            dir = 'down';
                        }
                        else if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
                            const left = e.key === 'ArrowLeft';
                            let ok = ctrl || ['select2', 'select', 'number', 'fdate'].includes(cur.kind);
                            if (!ok && cur.kind === 'text') {
                                const s = el.selectionStart, en = el.selectionEnd, len = el.value.length;
                                const allSelected = s === 0 && en === len;
                                ok = allSelected || (s === en && (left ? s === 0 : en === len));
                            }
                            if (!ok) return;
                            dir = left ? 'left' : 'right';
                        } else {
                            if (!(ctrl || isTextLike || cur.kind === 'select2')) return;
                            dir = e.key === 'ArrowUp' ? 'up' : 'down';
                        }

                        let target = null;

                        if (dir === 'left' || dir === 'right') {
                            target = fields[fields.indexOf(cur) + (dir === 'left' ? -1 : 1)];
                        } else {
                            let r = dir === 'up' ? tr.previousElementSibling : tr.nextElementSibling;
                            while (r && !target) {
                                const f2 = rowFields(r);
                                target = f2.find(f => f.td === cur.td && f.fi === cur.fi) ||
                                         f2.find(f => f.td === cur.td);
                                r = dir === 'up' ? r.previousElementSibling : r.nextElementSibling;
                            }
                        }

                        if (!target) return;

                        e.preventDefault();
                        e.stopPropagation();
                        goTo(target);
                    }, true);
                })();
            </script>
            <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
            <script>
                function popupGagal(title, errors, icon) {
                    var li = (errors || []).map(function (e) {
                        return '<li>' + $('<div>').text(e).html() + '</li>';
                    }).join('');
                    Swal.fire({
                        icon: icon || 'error',
                        title: title || 'Data gagal disimpan',
                        html: '<ul style="text-align:left;margin:0;padding-left:20px;max-height:300px;overflow:auto">' + li + '</ul>',
                        confirmButtonText: 'Mengerti'
                    });
                }

                // satu request gagal (xhr) -> daftar kalimat
                function pesanXhr(xhr, textStatus) {
                    var j = xhr.responseJSON;
                    if (j && j.errors && j.errors.length) return j.errors;
                    if (j && j.message) return [j.message];
                    if (textStatus === 'timeout') return ['Server terlalu lama merespons (30 detik). Isian belum tentu tersimpan, simpan ulang.'];
                    if (xhr.status === 0)   return ['Koneksi terputus. Cek jaringan, lalu simpan ulang.'];
                    if (xhr.status === 419) return ['Sesi habis. Refresh halaman, lalu ulangi input.'];
                    if (xhr.status === 401) return ['Anda sudah logout. Login ulang dulu.'];
                    if (xhr.status === 403) return ['Akun ini tidak boleh mengubah data monitoring.'];
                    return ['Kesalahan server (kode ' + xhr.status + '). Hubungi admin.'];
                }

                // hasil batch: kumpulkan semua baris gagal jadi SATU popup
                function tampilHasilBatch(res) {
                    var gagal = [];
                    (res.results || []).forEach(function (r) {
                        if (r.status !== 'error') return;
                        (r.errors || [r.message]).forEach(function (m) {
                            gagal.push((r.no_shipment || '(tanpa no shipment)') + ' : ' + m);
                            // tandai baris gagal
                            $('tr[data-id="' + r.id + '"]').addClass('highlight-row');
                        });
                    });
                    if (gagal.length) {
                        popupGagal(gagal.length + ' pesan kesalahan, baris ini TIDAK tersimpan', gagal);
                        setTimeout(function () { $('.highlight-row').removeClass('highlight-row'); }, 8000);
                        return false;
                    }
                    Swal.fire({ icon: 'success', title: 'Tersimpan', text: (res.success_count || 0) + ' baris berhasil disimpan.', timer: 1800, showConfirmButton: false });
                    return true;
                }

                $.ajaxSetup({ timeout: 30000 });   // batas 30 detik

                // tahun ngawur di input tanggal (flatpickr-date menyimpan Y-m-d)
                $(document).on('change', 'input.flatpickr-date, input[type=date]', function () {
                    var y = parseInt((this.value || '').split('-')[0], 10);
                    if (this.value && (y < 2020 || y > 2100)) {
                        popupGagal('Tanggal tidak valid', ['Tahun "' + y + '" tidak masuk akal. Isi 4 digit, contoh 2026.'], 'warning');
                        this.value = '';
                        $(this).trigger('change');
                    }
                });

                // bongkar lebih awal dari tiba (satu baris)
                $(document).on('change', 'input[name=tanggal_tiba], input[name=tanggal_bongkar]', function () {
                    var $tr = $(this).closest('tr');
                    var t = $tr.find('[name=tanggal_tiba]').val(), b = $tr.find('[name=tanggal_bongkar]').val();
                    if (t && b && b < t) {
                        popupGagal('Tanggal tidak masuk akal', ['Tanggal Bongkar (' + b + ') lebih awal dari Tanggal Tiba (' + t + ').'], 'warning');
                    }
                });
            </script>
        </div>
    </div>

</body>
