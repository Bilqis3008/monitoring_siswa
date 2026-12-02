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
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
            padding: 16px 18px;
            transition: all 0.2s ease;
        }
        .stat-card-white:hover {
            box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
            transform: translateY(-2px);
        }

        /* Toolbar & Tabs ala e-Warkop BPS */
        .modul-toolbar {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 10px 16px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }
        .tabs-course-nav {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .tab-course-btn {
            border: none;
            background: transparent;
            padding: 9px 16px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.88rem;
            color: #64748b;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            position: relative;
            transition: all 0.2s ease;
        }
        .tab-course-btn:hover:not(.active) {
            color: #d97706;
            background: #fffbeb;
        }
        .tab-course-btn.active {
            color: #b45309;
            background: #fef3c7;
            font-weight: 700;
        }
        .search-box-custom {
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            border-radius: 50px;
            padding: 8px 16px 8px 38px;
            font-size: 0.85rem;
            width: 280px;
            max-width: 100%;
            outline: none;
            transition: all 0.2s;
        }
        .search-box-custom:focus {
            background: #ffffff;
            border-color: #f59e0b;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.14);
        }
        .search-input-wrap {
            position: relative;
        }
        .search-input-wrap i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.85rem;
        }

        /* Course Card ala My Courses e-Warkop BPS */
        .course-card {
            background: #ffffff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            display: flex;
            flex-direction: column;
            height: 100%;
            transition: transform 0.22s ease, box-shadow 0.22s ease;
        }
        .course-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 26px rgba(15, 23, 42, 0.09);
        }
        .course-card-banner {
            height: 152px;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 18px;
        }
        .course-banner-svg {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
        }
        .course-banner-center {
            position: relative;
            z-index: 1;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
        }
        .course-banner-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(4px);
            border: 1px solid rgba(255, 255, 255, 0.28);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
        }
        .course-banner-label {
            font-weight: 800;
            font-size: 0.82rem;
            letter-spacing: 0.3px;
            line-height: 1.25;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.12);
            max-width: 210px;
        }
        .course-status-pill {
            position: absolute;
            top: 10px;
            left: 10px;
            z-index: 2;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
        }
        .course-more-dropdown {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 3;
        }
        .course-more-btn {
            width: 30px;
            height: 30px;
            border-radius: 7px;
            border: none;
            background: rgba(255, 255, 255, 0.94);
            color: #334155;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.85rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.14);
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .course-more-btn:hover {
            background: #ffffff;
            color: #0f172a;
        }

        .course-card-body {
            padding: 16px;
            display: flex;
            flex-direction: column;
            flex: 1;
        }
        .course-category-pill {
            background: #e0f2fe;
            color: #0284c7;
            border-radius: 6px;
            padding: 4px 10px;
            font-size: 0.73rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .course-category-pill:hover {
            background: #bae6fd;
            color: #0369a1;
        }
        .course-card-title {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.4;
            margin-bottom: 10px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2.8em;
        }
        .course-card-title a:hover {
            color: #0d6efd !important;
        }

        /* Daftar ringkas sub materi di dalam kartu */
        .course-submateri-preview {
            background: #f8fafc;
            border: 1px solid #f1f5f9;
            border-radius: 8px;
            padding: 8px 10px;
            margin-bottom: 12px;
            min-height: 58px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 4px;
        }
        .course-submateri-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 0.75rem;
            color: #475569;
            font-weight: 500;
        }
        .course-submateri-item .sub-dot {
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 0.65rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .course-submateri-more {
            border: none;
            background: transparent;
            padding: 0;
            text-align: left;
            font-size: 0.72rem;
            font-weight: 700;
            color: #2563eb;
            cursor: pointer;
            margin-top: 2px;
        }
        .course-submateri-more:hover {
            text-decoration: underline;
        }

        /* Progress Bar & Tombol Amber */
        .course-progress-track {
            width: 100%;
            height: 6px;
            border-radius: 999px;
            background: #e5e7eb;
            overflow: hidden;
            margin-bottom: 6px;
        }
        .course-progress-fill {
            height: 100%;
            border-radius: 999px;
            background: #22c55e;
            transition: width 0.4s ease;
        }
        .btn-course-cta {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            background: #f59e0b;
            color: #ffffff;
            border: none;
            border-radius: 7px;
            padding: 9px 14px;
            font-size: 0.85rem;
            font-weight: 700;
            text-decoration: none;
            transition: background 0.18s ease, transform 0.15s ease;
            cursor: pointer;
        }
        .btn-course-cta:hover {
            background: #d97706;
            color: #ffffff;
        }
        .btn-course-disabled {
            background: #e2e8f0;
            color: #64748b;
            cursor: not-allowed;
        }
        .btn-course-disabled:hover {
            background: #e2e8f0;
            color: #64748b;
        }
        .btn-course-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            flex-shrink: 0;
            background: #ecfdf5;
            color: #16a34a;
            border: 1px solid #bbf7d0;
            border-radius: 7px;
            text-decoration: none;
            transition: all 0.18s ease;
        }
        .btn-course-secondary:hover {
            background: #16a34a;
            color: #ffffff;
        }
        .empty-state-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 48px 24px;
            text-align: center;
        }
    </style>
