{{-- resources/views/planner/input_awal.blade.php --}}
@include('template.sidebar')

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
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',system-ui,-apple-system,sans-serif}
body{background:#f8fafc}
.isi{margin-left:260px;padding:30px;min-width:0}
.judul{font-size:24px;font-weight:700;color:#1e293b;border-bottom:4px solid #0284c7;padding-bottom:4px}
.kartu{background:#fff;border-radius:12px;padding:20px;box-shadow:0 4px 6px -1px rgba(0,0,0,.05)}

/* baris atas & bawah tabel: diam, tidak ikut scroll */
.atas,.bawah{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;font-size:13px}
.atas{margin-bottom:10px}
.bawah{margin-top:12px}
.atas .dataTables_filter input,.atas .dataTables_length select{border:1px solid #cbd5e1;border-radius:6px;padding:4px 8px}
.bawah .dataTables_info,.bawah .dataTables_paginate{float:none;padding-top:0}

/* hanya area ini yang di-scroll */
.gulir{overflow:auto;max-height:calc(100vh - 220px);min-height:320px;border:1px solid #e2e8f0;border-radius:8px}

#tbl{font-size:13px;border-collapse:separate;border-spacing:0;margin:0}
#tbl thead th{font-size:11px;text-transform:uppercase;text-align:center;color:#fff;background:#ff9800}
#tbl thead th.edit{background:#00ffa2;color:#111827}
#tbl thead th.def{background:#00d0ff}
#tbl thead tr:first-child th{position:sticky;top:0;z-index:3;height:36px;padding:0 10px}
#tbl thead tr.saring th{position:sticky;top:36px;z-index:3;background:#f1f5f9;padding:6px;border-bottom:1px solid #cbd5e1}
#tbl thead tr.saring input,#tbl thead tr.saring select{width:100%;min-width:110px;font-size:12px;padding:4px 6px;border:1px solid #cbd5e1;border-radius:6px}
#tbl td,#tbl th{white-space:nowrap}
#tbl tbody td{vertical-align:middle;border-bottom:1px solid #e2e8f0;padding:8px 10px}
#tbl tbody input{border:1px solid #cbd5e1;border-radius:6px;padding:5px 8px;width:100%;min-width:120px}
#tbl tbody input.isiAda{background:#dcfce7;border:2px solid #22c55e;color:#166534;font-weight:600}
#tbl tbody input.kosong{background:#fef2f2;border:2px solid #ef4444}
#tbl tr.diubah td{background:#fef9c3}

.al-box{max-height:320px;overflow:auto}
.al-box thead th{position:sticky;top:0;background:#fff;z-index:1}
.tj{display:inline-block;background:#e0f2fe;color:#075985;border-radius:6px;padding:4px 10px;margin-right:6px}
.al-card,.rk-card{flex:1;min-width:220px;background:#fff;border-radius:12px;padding:16px;cursor:pointer;border-left:6px solid}
.al-card b,.rk-card b{display:block;font-size:30px}
.al-unit{border-color:#ef4444}
.rk-sudah{border-color:#22c55e}
.rk-belum{border-color:#f97316}
@media(max-width:992px){
    .isi{margin-left:0;padding:12px}
}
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
        <div class="rk-card rk-sudah" data-jenis="sudah">
            Sudah Dapat Unit
            <b id="nSudah">0</b><small class="text-muted">shipment</small>
        </div>
        <div class="rk-card rk-belum" data-jenis="belum">
            Belum Dapat Unit
            <b id="nBelum">0</b><small class="text-muted">shipment</small>
        </div>
        <div class="al-card al-unit" data-jenis="unit">
            Wajib Input Tanggal Dapat Unit
            <b id="nUnit">0</b><small class="text-muted">alert</small>
        </div>
    </div>

    <div class="kartu mb-3">
        <div class="d-flex justify-content-between flex-wrap gap-2 mb-2">
            <b>Detail Shipment</b>
            <div class="d-flex gap-2 flex-wrap">
                <input type="date" id="alTanggal" class="form-control" style="width:180px" title="Filter tanggal shipment">
                <select id="alPlanner" class="form-select" style="width:220px"><option value="">Semua Planner</option></select>
            </div>
        </div>
        <div class="btn-group mb-2">
            <button type="button" class="btn btn-outline-primary al-tab active" data-jenis="">Semua <span></span></button>
            <button type="button" class="btn btn-outline-primary al-tab" data-jenis="unit">Wajib Input <span></span></button>
            <button type="button" class="btn btn-outline-primary al-tab" data-jenis="gudang">Keluar Gudang <span></span></button>
        </div>
        <div class="al-box">
            <table class="table table-sm align-top text-nowrap" style="font-size:13px">
                <thead><tr>
                    <th>Tanggal Shipment</th><th>No. Shipment</th><th>Planning Point</th><th>Tujuan</th>
                    <th>Planner</th><th>Umur Keterlambatan</th><th>Jenis Alert</th>
                </tr></thead>
                <tbody id="alBody"><tr><td colspan="7">Memuat alert...</td></tr></tbody>
            </table>
        </div>
    </div>

    <div class="kartu">
        <table id="tbl" class="display" style="width:100%">
            <thead>
                <tr>
                    <th>Tanggal Shipment</th><th>Nama Planner</th><th>Planning Point</th><th>No Shipment</th>
                    <th class="def">Tujuan</th><th class="def">Dist Channel</th><th class="edit">Tanggal Terima Dari Admin</th>
                    <th class="edit">Rencana Kirim</th><th class="edit">Tanggal Dapat Unit</th><th class="def">Ketersediaan Unit</th>
                </tr>
                <tr class="saring">
                    <th><input class="fk" data-col="0" placeholder="Cari..."></th>
                    <th><select id="fPlanner"><option value="">Semua</option></select></th>
                    <th><input class="fk" data-col="2" placeholder="Cari..."></th>
                    <th><input class="fk" data-col="3" placeholder="Cari..."></th>
                    <th><input class="fk" data-col="4" placeholder="Cari..."></th>
                    <th><input class="fk" data-col="5" placeholder="Cari..."></th>
                    <th><input class="fk" data-col="6" placeholder="Cari..."></th>
                    <th><input class="fk" data-col="7" placeholder="Cari..."></th>
                    <th><input class="fk" data-col="8" placeholder="Cari..."></th>
                    <th><select id="fJenis">
                        <option value="">Semua</option>
                        <option value="belum">Belum Dapat</option>
                        <option value="sudah">Sudah Dapat</option>
                    </select></th>
                </tr>
            </thead>
        </table>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
$(function () {
    const FIELD = ['planner', 'tanggal_naik_logistik', 'rencana_kirim', 'tanggal_dpt_unit'];
    const ubah = new Set();
    const esc = s => $('<div>').text(s ?? '').html().replace(/"/g, '&quot;');
    const tampil = v => v ? v.split('-').reverse().join('-') : '';
    const daftarTujuan = v => v.map(t => `<div class="tj">${esc(t)}</div>`).join('');

    function baca(s) {
        const m = /^(\d{2})(\d{2})(\d{4})$/.exec(s) || /^(\d{1,2})[-\/. ](\d{1,2})[-\/. ](\d{4})$/.exec(s);
        if (!m) return null;
        const d = new Date(+m[3], +m[2] - 1, +m[1]);
        return d.getDate() === +m[1] && d.getMonth() === +m[2] - 1 && +m[3] >= 2020 && +m[3] <= 2100 ? d : null;
    }
    const iso = d => [d.getFullYear(), d.getMonth() + 1, d.getDate()].map(n => String(n).padStart(2, '0')).join('-');

    const tgl = f => ({ data: f, render: (v, type) => type !== 'display' ? tampil(v) :
        `<input data-f="${f}" class="tgl ${v ? 'isiAda' : 'kosong'}" value="${tampil(v)}" placeholder="ddmmyyyy" autocomplete="off">` });
    const status = v => v ? 'SUDAH DAPAT' : 'BELUM DAPAT';
    const badge = v => `<span class="su badge ${v ? 'bg-success' : 'bg-danger'}">${status(v)}</span>`;

    const table = $('#tbl').DataTable({
        dom: "<'atas'lf><'gulir't><'bawah'ip>",
        ajax: { url: "{{ route('planner.inputAwal.data') }}", dataSrc: '' },
        ordering: false, orderCellsTop: true, pageLength: 50, deferRender: true, autoWidth: false,
        columns: [
            { data: 'tanggal_shipment', render: v => tampil(v) },
            { data: 'planner', render: (v, type) => type !== 'display' ? (v ?? '') :
                `<input data-f="planner" value="${esc(v)}">` },
            { data: 'planning_point', defaultContent: '', render: esc },
            { data: 'no_shipment', render: esc },
            { data: 'tujuan', render: (v, type) => type !== 'display' ? v.join(' ') : daftarTujuan(v) },
            { data: 'dist_channel', defaultContent: '', render: esc },
            tgl('tanggal_naik_logistik'), tgl('rencana_kirim'), tgl('tanggal_dpt_unit'),
            { data: 'tanggal_dpt_unit', className: 'dt-center', render: (v, type) => type !== 'display' ? status(v) : badge(v) }
        ],
        rowCallback: (tr, r) => $(tr).toggleClass('diubah', ubah.has(r.id))
    });

    // pindah halaman: tabel kembali ke atas
    table.on('page.dt', () => $('.gulir').scrollTop(0));

    table.on('xhr', function (e, s, rows) {
        const pilih = $('#fPlanner').val();
        $('#fPlanner option:not(:first)').remove();
        [...new Set((rows || []).map(r => r.planner).filter(Boolean))].sort()
            .forEach(p => $('#fPlanner').append($('<option>').val(p).text(p)));
        $('#fPlanner').val(pilih);
    });

    $.fn.dataTable.ext.search.push((s, d, i, r) =>
        (!$('#fPlanner').val() || r.planner === $('#fPlanner').val()) &&
        (!$('#fJenis').val() || (r.tanggal_dpt_unit ? 'sudah' : 'belum') === $('#fJenis').val()));
    $('#fPlanner, #fJenis').on('change', () => table.draw());
    $('.fk').on('input', function () {
        table.column(+this.dataset.col).search(this.value).draw();
    });

    // ===== RINGKASAN (ikut filter tabel) =====
    function ringkas() {
        const data = table.rows({ search: 'applied' }).data().toArray();
        const sudah = data.filter(r => r.tanggal_dpt_unit).length;
        $('#nSudah').text(sudah);
        $('#nBelum').text(data.length - sudah);
    }
    table.on('draw', ringkas);
    $('.rk-card').on('click', function () {
        const j = $(this).data('jenis');
        $('#fJenis').val($('#fJenis').val() === j ? '' : j).trigger('change');
    });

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
        $('#tbl tbody input').blur();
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
        muatAlert();
        if (gagal.length) table.rows().invalidate('data').draw(false);
        else table.ajax.reload(null, false);
        Swal.fire({ icon: gagal.length ? 'error' : 'success',
            title: ok + ' shipment tersimpan' + (gagal.length ? ', ' + gagal.length + ' gagal' : ''),
            html: gagal.map(esc).join('<br>') });
    });

    // ===== ALERT (berdasarkan tanggal_shipment) =====
    let alerts = [], alJenis = '';

    function gambarAlert() {
        const p = $('#alPlanner').val();
        const t = $('#alTanggal').val();
        const data = alerts.filter(a => (!p || a.planner === p) && (!t || a.tanggal_shipment === t));
        const n = j => data.filter(a => !j || a.jenis === j).length;

        $('#nUnit').text(n('unit'));
        $('.al-tab').each(function () { $(this).find('span').text(n($(this).data('jenis'))); });

        const rows = data.filter(a => !alJenis || a.jenis === alJenis);
        $('#alBody').html(rows.map(a => `<tr>
            <td>${tampil(a.tanggal_shipment) || '-'}</td>
            <td>${esc(a.no_shipment)}</td>
            <td>${esc(a.planning_point || '-')}</td>
            <td>${daftarTujuan(a.tujuan)}</td>
            <td>${esc(a.planner || '-')}</td>
            <td>${a.umur} hari</td>
            <td><span class="badge ${a.jenis === 'unit' ? 'bg-danger' : 'bg-warning text-dark'}">${a.jenis === 'unit' ? 'Wajib Input' : 'Keluar Gudang'}</span></td>
        </tr>`).join('') || '<tr><td colspan="7" class="text-center">Tidak ada alert</td></tr>');
    }

    function muatAlert() {
        $.getJSON("{{ route('planner.inputAwal.data') }}", { alert: 1 }, function (res) {
            alerts = res;
            const pilih = $('#alPlanner').val();
            const nama = [...new Set(res.map(a => a.planner).filter(Boolean))].sort();
            $('#alPlanner').html('<option value="">Semua Planner</option>' +
                nama.map(x => `<option value="${esc(x)}">${esc(x)}</option>`).join('')).val(pilih);
            gambarAlert();
        }).fail(() => $('#alBody').html('<tr><td colspan="7">Gagal memuat alert</td></tr>'));
    }

    $('#alPlanner, #alTanggal').on('change', gambarAlert);
    $('.al-tab, .al-card').on('click', function () {
        alJenis = $(this).data('jenis');
        $('.al-tab').removeClass('active').filter(`[data-jenis="${alJenis}"]`).addClass('active');
        gambarAlert();
    });
    muatAlert();

    $('#btnExport').on('click', function (e) {
        e.preventDefault();
        window.location.href = "{{ route('planner.inputAwal.data') }}?" + $.param({
            export: 1,
            planner: $('#fPlanner').val(),
            jenis: $('#fJenis').val()
        });
    });

    @if(session('import_ok'))
    Swal.fire({ icon: 'success', title: 'Import selesai', text: @json(session('import_ok')) });
    @elseif(session('error'))
    Swal.fire({ icon: 'error', title: 'Import gagal', text: @json(session('error')) });
    @endif

    // cegah klik dua kali selagi file diproses
    $('#fImport').on('submit', function () {
        $(this).find('button').prop('disabled', true).text('Mengimport...');
    });

    window.addEventListener('beforeunload', e => { if (ubah.size) e.preventDefault(); });
});
</script>
</body>
</html>