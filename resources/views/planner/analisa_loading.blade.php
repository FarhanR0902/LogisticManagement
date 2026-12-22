{{-- resources/views/planner/analisa_loading.blade.php --}}
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Analisa Loading</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
body{background:#eef1f4;font-size:14px;color:#17212b}
.isi{margin-left:260px;padding:28px}
.blok{background:#fff;border:1px solid #d5dce3;border-radius:8px;padding:14px;margin-bottom:14px;overflow-x:auto}
.blok h6{font-weight:700}
.angka{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:14px}
.angka div{background:#fff;border-top:5px solid var(--w,#475569);padding:10px 14px}
.angka b{display:block;font-size:28px}
table{white-space:nowrap}
tr[data-gudang],tr[data-no]{cursor:pointer}
.alur{display:grid;grid-template-columns:repeat(5,minmax(150px,1fr));gap:8px;overflow-x:auto}
.alur>div{border-top:5px solid #d5dce3;padding-top:6px}
.alur>.done{border-color:#16a34a}.alur>.late{border-color:#dc2626}.alur>.now{border-color:#0284c7}
@media(max-width:992px){.isi{margin-left:0;padding:12px}}
</style>
</head>
<body>
@include('template.sidebar')
<div class="isi">
    <h4 class="fw-bold">Analisa Loading</h4>
    <p class="text-muted">Per kunjungan gudang. Telat datang: tiba setelah tanggal planning. Telat muat: lebih dari 24 jam dari tiba sampai keluar (sama dengan Data Planner).</p>

    <div class="row g-2 mb-3">
        <div class="col-md-3"><label class="fw-bold">Periode</label><select id="periode" class="form-select">
            <option value="">Semua</option>
            @foreach($periodes as $p)<option>{{ $p }}</option>@endforeach
        </select></div>
        <div class="col-md-3"><label class="fw-bold">Gudang</label><select id="gudang" class="form-select f"></select></div>
        <div class="col-md-3"><label class="fw-bold">Planner</label><select id="planner" class="form-select f"></select></div>
        <div class="col-md-3"><label class="fw-bold">Ekspedisi</label><select id="ekspedisi" class="form-select f"></select></div>
    </div>

    <div class="angka" id="kartu"></div>
    <div class="blok"><h6>Kinerja per gudang (klik baris untuk memfilter)</h6><table class="table table-sm table-hover" id="tGudang"></table></div>
    <div class="blok"><h6>Kebutuhan muat per tanggal shipment</h6>
        
        <table class="table table-sm" id="tButuh"></table></div>
    <div class="row g-3">
        <div class="col-12"><div class="blok"><h6>Ekspedisi (paling sering telat di atas)</h6><table class="table table-sm" id="tEks"></table></div></div>
        <div class="col-12"><div class="blok"><h6>Reason telat muat</h6><table class="table table-sm" id="tReason"></table></div></div>
    </div>
    <div class="blok" id="alur" hidden></div>
    <div class="blok"><h6>Detail shipment (klik baris untuk melihat alur)</h6>
        <button id="csv" class="btn btn-outline-primary btn-sm mb-2">Download CSV</button>
        <input id="cari" class="form-control mb-2" placeholder="Cari no shipment atau tujuan">
        <table class="table table-sm" id="tDetail"></table></div>
</div>

<script>
const $id = i => document.getElementById(i);
const esc = v => String(v ?? '-').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const tgl = v => v ? v.split('-').reverse().join('-') : '-';
const num = v => v.toLocaleString('id-ID', {maximumFractionDigits: 2});
const grup = (a, f) => a.reduce((m, r) => ((m[f(r)] ??= []).push(r), m), {});
const jml = (a, k) => a.filter(r => r[k]).length;
// persen tepat waktu hanya dari baris yang datanya sudah bisa dinilai
const tepat = (a, nilai, telat) => {
    const x = a.filter(r => r[nilai] !== null);
    return x.length ? Math.round((x.length - jml(x, telat)) / x.length * 100) + '%' : '-';
};
const rata = a => {
    const x = a.filter(r => r.jam !== null);
    return x.length ? num(x.reduce((s, r) => s + r.jam, 0) / x.length) + ' jam' : '-';
};
function tabel(id, kepala, baris) {
    $id(id).innerHTML = '<thead><tr>' + kepala.map(h => `<th>${h}</th>`).join('') + '</tr></thead><tbody>'
        + (baris.join('') || `<tr><td colspan="${kepala.length}">Tidak ada data</td></tr>`) + '</tbody>';
}
const tr = (sel, attr = '') => `<tr ${attr}>` + sel.map(s => `<td>${s}</td>`).join('') + '</tr>';
const badge = (teks, warna) => `<span class="badge bg-${warna}">${teks}</span>`;

const GUDANG = ['KACS', 'SENTUL', 'CCIE', 'P5', 'FIFATEX'];
// on time = tidak telat datang dan tidak telat muat, hanya dari kunjungan yang sudah lengkap
const lengkap = a => a.filter(r => r.planning && r.jam !== null);
const skor = a => {
    const x = lengkap(a);
    return x.length ? Math.round(x.filter(r => !r.telat_datang && !r.telat_muat).length / x.length * 100) : null;
};
const nilai = a => {
    const s = skor(a);
    return s === null ? '-' : badge(s + '% on time', s >= 90 ? 'success' : s >= 70 ? 'warning' : 'danger');
};
const onTime = a => lengkap(a).filter(r => !r.telat_datang && !r.telat_muat).length;
const teksOnTime = a => lengkap(a).length ? `${onTime(a)} (${skor(a)}%)` : '-';
let data = [], belum = [], tampil = [];

function render() {
    const d = data.filter(r => ['gudang', 'planner', 'ekspedisi'].every(k => !$id(k).value || r[k] === $id(k).value));

    tampil = d;
    $id('kartu').innerHTML = [
        ['Total kunjungan', d.length],
        ['Telat datang', jml(d, 'telat_datang'), '#dc2626'],
        ['Telat muat', jml(d, 'telat_muat'), '#ea580c'],
        ['Belum datang', jml(d, 'belum_datang'), '#ca8a04'],
        ['Rata-rata lead time loading', rata(d), '#0369a1'],
        ['Data perlu dicek', jml(d, 'data_kurang'), '#7c3aed'],
    ].map(([n, v, w]) => `<div style="--w:${w || '#475569'}">${n}<b>${v}</b></div>`).join('');

    tabel('tGudang', ['Gudang', 'Kunjungan', 'On time', 'Telat datang', 'Telat muat', 'Belum datang'],
        GUDANG.map(g => {
            const a = d.filter(r => r.gudang === g);
            return tr([g, a.length, teksOnTime(a), jml(a, 'telat_datang'), jml(a, 'telat_muat'), jml(a, 'belum_datang')], `data-gudang="${g}"`);
        }));

    // shipment tanpa input gudang sama sekali ikut tampil, kecuali sedang memfilter 1 gudang
    const kosong = $id('gudang').value ? [] : belum.filter(r => ['planner', 'ekspedisi'].every(k => !$id(k).value || r[k] === $id(k).value));
    tabel('tButuh', ['Tanggal shipment', 'Gudang', 'Truk', 'Belum keluar', 'On time', 'Delay'],
        Object.entries(grup([...d, ...kosong], r => (r.tanggal_shipment || '') + '|' + r.gudang)).sort().map(([k, a]) => {
            const [t, g] = k.split('|');
            return tr([tgl(t), esc(g), a.length, a.filter(r => !r.keluar).length, onTime(a),
                a.filter(r => r.telat_datang || r.telat_muat).length]);
        }));

    tabel('tEks', ['Ekspedisi', 'Kunjungan', 'On time', 'Telat datang', ...GUDANG],
        Object.entries(grup(d, r => r.ekspedisi || '-'))
            .sort((a, b) => (skor(a[1]) ?? 101) - (skor(b[1]) ?? 101))
            .map(([e, a]) => tr([esc(e), a.length, teksOnTime(a), jml(a, 'telat_datang'),
                ...GUDANG.map(g => nilai(a.filter(r => r.gudang === g)))])));

    tabel('tReason', ['Reason', 'Jumlah'],
        Object.entries(grup(d.filter(r => r.telat_muat), r => r.reason || 'Belum diisi'))
            .sort((a, b) => b[1].length - a[1].length).map(([k, a]) => tr([esc(k), a.length])));

    const q = $id('cari').value.toLowerCase();
    tabel('tDetail', ['No shipment', 'Gudang', 'Tujuan', 'Planner', 'Ekspedisi', 'Planning', 'Tiba', 'Jam tiba', 'Keluar', 'Jam keluar', 'Kubik', 'Tonase', 'Lead time', 'Datang', 'Muat', 'Reason'],
        d.filter(r => (r.no_shipment + ' ' + r.tujuan).toLowerCase().includes(q)).map(r => tr([
            esc(r.no_shipment), esc(r.gudang), esc(r.tujuan), esc(r.planner), esc(r.ekspedisi),
            tgl(r.planning), tgl(r.tiba), esc(r.jam_tiba), tgl(r.keluar), esc(r.jam_keluar), num(r.kubik), num(r.tonase), esc(r.lead_time),
            r.belum_datang ? badge('Belum datang', 'warning') : r.telat_datang ? badge('Telat datang', 'danger')
                : r.tiba && r.planning ? badge('Tepat', 'success') : '-',
            r.telat_muat ? badge('Telat muat', 'danger') : r.jam !== null ? badge('On Time', 'success')
                : r.tiba ? badge('Masih muat', 'secondary') : '-',
            esc(r.reason)], `data-no="${esc(r.no_shipment)}"`)));
}

function alur(no) {
    const a = data.filter(r => r.no_shipment === no);
    if (!a.length) return;
    const di = k => a.filter(r => r[k]).map(r => r.gudang).join(', ');
    const proses = a.filter(r => !r.keluar).map(r => r.gudang).join(', ');
    const p = [];
    if (di('telat_datang')) p.push('Telat datang di ' + di('telat_datang'));
    if (di('telat_muat')) p.push('Telat muat di ' + di('telat_muat'));
    if (proses) p.push('Belum keluar dari ' + proses);
    $id('alur').hidden = false;
    $id('alur').innerHTML = `<h6>${esc(no)} · ${esc(a[0].tujuan)}</h6><p>${esc(p.join('. ') || 'Selesai muat tepat waktu')}.</p><div class="alur">`
        + GUDANG.map(g => {
            const r = a.find(x => x.gudang === g);
            if (!r) return `<div><b>${g}</b><br>Tidak dipakai</div>`;
            const cls = r.telat_datang || r.telat_muat ? 'late' : r.keluar ? 'done' : 'now';
            return `<div class="${cls}"><b>${g}</b><br>Planning ${tgl(r.planning)}<br>Tiba ${tgl(r.tiba)} ${esc(r.jam_tiba || '')}`
                + `<br>Keluar ${tgl(r.keluar)} ${esc(r.jam_keluar || '')}<br>Lama ${esc(r.lead_time)}</div>`;
        }).join('') + '</div>';
    $id('alur').scrollIntoView({block: 'nearest'});
}

$id('tDetail').onclick = e => {
    const row = e.target.closest('[data-no]');
    if (row) alur(row.dataset.no);
};
$id('csv').onclick = () => {
    const k = ['no_shipment', 'gudang', 'tujuan', 'planner', 'ekspedisi', 'planning', 'tiba', 'jam_tiba', 'keluar', 'jam_keluar',
        'lead_time', 'kubik', 'tonase', 'telat_datang', 'telat_muat', 'reason'];
    const sel = v => '"' + String(v === true ? 'Ya' : v === false ? 'Tidak' : v ?? '').replace(/"/g, '""').replace(/^([=+@-])/, "'$1") + '"';
    const isi = [k.join(';'), ...tampil.map(r => k.map(x => sel(r[x])).join(';'))].join('\r\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob(['\ufeff' + isi], {type: 'text/csv'}));
    a.download = 'analisa_loading.csv';
    a.click();
};

async function muat() {
    $id('alur').hidden = true;
    $id('kartu').innerHTML = '<div>Memuat data…</div>';
    try {
        const res = await fetch('{{ url()->current() }}?periode=' + encodeURIComponent($id('periode').value),
            {headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}});
        if (!res.ok) throw new Error(res.status);
        ({detail: data, belum} = await res.json());
    } catch (e) {
        $id('kartu').innerHTML = `<div>Gagal memuat data (${esc(e.message)}). Muat ulang halaman.</div>`;
        return;
    }
    ['gudang', 'planner', 'ekspedisi'].forEach(k => {
        $id(k).innerHTML = '<option value="">Semua</option>' + [...new Set(data.map(r => r[k]).filter(Boolean))].sort()
            .map(v => `<option>${esc(v)}</option>`).join('');
    });
    render();
}

$id('periode').onchange = muat;
document.querySelectorAll('.f').forEach(e => e.onchange = render);
$id('cari').oninput = render;
$id('tGudang').onclick = e => {
    const row = e.target.closest('[data-gudang]');
    if (!row) return;
    $id('gudang').value = $id('gudang').value === row.dataset.gudang ? '' : row.dataset.gudang;
    render();
};
muat();
</script>
</body>
</html>