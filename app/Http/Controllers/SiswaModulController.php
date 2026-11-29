<?php

namespace App\Http\Controllers;

use App\Models\ModulPembelajaran;
use App\Models\ModulSubMateri;
use App\Models\ModulSubMateriFile;
use App\Models\ModulSubMateriVideo;
use App\Models\ModulSiswa;
use App\Models\ModulSoal;
use App\Models\Siswa;
use App\Contracts\HasRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class SiswaModulController extends Controller
{
    protected function authorizeSiswa(): Siswa
    {
        $user = Auth::user();
        $role = $user instanceof HasRole ? $user->getRole() : null;
        abort_unless($user && $role === 'siswa', 403);
        return $user;
    }

    /**
     * Memeriksa apakah tanggal saat ini berada dalam rentang akses modul.
     */
    protected function checkModulDateAccess(ModulSiswa $modulSiswa): ?string
    {
        $today = Carbon::today()->toDateString();

        if ($modulSiswa->tgl_mulai && $today < $modulSiswa->tgl_mulai) {
            $formatted = Carbon::parse($modulSiswa->tgl_mulai)->format('d/m/Y');
            return "Modul pembelajaran ini belum dapat dikerjakan. Akses baru dibuka pada tanggal {$formatted}.";
        }

        if ($modulSiswa->tgl_selesai && $today > $modulSiswa->tgl_selesai) {
            if (!$modulSiswa->kuis_selesai) {
                $formatted = Carbon::parse($modulSiswa->tgl_selesai)->format('d/m/Y');
                return "Batas waktu pengerjaan modul pembelajaran ini telah berakhir pada tanggal {$formatted}. Anda tidak dapat lagi mengerjakan modul ini.";
            }
        }

        return null;
    }

    public function index()
    {
        $siswa = $this->authorizeSiswa();
        
        // Ambil semua modul yang ditugaskan kepada siswa ini beserta folder sub materinya
        $modulSiswas = ModulSiswa::with([
            'modul.pembimbing',
            'modul.subMateris.files',
            'modul.subMateris.videos',
            'modul.subMateris.soals',
            'modul.soals'
        ])
        ->where('nisn', $siswa->nisn)
        ->orderBy('id_modul_siswa', 'desc')
        ->get();

        return view('siswa.modul.index', compact('siswa', 'modulSiswas'));
    }

    public function belajar(Request $request, $id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with([
            'modul.pembimbing',
            'modul.subMateris.files',
            'modul.subMateris.videos',
            'modul.subMateris.soals',
            'modul.soals'
        ])
        ->where('nisn', $siswa->nisn)
        ->where('id_modul_siswa', $id_modul_siswa)
        ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError && !$modulSiswa->kuis_selesai) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        // Kumpulkan semua butir soal kuis di dalam modul ini
        $allSoals = ModulSoal::where('id_modul', $modulSiswa->id_modul)
            ->orWhereIn('id_sub_materi', $modulSiswa->modul->subMateris->pluck('id_sub_materi'))
            ->get();

        $hasQuiz = $allSoals->count() > 0;
        $totalSoal = $allSoals->count();

        $durasiMenit = $modulSiswa->modul->durasi_kuis ?? 15;
        $maxDurasiSub = $modulSiswa->modul->subMateris->where('ada_kuis', true)->max('durasi_kuis');
        if ($maxDurasiSub && $maxDurasiSub > $durasiMenit) {
            $durasiMenit = $maxDurasiSub;
        }

        // Tentukan tahap yang aktif: 'pdf' atau 'video'
        $step = $request->query('step');
        if (!$step) {
            if (!$modulSiswa->pdf_selesai) {
                $step = 'pdf';
            } else {
                $step = 'video';
            }
        }

        $showQuizModal = $request->query('modal_kuis') == 1 || session('show_quiz_modal');

        return view('siswa.modul.belajar', compact('siswa', 'modulSiswa', 'allSoals', 'hasQuiz', 'totalSoal', 'durasiMenit', 'step', 'showQuizModal'));
    }

    public function viewPdf($id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul.subMateris.files'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError && !$modulSiswa->kuis_selesai) {
            abort(403, $dateError);
        }

        // Cek file_pdf di modul utama
        if ($modulSiswa->modul->file_pdf) {
            $path = storage_path('app/public/' . $modulSiswa->modul->file_pdf);
            if (file_exists($path)) {
                return response()->file($path, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . basename($path) . '"'
                ]);
            }
        }

        // Atau ambil file pertama dari sub materi
        $firstFile = ModulSubMateriFile::whereHas('subMateri', fn($q) => $q->where('id_modul', $modulSiswa->id_modul))->first();
        if ($firstFile) {
            $path = storage_path('app/public/' . $firstFile->file_pdf);
            if (file_exists($path)) {
                return response()->file($path, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . basename($path) . '"'
                ]);
            }
        }

        abort(404, 'File PDF tidak ditemukan.');
    }

    public function viewPdfFile($id_file)
    {
        $siswa = $this->authorizeSiswa();
        $file = ModulSubMateriFile::with('subMateri.modul')->findOrFail($id_file);

        $modulSiswa = ModulSiswa::where('nisn', $siswa->nisn)
            ->where('id_modul', $file->subMateri->id_modul)
            ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError && !$modulSiswa->kuis_selesai) {
            abort(403, $dateError);
        }

        $path = storage_path('app/public/' . $file->file_pdf);
        if (!file_exists($path)) {
            abort(404, 'File PDF tidak ditemukan.');
        }

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . basename($path) . '"'
        ]);
    }

    public function streamVideo($id_video)
    {
        $siswa = $this->authorizeSiswa();
        $video = ModulSubMateriVideo::with('subMateri.modul')->findOrFail($id_video);

        $modulSiswa = ModulSiswa::where('nisn', $siswa->nisn)
            ->where('id_modul', $video->subMateri->id_modul)
            ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError && !$modulSiswa->kuis_selesai) {
            abort(403, $dateError);
        }

        $path = storage_path('app/public/' . $video->video_url);
        if (!file_exists($path)) {
            abort(404, 'File video tidak ditemukan.');
        }

        $mime = @mime_content_type($path) ?: 'video/mp4';

        return response()->file($path, [
            'Content-Type' => $mime,
            'Accept-Ranges' => 'bytes',
        ]);
    }

    public function selesaikanPdf($id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        $modulSiswa->update(['pdf_selesai' => true]);

        return redirect()->route('siswa.modul.belajar', ['id' => $id_modul_siswa, 'step' => 'video'])
            ->with('success', 'Materi dokumen PDF telah selesai dipelajari! Silakan lanjutkan menonton Video Pembelajaran.');
    }

    public function selesaikanVideo($id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        $modulSiswa->update(['video_selesai' => true]);

        return redirect()->route('siswa.modul.belajar', [
            'id' => $id_modul_siswa,
            'step' => 'video',
            'modal_kuis' => 1
        ])->with('success', 'Video pembelajaran telah selesai ditonton!');
    }

    public function kuis($id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul.subMateris.soals', 'modul.soals'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError && !$modulSiswa->kuis_selesai) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        // Syarat Wajib: Siswa harus sudah menandai PDF dan Video sebelum kuis bisa dikerjakan
        if (!$modulSiswa->pdf_selesai || !$modulSiswa->video_selesai) {
            return redirect()->route('siswa.modul.belajar', $id_modul_siswa)
                ->with('warning', 'Kuis pemahaman hanya dapat dikerjakan setelah Anda mempelajari dokumen PDF dan menonton Video pembelajaran.');
        }

        // Ambil semua soal
        $soals = ModulSoal::where('id_modul', $modulSiswa->id_modul)
            ->orWhereIn('id_sub_materi', $modulSiswa->modul->subMateris->pluck('id_sub_materi'))
            ->get();

        if ($soals->isEmpty()) {
            // Modul tidak memerlukan kuis
            $modulSiswa->update([
                'pdf_selesai' => true,
                'video_selesai' => true,
                'kuis_selesai' => true,
                'nilai_kuis' => 100,
            ]);
            return redirect()->route('siswa.modul.belajar', $id_modul_siswa)->with('success', 'Modul ini tidak memiliki soal kuis. Pembelajaran telah diselesaikan dengan sukses!');
        }

        // Catat waktu mulai kuis jika belum pernah dicatat
        if (!$modulSiswa->kuis_dimulai_pada) {
            $modulSiswa->update(['kuis_dimulai_pada' => Carbon::now()]);
        }

        $durasiMenit = $modulSiswa->modul->durasi_kuis ?? 15;
        // Jika ada sub materi dengan durasi kuis, ambil yang terbesar
        $maxDurasiSub = $modulSiswa->modul->subMateris->where('ada_kuis', true)->max('durasi_kuis');
        if ($maxDurasiSub && $maxDurasiSub > $durasiMenit) {
            $durasiMenit = $maxDurasiSub;
        }

        $waktuMulai = Carbon::parse($modulSiswa->kuis_dimulai_pada);
        $waktuBerakhir = $waktuMulai->copy()->addMinutes($durasiMenit);
        $now = Carbon::now();

        // Cek apakah waktu pengerjaan telah habis
        $isWaktuHabis = $now->gte($waktuBerakhir);
        $sisaDetik = 0;
        $sisaCooldown = 0;

        if (!$isWaktuHabis) {
            $sisaDetik = (int) max(0, $now->diffInSeconds($waktuBerakhir, false));
        } else {
            // Waktu telah habis. Hitung jeda 1 menit (60 detik) untuk dapat mengulang kuis
            $detikLewat = (int) $now->diffInSeconds($waktuBerakhir, true);
            $sisaCooldown = (int) max(0, 60 - $detikLewat);
        }

        // Jika kuis sudah selesai, redirect ke halaman hasil
        if ($modulSiswa->kuis_selesai) {
            return redirect()->route('siswa.modul.hasil', $id_modul_siswa);
        }

        return view('siswa.modul.kuis', compact('siswa', 'modulSiswa', 'soals', 'sisaDetik', 'durasiMenit', 'isWaktuHabis', 'sisaCooldown'));
    }

    public function ulangKuis($id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul.subMateris', 'modul.soals'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        // Jika kuis sudah pernah diselesaikan, beri aturan jeda 1 menit sejak selesai
        if ($modulSiswa->kuis_selesai) {
            if ($modulSiswa->kuis_selesai_pada) {
                $selesaiPada = Carbon::parse($modulSiswa->kuis_selesai_pada);
                $detikLewat = (int) Carbon::now()->diffInSeconds($selesaiPada, true);
                if ($detikLewat < 60) {
                    $sisaTunggu = 60 - $detikLewat;
                    return redirect()->route('siswa.modul.hasil', $id_modul_siswa)
                        ->with('warning', "Harap menunggu jeda {$sisaTunggu} detik lagi sebelum dapat mengulang kuis.");
                }
            }
        } else {
            $durasiMenit = $modulSiswa->modul->durasi_kuis ?? 15;
            $maxDurasiSub = $modulSiswa->modul->subMateris->where('ada_kuis', true)->max('durasi_kuis');
            if ($maxDurasiSub && $maxDurasiSub > $durasiMenit) {
                $durasiMenit = $maxDurasiSub;
            }

            if ($modulSiswa->kuis_dimulai_pada) {
                $waktuMulai = Carbon::parse($modulSiswa->kuis_dimulai_pada);
                $waktuBerakhir = $waktuMulai->copy()->addMinutes($durasiMenit);
                $now = Carbon::now();

                if ($now->lt($waktuBerakhir)) {
                    // Waktu kuis belum habis, lanjutkan yang sedang berjalan
                    return redirect()->route('siswa.modul.kuis', $id_modul_siswa);
                }

                $detikLewat = (int) $now->diffInSeconds($waktuBerakhir, true);
                if ($detikLewat < 60) {
                    $sisaTunggu = 60 - $detikLewat;
                    return redirect()->route('siswa.modul.kuis', $id_modul_siswa)
                        ->with('warning', "Harap menunggu jeda {$sisaTunggu} detik lagi sebelum dapat mengulang kuis.");
                }
            }
        }

        // Reset waktu mulai kuis ke saat ini
        $modulSiswa->update([
            'kuis_dimulai_pada' => Carbon::now(),
            'kuis_selesai' => false,
            'nilai_kuis' => null,
            'kuis_selesai_pada' => null,
        ]);

        return redirect()->route('siswa.modul.kuis', $id_modul_siswa)
            ->with('success', 'Kuis berhasil diulang! Waktu pengerjaan baru telah dimulai.');
    }

    public function submitKuis(Request $request, $id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul.subMateris.soals', 'modul.soals'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError && !$modulSiswa->kuis_selesai) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        // Syarat Wajib: Harus menyelesaikan PDF dan Video
        if (!$modulSiswa->pdf_selesai || !$modulSiswa->video_selesai) {
            return redirect()->route('siswa.modul.belajar', $id_modul_siswa)
                ->with('warning', 'Anda belum menyelesaikan materi PDF dan Video pembelajaran.');
        }

        if ($modulSiswa->kuis_selesai) {
            return redirect()->route('siswa.modul.hasil', $id_modul_siswa);
        }

        $durasiMenit = $modulSiswa->modul->durasi_kuis ?? 15;
        $maxDurasiSub = $modulSiswa->modul->subMateris->where('ada_kuis', true)->max('durasi_kuis');
        if ($maxDurasiSub && $maxDurasiSub > $durasiMenit) {
            $durasiMenit = $maxDurasiSub;
        }

        $waktuMulai = Carbon::parse($modulSiswa->kuis_dimulai_pada);
        $waktuBerakhir = $waktuMulai->copy()->addMinutes($durasiMenit);

        // Jika waktu sudah habis (dengan toleransi 10 detik grace period untuk submit lag)
        if (Carbon::now()->gt($waktuBerakhir->copy()->addSeconds(10))) {
            return redirect()->route('siswa.modul.kuis', $id_modul_siswa)
                ->with('warning', 'Waktu pengerjaan kuis telah habis sebelum jawaban berhasil dikirim. Anda dapat mengulang kuis setelah jeda 1 menit.');
        }

        $soals = ModulSoal::where('id_modul', $modulSiswa->id_modul)
            ->orWhereIn('id_sub_materi', $modulSiswa->modul->subMateris->pluck('id_sub_materi'))
            ->get();

        $totalSoal = $soals->count();
        $jawabanUser = $request->input('jawaban', []); // [id_soal => 'a']

        $benar = 0;
        foreach ($soals as $soal) {
            $userAns = $jawabanUser[$soal->id_soal] ?? null;
            if ($userAns && strtolower($userAns) === strtolower($soal->kunci_jawaban)) {
                $benar++;
            }
        }

        $nilai = $totalSoal > 0 ? round(($benar / $totalSoal) * 100, 2) : 100;

        $modulSiswa->update([
            'kuis_selesai' => true,
            'nilai_kuis' => $nilai,
            'kuis_selesai_pada' => Carbon::now(),
        ]);

        return redirect()->route('siswa.modul.hasil', $id_modul_siswa)->with('success', 'Kuis berhasil diselesaikan!');
    }

    public function hasilKuis($id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul.subMateris.soals', 'modul.soals'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        if (!$modulSiswa->kuis_selesai) {
            return redirect()->route('siswa.modul.belajar', $id_modul_siswa);
        }

        $soals = ModulSoal::where('id_modul', $modulSiswa->id_modul)
            ->orWhereIn('id_sub_materi', $modulSiswa->modul->subMateris->pluck('id_sub_materi'))
            ->get();

        return view('siswa.modul.hasil', compact('siswa', 'modulSiswa', 'soals'));
    }
}
