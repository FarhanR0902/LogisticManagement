@include('template.sidebar')
@php
$isSales = auth()->check() && auth()->user()->role === 'sales';
$isSpvPlanner = preg_replace('/[^a-z]/', '', strtolower((string) optional(auth()->user())->role)) === 'spvplanner';
    $sumber = strtoupper(request('sumber', ''));

    $judulDashboard = match ($sumber) {
        'JAKARTA'  => 'Dashboard Pengiriman Jakarta',
        'PASURUAN' => 'Dashboard Pengiriman Pasuruan',
        default    => 'Dashboard Pengiriman',
    };

    $eyebrowDashboard = match ($sumber) {
        'JAKARTA'  => 'Logistik · Jakarta',
        'PASURUAN' => 'Logistik · Pasuruan',
        default    => 'Logistik · Jakarta + Pasuruan',
    };

    // link kartu KPI: bawa semua filter yang aktif
    $qs             = request()->query();
    $listRouteName  = $listRoute ?? 'manager.gabungan.list';
    $transitRoute   = $inTransitRoute ?? 'manager.gabungan.intransit';
    $dataRouteName  = $dataRoute ?? 'manager.gabungan.data';
    $linkKpi        = fn(string $kpi) => $kpi === 'total'
        ? route($dataRouteName, $qs)
        : route($listRouteName, array_merge($qs, ['kpi' => $kpi]));

    // filter multi-pick
    $areaSel  = array_filter((array) request('area', []), 'strlen');
    $distSel  = array_filter((array) request('dist_channel', []), 'strlen');
    $pulauSel = array_filter((array) request('pulau', []), 'strlen');
    $monthSel = array_filter((array) request('month', []), 'strlen');

    $namaBulan = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun',
                  '07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $judulDashboard }}</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Leaflet (peta sebaran) -->
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>

<!-- Tom Select (dropdown yang bisa di-search) -->
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

<style>

/* ================= RESET ================= */
*{ margin:0; padding:0; box-sizing:border-box; }

:root{
    --bg:#f2f4f9;
    --surface:#ffffff;
    --border:#e6e9f0;

    --text-primary:#0f172a;
    --text-secondary:#64748b;
    --text-muted:#94a3b8;

    --primary:#4f46e5;
    --primary-light:#eef2ff;
    --teal:#0d9488;
    --teal-light:#effaf8;
    --green:#16a34a;
    --green-light:#eefbf1;
    --amber:#f59e0b;
    --amber-light:#fef7e9;
    --red:#e11d48;
    --red-light:#fdeef2;
    --purple:#8b5cf6;
    --purple-light:#f4f0fe;
    --slate:#334155;
    --slate-light:#f1f3f7;

    --radius-lg:16px;
    --radius-md:12px;
    --radius-sm:8px;

    --shadow:0 1px 2px rgba(15,23,42,.04), 0 8px 20px rgba(15,23,42,.05);
    --sidebar-w:260px;   /* sama dengan lebar .sidebar di template */
}

body{
    background:var(--bg);
    font-family:'Inter',sans-serif;
    color:var(--text-primary);
    -webkit-font-smoothing:antialiased;
}

h1,h2,h3,h4{ font-family:'Plus Jakarta Sans',sans-serif; }

/* ================= CONTAINER (tidak ketutupan sidebar) ================= */
.container{
    margin-left:var(--sidebar-w);
    width:auto;
    max-width:none;
    min-width:0;
    padding:28px 32px 48px;
}

/* ================= HEADER ================= */
.page-header{
    display:flex;
    align-items:flex-end;
    justify-content:space-between;
    flex-wrap:wrap;
    gap:16px;
    margin-bottom:22px;
}
.page-title .eyebrow{
    font-size:12px;
    font-weight:700;
    letter-spacing:.08em;
    text-transform:uppercase;
    color:var(--primary);
    margin-bottom:6px;
}
.page-title h1{ font-size:26px; font-weight:700; color:var(--text-primary); }
.page-title p{ margin-top:4px; font-size:13.5px; color:var(--text-secondary); }
.route-rule{
    height:3px;
    width:64px;
    border-radius:2px;
    background:linear-gradient(90deg,var(--primary),var(--teal));
    margin-top:10px;
}

/* ================= FILTER BAR ================= */
.filter-box{
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:var(--radius-lg);
    padding:16px 18px;
    margin-bottom:22px;
    box-shadow:var(--shadow);
}
.filter-form{
    display:flex;
    align-items:flex-end;
    gap:14px;
    flex-wrap:wrap;
}
.field{ display:flex; flex-direction:column; gap:6px; }
.field label{
    font-size:11.5px;
    font-weight:600;
    color:var(--text-secondary);
    text-transform:uppercase;
    letter-spacing:.04em;
}
.filter-form input[type="date"],
.filter-form input[type="month"],
.filter-form select:not(.tomselected){
    height:38px;
    padding:0 12px;
    border:1px solid var(--border);
    border-radius:var(--radius-sm);
    outline:none;
    font-family:'Inter',sans-serif;
    font-size:13.5px;
    color:var(--text-primary);
    background:#fbfcfe;
    min-width:150px;
    transition:border-color .15s;
}
.filter-form input[type="date"]:focus,
.filter-form input[type="month"]:focus,
.filter-form select:not(.tomselected):focus{
    border-color:var(--primary);
    background:#fff;
}
.filter-actions{ display:flex; gap:8px; margin-left:auto; }

