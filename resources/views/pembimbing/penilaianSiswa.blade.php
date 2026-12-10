@extends('layouts.nav.pembimbing')

@section('title', 'Evaluasi & Penilaian - SIM Magang')
@section('body-class', 'dashboard-page pembimbing-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/dosen/penilaianSiswa-dosen.css') }}?v={{ filemtime(public_path('assets/css/dosen/penilaianSiswa-dosen.css')) }}">
@endpush

@section('body')
    <div class="page-wrapper">
        <div class="page-header">
            <div class="header-text">
                <h3 class="page-title">Evaluasi & Penilaian Siswa</h3>
                <p class="page-subtitle">Kelola dan berikan evaluasi berkala untuk siswa bimbingan Anda.</p>
            </div>
            {{-- Search Bar --}}
            <div class="search-section">
            <form id="searchForm" class="search-form">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="text" id="searchInput" class="form-control border-start-0 ps-0" 
                        placeholder="Cari nama siswa atau NISN..." value="{{ $search ?? '' }}" autocomplete="off">
                </div>
            </form>
            </div>
            @if(isset($siswa))
                <a href="{{ route('pembimbing.evaluasi') }}" class="btn-action btn-back">
                    <i class="fas fa-arrow-left"></i> Kembali ke Daftar
                </a>
            @endif
        </div>

        @if($errors->any())
            <div class="alert alert-danger" role="alert">
                @foreach($errors->all() as $pesan)
                    <div>{{ $pesan }}</div>
                @endforeach
            </div>
        @endif

        @if(session('success'))
            <div class="ui-alert ui-alert-success">
                <i class="fas fa-check-circle"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="ui-alert ui-alert-danger alert-danger alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @if(isset($siswasPending) && isset($siswasDone))
            @php
                $curTab = $activeTab ?? 'pending';
                $laporanList = $laporanAkhirs ?? collect();
                $jmlLaporanPending = $pendingLaporanCount ?? 0;
            @endphp

            {{-- Tab Navigasi --}}
            <div class="tabs-wrapper mb-4">
                <div class="tabs-nav" role="tablist">
                    <button class="tab-button {{ $curTab === 'pending' ? 'active' : '' }}" id="pending-tab" data-bs-toggle="pill" data-bs-target="#pending"
                        type="button" role="tab">
                        <i class="fas fa-hourglass-half"></i>
                        <span>Menunggu Penilaian ({{ $siswasPending->count() }})</span>
                    </button>
                    <button class="tab-button {{ $curTab === 'laporan' ? 'active' : '' }}" id="laporan-tab" data-bs-toggle="pill" data-bs-target="#laporan"
                        type="button" role="tab">
                        <i class="fas fa-file-pdf"></i>
                        <span>Laporan Akhir ({{ $jmlLaporanPending }})</span>
                    </button>
                    <button class="tab-button {{ $curTab === 'history' ? 'active' : '' }}" id="history-tab" data-bs-toggle="pill" data-bs-target="#history"
                        type="button" role="tab">
                        <i class="fas fa-check-double"></i>
                        <span>Riwayat Penilaian ({{ $siswasDone->count() }}{{ isset($periodeId) && $periodeId ? ' • filtered' : '' }})</span>
                    </button>
                    <button class="tab-button {{ $curTab === 'kriteria' ? 'active' : '' }}" id="kriteria-tab" data-bs-toggle="pill" data-bs-target="#kriteria"
                        type="button" role="tab">
                        <i class="fas fa-sliders-h"></i>
                        <span>Kategori Penilaian</span>
                    </button>
                </div>
            </div>

            <div class="tab-content">
                {{-- Tab Menunggu Penilaian --}}
                <div class="tab-pane fade {{ $curTab === 'pending' ? 'show active' : '' }}" id="pending" role="tabpanel">
                    <div class="ui-card">
                        <div class="table-wrapper">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Nama Siswa</th>
                                        <th>NISN</th>
                                        <th>Instansi</th>
                                        <th>Laporan Akhir</th>
                                        <th>Status</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($siswasPending as $s)
                                        @php $lapStatus = $s->laporanAkhir?->status; @endphp
                                        <tr>
                                            <td><strong>{{ $s->nama }}</strong></td>
                                            <td>{{ $s->nisn }}</td>
                                            <td>{{ $s->perusahaan }}</td>
                                            <td>
                                                @if($lapStatus === 'approved')
                                                    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">Disetujui</span>
                                                @elseif($lapStatus === 'pending')
                                                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-1">Pending</span>
                                                @elseif($lapStatus === 'rejected')
                                                    <span class="badge bg-danger-subtle text-danger rounded-pill px-2 py-1">Perlu Revisi</span>
                                                @else
                                                    <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1">Belum Upload</span>
                                                @endif
                                            </td>
                                            <td><span class="badge-status status-pending">Belum Dinilai</span></td>
                                            <td class="text-end">
                                                <a href="{{ route('pembimbing.evaluasi.input', $s->nisn) }}" class="btn-action btn-primary">
                                                    <i class="fas fa-edit"></i> Input Nilai
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="empty-state">
                                                <i class="fas fa-clipboard-check mb-3 fa-3x text-muted"></i>
                                                <p>Tidak ada siswa yang menunggu penilaian.</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                    <tr id="noResultsPending" style="display: none;">
                                        <td colspan="6" class="empty-state text-center py-4 text-muted">
                                            Tidak ada siswa yang cocok dengan pencarian di tab ini.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Tab Pemeriksaan Laporan Akhir --}}
                <div class="tab-pane fade {{ $curTab === 'laporan' ? 'show active' : '' }}" id="laporan" role="tabpanel">
                    <div class="ui-card mb-3 p-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h6 class="fw-bold mb-0 text-dark">
                                <i class="fas fa-file-alt text-primary me-2"></i>Pemeriksaan Laporan Akhir Siswa
                            </h6>
                            <small class="text-muted">Periksa berkas laporan akhir sebelum melakukan Penilaian Akhir Magang &amp; penerbitan sertifikat.</small>
                        </div>
                        <form action="{{ route('pembimbing.evaluasi') }}" method="GET" class="d-flex align-items-center gap-2">
                            <input type="hidden" name="tab" value="laporan">
                            <select name="status_laporan" class="form-select form-select-sm rounded-pill px-3" onchange="this.form.submit()">
                                <option value="semua" {{ ($statusLaporan ?? 'semua') === 'semua' ? 'selected' : '' }}>Semua Status</option>
                                <option value="pending" {{ ($statusLaporan ?? '') === 'pending' ? 'selected' : '' }}>Menunggu Pemeriksaan</option>
                                <option value="approved" {{ ($statusLaporan ?? '') === 'approved' ? 'selected' : '' }}>Disetujui</option>
                                <option value="rejected" {{ ($statusLaporan ?? '') === 'rejected' ? 'selected' : '' }}>Perlu Revisi</option>
                            </select>
                        </form>
                    </div>

                    <div class="ui-card">
                        <div class="table-wrapper">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Nama Siswa</th>
                                        <th>NISN</th>
                                        <th>Berkas Laporan</th>
                                        <th>Status</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($laporanList as $lap)
                                        <tr>
                                            <td>
                                                <strong>{{ $lap->siswa->nama ?? '-' }}</strong>
                                                <div class="text-muted small">
                                                    Diunggah: {{ $lap->created_at ? $lap->created_at->translatedFormat('d M Y, H:i') : '-' }}
                                                </div>
                                            </td>
                                            <td>{{ $lap->nisn }}</td>
                                            <td>
                                                <div class="small fw-semibold text-dark">{{ basename($lap->file) }}</div>
                                                <a href="{{ route('pembimbing.laporanAkhir.preview', $lap->id_laporan) }}" target="_blank" class="small text-primary fw-bold text-decoration-none">
                                                    <i class="fas fa-eye me-1"></i> Lihat / Unduh File
                                                </a>
                                            </td>
                                            <td>
                                                @if($lap->status === 'pending')
                                                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-1 fw-bold">
                                                        <i class="fas fa-hourglass-half me-1"></i> Pending
                                                    </span>
                                                @elseif($lap->status === 'approved')
                                                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1 fw-bold">
                                                        <i class="fas fa-check-circle me-1"></i> Disetujui
                                                    </span>
                                                @else
                                                    <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1 fw-bold">
                                                        <i class="fas fa-times-circle me-1"></i> Perlu Revisi
                                                    </span>
                                                @endif

                                                @if($lap->catatan)
                                                    <div class="small text-dark mt-1">Catatan: {{ $lap->catatan }}</div>
                                                @endif
                                                @if($lap->diperiksa_pada)
                                                    <div class="small text-muted mt-1">
                                                        oleh {{ $lap->pemeriksa?->nama ?? 'Pembimbing' }} · {{ $lap->diperiksa_pada->translatedFormat('d M, H:i') }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="col-aksi">
                                                <div class="table-aksi-flex justify-content-end">
                                                    @if($lap->status !== 'approved')
                                                        <form action="{{ route('pembimbing.laporanAkhir.verifikasi', $lap->id_laporan) }}" method="POST" class="d-inline">
                                                            @csrf
                                                            <input type="hidden" name="action" value="approve">
                                                            <input type="hidden" name="status_laporan" value="{{ $statusLaporan ?? 'semua' }}">
                                                            <button type="submit" class="btn-action btn-success" title="Setujui Laporan Akhir"
                                                                onclick="return confirm('Setujui Laporan Akhir siswa ini?')">
                                                                <i class="fas fa-check"></i> Setujui
                                                            </button>
                                                        </form>

                                                        <form action="{{ route('pembimbing.laporanAkhir.verifikasi', $lap->id_laporan) }}" method="POST" class="d-inline">
                                                            @csrf
                                                            <input type="hidden" name="action" value="reject">
                                                            <input type="hidden" name="status_laporan" value="{{ $statusLaporan ?? 'semua' }}">
                                                            <input type="hidden" name="catatan" value="">
                                                            <button type="submit" class="btn-action btn-danger" title="Minta Revisi (alasan wajib diisi)"
                                                                onclick="var c = prompt('Catatan revisi laporan (wajib diisi, akan dilihat siswa):'); if (!c || !c.trim()) { return false; } this.form.catatan.value = c.trim(); return true;">
                                                                <i class="fas fa-times"></i> Revisi
                                                            </button>
                                                        </form>
                                                    @else
                                                        <span class="text-muted small fw-semibold">
                                                            <i class="fas fa-check-double text-success me-1"></i> Selesai
                                                        </span>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="empty-state">
                                                <i class="fas fa-file-alt mb-3 fa-3x text-muted"></i>
                                                <p>Belum ada Laporan Akhir dengan filter status yang dipilih.</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                    <tr id="noResultsLaporan" style="display: none;">
                                        <td colspan="5" class="empty-state text-center py-4 text-muted">
                                            Tidak ada laporan siswa yang cocok dengan pencarian di tab ini.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Tab Riwayat Penilaian --}}
                <div class="tab-pane fade {{ $curTab === 'history' ? 'show active' : '' }}" id="history" role="tabpanel">
                    <div class="ui-card">
                        <div class="table-wrapper">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Nama Siswa</th>
                                        <th>NISN</th>
                                        <th>Rata-rata</th>
                                        <th>Status</th>
                                        <th class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($siswasDone as $s)
                                        @php
                                            $p = $s->penilaians->where('pemberi_nilai', 'Dosen Pembimbing')->first();
                                            
                                            $cumulative = $p ? \App\Models\Penilaian::hitungKumulatif($p->penilaianDetails) : 0;
                                        @endphp
                                        <tr>
                                            <td><strong>{{ $s->nama }}</strong></td>
                                            <td>{{ $s->nisn }}</td>
                                            <td><span class="fw-bold text-primary">{{ number_format($cumulative, 1) }}</span></td>
                                            <td><span class="badge-status status-done">Sudah Dinilai</span></td>
                                            <td class="col-aksi">
                                                <div class="table-aksi-flex">
                                                    <a href="{{ route('pembimbing.evaluasi.input', $s->nisn) }}" class="btn-action btn-primary">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <button type="button" class="btn-action btn-success btn-preview-pdf"
                                                        data-url="{{ route('pembimbing.laporan.cetak', $s->nisn) }}">
                                                        <i class="fas fa-print"></i> Cetak
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="empty-state">
                                                <i class="fas fa-history mb-3 fa-3x text-muted"></i>
                                                <p>Belum ada riwayat penilaian.</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                    <tr id="noResultsHistory" style="display: none;">
                                        <td colspan="5" class="empty-state text-center py-4 text-muted">
                                            Tidak ada data yang cocok dengan pencarian di tab ini.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                {{-- Tab Kriteria Penilaian --}}
                <div class="tab-pane fade {{ $curTab === 'kriteria' ? 'show active' : '' }}" id="kriteria" role="tabpanel">
                    <div class="kriteria-header">
                        <div>
                            <h4 class="kriteria-title"><i class="fas fa-sliders-h"></i> Pengaturan Kriteria Penilaian</h4>
                            <p class="kriteria-subtitle">Sesuaikan kriteria penilaian. Semua perubahan akan langsung diterapkan pada form penilaian siswa.</p>
                        </div>
                        <button class="btn-action btn-primary" data-bs-toggle="modal" data-bs-target="#addCriteriaModal">
                            <i class="fas fa-plus"></i> Tambah Kriteria
                        </button>
                    </div>

                    <div class="ui-card">
                        <div class="table-wrapper">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th width="80">Urutan</th>
                                        <th>Nama Kriteria</th>
                                        <th width="200">Kategori</th>
                                        <th width="150" class="text-end">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($kriteriaKustom as $k)
                                        <tr>
                                            <td class="col-urutan"><span class="fw-bold text-muted">#{{ $k->urutan }}</span></td>
                                            <td class="fw-semibold">{{ $k->nama_kriteria }}</td>
                                            <td>
                                                @if($k->tipe == 'sikap_kerja')
                                                    <span class="badge-type-1"><i class="fas fa-user-check me-1"></i> Sikap Kerja</span>
                                                @else
                                                    <span class="badge-type-2"><i class="fas fa-tools me-1"></i> Kompetensi</span>
                                                @endif
                                            </td>
                                            <td class="col-aksi">
                                                <button class="btn btn-sm btn-outline-primary btn-table-action" data-bs-toggle="modal" data-bs-target="#editCriteriaModal"
                                                        data-id="{{ $k->id_kriteria }}"
                                                        data-nama="{{ $k->nama_kriteria }}"
                                                        data-tipe="{{ $k->tipe }}"
                                                        data-urutan="{{ $k->urutan }}"
                                                        onclick="setupEditCriteria(this)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form action="{{ route('pembimbing.kriteria.destroy', $k->id_kriteria) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Hapus kriteria ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger btn-table-action">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        @elseif(isset($siswa))
            {{-- INPUT MODE --}}
            <div class="ui-card">
                <div class="card-header">
                    <h4 class="card-title">Form Penilaian Siswa</h4>
                    <p class="card-description">Nama: <strong>{{ $siswa->nama }}</strong> | NISN: <strong>{{ $siswa->nisn }}</strong></p>
                </div>

                @php
                    $lapSiswa = $siswa->laporanAkhir;
                    $lapApproved = $lapSiswa && $lapSiswa->status === 'approved';
                @endphp
                @if($lapApproved)
                    <div class="alert alert-success border-0 rounded-4 d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                        <div>
                            <i class="fas fa-check-circle me-2"></i>
                            <strong>Laporan Akhir Disetujui:</strong> Siswa memenuhi syarat untuk disimpan <em>Penilaian Akhir Magang</em> dan penerbitan sertifikat.
                        </div>
                    </div>
                @else
                    <div class="alert alert-warning border-0 rounded-4 d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                        <div>
                            <i class="fas fa-exclamation-circle me-2"></i>
                            <strong>Status Laporan Akhir:</strong>
                            @if(!$lapSiswa)
                                Siswa belum mengunggah Laporan Akhir Magang.
                            @elseif($lapSiswa->status === 'rejected')
                                Laporan Akhir masih berstatus <strong>Perlu Revisi</strong>.
                            @else
                                Laporan Akhir masih berstatus <strong>Menunggu Pemeriksaan (Pending)</strong>.
                            @endif
                            <div class="small text-muted mt-1">
                                <em>Penilaian Akhir Magang</em> &amp; sertifikat baru dapat diproses setelah Laporan Akhir disetujui (evaluasi bulanan tetap bisa diisi).
                            </div>
                        </div>
                        <a href="{{ route('pembimbing.pengajuan', ['tab' => 'laporan', 'status_laporan' => 'pending']) }}" class="btn btn-sm btn-warning fw-bold rounded-pill px-3">
                            <i class="fas fa-tasks me-1"></i> Proses di Menu Persetujuan
                        </a>
                    </div>
                @endif

                <form action="{{ route('pembimbing.evaluasi.store') }}" method="POST">
                    @csrf
                    <input type="hidden" name="nisn" value="{{ $siswa->nisn }}">
                    
                    <div class="form-group mb-4">
                        <label class="form-label">Kategori Penilaian</label>
                        <select name="kategori" id="kategoriPenilaian" class="form-control" required>
                            @foreach(\App\Models\Penilaian::KATEGORI as $kategori)
                                <option value="{{ $kategori }}" {{ old('kategori', $penilaian?->kategori) === $kategori ? 'selected' : '' }}>{{ $kategori }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group mb-4" id="blokPredikat" data-kategori-akhir="{{ \App\Models\Penilaian::KATEGORI_AKHIR }}">
                        <label class="form-label">Predikat Sertifikat</label>
                        <select name="predikat_nilai" id="predikatNilai" class="form-control" required>
                            <option value="">-- Pilih Predikat --</option>
                            @foreach(\App\Models\Penilaian::PREDIKAT as $predikat => $rentang)
                                <option value="{{ $predikat }}" {{ old('predikat_nilai', $siswa->predikat_nilai) === $predikat ? 'selected' : '' }}>{{ $predikat }} ({{ $rentang }})</option>
                            @endforeach
                        </select>
                        <small class="text-muted d-block mt-1">Tercetak di sertifikat. Sertifikat baru bisa diunduh setelah Penilaian Akhir Magang disimpan.</small>
                    </div>

                    <div class="criteria-section mb-4">
                        <h5 class="section-title">I. SIKAP KERJA</h5>
                        <div class="form-grid">
                            @foreach($kriteria->where('tipe', 'sikap_kerja') as $k)
                                @php
                                    $score = $penilaian ? $penilaian->penilaianDetails->where('id_kriteria', $k->id_kriteria)->first()->skor ?? '' : '';
                                @endphp
                                <div class="form-group">
                                    <label class="form-label">{{ $k->nama_kriteria }} (0-100)</label>
                                    <input type="number" name="scores[{{ $k->id_kriteria }}]" class="form-control" min="0" max="100" 
                                        value="{{ old('scores.'.$k->id_kriteria, $score) }}" required>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="criteria-section mb-4">
                        <h5 class="section-title">II. KOMPETENSI KEAHLIAN</h5>
                        <div class="form-grid">
                            @foreach($kriteria->where('tipe', 'kompetensi_keahlian') as $k)
                                @php
                                    $score = $penilaian ? $penilaian->penilaianDetails->where('id_kriteria', $k->id_kriteria)->first()->skor ?? '' : '';
                                @endphp
                                <div class="form-group">
                                    <label class="form-label">{{ $k->nama_kriteria }} (0-100)</label>
                                    <input type="number" name="scores[{{ $k->id_kriteria }}]" class="form-control" min="0" max="100" 
                                        value="{{ old('scores.'.$k->id_kriteria, $score) }}" required>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group full-width mb-4">
                            <label class="form-label">Ekspektasi & Catatan</label>
                            <textarea name="komentar" class="form-control" rows="4" placeholder="Masukkan catatan atau ekspektasi untuk siswa...">{{ old('komentar', $penilaian ? $penilaian->komentar : '') }}</textarea>
                        </div>

                        <div class="col-md-6 form-group full-width mb-4">
                            <label class="form-label">Saran Pengembangan</label>
                            <textarea name="saran" class="form-control" rows="4" placeholder="Masukkan saran pengembangan untuk siswa...">{{ old('saran', $penilaian ? $penilaian->saran : '') }}</textarea>
                        </div>
                    </div>

                    <div class="form-actions mb-4">
                        <button type="submit" class="btn-action btn-primary" style="padding: 0.75rem 2rem; font-size: 1rem;">
                            <i class="fas fa-save"></i> Simpan Penilaian
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>

    <!-- Modal Tambah Kriteria -->
    <div class="modal fade" id="addCriteriaModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content custom-modal-content">
                <div class="modal-header custom-modal-header">
                    <h5 class="modal-title custom-modal-title">Tambah Kriteria Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body custom-modal-body">
                    <form action="{{ route('pembimbing.kriteria.store') }}" method="POST">
                        @csrf
                        <div class="custom-form-group">
                            <label class="custom-form-label">Nama Kriteria</label>
                            <input type="text" name="nama_kriteria" class="form-control" placeholder="Contoh: Kejujuran" required>
                        </div>
                        <div class="custom-form-group">
                            <label class="custom-form-label">Tipe Kategori</label>
                            <select name="tipe" class="form-control" required>
                                <option value="sikap_kerja">Sikap Kerja</option>
                                <option value="kompetensi_keahlian">Kompetensi Keahlian</option>
                            </select>
                        </div>
                        <div class="custom-form-group-last">
                            <label class="custom-form-label">Urutan Tampil</label>
                            <input type="number" name="urutan" class="form-control" value="0">
                        </div>
                        <div class="custom-modal-actions">
                            <button type="button" class="btn-modal btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn-modal btn-primary">Simpan Kriteria</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Edit Kriteria -->
    <div class="modal fade" id="editCriteriaModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content custom-modal-content">
                <div class="modal-header custom-modal-header">
                    <h5 class="modal-title custom-modal-title">Edit Kriteria</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body custom-modal-body">
                    <form id="formEditKriteria" method="POST">
                        @csrf @method('PUT')
                        <div class="custom-form-group">
                            <label class="custom-form-label">Nama Kriteria</label>
                            <input type="text" name="nama_kriteria" id="edit_nama" class="form-control" required>
                        </div>
                        <div class="custom-form-group">
                            <label class="custom-form-label">Tipe Kategori</label>
                            <select name="tipe" id="edit_tipe" class="form-control" required>
                                <option value="sikap_kerja">Sikap Kerja</option>
                                <option value="kompetensi_keahlian">Kompetensi Keahlian</option>
                            </select>
                        </div>
                        <div class="custom-form-group-last">
                            <label class="custom-form-label">Urutan Tampil</label>
                            <input type="number" name="urutan" id="edit_urutan" class="form-control">
                        </div>
                        <div class="custom-modal-actions">
                            <button type="button" class="btn-modal btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn-modal btn-primary">Update Kriteria</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Preview PDF (Standard Premium) --}}
    <div class="modal fade preview-pdf-modal" id="previewPdfModal" tabindex="-1" aria-hidden="true" style="z-index: 2000;">
        <div class="modal-dialog modal-pdf-viewer modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
                <div class="pdf-viewer-header">
                    <div class="pdf-viewer-title">
                        <div class="pdf-icon-wrapper">
                            <i class="fas fa-file-pdf"></i>
                        </div>
                        <h6 class="modal-title" style="color: white !important; margin: 0;">Preview Penilaian</h6>
                    </div>

                    <div class="pdf-viewer-actions">
                        <div class="pdf-desktop-actions">
                            <a id="downloadPdfBtn" href="#" class="btn-pdf-action" title="Unduh File" download>
                                <i class="fas fa-download"></i> <span>Unduh Penilaian</span>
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
                                <img src="{{ asset('images/loogo.png') }}" alt="BPS">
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

    @push('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
        <script src="{{ asset('assets/js/pembimbing/penilaian.js') }}"></script>
    @endpush
@endsection
