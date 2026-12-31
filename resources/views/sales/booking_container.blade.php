<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Booking container</title>
<style>
:root{--biru:#0040c9;--tinta:#0f1f3d;--redup:#5b6780;--garis:#e1e6f0;--latar:#f4f6fb;--kuning:#a45a00;--hijau:#14724a;--merah:#b42318}
*{box-sizing:border-box}
body{margin:0;background:var(--latar);color:var(--tinta);font:14px/1.5 "Segoe UI",system-ui,sans-serif}
main.isi{margin-left:260px;padding:28px 32px}
.kepala{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:20px}
h1{font-size:24px;font-weight:600;margin:0}
.sub,small{color:var(--redup)}
input,select,textarea{font:inherit;padding:9px 12px;border:1px solid var(--garis);border-radius:6px;background:#fff;color:var(--tinta)}
.tbl,button{font:600 13px "Segoe UI",sans-serif;padding:8px 14px;border:1px solid var(--garis);border-radius:6px;background:#fff;color:var(--tinta);cursor:pointer;text-decoration:none}
button.utama{background:var(--biru);border-color:var(--biru);color:#fff}
button.bahaya{color:var(--merah)}
:focus-visible{outline:3px solid #7aa2ff;outline-offset:2px}
.stat{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));background:#fff;border:1px solid var(--garis);border-radius:10px;margin-bottom:20px}
.stat div{padding:16px 20px;border-right:1px solid var(--garis)}.stat div:last-child{border:0}
.stat b{display:block;font-size:26px;font-weight:600;font-variant-numeric:tabular-nums}
.stat .perlu b{color:var(--kuning)}
.panel{background:#fff;border:1px solid var(--garis);border-radius:10px;overflow:hidden}
.cari{display:flex;gap:8px;padding:14px 16px;border-bottom:1px solid var(--garis);flex-wrap:wrap}
.cari input{width:min(340px,100%)}
.geser{overflow-x:auto}
table{width:100%;border-collapse:collapse}
th,td{padding:12px 16px;text-align:left;vertical-align:top;white-space:nowrap;border-bottom:1px solid var(--garis)}
th{background:#f8f9fd;color:var(--redup);font-size:13px;font-weight:600}
tbody tr:hover{background:#f7f9ff}
.angka{font-variant-numeric:tabular-nums}
.chip{display:inline-block;padding:3px 10px;border-radius:99px;font-size:12px;font-weight:600}
.chip.ok{background:#e6f5ee;color:var(--hijau)}.chip.tunggu{background:#fdf0dc;color:var(--kuning)}.chip.acc{background:#e8eeff;color:var(--biru)}
.aksi{display:flex;gap:6px}
.kosong{text-align:center;padding:48px;color:var(--redup)}
.hal{display:flex;justify-content:flex-end;gap:8px;padding:12px 16px}
.pesan{background:#e6f5ee;color:var(--hijau);padding:12px 16px;border-radius:8px;margin-bottom:16px}
.pesan.salah{background:#fdecea;color:var(--merah)}
dialog{margin:auto;border:0;border-radius:12px;padding:24px;width:min(760px,94vw);box-shadow:0 24px 60px rgba(15,31,61,.3)}
dialog::backdrop{background:rgba(15,31,61,.55)}
dialog h2{font-size:18px;margin:0 0 16px}
dialog p{margin-top:20px;display:flex;gap:8px;justify-content:flex-end}
.grid{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr))}
label{display:flex;flex-direction:column;gap:5px;font-weight:600;font-size:13px}
.penuh{grid-column:1/-1}.cek{display:flex;flex-wrap:wrap;gap:14px}.cek label{flex-direction:row;align-items:center;font-weight:400}
.warn{color:var(--kuning);font-weight:600}
@media(max-width:800px){.sidebar{position:static!important;width:100%!important;height:auto!important}main.isi{margin-left:0;padding:16px}}
</style>
</head>
<body>
@include('template.sidebar')

<main class="isi">
    <div class="kepala">
        <div>
            <h1>Booking container</h1>
            <div class="sub">Jadwal stuffing, keberangkatan, dan persetujuan muatan</div>
        </div>
        <button class="utama" onclick="buka()">Tambah booking</button>
    </div>

    @if(session('ok'))<div class="pesan">{{ session('ok') }}</div>@endif

    <section class="stat">
        <div>Total booking<b>{{ number_format($ringkas['total'],0,',','.') }}</b></div>
        <div>Total muatan (ctn)<b>{{ number_format($ringkas['ctn'],0,',','.') }}</b></div>
        <div>Stuffing 7 hari ke depan<b>{{ $ringkas['minggu'] }}</b></div>
        <div class="{{ $ringkas['tunggu'] ? 'perlu' : '' }}">Menunggu ACC<b>{{ $ringkas['tunggu'] }}</b></div>
    </section>

    <section class="panel">
        <form method="GET" class="cari">
            <input name="q" value="{{ request('q') }}" placeholder="Cari no. book, customer, kapal, ekspedisi" aria-label="Cari booking">
            <button class="utama">Cari</button>
            @if(request('q'))<a class="tbl" href="{{ route('sales.booking.index') }}">Reset</a>@endif
        </form>
        <div class="geser">
        <table>
            <thead><tr><th>No. book</th><th>Customer</th><th>Muatan</th><th>Stuffing</th><th>Berangkat</th><th>Tiba</th><th>Kapal</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($list as $r)
                @php $tunggu = $r->luar && !$r->acc_at; @endphp
                <tr>
                    <td><b>{{ $r->no_book }}</b></td>
                    <td>{!! nl2br(e($r->nama_cust)) !!}<br><small>{{ $r->jumlah_bongkaran }} bongkaran</small></td>
                    <td class="angka"><b>{{ number_format($r->kuantiti,0,',','.') }} ctn</b><br><small>{{ $r->jumlah_unit }}x {{ $r->kapasitas }}, {{ $r->jenis_container }} {{ $r->suhu }}</small></td>
                    <td class="angka">{{ date('d-m-Y', strtotime($r->tgl_stuffing)) }} {{ $r->via_stuffing }}<br><small>{{ implode(' + ', $r->loading) }}</small></td>
                    <td class="angka">{{ $r->etd ? date('d-m-Y', strtotime($r->etd)) : '-' }}</td>
                    <td class="angka">{{ $r->eta ? date('d-m-Y', strtotime($r->eta)) : '-' }}</td>
                    <td>{{ $r->kapal ?: '-' }}<br><small>{{ $r->ekspedisi }}</small></td>
                    <td>
                        @if($tunggu)<span class="chip tunggu">Menunggu ACC</span><br><small>batas {{ $r->min }}-{{ $r->max }}</small>
                        @elseif($r->luar)<span class="chip acc">Sudah di-ACC</span>
                        @else<span class="chip ok">Sesuai batas</span>@endif
                    </td>
                    <td>
                        <div class="aksi">
                            @if($tunggu && $bisaAcc)
                                <form method="POST" action="{{ route('sales.booking.acc', $r->id) }}">@csrf<button class="utama">ACC</button></form>
                            @endif
                            <button type="button" data-row='@json($r)' onclick="buka(JSON.parse(this.dataset.row))">Edit</button>
                            <form method="POST" action="{{ route('sales.booking.destroy', $r->id) }}" onsubmit="return confirm('Hapus booking ini?')">@csrf @method('DELETE')<button class="bahaya">Hapus</button></form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="kosong">Belum ada booking yang cocok. Klik "Tambah booking" untuk membuat yang baru.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
        <div class="hal">
            @if($list->previousPageUrl())<a class="tbl" href="{{ $list->previousPageUrl() }}">Sebelumnya</a>@endif
            @if($list->hasMorePages())<a class="tbl" href="{{ $list->nextPageUrl() }}">Berikutnya</a>@endif
        </div>
    </section>
</main>

<dialog id="dlg">
<form method="POST" id="f">
    @csrf
    <input type="hidden" name="_method" value="POST">
    <input type="hidden" name="_id">
    <input type="hidden" name="no_auto" value="{{ $noBerikut }}">
    <h2 id="judul"></h2>
    @if($errors->any())<div class="pesan salah">{!! implode('<br>', array_map('e', $errors->all())) !!}</div>@endif
    <div class="grid">
        <label>No. book<input name="no_book" required></label>
        <label>Jenis container<select name="jenis_container">@foreach(\App\Http\Controllers\Sales\BookingContainerController::JENIS as $j)<option>{{ $j }}</option>@endforeach</select></label>
        <label class="penuh">Nama customer (satu per baris)<textarea name="nama_cust" rows="2" required></textarea></label>
        <label>Kuantiti (ctn)<input type="number" name="kuantiti" min="1" required></label>
        <label>Jumlah unit<input type="number" name="jumlah_unit" min="1" value="1" required></label>
        <label>Kapasitas<select name="kapasitas">@foreach(array_keys(\App\Http\Controllers\Sales\BookingContainerController::BATAS) as $k)<option>{{ $k }}</option>@endforeach</select></label>
        <div class="penuh" id="info" aria-live="polite"></div>
        <label>Jumlah bongkaran<input type="number" name="jumlah_bongkaran" min="1" value="1" required></label>
        <label>Tanggal stuffing<input type="date" name="tgl_stuffing" required></label>
        <label>Via<input name="via_stuffing" placeholder="JKT"></label>
        <label>Estimasi berangkat<input type="date" name="etd"></label>
        <label>Estimasi tiba<input type="date" name="eta"></label>
        <label>Kapal<input name="kapal"></label>
        <label>Ekspedisi<input name="ekspedisi"></label>
        <label>Suhu<input name="suhu" placeholder="chiller+0"></label>
        <div class="penuh cek">Loading:
            @foreach(\App\Http\Controllers\Sales\BookingContainerController::LOADING as $g)
                <label><input type="checkbox" name="loading[]" value="{{ $g }}">{{ $g }}</label>
            @endforeach
        </div>
        <label class="penuh">Note<textarea name="note" rows="2" placeholder="Mis. majukan stuffing jika ada jadwal lebih dekat"></textarea></label>
    </div>
    <p><button class="utama">Simpan booking</button> <button type="button" onclick="dlg.close()">Batal</button></p>
</form>
</dialog>

<script>
const BATAS = @json(\App\Http\Controllers\Sales\BookingContainerController::BATAS);
const URL_STORE = @json(route('sales.booking.store'));
const dlg = document.getElementById('dlg'), f = document.getElementById('f');
const el = n => f.elements.namedItem(n);

function buka(row) {
    f.reset();
    const id = row ? (row.id || row._id) : '';
    f.action = id ? URL_STORE + '/' + id : URL_STORE;
    el('_method').value = id ? 'PUT' : 'POST';
    el('_id').value = id || '';
    document.getElementById('judul').textContent = id ? 'Edit booking' : 'Tambah booking';
    if (row) {
        ['no_book','nama_cust','jenis_container','kuantiti','jumlah_unit','kapasitas','jumlah_bongkaran',
         'tgl_stuffing','via_stuffing','etd','eta','kapal','ekspedisi','suhu','note']
            .forEach(n => { if (row[n] != null) el(n).value = row[n]; });
        f.querySelectorAll('[name="loading[]"]').forEach(c => c.checked = (row.loading || []).includes(c.value));
    }
    if (!row) el('no_book').value = el('no_auto').defaultValue;
    cek();
    dlg.showModal();
}

function cek() {
    const [min, max] = BATAS[el('kapasitas').value].map(v => v * (+el('jumlah_unit').value || 1));
    const q = +el('kuantiti').value, luar = q && (q < min || q > max);
    const info = document.getElementById('info');
    info.className = 'penuh ' + (luar ? 'warn' : '');
    info.textContent = 'Batas ' + min + '-' + max + ' ctn.' + (luar ? ' Di luar batas, perlu ACC.' : '');
}
f.addEventListener('input', cek);

@if($errors->any())
    buka(@json(old()));
@endif
</script>
</body>
</html>