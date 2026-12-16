<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use App\Models\ModulPembelajaran;
use App\Models\ModulSubMateri;
use App\Models\ModulSubMateriFile;
use App\Models\ModulSubMateriVideo;
use App\Models\ModulSubMateriSiswa;
use App\Models\ModulKuisRiwayat;
use App\Models\ModulSiswa;
use App\Models\ModulSoal;
use App\Models\Siswa;
use App\Contracts\HasRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
     * Memeriksa apakah tanggal saat ini berada dalam rentang akses modul (untuk materi & progres umum).
     */
    protected function checkModulDateAccess(ModulSiswa $modulSiswa): ?string
    {
        $modulSiswa->loadMissing('modul');
        $tglMulai = $modulSiswa->effective_tgl_mulai;
        $tglSelesai = $modulSiswa->effective_tgl_selesai;

        if ($modulSiswa->isBeforeStartDate()) {
            $formatted = Carbon::parse($tglMulai)->format('d/m/Y');
            return "Modul pembelajaran ini belum dapat dikerjakan. Akses baru dibuka pada tanggal {$formatted}.";
        }

        if ($modulSiswa->isPastDeadline() && !$modulSiswa->kuis_selesai) {
            $formatted = Carbon::parse($tglSelesai)->format('d/m/Y');
            return "Batas waktu pengerjaan modul pembelajaran ini telah berakhir pada tanggal {$formatted}. Anda tidak dapat lagi mengerjakan modul ini.";
        }

        return null;
    }

    /**
     * Memeriksa batas tanggal akses modul secara ketat untuk mulai, mengulang, maupun submit kuis.
     * Berlaku meskipun siswa sudah pernah menyelesaikan percobaan sebelumnya.
     */
    protected function checkQuizDateAccess(ModulSiswa $modulSiswa): ?string
    {
        $modulSiswa->loadMissing('modul');
        $tglMulai = $modulSiswa->effective_tgl_mulai;
        $tglSelesai = $modulSiswa->effective_tgl_selesai;

        if ($modulSiswa->isBeforeStartDate()) {
            $formatted = Carbon::parse($tglMulai)->format('d/m/Y');
            return "Post Test belum dapat dikerjakan. Akses modul baru dibuka pada tanggal {$formatted}.";
        }

        if ($modulSiswa->isPastDeadline()) {
            $formatted = Carbon::parse($tglSelesai)->format('d/m/Y');
            return "Batas waktu akses modul pembelajaran telah berakhir pada tanggal {$formatted}. Post Test tidak dapat dikerjakan atau diulang lagi, dan nilai percobaan terakhir Anda otomatis dikunci.";
        }

        return null;
    }

    protected function riwayatQuery(ModulSiswa $modulSiswa, ?int $subMateriId)
    {
        $query = ModulKuisRiwayat::where('id_modul_siswa', $modulSiswa->id_modul_siswa);
        if ($subMateriId !== null) {
            $query->where('id_sub_materi', $subMateriId);
        } else {
            $query->whereNull('id_sub_materi');
        }
        return $query;
    }

    protected function expireOpenAttempt(ModulSiswa $modulSiswa, ?int $subMateriId): void
    {
        $this->riwayatQuery($modulSiswa, $subMateriId)
            ->where('status', ModulKuisRiwayat::STATUS_IN_PROGRESS)
            ->update([
                'status' => ModulKuisRiwayat::STATUS_EXPIRED,
                'selesai_pada' => Carbon::now(),
            ]);
    }

    protected function getQuizAttemptStats(ModulSiswa $modulSiswa, $progressRecord, ?int $subMateriId): array
    {
        $riwayatSubmitted = $this->riwayatQuery($modulSiswa, $subMateriId)
            ->where('status', ModulKuisRiwayat::STATUS_SUBMITTED)
            ->orderBy('percobaan_ke', 'asc')
            ->get();

        $activeAttempt = $this->riwayatQuery($modulSiswa, $subMateriId)
            ->where('status', ModulKuisRiwayat::STATUS_IN_PROGRESS)
            ->latest('id_riwayat')
            ->first();

        $jumlahPercobaan = max(
            $riwayatSubmitted->count(),
            (int) ($progressRecord->jumlah_percobaan ?? 0)
        );
        if ($jumlahPercobaan === 0 && $progressRecord->kuis_selesai && $progressRecord->nilai_kuis !== null) {
            $jumlahPercobaan = 1;
        }

        $maxPercobaan = ModulSiswa::MAX_ATTEMPTS;
        $sisaKesempatan = max(0, $maxPercobaan - $jumlahPercobaan);
        $latestSubmitted = $riwayatSubmitted->last();
        $skorTerakhir = $latestSubmitted
            ? (float) $latestSubmitted->nilai
            : ($progressRecord->kuis_selesai && $progressRecord->nilai_kuis !== null ? (float) $progressRecord->nilai_kuis : null);

        return [
            'riwayatSubmitted' => $riwayatSubmitted,
            'activeAttempt' => $activeAttempt,
            'jumlahPercobaan' => $jumlahPercobaan,
            'maxPercobaan' => $maxPercobaan,
            'sisaKesempatan' => $sisaKesempatan,
            'skorTerakhir' => $skorTerakhir,
        ];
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
                'jumlah_percobaan' => 0,
            ]
        );
    }

    protected function computeQuizTimer($attemptOrProgress, int $durasiMenit): array
    {
        $startedAtField = $attemptOrProgress instanceof ModulKuisRiwayat ? 'dimulai_pada' : 'kuis_dimulai_pada';
        if (!$attemptOrProgress->{$startedAtField}) {
            $attemptOrProgress->update([$startedAtField => Carbon::now()]);
        }

        $waktuMulai = Carbon::parse($attemptOrProgress->{$startedAtField});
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
     * Memeriksa status percobaan yang sedang berjalan (jeda 1 menit hanya jika waktu habis sebelum submit).
     * Mengembalikan 'continue' jika timer aktif, pesan string jika masih cooldown, atau null jika siap mulai ulang.
     */
    protected function evaluateActiveAttemptState(?ModulKuisRiwayat $activeAttempt, int $durasiMenit): ?string
    {
        if (!$activeAttempt || !$activeAttempt->dimulai_pada) {
            return null;
        }

        $waktuMulai = Carbon::parse($activeAttempt->dimulai_pada);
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

        return null;
    }

    protected function gradeQuizDetail($soals, array $jawabanUser): array
    {
        $totalSoal = $soals->count();
        $benar = 0;
        $jawabanBersih = [];

        foreach ($soals as $soal) {
            $userAns = $jawabanUser[$soal->id_soal] ?? null;
            if ($userAns !== null) {
                $jawabanBersih[$soal->id_soal] = strtolower((string) $userAns);
            }
            if ($userAns && strtolower((string) $userAns) === strtolower((string) $soal->kunci_jawaban)) {
                $benar++;
            }
        }

        $nilai = $totalSoal > 0 ? round(($benar / $totalSoal) * 100, 2) : 100;

        return [
            'benar' => $benar,
            'total' => $totalSoal,
            'nilai' => $nilai,
            'jawaban' => $jawabanBersih,
        ];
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
        ->get()
        // Urutan mengikuti kapan modul dibuat, bukan kapan ditugaskan ke siswa,
        // supaya sama dengan yang dilihat pembimbing (Materi 1 di paling atas).
        ->sortBy(fn ($ms) => [$ms->modul?->created_at?->timestamp ?? 0, $ms->id_modul])
        ->values();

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
            'kuisRiwayats',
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
            $quizAttemptStats = $this->getQuizAttemptStats($modulSiswa, $activeSubProgress, $activeSubMateri->id_sub_materi);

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
            $quizAttemptStats = $this->getQuizAttemptStats($modulSiswa, $modulSiswa, null);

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
            'showQuizModal',
            'quizAttemptStats'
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
            $path = Storage::disk('public')->path($modulSiswa->modul->file_pdf);
            if (file_exists($path)) {
                return response()->file($path, [
                    'Content-Type' => 'application/pdf',
                    'Content-Disposition' => 'inline; filename="' . basename($path) . '"'
                ]);
            }
        }

        $firstFile = ModulSubMateriFile::whereHas('subMateri', fn($q) => $q->where('id_modul', $modulSiswa->id_modul))->first();
        if ($firstFile) {
            $path = Storage::disk('public')->path($firstFile->file_pdf);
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

        $path = Storage::disk('public')->path($file->file_pdf);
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

        $path = Storage::disk('public')->path($video->video_url);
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

    protected function handleOpenQuiz(Siswa $siswa, ModulSiswa $modulSiswa, $progressRecord, $soals, int $durasiMenit, ?ModulSubMateri $subMateri = null)
    {
        $id_modul_siswa = $modulSiswa->id_modul_siswa;
        $subMateriId = $subMateri?->id_sub_materi;
        $belajarUrl = $subMateri
            ? route('siswa.modul.belajar', ['id' => $id_modul_siswa, 'sub' => $subMateriId])
            : route('siswa.modul.belajar', $id_modul_siswa);
        $hasilUrl = $subMateri
            ? route('siswa.modul.subMateri.hasil', [$id_modul_siswa, $subMateriId])
            : route('siswa.modul.hasil', $id_modul_siswa);

        $deadlineError = $this->checkQuizDateAccess($modulSiswa);
        if ($deadlineError) {
            $this->expireOpenAttempt($modulSiswa, $subMateriId);
            if ($progressRecord->kuis_selesai) {
                return redirect()->to($hasilUrl)->with('warning', $deadlineError);
            }
            return redirect()->route('siswa.modul.index')->with('warning', $deadlineError);
        }

        if (!$progressRecord->pdf_selesai || !$progressRecord->video_selesai) {
            return redirect()->to($belajarUrl)
                ->with('warning', 'Post Test hanya dapat dikerjakan setelah Anda menyelesaikan Bahan Ajar PDF dan Video Pembelajaran.');
        }

        if ($soals->isEmpty()) {
            if ($subMateri) {
                $progressRecord->update([
                    'kuis_selesai' => true,
                    'kuis_selesai_pada' => Carbon::now(),
                ]);
                $modulSiswa->syncSummaryFromSubMateri();
            } else {
                $progressRecord->update([
                    'pdf_selesai' => true,
                    'video_selesai' => true,
                    'kuis_selesai' => true,
                    'nilai_kuis' => 100,
                ]);
            }

            return redirect()->to($belajarUrl)
                ->with('success', 'Materi ini tidak memiliki soal Post Test dan telah ditandai selesai.');
        }

        $stats = $this->getQuizAttemptStats($modulSiswa, $progressRecord, $subMateriId);

        if ($stats['jumlahPercobaan'] >= ModulSiswa::MAX_ATTEMPTS) {
            $this->expireOpenAttempt($modulSiswa, $subMateriId);
            return redirect()->to($hasilUrl)
                ->with('warning', 'Batas maksimal 3 kali percobaan Post Test telah tercapai. Nilai percobaan terakhir Anda telah dikunci.');
        }

        $activeAttempt = $stats['activeAttempt'];
        if ($progressRecord->kuis_selesai && !$activeAttempt) {
            return redirect()->to($hasilUrl);
        }

        if (!$activeAttempt) {
            $now = Carbon::now();
            $activeAttempt = ModulKuisRiwayat::create([
                'id_modul_siswa' => $modulSiswa->id_modul_siswa,
                'id_sub_materi' => $subMateriId,
                'id_modul' => $modulSiswa->id_modul,
                'nisn' => $modulSiswa->nisn,
                'percobaan_ke' => $stats['jumlahPercobaan'] + 1,
                'status' => ModulKuisRiwayat::STATUS_IN_PROGRESS,
                'total_soal' => $soals->count(),
                'dimulai_pada' => $now,
            ]);
            $progressRecord->update(['kuis_dimulai_pada' => $now]);
        }

        [$isWaktuHabis, $sisaDetik, $sisaCooldown] = $this->computeQuizTimer($activeAttempt, $durasiMenit);

        $percobaanKe = (int) $activeAttempt->percobaan_ke;
        $maxPercobaan = $stats['maxPercobaan'];
        $jumlahPercobaan = $stats['jumlahPercobaan'];
        $sisaKesempatan = max(0, $maxPercobaan - $percobaanKe);
        $skorSebelumnya = $stats['skorTerakhir'];
        $isKadaluarsa = $modulSiswa->isPastDeadline();
        $canRetakeAfterTimeout = !$isKadaluarsa && ($jumlahPercobaan < $maxPercobaan);

        $data = compact(
            'siswa',
            'modulSiswa',
            'soals',
            'sisaDetik',
            'durasiMenit',
            'isWaktuHabis',
            'sisaCooldown',
            'percobaanKe',
            'maxPercobaan',
            'jumlahPercobaan',
            'sisaKesempatan',
            'skorSebelumnya',
            'isKadaluarsa',
            'canRetakeAfterTimeout'
        );

        if ($subMateri) {
            $data['subMateri'] = $subMateri;
            $data['subProgress'] = $progressRecord;
        }

        return view('siswa.modul.kuis', $data);
    }

    protected function handleSubmitQuiz(Request $request, Siswa $siswa, ModulSiswa $modulSiswa, $progressRecord, $soals, int $durasiMenit, ?ModulSubMateri $subMateri = null)
    {
        $id_modul_siswa = $modulSiswa->id_modul_siswa;
        $subMateriId = $subMateri?->id_sub_materi;
        $belajarUrl = $subMateri
            ? route('siswa.modul.belajar', ['id' => $id_modul_siswa, 'sub' => $subMateriId])
            : route('siswa.modul.belajar', $id_modul_siswa);
        $kuisUrl = $subMateri
            ? route('siswa.modul.subMateri.kuis', [$id_modul_siswa, $subMateriId])
            : route('siswa.modul.kuis', $id_modul_siswa);
        $hasilUrl = $subMateri
            ? route('siswa.modul.subMateri.hasil', [$id_modul_siswa, $subMateriId])
            : route('siswa.modul.hasil', $id_modul_siswa);

        $deadlineError = $this->checkQuizDateAccess($modulSiswa);
        if ($deadlineError) {
            $this->expireOpenAttempt($modulSiswa, $subMateriId);
            if ($progressRecord->kuis_selesai) {
                return redirect()->to($hasilUrl)->with('warning', $deadlineError);
            }
            return redirect()->route('siswa.modul.index')->with('warning', $deadlineError);
        }

        if (!$progressRecord->pdf_selesai || !$progressRecord->video_selesai) {
            return redirect()->to($belajarUrl)
                ->with('warning', 'Anda belum menyelesaikan Bahan Ajar PDF dan Video Pembelajaran.');
        }

        $stats = $this->getQuizAttemptStats($modulSiswa, $progressRecord, $subMateriId);
        if ($stats['jumlahPercobaan'] >= ModulSiswa::MAX_ATTEMPTS) {
            $this->expireOpenAttempt($modulSiswa, $subMateriId);
            return redirect()->to($hasilUrl)
                ->with('warning', 'Gagal menyimpan jawaban: kesempatan mengerjakan Post Test maksimal 3 kali sudah habis.');
        }

        $activeAttempt = $stats['activeAttempt'];
        if ($progressRecord->kuis_selesai && !$activeAttempt) {
            return redirect()->to($hasilUrl);
        }

        $startedAt = $activeAttempt?->dimulai_pada ?? $progressRecord->kuis_dimulai_pada ?? Carbon::now();
        $waktuMulai = Carbon::parse($startedAt);
        $waktuBerakhir = $waktuMulai->copy()->addMinutes($durasiMenit);

        if (Carbon::now()->gt($waktuBerakhir->copy()->addSeconds(10))) {
            return redirect()->to($kuisUrl)
                ->with('warning', 'Waktu pengerjaan Post Test telah habis sebelum jawaban berhasil dikirim. Anda dapat mengulang setelah jeda 1 menit.');
        }

        $graded = $this->gradeQuizDetail($soals, $request->input('jawaban', []));
        $now = Carbon::now();

        $newAttemptNumber = DB::transaction(function () use ($modulSiswa, $progressRecord, $subMateri, $subMateriId, $activeAttempt, $stats, $startedAt, $graded, $now) {
            if ($activeAttempt) {
                $activeAttempt->update([
                    'status' => ModulKuisRiwayat::STATUS_SUBMITTED,
                    'jumlah_benar' => $graded['benar'],
                    'total_soal' => $graded['total'],
                    'nilai' => $graded['nilai'],
                    'jawaban' => $graded['jawaban'],
                    'selesai_pada' => $now,
                ]);
            } else {
                ModulKuisRiwayat::create([
                    'id_modul_siswa' => $modulSiswa->id_modul_siswa,
                    'id_sub_materi' => $subMateriId,
                    'id_modul' => $modulSiswa->id_modul,
                    'nisn' => $modulSiswa->nisn,
                    'percobaan_ke' => $stats['jumlahPercobaan'] + 1,
                    'status' => ModulKuisRiwayat::STATUS_SUBMITTED,
                    'jumlah_benar' => $graded['benar'],
                    'total_soal' => $graded['total'],
                    'nilai' => $graded['nilai'],
                    'jawaban' => $graded['jawaban'],
                    'dimulai_pada' => $startedAt,
                    'selesai_pada' => $now,
                ]);
            }

            $submittedCount = $this->riwayatQuery($modulSiswa, $subMateriId)
                ->where('status', ModulKuisRiwayat::STATUS_SUBMITTED)
                ->count();

            $progressRecord->update([
                'kuis_selesai' => true,
                'nilai_kuis' => $graded['nilai'],
                'jumlah_percobaan' => $submittedCount,
                'kuis_selesai_pada' => $now,
            ]);

            if ($subMateri) {
                $modulSiswa->syncSummaryFromSubMateri();
            }

            return $submittedCount;
        });

        $sisa = max(0, ModulSiswa::MAX_ATTEMPTS - $newAttemptNumber);
        $sisaInfo = $sisa > 0
            ? "Sisa kesempatan mengulang: {$sisa}x."
            : 'Seluruh 3 kesempatan percobaan telah digunakan dan nilai terakhir dikunci.';

        return redirect()->to($hasilUrl)
            ->with('success', "Post Test percobaan ke-{$newAttemptNumber} berhasil disimpan dengan nilai {$graded['nilai']}! {$sisaInfo}");
    }

    protected function handleRetakeQuiz(Siswa $siswa, ModulSiswa $modulSiswa, $progressRecord, $soals, int $durasiMenit, ?ModulSubMateri $subMateri = null)
    {
        $id_modul_siswa = $modulSiswa->id_modul_siswa;
        $subMateriId = $subMateri?->id_sub_materi;
        $belajarUrl = $subMateri
            ? route('siswa.modul.belajar', ['id' => $id_modul_siswa, 'sub' => $subMateriId])
            : route('siswa.modul.belajar', $id_modul_siswa);
        $kuisUrl = $subMateri
            ? route('siswa.modul.subMateri.kuis', [$id_modul_siswa, $subMateriId])
            : route('siswa.modul.kuis', $id_modul_siswa);
        $hasilUrl = $subMateri
            ? route('siswa.modul.subMateri.hasil', [$id_modul_siswa, $subMateriId])
            : route('siswa.modul.hasil', $id_modul_siswa);

        $deadlineError = $this->checkQuizDateAccess($modulSiswa);
        if ($deadlineError) {
            $this->expireOpenAttempt($modulSiswa, $subMateriId);
            if ($progressRecord->kuis_selesai) {
                return redirect()->to($hasilUrl)->with('warning', $deadlineError);
            }
            return redirect()->route('siswa.modul.index')->with('warning', $deadlineError);
        }

        if (!$progressRecord->pdf_selesai || !$progressRecord->video_selesai) {
            return redirect()->to($belajarUrl)
                ->with('warning', 'Anda belum menyelesaikan Bahan Ajar PDF dan Video Pembelajaran.');
        }

        $stats = $this->getQuizAttemptStats($modulSiswa, $progressRecord, $subMateriId);
        if ($stats['jumlahPercobaan'] >= ModulSiswa::MAX_ATTEMPTS) {
            $this->expireOpenAttempt($modulSiswa, $subMateriId);
            return redirect()->to($hasilUrl)
                ->with('warning', 'Kesempatan mengulang Post Test sudah habis (maksimal 3 kali percobaan). Nilai percobaan terakhir Anda telah dikunci.');
        }

        $activeAttempt = $stats['activeAttempt'];
        $retakeCheck = $this->evaluateActiveAttemptState($activeAttempt, $durasiMenit);
        if ($retakeCheck === 'continue') {
            return redirect()->to($kuisUrl);
        }
        if ($retakeCheck !== null) {
            $targetRoute = $progressRecord->kuis_selesai ? $hasilUrl : $kuisUrl;
            return redirect()->to($targetRoute)->with('warning', $retakeCheck);
        }

        $now = Carbon::now();
        DB::transaction(function () use ($modulSiswa, $progressRecord, $subMateriId, $soals, $activeAttempt, $stats, $now) {
            if ($activeAttempt) {
                $activeAttempt->update([
                    'status' => ModulKuisRiwayat::STATUS_EXPIRED,
                    'selesai_pada' => $now,
                ]);
            }

            ModulKuisRiwayat::create([
                'id_modul_siswa' => $modulSiswa->id_modul_siswa,
                'id_sub_materi' => $subMateriId,
                'id_modul' => $modulSiswa->id_modul,
                'nisn' => $modulSiswa->nisn,
                'percobaan_ke' => $stats['jumlahPercobaan'] + 1,
                'status' => ModulKuisRiwayat::STATUS_IN_PROGRESS,
                'total_soal' => $soals->count(),
                'dimulai_pada' => $now,
            ]);

            // Tetap pertahankan kuis_selesai & nilai_kuis sebelumnya sampai percobaan baru benar-benar disubmit
            $progressRecord->update([
                'kuis_dimulai_pada' => $now,
            ]);
        });

        $nextAttempt = $stats['jumlahPercobaan'] + 1;
        return redirect()->to($kuisUrl)
            ->with('success', "Percobaan ke-{$nextAttempt} dari maksimal " . ModulSiswa::MAX_ATTEMPTS . " dimulai! Nilai percobaan ini akan menimpa nilai sebelumnya setelah dikumpulkan.");
    }

    public function kuisSubMateri($id_modul_siswa, $id_sub_materi)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $subMateri = ModulSubMateri::with('soals')
            ->where('id_modul', $modulSiswa->id_modul)
            ->where('id_sub_materi', $id_sub_materi)
            ->firstOrFail();

        $subProgress = $this->getOrCreateSubProgress($modulSiswa, $subMateri);
        $durasiMenit = $subMateri->durasi_kuis ?: ($modulSiswa->modul->durasi_kuis ?? 15);

        return $this->handleOpenQuiz($siswa, $modulSiswa, $subProgress, $subMateri->soals, $durasiMenit, $subMateri);
    }

    public function submitKuisSubMateri(Request $request, $id_modul_siswa, $id_sub_materi)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $subMateri = ModulSubMateri::with('soals')
            ->where('id_modul', $modulSiswa->id_modul)
            ->where('id_sub_materi', $id_sub_materi)
            ->firstOrFail();

        $subProgress = $this->getOrCreateSubProgress($modulSiswa, $subMateri);
        $durasiMenit = $subMateri->durasi_kuis ?: ($modulSiswa->modul->durasi_kuis ?? 15);

        return $this->handleSubmitQuiz($request, $siswa, $modulSiswa, $subProgress, $subMateri->soals, $durasiMenit, $subMateri);
    }

    public function ulangKuisSubMateri($id_modul_siswa, $id_sub_materi)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        $subMateri = ModulSubMateri::with('soals')
            ->where('id_modul', $modulSiswa->id_modul)
            ->where('id_sub_materi', $id_sub_materi)
            ->firstOrFail();

        $subProgress = $this->getOrCreateSubProgress($modulSiswa, $subMateri);
        $durasiMenit = $subMateri->durasi_kuis ?: ($modulSiswa->modul->durasi_kuis ?? 15);

        return $this->handleRetakeQuiz($siswa, $modulSiswa, $subProgress, $subMateri->soals, $durasiMenit, $subMateri);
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
            if ($modulSiswa->isPastDeadline()) {
                return redirect()->route('siswa.modul.index')->with('warning', $this->checkQuizDateAccess($modulSiswa));
            }
            return redirect()->route('siswa.modul.belajar', [
                'id' => $id_modul_siswa,
                'sub' => $subMateri->id_sub_materi,
            ]);
        }

        $soals = $subMateri->soals;
        $nextSubMateri = $this->findNextIncompleteSubMateri($modulSiswa, $subMateri->id_sub_materi);
        $attemptStats = $this->getQuizAttemptStats($modulSiswa, $subProgress, $subMateri->id_sub_materi);
        $riwayatPercobaan = $attemptStats['riwayatSubmitted'];
        $jumlahPercobaan = $attemptStats['jumlahPercobaan'];
        $maxPercobaan = $attemptStats['maxPercobaan'];
        $sisaKesempatan = $attemptStats['sisaKesempatan'];
        $isKadaluarsa = $modulSiswa->isPastDeadline();
        $isBelumMulai = $modulSiswa->isBeforeStartDate();
        $canRetake = !$isKadaluarsa && !$isBelumMulai && $sisaKesempatan > 0;

        return view('siswa.modul.hasil', compact(
            'siswa',
            'modulSiswa',
            'subMateri',
            'subProgress',
            'soals',
            'nextSubMateri',
            'riwayatPercobaan',
            'jumlahPercobaan',
            'maxPercobaan',
            'sisaKesempatan',
            'isKadaluarsa',
            'isBelumMulai',
            'canRetake'
        ));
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

        $durasiMenit = $modulSiswa->modul->durasi_kuis ?? 15;
        return $this->handleOpenQuiz($siswa, $modulSiswa, $modulSiswa, $modulSiswa->modul->soals, $durasiMenit, null);
    }

    public function ulangKuis($id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul.subMateris', 'modul.soals'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        if ($modulSiswa->modul->subMateris->isNotEmpty()) {
            $targetSub = $this->findNextIncompleteSubMateri($modulSiswa) ?? $modulSiswa->modul->subMateris->first();
            return $this->ulangKuisSubMateri($id_modul_siswa, $targetSub->id_sub_materi);
        }

        $durasiMenit = $modulSiswa->modul->durasi_kuis ?? 15;
        return $this->handleRetakeQuiz($siswa, $modulSiswa, $modulSiswa, $modulSiswa->modul->soals, $durasiMenit, null);
    }

    public function submitKuis(Request $request, $id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul.subMateris.soals', 'modul.soals'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        if ($modulSiswa->modul->subMateris->isNotEmpty()) {
            $targetSub = $this->findNextIncompleteSubMateri($modulSiswa) ?? $modulSiswa->modul->subMateris->first();
            return $this->submitKuisSubMateri($request, $id_modul_siswa, $targetSub->id_sub_materi);
        }

        $durasiMenit = $modulSiswa->modul->durasi_kuis ?? 15;
        return $this->handleSubmitQuiz($request, $siswa, $modulSiswa, $modulSiswa, $modulSiswa->modul->soals, $durasiMenit, null);
    }

    public function hasilKuis($id_modul_siswa)
    {
        $siswa = $this->authorizeSiswa();
        $modulSiswa = ModulSiswa::with(['modul.subMateris.soals', 'modul.soals', 'subMateriProgress', 'kuisRiwayats'])
            ->where('nisn', $siswa->nisn)
            ->where('id_modul_siswa', $id_modul_siswa)
            ->firstOrFail();

        if (!$modulSiswa->kuis_selesai) {
            if ($modulSiswa->isPastDeadline()) {
                return redirect()->route('siswa.modul.index')->with('warning', $this->checkQuizDateAccess($modulSiswa));
            }
            return redirect()->route('siswa.modul.belajar', $id_modul_siswa);
        }

        $soals = ModulSoal::where('id_modul', $modulSiswa->id_modul)
            ->orWhereIn('id_sub_materi', $modulSiswa->modul->subMateris->pluck('id_sub_materi'))
            ->get();

        $subMateris = $modulSiswa->modul->subMateris;
        $attemptStats = $subMateris->isEmpty()
            ? $this->getQuizAttemptStats($modulSiswa, $modulSiswa, null)
            : [
                'riwayatSubmitted' => collect(),
                'jumlahPercobaan' => (int) ($modulSiswa->jumlah_percobaan ?? 0),
                'maxPercobaan' => ModulSiswa::MAX_ATTEMPTS,
                'sisaKesempatan' => 0,
            ];

        $riwayatPercobaan = $attemptStats['riwayatSubmitted'];
        $jumlahPercobaan = $attemptStats['jumlahPercobaan'];
        $maxPercobaan = $attemptStats['maxPercobaan'];
        $sisaKesempatan = $attemptStats['sisaKesempatan'];
        $isKadaluarsa = $modulSiswa->isPastDeadline();
        $isBelumMulai = $modulSiswa->isBeforeStartDate();
        $canRetake = $subMateris->isEmpty() && !$isKadaluarsa && !$isBelumMulai && $sisaKesempatan > 0;

        $subAttemptMap = [];
        foreach ($subMateris as $sm) {
            $prog = $modulSiswa->subMateriProgress->firstWhere('id_sub_materi', $sm->id_sub_materi);
            if ($prog && $sm->soals->count() > 0) {
                $subAttemptMap[$sm->id_sub_materi] = $this->getQuizAttemptStats($modulSiswa, $prog, $sm->id_sub_materi);
            }
        }

        return view('siswa.modul.hasil', compact(
            'siswa',
            'modulSiswa',
            'soals',
            'riwayatPercobaan',
            'jumlahPercobaan',
            'maxPercobaan',
            'sisaKesempatan',
            'isKadaluarsa',
            'isBelumMulai',
            'canRetake',
            'subAttemptMap'
        ));
    }
}
