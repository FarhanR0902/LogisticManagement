<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ApproveDocumentController extends Controller
{
    /** Urutannya harus sama dengan urutan kolom tabel */
    private const KOLOM_FILTER = [
        'id', 'tgl_pengajuan', 'no_so', 'pic_admin', 'dist_channel', 'pic_planner',
        'no_do', 'file_name', 'status', 'tgl_upload', 'updated_at',
    ];

    private function role(): string
    {
        return strtolower(trim((string) auth()->user()->role));
    }

    private function hanyaPlanner(): void
    {
        abort_unless($this->role() === 'planner', 403, 'Hanya planner.');
    }

    /** Channel pembatas untuk admin & sales; string kosong = tanpa batas */
    private function batasChannel(): string
    {
        return in_array($this->role(), ['admin', 'sales'], true)
            ? trim((string) auth()->user()->dist_channel)
            : '';
    }

    private function filterChannel($q)
    {
        $ch = $this->batasChannel();

        if ($ch !== '') {
            strtoupper($ch) === 'MT'
                ? $q->where('dist_channel', 'like', 'MT -%')
                : $q->where('dist_channel', $ch);
        }

        return $q;
    }

    private function query()
    {
        return $this->filterChannel(DB::table('approve_document'));
    }

    /** Daftar nama planner dari kolom planner di logistik_pengiriman */
    private function daftarPlanner()
    {
        return DB::table('logistik_pengiriman')
            ->whereNotNull('planner')
            ->selectRaw('TRIM(planner) AS planner')
            ->distinct()
            ->orderBy('planner')
            ->pluck('planner')
            ->filter()
            ->values();
    }

    /** Filter dari baris header tabel (bisa pilih banyak) */
    private function filterKolom($q, array $f): void
    {
        foreach (self::KOLOM_FILTER as $kolom) {
            $nilai = array_filter((array) ($f[$kolom] ?? []), fn ($v) => is_string($v) && $v !== '');

            if ($nilai) {
                $q->whereIn(DB::raw($this->ekspresi($kolom)), array_values($nilai));
            }
        }
    }

    /** Kolom tanggal difilter per hari, jamnya diabaikan */
    private function ekspresi(string $kolom): string
    {
        return in_array($kolom, ['tgl_pengajuan', 'tgl_upload', 'updated_at'], true)
            ? "DATE({$kolom})"
            : $kolom;
    }

    /** Isi pilihan tiap filter, sesuai data yang boleh dilihat user */
    private function opsiFilter(): array
    {
        $opsi = [];

        foreach (self::KOLOM_FILTER as $kolom) {
            $opsi[$kolom] = $this->query()
                ->selectRaw($this->ekspresi($kolom) . ' AS v')
                ->distinct()
                ->orderBy('v')
                ->pluck('v')
                ->filter(fn ($v) => $v !== null && $v !== '')
                ->values();
        }

        return $opsi;
    }

    private function cari($id)
    {
        $r = $this->query()->where('id', $id)->first();
        abort_unless($r, 404);

        return $r;
    }

    public function index(Request $request)
    {
        $role  = $this->role();
        $total = $this->query()->count();
        $done  = $this->query()->where('status', 'SELESAI')->count();

        $edit = $request->filled('edit') && $role === 'admin'
            ? $this->cari($request->edit)
            : null;

        $rows = $this->query()
            ->when($request->status === 'done', fn ($q) => $q->where('status', 'SELESAI'))
            ->when($request->status === 'pending', fn ($q) => $q->where(fn ($w) => $w
                ->where('status', '!=', 'SELESAI')
                ->orWhereNull('status')))
            ->tap(fn ($q) => $this->filterKolom($q, (array) $request->input('f', [])))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $channels = $this->filterChannel(DB::table('tujuanfillterr'))
            ->whereNotNull('dist_channel')
            ->distinct()
            ->orderBy('dist_channel')
            ->pluck('dist_channel');

        return view('approve_document.index', [
            'rows' => $rows,
            'edit' => $edit,
            'total' => $total,
            'done' => $done,
            'pending' => $total - $done,
            'role' => $role,
            'channels' => $channels,
            'opsi' => $this->opsiFilter(),
            'planners' => $this->daftarPlanner(),
        ]);
    }

    /** Tambah (tanpa $id) atau edit (dengan $id), khusus admin */
    public function simpan(Request $request, $id = null)
    {
        abort_unless($this->role() === 'admin', 403, 'Hanya admin.');

        $r = $id ? $this->cari($id) : null;

        $ch = $this->batasChannel();
        if ($ch !== '' && strtoupper($ch) !== 'MT') {
            $request->merge(['dist_channel' => $ch]);
        }

        $rules = [
            'no_so' => ['required', 'string', 'max:50',
                Rule::unique('approve_document', 'no_so')->ignore($r?->id)],
            'pic_admin' => 'required|string|max:100',
            'dist_channel' => ['required', 'string', 'max:100'],
            // hanya planner dari logistik_pengiriman (nilai lama tetap diterima saat edit)
            'pic_planner' => ['nullable', 'string', 'max:100', Rule::in(
                $this->daftarPlanner()->push($r?->pic_planner)->filter()->all()
            )],
        ];

        if (strtoupper($ch) === 'MT') {
            $rules['dist_channel'][] = 'regex:/^MT -/i';
        }

        $data = $request->validate($rules, [
            'no_so.unique' => 'No SO ' . $request->input('no_so') . ' sudah ada di daftar, cek tabel sebelum input lagi.',
        ]);
        $data['updated_at'] = now();

        if ($r) {
            DB::table('approve_document')->where('id', $r->id)->update($data);
        } else {
            DB::table('approve_document')->insert($data + [
                'tgl_pengajuan' => now(),
                'status' => 'MENUNGGU',
            ]);
        }

        return redirect()->route('do.index')->with('ok', 'Data tersimpan.');
    }

    /** Simpan No DO (autosave), sekaligus upload / ganti PDF kalau ada file (planner) */
    public function upload(Request $request, $id)
    {
        $this->hanyaPlanner();
        $r = $this->cari($id);

        $v = $request->validate([
            'no_do' => 'required|string|max:50',
            'file'  => 'nullable|file|mimes:pdf|max:5120',
        ]);

        $data = [
            'no_do' => $v['no_do'],
            'pic_planner' => auth()->user()->name,
            'updated_at' => now(),
        ];

        if ($file = $request->file('file')) {
            $data['file_path'] = $file->store('approve_document', 'local');
            $data['file_name'] = mb_substr($file->getClientOriginalName(), -200);
            $data['tgl_upload'] = now();
            $data['status'] = 'SELESAI';
        } elseif (! $r->file_path) {
            $data['status'] = 'DIKERJAKAN';
        }

        DB::table('approve_document')->where('id', $r->id)->update($data);

        if (isset($data['file_path']) && $r->file_path) {
            Storage::disk('local')->delete($r->file_path);
        }

        // request dari autosave: balas JSON, halaman tidak reload
        if ($request->expectsJson()) {
            return response()->json([
                'status' => $data['status'] ?? $r->status,
                'pic_planner' => $data['pic_planner'],
                'updated_at' => $data['updated_at']->format('d-m-Y H:i'),
            ]);
        }

        return back()->with('ok', 'Data tersimpan.');
    }

    public function hapusFile($id)
    {
        $this->hanyaPlanner();
        $r = $this->cari($id);

        DB::table('approve_document')->where('id', $r->id)->update([
            'file_path' => null,
            'file_name' => null,
            'tgl_upload' => null,
            'status' => 'DIKERJAKAN',
            'pic_planner' => auth()->user()->name,
            'updated_at' => now(),
        ]);

        if ($r->file_path) {
            Storage::disk('local')->delete($r->file_path);
        }

        return back()->with('ok', 'File dihapus.');
    }

    public function download($id)
    {
        $r = $this->cari($id);
        abort_unless($r->file_path && Storage::disk('local')->exists($r->file_path), 404);

        return Storage::disk('local')->download($r->file_path, $r->file_name ?: 'dokumen.pdf');
    }
}