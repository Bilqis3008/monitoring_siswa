

<?php $__env->startSection('title', 'Daftar Siswa Bimbingan - SIM Magang'); ?>
<?php $__env->startSection('body-class', 'pembimbing-page'); ?>

<?php $__env->startPush('styles'); ?>
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/dosen/daftarSiswa.css')); ?>">
    <link rel="stylesheet" href="<?php echo e(asset('assets/css/dosen/detail-modal.css')); ?>">
<?php $__env->stopPush(); ?>

<?php $__env->startSection('body'); ?>
    <div class="dashboard-container mt-4 mb-5">
        
        <div class="page-header">
            <div class="header-content">
                <h2 class="page-title"><i class="fas fa-users text-primary me-2"></i>Daftar Siswa Bimbingan</h2>
                <p class="page-subtitle">Kelola dan pantau seluruh siswa magang di bawah bimbingan Anda.</p>
            </div>
            <div class="header-actions">
                <div class="search-box">
                    <form id="searchForm" class="search-form">
                        <span class="search-icon"><i class="fas fa-search"></i></span>
                        <input type="text" id="searchInput" value="<?php echo e($search); ?>" class="search-input"
                            placeholder="Cari Nama, NISN, atau Perusahaan..." autocomplete="off">
                    </form>
                </div>
            </div>
        </div>

        
        <div class="tabs-wrapper mb-4">
            <div class="tabs-nav">
                <button class="tab-button active btn-tab-trigger" data-target="active-students">
                    <i class="fas fa-user-clock"></i>
                    <span>Siswa Bimbingan (<?php echo e($siswasActive->count()); ?>)</span>
                </button>
                <button class="tab-button btn-tab-trigger" data-target="history-students" id="btnTabHistory">
                    <i class="fas fa-history"></i>
                    <span>Riwayat Siswa (<?php echo e($siswasHistory->count()); ?>)</span>
                </button>
            </div>
        </div>

        <div class="tab-contents">
            
            <div class="tab-pane-content" id="active-students">
                <div class="content-card">
                    <div class="custom-table-wrapper">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th width="4%" class="text-center">No</th>
                                    <th width="24%">Info Siswa</th>
                                    <th width="18%">Sekolah / Perusahaan</th>
                                    <th width="14%" class="text-center">Modul Pembelajaran</th>
                                    <th width="10%" class="text-center">Presensi</th>
                                    <th width="13%" class="text-center">Nilai Sertifikat</th>
                                    <th width="17%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="activeTableBody">
                                <?php $__empty_1 = true; $__currentLoopData = $siswasActive; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $siswa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <tr class="student-row">
                                        <td class="text-center"><?php echo e($index + 1); ?></td>
                                        <td>
                                            <div class="user-info-cell">
                                                <?php if($siswa->foto_profil): ?>
                                                    <img src="<?php echo e(asset('storage/' . $siswa->foto_profil)); ?>" alt="<?php echo e($siswa->nama); ?>" class="avatar-sm">
                                                <?php else: ?>
                                                    <div class="avatar-sm-placeholder bg-blue-light text-primary">
                                                        <?php echo e(strtoupper(substr($siswa->nama, 0, 1))); ?>

                                                    </div>
                                                <?php endif; ?>
                                                <div class="user-details">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="fw-bold text-dark"><?php echo e($siswa->nama); ?></span>
                                                        <span class="badge bg-success text-white" style="font-size: 0.6rem; padding: 1px 6px; border-radius: 50px;">AKTIF</span>
                                                    </div>
                                                    <span class="text-muted small">NISN: <?php echo e($siswa->nisn); ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-1">
                                                <span class="badge-role bg-purple-light text-purple"><i class="fas fa-school me-1"></i> <?php echo e($siswa->sekolah); ?></span>
                                            </div>
                                        </td>
                                        <td class="text-center align-middle">
                                            <?php
                                                $assignedIds = $siswa->modulSiswas ? $siswa->modulSiswas->pluck('id_modul')->toJson() : '[]';
                                                $modulSchedules = $siswa->modulSiswas
                                                    ? $siswa->modulSiswas->mapWithKeys(fn($ms) => [
                                                        $ms->id_modul => [
                                                            'tgl_mulai' => $ms->tgl_mulai ? \Carbon\Carbon::parse($ms->tgl_mulai)->format('Y-m-d') : '',
                                                            'tgl_selesai' => $ms->tgl_selesai ? \Carbon\Carbon::parse($ms->tgl_selesai)->format('Y-m-d') : '',
                                                        ],
                                                    ])->toJson()
                                                    : '{}';
                                                $firstMulai = $siswa->modulSiswas && $siswa->modulSiswas->first() ? ($siswa->modulSiswas->first()->tgl_mulai ? \Carbon\Carbon::parse($siswa->modulSiswas->first()->tgl_mulai)->format('Y-m-d') : '') : '';
                                                $firstSelesai = $siswa->modulSiswas && $siswa->modulSiswas->first() ? ($siswa->modulSiswas->first()->tgl_selesai ? \Carbon\Carbon::parse($siswa->modulSiswas->first()->tgl_selesai)->format('Y-m-d') : '') : '';
                                                $modulCount = $siswa->modulSiswas ? $siswa->modulSiswas->count() : 0;
                                            ?>

                                            <?php if($modulCount > 0): ?>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 fw-bold btn-edit-modul-checklist" style="font-size: 0.82rem; cursor: pointer;"
                                                    data-bs-toggle="modal" data-bs-target="#modalChecklistModul"
                                                    data-nisn="<?php echo e($siswa->nisn); ?>"
                                                    data-nama="<?php echo e($siswa->nama); ?>"
                                                    data-assigned="<?php echo e($assignedIds); ?>"
                                                    data-schedules="<?php echo e($modulSchedules); ?>"
                                                    data-first-mulai="<?php echo e($firstMulai); ?>"
                                                    data-first-selesai="<?php echo e($firstSelesai); ?>"
                                                    title="Klik untuk kelola dan jadwalkan modul siswa">
                                                    <i class="fas fa-folder me-1"></i> <?php echo e($modulCount); ?> Modul
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-light text-muted border rounded-pill px-3 py-2 fw-normal btn-edit-modul-checklist" style="font-size: 0.82rem; cursor: pointer;"
                                                    data-bs-toggle="modal" data-bs-target="#modalChecklistModul"
                                                    data-nisn="<?php echo e($siswa->nisn); ?>"
                                                    data-nama="<?php echo e($siswa->nama); ?>"
                                                    data-assigned="<?php echo e($assignedIds); ?>"
                                                    data-schedules="<?php echo e($modulSchedules); ?>"
                                                    data-first-mulai="<?php echo e($firstMulai); ?>"
                                                    data-first-selesai="<?php echo e($firstSelesai); ?>"
                                                    title="Klik untuk memberikan dan menjadwalkan modul ke siswa">
                                                    <i class="fas fa-folder-open me-1"></i> 0 Modul
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if($siswa->absen_hari_ini): ?>
                                                <span class="status-badge status-hadir text-success"><i class="fas fa-check-circle"></i> Hadir</span>
                                            <?php else: ?>
                                                <span class="status-badge status-absen text-danger"><i class="fas fa-times-circle"></i> Belum Absen</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if($siswa->predikat_nilai): ?>
                                                <span class="badge <?php echo e(str_contains($siswa->predikat_nilai, 'A') ? 'bg-success' : (str_contains($siswa->predikat_nilai, 'B') ? 'bg-primary' : (str_contains($siswa->predikat_nilai, 'C') ? 'bg-warning text-dark' : 'bg-danger'))); ?> text-white px-2 py-1 rounded-pill mb-1 d-inline-block small fw-bold">
                                                    <i class="fas fa-award me-1"></i> <?php echo e($siswa->predikat_nilai); ?>

                                                </span>
                                                <div>
                                                    <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 btn-modal-nilai"
                                                        data-bs-toggle="modal" data-bs-target="#modalBeriNilaiSertifikat"
                                                        data-nisn="<?php echo e($siswa->nisn); ?>"
                                                        data-nama="<?php echo e($siswa->nama); ?>"
                                                        data-nilai="<?php echo e($siswa->predikat_nilai); ?>"
                                                        title="Ubah Nilai Sertifikat">
                                                        <i class="fas fa-edit"></i> Ubah
                                                    </button>
                                                </div>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1 btn-modal-nilai"
                                                    data-bs-toggle="modal" data-bs-target="#modalBeriNilaiSertifikat"
                                                    data-nisn="<?php echo e($siswa->nisn); ?>"
                                                    data-nama="<?php echo e($siswa->nama); ?>"
                                                    data-nilai=""
                                                    title="Beri Nilai Sertifikat">
                                                    <i class="fas fa-plus-circle me-1"></i> Beri Nilai
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center align-middle pe-3">
                                            <div class="d-flex justify-content-center align-items-center gap-2">
                                                <button type="button" class="btn-small btn-preview-pdf btn-edit-modul-checklist"
                                                    style="background: #eff6ff; color: #2563eb;"
                                                    data-bs-toggle="modal" data-bs-target="#modalChecklistModul"
                                                    data-nisn="<?php echo e($siswa->nisn); ?>"
                                                    data-nama="<?php echo e($siswa->nama); ?>"
                                                    data-assigned="<?php echo e($assignedIds); ?>"
                                                    data-first-mulai="<?php echo e($firstMulai); ?>"
                                                    data-first-selesai="<?php echo e($firstSelesai); ?>"
                                                    title="Berikan & Atur Jadwal Modul Siswa">
                                                    <i class="fas fa-book-reader"></i>
                                                </button>
                                                <button class="btn-small btn-preview-pdf"
                                                    style="background: rgba(15, 23, 42, 0.04); color: #64748b;"
                                                    data-bs-toggle="modal" data-bs-target="#modalDetailSiswa"
                                                    data-nisn="<?php echo e($siswa->nisn); ?>" data-nama="<?php echo e($siswa->nama); ?>"
                                                    data-email="<?php echo e($siswa->email); ?>"
                                                    data-no_hp="<?php echo e($siswa->no_hp); ?>"
                                                    data-jk="<?php echo e($siswa->jenis_kelamin); ?>"
                                                    data-kelas="<?php echo e($siswa->kelas); ?>"
                                                    data-jurusan="<?php echo e($siswa->jurusan); ?>"
                                                    data-sekolah="<?php echo e($siswa->sekolah); ?>"
                                                    data-npsn="<?php echo e($siswa->npsn); ?>"
                                                    data-perusahaan="<?php echo e($siswa->perusahaan); ?>"
                                                    data-tipe_magang="<?php echo e($siswa->tipe_magang); ?>"
                                                    data-nisn_ketua="<?php echo e($siswa->nisn_ketua); ?>"
                                                    data-surat_balasan="<?php echo e($siswa->surat_balasan); ?>"
                                                    data-tahun_ajaran="<?php echo e($siswa->tahunAjaran->tahun_ajaran ?? '-'); ?>"
                                                    data-mulai="<?php echo e($siswa->tgl_mulai_magang ? \Carbon\Carbon::parse($siswa->tgl_mulai_magang)->format('d M Y') : '-'); ?>"
                                                    data-selesai="<?php echo e($siswa->tgl_selesai_magang ? \Carbon\Carbon::parse($siswa->tgl_selesai_magang)->format('d M Y') : '-'); ?>"
                                                    data-guru-nama="<?php echo e($siswa->guru->nama ?? '-'); ?>"
                                                    data-guru-nip="<?php echo e($siswa->guru->id_guru ?? '-'); ?>"
                                                    data-guru-hp="<?php echo e($siswa->guru->no_hp ?? '-'); ?>"
                                                    data-pl-nama="<?php echo e($siswa->pembimbing->nama ?? '-'); ?>"
                                                    data-pl-nip="<?php echo e($siswa->id_pembimbing ?? '-'); ?>"
                                                    data-pl-hp="<?php echo e($siswa->pembimbing->no_telp ?? '-'); ?>"
                                                    title="Lihat Detail">
                                                    <i class="fas fa-id-card"></i>
                                                </button>
                                                <a href="<?php echo e(route('pembimbing.logbook', $siswa->nisn)); ?>" class="btn-small btn-preview-pdf"
                                                    style="background: var(--primary-light); color: var(--primary);"
                                                    title="Logbook">
                                                    <i class="fas fa-book"></i>
                                                </a>
                                                <a href="<?php echo e(route('pembimbing.absensi', $siswa->nisn)); ?>" class="btn-small btn-preview-pdf"
                                                    style="background: var(--warning-light); color: #92400e;"
                                                    title="Absensi">
                                                    <i class="fas fa-calendar-check"></i>
                                                </a>
                                                <a href="<?php echo e(route('pembimbing.evaluasi.input', $siswa->nisn)); ?>" class="btn-small btn-preview-pdf"
                                                    style="background: #fef3c7; color: #b45309;"
                                                    title="Beri Nilai Harian / Penilaian Pembimbing">
                                                    <i class="fas fa-clipboard-check"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr class="empty-row">
                                        <td colspan="7" class="text-center py-5">
                                            <div class="empty-state">
                                                <i class="fas fa-users-slash empty-icon"></i>
                                                <h4>Belum Ada Siswa</h4>
                                                <p class="text-muted">Tidak ditemukan siswa bimbingan yang aktif.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <tr id="noResultsActive" style="display: none;">
                                    <td colspan="7" class="text-center py-5">
                                        <div class="empty-state">
                                            <i class="fas fa-search empty-icon"></i>
                                            <h4>Tidak Ditemukan</h4>
                                            <p class="text-muted">Tidak ada siswa yang cocok dengan pencarian di tab ini.</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            
            <div class="tab-pane-content" id="history-students" style="display: none;">

                
                <div class="history-filter-bar">
                    <div class="filter-label">
                        <i class="fas fa-filter"></i>
                        <span>Filter Periode:</span>
                    </div>
                    <form id="periodeFilterForm" method="GET" action="<?php echo e(route('pembimbing.siswa')); ?>" class="filter-form">
                        <?php if($search): ?>
                            <input type="hidden" name="search" value="<?php echo e($search); ?>">
                        <?php endif; ?>
                        
                        <input type="hidden" name="tab" value="history">
                        <select name="periode" id="periodeSelect" class="filter-select" onchange="document.getElementById('periodeFilterForm').submit()">
                            <option value="">-- Semua Periode --</option>
                            <?php $__currentLoopData = $periodeOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $opt): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <option value="<?php echo e($opt->id_tahun_ajaran); ?>"
                                    <?php echo e($periodeId == $opt->id_tahun_ajaran ? 'selected' : ''); ?>>
                                    <?php echo e($opt->tahun_ajaran); ?>

                                </option>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <?php if($periodeId): ?>
                            <a href="<?php echo e(route('pembimbing.siswa', array_filter(['search' => $search, 'tab' => 'history']))); ?>"
                               class="btn-reset-filter" title="Hapus Filter">
                                <i class="fas fa-times"></i> Reset
                            </a>
                        <?php endif; ?>
                    </form>
                    <?php if($periodeId): ?>
                        <?php $selectedPeriode = $periodeOptions->firstWhere('id_tahun_ajaran', $periodeId); ?>
                        <?php if($selectedPeriode): ?>
                            <span class="filter-active-badge">
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo e($selectedPeriode->tahun_ajaran); ?>

                            </span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <div class="content-card">
                    <div class="custom-table-wrapper">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th width="4%" class="text-center">No</th>
                                    <th width="24%">Info Siswa</th>
                                    <th width="16%">Sekolah / Perusahaan</th>
                                    <th width="14%" class="text-center">Periode Magang</th>
                                    <th width="11%" class="text-center">Rata-rata Nilai</th>
                                    <th width="13%" class="text-center">Nilai Sertifikat</th>
                                    <th width="18%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="historyTableBody">
                                <?php $__empty_1 = true; $__currentLoopData = $siswasHistory; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $siswa): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                    <?php
                                        $penilaian = $siswa->penilaians->where('pemberi_nilai', 'Dosen Pembimbing')->first();
                                    ?>
                                    <tr class="student-row">
                                        <td class="text-center"><?php echo e($index + 1); ?></td>
                                        <td>
                                            <div class="user-info-cell">
                                                <?php if($siswa->foto_profil): ?>
                                                    <img src="<?php echo e(asset('storage/' . $siswa->foto_profil)); ?>" alt="<?php echo e($siswa->nama); ?>" class="avatar-sm">
                                                <?php else: ?>
                                                    <div class="avatar-sm-placeholder bg-success-light text-success">
                                                        <?php echo e(strtoupper(substr($siswa->nama, 0, 1))); ?>

                                                    </div>
                                                <?php endif; ?>
                                                <div class="user-details">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="fw-bold text-dark"><?php echo e($siswa->nama); ?></span>
                                                        <span class="badge bg-secondary text-white" style="font-size: 0.6rem; padding: 1px 6px; border-radius: 50px;">SELESAI</span>
                                                    </div>
                                                    <span class="text-muted small">NISN: <?php echo e($siswa->nisn); ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-1">
                                                <span class="badge-role bg-purple-light text-purple"><i class="fas fa-school me-1"></i> <?php echo e($siswa->sekolah); ?></span>
                                                <span class="small text-muted"><i class="fas fa-building me-1"></i> <?php echo e($siswa->perusahaan); ?></span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <?php if($siswa->tahunAjaran): ?>
                                                <span class="periode-badge">
                                                    <i class="fas fa-calendar-check me-1"></i>
                                                    <?php echo e($siswa->tahunAjaran->tahun_ajaran); ?>

                                                </span>
                                            <?php elseif($siswa->tgl_mulai_magang && $siswa->tgl_selesai_magang): ?>
                                                <span class="periode-badge periode-badge-plain">
                                                    <?php echo e(\Carbon\Carbon::parse($siswa->tgl_mulai_magang)->format('M Y')); ?>

                                                    &ndash;
                                                    <?php echo e(\Carbon\Carbon::parse($siswa->tgl_selesai_magang)->format('M Y')); ?>

                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if($penilaian): ?>
                                                <span class="eval-badge bg-purple-light text-purple"><?php echo e(number_format($penilaian->rata_rata, 1)); ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if($siswa->predikat_nilai): ?>
                                                <span class="badge <?php echo e(str_contains($siswa->predikat_nilai, 'A') ? 'bg-success' : (str_contains($siswa->predikat_nilai, 'B') ? 'bg-primary' : (str_contains($siswa->predikat_nilai, 'C') ? 'bg-warning text-dark' : 'bg-danger'))); ?> text-white px-2 py-1 rounded-pill mb-1 d-inline-block small fw-bold">
                                                    <i class="fas fa-award me-1"></i> <?php echo e($siswa->predikat_nilai); ?>

                                                </span>
                                                <div>
                                                    <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 btn-modal-nilai"
                                                        data-bs-toggle="modal" data-bs-target="#modalBeriNilaiSertifikat"
                                                        data-nisn="<?php echo e($siswa->nisn); ?>"
                                                        data-nama="<?php echo e($siswa->nama); ?>"
                                                        data-nilai="<?php echo e($siswa->predikat_nilai); ?>"
                                                        title="Ubah Nilai Sertifikat">
                                                        <i class="fas fa-edit"></i> Ubah
                                                    </button>
                                                </div>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1 btn-modal-nilai"
                                                    data-bs-toggle="modal" data-bs-target="#modalBeriNilaiSertifikat"
                                                    data-nisn="<?php echo e($siswa->nisn); ?>"
                                                    data-nama="<?php echo e($siswa->nama); ?>"
                                                    data-nilai=""
                                                    title="Beri Nilai Sertifikat">
                                                    <i class="fas fa-plus-circle me-1"></i> Beri Nilai
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <div class="d-flex justify-content-end gap-2 mb-1">
                                                <button class="btn-small btn-preview-pdf"
                                                    style="background: rgba(15, 23, 42, 0.04); color: #64748b;"
                                                    data-bs-toggle="modal" data-bs-target="#modalDetailSiswa"
                                                    data-nisn="<?php echo e($siswa->nisn); ?>"
                                                    data-nama="<?php echo e($siswa->nama); ?>"
                                                    data-email="<?php echo e($siswa->email); ?>"
                                                    data-no_hp="<?php echo e($siswa->no_hp); ?>"
                                                    data-jk="<?php echo e($siswa->jenis_kelamin); ?>"
                                                    data-kelas="<?php echo e($siswa->kelas); ?>"
                                                    data-jurusan="<?php echo e($siswa->jurusan); ?>"
                                                    data-sekolah="<?php echo e($siswa->sekolah); ?>"
                                                    data-npsn="<?php echo e($siswa->npsn); ?>"
                                                    data-perusahaan="<?php echo e($siswa->perusahaan); ?>"
                                                    data-tipe_magang="<?php echo e($siswa->tipe_magang); ?>"
                                                    data-nisn_ketua="<?php echo e($siswa->nisn_ketua); ?>"
                                                    data-surat_balasan="<?php echo e($siswa->surat_balasan); ?>"
                                                    data-tahun_ajaran="<?php echo e($siswa->tahunAjaran->tahun_ajaran ?? '-'); ?>"
                                                    data-mulai="<?php echo e($siswa->tgl_mulai_magang ? \Carbon\Carbon::parse($siswa->tgl_mulai_magang)->format('d M Y') : '-'); ?>"
                                                    data-selesai="<?php echo e($siswa->tgl_selesai_magang ? \Carbon\Carbon::parse($siswa->tgl_selesai_magang)->format('d M Y') : '-'); ?>"
                                                    data-guru-nama="<?php echo e($siswa->guru->nama ?? '-'); ?>"
                                                    data-guru-nip="<?php echo e($siswa->guru->id_guru ?? '-'); ?>"
                                                    data-guru-hp="<?php echo e($siswa->guru->no_hp ?? '-'); ?>"
                                                    data-pl-nama="<?php echo e($siswa->pembimbing->nama ?? '-'); ?>"
                                                    data-pl-nip="<?php echo e($siswa->id_pembimbing ?? '-'); ?>"
                                                    data-pl-hp="<?php echo e($siswa->pembimbing->no_telp ?? '-'); ?>"
                                                    title="Lihat Detail">
                                                    <i class="fas fa-id-card"></i>
                                                </button>
                                                <button class="btn-small btn-preview-pdf" title="Cetak Jurnal"
                                                    data-url="<?php echo e(route('pembimbing.siswa.cetakJurnal', $siswa->nisn)); ?>"
                                                    style= "padding: 6px 16px 6px 16px;">
                                                    <i class="fas fa-book"></i>
                                                </button>
                                                <button class="btn-small btn-preview-pdf" title="Cetak Absensi"
                                                    data-url="<?php echo e(route('pembimbing.siswa.cetakAbsensi', $siswa->nisn)); ?>">
                                                    <i class="fas fa-file-signature"></i>
                                                </button>
                                            </div>
                                            <div class="d-flex justify-content-end gap-2">
                                                
                                                
                                                <button class="btn-small btn-preview-pdf btn-modal-nilai" title="Beri / Ubah Nilai Sertifikat"
                                                    data-bs-toggle="modal" data-bs-target="#modalBeriNilaiSertifikat"
                                                    data-nisn="<?php echo e($siswa->nisn); ?>"
                                                    data-nama="<?php echo e($siswa->nama); ?>"
                                                    data-nilai="<?php echo e($siswa->predikat_nilai); ?>"
                                                    style="background: #fef3c7; color: #b45309;">
                                                    <i class="fas fa-award"></i>
                                                </button>
                                                <button class="btn-small btn-preview-pdf" title="Laporan Akhir Siswa"
                                                    data-url="<?php echo e(route('pembimbing.siswa.cetakLaporan', $siswa->nisn)); ?>">
                                                    <i class="fas fa-file-pdf"></i>
                                                </button>
                                                <button class="btn-small btn-preview-pdf" title="Sertifikat Magang"
                                                    data-url="<?php echo e(route('pembimbing.siswa.cetakSertifikat', $siswa->nisn)); ?>">
                                                    <i class="fas fa-certificate"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                    <tr class="empty-row">
                                        <td colspan="7" class="text-center py-5">
                                            <div class="empty-state">
                                                <i class="fas fa-history empty-icon"></i>
                                                <h4>Belum Ada Riwayat</h4>
                                                <p class="text-muted">
                                                    <?php if($periodeId): ?>
                                                        Tidak ada siswa yang menyelesaikan magang pada periode ini.
                                                    <?php else: ?>
                                                        Belum ada siswa yang menyelesaikan bimbingan/penilaian.
                                                    <?php endif; ?>
                                                </p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                                <tr id="noResultsHistory" style="display: none;">
                                    <td colspan="6" class="text-center py-5">
                                        <div class="empty-state">
                                            <i class="fas fa-search empty-icon"></i>
                                            <h4>Tidak Ditemukan</h4>
                                            <p class="text-muted">Tidak ada siswa yang cocok dengan pencarian di tab ini.</p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <div class="modal fade" id="modalDetailSiswa" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content modal-content-premium">
                <div class="modal-header modal-header-premium border-0">
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body modal-body-premium">
                    
                    <div class="detail-header-card shadow">
                        <div class="d-flex align-items-center gap-4 flex-wrap flex-md-nowrap">
                            <div class="avatar-container-premium">
                                <div class="avatar-lg-placeholder bg-white text-primary" id="det_avatar_placeholder">
                                    S
                                </div>
                                <img id="det_avatar_img" src="" alt="Profile" class="avatar-img-premium" style="display: none;">
                            </div>
                            <div class="student-main-info">
                                <div class="text-uppercase fw-bold text-white-50 small mb-1" style="letter-spacing: 2px;">Data Profil Siswa</div>
                                <h4 class="text-white" id="det_name">-</h4>
                                <div class="d-flex align-items-center gap-2 mt-2">
                                    <span class="badge-nisn-premium" id="det_nisn">-</span>
                                    <span class="badge bg-white text-primary rounded-pill px-3 fw-bold" id="det_jk" style="font-size: 0.7rem;">-</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        
                        <div class="col-lg-6">
                            <div class="detail-section-block shadow-sm">
                                <div class="detail-section-title">
                                    <i class="fas fa-user"></i> Data Personal & Kontak
                                </div>
                                <div class="row g-3">
                                    <div class="col-12 detail-grid-item">
                                        <label class="detail-label">Alamat Email Resmi</label>
                                        <span class="detail-value text-break" id="det_email">-</span>
                                    </div>
                                    <div class="col-6 detail-grid-item">
                                        <label class="detail-label">No. WhatsApp</label>
                                        <span class="detail-value" id="det_hp">-</span>
                                    </div>
                                    <div class="col-6 detail-grid-item">
                                        <label class="detail-label">Kelas / Jurusan</label>
                                        <span class="detail-value" id="det_kelas_jurusan">-</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        
                        <div class="col-lg-6">
                            <div class="detail-section-block shadow-sm">
                                <div class="detail-section-title">
                                    <i class="fas fa-graduation-cap"></i> Instansi & Akademik
                                </div>
                                <div class="row g-3">
                                    <div class="col-12 detail-grid-item">
                                        <label class="detail-label">Asal Sekolah</label>
                                        <span class="detail-value" id="det_sekolah">-</span>
                                        <div class="small text-muted mt-1">NPSN: <span id="det_npsn">-</span></div>
                                    </div>
                                    <div class="col-12 detail-grid-item">
                                        <label class="detail-label">Tahun Ajaran</label>
                                        <span class="detail-value text-info" id="det_tahun_ajaran">-</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        
                        <div class="col-lg-7">
                            <div class="detail-section-block shadow-sm">
                                <div class="detail-section-title">
                                    <i class="fas fa-building"></i> Penempatan & Tipe
                                </div>
                                <div class="row g-3">
                                    <div class="col-12 detail-grid-item">
                                        <label class="detail-label">Instansi / Lokasi Magang</label>
                                        <span class="detail-value" id="det_perusahaan">-</span>
                                    </div>
                                    <div class="col-6 detail-grid-item">
                                        <label class="detail-label">Tipe Magang</label>
                                        <span class="detail-value" id="det_tipe_magang">-</span>
                                    </div>
                                    <div class="col-6 detail-grid-item">
                                        <label class="detail-label">NISN Ketua (Jika Kelompok)</label>
                                        <span class="detail-value" id="det_nisn_ketua">-</span>
                                    </div>
                                    <div class="col-12 detail-grid-item">
                                        <label class="detail-label">Durasi Waktu Magang</label>
                                        <span class="detail-value text-primary" id="det_periode">-</span>
                                    </div>
                                    <div class="col-12 detail-grid-item">
                                        <label class="detail-label">Surat Balasan / Referensi</label>
                                        <div id="det_surat_balasan_wrapper" class="mt-1 d-flex align-items-center gap-3">
                                            <span class="detail-value text-muted italic" id="det_surat_balasan">Belum diunggah</span>
                                            <button class="btn btn-sm btn-outline-primary rounded-pill d-none" id="btn_view_surat">
                                                <i class="fas fa-file-invoice me-1"></i> Preview
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        
                        <div class="col-lg-5">
                            <div class="detail-section-block shadow-sm">
                                <div class="detail-section-title">
                                    <i class="fas fa-chalkboard-teacher"></i> Tim Pembimbing
                                </div>
                                <div class="d-flex flex-column gap-3 mt-2">
                                    <div class="p-3 rounded-4 border bg-white shadow-sm">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="icon-box-small bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                <i class="fas fa-school"></i>
                                            </div>
                                            <div>
                                                <div class="text-uppercase fw-bold text-primary" style="font-size: 0.6rem; letter-spacing: 1px;">Guru Pembimbing</div>
                                                <h6 class="mb-0 fw-bold text-dark" id="det_guru_nama">-</h6>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-2">
                                            <small class="text-muted" id="det_guru_nip">-</small>
                                            <a href="#" id="det_guru_wa_btn" target="_blank" class="btn btn-xs btn-success rounded-pill px-3 py-1 fw-bold d-none" style="font-size: 0.7rem;">
                                                <i class="fab fa-whatsapp me-1"></i> WhatsApp
                                            </a>
                                        </div>
                                    </div>
                                    <div class="p-3 rounded-4 border bg-white shadow-sm">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="icon-box-small bg-info text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                <i class="fas fa-user-tie"></i>
                                            </div>
                                            <div>
                                                <div class="text-uppercase fw-bold text-info" style="font-size: 0.6rem; letter-spacing: 1px;">Pembimbing Lapangan</div>
                                                <h6 class="mb-0 fw-bold text-dark" id="det_pl_nama">-</h6>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-2">
                                            <small class="text-muted" id="det_pl_nip">-</small>
                                            <a href="#" id="det_pl_wa_btn" target="_blank" class="btn btn-xs btn-success rounded-pill px-3 py-1 fw-bold d-none" style="font-size: 0.7rem;">
                                                <i class="fab fa-whatsapp me-1"></i> WhatsApp
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pb-4 bg-light d-flex justify-content-center">
                    <button type="button" class="btn btn-dark rounded-pill px-5 py-2 fw-bold shadow" data-bs-dismiss="modal">
                        Tutup Informasi
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="modalAssignModul" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header bg-primary text-white p-3 px-4" style="border-radius: 20px 20px 0 0;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-book-reader fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0">Tugaskan Modul Pembelajaran</h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formAssignModul" method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <span class="text-muted small">Siswa:</span>
                            <h6 class="fw-bold text-dark mb-0" id="assign_siswa_nama">-</h6>
                        </div>
                        <p class="text-muted small mb-3">Pilih modul pembelajaran yang harus dipelajari dan diselesaikan oleh siswa ini:</p>
                        
                        <div class="d-flex flex-column gap-2 mb-3">
                            <?php $__empty_1 = true; $__currentLoopData = $daftarModul; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <label class="border p-3 rounded-4 d-flex align-items-center gap-3 cursor-pointer modul-option-label" data-modul-id="<?php echo e($mod->id_modul); ?>" style="background: #f8fafc;">
                                    <input type="checkbox" name="id_modul[]" value="<?php echo e($mod->id_modul); ?>" class="form-check-input modul-checkbox" style="width: 20px; height: 20px;">
                                    <div class="flex-grow-1">
                                        <div class="fw-bold text-dark"><?php echo e($mod->judul); ?></div>
                                        <small class="text-muted">
                                            <i class="fas fa-stopwatch me-1"></i> <?php echo e($mod->durasi_kuis); ?> Menit | <?php echo e($mod->soals->count()); ?> Soal
                                            <?php if($mod->jp_formatted): ?> | <strong><?php echo e($mod->jp_formatted); ?> JP</strong><?php endif; ?>
                                        </small>
                                    </div>
                                </label>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <div class="alert alert-warning rounded-4 small mb-0">
                                    <i class="fas fa-exclamation-circle me-1"></i> Anda belum memiliki modul pembelajaran. Silakan buat modul terlebih dahulu pada menu <a href="<?php echo e(route('pembimbing.modul.create')); ?>" class="fw-bold">Modul Pembelajaran</a>.
                                </div>
                            <?php endif; ?>

                            <div id="assignModulAllAssignedAlert" class="alert alert-info rounded-4 small mb-0 d-none">
                                <i class="fas fa-check-circle me-1"></i> Semua modul pembelajaran yang Anda miliki sudah ditugaskan kepada siswa ini. Anda dapat mengedit / merevisi modul yang sudah ditugaskan langsung pada tabel daftar siswa.
                            </div>
                        </div>

                        
                        <div id="dateRangeFields" class="d-none">
                            <hr class="my-2">
                            <div class="mb-3">
                                <label class="form-label fw-bold small">Tanggal Mulai Akses Modul</label>
                                <input type="date" name="tgl_mulai" class="form-control form-control-sm rounded-3">
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-bold small">Tanggal Selesai Akses Modul</label>
                                <input type="date" name="tgl_selesai" class="form-control form-control-sm rounded-3">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-3 px-4 bg-light" style="border-radius: 0 0 20px 20px;">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" id="btnSubmitAssignModul" class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold">Simpan Penugasan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    
    <div class="modal fade" id="modalChecklistModul" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header bg-white border-bottom p-3 px-4" style="border-radius: 20px 20px 0 0;">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width: 38px; height: 38px; border-radius: 10px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 1.1rem;">
                            <i class="fas fa-book-reader"></i>
                        </div>
                        <div>
                            <h6 class="modal-title fw-bold mb-0 text-dark">Tugaskan & Berikan Modul Siswa</h6>
                            <small class="text-muted">Pilih modul pembelajaran dan tentukan tanggal mulai serta selesai akses</small>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formChecklistModul" method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="modal-body p-4">
                        <div class="mb-3 p-3 bg-light rounded-4 border d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <span class="text-muted small d-block">Peserta Magang:</span>
                                <h6 class="fw-bold text-dark mb-0" id="checklist_siswa_nama">-</h6>
                            </div>
                            <span class="badge bg-primary rounded-pill px-3 py-2 small fw-bold" id="checklist_count_badge">0 Modul Terpilih</span>
                        </div>

                        
                        <div class="p-3 bg-light rounded-4 border mb-3">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fas fa-calendar-alt text-primary fs-5"></i>
                                    <div>
                                        <h6 class="fw-bold small text-dark mb-0">Atur Jadwal Akses Modul ke Siswa</h6>
                                        <small class="text-muted">Atur jadwal per modul di bawah, atau isi di sini lalu klik Terapkan ke Semua Modul Terpilih.</small>
                                    </div>
                                </div>
                                <button type="button" id="btnTerapkanJadwalSemua" class="btn btn-xs btn-outline-primary rounded-pill px-3 py-1 fw-bold">
                                    <i class="fas fa-magic me-1"></i> Terapkan ke Semua
                                </button>
                            </div>
                            <div class="row g-3 mt-1">
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-dark mb-1">
                                        <i class="fas fa-calendar-plus text-success me-1"></i> Tanggal Mulai Akses
                                    </label>
                                    <input type="date" name="tgl_mulai" id="checklist_tgl_mulai" class="form-control rounded-3 py-2">
                                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Siswa dapat membuka modul mulai tanggal ini.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-bold text-dark mb-1">
                                        <i class="fas fa-calendar-check text-danger me-1"></i> Tanggal Selesai Akses
                                    </label>
                                    <input type="date" name="tgl_selesai" id="checklist_tgl_selesai" class="form-control rounded-3 py-2">
                                    <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Batas akhir siswa mengakses modul &amp; post test.</small>
                                </div>
                            </div>
                        </div>

                        <div class="mb-2 d-flex justify-content-between align-items-center">
                            <label class="form-label small fw-bold text-dark mb-0">
                                <i class="fas fa-layer-group text-primary me-1"></i> Pilih Modul &amp; Atur Kapan Bisa Diakses:
                            </label>
                            <small class="text-muted">Centang modul untuk mengaktifkan jadwal aksesnya</small>
                        </div>

                        <div class="d-flex flex-column gap-2 mb-2" id="checklistModulList" style="max-height: 330px; overflow-y: auto;">
                            <?php $__empty_1 = true; $__currentLoopData = $daftarModul; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $mod): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                                <div class="border p-3 rounded-4 checklist-item-label"
                                    data-modul-id="<?php echo e($mod->id_modul); ?>"
                                    style="background: #f8fafc; transition: all 0.2s;">
                                    <div class="d-flex align-items-center justify-content-between gap-2">
                                        <label class="d-flex align-items-center gap-3 mb-0 cursor-pointer flex-grow-1">
                                            <input type="checkbox" name="id_modul[]" value="<?php echo e($mod->id_modul); ?>" class="form-check-input checklist-modul-cb" style="width: 22px; height: 22px; cursor: pointer;">
                                            <div>
                                                <div class="fw-bold text-dark modul-title d-flex align-items-center gap-2">
                                                    <i class="fas fa-folder text-primary"></i>
                                                    <?php echo e($mod->judul); ?>

                                                </div>
                                                <small class="text-muted">
                                                    <i class="fas fa-layer-group me-1"></i> <?php echo e($mod->subMateris ? $mod->subMateris->count() : 0); ?> Sub Materi
                                                    <?php if($mod->jp_formatted): ?> &bull; <strong class="text-primary"><?php echo e($mod->jp_formatted); ?> JP</strong><?php endif; ?>
                                                </small>
                                            </div>
                                        </label>
                                        <span class="badge rounded-pill px-3 py-2 small checklist-status-badge bg-secondary-subtle text-secondary flex-shrink-0">
                                            <i class="fas fa-minus-circle me-1"></i> Belum Diberikan
                                        </span>
                                    </div>

                                    
                                    <div class="checklist-schedule-box mt-3 pt-2 border-top d-none">
                                        <div class="row g-2 align-items-center">
                                            <div class="col-sm-6">
                                                <label class="form-label mb-1 fw-semibold text-dark" style="font-size: 0.74rem;">
                                                    <i class="fas fa-calendar-plus text-success me-1"></i> Bisa Diakses Mulai
                                                </label>
                                                <input type="date" name="jadwal[<?php echo e($mod->id_modul); ?>][tgl_mulai]" class="form-control form-control-sm rounded-3 checklist-mod-mulai" disabled>
                                            </div>
                                            <div class="col-sm-6">
                                                <label class="form-label mb-1 fw-semibold text-dark" style="font-size: 0.74rem;">
                                                    <i class="fas fa-calendar-times text-danger me-1"></i> Bisa Diakses Sampai
                                                </label>
                                                <input type="date" name="jadwal[<?php echo e($mod->id_modul); ?>][tgl_selesai]" class="form-control form-control-sm rounded-3 checklist-mod-selesai" disabled>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                                <div class="alert alert-warning rounded-4 small mb-0">
                                    <i class="fas fa-exclamation-circle me-1"></i> Anda belum memiliki modul pembelajaran. Tambahkan modul baru pada menu Modul.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-3 px-4 bg-light" style="border-radius: 0 0 20px 20px;">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold">
                            <i class="fas fa-save me-1"></i> Simpan Penugasan Modul
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    
    <div class="modal fade" id="modalEditModulSiswa" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header bg-warning text-dark p-3 px-4" style="border-radius: 20px 20px 0 0;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-edit fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0">Revisi Penugasan Modul Siswa</h6>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formEditModulSiswa" method="POST">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('PUT'); ?>
                    <div class="modal-body p-4">
                        <div class="mb-3 p-3 bg-light rounded-4 border">
                            <div class="small text-muted mb-1">Siswa: <strong class="text-dark" id="edit_modul_siswa_nama">-</strong></div>
                            <div class="small text-muted">Modul: <strong class="text-primary" id="edit_modul_judul">-</strong></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small">Tanggal Mulai Akses Modul <span class="text-danger">*</span></label>
                            <input type="date" name="tgl_mulai" id="edit_modul_tgl_mulai" class="form-control rounded-3" required>
                            <small class="text-muted">Siswa baru dapat membuka modul pada tanggal ini.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold small">Tanggal Selesai Akses Modul <span class="text-danger">*</span></label>
                            <input type="date" name="tgl_selesai" id="edit_modul_tgl_selesai" class="form-control rounded-3" required>
                            <small class="text-muted">Setelah tanggal ini, siswa tidak dapat lagi mengerjakan modul.</small>
                        </div>

                        <div id="wrapperResetKuis" class="mb-3 p-3 rounded-4 border bg-warning-subtle d-none">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="reset_kuis" value="1" id="checkResetKuis">
                                <label class="form-check-label fw-bold small text-dark" for="checkResetKuis">
                                    <i class="fas fa-redo me-1"></i> Berikan Kesempatan Mengulang (Reset Nilai & Kuis)
                                </label>
                            </div>
                            <small class="text-muted d-block mt-1">Siswa sudah menyelesaikan kuis dengan nilai: <strong id="edit_modul_nilai_label">-</strong>. Centang opsi ini jika Anda ingin siswa mengulang kuis sebagai revisi.</small>
                        </div>

                        <hr class="my-3">

                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Ingin membatalkan modul ini?</span>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" id="btnHapusPenugasanModul">
                                <i class="fas fa-trash me-1"></i> Hapus Penugasan
                            </button>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-3 px-4 bg-light" style="border-radius: 0 0 20px 20px;">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning text-dark rounded-pill px-4 shadow-sm fw-bold">Simpan Revisi</button>
                    </div>
                </form>

                
                <form id="formDeleteModulSiswa" method="POST" style="display: none;">
                    <?php echo csrf_field(); ?>
                    <?php echo method_field('DELETE'); ?>
                </form>
            </div>
        </div>
    </div>

    
    <div class="modal fade preview-pdf-modal" id="previewPdfModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-pdf-viewer modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                <div class="pdf-viewer-header">
                    <div class="pdf-viewer-title">
                        <div class="pdf-icon-wrapper">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        <h6 class="modal-title">Preview Laporan</h6>
                    </div>

                    <div class="pdf-viewer-actions">
                        <div class="pdf-desktop-actions">
                            <a id="downloadPdfBtn" href="#" class="btn-pdf-action" title="Unduh File" download>
                                <i class="fas fa-download"></i> <span>Unduh Laporan</span>
                            </a>
                        </div>
                        <div class="vr opacity-10"></div>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                </div>
                <div class="modal-body pdf-viewer-body">
                    <div id="pdfCanvasContainer">
                        <div id="pdfLoadingIndicator">
                            <div class="loader-logo-container">
                                <img src="<?php echo e(asset('images/loogo.png')); ?>" alt="BPS">
                            </div>
                            
                        </div>

                        <div id="pdfErrorMsg" class="d-none">
                            <i class="fas fa-exclamation-triangle fa-2x"></i>
                            <p>Gagal memuat file PDF.<br><small>Coba gunakan tombol Unduh.</small></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    
    <div class="modal fade" id="modalBeriNilaiSertifikat" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header text-white p-3 px-4" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); border-radius: 20px 20px 0 0;">
                    <div class="d-flex align-items-center gap-2">
                        <i class="fas fa-award fs-5"></i>
                        <h6 class="modal-title fw-bold mb-0">Nilai & Predikat Sertifikat Magang</h6>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="formNilaiSertifikat" method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="modal-body p-4">
                        <div class="mb-3 p-3 rounded-4 bg-light border">
                            <span class="text-muted small d-block">Peserta Magang:</span>
                            <h6 class="fw-bold text-dark mb-1" id="nilai_siswa_nama">-</h6>
                            <span class="badge bg-secondary-subtle text-secondary small" id="nilai_siswa_nisn">-</span>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">Pilih Nilai / Predikat Sertifikat</label>
                            <select name="predikat_nilai" id="select_predikat_nilai" class="form-select rounded-3 py-2" required>
                                <option value="">-- Pilih Nilai --</option>
                                <option value="A — Sangat Baik">A — Sangat Baik (90 - 100)</option>
                                <option value="B — Baik">B — Baik (80 - 89)</option>
                                <option value="C — Cukup">C — Cukup (70 - 79)</option>
                                <option value="D — Kurang">D — Kurang (< 70)</option>
                            </select>
                            <small class="text-muted mt-2 d-block">
                                <i class="fas fa-info-circle text-primary me-1"></i>
                                Nilai dan predikat ini akan secara otomatis tercetak pada <strong>sertifikat magang resmi</strong> siswa yang bersangkutan.
                            </small>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-3 px-4 bg-light" style="border-radius: 0 0 20px 20px;">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning text-dark fw-bold rounded-pill px-4 shadow-sm">
                            <i class="fas fa-save me-1"></i> Simpan Nilai
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php $__env->startPush('scripts'); ?>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
        <script src="<?php echo e(asset('assets/js/pembimbing/daftarSiswa.js')); ?>"></script>
        <script>
            // Fungsi untuk toggle field tanggal berdasarkan checkbox
            function toggleDateFields() {
                const anyChecked = Array.from(document.querySelectorAll('.modul-checkbox')).some(cb => cb.checked);
                const dateFields = document.getElementById('dateRangeFields');
                if (anyChecked) {
                    dateFields.classList.remove('d-none');
                    dateFields.querySelectorAll('input[type="date"]').forEach(inp => inp.setAttribute('required', 'required'));
                } else {
                    dateFields.classList.add('d-none');
                    dateFields.querySelectorAll('input[type="date"]').forEach(inp => inp.removeAttribute('required'));
                }
            }

            document.querySelectorAll('.btn-assign-modul').forEach(btn => {
                btn.addEventListener('click', function() {
                    const nisn     = this.dataset.nisn;
                    const nama     = this.dataset.nama;
                    const assigned = JSON.parse(this.dataset.assigned || '[]');

                    document.getElementById('assign_siswa_nama').textContent = nama + ' (' + nisn + ')';
                    document.getElementById('formAssignModul').action = '/pembimbing/siswa/' + nisn + '/assign-modul';

                    let availableCount = 0;
                    document.querySelectorAll('.modul-option-label').forEach(label => {
                        const modId = parseInt(label.dataset.modulId);
                        const cb = label.querySelector('.modul-checkbox');
                        cb.checked = false;
                        if (assigned.includes(modId)) {
                            // Modul yang sudah ditambahkan sebelumnya TIDAK ADA DISITU LAGI
                            label.classList.add('d-none');
                        } else {
                            label.classList.remove('d-none');
                            availableCount++;
                        }
                    });

                    const emptyAlert = document.getElementById('assignModulAllAssignedAlert');
                    const submitBtn  = document.getElementById('btnSubmitAssignModul');
                    if (availableCount === 0) {
                        if (emptyAlert) emptyAlert.classList.remove('d-none');
                        if (submitBtn) submitBtn.classList.add('d-none');
                    } else {
                        if (emptyAlert) emptyAlert.classList.add('d-none');
                        if (submitBtn) submitBtn.classList.remove('d-none');
                    }

                    // Reset field tanggal saat modal dibuka
                    const tglMulaiInput   = document.querySelector('#dateRangeFields input[name="tgl_mulai"]');
                    const tglSelesaiInput = document.querySelector('#dateRangeFields input[name="tgl_selesai"]');
                    if (tglMulaiInput)   tglMulaiInput.value   = '';
                    if (tglSelesaiInput) tglSelesaiInput.value = '';

                    toggleDateFields();
                });
            });

            // Listener untuk tombol revisi modul siswa
            document.querySelectorAll('.btn-edit-modul-siswa').forEach(btn => {
                btn.addEventListener('click', function() {
                    const judul        = this.dataset.judul;
                    const siswa        = this.dataset.siswa;
                    const mulai        = this.dataset.mulai;
                    const selesai      = this.dataset.selesai;
                    const selesaiKuis  = this.dataset.selesaiKuis;
                    const nilai        = this.dataset.nilai;
                    const updateAction = this.dataset.updateAction;
                    const deleteAction = this.dataset.deleteAction;

                    document.getElementById('edit_modul_siswa_nama').textContent = siswa;
                    document.getElementById('edit_modul_judul').textContent = judul;
                    document.getElementById('edit_modul_tgl_mulai').value = mulai;
                    document.getElementById('edit_modul_tgl_selesai').value = selesai;

                    const wrapperReset = document.getElementById('wrapperResetKuis');
                    const checkReset   = document.getElementById('checkResetKuis');
                    if (checkReset) checkReset.checked = false;

                    if (selesaiKuis === '1') {
                        if (wrapperReset) wrapperReset.classList.remove('d-none');
                        const nilaiEl = document.getElementById('edit_modul_nilai_label');
                        if (nilaiEl) nilaiEl.textContent = nilai;
                    } else {
                        if (wrapperReset) wrapperReset.classList.add('d-none');
                    }

                    document.getElementById('formEditModulSiswa').action = updateAction;
                    document.getElementById('formDeleteModulSiswa').action = deleteAction;
                });
            });

            const btnHapus = document.getElementById('btnHapusPenugasanModul');
            if (btnHapus) {
                btnHapus.addEventListener('click', function() {
                    if (confirm('Apakah Anda yakin ingin membatalkan / menghapus modul ini dari siswa?')) {
                        document.getElementById('formDeleteModulSiswa').submit();
                    }
                });
            }

            // Listener untuk setiap checkbox modul
            document.querySelectorAll('.modul-checkbox').forEach(cb => {
                cb.addEventListener('change', toggleDateFields);
            });

            function setChecklistItemState(label, isChecked, mulaiVal, selesaiVal) {
                const badge = label.querySelector('.checklist-status-badge');
                const scheduleBox = label.querySelector('.checklist-schedule-box');
                const mulaiInput = label.querySelector('.checklist-mod-mulai');
                const selesaiInput = label.querySelector('.checklist-mod-selesai');

                if (isChecked) {
                    badge.className = 'badge rounded-pill px-3 py-2 small checklist-status-badge bg-success-subtle text-success flex-shrink-0';
                    badge.innerHTML = '<i class="fas fa-check-circle me-1"></i> Sudah Diberikan';
                    label.style.background = '#f0fdf4';
                    label.style.borderColor = '#86efac';
                    if (scheduleBox) scheduleBox.classList.remove('d-none');
                    if (mulaiInput) {
                        mulaiInput.disabled = false;
                        if (mulaiVal !== undefined) mulaiInput.value = mulaiVal;
                    }
                    if (selesaiInput) {
                        selesaiInput.disabled = false;
                        if (selesaiVal !== undefined) selesaiInput.value = selesaiVal;
                    }
                } else {
                    badge.className = 'badge rounded-pill px-3 py-2 small checklist-status-badge bg-secondary-subtle text-secondary flex-shrink-0';
                    badge.innerHTML = '<i class="fas fa-minus-circle me-1"></i> Belum Diberikan';
                    label.style.background = '#f8fafc';
                    label.style.borderColor = '#e2e8f0';
                    if (scheduleBox) scheduleBox.classList.add('d-none');
                    if (mulaiInput) {
                        mulaiInput.disabled = true;
                        mulaiInput.value = '';
                    }
                    if (selesaiInput) {
                        selesaiInput.disabled = true;
                        selesaiInput.value = '';
                    }
                }
            }

            // Listener untuk tombol Edit Checklist Modul Siswa
            document.querySelectorAll('.btn-edit-modul-checklist').forEach(btn => {
                btn.addEventListener('click', function() {
                    const nisn         = this.dataset.nisn;
                    const nama         = this.dataset.nama;
                    const assigned     = JSON.parse(this.dataset.assigned || '[]');
                    const schedules    = JSON.parse(this.dataset.schedules || '{}');
                    const firstMulai   = this.dataset.firstMulai || '';
                    const firstSelesai = this.dataset.firstSelesai || '';

                    document.getElementById('checklist_siswa_nama').textContent = nama + ' (' + nisn + ')';
                    document.getElementById('formChecklistModul').action = '/pembimbing/siswa/' + nisn + '/sync-modul';

                    const tglMulaiEl   = document.getElementById('checklist_tgl_mulai');
                    const tglSelesaiEl = document.getElementById('checklist_tgl_selesai');
                    if (tglMulaiEl)   tglMulaiEl.value = firstMulai;
                    if (tglSelesaiEl) tglSelesaiEl.value = firstSelesai;

                    let givenCount = 0;
                    document.querySelectorAll('.checklist-item-label').forEach(label => {
                        const modId = parseInt(label.dataset.modulId);
                        const cb = label.querySelector('.checklist-modul-cb');
                        const sched = schedules[modId] || schedules[String(modId)] || {};

                        if (assigned.includes(modId)) {
                            cb.checked = true;
                            givenCount++;
                            setChecklistItemState(label, true, sched.tgl_mulai || '', sched.tgl_selesai || '');
                        } else {
                            cb.checked = false;
                            setChecklistItemState(label, false, '', '');
                        }
                    });

                    updateChecklistBadge(givenCount);
                });
            });

            function updateChecklistBadge(count) {
                const badge = document.getElementById('checklist_count_badge');
                if (badge) {
                    badge.textContent = count + ' Modul Terpilih (Diberikan)';
                }
            }

            // Realtime update saat checkbox di modal checklist dicentang / di-uncheck
            document.querySelectorAll('.checklist-modul-cb').forEach(cb => {
                cb.addEventListener('change', function() {
                    const label = this.closest('.checklist-item-label');
                    const defaultMulai = document.getElementById('checklist_tgl_mulai')?.value || '';
                    const defaultSelesai = document.getElementById('checklist_tgl_selesai')?.value || '';
                    const curMulai = label.querySelector('.checklist-mod-mulai')?.value || '';
                    const curSelesai = label.querySelector('.checklist-mod-selesai')?.value || '';

                    if (this.checked) {
                        setChecklistItemState(
                            label,
                            true,
                            curMulai || defaultMulai,
                            curSelesai || defaultSelesai
                        );
                    } else {
                        setChecklistItemState(label, false, '', '');
                    }

                    const checkedCount = document.querySelectorAll('.checklist-modul-cb:checked').length;
                    updateChecklistBadge(checkedCount);
                });
            });

            // Tombol Terapkan ke Semua Modul Terpilih
            const btnTerapkanSemua = document.getElementById('btnTerapkanJadwalSemua');
            if (btnTerapkanSemua) {
                btnTerapkanSemua.addEventListener('click', function() {
                    const globalMulai = document.getElementById('checklist_tgl_mulai')?.value || '';
                    const globalSelesai = document.getElementById('checklist_tgl_selesai')?.value || '';
                    document.querySelectorAll('.checklist-item-label').forEach(label => {
                        const cb = label.querySelector('.checklist-modul-cb');
                        if (cb && cb.checked) {
                            const mulaiInput = label.querySelector('.checklist-mod-mulai');
                            const selesaiInput = label.querySelector('.checklist-mod-selesai');
                            if (mulaiInput) mulaiInput.value = globalMulai;
                            if (selesaiInput) selesaiInput.value = globalSelesai;
                        }
                    });
                });
            }

            // Listener untuk tombol Nilai Sertifikat Siswa
            document.querySelectorAll('.btn-modal-nilai').forEach(btn => {
                btn.addEventListener('click', function() {
                    const nisn = this.dataset.nisn;
                    const nama = this.dataset.nama;
                    const nilai = this.dataset.nilai;

                    document.getElementById('nilai_siswa_nama').textContent = nama;
                    document.getElementById('nilai_siswa_nisn').textContent = 'NISN: ' + nisn;
                    document.getElementById('formNilaiSertifikat').action = '/pembimbing/siswa/' + nisn + '/nilai-sertifikat';
                    
                    const selectEl = document.getElementById('select_predikat_nilai');
                    if (selectEl) {
                        selectEl.value = nilai || '';
                    }
                });
            });
        </script>
    <?php $__env->stopPush(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.nav.pembimbing', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\SiswaMagang\resources\views/pembimbing/daftarSiswa.blade.php ENDPATH**/ ?>