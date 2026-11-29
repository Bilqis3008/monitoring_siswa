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
        .media-container-box {
            border-radius: 16px;
            overflow: hidden;
            background: #000000;
        }
    </style>
@endpush

@section('body')
@php
    $m = $modulSiswa->modul;
    $folderColor = $m->warna_folder ?: '#2563eb';
    $today = \Carbon\Carbon::today()->toDateString();
    $isBelumMulai = $modulSiswa->tgl_mulai && $today < $modulSiswa->tgl_mulai;
    $isKadaluarsa = $modulSiswa->tgl_selesai && $today > $modulSiswa->tgl_selesai;
    $canWork = !$isBelumMulai && !$isKadaluarsa;
    $subMateris = $m->subMateris;
    $activeStep = $step ?? 'pdf';
@endphp

<div class="container py-4">
    {{-- Header Modul --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <a href="{{ route('siswa.modul.index') }}" class="btn btn-light rounded-pill px-3 fw-bold border">
            <i class="fas fa-arrow-left me-1"></i> Kembali ke Modul Saya
        </a>
        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill px-3 py-2" style="background: {{ $folderColor }}; color: white;">
                <i class="fas fa-folder-open me-1"></i> Folder Modul
            </span>
            <h5 class="fw-bold mb-0 text-dark">{{ $m->judul }}</h5>
        </div>
    </div>

    {{-- Alert Tanggal Akses --}}
    @if($isBelumMulai)
        <div class="alert alert-secondary border-0 rounded-4 shadow-sm mb-4">
            <i class="fas fa-clock text-warning me-2"></i> Akses modul pembelajaran ini baru dibuka pada <strong>{{ \Carbon\Carbon::parse($modulSiswa->tgl_mulai)->translatedFormat('d F Y') }}</strong>.
        </div>
    @elseif($isKadaluarsa && !$modulSiswa->kuis_selesai)
        <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4">
            <i class="fas fa-exclamation-triangle me-2"></i> Waktu pengerjaan modul ini telah berakhir pada <strong>{{ \Carbon\Carbon::parse($modulSiswa->tgl_selesai)->translatedFormat('d F Y') }}</strong>. Anda tidak dapat lagi mengerjakan kuis modul ini.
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

    {{-- STEP PROGRESS BAR --}}
    <div class="content-card-white p-3 mb-4">
        <div class="d-flex justify-content-center align-items-center flex-wrap gap-3">
            {{-- Step 1: PDF --}}
            <a href="{{ route('siswa.modul.belajar', ['id' => $modulSiswa->id_modul_siswa, 'step' => 'pdf']) }}" 
               class="step-pill {{ $activeStep === 'pdf' ? 'active' : ($modulSiswa->pdf_selesai ? 'completed' : '') }}">
                <span class="badge rounded-circle p-1 bg-white {{ $activeStep === 'pdf' ? 'text-primary' : ($modulSiswa->pdf_selesai ? 'text-success' : 'text-secondary') }}" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">
                    @if($modulSiswa->pdf_selesai) ✓ @else 1 @endif
                </span>
                <span>1. Pelajari PDF</span>
            </a>

            <i class="fas fa-chevron-right text-muted opacity-50 d-none d-md-block"></i>

            {{-- Step 2: Video --}}
            @if($modulSiswa->pdf_selesai)
                <a href="{{ route('siswa.modul.belajar', ['id' => $modulSiswa->id_modul_siswa, 'step' => 'video']) }}" 
                   class="step-pill {{ $activeStep === 'video' ? 'active' : ($modulSiswa->video_selesai ? 'completed' : '') }}">
                    <span class="badge rounded-circle p-1 bg-white {{ $activeStep === 'video' ? 'text-primary' : ($modulSiswa->video_selesai ? 'text-success' : 'text-secondary') }}" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">
                        @if($modulSiswa->video_selesai) ✓ @else 2 @endif
                    </span>
                    <span>2. Tonton Video</span>
                </a>
            @else
                <span class="step-pill disabled" title="Selesaikan materi PDF terlebih dahulu">
                    <span class="badge rounded-circle p-1 bg-secondary text-white" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">2</span>
                    <span>2. Tonton Video</span>
                </span>
            @endif

            <i class="fas fa-chevron-right text-muted opacity-50 d-none d-md-block"></i>

            {{-- Step 3: Kuis --}}
            @if($modulSiswa->pdf_selesai && $modulSiswa->video_selesai)
                @if($modulSiswa->kuis_selesai)
                    <a href="{{ route('siswa.modul.hasil', $modulSiswa->id_modul_siswa) }}" class="step-pill completed">
                        <span class="badge rounded-circle p-1 bg-white text-success" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">✓</span>
                        <span>3. Kuis Selesai ({{ $modulSiswa->nilai_kuis }})</span>
                    </a>
                @else
                    <button type="button" class="step-pill btn p-0 border-0 text-success fw-bold bg-success-subtle px-3 py-2" data-bs-toggle="modal" data-bs-target="#modalMulaiKuis">
                        <span class="badge rounded-circle p-1 bg-success text-white" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">3</span>
                        <span>3. Mulai Kuis ({{ $durasiMenit }} Mnt)</span>
                    </button>
                @endif
            @else
                <span class="step-pill disabled" title="Kuis terkunci sampai Anda menandai PDF dan Video telah selesai">
                    <span class="badge rounded-circle p-1 bg-secondary text-white" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">
                        <i class="fas fa-lock" style="font-size: 0.7rem;"></i>
                    </span>
                    <span>3. Kuis Pemahaman (Terkunci)</span>
                </span>
            @endif
        </div>
    </div>

    {{-- ========================================================================= --}}
    {{-- TAMPILAN TAHAP 1: HANYA MATERI PDF                                        --}}
    {{-- ========================================================================= --}}
    @if($activeStep === 'pdf')
        <div class="content-card-white p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold text-dark mb-1">
                        <i class="fas fa-file-pdf text-danger me-2"></i>Dokumen Materi PDF Pembelajaran
                    </h5>
                    <small class="text-muted">Pelajari dan pahami dokumen PDF materi berikut ini secara seksama.</small>
                </div>
                @if($modulSiswa->pdf_selesai)
                    <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill fw-bold">
                        <i class="fas fa-check-circle me-1"></i> PDF Telah Dibaca
                    </span>
                @endif
            </div>

            @php
                $allPdfFiles = collect();
                foreach($subMateris as $sm) {
                    foreach($sm->files as $f) {
                        $allPdfFiles->push([
                            'id' => $f->id_file,
                            'sub' => $sm->judul,
                            'judul' => $f->judul_file,
                            'url' => route('siswa.modul.file.view', $f->id_file),
                            'is_sub' => true
                        ]);
                    }
                }
                // Jika modul lama
                if(!empty($m->file_pdf)) {
                    $allPdfFiles->push([
                        'id' => 0,
                        'sub' => 'Materi Utama',
                        'judul' => 'Dokumen PDF Modul Utama',
                        'url' => route('siswa.modul.viewPdf', $modulSiswa->id_modul_siswa),
                        'is_sub' => false
                    ]);
                }
            @endphp

            @if($allPdfFiles->isNotEmpty())
                <div class="row g-3 mb-5">
                    @foreach($allPdfFiles as $idx => $pdf)
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded-4 border d-flex justify-content-between align-items-center h-100">
                                <div class="d-flex align-items-center gap-3 overflow-hidden">
                                    <div style="width: 44px; height: 44px; border-radius: 12px; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                        <i class="fas fa-file-pdf fa-lg"></i>
                                    </div>
                                    <div class="overflow-hidden">
                                        <span class="badge bg-white text-secondary border rounded-pill px-2 py-0 mb-1" style="font-size: 0.7rem;">{{ $pdf['sub'] }}</span>
                                        <h6 class="fw-bold text-dark mb-0 text-truncate" title="{{ $pdf['judul'] }}">{{ $pdf['judul'] }}</h6>
                                    </div>
                                </div>
                                <div class="ms-2 flex-shrink-0">
                                    <a href="{{ $pdf['url'] }}" target="_blank" class="btn btn-outline-danger rounded-pill px-3 py-2 fw-bold btn-sm shadow-sm">
                                        <i class="fas fa-external-link-alt me-1"></i> Buka PDF
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Preview Embed Dokumen Pertama untuk Kenyamanan Siswa --}}
                <div class="mb-5">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold small text-muted text-uppercase">Pratinjau Dokumen PDF</span>
                        <a href="{{ $allPdfFiles->first()['url'] }}" target="_blank" class="small text-danger fw-bold text-decoration-none">
                            <i class="fas fa-expand me-1"></i> Buka Layar Penuh
                        </a>
                    </div>
                    <div class="ratio ratio-16x9 rounded-4 overflow-hidden border shadow-sm" style="min-height: 480px;">
                        <iframe src="{{ $allPdfFiles->first()['url'] }}" class="w-100 h-100 border-0"></iframe>
                    </div>
                </div>
            @else
                <div class="text-center py-5">
                    <i class="fas fa-file-pdf fa-3x text-muted opacity-50 mb-3"></i>
                    <h6 class="fw-bold text-dark">Tidak Ada Dokumen PDF Pada Modul Ini</h6>
                    <p class="text-muted small">Anda dapat langsung melanjutkan ke Video Pembelajaran.</p>
                </div>
            @endif

            {{-- Tombol Bawah: Tandai Sudah Dibaca & Lanjut ke Video --}}
            <div class="p-4 bg-light rounded-4 border text-center">
                @if(!$modulSiswa->pdf_selesai)
                    <form action="{{ route('siswa.modul.selesaiPdf', $modulSiswa->id_modul_siswa) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary rounded-pill px-5 py-3 fw-bold fs-6 shadow">
                            <i class="fas fa-check-circle me-2"></i> Tandai Sudah Dibaca & Lanjut ke Video <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </form>
                @else
                    <div class="d-flex justify-content-center align-items-center gap-3 flex-wrap">
                        <span class="text-success fw-bold">
                            <i class="fas fa-check-circle me-1"></i> Anda telah menandai dokumen PDF ini sudah dibaca.
                        </span>
                        <a href="{{ route('siswa.modul.belajar', ['id' => $modulSiswa->id_modul_siswa, 'step' => 'video']) }}" class="btn btn-primary rounded-pill px-4 py-2 fw-bold shadow-sm">
                            Lanjut ke Video Pembelajaran <i class="fas fa-arrow-right ms-2"></i>
                        </a>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ========================================================================= --}}
    {{-- TAMPILAN TAHAP 2: HANYA MATERI VIDEO                                      --}}
    {{-- ========================================================================= --}}
    @if($activeStep === 'video')
        <div class="content-card-white p-4 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom flex-wrap gap-2">
                <div>
                    <h5 class="fw-bold text-dark mb-1">
                        <i class="fas fa-video text-warning me-2"></i>Video Pembelajaran Modul
                    </h5>
                    <small class="text-muted">Tonton seluruh penjelasan video berikut sebelum melanjutkan ke kuis pemahaman.</small>
                </div>
                {{-- Siswa dapat kembali akses halaman PDF kapan saja --}}
                <a href="{{ route('siswa.modul.belajar', ['id' => $modulSiswa->id_modul_siswa, 'step' => 'pdf']) }}" class="btn btn-outline-secondary rounded-pill px-3 py-2 fw-bold btn-sm">
                    <i class="fas fa-file-pdf text-danger me-1"></i> ← Kembali Akses Halaman PDF
                </a>
            </div>

            @php
                $allVideos = collect();
                foreach($subMateris as $sm) {
                    foreach($sm->videos as $v) {
                        $allVideos->push([
                            'id' => $v->id_video,
                            'sub' => $sm->judul,
                            'judul' => $v->judul_video,
                            'tipe' => $v->tipe_video,
                            'url' => $v->video_url,
                        ]);
                    }
                }
                if(!empty($m->video_url)) {
                    $allVideos->push([
                        'id' => 0,
                        'sub' => 'Materi Utama',
                        'judul' => 'Video Modul Utama',
                        'tipe' => $m->tipe_video,
                        'url' => $m->video_url,
                    ]);
                }
            @endphp

            @if($allVideos->isNotEmpty())
                <div class="d-flex flex-column gap-5 mb-5">
                    @foreach($allVideos as $idx => $v)
                        <div class="p-3 bg-light rounded-4 border">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <span class="badge bg-white text-secondary border rounded-pill px-2 py-0 mb-1" style="font-size: 0.72rem;">{{ $v['sub'] }}</span>
                                    <h6 class="fw-bold text-dark mb-0">
                                        <i class="{{ $v['tipe'] == 'youtube' ? 'fab fa-youtube text-danger' : 'fas fa-play-circle text-primary' }} me-2"></i>
                                        {{ $v['judul'] }}
                                    </h6>
                                </div>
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
                                        <iframe src="https://www.youtube.com/embed/{{ $ytCode }}" allowfullscreen class="w-100 h-100 border-0"></iframe>
                                    </div>
                                @else
                                    <div class="p-4 text-center bg-white rounded-3 border">
                                        <a href="{{ $v['url'] }}" target="_blank" class="btn btn-outline-danger rounded-pill px-4 fw-bold">
                                            <i class="fab fa-youtube me-2"></i> Tonton di YouTube
                                        </a>
                                    </div>
                                @endif
                            @else
                                {{-- Video Upload / Local File --}}
                                @php
                                    $isImage = preg_match('/\.(png|jpe?g|gif|webp)($|\?)/i', $v['url']);
                                    $videoStreamUrl = $v['id'] > 0 ? route('siswa.modul.video.stream', $v['id']) : asset('storage/' . $v['url']);
                                @endphp

                                @if($isImage)
                                    <div class="text-center p-4 bg-dark rounded-3 shadow-sm">
                                        <img src="{{ $videoStreamUrl }}" class="img-fluid rounded-3 mb-2" style="max-height: 400px;" alt="{{ $v['judul'] }}">
                                        <div class="alert alert-warning border-0 small mb-0 text-start">
                                            <i class="fas fa-info-circle me-1"></i> Berkas ini diunggah dengan format gambar preview. Untuk pemutaran video bergerak, format video yang didukung adalah <strong>.MP4</strong> dan <strong>.WebM</strong>.
                                        </div>
                                    </div>
                                @else
                                    <div class="ratio ratio-16x9 rounded-3 overflow-hidden shadow-sm bg-black" style="max-height: 480px;">
                                        <video controls class="w-100 h-100" style="object-fit: contain;">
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
                    <h6 class="fw-bold text-dark">Tidak Ada Video Pembelajaran Pada Modul Ini</h6>
                    <p class="text-muted small">Anda dapat langsung menyelesaikan tahapan ini dan lanjut ke kuis.</p>
                </div>
            @endif

            {{-- Tombol Bawah: Tandai Video Selesai Ditonton --}}
            <div class="p-4 bg-light rounded-4 border text-center">
                @if(!$modulSiswa->video_selesai)
                    <form action="{{ route('siswa.modul.selesaiVideo', $modulSiswa->id_modul_siswa) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-warning text-dark rounded-pill px-5 py-3 fw-bold fs-6 shadow">
                            <i class="fas fa-check-circle me-2"></i> Tandai Video Telah Selesai Ditonton
                        </button>
                    </form>
                @else
                    <div class="d-flex justify-content-center align-items-center gap-3 flex-wrap">
                        <span class="text-success fw-bold">
                            <i class="fas fa-check-circle me-1"></i> Video pembelajaran telah ditandai selesai ditonton.
                        </span>
                        @if($hasQuiz && !$modulSiswa->kuis_selesai)
                            <button type="button" class="btn btn-success rounded-pill px-5 py-3 fw-bold fs-6 shadow" data-bs-toggle="modal" data-bs-target="#modalMulaiKuis">
                                <i class="fas fa-pen-alt me-2"></i> Lanjutkan & Mulai Kuis Pemahaman
                            </button>
                        @elseif($modulSiswa->kuis_selesai)
                            <a href="{{ route('siswa.modul.hasil', $modulSiswa->id_modul_siswa) }}" class="btn btn-outline-success rounded-pill px-4 py-2 fw-bold">
                                <i class="fas fa-trophy me-2"></i> Lihat Hasil Kuis (Nilai: {{ $modulSiswa->nilai_kuis }})
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>

