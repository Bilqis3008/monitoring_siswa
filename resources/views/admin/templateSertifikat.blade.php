@extends('layouts.nav.admin')

@section('title', 'Template Sertifikat - Monitoring Siswa')
@section('body-class', 'dashboard-page admin-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/siswa/izin.css') }}">
    <style>
        .sert-preview { position: relative; width: 100%; background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden; }
        .sert-preview img { display: block; width: 100%; height: auto; }
        .sert-teks { position: absolute; text-align: center; line-height: 1.15; white-space: pre-wrap; overflow-wrap: anywhere; }
        .sert-kolom { border: 1px solid #e2e8f0; border-radius: 12px; padding: .85rem; margin-bottom: .85rem; }
        .sert-kolom.nonaktif .sert-isi { opacity: .45; }
        .sert-kolom label.small { margin-bottom: .15rem; }
    </style>
@endpush

@section('body')
<div class="izin-wrapper">
    <div class="izin-header">
        <div>
            <h3 class="izin-title">Template Sertifikat</h3>
            <p class="izin-subtitle">Unggah template sertifikat tanpa nama. Nama peserta, predikat, dan nilai dari pembimbing ditempel otomatis di posisi yang kamu atur.</p>
        </div>
        @if ($template)
            <a href="{{ route('admin.templateSertifikat.pratinjau') }}" target="_blank" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-file-pdf me-1"></i> Pratinjau PDF
            </a>
        @endif
    </div>

    @if (session('success'))
        <div class="alert alert-success d-flex align-items-center gap-2"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger d-flex align-items-center gap-2"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif

    {{-- Unggah / ganti template --}}
    <div class="izin-card mb-3">
        <h5 class="izin-card__title">{{ $template ? 'Ganti Template' : 'Unggah Template' }}</h5>
        <form method="POST" action="{{ route('admin.templateSertifikat.unggah') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-8">
                <input type="file" name="template" class="form-control" accept=".png,.jpg,.jpeg" required aria-label="File template sertifikat">
                <div class="form-text">
                    PNG atau JPG, maksimal 8 MB, berbentuk A4 (mis. 3508×2480 px mendatar atau 2480×3508 px tegak).
                    Gambar tidak boleh berisi nama peserta.
                </div>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-upload me-1"></i> {{ $template ? 'Ganti Template' : 'Unggah' }}</button>
            </div>
        </form>
        @if ($template)
            <div class="small text-muted mt-2">
                Template saat ini: <strong>{{ $template->nama_asli }}</strong> ({{ $template->lebar_px }}×{{ $template->tinggi_px }} px,
                {{ $template->isPotret() ? 'tegak' : 'mendatar' }}), diperbarui {{ $template->updated_at->translatedFormat('d M Y H:i') }}.
            </div>
        @else
            <div class="alert alert-info small mt-3 mb-0">
                Belum ada template. Selama belum diunggah, sertifikat memakai tampilan bawaan lama.
            </div>
        @endif
    </div>

    @if ($template)
        @php [$lebarPt, $tinggiPt] = $template->ukuranHalamanPt(); @endphp
        <form method="POST" action="{{ route('admin.templateSertifikat.simpan') }}" id="formKolom">
            @csrf
            @method('PUT')
            <div class="row g-3">
                {{-- Pratinjau langsung --}}
                <div class="col-lg-7">
                    <div class="izin-card">
                        <h5 class="izin-card__title">Pratinjau (data contoh)</h5>
                        <div class="sert-preview" id="sertPreview" data-lebar-pt="{{ $lebarPt }}">
                            <img src="{{ route('admin.templateSertifikat.gambar') }}?v={{ $template->updated_at->timestamp }}" alt="Template sertifikat">
                            @foreach ($kolom as $kunci => $k)
                                <div class="sert-teks" data-kolom="{{ $kunci }}"></div>
                            @endforeach
                        </div>
                        <div class="small text-muted mt-2">Pratinjau ini hampir sama dengan hasil PDF. Cek hasil sebenarnya lewat tombol "Pratinjau PDF" setelah menyimpan.</div>
                    </div>
                </div>

                {{-- Pengaturan tulisan --}}
                <div class="col-lg-5">
                    <div class="izin-card">
                        <h5 class="izin-card__title">Pengaturan Tulisan</h5>
                        <p class="small text-muted">
                            Posisi dalam persen halaman: <strong>Kiri-kanan</strong> = titik tengah tulisan, <strong>Atas-bawah</strong> = tepi atas tulisan.
                            Penanda di teks:
                            @foreach ($penanda as $p => $arti)<code title="{{ $arti }}">{{ $p }}</code> @endforeach
                        </p>

                        @foreach ($kolom as $kunci => $k)
                            <div class="sert-kolom {{ $k['aktif'] ? '' : 'nonaktif' }}" data-kolom-form="{{ $kunci }}">
                                <div class="form-check form-switch mb-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="aktif-{{ $kunci }}" name="kolom[{{ $kunci }}][aktif]" value="1" {{ $k['aktif'] ? 'checked' : '' }}>
                                    <label class="form-check-label fw-semibold" for="aktif-{{ $kunci }}">{{ $k['label'] }}</label>
                                </div>
                                <div class="sert-isi">
                                    <label class="small text-muted">Teks</label>
                                    <input type="text" name="kolom[{{ $kunci }}][teks]" class="form-control form-control-sm mb-2" maxlength="300" value="{{ $k['teks'] }}">
                                    <div class="row g-2">
                                        <div class="col-4"><label class="small text-muted">Kiri-kanan %</label><input type="number" step="0.5" min="0" max="100" name="kolom[{{ $kunci }}][x]" class="form-control form-control-sm" value="{{ $k['x'] }}"></div>
                                        <div class="col-4"><label class="small text-muted">Atas-bawah %</label><input type="number" step="0.5" min="0" max="100" name="kolom[{{ $kunci }}][y]" class="form-control form-control-sm" value="{{ $k['y'] }}"></div>
                                        <div class="col-4"><label class="small text-muted">Lebar kotak %</label><input type="number" step="1" min="5" max="100" name="kolom[{{ $kunci }}][lebar]" class="form-control form-control-sm" value="{{ $k['lebar'] }}"></div>
                                        <div class="col-4"><label class="small text-muted">Ukuran (pt)</label><input type="number" step="1" min="6" max="120" name="kolom[{{ $kunci }}][ukuran]" class="form-control form-control-sm" value="{{ $k['ukuran'] }}"></div>
                                        <div class="col-4"><label class="small text-muted">Warna</label><input type="color" name="kolom[{{ $kunci }}][warna]" class="form-control form-control-sm form-control-color w-100" value="{{ $k['warna'] }}"></div>
                                        <div class="col-4"><label class="small text-muted">Huruf</label>
                                            <select name="kolom[{{ $kunci }}][font]" class="form-select form-select-sm">
                                                @foreach ($fonts as $v => $nama)<option value="{{ $v }}" {{ $k['font'] === $v ? 'selected' : '' }}>{{ $nama }}</option>@endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap gap-3 mt-2 small">
                                        <label class="form-check-label"><input type="checkbox" class="form-check-input me-1" name="kolom[{{ $kunci }}][tebal]" value="1" {{ $k['tebal'] ? 'checked' : '' }}>Tebal</label>
                                        <label class="form-check-label"><input type="checkbox" class="form-check-input me-1" name="kolom[{{ $kunci }}][miring]" value="1" {{ $k['miring'] ? 'checked' : '' }}>Miring</label>
                                        <label class="form-check-label"><input type="checkbox" class="form-check-input me-1" name="kolom[{{ $kunci }}][kapital]" value="1" {{ $k['kapital'] ? 'checked' : '' }}>HURUF BESAR</label>
                                    </div>
                                </div>
                            </div>
                        @endforeach

                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
                            <button type="submit" form="formHapus" class="btn btn-link text-danger btn-sm"
                                onclick="return confirm('Hapus template? Sertifikat akan kembali memakai tampilan bawaan.')">
                                <i class="fas fa-trash me-1"></i> Hapus template
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        {{-- Form terpisah (form tidak boleh bersarang) --}}
        <form method="POST" action="{{ route('admin.templateSertifikat.hapus') }}" id="formHapus" class="d-none">
            @csrf
            @method('DELETE')
        </form>
    @endif
</div>
@endsection

@if ($template)
    @push('scripts')
        <script>
            window.SERT_CONTOH = {
                nama: 'Nama Peserta Magang', nisn: '1234567890', sekolah: 'SMK Contoh',
                predikat: 'A — Sangat Baik', nilai_rata: '87,50', pembimbing: 'Nama Pembimbing Lapangan', tgl_mulai: '03 September 2026', tgl_selesai: '03 Desember 2026'
            };
            window.SERT_FONT = @json($fonts);
        </script>
        <script src="{{ asset('assets/js/admin/template-sertifikat.js') }}"></script>
    @endpush
@endif
