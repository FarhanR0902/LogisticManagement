@include('template.sidebar')

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DATA PLANNER</title>
    <link rel="stylesheet" href="https://cdn.datatables.net/fixedcolumns/4.3.0/css/fixedColumns.dataTables.min.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        .flatpickr-day.ship-done {
            background: #dcfce7;
            border-color: #22c55e;
            color: #166534;
            font-weight: 700;
            position: relative;
        }

        .flatpickr-day.ship-pending {
            background: #fee2e2;
            border-color: #ef4444;
            color: #991b1b;
            font-weight: 700;
            position: relative;
        }

        .flatpickr-day.ship-done.selected {
            background: #16a34a;
            border-color: #16a34a;
            color: #fff;
        }

        .flatpickr-day.ship-pending.selected {
            background: #dc2626;
            border-color: #dc2626;
            color: #fff;
        }

        .ship-badge {
            position: absolute;
            top: -3px;
            right: -3px;
            min-width: 20px;
            height: 20px;
            line-height: 20px;
            padding: 0 5px;
            border-radius: 10px;
            background: #dc2626;
            color: #fff;
            font-size: 12px;
            font-weight: 700;
            text-align: center;
            z-index: 2;
            box-shadow: 0 0 0 1.5px #fff;
        }

        .badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            color: #fff !important;
            font-size: 12px;
            font-weight: 300;
        }

        .green {
            background-color: #22c55e !important;
        }

        .red {
            background-color: #ef4444 !important;
        }

        .gray {
            background-color: #64748b !important;
        }

        .orange {
            background-color: #f97316 !important;
        }

        .yellow {
            background-color: #facc15 !important;
            color: #000 !important;
        }

        .container-fluid-custom {
            width: calc(100% - 260px);
            margin-left: 260px;
            padding: 30px;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .title {
            font-size: 24px;
            font-weight: 700;
            color: #1e293b;
            position: relative;
        }

        .title::after {
            content: '';
            display: block;
            width: 50px;
            height: 4px;
            background: #0284c7;
            border-radius: 2px;
            margin-top: 5px;
        }

        .card {
            background: white;
            border-radius: 12px;
            border: none;
            padding: 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
        }

        .dataTables_wrapper {
            padding-top: 10px;
        }

        table.dataTable {
            border-collapse: separate !important;
            border-spacing: 0;
            font-size: 15px;
        }

        table.dataTable tbody tr {
            background-color: #ffffff;
            transition: background-color 0.2s ease;
        }

        table.dataTable tbody tr:hover {
            background-color: #f1f5f9 !important;
        }

        table.dataTable tbody td {
            padding: 12px 14px !important;
            vertical-align: middle;
            border-bottom: 1px solid #e2e8f0 !important;
            color: #475569;
            font-size: 15px;
        }

        #tablePlanner .select2-container {
            width: 150px !important;
        }

        #tablePlanner .select2-container--bootstrap-5 .select2-selection {
            min-height: 30px;
            height: 30px;
            padding: 0 8px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 12px;
            color: #334155;
            background-color: #fff;
            display: flex;
            align-items: center;
        }

        #tablePlanner .select2-container--bootstrap-5 .select2-selection__rendered {
            padding: 0;
            line-height: 28px;
            font-size: 12px;
        }

        #tablePlanner .select2-container--bootstrap-5 .select2-selection__arrow {
            height: 28px;
            top: 0;
        }

        #tablePlanner .select2-container--bootstrap-5.select2-container--focus .select2-selection,
        #tablePlanner .select2-container--bootstrap-5.select2-container--open .select2-selection {
            border-color: #38bdf8;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2);
        }

        .select2-container--bootstrap-5 .select2-dropdown {
            font-size: 13px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
            z-index: 3000;
        }

        .select2-container--bootstrap-5 .select2-search--dropdown .select2-search__field {
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            font-size: 13px;
        }

        .select2-container--bootstrap-5 .select2-results__option--highlighted[aria-selected] {
            background-color: #0284c7 !important;
            color: #fff !important;
        }

        #addModal .select2-container {
            width: 100% !important;
        }

        #addModal .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            font-size: 13px;
        }

        table input[type="text"],
        table input[type="number"],
        table input[type="date"] {
            width: 140px;
            padding: 5px 8px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 12px;
            color: #334155;
            background-color: #fff;
            transition: all 0.2s;
        }

        table input.input-jam {
            width: 165px;
            margin-top: 4px;
            text-align: center;
        }

        table input:focus {
            border-color: #38bdf8;
            outline: none;
            box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2);
        }

        table input[type="date"] {
            width: 165px;
        }

        .badge-status {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
            text-align: center;
        }

        .form-horizontal-scroll {
            overflow-x: auto;
            display: flex;
            gap: 15px;
            padding-bottom: 15px;
        }

        .form-horizontal-scroll .field-box {
            flex: 0 0 240px;
        }

        .form-horizontal-scroll label {
            font-size: 13px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 6px;
            display: block;
        }

        .form-horizontal-scroll .form-control {
            border-radius: 6px;
            font-size: 13px;
            border: 1px solid #cbd5e1;
        }

        .btn-action {
            display: inline-flex;
            gap: 5px;
        }

        th.th-default {
            background: #00d0ff !important;
            color: #ffffff !important;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            text-align: center;
            vertical-align: middle;
            letter-spacing: 0.5px;
        }

        th.th-edit {
            background: #00ffa2 !important;
            color: #111827 !important;
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            text-align: center;
            vertical-align: middle;
            letter-spacing: 0.5px;
        }

        th.th-system {
            background: #2563eb !important;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 11px;
            text-transform: uppercase;
            text-align: center;
            vertical-align: middle;
            letter-spacing: 0.5px;
        }

        .th-oren {
            background-color: #ff9800 !important;
            color: white !important;
            text-align: center;
            font-weight: bold;
        }

        .bg-orange {
            background: #fd7e14 !important;
            color: #fff;
        }

        .input-filled {
            background-color: #dcfce7 !important;
            border: 2px solid #22c55e !important;
            color: #166534 !important;
            font-weight: 600;
        }

        .input-empty {
            background-color: #fef2f2 !important;
            border: 2px solid #ef4444 !important;
            color: #991b1b !important;
        }

        .missing-field-box {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        #alertControlBox .box-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        #alertControlBox .box-header b {
            font-size: 15px;
            color: #1e293b;
        }

        #alertControlList {
            max-height: 260px;
            overflow-y: auto;
        }

        .alert-item {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 10px 12px;
            margin-bottom: 8px;
            cursor: pointer;
            transition: all .15s ease;
        }

        .alert-item:hover {
            background: #f1f5f9;
            transform: translateY(-1px);
        }

        .alert-item .alert-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .alert-item .alert-missing {
            font-size: 12px;
            color: #6b7280;
            margin-top: 4px;
            white-space: normal;
        }

        .completeness-badge {
            white-space: normal;
            max-width: 220px;
            line-height: 1.4;
        }

        .highlight-row td {
            background: #fde68a !important;
            transition: background-color .3s ease;
        }

        #tablePlanner select.select2-row {
            width: 150px;
            font-size: 12px;
        }

        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            width: 350px;
            z-index: 99999;
        }

        .toast {
            background: #111827;
            color: #fff;
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 10px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, .3);
            animation: slideIn .3s ease;
            border-left: 5px solid #f59e0b;
            font-size: 12px;
        }

        .toast strong {
            display: block;
            margin-bottom: 5px;
            color: #fbbf24;
        }

        @keyframes slideIn {
            from {
                transform: translateX(120%);
                opacity: 0;
            }

            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        .dataTables_scrollBody {
            border-bottom: 1px solid #e2e8f0;
        }

        .dataTables_scrollHead {
            position: relative;
            z-index: 2;
        }

        /* Loading overlay ringan untuk tabel saat ajax reload */
        .dt-loading-overlay {
            position: absolute;
            inset: 0;
            background: rgba(255, 255, 255, 0.6);
            display: none;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            color: #0284c7;
            z-index: 10;
        }

        #tablePlannerWrap {
            position: relative;
        }

        #tablePlanner tbody td.dtfc-fixed-left {
            background-color: #fff !important;
            background-clip: padding-box;
            box-shadow: none !important;
            z-index: 2;
        }
        /* header boleh turun baris, tidak meluber ke kolom sebelah */
/* header yang terlihat: boleh turun baris */
.dataTables_scrollHead table.dataTable thead th {
    white-space: normal !important;
    overflow: hidden;
    text-overflow: clip;
    line-height: 1.3;
    padding: 8px 10px !important;
}

#btnWajibIsi {
    position: fixed; right: 24px; bottom: 24px; z-index: 1000;
    display: none; border: 0; border-radius: 30px; padding: 14px 20px;
    background: #dc2626; color: #fff; font-weight: 700;
    animation: denyut 1.2s infinite;
}
@keyframes denyut {
    0%   { box-shadow: 0 0 0 0 rgba(220, 38, 38, .7); }
    100% { box-shadow: 0 0 0 16px rgba(220, 38, 38, 0); }
}
.wajib-item {
    text-align: left; border-left: 5px solid #ef4444; background: #fef2f2;
    border-radius: 8px; padding: 8px 12px; margin-bottom: 8px;
    cursor: pointer; font-size: 13px;
}