{{-- MODAL KONFIRMASI MULAI KUIS --}}
@if($hasQuiz)
<div class="modal fade" id="modalMulaiKuis" tabindex="-1" aria-labelledby="modalMulaiKuisLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom p-4">
                <div class="d-flex align-items-center gap-2">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: #dcfce7; color: #15803d; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-clipboard-check fs-5"></i>
                    </div>
                    <h5 class="modal-title fw-bold text-dark" id="modalMulaiKuisLabel">Siap Memulai Kuis?</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div class="row g-3 mb-4">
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
                </div>

                <p class="text-dark mb-2 fw-semibold">
                    Anda telah menyelesaikan materi Dokumen PDF dan Video Pembelajaran!
                </p>
                <p class="text-muted small mb-0">
                    Pastikan Anda telah memahami seluruh materi dengan baik. Begitu Anda menekan tombol <strong>Lanjutkan</strong>, waktu pengerjaan kuis akan otomatis mulai berjalan.
                </p>
            </div>
            <div class="modal-footer border-top p-3 px-4 d-flex justify-content-between">
                <button type="button" class="btn btn-light rounded-pill px-4 fw-bold" data-bs-dismiss="modal">
                    Batal / Pelajari Ulang
                </button>
                <a href="{{ route('siswa.modul.kuis', $modulSiswa->id_modul_siswa) }}" class="btn btn-success rounded-pill px-5 py-2 fw-bold shadow">
                    <i class="fas fa-play me-2"></i> Lanjutkan & Mulai Kuis
                </a>
            </div>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        @if($showQuizModal && $hasQuiz && !$modulSiswa->kuis_selesai)
            const kuisModalEl = document.getElementById('modalMulaiKuis');
            if (kuisModalEl && typeof bootstrap !== 'undefined') {
                const kuisModal = new bootstrap.Modal(kuisModalEl);
                kuisModal.show();
            }
        @endif
    });
</script>
@endpush
@endsection
