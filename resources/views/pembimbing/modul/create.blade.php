@extends('layouts.nav.pembimbing')

@section('title', 'Tambah Modul Pembelajaran - Pembimbing Lapangan')
@section('body-class', 'dashboard-page')

@push('styles')
    <style>
        .folder-header-box {
            background: #ffffff;
            border-radius: 20px;
            color: #0f172a;
            padding: 24px 28px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
        }
        .sub-materi-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 18px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            transition: all 0.2s ease;
        }
        .sub-materi-card:hover {
            border-color: #cbd5e1;
            box-shadow: 0 8px 25px rgba(0,0,0,0.06);
        }
        .color-choice {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            display: inline-block;
            cursor: pointer;
            border: 3px solid transparent;
            transition: all 0.2s;
        }
        .color-choice.active {
            border-color: #0f172a;
            transform: scale(1.15);
        }
        .item-box {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            padding: 14px;
            position: relative;
        }
        .btn-remove-item {
            position: absolute;
            top: 8px;
            right: 8px;
            color: #ef4444;
            background: white;
            border: 1px solid #fee2e2;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            cursor: pointer;
        }
        .btn-remove-item:hover {
            background: #fee2e2;
        }
    </style>
@endpush

@section('body')
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-11">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <a href="{{ route('pembimbing.modul.index') }}" class="btn btn-light rounded-pill px-3 fw-bold">
                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Folder Modul
                </a>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger rounded-4 mb-4">
                    <strong class="d-block mb-1"><i class="fas fa-exclamation-triangle me-1"></i> Mohon lengkapi data berikut:</strong>
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('pembimbing.modul.store') }}" method="POST" enctype="multipart/form-data" id="formCreateModul" data-modul-submit-guard="1">
                @csrf
                
                {{-- 1. INFORMASI MODUL --}}
                <div class="folder-header-box mb-4 shadow-sm bg-white">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div style="width: 50px; height: 50px; border-radius: 14px; background: #eff6ff; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #2563eb;">
                            <i class="fas fa-folder"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 text-dark">Informasi Utama Modul</h5>
                            <small class="text-muted">Modul menaungi berbagai sub materi pembelajaran di dalamnya.</small>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-bold text-dark small">Nama Modul <span class="text-danger">*</span></label>
                            <input type="text" name="judul" class="form-control rounded-3 py-2" required placeholder="Contoh: Modul 1" value="{{ old('judul') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-dark small">Jam Pelajaran (JP) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" name="jam_pelajaran" class="form-control rounded-start-3 py-2" step="0.5" min="0.5" max="500" required placeholder="Contoh: 2" value="{{ old('jam_pelajaran') }}">
                                <span class="input-group-text rounded-end-3 fw-bold small bg-light">JP</span>
                            </div>
                            <small class="text-muted" style="font-size: 0.72rem;">Total jam pelajaran yang harus ditempuh siswa.</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold text-dark small">Deskripsi Ringkas Modul (Opsional)</label>
                            <textarea name="deskripsi" class="form-control rounded-3" rows="2" placeholder="Jelaskan capaian pembelajaran modul ini...">{{ old('deskripsi') }}</textarea>
                        </div>
                        <div class="col-12">
                            @include('pembimbing.modul.partials.banner-input', ['uid' => 'createModulBanner'])
                        </div>
                    </div>
                </div>

                {{-- 2. KONTEN SUB MATERI (BISA DITAMBAH SEBANYAK-BANYAKNYA) --}}
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-layer-group text-primary me-2"></i>Daftar Sub Materi di Dalam Folder</h5>
                    </div>
                    <button type="button" class="btn btn-outline-primary rounded-pill px-4 fw-bold btn-sm shadow-sm" id="btnTambahSubMateri">
                        <i class="fas fa-plus me-1"></i> Tambah Sub Materi
                    </button>
                </div>

                <div id="subMateriContainer" class="d-flex flex-column gap-4 mb-4">
                    {{-- Default Sub Materi 1 --}}
                    <div class="sub-materi-card p-4 sub-materi-block" data-index="0">
                        <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary rounded-pill px-3 py-2 sub-materi-badge">Sub Materi #1</span>
                                <h6 class="fw-bold mb-0 text-dark sub-materi-title-preview">Materi Pembelajaran</h6>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 btn-hapus-sub-materi d-none">
                                <i class="fas fa-trash me-1"></i> Hapus Sub Materi Ini
                            </button>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-8">
                                <label class="form-label fw-bold small">Judul Sub Materi <span class="text-danger">*</span></label>
                                <input type="text" name="sub_materi[0][judul]" class="form-control rounded-3 input-sub-judul" required placeholder="Contoh: Bab 1 — Metodologi dan Konsep Dasar" value="Bab 1: Konsep Dasar">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold small">Apakah Ada Tugas Kuis? <span class="text-danger">*</span></label>
                                <select name="sub_materi[0][ada_kuis]" class="form-select rounded-3 select-ada-kuis" required>
                                    <option value="" disabled selected>-- Pilih Kuis --</option>
                                    <option value="0">Tidak Ada Kuis</option>
                                    <option value="1">Ya, Ada Tugas Kuis</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-bold small">Deskripsi Sub Materi (Opsional)</label>
                                <textarea name="sub_materi[0][deskripsi]" class="form-control rounded-3" rows="2" placeholder="Uraian singkat mengenai topik materi ini..."></textarea>
                            </div>
                        </div>

                        {{-- SEKSI A: DAFTAR DOKUMEN PDF (BANYAK PDF) --}}
                        <div class="p-3 bg-light rounded-4 mb-3 border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-bold mb-0 text-danger small">
                                    <i class="fas fa-file-pdf me-1"></i> Dokumen PDF Pembelajaran (Bisa Tambah Berapa Saja)
                                </label>
                                <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-3 py-1 btn-tambah-pdf" data-sub-index="0">
                                    <i class="fas fa-plus me-1"></i> Tambah File PDF
                                </button>
                            </div>
                            <small class="text-muted d-block mb-3">Upload file materi presentasi, modul bacaan, atau panduan dalam format PDF.</small>

                            <div class="pdf-container d-flex flex-column gap-2" data-sub-index="0">
                                <div class="item-box pdf-item">
                                    <div class="row g-2 align-items-center">
                                        <div class="col-md-5">
                                            <input type="text" name="sub_materi[0][files_judul][]" class="form-control form-control-sm rounded-3" placeholder="Judul Dokumen (cth: E-Book Panduan Metodologi)">
                                        </div>
                                        <div class="col-md-7">
                                            <input type="file" name="sub_materi[0][files][]" class="form-control form-control-sm rounded-3" accept=".pdf">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- SEKSI B: DAFTAR VIDEO PEMBELAJARAN (BANYAK VIDEO) --}}
                        <div class="p-3 bg-light rounded-4 mb-3 border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label fw-bold mb-0 text-warning text-dark small">
                                    <i class="fas fa-video me-1"></i> Video Pembelajaran (Bisa Tambah Berapa Saja)
                                </label>
                                <button type="button" class="btn btn-xs btn-outline-warning text-dark rounded-pill px-3 py-1 btn-tambah-video" data-sub-index="0">
                                    <i class="fas fa-plus me-1"></i> Tambah Video
                                </button>
                            </div>
                            <small class="text-muted d-block mb-3">Masukkan link YouTube atau upload file video (MP4/WebM).</small>

                            <div class="video-container d-flex flex-column gap-2" data-sub-index="0">
                                <div class="item-box video-item">
                                    <div class="row g-2 align-items-center">
                                        <div class="col-md-4">
                                            <input type="text" name="sub_materi[0][videos][0][judul]" class="form-control form-control-sm rounded-3" placeholder="Judul Video (cth: Video Penjelasan Sesi 1)">
                                        </div>
                                        <div class="col-md-3">
                                            <select name="sub_materi[0][videos][0][tipe_video]" class="form-select form-select-sm rounded-3 select-tipe-video">
                                                <option value="youtube">Link YouTube</option>
                                                <option value="upload">Upload File Video</option>
                                            </select>
                                        </div>
                                        <div class="col-md-5">
                                            <input type="url" name="sub_materi[0][videos][0][url]" class="form-control form-control-sm rounded-3 input-video-url" placeholder="https://www.youtube.com/watch?v=...">
                                            <input type="file" name="sub_materi[0][videos][0][file]" class="form-control form-control-sm rounded-3 input-video-file d-none" accept="video/mp4,video/webm,video/ogg,video/quicktime,.mp4,.webm,.ogg,.mov">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- SEKSI C: BUTIR SOAL KUIS (MUNCUL JIKA ADA KUIS) --}}
                        <div class="kuis-wrapper p-3 bg-white rounded-4 border border-success d-none">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <h6 class="fw-bold mb-0 text-success"><i class="fas fa-tasks me-2"></i>Butir Soal Kuis Pilihan Ganda</h6>
                                    <small class="text-muted">Buat butir soal pilihan ganda untuk menguji pemahaman siswa pada sub materi ini.</small>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="d-flex align-items-center gap-1">
                                        <small class="fw-bold text-muted">Durasi:</small>
                                        <input type="number" name="sub_materi[0][durasi_kuis]" class="form-control form-control-sm rounded-3 text-center" style="width: 70px;" value="15" min="1" max="180">
                                        <small class="text-muted">Menit</small>
                                    </div>
                                    <button type="button" class="btn btn-xs btn-success rounded-pill px-3 py-1 btn-tambah-soal" data-sub-index="0">
                                        <i class="fas fa-plus me-1"></i> Tambah Butir Soal
                                    </button>
                                </div>
                            </div>

                            <div class="soal-container d-flex flex-column gap-3" data-sub-index="0">
                                {{-- Default 1 Soal --}}
                                <div class="item-box soal-item border-success">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge bg-success-subtle text-success fw-bold">Soal #1</span>
                                    </div>
                                    <div class="mb-2">
                                        <textarea name="sub_materi[0][soals][0][pertanyaan]" class="form-control form-control-sm rounded-3" rows="2" placeholder="Tuliskan pertanyaan soal..."></textarea>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-6">
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text fw-bold">A</span>
                                                <input type="text" name="sub_materi[0][soals][0][opsi_a]" class="form-control" placeholder="Pilihan A">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text fw-bold">B</span>
                                                <input type="text" name="sub_materi[0][soals][0][opsi_b]" class="form-control" placeholder="Pilihan B">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text fw-bold">C</span>
                                                <input type="text" name="sub_materi[0][soals][0][opsi_c]" class="form-control" placeholder="Pilihan C">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-text fw-bold">D</span>
                                                <input type="text" name="sub_materi[0][soals][0][opsi_d]" class="form-control" placeholder="Pilihan D">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <small class="fw-bold text-dark">Kunci Jawaban Benar:</small>
                                        <select name="sub_materi[0][soals][0][kunci]" class="form-select form-select-sm rounded-3" style="width: 120px;">
                                            <option value="a">Opsi A</option>
                                            <option value="b">Opsi B</option>
                                            <option value="c">Opsi C</option>
                                            <option value="d">Opsi D</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ACTION BUTTONS --}}
                <div class="p-4 bg-white rounded-4 border shadow-sm d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <button type="button" class="btn btn-outline-primary rounded-pill px-4 fw-bold" id="btnTambahSubMateriBawah">
                        <i class="fas fa-folder-plus me-1"></i> Tambah Sub Materi Lainnya
                    </button>
                    <div class="d-flex flex-wrap gap-2 ms-auto justify-content-end">
                        <a href="{{ route('pembimbing.modul.index') }}" class="btn btn-light rounded-pill px-4">Batal</a>
                        <button type="submit" class="btn btn-primary rounded-pill px-5 py-2 fw-bold shadow-sm">
                            <i class="fas fa-save me-2"></i> Simpan Folder Modul
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Color choice selector
    document.querySelectorAll('.color-choice').forEach(choice => {
        choice.addEventListener('click', function() {
            document.querySelectorAll('.color-choice').forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            document.getElementById('inputWarnaFolder').value = this.dataset.color;
        });
    });

    let subMateriCount = 1;

    // Helper untuk binding event pada satu sub materi block
    function bindSubMateriEvents(block) {
        const subIndex = block.dataset.index;
        const selectKuis = block.querySelector('.select-ada-kuis');
        const kuisWrapper = block.querySelector('.kuis-wrapper');
        const inputJudul = block.querySelector('.input-sub-judul');
        const previewTitle = block.querySelector('.sub-materi-title-preview');

        // Update preview title
        if (inputJudul && previewTitle) {
            inputJudul.addEventListener('input', function() {
                previewTitle.textContent = this.value || 'Materi Pembelajaran';
            });
        }

        // Toggle kuis
        if (selectKuis && kuisWrapper) {
            selectKuis.addEventListener('change', function() {
                if (this.value === '1') {
                    kuisWrapper.classList.remove('d-none');
                } else {
                    kuisWrapper.classList.add('d-none');
                }
            });
        }

        // Bind tipe video toggle
        block.querySelectorAll('.video-item').forEach(vItem => bindVideoItemEvents(vItem));

        // Tombol Tambah PDF
        const btnPdf = block.querySelector('.btn-tambah-pdf');
        if (btnPdf) {
            btnPdf.addEventListener('click', function() {
                const container = block.querySelector('.pdf-container');
                const pIndex = container.children.length;
                const div = document.createElement('div');
                div.className = 'item-box pdf-item';
                div.innerHTML = `
                    <button type="button" class="btn-remove-item" onclick="this.closest('.pdf-item').remove()" title="Hapus PDF">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <input type="text" name="sub_materi[${subIndex}][files_judul][]" class="form-control form-control-sm rounded-3" placeholder="Judul Dokumen PDF">
                        </div>
                        <div class="col-md-7">
                            <input type="file" name="sub_materi[${subIndex}][files][]" class="form-control form-control-sm rounded-3" accept=".pdf">
                        </div>
                    </div>
                `;
                container.appendChild(div);
            });
        }

        // Tombol Tambah Video
        const btnVideo = block.querySelector('.btn-tambah-video');
        if (btnVideo) {
            btnVideo.addEventListener('click', function() {
                const container = block.querySelector('.video-container');
                const vIndex = container.children.length;
                const div = document.createElement('div');
                div.className = 'item-box video-item';
                div.innerHTML = `
                    <button type="button" class="btn-remove-item" onclick="this.closest('.video-item').remove()" title="Hapus Video">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="row g-2 align-items-center">
                        <div class="col-md-4">
                            <input type="text" name="sub_materi[${subIndex}][videos][${vIndex}][judul]" class="form-control form-control-sm rounded-3" placeholder="Judul Video">
                        </div>
                        <div class="col-md-3">
                            <select name="sub_materi[${subIndex}][videos][${vIndex}][tipe_video]" class="form-select form-select-sm rounded-3 select-tipe-video">
                                <option value="youtube">Link YouTube</option>
                                <option value="upload">Upload File Video</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <input type="url" name="sub_materi[${subIndex}][videos][${vIndex}][url]" class="form-control form-control-sm rounded-3 input-video-url" placeholder="https://www.youtube.com/watch?v=...">
                            <input type="file" name="sub_materi[${subIndex}][videos][${vIndex}][file]" class="form-control form-control-sm rounded-3 input-video-file d-none" accept="video/mp4,video/webm,video/ogg,video/quicktime,.mp4,.webm,.ogg,.mov">
                        </div>
                    </div>
                `;
                container.appendChild(div);
                bindVideoItemEvents(div);
            });
        }

        // Tombol Tambah Soal
        const btnSoal = block.querySelector('.btn-tambah-soal');
        if (btnSoal) {
            btnSoal.addEventListener('click', function() {
                const container = block.querySelector('.soal-container');
                const sIndex = container.children.length;
                const div = document.createElement('div');
                div.className = 'item-box soal-item border-success';
                div.innerHTML = `
                    <button type="button" class="btn-remove-item" onclick="this.closest('.soal-item').remove()" title="Hapus Soal">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-success-subtle text-success fw-bold">Soal #${sIndex + 1}</span>
                    </div>
                    <div class="mb-2">
                        <textarea name="sub_materi[${subIndex}][soals][${sIndex}][pertanyaan]" class="form-control form-control-sm rounded-3" rows="2" placeholder="Tuliskan pertanyaan soal..."></textarea>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text fw-bold">A</span>
                                <input type="text" name="sub_materi[${subIndex}][soals][${sIndex}][opsi_a]" class="form-control" placeholder="Pilihan A">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text fw-bold">B</span>
                                <input type="text" name="sub_materi[${subIndex}][soals][${sIndex}][opsi_b]" class="form-control" placeholder="Pilihan B">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text fw-bold">C</span>
                                <input type="text" name="sub_materi[${subIndex}][soals][${sIndex}][opsi_c]" class="form-control" placeholder="Pilihan C">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text fw-bold">D</span>
                                <input type="text" name="sub_materi[${subIndex}][soals][${sIndex}][opsi_d]" class="form-control" placeholder="Pilihan D">
                            </div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <small class="fw-bold text-dark">Kunci Jawaban Benar:</small>
                        <select name="sub_materi[${subIndex}][soals][${sIndex}][kunci]" class="form-select form-select-sm rounded-3" style="width: 120px;">
                            <option value="a">Opsi A</option>
                            <option value="b">Opsi B</option>
                            <option value="c">Opsi C</option>
                            <option value="d">Opsi D</option>
                        </select>
                    </div>
                `;
                container.appendChild(div);
            });
        }

        // Tombol Hapus Sub Materi
        const btnHapus = block.querySelector('.btn-hapus-sub-materi');
        if (btnHapus) {
            btnHapus.addEventListener('click', function() {
                if (confirm('Hapus sub materi ini?')) {
                    block.remove();
                    updateSubMateriBadges();
                }
            });
        }
    }

    function bindVideoItemEvents(item) {
        const select = item.querySelector('.select-tipe-video');
        const urlInput = item.querySelector('.input-video-url');
        const fileInput = item.querySelector('.input-video-file');
        if (select && urlInput && fileInput) {
            select.addEventListener('change', function() {
                if (this.value === 'upload') {
                    urlInput.classList.add('d-none');
                    fileInput.classList.remove('d-none');
                } else {
                    urlInput.classList.remove('d-none');
                    fileInput.classList.add('d-none');
                }
            });
        }
    }

    function updateSubMateriBadges() {
        const blocks = document.querySelectorAll('.sub-materi-block');
        blocks.forEach((b, idx) => {
            const badge = b.querySelector('.sub-materi-badge');
            if (badge) badge.textContent = `Sub Materi #${idx + 1}`;
            const btnHapus = b.querySelector('.btn-hapus-sub-materi');
            if (btnHapus) {
                if (blocks.length > 1) {
                    btnHapus.classList.remove('d-none');
                } else {
                    btnHapus.classList.add('d-none');
                }
            }
        });
    }

    // Function to add a new Sub Materi block
    function addNewSubMateriBlock() {
        const idx = subMateriCount++;
        const container = document.getElementById('subMateriContainer');
        const div = document.createElement('div');
        div.className = 'sub-materi-card p-4 sub-materi-block';
        div.dataset.index = idx;
        div.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary rounded-pill px-3 py-2 sub-materi-badge">Sub Materi #${idx + 1}</span>
                    <h6 class="fw-bold mb-0 text-dark sub-materi-title-preview">Materi Pembelajaran</h6>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 btn-hapus-sub-materi">
                    <i class="fas fa-trash me-1"></i> Hapus Sub Materi Ini
                </button>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-8">
                    <label class="form-label fw-bold small">Judul Sub Materi <span class="text-danger">*</span></label>
                    <input type="text" name="sub_materi[${idx}][judul]" class="form-control rounded-3 input-sub-judul" required placeholder="Contoh: Bab ${idx + 1} — Topik Pembelajaran" value="Bab ${idx + 1}: Topik Pembelajaran">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold small">Apakah Ada Tugas Kuis? <span class="text-danger">*</span></label>
                    <select name="sub_materi[${idx}][ada_kuis]" class="form-select rounded-3 select-ada-kuis" required>
                        <option value="" disabled selected>-- Pilih Kuis --</option>
                        <option value="0">Tidak Ada Kuis</option>
                        <option value="1">Ya, Ada Tugas Kuis</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-bold small">Deskripsi Sub Materi (Opsional)</label>
                    <textarea name="sub_materi[${idx}][deskripsi]" class="form-control rounded-3" rows="2" placeholder="Uraian singkat mengenai topik materi ini..."></textarea>
                </div>
            </div>

            {{-- SEKSI A: DAFTAR DOKUMEN PDF --}}
            <div class="p-3 bg-light rounded-4 mb-3 border">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label fw-bold mb-0 text-danger small">
                        <i class="fas fa-file-pdf me-1"></i> Dokumen PDF Pembelajaran (Bisa Tambah Berapa Saja)
                    </label>
                    <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-3 py-1 btn-tambah-pdf" data-sub-index="${idx}">
                        <i class="fas fa-plus me-1"></i> Tambah File PDF
                    </button>
                </div>
                <small class="text-muted d-block mb-3">Upload file materi presentasi, modul bacaan, atau panduan dalam format PDF.</small>

                <div class="pdf-container d-flex flex-column gap-2" data-sub-index="${idx}">
                    <div class="item-box pdf-item">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-5">
                                <input type="text" name="sub_materi[${idx}][files_judul][]" class="form-control form-control-sm rounded-3" placeholder="Judul Dokumen PDF">
                            </div>
                            <div class="col-md-7">
                                <input type="file" name="sub_materi[${idx}][files][]" class="form-control form-control-sm rounded-3" accept=".pdf">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- SEKSI B: DAFTAR VIDEO PEMBELAJARAN --}}
            <div class="p-3 bg-light rounded-4 mb-3 border">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label fw-bold mb-0 text-warning text-dark small">
                        <i class="fas fa-video me-1"></i> Video Pembelajaran (Bisa Tambah Berapa Saja)
                    </label>
                    <button type="button" class="btn btn-xs btn-outline-warning text-dark rounded-pill px-3 py-1 btn-tambah-video" data-sub-index="${idx}">
                        <i class="fas fa-plus me-1"></i> Tambah Video
                    </button>
                </div>
                <small class="text-muted d-block mb-3">Masukkan link YouTube atau upload file video (MP4/WebM).</small>

                <div class="video-container d-flex flex-column gap-2" data-sub-index="${idx}">
                    <div class="item-box video-item">
                        <div class="row g-2 align-items-center">
                            <div class="col-md-4">
                                <input type="text" name="sub_materi[${idx}][videos][0][judul]" class="form-control form-control-sm rounded-3" placeholder="Judul Video">
                            </div>
                            <div class="col-md-3">
                                <select name="sub_materi[${idx}][videos][0][tipe_video]" class="form-select form-select-sm rounded-3 select-tipe-video">
                                    <option value="youtube">Link YouTube</option>
                                    <option value="upload">Upload File Video</option>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <input type="url" name="sub_materi[${idx}][videos][0][url]" class="form-control form-control-sm rounded-3 input-video-url" placeholder="https://www.youtube.com/watch?v=...">
                                <input type="file" name="sub_materi[${idx}][videos][0][file]" class="form-control form-control-sm rounded-3 input-video-file d-none" accept="video/mp4,video/webm,video/ogg,video/quicktime,.mp4,.webm,.ogg,.mov">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- SEKSI C: BUTIR SOAL KUIS --}}
            <div class="kuis-wrapper p-3 bg-white rounded-4 border border-success d-none">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h6 class="fw-bold mb-0 text-success"><i class="fas fa-tasks me-2"></i>Butir Soal Kuis Pilihan Ganda</h6>
                        <small class="text-muted">Buat butir soal pilihan ganda untuk menguji pemahaman siswa pada sub materi ini.</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="d-flex align-items-center gap-1">
                            <small class="fw-bold text-muted">Durasi:</small>
                            <input type="number" name="sub_materi[${idx}][durasi_kuis]" class="form-control form-control-sm rounded-3 text-center" style="width: 70px;" value="15" min="1" max="180">
                            <small class="text-muted">Menit</small>
                        </div>
                        <button type="button" class="btn btn-xs btn-success rounded-pill px-3 py-1 btn-tambah-soal" data-sub-index="${idx}">
                            <i class="fas fa-plus me-1"></i> Tambah Butir Soal
                        </button>
                    </div>
                </div>

                <div class="soal-container d-flex flex-column gap-3" data-sub-index="${idx}">
                    <div class="item-box soal-item border-success">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-success-subtle text-success fw-bold">Soal #1</span>
                        </div>
                        <div class="mb-2">
                            <textarea name="sub_materi[${idx}][soals][0][pertanyaan]" class="form-control form-control-sm rounded-3" rows="2" placeholder="Tuliskan pertanyaan soal..."></textarea>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-md-6">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text fw-bold">A</span>
                                    <input type="text" name="sub_materi[${idx}][soals][0][opsi_a]" class="form-control" placeholder="Pilihan A">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text fw-bold">B</span>
                                    <input type="text" name="sub_materi[${idx}][soals][0][opsi_b]" class="form-control" placeholder="Pilihan B">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text fw-bold">C</span>
                                    <input type="text" name="sub_materi[${idx}][soals][0][opsi_c]" class="form-control" placeholder="Pilihan C">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text fw-bold">D</span>
                                    <input type="text" name="sub_materi[${idx}][soals][0][opsi_d]" class="form-control" placeholder="Pilihan D">
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <small class="fw-bold text-dark">Kunci Jawaban Benar:</small>
                            <select name="sub_materi[${idx}][soals][0][kunci]" class="form-select form-select-sm rounded-3" style="width: 120px;">
                                <option value="a">Opsi A</option>
                                <option value="b">Opsi B</option>
                                <option value="c">Opsi C</option>
                                <option value="d">Opsi D</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
        `;
        container.appendChild(div);
        bindSubMateriEvents(div);
        updateSubMateriBadges();
    }

    document.getElementById('btnTambahSubMateri').addEventListener('click', addNewSubMateriBlock);
    document.getElementById('btnTambahSubMateriBawah').addEventListener('click', addNewSubMateriBlock);

    // Initial binding
    document.querySelectorAll('.sub-materi-block').forEach(b => bindSubMateriEvents(b));
    updateSubMateriBadges();
</script>
@endpush
@include('pembimbing.modul.partials.submit-guard')
