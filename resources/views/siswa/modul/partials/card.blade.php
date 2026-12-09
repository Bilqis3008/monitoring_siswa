@php
    $m = $ms->modul;
    $today = \Carbon\Carbon::today()->toDateString();
    $effectiveMulai = $ms->effective_tgl_mulai;
    $effectiveSelesai = $ms->effective_tgl_selesai;
    $isBelumMulai = $ms->isBeforeStartDate();
    $isKadaluarsa = $ms->isPastDeadline();
    $isLocked = $isBelumMulai || ($isKadaluarsa && !$ms->kuis_selesai);
    $maxAttempts = \App\Models\ModulSiswa::MAX_ATTEMPTS;
    $legacyPercobaan = (int) ($ms->jumlah_percobaan ?? 0);
    $legacySisa = max(0, $maxAttempts - $legacyPercobaan);

    $subMateris = $m->subMateris ?? collect();
    $subCount = $subMateris->count();
    $fileCount = $subMateris->sum(fn($sm) => $sm->files->count()) + (!empty($m->file_pdf) ? 1 : 0);
    $videoCount = $subMateris->sum(fn($sm) => $sm->videos->count()) + (!empty($m->video_url) ? 1 : 0);
    $soalCount = $subMateris->sum(fn($sm) => $sm->soals->count()) + ($m->soals ? $m->soals->whereNull('id_sub_materi')->count() : 0);
    $jpLabel = $m->jp_formatted ? $m->jp_formatted . ' JP' : null;

    $progressBySub = ($ms->subMateriProgress ?? collect())->keyBy('id_sub_materi');
    if ($subCount > 0) {
        $totalSteps = 0;
        $completedSteps = 0;
        foreach ($subMateris as $sm) {
            $smProg = $progressBySub->get($sm->id_sub_materi);
            $smHasQuiz = $sm->soals->count() > 0;
            $totalSteps += 2 + ($smHasQuiz ? 1 : 0);
            if ($smProg) {
                $completedSteps += ($smProg->pdf_selesai ? 1 : 0) + ($smProg->video_selesai ? 1 : 0) + ($smHasQuiz && $smProg->kuis_selesai ? 1 : 0);
            }
        }
        $progressPercent = $totalSteps > 0 ? (int) round(($completedSteps / $totalSteps) * 100) : 0;
    } else {
        $completedSteps = ($ms->pdf_selesai ? 1 : 0) + ($ms->video_selesai ? 1 : 0) + ($ms->kuis_selesai ? 1 : 0);
        $totalSteps = 3;
        $progressPercent = (int) round(($completedSteps / $totalSteps) * 100);
    }

    // Tema visual banner kartu agar bervariasi seperti e-learning modern
    $themes = [
        [
            'bg' => 'linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%)',
            'wave1' => 'rgba(255,255,255,0.16)',
            'wave2' => 'rgba(255,255,255,0.09)',
            'accent' => '#e0f2fe',
            'icon' => 'fa-laptop-code',
        ],
        [
            'bg' => 'linear-gradient(135deg, #1e293b 0%, #0f172a 100%)',
            'wave1' => 'rgba(255,255,255,0.10)',
            'wave2' => 'rgba(245,158,11,0.22)',
            'accent' => '#f8fafc',
            'icon' => 'fa-chart-bar',
        ],
        [
            'bg' => 'linear-gradient(135deg, #5eead4 0%, #14b8a6 100%)',
            'wave1' => 'rgba(255,255,255,0.28)',
            'wave2' => 'rgba(13,148,136,0.25)',
            'accent' => '#0f766e',
            'icon' => 'fa-layer-group',
        ],
        [
            'bg' => 'linear-gradient(135deg, #2563eb 0%, #4f46e5 100%)',
            'wave1' => 'rgba(255,255,255,0.16)',
            'wave2' => 'rgba(255,255,255,0.08)',
            'accent' => '#eff6ff',
            'icon' => 'fa-project-diagram',
        ],
        [
            'bg' => 'linear-gradient(135deg, #059669 0%, #047857 100%)',
            'wave1' => 'rgba(255,255,255,0.16)',
            'wave2' => 'rgba(255,255,255,0.08)',
            'accent' => '#ecfdf5',
            'icon' => 'fa-book-open',
        ],
        [
            'bg' => 'linear-gradient(135deg, #d97706 0%, #b45309 100%)',
            'wave1' => 'rgba(255,255,255,0.18)',
            'wave2' => 'rgba(255,255,255,0.10)',
            'accent' => '#fffbeb',
            'icon' => 'fa-graduation-cap',
        ],
    ];
    $theme = $themes[$m->id_modul % count($themes)];

    $subMateriPayload = $subMateris->map(function ($sm, $idx) use ($isLocked, $ms, $progressBySub) {
        $smProg = $progressBySub->get($sm->id_sub_materi);
        $smHasQuiz = $sm->soals->count() > 0;
        $smDone = $smProg && $smProg->pdf_selesai && $smProg->video_selesai && (!$smHasQuiz || $smProg->kuis_selesai);
        return [
            'urutan' => $idx + 1,
            'judul' => $sm->judul,
            'deskripsi' => $sm->deskripsi,
            'done' => $smDone,
            'nilai' => ($smProg && $smProg->kuis_selesai && $smProg->nilai_kuis !== null) ? number_format($smProg->nilai_kuis, 0) : null,
            'belajar_url' => $isLocked ? null : route('siswa.modul.belajar', ['id' => $ms->id_modul_siswa, 'sub' => $sm->id_sub_materi]),
            'files' => $sm->files->map(fn($f) => [
                'judul' => $f->judul_file,
                'url' => $isLocked ? null : route('siswa.modul.file.view', $f->id_file),
            ])->values(),
            'videos' => $sm->videos->map(fn($v) => [
                'judul' => $v->judul_video,
                'tipe' => $v->tipe_video,
            ])->values(),
            'soals_count' => $sm->soals->count(),
        ];
    })->values();

    $subSearchText = $subMateris->pluck('judul')->implode(' ');
    $pembimbingNama = $m->pembimbing->nama ?? 'Pembimbing Lapangan';
    $periodeText = ($effectiveMulai || $effectiveSelesai)
        ? ($effectiveMulai ? \Carbon\Carbon::parse($effectiveMulai)->format('d/m/Y') : '-') . ' s/d ' . ($effectiveSelesai ? \Carbon\Carbon::parse($effectiveSelesai)->format('d/m/Y') : '-')
        : 'Tanpa batas waktu';
