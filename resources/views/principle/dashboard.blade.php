<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>DASHBOARD LOGISTIK PRINCIPLE</title>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

    <style>
        :root {
            --hijau: #03c03c; --hijau-tua: #02902d; --biru: #2563eb; --amber: #f59e0b;
            --ink: #1e293b; --abu: #64748b; --garis: #e2e8f0; --bg: #f1f5f9;
        }
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Arial, sans-serif; background: var(--bg); margin: 0; color: var(--ink); }
        .container { margin-left: 260px; padding: 30px; }
        h2 { font-size: 30px; font-weight: 700; margin: 0 0 20px; }
        h3 { font-size: 15px; font-weight: 600; margin: 0 0 14px; }
        .box { background: #fff; padding: 20px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,.08); margin-bottom: 20px; }
        .row { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; }
        .row label { font-size: 12px; font-weight: 600; color: var(--abu); display: flex; flex-direction: column; gap: 4px; }
        input, select { padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 14px; outline: none; font-family: inherit; background: #fff; }
        input:focus, select:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,.15); }
        button, .btn { padding: 10px 18px; border: 0; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; color: #fff; background: var(--biru); text-decoration: none; }
        .btn-red { background: #ef4444; }
        .btn-abu { background: var(--abu); }
        .spacer { flex: 1; }

        /* KPI */
      
        .kpi .k { background: #fff; border-radius: 16px; padding: 18px 20px; box-shadow: 0 4px 20px rgba(0,0,0,.08); border-left: 5px solid var(--garis); }
        .kpi .k.utama { border-left-color: var(--hijau); }
        .kpi .k.kontrak { border-left-color: var(--biru); }
        .kpi .k.oncall { border-left-color: var(--amber); }
        .kpi .angka { font-size: 28px; font-weight: 700; line-height: 1.1; }
        .kpi .angka small { font-size: 14px; font-weight: 600; color: var(--abu); }
        .kpi .nama { font-size: 13px; color: var(--abu); margin-top: 6px; }
        .kpi { display: grid; grid-template-columns: repeat(6, 1fr); gap: 16px; margin-bottom: 20px; }
.kpi .k.biaya { border-left-color: #ef4444; }
.kpi .angka.rpval { font-size: 22px; }
.kpi .sub { font-size: 12px; color: var(--abu); margin-top: 4px; }

        /* grid grafik */
        .g2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .g3 { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
        .g2 .box, .g3 .box { margin-bottom: 0; }
        .stack > * { margin-bottom: 20px; }
        .chart { position: relative; height: 280px; }
        .chart.tinggi { height: 340px; }
        .chart.pendek { height: 230px; }
        .kosong { color: var(--abu); text-align: center; padding: 40px 0; font-size: 14px; }

        /* tabel ekspedisi */
        table.rank { width: 100%; border-collapse: collapse; font-size: 14px; }
        table.rank th { background: var(--hijau); color: #fff; text-align: left; padding: 10px 12px; white-space: nowrap; font-size: 13px; }
        table.rank th.n, table.rank td.n { text-align: right; }
        table.rank td { padding: 9px 12px; border-bottom: 1px solid var(--garis); white-space: nowrap; }
        table.rank tr:hover td { background: #f8fafc; }
        .bar { height: 8px; border-radius: 99px; background: var(--garis); min-width: 120px; }
        .bar i { display: block; height: 100%; border-radius: 99px; background: var(--hijau); }
        .tabel-scroll { overflow: auto; max-height: 420px; }

        #loading { display: none; color: var(--abu); font-size: 13px; align-self: center; }
        .catatan { font-size: 12px; color: var(--abu); margin-top: 10px; }

       @media (max-width: 1400px) { .kpi { grid-template-columns: repeat(3, 1fr); } }
        @media (max-width: 900px) { .g2, .g3 { grid-template-columns: 1fr; } }
        @media (max-width: 768px) { .container { margin-left: 0; padding: 15px; } .kpi { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>
@include('template.sidebar')

<div class="container">
    <h2>📊 DASHBOARD LOGISTIK PRINCIPLE</h2>

    {{-- ===== FILTER ===== --}}
    <div class="box">
        <div class="row">
            <label>Dari <input type="date" id="fDari"></label>
            <label>Sampai <input type="date" id="fSampai"></label>
            <label>Area
                <select id="fArea">
                    <option value="">Semua Area</option>
                    @foreach($areas as $a) <option value="{{ $a }}">{{ $a }}</option> @endforeach
                </select>
            </label>
            <label>Ekspedisi
                <select id="fEkspedisi">
                    <option value="">Semua Ekspedisi</option>
                    @foreach($ekspedisis as $e) <option value="{{ $e }}">{{ $e }}</option> @endforeach
                </select>
            </label>
            <label>Kontrak / On Call
                <select id="fKontrak">
                    <option value="">Semua</option>
                    <option value="Kontrak">Kontrak</option>
                    <option value="Oncall">On Call</option>
                </select>
            </label>
            <button type="button" id="btnReset" class="btn-red">Reset</button>
            <span id="loading">Memuat data...</span>
            <span class="spacer"></span>
            <a href="{{ route('principle.index') }}" class="btn btn-abu">Lihat tabel data</a>
        </div>
    </div>

     {{-- ===== KPI ===== --}}
    <div class="kpi">
        <div class="k utama"><div class="angka" id="kTotal">-</div><div class="nama">Total pengiriman</div></div>
        <div class="k"><div class="angka" id="kCustomer">-</div><div class="nama">Customer dilayani</div></div>
        <div class="k"><div class="angka" id="kEkspedisi">-</div><div class="nama">Ekspedisi aktif</div></div>
        <div class="k kontrak"><div class="angka" id="kKontrak">-</div><div class="nama" id="kKontrakNama">Pengiriman kontrak</div></div>
        <div class="k oncall"><div class="angka" id="kOncall">-</div><div class="nama" id="kOncallNama">Pengiriman on call</div></div>
        <div class="k biaya">
            <div class="angka rpval" id="kBiaya">-</div>
            <div class="nama">Total biaya kirim</div>
            <div class="sub" id="kBiayaSub"></div>
        </div>
    </div>

    {{-- ===== TREN + KONTRAK ===== --}}
    <div class="g3" style="margin-bottom:20px">
        <div class="box">
            <h3>Pengiriman per hari</h3>
            <div class="chart tinggi"><canvas id="cTren"></canvas></div>
        </div>
        <div class="box">
            <h3>Kontrak vs On Call</h3>
            <div class="chart tinggi"><canvas id="cKontrak"></canvas></div>
        </div>
    </div>

    {{-- ===== EKSPEDISI ===== --}}
    <div class="box">
        <h3>Performa ekspedisi</h3>
        <div class="tabel-scroll">
            <table class="rank">
                              <thead>
                <tr>
                    <th>Ekspedisi</th><th class="n">Total</th><th class="n">Kontrak</th>
                    <th class="n">On Call</th><th class="n">Biaya On Call</th>
                    <th class="n">Total Biaya</th><th>Porsi</th>
                </tr>
                </thead>
                <tbody id="tbEkspedisi"></tbody>
            </table>
        </div>
        <div class="catatan">Biaya hanya dijumlahkan untuk pengiriman on call. Pada data kontrak, nilai "Biaya Sewa" berupa tarif satuan (puluhan ribu), sehingga tidak ikut dijumlahkan dengan biaya on call.</div>
    </div>

    {{-- ===== AREA + CUSTOMER ===== --}}
    <div class="g2" style="margin-bottom:20px">
        <div class="box"><h3>Pengiriman per area</h3><div class="chart"><canvas id="cArea"></canvas></div></div>
        <div class="box"><h3>10 customer teratas</h3><div class="chart"><canvas id="cCustomer"></canvas></div></div>
    </div>

    {{-- ===== ARMADA ===== --}}
    <div class="g2" style="margin-bottom:20px">
        <div class="box"><h3>Jenis armada</h3><div class="chart pendek"><canvas id="cArmada"></canvas></div></div>
        <div class="box"><h3>Karakteristik kendaraan</h3><div class="chart pendek"><canvas id="cKarakter"></canvas></div></div>
    </div>
    <div class="g2" style="margin-bottom:20px">
        <div class="box"><h3>Kapasitas kendaraan</h3><div class="chart pendek"><canvas id="cKapasitas"></canvas></div></div>
        <div class="box"><h3>Lokasi loading</h3><div class="chart pendek"><canvas id="cLoading"></canvas></div></div>
    </div>

 

<script>
(function () {
    var URL_DATA = "{{ route('principle.dashboard.data') }}";
    var PALET = ['#03c03c', '#2563eb', '#f59e0b', '#8b5cf6', '#ef4444', '#0ea5e9', '#14b8a6', '#ec4899', '#84cc16', '#64748b'];
    var charts = {};

    Chart.defaults.font.family = "'Segoe UI', Arial, sans-serif";
    Chart.defaults.color = '#64748b';

    function el(id) { return document.getElementById(id); }
    function num(n) { return Number(n || 0).toLocaleString('id-ID'); }
    function rp(n) {
        n = Number(n || 0);
        if (n >= 1e9) return 'Rp ' + (n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' M';
        if (n >= 1e6) return 'Rp ' + (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 2 }) + ' jt';
        return 'Rp ' + n.toLocaleString('id-ID', { maximumFractionDigits: 0 });
    }
    function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }
    function tglPendek(s) { var p = String(s).split('-'); return p.length === 3 ? p[2] + '/' + p[1] : s; }

    function gambar(id, config) {
        if (charts[id]) charts[id].destroy();
        charts[id] = new Chart(el(id), config);
    }

    function barH(id, rows, warna) {
        gambar(id, {
            type: 'bar',
            data: {
                labels: rows.map(function (r) { return r.nama; }),
                datasets: [{ data: rows.map(function (r) { return r.total; }), backgroundColor: warna, borderRadius: 6, maxBarThickness: 26 }]
            },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f7' } }, y: { grid: { display: false } } }
            }
        });
    }

    function donat(id, rows) {
        gambar(id, {
            type: 'doughnut',
            data: {
                labels: rows.map(function (r) { return r.nama; }),
                datasets: [{ data: rows.map(function (r) { return r.total; }), backgroundColor: PALET, borderWidth: 2, borderColor: '#fff' }]
            },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '62%',
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 14 } } }
            }
        });
    }

    function params() {
        var p = new URLSearchParams();
        var peta = { date_from: 'fDari', date_to: 'fSampai', area: 'fArea', ekspedisi_fix: 'fEkspedisi', kontrak_oncall: 'fKontrak' };
        Object.keys(peta).forEach(function (k) { var v = el(peta[k]).value; if (v) p.append(k, v); });
        return p.toString();
    }

    function render(d) {
        var r = d.ringkas || {};
        el('kTotal').textContent = num(r.total);
        el('kCustomer').textContent = num(r.customer);
        el('kEkspedisi').textContent = num(r.ekspedisi);
        el('kKontrak').innerHTML = num(r.kontrak) + ' <small>DN</small>';
        el('kKontrakNama').textContent = 'Kontrak, rata-rata tarif ' + rp(r.tarif_kontrak);
        el('kOncall').innerHTML = num(r.oncall) + ' <small>DN</small>';
        el('kOncallNama').textContent = 'On call, total ' + rp(r.biaya_oncall);
                el('kBiaya').textContent = rp(r.biaya_total);
        el('kBiayaSub').textContent = 'On call ' + rp(r.biaya_oncall) + ' · Kontrak ' + rp(r.biaya_kontrak);

        // tren harian
        gambar('cTren', {
            type: 'line',
            data: {
                labels: d.tren.map(function (x) { return tglPendek(x.tgl); }),
                datasets: [{
                    data: d.tren.map(function (x) { return x.total; }),
                    borderColor: '#03c03c', backgroundColor: 'rgba(3,192,60,.12)', fill: true,
                    tension: .3, pointRadius: 3, pointBackgroundColor: '#03c03c'
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return c.parsed.y + ' pengiriman'; } } } },
                scales: { y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#eef2f7' } }, x: { grid: { display: false } } }
            }
        });

        donat('cKontrak', d.kontrak_pie);
        barH('cArea', d.area, '#03c03c');
        barH('cCustomer', d.customer, '#2563eb');
        donat('cArmada', d.armada);
        donat('cKarakter', d.karakter);
        barH('cKapasitas', d.kapasitas, '#f59e0b');
        barH('cLoading', d.loading, '#8b5cf6');
        barH('cUser', d.user, '#64748b');

        // tabel ekspedisi
        var maks = d.ekspedisi.reduce(function (m, x) { return Math.max(m, x.total); }, 0) || 1;
        var tot = r.total || 1;
        el('tbEkspedisi').innerHTML = d.ekspedisi.length ? d.ekspedisi.map(function (x) {
            return '<tr><td><b>' + esc(x.nama) + '</b></td>'
                + '<td class="n">' + num(x.total) + '</td>'
                + '<td class="n">' + num(x.kontrak) + '</td>'
                + '<td class="n">' + num(x.oncall) + '</td>'
                               + '<td class="n">' + (Number(x.oncall) ? rp(x.biaya_oncall) : '-') + '</td>'
                + '<td class="n">' + rp(x.biaya_total) + '</td>'
                + '<td><div class="bar" title="' + (x.total / tot * 100).toFixed(1) + '%"><i style="width:' + (x.total / maks * 100) + '%"></i></div></td></tr>';
        }).join('') : '<tr><td colspan="6" class="kosong">Tidak ada data untuk filter ini. Ubah rentang tanggal atau reset filter.</td></tr>';
    }

       var timer, urutan = 0;
    function muat() {
        clearTimeout(timer);
        timer = setTimeout(function () {
            var ini = ++urutan;
            el('loading').style.display = 'inline';
            fetch(URL_DATA + '?' + params(), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (res) { if (!res.ok) throw new Error(res.status); return res.json(); })
                .then(function (d) { if (ini === urutan) render(d); })
                .catch(function (e) { if (ini === urutan) { console.error(e); alert('Gagal memuat data dashboard.'); } })
                .finally(function () { if (ini === urutan) el('loading').style.display = 'none'; });
        }, 150);
    }

    ['fDari', 'fSampai', 'fArea', 'fEkspedisi', 'fKontrak'].forEach(function (id) { el(id).addEventListener('change', muat); });
    el('btnReset').addEventListener('click', function () {
        ['fDari', 'fSampai', 'fArea', 'fEkspedisi', 'fKontrak'].forEach(function (id) { el(id).value = ''; });
        muat();
    });

    muat();
})();
</script>
</body>
</html>