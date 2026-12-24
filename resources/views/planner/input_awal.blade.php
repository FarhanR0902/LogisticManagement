{{-- resources/views/planner/input_awal.blade.php --}}
@include('template.sidebar')
@php
    $gabungan = in_array(preg_replace('/[^a-z]/', '', strtolower((string) auth()->user()?->role)),
        ['manager', 'spvplanner', 'spvmonitoring'], true);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Input Awal Shipment</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',system-ui,sans-serif}
body{background:#f8fafc}
.isi{margin-left:260px;padding:30px;min-width:0}
@if($gabungan) #fImport, #simpan { display:none !important; } @endif
.judul{font-size:24px;font-weight:700;color:#1e293b;border-bottom:4px solid #0284c7;padding-bottom:4px}
.kartu{background:#fff;border-radius:12px;padding:20px;box-shadow:0 4px 6px -1px rgba(0,0,0,.05)}
.rk-card{flex:1;min-width:220px;background:#fff;border-radius:12px;padding:16px;cursor:pointer;border-left:6px solid}
.rk-card b{display:block;font-size:30px}
.rk-sudah{border-color:#22c55e}.rk-belum{border-color:#f97316}
.fbtn{width:200px;display:flex;justify-content:space-between;align-items:center;background:#fff;border:1px solid #cbd5e1;border-radius:6px;padding:7px 10px;font-size:14px}
.fbtn span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.atas,.bawah{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;font-size:13px}
.atas{margin-bottom:10px}.bawah{margin-top:12px}
.atas .dataTables_filter input,.atas .dataTables_length select{border:1px solid #cbd5e1;border-radius:6px;padding:4px 8px}
.bawah .dataTables_info,.bawah .dataTables_paginate{float:none;padding-top:0}
.gulir{overflow:auto;max-height:calc(100vh - 220px);min-height:320px;border:1px solid #e2e8f0;border-radius:8px}
#tbl{font-size:13px;border-collapse:separate;border-spacing:0;margin:0}
#tbl thead th{position:sticky;top:0;z-index:3;cursor:pointer;font-size:12px;text-align:center;color:#fff;background:#111827;padding:12px}
#tbl thead th.edit{background:#1d4ed8}
#tbl td,#tbl th{white-space:nowrap}
#tbl tbody td{vertical-align:middle;border-bottom:1px solid #e2e8f0;padding:8px 10px}
#tbl tbody input{border:1px solid #cbd5e1;border-radius:6px;padding:5px 8px;width:100%;min-width:120px}
#tbl tbody input.isiAda{background:#dcfce7;border:2px solid #22c55e;color:#166534;font-weight:600}
#tbl tbody input.kosong{background:#fef2f2;border:2px solid #ef4444}
#tbl tr.diubah td{background:#fef9c3}
.tj{display:inline-block;background:#e0f2fe;color:#075985;border-radius:6px;padding:4px 10px;margin-right:6px}
#tbl tbody input[data-f=remarks]{min-width:260px}
#menu{position:fixed;z-index:9999;width:260px;background:#fff;border:1px solid #cbd5e1;border-radius:10px;padding:8px;box-shadow:0 10px 25px rgba(0,0,0,.2);font-size:13px}
#mList{max-height:260px;overflow:auto}
#mList label{display:flex;gap:8px;padding:4px 6px;cursor:pointer}
#mList label:hover{background:#f1f5f9}
@media(max-width:992px){.isi{margin-left:0;padding:12px}}
</style>
</head>
<body>

<div class="isi">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div class="judul">Input Awal Shipment</div>
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <form id="fImport" action="{{ route('planner.dailyAlert.import') }}" method="POST" enctype="multipart/form-data" class="d-flex gap-2">
                @csrf
                <input type="file" name="file" accept=".xlsx,.xls,.csv" class="form-control" required>
                <button type="submit" class="btn btn-success text-nowrap"><i class="fa-solid fa-file-import me-1"></i>Import</button>
            </form>
            <a id="btnExport" href="#" class="btn btn-outline-success"><i class="fa-solid fa-file-excel me-1"></i>Export</a>
            <button id="simpan" class="btn btn-primary" disabled><i class="fa-solid fa-floppy-disk me-1"></i>Save <span class="badge bg-danger">0</span></button>
        </div>
    </div>

    <div class="d-flex gap-3 flex-wrap mb-3">
        <div class="rk-card rk-sudah" data-jenis="SUDAH DAPAT">Sudah Dapat Unit <b id="nSudah">0</b><small class="text-muted">shipment</small></div>
        <div class="rk-card rk-belum" data-jenis="BELUM DAPAT">Belum Dapat Unit <b id="nBelum">0</b><small class="text-muted">shipment</small></div>
    </div>

    <div class="d-flex gap-2 flex-wrap mb-3">
        <button type="button" class="fbtn" data-col="1" data-label="Planner"><span>Planner</span>▾</button>
        <button type="button" class="fbtn" data-col="5" data-label="Dist Channel"><span>Dist Channel</span>▾</button>
      <button type="button" class="fbtn" data-col="6" data-label="Area"><span>Area</span>▾</button>
@if($gabungan)
<button type="button" class="fbtn" data-col="13" data-label="Sumber"><span>Sumber</span>▾</button>
@endif
<button type="button" id="reset" class="btn btn-secondary btn-sm">Reset Filter</button>
        <button type="button" id="reset" class="btn btn-secondary btn-sm">Reset Filter</button>
    </div>
    <div class="kartu mb-3">
        <b>Last Update per PIC</b>
        <div style="max-height:220px;overflow:auto" class="mt-2">
            <table class="table table-sm text-nowrap" style="font-size:13px">
         <thead><tr><th>PIC (Planner)</th><th>Total Shipment</th><th>Sudah Dapat Unit</th><th>Last Update</th>@if($gabungan)<th>Sumber</th>@endif</tr></thead>
                <tbody id="picBody"><tr><td colspan="4">Memuat...</td></tr></tbody>
            </table>
        </div>
    </div>
    <div class="kartu">
        <table id="tbl" class="display" style="width:100%">
            <thead>
                <tr>
                    <th>Tanggal Shipment</th><th class="edit">Nama Planner</th><th>Planning Point</th><th>No Shipment</th>
                    <th>Tujuan</th><th>Dist Channel</th><th>Area</th><th class="edit">Tanggal Terima Dari Admin</th>
                    <th class="edit">Rencana Kirim</th><th class="edit">Tanggal Dapat Unit</th><th>Ketersediaan Unit</th><th class="edit">Remarks</th><th class="def">Last Update</th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<div id="menu" style="display:none">
    <button type="button" id="mSort" class="btn btn-light btn-sm w-100 mb-1"></button>
    <input id="mCari" class="form-control form-control-sm" placeholder="Cari..." autocomplete="off">
    <div class="d-flex justify-content-between my-1"><a href="#" id="mAll">Pilih semua</a><a href="#" id="mClear">Hapus</a></div>
    <div id="mList"></div>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(function () {
       const FIELD = ['planner', 'tanggal_naik_logistik', 'rencana_kirim', 'tanggal_dpt_unit', 'remarks'];
  const GABUNGAN = @json($gabungan);
const KOL = ['tanggal_shipment', 'planner', 'planning_point', 'no_shipment', 'tujuan', 'dist_channel', 'area',
    'tanggal_naik_logistik', 'rencana_kirim', 'tanggal_dpt_unit', 'status', 'remarks', 'last_update_at', 'sumber'];
    const ubah = new Set();
    const F = {};   // { nomorKolom: Set(nilai terpilih) }
    const esc = s => $('<div>').text(s ?? '').html().replace(/"/g, '&quot;');
    const tampil = v => v ? v.split('-').reverse().join('-') : '';
        const waktu = v => v ? v.substring(0, 10).split('-').reverse().join('-') + ' ' + v.substring(11, 16) : '';
    const status = v => v ? 'SUDAH DAPAT' : 'BELUM DAPAT';
    const badge = v => `<span class="su badge ${v ? 'bg-success' : 'bg-danger'}">${status(v)}</span>`;

    // nilai satu sel sebagai daftar, dipakai filter
      function nilai(r, c) {
        const k = KOL[c];
        let v = k === 'status' ? status(r.tanggal_dpt_unit) : r[k];
        if (!Array.isArray(v)) v = [k === 'last_update_at' ? waktu(v)
            : (k.startsWith('tanggal') || k === 'rencana_kirim' ? tampil(v) : v)];
        v = v.filter(Boolean).map(String);
        return v.length ? v : ['(Kosong)'];
    }
    const lolos = (r, kecuali) => Object.entries(F).every(([c, set]) =>
        +c === kecuali || nilai(r, +c).some(v => set.has(v)));

    function baca(s) {
        const m = /^(\d{2})(\d{2})(\d{4})$/.exec(s) || /^(\d{1,2})[-\/. ](\d{1,2})[-\/. ](\d{4})$/.exec(s);
        if (!m) return null;
        const d = new Date(+m[3], +m[2] - 1, +m[1]);
        return d.getDate() === +m[1] && d.getMonth() === +m[2] - 1 && +m[3] >= 2020 && +m[3] <= 2100 ? d : null;
    }
    const iso = d => [d.getFullYear(), d.getMonth() + 1, d.getDate()].map(n => String(n).padStart(2, '0')).join('-');

    // sort pakai nilai asli (yyyy-mm-dd) supaya urutan tanggal benar
    const teks = (f, html) => ({ data: f, defaultContent: '', render: (v, type, r) =>
        type === 'display' ? html(v, r) : (Array.isArray(v) ? v.join(' ') : (v ?? '')) });
    const tgl = f => teks(f, v =>
        `<input data-f="${f}" class="tgl ${v ? 'isiAda' : 'kosong'}" value="${tampil(v)}" placeholder="ddmmyyyy" autocomplete="off">`);

    const table = $('#tbl').DataTable({
        dom: "<'atas'lf><'gulir't><'bawah'ip>",
        ajax: { url: "{{ route('planner.inputAwal.data') }}", dataSrc: '' },
        order: [], pageLength: 50, deferRender: true, autoWidth: false,
        columnDefs: [{ targets: '_all', orderable: false }],
        columns: [
            teks('tanggal_shipment', v => tampil(v)),
            teks('planner', v => `<input data-f="planner" value="${esc(v)}">`),
            teks('planning_point', esc),
            teks('no_shipment', esc),
            teks('tujuan', v => v.map(t => `<div class="tj">${esc(t)}</div>`).join('')),
            teks('dist_channel', (v, r) => v.length ? esc(v.join(', '))
                : `<span class="badge bg-warning text-dark">${esc(r.masalah.join(', ') || 'Kosong')}</span>`),
            teks('area', v => esc(v.join(', ') || '-')),
            tgl('tanggal_naik_logistik'), tgl('rencana_kirim'), tgl('tanggal_dpt_unit'),
                     { data: 'tanggal_dpt_unit', className: 'dt-center', render: (v, type) => type === 'display' ? badge(v) : status(v) },
            teks('remarks', v => `<input data-f="remarks" value="${esc(v)}" placeholder="Remarks" maxlength="500">`),
            teks('last_update_at', v => v ? waktu(v) : '<span class="text-muted">-</span>')
        ],
        rowCallback: (tr, r) => $(tr).toggleClass('diubah', ubah.has(r.id))
    });

    $.fn.dataTable.ext.search.push((s, d, i, r) => lolos(r, -1));
    table.on('page.dt', () => $('.gulir').scrollTop(0));
    table.on('draw', () => {
        const data = table.rows({ search: 'applied' }).data().toArray();
        const sudah = data.filter(r => r.tanggal_dpt_unit).length;
        $('#nSudah').text(sudah);
        $('#nBelum').text(data.length - sudah);
    });

    // ===== MENU SORT & FILTER (dipakai tombol atas dan header) =====
    let aktif = null, urut = { col: null, dir: '' };

    function tandai() {
        $('.fbtn').each(function () {
            const v = [...(F[this.dataset.col] || [])];
            $(this).find('span').text(!v.length ? this.dataset.label : v.length > 2 ? v.length + ' dipilih' : v.join(', '));
        });
        $('#tbl thead th').each(function (i) {
            if (!this.dataset.judul) this.dataset.judul = this.textContent;
            this.textContent = this.dataset.judul
                + (urut.col === i ? (urut.dir === 'asc' ? ' ⬆' : ' ⬇') : '')
                + (F[i] ? ' 🔍' + F[i].size : '');
        });
    }
    const labelSort = () => $('#mSort').text(urut.col !== aktif ? '↕ Sort' : urut.dir === 'asc' ? '⬆ Kecil ke besar' : '⬇ Besar ke kecil');

    function bukaMenu(col, el) {
        if (aktif === col && $('#menu').is(':visible')) return $('#menu').hide();
        aktif = col;
        const semua = table.rows().data().toArray().filter(r => lolos(r, col));
        const opsi = new Set([...semua.flatMap(r => nilai(r, col)), ...(F[col] || [])]);
              const kunci = v => v.replace(/^(\d{2})-(\d{2})-(\d{4})/, '$3$2$1');
        $('#mList').html([...opsi].sort((a, b) => kunci(a).localeCompare(kunci(b), 'id', { numeric: true }))
            .map(v => `<label><input type="checkbox" value="${esc(v)}" ${F[col]?.has(v) ? 'checked' : ''}><span>${esc(v)}</span></label>`).join(''));
        $('#mCari').val('');
        labelSort();
        const b = el.getBoundingClientRect();
        $('#menu').css({ top: b.bottom + 4, left: Math.max(8, Math.min(b.left, innerWidth - 270)) }).show();
    }

    function terapkan() {
        const v = $('#mList input:checked').map((i, x) => x.value).get();
        if (v.length) F[aktif] = new Set(v); else delete F[aktif];
        table.draw();
        tandai();
    }

    $('.fbtn').on('click', function (e) { e.stopPropagation(); bukaMenu(+this.dataset.col, this); });
    $('#tbl thead').on('click', 'th', function (e) { e.stopPropagation(); bukaMenu($(this).index(), this); });
    $('#menu').on('click', e => e.stopPropagation()).on('change', '#mList input', terapkan);
    $(document).on('click', () => $('#menu').hide());
    $('#mCari').on('input', function () {
        const q = this.value.toLowerCase();
        $('#mList label').each(function () { $(this).toggle(this.textContent.toLowerCase().includes(q)); });
    });
    $('#mAll, #mClear').on('click', function (e) {
        e.preventDefault();
        if (this.id === 'mAll') $('#mList label:visible input').prop('checked', true);
        else $('#mList input').prop('checked', false);
        terapkan();
    });
    $('#mSort').on('click', function () {
        const dir = urut.col !== aktif ? 'asc' : urut.dir === 'asc' ? 'desc' : '';
        urut = { col: dir ? aktif : null, dir };
        table.rows().invalidate('data');
        table.order(dir ? [aktif, dir] : []).draw();
        labelSort();
        tandai();
    });
    $('.rk-card').on('click', function () {
        const j = this.dataset.jenis;
        if (F[10]?.has(j)) delete F[10]; else F[10] = new Set([j]);
        table.draw();
        tandai();
    });
    $('#reset').on('click', function () {
        Object.keys(F).forEach(k => delete F[k]);
        urut = { col: null, dir: '' };
        table.search('').order([]).draw();
        tandai();
    });

function muatPic() {
    $.getJSON("{{ route('planner.inputAwal.data') }}", { pic: 1 }, function (res) {
        $('#picBody').html(res.map(p => `<tr>
            <td>${esc(p.planner)}</td><td>${p.total}</td><td>${p.sudah}</td>
            <td>${p.last_update ? waktu(p.last_update) : '<span class="text-muted">belum ada update</span>'}</td>
            ${GABUNGAN ? `<td>${esc(p.sumber)}</td>` : ''}
        </tr>`).join('') || '<tr><td colspan="5" class="text-center">Tidak ada data</td></tr>');
    }).fail(() => $('#picBody').html('<tr><td colspan="5">Gagal memuat</td></tr>'));
}
    muatPic();
        const hitung = () => $('#simpan').prop('disabled', !ubah.size).find('.badge').text(ubah.size);

    $('#tbl').on('focusin', 'input.tgl', function () {
        if (this._flatpickr) return;
        flatpickr(this, { dateFormat: 'd-m-Y', allowInput: true, disableMobile: true,
            parseDate: s => baca(s) || undefined,
            onChange: () => $(this).trigger('change') }).open();
    });

    $('#tbl').on('change', 'input[data-f]', function () {
        const $tr = $(this).closest('tr');
        const r = table.row($tr).data();
        const f = this.dataset.f;
        let v = this.value.trim();

        if (this.classList.contains('tgl')) {
            if (v) {
                const d = baca(v);
                if (!d) {
                    Swal.fire('Tanggal tidak valid', 'Contoh: 21122026 atau 21-12-2026', 'warning');
                    this.value = tampil(r[f]);
                    return;
                }
                v = iso(d);
                this.value = tampil(v);
            }
            $(this).toggleClass('isiAda', !!v).toggleClass('kosong', !v);
        }
        if (v === (r[f] ?? '').toString()) return;

        r[f] = v;
        ubah.add(r.id);
        $tr.addClass('diubah');
        if (f === 'tanggal_dpt_unit') $tr.find('.su').replaceWith(badge(v));
        hitung();
    });

    $('#simpan').on('click', async function () {
        $(this).prop('disabled', true);
        const gagal = [];
        let ok = 0;

        for (const r of table.rows().data().toArray().filter(r => ubah.has(r.id))) {
            const data = { _token: '{{ csrf_token() }}' };
            FIELD.forEach(f => data[f] = r[f]);
            try {
                await $.ajax({ url: "{{ route('planner.inputAwal.simpan', '__ID__') }}".replace('__ID__', r.id),
                    type: 'POST', data, dataType: 'json', timeout: 30000 });
                ubah.delete(r.id);
                ok++;
            } catch (x) {
                const e = x.responseJSON?.errors;
                gagal.push(r.no_shipment + ': ' + (e ? Object.values(e).flat().join(' ') : 'kode ' + x.status));
            }
        }

        hitung();
                muatPic();
        if (gagal.length) table.rows().invalidate('data').draw(false);
        else table.ajax.reload(null, false);
        Swal.fire({ icon: gagal.length ? 'error' : 'success',
            title: ok + ' shipment tersimpan' + (gagal.length ? ', ' + gagal.length + ' gagal' : ''),
            html: gagal.map(esc).join('<br>') });
    });

    $('#btnExport').on('click', function (e) {
        e.preventDefault();
        location.href = "{{ route('planner.inputAwal.data') }}?" + $.param({
            export: 1,
            planner: [...(F[1] || [])],
            dist_channel: [...(F[5] || [])],
            area: [...(F[6] || [])],
            jenis: [...(F[10] || [])]
        });
    });

    @if(session('import_ok'))
    Swal.fire({ icon: 'success', title: 'Import selesai', text: @json(session('import_ok')) });
    @elseif(session('error'))
    Swal.fire({ icon: 'error', title: 'Import gagal', text: @json(session('error')) });
    @endif

    $('#fImport').on('submit', function () {
        $(this).find('button').prop('disabled', true).text('Mengimport...');
    });

    window.addEventListener('beforeunload', e => { if (ubah.size) e.preventDefault(); });
});
</script>
</body>
</html>