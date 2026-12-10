<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use App\Models\LaporanAkhir;
use App\Models\Siswa;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Models\Penilaian;
use App\Models\PenilaianDetail;
use App\Models\KriteriaPenilaian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PembimbingEvaluasiController extends PembimbingBaseController
{
    /**
     * Menampilkan daftar penilaian dan form evaluasi siswa
     */
    public function evaluasiSiswa(Request $request)
    {
        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        $search = $request->input('search');

        $query = Siswa::where('id_pembimbing', $pembimbing->id_pembimbing)
            ->with([
                'laporanAkhir',
                'penilaians' => function ($q) {
                    $q->where('pemberi_nilai', 'Dosen Pembimbing')
                      ->with('penilaianDetails.kriteria')
                      ->orderBy('updated_at', 'desc');
                },
            ]);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('nisn', 'like', "%{$search}%")
                  ->orWhere('sekolah', 'like', "%{$search}%")
                  ->orWhere('perusahaan', 'like', "%{$search}%");
            });
        }

        $allSiswas = $query->orderBy('nama', 'asc')->get();

        $siswasPending = $allSiswas->filter(function ($s) {
            return !$s->penilaians->where('pemberi_nilai', 'Dosen Pembimbing')->first();
        });

        $siswasDone = $allSiswas->filter(function ($s) {
            return $s->penilaians->where('pemberi_nilai', 'Dosen Pembimbing')->first();
        });

        $kriteriaKustom = $this->ensureKriteriaExists($pembimbing->id_pembimbing);
        $kriteria = $kriteriaKustom;

        $statusLaporan = $request->input('status_laporan', 'semua');
        if (!in_array($statusLaporan, ['semua', 'pending', 'approved', 'rejected'], true)) {
            $statusLaporan = 'semua';
        }

        $activeTab = $request->input('tab', 'pending');
        if (!in_array($activeTab, ['pending', 'laporan', 'history', 'kriteria'], true)) {
            $activeTab = $request->filled('status_laporan') ? 'laporan' : 'pending';
        }

        $laporanAkhirs = LaporanAkhir::whereHas('siswa', function ($q) use ($pembimbing) {
                $q->where('id_pembimbing', $pembimbing->id_pembimbing);
            })
            ->with(['siswa', 'pemeriksa:id_pembimbing,nama'])
            ->when($statusLaporan !== 'semua', function ($q) use ($statusLaporan) {
                $q->where('status', $statusLaporan);
            })
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 WHEN status = 'rejected' THEN 1 ELSE 2 END")
            ->orderBy('created_at', 'desc')
            ->get();

        $pendingLaporanCount = LaporanAkhir::where('status', 'pending')
            ->whereHas('siswa', fn ($q) => $q->where('id_pembimbing', $pembimbing->id_pembimbing))
            ->count();

        return view('pembimbing.penilaianSiswa', compact(
            'pembimbing', 'siswasPending', 'siswasDone',
            'kriteria', 'kriteriaKustom', 'search',
            'laporanAkhirs', 'statusLaporan', 'pendingLaporanCount', 'activeTab'
        ));
    }

    /**
     * Pratinjau file Laporan Akhir siswa binaan.
     */
    public function previewLaporan($id)
    {
        $pembimbing = $this->pastikanPembimbing();
        $laporan = LaporanAkhir::with('siswa')->findOrFail($id);

        if (! $laporan->siswa || $laporan->siswa->id_pembimbing !== $pembimbing->id_pembimbing) {
            abort(403, 'Akses ditolak.');
        }

        $path = Storage::disk('public')->path($laporan->file);
        if (! file_exists($path)) {
            abort(404, 'File laporan akhir tidak ditemukan.');
        }

        return response()->file($path);
    }

    /**
     * Setujui atau minta revisi Laporan Akhir siswa dari menu Penilaian.
     */
    public function verifikasiLaporan(Request $request, $id)
    {
        $pembimbing = $this->pastikanPembimbing();

        $data = $request->validate([
            'action' => 'required|in:approve,reject',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $laporan = LaporanAkhir::with('siswa')->findOrFail($id);
        if (! $laporan->siswa || $laporan->siswa->id_pembimbing !== $pembimbing->id_pembimbing) {
            return redirect()->back()->with('error', 'Akses ditolak.');
        }

        $statusFilter = $request->input('status_laporan', 'semua');

        if ($data['action'] === 'reject') {
            $catatan = trim((string) ($data['catatan'] ?? ''));
            if ($catatan === '') {
                return redirect()->route('pembimbing.evaluasi', ['tab' => 'laporan', 'status_laporan' => $statusFilter])
                    ->with('error', 'Alasan/catatan revisi wajib diisi saat meminta revisi laporan.');
            }

            $laporan->update([
                'status' => 'rejected',
                'catatan' => $catatan,
                'diperiksa_oleh' => $pembimbing->id_pembimbing,
                'diperiksa_pada' => now(),
            ]);

            return redirect()->route('pembimbing.evaluasi', ['tab' => 'laporan', 'status_laporan' => $statusFilter])
                ->with('success', "Laporan akhir {$laporan->siswa->nama} ditandai perlu revisi.");
        }

        $laporan->update([
            'status' => 'approved',
            'catatan' => trim((string) ($data['catatan'] ?? '')) !== '' ? trim((string) $data['catatan']) : $laporan->catatan,
            'diperiksa_oleh' => $pembimbing->id_pembimbing,
            'diperiksa_pada' => now(),
        ]);

        return redirect()->route('pembimbing.evaluasi', ['tab' => 'laporan', 'status_laporan' => $statusFilter])
            ->with('success', "Laporan akhir {$laporan->siswa->nama} disetujui. Siswa kini memenuhi syarat laporan untuk Penilaian Akhir & Sertifikat.");
    }

    /**
     * Menampilkan form input evaluasi (mode halaman penuh)
     */
    public function inputEvaluasi($nisn)
    {
        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();

        $siswa = Siswa::where('nisn', $nisn)
            ->where('id_pembimbing', $pembimbing->id_pembimbing)
            ->with('laporanAkhir')
            ->firstOrFail();

        $penilaian = Penilaian::where('nisn', $nisn)
            ->where('pemberi_nilai', 'Dosen Pembimbing')
            ->with('penilaianDetails.kriteria')
            ->orderBy('updated_at', 'desc')
            ->orderBy('id_penilaian', 'desc')
            ->first();

        $kriteriaKustom = $this->ensureKriteriaExists($pembimbing->id_pembimbing);
        $kriteria = $kriteriaKustom;

        return view('pembimbing.penilaianSiswa', compact('pembimbing', 'siswa', 'penilaian', 'kriteria', 'kriteriaKustom'));
    }

    /**
     * Menyimpan data evaluasi/penilaian baru ke database
     */
    public function storeEvaluasi(Request $request)
    {
        $request->validate([
            'nisn' => 'required|exists:siswa,nisn',
            'kategori' => ['required', Rule::in(Penilaian::KATEGORI)],
            // Predikat sertifikat hanya diisi pada penilaian akhir.
            'predikat_nilai' => ['nullable', 'required_if:kategori,'.Penilaian::KATEGORI_AKHIR, Rule::in(array_keys(Penilaian::PREDIKAT))],
            'komentar' => 'nullable|string',
            'saran' => 'nullable|string',
            'scores' => 'required|array',
            'scores.*' => 'required|numeric|min:0|max:100',
        ], [
            'predikat_nilai.required_if' => 'Predikat sertifikat wajib dipilih untuk Penilaian Akhir Magang.',
            'scores.required' => 'Belum ada nilai. Tambahkan kriteria penilaian terlebih dahulu.',
        ]);

        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();

        $siswa = Siswa::where('nisn', $request->nisn)
            ->where('id_pembimbing', $pembimbing->id_pembimbing)
            ->with('laporanAkhir')
            ->first();

        if (!$siswa) {
            return redirect()->back()->with('error', 'Akses ditolak.');
        }

        if ($request->kategori === Penilaian::KATEGORI_AKHIR && ! $siswa->laporanDisetujui()) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Penilaian Akhir Magang baru dapat disimpan setelah Laporan Akhir Magang siswa disetujui pada menu Persetujuan.');
        }

        DB::transaction(function () use ($request, $siswa) {
            // Menyimpan ulang kategori yang sama memperbarui data lama, bukan menambah data baru.
            $penilaian = Penilaian::where('nisn', $siswa->nisn)
                ->where('pemberi_nilai', Penilaian::PEMBIMBING)
                ->where('kategori', $request->kategori)
                ->latest('updated_at')->latest('id_penilaian')
                ->first()
                ?? new Penilaian(['nisn' => $siswa->nisn, 'pemberi_nilai' => Penilaian::PEMBIMBING, 'kategori' => $request->kategori]);

            $penilaian->fill([
                'rata_rata' => collect($request->scores)->avg(), // disempurnakan setelah detail tersimpan
                'komentar' => $request->komentar,
                'saran' => $request->saran,
            ]);
            $penilaian->updated_at = now();
            $penilaian->save();

            $penilaian->penilaianDetails()->delete();
            foreach ($request->scores as $kriteriaId => $score) {
                PenilaianDetail::create([
                    'id_penilaian' => $penilaian->id_penilaian,
                    'id_kriteria' => $kriteriaId,
                    'skor' => $score
                ]);
            }

            // Angka yang sama dipakai di daftar, lembar PDF, halaman peserta, dan sertifikat.
            $penilaian->update([
                'rata_rata' => Penilaian::hitungKumulatif($penilaian->penilaianDetails()->with('kriteria')->get()),
            ]);

            if ($request->kategori === Penilaian::KATEGORI_AKHIR) {
                $siswa->update(['predikat_nilai' => $request->predikat_nilai]);
            }
        });

        return redirect()->route('pembimbing.evaluasi')->with('success', 'Penilaian berhasil disimpan.');
    }

    /**
     * Menampilkan halaman manajemen kriteria penilaian.
     */
    public function kriteriaPenilaian()
    {
        // Kriteria dikelola dari halaman Penilaian; alamat ini dipertahankan untuk tautan lama.
        return redirect()->route('pembimbing.evaluasi');
    }

    /**
     * Menyimpan kriteria penilaian baru.
     */
    public function storeKriteria(Request $request)
    {
        $request->validate([
            'nama_kriteria' => 'required|string|max:255',
            'tipe' => 'required|in:sikap_kerja,kompetensi_keahlian',
            'urutan' => 'nullable|integer',
        ]);

        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        $supervisorId = (string) $pembimbing->id_pembimbing;

        KriteriaPenilaian::create([
            'nama_kriteria' => $request->nama_kriteria,
            'tipe' => $request->tipe,
            'urutan' => $request->urutan ?? 0,
            'id_pembimbing' => $supervisorId,
        ]);

        return redirect()->back()->with('success', 'Kriteria penilaian berhasil ditambahkan.');
    }

    /**
     * Memperbarui kriteria penilaian.
     */
    public function updateKriteria(Request $request, $id)
    {
        $request->validate([
            'nama_kriteria' => 'required|string|max:255',
            'tipe' => 'required|in:sikap_kerja,kompetensi_keahlian',
            'urutan' => 'nullable|integer',
        ]);

        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        $supervisorId = (string) $pembimbing->id_pembimbing;
        $kriteria = KriteriaPenilaian::where('id_kriteria', $id)
            ->where('id_pembimbing', $supervisorId)
            ->firstOrFail();

        $kriteria->update([
            'nama_kriteria' => $request->nama_kriteria,
            'tipe' => $request->tipe,
            'urutan' => $request->urutan ?? 0,
        ]);

        return redirect()->back()->with('success', 'Kriteria penilaian berhasil diperbarui.');
    }

    /**
     * Menghapus kriteria penilaian.
     */
    public function destroyKriteria($id)
    {
        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        $supervisorId = (string) $pembimbing->id_pembimbing;
        $kriteria = KriteriaPenilaian::where('id_kriteria', $id)
            ->where('id_pembimbing', $supervisorId)
            ->firstOrFail();

        $kriteria->delete();

        return redirect()->back()->with('success', 'Kriteria penilaian berhasil dihapus.');
    }
}