/* header tersembunyi di tabel body (pengukur lebar): harus setinggi nol */
.dataTables_scrollBody table.dataTable thead th,
.dataTables_scrollBody table.dataTable thead td {
    padding-top: 0 !important;
    padding-bottom: 0 !important;
    height: 0 !important;
    line-height: 0 !important;
    border-top-width: 0 !important;
    border-bottom-width: 0 !important;
}
.dataTables_scrollBody table.dataTable thead th > .dataTables_sizing {
    height: 0 !important;
    overflow: hidden !important;
}

        #tablePlanner thead th.dtfc-fixed-left {
            z-index: 5;
        }

        #tablePlanner tbody tr:hover td.dtfc-fixed-left {
            background-color: #f1f5f9 !important;
        }

        #tablePlanner tbody tr.highlight-row td.dtfc-fixed-left {
            background-color: #fde68a !important;
        }

        #tablePlanner tbody td.dtfc-fixed-left:nth-child(5),
        #tablePlanner thead th.dtfc-fixed-left:nth-child(5) {
            border-right: 2px solid #94a3b8 !important;
        }

        #tablePlanner .dtfc-fixed-left input {
            width: 100% !important;
        }

        /* lebar kolom tidak boleh ikut isi */
        #tablePlanner,
        .dataTables_scrollHeadInner table {
            table-layout: fixed !important;
        }

        #tablePlanner td,
        #tablePlanner th {
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* input di 5 kolom beku mengikuti lebar kolom */
        #tablePlanner td.dtfc-fixed-left input:not([type=hidden]),
        #tablePlanner td.dtfc-fixed-left select {
            width: 100% !important;
            min-width: 0 !important;
        }
        #tablePlanner input.fp-alt { width: 165px; }
        #tablePlanner tbody tr.row-locked td {
    background-color: #e2e8f0 !important;
}
#tablePlanner tbody tr.row-locked input,
#tablePlanner tbody tr.row-locked select {
    background-color: #cbd5e1 !important;
    border: 1px dashed #64748b !important;
    color: #475569 !important;
    cursor: not-allowed;
}
    </style>
</head>