<?php $__env->stopPush(); ?>

<?php $__env->startSection('body'); ?>
<div class="container py-4">
    
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <div style="width: 48px; height: 48px; border-radius: 14px; background: linear-gradient(135deg, #f59e0b, #d97706); color: white; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                <i class="fas fa-book-reader"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-1 text-dark">Modul Pembelajaran Saya</h5>
                <p class="text-muted small mb-0">Pilih modul untuk mempelajari bahan ajar PDF, video pembelajaran, dan post test.</p>
            </div>
        </div>
    </div>

    <?php if(session('success')): ?>
        <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center bg-success-subtle text-success-emphasis">
            <i class="fas fa-check-circle fs-5 me-2"></i> <div><?php echo e(session('success')); ?></div>
        </div>
    <?php endif; ?>
    <?php if(session('warning')): ?>
        <div class="alert alert-warning border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center bg-warning-subtle text-warning-emphasis">
            <i class="fas fa-exclamation-triangle fs-5 me-2"></i> <div><?php echo e(session('warning')); ?></div>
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
                <div style="width: 42px; height: 42px; border-radius: 12px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0;">
                    <i class="fas fa-folder"></i>
                </div>
                <div>
                    <span class="text-muted small d-block" style="font-size: 0.74rem;">Total Modul</span>
                    <h5 class="fw-bold mb-0 text-dark"><?php echo e($totalModul); ?> Modul</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card-white d-flex align-items-center gap-3">
                <div style="width: 42px; height: 42px; border-radius: 12px; background: #fefce8; color: #ca8a04; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0;">
                    <i class="fas fa-hourglass-half"></i>
                </div>
                <div>
                    <span class="text-muted small d-block" style="font-size: 0.74rem;">Belum Selesai</span>
                    <h5 class="fw-bold mb-0 text-dark"><?php echo e($prosesCount); ?> Modul</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card-white d-flex align-items-center gap-3">
                <div style="width: 42px; height: 42px; border-radius: 12px; background: #f0fdf4; color: #16a34a; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div>
                    <span class="text-muted small d-block" style="font-size: 0.74rem;">Riwayat Selesai</span>
                    <h5 class="fw-bold mb-0 text-success"><?php echo e($selesaiCount); ?> Modul</h5>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat-card-white d-flex align-items-center gap-3">
                <div style="width: 42px; height: 42px; border-radius: 12px; background: #faf5ff; color: #9333ea; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0;">
                    <i class="fas fa-award"></i>
                </div>
                <div>
                    <span class="text-muted small d-block" style="font-size: 0.74rem;">Rata-rata Nilai</span>
                    <h5 class="fw-bold mb-0 text-dark"><?php echo e($avgScore !== null ? number_format($avgScore, 0) : '-'); ?></h5>
                </div>
            </div>
        </div>
    </div>

    
    <div class="modul-toolbar mb-4">
        <div class="tabs-course-nav" role="tablist">
            <button class="tab-course-btn active" id="tab-semua-modul" data-bs-toggle="pill" data-bs-target="#pills-semua-modul" type="button" role="tab" aria-selected="true">
                <i class="fas fa-th-large"></i>
                <span>Semua Modul</span>
                <span class="badge rounded-pill bg-secondary-subtle text-dark"><?php echo e($totalModul); ?></span>
            </button>

            <button class="tab-course-btn" id="tab-belum-selesai" data-bs-toggle="pill" data-bs-target="#pills-belum-selesai" type="button" role="tab" aria-selected="false">
                <i class="fas fa-book-reader"></i>
                <span>Belum Dipelajari</span>
                <span class="badge rounded-pill bg-warning text-dark"><?php echo e($prosesCount); ?></span>
            </button>

            <button class="tab-course-btn" id="tab-riwayat-modul" data-bs-toggle="pill" data-bs-target="#pills-riwayat-modul" type="button" role="tab" aria-selected="false">
                <i class="fas fa-history"></i>
                <span>Riwayat Selesai</span>
                <span class="badge rounded-pill bg-success text-white"><?php echo e($selesaiCount); ?></span>
            </button>
        </div>

        <div class="search-input-wrap">
            <i class="fas fa-search"></i>
            <input type="text" id="globalSearchModul" class="search-box-custom" placeholder="Cari modul atau sub materi...">
        </div>
    </div>

    
    <div class="tab-content" id="modulTabContent">

        
        <div class="tab-pane fade show active" id="pills-semua-modul" role="tabpanel" aria-labelledby="tab-semua-modul">
            <?php if($modulSiswas->isNotEmpty()): ?>
                <div class="row g-4 modul-grid-row">
                    <?php $__currentLoopData = $modulSiswas; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ms): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php echo $__env->make('siswa.modul.partials.card', ['ms' => $ms], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <div class="empty-state-card d-none search-empty-state mt-2">
                    <i class="fas fa-search fa-2x text-muted opacity-50 mb-2"></i>
                    <h6 class="fw-bold text-dark mb-1">Modul Tidak Ditemukan</h6>
                    <p class="text-muted small mb-0">Coba gunakan kata kunci nama modul atau sub materi yang lain.</p>
                </div>
            <?php else: ?>
                <div class="empty-state-card">
                    <i class="fas fa-folder-open fa-3x text-muted opacity-50 mb-3"></i>
                    <h6 class="fw-bold text-dark">Belum Ada Modul Pembelajaran</h6>
                    <p class="text-muted small mb-0">Pembimbing lapangan belum menugaskan modul pembelajaran kepada Anda.</p>
                </div>
            <?php endif; ?>
        </div>

        
        <div class="tab-pane fade" id="pills-belum-selesai" role="tabpanel" aria-labelledby="tab-belum-selesai">
            <?php if($modulsBelumSelesai->isNotEmpty()): ?>
                <div class="row g-4 modul-grid-row">
                    <?php $__currentLoopData = $modulsBelumSelesai; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ms): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php echo $__env->make('siswa.modul.partials.card', ['ms' => $ms], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <div class="empty-state-card d-none search-empty-state mt-2">
                    <i class="fas fa-search fa-2x text-muted opacity-50 mb-2"></i>
                    <h6 class="fw-bold text-dark mb-1">Modul Tidak Ditemukan</h6>
                    <p class="text-muted small mb-0">Coba gunakan kata kunci nama modul atau sub materi yang lain.</p>
                </div>
            <?php else: ?>
                <div class="empty-state-card">
                    <i class="fas fa-check-circle fa-3x text-success mb-3 opacity-75"></i>
                    <h6 class="fw-bold text-dark">Semua Modul Telah Selesai!</h6>
                    <p class="text-muted small mb-0">Tidak ada modul yang tertunda. Anda dapat melihat modul yang telah diselesaikan pada tab <strong>Riwayat Selesai</strong>.</p>
                </div>
            <?php endif; ?>
        </div>

        
        <div class="tab-pane fade" id="pills-riwayat-modul" role="tabpanel" aria-labelledby="tab-riwayat-modul">
            <?php if($modulsRiwayat->isNotEmpty()): ?>
                <div class="row g-4 modul-grid-row">
                    <?php $__currentLoopData = $modulsRiwayat; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $ms): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <?php echo $__env->make('siswa.modul.partials.card', ['ms' => $ms], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </div>
                <div class="empty-state-card d-none search-empty-state mt-2">
                    <i class="fas fa-search fa-2x text-muted opacity-50 mb-2"></i>
                    <h6 class="fw-bold text-dark mb-1">Riwayat Modul Tidak Ditemukan</h6>
                    <p class="text-muted small mb-0">Coba gunakan kata kunci nama modul atau sub materi yang lain.</p>
                </div>
            <?php else: ?>
                <div class="empty-state-card">
                    <i class="fas fa-history fa-3x text-muted mb-3 opacity-50"></i>
                    <h6 class="fw-bold text-dark">Belum Ada Riwayat Modul</h6>
                    <p class="text-muted small mb-0">Anda belum menyelesaikan modul pembelajaran. Silakan pelajari modul yang tersedia pada tab <strong>Belum Dipelajari</strong>.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>


<div class="modal fade" id="modalDetailSubMateri" tabindex="-1" aria-labelledby="modalDetailSubMateriLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <span class="badge bg-info-subtle text-info-emphasis rounded-pill px-3 py-1 mb-1 small fw-bold">
                        <i class="fas fa-layer-group me-1"></i> Rincian Sub Materi Modul
                    </span>
                    <h5 class="modal-title fw-bold text-dark mb-0" id="modalSubModulTitle">Judul Modul</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small mb-3" id="modalSubModulDesc"></p>

                <div class="d-flex flex-wrap gap-2 mb-4 pb-3 border-bottom small">
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2">
                        <i class="fas fa-user-tie text-primary me-1"></i> <span id="modalSubPembimbing"></span>
                    </span>
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2">
                        <i class="far fa-calendar-alt text-warning me-1"></i> <span id="modalSubPeriode"></span>
                    </span>
                    <span class="badge bg-warning-subtle text-dark border rounded-pill px-3 py-2 d-none" id="modalSubJpBadge">
                        <i class="fas fa-clock text-warning me-1"></i> <strong id="modalSubJp"></strong>
                    </span>
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2 d-none" id="modalSubNilaiBadge">
                        <i class="fas fa-award text-success me-1"></i> Nilai Post Test: <strong id="modalSubNilai"></strong>
                    </span>
                </div>

                <div class="d-flex gap-2 flex-wrap mb-4" id="modalSubStepStatus"></div>

                <h6 class="fw-bold text-dark mb-3">
                    <i class="fas fa-list-ol text-primary me-2"></i>Daftar Sub Materi
                </h6>
                <div id="modalSubMateriList" class="d-flex flex-column gap-3"></div>
            </div>
            <div class="modal-footer border-top px-4 py-3 d-flex justify-content-between">
                <button type="button" class="btn btn-light rounded-pill px-4 fw-bold border" data-bs-dismiss="modal">Tutup</button>
                <div class="d-flex gap-2">
                    <a href="#" id="modalSubBtnHasil" class="btn btn-outline-success rounded-pill px-4 fw-bold d-none">
                        <i class="fas fa-trophy me-1"></i> Hasil Post Test
                    </a>
                    <a href="#" id="modalSubBtnBelajar" class="btn btn-warning text-white rounded-pill px-4 fw-bold d-none" style="background: #f59e0b;">
                        <i class="fas fa-book-open me-1"></i> Buka Modul
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
    (function() {
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text ?? '';
            return div.innerHTML;
        }

        // Live Search across all tabs
        const searchInput = document.getElementById('globalSearchModul');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                document.querySelectorAll('#modulTabContent .tab-pane').forEach(pane => {
                    const cards = pane.querySelectorAll('.modul-card-col');
                    if (cards.length === 0) return;

                    let visibleCount = 0;
                    cards.forEach(card => {
                        const haystack = card.dataset.search || '';
                        const match = !query || haystack.includes(query);
                        card.classList.toggle('d-none', !match);
                        if (match) visibleCount++;
                    });

                    const emptyState = pane.querySelector('.search-empty-state');
                    if (emptyState) {
                        emptyState.classList.toggle('d-none', visibleCount > 0);
                    }
                });
            });
        }

        // Modal Rincian Sub Materi
        const modalEl = document.getElementById('modalDetailSubMateri');
        if (modalEl) {
            document.addEventListener('click', function(e) {
                const trigger = e.target.closest('.btn-open-submateri-modal');
                if (!trigger) return;

                const cardCol = trigger.closest('.modul-card-col');
                if (!cardCol) return;

                const data = cardCol.dataset;
                document.getElementById('modalSubModulTitle').textContent = data.modulTitle || 'Detail Modul';
                document.getElementById('modalSubModulDesc').textContent = data.modulDesc || '';
                document.getElementById('modalSubPembimbing').textContent = data.pembimbing || '-';
                document.getElementById('modalSubPeriode').textContent = data.periode || '-';

                const nilaiBadge = document.getElementById('modalSubNilaiBadge');
                const nilaiText = document.getElementById('modalSubNilai');
                if (data.nilai) {
                    nilaiText.textContent = data.nilai;
                    nilaiBadge.classList.remove('d-none');
                } else {
                    nilaiBadge.classList.add('d-none');
                }

                const jpBadge = document.getElementById('modalSubJpBadge');
                const jpText = document.getElementById('modalSubJp');
                if (data.jp) {
                    jpText.textContent = data.jp;
                    jpBadge.classList.remove('d-none');
                } else {
                    jpBadge.classList.add('d-none');
                }

                // Step status pills
                const pdfDone = data.pdfDone === '1';
                const videoDone = data.videoDone === '1';
                const kuisDone = data.kuisDone === '1';
                document.getElementById('modalSubStepStatus').innerHTML = `
                    <span class="badge rounded-pill px-3 py-2 ${pdfDone ? 'bg-success-subtle text-success' : 'bg-light text-muted border'}">
                        <i class="fas ${pdfDone ? 'fa-check-circle' : 'fa-file-pdf'} me-1"></i> Bahan Ajar PDF ${pdfDone ? 'Selesai' : 'Belum'}
                    </span>
                    <span class="badge rounded-pill px-3 py-2 ${videoDone ? 'bg-success-subtle text-success' : 'bg-light text-muted border'}">
                        <i class="fas ${videoDone ? 'fa-check-circle' : 'fa-video'} me-1"></i> Video Pembelajaran ${videoDone ? 'Selesai' : 'Belum'}
                    </span>
                    <span class="badge rounded-pill px-3 py-2 ${kuisDone ? 'bg-success-subtle text-success' : 'bg-light text-muted border'}">
                        <i class="fas ${kuisDone ? 'fa-check-circle' : 'fa-pen-alt'} me-1"></i> Post Test ${kuisDone ? 'Selesai' : 'Belum'}
                    </span>
                `;

                // Render daftar sub materi
                let subMateris = [];
                try {
                    subMateris = JSON.parse(data.submateris || '[]');
                } catch (_) {
                    subMateris = [];
                }

                const listContainer = document.getElementById('modalSubMateriList');
                if (subMateris.length === 0) {
                    listContainer.innerHTML = `
                        <div class="p-3 bg-light rounded-3 text-muted small text-center">
                            Modul ini menggunakan materi utama tanpa pembagian sub materi tambahan.
                        </div>
                    `;
                } else {
                    listContainer.innerHTML = subMateris.map(sm => {
                        const filesHtml = (sm.files || []).map(f => `
                            <div class="d-flex justify-content-between align-items-center bg-white border rounded-3 px-3 py-2">
                                <span class="small text-dark text-truncate me-2">
                                    <i class="fas fa-file-pdf text-danger me-2"></i>${escapeHtml(f.judul)}
                                </span>
                                ${f.url ? `<a href="${escapeHtml(f.url)}" target="_blank" class="btn btn-xs btn-outline-danger rounded-pill px-2 py-0 small fw-bold flex-shrink-0">Buka PDF</a>` : ''}
                            </div>
                        `).join('');

                        const videosHtml = (sm.videos || []).map(v => `
                            <div class="d-flex justify-content-between align-items-center bg-white border rounded-3 px-3 py-2">
                                <span class="small text-dark text-truncate me-2">
                                    <i class="${v.tipe === 'youtube' ? 'fab fa-youtube text-danger' : 'fas fa-play-circle text-primary'} me-2"></i>${escapeHtml(v.judul)}
                                </span>
                                <span class="badge bg-warning-subtle text-dark rounded-pill" style="font-size: 0.68rem;">Video</span>
                            </div>
                        `).join('');

                        const quizBadge = sm.soals_count > 0
                            ? `<span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 0.7rem;"><i class="fas fa-tasks me-1"></i>${sm.soals_count} Soal Post Test</span>`
                            : '';

                        const statusBadge = sm.done
                            ? `<span class="badge bg-success text-white rounded-pill px-2 py-1" style="font-size: 0.7rem;"><i class="fas fa-check-circle me-1"></i>Selesai${sm.nilai !== null ? ' (' + escapeHtml(sm.nilai) + ')' : ''}</span>`
                            : '';

                        const openSubBtn = sm.belajar_url
                            ? `<a href="${escapeHtml(sm.belajar_url)}" class="btn btn-xs btn-primary rounded-pill px-3 py-1 fw-bold" style="font-size: 0.72rem;">Pelajari</a>`
                            : '';

                        return `
                            <div class="p-3 bg-light rounded-4 border">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2 flex-wrap">
                                    <div>
                                        <span class="badge bg-primary rounded-pill px-2 py-1 me-1" style="font-size: 0.7rem;">Sub Materi #${sm.urutan}</span>
                                        <strong class="text-dark">${escapeHtml(sm.judul)}</strong>
                                    </div>
                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                        ${statusBadge}
                                        ${quizBadge}
                                        ${openSubBtn}
                                    </div>
                                </div>
                                ${sm.deskripsi ? `<p class="text-muted small mb-2">${escapeHtml(sm.deskripsi)}</p>` : ''}
                                <div class="d-flex flex-column gap-2 mt-2">
                                    ${filesHtml}
                                    ${videosHtml}
                                </div>
                            </div>
                        `;
                    }).join('');
                }

                const btnBelajar = document.getElementById('modalSubBtnBelajar');
                if (data.belajarUrl) {
                    btnBelajar.href = data.belajarUrl;
                    btnBelajar.classList.remove('d-none');
                } else {
                    btnBelajar.classList.add('d-none');
                }

                const btnHasil = document.getElementById('modalSubBtnHasil');
                if (data.hasilUrl) {
                    btnHasil.href = data.hasilUrl;
                    btnHasil.classList.remove('d-none');
                } else {
                    btnHasil.classList.add('d-none');
                }

                if (typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            });
        }
    })();
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.nav.siswa', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\SiswaMagang\resources\views/siswa/modul/index.blade.php ENDPATH**/ ?>