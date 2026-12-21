{{-- resources/views/planner/partials/daily_alert.blade.php --}}
<style>
#dailyAlertModal{color:#0f1f3d}
#dailyAlertModal .modal-content{border:0;border-radius:14px;padding:22px 26px}
.da-head{display:flex;align-items:center;gap:20px;border-bottom:2px solid #1976d2;padding-bottom:14px}
.da-head h4{font-weight:800;margin:0}
.da-bell{font-size:44px;color:#1976d2;position:relative}
.da-bell::after{content:'!';position:absolute;right:-10px;bottom:2px;width:24px;height:24px;border-radius:50%;background:#e11d2e;color:#fff;font:800 15px/24px sans-serif;text-align:center}
.da-date{margin-left:auto;background:#eef1f6;border-radius:8px;padding:8px 12px;font-weight:600;font-size:14px}
.da-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:18px;margin:18px 0}
.da-card{display:flex;align-items:center;gap:16px;border-radius:10px;padding:16px;border:1px solid;--c:#e11d2e;background:#fde8ea;border-color:#f8c4c9}
.da-card.o{--c:#f57200;background:#fff1e2;border-color:#fbd4a8}
.da-card>i{font-size:40px;color:var(--c)}
.da-card div{flex:1;font-size:13px}
.da-card div b{display:block;font-size:14px}
.da-card strong{font-size:40px;line-height:1;color:var(--c);text-align:right}
.da-card strong small{display:block;font-size:12px;background:var(--c);color:#fff;border-radius:20px;padding:6px 12px;margin-top:6px;white-space:nowrap}
.da-title{border-left:5px solid #1976d2;padding-left:10px;font-weight:800;margin-bottom:12px}
.da-tab{border:1px solid #ccd4e0;background:#fff;border-radius:20px;padding:6px 16px;margin:0 6px 10px 0;font-size:13px;font-weight:600}
.da-tab.on{background:#0d6efd;border-color:#0d6efd;color:#fff}
.da-tab span{background:#e8ecf3;color:#0f1f3d;border-radius:12px;padding:1px 8px;margin-left:8px}
.da-wrap{max-height:40vh;overflow:auto;border:1px solid #dbe1ea;border-radius:8px}
.da-table{width:100%;font-size:13px}
.da-table th{background:#eef1f7;position:sticky;top:0}
.da-table th,.da-table td{padding:8px 12px;border:1px solid #e3e8f0;white-space:nowrap}
.da-table tbody tr{cursor:pointer}
.da-table tbody tr:hover{background:#f3f8ff}
.da-pill{display:inline-block;border-radius:20px;padding:3px 10px;font-weight:600}
.da-red{background:#fde2e4;color:#c8102e}.da-orange{background:#ffe8d6;color:#c2410c}
.da-yellow{background:#fff3b8;color:#6b5200}.da-blue{background:#dbeeff;color:#0b63b6}
.da-unit{background:#e11d2e;color:#fff}.da-gudang{background:#ffd9a8;color:#9a3b00}
.da-foot{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-top:16px;font-size:13px}
.da-foot .btn{padding:8px 22px;font-weight:600}
.da-table td.da-tj{padding:0}
.da-tj div{display:flex;padding-right:24px}
.da-tj span{line-height:42px;padding:0 14px;white-space:nowrap}
.da-tj div.banyak span{border:1px solid #334155}
.da-tj div.banyak span + span{border-left:0}
</style>

<div class="modal fade" id="dailyAlertModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" style="max-width:960px">
    <div class="modal-content"><div class="modal-body p-0">
      <div class="da-head">
        <i class="fa-solid fa-bell da-bell"></i>
        <div><h4>Daily Shipment Alert</h4><div>Daftar shipment yang memerlukan tindak lanjut</div></div>
        <div class="da-date"><i class="fa-solid fa-calendar-days me-2"></i><span id="daDate"></span></div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="da-cards">
        <div class="da-card">
          <i class="fa-solid fa-triangle-exclamation"></i>
          <div><b>Wajib Input Tanggal Dapat Unit</b>Tanggal belum diinput</div>
          <strong><span class="da-n-unit">0</span><small>Wajib Input</small></strong>
        </div>
        <div class="da-card o">
          <i class="fa-solid fa-truck"></i>
          <div><b>Belum Input Tanggal Keluar Gudang Terakhir</b>Sudah dapat unit, namun belum keluar gudang</div>
          <strong><span class="da-n-gudang">0</span><small>Follow Up</small></strong>
        </div>
      </div>
     <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
    <h5 class="da-title mb-0">Detail Shipment</h5>
    <select id="daPlanner" class="form-select form-select-sm" style="width:220px">
        <option value="">Semua Planner</option>
    </select>
</div>
      <button type="button" class="da-tab on" data-f="">Semua<span class="da-n-all">0</span></button>
      <button type="button" class="da-tab" data-f="unit">Wajib Input<span class="da-n-unit">0</span></button>
      <button type="button" class="da-tab" data-f="gudang">Keluar Gudang<span class="da-n-gudang">0</span></button>
      <div class="da-wrap">
        <table class="da-table">
<thead><tr><th>No. Shipment</th><th>Planning Point</th><th>Tujuan</th><th>Planner</th><th>Umur Keterlambatan</th><th>Jenis Alert</th></tr></thead>
          <tbody id="daBody"></tbody>
        </table>
      </div>
     <div class="da-foot">
    <span><i class="fa-solid fa-circle-info me-1"></i><span id="daInfo"></span></span>
    <div class="d-flex gap-2 flex-wrap align-items-center">
        <form action="{{ route('planner.dailyAlert.import') }}" method="POST" enctype="multipart/form-data" class="d-flex gap-2">
            @csrf
            <input type="file" name="file" accept=".xlsx,.xls,.csv" class="form-control form-control-sm" required>
            <button type="submit" class="btn btn-primary">Import</button>
        </form>
        <a id="daExport" href="#" class="btn btn-success">Export</a>
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
    </div>
</div>
    </div></div>
  </div>
</div><script>
$(function () {
    let rows = [], filter = '', planner = '', terakhirTampil = Date.now();
    const esc = s => $('<div>').text(s || '-').html();
const daftarTujuan = list => `<div class="${list.length > 1 ? 'banyak' : ''}">${
    list.map((t, i) => `<span>${list.length > 1 ? (i + 1) + '. ' : ''}${esc(t)}</span>`).join('')
}</div>`;
    const modal = () => bootstrap.Modal.getOrCreateInstance('#dailyAlertModal');
    const $btn = $('<button type="button" id="btnWajibIsi"></button>').appendTo('body');

    function render() {
        const milik = rows.filter(r => !planner || (r.planner || '__KOSONG__') === planner);
        const data = milik.filter(r => !filter || r.jenis === filter);

        $('.da-n-all').text(milik.length);
        ['unit', 'gudang'].forEach(j => $('.da-n-' + j).text(milik.filter(r => r.jenis === j).length));

        $('#daBody').html(data.map(r => {
            const warna = r.umur >= 5 ? 'red' : r.umur >= 3 ? 'orange' : r.umur === 2 ? 'yellow' : 'blue';
            return `<tr data-s="${esc(r.no_shipment)}">
               <td>${esc(r.no_shipment)}</td><td>${esc(r.planning_point)}</td><td class="da-tj">${daftarTujuan(r.tujuan)}</td><td>${esc(r.planner)}</td>
                <td><span class="da-pill da-${warna}"><i class="fa-regular fa-clock me-1"></i>${r.umur} hari</span></td>
                <td><span class="da-pill da-${r.jenis}">${r.jenis === 'unit' ? 'Wajib Input Unit' : 'Belum Keluar Gudang'}</span></td></tr>`;
        }).join('') || '<tr><td colspan="6" class="text-center">Tidak ada shipment.</td></tr>');

        $('#daInfo').text(`Menampilkan ${data.length} shipment`);
         $('#daExport').attr('href', "{{ route('planner.dailyAlert.export') }}?" + $.param({ planner: planner, jenis: filter }));
    }

    function isiPlanner() {
        const list = [...new Set(rows.map(r => r.planner || '__KOSONG__'))].sort();
        if (!list.includes(planner)) planner = '';
        $('#daPlanner option:not(:first)').remove();
        list.forEach(p => $('#daPlanner').append(
            $('<option>', { value: p, text: p === '__KOSONG__' ? 'Tanpa Planner' : p })
        ));
        $('#daPlanner').val(planner);
    }

    function tampilkan() {
        terakhirTampil = Date.now();
        $('#daDate').text(new Date().toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }));
        modal().show();
    }

    window.muatDailyAlert = function (buka) {
        $.getJSON("{{ route('planner.dailyAlert') }}").done(function (res) {
            rows = res;
            $btn.text('⚠️ ' + rows.length + ' wajib diisi').toggle(rows.length > 0);
            isiPlanner();
            render();
            if (buka && rows.length) tampilkan();
        });
    };

    $btn.on('click', function () {
        tampilkan();
        muatDailyAlert(false); // segarkan data di belakang
    });

    $('#daPlanner').on('change', function () {
        planner = this.value;
        render();
    });
    $('.da-tab').on('click', function () {
        $('.da-tab').removeClass('on');
        $(this).addClass('on');
        filter = $(this).data('f');
        render();
    });
    $('#daBody').on('click', 'tr[data-s]', function () {
        $('#tablePlanner').DataTable().search(String($(this).data('s'))).draw();
        modal().hide();
    });
    muatDailyAlert(!@json(session()->has('import_ok')));

    @if(session('import_ok'))
    Swal.fire({ icon: 'success', title: 'Import selesai', text: @json(session('import_ok')) });
    @endif

    // cek tiap 15 menit, muncul lagi paling cepat 1 jam, tidak saat sedang mengisi
    setInterval(function () {
        const sibuk = $('#unsavedCount').is(':visible') || $('.modal.show').length
            || Swal.isVisible() || $(document.activeElement).is('input, select, textarea');
        muatDailyAlert(!sibuk && Date.now() - terakhirTampil > 3600000);
    }, 15 * 60 * 1000);
});
</script>