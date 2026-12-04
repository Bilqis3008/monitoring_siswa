<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\Absensi;
use App\Models\Logbook;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class PembimbingSiswaController extends PembimbingBaseController
{
    /**
     * Menampilkan daftar siswa binaan yang dibimbing oleh pembimbing login.
     */
    public function daftarSiswa(Request $request)
    {
        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        $search     = $request->input('search');
        $periodeId  = $request->input('periode');
        $today      = Carbon::now()->toDateString();

        $query = Siswa::where('id_pembimbing', $pembimbing->id_pembimbing);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nisn', 'like', "%{$search}%")
                    ->orWhere('perusahaan', 'like', "%{$search}%");
            });
        }

        $allSiswas = $query->with([
            'guru', 'pembimbing', 'tahunAjaran',
            'absensis' => fn($q) => $q->whereDate('tanggal', $today),
            'penilaians' => fn($q) => $q->where('pemberi_nilai', 'Dosen Pembimbing'),
            'modulSiswas.modul',
        ])->orderBy('nama', 'asc')->get();

        foreach ($allSiswas as $s) {
            $s->progress_percent = $this->calculateProgress($s);
            $s->absen_hari_ini = $s->absensis->first();
        }

        $siswasActive = $allSiswas->filter(function($s) use ($today) {
            $rawStatus = $s->getRawOriginal('status');
            $isExplicitlySelesai = $rawStatus === 'selesai' || ($s->penilaians->isNotEmpty() && $s->tgl_selesai_magang && $s->tgl_selesai_magang < $today);
            return !$isExplicitlySelesai;
        });
        
        $siswasHistory = $allSiswas->filter(function ($s) use ($periodeId, $today) {
            $rawStatus = $s->getRawOriginal('status');
            $isExplicitlySelesai = $rawStatus === 'selesai' || ($s->penilaians->isNotEmpty() && $s->tgl_selesai_magang && $s->tgl_selesai_magang < $today);
            if (!$isExplicitlySelesai) return false;
            return !$periodeId || (string)$s->id_tahun_ajaran === (string)$periodeId;
        });

        $periodeOptions = TahunAjaran::whereHas('siswas', fn($q) => $q->where('id_pembimbing', $pembimbing->id_pembimbing))
            ->orderBy('tgl_mulai', 'desc')->get();

        $daftarModul = \App\Models\ModulPembelajaran::with(['subMateris', 'soals'])->where('id_pembimbing', $pembimbing->id_pembimbing)->get();

        return view('pembimbing.daftarSiswa', compact(
            'pembimbing', 'siswasActive', 'siswasHistory', 'search', 'periodeId', 'periodeOptions', 'daftarModul'
        ));
    }

    /**
     * Menugaskan modul pembelajaran ke siswa tertentu.
     */
    public function assignModul(Request $request, $nisn)
    {
        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        $siswa = Siswa::where('id_pembimbing', $pembimbing->id_pembimbing)->where('nisn', $nisn)->firstOrFail();

        $modulIds  = $request->input('id_modul', []); // array of id_modul
        $tglMulai  = $request->input('tgl_mulai');
        $tglSelesai = $request->input('tgl_selesai');

        if (empty($modulIds)) {
            return back()->with('warning', 'Pilih minimal satu modul pembelajaran.');
        }

        foreach ($modulIds as $mId) {
            $existing = \App\Models\ModulSiswa::where('nisn', $siswa->nisn)->where('id_modul', $mId)->first();
            if ($existing) {
                $existing->update([
                    'tgl_mulai'   => $tglMulai  ?: $existing->tgl_mulai,
                    'tgl_selesai' => $tglSelesai ?: $existing->tgl_selesai,
                ]);
            } else {
                \App\Models\ModulSiswa::create([
                    'nisn'          => $siswa->nisn,
                    'id_modul'      => $mId,
                    'id_pembimbing' => $pembimbing->id_pembimbing,
                    'tgl_mulai'     => $tglMulai ?: null,
                    'tgl_selesai'   => $tglSelesai ?: null,
                ]);
            }
        }

        return back()->with('success', "Modul pembelajaran berhasil ditugaskan untuk siswa {$siswa->nama}.");
    }

    /**
     * Sinkronisasi checklist modul pembelajaran siswa (tambah modul baru dicentang, hapus yang di-uncheck).
     */
    public function syncModulSiswa(Request $request, $nisn)
    {
        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        $siswa = Siswa::where('id_pembimbing', $pembimbing->id_pembimbing)->where('nisn', $nisn)->firstOrFail();

        $request->validate([
            'tgl_mulai' => 'nullable|date',
            'tgl_selesai' => 'nullable|date',
            'jadwal' => 'nullable|array',
            'jadwal.*.tgl_mulai' => 'nullable|date',
            'jadwal.*.tgl_selesai' => 'nullable|date',
        ]);

        $selectedModulIds = array_map('intval', $request->input('id_modul', []));
        $tglMulai = $request->input('tgl_mulai') ?: null;
        $tglSelesai = $request->input('tgl_selesai') ?: null;
        $jadwal = $request->input('jadwal', []);

        foreach ($selectedModulIds as $mId) {
            $modMulai = !empty($jadwal[$mId]['tgl_mulai']) ? $jadwal[$mId]['tgl_mulai'] : $tglMulai;
            $modSelesai = !empty($jadwal[$mId]['tgl_selesai']) ? $jadwal[$mId]['tgl_selesai'] : $tglSelesai;
            if ($modMulai && $modSelesai && $modSelesai < $modMulai) {
                return back()->with('warning', 'Tanggal selesai akses modul tidak boleh lebih awal dari tanggal mulai akses.');
            }
        }

        // Modul-modul yang saat ini sudah ditugaskan ke siswa ini
        $currentModulSiswas = \App\Models\ModulSiswa::where('nisn', $siswa->nisn)->get();
        $currentModulIds = $currentModulSiswas->pluck('id_modul')->map(fn($id) => (int)$id)->toArray();

        // 1. Modul yang di-uncheck: Hapus dari siswa
        $toRemove = array_diff($currentModulIds, $selectedModulIds);
        if (!empty($toRemove)) {
            \App\Models\ModulSiswa::where('nisn', $siswa->nisn)->whereIn('id_modul', $toRemove)->delete();
        }

        // 2. Modul yang baru dicentang: Tambahkan ke siswa beserta jadwal aksesnya
        $toAdd = array_diff($selectedModulIds, $currentModulIds);
        foreach ($toAdd as $mId) {
            $modMulai = !empty($jadwal[$mId]['tgl_mulai']) ? $jadwal[$mId]['tgl_mulai'] : $tglMulai;
            $modSelesai = !empty($jadwal[$mId]['tgl_selesai']) ? $jadwal[$mId]['tgl_selesai'] : $tglSelesai;
            \App\Models\ModulSiswa::create([
                'nisn' => $siswa->nisn,
                'id_modul' => $mId,
                'id_pembimbing' => $pembimbing->id_pembimbing,
                'tgl_mulai' => $modMulai,
                'tgl_selesai' => $modSelesai,
            ]);
        }

        // 3. Modul yang tetap tercentang: Simpan jadwal akses per modul (atau global jika diisi)
        $toKeep = array_intersect($selectedModulIds, $currentModulIds);
        foreach ($toKeep as $mId) {
            $existing = $currentModulSiswas->firstWhere('id_modul', $mId);
            if (!$existing) {
                continue;
            }
            if (array_key_exists($mId, $jadwal)) {
                $existing->update([
                    'tgl_mulai' => !empty($jadwal[$mId]['tgl_mulai']) ? $jadwal[$mId]['tgl_mulai'] : null,
                    'tgl_selesai' => !empty($jadwal[$mId]['tgl_selesai']) ? $jadwal[$mId]['tgl_selesai'] : null,
                ]);
            } elseif ($tglMulai || $tglSelesai) {
                $existing->update([
                    'tgl_mulai' => $tglMulai ?: $existing->tgl_mulai,
                    'tgl_selesai' => $tglSelesai ?: $existing->tgl_selesai,
                ]);
            }
        }

        return back()->with('success', "Penugasan modul pembelajaran untuk siswa {$siswa->nama} berhasil diperbarui.");
    }

    /**
     * Memperbarui / merevisi penugasan modul siswa.
     */
    public function updateModulSiswa(Request $request, $id_modul_siswa)
    {
        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        $modulSiswa = \App\Models\ModulSiswa::where('id_modul_siswa', $id_modul_siswa)
            ->where('id_pembimbing', $pembimbing->id_pembimbing)
            ->firstOrFail();

        $request->validate([
            'tgl_mulai' => 'required|date',
            'tgl_selesai' => 'required|date|after_or_equal:tgl_mulai',
        ]);

        $updateData = [
            'tgl_mulai' => $request->input('tgl_mulai'),
            'tgl_selesai' => $request->input('tgl_selesai'),
        ];

        // Jika pembimbing memilih untuk mereset kuis siswa (beri kesempatan revisi / ulang)
        if ($request->input('reset_kuis') == '1') {
            $updateData['kuis_selesai'] = false;
            $updateData['nilai_kuis'] = null;
            $updateData['kuis_dimulai_pada'] = null;
            $updateData['kuis_selesai_pada'] = null;
        }

        $modulSiswa->update($updateData);

        if ($request->input('reset_kuis') == '1') {
            $modulSiswa->subMateriProgress()->update([
                'kuis_selesai' => false,
                'nilai_kuis' => null,
                'kuis_dimulai_pada' => null,
                'kuis_selesai_pada' => null,
            ]);
        }

        return back()->with('success', 'Jadwal dan ketentuan modul berhasil direvisi.');
    }

    /**
     * Membatalkan / menghapus penugasan modul dari siswa.
     */
    public function deleteModulSiswa($id_modul_siswa)
    {
        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        $modulSiswa = \App\Models\ModulSiswa::where('id_modul_siswa', $id_modul_siswa)
            ->where('id_pembimbing', $pembimbing->id_pembimbing)
            ->firstOrFail();

        $modulSiswa->delete();

        return back()->with('success', 'Penugasan modul pembelajaran berhasil dihapus.');
    }

    /**
     * Menampilkan rekap absensi siswa tertentu.
     */
    public function absensiSiswa(Request $request, $nisn)
    {
        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        $siswa = Siswa::where('id_pembimbing', $pembimbing->id_pembimbing)
            ->where('nisn', $nisn)
            ->firstOrFail();

        $statusVerifikasi = $request->input('status_verifikasi');

        // Build full attendance history including dynamic Alpha for missing workdays
        $internStart = $siswa->tgl_mulai_magang ? Carbon::parse($siswa->tgl_mulai_magang)->startOfDay() : null;
        $internEnd   = $siswa->tgl_selesai_magang ? Carbon::parse($siswa->tgl_selesai_magang)->startOfDay() : null;
        $today       = Carbon::now()->startOfDay();

        // Date range: from internship start to today
        $rangeStart = $internStart ?? Carbon::now()->startOfMonth();
        $rangeEnd   = Carbon::now();
        if ($internEnd && $rangeEnd->gt($internEnd)) {
            $rangeEnd = $internEnd->copy();
        }

        // Fetch all DB attendance records within range
        $dbRecords = $siswa->absensis()
            ->whereBetween('tanggal', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
            ->get()
            ->keyBy('tanggal');

        // Build full list: DB records + dynamic Alpha for missing workdays
        $aturan = \App\Services\AturanAbsensi::dariConfig();
        $fullHistory = collect();
        $current = $rangeStart->copy();
        while ($current <= $rangeEnd) {
            $dateStr = $current->toDateString();

            if (isset($dbRecords[$dateStr])) {
                $fullHistory->push($dbRecords[$dateStr]);
            } elseif ($aturan->isHariKerja($current) && $current->lt($today) && $internStart && $current->gte($internStart)) {
                $fullHistory->push((object)[
                    'id_absensi'  => 'dynamic_' . $dateStr,
                    'tanggal'     => $dateStr,
                    'jam_masuk'   => null,
                    'jam_pulang'  => null,
                    'status'      => 'alpa',
                    'verifikasi'  => 'pending',
                    'foto_masuk'  => null,
                    'foto_pulang' => null,
                    'keterangan'  => null,
                    'is_dynamic'  => true,
                ]);
            }
            $current->addDay();
        }

        $fullHistory = $fullHistory->sortByDesc('tanggal')->values();

        if ($statusVerifikasi && in_array($statusVerifikasi, ['pending', 'verified', 'rejected'])) {
            $fullHistory = $fullHistory->filter(function($a) use ($statusVerifikasi) {
                $v = is_object($a) ? ($a->verifikasi ?? 'pending') : ($a['verifikasi'] ?? 'pending');
                return $v === $statusVerifikasi;
            })->values();
        }

        $rekap = [
            'total' => $fullHistory->count(),
            'hadir' => $fullHistory->whereIn('status', ['hadir', 'terlambat'])->count(),
            'izin'  => $fullHistory->where('status', 'izin')->count(),
            'sakit' => $fullHistory->where('status', 'sakit')->count(),
            'alpa'  => $fullHistory->where('status', 'alpa')->count(),
        ];

        $absensis = $fullHistory;

        return view('pembimbing.absensiSiswa', compact('pembimbing', 'siswa', 'absensis', 'rekap', 'statusVerifikasi'));
    }

    /**
     * Memproses validasi absensi (Approve/Reject)
     */
    public function validasiAbsensi(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:verified,rejected',
            'keterangan' => 'nullable|string',
            'siswa_nisn' => 'required_if:is_dynamic,1'
        ]);

        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();

        if (strpos($id, 'dynamic_') === 0) {
            $tanggal = str_replace('dynamic_', '', $id);
            $nisn = $request->siswa_nisn;

            $siswa = Siswa::where('nisn', $nisn)->firstOrFail();
            if ($siswa->id_pembimbing != $pembimbing->id_pembimbing) {
                return redirect()->back()->with('error', 'Akses ditolak.');
            }

            Absensi::create([
                'nisn' => $nisn,
                'tanggal' => $tanggal,
                'status' => 'alpa',
                'verifikasi' => $request->status,
                'keterangan' => $request->keterangan ?? '-',
            ]);
        } else {
            $absensi = Absensi::findOrFail($id);

            if ($absensi->siswa->id_pembimbing != $pembimbing->id_pembimbing) {
                return redirect()->back()->with('error', 'Akses ditolak.');
            }

            $updateData = [
                'verifikasi' => $request->status,
                'keterangan' => $request->keterangan ?? $absensi->keterangan,
            ];

            if ($request->status === 'rejected' && in_array($absensi->status, ['hadir', 'terlambat', 'izin', 'sakit'])) {
                $updateData['status'] = 'alpa';
            }

            $absensi->update($updateData);
        }

        return redirect()->back()->with('success', 'Absensi berhasil divalidasi.');
    }

    /**
     * Verifikasi semua absensi pending untuk siswa tertentu (termasuk Alpa otomatis)
     */
    public function validasiSemuaAbsensi(Request $request, $nisn)
    {
        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        $siswa = Siswa::where('nisn', $nisn)
            ->where('id_pembimbing', $pembimbing->id_pembimbing)
            ->firstOrFail();

        $internStart = $siswa->tgl_mulai_magang ? Carbon::parse($siswa->tgl_mulai_magang)->startOfDay() : null;
        $internEnd   = $siswa->tgl_selesai_magang ? Carbon::parse($siswa->tgl_selesai_magang)->startOfDay() : null;
        $today       = Carbon::now()->startOfDay();

        $rangeStart = $internStart ?? Carbon::now()->startOfMonth();
        $rangeEnd   = Carbon::now();
        if ($internEnd && $rangeEnd->gt($internEnd)) {
            $rangeEnd = $internEnd->copy();
        }

        $dbRecords = $siswa->absensis()
            ->whereBetween('tanggal', [$rangeStart->toDateString(), $rangeEnd->toDateString()])
            ->pluck('tanggal')
            ->toArray();

        $aturan = \App\Services\AturanAbsensi::dariConfig();
        $newRecords = [];
        $current = $rangeStart->copy();
        while ($current <= $rangeEnd) {
            $dateStr = $current->toDateString();
            if ($aturan->isHariKerja($current) && $current->lt($today) && !in_array($dateStr, $dbRecords)) {
                $newRecords[] = [
                    'nisn' => $siswa->nisn,
                    'tanggal' => $dateStr,
                    'status' => 'alpa',
                    'verifikasi' => 'verified',
                    'keterangan' => 'Validasi Otomatis (Alpa)',
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            $current->addDay();
        }

        if (!empty($newRecords)) {
            Absensi::insert($newRecords);
        }

        $updatedCount = Absensi::where('nisn', $nisn)
            ->where('verifikasi', 'pending')
            ->update([
                'verifikasi' => 'verified',
                'updated_at' => now()
            ]);

        $totalProcessed = count($newRecords) + $updatedCount;

        if ($totalProcessed > 0) {
            return redirect()->back()->with('success', $totalProcessed . ' absensi (termasuk Alpa otomatis) berhasil disetujui sekaligus.');
        }

        return redirect()->back()->with('info', 'Tidak ada absensi baru atau pending yang perlu disetujui.');
    }

    /**
     * Menampilkan logbook/kegiatan siswa tertentu.
     */
    public function logbookSiswa(Request $request, $nisn)
    {
        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        $siswa = Siswa::where('id_pembimbing', $pembimbing->id_pembimbing)->where('nisn', $nisn)->firstOrFail();

        $status = $request->input('status');
        $query = $siswa->logbooks();

        if ($status && in_array($status, ['pending', 'verified', 'rejected'])) {
            $query->where('status', $status);
        }

        $logbooks = $query->orderBy('tanggal', 'desc')->paginate(15);

        return view('pembimbing.logbookSiswa', compact('pembimbing', 'siswa', 'logbooks', 'status'));
    }

    /**
     * Memproses validasi logbook (Approve/Reject) beserta komentar pembimbing
     */
    public function validasiLogbook(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:verified,rejected',
            'catatan_pembimbing' => 'nullable|string'
        ]);

        $logbook = Logbook::findOrFail($id);
        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        
        $isMySiswa = Siswa::where('nisn', $logbook->nisn)
            ->where('id_pembimbing', $pembimbing->id_pembimbing)
            ->exists();

        if (!$isMySiswa) {
            return redirect()->back()->with('error', 'Akses ditolak.');
        }

        $logbook->status = $request->status;
        $logbook->catatan_pembimbing = $request->catatan_pembimbing;
        $logbook->save();

        return redirect()->back()->with('success', 'Logbook berhasil divalidasi.');
    }

    /**
     * Verifikasi semua logbook pending untuk siswa tertentu
     */
    public function validasiSemuaLogbook(Request $request, $nisn)
    {
        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        $siswa = Siswa::where('nisn', $nisn)
            ->where('id_pembimbing', $pembimbing->id_pembimbing)
            ->firstOrFail();

        $updatedCount = Logbook::where('nisn', $nisn)
            ->where('status', 'pending')
            ->update([
                'status' => 'verified',
                'catatan_pembimbing' => 'Validasi massal oleh pembimbing'
            ]);

        if ($updatedCount > 0) {
            return redirect()->back()->with('success', $updatedCount . ' logbook berhasil divalidasi sekaligus.');
        }

        return redirect()->back()->with('info', 'Tidak ada logbook dengan status pending untuk divalidasi.');
    }

    /**
     * Menyimpan / memperbarui nilai atau predikat sertifikat siswa oleh pembimbing
     */
    public function updateNilaiSertifikat(Request $request, $nisn)
    {
        /** @var \App\Models\Pembimbing $pembimbing */
        $pembimbing = Auth::user();
        $siswa = Siswa::where('id_pembimbing', $pembimbing->id_pembimbing)
            ->where('nisn', $nisn)
            ->firstOrFail();

        $request->validate([
            'predikat_nilai' => 'required|in:A — Sangat Baik,B — Baik,C — Cukup,D — Kurang',
        ]);

        $siswa->update([
            'predikat_nilai' => $request->predikat_nilai,
        ]);

        return back()->with('success', "Nilai sertifikat untuk {$siswa->nama} berhasil disimpan ({$request->predikat_nilai}).");
    }
}