.btn{
    height:38px;
    padding:0 18px;
    border-radius:var(--radius-sm);
    border:none;
    font-size:13.5px;
    font-weight:600;
    font-family:'Inter',sans-serif;
    cursor:pointer;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    text-decoration:none;
    transition:filter .15s, transform .15s;
}
.btn:active{ transform:translateY(1px); }
.btn-primary{ background:var(--primary); color:#fff; }
.btn-primary:hover{ filter:brightness(1.08); }
.btn-ghost{ background:var(--slate-light); color:var(--slate); }
.btn-ghost:hover{ filter:brightness(.97); }
.btn-sm{ height:32px; padding:0 12px; font-size:12.5px; }
.btn:focus-visible, .chip:focus-visible, th.sortable:focus-visible{ outline:2px solid var(--primary); outline-offset:2px; }

/* ================= FILTER PULAU ================= */
.pulau-section{
    margin-top:16px;
    padding-top:16px;
    border-top:1px dashed var(--border);
}
.pulau-section-label{
    font-size:11.5px;
    font-weight:700;
    color:var(--text-secondary);
    text-transform:uppercase;
    letter-spacing:.04em;
    margin-bottom:10px;
}
.pulau-grid{
    display:grid;
    grid-template-columns:repeat(7, minmax(0,1fr));
    gap:14px;
}
.pulau-box{
    position:relative;
    border:1.5px solid var(--border);
    background:#fbfcfe;
    border-radius:var(--radius-md);
    padding:12px 10px;
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    gap:4px;
    cursor:pointer;
    text-align:center;
    transition:all .15s ease;
    user-select:none;
}
.pulau-box:hover{
    border-color:var(--primary);
    background:var(--primary-light);
    transform:translateY(-2px);
}
.pulau-box .pulau-icon{ font-size:18px; line-height:1; }
.pulau-box .pulau-name{
    font-size:11.5px;
    font-weight:700;
    color:var(--text-secondary);
    text-transform:uppercase;
    letter-spacing:.03em;
}
.pulau-box .pulau-count{ font-size:10.5px; color:var(--text-muted); }
.pulau-box.active,
.pulau-box.active:hover{
    border-color:var(--primary);
    background:linear-gradient(135deg,var(--primary),#3730a3);
    box-shadow:0 8px 18px rgba(79,70,229,.28);
}
.pulau-box.active .pulau-name,
.pulau-box.active .pulau-count{ color:#fff; }
.pulau-box.active::after{
    content:"✓";
    position:absolute;
    top:6px;
    right:8px;
    width:18px;
    height:18px;
    border-radius:50%;
    background:#fff;
    color:var(--primary);
    font-size:12px;
    font-weight:800;
    line-height:18px;
    text-align:center;
}
.pulau-selected{
    display:flex;
    align-items:center;
    flex-wrap:wrap;
    gap:6px;
    margin-bottom:10px;
    font-size:12.5px;
    color:var(--text-secondary);
}
.pulau-chip{
    display:inline-flex;
    align-items:center;
    padding:3px 10px;
    border-radius:999px;
    background:var(--primary-light);
    color:var(--primary);
    font-weight:700;
    font-size:12px;
}

/* ================= CHIP FILTER AKTIF ================= */
.chip-bar{
    display:none;
    flex-wrap:wrap;
    align-items:center;
    gap:8px;
    margin:-8px 0 18px;
}
.chip-title{ font-size:12.5px; font-weight:600; color:var(--text-secondary); margin-right:2px; }
.chip{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:5px 8px 5px 12px;
    border-radius:999px;
    border:1px solid #c7d2fe;
    background:var(--primary-light);
    color:var(--primary);
    font:600 12.5px 'Inter',sans-serif;
    cursor:pointer;
    transition:background .15s;
}
.chip b{ width:18px; height:18px; border-radius:50%; background:#fff; font-size:10px; line-height:18px; text-align:center; }
.chip:hover{ background:#e0e7ff; }
.chip-clear{ background:var(--slate-light); border-color:var(--border); color:var(--slate); padding:5px 12px; }

/* progress bar atas saat memuat */
#barMuat{
    position:fixed; top:0; left:0; height:3px; width:0; z-index:9999; opacity:0;
    background:linear-gradient(90deg,var(--primary),var(--teal));
    transition:width .6s ease, opacity .3s ease;
}
#barMuat.aktif{ width:70%; opacity:1; }
#zonaAtas, #zonaBawah{ transition:opacity .2s ease; }
.memuat{ opacity:.45; pointer-events:none; }

/* ================= KPI CARDS ================= */
.section-label{
    font-size:12.5px;
    font-weight:700;
    text-transform:uppercase;
    letter-spacing:.06em;
    color:var(--text-muted);
    margin:26px 0 12px;
}
.kpi-row{
    display:grid;
    grid-template-columns:repeat(9,minmax(0,1fr));
    gap:14px;
}
.card{
    background:var(--surface);
    border:1px solid var(--border);
    border-left:4px solid var(--primary);
    border-radius:var(--radius-md);
    padding:16px 18px;
    box-shadow:var(--shadow);
    display:block;
    text-decoration:none;
    color:inherit;
    transition:transform .2s ease, box-shadow .2s ease;
}
.card:hover{ transform:translateY(-4px); box-shadow:0 15px 25px rgba(0,0,0,.12); }
.card h4{
    font-size:12px;
    font-weight:600;
    color:var(--text-secondary);
    text-transform:uppercase;
    letter-spacing:.03em;
    margin-bottom:8px;
}
.card h1{
    font-size:26px;
    font-weight:700;
    font-family:'Plus Jakarta Sans',sans-serif;
    color:var(--text-primary);
    font-variant-numeric:tabular-nums;
}
.card:hover h1{ color:var(--primary); }
.kpi-pct{ display:none; }

.card.blue{ border-left-color:var(--primary); background:linear-gradient(90deg, rgba(79,70,229,.16) 0%, rgba(79,70,229,.03) 55%, #fff 100%); }
.card.green{ border-left-color:var(--green); background:linear-gradient(90deg, rgba(22,163,74,.16) 0%, rgba(22,163,74,.03) 55%, #fff 100%); }
.card.red{ border-left-color:var(--red); background:linear-gradient(90deg, rgba(225,29,72,.16) 0%, rgba(225,29,72,.03) 55%, #fff 100%); }
.card.teal{ border-left-color:var(--teal); background:linear-gradient(90deg, rgba(13,148,136,.16) 0%, rgba(13,148,136,.03) 55%, #fff 100%); }
.card.orange{ border-left-color:var(--amber); background:linear-gradient(90deg, rgba(245,158,11,.18) 0%, rgba(245,158,11,.03) 55%, #fff 100%); }
.card.purple{ border-left-color:var(--purple); background:linear-gradient(90deg, rgba(139,92,246,.16) 0%, rgba(139,92,246,.03) 55%, #fff 100%); }
.card.dark{ border-left-color:var(--slate); background:linear-gradient(90deg, rgba(51,65,85,.14) 0%, rgba(51,65,85,.03) 55%, #fff 100%); }

/* ================= HERO TOTALS ================= */
.total-row{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:14px;
}
.hero-card{
    border-radius:var(--radius-lg);
    padding:20px 22px;
    color:#fff;
    box-shadow:var(--shadow);
    display:flex;
    flex-direction:column;
    gap:8px;
    min-height:110px;
    justify-content:center;
}
.hero-card h3{
    font-size:12.5px;
    font-weight:600;
    text-transform:uppercase;
    letter-spacing:.04em;
    opacity:.85;
}
.hero-card .hero-value{
    font-size:24px;
    font-weight:700;
    font-family:'Plus Jakarta Sans',sans-serif;
}
.hero-card.hero-green{ background:linear-gradient(135deg,#16a34a,#0d9488); }
.hero-card.hero-blue{ background:linear-gradient(135deg,#4f46e5,#3730a3); }
.hero-card.hero-red{ background:linear-gradient(135deg,#e11d48,#9f1239); }

/* ================= CHART ================= */
.chart-grid{
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:16px;
}
.chart-box{
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:var(--radius-lg);
    padding:18px 20px;
    box-shadow:var(--shadow);
    height:340px;
    display:flex;
    flex-direction:column;
    min-width:0;
}
.chart-box.wide{ grid-column:1 / -1; }
.chart-box h3{
    font-size:14.5px;
    font-weight:600;
    margin-bottom:12px;
    color:var(--text-primary);
    display:flex;
    align-items:center;
    gap:8px;
}
.chart-box h3 .hint{ margin-left:auto; font-size:11.5px; font-weight:500; color:var(--text-muted); font-family:'Inter',sans-serif; }
.chart-wrapper{ flex:1; position:relative; min-height:0; }

/* ================= TABLE ================= */
.table-box{
    background:var(--surface);
    border:1px solid var(--border);
    border-radius:var(--radius-lg);
    padding:20px 22px;
    box-shadow:var(--shadow);
    min-width:0;
}
.table-box h3{
    font-size:15px;
    font-weight:600;
    margin-bottom:14px;
    display:flex;
    align-items:center;
    gap:8px;
}
.table-scroll{ overflow-x:auto; }

table{ width:100%; border-collapse:collapse; font-size:13.5px; }
thead th{
    background:var(--slate-light);
    color:var(--text-secondary);
    padding:10px 12px;
    font-size:11.5px;
    font-weight:700;
    text-transform:uppercase;
    letter-spacing:.03em;
    text-align:left;
    white-space:nowrap;
}
thead th:first-child{ border-top-left-radius:var(--radius-sm); }
thead th:last-child{ border-top-right-radius:var(--radius-sm); }
tbody td{
    padding:10px 12px;
    border-bottom:1px solid var(--border);
    color:var(--text-primary);
}
tbody tr:hover{ background:#fafbff; }
tbody tr:last-child td{ border-bottom:none; }

th.sortable{ cursor:pointer; user-select:none; }
th.sortable:hover{ color:var(--primary); }
th.sortable[data-dir]::after{ content:' ▲'; font-size:9px; }
th.sortable[data-dir="desc"]::after{ content:' ▼'; }
tr[data-fk]{ cursor:pointer; }
tr[data-fk]:hover{ background:var(--primary-light); }

.tbl-tools{ display:flex; align-items:center; gap:10px; margin:-4px 0 12px; }
.tbl-tools input[type="search"]{
    height:32px; width:240px; max-width:100%; padding:0 12px;
    border:1px solid var(--border); border-radius:var(--radius-sm);
    font:13px 'Inter',sans-serif; background:#fbfcfe; outline:none;
}
.tbl-tools input[type="search"]:focus{ border-color:var(--primary); background:#fff; }

.num{ text-align:right; font-variant-numeric:tabular-nums; }
.center{ text-align:center; }

.badge{
    display:inline-block;
    padding:3px 10px;
    border-radius:999px;
    font-size:12px;
    font-weight:600;
}
.lu-grid{ display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:16px; }
.lu-scroll{ max-height:320px; overflow:auto; }
.lu-waktu{ font-size:11.5px; color:var(--text-muted); margin-top:3px; }
@media(max-width:1100px){ .lu-grid{ grid-template-columns:minmax(0,1fr); } }
.badge-green{ background:var(--green-light); color:var(--green); }
.badge-red{ background:var(--red-light); color:var(--red); }

.empty-row{ text-align:center; color:var(--text-muted); padding:22px 0; }
.tbl-alert th.col-belum,
.tbl-alert td.col-belum{
    padding-left:36px;
}
/* ================= TABEL ALERT (Planner & PIC) ================= */
.tbl-alert thead th{ white-space:normal; line-height:1.3; vertical-align:bottom; }
.tbl-alert thead th small{ font-weight:500; text-transform:none; letter-spacing:0; color:var(--text-muted); }
.tbl-alert tbody td{ vertical-align:middle; }
.tbl-alert td:first-child{ font-weight:600; white-space:nowrap; }

.alert-cell{
    display:flex;
    flex-wrap:wrap;
    gap:4px;
    min-width:170px;
}
.alert-cell .badge{
    white-space:nowrap;
    font-size:11.5px;
    padding:3px 9px;
    text-decoration:none;
}
a.badge.badge-red:hover{ filter:brightness(.93); }

/* ================= LAYOUT STACK ================= */
.stack{
    display:flex;
    flex-direction:column;
    gap:22px;
    margin-top:22px;
}
.zona-bawah{ margin-top:0; }
.two-col{
    display:grid;
    grid-template-columns:repeat(2,minmax(0,1fr));
    gap:16px;
}
.one-col{
    display:grid;
    grid-template-columns:minmax(0,1fr);
    gap:16px;
}
.two-col > *, .one-col > *{ min-width:0; }
#shipmentMap{
    width:100%;
    aspect-ratio:2.4 / 1;                  /* proporsi mendekati bentuk Indonesia */
    min-height:520px;
    max-height:calc(100vh - 140px);        /* tidak melebihi tinggi layar */
    border-radius:var(--radius-lg);
    overflow:hidden;
}
.map-toolbar{ display:flex; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:12px; }
.map-toolbar label{ font-size:12.5px; font-weight:600; color:var(--text-secondary); display:flex; align-items:center; gap:8px; }
.map-toolbar select{
    height:32px; padding:0 10px; border:1px solid var(--border); border-radius:var(--radius-sm);
    font:13px 'Inter',sans-serif; background:#fbfcfe; outline:none;
}
.map-toolbar .spacer{ flex:1; }
#routeProgress{ display:none; align-items:center; gap:10px; font-size:12.5px; color:var(--text-secondary); }
#routeProgress .rp-bar{ width:120px; height:6px; border-radius:999px; background:var(--slate-light); overflow:hidden; }
#routeProgress .rp-bar i{ display:block; height:100%; width:0; background:var(--primary); transition:width .3s ease; }
.map-legend{
    display:flex;
    gap:18px;
    flex-wrap:wrap;
    margin-top:14px;
    font-size:12.5px;
    color:var(--text-secondary);
}
.map-legend span{ display:inline-flex; align-items:center; gap:6px; }
.map-legend i{ width:12px; height:12px; border-radius:50%; display:inline-block; }
.map-hint{ margin-top:8px; font-size:12px; color:var(--text-muted); }
#kotakPeta:fullscreen{ background:#fff; padding:18px; overflow:auto; }
#kotakPeta:fullscreen #shipmentMap{ height:calc(100vh - 190px); aspect-ratio:auto; min-height:0; max-height:none; }

/* ================= TOM SELECT ================= */
.filter-form .field .ts-wrapper{ width:260px; min-width:260px; max-width:420px; }
.filter-form .ts-control{
    min-height:38px;
    padding:4px 8px;
    border:1px solid var(--border);
    border-radius:var(--radius-sm);
    background:#fbfcfe;
    font-size:13.5px;
    box-shadow:none;
}
.filter-form .ts-wrapper.focus .ts-control{ border-color:var(--primary); background:#fff; box-shadow:none; }
.filter-form .ts-wrapper.multi .ts-control{ flex-wrap:wrap; }
.filter-form .ts-wrapper.multi .ts-control > div{ margin:2px 4px 2px 0; }
.filter-form .ts-wrapper.multi .ts-control > input{
    height:auto;
    min-width:60px;
    flex:1 1 60px;
    padding:0;
    border:none;
    background:transparent;
}
.ts-dropdown{ font-size:13.5px; border-radius:var(--radius-sm); }

/* ================= RESPONSIVE ================= */
@media(max-width:1400px){
    .kpi-row{ grid-template-columns:repeat(4,minmax(0,1fr)); }
    .pulau-grid{ grid-template-columns:repeat(4,minmax(0,1fr)); }
    .chart-grid, .two-col{ grid-template-columns:minmax(0,1fr); }
    .total-row{ grid-template-columns:minmax(0,1fr); }
}
@media(max-width:768px){
    .container{ margin-left:0; width:100%; padding:18px; }
    .kpi-row, .pulau-grid{ grid-template-columns:repeat(2,minmax(0,1fr)); }
    .filter-actions{ margin-left:0; width:100%; }
    .filter-form select:not(.tomselected),
    .filter-form input[type="date"],
    .filter-form input[type="month"]{ min-width:130px; flex:1; }
    .filter-form .field .ts-wrapper{ min-width:130px; width:100%; flex:1; }
       #shipmentMap{ height:340px; aspect-ratio:auto; min-height:0; }
}
@media (prefers-reduced-motion: reduce){
    *, *::before, *::after{ transition:none !important; }
}
.trend { background: var(--panel); border-radius: 14px; padding: 16px 18px; margin-bottom: 16px; box-shadow: 0 1px 3px rgba(15,31,46,.08); }
.trend-head { display: flex; justify-content: space-between; align-items: baseline; flex-wrap: wrap; gap: 8px; margin-bottom: 12px; }
.trend-head h3 { margin: 0; font-size: 16px; font-weight: 800; }
.trend-leg { display: flex; gap: 14px; font-size: 12.5px; color: var(--muted); }
.trend-leg i { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 5px; }
.trend-bars { display: flex; gap: 10px; align-items: flex-end; overflow-x: auto; padding-bottom: 4px; }
.tbar { flex: 1 0 64px; max-width: 110px; background: none; border: 1.5px solid transparent; border-radius: 10px; padding: 6px 4px; cursor: pointer; font: inherit; color: inherit; text-align: center; }
.tbar:hover { background: #f1f5f9; }
.tbar.sel { border-color: var(--brand); background: #f0fdfa; }
.tbar .col { height: 120px; display: flex; flex-direction: column-reverse; border-radius: 6px; overflow: hidden; background: #f1f5f9; }
.tbar .col span { display: block; }
.tbar .n { font-weight: 800; font-size: 13px; margin-bottom: 4px; }
.tbar .m { font-weight: 600; font-size: 12.5px; margin-top: 6px; }
.tbar .p { font-size: 12px; color: var(--muted); }
</style>
</head>

<body>

<div id="barMuat"></div>

<div class="container">

<!-- HEADER -->
<div class="page-header">
    <div class="page-title">
        <div class="eyebrow">{{ $eyebrowDashboard }}</div>
        <h1>{{ $judulDashboard }}</h1>
        <p>Ringkasan performa gudang, armada, dan ketepatan waktu pengiriman.</p>
        <div class="route-rule"></div>
    </div>
</div>

<!-- FILTER -->
<div class="filter-box">
    <form method="GET" action="{{ url()->current() }}" class="filter-form" id="filterForm">
        <div class="field">
            <label for="f-basis">Basis tanggal</label>
            <select id="f-basis" name="tgl_basis">
                <option value="periode_shipment" {{ request('tgl_basis', 'periode_shipment') == 'periode_shipment' ? 'selected' : '' }}>Periode Shipment</option>
                <option value="rencana_kirim" {{ request('tgl_basis') == 'rencana_kirim' ? 'selected' : '' }}>Rencana Kirim</option>
                <option value="tanggal_naik_logistik" {{ request('tgl_basis') == 'tanggal_naik_logistik' ? 'selected' : '' }}>Tanggal Naik Logistik</option>
            </select>
        </div>

        <div class="field">
            <label for="f-from">Periode dari</label>
            <input id="f-from" type="date" name="date_from" value="{{ request('date_from') }}">
        </div>

        <div class="field">
            <label for="f-to">Sampai</label>
            <input id="f-to" type="date" name="date_to" value="{{ request('date_to') }}">
        </div>

        <div class="field">
            <label for="f-month">Bulan</label>
            <select id="f-month" name="month[]" multiple>
                @for($y = date('Y') + 1; $y >= 2020; $y--)
                    @for($m = 12; $m >= 1; $m--)
                        @php $val = sprintf('%d-%02d', $y, $m); @endphp
                        <option value="{{ $val }}" {{ in_array($val, $monthSel) ? 'selected' : '' }}>
                            {{ $namaBulan[sprintf('%02d', $m)] }} {{ $y }}
                        </option>
                    @endfor
                @endfor
            </select>
        </div>

        <div class="field">
            <label for="f-year">Tahun</label>
            <select id="f-year" name="year">
                <option value="">Semua tahun</option>
                @for($y = date('Y'); $y >= 2020; $y--)
                    <option value="{{ $y }}" {{ request('year') == $y ? 'selected' : '' }}>{{ $y }}</option>
                @endfor
            </select>
        </div>

        <div class="field">
            <label for="f-area">Area</label>
            <select id="f-area" name="area[]" multiple>
                @foreach($list_area as $a)
                    <option value="{{ $a->area }}" {{ in_array($a->area, $areaSel) ? 'selected' : '' }}>{{ $a->area }}</option>
                @endforeach
            </select>
        </div>

        @if(isset($list_dist_channel))
        <div class="field">
            <label for="f-dist">Dist. channel</label>
            <select id="f-dist" name="dist_channel[]" multiple>
                @foreach($list_dist_channel as $d)
                    <option value="{{ $d->dist_channel }}" {{ in_array($d->dist_channel, $distSel) ? 'selected' : '' }}>{{ $d->dist_channel }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="f-sumber">Sumber</label>
            <select id="f-sumber" name="sumber">
                <option value="">Jakarta + Pasuruan</option>
                <option value="JAKARTA"  {{ request('sumber')=='JAKARTA'  ? 'selected' : '' }}>Jakarta</option>
                <option value="PASURUAN" {{ request('sumber')=='PASURUAN' ? 'selected' : '' }}>Pasuruan</option>
            </select>
        </div>
        @endif

        <!-- Filter pulau dikirim lewat hidden input ini -->
        <div id="pulauInputs">
            @foreach($pulauSel as $p)
                <input type="hidden" name="pulau[]" value="{{ $p }}">
            @endforeach
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">Terapkan filter</button>
            <a href="{{ url()->current() }}" class="btn btn-ghost" id="btnReset">Reset</a>
        </div>
    </form>

    <!-- FILTER PULAU -->
    <div class="pulau-section">
        <div class="pulau-section-label">📍 Filter cepat berdasarkan pulau</div>
        <div class="pulau-selected" id="pulauSelected"></div>

        @php
            $pulauList = [
                'JAWA'       => ['🏝️', 'Jawa'],
                'SUMATERA'   => ['🌋', 'Sumatera'],
                'KALIMANTAN' => ['🌳', 'Kalimantan'],
                'SULAWESI'   => ['🐚', 'Sulawesi'],
                // 'BALI_NUSRA' => ['🏖️', 'Bali & Nusra'],
                'MALUKU'     => ['🌊', 'Maluku'],
                'PAPUA'      => ['🦅', 'Papua'],
            ];
        @endphp

        <div class="pulau-grid" id="pulauGrid">
            <div class="pulau-box {{ empty($pulauSel) ? 'active' : '' }}" data-pulau="">
                <div class="pulau-icon">🗺️</div>
                <div class="pulau-name">Semua Pulau</div>
                <div class="pulau-count" data-count-for="">-</div>
            </div>

            @foreach($pulauList as $kode => [$ikon, $nama])
                <div class="pulau-box {{ in_array($kode, $pulauSel) ? 'active' : '' }}" data-pulau="{{ $kode }}">
                    <div class="pulau-icon">{{ $ikon }}</div>
                    <div class="pulau-name">{{ $nama }}</div>
                    <div class="pulau-count" data-count-for="{{ $kode }}">-</div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- CHIP FILTER AKTIF -->
<div class="chip-bar" id="chipFilter" aria-live="polite"></div>

<!-- ============ ZONA ATAS (diganti tiap filter berubah) ============ -->
<div id="zonaAtas">
<div style="margin:0 0 10px;">
    <span class="badge badge-green" style="font-size:13px;">
        Shipment terakhir: {{ !empty($shipmentTerakhir) ? date('d/m/Y', strtotime($shipmentTerakhir)) : '-' }}
    </span>
</div>
@php
    $persen = fn($n) => ($total_data ?? 0) > 0 ? number_format(($n / $total_data) * 100, 1) : '0.0';

    $dashData = [
        'area'      => $summary_area ?? [],
        'route'     => $summary_route ?? [],
        'tujuanTop' => isset($summary_tujuan) ? $summary_tujuan->take(5)->values() : [],
        'trend'     => $isSpvPlanner ? ($trend_bulan ?? []) : [],
        'ekspedisi' => ['labels' => $label ?? [], 'values' => $value ?? []],
        'bongkar'   => ['ontime' => $bongkar_ontime, 'delay' => $bongkar_delay],
        'links'     => [
            'bongkar_ontime' => $linkKpi('bongkar_ontime'),
            'bongkar_delay'  => $linkKpi('bongkar_delay'),
        ],
    ];
@endphp
<script type="application/json" id="dashData">{!! json_encode($dashData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>

<!-- KPI -->
<div class="section-label">Ringkasan status</div>
<div class="kpi-row">
    <a href="{{ $linkKpi('total') }}" class="card blue">
        <h4>Total Shipment</h4>
        <h1 data-k="total" data-count="{{ $total_data }}">{{ $total_data }}</h1>
    </a>

    <a href="{{ route($transitRoute, $qs) }}" class="card teal">
        <h4>🚚 In Transit</h4>
        <h1 data-k="transit" data-count="{{ $total_in_transit ?? 0 }}">{{ $total_in_transit ?? 0 }}</h1>
        <div class="kpi-pct">{{ $persen($total_in_transit ?? 0) }}% dari total</div>
    </a>

    <a href="{{ $linkKpi('gudang_ontime') }}" class="card green">
        <h4>Sudah Tiba Di Gudang</h4>
        <h1 data-k="gudang" data-count="{{ $gudang_ontime }}">{{ $gudang_ontime }}</h1>
        <div class="kpi-pct">{{ $persen($gudang_ontime) }}% dari total</div>
    </a>

    <a href="{{ $linkKpi('sla_delay') }}" class="card red">
        <h4>Belum Tiba Di Gudang</h4>
        <h1 data-k="belumgudang" data-count="{{ $total_sla_delay }}">{{ $total_sla_delay }}</h1>
        <div class="kpi-pct">{{ $persen($total_sla_delay) }}% dari total</div>
    </a>

    <a href="{{ $linkKpi('belum_armada') }}" class="card red">
        <h4>Belum Dapat Armada</h4>
        <h1 data-k="armada" data-count="{{ $gudang_delay }}">{{ $gudang_delay }}</h1>
        <div class="kpi-pct">{{ $persen($gudang_delay) }}% dari total</div>
    </a>

    <a href="{{ $linkKpi('tujuan_ontime') }}" class="card teal">
        <h4>Tiba Tujuan OnTime</h4>
        <h1 data-k="tujuanok" data-count="{{ $customer_ontime }}">{{ $customer_ontime }}</h1>
        <div class="kpi-pct">{{ $persen($customer_ontime) }}% dari total</div>
    </a>

    <a href="{{ $linkKpi('tujuan_delay') }}" class="card orange">
        <h4>Tiba Tujuan Delay</h4>
        <h1 data-k="tujuandelay" data-count="{{ $customer_delay }}">{{ $customer_delay }}</h1>
        <div class="kpi-pct">{{ $persen($customer_delay) }}% dari total</div>
    </a>

    <a href="{{ $linkKpi('bongkar_ontime') }}" class="card purple">
        <h4>Bongkar OnTime</h4>
        <h1 data-k="bongkarok" data-count="{{ $bongkar_ontime }}">{{ $bongkar_ontime }}</h1>
        <div class="kpi-pct">{{ $persen($bongkar_ontime) }}% dari total</div>
    </a>

    <a href="{{ $linkKpi('bongkar_delay') }}" class="card dark">
        <h4>Bongkar Delay</h4>
        <h1 data-k="bongkardelay" data-count="{{ $bongkar_delay }}">{{ $bongkar_delay }}</h1>
        <div class="kpi-pct">{{ $persen($bongkar_delay) }}% dari total</div>
    </a>
</div>

<!-- HERO TOTALS -->
<div class="section-label">Nilai &amp; biaya</div>
<div class="total-row">
    <div class="hero-card hero-green">
        <h3>Total nilai muatan</h3>
        <div class="hero-value">Rp {{ number_format($totalNilaiMuatan,0,',','.') }}</div>
    </div>

    <div class="hero-card hero-blue">
        <h3>Total biaya kirim</h3>
        <div class="hero-value">Rp {{ number_format($totalBiayaKirim,0,',','.') }}</div>
    </div>

    <div class="hero-card hero-red">
        <h3>Cost ratio</h3>
        @php
            $ratio = ($totalNilaiMuatan ?? 0) > 0
                ? ($totalBiayaKirim / $totalNilaiMuatan) * 100
                : 0;
        @endphp
        <div class="hero-value">{{ number_format($ratio, 2) }}%</div>
    </div>
</div>
</div>
<!-- ============ /ZONA ATAS ============ -->

<div class="stack">

    <!-- PETA SEBARAN (permanen, tidak ikut diganti) -->
    <div class="table-box" id="kotakPeta">
        <div class="map-toolbar">
            <label for="metrikPeta">Ukuran &amp; warna bulatan
                <select id="metrikPeta">
                    <option value="nilai">Nilai muatan</option>
                    <option value="shipment">Jumlah shipment</option>
                    <option value="cr">Cost ratio</option>
                </select>
            </label>
            <div id="routeProgress" role="status">
                <span class="rp-text"></span>
                <span class="rp-bar"><i></i></span>
            </div>
            <span class="spacer"></span>
            <button type="button" class="btn btn-ghost btn-sm" id="btnFit">Reset zoom</button>
            <button type="button" class="btn btn-ghost btn-sm" id="btnFull">Layar penuh</button>
        </div>

        <div id="shipmentMap"></div>

        <div class="map-legend">
            <span><i style="background:#16a34a;"></i> <em id="lg1" style="font-style:normal">Nilai muatan rendah</em></span>
            <span><i style="background:#f59e0b;"></i> <em id="lg2" style="font-style:normal">Nilai muatan sedang</em></span>
            <span><i style="background:#e11d48;"></i> <em id="lg3" style="font-style:normal">Nilai muatan tinggi</em></span>
        </div>
        <div class="map-hint">Arahkan kursor untuk menyorot route. Klik bulatan atau garis untuk memfilter area itu, klik lagi untuk membatalkan.</div>

        <div id="mapDebugBox" style="margin-top:14px;"></div>
    </div>

    <!-- ============ ZONA BAWAH (diganti tiap filter berubah) ============ -->
    <div id="zonaBawah" class="stack zona-bawah">
        @unless($isSales)
@endunless

    <!-- CHART -->
    <div class="chart-grid">
        <div class="chart-box">
            <h3>📍 SLA bongkar <span class="hint">klik untuk lihat daftar</span></h3>
            <div class="chart-wrapper"><canvas id="chartBongkar"></canvas></div>
        </div>

        <div class="chart-box">
            <h3>🌍 Summary area <span class="hint">klik batang untuk filter</span></h3>
            <div class="chart-wrapper"><canvas id="chartArea"></canvas></div>
        </div>

        <div class="chart-box">
            <h3>📦 Kategori ekspedisi <span class="hint">klik batang untuk filter</span></h3>
            <div class="chart-wrapper"><canvas id="chartEkspedisi"></canvas></div>
        </div>

                  <div class="chart-box">
            <h3>📍 Top tujuan <span class="hint">klik batang untuk filter</span></h3>
            <div class="chart-wrapper"><canvas id="chartTujuan"></canvas></div>
        </div>

        @if($isSpvPlanner)
        <div class="chart-box wide">
            <h3>📈 Tren per bulan <span class="hint">klik titik untuk filter bulan</span></h3>
            <div class="chart-wrapper"><canvas id="chartTren"></canvas></div>
        </div>
        @endif
    </div>

    <!-- TABLE AREA -->

    <!-- TABLE AREA -->
    <div class="table-box tabel-interaktif">
        <h3>📍 Summary area detail</h3>
        <div class="table-scroll">
        <table>
            <thead>
            <tr>
                <th>No</th>
                <th>Area</th>
                <th class="num">Shipment</th>
                <th class="num">Biaya</th>
                <th class="num">Muatan</th>
            </tr>
            </thead>
            <tbody>
            @forelse($summary_area as $key => $a)
            <tr data-fk="area" data-fv="{{ $a->area }}" title="Klik untuk filter area ini" @if($key >= 10) style="display:none" @endif>
                <td>{{ $key+1 }}</td>
                <td>{{ $a->area }}</td>
                <td class="num">{{ number_format($a->total_shipment) }}</td>
                <td class="num">Rp {{ number_format($a->total_biaya,0,',','.') }}</td>
                <td class="num">Rp {{ number_format($a->total_muatan,0,',','.') }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="empty-row">Belum ada data</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>

    <!-- TABLE TUJUAN -->
    <div class="table-box tabel-interaktif">
        <h3>📍 Summary tujuan detail</h3>
        <div class="table-scroll">
        <table>
            <thead>
            <tr>
                <th>No</th>
                <th>Tujuan</th>
                <th class="num">Shipment</th>
                <th class="num">Biaya</th>
                <th class="num">Muatan</th>
            </tr>
            </thead>
            <tbody>
            @forelse($summary_tujuan as $key => $t)
            <tr data-fk="tujuan" data-fv="{{ $t->tujuan }}" title="Klik untuk filter tujuan ini" @if($key >= 10) style="display:none" @endif>
                <td>{{ $key+1 }}</td>
                <td>{{ $t->tujuan }}</td>
                <td class="num">{{ number_format($t->total_shipment) }}</td>
                <td class="num">Rp {{ number_format($t->total_biaya,0,',','.') }}</td>
                <td class="num">Rp {{ number_format($t->total_muatan,0,',','.') }}</td>
            </tr>
            @empty
            <tr><td colspan="5" class="empty-row">Belum ada data tujuan</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
 @unless($isSales)
    <!-- SUMMARY PLANNER + PIC MONITORING (satu tabel per baris) -->
    <div class="one-col">

        <div class="table-box">
            <h3>👤 Summary Planner</h3>
            <div class="table-scroll">
            <table class="tbl-alert">
    <thead>
    <tr>
        <th>Planner</th>
        <th>Last Update</th>
        <th class="num">Jumlah</th>
        <th class="col-belum">Belum Isi Rencana Kirim<br><small>per periode</small></th>
        <th class="num">On Time</th>
        <th class="num">Delay</th>
        <th>Alert per Periode<br><small>keluar gudang terakhir belum diinput</small></th>
    </tr>
</thead>
                <tbody>
                @forelse($summary_planner as $p)
                    <tr>
                        <td>{{ $p->planner }}</td>
                        <td>
    @php $u = $lastUpdate['planner'][$p->planner] ?? null; @endphp
    <span class="badge {{ !$u || $u['lama'] ? 'badge-red' : 'badge-green' }}">{{ $u['lalu'] ?? 'Belum ada catatan' }}</span>
    <div class="lu-waktu">{{ $u['waktu'] ?? '-' }}</div>
</td>
                        <td class="num">{{ number_format($p->total) }}</td>
<td class="col-belum">
    <div style="margin-bottom:6px">
        <span class="badge {{ $p->total_belum_rencana > 0 ? 'badge-red' : 'badge-green' }}">
            Total: {{ number_format($p->total_belum_rencana) }}
        </span>
    </div>
    @include('gabungan._alert_periode', [
        'items' => $alert_planner_belum[$p->planner] ?? collect(),
        'tipe'  => 'planner_belum_rencana',
        'nama'  => $p->planner,
    ])
</td>
                        <td class="num"><span class="badge badge-green">{{ number_format($p->total_ontime) }}</span></td>
                        <td class="num"><span class="badge badge-red">{{ number_format($p->total_delay) }}</span></td>
                        <td>@include('gabungan._alert_periode', [
                            'items' => $alert_planner[$p->planner] ?? collect(),
                            'tipe'  => 'planner',
                            'nama'  => $p->planner,
                        ])</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty-row">Belum ada data planner</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
        </div>

        <div class="table-box">
            <h3>🕵️ Summary PIC Monitoring</h3>
            <div class="table-scroll">
            <table class="tbl-alert">
                <thead>
                    <tr>
                        <th>PIC Monitoring</th>
                        <th>Last Update</th>
                        <th class="num">Jumlah</th>
                        <th class="num">On Time</th>
                        <th class="num">Delay</th>
                        <th class="num">Belum Input Tgl Tiba</th>
                        <th class="num">Belum Tiba &amp; Lewat Estimasi</th>
                        <th>Belum Input Sama Sekali</th>
                        <th>Sudah Keluar Gudang, Belum Input Tiba</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($summary_pic_monitoring as $m)
                    <tr>
                        <td>{{ $m->pic_monitoring }}</td>
                        <td>
    @php $u = $lastUpdate['pic'][$m->pic_monitoring] ?? null; @endphp
    <span class="badge {{ !$u || $u['lama'] ? 'badge-red' : 'badge-green' }}">{{ $u['lalu'] ?? 'Belum ada catatan' }}</span>
    <div class="lu-waktu">{{ $u['waktu'] ?? '-' }}</div>
</td>
                        <td class="num">{{ number_format($m->total) }}</td>
                        <td class="num"><span class="badge badge-green">{{ number_format($m->total_ontime) }}</span></td>
                        <td class="num"><span class="badge badge-red">{{ number_format($m->total_delay) }}</span></td>
                        <td class="num">
                            <span class="badge {{ $m->total_belum_tiba > 0 ? 'badge-red' : 'badge-green' }}">
                                {{ number_format($m->total_belum_tiba) }}
                            </span>
                        </td>
                        <td class="num">
                            <span class="badge {{ $m->total_lewat_estimasi > 0 ? 'badge-red' : 'badge-green' }}">
                                {{ number_format($m->total_lewat_estimasi) }}
                            </span>
                        </td>
                        <td>@include('gabungan._alert_periode', [
                            'items' => $alert_pic_belum[$m->pic_monitoring] ?? collect(),
                            'tipe'  => 'monitoring_belum',
                            'nama'  => $m->pic_monitoring,
                        ])</td>
                        <td>@include('gabungan._alert_periode', [
                            'items' => $alert_pic_sudah[$m->pic_monitoring] ?? collect(),
                            'tipe'  => 'monitoring_sudah',
                            'nama'  => $m->pic_monitoring,
                        ])</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty-row">Belum ada data PIC monitoring</td></tr>
                @endforelse
                </tbody>
            </table>
            </div>
        </div>

    </div>

    <!-- MONITORING + PLANNER (ringkasan persentase) -->
    <div class="two-col">

        <div class="table-box">
            <h3>📊 Summary monitoring</h3>
            <table>
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th class="num">Total</th>
                        <th class="num">Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>On time tiba</td>
                        <td class="num">{{ number_format($customer_ontime) }}</td>
                        <td class="num"><span class="badge badge-green">{{ number_format($summary_monitoring['tiba_ontime'],2) }}%</span></td>
                    </tr>
                    <tr>
                        <td>Delay tiba</td>
                        <td class="num">{{ number_format($customer_delay) }}</td>
                        <td class="num"><span class="badge badge-red">{{ number_format($summary_monitoring['tiba_delay'],2) }}%</span></td>
                    </tr>
                    <tr>
                        <td>Bongkar on time</td>
                        <td class="num">{{ number_format($bongkar_ontime) }}</td>
                        <td class="num"><span class="badge badge-green">{{ number_format($summary_monitoring['bongkar_ontime'],2) }}%</span></td>
                    </tr>
                    <tr>
                        <td>Bongkar delay</td>
                        <td class="num">{{ number_format($bongkar_delay) }}</td>
                        <td class="num"><span class="badge badge-red">{{ number_format($summary_monitoring['bongkar_delay'],2) }}%</span></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="table-box">
            <h3>📋 Summary planner</h3>
            <table>
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th class="num">Total</th>
                        <th class="num">Persentase</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>On time</td>
                        <td class="num">{{ number_format($planner_ontime) }}</td>
                        <td class="num"><span class="badge badge-green">{{ number_format($ontime_rate,2) }}%</span></td>
                    </tr>
                    <tr>
                        <td>Delay</td>
                        <td class="num">{{ number_format($planner_delay) }}</td>
                        <td class="num"><span class="badge badge-red">{{ number_format($delay_rate,2) }}%</span></td>
                    </tr>
                    <tr>
                        <td>Armada ready</td>
                        <td class="num">{{ number_format($planner_armada) }}</td>
                        <td class="num"><span class="badge badge-green">{{ number_format($armada_rate,2) }}%</span></td>
                    </tr>
                    <tr>
                        <td>Pending armada</td>
                        <td class="num">{{ number_format($planner_belum_armada) }}</td>
                        <td class="num"><span class="badge badge-red">{{ number_format(100 - $armada_rate,2) }}%</span></td>
                    </tr>
                </tbody>
            </table>
               </div>

    </div>
    @endunless

    </div>
    <!-- ============ /ZONA BAWAH ============ -->
</div>

</div>

<!-- ================= JS ================= -->
<script>
(function () {
'use strict';

const $  = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

const FORM   = $('#filterForm');
const MULTI  = ['area', 'dist_channel', 'month', 'pulau', 'tujuan', 'kategori', 'bongkar'];
const SINGLE = ['tgl_basis', 'date_from', 'date_to', 'year', 'sumber'];
const LABEL  = { area:'Area', dist_channel:'Channel', month:'Bulan', pulau:'Pulau', tujuan:'Tujuan', kategori:'Ekspedisi',
                 bongkar:'SLA Bongkar', sumber:'Sumber', year:'Tahun', date_from:'Dari', date_to:'Sampai' };
const NAMA_BULAN = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

let DATA = JSON.parse($('#dashData').textContent);

/* ================= DATA KOORDINAT ================= */
// Key HARUS sama persis dengan nilai kolom area.
const koordinatArea = {
    'BENGKULU':[-3.7928,102.2608], 'ACEH':[5.5483,95.3238], 'BANTEN':[-6.1149,106.1503],
    'GORONTALO':[0.5435,123.0568], 'JAMBI':[-1.6101,103.6131], 'JABODEBEK':[-6.2088,106.8456],
    'JAWA_BARAT':[-6.9175,107.6191], 'JAWA_TENGAH':[-6.9667,110.4167], 'JAWA_TIMUR':[-7.2575,112.7521],
    'KALIMANTAN_BARAT':[-0.0263,109.3425], 'KALIMANTAN_SELATAN':[-3.3194,114.5908],
    'KALIMANTAN_TENGAH':[-2.2090,113.9213], 'KALIMANTAN_TIMUR':[-0.5022,117.1536],
    'KALIMANTAN_UTARA':[2.8383,117.3676], 'KEP._BANGKA_BELITUNG':[-2.1316,106.1169],
    'KEP._RIAU':[0.9186,104.4562], 'LAMPUNG':[-5.4293,105.2610], 'NUSA_TENGGARA_BARAT':[-8.5833,116.1167],
    'NUSA_TENGGARA_TIMUR':[-10.1772,123.6070], 'PAPUA_BARAT':[-0.8615,134.0620],
    'PAPUA_BARAT_DAYA':[-0.8762,131.2558], 'PAPUA_SELATAN':[-8.4667,140.4000],
    'PAPUA_TENGAH':[-3.6079,135.9591], 'PROV._BALI':[-8.6705,115.2126], 'PROV._MALUKU':[-3.6954,128.1814],
    'PROV._MALUKU_UTARA':[0.7833,127.3667], 'PROV._PAPUA':[-2.5337,140.7181], 'RIAU':[0.5333,101.4500],
    'SULAWESI_BARAT':[-2.6784,118.8879], 'SULAWESI_SELATAN':[-5.1477,119.4327],
    'SULAWESI_TENGAH':[-0.8917,119.8707], 'SULAWESI_TENGGARA':[-3.9450,122.4989],
    'SULAWESI_UTARA':[1.4748,124.8421], 'SUMATERA_BARAT':[-0.9471,100.4172],
    'SUMATERA_SELATAN':[-2.9761,104.7754], 'SUMATERA_UTARA':[3.5952,98.6722], 'YOGYAKARTA':[-7.7956,110.3695],
};

// WAJIB sinkron dengan PULAU_MAP di controller.
const pulauAreaMap = {
    'JAWA': ['JABODEBEK','BANTEN','JAWA_BARAT','JAWA_TENGAH','JAWA_TIMUR','YOGYAKARTA'],
    'SUMATERA': ['ACEH','SUMATERA_UTARA','SUMATERA_BARAT','RIAU','KEP._RIAU','JAMBI','SUMATERA_SELATAN','BENGKULU','LAMPUNG','KEP._BANGKA_BELITUNG'],
    'KALIMANTAN': ['KALIMANTAN_BARAT','KALIMANTAN_TENGAH','KALIMANTAN_SELATAN','KALIMANTAN_TIMUR','KALIMANTAN_UTARA'],
    'SULAWESI': ['SULAWESI_UTARA','SULAWESI_TENGAH','SULAWESI_SELATAN','SULAWESI_TENGGARA','SULAWESI_BARAT','GORONTALO'],
    'BALI_NUSRA': ['PROV._BALI','NUSA_TENGGARA_BARAT','NUSA_TENGGARA_TIMUR'],
    'MALUKU': ['PROV._MALUKU','PROV._MALUKU_UTARA'],
    'PAPUA': ['PROV._PAPUA','PAPUA_BARAT','PAPUA_BARAT_DAYA','PAPUA_SELATAN','PAPUA_TENGAH'],
};

const koordinatAsal = {
    'SENTUL'  : [-6.5446, 106.8546],
    'PASURUAN': [-7.6453, 112.9075],
};

const koordinatKota = {
    'JEMBER':[-8.1845,113.6681], 'SORONG':[-0.8762,131.2558], 'JOMBANG':[-7.5463,112.2331],
    'TERNATE':[0.7833,127.3667], 'SURABAYA':[-7.2575,112.7521], 'PONOROGO':[-7.8651,111.4620],
    'NGAWI':[-7.4036,111.4463], 'MADIUN':[-7.6298,111.5239], 'KENDARI':[-3.9450,122.4989],
    'BLITAR':[-8.0983,112.1681], 'PAMEKASAN':[-7.1568,113.4742], 'SITUBONDO':[-7.7062,114.0092],
    'LUMAJANG':[-8.1335,113.2225], 'BOJONEGORO':[-7.1502,111.8817], 'BANYUWANGI':[-8.2192,114.3691],
    'LUWU':[-3.4333,120.2000],
    'JABODETABEK':[-6.2088,106.8456], 'PALEMBANG':[-2.9761,104.7754], 'LAMPUNG':[-5.4293,105.2610],
    'MEDAN':[3.5952,98.6722], 'PEKANBARU':[0.5071,101.4478], 'JAMBI':[-1.6101,103.6131],
    'ACEH':[5.5483,95.3238], 'PONTIANAK':[-0.0263,109.3425], 'BANDUNG':[-6.9175,107.6191],
    'KARAWANG':[-6.3015,107.3076], 'PADANG':[-0.9471,100.4172], 'BUKIT TINGGI':[-0.3055,100.3692],
    'BUKITTINGGI':[-0.3055,100.3692], 'BENGKULU':[-3.7928,102.2608], 'PANDEGLANG':[-6.3086,106.1038],
    'SUKABUMI':[-6.9277,106.9300], 'BATAM':[1.0456,104.0305], 'BANGKA':[-2.1291,106.1139],
    'SUBANG':[-6.5716,107.7606], 'PURWAKARTA':[-6.5569,107.4431], 'SERANG':[-6.1200,106.1503],
    'CIANJUR':[-6.8200,107.1425], 'MAKASAR':[-5.1477,119.4327], 'MAKASSAR':[-5.1477,119.4327],
    'SEMARANG':[-6.9667,110.4167], 'CIREBON':[-6.7063,108.5570], 'MUARA BUNGO':[-1.4851,102.1148],
    'YOGYA':[-7.7956,110.3695], 'YOGYAKARTA':[-7.7956,110.3695], 'SOLO':[-7.5755,110.8243],
    'TASIKMALAYA':[-7.3274,108.2207], 'KUNINGAN':[-6.9759,108.4838], 'BANJARNEGARA':[-7.3965,109.6916],
    'LUBUK LINGGAU':[-3.2996,102.8617], 'MANADO':[1.4748,124.8421], 'BLORA':[-6.9699,111.4174],
    'GARUT':[-7.2279,107.9087], 'INDRAMAYU':[-6.3264,108.3200], 'KERINCI':[-2.0635,101.3911],
    'PEKALONGAN':[-6.8886,109.6753], 'TANJUNG PINANG':[0.9186,104.4562], 'PURWOKERTO':[-7.4242,109.2396],
    'BATURAJA':[-4.1275,104.1667], 'BELITUNG':[-2.7411,107.6298], 'KETAPANG':[-1.8681,109.9786],
    'PALU':[-0.8917,119.8707], 'DUMAI':[1.6667,101.4500], 'PANGANDARAN':[-7.6833,108.6500],
    'CIKAMPEK':[-6.4167,107.4500], 'PASURUAN':[-7.6453,112.9075], 'ROKAN HULU':[0.8530,100.3170],
    'SUMEDANG':[-6.8595,107.9239], 'KUDUS':[-6.8048,110.8405], 'PASAMAN':[0.1470,99.8230],
    'BANJAR':[-7.3700,108.5400], 'MUKO MUKO':[-2.5833,101.1167], 'KOTABUMI':[-4.8372,104.9086],
    'NIAS':[1.2886,97.6143], 'MAJALENGKA':[-6.8364,108.2274], 'SINGKAWANG':[0.9060,108.9870],
    'TEGAL':[-6.8694,109.1402], 'LAHAT':[-3.7933,103.5417], 'MALINGPING':[-6.7833,106.0333],
    'BALIKPAPAN':[-1.2379,116.8529], 'KENDAL':[-6.9214,110.2031], 'BOYOLALI':[-7.5320,110.5960],
    'MAGELANG':[-7.4797,110.2177], 'PALOPO':[-2.9925,120.1969], 'SANGGAU':[0.1167,110.6000],
    'WONOSOBO':[-7.3632,109.9000], 'BANJARMASIN':[-3.3194,114.5908], 'PURWODADI':[-7.0860,110.9170],
    'TULANG BAWANG':[-4.4700,105.2800], 'PANGKALAN BUN':[-2.6833,111.6167], 'AMBON':[-3.6954,128.1814],
    'SALATIGA':[-7.3305,110.5084], 'METRO':[-5.1131,105.3067], 'BERAU':[2.1544,117.4937],
    'PURWOREJO':[-7.7139,110.0059], 'SAMPIT':[-2.5333,112.9500], 'TANJUNG BALAI':[2.9667,99.8000],
    'CURUP':[-3.4686,102.5200], 'WONOSARI':[-7.9640,110.6020], 'GOWA':[-5.2000,119.4500],
    'JEPARA':[-6.5890,110.6700], 'PARE - PARE':[-4.0135,119.6290], 'PARE-PARE':[-4.0135,119.6290],
    'PALANGKARAYA':[-2.2090,113.9213], 'PALANGKA RAYA':[-2.2090,113.9213],
    'KLATEN':[-7.7050,110.6000], 'WONOGIRI':[-7.8130,110.9240], 'REMBANG':[-6.7090,111.3420],
    'KUTAI':[-0.2000,115.8500], 'SAMARINDA':[-0.5022,117.1536], 'BONE':[-4.5393,120.3294],
    'BATU LICIN':[-3.4167,115.9833], 'TANJUNG':[-2.1600,115.3800], 'MALANG':[-7.9666,112.6326],
    'PRABUMULIH':[-3.4333,104.2333], 'TULUNG AGUNG':[-8.0654,111.9025], 'TULUNGAGUNG':[-8.0654,111.9025],
};

/* ================= HELPER ================= */
function normalisasiNama(str){ return (str || '').toString().trim().toUpperCase(); }

// Format Rupiah ringkas (mis. 125Jt, 2.3M, 1.1T)
function formatRupiahRingkas(value){
    value = Number(value) || 0;
    const abs = Math.abs(value);
    if (abs >= 1e12) return (value/1e12).toFixed(1).replace(/\.0$/,'') + 'T';
    if (abs >= 1e9)  return (value/1e9).toFixed(1).replace(/\.0$/,'') + 'M';
    if (abs >= 1e6)  return (value/1e6).toFixed(1).replace(/\.0$/,'') + 'Jt';
    if (abs >= 1e3)  return (value/1e3).toFixed(1).replace(/\.0$/,'') + 'Rb';
    return value.toString();
}
function hitungCr(biaya, muatan){
    biaya  = Number(biaya)  || 0;
    muatan = Number(muatan) || 0;
    return muatan > 0 ? (biaya / muatan) * 100 : 0;
}
function formatCr(cr){
    return cr.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + '%';
}
function labelPeriode(p){            // "12-2026" -> "Des 2026"
    const m = String(p).split('-');
    return (NAMA_BULAN[(+m[0]) - 1] || m[0]) + ' ' + (m[1] || '');
}

/* ================= STATE FILTER (dibaca dari URL) ================= */
function ambilMulti(p, key){
    const out = [];
    const re  = new RegExp('^' + key + '(\\[\\d*\\])?$');
    p.forEach((v, k) => { if (re.test(k) && v !== '') out.push(v); });
    return out;
}
function bacaState(){
    const p = new URLSearchParams(location.search);
    const s = {};
    MULTI.forEach(k => s[k] = ambilMulti(p, k));
    SINGLE.forEach(k => s[k] = p.get(k) || '');
    return s;
}
function urlDariState(s){
    const p = new URLSearchParams();
    SINGLE.forEach(k => { if (s[k]) p.set(k, s[k]); });
    MULTI.forEach(k => (s[k] || []).forEach(v => p.append(k + '[]', v)));
    const q = p.toString();
    return FORM.getAttribute('action').split('?')[0] + (q ? '?' + q : '');
}
function terapkanState(s){ muat(urlDariState(s), true); }

function pilihCepat(key, val){       // klik = pilih, klik lagi = batal
    const s = bacaState();
    const cur = s[key] || [];
    s[key] = (cur.length === 1 && cur[0] === val) ? [] : [val];
    terapkanState(s);
}
function hapusFilter(key, val){
    if (key === '*') { terapkanState({}); return; }
    const s = bacaState();
    if (MULTI.includes(key)) s[key] = s[key].filter(v => v !== val);
    else s[key] = '';
    terapkanState(s);
}

/* ================= MUAT TANPA RELOAD ================= */
let reqId = 0;
async function muat(url, push){
    const id  = ++reqId;
    const bar = $('#barMuat');
    bar.style.width = ''; bar.classList.add('aktif');
    $('#zonaAtas').classList.add('memuat'); $('#zonaBawah').classList.add('memuat');
    try {
        const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
        if (!res.ok) throw new Error('HTTP ' + res.status);
        const doc   = new DOMParser().parseFromString(await res.text(), 'text/html');
        if (id !== reqId) return;
        const atas  = doc.getElementById('zonaAtas');
        const bawah = doc.getElementById('zonaBawah');
        const data  = doc.getElementById('dashData');
        if (!atas || !bawah || !data) { location.href = url; return; }   // mis. sesi habis -> halaman login

        $('#zonaAtas').innerHTML  = atas.innerHTML;
        $('#zonaBawah').innerHTML = bawah.innerHTML;
        DATA = JSON.parse(data.textContent);
        if (push) history.pushState(null, '', url);
        renderSemua();
    } catch (e) {
        console.error('Gagal memuat dashboard:', e);
        location.href = url;
    } finally {
        if (id === reqId) {
            $('#zonaAtas').classList.remove('memuat'); $('#zonaBawah').classList.remove('memuat');
            bar.style.width = '100%';
            setTimeout(() => { bar.classList.remove('aktif'); bar.style.width = ''; }, 250);
        }
    }
}
window.addEventListener('popstate', () => muat(location.href, false));

/* ================= FORM & FILTER ================= */
let sedangSinkron = false;
const TS = {};
const TS_KEY = { '#f-area':'area', '#f-dist':'dist_channel', '#f-month':'month' };

['#f-area', '#f-dist', '#f-month'].forEach(function (sel) {
    const el = $(sel);
    if (!el) return;
    TS[sel] = new TomSelect(el, {
        create: false,
        maxOptions: 500,
        maxItems: null,
        closeAfterSelect: false,
        hideSelected: true,
        placeholder: 'Semua',
        plugins: { remove_button: {}, clear_button: { title: 'Hapus semua pilihan' } },
        onChange: function () { if (!sedangSinkron) jadwalkanSubmit(); }
    });
});
const nilaiTs = sel => TS[sel] ? [].concat(TS[sel].getValue()).filter(Boolean) : null;

function stateDariForm(){
    const s = bacaState();                       // tujuan & kategori ikut dari URL
    s.tgl_basis = $('#f-basis').value;
    s.date_from = $('#f-from').value;
    s.date_to   = $('#f-to').value;
    s.year      = $('#f-year').value;
    if ($('#f-sumber')) s.sumber = $('#f-sumber').value;
    Object.keys(TS_KEY).forEach(sel => { const v = nilaiTs(sel); if (v) s[TS_KEY[sel]] = v; });
    s.pulau = $$('.pulau-box.active').map(b => b.dataset.pulau).filter(Boolean);
    return s;
}

function sinkronPulau(list){
    $$('.pulau-box').forEach(b => {
        const p = b.dataset.pulau;
        b.classList.toggle('active', p === '' ? list.length === 0 : list.includes(p));
    });
    $('#pulauInputs').innerHTML = list.map(p => '<input type="hidden" name="pulau[]" value="' + esc(p) + '">').join('');
    $('#pulauSelected').innerHTML = list.length === 0
        ? 'Dipilih: <span class="pulau-chip">Semua pulau</span>'
        : 'Dipilih: ' + $$('.pulau-box.active').map(b =>
            '<span class="pulau-chip">' + esc($('.pulau-name', b).textContent) + '</span>').join('');
}

function sinkronForm(){                          // form mengikuti URL
    sedangSinkron = true;
    const s = bacaState();
    $('#f-basis').value = s.tgl_basis || 'periode_shipment';
    $('#f-from').value  = s.date_from;
    $('#f-to').value    = s.date_to;
    $('#f-year').value  = s.year;
    if ($('#f-sumber')) $('#f-sumber').value = s.sumber;
    Object.keys(TS).forEach(sel => TS[sel].setValue(s[TS_KEY[sel]], true));
    sinkronPulau(s.pulau);
    sedangSinkron = false;
}

const JEDA_AUTO_FILTER = 700; // ms
let timerAutoFilter = null;
function jadwalkanSubmit(){
    clearTimeout(timerAutoFilter);
    timerAutoFilter = setTimeout(() => terapkanState(stateDariForm()), JEDA_AUTO_FILTER);
}
FORM.addEventListener('submit', e => { e.preventDefault(); clearTimeout(timerAutoFilter); terapkanState(stateDariForm()); });
$('#btnReset').addEventListener('click', e => { e.preventDefault(); clearTimeout(timerAutoFilter); terapkanState({}); });
$$('#filterForm input[type="date"], #filterForm input[type="month"], #filterForm select:not(.tomselected)')
    .forEach(el => el.addEventListener('change', jadwalkanSubmit));

// kotak pulau
$$('.pulau-box').forEach(box => box.addEventListener('click', function () {
    const p = this.dataset.pulau;
    let list = $$('.pulau-box.active').map(b => b.dataset.pulau).filter(Boolean);
    if (p === '') list = [];
    else list = list.includes(p) ? list.filter(x => x !== p) : list.concat(p);
    sinkronPulau(list);
    jadwalkanSubmit();
}));

// jumlah area per pulau
function isiJumlahAreaPulau(){
    const counts = {};
    Object.keys(pulauAreaMap).forEach(p => counts[p] = 0);
    (DATA.area || []).forEach(a => {
        const key = normalisasiNama(a.area);
        for (const pulau in pulauAreaMap) {
            if (pulauAreaMap[pulau].includes(key)) { counts[pulau]++; break; }
        }
    });
    $$('[data-count-for]').forEach(el => {
        const p = el.getAttribute('data-count-for');
        el.textContent = (p === '' ? (DATA.area || []).length : (counts[p] || 0)) + ' area';
    });
}

/* ================= CHIP FILTER AKTIF ================= */
function renderChip(){
    const s = bacaState(), bar = $('#chipFilter'), chips = [];
    const add = (k, v, teks) => chips.push(
        '<button type="button" class="chip" data-k="' + k + '" data-v="' + esc(v) + '" title="Hapus filter ini">' +
        '<span>' + esc(teks) + '</span><b aria-hidden="true">✕</b></button>');
    MULTI.forEach(k => s[k].forEach(v => {
        let t = v;
        if (k === 'month') { const m = v.split('-'); t = (NAMA_BULAN[(+m[1]) - 1] || m[1]) + ' ' + m[0]; }
        if (k === 'pulau') t = v.charAt(0) + v.slice(1).toLowerCase();
        add(k, v, LABEL[k] + ': ' + t);
    }));
    ['sumber', 'year', 'date_from', 'date_to'].forEach(k => { if (s[k]) add(k, s[k], LABEL[k] + ': ' + s[k]); });
    bar.innerHTML = chips.length
        ? '<span class="chip-title">Filter aktif</span>' + chips.join('') +
          '<button type="button" class="chip chip-clear" data-k="*" data-v="">Hapus semua</button>'
        : '';
    bar.style.display = chips.length ? 'flex' : 'none';
}

document.addEventListener('click', e => {
    const chip = e.target.closest('#chipFilter .chip');
    if (chip) { hapusFilter(chip.dataset.k, chip.dataset.v); return; }
    const tr = e.target.closest('tr[data-fk]');
    if (tr && !window.getSelection().toString()) pilihCepat(tr.dataset.fk, tr.dataset.fv);
});

/* ================= ANGKA KPI ================= */
const kpiPrev = {};
function animasiKpi(){
    const reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    $$('[data-count]').forEach(el => {
        const k = el.dataset.k, to = Number(el.dataset.count) || 0, from = kpiPrev[k] || 0;
        kpiPrev[k] = to;
        if (reduce || from === to) { el.textContent = to.toLocaleString('id-ID'); return; }
        const t0 = performance.now(), dur = 600;
        (function frame(now){
            const t = Math.min(1, (now - t0) / dur), e = 1 - Math.pow(1 - t, 3);
            el.textContent = Math.round(from + (to - from) * e).toLocaleString('id-ID');
            if (t < 1) requestAnimationFrame(frame);
        })(t0);
    });
}

/* ================= CHART ================= */
Chart.defaults.font = { family: "'Inter', sans-serif", size: 12 };
Chart.defaults.color = '#64748b';

const charts = {};
function buatChart(id, cfg){
    if (charts[id]) charts[id].destroy();
    const canvas = document.getElementById(id);
    if (canvas) charts[id] = new Chart(canvas, cfg);
}
const pointer = (e, els) => { if (e.native) e.native.target.style.cursor = els.length ? 'pointer' : 'default'; };
const barOpts = klik => ({
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true, grid: { color: '#eef0f5' } }, x: { grid: { display: false } } },
    onClick: (e, els, chart) => { if (els.length && klik) klik(chart.data.labels[els[0].index]); },
    onHover: pointer
});

function renderChart(){
    const eks = DATA.ekspedisi || { labels: [], values: [] };
    buatChart('chartEkspedisi', {
        type: 'bar',
        data: { labels: eks.labels, datasets: [{ label: 'Kategori Ekspedisi', data: eks.values, backgroundColor: '#4f46e5', borderRadius: 6, maxBarThickness: 36 }] },
        options: barOpts(v => pilihCepat('kategori', v))
    });

    const b = DATA.bongkar || { ontime: 0, delay: 0 };
    buatChart('chartBongkar', {
        type: 'doughnut',
        data: { labels: ['On Time', 'Delay'], datasets: [{ data: [b.ontime, b.delay], backgroundColor: ['#8b5cf6', '#e11d48'], borderWidth: 0 }] },
        options: {
            responsive: true, maintainAspectRatio: false, cutout: '65%', plugins: { legend: { position: 'bottom' } },
         onClick: (e, els) => {
    if (els.length) pilihCepat('bongkar', els[0].index === 0 ? 'ontime' : 'delay');
},
            onHover: pointer
        }
    });

    const top5 = (DATA.area || []).slice(0, 5);
    buatChart('chartArea', {
        type: 'bar',
        data: { labels: top5.map(a => a.area), datasets: [{ data: top5.map(a => Number(a.total_shipment)), backgroundColor: '#0d9488', borderRadius: 6, maxBarThickness: 36 }] },
        options: barOpts(v => pilihCepat('area', v))
    });

    const tj = DATA.tujuanTop || [];
    buatChart('chartTujuan', {
        type: 'bar',
        data: { labels: tj.map(t => t.tujuan), datasets: [{ data: tj.map(t => Number(t.total_shipment)), backgroundColor: '#f59e0b', borderRadius: 6, maxBarThickness: 36 }] },
        options: barOpts(v => pilihCepat('tujuan', v))
    });

    const tr = DATA.trend || [];
    buatChart('chartTren', {
        type: 'line',
        data: {
            labels: tr.map(x => labelPeriode(x.periode)),
            datasets: [
                { label: 'Shipment', data: tr.map(x => Number(x.total_shipment)), borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,.12)',
                  fill: true, tension: .3, pointRadius: 4, pointHoverRadius: 6, yAxisID: 'y' },
                { label: 'Cost ratio (%)', data: tr.map(x => Number(hitungCr(x.total_biaya, x.total_nilai).toFixed(2))), borderColor: '#e11d48',
                  tension: .3, pointRadius: 4, pointHoverRadius: 6, yAxisID: 'y1' }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'bottom' } },
            scales: {
                y:  { beginAtZero: true, position: 'left',  grid: { color: '#eef0f5' }, title: { display: true, text: 'Shipment' } },
                y1: { beginAtZero: true, position: 'right', grid: { drawOnChartArea: false }, ticks: { callback: v => v + '%' }, title: { display: true, text: 'Cost ratio' } },
                x:  { grid: { display: false } }
            },
            onClick: (e, els) => {
                if (!els.length) return;
                const m = String(tr[els[0].index].periode).split('-');          // "12-2026" -> "2026-12"
                pilihCepat('month', m[1] + '-' + m[0]);
            },
            onHover: pointer
        }
    });
}

/* ================= TABEL: SORT, CARI, TAMPILKAN SEMUA ================= */
function aktifkanTabel(box){
    const tbl = $('table', box);
    if (!tbl || !tbl.tBodies[0]) return;
    const tbody = tbl.tBodies[0];
    const rows  = Array.from(tbody.rows).filter(r => !r.querySelector('.empty-row'));
    if (!rows.length) return;
    rows.forEach((r, i) => r._urut = i);

    const LIMIT = 10;
    let kol = -1, arah = 1, q = '', semua = false;

    const tools = document.createElement('div');
    tools.className = 'tbl-tools';
    tools.innerHTML = '<input type="search" placeholder="Cari di tabel…" aria-label="Cari di tabel">' +
                      '<button type="button" class="btn btn-ghost btn-sm"></button>';
    box.insertBefore(tools, $('.table-scroll', box));
    const inp = $('input', tools), btn = $('button', tools);
    const heads = Array.from(tbl.tHead.rows[0].cells);

    const nilai = (r, i) => {
        const t = r.cells[i].textContent.trim();
        return heads[i].classList.contains('num') ? (Number(t.replace(/\D/g, '')) || 0) : t.toLowerCase();
    };

    function tampil(){
        let list = rows.filter(r => !q || r.textContent.toLowerCase().includes(q));
        if (kol > 0) list.sort((a, b) => { const x = nilai(a, kol), y = nilai(b, kol); return (x < y ? -1 : x > y ? 1 : 0) * arah; });
        else         list.sort((a, b) => a._urut - b._urut);
        rows.forEach(r => r.style.display = 'none');
        list.forEach((r, i) => {
            tbody.appendChild(r);
            r.cells[0].textContent = i + 1;
            r.style.display = (semua || q || i < LIMIT) ? '' : 'none';
        });
        btn.style.display = (list.length > LIMIT && !q) ? '' : 'none';
        btn.textContent   = semua ? 'Tampilkan 10 teratas' : 'Tampilkan semua (' + list.length + ')';
    }

    heads.forEach((th, i) => {
        if (i === 0) return;
        th.classList.add('sortable');
        th.tabIndex = 0;
        const sort = () => {
            arah = (kol === i) ? -arah : (th.classList.contains('num') ? -1 : 1);
            kol = i;
            heads.forEach(h => h.removeAttribute('data-dir'));
            th.dataset.dir = arah === 1 ? 'asc' : 'desc';
            tampil();
        };
        th.addEventListener('click', sort);
        th.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); sort(); } });
    });
    inp.addEventListener('input', () => { q = inp.value.trim().toLowerCase(); tampil(); });
    btn.addEventListener('click', () => { semua = !semua; tampil(); });
    tampil();
}
const BATAS_ID    = L.latLngBounds([-11.5, 94.5], [6.5, 141.5]);   // Sabang - Merauke
const BATAS_GESER = BATAS_ID.pad(0.6);     // batas geser longgar, supaya sisa ruang terisi peta, bukan abu-abu

const peta = L.map('shipmentMap', {
    center: [-2.5, 118],
    zoom: 5,
    zoomSnap: 0.25,
     maxBounds: BATAS_ID,   
    maxBoundsViscosity: 1.0,
    worldCopyJump: false
});
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 18,
    noWrap: true                    // JANGAN pakai opsi bounds di sini, itu penyebab abu-abu
}).addTo(peta);
let tampilanDefault = true;     // true = peta masih di tampilan awal (belum di-zoom/geser pengguna)
let sedangAtur      = 0;
const tanpaTandai = fn => { sedangAtur++; try { fn(); } finally { sedangAtur--; } };

peta.on('zoomstart dragstart', () => { if (!sedangAtur) tampilanDefault = false; });

// zoom-out maksimal = seluruh Indonesia muat di kotak
function aturBatasPeta(){
    tanpaTandai(() => {
        peta.invalidateSize();
        const z = peta.getBoundsZoom(BATAS_ID, false, L.point(24, 24));
        peta.setMinZoom(z);

        // batas geser = Indonesia, diperluas sampai seukuran tampilan pada zoom minimum.
        // Di zoom terjauh peta tidak bisa digeser sama sekali, di zoom dekat hanya bisa digeser di dalam Indonesia.
        const half = peta.getSize().divideBy(2);
        const mid  = peta.project(BATAS_ID.getCenter(), z);
        const batas = L.latLngBounds(BATAS_ID.getSouthWest(), BATAS_ID.getNorthEast());
        batas.extend(peta.unproject(mid.subtract(half), z));
        batas.extend(peta.unproject(mid.add(half), z));
        peta.setMaxBounds(batas);

        if (peta.getZoom() < z) peta.setZoom(z, { animate: false });
    });
}

// tampilan awal / reset: area terfilter -> zoom ke area itu, selain itu seluruh Indonesia
function resetTampilan(){
    tanpaTandai(() => {
        const f = bacaState();
        if ((f.area.length || f.pulau.length) && boundsAwal) {
            peta.fitBounds(boundsAwal, { padding: [40, 40], maxZoom: 7, animate: false });
        } else {
            peta.fitBounds(BATAS_ID, { padding: [12, 12], animate: false });
        }
    });
    tampilanDefault = true;
}

// dipanggil tiap ukuran kotak peta berubah (layar penuh masuk/keluar, resize jendela)
function sesuaikanUkuran(){
    aturBatasPeta();
    if (tampilanDefault) resetTampilan();
    else tanpaTandai(() => peta.panInsideBounds(BATAS_ID, { animate: false }));
}
let timerUkuran;
new ResizeObserver(() => {
    clearTimeout(timerUkuran);
    timerUkuran = setTimeout(sesuaikanUkuran, 120);
}).observe($('#shipmentMap'));

// garis route di BAWAH bulatan area (marker zIndex 600)
peta.createPane('routePane');
peta.getPane('routePane').style.zIndex = 450;

const layerArea     = L.layerGroup().addTo(peta);
const layerSentul   = L.layerGroup().addTo(peta);
const layerPasuruan = L.layerGroup().addTo(peta);
const WARNA = { SENTUL: '#0284c7', PASURUAN: '#ea580c' };   // biru / oranye

L.control.layers(null, {
    '<span style="color:#0284c7;font-weight:700">━━</span> Route Sentul'   : layerSentul,
    '<span style="color:#ea580c;font-weight:700">━━</span> Route Pasuruan' : layerPasuruan
}, { collapsed: false }).addTo(peta);

const OSRM_URL  = 'https://router.project-osrm.org/route/v1/driving/';
const CACHE_VER = 'osrm:v3:';

const METRIK = {
    nilai:    { nama: 'Nilai muatan',    ambil: a => Number(a.total_muatan) || 0,   fmt: v => formatRupiahRingkas(v) },
    shipment: { nama: 'Jumlah shipment', ambil: a => Number(a.total_shipment) || 0, fmt: v => v.toLocaleString('id-ID') },
    cr:       { nama: 'Cost ratio',      ambil: a => hitungCr(a.total_biaya, a.total_muatan), fmt: v => formatCr(v) }
};
let metrikPeta  = 'nilai';
let boundsAwal  = null;
let garis       = [];          // { layer, area, w, op }
let renderToken = 0;
let maxRoute    = 1;
const tebal = r => 4 + Math.sqrt((Number(r.total_shipment) || 0) / maxRoute) * 8;   // 4 - 12 px

function sorotArea(area){
    const key = normalisasiNama(area);
    garis.forEach(g => g.layer.setStyle({ opacity: g.area === key ? 1 : 0.12 }));
}
function sorotLayer(l){
    garis.forEach(g => g.layer.setStyle({ opacity: g.layer === l ? 1 : 0.15, weight: g.layer === l ? g.w + 3 : g.w }));
}
function redam(){ garis.forEach(g => g.layer.setStyle({ opacity: g.op, weight: g.w })); }

function setProgress(done, total){
    const el = $('#routeProgress');
    if (!total || done >= total) { el.style.display = 'none'; return; }
    el.style.display = 'flex';
    $('.rp-text', el).textContent = 'Memuat route ' + done + '/' + total;
    $('.rp-bar i', el).style.width = (done / total * 100) + '%';
}

function gambarArea(){
    layerArea.clearLayers();
    const m    = METRIK[metrikPeta];
    const rows = DATA.area || [];
    const maxV = Math.max(1, ...rows.map(m.ambil));
    const pts  = [];

    rows.forEach(a => {
        const koordinat = koordinatArea[normalisasiNama(a.area)];
        if (!koordinat) return;

        const v = m.ambil(a), ratio = v / maxV;
        let warna = '#16a34a';
        if (ratio > 0.66) warna = '#e11d48';
        else if (ratio > 0.33) warna = '#f59e0b';
        const radius = 16 + ratio * 24;

        const icon = L.divIcon({
            className: '',
            html: '<div style="width:' + (radius*2) + 'px;height:' + (radius*2) + 'px;border-radius:50%;background:' + warna +
                  ';border:3px solid #fff;box-shadow:0 4px 10px rgba(0,0,0,.25);display:flex;align-items:center;' +
                  'justify-content:center;color:#fff;font-weight:700;font-size:' + (radius > 26 ? 13 : 11) + 'px;' +
                  'white-space:nowrap;">' + esc(m.fmt(v)) + '</div>',
            iconSize: [radius * 2, radius * 2],
            iconAnchor: [radius, radius]
        });

        const nilaiMuatan = Number(a.total_muatan) || 0;
        const mk = L.marker(koordinat, { icon: icon }).addTo(layerArea);
        mk.bindTooltip(
            '<strong>' + esc(a.area) + '</strong><br>' +
            'Jumlah shipment: <b>' + a.total_shipment + '</b><br>' +
            'Total nilai muatan: <b>Rp ' + nilaiMuatan.toLocaleString('id-ID') + '</b><br>' +
            'Total biaya kirim: <b>Rp ' + Number(a.total_biaya).toLocaleString('id-ID') + '</b><br>' +
            'Cost ratio (CR): <b>' + formatCr(hitungCr(a.total_biaya, nilaiMuatan)) + '</b><br>' +
            '<i>Klik untuk filter area ini</i>',
            { direction: 'top', offset: [0, -radius] });
        mk.on('click', () => pilihCepat('area', a.area));
        mk.on('mouseover', () => sorotArea(a.area));
        mk.on('mouseout', redam);
        pts.push(koordinat);
    });

    boundsAwal = pts.length ? L.latLngBounds(pts) : null;
    $('#lg1').textContent = m.nama + ' rendah';
    $('#lg2').textContent = m.nama + ' sedang';
    $('#lg3').textContent = m.nama + ' tinggi';
}

// {coords,km,jam} | null (tidak ada jalur darat) | throw (error sementara)
function ringkasTitik(coords, minJarak = 0.02){
    if (coords.length < 3) return coords;
    const out = [coords[0]];
    let last = coords[0];
    for (let i = 1; i < coords.length - 1; i++) {
        const c = coords[i];
        if (Math.abs(c[0] - last[0]) + Math.abs(c[1] - last[1]) >= minJarak) { out.push(c); last = c; }
    }
    out.push(coords[coords.length - 1]);
    return out;
}
async function ambilJalur(dari, ke){
    const key = CACHE_VER + dari.join(',') + '>' + ke.join(',');
    try {
        const cache = localStorage.getItem(key);
        if (cache) { const j = JSON.parse(cache); return j.tidakAda ? null : j; }
    } catch (e) {}

    const url = OSRM_URL + dari[1] + ',' + dari[0] + ';' + ke[1] + ',' + ke[0] + '?overview=full&geometries=geojson';
    const res = await fetch(url);
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const json = await res.json();

    if (json.code === 'NoRoute') {
        try { localStorage.setItem(key, JSON.stringify({ tidakAda: true })); } catch (e) {}
        return null;
    }
    if (json.code !== 'Ok' || !json.routes.length) throw new Error(json.code);

    const rute  = json.routes[0];
    const hasil = {
        coords: ringkasTitik(rute.geometry.coordinates.map(c => [c[1], c[0]])),
        km    : rute.distance / 1000,
        jam   : rute.duration / 3600
    };
    try { localStorage.setItem(key, JSON.stringify(hasil)); } catch (e) {}
    return hasil;
}

// cari koordinat kota: cocok persis, kalau tidak coba awalan ("PALANGKAR" -> "PALANGKARAYA")
function cariKota(nama){
    if (koordinatKota[nama]) return koordinatKota[nama];
    if (nama.length >= 5) {
        const k = Object.keys(koordinatKota).find(x => x.startsWith(nama));
        if (k) return koordinatKota[k];
    }
    return null;
}

function infoRoute(r, info){
    return '<strong>' + esc(r.route) + '</strong><br>' + info +
           'Jumlah shipment: <b>' + r.total_shipment + '</b><br>' +
           'Total biaya kirim: <b>Rp ' + Number(r.total_biaya).toLocaleString('id-ID') + '</b><br>' +
           '<i>Klik untuk filter area ' + esc(r.area) + '</i>';
}
function pasangInteraksi(layer, r, asal){
    garis.push({ layer: layer, area: normalisasiNama(r.area), w: tebal(r), op: 0.8 });
    layer.on('mouseover', () => sorotLayer(layer));
    layer.on('mouseout', redam);
    layer.on('click', () => pilihCepat('area', r.area));
}

function gambarSegmen(r, asal, dari, ke, jalur){
    const layer = asal === 'PASURUAN' ? layerPasuruan : layerSentul;
    const ada   = !!jalur;
   const info  = ada
    ? 'Jarak: <b>' + jalur.km.toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' km</b><br>'
    : '<i>Tidak ada jalur darat, garis lurus</i><br>';

    const pl = L.polyline(ada ? jalur.coords : [dari, ke], {
        pane: 'routePane', color: WARNA[asal] || '#64748b', weight: tebal(r), opacity: 0.8,
        dashArray: ada ? null : '10 8', lineJoin: 'round'
    }).addTo(layer);
    pl.bindTooltip(infoRoute(r, info), { sticky: true });
    pasangInteraksi(pl, r, asal);
}

// asal = tujuan (mis. Pasuruan-Pasuruan): gambar cincin
function gambarCincin(r, asal, titik){
    const layer = asal === 'PASURUAN' ? layerPasuruan : layerSentul;
    const warna = WARNA[asal] || '#64748b';
    const c = L.circleMarker(titik, {
        pane: 'routePane', radius: 14 + Math.sqrt((Number(r.total_shipment) || 0) / maxRoute) * 10,
        color: warna, weight: tebal(r), fillColor: warna, fillOpacity: 0.12
    }).addTo(layer);
    c.bindTooltip(infoRoute(r, '<i>Pengiriman lokal (asal = tujuan)</i><br>'), { sticky: true });
    pasangInteraksi(c, r, asal);
}

// satu garis per asal+area saat filter area/pulau aktif, satu garis per route+area jika tidak
function olahDataRoute(rows, pakaiTitikArea){
    const peta2 = {};
    rows.forEach(r => {
        const asal = normalisasiNama(String(r.route).split('-')[0]);
        const area = normalisasiNama(r.area);
        const key  = pakaiTitikArea ? asal + '|' + area : normalisasiNama(r.route) + '|' + area;
        if (!peta2[key]) {
            peta2[key] = { asal: asal, area: r.area, route: pakaiTitikArea ? asal + ' → ' + r.area : r.route, total_shipment: 0, total_biaya: 0 };
        }
        peta2[key].total_shipment += Number(r.total_shipment) || 0;
        peta2[key].total_biaya    += Number(r.total_biaya) || 0;
    });
    return Object.values(peta2);
}

async function prosesAntrian(antrian, token){
    const BATCH = 3;                       // 3 segmen sekaligus supaya OSRM tidak kebanjiran
    let selesai = 0;
    setProgress(0, antrian.length);
    for (let i = 0; i < antrian.length; i += BATCH) {
        if (token !== renderToken) return;
        const potong = antrian.slice(i, i + BATCH);
        await Promise.all(potong.map(async it => {
            let jalur = null;
            try { jalur = await ambilJalur(it.dari, it.ke); }
            catch (e) { console.warn('OSRM gagal untuk', it.r.route, e.message); }
            if (token !== renderToken) return;
            gambarSegmen(it.r, it.asal, it.dari, it.ke, jalur);
        }));
        selesai += potong.length;
        setProgress(selesai, antrian.length);
    }
    setProgress(1, 1);
}

function renderPeta(){
    const token = ++renderToken;
    layerSentul.clearLayers(); layerPasuruan.clearLayers();
    garis = [];

          aturBatasPeta();
    gambarArea();
    resetTampilan();
    const s = bacaState();
    const pakaiTitikArea = s.area.length > 0;
    const dataRoute = olahDataRoute(DATA.route || [], pakaiTitikArea);
    maxRoute = Math.max(1, ...dataRoute.map(r => Number(r.total_shipment) || 0));

    const antrian = [];
    dataRoute.forEach(r => {
        const asal      = r.asal;
        const titikAsal = koordinatAsal[asal];
        if (!titikAsal) { console.warn('Asal belum ada koordinat:', r.route); return; }

        const titik     = [titikAsal];
        const titikArea = koordinatArea[normalisasiNama(r.area)];

        if (pakaiTitikArea && titikArea) {
            titik.push(titikArea);                                  // berhenti di bulatan area
        } else {
            const bagian = String(r.route).split('-'); bagian.shift();
            const kotaStr  = normalisasiNama(bagian.join('-').replace(/\(.*?\)/g, ''));
            const namaKota = kotaStr.split('+').map(x => x.replace(/\s+/g, ' ').trim()).filter(Boolean);
            for (const n of namaKota) {
                const k = cariKota(n);
                if (!k) { console.warn('Kota belum ada koordinat:', n, 'di route', r.route); return; }
                titik.push(k);
            }
        }

        for (let i = 0; i < titik.length - 1; i++) {
            const dari = titik[i], ke = titik[i + 1];
            if (dari[0] === ke[0] && dari[1] === ke[1]) gambarCincin(r, asal, dari);
            else antrian.push({ r: r, asal: asal, dari: dari, ke: ke });
        }
    });

    prosesAntrian(antrian, token);

    $('#mapDebugBox').innerHTML = (DATA.area || []).length === 0
        ? '<div style="background:#fdeef2;border:1px solid #e11d48;color:#9f1239;padding:12px 14px;border-radius:10px;font-size:13px;">' +
          '⚠️ Data area kosong untuk filter yang sedang aktif. Hapus salah satu filter lewat chip di atas.</div>'
        : '';
}

$('#metrikPeta').addEventListener('change', function () { metrikPeta = this.value; gambarArea(); });
$('#btnFit').addEventListener('click', resetTampilan);
$('#btnFull').addEventListener('click', () => {
    const el = $('#kotakPeta');
    if (document.fullscreenElement) document.exitFullscreen();
    else if (el.requestFullscreen) el.requestFullscreen();
});
document.addEventListener('fullscreenchange', () => {
    $('#btnFull').textContent = document.fullscreenElement ? 'Keluar layar penuh' : 'Layar penuh';
       setTimeout(() => { aturBatasPeta(); resetTampilan(); }, 200);
});

/* ================= RENDER SEMUA ================= */
function renderSemua(){
    sinkronForm();
    renderChip();
    isiJumlahAreaPulau();
    animasiKpi();
    renderChart();
    renderPeta();
    $$('.tabel-interaktif').forEach(aktifkanTabel);
}

renderSemua();

})();
</script>

</body>
</html>