<?php $__env->startSection('title', 'Modul Pembelajaran - Siswa Magang'); ?>
<?php $__env->startSection('body-class', 'dashboard-page'); ?>

<?php
    $totalModul = $modulSiswas->count();
    $modulsBelumSelesai = $modulSiswas->where('kuis_selesai', false);
    $modulsRiwayat = $modulSiswas->where('kuis_selesai', true);
    
    $selesaiCount = $modulsRiwayat->count();
    $prosesCount = $modulsBelumSelesai->count();
    $completedWithScores = $modulsRiwayat->whereNotNull('nilai_kuis');
    $avgScore = $completedWithScores->count() > 0 ? $completedWithScores->avg('nilai_kuis') : null;
?>

<?php $__env->startPush('styles'); ?>
    <style>
        .stat-card-white {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
            padding: 18px 20px;
            transition: all 0.2s ease;
        }
        .stat-card-white:hover {
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
            transform: translateY(-2px);
        }
        .tabs-modul-wrapper {
            background: #f1f5f9;
            padding: 6px;
            border-radius: 16px;
            width: 100%;
        }
        .tabs-modul-nav {
            display: flex;
            gap: 6px;
            width: 100%;
        }
        .tab-modul-btn {
            flex: 1;
            border: none;
            background: transparent;
            padding: 12px 18px;
            border-radius: 12px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.25s ease;
            color: #64748b;
            font-size: 0.9rem;
            text-align: center;
        }
        .tab-modul-btn:hover:not(.active) {
            background: rgba(37, 99, 235, 0.06);
            color: #2563eb;
        }
        .tab-modul-btn.active {
            background: #ffffff;
            color: #2563eb;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
        }
        .table-custom-white {
            width: 100%;
            margin-bottom: 0;
            vertical-align: middle;
        }
        .table-custom-white thead th {
            background: #f8fafc;
            color: #475569;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 14px 18px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .table-custom-white tbody td {
            padding: 16px 18px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            font-size: 0.875rem;
        }
        .table-custom-white tbody tr:hover {
            background-color: #f8fafc;
        }
        .table-custom-white tbody tr:last-child td {
            border-bottom: none;
        }
        .badge-submateri {
            background: #eff6ff;
            color: #2563eb;
            border-radius: 30px;
            padding: 4px 12px;
            font-size: 0.75rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .badge-media {
            border-radius: 30px;
            padding: 3px 10px;
            font-size: 0.72rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .search-box-custom {
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            border-radius: 50px;
            padding: 8px 18px;
            font-size: 0.85rem;
            width: 250px;
            outline: none;
            transition: all 0.2s;
        }
        .search-box-custom:focus {
            background: #ffffff;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
    </style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('body'); ?>
<div class="container py-4">
    
    <div class="d-flex align-items-center gap-3 mb-4">
        <div style="width: 48px; height: 48px; border-radius: 14px; background: linear-gradient(135deg, #2563eb, #1d4ed8); color: white; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
            <i class="fas fa-book-reader"></i>
        </div>
        <div>
            <h5 class="fw-bold mb-1 text-dark">Modul Pembelajaran Saya</h5>
            <p class="text-muted mb-0">Pelajari materi PDF, tonton video pengajaran, dan ikuti kuis berwaktu yang ditugaskan pembimbing.</p>
        </div>
    </div>

    <?php if(session('success')): ?>
        <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center bg-success-subtle text-success-emphasis">
            <i class="fas fa-check-circle fs-5 me-2"></i> <div><?php echo e(session('success')); ?></div>
        </div>
    <?php endif; ?>
    <?php if(session('error')): ?>
        <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center bg-danger-subtle text-danger-emphasis">
            <i class="fas fa-exclamation-triangle fs-5 me-2"></i> <div><?php echo e(session('error')); ?></div>
        </div>
    <?php endif; ?>

    
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="stat-card-white d-flex align-items-center gap-3">
                <div style="width: 44px; height: 44px; border-radius: 12px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                    <i class="fas fa-folder"></i>
                </div>
                <div>
                    <span class="text-muted small d-block" style="font-size: 0.75rem;">Total Modul</span>
                    <h5 class="fw-bold mb-0 text-dark"><?php echo e($totalModul); ?> Modul</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card-white d-flex align-items-center gap-3">
                <div style="width: 44px; height: 44px; border-radius: 12px; background: #fefce8; color: #ca8a04; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                    <i class="fas fa-hourglass-half"></i>
                </div>
                <div>
                    <span class="text-muted small d-block" style="font-size: 0.75rem;">Belum Dipelajari</span>
                    <h5 class="fw-bold mb-0 text-warning text-dark"><?php echo e($prosesCount); ?> Modul</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card-white d-flex align-items-center gap-3">
                <div style="width: 44px; height: 44px; border-radius: 12px; background: #f0fdf4; color: #16a34a; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <span class="text-muted small d-block" style="font-size: 0.75rem;">Riwayat Selesai</span>
                    <h5 class="fw-bold mb-0 text-success"><?php echo e($selesaiCount); ?> Modul</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card-white d-flex align-items-center gap-3">
                <div style="width: 44px; height: 44px; border-radius: 12px; background: #faf5ff; color: #9333ea; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; flex-shrink: 0;">
                    <i class="fas fa-award"></i>
                </div>
                <div>
                    <span class="text-muted small d-block" style="font-size: 0.75rem;">Rata-rata Nilai</span>
                    <h5 class="fw-bold mb-0 text-purple"><?php echo e($avgScore !== null ? number_format($avgScore, 0) : '-'); ?></h5>
                </div>
            </div>
        </div>
    </div>

    
    <div class="tabs-modul-wrapper mb-4">
        <div class="tabs-modul-nav" role="tablist">
            <button class="tab-modul-btn active" id="tab-belum-selesai" data-bs-toggle="pill" data-bs-target="#pills-belum-selesai" type="button" role="tab" aria-selected="true">
                <i class="fas fa-book-reader"></i>
                <span>Modul Belum Dipelajari</span>
                <span class="badge rounded-pill bg-warning text-dark ms-1" style="font-size: 0.75rem;"><?php echo e($prosesCount); ?></span>
            </button>

            <button class="tab-modul-btn" id="tab-riwayat-modul" data-bs-toggle="pill" data-bs-target="#pills-riwayat-modul" type="button" role="tab" aria-selected="false">
                <i class="fas fa-history"></i>
                <span>Riwayat Modul Dipelajari</span>
                <span class="badge rounded-pill bg-success text-white ms-1" style="font-size: 0.75rem;"><?php echo e($selesaiCount); ?></span>
            </button>
        </div>
    </div>

    
    <div class="tab-content" id="modulTabContent">

        
        <div class="tab-pane fade show active" id="pills-belum-selesai" role="tabpanel" aria-labelledby="tab-belum-selesai">
            <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
                <div class="p-4 d-flex justify-content-between align-items-center flex-wrap gap-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="fas fa-tasks text-primary me-2"></i>Daftar Modul yang Perlu Dipelajari
                        </h6>
                        <span class="badge bg-light text-muted border rounded-pill px-3 py-1 small fw-bold"><?php echo e($prosesCount); ?> Modul</span>
                    </div>
                    <div>
                        <input type="text" class="search-box-custom search-modul-input" data-target="#tableModulBelum" placeholder="Cari nama modul...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table-custom-white" id="tableModulBelum">
                        <thead>
                            <tr>
                                <th width="4%" class="text-center">No</th>
                                <th width="28%">Informasi Modul</th>
                                <th width="18%">Konten Materi</th>
                                <th width="18%">Periode Akses</th>
                                <th width="16%" class="text-center">Status Pengerjaan</th>
                                <th width="16%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $modulsBelumSelesai; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $ms): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <?php
                                    $m = $ms->modul;
                                    $today = \Carbon\Carbon::today()->toDateString();
                                    $isBelumMulai = $ms->tgl_mulai && $today < $ms->tgl_mulai;
                                    $isKadaluarsa = $ms->tgl_selesai && $today > $ms->tgl_selesai;

                                    $subCount = $m->subMateris ? $m->subMateris->count() : 0;
                                    $fileCount = $m->subMateris ? $m->subMateris->sum(fn($sm) => $sm->files->count()) : 0;
                                    if (!empty($m->file_pdf)) $fileCount++;
                                    $videoCount = $m->subMateris ? $m->subMateris->sum(fn($sm) => $sm->videos->count()) : 0;
                                    if (!empty($m->video_url)) $videoCount++;
                                ?>
                                <tr class="row-modul-item">
                                    <td class="text-center text-muted fw-bold"><?php echo e($loop->iteration); ?></td>
                                    <td>
                                        <div class="d-flex align-items-start gap-2">
                                            <div style="width: 38px; height: 38px; border-radius: 10px; background: <?php echo e($m->warna_folder ? $m->warna_folder . '15' : '#eff6ff'); ?>; color: <?php echo e($m->warna_folder ?: '#2563eb'); ?>; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;" class="mt-1">
                                                <i class="fas fa-folder"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark modul-title mb-1">
                                                    <?php echo e($m->judul); ?>

                                                </div>
                                                <div class="text-muted small" style="font-size: 0.78rem;">
                                                    <?php echo e(Str::limit($m->deskripsi ?? 'Modul pembelajaran siswa.', 85)); ?>

                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <span class="badge-submateri" style="width: fit-content;">
                                                <i class="fas fa-layer-group"></i> <?php echo e($subCount); ?> Sub Materi
                                            </span>
                                            <div class="d-flex gap-1 flex-wrap mt-1">
                                                <span class="badge-media bg-danger-subtle text-danger">
                                                    <i class="fas fa-file-pdf"></i> <?php echo e($fileCount); ?> PDF
                                                </span>
                                                <span class="badge-media bg-warning-subtle text-dark">
                                                    <i class="fas fa-video text-warning"></i> <?php echo e($videoCount); ?> Video
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if($ms->tgl_mulai || $ms->tgl_selesai): ?>
                                            <div>
                                                <div class="fw-semibold text-dark small">
                                                    <i class="fas fa-calendar-alt text-primary me-1"></i>
                                                    <?php echo e($ms->tgl_mulai ? \Carbon\Carbon::parse($ms->tgl_mulai)->format('d/m/Y') : '-'); ?> s/d <?php echo e($ms->tgl_selesai ? \Carbon\Carbon::parse($ms->tgl_selesai)->format('d/m/Y') : '-'); ?>

                                                </div>
                                                <?php if($isBelumMulai): ?>
                                                    <div class="text-warning small mt-1" style="font-size: 0.72rem;">
                                                        <i class="fas fa-clock me-1"></i> Buka: <?php echo e(\Carbon\Carbon::parse($ms->tgl_mulai)->translatedFormat('d M Y')); ?>

                                                    </div>
                                                <?php elseif($isKadaluarsa): ?>
                                                    <div class="text-danger small mt-1" style="font-size: 0.72rem;">
                                                        <i class="fas fa-ban me-1"></i> Waktu pengerjaan berakhir
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted small fst-italic">Tanpa batas waktu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if($isBelumMulai): ?>
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1 small">
                                                <i class="fas fa-lock me-1"></i> Belum Dibuka
                                            </span>
                                        <?php elseif($isKadaluarsa): ?>
                                            <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1 small">
                                                <i class="fas fa-times-circle me-1"></i> Berakhir
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-dark rounded-pill px-3 py-1 small fw-bold">
                                                <i class="fas fa-spinner fa-spin me-1"></i> Dalam Proses
                                            </span>
                                            <div class="text-muted mt-1" style="font-size: 0.72rem;">
                                                <?php if($ms->video_selesai): ?>
                                                    <span class="text-primary fw-semibold"><i class="fas fa-pen-alt me-1"></i>Tahap: Kuis</span>
                                                <?php elseif($ms->pdf_selesai): ?>
                                                    <span class="text-warning text-dark fw-semibold"><i class="fas fa-video me-1"></i>Tahap: Video</span>
                                                <?php else: ?>
                                                    <span class="text-danger fw-semibold"><i class="fas fa-file-pdf me-1"></i>Tahap: PDF</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if($isBelumMulai): ?>
                                            <button class="btn btn-sm btn-light border rounded-pill px-3 py-1 text-muted" disabled title="Modul ini baru dibuka pada <?php echo e(\Carbon\Carbon::parse($ms->tgl_mulai)->translatedFormat('d F Y')); ?>" style="font-size: 0.8rem;">
                                                <i class="fas fa-lock me-1"></i> Terkunci
                                            </button>
                                        <?php elseif($isKadaluarsa): ?>
                                            <button class="btn btn-sm btn-light border rounded-pill px-3 py-1 text-muted" disabled title="Waktu pengerjaan telah berakhir" style="font-size: 0.8rem;">
                                                <i class="fas fa-ban me-1"></i> Berakhir
                                            </button>
                                        <?php else: ?>
                                            <a href="<?php echo e(route('siswa.modul.belajar', $ms->id_modul_siswa)); ?>" class="btn btn-sm btn-primary rounded-pill px-3 py-1 fw-bold shadow-sm" style="font-size: 0.8rem;">
                                                <?php if($ms->video_selesai): ?>
                                                    <i class="fas fa-pen-alt me-1"></i> Kerjakan Kuis
                                                <?php elseif($ms->pdf_selesai): ?>
                                                    <i class="fas fa-play me-1"></i> Lanjut Video
                                                <?php else: ?>
                                                    <i class="fas fa-book-open me-1"></i> Mulai Belajar
                                                <?php endif; ?>
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="text-center text-muted">
                                            <i class="fas fa-check-circle fa-3x text-success mb-3 opacity-75"></i>
                                            <h6 class="fw-bold text-dark">Semua Modul Telah Selesai!</h6>
                                            <p class="small mb-0">Tidak ada modul yang tertunda. Anda dapat melihat modul yang telah diselesaikan pada tab <strong>Riwayat Modul Dipelajari</strong>.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        
        <div class="tab-pane fade" id="pills-riwayat-modul" role="tabpanel" aria-labelledby="tab-riwayat-modul">
            <div class="card border-0 shadow-sm rounded-4 bg-white overflow-hidden">
                <div class="p-4 d-flex justify-content-between align-items-center flex-wrap gap-3 border-bottom">
                    <div class="d-flex align-items-center gap-2">
                        <h6 class="fw-bold mb-0 text-dark">
                            <i class="fas fa-history text-success me-2"></i>Riwayat Modul yang Telah Diselesaikan
                        </h6>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 small fw-bold"><?php echo e($selesaiCount); ?> Modul Selesai</span>
                    </div>
                    <div>
                        <input type="text" class="search-box-custom search-modul-input" data-target="#tableModulRiwayat" placeholder="Cari nama riwayat modul...">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table-custom-white" id="tableModulRiwayat">
                        <thead>
                            <tr>
                                <th width="4%" class="text-center">No</th>
                                <th width="28%">Informasi Modul</th>
                                <th width="18%">Konten Materi</th>
                                <th width="18%">Waktu Selesai</th>
                                <th width="16%" class="text-center">Hasil & Nilai</th>
                                <th width="16%" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $__empty_1 = true; $__currentLoopData = $modulsRiwayat; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $ms): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <?php
                                    $m = $ms->modul;
                                    $subCount = $m->subMateris ? $m->subMateris->count() : 0;
                                    $fileCount = $m->subMateris ? $m->subMateris->sum(fn($sm) => $sm->files->count()) : 0;
                                    if (!empty($m->file_pdf)) $fileCount++;
                                    $videoCount = $m->subMateris ? $m->subMateris->sum(fn($sm) => $sm->videos->count()) : 0;
                                    if (!empty($m->video_url)) $videoCount++;
                                ?>
                                <tr class="row-modul-item">
                                    <td class="text-center text-muted fw-bold"><?php echo e($loop->iteration); ?></td>
                                    <td>
                                        <div class="d-flex align-items-start gap-2">
                                            <div style="width: 38px; height: 38px; border-radius: 10px; background: #f0fdf4; color: #16a34a; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;" class="mt-1">
                                                <i class="fas fa-folder-check"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark modul-title mb-1">
                                                    <?php echo e($m->judul); ?>

                                                </div>
                                                <div class="text-muted small" style="font-size: 0.78rem;">
                                                    <?php echo e(Str::limit($m->deskripsi ?? 'Modul pembelajaran siswa.', 85)); ?>

                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <span class="badge-submateri" style="width: fit-content; background: #f0fdf4; color: #16a34a;">
                                                <i class="fas fa-layer-group"></i> <?php echo e($subCount); ?> Sub Materi
                                            </span>
                                            <div class="d-flex gap-1 flex-wrap mt-1">
                                                <span class="badge-media bg-danger-subtle text-danger">
                                                    <i class="fas fa-file-pdf"></i> <?php echo e($fileCount); ?> PDF
                                                </span>
                                                <span class="badge-media bg-warning-subtle text-dark">
                                                    <i class="fas fa-video text-warning"></i> <?php echo e($videoCount); ?> Video
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if($ms->kuis_selesai_pada): ?>
                                            <div>
                                                <div class="fw-semibold text-dark small">
                                                    <i class="fas fa-calendar-check text-success me-1"></i>
                                                    <?php echo e(\Carbon\Carbon::parse($ms->kuis_selesai_pada)->translatedFormat('d F Y')); ?>

                                                </div>
                                                <div class="text-muted small mt-1" style="font-size: 0.72rem;">
                                                    <i class="fas fa-clock me-1"></i> Pukul <?php echo e(\Carbon\Carbon::parse($ms->kuis_selesai_pada)->format('H:i')); ?> WIB
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-success small fw-semibold"><i class="fas fa-check me-1"></i>Selesai</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1 fw-bold">
                                            <i class="fas fa-check-circle me-1"></i> Selesai
                                        </span>
                                        <?php if($ms->nilai_kuis !== null): ?>
                                            <div class="mt-1 small fw-bold text-dark" style="font-size: 0.85rem;">
                                                <i class="fas fa-award text-warning me-1"></i> Nilai: <span class="text-primary fs-6"><?php echo e(number_format($ms->nilai_kuis, 0)); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1 flex-wrap">
                                            <a href="<?php echo e(route('siswa.modul.hasil', $ms->id_modul_siswa)); ?>" class="btn btn-sm btn-outline-success rounded-pill px-3 py-1 fw-bold shadow-sm" style="font-size: 0.8rem;">
                                                <i class="fas fa-check-double me-1"></i> Hasil Kuis
                                            </a>
                                            <a href="<?php echo e(route('siswa.modul.belajar', $ms->id_modul_siswa)); ?>" class="btn btn-sm btn-light border rounded-pill px-3 py-1 text-muted" title="Buka dan pelajari ulang materi" style="font-size: 0.8rem;">
                                                <i class="fas fa-eye me-1"></i> Materi
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5">
                                        <div class="text-center text-muted">
                                            <i class="fas fa-history fa-3x mb-3 opacity-50"></i>
                                            <h6 class="fw-bold text-dark">Belum Ada Riwayat Modul</h6>
                                            <p class="small mb-0">Anda belum menyelesaikan modul pembelajaran. Silakan pelajari modul yang tersedia pada tab <strong>Modul Belum Dipelajari</strong>.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
    // Live Search Filter untuk masing-masing tabel tab
    document.querySelectorAll('.search-modul-input').forEach(input => {
        input.addEventListener('input', function() {
            const targetTableId = this.dataset.target;
            const query = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll(targetTableId + ' tbody tr.row-modul-item');

            rows.forEach(row => {
                const title = row.querySelector('.modul-title')?.textContent.toLowerCase() || '';
                const desc = row.textContent.toLowerCase();

                if (title.includes(query) || desc.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    });
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.nav.siswa', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\SiswaMagang\resources\views/siswa/modul/index.blade.php ENDPATH**/ ?>