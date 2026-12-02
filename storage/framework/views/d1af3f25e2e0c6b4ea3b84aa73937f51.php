<?php $__env->startSection('title', 'Modul Pembelajaran - Pembimbing Lapangan'); ?>
<?php $__env->startSection('body-class', 'dashboard-page'); ?>

<?php $__env->startPush('styles'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/admin/kelola-siswa.css')); ?>">
    <style>
        .content-card-white {
            background: #ffffff;
            border-radius: 20px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
            border: 1px solid #e2e8f0;
            overflow: hidden;
        }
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
        .action-group {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            white-space: nowrap;
        }
        .btn-act {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 34px;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: 700;
            border: 1px solid transparent;
            text-decoration: none;
            transition: all 0.2s ease;
            cursor: pointer;
            line-height: 1;
        }
        .btn-act:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .btn-act-view {
            padding: 0 14px;
            background: #eff6ff;
            color: #2563eb;
            border-color: #bfdbfe;
        }
        .btn-act-view:hover {
            background: #2563eb;
            color: #ffffff;
            border-color: #2563eb;
        }
        .btn-act-delete {
            width: 34px;
            padding: 0;
            background: #fef2f2;
            color: #dc2626;
            border-color: #fecaca;
        }
        .btn-act-delete:hover {
            background: #dc2626;
            color: #ffffff;
            border-color: #dc2626;
        }
    </style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('body'); ?>
<div class="management-container">
    <div class="admin-content-wrapper">
        
        <div class="management-header d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div class="header-title d-flex align-items-center gap-3">
                <div class="header-logo-icon" style="background: linear-gradient(135deg, #2563eb, #1d4ed8);">
                    <i class="fas fa-book-reader"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-1 text-dark">Modul Pembelajaran</h5>
                    <p class="text-muted mb-0">Kelola modul pembelajaran, sub materi, materi PDF, video pembelajaran, dan tugas kuis.</p>
                </div>
            </div>
            <div>
                <a href="<?php echo e(route('pembimbing.modul.create')); ?>" class="btn btn-primary rounded-pill px-4 shadow-sm py-2 fw-bold">
                    <i class="fas fa-plus me-2"></i> Tambah Modul Baru
                </a>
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

        
        <?php
            $totalFolders = $moduls->count();
            $totalSubMateri = $moduls->sum(fn($m) => $m->subMateris->count());
            $totalFiles = $moduls->sum(fn($m) => $m->subMateris->sum(fn($sm) => $sm->files->count()) + (!empty($m->file_pdf) ? 1 : 0));
            $totalVideos = $moduls->sum(fn($m) => $m->subMateris->sum(fn($sm) => $sm->videos->count()) + (!empty($m->video_url) ? 1 : 0));
        ?>
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-lg-3">
                <div class="stat-card-white d-flex align-items-center gap-3">
                    <div style="width: 48px; height: 48px; border-radius: 12px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fas fa-folder"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Total Modul</div>
                        <h5 class="fw-bold text-dark mb-0"><?php echo e($totalFolders); ?> Modul</h5>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="stat-card-white d-flex align-items-center gap-3">
                    <div style="width: 48px; height: 48px; border-radius: 12px; background: #ecfdf5; color: #059669; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fas fa-layer-group"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Total Sub Materi</div>
                        <h5 class="fw-bold text-dark mb-0"><?php echo e($totalSubMateri); ?> Sub Materi</h5>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="stat-card-white d-flex align-items-center gap-3">
                    <div style="width: 48px; height: 48px; border-radius: 12px; background: #fef2f2; color: #dc2626; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Total Dokumen PDF</div>
                        <h5 class="fw-bold text-dark mb-0"><?php echo e($totalFiles); ?> File PDF</h5>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="stat-card-white d-flex align-items-center gap-3">
                    <div style="width: 48px; height: 48px; border-radius: 12px; background: #fef3c7; color: #d97706; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                        <i class="fas fa-play-circle"></i>
                    </div>
                    <div>
                        <div class="text-muted small fw-semibold">Total Video Pembelajaran</div>
                        <h5 class="fw-bold text-dark mb-0"><?php echo e($totalVideos); ?> Video</h5>
                    </div>
                </div>
            </div>
        </div>

        
        <div class="content-card-white">
            <div class="p-3 px-4 bg-white border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <h6 class="fw-bold text-dark mb-0">
                        <i class="fas fa-table text-primary me-2"></i>Daftar Modul Pembelajaran
                    </h6>
                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3"><?php echo e($moduls->count()); ?> Data</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <input type="text" id="searchTableModul" class="form-control form-control-sm rounded-pill px-3" placeholder="Cari nama modul..." style="width: 220px;">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table-custom-white" id="tableModul">
                    <thead>
                        <tr>
                            <th width="4%" class="text-center">No</th>
                            <th width="29%">Informasi Modul</th>
                            <th width="18%">Sub Materi</th>
                            <th width="16%">Dokumen & Video</th>
                            <th width="14%">Tugas Kuis</th>
                            <th width="8%" class="text-center">Siswa</th>
                            <th width="11%" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $moduls; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <?php
                                $subCount = $m->subMateris->count();
                                $fileCount = $m->subMateris->sum(fn($sm) => $sm->files->count()) + (!empty($m->file_pdf) ? 1 : 0);
                                $videoCount = $m->subMateris->sum(fn($sm) => $sm->videos->count()) + (!empty($m->video_url) ? 1 : 0);
                                $hasAnyKuis = $m->subMateris->where('ada_kuis', true)->count() > 0 || $m->soals->count() > 0;
                                $soalCount = $m->subMateris->sum(fn($sm) => $sm->soals->count()) + $m->soals()->whereNull('id_sub_materi')->count();
                                $assignedCount = $m->modulSiswas->count();
                            ?>
                            <tr>
                                <td class="text-center text-muted fw-bold"><?php echo e($index + 1); ?></td>
                                <td>
                                    <div class="d-flex align-items-start gap-2">
                                        <div style="width: 38px; height: 38px; border-radius: 10px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0;" class="mt-1">
                                            <i class="fas fa-folder"></i>
                                        </div>
                                        <div>
                                            <a href="<?php echo e(route('pembimbing.modul.show', $m->id_modul)); ?>" class="fw-bold text-dark text-decoration-none hover-primary d-block mb-1">
                                                <?php echo e($m->judul); ?>

                                            </a>
                                            <div class="text-muted small">
                                                <?php echo e(Str::limit($m->deskripsi ?? 'Tidak ada deskripsi modul.', 80)); ?>

                                            </div>
                                            <?php if($m->jp_formatted): ?>
                                                <div class="mt-1">
                                                    <span class="badge bg-info-subtle text-info-emphasis rounded-pill px-2 py-0" style="font-size: 0.7rem;">
                                                        <i class="fas fa-clock me-1"></i><?php echo e($m->jp_formatted); ?> JP
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <span class="badge-submateri mb-1" style="width: fit-content;">
                                            <i class="fas fa-layer-group"></i> <?php echo e($subCount); ?> Sub Materi
                                        </span>
                                        <?php if($subCount > 0): ?>
                                            
                                        <?php else: ?>
                                            <small class="text-muted fst-italic">Belum ada sub materi</small>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1">
                                        <span class="badge-media bg-danger-subtle text-danger" style="width: fit-content;">
                                            <i class="fas fa-file-pdf"></i> <?php echo e($fileCount); ?> Dokumen 
                                        </span>
                                        <span class="badge-media bg-warning-subtle text-dark" style="width: fit-content;">
                                            <i class="fas fa-video text-warning"></i> <?php echo e($videoCount); ?> Video 
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <?php if($hasAnyKuis): ?>
                                        <div>
                                            <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 small fw-bold">
                                                <i class="fas fa-check-circle me-1"></i> Ada Kuis
                                            </span>
                                            <div class="text-muted small mt-1" style="font-size: 0.72rem;">
                                                <i class="fas fa-tasks text-muted me-1"></i> <?php echo e($soalCount); ?> Butir Soal
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1 small">
                                            <i class="fas fa-minus-circle me-1"></i> Tanpa Kuis
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1 fw-bold">
                                        <i class="fas fa-users text-primary me-1"></i> <?php echo e($assignedCount); ?>

                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="action-group">
                                        <a href="<?php echo e(route('pembimbing.modul.show', $m->id_modul)); ?>" class="btn-act btn-act-view" title="Buka Detail Modul & Sub Materi">
                                            <i class="fas fa-folder-open"></i> <span>Buka</span>
                                        </a>
                                        <form action="<?php echo e(route('pembimbing.modul.destroy', $m->id_modul)); ?>" method="POST" class="d-inline m-0 p-0" onsubmit="return confirm('Hapus modul ini beserta seluruh sub materi dan videonya?')">
                                            <?php echo csrf_field(); ?>
                                            <?php echo method_field('DELETE'); ?>
                                            <button type="submit" class="btn-act btn-act-delete" title="Hapus Modul">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="py-4">
                                        <div style="width: 68px; height: 68px; border-radius: 18px; background: #eff6ff; color: #2563eb; display: inline-flex; align-items: center; justify-content: center; font-size: 2rem;" class="mb-3">
                                            <i class="fas fa-book-open"></i>
                                        </div>
                                        <h6 class="fw-bold text-dark">Belum Ada Modul Pembelajaran</h6>
                                        <p class="text-muted small mb-3">Buat modul pembelajaran baru untuk mengelompokkan sub materi, PDF, video, dan tugas kuis siswa.</p>
                                        <a href="<?php echo e(route('pembimbing.modul.create')); ?>" class="btn btn-primary rounded-pill px-4 btn-sm fw-bold shadow-sm">
                                            <i class="fas fa-plus me-1"></i> Tambah Modul Sekarang
                                        </a>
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
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
    // Simple instant filter for table
    const searchInput = document.getElementById('searchTableModul');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase();
            document.querySelectorAll('#tableModul tbody tr').forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.nav.pembimbing', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\SiswaMagang\resources\views/pembimbing/modul/index.blade.php ENDPATH**/ ?>