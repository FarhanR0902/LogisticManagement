<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>LOGISTIK PRINCIPLE</title>

    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f1f5f9; margin: 0; color: #1e293b; }
        .container { margin-left: 260px; padding: 30px; }
        h2 { font-size: 30px; font-weight: 700; margin-bottom: 20px; }
        .card, .box { background: #fff; padding: 20px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,.08); margin-bottom: 20px; }
        .card { overflow: auto; }
        .row { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
        input, select, textarea { padding: 11px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 14px; outline: none; font-family: inherit; }
        input:focus, select:focus, textarea:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,.15); }
        button, .btn { padding: 11px 18px; border: 0; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; color: #fff; background: #2563eb; }
        .btn-green { background: #22c55e; } .btn-red, .btn-hapus { background: #ef4444; } .btn-edit { background: #f59e0b; }
        .btn-edit, .btn-hapus { padding: 6px 12px; font-size: 12px; }
        th { background: #03c03c !important; color: #fff; white-space: nowrap; font-size: 14px; }
        td { white-space: nowrap; font-size: 14px; }
        .alert { padding: 14px 18px; border-radius: 12px; margin-bottom: 16px; }
        .ok { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
        .err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
        .modal { position: fixed; inset: 0; background: rgba(15,20,35,.6); display: none; align-items: center; justify-content: center; z-index: 99; }
        .modal.show { display: flex; }
        .modal .in { background: #fff; border-radius: 16px; padding: 24px; width: min(820px, 95vw); max-height: 92vh; overflow: auto; }
        .grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; }
        .grid label { font-size: 12px; font-weight: 600; color: #64748b; display: block; margin-bottom: 4px; }
        .grid input, .grid textarea { width: 100%; box-sizing: border-box; }
        .full { grid-column: 1 / -1; }
        @media(max-width:768px) { .container { margin-left: 0; padding: 15px; } .grid { grid-template-columns: 1fr; } }

       th[data-col] { cursor: pointer; }
th[data-col]:hover { background: #02a836 !important; }
th.th-filtered { background: #ca8a04 !important; }   /* kolom yang sedang difilter */

#fpop { position: fixed; display: none; z-index: 200; width: 260px; background: #fff; color: #1e293b;
        border: 1px solid #d1d5db; border-radius: 10px; box-shadow: 0 10px 25px rgba(0,0,0,.2); padding: 8px; }
#fpTitle { font-weight: 700; font-size: 13px; padding: 2px 4px 6px; }
#fpop .fp-sort { display: flex; gap: 6px; margin-bottom: 8px; }
#fpop .fp-sort button { flex: 1; background: #f3f4f6; color: #111827; border: 1px solid #e5e7eb;
                        padding: 7px 8px; font-size: 13px; font-weight: 500; }
#fpop .fp-sort button:hover { background: #e5e7eb; }
#fpop .fp-sort button.on { background: #dcfce7; border-color: #22c55e; }
#fpop input[type=text] { width: 100%; box-sizing: border-box; padding: 8px 10px; margin-bottom: 6px; }
#fpList { max-height: 220px; overflow: auto; border: 1px solid #e2e8f0; border-radius: 8px; padding: 4px 0; }
#fpList label { display: flex; gap: 8px; align-items: center; padding: 5px 10px; font-size: 13px; cursor: pointer; white-space: normal; }
#fpList label:hover { background: #f1f5f9; }
#fpList input { width: auto; padding: 0; margin: 0; }
#fpList .muted { padding: 10px; color: #94a3b8; font-size: 13px; }
#fpop .fp-actions { display: flex; gap: 8px; margin-top: 8px; }
#fpop .fp-actions button { flex: 1; padding: 8px; font-size: 13px; }
#fpAll { font-size: 12px; color: #2563eb; cursor: pointer; margin-bottom: 6px; display: inline-block; }
#fpAll { font-size:12px; color:#2563eb; cursor:pointer; margin-bottom:6px; display:inline-block; }
    </style>
</head>
<body>
@include('template.sidebar')

<div class="container">
    <h2>🚚 LOGISTIK PRINCIPLE</h2>

    @if(session('success')) <div class="alert ok">✅ {{ session('success') }}</div> @endif
    @if(session('error'))   <div class="alert err">❌ {{ session('error') }}</div> @endif
    @if($errors->any())
        <div class="alert err">@foreach($errors->all() as $e) <div>• {{ $e }}</div> @endforeach</div>
    @endif

    <div class="box">
        <form action="{{ route('principle.import') }}" method="POST" enctype="multipart/form-data" class="row">
            @csrf
            <input type="file" name="file" required accept=".xlsx,.xls,.csv">
            <button type="submit">📤 Import Excel</button>
            <button type="button" id="btnTambah" class="btn-green">➕ Tambah Data</button>
        </form>
    </div>

    <div class="box">
        <div class="row">
            <select id="fArea">
                <option value="">Semua Area</option>
                @foreach($areas as $a) <option value="{{ $a }}">{{ $a }}</option> @endforeach
            </select>
            <select id="fEkspedisi">
                <option value="">Semua Ekspedisi</option>
                @foreach($ekspedisis as $e) <option value="{{ $e }}">{{ $e }}</option> @endforeach
            </select>
            <label>Dari <input type="date" id="fDari"></label>
            <label>Sampai <input type="date" id="fSampai"></label>
            <button type="button" id="btnReset" class="btn-red">Reset</button>
        </div>
    </div>

    <div class="card">
        <table id="tbl" class="display nowrap" style="width:100%">
       <thead>
<tr>
    <th data-col="tanggal_kirim" data-idx="0">Tanggal Kirim</th>
    <th>User</th>
    <th data-col="no_dn" data-idx="2">No DN</th>
    <th data-col="no_pr" data-idx="3">No PR</th>
    <th data-col="no_shipment" data-idx="4">No Shipment</th>
    <th data-col="no_po_sap" data-idx="5">No PO SAP</th>
    <th data-col="area" data-idx="6">Area</th>
    <th data-col="nama_customer" data-idx="7">Nama Customer</th>
    <th data-col="jenis_armada" data-idx="8">Jenis Armada</th>
    <th data-col="kapasitas_kendaraan" data-idx="9">Kapasitas</th>
    <th data-col="karakteristik_kendaraan" data-idx="10">Karakteristik</th>
    <th data-col="ekspedisi_fix" data-idx="11">Ekspedisi</th>
    <th data-col="kontrak_oncall" data-idx="12">Kontrak/On Call</th>
    <th data-col="biaya_sewa" data-idx="13">Biaya Sewa</th>
    <th data-col="no_mobil" data-idx="14">No Mobil</th>
    <th data-col="lokasi_loading" data-idx="15">Lokasi Loading</th>
    <th>Keterangan</th>
    <th>Aksi</th>
</tr>
</thead>
            <tbody></tbody>
        </table>
    </div>
</div>

{{-- ===== MODAL TAMBAH / EDIT ===== --}}
<div class="modal" id="modal">
    <div class="in">
        <h3 id="mJudul">Tambah Data</h3>
        <form id="formData" method="POST">
            @csrf
            <input type="hidden" name="_method" id="mMethod" value="POST">
            <div class="grid">
                <div><label>Tanggal Kirim</label><input type="date" name="tanggal_kirim"></div>
                <div><label>No DN *</label><input name="no_dn" required></div>
                <div><label>No PR</label><input name="no_pr"></div>
                <div><label>No Shipment</label><input name="no_shipment"></div>
                <div><label>No PO SAP</label><input name="no_po_sap"></div>
                <div><label>Area</label><input name="area"></div>
                <div><label>Nama Customer</label><input name="nama_customer"></div>
                <div><label>Jenis Armada</label><input name="jenis_armada"></div>
                <div><label>Kapasitas Kendaraan</label><input name="kapasitas_kendaraan" placeholder="15 Ton"></div>
                <div><label>Karakteristik Kendaraan</label><input name="karakteristik_kendaraan" placeholder="Chiller"></div>
                <div><label>Ekspedisi Fix</label><input name="ekspedisi_fix"></div>
                <div><label>Kontrak / On Call</label><input name="kontrak_oncall"></div>
                <div><label>Biaya Sewa (Rp)</label><input name="biaya_sewa" class="rupiah" inputmode="numeric"></div>
                <div><label>No Mobil</label><input name="no_mobil"></div>
                <div><label>Lokasi Loading</label><input name="lokasi_loading"></div>
                <div class="full"><label>Keterangan</label><textarea name="keterangan" rows="2"></textarea></div>
            </div>
            <div class="row" style="margin-top:16px">
                <button type="submit" class="btn-green">Simpan</button>
                <button type="button" id="btnBatal" style="background:#64748b">Batal</button>
            </div>
        </form>
    </div>
</div>
<div id="fpop">
    <div id="fpTitle"></div>
    <div class="fp-sort">
        <button type="button" id="fpSortAsc">↑ Urut A-Z</button>
        <button type="button" id="fpSortDesc">↓ Urut Z-A</button>
    </div>
    <input type="text" id="fpSearch" placeholder="Cari nilai..." autocomplete="off">
    <span id="fpAll">Pilih / hapus semua</span>
    <div id="fpList"></div>
    <div class="fp-actions">
        <button type="button" id="fpApply" class="btn-green">Terapkan</button>
        <button type="button" id="fpClear" class="btn-red">Hapus Filter</button>
    </div>
</div>

<script>
$(function () {
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
var colFilters = {};   // { area: ['JKT','SBY'], ... }
    var table = $('#tbl').DataTable({
        processing: true,
        serverSide: true,
        scrollX: true,
        pageLength: 25,
        lengthMenu: [10, 25, 50, 100],
        autoWidth: false,
        order: [[0, 'desc']],
        ajax: {
            url: "{{ route('principle.ajax') }}",
            type: 'POST',
          data: function (d) {
    d.area = $('#fArea').val();
    d.ekspedisi_fix = $('#fEkspedisi').val();
    d.date_from = $('#fDari').val();
    d.date_to = $('#fSampai').val();
    d.col_filters = colFilters;          // <-- BARU
}
        },
        // urutan HARUS sama dengan <th> dan key dari controller
        columns: [
            { data: 'tanggal_kirim' }, { data: 'user' }, { data: 'no_dn' }, { data: 'no_pr' },
            { data: 'no_shipment' }, { data: 'no_po_sap' }, { data: 'area' }, { data: 'nama_customer' },
            { data: 'jenis_armada' }, { data: 'kapasitas_kendaraan' }, { data: 'karakteristik_kendaraan' },
            { data: 'ekspedisi_fix' }, { data: 'kontrak_oncall' }, { data: 'biaya_sewa' },
            { data: 'no_mobil' }, { data: 'lokasi_loading' }, { data: 'keterangan' },
            { data: 'aksi', orderable: false, searchable: false }
        ],
        language: {
            processing: 'Memuat data...', emptyTable: 'Tidak ada data', zeroRecords: 'Data tidak ditemukan',
            search: 'Cari:', lengthMenu: 'Tampilkan _MENU_ baris',
            info: 'Menampilkan _START_ - _END_ dari _TOTAL_ baris', infoEmpty: 'Menampilkan 0 baris',
            infoFiltered: '(disaring dari _MAX_ total baris)',
            paginate: { first: 'Awal', last: 'Akhir', next: 'Berikutnya', previous: 'Sebelumnya' }
        }
    });

    $('#fArea, #fEkspedisi, #fDari, #fSampai').on('change', function () { table.draw(); });
   $('#btnReset').on('click', function () {
    $('#fArea, #fEkspedisi, #fDari, #fSampai').val('');
    colFilters = {};
   $('th').removeClass('th-filtered');
    table.draw();
});
    // ===== modal =====
    var $form = $('#formData');
    function buka(judul, action, method) {
        $('#mJudul').text(judul);
        $form.attr('action', action);
        $('#mMethod').val(method);
        $('#modal').addClass('show');
    }
    $('#btnTambah').on('click', function () {
        $form[0].reset();
        buka('Tambah Data', "{{ route('principle.store') }}", 'POST');
    });
    $('#btnBatal').on('click', function () { $('#modal').removeClass('show'); });

    $('#tbl').on('click', '.btn-edit', function () {
        var r = $(this).data('row');
        $form[0].reset();
        Object.keys(r).forEach(function (k) {
            var $f = $form.find('[name="' + k + '"]');
            if (!$f.length || r[k] === null) return;
            $f.val(k === 'biaya_sewa' ? Number(r[k]).toLocaleString('id-ID') : r[k]);
        });
        buka('Edit Data', "{{ url('principle') }}/" + r.id, 'PUT');
    });

    $('#tbl').on('click', '.btn-hapus', function () {
        if (!confirm('Hapus data ini?')) return;
        $.ajax({
            url: "{{ url('principle') }}/" + $(this).data('id'),
            type: 'POST', data: { _method: 'DELETE' }
        }).done(function () { table.draw(false); })
          .fail(function () { alert('Gagal menghapus data.'); });
    });

    // format ribuan di input biaya sewa
    $(document).on('input', '.rupiah', function () {
        var n = this.value.replace(/\D/g, '');
        this.value = n ? Number(n).toLocaleString('id-ID') : '';
    });
  // ===== FILTER POP-UP HEADER (klik judul kolom) =====
var $pop = $('#fpop'), curTh = null, curCol = null, curIdx = null, tmpSel = new Set(), searchTimer;

function renderList(vals) {
    var $l = $('#fpList').empty();
    if (!vals.length) { $l.append('<div class="muted">Tidak ada data</div>'); return; }
    vals.forEach(function (v) {
        var key = (v === '' ? '__EMPTY__' : v);
        var $cb = $('<input type="checkbox">').val(key).prop('checked', tmpSel.has(key));
        $('<label>').append($cb).append($('<span>').text(v === '' ? '(Kosong)' : v)).appendTo($l);
    });
}

function loadValues(q) {
    $('#fpList').html('<div class="muted">Memuat...</div>');
    $.get("{{ route('principle.filter.values') }}", { column: curCol, q: q || '' })
        .done(renderList)
        .fail(function () { $('#fpList').html('<div class="muted">Gagal memuat data</div>'); });
}

function updateSortBtns() {
    var o = table.order()[0] || [];
    $('#fpSortAsc').toggleClass('on', o[0] === curIdx && o[1] === 'asc');
    $('#fpSortDesc').toggleClass('on', o[0] === curIdx && o[1] === 'desc');
}

function closePop() { $pop.hide(); curTh = null; }

function markFiltered(col, on) {
    $('th[data-col="' + col + '"]').toggleClass('th-filtered', on);   // termasuk header clone scrollX
}

// capture phase: klik judul kolom TIDAK memicu sort bawaan DataTables, tapi membuka menu
document.addEventListener('click', function (e) {
    var th = e.target.closest && e.target.closest('th[data-col]');
    if (th) {
        e.stopPropagation();
        e.preventDefault();
        if (curTh === th && $pop.is(':visible')) { closePop(); return; }

        curTh  = th;
        curCol = th.dataset.col;
        curIdx = parseInt(th.dataset.idx, 10);
        tmpSel = new Set(colFilters[curCol] || []);

        $('#fpSearch').val('');
        $('#fpTitle').text(th.innerText.trim());
        updateSortBtns();

        var r = th.getBoundingClientRect();
        $pop.css({
            top:  r.bottom + 4,
            left: Math.max(8, Math.min(r.left, window.innerWidth - 280))
        }).show();

        loadValues('');
        return;
    }
    if (!$(e.target).closest('#fpop').length) closePop();
}, true);

$(window).on('resize', closePop);

// sort lewat menu
$('#fpSortAsc').on('click',  function () { var i = curIdx; closePop(); table.order([i, 'asc']).draw(); });
$('#fpSortDesc').on('click', function () { var i = curIdx; closePop(); table.order([i, 'desc']).draw(); });

// simpan pilihan sementara
$('#fpList').on('change', 'input', function () {
    this.checked ? tmpSel.add(this.value) : tmpSel.delete(this.value);
});

// cari (debounce)
$('#fpSearch').on('input', function () {
    var q = this.value;
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function () { loadValues(q); }, 300);
});

// pilih / hapus semua yang tampil
$('#fpAll').on('click', function () {
    var $c = $('#fpList input'), all = $c.length && $c.filter(':checked').length === $c.length;
    $c.each(function () {
        this.checked = !all;
        all ? tmpSel.delete(this.value) : tmpSel.add(this.value);
    });
});

$('#fpApply').on('click', function () {
    var col = curCol, n = tmpSel.size;
    if (n) colFilters[col] = Array.from(tmpSel); else delete colFilters[col];
    markFiltered(col, n > 0);
    closePop();
    table.draw();
});

$('#fpClear').on('click', function () {
    var col = curCol;
    delete colFilters[col];
    markFiltered(col, false);
    closePop();
    table.draw();
});
});
</script>
</body>
</html>