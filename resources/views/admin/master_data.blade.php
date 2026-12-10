@extends('layouts.nav.admin')

@section('title', 'Data Master - Monitoring Siswa Magang')
@section('body-class', 'dashboard-page admin-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/master-data.css') }}?v={{ filemtime(public_path('assets/css/admin/master-data.css')) }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin/kelola-modals.css') }}">
@endpush

@section('body')
    <div class="management-container" data-active-tab="{{ session('active_tab') }}">
        <div class="admin-content-wrapper">

            <div class="management-header mb-4">
                <div class="header-title">
                    <h5 class="fw-bold"><i class="fas fa-database me-2 text-primary"></i> Data Master</h5>
                    <p class="text-muted">Kelola basis data sekolah dan periode tahun ajaran sistem.</p>
                </div>
            </div>

            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert" style="border-radius: 12px; background: #ecfdf5; color: #065f46;">
                    <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @error('file_sop')
                <div class="alert alert-danger mb-4" role="alert">{{ $message }}</div>
            @enderror

            {{-- SOP PENGGUNAAN APLIKASI --}}
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-1"><i class="fas fa-book me-2 text-primary"></i> SOP Penggunaan Aplikasi</h6>
                    <p class="text-muted small mb-3">
                        Satu berkas PDF, maksimal 10 MB. Bisa diunduh Admin dan Pembimbing Lapangan dari halaman Home.
                        Unggah berkas baru untuk mengganti yang lama.
                    </p>
                    <form action="{{ route('admin.sop.unggah') }}" method="POST" enctype="multipart/form-data"
                        class="d-flex flex-wrap gap-2 align-items-center">
                        @csrf
                        <input type="file" name="file_sop" accept="application/pdf,.pdf" class="form-control" style="max-width: 360px;" required>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-upload me-1"></i> Unggah SOP</button>
                        @if ($informasi->file_sop)
                            <a href="{{ route('sop.unduh') }}" class="btn btn-outline-primary">
                                <i class="fas fa-file-download me-1"></i> Unduh SOP saat ini
                            </a>
                        @else
                            <span class="text-muted small">Belum ada SOP.</span>
                        @endif
                    </form>
                </div>
            </div>

            {{-- TABS NAVIGATION --}}
            <div class="tabs-wrapper mb-4">
                <div class="tabs-nav d-flex w-100 gap-2 p-1"
                    style="background: rgba(15, 23, 42, 0.03); border-radius: 16px;" role="tablist">
                    <button class="tab-button active flex-fill justify-content-center" id="informasi-tab" data-bs-toggle="pill"
                        data-bs-target="#pane-informasi" type="button" role="tab" style="border-radius: 12px;">
                        <i class="fas fa-info-circle"></i>
                        <span>Informasi Dashboard</span>
                    </button>
                    <button class="tab-button flex-fill justify-content-center" id="laporan-tab" data-bs-toggle="pill"
                        data-bs-target="#pane-laporan" type="button" role="tab" style="border-radius: 12px;">
                        <i class="fas fa-file-pdf"></i>
                        <span>Konfigurasi Laporan</span>
                    </button>
                </div>
            </div>

            <div class="tab-content" id="masterDataTabsContent">
                {{-- TAB INFORMASI DASHBOARD --}}
                <div class="tab-pane fade show active" id="pane-informasi" role="tabpanel">
                    <div class="row g-4">
                        <!-- Form Informasi Dashboard -->
                        <div class="col-lg-7">
                            <div class="card border-0 shadow-sm rounded-4">
                                <div class="card-body p-4">
                                    <h6 class="info-section-title">
                                        <i><i class="fas fa-edit"></i></i>
                                        Konfigurasi Dashboard Utama
                                    </h6>
                                    
                                    <form action="{{ route('admin.updateInformasi') }}" method="POST">
                                        @csrf @method('PUT')
                                        
                                        <div class="mb-4">
                                            <label class="label-premium">Nama Fakultas / Lembaga</label>
                                            <input type="text" name="nama_fakultas" class="form-control input-premium" value="{{ $informasi->nama_fakultas }}" placeholder="Masukkan nama lembaga">
                                        </div>

                                        <div class="mb-4">
                                            <label class="label-premium">Deskripsi Banner</label>
                                            <textarea name="deskripsi_banner" class="form-control input-premium" rows="2" placeholder="Deskripsi singkat yang tampil di hero section">{{ $informasi->deskripsi_banner }}</textarea>
                                        </div>

                                        <div class="mb-4">
                                            <label class="label-premium">Visi Lembaga</label>
                                            <textarea name="visi" class="form-control input-premium" rows="4" placeholder="Masukkan visi lembaga secara lengkap">{{ $informasi->visi }}</textarea>
                                        </div>

                                        <div class="mb-4">
                                            <label class="label-premium d-flex justify-content-between align-items-center mb-3">
                                                <span class="d-flex align-items-center gap-2">
                                                    <i class="fas fa-list-ol text-primary"></i> Misi Lembaga
                                                </span>
                                                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm" onclick="addMisiField()">
                                                    <i class="fas fa-plus me-1"></i> Tambah Misi
                                                </button>
                                            </label>
                                            <div id="misi-container" class="pe-2">
                                                @forelse($informasi->misi_array as $index => $misi)
                                                    <div class="d-flex misi-item-premium mb-3">
                                                        <div class="misi-number">{{ $index + 1 }}</div>
                                                        <textarea name="misi[]" class="misi-textarea" rows="2" placeholder="Tuliskan misi...">{{ $misi }}</textarea>
                                                        <div class="d-flex align-items-center px-2 border-start">
                                                            <button type="button" class="btn-remove-misi" onclick="this.closest('.misi-item-premium').remove(); updateMisiNumbers();" title="Hapus Misi">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                @empty
                                                    <div class="d-flex misi-item-premium mb-3">
                                                        <div class="misi-number">1</div>
                                                        <textarea name="misi[]" class="misi-textarea" rows="2" placeholder="Masukkan misi pertama..."></textarea>
                                                        <div class="d-flex align-items-center px-2 border-start">
                                                            <button type="button" class="btn-remove-misi" onclick="this.closest('.misi-item-premium').remove(); updateMisiNumbers();">
                                                                <i class="fas fa-trash-alt"></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                                @endforelse
                                            </div>
                                        </div>

                                        <div class="mb-4">
                                            <label class="label-premium">Sejarah Singkat</label>
                                            <textarea name="sejarah" class="form-control input-premium" rows="5" placeholder="Sejarah singkat fakultas/lembaga">{{ $informasi->sejarah }}</textarea>
                                        </div>

                                        <div class="row g-3 mb-4">
                                            <div class="col-md-6">
                                                <label class="label-premium"><i class="fas fa-clock me-1"></i> Jam Operasional</label>
                                                <input type="text" name="jam_operasional" class="form-control input-premium" value="{{ $informasi->jam_operasional }}" placeholder="Contoh: 08:00 - 16:00">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="label-premium"><i class="fas fa-info-circle me-1"></i> Keterangan Jam</label>
                                                <input type="text" name="deskripsi_jam_operasional" class="form-control input-premium" value="{{ $informasi->deskripsi_jam_operasional }}" placeholder="Contoh: Senin - Jumat">
                                            </div>
                                            <div class="col-12">
                                                <label class="label-premium"><i class="fas fa-window-minimize me-1"></i> Jam Singkat (baris atas navbar)</label>
                                                <input type="text" name="jam_singkat" maxlength="60" class="form-control input-premium" value="{{ $informasi->jam_singkat }}" placeholder="Contoh: 07.00 - 16.00 | Senin - Jumat">
                                                <small class="text-muted">Teks pendek di bagian paling atas halaman. Email di baris itu mengikuti kolom Email di bawah.</small>
                                            </div>
                                        </div>

                                        <div class="row g-3 mb-4">
                                            <div class="col-md-12">
                                                <label class="label-premium"><i class="fas fa-map-marker-alt me-1"></i> Alamat Lokasi</label>
                                                <input type="text" name="alamat_lokasi" class="form-control input-premium" value="{{ $informasi->alamat_lokasi }}" placeholder="Alamat lengkap">
                                            </div>
                                            <div class="col-md-12">
                                                <label class="label-premium"><i class="fas fa-link me-1"></i> Link Google Maps</label>
                                                <input type="text" name="link_maps" class="form-control input-premium" value="{{ $informasi->link_maps }}" placeholder="https://goo.gl/maps/...">
                                            </div>
                                        </div>

                                        <div class="row g-3 mb-4">
                                            <div class="col-md-4">
                                                <label class="label-premium"><i class="fas fa-envelope me-1"></i> Email</label>
                                                <input type="email" name="email_kontak" class="form-control input-premium" value="{{ $informasi->email_kontak }}" placeholder="email@domain.com">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="label-premium"><i class="fas fa-phone-alt me-1"></i> Telepon</label>
                                                <input type="text" name="telp_kontak" class="form-control input-premium" value="{{ $informasi->telp_kontak }}" placeholder="0812...">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="label-premium"><i class="fas fa-globe me-1"></i> Website</label>
                                                <input type="text" name="website_kontak" class="form-control input-premium" value="{{ $informasi->website_kontak }}" placeholder="www.domain.com">
                                            </div>
                                        </div>

                                        <div class="pt-3 border-top d-flex justify-content-end">
                                            <button type="submit" class="btn btn-primary rounded-pill px-5 shadow-sm">
                                                <i class="fas fa-save me-2"></i> Simpan Konfigurasi
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Kelola Divisi -->
                        <div class="col-lg-5">
                            <div class="card border-0 shadow-sm rounded-4 h-100">
                                <div class="card-body p-4">
                                    <div class="d-flex justify-content-between align-items-center mb-4">
                                        <h6 class="info-section-title mb-0">
                                            <i><i class="fas fa-sitemap"></i></i>
                                            Divisi
                                        </h6>
                                        <button class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTambahProdi">
                                            <i class="fas fa-plus me-1"></i> Tambah Divisi
                                        </button>
                                    </div>

                                    <div class="prodi-container" style="max-height: 800px; overflow-y: auto; padding-right: 5px;">
                                        @forelse($programStudis as $prodi)
                                            <div class="prodi-list-item">
                                                <div class="prodi-info">
                                                    <span class="prodi-dot" style="background-color: {{ $prodi->warna_dot }};"></span>
                                                    <div>
                                                        <div class="prodi-name">{{ $prodi->nama }}</div>
                                                        <div class="prodi-meta">
                                                            <span class="text-primary fw-bold">{{ $prodi->jenjang ?: 'Divisi' }}</span>
                                                            <span class="mx-2 text-muted">|</span>
                                                            <span>Urutan: {{ $prodi->urutan }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="prodi-status-badge {{ $prodi->aktif ? 'aktif' : 'nonaktif' }}">
                                                        {{ $prodi->aktif ? 'Aktif' : 'Nonaktif' }}
                                                    </span>
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-light rounded-circle" type="button" data-bs-toggle="dropdown">
                                                            <i class="fas fa-ellipsis-v"></i>
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end border-0 shadow-lg">
                                                            <li>
                                                                <a class="dropdown-item btn-edit-prodi" href="#"
                                                                    data-id="{{ $prodi->id }}"
                                                                    data-nama="{{ $prodi->nama }}"
                                                                    data-jenjang="{{ $prodi->jenjang }}"
                                                                    data-warna="{{ $prodi->warna_dot }}"
                                                                    data-urutan="{{ $prodi->urutan }}"
                                                                    data-aktif="{{ $prodi->aktif ? '1' : '0' }}"
                                                                    data-bs-toggle="modal" data-bs-target="#modalEditProdi">
                                                                    <i class="fas fa-edit me-2 text-primary"></i> Edit
                                                                </a>
                                                            </li>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li>
                                                                <form action="{{ route('admin.destroyProdi', $prodi->id) }}" method="POST" class="d-inline">
                                                                    @csrf @method('DELETE')
                                                                    <button type="submit" class="dropdown-item text-danger" onclick="return confirm('Hapus divisi ini?')">
                                                                        <i class="fas fa-trash-alt me-2"></i> Hapus
                                                                    </button>
                                                                </form>
                                                            </li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        @empty
                                            <div class="text-center py-5">
                                                <img src="{{ asset('assets/images/empty-state.png') }}" class="mb-3" style="width: 120px; opacity: 0.5;">
                                                <p class="text-muted">Data divisi belum ditambahkan.</p>
                                            </div>
                                        @endforelse
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB KONFIGURASI LAPORAN --}}
                <div class="tab-pane fade" id="pane-laporan" role="tabpanel">
                    <form action="{{ route('admin.updateKonfigurasiLaporan') }}" method="POST">
                        @csrf @method('PUT')
                        
                        <div class="alert alert-info border-0 shadow-sm rounded-4 mb-4 d-flex align-items-center" style="background: rgba(59, 130, 246, 0.1); color: #1e40af;">
                            <i class="fas fa-info-circle fs-4 me-3"></i>
                            <div>
                                <small>Gunakan placeholder untuk data dinamis: <strong>{sekolah}</strong> untuk nama sekolah, <strong>{tahun}</strong> untuk tahun ajaran, <strong>{tgl_mulai}</strong> dan <strong>{tgl_selesai}</strong> untuk periode magang.</small>
                            </div>
                        </div>

                        <!-- Sub Tabs Navigation (Unified Design) -->
                        <div class="tabs-wrapper mb-4 px-lg-5">
                            <div class="tabs-nav d-flex w-100 gap-2 p-1" style="background: rgba(15, 23, 42, 0.03); border-radius: 16px;" role="tablist">
                                <button class="tab-button active flex-fill justify-content-center" id="sub-rekap-tab" data-bs-toggle="pill" data-bs-target="#sub-rekap" type="button" role="tab" style="border-radius: 12px;">
                                    <i class="fas fa-file-invoice"></i>
                                    <span>Laporan & Absensi</span>
                                </button>
                                <button class="tab-button flex-fill justify-content-center" id="sub-penilaian-tab" data-bs-toggle="pill" data-bs-target="#sub-penilaian" type="button" role="tab" style="border-radius: 12px;">
                                    <i class="fas fa-star"></i>
                                    <span>Penilaian</span>
                                </button>
                                <button class="tab-button flex-fill justify-content-center" id="sub-sertifikat-tab" data-bs-toggle="pill" data-bs-target="#sub-sertifikat" type="button" role="tab" style="border-radius: 12px;">
                                    <i class="fas fa-certificate"></i>
                                    <span>Sertifikat Magang</span>
                                </button>
                            </div>
                        </div>

                        <div class="tab-content border-0" id="laporanSubTabsContent">
                            <!-- TAB 1: LAPORAN & ABSENSI -->
                            <div class="tab-pane fade show active" id="sub-rekap" role="tabpanel">
                                <div class="row g-4">
                                    @foreach($laporans as $index => $lap)
                                        @if(in_array($lap->tipe_laporan, ['absensi_individu', 'absensi_kelompok', 'kegiatan_mingguan']))
                                            <div class="col-lg-6">
                                                @include('admin.partials.card_laporan', ['index' => $index, 'lap' => $lap])
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            <!-- TAB 2: PENILAIAN -->
                            <div class="tab-pane fade" id="sub-penilaian" role="tabpanel">
                                <div class="row g-4">
                                    @foreach($laporans as $index => $lap)
                                        @if(in_array($lap->tipe_laporan, ['penilaian_guru', 'penilaian_pembimbing']))
                                            <div class="col-lg-6">
                                                @include('admin.partials.card_laporan', ['index' => $index, 'lap' => $lap])
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            <!-- TAB 3: SERTIFIKAT -->
                            <div class="tab-pane fade" id="sub-sertifikat" role="tabpanel">
                                {{-- Selalu tampil (tidak bergantung pada baris konfigurasi laporan) --}}
                                <div class="card border-0 shadow-sm rounded-4 mb-3">
                                    <div class="card-body p-4 d-flex flex-wrap align-items-center gap-3">
                                        <div class="icon-box-premium" style="background: rgba(13, 110, 253, 0.08); width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; border-radius: 12px; color: #0d6efd;">
                                            <i class="fas fa-file-image"></i>
                                        </div>
                                        <div class="me-auto">
                                            <h6 class="fw-bold mb-0">Template Sertifikat</h6>
                                            <small class="text-muted">Ganti gambar latar sertifikat (logo, bingkai, hiasan). Tulisannya diatur pada kartu di bawah.</small>
                                        </div>
                                        <a href="{{ route('admin.templateSertifikat') }}" class="btn btn-primary btn-sm rounded-pill px-3">
                                            <i class="fas fa-upload me-1"></i> Upload Template Sertifikat
                                        </a>
                                    </div>
                                </div>
                                @foreach($laporans as $index => $lap)
                                    @if($lap->tipe_laporan == 'sertifikat')
                                        <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                                            <div class="card-header bg-white border-0 pt-4 px-4 pb-0">
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="icon-box-premium" style="background: rgba(15, 23, 42, 0.05); width: 45px; height: 45px; display: flex; align-items: center; justify-content: center; border-radius: 12px; color: #1e40af;">
                                                        <i class="fas fa-certificate"></i>
                                                    </div>
                                                    <div>
                                                        <h6 class="fw-bold mb-0">Konfigurasi Sertifikat Magang</h6>
                                                        <small class="text-muted">Semua tulisan yang tercetak di sertifikat</small>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="card-body p-4">
                                                <input type="hidden" name="konfigurasi[{{ $index }}][id]" value="{{ $lap->id }}">

                                                <div class="alert alert-info small">
                                                    <i class="fas fa-info-circle me-1"></i>
                                                    Tulisan di bawah ini dicetak di atas latar bawaan maupun latar yang diunggah.
                                                    Nama peserta dan tanggal magang terisi otomatis. Klik <strong>Simpan Perubahan</strong> untuk melihat hasilnya.
                                                </div>
                                                
                                                <div class="row g-4">
                                                    <div class="col-md-7">
                                                        <div class="mb-3">
                                                            <label class="label-premium">Judul Sertifikat</label>
                                                            <input type="text" name="konfigurasi[{{ $index }}][header_1]" class="form-control input-premium" maxlength="255" value="{{ $lap->header_1 }}" placeholder="Contoh: SERTIFIKAT">
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="label-premium">Sub-judul</label>
                                                            <input type="text" name="konfigurasi[{{ $index }}][header_2]" class="form-control input-premium" maxlength="255" value="{{ $lap->header_2 }}" placeholder="Contoh: Diberikan kepada">
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="label-premium">Kalimat Isi</label>
                                                            <textarea name="konfigurasi[{{ $index }}][template_isi]" class="form-control input-premium" rows="4" maxlength="500">{{ $lap->template_isi }}</textarea>
                                                            <small class="text-muted mt-1 d-block">
                                                                Tekan Enter untuk baris baru. Bisa memakai:
                                                                @foreach (\App\Models\TemplateSertifikat::PENANDA as $penanda => $arti)<code title="{{ $arti }}">{{ $penanda }}</code> @endforeach
                                                            </small>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="label-premium">Nilai / Predikat Kelulusan</label>
                                                            <select name="konfigurasi[{{ $index }}][predikat_nilai]" class="form-select input-premium">
                                                                <option value="">-- Pilih Nilai / Predikat --</option>
                                                                <option value="A — Sangat Baik" {{ ($lap->predikat_nilai == 'A — Sangat Baik') ? 'selected' : '' }}>A — Sangat Baik</option>
                                                                <option value="B — Baik" {{ ($lap->predikat_nilai == 'B — Baik') ? 'selected' : '' }}>B — Baik</option>
                                                                <option value="C — Cukup" {{ ($lap->predikat_nilai == 'C — Cukup') ? 'selected' : '' }}>C — Cukup</option>
                                                                <option value="D — Kurang" {{ ($lap->predikat_nilai == 'D — Kurang') ? 'selected' : '' }}>D — Kurang</option>
                                                            </select>
                                                            <small class="text-muted mt-1 d-block">
                                                                Dipakai untuk peserta yang belum diberi predikat oleh pembimbing.
                                                            </small>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-5">
                                                        <div class="card bg-light border-0 rounded-4 p-3">
                                                            <h6 class="fw-bold mb-3">Tanda Tangan (Footer)</h6>
                                                            <div class="mb-2">
                                                                <label class="small fw-semibold text-muted">Jabatan Penyetuju</label>
                                                                <input type="text" name="konfigurasi[{{ $index }}][header_3]" class="form-control form-control-sm" value="{{ $lap->header_3 }}" placeholder="Contoh: Kepala,">
                                                            </div>
                                                            <div class="mb-2">
                                                                <label class="small fw-semibold text-muted">Nama Penandatangan</label>
                                                                <input type="text" name="konfigurasi[{{ $index }}][header_4]" class="form-control form-control-sm" value="{{ $lap->header_4 }}" placeholder="Nama lengkap dan gelar">
                                                            </div>
                                                            <div class="mb-0">
                                                                <label class="small fw-semibold text-muted">NIP (boleh kosong)</label>
                                                                <input type="text" name="konfigurasi[{{ $index }}][header_5]" class="form-control form-control-sm" value="{{ $lap->header_5 }}" placeholder="Contoh: NIP. 1974...">
                                                            </div>
                                                        </div>

                                                    </div>
                                                </div>
                                            </div>

                                                <div class="mt-4 pt-4 border-top">
                                                    <h6 class="fw-bold mb-3 text-primary"><i class="fas fa-eye me-2"></i> Real-time Preview</h6>
                                                    <div class="bg-light rounded-4 p-1 shadow-sm" style="height: 500px; border: 1px solid #e2e8f0; overflow: hidden;">
                                                        <iframe src="{{ route('admin.konfigurasiLaporan.previewSertifikat') }}#toolbar=0" width="100%" height="100%" style="border: none; border-radius: 12px; background: #fff;"></iframe>
                                                    </div>
                                                    <div class="mt-2 d-flex align-items-center gap-2 text-muted small">
                                                        <div class="spinner-grow spinner-grow-sm text-primary" role="status" style="width: 10px; height: 10px;"></div>
                                                        <span>Preview akan diperbarui otomatis setelah Anda menekan <strong>Simpan Perubahan</strong>.</span>
                                                    </div>
                                            </div>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        <div class="mt-5 pt-3 border-top d-flex justify-content-end mb-5">
                            <button type="submit" class="btn btn-primary rounded-pill px-5 shadow-sm py-2">
                                <i class="fas fa-save me-2"></i> Simpan Perubahan Konfigurasi
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- MODALS --}}
    <!-- Modal Tambah Divisi -->
    <div class="modal fade" id="modalTambahProdi" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Tambah Divisi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('admin.storeProdi') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Divisi</label>
                            <input type="text" name="nama" class="form-control rounded-3" placeholder="Contoh: Integrasi Pengolahan dan Diseminasi Statistik" required>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Kode / Singkatan</label>
                                <input type="text" name="jenjang" class="form-control rounded-3" placeholder="Contoh: IPDS">
                                <small class="text-muted">Singkatan divisi (opsional)</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Warna Label</label>
                                <input type="color" name="warna_dot" class="form-control rounded-3 form-control-color w-100" value="#4e73df" required>
                            </div>
                        </div>
                        <div class="mb-0">
                            <label class="form-label fw-semibold">Urutan</label>
                            <input type="number" name="urutan" class="form-control rounded-3" value="0">
                            <small class="text-muted">Semakin kecil, semakin atas.</small>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Divisi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Edit Divisi -->
    <div class="modal fade" id="modalEditProdi" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Edit Divisi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formEditProdi" method="POST">
                    @csrf @method('PUT')
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Nama Divisi</label>
                            <input type="text" name="nama" id="edit_prodi_nama" class="form-control rounded-3" required>
                        </div>
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Kode / Singkatan</label>
                                <input type="text" name="jenjang" id="edit_prodi_jenjang" class="form-control rounded-3">
                                <small class="text-muted">Singkatan divisi (opsional)</small>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Warna Label</label>
                                <input type="color" name="warna_dot" id="edit_prodi_warna" class="form-control rounded-3 form-control-color w-100" required>
                            </div>
                        </div>
                        <div class="row mb-0">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Urutan</label>
                                <input type="number" name="urutan" id="edit_prodi_urutan" class="form-control rounded-3" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Status</label>
                                <select name="aktif" id="edit_prodi_aktif" class="form-select rounded-3">
                                    <option value="1">Aktif</option>
                                    <option value="0">Nonaktif</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Update Divisi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('assets/js/admin/masterData.js') }}"></script>
    @endpush
@endsection
