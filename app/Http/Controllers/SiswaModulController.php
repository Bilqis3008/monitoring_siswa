<?php

namespace App\Http\Controllers;

use App\Models\ModulPembelajaran;
use App\Models\ModulSubMateri;
use App\Models\ModulSubMateriFile;
use App\Models\ModulSubMateriVideo;
use App\Models\ModulSubMateriSiswa;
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
        $modulSiswa->loadMissing('modul');
        $today = Carbon::today()->toDateString();
        $tglMulai = $modulSiswa->effective_tgl_mulai;
        $tglSelesai = $modulSiswa->effective_tgl_selesai;

        if ($tglMulai && $today < $tglMulai) {
            $formatted = Carbon::parse($tglMulai)->format('d/m/Y');
            return "Modul pembelajaran ini belum dapat dikerjakan. Akses baru dibuka pada tanggal {$formatted}.";
        }

        if ($tglSelesai && $today > $tglSelesai) {
            if (!$modulSiswa->kuis_selesai) {
                $formatted = Carbon::parse($tglSelesai)->format('d/m/Y');
                return "Batas waktu pengerjaan modul pembelajaran ini telah berakhir pada tanggal {$formatted}. Anda tidak dapat lagi mengerjakan modul ini.";
            }
        }

        return null;
    }

    protected function getOrCreateSubProgress(ModulSiswa $modulSiswa, ModulSubMateri $subMateri): ModulSubMateriSiswa
    {
        return ModulSubMateriSiswa::firstOrCreate(
            [
                'id_modul_siswa' => $modulSiswa->id_modul_siswa,
                'id_sub_materi' => $subMateri->id_sub_materi,
            ],
            [
                'pdf_selesai' => false,
                'video_selesai' => false,
                'kuis_selesai' => false,
            ]
        );
    }

    protected function computeQuizTimer($progressRecord, int $durasiMenit): array
    {
        if (!$progressRecord->kuis_dimulai_pada) {
            $progressRecord->update(['kuis_dimulai_pada' => Carbon::now()]);
        }

        $waktuMulai = Carbon::parse($progressRecord->kuis_dimulai_pada);
        $waktuBerakhir = $waktuMulai->copy()->addMinutes($durasiMenit);
        $now = Carbon::now();

        $isWaktuHabis = $now->gte($waktuBerakhir);
        $sisaDetik = 0;
        $sisaCooldown = 0;

        if (!$isWaktuHabis) {
            $sisaDetik = (int) max(0, $now->diffInSeconds($waktuBerakhir, false));
        } else {
            $detikLewat = (int) $now->diffInSeconds($waktuBerakhir, true);
            $sisaCooldown = (int) max(0, 60 - $detikLewat);
        }

        return [$isWaktuHabis, $sisaDetik, $sisaCooldown];
    }

    /**
     * Memeriksa aturan jeda 1 menit sebelum Post Test dapat diulang.
     * Mengembalikan 'continue' jika masih berjalan, pesan string jika masih cooldown, atau null jika siap reset.
     */
    protected function evaluateRetakeState($progressRecord, int $durasiMenit): ?string
    {
        if ($progressRecord->kuis_selesai) {
            if ($progressRecord->kuis_selesai_pada) {
                $selesaiPada = Carbon::parse($progressRecord->kuis_selesai_pada);
                $detikLewat = (int) Carbon::now()->diffInSeconds($selesaiPada, true);
                if ($detikLewat < 60) {
                    $sisaTunggu = 60 - $detikLewat;
                    return "Harap menunggu jeda {$sisaTunggu} detik lagi sebelum dapat mengulang Post Test.";
                }
            }
            return null;
        }

        if ($progressRecord->kuis_dimulai_pada) {
            $waktuMulai = Carbon::parse($progressRecord->kuis_dimulai_pada);
            $waktuBerakhir = $waktuMulai->copy()->addMinutes($durasiMenit);
            $now = Carbon::now();

            if ($now->lt($waktuBerakhir)) {
                return 'continue';
            }

            $detikLewat = (int) $now->diffInSeconds($waktuBerakhir, true);
            if ($detikLewat < 60) {
                $sisaTunggu = 60 - $detikLewat;
                return "Harap menunggu jeda {$sisaTunggu} detik lagi sebelum dapat mengulang Post Test.";
            }
        }

        return null;
    }

    protected function gradeQuiz($soals, array $jawabanUser): float
    {
        $totalSoal = $soals->count();
        $benar = 0;
        foreach ($soals as $soal) {
            $userAns = $jawabanUser[$soal->id_soal] ?? null;
            if ($userAns && strtolower($userAns) === strtolower($soal->kunci_jawaban)) {
                $benar++;
            }
        }

        return $totalSoal > 0 ? round(($benar / $totalSoal) * 100, 2) : 100;
    }

    protected function findNextIncompleteSubMateri(ModulSiswa $modulSiswa, int $excludeSubId = 0): ?ModulSubMateri
    {
        $modulSiswa->loadMissing(['modul.subMateris.soals', 'subMateriProgress']);
        $progressMap = $modulSiswa->subMateriProgress->keyBy('id_sub_materi');

        foreach ($modulSiswa->modul->subMateris as $sm) {
            if ($sm->id_sub_materi === $excludeSubId) {
                continue;
            }
            $prog = $progressMap->get($sm->id_sub_materi);
            $hasQuiz = $sm->soals->count() > 0;
            $isDone = $prog && $prog->pdf_selesai && $prog->video_selesai && (!$hasQuiz || $prog->kuis_selesai);
            if (!$isDone) {
                return $sm;
            }
        }

        return null;
    }

    public function index()
    {
        $siswa = $this->authorizeSiswa();

        $modulSiswas = ModulSiswa::with([
            'modul.pembimbing',
            'modul.subMateris.files',
            'modul.subMateris.videos',
            'modul.subMateris.soals',
            'modul.soals',
            'subMateriProgress',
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
            'modul.soals',
            'subMateriProgress',
        ])
        ->where('nisn', $siswa->nisn)
        ->where('id_modul_siswa', $id_modul_siswa)
        ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError && !$modulSiswa->kuis_selesai) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        $subMateris = $modulSiswa->modul->subMateris;
        $progressMap = $modulSiswa->subMateriProgress->keyBy('id_sub_materi');

        $activeSubMateri = null;
        $activeSubProgress = null;

        if ($subMateris->isNotEmpty()) {
            $requestedSubId = (int) $request->query('sub', 0);
            if ($requestedSubId > 0) {
                $activeSubMateri = $subMateris->firstWhere('id_sub_materi', $requestedSubId);
            }
            if (!$activeSubMateri) {
                $activeSubMateri = $this->findNextIncompleteSubMateri($modulSiswa) ?? $subMateris->first();
            }

            $activeSubProgress = $progressMap->get($activeSubMateri->id_sub_materi)
                ?? $this->getOrCreateSubProgress($modulSiswa, $activeSubMateri);

            $allSoals = $activeSubMateri->soals;
            $hasQuiz = $allSoals->count() > 0;
            $totalSoal = $allSoals->count();
            $durasiMenit = $activeSubMateri->durasi_kuis ?: ($modulSiswa->modul->durasi_kuis ?? 15);

            $step = $request->query('step');
            if (!$step) {
                $step = !$activeSubProgress->pdf_selesai ? 'pdf' : 'video';
            }
        } else {
            // Fallback untuk modul lama tanpa sub materi
            $allSoals = $modulSiswa->modul->soals;
            $hasQuiz = $allSoals->count() > 0;
            $totalSoal = $allSoals->count();
            $durasiMenit = $modulSiswa->modul->durasi_kuis ?? 15;

            $step = $request->query('step');
            if (!$step) {
                $step = !$modulSiswa->pdf_selesai ? 'pdf' : 'video';
            }
        }

        $showQuizModal = $request->query('modal_kuis') == 1 || session('show_quiz_modal');

        return view('siswa.modul.belajar', compact(
            'siswa',
            'modulSiswa',
            'subMateris',
            'progressMap',
            'activeSubMateri',
            'activeSubProgress',
            'allSoals',
            'hasQuiz',
            'totalSoal',
            'durasiMenit',
            'step',
            'showQuizModal'
        ));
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

        if ($modulSiswa->modul->file_pdf) {
            $path = storage_path('app/public/' . $modulSiswa->modul->file_pdf);
            if (file_exists($path)) {
                return response()->file($path, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . basename($path) . '"'
                ]);
            }
        }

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

    public function selesaikanPdfSubMateri($id_modul_siswa, $id_sub_materi)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        $subMateri = ModulSubMateri::where('id_modul', $modulSiswa->id_modul)
            ->where('id_sub_materi', $id_sub_materi)
            ->firstOrFail();

        $progress = $this->getOrCreateSubProgress($modulSiswa, $subMateri);
        $progress->update(['pdf_selesai' => true]);
        $modulSiswa->syncSummaryFromSubMateri();

        return redirect()->route('siswa.modul.belajar', [
            'id' => $id_modul_siswa,
            'sub' => $subMateri->id_sub_materi,
            'step' => 'video',
        ])->with('success', "Bahan Ajar PDF untuk \"{$subMateri->judul}\" telah selesai dipelajari! Silakan lanjut ke Video Pembelajaran.");
    }

    public function selesaikanVideoSubMateri($id_modul_siswa, $id_sub_materi)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        $subMateri = ModulSubMateri::with('soals')
            ->where('id_modul', $modulSiswa->id_modul)
            ->where('id_sub_materi', $id_sub_materi)
            ->firstOrFail();

        $progress = $this->getOrCreateSubProgress($modulSiswa, $subMateri);
        $hasQuiz = $subMateri->soals->count() > 0;

        $updateData = ['video_selesai' => true];
        if (!$hasQuiz) {
            $updateData['kuis_selesai'] = true;
            $updateData['kuis_selesai_pada'] = Carbon::now();
        }
        $progress->update($updateData);
        $modulSiswa->syncSummaryFromSubMateri();

        if ($hasQuiz) {
            return redirect()->route('siswa.modul.belajar', [
                'id' => $id_modul_siswa,
                'sub' => $subMateri->id_sub_materi,
                'step' => 'video',
                'modal_kuis' => 1,
            ])->with('success', "Video Pembelajaran untuk \"{$subMateri->judul}\" telah selesai! Silakan kerjakan Post Test sub materi ini.");
        }

        $nextSub = $this->findNextIncompleteSubMateri($modulSiswa, $subMateri->id_sub_materi);
        if ($nextSub) {
            return redirect()->route('siswa.modul.belajar', [
                'id' => $id_modul_siswa,
                'sub' => $nextSub->id_sub_materi,
                'step' => 'pdf',
            ])->with('success', "Sub materi \"{$subMateri->judul}\" telah diselesaikan! Lanjut ke sub materi berikutnya: \"{$nextSub->judul}\".");
        }

        return redirect()->route('siswa.modul.belajar', [
            'id' => $id_modul_siswa,
            'sub' => $subMateri->id_sub_materi,
            'step' => 'video',
        ])->with('success', 'Seluruh sub materi pada modul ini telah diselesaikan!');
    }

    public function kuisSubMateri($id_modul_siswa, $id_sub_materi)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError && !$modulSiswa->kuis_selesai) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        $subMateri = ModulSubMateri::with('soals')
            ->where('id_modul', $modulSiswa->id_modul)
            ->where('id_sub_materi', $id_sub_materi)
            ->firstOrFail();

        $subProgress = $this->getOrCreateSubProgress($modulSiswa, $subMateri);

        if (!$subProgress->pdf_selesai || !$subProgress->video_selesai) {
            return redirect()->route('siswa.modul.belajar', [
                'id' => $id_modul_siswa,
                'sub' => $subMateri->id_sub_materi,
            ])->with('warning', 'Post Test hanya dapat dikerjakan setelah Anda menyelesaikan Bahan Ajar PDF dan Video Pembelajaran pada sub materi ini.');
        }

        $soals = $subMateri->soals;
        if ($soals->isEmpty()) {
            $subProgress->update([
                'kuis_selesai' => true,
                'kuis_selesai_pada' => Carbon::now(),
            ]);
            $modulSiswa->syncSummaryFromSubMateri();

            return redirect()->route('siswa.modul.belajar', [
                'id' => $id_modul_siswa,
                'sub' => $subMateri->id_sub_materi,
            ])->with('success', 'Sub materi ini tidak memiliki soal Post Test dan telah ditandai selesai.');
        }

        if ($subProgress->kuis_selesai) {
            return redirect()->route('siswa.modul.subMateri.hasil', [$id_modul_siswa, $subMateri->id_sub_materi]);
        }

        $durasiMenit = $subMateri->durasi_kuis ?: ($modulSiswa->modul->durasi_kuis ?? 15);
        [$isWaktuHabis, $sisaDetik, $sisaCooldown] = $this->computeQuizTimer($subProgress, $durasiMenit);

        return view('siswa.modul.kuis', compact(
            'siswa',
            'modulSiswa',
            'subMateri',
            'subProgress',
            'soals',
            'sisaDetik',
            'durasiMenit',
            'isWaktuHabis',
            'sisaCooldown'
        ));
    }

    public function submitKuisSubMateri(Request $request, $id_modul_siswa, $id_sub_materi)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError && !$modulSiswa->kuis_selesai) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        $subMateri = ModulSubMateri::with('soals')
            ->where('id_modul', $modulSiswa->id_modul)
            ->where('id_sub_materi', $id_sub_materi)
            ->firstOrFail();

        $subProgress = $this->getOrCreateSubProgress($modulSiswa, $subMateri);

        if (!$subProgress->pdf_selesai || !$subProgress->video_selesai) {
            return redirect()->route('siswa.modul.belajar', [
                'id' => $id_modul_siswa,
                'sub' => $subMateri->id_sub_materi,
            ])->with('warning', 'Anda belum menyelesaikan Bahan Ajar PDF dan Video Pembelajaran pada sub materi ini.');
        }

        if ($subProgress->kuis_selesai) {
            return redirect()->route('siswa.modul.subMateri.hasil', [$id_modul_siswa, $subMateri->id_sub_materi]);
        }

        $durasiMenit = $subMateri->durasi_kuis ?: ($modulSiswa->modul->durasi_kuis ?? 15);
        $waktuMulai = Carbon::parse($subProgress->kuis_dimulai_pada);
        $waktuBerakhir = $waktuMulai->copy()->addMinutes($durasiMenit);

        if (Carbon::now()->gt($waktuBerakhir->copy()->addSeconds(10))) {
            return redirect()->route('siswa.modul.subMateri.kuis', [$id_modul_siswa, $subMateri->id_sub_materi])
                ->with('warning', 'Waktu pengerjaan Post Test telah habis sebelum jawaban berhasil dikirim. Anda dapat mengulang setelah jeda 1 menit.');
        }

        $nilai = $this->gradeQuiz($subMateri->soals, $request->input('jawaban', []));

        $subProgress->update([
            'kuis_selesai' => true,
            'nilai_kuis' => $nilai,
            'kuis_selesai_pada' => Carbon::now(),
        ]);
        $modulSiswa->syncSummaryFromSubMateri();

        return redirect()->route('siswa.modul.subMateri.hasil', [$id_modul_siswa, $subMateri->id_sub_materi])
            ->with('success', "Post Test untuk \"{$subMateri->judul}\" berhasil diselesaikan!");
    }

    public function ulangKuisSubMateri($id_modul_siswa, $id_sub_materi)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        $subMateri = ModulSubMateri::where('id_modul', $modulSiswa->id_modul)
            ->where('id_sub_materi', $id_sub_materi)
            ->firstOrFail();

        $subProgress = $this->getOrCreateSubProgress($modulSiswa, $subMateri);
        $durasiMenit = $subMateri->durasi_kuis ?: ($modulSiswa->modul->durasi_kuis ?? 15);

        $retakeCheck = $this->evaluateRetakeState($subProgress, $durasiMenit);
        if ($retakeCheck === 'continue') {
            return redirect()->route('siswa.modul.subMateri.kuis', [$id_modul_siswa, $subMateri->id_sub_materi]);
        }
        if ($retakeCheck !== null) {
            $targetRoute = $subProgress->kuis_selesai
                ? route('siswa.modul.subMateri.hasil', [$id_modul_siswa, $subMateri->id_sub_materi])
                : route('siswa.modul.subMateri.kuis', [$id_modul_siswa, $subMateri->id_sub_materi]);
            return redirect($targetRoute)->with('warning', $retakeCheck);
        }

        $subProgress->update([
            'kuis_dimulai_pada' => Carbon::now(),
            'kuis_selesai' => false,
            'nilai_kuis' => null,
            'kuis_selesai_pada' => null,
        ]);
        $modulSiswa->syncSummaryFromSubMateri();

        return redirect()->route('siswa.modul.subMateri.kuis', [$id_modul_siswa, $subMateri->id_sub_materi])
            ->with('success', 'Post Test berhasil diulang! Waktu pengerjaan baru telah dimulai.');
    }

    public function hasilKuisSubMateri($id_modul_siswa, $id_sub_materi)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul.subMateris.soals', 'subMateriProgress'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $subMateri = ModulSubMateri::with('soals')
            ->where('id_modul', $modulSiswa->id_modul)
            ->where('id_sub_materi', $id_sub_materi)
            ->firstOrFail();

        $subProgress = $this->getOrCreateSubProgress($modulSiswa, $subMateri);
        if (!$subProgress->kuis_selesai) {
            return redirect()->route('siswa.modul.belajar', [
                'id' => $id_modul_siswa,
                'sub' => $subMateri->id_sub_materi,
            ]);
        }

        $soals = $subMateri->soals;
        $nextSubMateri = $this->findNextIncompleteSubMateri($modulSiswa, $subMateri->id_sub_materi);

        return view('siswa.modul.hasil', compact('siswa', 'modulSiswa', 'subMateri', 'subProgress', 'soals', 'nextSubMateri'));
    }

    // =========================================================================
    // LEGACY / LEVEL MODUL (UNTUK MODUL LAMA TANPA SUB MATERI)
    // =========================================================================

    public function selesaikanPdf($id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with('modul.subMateris')
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        if ($modulSiswa->modul->subMateris->isNotEmpty()) {
            return $this->selesaikanPdfSubMateri($id_modul_siswa, $modulSiswa->modul->subMateris->first()->id_sub_materi);
        }

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        $modulSiswa->update(['pdf_selesai' => true]);

        return redirect()->route('siswa.modul.belajar', ['id' => $id_modul_siswa, 'step' => 'video'])
            ->with('success', 'Bahan Ajar PDF telah selesai dipelajari! Silakan lanjutkan ke Video Pembelajaran.');
    }

    public function selesaikanVideo($id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with('modul.subMateris')
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        if ($modulSiswa->modul->subMateris->isNotEmpty()) {
            return $this->selesaikanVideoSubMateri($id_modul_siswa, $modulSiswa->modul->subMateris->first()->id_sub_materi);
        }

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        $modulSiswa->update(['video_selesai' => true]);

        return redirect()->route('siswa.modul.belajar', [
            'id' => $id_modul_siswa,
            'step' => 'video',
            'modal_kuis' => 1
        ])->with('success', 'Video Pembelajaran telah selesai ditonton!');
    }

    public function kuis($id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul.subMateris.soals', 'modul.soals'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        if ($modulSiswa->modul->subMateris->isNotEmpty()) {
            $targetSub = $this->findNextIncompleteSubMateri($modulSiswa) ?? $modulSiswa->modul->subMateris->first();
            return redirect()->route('siswa.modul.subMateri.kuis', [$id_modul_siswa, $targetSub->id_sub_materi]);
        }

        $dateError = $this->checkModulDateAccess($modulSiswa);
        if ($dateError && !$modulSiswa->kuis_selesai) {
            return redirect()->route('siswa.modul.index')->with('warning', $dateError);
        }

        if (!$modulSiswa->pdf_selesai || !$modulSiswa->video_selesai) {
            return redirect()->route('siswa.modul.belajar', $id_modul_siswa)
                ->with('warning', 'Post Test hanya dapat dikerjakan setelah Anda mempelajari Bahan Ajar PDF dan menonton Video Pembelajaran.');
        }

        $soals = $modulSiswa->modul->soals;
        if ($soals->isEmpty()) {
            $modulSiswa->update([
                'pdf_selesai' => true,
                'video_selesai' => true,
                'kuis_selesai' => true,
                'nilai_kuis' => 100,
            ]);
            return redirect()->route('siswa.modul.belajar', $id_modul_siswa)->with('success', 'Modul ini tidak memiliki soal Post Test. Pembelajaran telah diselesaikan dengan sukses!');
        }

        if ($modulSiswa->kuis_selesai) {
            return redirect()->route('siswa.modul.hasil', $id_modul_siswa);
        }

        $durasiMenit = $modulSiswa->modul->durasi_kuis ?? 15;
        [$isWaktuHabis, $sisaDetik, $sisaCooldown] = $this->computeQuizTimer($modulSiswa, $durasiMenit);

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

        $durasiMenit = $modulSiswa->modul->durasi_kuis ?? 15;
        $retakeCheck = $this->evaluateRetakeState($modulSiswa, $durasiMenit);
        if ($retakeCheck === 'continue') {
            return redirect()->route('siswa.modul.kuis', $id_modul_siswa);
        }
        if ($retakeCheck !== null) {
            $targetRoute = $modulSiswa->kuis_selesai
                ? route('siswa.modul.hasil', $id_modul_siswa)
                : route('siswa.modul.kuis', $id_modul_siswa);
            return redirect($targetRoute)->with('warning', $retakeCheck);
        }

        $modulSiswa->update([
            'kuis_dimulai_pada' => Carbon::now(),
            'kuis_selesai' => false,
            'nilai_kuis' => null,
            'kuis_selesai_pada' => null,
        ]);

        return redirect()->route('siswa.modul.kuis', $id_modul_siswa)
            ->with('success', 'Post Test berhasil diulang! Waktu pengerjaan baru telah dimulai.');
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

        if (!$modulSiswa->pdf_selesai || !$modulSiswa->video_selesai) {
            return redirect()->route('siswa.modul.belajar', $id_modul_siswa)
                ->with('warning', 'Anda belum menyelesaikan Bahan Ajar PDF dan Video Pembelajaran.');
        }

        if ($modulSiswa->kuis_selesai) {
            return redirect()->route('siswa.modul.hasil', $id_modul_siswa);
        }

        $durasiMenit = $modulSiswa->modul->durasi_kuis ?? 15;
        $waktuMulai = Carbon::parse($modulSiswa->kuis_dimulai_pada);
        $waktuBerakhir = $waktuMulai->copy()->addMinutes($durasiMenit);

        if (Carbon::now()->gt($waktuBerakhir->copy()->addSeconds(10))) {
            return redirect()->route('siswa.modul.kuis', $id_modul_siswa)
                ->with('warning', 'Waktu pengerjaan Post Test telah habis sebelum jawaban berhasil dikirim. Anda dapat mengulang setelah jeda 1 menit.');
        }

        $soals = $modulSiswa->modul->soals;
        $nilai = $this->gradeQuiz($soals, $request->input('jawaban', []));

        $modulSiswa->update([
            'kuis_selesai' => true,
            'nilai_kuis' => $nilai,
            'kuis_selesai_pada' => Carbon::now(),
        ]);

        return redirect()->route('siswa.modul.hasil', $id_modul_siswa)->with('success', 'Post Test berhasil diselesaikan!');
    }

    public function hasilKuis($id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul.subMateris.soals', 'modul.soals', 'subMateriProgress'])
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