@endphp

<div class="col-12 col-sm-6 col-lg-4 col-xl-3 modul-card-col"
     data-search="{{ strtolower($m->judul . ' ' . ($m->deskripsi ?? '') . ' ' . $subSearchText . ' ' . $pembimbingNama . ' ' . ($jpLabel ?? '')) }}"
     data-modul-title="{{ $m->judul }}"
     data-modul-desc="{{ $m->deskripsi ?? 'Modul pembelajaran siswa magang.' }}"
     data-pembimbing="{{ $pembimbingNama }}"
     data-periode="{{ $periodeText }}"
     data-jp="{{ $jpLabel ?? '' }}"
     data-pdf-done="{{ $ms->pdf_selesai ? '1' : '0' }}"
     data-video-done="{{ $ms->video_selesai ? '1' : '0' }}"
     data-kuis-done="{{ $ms->kuis_selesai ? '1' : '0' }}"
     data-nilai="{{ $ms->nilai_kuis !== null ? number_format($ms->nilai_kuis, 0) : '' }}"
     data-belajar-url="{{ !$isLocked ? route('siswa.modul.belajar', $ms->id_modul_siswa) : '' }}"
     data-hasil-url="{{ $ms->kuis_selesai ? route('siswa.modul.hasil', $ms->id_modul_siswa) : '' }}"
     data-submateris="{{ json_encode($subMateriPayload) }}">
    <div class="course-card">
        {{-- BANNER THUMBNAIL ATAS --}}
        @php $customBannerUrl = $m->banner_url; @endphp
        <div class="course-card-banner" style="{{ $customBannerUrl ? 'background: #0f172a;' : 'background: ' . $theme['bg'] . ';' }}">
            @if($customBannerUrl)
                <img src="{{ $customBannerUrl }}" alt="{{ $m->judul }}" class="course-banner-img" loading="lazy">
                <div class="course-banner-overlay" aria-hidden="true"></div>
            @else
                {{-- Pola gelombang dekoratif ala e-Warkop BPS --}}
                <svg class="course-banner-svg" viewBox="0 0 320 160" preserveAspectRatio="none" aria-hidden="true">
                    <path d="M0,110 C70,70 140,145 220,95 C265,68 295,82 320,70 L320,160 L0,160 Z" fill="{{ $theme['wave1'] }}"/>
                    <path d="M0,130 C90,100 170,155 260,115 C288,103 305,110 320,105 L320,160 L0,160 Z" fill="{{ $theme['wave2'] }}"/>
                    <circle cx="272" cy="36" r="44" fill="{{ $theme['wave2'] }}"/>
                </svg>

                <div class="course-banner-center">
                    <div class="course-banner-icon-box" style="color: {{ $theme['accent'] }};">
                        <i class="fas {{ $theme['icon'] }}"></i>
                    </div>
                    <div class="course-banner-label" style="color: {{ $theme['accent'] }};">
                        {{ Str::limit($m->judul, 34) }}
                    </div>
                </div>
            @endif

            {{-- Status Overlay Kiri Atas --}}
            @if($isBelumMulai)
                <span class="course-status-pill bg-dark text-white">
                    <i class="fas fa-lock me-1"></i> Belum Dibuka
                </span>
            @elseif($isKadaluarsa && !$ms->kuis_selesai)
                <span class="course-status-pill bg-danger text-white">
                    <i class="fas fa-ban me-1"></i> Berakhir
                </span>
            @elseif($ms->kuis_selesai)
                <span class="course-status-pill bg-success text-white">
                    <i class="fas fa-check-circle me-1"></i> Selesai
                </span>
            @endif

            {{-- Tombol Titik Tiga Kanan Atas --}}
            <div class="dropdown course-more-dropdown">
                <button class="course-more-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Menu Modul">
                    <i class="fas fa-ellipsis-h"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 small">
                    <li>
                        <button type="button" class="dropdown-item py-2 btn-open-submateri-modal">
                            <i class="fas fa-layer-group text-primary me-2"></i> Lihat Sub Materi ({{ $subCount }})
                        </button>
                    </li>
                    @if(!$isLocked)
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('siswa.modul.belajar', ['id' => $ms->id_modul_siswa, 'step' => 'pdf']) }}">
                                <i class="fas fa-file-pdf text-danger me-2"></i> Bahan Ajar PDF
                            </a>
                        </li>
                        @if($ms->pdf_selesai)
                            <li>
                                <a class="dropdown-item py-2" href="{{ route('siswa.modul.belajar', ['id' => $ms->id_modul_siswa, 'step' => 'video']) }}">
                                    <i class="fas fa-video text-warning me-2"></i> Video Pembelajaran
                                </a>
                            </li>
                        @endif
                        @if($ms->kuis_selesai)
                            <li>
                                <a class="dropdown-item py-2" href="{{ route('siswa.modul.hasil', $ms->id_modul_siswa) }}">
                                    <i class="fas fa-trophy text-success me-2"></i> Lihat Hasil Post Test
                                </a>
                            </li>
                        @endif
                    @endif
                </ul>
            </div>
        </div>

        {{-- KONTEN KARTU --}}
        <div class="course-card-body">
            {{-- Badge Kategori / Sub Materi & JP --}}
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2 flex-wrap">
                <div class="d-flex align-items-center gap-1 flex-wrap">
                    <button type="button"
                            class="course-category-pill border-0 btn-open-submateri-modal"
                            title="Klik untuk melihat rincian sub materi">
                        <i class="fas fa-layer-group"></i> {{ $subCount }} Sub Materi
                    </button>
                    @if($jpLabel)
                        <span class="badge rounded-pill" style="background: #fef3c7; color: #b45309; font-size: 0.72rem; font-weight: 700; padding: 4px 8px;">
                            <i class="fas fa-clock me-1"></i>{{ $jpLabel }}
                        </span>
                    @endif
                </div>

                <span class="text-muted" style="font-size: 0.72rem; font-weight: 600;">
                    {{ $fileCount }} PDF &bull; {{ $videoCount }} Video
                </span>
            </div>

            {{-- Judul Modul --}}
            <h6 class="course-card-title modul-title" title="{{ $m->judul }}">
                @if(!$isLocked)
                    <a href="{{ route('siswa.modul.belajar', $ms->id_modul_siswa) }}" class="text-decoration-none text-dark">
                        {{ $m->judul }}
                    </a>
                @else
                    {{ $m->judul }}
                @endif
            </h6>

            {{-- Daftar Ringkas Sub Materi di dalam Modul --}}
            <div class="course-submateri-preview">
                @if($subCount > 0)
                    @foreach($subMateris->take(2) as $smIdx => $sm)
                        @php
                            $smProg = $progressBySub->get($sm->id_sub_materi);
                            $smHasQuiz = $sm->soals->count() > 0;
                            $smDone = $smProg && $smProg->pdf_selesai && $smProg->video_selesai && (!$smHasQuiz || $smProg->kuis_selesai);
                        @endphp
                        <div class="course-submateri-item" title="{{ $sm->judul }}">
                            <span class="sub-dot {{ $smDone ? 'bg-success text-white' : '' }}">
                                @if($smDone) ✓ @else {{ $smIdx + 1 }} @endif
                            </span>
                            <span class="text-truncate">{{ $sm->judul }}</span>
                        </div>
                    @endforeach
                    @if($subCount > 2)
                        <button type="button" class="course-submateri-more btn-open-submateri-modal">
                            +{{ $subCount - 2 }} sub materi lainnya
                        </button>
                    @endif
                @else
                    <div class="text-muted fst-italic" style="font-size: 0.75rem;">
                        Materi utama modul ({{ $fileCount }} PDF, {{ $videoCount }} Video)
                    </div>
                @endif
            </div>

            {{-- Progress & CTA Bawah --}}
            <div class="course-card-footer mt-auto">
                <div class="d-flex justify-content-between align-items-center mb-1 gap-1" style="font-size: 0.76rem; color: #64748b;">
                    <span>{{ $completedSteps }} dari {{ $totalSteps }} tahapan selesai</span>
                    @if($effectiveSelesai)
                        <span title="Periode akses: {{ $periodeText }}" class="fw-semibold text-danger" style="font-size: 0.71rem;">
                            <i class="far fa-calendar-alt"></i>
                            s/d {{ \Carbon\Carbon::parse($effectiveSelesai)->translatedFormat('d M Y') }}
                        </span>
                    @elseif($effectiveMulai)
                        <span title="Periode akses: {{ $periodeText }}" style="font-size: 0.71rem;">
                            <i class="far fa-calendar-alt"></i>
                            Mulai {{ \Carbon\Carbon::parse($effectiveMulai)->translatedFormat('d M Y') }}
                        </span>
                    @endif
                </div>

                <div class="course-progress-track">
                    <div class="course-progress-fill" style="width: {{ $progressPercent }}%;"></div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-3" style="font-size: 0.8rem;">
                    <span class="text-dark">
                        <strong>{{ $progressPercent }}%</strong> Modul Selesai
                    </span>
                    @if($ms->kuis_selesai && $ms->nilai_kuis !== null)
                        <span class="badge bg-success-subtle text-success fw-bold rounded-pill px-2 py-1" style="font-size: 0.72rem;" title="Nilai dari percobaan paling terakhir">
                            Nilai Akhir: {{ fmod((float) $ms->nilai_kuis, 1) == 0.0 ? number_format((float) $ms->nilai_kuis, 0) : number_format((float) $ms->nilai_kuis, 2) }}
                            @if($isKadaluarsa)
                                <i class="fas fa-lock ms-1" title="Deadline berakhir, nilai dikunci"></i>
                            @elseif($subCount === 0)
                                &bull; {{ $legacyPercobaan }}/{{ $maxAttempts }}x
                            @endif
                        </span>
                    @elseif($soalCount > 0)
                        <span class="text-muted" style="font-size: 0.72rem;">{{ $soalCount }} Soal Post Test (Maks {{ $maxAttempts }}x)</span>
                    @endif
                </div>

                {{-- Tombol CTA Utama (Amber / Gold ala e-Warkop BPS) --}}
                @if($isBelumMulai)
                    <button type="button" class="btn-course-cta btn-course-disabled" disabled title="Modul baru dibuka pada {{ \Carbon\Carbon::parse($effectiveMulai)->translatedFormat('d F Y') }}">
                        <i class="fas fa-lock me-1"></i> Buka {{ \Carbon\Carbon::parse($effectiveMulai)->format('d/m/Y') }}
                    </button>
                @elseif($isKadaluarsa && !$ms->kuis_selesai)
                    <button type="button" class="btn-course-cta btn-course-disabled" disabled title="Waktu pengerjaan telah berakhir">
                        <i class="fas fa-ban me-1"></i> Waktu Berakhir
                    </button>
                @elseif($ms->kuis_selesai)
                    <div class="d-flex gap-2">
                        <a href="{{ route('siswa.modul.belajar', $ms->id_modul_siswa) }}" class="btn-course-cta flex-grow-1">
                            Lihat Modul
                        </a>
                        <a href="{{ route('siswa.modul.hasil', $ms->id_modul_siswa) }}" class="btn-course-secondary" title="Lihat Hasil Post Test">
                            <i class="fas fa-trophy"></i>
                        </a>
                    </div>
                @else
                    <a href="{{ route('siswa.modul.belajar', $ms->id_modul_siswa) }}" class="btn-course-cta">
                        @if($subCount > 0)
                            {{ $completedSteps > 0 ? 'Lanjut Belajar' : 'Lihat Modul' }}
                        @elseif($ms->video_selesai)
                            Kerjakan Post Test
                        @elseif($ms->pdf_selesai)
                            Video Pembelajaran
                        @else
                            Lihat Modul
                        @endif
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
