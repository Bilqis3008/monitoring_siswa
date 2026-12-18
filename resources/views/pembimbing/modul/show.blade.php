@extends('layouts.nav.pembimbing')

@section('title', 'Detail & Kelola Modul: ' . $modul->judul . ' - Pembimbing Lapangan')
@section('body-class', 'dashboard-page')

@php
    $subMateris = $modul->subMateris;
    $totalSub = $subMateris->count();
    $totalFiles = $subMateris->sum(fn($sm) => $sm->files->count()) + (!empty($modul->file_pdf) ? 1 : 0);
    $totalVideos = $subMateris->sum(fn($sm) => $sm->videos->count()) + (!empty($modul->video_url) ? 1 : 0);
    $totalSoal = $subMateris->sum(fn($sm) => $sm->soals->count()) + $modul->soals()->whereNull('id_sub_materi')->count();
@endphp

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
        .item-box {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            padding: 14px;
            position: relative;
        }
        .resource-pill-white {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            transition: all 0.2s;
        }
        .resource-pill-white:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
        }
        .stat-badge-soft {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            border-radius: 30px;
            padding: 6px 14px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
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
            transition: all 0.2s;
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
            {{-- NAVIGASI ATAS & AKSI HAPUS --}}
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <a href="{{ route('pembimbing.modul.index') }}" class="btn btn-light rounded-pill px-3 fw-bold border">
                    <i class="fas fa-arrow-left me-1"></i> Kembali ke Folder Modul
                </a>
                <form action="{{ route('pembimbing.modul.destroy', $modul->id_modul) }}" method="POST" onsubmit="return confirm('Hapus seluruh modul ini beserta seluruh materi di dalamnya?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger rounded-pill px-3 py-1 btn-sm fw-bold">
                        <i class="fas fa-trash me-1"></i> Hapus Modul
                    </button>
                </form>
            </div>

            @if(session('success'))
                <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center bg-success-subtle text-success-emphasis">
                    <i class="fas fa-check-circle fs-5 me-2"></i> <div>{{ session('success') }}</div>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center bg-danger-subtle text-danger-emphasis">
                    <i class="fas fa-exclamation-triangle fs-5 me-2"></i> <div>{{ session('error') }}</div>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center bg-danger-subtle text-danger-emphasis">
                    <i class="fas fa-exclamation-triangle fs-5 me-2"></i>
                    <div>
                        @foreach(array_unique($errors->all()) as $pesanGalat)
                            <div>{{ $pesanGalat }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- FORM UTAMA UNTUK UPDATE SELURUH PERUBAHAN MODUL (TANPA MODAL POP-UP) --}}
            <form action="{{ route('pembimbing.modul.update', $modul->id_modul) }}" method="POST" enctype="multipart/form-data" id="formUpdateModul" data-modul-submit-guard="1">
                @csrf
                @method('PUT')

                {{-- 1. INFORMASI UTAMA MODUL --}}
                <div class="folder-header-box mb-4 shadow-sm bg-white">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <div id="modulHeaderThumb">
                                @if($modul->banner_url)
                                    <img src="{{ $modul->banner_url }}" alt="{{ $modul->judul }}"
                                         style="width: 96px; height: 52px; border-radius: 12px; object-fit: cover; flex-shrink: 0; border: 1px solid #e2e8f0;">
                                @else
                                    <div style="width: 50px; height: 50px; border-radius: 14px; background: #eff6ff; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #2563eb; flex-shrink: 0;">
                                        <i class="fas fa-folder-open"></i>
                                    </div>
                                @endif
                            </div>
                            <div>
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 mb-1 small fw-bold">
                                    Modul Pembelajaran
                                </span>
                                <h4 class="fw-bold mb-1 text-dark" id="modulHeaderTitle">{{ $modul->judul }}</h4>
                                <p class="text-muted small mb-0" id="modulHeaderDesc">{{ $modul->deskripsi ?: 'Tidak ada deskripsi modul pembelajaran.' }}</p>
                            </div>
                        </div>
                        <div>
                            <button type="button" class="btn btn-outline-primary rounded-pill px-4 fw-bold btn-sm shadow-sm btn-trigger-tambah-sub">
                                <i class="fas fa-plus me-1"></i> Tambah Sub Materi
                            </button>
                        </div>
                    </div>

                    {{-- METRIC PILLS --}}
                    <div class="d-flex flex-wrap gap-2 pt-3 border-top mb-3">
                        <span class="stat-badge-soft">
                            <i class="fas fa-layer-group text-primary"></i> <span id="labelTotalSubMateri">{{ $totalSub }}</span> Sub Materi
                        </span>
                        <span class="stat-badge-soft">
                            <i class="fas fa-file-pdf text-danger"></i> {{ $totalFiles }} Dokumen PDF
                        </span>
                        <span class="stat-badge-soft">
                            <i class="fas fa-video text-warning"></i> {{ $totalVideos }} Video Pembelajaran
                        </span>
                        <span class="stat-badge-soft">
                            <i class="fas fa-tasks text-success"></i> {{ $totalSoal }} Butir Soal Post Test
                        </span>
                        <span class="stat-badge-soft">
                            <i class="fas fa-clock text-primary"></i> <span id="modulHeaderJp">{{ $modul->jp_formatted ? $modul->jp_formatted . ' JP' : 'JP Belum Diatur' }}</span>
                        </span>
                        <span class="stat-badge-soft">
                            <i class="fas fa-users text-info"></i> {{ $modul->modulSiswas->count() }} Siswa Ditugaskan
                        </span>
                    </div>

                    {{-- PENGATURAN INFORMASI & JP MODUL --}}
                    <div class="p-3 bg-light rounded-4 border">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-5">
                                <label class="form-label fw-bold small text-dark mb-1">Nama Modul <span class="text-danger">*</span></label>
                                <input type="text" name="judul" class="form-control form-control-sm rounded-3 py-2" required value="{{ old('judul', $modul->judul) }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-bold small text-dark mb-1">Jam Pelajaran (JP) <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <input type="number" name="jam_pelajaran" class="form-control rounded-start-3 py-2" step="0.5" min="0.5" max="500" required placeholder="cth: 2" value="{{ old('jam_pelajaran', $modul->jp_formatted) }}">
                                    <span class="input-group-text rounded-end-3 fw-bold bg-white">JP</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold small text-dark mb-1">Deskripsi Modul (Opsional)</label>
                                <input type="text" name="deskripsi" class="form-control form-control-sm rounded-3 py-2" placeholder="Deskripsi singkat modul..." value="{{ old('deskripsi', $modul->deskripsi) }}">
                            </div>
                        </div>
                        <div class="mt-3">
                            @include('pembimbing.modul.partials.banner-input', ['modul' => $modul, 'uid' => 'showModulBanner'])
                        </div>
                    </div>
                </div>

                {{-- 2. DAFTAR SUB MATERI (DITAMBAH LANGSUNG DI BAWAHNYA SECARA INLINE) --}}
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark"><i class="fas fa-layer-group text-primary me-2"></i>Daftar Sub Materi di Dalam Folder</h5>
                        <small class="text-muted">Kelola dokumen PDF, video pembelajaran, dan tugas kuis secara langsung.</small>
                    </div>
                    <button type="button" class="btn btn-outline-primary rounded-pill px-4 fw-bold btn-sm shadow-sm btn-trigger-tambah-sub">
                        <i class="fas fa-plus me-1"></i> Tambah Sub Materi
                    </button>
                </div>

                <div id="subMateriContainer" class="d-flex flex-column gap-4 mb-4">
                    {{-- 2A. SUB MATERI EKSISTING DARI DATABASE --}}
                    @foreach($subMateris as $idx => $sm)
                        <div class="sub-materi-card p-4 existing-sub-materi-card" data-sub-id="{{ $sm->id_sub_materi }}">
                            {{-- HEADER SUB MATERI --}}
                            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-primary rounded-pill px-3 py-2 sub-materi-badge">Sub Materi #{{ $idx + 1 }}</span>
                                    <h5 class="fw-bold mb-0 text-dark sub-materi-title-text">{{ $sm->judul }}</h5>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="confirmHapusSubMateri('{{ route('pembimbing.modul.subMateri.destroy', $sm->id_sub_materi) }}', '{{ $sm->judul }}')">
                                        <i class="fas fa-trash me-1"></i> Hapus Sub Materi
                                    </button>
                                </div>
                            </div>

                            {{-- INPUT JUDUL, KUIS, DESKRIPSI (EDITABLE LANGSUNG) --}}
                            <div class="row g-3 mb-4">
                                <div class="col-md-8">
                                    <label class="form-label fw-bold small text-dark">Judul Sub Materi <span class="text-danger">*</span></label>
                                    <input type="text" name="existing_sub_materi[{{ $sm->id_sub_materi }}][judul]" class="form-control rounded-3 py-2 input-sub-judul" required value="{{ $sm->judul }}">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-bold small text-dark">Apakah Ada Tugas Kuis? <span class="text-danger">*</span></label>
                                    <select name="existing_sub_materi[{{ $sm->id_sub_materi }}][ada_kuis]" class="form-select rounded-3 py-2 select-ada-kuis" data-target="#existingKuisWrapper_{{ $sm->id_sub_materi }}" required>
                                        <option value="" disabled>-- Pilih Kuis --</option>
                                        <option value="0" {{ !$sm->ada_kuis ? 'selected' : '' }}>Tidak Ada Kuis</option>
                                        <option value="1" {{ $sm->ada_kuis ? 'selected' : '' }}>Ya, Ada Tugas Kuis</option>
                                    </select>
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-bold small text-dark">Deskripsi Sub Materi (Opsional)</label>
                                    <textarea name="existing_sub_materi[{{ $sm->id_sub_materi }}][deskripsi]" class="form-control rounded-3" rows="2" placeholder="Uraian singkat topik materi ini...">{{ $sm->deskripsi }}</textarea>
                                </div>
                            </div>

                            {{-- SEKSI A: DOKUMEN PDF (EKSISTING + TAMBAH LANGSUNG DI BAWAHNYA) --}}
                            <div class="p-3 bg-light rounded-4 mb-3 border">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label fw-bold mb-0 text-danger small">
                                        <i class="fas fa-file-pdf me-1"></i> Dokumen PDF Pembelajaran
                                    </label>
                                    <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-3 py-1 btn-add-pdf-existing" data-sub-id="{{ $sm->id_sub_materi }}">
                                        <i class="fas fa-plus me-1"></i> Tambah PDF
                                    </button>
                                </div>
                                <small class="text-muted d-block mb-3">Upload materi bacaan PDF baru atau buka dokumen yang sudah tersedia.</small>

                                {{-- PDF yang sudah tersimpan --}}
                                @if($sm->files->count() > 0)
                                    <div class="d-flex flex-column gap-2 mb-3">
                                        @foreach($sm->files as $f)
                                            <div class="resource-pill-white">
                                                <div class="d-flex align-items-center gap-3 overflow-hidden">
                                                    <div style="width: 36px; height: 36px; border-radius: 8px; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                                        <i class="fas fa-file-pdf"></i>
                                                    </div>
                                                    <div>
                                                        <span class="fw-bold text-dark text-truncate small d-block">{{ $f->judul_file }}</span>
                                                        <small class="text-muted" style="font-size: 0.72rem;">Dokumen PDF &bull; File Pembelajaran Tersimpan</small>
                                                    </div>
                                                </div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <a href="{{ route('pembimbing.modul.file.view', $f->id_file) }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fw-bold">
                                                        <i class="fas fa-eye me-1"></i> Buka PDF
                                                    </a>
                                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-circle p-0" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center;" title="Hapus File" onclick="confirmHapusFile('{{ route('pembimbing.modul.file.destroy', $f->id_file) }}')">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Container tempat baris input upload PDF baru bertambah langsung di bawahnya --}}
                                <div class="existing-pdf-container d-flex flex-column gap-2" id="existingPdfContainer_{{ $sm->id_sub_materi }}">
                                </div>
                            </div>

                            {{-- SEKSI B: VIDEO PEMBELAJARAN (EKSISTING + TAMBAH LANGSUNG DI BAWAHNYA) --}}
                            <div class="p-3 bg-light rounded-4 mb-3 border">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label fw-bold mb-0 text-dark small">
                                        <i class="fas fa-video text-warning me-1"></i> Video Pembelajaran
                                    </label>
                                    <button type="button" class="btn btn-xs btn-outline-warning text-dark rounded-pill px-3 py-1 btn-add-video-existing" data-sub-id="{{ $sm->id_sub_materi }}">
                                        <i class="fas fa-plus me-1"></i> Tambah Video
                                    </button>
                                </div>
                                <small class="text-muted d-block mb-3">Tonton video tersimpan atau tambahkan video baru (link YouTube / upload file video).</small>

                                {{-- Video yang sudah tersimpan --}}
                                @if($sm->videos->count() > 0)
                                    <div class="d-flex flex-column gap-2 mb-3">
                                        @foreach($sm->videos as $v)
                                            <div class="resource-pill-white">
                                                <div class="d-flex align-items-center gap-3 overflow-hidden">
                                                    <div style="width: 36px; height: 36px; border-radius: 8px; background: {{ $v->tipe_video == 'youtube' ? '#fee2e2' : '#eff6ff' }}; color: {{ $v->tipe_video == 'youtube' ? '#dc2626' : '#2563eb' }}; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                                                        <i class="{{ $v->tipe_video == 'youtube' ? 'fab fa-youtube' : 'fas fa-video' }}"></i>
                                                    </div>
                                                    <div>
                                                        <span class="fw-bold text-dark text-truncate small d-block">{{ $v->judul_video }}</span>
                                                        <small class="text-muted" style="font-size: 0.72rem;">
                                                            {{ $v->tipe_video == 'youtube' ? 'YouTube Video Streaming' : 'Upload File Video' }}
                                                        </small>
                                                    </div>
                                                </div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <button type="button" class="btn btn-sm btn-outline-warning text-dark rounded-pill px-3 py-1 fw-bold btn-play-video"
                                                        data-judul="{{ $v->judul_video }}"
                                                        data-tipe="{{ $v->tipe_video }}"
                                                        data-url="{{ $v->tipe_video == 'upload' ? route('pembimbing.modul.video.stream', $v->id_video) : $v->video_url }}"
                                                        data-bs-toggle="modal" data-bs-target="#modalPlayerVideo">
                                                        <i class="fas fa-play me-1"></i> Tonton
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-circle p-0" style="width: 30px; height: 30px; display: inline-flex; align-items: center; justify-content: center;" title="Hapus Video" onclick="confirmHapusVideo('{{ route('pembimbing.modul.video.destroy', $v->id_video) }}')">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Container tempat baris input upload video baru bertambah langsung di bawahnya --}}
                                <div class="existing-video-container d-flex flex-column gap-2" id="existingVideoContainer_{{ $sm->id_sub_materi }}">
                                </div>
                            </div>

                            {{-- SEKSI C: TUGAS KUIS (EKSISTING SOAL + TAMBAH BUTIR SOAL DENGAN OPSI A/B/C/D & KUNCI JAWABAN) --}}
                            <div class="kuis-wrapper p-3 bg-white rounded-4 border border-success {{ !$sm->ada_kuis ? 'd-none' : '' }}" id="existingKuisWrapper_{{ $sm->id_sub_materi }}">
                                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                                    <div>
                                        <h6 class="fw-bold mb-0 text-success"><i class="fas fa-tasks me-2"></i>Tugas Kuis Pilihan Ganda</h6>
                                        <small class="text-muted">Atur durasi dan tambahkan butir soal dengan pilihan ganda & kunci jawaban benar.</small>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="d-flex align-items-center gap-1">
                                            <small class="fw-bold text-muted">Durasi:</small>
                                            <input type="number" name="existing_sub_materi[{{ $sm->id_sub_materi }}][durasi_kuis]" class="form-control form-control-sm rounded-3 text-center" style="width: 70px;" value="{{ $sm->durasi_kuis ?: 15 }}" min="1" max="180">
                                            <small class="text-muted">Menit</small>
                                        </div>
                                        <button type="button" class="btn btn-xs btn-success rounded-pill px-3 py-1 btn-add-soal-existing" data-sub-id="{{ $sm->id_sub_materi }}">
                                            <i class="fas fa-plus me-1"></i> Tambah Butir Soal
                                        </button>
                                    </div>
                                </div>

                                {{-- Soal yang sudah tersimpan di database --}}
                                @if($sm->soals->count() > 0)
                                    <div class="d-flex flex-column gap-3 mb-3">
                                        @foreach($sm->soals as $sIdx => $soal)
                                            <div class="item-box soal-item border-success" data-soal-tersimpan="1">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <span class="badge bg-success-subtle text-success fw-bold">Soal #{{ $sIdx + 1 }}</span>
                                                    <div class="d-flex gap-1">
                                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0 btn-edit-soal" style="font-size: 0.72rem;">
                                                            <i class="fas fa-pen me-1"></i> <span class="label-edit">Edit</span>
                                                        </button>
                                                        <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-2 py-0" style="font-size: 0.72rem;" onclick="confirmHapusSoal('{{ route('pembimbing.modul.soal.destroy', $soal->id_soal) }}')">
                                                            <i class="fas fa-trash me-1"></i> Hapus Soal
                                                        </button>
                                                    </div>
                                                </div>

                                                {{-- Mode edit: isian dinonaktifkan sampai tombol Edit diklik, supaya soal yang tidak diedit tidak ikut terkirim. --}}
                                                <div class="soal-edit d-none">
                                                    <div class="mb-2">
                                                        <label class="form-label small fw-bold text-dark mb-1">Pertanyaan Soal <span class="text-danger">*</span></label>
                                                        <textarea name="existing_soal[{{ $soal->id_soal }}][pertanyaan]" class="form-control form-control-sm rounded-3" rows="2" required disabled>{{ $soal->pertanyaan }}</textarea>
                                                    </div>
                                                    <div class="row g-2 mb-2">
                                                        @foreach(['a', 'b', 'c', 'd'] as $huruf)
                                                            <div class="col-md-6">
                                                                <div class="input-group input-group-sm">
                                                                    <span class="input-group-text fw-bold">{{ strtoupper($huruf) }}</span>
                                                                    <input type="text" name="existing_soal[{{ $soal->id_soal }}][opsi_{{ $huruf }}]" class="form-control" value="{{ $soal->{'opsi_' . $huruf} }}" placeholder="Pilihan Jawaban {{ strtoupper($huruf) }}" required disabled>
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <label class="small fw-bold text-muted mb-0"><i class="fas fa-key text-success me-1"></i> Kunci Jawaban Benar:</label>
                                                        <select name="existing_soal[{{ $soal->id_soal }}][kunci]" class="form-select form-select-sm rounded-3" style="width: 90px;" required disabled>
                                                            @foreach(['a', 'b', 'c', 'd'] as $huruf)
                                                                <option value="{{ $huruf }}" {{ strtolower($soal->kunci_jawaban) === $huruf ? 'selected' : '' }}>Opsi {{ strtoupper($huruf) }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div class="small text-muted mt-2"><i class="fas fa-info-circle me-1"></i> Perubahan tersimpan setelah menekan <strong>Simpan Perubahan</strong> di bawah.</div>
                                                </div>

                                                <div class="soal-view">
                                                <div class="fw-bold text-dark small mb-2">{{ $soal->pertanyaan }}</div>
                                                <div class="row g-2 mb-2">
                                                    <div class="col-md-6">
                                                        <div class="p-2 rounded-2 {{ strtolower($soal->kunci_jawaban) == 'a' ? 'bg-success text-white fw-bold shadow-sm' : 'bg-white border text-dark' }} small">
                                                            <strong>A.</strong> {{ $soal->opsi_a }} {!! strtolower($soal->kunci_jawaban) == 'a' ? '<i class="fas fa-check-circle float-end mt-1"></i>' : '' !!}
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="p-2 rounded-2 {{ strtolower($soal->kunci_jawaban) == 'b' ? 'bg-success text-white fw-bold shadow-sm' : 'bg-white border text-dark' }} small">
                                                            <strong>B.</strong> {{ $soal->opsi_b }} {!! strtolower($soal->kunci_jawaban) == 'b' ? '<i class="fas fa-check-circle float-end mt-1"></i>' : '' !!}
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="p-2 rounded-2 {{ strtolower($soal->kunci_jawaban) == 'c' ? 'bg-success text-white fw-bold shadow-sm' : 'bg-white border text-dark' }} small">
                                                            <strong>C.</strong> {{ $soal->opsi_c }} {!! strtolower($soal->kunci_jawaban) == 'c' ? '<i class="fas fa-check-circle float-end mt-1"></i>' : '' !!}
                                                        </div>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <div class="p-2 rounded-2 {{ strtolower($soal->kunci_jawaban) == 'd' ? 'bg-success text-white fw-bold shadow-sm' : 'bg-white border text-dark' }} small">
                                                            <strong>D.</strong> {{ $soal->opsi_d }} {!! strtolower($soal->kunci_jawaban) == 'd' ? '<i class="fas fa-check-circle float-end mt-1"></i>' : '' !!}
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="small text-muted">
                                                    <i class="fas fa-key text-success me-1"></i> Kunci Jawaban Benar: <strong class="text-uppercase text-success">Opsi {{ $soal->kunci_jawaban }}</strong>
                                                </div>
                                                </div>{{-- /.soal-view --}}
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Container tempat baris pembuatan butir soal baru bertambah langsung di bawahnya --}}
                                <div class="existing-soal-container d-flex flex-column gap-3" id="existingSoalContainer_{{ $sm->id_sub_materi }}">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- 3. TOMBOL AKSI SIMPAN DI PALING BAWAH (PERSIS SEPERTI CREATE MODUL) --}}
                <div class="p-4 bg-white rounded-4 border shadow-sm d-flex justify-content-between align-items-center mb-5 flex-wrap gap-3">
                    <button type="button" class="btn btn-outline-primary rounded-pill px-4 fw-bold btn-trigger-tambah-sub" id="btnTambahSubMateriBawah">
                        <i class="fas fa-folder-plus me-1"></i> Tambah Sub Materi Lainnya
                    </button>
                    <div class="d-flex gap-2">
                        <a href="{{ route('pembimbing.modul.index') }}" class="btn btn-light rounded-pill px-4 fw-bold">Batal</a>
                        <button type="submit" class="btn btn-primary rounded-pill px-5 py-2 fw-bold shadow-sm">
                            <i class="fas fa-save me-2"></i> Simpan Perubahan Modul
                        </button>
                    </div>
                </div>
            </form>

            {{-- 4. SISWA YANG DITUGASKAN KE MODUL INI --}}
            <div class="folder-header-box mb-4 shadow-sm bg-white">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <div style="width: 40px; height: 40px; border-radius: 12px; background: #eff6ff; color: #2563eb; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">Siswa yang Ditugaskan ke Modul Ini</h6>
                            <small class="text-muted">Total {{ $modul->modulSiswas->count() }} siswa bimbingan telah diberikan akses modul ini.</small>
                        </div>
                    </div>
                    <a href="{{ route('pembimbing.siswa') }}" class="btn btn-outline-primary rounded-pill btn-sm px-3 fw-bold">
                        <i class="fas fa-user-check me-1"></i> Kelola di Daftar Siswa
                    </a>
                </div>

                @if($modul->modulSiswas->count() > 0)
                    <div class="row g-3">
                        @foreach($modul->modulSiswas as $ms)
                            <div class="col-md-6 col-lg-4">
                                <div class="p-3 rounded-3 border bg-light h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="fw-bold text-dark small mb-1">{{ $ms->siswa->nama ?? $ms->nisn }}</div>
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            {{ $ms->siswa->sekolah ?? 'Sekolah' }} &bull; NISN: {{ $ms->nisn }}
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                                        <span class="badge {{ $ms->kuis_selesai ? 'bg-success' : 'bg-warning text-dark' }}" style="font-size: 0.7rem;">
                                            <i class="fas {{ $ms->kuis_selesai ? 'fa-check-circle' : 'fa-clock' }} me-1"></i>
                                            {{ $ms->kuis_selesai ? 'Kuis Selesai' : 'Dalam Proses' }}
                                        </span>
                                        @if($ms->nilai_kuis !== null)
                                            <span class="small fw-bold text-dark">
                                                Nilai Akhir: <span class="text-primary">{{ fmod((float) $ms->nilai_kuis, 1) == 0.0 ? number_format((float) $ms->nilai_kuis, 0) : number_format((float) $ms->nilai_kuis, 2) }}</span>
                                                @if(($ms->jumlah_percobaan ?? 0) > 0)
                                                    <span class="text-muted fw-normal">({{ $ms->jumlah_percobaan }}x)</span>
                                                @endif
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-4 text-muted small bg-light rounded-3 border border-dashed">
                        <i class="fas fa-user-clock fa-2x mb-2 opacity-50 d-block"></i>
                        <div>Belum ada siswa yang ditugaskan ke modul pembelajaran ini.</div>
                        <div class="mt-1">Tugaskan siswa melalui tombol checklist modul pada menu <a href="{{ route('pembimbing.siswa') }}" class="fw-bold text-primary text-decoration-none">Daftar Siswa</a>.</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- MODAL PLAYER VIDEO (PREVIEW STREAMING) --}}
