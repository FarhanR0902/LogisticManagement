{{-- Tombol "Cek Perubahan": hanya membaca, TIDAK mengubah data --}}
<div class="card mb-3">
    <div class="card-body">
        <form id="formCek" enctype="multipart/form-data">
            @csrf
            <div class="d-flex gap-2 align-items-center">
                <input type="file" name="file" accept=".xlsx,.xls,.csv" class="form-control" required>
                <button type="submit" class="btn btn-warning text-nowrap" id="btnCek">
                    🔍 Cek Perubahan (tanpa update)
                </button>
            </div>
        </form>

        <div id="hasilCek" class="mt-3"></div>
    </div>
</div>

<script>
(function () {
    const form = document.getElementById('formCek');
    const out  = document.getElementById('hasilCek');
    const btn  = document.getElementById('btnCek');

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        btn.disabled = true;
        out.innerHTML = 'Memeriksa...';

        try {
            const res = await fetch("{{ route('spvplanner.cek-perubahan') }}", {
                method: 'POST',
                body: new FormData(form),
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            if (!res.ok) throw new Error('HTTP ' + res.status);
            const d = await res.json();

            let html = `<div class="mb-2">
                Baris Excel: <b>${d.baris_excel}</b> |
                Grup dicek: <b>${d.grup_dicek}</b> |
                Sudah sama: <b class="text-success">${d.grup_sama}</b> |
                Kolom beda: <b class="text-danger">${d.total_beda}</b> |
                Tidak ada di DB: <b>${d.tidak_ditemukan}</b>
            </div>`;

            if (d.total_beda === 0) {
                html += '<div class="alert alert-success">Tidak ada yang berbeda. Update tidak akan mengubah apa pun.</div>';
            } else {
                html += `<div class="table-responsive"><table class="table table-sm table-bordered">
                    <thead><tr>
                        <th>Level</th><th>No Shipment</th><th>Tujuan</th><th>Kolom</th>
                        <th>Di Web (DB)</th><th>Di Excel</th><th>Baris DB berubah</th><th>Baris Excel</th>
                    </tr></thead><tbody>`;

                d.beda.forEach(x => {
                    html += `<tr>
                        <td>${esc(x.level)}</td>
                        <td>${esc(x.no_shipment)}</td>
                        <td>${esc(x.tujuan ?? '-')}</td>
                        <td><b>${esc(x.kolom)}</b></td>
                        <td class="text-danger">${esc(x.nilai_db)}</td>
                        <td class="text-success">${esc(x.nilai_excel)}</td>
                        <td>${esc(x.baris_db)}</td>
                        <td>${esc(x.baris_excel)}</td>
                    </tr>`;
                });

                html += '</tbody></table></div>';
            }

            if (d.not_found.length) {
                html += '<p class="mt-2"><b>Tidak ditemukan di DB:</b></p><ul>' +
                    d.not_found.map(x =>
                        `<li>${esc(x.level)}: ${esc(x.no_shipment)}${x.tujuan ? ' - ' + esc(x.tujuan) : ''}</li>`
                    ).join('') + '</ul>';
            }

            out.innerHTML = html;
        } catch (err) {
            out.innerHTML = '<div class="alert alert-danger">Gagal memeriksa file: ' + esc(err.message) + '</div>';
        } finally {
            btn.disabled = false;
        }
    });
})();
</script>