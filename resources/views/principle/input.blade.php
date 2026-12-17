<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>INPUT PRINCIPLE</title>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: #f8fafc; margin: 0; color: #1e293b; font-size: 13px; }
        .container { margin-left: 260px; padding: 30px; min-width: 0; }

        .page-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 22px; }
        .title { font-size: 24px; font-weight: 700; }
        .title::after { content: ''; display: block; width: 50px; height: 4px; background: #0284c7; border-radius: 2px; margin-top: 5px; }
        .actions { display: flex; gap: 8px; }

        button { height: 38px; padding: 0 16px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; font: inherit; cursor: pointer; }
        .bg { background: #0284c7; border-color: #0284c7; color: #fff; }
        .bd { background: #b91c1c; border-color: #b91c1c; color: #fff; }
        .hide { display: none !important; }
        .badge { background: #dc2626; color: #fff; border-radius: 9px; padding: 0 7px; font-size: 11px; }
        .alert { margin-bottom: 12px; padding: 8px 12px; border-radius: 8px; }
        .ok { background: #e8f5ec; color: #166534; }
        .err { background: #fdecec; color: #991b1b; }

        .filters { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)) auto; gap: 14px; align-items: end; margin-bottom: 16px; }
        .filters label { font-weight: 700; display: flex; flex-direction: column; gap: 6px; }
        .filters input, .filters select { height: 38px; width: 100%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 0 10px; font: inherit; background: #fff; }

        .sheet { background: #fff; border-radius: 12px; padding: 14px; box-shadow: 0 4px 6px -1px rgba(0,0,0,.08); min-width: 0; }
        .wrap { overflow: auto; max-height: calc(100vh - 320px); margin: 8px 0; }
        #tbl { table-layout: fixed; border-collapse: separate; border-spacing: 0; margin: 0 !important; }
        #tbl thead th { position: sticky; top: 0; z-index: 2; background: #00ffa2; color: #111827; text-transform: uppercase; font-size: 11px; text-align: center; height: 42px; padding: 0 8px; white-space: nowrap; overflow: hidden; }
        #tbl thead th:nth-child(-n+5) { background: #ff9800; color: #fff; }
        #tbl thead th:nth-child(n+7):nth-child(-n+8) { background: #00d0ff; color: #fff; }
        #tbl th.rn-h { left: 0; z-index: 4; cursor: pointer; }
        #tbl tbody td { height: 44px; padding: 0 5px; border-bottom: 1px solid #e2e8f0; background: #fff; overflow: hidden; scroll-margin-top: 48px; scroll-margin-left: 50px; }
        #tbl tbody tr:hover td { background: #f1f5f9; }
        #tbl td.rn { position: sticky; left: 0; z-index: 1; text-align: center; cursor: pointer; user-select: none; }
        #tbl tbody tr.row-sel td { background: #bae6fd; }

        #tbl input.in { display: block; width: 100%; height: 30px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; padding: 0 8px; font: inherit; font-size: 12px; outline: 0; }
        #tbl input.in.r { text-align: right; }
        #tbl input.in.dt { background: #dcfce7; border: 2px solid #22c55e; color: #166534; font-weight: 600; }
        #tbl input.in.dt.kosong { background: #fef2f2; border-color: #ef4444; }
        #tbl td.dirty input.in { background: #fff6bf; border-color: #eab308; }
        #tbl td.bad input.in { background: #fecaca; border: 2px solid #b91c1c; }
        #tbl input.in:focus { border-color: #0284c7; box-shadow: 0 0 0 3px rgba(2,132,199,.25); }

        .status { padding: 8px 2px 0; font-size: 12px; color: #64748b; display: flex; flex-wrap: wrap; gap: 18px; }

        #ac { position: fixed; display: none; z-index: 5000; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: 0 8px 20px rgba(0,0,0,.12); max-height: 240px; overflow: auto; }
        #ac .it { padding: 6px 12px; cursor: pointer; white-space: nowrap; }
        #ac .it:hover, #ac .it.on { background: #0284c7; color: #fff; }

        .modal { position: fixed; inset: 0; background: rgba(0,0,0,.45); display: none; align-items: center; justify-content: center; z-index: 99; }
        .modal.show { display: flex; }
        .modal .in2 { background: #fff; border-radius: 16px; width: min(820px, 95vw); max-height: 92vh; overflow: auto; padding: 20px; }
        .modal h3 { margin: 0 0 14px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; }
        .grid label { font-size: 12px; font-weight: 600; color: #475569; display: block; margin-bottom: 3px; }
        .grid input, .grid textarea { width: 100%; padding: 7px 9px; border: 1px solid #cbd5e1; border-radius: 6px; font: inherit; }
        .full { grid-column: 1 / -1; }
        .mrow { display: flex; gap: 8px; margin-top: 14px; justify-content: flex-end; }

        /* kontrol tabel di baris sendiri, tabel selebar penuh */
        .dataTables_wrapper .top { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; }
        .dataTables_wrapper .top::after { display: none; }
        .dataTables_wrapper .dataTables_length, .dataTables_wrapper .dataTables_filter { float: none; }
        .wrap { clear: both; width: 100%; }
        .page-header .title { color: #1e293b !important; }

        .filters label { min-width: 0; }
        .filters .select2-container .select2-selection--multiple { min-height: 38px; border: 1px solid #cbd5e1; border-radius: 6px; font-weight: 400; }

        @media (max-width: 900px) { .filters { grid-template-columns: 1fr 1fr; } }
        @media (max-width: 768px) { .container { margin-left: 0; padding: 15px; } .grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
@include('template.sidebar')

<div class="container">
    <div class="page-header">
        <div class="title">Data Principle</div>
        <div class="actions">
            <button type="button" id="btnHapus" class="bd hide">🗑 Hapus Terpilih (<span class="n">0</span>)</button>
            <button type="button" id="btnSave" class="bg">💾 Save <span id="unsaved" class="badge hide">0</span></button>
            <button type="button" id="btnTambah" class="bg">➕ Add New Data</button>
        </div>
    </div>

    @if(session('success')) <div class="alert ok">✅ {{ session('success') }}</div> @endif
    @if(session('error'))   <div class="alert err">❌ {{ session('error') }}</div> @endif
    @if($errors->any())
        <div class="alert err">@foreach($errors->all() as $e)<div>• {{ $e }}</div>@endforeach</div>
    @endif

    <div class="filters">
        <label>Dari Tanggal <input type="date" id="fDari"></label>
        <label>Sampai Tanggal <input type="date" id="fSampai"></label>
        <label>Filter Area
            <select id="fArea" class="multi" multiple data-placeholder="Semua Area">
                @foreach($areas as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach
            </select>
        </label>
        <label>Filter Ekspedisi
            <select id="fEkspedisi" class="multi" multiple data-placeholder="Semua Ekspedisi">
                @foreach($ekspedisis as $e)<option value="{{ $e }}">{{ $e }}</option>@endforeach
            </select>
        </label>
        <label>Lokasi Loading
            <select id="fLoading" class="multi" multiple data-placeholder="Semua Lokasi">
                @foreach($lokasiLoadings as $l)<option value="{{ $l }}">{{ $l }}</option>@endforeach
            </select>
        </label>
        <button type="button" id="btnReset">Reset</button>
    </div>

    <div class="sheet">
        <table id="tbl" class="display nowrap"><thead></thead><tbody></tbody></table>
        <div class="status">
            <span>Sel: <b id="stCell">-</b></span>
            <span>Panah pindah · ketik = isi · F2 = edit · Enter = turun · Tab = kanan · Alt+↓ = daftar · Esc = batal · Ctrl+S = simpan</span>
        </div>
    </div>
</div>

<div id="ac"></div>

<div class="modal" id="modal">
    <div class="in2">
        <h3>Add New Data Principle</h3>
        <form id="formAdd" method="POST" action="{{ route('principle.store') }}">
            @csrf
            <div class="grid">
                <div><label>Tanggal Kirim</label><input name="tanggal_kirim" placeholder="12122026 / 12des2026" autocomplete="off"></div>
                <div><label>No DN *</label><input name="no_dn" required></div>
                <div><label>No PR</label><input name="no_pr"></div>
                <div><label>No Shipment</label><input name="no_shipment"></div>
                <div><label>No PO SAP</label><input name="no_po_sap"></div>
                <div><label>Area</label><input name="area" class="ac" data-f="area" autocomplete="off"></div>
                <div><label>Nama Customer</label><input name="nama_customer" class="ac" data-f="nama_customer" autocomplete="off"></div>
                <div><label>Jenis Armada</label><input name="jenis_armada" class="ac" data-f="jenis_armada" autocomplete="off"></div>
                <div><label>Kapasitas Kendaraan</label><input name="kapasitas_kendaraan" class="ac" data-f="kapasitas_kendaraan" autocomplete="off"></div>
                <div><label>Karakteristik Kendaraan</label><input name="karakteristik_kendaraan" class="ac" data-f="karakteristik_kendaraan" autocomplete="off"></div>
                <div><label>Ekspedisi Fix</label><input name="ekspedisi_fix" class="ac" data-f="ekspedisi_fix" autocomplete="off"></div>
                <div><label>Kontrak / On Call</label><input name="kontrak_oncall" class="ac" data-f="kontrak_oncall" autocomplete="off"></div>
                <div><label>Biaya Sewa (Rp)</label><input name="biaya_sewa" id="mRp" inputmode="numeric"></div>
                <div><label>No Mobil</label><input name="no_mobil"></div>
                <div><label>Lokasi Loading</label><input name="lokasi_loading" class="ac" data-f="lokasi_loading" autocomplete="off"></div>
                <div class="full"><label>Keterangan</label><textarea name="keterangan" rows="2"></textarea></div>
            </div>
            <div class="mrow">
                <button type="button" id="btnBatal">Batal</button>
                <button type="submit" class="bg">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
$(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
    const OPT_URL = "{{ route('principle.input.options') }}";

    const COLS = [
        { f: 'tanggal_kirim', t: 'date', w: 125, h: 'Tanggal Kirim' },
        { f: 'no_dn', w: 130, h: 'No DN' },
        { f: 'no_pr', w: 110, h: 'No PR' },
        { f: 'no_shipment', w: 120, h: 'No Shipment' },
        { f: 'no_po_sap', w: 120, h: 'No PO SAP' },
        { f: 'area', t: 'sel', w: 150, h: 'Area' },
        { f: 'nama_customer', t: 'sel', w: 220, h: 'Nama Customer' },
        { f: 'jenis_armada', t: 'sel', w: 120, h: 'Jenis Armada' },
        { f: 'kapasitas_kendaraan', t: 'sel', w: 110, h: 'Kapasitas' },
        { f: 'karakteristik_kendaraan', t: 'sel', w: 130, h: 'Karakteristik' },
        { f: 'ekspedisi_fix', t: 'sel', w: 150, h: 'Ekspedisi' },
        { f: 'kontrak_oncall', t: 'sel', w: 130, h: 'Kontrak/On Call' },
        { f: 'biaya_sewa', t: 'rp', w: 120, h: 'Biaya Sewa' },
        { f: 'no_mobil', w: 120, h: 'No Mobil' },
        { f: 'lokasi_loading', t: 'sel', w: 160, h: 'Lokasi Loading' },
        { f: 'keterangan', w: 240, h: 'Keterangan' },
    ];
    const RN_W = 48, NC = COLS.length;

    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmtRp = v => { const n = String(v == null ? '' : v).replace(/\D/g, ''); return n ? Number(n).toLocaleString('id-ID') : ''; };
    const fmtTgl = v => { const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(v || ''); return m ? m[3] + '-' + m[2] + '-' + m[1] : (v || ''); };
    const tampil = (f, v) => f === 'biaya_sewa' ? fmtRp(v) : (f === 'tanggal_kirim' ? fmtTgl(v) : v);
    function colLetter(n) { let s = ''; n++; while (n > 0) { const m = (n - 1) % 26; s = String.fromCharCode(65 + m) + s; n = Math.floor((n - 1) / 26); } return s; }

    // '' = kosong, null = tidak valid, selain itu 'Y-m-d'
    function parseTgl(s) {
        s = String(s || '').trim().toLowerCase(); if (!s) return '';
        const BLN = { jan:1, feb:2, peb:2, mar:3, apr:4, mei:5, may:5, jun:6, jul:7, agu:8, ags:8, agt:8, aug:8, sep:9, okt:10, oct:10, nov:11, nop:11, des:12, dec:12 };
        let m, d, mo, y;
        if ((m = /^(\d{4})-(\d{1,2})-(\d{1,2})$/.exec(s))) { y = m[1]; mo = m[2]; d = m[3]; }
        else if ((m = /^(\d{2})(\d{2})(\d{4}|\d{2})?$/.exec(s))) { d = m[1]; mo = m[2]; y = m[3]; }
        else if ((m = /^(\d{1,2})[\s\-\/.]*([a-z]+)[\s\-\/.]*(\d{4}|\d{2})?$/.exec(s))) { d = m[1]; mo = BLN[m[2].slice(0, 3)]; y = m[3]; }
        else if ((m = /^(\d{1,2})[\s\-\/.]+(\d{1,2})(?:[\s\-\/.]+(\d{4}|\d{2}))?$/.exec(s))) { d = m[1]; mo = m[2]; y = m[3]; }
        else return null;

        d = +d; mo = +mo; y = y ? +y : new Date().getFullYear();
        if (y < 100) y += 2000;
        const dt = new Date(Date.UTC(y, mo - 1, d));
        if (dt.getUTCFullYear() !== y || dt.getUTCMonth() !== mo - 1 || dt.getUTCDate() !== d || y < 2020 || y > 2100) return null;
        return y + '-' + String(mo).padStart(2, '0') + '-' + String(d).padStart(2, '0');
    }

    let h = '<tr><th class="rn-h" id="thAll" title="Pilih semua baris di halaman ini" style="width:' + RN_W + 'px">#</th>';
    COLS.forEach(c => { h += '<th style="width:' + c.w + 'px">' + c.h + '</th>'; });
    $('#tbl thead').html(h + '</tr>');
    $('head').append('<style>#tbl{width:' + (RN_W + COLS.reduce((a, c) => a + c.w, 0)) + 'px !important}</style>');

    function cell(c, v) {
        let raw = String(v == null ? '' : v), show = raw, cls = 'in';
        if (c.t === 'rp') { raw = String(parseInt(raw, 10) || ''); show = fmtRp(raw); cls += ' r'; }
        if (c.t === 'date') { show = fmtTgl(raw); cls += raw ? ' dt' : ' dt kosong'; }
        if (c.t === 'sel') cls += ' ac';
        return '<input type="text" class="' + cls + '" data-f="' + c.f + '" data-o="' + esc(raw) + '" value="' + esc(show) + '" autocomplete="off" spellcheck="false">';
    }

    let dirty = {}, editing = false, justFocus = false;
    let pendingFocus = { r: 0, c: 0 }, lastPos = [0, 0];

    $.fn.dataTable.ext.errMode = 'none';
    $('#tbl').on('error.dt', () => Swal.fire({ icon: 'error', title: 'Gagal memuat data', text: 'Refresh halaman. Kalau masih gagal, cek storage/logs/laravel.log.' }));

    const table = $('#tbl').DataTable({
        serverSide: true, processing: true, autoWidth: false, ordering: false,
        pageLength: 50, lengthMenu: [25, 50, 100, 200], searchDelay: 500,
        dom: '<"top"lf>rt<"bot"ip>',
        ajax: {
            url: "{{ route('principle.input.ajax') }}", type: 'POST',
            data: function (d) {
                d.area = $('#fArea').val(); d.ekspedisi_fix = $('#fEkspedisi').val();
                d.date_from = $('#fDari').val(); d.date_to = $('#fSampai').val();
                d.lokasi_loading = $('#fLoading').val();
            }
        },
        columns: [
            { data: null, className: 'rn', render: (d, t, r, meta) => meta.row + meta.settings._iDisplayStart + 1 },
            ...COLS.map(c => ({ data: c.f, className: 'c', render: v => cell(c, v) }))
        ],
        createdRow: (row, data) => $(row).attr('data-id', data.id),
        drawCallback: function () {
            reapplyDirty(); updateSel();
            if (pendingFocus) {
                const p = pendingFocus; pendingFocus = null;
                const n = $('#tbl tbody tr[data-id]').length;
                if (n) go(p.r < 0 ? n - 1 : Math.min(p.r, n - 1), p.c);
            }
        },
        language: {
            processing: 'Memuat data...', emptyTable: 'Tidak ada data', zeroRecords: 'Data tidak ditemukan',
            search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ baris',
            info: '_START_ - _END_ dari _TOTAL_ baris', infoEmpty: '0 baris', infoFiltered: '(dari _MAX_)',
            paginate: { first: '«', last: '»', next: '›', previous: '‹' }
        }
    });
    $('#tbl').wrap('<div class="wrap"></div>');

    // ---------- perubahan ----------
    function updateBadge() { const n = Object.keys(dirty).length; $('#unsaved').text(n).toggleClass('hide', n === 0); }

    function setCell($el, v) {
        const f = $el.data('f'); v = v == null ? '' : String(v);
        if (!$el.closest('#tbl').length) { $el.val(v); return; }
        if (f === 'biaya_sewa') $el.val(fmtRp(v.trim().replace(/[.,]\d{1,2}$/, '')));   // buang ",00" dari Excel
        else if (f === 'tanggal_kirim') { const p = parseTgl(v); $el.val(p ? fmtTgl(p) : v); }
        else $el.val(v);
        commit($el);
    }

    function commit($el) {
        const $td = $el.closest('td'), id = $td.parent().data('id');
        if (!id) return;
        const f = $el.data('f'); let v = $el.val() || '';

        if (f === 'tanggal_kirim') {
            const p = parseTgl(v);
            if (p === null) { $td.addClass('bad'); return; }
            $td.removeClass('bad'); v = p; $el.val(fmtTgl(p)).toggleClass('kosong', !p);
        } else if (f === 'biaya_sewa') v = v.replace(/\D/g, '');

        if (v === String($el.attr('data-o') || '')) {
            if (dirty[id]) { delete dirty[id][f]; if (!Object.keys(dirty[id]).length) delete dirty[id]; }
            $td.removeClass('dirty');
        } else {
            (dirty[id] = dirty[id] || {})[f] = v;
            $td.addClass('dirty');
        }
        updateBadge();
    }

    function reapplyDirty() {
        Object.keys(dirty).forEach(id => {
            const $tr = $('#tbl tbody tr[data-id="' + id + '"]');
            Object.keys(dirty[id]).forEach(f => {
                const $el = $tr.find('[data-f="' + f + '"]'), v = dirty[id][f];
                if (!$el.length) return;
                $el.val(tampil(f, v));
                if (f === 'tanggal_kirim') $el.toggleClass('kosong', !v);
                $el.closest('td').addClass('dirty');
            });
        });
        updateBadge();
    }

    // ---------- navigasi ala Excel ----------
    const rowsEl = () => $('#tbl tbody tr[data-id]');
    function pos($el) { const $tr = $el.closest('tr'); return [rowsEl().index($tr), $tr.find('.in').index($el)]; }

    function go(r, c) {
        const $rows = rowsEl(), i = table.page.info();
        if (r >= $rows.length) {
            if (i.page < i.pages - 1) { pendingFocus = { r: 0, c: c }; table.page('next').draw('page'); }
            return;
        }
        if (r < 0) {
            if (i.page > 0) { pendingFocus = { r: -1, c: c }; table.page('previous').draw('page'); }
            return;
        }
        const el = $rows.eq(r).find('.in').get(c);
        if (el) el.focus();
    }

    $('#tbl').on('focusin', '.in', function () {
        editing = false; justFocus = true;
        lastPos = pos($(this));
        $('#stCell').text(colLetter(lastPos[1]) + (table.page.info().start + lastPos[0] + 1) + ' · ' + COLS[lastPos[1]].h);
        this.select();
        this.closest('td').scrollIntoView({ block: 'nearest', inline: 'nearest' });
    });
    $('#tbl').on('mousedown', '.in', function () { if (document.activeElement === this) editing = true; });
    $('#tbl').on('mouseup', '.in', function (e) { if (justFocus) { e.preventDefault(); justFocus = false; } });

    $('#tbl').on('keydown', '.in', function (e) {
        if (acKey(e)) return;
        const $el = $(this), [r, c] = pos($el), k = e.key;

        if (k === 'ArrowDown' && e.altKey) { e.preventDefault(); editing = true; if ($el.hasClass('ac')) acShow(this, ''); return; }
        if (k === 'ArrowDown') { e.preventDefault(); go(r + 1, c); }
        else if (k === 'ArrowUp') { e.preventDefault(); go(r - 1, c); }
        else if (k === 'ArrowRight' && !editing) { e.preventDefault(); go(r, c + 1); }
        else if (k === 'ArrowLeft' && !editing) { e.preventDefault(); go(r, c - 1); }
        else if (k === 'PageDown') { e.preventDefault(); go(Math.min(r + 10, rowsEl().length - 1), c); }
        else if (k === 'PageUp') { e.preventDefault(); go(Math.max(r - 10, 0), c); }
        else if (k === 'Enter') { e.preventDefault(); commit($el); go(r + (e.shiftKey ? -1 : 1), c); }
        else if (k === 'Tab') {
            e.preventDefault(); commit($el);
            if (e.shiftKey) { c > 0 ? go(r, c - 1) : go(r - 1, NC - 1); }
            else { c < NC - 1 ? go(r, c + 1) : go(r + 1, 0); }
        }
        else if (k === 'F2') { e.preventDefault(); editing = true; this.setSelectionRange(this.value.length, this.value.length); }
        else if (k === 'Escape') { e.preventDefault(); setCell($el, $el.attr('data-o') || ''); editing = false; this.select(); }
        else if (k.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) { editing = true; }
    });

    $('#tbl').on('input', '.in', function () {
        const $el = $(this), f = $el.data('f');
        if (f === 'biaya_sewa') $el.val(fmtRp($el.val()));
        if (f !== 'tanggal_kirim') commit($el);
    });
    $('#tbl').on('blur change', '.in', function () { commit($(this)); });

    // tempel blok dari Excel
    $('#tbl').on('paste', '.in', function (e) {
        const t = (e.originalEvent.clipboardData || window.clipboardData).getData('text').replace(/\r/g, '').replace(/\n$/, '');
        if (!/[\t\n]/.test(t) && $(this).data('f') !== 'biaya_sewa') return;
        e.preventDefault();
        const [r, c] = pos($(this)), $rows = rowsEl();
        t.split('\n').forEach((line, i) => line.split('\t').forEach((v, j) => {
            const $e = $rows.eq(r + i).find('.in').eq(c + j);
            if ($e.length) setCell($e, v.trim());
        }));
    });

    // ---------- dropdown cari ----------
    const $ac = $('#ac');
    let acEl = null, acItems = [], acIdx = -1, acTimer = null, acReq = 0;

    function acHide() { $ac.hide(); acItems = []; acIdx = -1; acEl = null; acReq++; }
    function acMark() { $ac.children().removeClass('on').eq(acIdx).addClass('on'); const n = $ac.children().get(acIdx); if (n) n.scrollIntoView({ block: 'nearest' }); }
    function acShow(el, q) {
        acEl = el; const my = ++acReq;
        $.getJSON(OPT_URL, { column: $(el).data('f'), q: q || '' }).done(d => {
            if (my !== acReq || acEl !== el) return;
            acItems = d.map(x => x.text); acIdx = -1;
            if (!acItems.length) { $ac.hide(); return; }
            const r = el.getBoundingClientRect();
            $ac.html(acItems.map((t, i) => '<div class="it" data-i="' + i + '">' + esc(t) + '</div>').join(''))
                .css({ top: r.bottom, left: r.left, minWidth: Math.max(r.width, 160) }).show();
        });
    }
    function acPick(i) { const el = acEl, t = acItems[i]; acHide(); setCell($(el), t); if (el) el.select(); }

    function acKey(e) {
        if (!$ac.is(':visible') || e.target !== acEl) return false;
        const k = e.key, n = acItems.length;
        if (k === 'ArrowDown') { e.preventDefault(); acIdx = (acIdx + 1) % n; acMark(); return true; }
        if (k === 'ArrowUp') { e.preventDefault(); acIdx = (acIdx - 1 + n) % n; acMark(); return true; }
        if (k === 'Escape') { e.preventDefault(); acHide(); return true; }
        if ((k === 'Enter' || k === 'Tab') && acIdx >= 0) { e.preventDefault(); acPick(acIdx); return false; }
        if (k === 'Enter' || k === 'Tab') acHide();
        return false;
    }

    $(document).on('input', 'input.ac', function () {
        clearTimeout(acTimer);
        const el = this;
        acTimer = setTimeout(() => { if (document.activeElement === el) acShow(el, el.value); }, 200);
    });
    $(document).on('focusout', 'input.ac', acHide);
    $ac.on('mousedown', '.it', function (e) { e.preventDefault(); acPick(+$(this).data('i')); });
    $('#modal').on('keydown', 'input.ac', function (e) { acKey(e); });

    // ---------- pilih baris ----------
    function updateSel() {
        const n = $('#tbl tbody tr.row-sel').length;
        $('#btnHapus').toggleClass('hide', n === 0).find('.n').text(n);
    }
    $('#tbl').on('click', 'td.rn', function () { $(this).parent().toggleClass('row-sel'); updateSel(); });
    $('#thAll').on('click', function () {
        const $r = rowsEl(), all = $r.filter('.row-sel').length === $r.length;
        $r.toggleClass('row-sel', !all); updateSel();
    });

    // ---------- simpan ----------
    function save() {
        const a = document.activeElement; if ($(a).is('#tbl .in')) commit($(a));
        if ($('#tbl td.bad').length) {
            Swal.fire({ icon: 'warning', title: 'Ada tanggal tidak valid', text: 'Betulkan sel merah dulu.' });
            return;
        }
        if (!Object.keys(dirty).length) {
            Swal.fire({ icon: 'info', title: 'Belum ada perubahan', timer: 1300, showConfirmButton: false });
            return;
        }
        const $btn = $('#btnSave').prop('disabled', true), keep = lastPos.slice();

        $.ajax({
            url: "{{ route('principle.input.save') }}", type: 'POST', contentType: 'application/json',
            data: JSON.stringify({ rows: dirty }), timeout: 60000
        }).done(function (res) {
            (res.saved || []).forEach(id => delete dirty[id]);
            const errs = res.errors || {}, daftar = [];
            Object.keys(errs).forEach(id => {
                const dn = $('#tbl tbody tr[data-id="' + id + '"] [data-f="no_dn"]').val() || ('ID ' + id);
                errs[id].forEach(m => daftar.push(dn + ' : ' + m));
            });
            updateBadge();
            pendingFocus = { r: keep[0], c: keep[1] };
            table.ajax.reload(null, false);

            if (daftar.length) {
                Swal.fire({ icon: 'error', title: daftar.length + ' kesalahan, baris ini TIDAK tersimpan',
                    html: '<ul style="text-align:left;max-height:300px;overflow:auto">' + daftar.map(m => '<li>' + esc(m) + '</li>').join('') + '</ul>' });
            } else {
                Swal.fire({ icon: 'success', title: 'Tersimpan', text: (res.saved || []).length + ' baris disimpan.', timer: 1200, showConfirmButton: false });
            }
        }).fail(function (xhr, st) {
            let m = 'Kesalahan server (kode ' + xhr.status + ').';
            if (st === 'timeout') m = 'Server terlalu lama merespons. Simpan ulang.';
            else if (xhr.status === 0) m = 'Koneksi terputus. Cek jaringan lalu simpan ulang.';
            else if (xhr.status === 419) m = 'Sesi habis. Refresh halaman, lalu ulangi input.';
            Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: m });
        }).always(() => $btn.prop('disabled', false));
    }
    $('#btnSave').on('click', save);
    $(document).on('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save(); }
    });
    window.addEventListener('beforeunload', e => { if (Object.keys(dirty).length) { e.preventDefault(); e.returnValue = ''; } });

    // ---------- hapus ----------
    $('#btnHapus').on('click', function () {
        const ids = $('#tbl tbody tr.row-sel').map(function () { return $(this).data('id'); }).get();
        if (!ids.length) return;
        Swal.fire({ icon: 'warning', title: 'Hapus ' + ids.length + ' data?', text: 'Data tidak bisa dikembalikan.',
            showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626'
        }).then(function (r) {
            if (!r.isConfirmed) return;
            $.post("{{ route('principle.input.delete') }}", { ids: ids }).done(function (res) {
                ids.forEach(id => delete dirty[id]);
                updateBadge();
                pendingFocus = { r: 0, c: lastPos[1] };
                table.ajax.reload(null, false);
                Swal.fire({ icon: 'success', title: 'Terhapus', text: (res.deleted || ids.length) + ' data dihapus.', timer: 1200, showConfirmButton: false });
            }).fail(function (xhr) {
                Swal.fire({ icon: 'error', title: 'Gagal menghapus', text: (xhr.responseJSON && xhr.responseJSON.message) || 'Kesalahan server.' });
            });
        });
    });

    // ---------- filter ----------
    $('.multi').select2({ width: '100%', closeOnSelect: false, placeholder: function () { return $(this).data('placeholder'); } });
    $('#fArea, #fEkspedisi, #fDari, #fSampai, #fLoading').on('change', function () { table.draw(); });
    $('#btnReset').on('click', function () {
        $('#fDari, #fSampai').val('');
        $('.multi').val(null).trigger('change.select2');
        pendingFocus = { r: 0, c: 0 }; table.draw();
    });

    // ---------- modal tambah ----------
    const $tglM = $('#formAdd [name="tanggal_kirim"]');
    $('#btnTambah').on('click', function () {
        $('#formAdd')[0].reset(); $('#modal').addClass('show');
        $tglM.trigger('focus');
    });
    $('#btnBatal').on('click', function () { $('#modal').removeClass('show'); });
    $(document).on('keydown', function (e) { if (e.key === 'Escape' && $('#modal').hasClass('show') && !$ac.is(':visible')) $('#modal').removeClass('show'); });
    $('#mRp').on('input', function () { this.value = fmtRp(this.value); });
    $tglM.on('blur', function () { const p = parseTgl(this.value); if (p) this.value = fmtTgl(p); });
    $('#formAdd').on('submit', function (e) {
        const p = parseTgl($tglM.val());
        if (p === null) {
            e.preventDefault();
            Swal.fire({ icon: 'error', title: 'Tanggal tidak valid', text: 'Contoh: 12122026 atau 12des2026' });
            return;
        }
        $tglM.val(p);
    });
});
</script>
</body>
</html>