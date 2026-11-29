<?php $__env->startSection('title', 'Dashboard Dosen - Monitoring Siswa'); ?>
<?php $__env->startSection('body-class', 'dosen-dashboard-page'); ?>

<?php $__env->startPush('styles'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/dosen/style-dosen.css')); ?>">
    <style>
        /* Cohesive Typography & Card Styles matching BPS Section */
        .section-icon-badge {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            background: rgba(246, 194, 62, 0.15);
            color: #d39e00;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }
        .section-main-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 0.2rem;
        }
        .section-subtext {
            color: var(--text-grey);
            font-size: 0.9rem;
            font-weight: 400;
        }
        .btn-modern-siswa {
            background: #ffffff;
            color: var(--primary-blue);
            border: 1px solid #4e73df;
            font-size: 0.85rem;
            font-weight: 600;
            padding: 8px 18px;
            border-radius: 50px;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            text-decoration: none;
            box-shadow: 0 2px 6px rgba(78, 115, 223, 0.1);
        }
        .btn-modern-siswa:hover {
            background: var(--primary-blue);
            color: #ffffff;
            border-color: var(--primary-blue);
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(78, 115, 223, 0.25);
        }
        .btn-modern-modul {
            background: var(--primary-yellow);
            color: #ffffff;
            border: 1px solid var(--primary-yellow);
            font-size: 0.85rem;
            font-weight: 600;
            padding: 8px 18px;
            border-radius: 50px;
            transition: all 0.25s ease;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            text-decoration: none;
            box-shadow: 0 2px 6px rgba(246, 194, 62, 0.25);
        }
        .btn-modern-modul:hover {
            background: #e0aa26;
            color: #ffffff;
            border-color: #e0aa26;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(246, 194, 62, 0.35);
        }
        .progress-card-stat {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 22px;
            border: 1px solid var(--card-border);
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .progress-card-stat:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.08);
            border-color: var(--primary-yellow);
        }
        .kpi-title {
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--text-grey);
            margin-bottom: 6px;
            display: block;
        }
        .kpi-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--text-dark);
            line-height: 1.2;
            margin: 0;
        }
        .kpi-subratio {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-grey);
        }
        .kpi-bottom-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.85rem;
            color: var(--text-grey);
            font-weight: 500;
        }
        .kpi-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 0.76rem;
            font-weight: 600;
        }
        .kpi-badge-warning {
            background: rgba(246, 194, 62, 0.12);
            color: #b48006;
            border: 1px solid rgba(246, 194, 62, 0.25);
        }
        .kpi-badge-danger {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid #fee2e2;
        }
        .kpi-badge-success {
            background: #f0fdf4;
            color: #15803d;
            border: 1px solid #dcfce7;
        }
        .radial-progress-circle {
            width: 66px;
            height: 66px;
            border-radius: 50%;
            display: grid;
            place-items: center;
            position: relative;
            flex-shrink: 0;
            transition: transform 0.2s ease;
        }
        .progress-card-stat:hover .radial-progress-circle {
            transform: scale(1.05);
        }
        .radial-progress-inner {
            width: 52px;
            height: 52px;
            background: #ffffff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
        }
        .kpi-icon-box {
            width: 60px;
            height: 60px;
            border-radius: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            flex-shrink: 0;
            transition: transform 0.2s ease;
        }
        .progress-card-stat:hover .kpi-icon-box {
            transform: scale(1.06);
        }
        .kpi-icon-box.amber {
            background: rgba(246, 194, 62, 0.15);
            color: #d39e00;
            border-radius: 14px;
        }
        .kpi-icon-box.blue {
            background: rgba(78, 115, 223, 0.12);
            color: #4e73df;
            border-radius: 14px;
        }
        .bar-gradient-blue {
            background: linear-gradient(90deg, #38bdf8 0%, #2563eb 100%);
        }
        .bar-gradient-green {
            background: linear-gradient(90deg, #34d399 0%, #059669 100%);
        }
        .bar-gradient-amber {
            background: linear-gradient(90deg, #fbbf24 0%, #d97706 100%);
        }
        .student-progress-row {
            display: flex;
            align-items: center;
            padding: 14px 18px;
            background: #ffffff;
            border: 1px solid var(--card-border);
            border-radius: 16px;
            margin-bottom: 12px;
            transition: all 0.2s ease;
        }
        .student-progress-row:hover {
            background: #f8fafc;
            border-color: var(--primary-yellow);
            transform: translateX(4px);
        }
        .chart-box-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 24px;
            border: 1px solid var(--card-border);
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.05);
            height: 100%;
        }
        /* BPS Banner Logo Aspect Ratio & Contain */
        .fasilkom-banner .banner-icon-wrapper {
            width: 160px;
            height: 105px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            overflow: visible;
        }
        .fasilkom-banner .banner-icon-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
        }
        @media (max-width: 768px) {
            .fasilkom-banner .banner-icon-wrapper {
                width: 180px;
                height: 110px;
                margin: 0 auto 15px auto;
            }
        }
        /* =============================================
           UNIFIED TYPOGRAPHY & ICON PRESERVATION
           Matches BPS Section & preserves Font Awesome
           ============================================= */
        body, button, input, select, textarea, h1, h2, h3, h4, h5, h6, p, span:not([class*="fa-"]), a {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }
        .fa, .fas, .far, .fal, .fad, .fab, i[class*="fa-"], [class^="fa-"] {
            font-family: "Font Awesome 6 Free", "Font Awesome 5 Free", "FontAwesome" !important;
        }
    </style>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('scripts'); ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="<?php echo e(asset('assets/js/pembimbing/home-pembimbing.js')); ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Chart 1: Donut Modul & Status
            const ctxDonut = document.getElementById('chartModulDonut');
            if (ctxDonut) {
                new Chart(ctxDonut, {
                    type: 'doughnut',
                    data: {
                        labels: ['Modul Selesai', 'Belum Selesai', 'Logbook Pending'],
                        datasets: [{
                            data: [
                                <?php echo e($stats['modul_selesai'] ?? 0); ?>,
                                <?php echo e($stats['modul_belum_selesai'] ?? 0); ?>,
                                <?php echo e($stats['logbook_pending'] ?? 0); ?>

                            ],
                            backgroundColor: ['#10b981', '#cbd5e1', '#f59e0b'],
                            borderWidth: 2,
                            borderColor: '#ffffff',
                            hoverOffset: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    boxWidth: 12,
                                    padding: 15,
                                    font: { size: 12, weight: '600' }
                                }
                            }
                        },
                        cutout: '70%'
                    }
                });
            }

            // Chart 2: Bar Tren Kehadiran
            const ctxBar = document.getElementById('chartKehadiranBar');
            if (ctxBar) {
                const labels = <?php echo json_encode(array_column($stats['grafik_absensi'] ?? [], 'label'), 512) ?>;
                const hadirData = <?php echo json_encode(array_column($stats['grafik_absensi'] ?? [], 'hadir'), 512) ?>;
                const izinData = <?php echo json_encode(array_column($stats['grafik_absensi'] ?? [], 'izin'), 512) ?>;

                new Chart(ctxBar, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [
                            {
                                label: 'Hadir / Terlambat',
                                data: hadirData,
                                backgroundColor: '#3b82f6',
                                borderRadius: 6
                            },
                            {
                                label: 'Izin / Sakit',
                                data: izinData,
                                backgroundColor: '#f59e0b',
                                borderRadius: 6
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    boxWidth: 12,
                                    padding: 15,
                                    font: { size: 12, weight: '600' }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { stepSize: 1, precision: 0 },
                                grid: { color: '#f1f5f9' }
                            },
                            x: {
                                grid: { display: false }
                            }
                        }
                    }
                });
            }
        });
    </script>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('body'); ?>

    <div class="body-style">

        <div class="container">
            <!-- Hero Greeting -->
            <div class="welcome-banner">
                <div class="welcome-text d-flex align-items-center gap-4">
                    <div class="welcome-avatar">
                        <img src="<?php echo e($user->foto_profil ? asset('storage/' . $user->foto_profil) : 'https://ui-avatars.com/api/?name=' . urlencode($user->nama) . '&background=f6c23e&color=fff'); ?>" alt="Profile" class="rounded-circle" width="80" height="80" style="object-fit: cover; border: 4px solid #fff; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
                    </div>
                    <div>
                        <h1 class="welcome-title">Halo, <?php echo e($user->nama); ?>! 👋</h1>
                        <p class="welcome-subtitle">Selamat datang kembali di Website Magang BPS Kabupaten Muara Enim.</p>
                    </div>
                </div>
                <div class="welcome-status">
                    <span class="status-indicator-light">
                        <i class="fas fa-circle"></i> Sesi Aktif
                    </span>
                </div>
            </div>

            <!-- GRAFIS PROGRES & MONITORING BIMBINGAN -->
            <div class="mb-4">
                <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="section-icon-badge">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div>
                            <h4 class="section-main-title mb-0">Progres & Monitoring Siswa Bimbingan</h4>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="<?php echo e(route('pembimbing.siswa')); ?>" class="btn-modern-siswa">
                            <i class="fas fa-users"></i>
                            <span>Daftar Siswa</span>
                        </a>
                        <a href="<?php echo e(route('pembimbing.modul.index')); ?>" class="btn-modern-modul">
                            <i class="fas fa-book-reader"></i>
                            <span>Kelola Modul</span>
                        </a>
                    </div>
                </div>

                <!-- 4 KPI Progres Cards -->
                <div class="row g-3 mb-4">
                    <!-- KPI 1: Rata-rata Progres Magang Siswa -->
                    <div class="col-xl-3 col-md-6">
                        <div class="progress-card-stat h-100">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div>
                                    <span class="kpi-title">Progres Magang</span>
                                    <h2 class="kpi-number"><?php echo e($stats['avg_progress']); ?>%</h2>
                                </div>
                                <div class="radial-progress-circle" style="background: conic-gradient(#3b82f6 <?php echo e($stats['avg_progress'] * 3.6); ?>deg, #f1f5f9 0deg);">
                                    <div class="radial-progress-inner">
                                        <i class="fas fa-user-graduate text-primary"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="progress rounded-pill mb-3" style="height: 6px; background-color: #f1f5f9;">
                                <div class="progress-bar bar-gradient-blue rounded-pill" role="progressbar" style="width: <?php echo e($stats['avg_progress']); ?>%;" aria-valuenow="<?php echo e($stats['avg_progress']); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <div class="kpi-bottom-info">
                                <span><strong class="text-dark"><?php echo e($stats['siswa_aktif']); ?></strong> Siswa Aktif</span>
                                <span><strong class="text-success"><?php echo e($stats['siswa_selesai']); ?></strong> Selesai</span>
                            </div>
                        </div>
                    </div>

                    <!-- KPI 2: Modul & Kuis Pembelajaran -->
                    <div class="col-xl-3 col-md-6">
                        <div class="progress-card-stat h-100">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div>
                                    <span class="kpi-title">Modul & Kuis</span>
                                    <h2 class="kpi-number"><?php echo e($stats['modul_progress_rate']); ?>%</h2>
                                </div>
                                <div class="radial-progress-circle" style="background: conic-gradient(#10b981 <?php echo e($stats['modul_progress_rate'] * 3.6); ?>deg, #f1f5f9 0deg);">
                                    <div class="radial-progress-inner">
                                        <i class="fas fa-tasks text-success"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="progress rounded-pill mb-3" style="height: 6px; background-color: #f1f5f9;">
                                <div class="progress-bar bar-gradient-green rounded-pill" role="progressbar" style="width: <?php echo e($stats['modul_progress_rate']); ?>%;" aria-valuenow="<?php echo e($stats['modul_progress_rate']); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <div class="kpi-bottom-info">
                                <span><strong class="text-dark"><?php echo e($stats['modul_selesai']); ?>/<?php echo e($stats['total_modul_ditugaskan']); ?></strong> Selesai</span>
                                <span>Nilai: <strong class="text-primary"><?php echo e($stats['avg_nilai_kuis']); ?></strong></span>
                            </div>
                        </div>
                    </div>

                    <!-- KPI 3: Validasi Logbook -->
                    <div class="col-xl-3 col-md-6">
                        <div class="progress-card-stat h-100">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div>
                                    <span class="kpi-title">Logbook Siswa</span>
                                    <h2 class="kpi-number"><?php echo e($stats['logbook_pending']); ?></h2>
                                </div>
                                <div class="kpi-icon-box amber">
                                    <i class="fas fa-book-open"></i>
                                </div>
                            </div>
                            <div class="d-flex align-items-center mb-3">
                                <span class="kpi-badge kpi-badge-warning">
                                    <i class="fas fa-clock"></i> <?php echo e($stats['logbook_pending']); ?> Perlu Validasi
                                </span>
                            </div>
                            <div class="kpi-bottom-info">
                                <span>Total Terverifikasi</span>
                                <span class="fw-bold text-success"><?php echo e($stats['logbook_verified']); ?> Logbook</span>
                            </div>
                        </div>
                    </div>

                    <!-- KPI 4: Presensi Hari Ini -->
                    <div class="col-xl-3 col-md-6">
                        <div class="progress-card-stat h-100">
                            <div class="d-flex align-items-start justify-content-between mb-3">
                                <div>
                                    <span class="kpi-title">Presensi Hari Ini</span>
                                    <h2 class="kpi-number"><?php echo e($stats['hadir_hari_ini']); ?> <span class="kpi-subratio">/ <?php echo e($stats['siswa_aktif']); ?></span></h2>
                                </div>
                                <div class="kpi-icon-box blue">
                                    <i class="fas fa-user-check"></i>
                                </div>
                            </div>
                            <div class="d-flex align-items-center mb-3">
                                <?php if($stats['absensi_pending'] > 0): ?>
                                    <span class="kpi-badge kpi-badge-danger">
                                        <i class="fas fa-exclamation-circle"></i> <?php echo e($stats['absensi_pending']); ?> Menunggu Approval
                                    </span>
                                <?php else: ?>
                                    <span class="kpi-badge kpi-badge-success">
                                        <i class="fas fa-check-circle"></i> Seluruh Presensi Terverifikasi
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="kpi-bottom-info">
                                <span>Kehadiran Hari Ini</span>
                                <span class="fw-bold text-primary"><?php echo e($stats['siswa_aktif'] > 0 ? round(($stats['hadir_hari_ini'] / $stats['siswa_aktif']) * 100) : 0); ?>%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Grafis Visual (Charts & Progres List) -->
                <div class="row g-4 mb-4">
                    <!-- Chart 1: Donut Diagram Progres Modul & Logbook -->
                    <div class="col-lg-5">
                        <div class="chart-box-card">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h6 class="fw-bold mb-0 text-dark">
                                    <i class="fas fa-chart-pie text-primary me-2"></i> Distribusi Modul & Kegiatan
                                </h6>
                                <span class="badge bg-light text-muted border px-2 py-1">Real-time</span>
                            </div>
                            <div style="height: 240px; position: relative;">
                                <canvas id="chartModulDonut"></canvas>
                            </div>
                            <div class="row g-2 mt-2 pt-2 border-top text-center small text-muted">
                                <div class="col-4">
                                    <span class="d-block fw-bold text-success"><?php echo e($stats['modul_selesai']); ?></span>
                                    <span>Modul Selesai</span>
                                </div>
                                <div class="col-4">
                                    <span class="d-block fw-bold text-secondary"><?php echo e($stats['modul_belum_selesai']); ?></span>
                                    <span>Belum Selesai</span>
                                </div>
                                <div class="col-4">
                                    <span class="d-block fw-bold text-warning"><?php echo e($stats['logbook_pending']); ?></span>
                                    <span>Logbook Pending</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Chart 2: Batang Tren Presensi 7 Hari Terakhir -->
                    <div class="col-lg-7">
                        <div class="chart-box-card">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h6 class="fw-bold mb-0 text-dark">
                                    <i class="fas fa-chart-bar text-success me-2"></i> Tren Presensi Siswa (7 Hari Terakhir)
                                </h6>
                                <span class="badge bg-light text-muted border px-2 py-1">Harian</span>
                            </div>
                            <div style="height: 240px; position: relative;">
                                <canvas id="chartKehadiranBar"></canvas>
                            </div>
                            <div class="d-flex justify-content-between mt-2 pt-2 border-top small text-muted">
                                <span><i class="fas fa-info-circle me-1"></i> Data diperbarui otomatis berdasarkan absensi harian siswa bimbingan.</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Progres Individual Siswa Bimbingan Aktif -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4" style="background: #ffffff; border: 1px solid #e2e8f0;">
                    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold mb-1 text-dark">
                                <i class="fas fa-tasks text-warning me-2"></i> Progres Siswa Bimbingan Aktif
                            </h6>
                            <small class="text-muted">Kemajuan waktu magang dan status penyelesaian setiap siswa binaan.</small>
                        </div>
                        <a href="<?php echo e(route('pembimbing.siswa')); ?>" class="btn btn-sm btn-link text-decoration-none fw-semibold">
                            Lihat Semua Siswa <i class="fas fa-arrow-right ms-1"></i>
                        </a>
                    </div>

                    <?php $__empty_1 = true; $__currentLoopData = $stats['siswas_top']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div class="student-progress-row">
                            <div class="d-flex align-items-center gap-3" style="min-width: 260px;">
                                <img src="<?php echo e($s->foto_profil ? asset('storage/' . $s->foto_profil) : 'https://ui-avatars.com/api/?name=' . urlencode($s->nama) . '&background=0d6efd&color=fff'); ?>" 
                                     alt="<?php echo e($s->nama); ?>" class="rounded-circle" width="42" height="42" style="object-fit: cover; border: 2px solid #e2e8f0;">
                                <div>
                                    <a href="<?php echo e(route('pembimbing.siswa')); ?>" class="fw-bold text-dark text-decoration-none d-block">
                                        <?php echo e($s->nama); ?>

                                    </a>
                                    <small class="text-muted"><?php echo e($s->sekolah ?: 'Sekolah / Instansi'); ?> &bull; NISN: <?php echo e($s->nisn); ?></small>
                                </div>
                            </div>

                            <div class="flex-grow-1 px-4 d-none d-md-block">
                                <div class="d-flex justify-content-between align-items-center small mb-1">
                                    <span class="text-muted">
                                        Periode: <?php echo e($s->tgl_mulai_magang ? \Carbon\Carbon::parse($s->tgl_mulai_magang)->translatedFormat('d M') : '-'); ?> s/d <?php echo e($s->tgl_selesai_magang ? \Carbon\Carbon::parse($s->tgl_selesai_magang)->translatedFormat('d M Y') : '-'); ?>

                                    </span>
                                    <strong class="text-primary"><?php echo e($s->progress_percent); ?>% Selesai</strong>
                                </div>
                                <div class="progress rounded-pill" style="height: 8px; background-color: #f1f5f9;">
                                    <div class="progress-bar rounded-pill <?php echo e($s->progress_percent >= 80 ? 'bar-gradient-green' : ($s->progress_percent >= 40 ? 'bar-gradient-blue' : 'bar-gradient-amber')); ?>" 
                                         role="progressbar" style="width: <?php echo e($s->progress_percent); ?>%;" 
                                         aria-valuenow="<?php echo e($s->progress_percent); ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-2 ms-auto">
                                <span class="badge rounded-pill <?php echo e($s->progress_percent >= 100 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-primary-subtle text-primary border border-primary-subtle'); ?> px-3 py-2">
                                    <?php echo e($s->progress_percent >= 100 ? 'Siap Selesai' : 'Sedang Magang'); ?>

                                </span>
                                <a href="<?php echo e(route('pembimbing.siswa')); ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                    Detail
                                </a>
                            </div>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="fas fa-user-friends fa-2x mb-2 text-secondary opacity-50"></i>
                            <p class="mb-0">Belum ada siswa bimbingan aktif saat ini.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="home-premium-section">
                
                <!-- BPS Banner -->
                <div class="fasilkom-banner cursor-pointer" onclick="openSejarah()">
                    <div class="banner-icon-wrapper">
                        <img src="<?php echo e(asset('images/loogo.png')); ?>" alt="Logo BPS">
                    </div>
                    <div class="banner-content">
                        <h2 class="banner-title">Badan Pusat Statistik</h2>
                        <p class="banner-description">
                            Badan Pusat Statistik Kabupaten Muara Enim berkomitmen dalam penyediaan data statistik berkualitas untuk Indonesia Maju. 
                            Sistem ini membantu monitoring kegiatan magang siswa secara terpadu.
                        </p>
                        <div class="banner-badge">
                            <i class="fas fa-check-circle"></i>
                            Sistem Monitoring Magang Aktif
                        </div>
                    </div>
                    <div class="banner-more"><i class="fas fa-ellipsis-h"></i></div>
                </div>

                <!-- Tentang BPS -->
                <span class="section-title-sm">Tentang BPS Muara Enim</span>
                <div class="info-grid">
                    <div class="info-card" onclick="openVisiMisi()">
                        <div class="info-icon-box"><i class="fas fa-layer-group"></i></div>
                        <h3 class="info-card-title">Visi & Misi</h3>
                        <p class="info-card-text">
                            <?php echo e(Str::limit($informasi->visi, 100)); ?>

                        </p>
                    </div>

                    <div class="info-card">
                        <div class="info-icon-box"><i class="far fa-clock"></i></div>
                        <h3 class="info-card-title">Jam Operasional</h3>
                        <p class="info-card-text">
                            <?php echo nl2br(e($informasi->jam_operasional)); ?><br>
                            <?php echo e($informasi->deskripsi_jam_operasional); ?>

                        </p>
                    </div>

                    <a href="<?php echo e($informasi->link_maps); ?>" target="_blank" class="info-card-link">
                        <div class="info-card">
                            <div class="info-icon-box"><i class="fas fa-map-marker-alt"></i></div>
                            <h3 class="info-card-title">Lokasi</h3>
                            <p class="info-card-text">
                                <?php echo e($informasi->alamat_lokasi); ?>

                            </p>
                        </div>
                    </a>

                    <div class="info-card">
                        <div class="info-icon-box"><i class="fas fa-phone-alt"></i></div>
                        <h3 class="info-card-title">Kontak</h3>
                        <p class="info-card-text">
                            Email: <?php echo e($informasi->email_kontak); ?><br>
                            Telp: <?php echo e($informasi->telp_kontak); ?><br>
                            Website: <?php echo e($informasi->website_kontak); ?>

                        </p>
                    </div>
                </div>

                <span class="section-title-sm">Divisi</span>
                <div class="prodi-list-container">
                    <?php $__empty_1 = true; $__currentLoopData = $programStudis; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $prodi): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <div class="prodi-item-simple">
                            <div class="prodi-dot" style="background-color: <?php echo e($prodi->warna_dot); ?>"></div>
                            <span class="prodi-name"><?php echo e($prodi->nama); ?></span>
                            <span class="prodi-badge" style="color: <?php echo e($prodi->warna_dot); ?>; background-color: <?php echo e($prodi->warna_dot); ?>15; border-color: <?php echo e($prodi->warna_dot); ?>30">
                                <?php echo e($prodi->jenjang); ?>

                            </span>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <p class="text-muted small">Belum ada data program studi.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Visi Misi Modal -->
    <div id="visiMisiModal" class="modal-overlay" onclick="closeModal('visiMisiModal')">
        <div class="modal-container" onclick="event.stopPropagation()">
            <div class="modal-close" onclick="closeModal('visiMisiModal')">&times;</div>
            <h2 class="modal-title">Visi & Misi <?php echo e($informasi->nama_fakultas); ?></h2>
            <div class="modal-body">
                <h4>Visi</h4>
                <p><?php echo e($informasi->visi); ?></p>

                <h4>Misi</h4>
                <ul>
                    <?php $__currentLoopData = $informasi->misi_array; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $misi): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li><?php echo e($misi); ?></li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            </div>
        </div>
    </div>

    <!-- Sejarah Modal -->
    <div id="sejarahModal" class="modal-overlay" onclick="closeModal('sejarahModal')">
        <div class="modal-container" onclick="event.stopPropagation()">
            <div class="modal-close" onclick="closeModal('sejarahModal')">&times;</div>
            <h2 class="modal-title">Sejarah <?php echo e($informasi->nama_fakultas); ?></h2>
            <div class="modal-body">
                <p>
                    <?php echo nl2br(e($informasi->sejarah)); ?>

                </p>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>
<?php echo $__env->make('layouts.nav.pembimbing', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\SiswaMagang\resources\views/pembimbing/pembimbing.blade.php ENDPATH**/ ?>