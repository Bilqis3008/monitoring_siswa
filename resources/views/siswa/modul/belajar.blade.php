@extends('layouts.nav.siswa')

@section('title', 'Belajar Modul: ' . $modulSiswa->modul->judul . ' - Siswa Magang')
@section('body-class', 'dashboard-page')

@push('styles')
    <style>
        .step-pill {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 20px;
            border-radius: 9999px;
            font-weight: 700;
            font-size: 0.9rem;
            text-decoration: none;
            transition: all 0.2s ease;
        }
        .step-pill.active {
            background: #2563eb;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
        }
        .step-pill.completed {
            background: #dcfce7;
            color: #15803d;
        }
        .step-pill.disabled {
            background: #f1f5f9;
            color: #94a3b8;
            cursor: not-allowed;
            pointer-events: none;
        }
        .step-pill:hover:not(.disabled) {
            transform: translateY(-1px);
        }
        .content-card-white {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
        }
        .sub-nav-card {
            display: flex;
            flex-direction: column;
            gap: 6px;
            padding: 12px 14px;
            border-radius: 14px;
            border: 1.5px solid #e2e8f0;
            background: #f8fafc;
            text-decoration: none;
            color: #334155;
            transition: all 0.2s ease;
            min-width: 210px;
            flex: 1 1 220px;
        }
        .sub-nav-card:hover {
            border-color: #93c5fd;
            background: #ffffff;
            transform: translateY(-1px);
        }
        .sub-nav-card.active {
            border-color: #2563eb;
            background: #eff6ff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.12);
        }
        .sub-nav-card.done {
            border-color: #86efac;
            background: #f0fdf4;
        }
        .sub-nav-card.active.done {
            border-color: #16a34a;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.15);
        }
        .pdf-item-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 14px;
            transition: all 0.2s ease;
        }
        .pdf-item-card.active-preview {
            background: #ffffff;
            border-color: #dc2626;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
        }
    </style>
@endpush

@section('body')
@php
    $m = $modulSiswa->modul;
    $folderColor = $m->warna_folder ?: '#2563eb';
    $today = \Carbon\Carbon::today()->toDateString();
    $effectiveMulai = $modulSiswa->effective_tgl_mulai;
    $effectiveSelesai = $modulSiswa->effective_tgl_selesai;
    $isBelumMulai = $effectiveMulai && $today < $effectiveMulai;
    $isKadaluarsa = $effectiveSelesai && $today > $effectiveSelesai;
    $activeStep = $step ?? 'pdf';
    $jpFormatted = $m->jp_formatted;

    $isSubMode = $activeSubMateri !== null;
    $pdfDone = $isSubMode ? (bool) ($activeSubProgress->pdf_selesai ?? false) : (bool) $modulSiswa->pdf_selesai;
    $videoDone = $isSubMode ? (bool) ($activeSubProgress->video_selesai ?? false) : (bool) $modulSiswa->video_selesai;
    $kuisDone = $isSubMode ? (bool) ($activeSubProgress->kuis_selesai ?? false) : (bool) $modulSiswa->kuis_selesai;
    $nilaiKuis = $isSubMode ? ($activeSubProgress->nilai_kuis ?? null) : $modulSiswa->nilai_kuis;
    $maxPercobaan = $quizAttemptStats['maxPercobaan'] ?? \App\Models\ModulSiswa::MAX_ATTEMPTS;
    $jumlahPercobaan = $quizAttemptStats['jumlahPercobaan'] ?? (int) ($isSubMode ? ($activeSubProgress->jumlah_percobaan ?? 0) : ($modulSiswa->jumlah_percobaan ?? 0));
    $sisaKesempatan = $quizAttemptStats['sisaKesempatan'] ?? max(0, $maxPercobaan - $jumlahPercobaan);
    $hasActiveAttempt = !empty($quizAttemptStats['activeAttempt']);
    $skorTerakhir = $quizAttemptStats['skorTerakhir'] ?? ($kuisDone ? $nilaiKuis : null);
    $formatSkor = fn($val) => $val === null ? '-' : (fmod((float) $val, 1) == 0.0 ? number_format((float) $val, 0) : number_format((float) $val, 2));
    $canStartOrRepeatQuiz = !$isBelumMulai && !$isKadaluarsa && ($sisaKesempatan > 0 || $hasActiveAttempt);

    $pdfUrl = $isSubMode
        ? route('siswa.modul.belajar', ['id' => $modulSiswa->id_modul_siswa, 'sub' => $activeSubMateri->id_sub_materi, 'step' => 'pdf'])
        : route('siswa.modul.belajar', ['id' => $modulSiswa->id_modul_siswa, 'step' => 'pdf']);
    $videoUrl = $isSubMode
        ? route('siswa.modul.belajar', ['id' => $modulSiswa->id_modul_siswa, 'sub' => $activeSubMateri->id_sub_materi, 'step' => 'video'])
        : route('siswa.modul.belajar', ['id' => $modulSiswa->id_modul_siswa, 'step' => 'video']);
    $selesaiPdfAction = $isSubMode
        ? route('siswa.modul.subMateri.selesaiPdf', [$modulSiswa->id_modul_siswa, $activeSubMateri->id_sub_materi])
        : route('siswa.modul.selesaiPdf', $modulSiswa->id_modul_siswa);
    $selesaiVideoAction = $isSubMode
        ? route('siswa.modul.subMateri.selesaiVideo', [$modulSiswa->id_modul_siswa, $activeSubMateri->id_sub_materi])
        : route('siswa.modul.selesaiVideo', $modulSiswa->id_modul_siswa);
    $kuisStartUrl = $isSubMode
        ? route('siswa.modul.subMateri.kuis', [$modulSiswa->id_modul_siswa, $activeSubMateri->id_sub_materi])
        : route('siswa.modul.kuis', $modulSiswa->id_modul_siswa);
    $kuisHasilUrl = $isSubMode
        ? route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $activeSubMateri->id_sub_materi])
        : route('siswa.modul.hasil', $modulSiswa->id_modul_siswa);
