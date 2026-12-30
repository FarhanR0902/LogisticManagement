@extends('layouts.app')

@section('content')
@php
    $f = fn ($k, $d = '') => old($k, $edit->$k ?? $d);
    $planner = $role === 'planner';
    $bisaInput = $role === 'admin';
    $tgl = fn ($v) => $v ? new \Illuminate\Support\HtmlString(date('d-m-Y', strtotime($v)) . '<small class="do-jam">' . date('H:i', strtotime($v)) . '</small>') : '-';
@endphp
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">

<style>
    .do-page { --ink:#14273d; --biru:#1d5fd1; --garis:#dde4ec; --redup:#5c6b7d; --ok:#137a4b; --tunggu:#9a5b00;
        background:#f3f6f9; color:var(--ink); padding:24px; min-height:100vh; }
    .do-page h3 { font-weight:700; margin:0; }
    .do-sub { color:var(--redup); margin:2px 0 18px; }

    .do-ringkas { background:#fff; border:1px solid var(--garis); border-radius:14px; overflow:hidden; margin-bottom:20px; }
    .do-stats { display:flex; flex-wrap:wrap; }
    .do-stat { flex:1 1 180px; padding:14px 20px; text-decoration:none; color:var(--redup); border-bottom:3px solid transparent; }
    .do-stat b { display:block; font-size:2rem; line-height:1.2; color:var(--ink); font-variant-numeric:tabular-nums; }
    .do-stat:hover { background:#f7f9fc; }
    .do-stat.aktif { background:#eef4fd; border-bottom-color:var(--biru); }
    .do-progres { height:8px; background:#f6c56b; }
    .do-progres div { height:100%; background:var(--ok); }

    .do-form { border:1px solid var(--garis); border-radius:14px; padding:20px; margin-bottom:20px; }
    .do-form label { font-size:.85rem; color:var(--redup); margin-bottom:4px; }
    .do-page .form-control, .do-page .form-select { border-color:var(--garis); border-radius:8px; }
    .do-page .btn { border-radius:8px; }

    .do-tabel { background:#fff; border:1px solid var(--garis); border-radius:14px; }
    .do-tabel table { margin:0; font-size:.9rem; }
    .do-tabel th { background:var(--ink); color:#fff; font-weight:600; padding:12px 14px; border:0; }
    .do-tabel td { padding:10px 14px; border-color:var(--garis); font-variant-numeric:tabular-nums; }
    .do-tabel tbody tr:hover td { background:#f5f9ff; }
    .do-file { display:inline-block; max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; vertical-align:middle; }
    .do-page .badge-status { border-radius:999px; padding:6px 12px; }
    .do-page .badge-status.text-bg-success { background:#e1f4ea !important; color:var(--ok) !important; }
    .do-page .badge-status.text-bg-warning { background:#fff0d6 !important; color:var(--tunggu) !important; }
    .do-page .input-do { margin:0 auto; text-align:center; }

    .th-filter { background:none; border:0; padding:0; color:inherit; font-weight:inherit; }
    .th-filter.aktif { color:#ffd166; }
    .th-panel { position:fixed; z-index:1050; width:240px; padding:10px; background:#fff; color:var(--ink); white-space:normal;
        border:1px solid var(--garis); border-radius:10px; box-shadow:0 10px 30px rgba(20,39,61,.2); text-align:left; font-weight:400; }
    .th-daftar { max-height:220px; overflow-y:auto; }

    @media (max-width:576px) { .do-page { padding:12px; } }

    /* polesan */
    .do-hero { background:linear-gradient(120deg,#14273d,#1d5fd1); color:#fff; border-radius:16px; padding:22px 26px 52px; }
    .do-hero p { margin:4px 0 0; opacity:.85; }
    .do-ringkas { position:relative; margin:-34px 16px 22px; box-shadow:0 10px 24px rgba(20,39,61,.12); }
    .do-stat small { display:block; font-size:.8rem; }
    .do-stat + .do-stat { border-left:1px solid var(--garis); }
    .do-bar { display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:8px; color:var(--redup); font-size:.88rem; min-height:31px; }
    .do-tabel { box-shadow:0 4px 14px rgba(20,39,61,.06); }
    .do-tabel th { background:#eaf0f8; color:var(--ink); border-bottom:2px solid var(--biru); }
    .th-filter.aktif { color:var(--biru); }
    .do-tabel td { height:64px; }
    .do-so { font-weight:700; color:var(--biru); }
    .do-jam { display:block; color:var(--redup); font-size:.78rem; }
    .do-file { background:#f0f3f7; border-radius:6px; padding:3px 8px; }
    .do-page .badge-status::before { content:""; display:inline-block; width:6px; height:6px; margin-right:6px; border-radius:50%; background:currentColor; vertical-align:middle; }

    /* rapikan: tanpa tumpang tindih */
    .do-hero { padding:20px 24px; margin-bottom:16px; }
    .do-page .alert { border-radius:10px; padding:10px 16px; margin-bottom:16px; }
    .do-ringkas { margin:0 0 20px; box-shadow:0 4px 14px rgba(20,39,61,.06); }
    .do-stat { border-bottom:0; padding:14px 24px; }
    .do-stat small { margin-top:2px; }
    .do-progres { height:6px; background:var(--ok); }
    .do-progres div { background:#f2b84b; }
</style>

<div class="container-fluid do-page">
    <header class="do-hero">
        <h3>Dashboard Dokumen</h3>
        <p>Pantau pengajuan No SO, No DO, dan file PDF.</p>
    </header>

    @if (session('ok')) <div class="alert alert-success">{{ session('ok') }}</div> @endif
    @if ($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif

    @php
        $persen = $total ? (int) round($done / $total * 100) : 0;
        $persenPending = $total ? 100 - $persen : 0; // biar totalnya pas 100%
    @endphp
    <div class="do-ringkas">
        <div class="do-stats">
            @foreach ([['Jumlah dokumen', $total, null], ['Pending', $pending, 'pending'], ['Done', $done, 'done']] as [$nama, $n, $st])
                <a href="{{ route('do.index', array_filter(['status' => $st])) }}" class="do-stat {{ request('status') === $st ? 'aktif' : '' }}">
                    {{ $nama }}<b>{{ $n }}</b>
                    @if ($st === 'done')
                        <small>{{ $persen }}% dari {{ $total }} dokumen</small>
                    @elseif ($st === 'pending')
                        <small>{{ $persenPending }}% dari {{ $total }} dokumen</small>
                    @else
                        <small>{{ $pending }} pending + {{ $done }} done</small>
                    @endif
                </a>
            @endforeach
        </div>
        <div class="do-progres" role="img" aria-label="{{ $persenPending }}% pending, {{ $persen }}% done"><div style="width: {{ $persenPending }}%"></div></div>
    </div>

    {{-- FORM INPUT / EDIT --}}
    @if ($bisaInput)
        <form method="POST" action="{{ route('do.simpan', $edit->id ?? null) }}" enctype="multipart/form-data" class="card do-form" id="form-data">
            @csrf
            <h5>{{ $edit ? 'Edit data ' . $edit->no_so : 'Tambah data' }}</h5>
            <div class="row g-2">
                <div class="col-md-3"><label>No SO</label><input name="no_so" class="form-control" value="{{ $f('no_so') }}" required></div>
                <div class="col-md-3"><label>PIC Admin</label><input name="pic_admin" class="form-control" value="{{ $f('pic_admin', auth()->user()->name) }}" required></div>
                <div class="col-md-3"><label>Dist Channel</label>
                    <select name="dist_channel" id="dist_channel" class="form-select" required>
                        <option value="">Cari channel...</option>
                        @foreach ($channels as $c)
                            <option value="{{ $c }}" @selected($f('dist_channel', auth()->user()->dist_channel) === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3"><label>PIC Planner</label>
                    <select name="pic_planner" id="pic_planner" class="form-select">
                        <option value="">Cari planner...</option>
                        @foreach ($planners->push($f('pic_planner'))->filter()->unique() as $p)
                            <option value="{{ $p }}" @selected($f('pic_planner') === $p)>{{ $p }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mt-3">
                <button class="btn btn-primary">Simpan</button>
                @if ($edit) <a href="{{ route('do.index') }}" class="btn btn-outline-secondary">Batal</a> @endif
            </div>
        </form>
    @endif

    <form id="filter" method="GET" action="{{ route('do.index') }}">
        @if (request('status')) <input type="hidden" name="status" value="{{ request('status') }}"> @endif
    </form>

    <div class="do-bar">
        <span>Menampilkan {{ $rows->firstItem() ?? 0 }}–{{ $rows->lastItem() ?? 0 }} dari {{ $rows->total() }} dokumen</span>
        @if (request('f') || request('status')) <a href="{{ route('do.index') }}" class="btn btn-sm btn-outline-primary">Reset filter</a> @endif
    </div>

    <div class="table-responsive do-tabel">
        <table class="table align-middle text-center mb-0">
            <thead>
                <tr>
                    @php
                        $judul = ['ID', 'Tanggal Jam Pengajuan', 'No SO', 'PIC Admin', 'Dist Channel', 'PIC Planner',
                            'No DO', 'File', 'Status', 'Tanggal Jam Upload', 'Updated At'];
                    @endphp
                    @foreach ($opsi as $kolom => $pilihan)
                        @continue($kolom === 'id')
                        @php $dipilih = (array) request()->input('f.' . $kolom, []); @endphp
                        <th class="text-nowrap">
                            <button type="button" class="th-filter {{ $dipilih ? 'aktif' : '' }}">
                                {{ $judul[$loop->index] }} {{ $dipilih ? '(' . count($dipilih) . ')' : '' }} ▾
                            </button>
                            <div class="th-panel d-none">
                                <input type="search" class="form-control form-control-sm mb-2 th-cari" placeholder="Cari...">
                                <div class="th-daftar">
                                    @foreach ($pilihan as $o)
                                        <label class="d-flex gap-2 py-1">
                                            <input type="checkbox" form="filter" name="f[{{ $kolom }}][]" value="{{ $o }}" @checked(in_array((string) $o, $dipilih, true))>
                                            <span>{{ str_starts_with($kolom, 'tgl_') || $kolom === 'updated_at' ? date('d-m-Y', strtotime($o)) : $o }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="d-flex gap-2 mt-2">
                                    <button form="filter" class="btn btn-sm btn-primary">Terapkan</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary th-bersih">Bersihkan</button>
                                </div>
                            </div>
                        </th>
                    @endforeach
                    <th class="text-nowrap">
                        Aksi
                    </th>
                </tr>
            </thead>
            <tbody>
            @forelse ($rows as $r)
                <tr>
                    <td>{{ $tgl($r->tgl_pengajuan) }}</td>
                    <td><span class="do-so">{{ $r->no_so }}</span></td>
                    <td>{{ $r->pic_admin }}</td>
                    <td>{{ $r->dist_channel }}</td>
                    <td class="td-planner">{{ $r->pic_planner ?: '-' }}</td>
                    <td class="text-nowrap">
                        @if ($planner)
                            {{-- input & tombol file di kolom sebelah ikut form ini --}}
                            <form id="do-{{ $r->id }}" method="POST" action="{{ route('do.upload', $r->id) }}" enctype="multipart/form-data">
                                @csrf
                                <input name="no_do" class="form-control form-control-sm input-do" style="width:140px" placeholder="No DO" value="{{ $r->no_do }}" maxlength="50" autocomplete="off" required>
                                <small class="do-info d-block"></small>
                            </form>
                        @else
                            {{ $r->no_do ?: '-' }}
                        @endif
                    </td>
                    <td class="text-nowrap">
                        @if ($r->file_path)
                            <span class="do-file" title="{{ $r->file_name }}">{{ $r->file_name }}</span>
                            @if ($planner)
                                {{-- dipilih lewat menu EDIT di kolom Aksi --}}
                                <input type="file" name="file" id="file-{{ $r->id }}" form="do-{{ $r->id }}" accept=".pdf" class="d-none" onchange="this.form.requestSubmit()">
                            @endif
                        @elseif ($planner)
                            <div class="d-flex gap-1">
                                <input type="file" name="file" form="do-{{ $r->id }}" accept=".pdf" class="form-control form-control-sm" style="width:220px">
                                <button form="do-{{ $r->id }}" class="btn btn-sm btn-success">Upload</button>
                            </div>
                        @else
                            -
                        @endif
                    </td>
                    <td><span class="badge badge-status {{ $r->status === 'SELESAI' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $r->status }}</span></td>
                    <td>{{ $tgl($r->tgl_upload) }}</td>
                    <td class="td-updated">{{ $tgl($r->updated_at) }}</td>
                    <td>
                        @if ($planner)
                            <details>
                                <summary class="btn btn-sm btn-warning">EDIT</summary>
                                <div class="d-grid gap-1 mt-1">
                                    @if ($r->file_path)
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('do.download', $r->id) }}">Download</a>
                                        <label for="file-{{ $r->id }}" class="btn btn-sm btn-outline-secondary">Edit</label>
                                        <form method="POST" action="{{ route('do.hapus', $r->id) }}" class="d-grid" onsubmit="return confirm('Hapus file ini?')">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    @else
                                        <small class="text-muted">Belum ada file</small>
                                    @endif
                                </div>
                            </details>
                        @elseif ($r->file_path)
                            <a class="btn btn-sm btn-primary" href="{{ route('do.download', $r->id) }}">Download</a>
                        @else
                            -
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="11" class="text-muted py-5">Tidak ada data. Coba reset filter.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $rows->links('pagination::bootstrap-5') }}</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
    ['dist_channel', 'pic_planner'].forEach(function (id) {
        const el = document.querySelector('select#' + id);
        if (el) new TomSelect(el, { maxOptions: null });
    });

    // cegah form tambah/edit terkirim dua kali (double klik / Enter berkali-kali)
    const formData = document.getElementById('form-data');
    if (formData) {
        const tombol = formData.querySelector('button.btn-primary');
        let terkirim = false;
        formData.addEventListener('submit', function (e) {
            if (terkirim) return e.preventDefault();
            terkirim = true;
            tombol.disabled = true;
            tombol.textContent = 'Menyimpan...';
        });
        window.addEventListener('pageshow', function () {
            terkirim = false;
            tombol.disabled = false;
            tombol.textContent = 'Simpan';
        });
    }

    // autosave No DO
    document.querySelectorAll('.input-do').forEach(function (input) {
        const info = input.form.querySelector('.do-info');
        const baris = input.closest('tr');
        let tersimpan = input.value.trim();
        let antrian = Promise.resolve(); // simpan berurutan, biar nilai lama tidak menimpa yang baru

        function tampil(teks, warna) {
            info.textContent = teks;
            info.className = 'do-info d-block text-' + warna;
        }

        async function simpan(nilai) {
            const data = new FormData();
            data.append('_token', input.form.querySelector('[name=_token]').value);
            data.append('no_do', nilai);
            tampil('Menyimpan...', 'muted');

            try {
                const res = await fetch(input.form.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json' },
                    body: data,
                });
                const hasil = await res.json();
                if (!res.ok) throw new Error(hasil.message);

                tersimpan = nilai;
                baris.querySelector('.td-planner').textContent = hasil.pic_planner;
                const [tanggal, jam] = hasil.updated_at.split(' ');
                const kecil = document.createElement('small');
                kecil.className = 'do-jam';
                kecil.textContent = jam;
                baris.querySelector('.td-updated').replaceChildren(tanggal, kecil);

                const badge = baris.querySelector('.badge-status');
                badge.textContent = hasil.status;
                badge.classList.toggle('text-bg-success', hasil.status === 'SELESAI');
                badge.classList.toggle('text-bg-warning', hasil.status !== 'SELESAI');

                tampil('Tersimpan ✓', 'success');
            } catch (err) {
                tampil('Gagal simpan, tekan Enter lagi / refresh', 'danger');
            }
        }

        function cek() {
            const nilai = input.value.trim();
            if (!nilai) return tampil('No DO kosong, belum disimpan', 'danger');
            antrian = antrian.then(function () {
                if (nilai !== tersimpan) return simpan(nilai);
            });
        }

        input.addEventListener('change', cek);

        // Enter = simpan, tanpa submit form (halaman tidak reload)
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                cek();
            }
        });
    });

    // filter di header tabel
    function tutupPanel() {
        document.querySelectorAll('.th-panel:not(.d-none)').forEach(function (p) {
            p.classList.add('d-none');
            // centang yang belum diterapkan dikembalikan
            p.querySelectorAll('input[type=checkbox]').forEach(function (c) { c.checked = c.defaultChecked; });
        });
    }

    document.querySelectorAll('.th-filter').forEach(function (tombol) {
        const panel = tombol.nextElementSibling;
        const cari = panel.querySelector('.th-cari');

        tombol.addEventListener('click', function () {
            const terbuka = !panel.classList.contains('d-none');
            tutupPanel();
            if (terbuka) return;
            panel.classList.remove('d-none');
            const posisi = tombol.getBoundingClientRect();
            panel.style.top = (posisi.bottom + 8) + 'px';
            panel.style.left = Math.max(8, Math.min(posisi.left, window.innerWidth - 250)) + 'px';
            cari.focus();
        });

        cari.addEventListener('input', function () {
            panel.querySelectorAll('.th-daftar label').forEach(function (l) {
                const cocok = l.textContent.toLowerCase().includes(cari.value.toLowerCase());
                l.classList.toggle('d-none', !cocok);
            });
        });

        // Enter di kotak cari jangan men-submit apa pun
        cari.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });

        panel.querySelector('.th-bersih').addEventListener('click', function () {
            panel.querySelectorAll('input[type=checkbox]').forEach(function (c) { c.checked = false; });
            document.getElementById('filter').requestSubmit();
        });
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.th-panel, .th-filter')) tutupPanel();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') tutupPanel(); });
    window.addEventListener('resize', tutupPanel);
    window.addEventListener('scroll', function (e) {
        if (!(e.target.closest && e.target.closest('.th-panel'))) tutupPanel();
    }, true);
</script>
@endsection