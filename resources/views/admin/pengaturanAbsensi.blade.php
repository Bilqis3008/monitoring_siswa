@extends('layouts.nav.admin')

@section('title', 'Pengaturan Absensi - Monitoring Siswa')
@section('body-class', 'dashboard-page admin-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/siswa/izin.css') }}">
@endpush

@section('body')
<div class="izin-wrapper">
    <div class="izin-header">
        <div>
            <h3 class="izin-title">Pengaturan Absensi</h3>
            <p class="izin-subtitle">
                Atur jam absen, hari kerja, dan batas pengajuan izin. Perubahan berlaku mulai absen berikutnya.
            </p>
        </div>
        <a href="{{ route('admin.absensi') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Kembali ke Absensi
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success d-flex align-items-center gap-2"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger d-flex align-items-center gap-2"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger"><ul class="mb-0 ps-3">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="alert alert-info small">
        <strong>Yang berlaku sekarang:</strong>
        hari kerja {{ $ringkasan->namaHariKerja() }};
        absen masuk {{ $ringkasan->jadwalMasuk() }} (tepat waktu sampai {{ $nilai['masuk_tepat_waktu'] }});
        absen pulang {{ $ringkasan->jadwalPulang() }}.
        @if ($diubah)
            Diubah {{ $diubah->updated_at->translatedFormat('d M Y H:i') }}.
        @else
            Masih memakai nilai bawaan.
        @endif
    </div>

    <form method="POST" action="{{ route('admin.pengaturanAbsensi.simpan') }}">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="izin-card h-100">
                    <h5 class="izin-card__title">Hari Kerja</h5>
                    <p class="small text-muted">Absen hanya bisa dilakukan, dan izin hanya dihitung, pada hari yang dicentang.</p>
                    <div class="d-flex flex-wrap gap-3">
                        @foreach ($namaHari as $no => $nama)
                            <label class="form-check-label d-flex align-items-center gap-1">
                                <input type="checkbox" class="form-check-input mt-0" name="hari_kerja[]" value="{{ $no }}"
                                    {{ in_array($no, old('hari_kerja', $nilai['hari_kerja'])) ? 'checked' : '' }}>
                                {{ $nama }}
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="izin-card h-100">
                    <h5 class="izin-card__title">Jam Absen Masuk</h5>
                    <div class="row g-2">
                        <div class="col-sm-4">
                            <label class="form-label small mb-1">Dibuka</label>
                            <input type="time" name="masuk_mulai" class="form-control" required value="{{ old('masuk_mulai', $nilai['masuk_mulai']) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label small mb-1">Tepat waktu s.d.</label>
                            <input type="time" name="masuk_tepat_waktu" class="form-control" required value="{{ old('masuk_tepat_waktu', $nilai['masuk_tepat_waktu']) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label small mb-1">Ditutup</label>
                            <input type="time" name="masuk_tutup" class="form-control" required value="{{ old('masuk_tutup', $nilai['masuk_tutup']) }}">
                        </div>
                    </div>
                    <div class="form-text">Absen setelah batas "tepat waktu" tercatat <strong>terlambat</strong>. Setelah "ditutup" tidak bisa absen masuk.</div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="izin-card h-100">
                    <h5 class="izin-card__title">Jam Absen Pulang</h5>
                    <div class="row g-2">
                        <div class="col-sm-6">
                            <label class="form-label small mb-1">Dibuka</label>
                            <input type="time" name="pulang_mulai" class="form-control" required value="{{ old('pulang_mulai', $nilai['pulang_mulai']) }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label small mb-1">Ditutup</label>
                            <input type="time" name="pulang_tutup" class="form-control" required value="{{ old('pulang_tutup', $nilai['pulang_tutup']) }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="izin-card h-100">
                    <h5 class="izin-card__title">Batas Pengajuan Izin / Sakit</h5>
                    <div class="row g-2">
                        <div class="col-sm-4">
                            <label class="form-label small mb-1">Ke belakang (hari)</label>
                            <input type="number" min="0" max="60" name="izin_mundur_maks_hari" class="form-control" required value="{{ old('izin_mundur_maks_hari', $nilai['izin_mundur_maks_hari']) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label small mb-1">Ke depan (hari)</label>
                            <input type="number" min="0" max="365" name="izin_maju_maks_hari" class="form-control" required value="{{ old('izin_maju_maks_hari', $nilai['izin_maju_maks_hari']) }}">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label small mb-1">Maks. durasi (hari)</label>
                            <input type="number" min="1" max="90" name="izin_durasi_maks_hari" class="form-control" required value="{{ old('izin_durasi_maks_hari', $nilai['izin_durasi_maks_hari']) }}">
                        </div>
                    </div>
                    <div class="form-text">Mis. "ke belakang 7" = peserta boleh mengajukan izin untuk tanggal yang sudah lewat paling lama 7 hari.</div>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Pengaturan</button>
            @if ($diubah)
                <button type="submit" form="formKembalikan" class="btn btn-link text-danger btn-sm"
                    onclick="return confirm('Kembalikan semua pengaturan absensi ke nilai bawaan?')">
                    <i class="fas fa-undo me-1"></i> Kembalikan ke bawaan
                </button>
            @endif
        </div>
    </form>

    {{-- Form terpisah (form tidak boleh bersarang) --}}
    @if ($diubah)
        <form method="POST" action="{{ route('admin.pengaturanAbsensi.kembalikan') }}" id="formKembalikan" class="d-none">
            @csrf
            @method('DELETE')
        </form>
    @endif
</div>
@endsection