@endphp

<div class="container py-4">
    {{-- Header Modul --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <a href="{{ route('siswa.modul.index') }}" class="btn btn-light rounded-pill px-3 fw-bold border">
            <i class="fas fa-arrow-left me-1"></i> Kembali ke Modul Saya
        </a>
        <div class="d-flex align-items-center flex-wrap gap-2">
            @if($jpFormatted)
                <span class="badge rounded-pill px-3 py-2 bg-warning-subtle text-dark border border-warning-subtle fw-bold">
                    <i class="fas fa-clock text-warning me-1"></i> {{ $jpFormatted }} JP
                </span>
            @endif
            @if($effectiveMulai || $effectiveSelesai)
                <span class="badge rounded-pill px-3 py-2 bg-light text-dark border fw-semibold">
                    <i class="far fa-calendar-alt text-danger me-1"></i>
                    {{ $effectiveMulai ? \Carbon\Carbon::parse($effectiveMulai)->format('d/m/Y') : 'Aktif' }}
                    s/d
                    {{ $effectiveSelesai ? \Carbon\Carbon::parse($effectiveSelesai)->format('d/m/Y') : 'Tanpa Batas' }}
                </span>
            @endif
            <span class="badge rounded-pill px-3 py-2" style="background: {{ $folderColor }}; color: white;">
                <i class="fas fa-folder-open me-1"></i> Folder Modul
            </span>
            <h5 class="fw-bold mb-0 text-dark">{{ $m->judul }}</h5>
        </div>
    </div>

    {{-- Alert Tanggal Akses --}}
    @if($isBelumMulai)
        <div class="alert alert-secondary border-0 rounded-4 shadow-sm mb-4">
            <i class="fas fa-clock text-warning me-2"></i> Akses modul pembelajaran ini baru dibuka pada <strong>{{ \Carbon\Carbon::parse($effectiveMulai)->translatedFormat('d F Y') }}</strong>.
        </div>
    @elseif($isKadaluarsa && !$modulSiswa->kuis_selesai)
        <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4">
            <i class="fas fa-exclamation-triangle me-2"></i> Waktu pengerjaan modul ini telah berakhir pada <strong>{{ \Carbon\Carbon::parse($effectiveSelesai)->translatedFormat('d F Y') }}</strong>. Anda tidak dapat lagi mengerjakan Post Test modul ini.
        </div>
    @elseif($isKadaluarsa && $modulSiswa->kuis_selesai)
        <div class="alert alert-warning border-0 rounded-4 shadow-sm mb-4">
            <i class="fas fa-lock me-2"></i> Batas tanggal akses modul ini telah berakhir pada <strong>{{ \Carbon\Carbon::parse($effectiveSelesai)->translatedFormat('d F Y') }}</strong>. Akses mengulang Post Test dinonaktifkan dan nilai percobaan terakhir Anda otomatis dikunci.
        </div>
    @endif

    {{-- Flash Notifications --}}
    @if(session('success'))
        <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning border-0 rounded-4 shadow-sm mb-4">
            <i class="fas fa-exclamation-triangle me-2"></i> {{ session('warning') }}
        </div>
    @endif

    {{-- DAFTAR SUB MATERI DI DALAM MODUL --}}
    @if($isSubMode)
        <div class="content-card-white p-3 p-md-4 mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fas fa-layer-group text-primary me-2"></i>Sub Materi dalam Modul ({{ $subMateris->count() }} Sub Materi)
                    </h6>
                    <small class="text-muted">Setiap sub materi memiliki Bahan Ajar PDF, Video Pembelajaran, dan Post Test masing-masing.</small>
                </div>
                @if($modulSiswa->kuis_selesai)
                    <a href="{{ route('siswa.modul.hasil', $modulSiswa->id_modul_siswa) }}" class="btn btn-sm btn-success rounded-pill px-3 fw-bold">
                        <i class="fas fa-award me-1"></i> Ringkasan Hasil Modul ({{ number_format($modulSiswa->nilai_kuis ?? 0, 0) }})
                    </a>
                @endif
            </div>

            <div class="d-flex flex-wrap gap-2">
                @foreach($subMateris as $smIdx => $sm)
                    @php
                        $smProg = $progressMap->get($sm->id_sub_materi);
                        $smHasQuiz = $sm->soals->count() > 0;
                        $smDone = $smProg && $smProg->pdf_selesai && $smProg->video_selesai && (!$smHasQuiz || $smProg->kuis_selesai);
                        $isCurrent = $activeSubMateri->id_sub_materi === $sm->id_sub_materi;
                    @endphp
                    <a href="{{ route('siswa.modul.belajar', ['id' => $modulSiswa->id_modul_siswa, 'sub' => $sm->id_sub_materi]) }}"
                       class="sub-nav-card {{ $isCurrent ? 'active' : '' }} {{ $smDone ? 'done' : '' }}">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="badge {{ $smDone ? 'bg-success' : ($isCurrent ? 'bg-primary' : 'bg-secondary') }} rounded-pill" style="font-size: 0.68rem;">
                                Sub Materi #{{ $smIdx + 1 }}
                            </span>
                            @if($smDone)
                                <span class="text-success small fw-bold" style="font-size: 0.72rem;">
                                    <i class="fas fa-check-circle"></i>
                                    {{ $smHasQuiz && $smProg->nilai_kuis !== null ? 'Nilai: ' . number_format($smProg->nilai_kuis, 0) : 'Selesai' }}
                                </span>
                            @elseif($isCurrent)
                                <span class="text-primary small fw-bold" style="font-size: 0.7rem;">Aktif</span>
                            @endif
                        </div>
                        <div class="fw-bold text-dark small text-truncate" title="{{ $sm->judul }}">{{ $sm->judul }}</div>
                        <div class="d-flex flex-wrap gap-1 mt-auto" style="font-size: 0.68rem;">
                            <span class="badge {{ $smProg?->pdf_selesai ? 'bg-success-subtle text-success' : 'bg-white text-muted border' }}">
                                PDF {{ $smProg?->pdf_selesai ? '✓' : '' }}
                            </span>
                            <span class="badge {{ $smProg?->video_selesai ? 'bg-success-subtle text-success' : 'bg-white text-muted border' }}">
                                Video {{ $smProg?->video_selesai ? '✓' : '' }}
                            </span>
                            @if($smHasQuiz)
                                <span class="badge {{ $smProg?->kuis_selesai ? 'bg-success-subtle text-success' : 'bg-white text-muted border' }}">
                                    Post Test {{ $smProg?->kuis_selesai ? '✓' : '' }}
                                </span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    {{-- STEP PROGRESS BAR UNTUK SUB MATERI AKTIF --}}
    <div class="content-card-white p-3 mb-4">
        @if($isSubMode)
            <div class="text-center mb-3">
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-bold small text-wrap lh-base">
                    Sedang Mempelajari: {{ $activeSubMateri->judul }}
                </span>
                @if(!empty($activeSubMateri->deskripsi))
                    <div class="text-muted small mt-1">{{ $activeSubMateri->deskripsi }}</div>
                @endif
            </div>
        @endif

        <div class="d-flex justify-content-center align-items-center flex-wrap gap-3">
            {{-- Step 1: Bahan Ajar PDF --}}
            <a href="{{ $pdfUrl }}"
               class="step-pill {{ $activeStep === 'pdf' ? 'active' : ($pdfDone ? 'completed' : '') }}">
                <span class="badge rounded-circle p-1 bg-white {{ $activeStep === 'pdf' ? 'text-primary' : ($pdfDone ? 'text-success' : 'text-secondary') }}" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">
                    @if($pdfDone) ✓ @else 1 @endif
                </span>
                <span>1. Bahan Ajar PDF</span>
            </a>

            <i class="fas fa-chevron-right text-muted opacity-50 d-none d-md-block"></i>

            {{-- Step 2: Video Pembelajaran --}}
            @if($pdfDone)
                <a href="{{ $videoUrl }}"
                   class="step-pill {{ $activeStep === 'video' ? 'active' : ($videoDone ? 'completed' : '') }}">
                    <span class="badge rounded-circle p-1 bg-white {{ $activeStep === 'video' ? 'text-primary' : ($videoDone ? 'text-success' : 'text-secondary') }}" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">
                        @if($videoDone) ✓ @else 2 @endif
                    </span>
                    <span>2. Video Pembelajaran</span>
                </a>
            @else
                <span class="step-pill disabled" title="Selesaikan Bahan Ajar PDF terlebih dahulu">
                    <span class="badge rounded-circle p-1 bg-secondary text-white" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">2</span>
                    <span>2. Video Pembelajaran</span>
                </span>
            @endif

            <i class="fas fa-chevron-right text-muted opacity-50 d-none d-md-block"></i>

            {{-- Step 3: Post Test --}}
            @if($pdfDone && $videoDone)
                @if(!$hasQuiz)
                    <span class="step-pill completed">
                        <span class="badge rounded-circle p-1 bg-white text-success" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">✓</span>
                        <span>3. Tanpa Post Test (Selesai)</span>
                    </span>
                @elseif($kuisDone && !$hasActiveAttempt)
                    <a href="{{ $kuisHasilUrl }}" class="step-pill completed">
                        <span class="badge rounded-circle p-1 bg-white text-success" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">✓</span>
                        <span>3. Post Test Selesai ({{ $formatSkor($skorTerakhir) }})</span>
                    </a>
                @elseif(!$canStartOrRepeatQuiz)
                    <span class="step-pill disabled" title="{{ $isKadaluarsa ? 'Batas waktu akses modul berakhir' : 'Batas maksimal percobaan telah habis' }}">
                        <span class="badge rounded-circle p-1 bg-secondary text-white" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">
                            <i class="fas fa-lock" style="font-size: 0.7rem;"></i>
                        </span>
                        <span>3. Post Test (Terkunci)</span>
                    </span>
                @else
                    <button type="button" class="step-pill btn p-0 border-0 text-success fw-bold bg-success-subtle px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalMulaiKuis">
                        <span class="badge rounded-circle p-1 bg-success text-white" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">3</span>
                        <span>3. {{ $hasActiveAttempt ? 'Lanjutkan Post Test' : 'Post Test' }} ({{ $durasiMenit }} Mnt)</span>
                    </button>
                @endif
            @else
                <span class="step-pill disabled" title="Post Test terkunci sampai Anda menyelesaikan Bahan Ajar PDF dan Video Pembelajaran">
                    <span class="badge rounded-circle p-1 bg-secondary text-white" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fas fa-lock" style="font-size: 0.7rem;"></i>
                    </span>
                    <span>3. Post Test (Terkunci)</span>
                </span>
            @endif
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- TAMPILAN TAHAP 1: BAHAN AJAR PDF                                          --}}
    {{-- ========================================================================= --}}
    @if($activeStep === 'pdf')
        <div class="content-card-white p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold text-dark mb-1">
                        <i class="fas fa-file-pdf text-danger me-2"></i>Bahan Ajar PDF
                        @if($isSubMode) — {{ $activeSubMateri->judul }} @endif
                    </h5>
                    <small class="text-muted">Pelajari dan pahami dokumen bahan ajar PDF berikut ini secara seksama.</small>
                </div>
                @if($pdfDone)
                    <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill fw-bold">
                        <i class="fas fa-check-circle me-1"></i> Bahan Ajar PDF Selesai
                    </span>
                @endif
            </div>

            @php
                $allPdfFiles = collect();
                if ($isSubMode) {
                    foreach ($activeSubMateri->files as $f) {
                        $allPdfFiles->push([
                            'judul' => $f->judul_file,
                            'sub' => $activeSubMateri->judul,
                            'url' => route('siswa.modul.file.view', $f->id_file),
                        ]);
                    }
                } elseif (!empty($m->file_pdf)) {
                    $allPdfFiles->push([
                        'judul' => 'Dokumen PDF Modul Utama',
                        'sub' => 'Materi Utama',
                        'url' => route('siswa.modul.viewPdf', $modulSiswa->id_modul_siswa),
                    ]);
                }
            @endphp

            @if($allPdfFiles->isNotEmpty())
                <div class="row g-3 mb-4">
                    @foreach($allPdfFiles as $idx => $pdf)
                        <div class="col-md-6">
                            <div class="pdf-item-card d-flex justify-content-between align-items-center h-100 {{ $idx === 0 ? 'active-preview' : '' }}" data-pdf-url="{{ $pdf['url'] }}">
                                <div class="d-flex align-items-center gap-3 overflow-hidden">
                                    <div style="width: 42px; height: 42px; border-radius: 11px; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <i class="fas fa-file-pdf fa-lg"></i>
                                    </div>
                                    <div class="overflow-hidden">
                                        <h6 class="fw-bold text-dark mb-0 text-truncate small" title="{{ $pdf['judul'] }}">{{ $pdf['judul'] }}</h6>
                                        <span class="text-muted" style="font-size: 0.72rem;">{{ $pdf['sub'] }}</span>
                                    </div>
                                </div>
                                <div class="ms-2 flex-shrink-0 d-flex gap-1">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-bold btn-preview-pdf"
                                            data-url="{{ $pdf['url'] }}"
                                            data-title="{{ $pdf['judul'] }}">
                                        <i class="fas fa-eye me-1"></i> Pratinjau
                                    </button>
                                    <a href="{{ $pdf['url'] }}" target="_blank" class="btn btn-sm btn-light border rounded-pill px-2" title="Buka di tab baru">
                                        <i class="fas fa-external-link-alt text-muted"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mb-5">
                    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                        <span class="fw-bold small text-muted text-uppercase">
                            Pratinjau Dokumen: <span id="activePdfTitle" class="text-dark">{{ $allPdfFiles->first()['judul'] }}</span>
                        </span>
                        <a href="{{ $allPdfFiles->first()['url'] }}" id="activePdfFullLink" target="_blank" class="small text-danger fw-bold text-decoration-none">
                            <i class="fas fa-expand me-1"></i> Buka Layar Penuh
                        </a>
                    </div>
                    <div class="ratio ratio-16x9 rounded-4 overflow-hidden border shadow-sm" style="min-height: 480px;">
                        <iframe id="pdfPreviewIframe" src="{{ $allPdfFiles->first()['url'] }}" class="w-100 h-100 border-0"></iframe>
                    </div>
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-file-pdf fa-3x text-muted opacity-50 mb-3"></i>
                    <h6 class="fw-bold text-dark">Tidak Ada Bahan Ajar PDF Pada Sub Materi Ini</h6>
                    <p class="text-muted small">Silakan lanjutkan ke tahap Video Pembelajaran.</p>
                </div>
            @endif

            {{-- Tombol Bawah: Tandai Sudah Dibaca & Lanjut ke Video Pembelajaran --}}
            <div class="p-4 bg-light rounded-4 border text-center">
                @if(!$pdfDone)
                    <form action="{{ $selesaiPdfAction }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary rounded-pill px-5 py-3 fw-bold fs-6 shadow">
                            <i class="fas fa-check-circle me-2"></i> Tandai Sudah Dibaca &amp; Lanjut ke Video Pembelajaran <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </form>
                @else
                    <div class="d-flex justify-content-center align-items-center gap-3 flex-wrap">
                        <span class="text-success fw-bold">
                            <i class="fas fa-check-circle me-1"></i> Anda telah menyelesaikan Bahan Ajar PDF ini.
                        </span>
                        <a href="{{ $videoUrl }}" class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm">
                            Lanjut ke Video Pembelajaran <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- TAMPILAN TAHAP 2: VIDEO PEMBELAJARAN                                      --}}
    {{-- ========================================================================= --}}
    @if($activeStep === 'video')
        <div class="content-card-white p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold text-dark mb-1">
                        <i class="fas fa-video text-warning me-2"></i>Video Pembelajaran
                        @if($isSubMode) — {{ $activeSubMateri->judul }} @endif
                    </h5>
                    <small class="text-muted">Tonton seluruh video pembelajaran pada sub materi ini sebelum melanjutkan ke Post Test.</small>
                </div>
                <a href="{{ $pdfUrl }}" class="btn btn-outline-secondary rounded-pill px-3 py-2 fw-bold btn-sm">
                    <i class="fas fa-file-pdf text-danger me-1"></i> ← Kembali ke Bahan Ajar PDF
                </a>
            </div>

            @php
                $allVideos = collect();
                if ($isSubMode) {
                    foreach ($activeSubMateri->videos as $v) {
                        $allVideos->push([
                            'id' => $v->id_video,
                            'judul' => $v->judul_video,
                            'tipe' => $v->tipe_video,
                            'url' => $v->video_url,
                        ]);
                    }
                } elseif (!empty($m->video_url)) {
                    $allVideos->push([
                        'id' => 0,
                        'judul' => 'Video Modul Utama',
                        'tipe' => $m->tipe_video,
                        'url' => $m->video_url,
                    ]);
                }
            @endphp

            @if($allVideos->isNotEmpty())
                <div class="d-flex flex-column gap-4 mb-5">
                    @foreach($allVideos as $v)
                        <div class="p-3 bg-light rounded-4 border">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold text-dark mb-0">
                                    <i class="{{ $v['tipe'] == 'youtube' ? 'fab fa-youtube text-danger' : 'fas fa-play-circle text-primary' }} me-2"></i>
                                    {{ $v['judul'] }}
                                </h6>
                                <span class="badge {{ $v['tipe'] == 'youtube' ? 'bg-danger-subtle text-danger' : 'bg-primary-subtle text-primary' }} rounded-pill px-3 py-1 fw-bold small">
                                    {{ $v['tipe'] == 'youtube' ? 'YouTube Streaming' : 'Video' }}
                                </span>
                            </div>

                            @if($v['tipe'] === 'youtube')
                                @php
                                    preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $v['url'], $ytM);
                                    $ytCode = $ytM[1] ?? null;
                                @endphp
                                @if($ytCode)
                                    <div class="ratio ratio-16x9 rounded-3 overflow-hidden shadow-sm bg-black" style="max-height: 480px;">
                                        <iframe src="https://www.youtube.com/embed/{{ $ytCode }}" loading="lazy" allowfullscreen class="w-100 h-100 border-0"></iframe>
                                    </div>
                                @else
                                    <div class="p-4 text-center bg-white rounded-3 border">
                                        <a href="{{ $v['url'] }}" target="_blank" class="btn btn-outline-danger rounded-pill px-4 fw-bold">
                                            <i class="fab fa-youtube me-2"></i> Tonton di YouTube
                                        </a>
                                    </div>
                                @endif
                            @else
                                @php
                                    $isImage = preg_match('/\.(png|jpe?g|gif|webp)($|\?)/i', $v['url']);
                                    $videoStreamUrl = $v['id'] > 0 ? route('siswa.modul.video.stream', $v['id']) : asset('storage/' . $v['url']);
                                @endphp

                                @if($isImage)
                                    <div class="text-center p-4 bg-dark rounded-3 shadow-sm">
                                        <img src="{{ $videoStreamUrl }}" class="img-fluid rounded-3 mb-2" style="max-height: 400px;" alt="{{ $v['judul'] }}">
                                        <div class="alert alert-warning border-0 small mb-0 text-start">
                                            <i class="fas fa-info-circle me-1"></i> Berkas ini diunggah dengan format gambar preview. Format video yang didukung adalah <strong>.MP4</strong> dan <strong>.WebM</strong>.
                                        </div>
                                    </div>
                                @else
                                    <div class="ratio ratio-16x9 rounded-3 overflow-hidden shadow-sm bg-black" style="max-height: 480px;">
                                        <video controls preload="none" class="w-100 h-100" style="object-fit: contain;">
                                            <source src="{{ $videoStreamUrl }}" type="video/mp4">
                                            Browser Anda tidak mendukung tag video HTML5.
                                        </video>
                                    </div>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-video fa-3x text-muted opacity-50 mb-3"></i>
                    <h6 class="fw-bold text-dark">Tidak Ada Video Pembelajaran Pada Sub Materi Ini</h6>
                    <p class="text-muted small">Anda dapat menandai tahapan ini selesai untuk melanjutkan ke Post Test atau sub materi berikutnya.</p>
                </div>
            @endif

            {{-- Tombol Bawah: Tandai Video Pembelajaran Selesai --}}
            <div class="p-4 bg-light rounded-4 border text-center">
                @if(!$videoDone)
                    <form action="{{ $selesaiVideoAction }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-warning text-dark rounded-pill px-5 py-3 fw-bold fs-6 shadow">
                            <i class="fas fa-check-circle me-2"></i> Tandai Video Pembelajaran Selesai
                        </button>
                    </form>
                @else
                    <div class="d-flex justify-content-center align-items-center gap-3 flex-wrap">
                        <span class="text-success fw-bold">
                            <i class="fas fa-check-circle me-1"></i> Video Pembelajaran telah ditandai selesai.
                        </span>
                        @if($hasQuiz && ($hasActiveAttempt || !$kuisDone))
                            @if($canStartOrRepeatQuiz)
                                <button type="button" class="btn btn-success rounded-pill px-5 py-3 fw-bold fs-6 shadow" data-bs-toggle="modal" data-bs-target="#modalMulaiKuis">
                                    <i class="fas fa-pen-alt me-2"></i> {{ $hasActiveAttempt ? 'Lanjutkan Post Test' : 'Lanjutkan & Mulai Post Test' }}
                                </button>
                            @else
                                <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2 fw-bold">
                                    <i class="fas fa-lock me-1"></i> {{ $isKadaluarsa ? 'Deadline Lewat — Post Test Terkunci' : 'Batas Percobaan (3/3) Habis' }}
                                </span>
                            @endif
                        @elseif($hasQuiz && $kuisDone)
                            <a href="{{ $kuisHasilUrl }}" class="btn btn-outline-success rounded-pill px-4 py-2 fw-bold">
                                <i class="fas fa-trophy me-2"></i> Lihat Hasil Post Test (Skor Terakhir: {{ $formatSkor($skorTerakhir) }})
                            </a>
                        @endif
                    </div>

                    @if($hasQuiz)
                        <div class="mt-3 pt-3 border-top d-flex justify-content-center flex-wrap gap-3 small text-muted">
                            <span>Percobaan: <strong class="text-dark">{{ $jumlahPercobaan }} / {{ $maxPercobaan }}</strong></span>
                            <span>&bull; Sisa Kesempatan: <strong class="{{ $sisaKesempatan > 0 && !$isKadaluarsa ? 'text-success' : 'text-danger' }}">{{ $isKadaluarsa ? 0 : $sisaKesempatan }}x</strong></span>
                            <span>&bull; Skor Percobaan Terakhir: <strong class="text-primary">{{ $formatSkor($skorTerakhir) }}</strong></span>
                        </div>
                        <div class="small text-muted mt-1">
                            Nilai akhir yang dipakai sistem adalah nilai dari percobaan paling terakhir.
                        </div>
                    @endif
                @endif
            </div>
        </div>
    @endif