<div class="modal fade" id="modalPlayerVideo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg overflow-hidden" style="border-radius: 20px; background: #0f172a; color: white;">
            <div class="modal-header border-0 p-3 px-4 d-flex justify-content-between align-items-center">
                <h6 class="modal-title fw-bold text-white mb-0 text-truncate" id="playerVideoTitle">Video Pembelajaran</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" onclick="stopPlayerVideo()"></button>
            </div>
            <div class="modal-body p-0">
                <div class="ratio ratio-16x9" id="playerVideoContainer">
                </div>
            </div>
        </div>
    </div>
</div>

{{-- HIDDEN STANDALONE FORM UNTUK DELETE ELEMEN INDIVIDUAL --}}
<form id="standaloneDeleteForm" method="POST" style="display: none;">
    @csrf
    @method('DELETE')
</form>
@endsection

@push('scripts')
<script>
    // Global counter untuk indeks form dinamis
    let newSubMateriIndex = 0;
    let existingPdfCounters = {};
    let existingVideoCounters = {};
    let existingSoalCounters = {};

    // 1. FUNGSI TAMBAH SUB MATERI BARU SECARA INLINE LANGSUNG DI BAWAHNYA (TANPA MODAL POP-UP)
    function appendNewSubMateri() {
        const container = document.getElementById('subMateriContainer');
        const sIdx = newSubMateriIndex++;
        const totalCards = container.querySelectorAll('.sub-materi-card').length + 1;

        const card = document.createElement('div');
        card.className = 'sub-materi-card p-4 new-sub-materi-card';
        card.setAttribute('data-new-index', sIdx);

        card.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-primary rounded-pill px-3 py-2 sub-materi-badge">Sub Materi #${totalCards}</span>
                    <h5 class="fw-bold mb-0 text-dark sub-materi-title-text">Sub Materi Baru #${totalCards}</h5>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="this.closest('.new-sub-materi-card').remove(); renumberSubMateris();">
                    <i class="fas fa-trash me-1"></i> Hapus Sub Materi Ini
                </button>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-8">
                    <label class="form-label fw-bold small text-dark">Judul Sub Materi <span class="text-danger">*</span></label>
                    <input type="text" name="new_sub_materi[${sIdx}][judul]" class="form-control rounded-3 py-2 input-sub-judul" required placeholder="Contoh: Bab 2 — Pengantar dan Konsep Lanjutan" value="Materi Pembelajaran ${totalCards}">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold small text-dark">Apakah Ada Tugas Kuis? <span class="text-danger">*</span></label>
                    <select name="new_sub_materi[${sIdx}][ada_kuis]" class="form-select rounded-3 py-2 select-ada-kuis-new" required>
                        <option value="" disabled selected>-- Pilih Kuis --</option>
                        <option value="0">Tidak Ada Kuis</option>
                        <option value="1">Ya, Ada Tugas Kuis</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-bold small text-dark">Deskripsi Sub Materi (Opsional)</label>
                    <textarea name="new_sub_materi[${sIdx}][deskripsi]" class="form-control rounded-3" rows="2" placeholder="Uraian topik materi pembelajaran ini..."></textarea>
                </div>
            </div>

            {{-- SEKSI A: DOKUMEN PDF (BISA TAMBAH BERAPA SAJA LANGSUNG DI BAWAHNYA) --}}
            <div class="p-3 bg-light rounded-4 mb-3 border">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label fw-bold mb-0 text-danger small">
                        <i class="fas fa-file-pdf me-1"></i> Dokumen PDF Pembelajaran
                    </label>
                    <button type="button" class="btn btn-xs btn-outline-danger rounded-pill px-3 py-1 btn-add-pdf-new">
                        <i class="fas fa-plus me-1"></i> Tambah PDF
                    </button>
                </div>
                <small class="text-muted d-block mb-3">Upload materi pedoman atau modul dalam format PDF.</small>
                <div class="new-pdf-container d-flex flex-column gap-2"></div>
            </div>

            {{-- SEKSI B: VIDEO PEMBELAJARAN (BISA LINK ATAU UPLOAD FILE) --}}
            <div class="p-3 bg-light rounded-4 mb-3 border">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <label class="form-label fw-bold mb-0 text-dark small">
                        <i class="fas fa-video text-warning me-1"></i> Video Pembelajaran
                    </label>
                    <button type="button" class="btn btn-xs btn-outline-warning text-dark rounded-pill px-3 py-1 btn-add-video-new">
                        <i class="fas fa-plus me-1"></i> Tambah Video
                    </button>
                </div>
                <small class="text-muted d-block mb-3">Tambahkan tautan YouTube atau unggah berkas video.</small>
                <div class="new-video-container d-flex flex-column gap-2"></div>
            </div>

            {{-- SEKSI C: TUGAS KUIS DENGAN BUTIR SOAL, OPSI A/B/C/D, DAN KUNCI JAWABAN BENAR --}}
            <div class="kuis-wrapper p-3 bg-white rounded-4 border border-success d-none">
                <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                    <div>
                        <h6 class="fw-bold mb-0 text-success"><i class="fas fa-tasks me-2"></i>Tugas Kuis Pilihan Ganda</h6>
                        <small class="text-muted">Buat butir pertanyaan pilihan ganda dan tentukan kunci jawaban benar.</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="d-flex align-items-center gap-1">
                            <small class="fw-bold text-muted">Durasi:</small>
                            <input type="number" name="new_sub_materi[${sIdx}][durasi_kuis]" class="form-control form-control-sm rounded-3 text-center" style="width: 70px;" value="15" min="1" max="180">
                            <small class="text-muted">Menit</small>
                        </div>
                        <button type="button" class="btn btn-xs btn-success rounded-pill px-3 py-1 btn-add-soal-new">
                            <i class="fas fa-plus me-1"></i> Tambah Butir Soal
                        </button>
                    </div>
                </div>
                <div class="new-soal-container d-flex flex-column gap-3"></div>
            </div>
        `;

        container.appendChild(card);
        bindNewSubMateriEvents(card, sIdx);
        renumberSubMateris();

        // Smooth scroll ke card baru
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    // Bind event handlers untuk card sub materi baru
    function bindNewSubMateriEvents(card, sIdx) {
        // Toggle Kuis
        const selectKuis = card.querySelector('.select-ada-kuis-new');
        const kuisWrapper = card.querySelector('.kuis-wrapper');
        if (selectKuis && kuisWrapper) {
            selectKuis.addEventListener('change', function() {
                if (this.value === '1') {
                    kuisWrapper.classList.remove('d-none');
                } else {
                    kuisWrapper.classList.add('d-none');
                }
            });
        }

        // Judul realtime preview
        const inputJudul = card.querySelector('.input-sub-judul');
        const titleText = card.querySelector('.sub-materi-title-text');
        if (inputJudul && titleText) {
            inputJudul.addEventListener('input', function() {
                titleText.textContent = this.value || 'Sub Materi Baru';
            });
        }

        // Tambah PDF Baru di Sub Materi Baru
        let newPdfIdx = 0;
        const btnAddPdf = card.querySelector('.btn-add-pdf-new');
        const pdfContainer = card.querySelector('.new-pdf-container');
        btnAddPdf.addEventListener('click', function() {
            const pIdx = newPdfIdx++;
            const row = document.createElement('div');
            row.className = 'item-box pdf-item position-relative';
            row.innerHTML = `
                <button type="button" class="btn-remove-item" onclick="this.closest('.pdf-item').remove()" title="Batal Tambah PDF"><i class="fas fa-times"></i></button>
                <div class="row g-2 align-items-center pe-4">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold text-muted mb-1">Judul Dokumen PDF</label>
                        <input type="text" name="new_sub_materi[${sIdx}][files_judul][]" class="form-control form-control-sm rounded-3" placeholder="cth: Modul Bacaan Bab ${pIdx + 1}">
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-bold text-muted mb-1">Pilih Berkas PDF <span class="text-danger">*</span></label>
                        <input type="file" name="new_sub_materi[${sIdx}][files][]" class="form-control form-control-sm rounded-3" accept=".pdf" required>
                    </div>
                </div>
            `;
            pdfContainer.appendChild(row);
        });

        // Tambah Video Baru di Sub Materi Baru
        let newVideoIdx = 0;
        const btnAddVideo = card.querySelector('.btn-add-video-new');
        const videoContainer = card.querySelector('.new-video-container');
        btnAddVideo.addEventListener('click', function() {
            const vIdx = newVideoIdx++;
            const row = document.createElement('div');
            row.className = 'item-box video-item position-relative';
            row.innerHTML = `
                <button type="button" class="btn-remove-item" onclick="this.closest('.video-item').remove()" title="Batal Tambah Video"><i class="fas fa-times"></i></button>
                <div class="row g-2 align-items-center pe-4">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">Judul Video</label>
                        <input type="text" name="new_sub_materi[${sIdx}][videos][${vIdx}][judul]" class="form-control form-control-sm rounded-3" placeholder="cth: Video Penjelasan Sesi ${vIdx + 1}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1">Tipe Video</label>
                        <select name="new_sub_materi[${sIdx}][videos][${vIdx}][tipe_video]" class="form-select form-select-sm rounded-3 select-tipe-video">
                            <option value="youtube">Link YouTube</option>
                            <option value="upload">Upload File Video</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold text-muted mb-1">Sumber Video <span class="text-danger">*</span></label>
                        <input type="url" name="new_sub_materi[${sIdx}][videos][${vIdx}][url]" class="form-control form-control-sm rounded-3 input-video-url" placeholder="https://www.youtube.com/watch?v=...">
                        <input type="file" name="new_sub_materi[${sIdx}][videos][${vIdx}][file]" class="form-control form-control-sm rounded-3 input-video-file d-none" accept="video/mp4,video/webm,video/ogg,video/quicktime,.mp4,.webm,.ogg,.mov">
                    </div>
                </div>
            `;
            videoContainer.appendChild(row);

            const selectTipe = row.querySelector('.select-tipe-video');
            const inputUrl = row.querySelector('.input-video-url');
            const inputFile = row.querySelector('.input-video-file');
            selectTipe.addEventListener('change', function() {
                if (this.value === 'upload') {
                    inputUrl.classList.add('d-none');
                    inputUrl.removeAttribute('required');
                    inputFile.classList.remove('d-none');
                    inputFile.setAttribute('required', 'required');
                } else {
                    inputFile.classList.add('d-none');
                    inputFile.removeAttribute('required');
                    inputUrl.classList.remove('d-none');
                    inputUrl.setAttribute('required', 'required');
                }
            });
        });

        // Tambah Butir Soal Kuis Baru di Sub Materi Baru
        let newSoalIdx = 0;
        const btnAddSoal = card.querySelector('.btn-add-soal-new');
        const soalContainer = card.querySelector('.new-soal-container');
        btnAddSoal.addEventListener('click', function() {
            const soIdx = newSoalIdx++;
            const totalSoalInCard = soalContainer.querySelectorAll('.soal-item').length + 1;
            const row = document.createElement('div');
            row.className = 'item-box soal-item border-success position-relative';
            row.innerHTML = `
                <button type="button" class="btn-remove-item" onclick="this.closest('.soal-item').remove()" title="Hapus Butir Soal Ini"><i class="fas fa-times"></i></button>
                <div class="d-flex justify-content-between align-items-center mb-2 pe-4">
                    <span class="badge bg-success-subtle text-success fw-bold">Butir Soal #${totalSoalInCard}</span>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold text-dark mb-1">Pertanyaan Soal <span class="text-danger">*</span></label>
                    <textarea name="new_sub_materi[${sIdx}][soals][${soIdx}][pertanyaan]" class="form-control form-control-sm rounded-3" rows="2" placeholder="Tuliskan pertanyaan butir soal di sini..." required></textarea>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text fw-bold">A</span>
                            <input type="text" name="new_sub_materi[${sIdx}][soals][${soIdx}][opsi_a]" class="form-control" placeholder="Pilihan Jawaban A" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text fw-bold">B</span>
                            <input type="text" name="new_sub_materi[${sIdx}][soals][${soIdx}][opsi_b]" class="form-control" placeholder="Pilihan Jawaban B" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text fw-bold">C</span>
                            <input type="text" name="new_sub_materi[${sIdx}][soals][${soIdx}][opsi_c]" class="form-control" placeholder="Pilihan Jawaban C" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text fw-bold">D</span>
                            <input type="text" name="new_sub_materi[${sIdx}][soals][${soIdx}][opsi_d]" class="form-control" placeholder="Pilihan Jawaban D" required>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <small class="fw-bold text-success"><i class="fas fa-check-circle me-1"></i> Tentukan Kunci Jawaban Benar:</small>
                    <select name="new_sub_materi[${sIdx}][soals][${soIdx}][kunci]" class="form-select form-select-sm rounded-3 border-success fw-bold text-success" style="width: 140px;">
                        <option value="a">Opsi A (Benar)</option>
                        <option value="b">Opsi B (Benar)</option>
                        <option value="c">Opsi C (Benar)</option>
                        <option value="d">Opsi D (Benar)</option>
                    </select>
                </div>
            `;
            soalContainer.appendChild(row);
        });
    }

    // Penomoran ulang badge sub materi di halaman
    function renumberSubMateris() {
        const cards = document.querySelectorAll('.sub-materi-card');
        cards.forEach((card, index) => {
            const badge = card.querySelector('.sub-materi-badge');
            if (badge) {
                badge.textContent = `Sub Materi #${index + 1}`;
            }
        });
        const counterEl = document.getElementById('labelTotalSubMateri');
        if (counterEl) {
            counterEl.textContent = cards.length;
        }
    }

    // Trigger tombol "+ Tambah Sub Materi"
    document.querySelectorAll('.btn-trigger-tambah-sub').forEach(btn => {
        btn.addEventListener('click', appendNewSubMateri);
    });

    // 2. TOGGLE KUIS PADA SUB MATERI EKSISTING
    document.querySelectorAll('.select-ada-kuis').forEach(select => {
        select.addEventListener('change', function() {
            const target = document.querySelector(this.dataset.target);
            if (target) {
                if (this.value === '1') {
                    target.classList.remove('d-none');
                } else {
                    target.classList.add('d-none');
                }
            }
        });
    });

    // 3. TAMBAH PDF PADA SUB MATERI EKSISTING LANGSUNG DI BAWAHNYA (TANPA POPUP)
    document.querySelectorAll('.btn-add-pdf-existing').forEach(btn => {
        btn.addEventListener('click', function() {
            const subId = this.dataset.subId;
            const container = document.getElementById(`existingPdfContainer_${subId}`);
            if (!container) return;

            const pIdx = (existingPdfCounters[subId] || 0) + 1;
            existingPdfCounters[subId] = pIdx;

            const row = document.createElement('div');
            row.className = 'item-box pdf-item position-relative';
            row.innerHTML = `
                <button type="button" class="btn-remove-item" onclick="this.closest('.pdf-item').remove()" title="Batal Tambah PDF"><i class="fas fa-times"></i></button>
                <div class="row g-2 align-items-center pe-4">
                    <div class="col-md-5">
                        <label class="form-label small fw-bold text-muted mb-1">Judul Dokumen PDF</label>
                        <input type="text" name="existing_sub_materi[${subId}][files_judul][]" class="form-control form-control-sm rounded-3" placeholder="cth: Dokumen PDF Tambahan ${pIdx}">
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-bold text-muted mb-1">Pilih Berkas PDF <span class="text-danger">*</span></label>
                        <input type="file" name="existing_sub_materi[${subId}][files][]" class="form-control form-control-sm rounded-3" accept=".pdf" required>
                    </div>
                </div>
            `;
            container.appendChild(row);
        });
    });

    // 4. TAMBAH VIDEO PADA SUB MATERI EKSISTING LANGSUNG DI BAWAHNYA (TANPA POPUP)
    document.querySelectorAll('.btn-add-video-existing').forEach(btn => {
        btn.addEventListener('click', function() {
            const subId = this.dataset.subId;
            const container = document.getElementById(`existingVideoContainer_${subId}`);
            if (!container) return;

            const vIdx = (existingVideoCounters[subId] || 0) + 1;
            existingVideoCounters[subId] = vIdx;

            const row = document.createElement('div');
            row.className = 'item-box video-item position-relative';
            row.innerHTML = `
                <button type="button" class="btn-remove-item" onclick="this.closest('.video-item').remove()" title="Batal Tambah Video"><i class="fas fa-times"></i></button>
                <div class="row g-2 align-items-center pe-4">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold text-muted mb-1">Judul Video</label>
                        <input type="text" name="existing_sub_materi[${subId}][videos][${vIdx}][judul]" class="form-control form-control-sm rounded-3" placeholder="cth: Video Materi Tambahan ${vIdx}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-bold text-muted mb-1">Tipe Video</label>
                        <select name="existing_sub_materi[${subId}][videos][${vIdx}][tipe_video]" class="form-select form-select-sm rounded-3 select-tipe-video">
                            <option value="youtube">Link YouTube</option>
                            <option value="upload">Upload File Video</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-bold text-muted mb-1">Sumber Video <span class="text-danger">*</span></label>
                        <input type="url" name="existing_sub_materi[${subId}][videos][${vIdx}][url]" class="form-control form-control-sm rounded-3 input-video-url" placeholder="https://www.youtube.com/watch?v=...">
                        <input type="file" name="existing_sub_materi[${subId}][videos][${vIdx}][file]" class="form-control form-control-sm rounded-3 input-video-file d-none" accept="video/mp4,video/webm,video/ogg,video/quicktime,.mp4,.webm,.ogg,.mov">
                    </div>
                </div>
            `;
            container.appendChild(row);

            const selectTipe = row.querySelector('.select-tipe-video');
            const inputUrl = row.querySelector('.input-video-url');
            const inputFile = row.querySelector('.input-video-file');
            selectTipe.addEventListener('change', function() {
                if (this.value === 'upload') {
                    inputUrl.classList.add('d-none');
                    inputUrl.removeAttribute('required');
                    inputFile.classList.remove('d-none');
                    inputFile.setAttribute('required', 'required');
                } else {
                    inputFile.classList.add('d-none');
                    inputFile.removeAttribute('required');
                    inputUrl.classList.remove('d-none');
                    inputUrl.setAttribute('required', 'required');
                }
            });
        });
    });

    // 5. TAMBAH BUTIR SOAL KUIS PADA SUB MATERI EKSISTING LANGSUNG DI BAWAHNYA
    document.querySelectorAll('.btn-add-soal-existing').forEach(btn => {
        btn.addEventListener('click', function() {
            const subId = this.dataset.subId;
            const container = document.getElementById(`existingSoalContainer_${subId}`);
            if (!container) return;

            // Nomor lanjut dari soal yang sudah tersimpan di sub materi ini (bukan mulai dari 1 lagi).
            const jumlahTersimpan = document.querySelectorAll(`#existingKuisWrapper_${subId} .soal-item[data-soal-tersimpan]`).length;
            const sIdx = (existingSoalCounters[subId] || 0) + 1;
            existingSoalCounters[subId] = sIdx;
            const nomorTampil = jumlahTersimpan + sIdx;

            const row = document.createElement('div');
            row.className = 'item-box soal-item border-success position-relative';
            row.innerHTML = `
                <button type="button" class="btn-remove-item" onclick="this.closest('.soal-item').remove()" title="Hapus Butir Soal Ini"><i class="fas fa-times"></i></button>
                <div class="d-flex justify-content-between align-items-center mb-2 pe-4">
                    <span class="badge bg-success-subtle text-success fw-bold">Butir Soal Baru #${nomorTampil}</span>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-bold text-dark mb-1">Pertanyaan Soal <span class="text-danger">*</span></label>
                    <textarea name="existing_sub_materi[${subId}][soals][${sIdx}][pertanyaan]" class="form-control form-control-sm rounded-3" rows="2" placeholder="Tuliskan butir soal di sini..." required></textarea>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text fw-bold">A</span>
                            <input type="text" name="existing_sub_materi[${subId}][soals][${sIdx}][opsi_a]" class="form-control" placeholder="Pilihan Jawaban A" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text fw-bold">B</span>
                            <input type="text" name="existing_sub_materi[${subId}][soals][${sIdx}][opsi_b]" class="form-control" placeholder="Pilihan Jawaban B" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text fw-bold">C</span>
                            <input type="text" name="existing_sub_materi[${subId}][soals][${sIdx}][opsi_c]" class="form-control" placeholder="Pilihan Jawaban C" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text fw-bold">D</span>
                            <input type="text" name="existing_sub_materi[${subId}][soals][${sIdx}][opsi_d]" class="form-control" placeholder="Pilihan Jawaban D" required>
                        </div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <small class="fw-bold text-success"><i class="fas fa-check-circle me-1"></i> Tentukan Kunci Jawaban Benar:</small>
                    <select name="existing_sub_materi[${subId}][soals][${sIdx}][kunci]" class="form-select form-select-sm rounded-3 border-success fw-bold text-success" style="width: 140px;">
                        <option value="a">Opsi A (Benar)</option>
                        <option value="b">Opsi B (Benar)</option>
                        <option value="c">Opsi C (Benar)</option>
                        <option value="d">Opsi D (Benar)</option>
                    </select>
                </div>
            `;
            container.appendChild(row);
        });
    });

    // 6. FUNGSI HAPUS ITEM EKSISTING DENGAN STANDALONE FORM
    function confirmHapusSubMateri(url, judul) {
        if (confirm(`Apakah Anda yakin ingin menghapus sub materi "${judul}" beserta seluruh dokumen PDF, video, dan kuis di dalamnya?`)) {
            const form = document.getElementById('standaloneDeleteForm');
            form.action = url;
            form.submit();
        }
    }

    function confirmHapusFile(url) {
        if (confirm('Hapus file dokumen PDF ini dari materi?')) {
            const form = document.getElementById('standaloneDeleteForm');
            form.action = url;
            form.submit();
        }
    }

    function confirmHapusVideo(url) {
        if (confirm('Hapus video pembelajaran ini dari materi?')) {
            const form = document.getElementById('standaloneDeleteForm');
            form.action = url;
            form.submit();
        }
    }

    function confirmHapusSoal(url) {
        if (confirm('Hapus butir soal kuis ini?')) {
            const form = document.getElementById('standaloneDeleteForm');
            form.action = url;
            form.submit();
        }
    }

    // 6b. EDIT SOAL KUIS YANG SUDAH TERSIMPAN (isian aktif hanya saat mode Edit, Batal mengembalikan nilai awal)
    document.querySelectorAll('.btn-edit-soal').forEach(btn => {
        btn.addEventListener('click', function() {
            const item = this.closest('.soal-item');
            const editBox = item.querySelector('.soal-edit');
            const viewBox = item.querySelector('.soal-view');
            const sedangEdit = !editBox.classList.contains('d-none');
            const fields = editBox.querySelectorAll('textarea, input, select');

            if (sedangEdit) {
                fields.forEach(f => {
                    if (f.tagName === 'SELECT') {
                        Array.from(f.options).forEach(o => { o.selected = o.defaultSelected; });
                    } else {
                        f.value = f.defaultValue;
                    }
                    f.disabled = true;
                });
                editBox.classList.add('d-none');
                viewBox.classList.remove('d-none');
                this.querySelector('.label-edit').textContent = 'Edit';
            } else {
                fields.forEach(f => { f.disabled = false; });
                editBox.classList.remove('d-none');
                viewBox.classList.add('d-none');
                this.querySelector('.label-edit').textContent = 'Batal';
            }
        });
    });

    // 7. VIDEO PLAYER MODAL PREVIEW
    document.querySelectorAll('.btn-play-video').forEach(btn => {
        btn.addEventListener('click', function() {
            const judul = this.dataset.judul;
            const tipe = this.dataset.tipe;
            const url = this.dataset.url;

            document.getElementById('playerVideoTitle').textContent = judul;
            const container = document.getElementById('playerVideoContainer');

            if (tipe === 'upload') {
                if (url.match(/\.(png|jpe?g|gif|webp)($|\?)/i)) {
                    container.innerHTML = `
                        <div class="text-center p-3">
                            <img src="${url}" class="img-fluid rounded-3" style="max-height: 420px;" alt="${judul}">
                            <div class="alert alert-warning border-0 mt-3 small mb-0 text-start">
                                <i class="fas fa-exclamation-triangle me-1"></i> <strong>Perhatian:</strong> Berkas yang diunggah berupa gambar/preview (${url.split('.').pop()}). Untuk video pembelajaran yang dapat diputar bergerak, pastikan mengunggah format berkas video seperti <strong>.MP4</strong> atau <strong>.WebM</strong>.
                            </div>
                        </div>
                    `;
                } else {
                    container.innerHTML = `
                        <video controls autoplay style="width: 100%; height: 100%; object-fit: contain;">
                            <source src="${url}">
                            Browser Anda tidak mendukung tag pemutar video.
                        </video>
                    `;
                }
            } else {
                let ytId = '';
                const match = url.match(/(?:youtube(?:-nocookie)?\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/ ]{11})/i);
                if (match && match[1]) {
                    ytId = match[1];
                    container.innerHTML = `<iframe src="https://www.youtube.com/embed/${ytId}?autoplay=1" allow="autoplay; encrypted-media" allowfullscreen style="border: none; width: 100%; height: 100%;"></iframe>`;
                } else {
                    container.innerHTML = `<div class="p-4 text-center">Tautan Video: <a href="${url}" target="_blank" class="text-info">${url}</a></div>`;
                }
            }
        });
    });

    function stopPlayerVideo() {
        const container = document.getElementById('playerVideoContainer');
        if (container) container.innerHTML = '';
    }

    const modalPlayer = document.getElementById('modalPlayerVideo');
    if (modalPlayer) {
        modalPlayer.addEventListener('hidden.bs.modal', stopPlayerVideo);
    }
</script>
@endpush
@include('pembimbing.modul.partials.submit-guard')