<body>

    <div class="toast-container" id="toastContainer"></div>

    <div class="container-fluid-custom">

    <div class="page-header">
    <div class="title">
        Data Planner
        <span class="badge bg-primary ms-2" style="font-size:13px;">
            {{ $periode === '__KOSONG__' ? 'Periode kosong' : $periode }}
        </span>
        <span class="badge bg-info text-dark ms-2" style="font-size:13px;">
            Shipment terakhir: {{ $shipmentTerakhir ? date('d/m/Y', strtotime($shipmentTerakhir)) : '-' }}
        </span>
        <a href="{{ route('planner.periode') }}" class="btn btn-sm btn-outline-secondary ms-2">Ganti Periode</a>
        <span id="lockStatus" class="badge gray ms-2" style="font-size:13px;">Kunci: ...</span>
    </div>

            <div class="d-flex align-items-center gap-2">
                <a href="#" id="btnExport" class="btn btn-success">Export</a>
                <button type="button" id="btnDelSelected" class="btn btn-danger d-none"
                    style="border-radius:8px; padding:10px 16px;">
                    <i class="fa-solid fa-trash"></i> Hapus Terpilih (<span class="n">0</span>)
                </button>
                <button type="button" id="btnSaveAll"
                    class="btn btn-primary d-flex align-items-center gap-2"
                    style="background:#0284c7; border:none; border-radius:8px; padding:10px 16px;">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Save
                    <span id="unsavedCount" class="badge bg-danger rounded-pill" style="display:none;">0</span>
                </button>

                <button type="button"
                    class="btn btn-primary d-flex align-items-center gap-2"
                    style="background: #0284c7; border: none; border-radius: 8px; padding: 10px 16px;"
                    data-bs-toggle="modal"
                    data-bs-target="#addModal">
                    <i class="fa-solid fa-plus"></i>
                    Add New Shipment
                </button>
            </div>
        </div>

        <div class="row mb-3">

            <div class="col-md-3">
                <label class="form-label fw-bold">Filter Tanggal Shipment</label>
                <div class="input-group">
                    <input type="text" id="filterCreateTgl" class="form-control" placeholder="Pilih tanggal shipment">
                    <button type="button" class="btn btn-outline-secondary" id="btnResetTgl" title="Hapus filter">X</button>
                </div>
            </div>

            <div class="modal fade" id="addModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-xl modal-dialog-centered">
                    <div class="modal-content shadow-lg border-0" style="border-radius:16px;">

                        <form action="{{ route('planner.store') }}" method="POST">
                            @csrf

                            <div class="modal-header border-bottom-0">
                                <h5 class="modal-title fw-bold">
                                    <i class="fa-solid fa-ship text-primary me-2"></i>
                                    Add New Shipment
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>

                            <div class="modal-body">

                                <div class="mb-3" style="max-width:300px;">
                                    <label class="form-label fw-bold">Create Tanggal</label>
                                    <input type="date" name="create_tgl" class="form-control">
                                </div>

                                <div class="form-horizontal-scroll bg-light rounded-3 border p-3">

                                    <div class="field-box">
                                        <label>No Shipment</label>
                                        <input type="text" name="no_shipment" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Planner</label>
                                        <input type="text" name="planner" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Dist Channel</label>
                                        <input type="text" name="dist_channel" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Lead Time (Days)</label>
                                        <input type="number" name="transport_lead_time" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Tujuan</label>
                                        <input type="text" name="tujuan" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Area</label>
                                        <input type="text" name="area" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Mobil</label>
                                        <select name="mobil" class="form-control select2-modal">
                                            <option value="">-- Pilih Mobil --</option>
                                            @foreach($mobilList as $m)
                                            <option value="{{ $m }}">{{ $m }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="field-box">
                                        <label>Perubahan Mobil</label>
                                        <input type="text" name="perubahan_mobil" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Nilai Muatan</label>
                                        <input type="text" name="nilai_muatan" class="form-control modal-nilai-muatan input-rupiah">
                                    </div>

                                    <div class="field-box">
                                        <label>Biaya Kirim</label>
                                        <input type="text" name="biaya_kirim" class="form-control modal-biaya-kirim input-rupiah">
                                    </div>

                                    <div class="field-box">
                                        <label>CR (%)</label>
                                        <input type="text" name="cr" readonly class="form-control modal-cr" style="background:#e2e8f0;">
                                    </div>

                                    <div class="field-box">
                                        <label>Kategori Ekspedisi</label>
                                        <input type="text" name="kategori_ekspedisi" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Ekspedisi</label>
                                        <select name="ekpedisi" class="form-control select2-modal">
                                            <option value="">-- Pilih Ekspedisi --</option>
                                            @foreach($ekpedisiList as $e)
                                            <option value="{{ $e }}">{{ $e }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="field-box">
                                        <label>Tanggal Terima Dari Admin</label>
                                        <input type="date" name="tanggal_naik_logistik" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Rencana Kirim</label>
                                        <input type="date" name="rencana_kirim" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Tanggal Dapat Unit</label>
                                        <input type="date" name="tanggal_dpt_unit" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Tanggal Tiba KACS</label>
                                        <input type="date" name="tanggal_tiba_gudang" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Planning Loading KACS</label>
                                        <input type="date" name="planning_loading" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Tanggal Keluar KACS</label>
                                        <input type="date" name="tanggal_keluar_gudang" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Tanggal Tiba Sentul</label>
                                        <input type="date" name="tanggal_tiba_gudang_2" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Tanggal Keluar Sentul</label>
                                        <input type="date" name="tanggal_keluar_gudang_2" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Tanggal Tiba CCIE</label>
                                        <input type="date" name="tanggal_tiba_gudang_3" class="form-control">
                                    </div>

                                    <div class="field-box">
                                        <label>Tanggal Keluar CCIE</label>
                                        <input type="date" name="tanggal_keluar_gudang_3" class="form-control">
                                    </div>

                                    <div class="field-box field-wide">
                                        <label>Keterangan</label>
                                        <textarea name="keterangan" rows="2" class="form-control"></textarea>
                                    </div>

                                </div>

                            </div>

                            <div class="modal-footer border-top-0">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-success">Save Shipment</button>
                            </div>

                        </form>

                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-bold">Filter Dist Channel</label>
                <select id="filterDistChannel" class="form-select" multiple data-placeholder="Semua Dist Channel">
                    @foreach($distChannelList as $dc)
                    <option value="{{ $dc }}">{{ $dc }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-bold">Filter Planner</label>
                <select id="filterPlanner" class="form-select" multiple data-placeholder="Semua Planner">
                    @foreach($planners as $planner)
                    <option value="{{ $planner }}">{{ $planner }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label fw-bold">Filter Area</label>
                <select id="filterArea" class="form-select" multiple data-placeholder="Semua Area">
                    @foreach($areas as $area)
                    <option value="{{ $area }}">{{ $area }}</option>
                    @endforeach
                </select>
            </div>

            {{-- ===== RINGKASAN: SHIPMENT BELUM KELUAR GUDANG TERAKHIR (via AJAX ringan) ===== --}}
            <div class="card mb-3">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
                    <b style="font-size:14px; color:#374151;">📋 Shipment belum keluar gudang terakhir:</b>
                </div>
                <div class="missing-field-box" id="missingFieldSummary">
                    <span class="badge gray">Menghitung...</span>
                </div>
            </div>

<div class="col-md-6 mb-3">
    <div class="card h-100" id="alertControlBox">
        <div class="box-header">
            <b>🔔 Alert Control — Belum sampai Keluar Gudang Terakhir</b>
            <span class="badge red" id="alertControlCount">0 Alert</span>
        </div>
        <div id="alertControlList">
            <div class="p-2" style="color:#6b7280; font-size:13px;">Memuat data...</div>
        </div>
    </div>
</div>

<div class="col-md-6 mb-3">
    <div class="card h-100">
        <b style="font-size:15px; color:#1e293b; margin-bottom:10px;">🕒 Last Update Planner</b>
        <div id="lastUpdateList" style="max-height:260px; overflow-y:auto;">
            <div class="p-2" style="color:#6b7280; font-size:13px;">Memuat data...</div>
        </div>
    </div>
</div>

            <div class="card">
                <div id="tablePlannerWrap">
                    <div class="dt-loading-overlay" id="dtLoadingOverlay">Memuat data...</div>
                    <table id="tablePlanner" class="display nowrap table table-hover" style="width:100%">
                        <thead>
                            <tr>
                                <th class="th-oren">Tanggal Shipment</th>

                                <th class="th-oren">Nama Planner</th>
                                <th class="th-oren">Lead Time</th>

                                <th class="th-oren">No Shipment</th>
                                <th class="th-default">Tujuan</th>

                                <th class="th-edit">Tanggal Terima Dari Admin</th>
                                <th class="th-edit">Rencana Kirim</th>
                                <th class="th-edit">Tanggal Dapat Unit</th>

                                <th class="th-edit">Planning Loading <span style="color:#0047FF;font-weight:900;">KACS</span></th>
                                <th class="th-edit">Tanggal Tiba <span style="color:#0047FF;font-weight:900;">KACS</span></th>
                                <th class="th-edit">Tanggal Keluar <span style="color:#0047FF;font-weight:900;">KACS</span></th>
                                <th class="th-edit">Reason <span style="color:#0047FF;font-weight:900;">KACS</span></th>

                                <th class="th-edit">Planning Loading <span style="color:#FF6B00;font-weight:900;">Sentul</span></th>
                                <th class="th-edit">Tanggal Tiba <span style="color:#FF6B00;font-weight:900;">Sentul</span></th>
                                <th class="th-edit">Tanggal Keluar <span style="color:#FF6B00;font-weight:900;">Sentul</span></th>
                                <th class="th-edit">Reason <span style="color:#FF6B00;font-weight:900;">Sentul</span></th>

                                <th class="th-edit">Planning Loading <span style="color:#FF0033;font-weight:900;">CCIE</span></th>
                                <th class="th-edit">Tanggal Tiba <span style="color:#FF0033;font-weight:900;">CCIE</span></th>
                                <th class="th-edit">Tanggal Keluar <span style="color:#FF0033;font-weight:900;">CCIE</span></th>
                                <th class="th-edit">Reason <span style="color:#FF0033;font-weight:900;">CCIE</span></th>

                                <th class="th-edit">Planning Loading <span style="color:#7C3AED;font-weight:900;">P5</span></th>
                                <th class="th-edit">Tanggal Tiba <span style="color:#7C3AED;font-weight:900;">P5</span></th>
                                <th class="th-edit">Tanggal Keluar <span style="color:#7C3AED;font-weight:900;">P5</span></th>
                                <th class="th-edit">Reason <span style="color:#7C3AED;font-weight:900;">P5</span></th>

                                <th class="th-edit">Planning Loading <span style="color:#059669;font-weight:900;">Fifatex</span></th>
                                <th class="th-edit">Tanggal Tiba <span style="color:#059669;font-weight:900;">Fifatex</span></th>
                                <th class="th-edit">Tanggal Keluar <span style="color:#059669;font-weight:900;">Fifatex</span></th>
                                <th class="th-edit">Reason <span style="color:#059669;font-weight:900;">Fifatex</span></th>


                                <th class="th-default">Route</th>
                                <th class="th-default">Pulau</th>
                                <th class="th-default">Area</th>
                                <th class="th-default">Via Kirim</th>
                                <th class="th-oren">Dist Channel</th>
                                <th class="th-oren">Kategori Ekspedisi</th>
                                <th class="th-oren">Ekspedisi</th>
                                <th class="th-oren">Nama Driver</th>
                                <th class="th-oren">No Pol</th>
                                <th class="th-oren">Mobil</th>
                                <th class="th-system">Total Qty</th>
                                <th class="th-system">Nilai Muatan</th>
                                <th class="th-system">Biaya Kirim</th>
                                <th class="th-system">CR (%)</th>
                                <th class="th-system">Kubikasi (%)</th>
                                <th class="th-system">Tonase (%)</th>
                                <th class="th-edit">Total Kubik</th>
                                <th class="th-edit">Total Tonase</th>
                                <th class="th-system">Hasil Kubik</th>
                                <th class="th-system">Hasil Tonase</th>
                                <th class="th-system">Pengiriman Optimal</th>
                                <th class="th-edit">Reason Optimal</th>
                                <th class="th-system">Pengiriman Optimal Customer</th>
                                <th class="th-edit">Reason Optimal Customer</th>

                                <th class="th-system">Status Mobil</th>
                                <th class="th-system">Lama Waktu Pencarian</th>
                                <th class="th-system">SLA Dapat Mobil</th>

                                <th class="th-system">Lama Di KACS</th>
                                <th class="th-system">Status KACS</th>
                                <th class="th-system">SLA Loading</th>

                                <th class="th-system">Lama Di Sentul</th>
                                <th class="th-system">Status Sentul</th>
                                <th class="th-system">SLA Loading Sentul</th>

                                <th class="th-system">Lama Di CCIE</th>
                                <th class="th-system">Status CCIE</th>
                                <th class="th-system">SLA Loading CCIE</th>

                                <th class="th-system">Lama Di P5</th>
                                <th class="th-system">Status P5</th>
                                <th class="th-system">SLA Loading P5</th>

                                <th class="th-system">Lama Di Fifatex</th>
                                <th class="th-system">Status Fifatex</th>
                                <th class="th-system">SLA Loading Fifatex</th>

                                <th class="th-default">Shipping Point</th>
                                <th class="th-system">Kelengkapan Data</th>
                                <th class="th-default">Tanggal Import</th>
                                <th class="th-default" style="min-width:130px;">
                                    <input type="checkbox" class="chk-all form-check-input" title="Pilih semua di halaman ini"> Hapus
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {{-- Kosong: diisi via server-side DataTables (ajax) --}}
                        </tbody>
                    </table>
                </div>
            </div>

        </div>{{-- /.row --}}

    </div>{{-- /.container-fluid-custom --}}

    {{-- ===== LIBRARY: semua dimuat sebelum script halaman ===== --}}
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/fixedcolumns/4.3.0/js/dataTables.fixedColumns.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    {{-- ===== HELPER GLOBAL (popup, pesan error, flash dari controller) ===== --}}
    <script>
        function popupGagal(title, errors, icon) {
            var li = (errors || []).map(function(e) {
                return '<li>' + $('<div>').text(e).html() + '</li>';
            }).join('');
            Swal.fire({
                icon: icon || 'error',
                title: title || 'Data gagal disimpan',
                html: '<ul style="text-align:left;margin:0;padding-left:20px;max-height:300px;overflow:auto">' + li + '</ul>',
                confirmButtonText: 'Mengerti'
            });
        }

        // ubah respons gagal (xhr) jadi daftar kalimat
        function pesanXhr(xhr, textStatus) {
            var j = xhr.responseJSON;
            if (j && j.errors) return j.errors;
            if (textStatus === 'timeout') return ['Server terlalu lama merespons (30 detik). Isian belum tentu tersimpan, simpan ulang.'];
            if (xhr.status === 0) return ['Koneksi terputus. Cek jaringan, lalu simpan ulang.'];
            if (xhr.status === 419) return ['Sesi habis. Refresh halaman, lalu ulangi input.'];
            if (xhr.status === 401) return ['Anda sudah logout. Login ulang dulu.'];
            if (xhr.status === 403) return ['Akun ini tidak boleh mengubah data planner.'];
            return ['Kesalahan server (kode ' + xhr.status + '). Hubungi admin.'];
        }

        // gagal dari form Add New Shipment / sesi habis (flash dari controller)
        @if(session('save_error'))
        popupGagal(@json(session('save_error.title')), @json(session('save_error.errors')));
        @elseif(session('error'))
        popupGagal('Gagal', [@json(session('error'))]);
        @endif

        // tahun ngawur (20206-10-31) langsung ditolak di browser
        $(document).on('change', 'input[type=date]', function() {
            var y = parseInt((this.value || '').split('-')[0], 10);
            if (this.value && (y < 2020 || y > 2100)) {
                popupGagal('Tanggal tidak valid', ['Tahun "' + y + '" tidak masuk akal. Isi 4 digit, contoh 2026.'], 'warning');
                this.value = '';
                $(this).trigger('change');
            }
        });
    </script>
@include('planner.partials.daily_alert')
    {{-- ===== SCRIPT UTAMA HALAMAN ===== --}}
    <script>
        // ==========================================================
        // MASTER TARIF & LIST (preload sekali saat halaman dibuka)
        // ==========================================================
        const tarifList = @json($tarifPengiriman);
        const periodeAktif = @json($periode);
        const SELECT_LISTS = {
            route: @json($routeList),
            mobil: @json($mobilList),
            ekpedisi: @json($ekpedisiList),
            pulau: @json($pulauList),
            area: @json($areas),
            dist_channel: @json($distChannelList),
            reason_gudang: @json($reasonGudangList),
            reason_optimal: @json($reasonOptimalList),
            reason_optimal_customer: @json($reasonOptimalList),
        };

        function normalizeStr(v) {
            if (!v) return '';
            v = String(v).replace(/\u00A0/g, ' ');
            v = v.replace(/\s*-\s*/g, '-');
            v = v.replace(/\s+/g, ' ').trim();
            return v.toLowerCase();
        }

        function normalizeMobilStr(v) {
            if (!v) return '';
            v = String(v).replace(/\u00A0/g, ' ');
            v = v.replace(/\s+/g, ' ').trim();
            return v.toLowerCase();
        }

        function cariTarif(route, mobil, ekpedisi) {
            if (!route || !mobil) return null;

            const routeKey = normalizeStr(route);
            const mobilKey = normalizeMobilStr(mobil);
            const ekpedisiKey = ekpedisi ? normalizeStr(ekpedisi) : '';

            const candidates = tarifList.filter(t => normalizeStr(t.route) === routeKey);

            if (candidates.length === 0) return null;

            if (ekpedisiKey !== '') {
                const strict = candidates.find(t =>
                    normalizeStr(t.ekpedisi) === ekpedisiKey &&
                    normalizeMobilStr(t.mobil).startsWith(mobilKey)
                );
                if (strict) return strict;
            }

            return candidates.find(t =>
                normalizeMobilStr(t.mobil).startsWith(mobilKey)
            ) || null;
        }

        $(document).ready(function() {

            // escape teks untuk dimasukkan ke HTML
            function esc(s) {
                return $('<div>').text(s == null ? '' : s).html();
            }
            // ===== INPUT TANGGAL BEBAS KETIK (ddmmyyyy, 11-12-2026, 11 des 2026, 2026-12-11) =====
const NAMA_BULAN = {
    januari: 1, jan: 1, februari: 2, pebruari: 2, feb: 2, maret: 3, mar: 3, april: 4, apr: 4,
    mei: 5, juni: 6, jun: 6, juli: 7, jul: 7, agustus: 8, agu: 8, agt: 8, september: 9, sep: 9, sept: 9,
    oktober: 10, okt: 10, november: 11, nov: 11, desember: 12, des: 12
};

function parseTypedDate(str) {
    if (!str) return null;
    str = String(str).trim().toLowerCase();
    let d, m, y, mt;

    if ((mt = /^(\d{4})-(\d{1,2})-(\d{1,2})$/.exec(str))) {
        y = +mt[1]; m = +mt[2]; d = +mt[3];
    } else if ((mt = /^(\d{1,2})[\s\-\/.,]*([a-z]+)[\s\-\/.,]*(\d{2}|\d{4})$/.exec(str))) {
        d = +mt[1]; m = NAMA_BULAN[mt[2]]; y = +mt[3];
        if (!m) return null;
    } else if ((mt = /^(\d{1,2})[\s\-\/.](\d{1,2})[\s\-\/.](\d{2}|\d{4})$/.exec(str))) {
        d = +mt[1]; m = +mt[2]; y = +mt[3];
    } else if (/^\d{8}$/.test(str) || /^\d{6}$/.test(str)) {
        d = +str.slice(0, 2); m = +str.slice(2, 4); y = +str.slice(4);
    } else {
        return null;
    }
    if (y < 100) y += 2000;
    const dt = new Date(y, m - 1, d);
    return (dt.getFullYear() === y && dt.getMonth() === m - 1 && dt.getDate() === d) ? dt : null;
}

function iso2disp(v) {
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(v || '');
    return m ? m[3] + '-' + m[2] + '-' + m[1] : '';
}

function warnaTanggal($v, iso) {
    $v.toggleClass('input-filled', !!iso).toggleClass('input-empty', !iso);
}

// input date asli -> disembunyikan (tetap pegang name + nilai Y-m-d), diganti kolom teks
function bungkusTanggal(scope, pakaiWarna) {
    $(scope).find('input[type="date"]').each(function() {
        const $h = $(this);
        const $v = $('<input type="text" class="fp-alt" autocomplete="off" inputmode="numeric" placeholder="ddmmyyyy">')
            .val(iso2disp(this.value))
            .prop('disabled', this.disabled);
        if ($h.hasClass('form-control')) $v.addClass('form-control');
        $h.attr('type', 'hidden').addClass('fp-date').after($v);
        if (pakaiWarna) warnaTanggal($v, this.value);
    });
}

// kalender dibuat saat pertama kali kolom diklik / difokus
function aktifkanPickerTanggal(el) {
    if (el._flatpickr) return;
    const h = $(el).prev('input.fp-date')[0];

    const fp = flatpickr(el, {
        dateFormat: 'd-m-Y',
        allowInput: true,
        disableMobile: true,
        parseDate: function(s) { return parseTypedDate(s); },
        onChange: function(sel) {
            const iso = sel.length ? fp.formatDate(sel[0], 'Y-m-d') : '';
            const y = sel.length ? sel[0].getFullYear() : 0;

            if (iso && (y < 2020 || y > 2100)) {
                popupGagal('Tanggal tidak valid', ['Tahun "' + y + '" tidak masuk akal. Contoh: 11-12-2026.'], 'warning');
                fp.clear();
                return;
            }
            if (h.value === iso) return;
            h.value = iso;
            if ($(el).closest('#tablePlanner').length) warnaTanggal($(el), iso);
            $(h).trigger('change');   // memicu dirty + hitung ulang Lama/Status/SLA
        }
    });
    fp.open();
}

$(document).on('focusin', 'input.fp-alt', function() {
    aktifkanPickerTanggal(this);
});
// tanggal yang diketik manual langsung dipindah ke input tersembunyi
$(document).on('change', '#tablePlanner input.fp-alt', function() {
    const $alt = $(this);
    const $asli = $alt.prev('input.fp-date');
    const teks = $alt.val().trim();
    const tgl = teks ? parseTypedDate(teks) : null;

    if (teks && (!tgl || tgl.getFullYear() < 2020 || tgl.getFullYear() > 2100)) {
        popupGagal('Tanggal tidak valid', ['"' + teks + '" tidak dikenali. Contoh: 14-12-2026.'], 'warning');
        $alt.val(iso2disp($asli.val()));
        return;
    }

    const dua = n => String(n).padStart(2, '0');
    const iso = tgl ? tgl.getFullYear() + '-' + dua(tgl.getMonth() + 1) + '-' + dua(tgl.getDate()) : '';

    $alt.val(iso2disp(iso));
    if ($asli.val() !== iso) $asli.val(iso).trigger('change');
    warnaTanggal($alt, iso);
});

bungkusTanggal('#addModal', false);   // input tanggal di modal Add New Shipment juga

            // ========================================================
            // HELPER RUPIAH
            // ========================================================
            function formatKeRupiah(angka) {
                if (!angka) return '';
                let stringMurni = String(angka).split('.')[0];
                let angkaMurni = stringMurni.replace(/[^0-9]/g, '');
                if (angkaMurni) {
                    return 'Rp ' + String(angkaMurni).replace(/\B(?=(\d{3})+(?!\d))/g, ".");
                }
                return '';
            }

            // ========================================================
            // HELPER PERSEN (KUBIKASI)
            // ========================================================
            function formatKePersen(angka) {
                if (angka === '' || angka === null || isNaN(angka)) return '';
                let n = parseFloat(angka);
                if (n < 0) n = 0;
                if (n > 100) n = 100;
                return n.toFixed(2).replace('.', ',') + '%';
            }

            function ambilAngkaPersen(teks) {
                if (!teks) return 0;
                let bersih = String(teks).replace(/[^0-9.,]/g, '').replace(',', '.');
                let n = parseFloat(bersih) || 0;
                if (n < 0) n = 0;
                if (n > 100) n = 100;
                return n;
            }

            function ambilAngkaMurni(teks) {
                if (!teks) return 0;
                let bersih = String(teks).replace(/[^0-9]/g, '');
                return parseFloat(bersih) || 0;
            }

            // ===== KUBIKASI (ROW) =====
            $(document).on('focus', '.row-kubikasi', function() {
                let raw = ambilAngkaPersen($(this).val());
                $(this).val(raw === 0 ? '' : String(raw).replace('.', ','));
            });

            $(document).on('input', '.row-kubikasi', function() {
                let val = $(this).val().replace(/[^0-9,]/g, '');
                let parts = val.split(',');
                if (parts.length > 2) {
                    val = parts[0] + ',' + parts.slice(1).join('');
                }
                $(this).val(val);
                markRowDirty($(this));
            });

            $(document).on('blur', '.row-kubikasi', function() {
                $(this).val(formatKePersen(ambilAngkaPersen($(this).val())));
            });

            // ===== KUBIKASI (MODAL) =====
            $(document).on('focus', '.modal-kubikasi', function() {
                let raw = ambilAngkaPersen($(this).val());
                $(this).val(raw === 0 ? '' : String(raw).replace('.', ','));
            });

            $(document).on('input', '.modal-kubikasi', function() {
                let val = $(this).val().replace(/[^0-9,]/g, '');
                let parts = val.split(',');
                if (parts.length > 2) {
                    val = parts[0] + ',' + parts.slice(1).join('');
                }
                $(this).val(val);
            });

            $(document).on('blur', '.modal-kubikasi', function() {
                $(this).val(formatKePersen(ambilAngkaPersen($(this).val())));
            });

            // ===== TOTAL KUBIKASI & TOTAL TONASE (ROW): larang titik, cuma boleh koma =====
            $(document).on('input', '.row-total-kubikasi, .row-total-tonase', function() {
                let val = $(this).val().replace(/[^0-9,]/g, '');
                let parts = val.split(',');
                if (parts.length > 2) {
                    val = parts[0] + ',' + parts.slice(1).join('');
                }
                $(this).val(val);
                markRowDirty($(this));
            });

            function jalankanMaskingRupiahModal() {
                $('.modal-nilai-muatan, .modal-biaya-kirim').each(function() {
                    let v = $(this).val();
                    if (v && !v.includes('Rp')) {
                        $(this).val(formatKeRupiah(v));
                    }
                });
            }

            // ========================================================
            // FILTER STATE
            // ========================================================
            var areaFilter = [];
            var plannerFilter = [];
            var createTglFilter = '';
            var rentang = null;
            var distChannelFilter = [];

            // ========================================================
            // EXPORT
            // ========================================================
            $('#btnExport').on('click', function(e) {
                e.preventDefault();

                const params = $.param({
                    periode: periodeAktif,
                    planner_filter: plannerFilter,
                    area_filter: areaFilter,
                    dist_channel_filter: distChannelFilter,
                    tanggal_shipment_filter: createTglFilter
                });

                window.location.href = "{{ route('planner.export') }}?" + params;
            });

            // ========================================================
            // INIT DATATABLES - SERVER SIDE
            // ========================================================

            const blokGudang = [195, 195, 195, 180];
            const slaGudang = [160, 110, 130];
            const COL_W = [].concat(
                [110, 125, 80, 120, 250],
             [240, 195, 195],
                blokGudang, blokGudang, blokGudang, blokGudang, blokGudang,
                [180, 150, 150, 150, 180, 180, 180, 160, 130, 180],
                [100, 160, 160, 110, 110, 110],
                [130, 130, 110, 110, 160, 180, 160, 180],
                [130, 170, 140],
                slaGudang, slaGudang, slaGudang, slaGudang, slaGudang,
                [140, 220, 140, 130] // Shipping Point, Kelengkapan, Tanggal Import, Hapus{ className: "dt-cente
            );
          let dirtyRows = new Set(); // dipindah ke sini karena dipakai drawCallback

var table = $('#tablePlanner').DataTable({
    serverSide: true,
    processing: true,
    ordering: false, // urutan diatur server, klik header hanya membuang isian
    scrollX: true,
    scrollY: 'calc(100vh - 220px)',
    scrollCollapse: true,
    autoWidth: false,
    pageLength: 50,
    lengthMenu: [25, 50, 100, 200],
    searchDelay: 600,
    ajax: {
        url: "{{ route('planner.data.ajax') }}",
        type: 'POST',
        data: function(d) {
            d.planner_filter = plannerFilter;
            d.area_filter = areaFilter;
            d.dist_channel_filter = distChannelFilter;
            d.tanggal_shipment_filter = createTglFilter;
            d.tgl_dari = rentang ? rentang.dari : '';
d.tgl_sampai = rentang ? rentang.sampai : '';
            d.periode = periodeAktif;
            d._token = '{{ csrf_token() }}';
        },
        beforeSend: function() {
            $('#dtLoadingOverlay').css('display', 'flex');
        },
        complete: function() {
            $('#dtLoadingOverlay').hide();
        }
    },
    fixedColumns: {
        left: 5
    },
    columnDefs: COL_W.map(function(w, i) {
        return { targets: i, width: w + 'px' };
    }).concat([{
        className: "dt-center",
        targets: [0, 1, 2, 3, 38, 48, 50, 52, 54, 56, 57, 59, 60, 62, 63, 65, 66, 68, 69, 71, 73]
    }]),
       rowCallback: function(row) {
        const $row = $(row);
        const id = $row.find('.chk-row').val();
        if (id) $row.attr('data-id', id).addClass('autosave-row');
        $row.toggleClass('row-locked', $row.find('[name="planner"]').prop('disabled') === true);
    },
    drawCallback: function() {
        // baris baru dari server, isian yang belum di-Save sudah hilang
        if (dirtyRows.size > 0) {
            showToastMsgPlanner(dirtyRows.size + ' baris belum di-Save dan isiannya hilang karena tabel dimuat ulang.');
            dirtyRows.clear();
            updateUnsavedBadge();
        }
        jalankanMaskingRupiahModal();
        hitungSemuaCostRatioTabel();
        bungkusTanggal('#tablePlanner tbody', true);
        updateDateColor();
        updateDelBtn();
        const api = this.api();
        api.columns.adjust();
        setTimeout(function() { api.columns.adjust(); }, 50);
    }
});

table.on('preDraw.dt', function() {
    $('#tablePlanner input.fp-alt').each(function() {
        if (this._flatpickr) this._flatpickr.destroy();
    });
});

table.on('xhr.dt', function(e, settings, json) {
    if (!json) return;
    $('#lockStatus')
        .removeClass('gray red green')
        .addClass(json.lockAktif ? 'red' : 'green')
        .text(json.lockAktif ? '🔒 Kunci urutan AKTIF' : '🔓 Kunci urutan MATI');
});

            // ========================================================
            // HITUNG CR (LIVE PREVIEW)
            // ========================================================
            function hitungSemuaCostRatioTabel() {

                var shipmentGroups = {};

                $('#tablePlanner tbody tr').each(function() {
                    var row = $(this);
                    var noShipment = (row.find('.row-no-shipment').val() || '').trim();
                    if (!noShipment) return;

                    var muatan = ambilAngkaMurni(row.find('.row-nilai-muatan').val());
                    var biaya = ambilAngkaMurni(row.find('.row-biaya-kirim').val());

                    if (!shipmentGroups[noShipment]) {
                        shipmentGroups[noShipment] = {
                            totalMuatan: 0,
                            totalBiaya: 0
                        };
                    }

                    shipmentGroups[noShipment].totalMuatan += muatan;
                    shipmentGroups[noShipment].totalBiaya = Math.max(
                        shipmentGroups[noShipment].totalBiaya,
                        biaya
                    );
                });

                $('#tablePlanner tbody tr').each(function() {
                    var row = $(this);
                    var noShipment = (row.find('.row-no-shipment').val() || '').trim();
                    var crInput = row.find('.row-cr');
                    var costRatio = 0;

                    if (noShipment && shipmentGroups[noShipment]) {
                        var totalMuatan = shipmentGroups[noShipment].totalMuatan;
                        var totalBiaya = shipmentGroups[noShipment].totalBiaya;
                        var nilaiMuatanBaris = ambilAngkaMurni(row.find('.row-nilai-muatan').val());

                        if (totalMuatan > 0 && nilaiMuatanBaris > 0) {
                            var totalCR = (totalBiaya / totalMuatan) * 100;
                            var kontribusi = nilaiMuatanBaris / totalMuatan;
                            costRatio = kontribusi * totalCR;
                        }

                        crInput.val(costRatio > 0 ? costRatio.toFixed(4) + '%' : '0.0000%');
                    } else {
                        var nilaiMuatanMurni = ambilAngkaMurni(row.find('.row-nilai-muatan').val());
                        var biayaMurni = ambilAngkaMurni(row.find('.row-biaya-kirim').val());

                        if (nilaiMuatanMurni > 0) {
                            costRatio = (biayaMurni / nilaiMuatanMurni) * 100;
                        }

                        crInput.val(costRatio > 0 ? costRatio.toFixed(4) + '%' : '-');
                    }
                });
            }

            $(document).on('input', '.row-nilai-muatan', function() {
                $(this).val(formatKeRupiah(ambilAngkaMurni($(this).val())));
                hitungSemuaCostRatioTabel();
                markRowDirty($(this));
            });

            $(document).on('input', '.row-biaya-kirim', function() {
                $(this).val(formatKeRupiah(ambilAngkaMurni($(this).val())));
                hitungSemuaCostRatioTabel();
                markRowDirty($(this));
            });

            $(document).on('input', '.modal-nilai-muatan, .modal-biaya-kirim', function() {
                var muatanModal = ambilAngkaMurni($('.modal-nilai-muatan').val());
                var biayaModal = ambilAngkaMurni($('.modal-biaya-kirim').val());
                var crModal = 0;
                if (muatanModal > 0) {
                    crModal = (biayaModal / muatanModal) * 100;
                }
                $('.modal-cr').val(crModal.toFixed(4) + '%');
            });

            // Proteksi backend: kembalikan ke angka murni sebelum submit form modal
            $('form').on('submit', function() {
                $('.modal-nilai-muatan, .modal-biaya-kirim').each(function() {
                    let nilaiSekarang = $(this).val();
                    if (nilaiSekarang) {
                        $(this).val(nilaiSekarang.replace(/[^0-9]/g, ''));
                    }
                });
                $('.modal-kubikasi').each(function() {
                    $(this).val(ambilAngkaPersen($(this).val()));
                });
            });

            // ===== INPUT JAM 24 JAM (HH:MM) =====
            $(document).on('input', '.input-jam', function() {
                let v = this.value.replace(/\D/g, '').slice(0, 4);
                if (v.length >= 3) v = v.slice(0, 2) + ':' + v.slice(2);
                this.value = v;
            });

            $(document).on('blur', '.input-jam', function() {
                let v = this.value;
                if (v === '') return;
                if (/^\d{1,2}$/.test(v)) this.value = v = v.padStart(2, '0') + ':00';
                if (!/^([01]\d|2[0-3]):[0-5]\d$/.test(v)) {
                    this.value = '';
                    popupGagal('Format jam salah', ['Gunakan 24 jam, contoh 08:30 atau 17:45. Isian dikosongkan.'], 'warning');
                }
            });

            // =========================
            // SELECT2 (filter atas)
            // =========================
            $('#filterPlanner, #filterArea, #filterDistChannel').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: function() {
                    return $(this).data('placeholder');
                },
                allowClear: true,
                closeOnSelect: false
            });

            // Select2 untuk dropdown di dalam baris: dibuat saat pertama kali diklik / difokus
            function aktifkanSelectRow($el) {
                if ($el.hasClass('select2-hidden-accessible')) return;

                // isi option lengkap sekali saja
                const name = $el.attr('name') || '';
                const key = name.indexOf('reason_gudang') === 0 ? 'reason_gudang' : name;
                const list = SELECT_LISTS[key] || [];
                const cur = $el.val() || '';

                let html = '<option value="">-- Pilih --</option>';
                let ada = false;
                list.forEach(function(v) {
                    if (v === cur) ada = true;
                    html += '<option value="' + esc(v) + '">' + esc(v) + '</option>';
                });
                if (cur && !ada) {
                    html += '<option value="' + esc(cur) + '">' + esc(cur) + '</option>';
                }
                $el.html(html).val(cur);

                $el.select2({
                    theme: 'bootstrap-5',
                    width: '150px',
                    dropdownAutoWidth: true,
                    dropdownParent: $('body'),
                    placeholder: 'Cari...',
                    allowClear: true
                });

                if ($el.is('.row-route, .row-mobil, .row-ekpedisi')) {
                    $el.on('select2:select.autotarif', function() {
                        cariBiayaKirimRow($(this).closest('tr'));
                        markRowDirty($(this));
                    });
                }
                $el.on('select2:select.dirty select2:clear.dirty', function() {
                    markRowDirty($(this));
                });
            }

            $(document).on('mousedown', '#tablePlanner .select2-row:not(.select2-hidden-accessible)', function(e) {
                e.preventDefault();
                const $el = $(this);
                aktifkanSelectRow($el);
                $el.select2('open');
            });
            $(document).on('focus', '#tablePlanner .select2-row:not(.select2-hidden-accessible)', function() {
                aktifkanSelectRow($(this));
            });

            function cariBiayaKirimRow(row) {
                let route = row.find('[name="route"]').val();
                let mobil = row.find('[name="mobil"]').val();
                let ekpedisi = row.find('[name="ekpedisi"]').val();

                if (!route || !mobil) return;

                let tarif = cariTarif(route, mobil, ekpedisi);

                if (tarif && tarif.biaya_kirim) {
                    let biayaInput = row.find('.row-biaya-kirim');
                    biayaInput.val(tarif.biaya_kirim).trigger('input');
                }
            }

            // ======================
            // FILTER: Area / Planner / Dist Channel
            // ======================
            $('#filterArea').on('change', function() {
                areaFilter = $(this).val() || [];
                table.draw();
                loadAlertControl();
                loadImportDates();
            });

$('#filterPlanner').on('change', function() {
    plannerFilter = $(this).val() || [];
    rentang = null;              // lepas filter 5 hari
    table.search('').draw();     // kosongkan Search
    loadAlertControl();
    loadImportDates();
});

            $('#filterDistChannel').on('change', function() {
                distChannelFilter = $(this).val() || [];
                table.draw();
                loadAlertControl();
                loadImportDates();
            });

            // ======================
            // FILTER TANGGAL SHIPMENT (flatpickr + badge status per tanggal)
            // ======================
            let importDates = {}; // { 'YYYY-MM-DD': {total, belum} }

            // "10-2026" -> 1 Okt 2026. '__KOSONG__' / format lain -> null (pakai hari ini)
            function parsePeriode(p) {
                const m = /^(\d{2})-(\d{4})$/.exec(p || '');
                return m ? new Date(+m[2], +m[1] - 1, 1) : null;
            }
            const periodeDate = parsePeriode(periodeAktif);

            function jumpKePeriode(instance) {
                if (periodeDate && instance.selectedDates.length === 0) {
                    instance.jumpToDate(periodeDate, true);
                }
            }

            const fpImport = flatpickr('#filterCreateTgl', {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'd/m/Y',
                onReady: function(selectedDates, dateStr, instance) {
                    jumpKePeriode(instance);
                },
                onOpen: function(selectedDates, dateStr, instance) {
                    jumpKePeriode(instance); // setelah klik X, buka lagi tetap ke bulan periode
                },
                onDayCreate: function(dObj, dStr, instance, dayElem) {
                    const key = instance.formatDate(dayElem.dateObj, 'Y-m-d');
                    const info = importDates[key];
                    if (!info) return;

                    if (info.belum > 0) {
                        dayElem.classList.add('ship-pending');
                        dayElem.title = info.belum + ' dari ' + info.total + ' shipment belum diinput';
                        const b = document.createElement('span');
                        b.className = 'ship-badge';
                        b.textContent = info.belum;
                        dayElem.appendChild(b);
                    } else {
                        dayElem.classList.add('ship-done');
                        dayElem.title = 'Semua ' + info.total + ' shipment sudah selesai';
                    }
                },
                onChange: function(selectedDates, dateStr) {
                    createTglFilter = dateStr; // '' kalau dihapus
                    table.draw();
                }
            });

            // ambil status per tanggal, ikut filter planner / area / dist channel
            function loadImportDates() {
                $.getJSON("{{ route('planner.importDates') }}", {
                    planner_filter: plannerFilter,
                    area_filter: areaFilter,
                    periode: periodeAktif,
                    dist_channel_filter: distChannelFilter
                }, function(res) {
                    importDates = res || {};
                    fpImport.redraw();
                });
            }
        $('#btnResetTgl').on('click', function() {
    rentang = null;
    fpImport.clear();
});
            loadImportDates();

            // tambahkan ini
            @if(session('import_tanggal'))
            fpImport.setDate(@json(session('import_tanggal')), true);
            @endif
            // ==========================================================
            // DIRTY TRACKING + SAVE ALL
            // ==========================================================
            // let dirtyRows = new Set();

            function updateUnsavedBadge() {
                if (dirtyRows.size > 0) {
                    $('#unsavedCount').text(dirtyRows.size).show();
                } else {
                    $('#unsavedCount').hide();
                }
            }

            function markRowDirty($el) {
                let row = $el.closest('tr');
                let id = row.data('id');
                if (id) {
                    dirtyRows.add(id);
                    updateUnsavedBadge();
                }
            }

            $(document).on('change input',
                '#tablePlanner input:not(.chk-row):not(.chk-all), #tablePlanner select, #tablePlanner textarea',
                function() {
                    markRowDirty($(this));
                }
            );

            function saveRow(id) {
                let row = $('tr[data-id="' + id + '"]');

                return $.ajax({
                    url: '/planner/autosave-row/' + id,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',

                        planner: row.find('[name="planner"]').val(),
                        no_shipment: row.find('[name="no_shipment"]').val(),

                        tanggal_naik_logistik: row.find('[name="tanggal_naik_logistik"]').val(),
                        rencana_kirim: row.find('[name="rencana_kirim"]').val(),
                        tanggal_dpt_unit: row.find('[name="tanggal_dpt_unit"]').val(),

                        planning_loading: row.find('[name="planning_loading"]').val(),
                        tanggal_tiba_gudang: row.find('[name="tanggal_tiba_gudang"]').val(),
                        tanggal_keluar_gudang: row.find('[name="tanggal_keluar_gudang"]').val(),
                        reason_gudang: row.find('[name="reason_gudang"]').val(),
                        reason_gudang_2: row.find('[name="reason_gudang_2"]').val(),
                        reason_gudang_3: row.find('[name="reason_gudang_3"]').val(),
                        reason_gudang_4: row.find('[name="reason_gudang_4"]').val(),
                        reason_gudang_5: row.find('[name="reason_gudang_5"]').val(),

                        planning_loading_4: row.find('[name="planning_loading_4"]').val(),
                        tanggal_tiba_gudang_4: row.find('[name="tanggal_tiba_gudang_4"]').val(),
                        tanggal_keluar_gudang_4: row.find('[name="tanggal_keluar_gudang_4"]').val(),
                        waktu_tiba_gudang_4: row.find('[name="waktu_tiba_gudang_4"]').val(),
                        waktu_keluar_gudang_4: row.find('[name="waktu_keluar_gudang_4"]').val(),

                        planning_loading_5: row.find('[name="planning_loading_5"]').val(),
                        tanggal_tiba_gudang_5: row.find('[name="tanggal_tiba_gudang_5"]').val(),
                        tanggal_keluar_gudang_5: row.find('[name="tanggal_keluar_gudang_5"]').val(),
                        waktu_tiba_gudang_5: row.find('[name="waktu_tiba_gudang_5"]').val(),
                        waktu_keluar_gudang_5: row.find('[name="waktu_keluar_gudang_5"]').val(),

                        planning_loading_2: row.find('[name="planning_loading_2"]').val(),
                        tanggal_tiba_gudang_2: row.find('[name="tanggal_tiba_gudang_2"]').val(),
                        tanggal_keluar_gudang_2: row.find('[name="tanggal_keluar_gudang_2"]').val(),

                        planning_loading_3: row.find('[name="planning_loading_3"]').val(),
                        tanggal_tiba_gudang_3: row.find('[name="tanggal_tiba_gudang_3"]').val(),
                        tanggal_keluar_gudang_3: row.find('[name="tanggal_keluar_gudang_3"]').val(),

                        tujuan: row.find('[name="tujuan"]').val(),
                        route: row.find('[name="route"]').val(),
                        pulau: row.find('[name="pulau"]').val(),
                        reason_optimal: row.find('[name="reason_optimal"]').val(),
                        reason_optimal_customer: row.find('[name="reason_optimal_customer"]').val(),
                        area: row.find('[name="area"]').val(),
                        via_kirim: row.find('[name="via_kirim"]').val(),

                        dist_channel: row.find('[name="dist_channel"]').val(),
                        kategori_ekspedisi: row.find('[name="kategori_ekspedisi"]').val(),
                        ekpedisi: row.find('[name="ekpedisi"]').val(),
                        transport_lead_time: row.find('[name="transport_lead_time"]').val(),
                        total_kubik: row.find('[name="total_kubik"]').val(),
                        total_tonase: row.find('[name="total_tonase"]').val(),

                        nama_driver: row.find('[name="nama_driver"]').val(),
                        no_pol: row.find('[name="no_pol"]').val(),
                        mobil: row.find('[name="mobil"]').val(),
                        total_do_qty_car: row.find('[name="total_do_qty_car"]').val(),

                        nilai_muatan: ambilAngkaMurni(row.find('[name="nilai_muatan"]').val()),
                        biaya_kirim: ambilAngkaMurni(row.find('[name="biaya_kirim"]').val()),

                        waktu_tiba_gudang: row.find('[name="waktu_tiba_gudang"]').val(),
                        waktu_keluar_gudang: row.find('[name="waktu_keluar_gudang"]').val(),
                        waktu_tiba_gudang_2: row.find('[name="waktu_tiba_gudang_2"]').val(),
                        waktu_keluar_gudang_2: row.find('[name="waktu_keluar_gudang_2"]').val(),
                        waktu_tiba_gudang_3: row.find('[name="waktu_tiba_gudang_3"]').val(),
                        waktu_keluar_gudang_3: row.find('[name="waktu_keluar_gudang_3"]').val(),

                        cr: row.find('[name="cr"]').val(),
                        kubikasi: ambilAngkaPersen(row.find('[name="kubikasi"]').val())
                    },
                    timeout: 30000,
                    success: function() {
                        console.log("Saved " + id);
                    },
                    error: function(xhr) {
                        console.log("Gagal save row " + id, xhr.status, xhr.responseText);
                    }
                });
            }

            $('#btnSaveAll').on('click', function() {
                if (dirtyRows.size === 0) {
                    alert('Belum ada perubahan untuk disimpan.');
                    return;
                }

                let ids = Array.from(dirtyRows);

                // pisahkan: baris valid vs baris delay (>24 jam) yang reason-nya kosong
                let bermasalah = [];
                let idsValid = [];

                ids.forEach(function(id) {
                    const masalah = cekReasonRow(id);
                    if (masalah) bermasalah.push(masalah);
                    else idsValid.push(id);
                });

                if (bermasalah.length > 0) {
                    let daftar = bermasalah.map(function(m) {
                        return m.no_shipment + ' | ' + m.tujuan + ' (' + m.gudang.join(', ') + ')';
                    });
                    popupGagal(
                        'Reason gudang wajib diisi (Delay lebih dari 24 jam)' +
                        (idsValid.length > 0 ? ' — ' + idsValid.length + ' baris lain tetap disimpan' : ' — tidak ada yang disimpan'),
                        daftar
                    );

                    bermasalah.forEach(function(m) {
                        $('tr[data-id="' + m.id + '"]').addClass('highlight-row');
                    });
                    setTimeout(function() {
                        $('.highlight-row').removeClass('highlight-row');
                    }, 3000);
                }

                if (idsValid.length === 0) return;

                let btn = $(this);
                btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Menyimpan...');

                let requests = idsValid.map(function(id) {
                    var d = $.Deferred();
                    saveRow(id)
                        .done(function() {
                            d.resolve({
                                id: id,
                                ok: true
                            });
                        })
                        .fail(function(xhr, st) {
                            d.resolve({
                                id: id,
                                ok: false,
                                xhr: xhr,
                                st: st
                            });
                        });
                    return d.promise();
                });

                $.when.apply($, requests)
                    .done(function() {
                        var hasil = Array.prototype.slice.call(arguments);
                        var gagal = [];

                        hasil.forEach(function(h) {
                            if (h.ok) {
                                dirtyRows.delete(h.id);
                                return;
                            }

                            var $tr = $('tr[data-id="' + h.id + '"]');
                            var ship = String($tr.find('[name="no_shipment"]').val() || '').trim() || '(tanpa no shipment)';
                            var tuj = String($tr.find('[name="tujuan"]').val() || '').trim() || '-';
                            pesanXhr(h.xhr, h.st).forEach(function(m) {
                                gagal.push(ship + ' | ' + tuj + ' : ' + m);
                            });
                            $tr.addClass('highlight-row');
                        });

                        updateUnsavedBadge();

                        if (gagal.length) {
                            // JANGAN reload tabel: isian yang gagal harus tetap di layar supaya bisa dibetulkan
                            popupGagal(gagal.length + ' pesan kesalahan, baris ini TIDAK tersimpan', gagal);
                            setTimeout(function() {
                                $('.highlight-row').removeClass('highlight-row');
                            }, 8000);
              } else {
    loadAlertControl();
    loadImportDates();
    window.muatDailyAlert(false);   // <-- tambah baris ini
    if (bermasalah.length === 0) {
        table.ajax.reload(null, false);
        Swal.fire({
            icon: 'success',
            title: 'Tersimpan',
            text: idsValid.length + ' baris berhasil disimpan.',
            timer: 1800,
            showConfirmButton: false
        });
    }
}
                    })
                    .always(function() {
                        btn.prop('disabled', false)
                            .html('<i class="fa-solid fa-floppy-disk"></i> Save <span id="unsavedCount" class="badge bg-danger rounded-pill" style="display:none;">0</span>');
                        updateUnsavedBadge();
                    });
            });
setInterval(function() { loadAlertControl(); }, 15 * 60 * 1000);
            // ==========================================================
            // ALERT CONTROL: shipment belum keluar dari gudang terakhir
            // ==========================================================
            function loadAlertControl() {
                $.getJSON("{{ route('planner.alerts') }}", {
                    planner_filter: plannerFilter,
                    periode: periodeAktif,
                    area_filter: areaFilter,
                    dist_channel_filter: distChannelFilter
                }, function(res) {
                    renderMissingFieldSummaryPlanner(res.missingSummary || {});
renderAlertControlPlanner(res.alerts || []);
renderLastUpdate(res.lastUpdate || []);
// cekWajibIsi(res.alerts || []);   // <-- tambah inifelse
                }).fail(function() {
                    $('#missingFieldSummary').html('<span class="badge gray">Gagal memuat</span>');
                    $('#alertControlList').html('<div class="p-2" style="color:#ef4444;">Gagal memuat data</div>');
                });
            }

            function renderMissingFieldSummaryPlanner(missingSummary) {
                let entries = Object.entries(missingSummary).sort((a, b) => b[1] - a[1]);

                if (entries.length === 0) {
                    $('#missingFieldSummary').html('<span class="badge green">✅ Semua shipment sudah keluar dari gudang terakhir</span>');
                    return;
                }

                let html = entries.map(function(e) {
                    let cls = e[0] === 'Belum input gudang' ? 'red' : 'orange';
                    return '<span class="badge ' + cls + '">' + esc(e[0]) + ': ' + e[1] + '</span>';
                }).join(' ');

                $('#missingFieldSummary').html(html);
            }

            function renderAlertControlPlanner(alertList) {
                $('#alertControlCount').text(alertList.length + ' Alert');

                if (alertList.length === 0) {
                    $('#alertControlList').html('<div class="p-2" style="color:#22c55e;">✅ Semua shipment sudah keluar dari gudang terakhir</div>');
                    return;
                }

                let html = alertList.map(function(a) {
                    let sev = a.missing[0] === 'Belum input gudang' ? 'red' : 'orange';
                    return '' +
                        '<div class="alert-item" data-id="' + a.id + '">' +
                        '<div class="alert-top">' +
                        '<b>🚚 ' + esc(a.shipment) + '</b>' +
                        '<span class="badge ' + sev + '">' + esc(a.missing[0]) + '</span>' +
                        '</div>' +
                        '<div class="alert-missing">' +
                        '📍 ' + esc(a.tujuan) + ' &nbsp;|&nbsp; 📅 ' + esc(a.tanggal_shipment) +
                        '</div>' +
                        '</div>';
                }).join('');

                $('#alertControlList').html(html);
            }
            function renderLastUpdate(list) {
    const html = list.map(function(p) {
        return '<div class="alert-item" style="cursor:default">' +
            '<div class="alert-top"><b>👤 ' + esc(p.planner) + '</b>' +
            '<span class="badge ' + (p.lama ? 'red' : 'green') + '">' + esc(p.lalu) + '</span></div>' +
            '<div class="alert-missing">' + esc(p.waktu) + '</div></div>';
    }).join('');
    $('#lastUpdateList').html(html || '<div class="p-2">Belum ada data</div>');
}
            $(document).on('click', '.alert-item', function() {
                let id = $(this).data('id');
                let shipmentText = $(this).find('b').text().replace('🚚', '').trim();

                table.search(shipmentText).draw();

                setTimeout(function() {
                    let $row = $('#tablePlanner tr[data-id="' + id + '"]');
                    if ($row.length) {
                        $row.addClass('highlight-row');
                        $row.get(0).scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });
                        setTimeout(function() {
                            $row.removeClass('highlight-row');
                        }, 2000);
                    }
                }, 500);
            });

            loadAlertControl();

            function showToastMsgPlanner(msg) {
          let toast = $('<div class="toast show"><strong>Perhatian</strong>' + msg + '</div>');
                $('#toastContainer').append(toast);
                setTimeout(function() {
                    toast.fadeOut(400, function() {
                        toast.remove();
                    });
                }, 6000);
            }

            // ==========================================================
            // WARNA INPUT TANGGAL (hijau = terisi, merah = kosong)
            // ==========================================================
       function updateDateColor() {
    $('#tablePlanner input.fp-alt').each(function() {
        warnaTanggal($(this), $(this).prev('input.fp-date').val());
    });
}

$(document).on('change', '#tablePlanner input.fp-date', function() {
    warnaTanggal($(this).next('input.fp-alt'), this.value);
});

            // paste tanggal dd/mm/yyyy atau yyyy-mm-dd ke input date
            document.addEventListener('paste', function(e) {
                let el = document.activeElement;
                if (!el || el.type !== 'date') return;

                e.preventDefault();
                let txt = (e.clipboardData || window.clipboardData).getData('text').trim();

                let m = txt.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
                if (m) {
                    let hasil = m[3] + '-' + m[2].padStart(2, '0') + '-' + m[1].padStart(2, '0');
                    el.value = hasil;
                    el.dispatchEvent(new Event('change', {
                        bubbles: true
                    }));
                    return;
                }

                if (/^\d{4}-\d{2}-\d{2}$/.test(txt)) {
                    el.value = txt;
                    el.dispatchEvent(new Event('change', {
                        bubbles: true
                    }));
                }
            });

            $(document).on('copy', 'input[type="date"]', function(e) {
                e.preventDefault();
                const value = $(this).val();
                e.originalEvent.clipboardData.setData('text/plain', value);
            });

            // ==========================================================
            // LIVE: Lama / Status / SLA di gudang (tiba -> keluar)
            // Aturan: <= 24 jam = On Time, > 24 jam = Delay
            // Jam kosong dianggap 00:00
            // ==========================================================
            function dayNum(s) {
                const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(s || '');
                return m ? Date.UTC(+m[1], +m[2] - 1, +m[3]) / 86400000 : null;
            }

            // selisih menit (tanggal + jam)
            function menitGudang(tTiba, wTiba, tKeluar, wKeluar) {
                const d1 = dayNum(tTiba),
                    d2 = dayNum(tKeluar);
                if (d1 === null || d2 === null) return null;

                const jam = function(w) {
                    const m = /^([01]\d|2[0-3]):([0-5]\d)$/.exec((w || '').trim());
                    return m ? (+m[1] * 60 + +m[2]) : 0;
                };

                return Math.max(0, (d2 * 1440 + jam(wKeluar)) - (d1 * 1440 + jam(wTiba)));
            }

            // nomor kolom (mulai dari 0): Lama, Status, SLA per gudang
            const GUDANG_COLS = [{
                    suffix: '',
                    cols: [55, 56, 57]
                }, // KACS
                {
                    suffix: '_2',
                    cols: [58, 59, 60]
                }, // Sentul
                {
                    suffix: '_3',
                    cols: [61, 62, 63]
                }, // CCIE
                {
                    suffix: '_4',
                    cols: [64, 65, 66]
                }, // P5
                {
                    suffix: '_5',
                    cols: [67, 68, 69]
                } // Fifatex
            ];

            function recalcGudang($tr) {
                const v = n => $tr.find('[name="' + n + '"]').val();
                const $td = $tr.children('td');

                GUDANG_COLS.forEach(function(g) {
                    const menit = menitGudang(
                        v('tanggal_tiba_gudang' + g.suffix), v('waktu_tiba_gudang' + g.suffix),
                        v('tanggal_keluar_gudang' + g.suffix), v('waktu_keluar_gudang' + g.suffix)
                    );
                    let dur, st, sla;

                    if (menit === null) {
                        dur = '-';
                        st = '<span class="badge gray">-</span>';
                        sla = '<span class="badge bg-secondary">-</span>';
                    } else {
                        const hari = Math.floor(menit / 1440);
                        const jm = Math.floor((menit % 1440) / 60);
                        const mnt = menit % 60;
                        dur = ((hari ? hari + ' Hari ' : '') + (jm ? jm + ' Jam ' : '') + mnt + ' Menit').trim();

                        if (menit > 1440) { // lebih dari 24 jam
                            st = '<span class="badge red">Delay</span>';
                            sla = '<span class="badge red">H+' + hari + '</span>';
                        } else {
                            st = '<span class="badge green">On Time</span>';
                            sla = '<span class="badge bg-success">Sesuai SLA</span>';
                        }
                    }

                    $td.eq(g.cols[0]).text(dur);
                    $td.eq(g.cols[1]).html(st);
                    $td.eq(g.cols[2]).html(sla);
                });
            }

            $(document).on('input change',
                '#tablePlanner input[name^="tanggal_tiba_gudang"], #tablePlanner input[name^="tanggal_keluar_gudang"], ' +
                '#tablePlanner input[name^="waktu_tiba_gudang"], #tablePlanner input[name^="waktu_keluar_gudang"]',
                function() {
                    recalcGudang($(this).closest('tr'));
                });

            // ==========================================================
            // VALIDASI: gudang Delay (> 24 jam) wajib isi reason
            // ==========================================================
            const GUDANG_CEK = [{
                    label: 'KACS',
                    suffix: '',
                    reason: 'reason_gudang'
                },
                {
                    label: 'Sentul',
                    suffix: '_2',
                    reason: 'reason_gudang_2'
                },
                {
                    label: 'CCIE',
                    suffix: '_3',
                    reason: 'reason_gudang_3'
                },
                {
                    label: 'P5',
                    suffix: '_4',
                    reason: 'reason_gudang_4'
                },
                {
                    label: 'Fifatex',
                    suffix: '_5',
                    reason: 'reason_gudang_5'
                }
            ];

            function cekReasonRow(id) {
                const $tr = $('tr[data-id="' + id + '"]');
                const v = n => $tr.find('[name="' + n + '"]').val();
                const kurang = [];

                GUDANG_CEK.forEach(function(g) {
                    const menit = menitGudang(
                        v('tanggal_tiba_gudang' + g.suffix), v('waktu_tiba_gudang' + g.suffix),
                        v('tanggal_keluar_gudang' + g.suffix), v('waktu_keluar_gudang' + g.suffix)
                    );
                    const delay = (menit !== null && menit > 1440); // lebih dari 24 jam

                    if (delay && !String(v(g.reason) || '').trim()) {
                        kurang.push(g.label);
                    }
                });

                if (kurang.length === 0) return null;

                return {
                    id: id,
                    no_shipment: String(v('no_shipment') || '').trim() || '(tanpa no shipment)',
                    tujuan: String(v('tujuan') || '').trim() || '-',
                    gudang: kurang
                };
            }

            // ==========================================================
            // HAPUS (1 atau banyak): filter & halaman tetap
            // ==========================================================
            function updateDelBtn() {
                const total = $('#tablePlanner .chk-row').length;
                const n = $('#tablePlanner .chk-row:checked').length;
                $('#btnDelSelected').toggleClass('d-none', n === 0).find('.n').text(n);
                $('.chk-all').prop('checked', total > 0 && n === total);
            }

            $(document).on('change', '.chk-row', updateDelBtn);
            $(document).on('change', '.chk-all', function() {
                $('#tablePlanner .chk-row').prop('checked', this.checked);
                updateDelBtn();
            });

            $(document).on('click', '.btn-del-row', function(e) {
                e.preventDefault();
                hapusIds([$(this).data('id')]);
            });

            $('#btnDelSelected').on('click', function() {
                const ids = $('#tablePlanner .chk-row:checked').map(function() {
                    return this.value;
                }).get();
                if (ids.length) hapusIds(ids);
            });

            function hapusIds(ids) {
                Swal.fire({
                    icon: 'warning',
                    title: ids.length > 1 ? 'Hapus ' + ids.length + ' data?' : 'Hapus data ini?',
                    text: 'Semua rincian DO di shipment + tujuan ini ikut terhapus dan tidak bisa dikembalikan.', // <-- ganti ini
                    showCancelButton: true,
                    confirmButtonText: 'Ya, hapus',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#dc2626'
                }).then(function(r) {
                    if (!r.isConfirmed) return;

                    $.ajax({
                        url: "{{ route('planner.delete.bulk') }}",
                        type: 'POST',
                        data: {
                            _token: '{{ csrf_token() }}',
                            ids: ids
                        },
                        timeout: 30000
                    }).done(function(res) {
                        ids.forEach(function(id) {
                            dirtyRows.delete(Number(id));
                            dirtyRows.delete(String(id));
                        });
                        updateUnsavedBadge();

                        // reload tanpa reset: filter & halaman tetap
                        table.ajax.reload(function() {
                            const i = table.page.info();
                            if (i.page > 0 && table.rows().count() === 0) {
                                table.page(i.pages - 1).draw('page');
                            }
                        }, false);
                        loadAlertControl();
                        loadImportDates();

                        Swal.fire({
                            icon: 'success',
                            title: 'Terhapus',
                            text: (res.deleted || ids.length) + ' data berhasil dihapus.',
                            timer: 1500,
                            showConfirmButton: false
                        });
                    }).fail(function(xhr, st) {
                        popupGagal('Gagal menghapus data', pesanXhr(xhr, st));
                    });
                });
            }

            // ==========================================================
            // SELECT2 di modal Add New Shipment
            // ==========================================================
            $('.select2-modal').select2({
                theme: 'bootstrap-5',
                dropdownParent: $('#addModal'),
                width: '100%'
            });
        });
    </script>
</body>

</html>