</div>

{{-- MODAL KONFIRMASI MULAI POST TEST --}}
@if($hasQuiz)
<div class="modal fade" id="modalMulaiKuis" tabindex="-1" aria-labelledby="modalMulaiKuisLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom p-4">
                <div class="d-flex align-items-center gap-2">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: #dcfce7; color: #15803d; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-clipboard-check fs-5"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalMulaiKuisLabel">Siap Memulai Post Test?</h5>
                        @if($isSubMode)
                            <small class="text-muted">{{ $activeSubMateri->judul }}</small>
                        @endif
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <div class="p-3 bg-light rounded-4 border">
                            <small class="text-muted text-uppercase fw-bold d-block" style="font-size: 0.7rem;">Waktu Pengerjaan</small>
                            <span class="fs-4 fw-bold text-primary">{{ $durasiMenit }} Menit</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-light rounded-4 border">
                            <small class="text-muted text-uppercase fw-bold d-block" style="font-size: 0.7rem;">Jumlah Soal</small>
                            <span class="fs-4 fw-bold text-success">{{ $totalSoal }} Butir Soal</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-light rounded-4 border">
                            <small class="text-muted text-uppercase fw-bold d-block" style="font-size: 0.7rem;">Sisa Kesempatan</small>
                            <span class="fs-5 fw-bold text-dark">{{ $isKadaluarsa ? 0 : $sisaKesempatan }} / {{ $maxPercobaan }}x</span>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 bg-light rounded-4 border">
                            <small class="text-muted text-uppercase fw-bold d-block" style="font-size: 0.7rem;">Skor Terakhir</small>
                            <span class="fs-5 fw-bold text-primary">{{ $formatSkor($skorTerakhir) }}</span>
                        </div>
                    </div>
                </div>

                <p class="text-dark mb-2 fw-semibold">
                    Anda telah menyelesaikan Bahan Ajar PDF dan Video Pembelajaran!
                </p>
                <p class="text-muted small mb-0">
                    Maksimal <strong>{{ $maxPercobaan }}x percobaan</strong> sebelum batas tanggal akses modul berakhir. <strong>Nilai akhir yang masuk ke rekap adalah nilai dari percobaan paling terakhir</strong> (menimpa nilai sebelumnya).
                </p>
            </div>
            <div class="modal-footer border-top p-3 px-4 d-flex justify-content-between">
                <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">
                    Batal / Pelajari Ulang
                </button>
                @if($canStartOrRepeatQuiz)
                    <a href="{{ $kuisStartUrl }}" class="btn btn-success rounded-pill px-5 py-2 fw-bold shadow">
                        <i class="fas fa-play me-2"></i> Lanjutkan &amp; Mulai Post Test
                    </a>
                @else
                    <button type="button" class="btn btn-secondary rounded-pill px-4 py-2 fw-bold" disabled>
                        <i class="fas fa-lock me-1"></i> Post Test Terkunci
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        @if($showQuizModal && $hasQuiz && !$kuisDone)
            const kuisModalEl = document.getElementById('modalMulaiKuis');
            if (kuisModalEl && typeof bootstrap !== 'undefined') {
                const kuisModal = new bootstrap.Modal(kuisModalEl);
                kuisModal.show();
            }
        @endif

        const previewIframe = document.getElementById('pdfPreviewIframe');
        const activePdfTitle = document.getElementById('activePdfTitle');
        const activePdfFullLink = document.getElementById('activePdfFullLink');

        document.querySelectorAll('.btn-preview-pdf').forEach(btn => {
            btn.addEventListener('click', function() {
                const url = this.dataset.url;
                const title = this.dataset.title;
                if (previewIframe && url) {
                    previewIframe.src = url;
                }
                if (activePdfTitle) {
                    activePdfTitle.textContent = title || 'Dokumen PDF';
                }
                if (activePdfFullLink && url) {
                    activePdfFullLink.href = url;
                }
                document.querySelectorAll('.pdf-item-card').forEach(c => c.classList.remove('active-preview'));
                this.closest('.pdf-item-card')?.classList.add('active-preview');
                previewIframe?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            });
        });
    });
</script>
@endpush
@endsection
