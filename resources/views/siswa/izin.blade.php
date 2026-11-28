@extends('layouts.nav.siswa')

@section('title', 'Pengajuan Izin / Sakit - SIM Magang')
@section('body-class', 'izin-page siswa-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/siswa/izin.css') }}">
@endpush

@php
    $labelStatus = [
        'pending' => ['Menunggu', 'izin-badge--pending'],
        'disetujui' => ['Disetujui', 'izin-badge--ok'],
        'ditolak' => ['Ditolak', 'izin-badge--tolak'],
    ];
@endphp

@section('body')
<div class="izin-wrapper">
    <div class="izin-header">
        <div>
            <h3 class="izin-title">Pengajuan Izin / Sakit</h3>
            <p class="izin-subtitle">Ajukan izin atau sakit beserta surat/foto bukti. Pengajuan disetujui oleh admin.</p>
        </div>
        <a href="{{ route('siswa.absensi') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Kembali ke Absensi
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="fas fa-check-circle"></i> {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
            <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        {{-- Form pengajuan --}}
        <div class="col-lg-5">
            <div class="izin-card">
                <h5 class="izin-card__title"><i class="fas fa-file-medical me-2"></i>Ajukan Baru</h5>

                @if ($isFinished)
                    <p class="text-muted mb-0">Masa magang Anda telah berakhir.</p>
                @else
                    <form action="{{ route('siswa.izin.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label class="form-label fw-semibold">Jenis</label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="jenis" id="jenisIzin" value="izin"
                                        @checked(old('jenis', 'izin') === 'izin') required>
                                    <label class="form-check-label" for="jenisIzin">Izin</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="jenis" id="jenisSakit" value="sakit"
                                        @checked(old('jenis') === 'sakit')>
                                    <label class="form-check-label" for="jenisSakit">Sakit</label>
                                </div>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="tanggalMulai" class="form-label fw-semibold">Dari tanggal</label>
                                <input type="date" class="form-control" id="tanggalMulai" name="tanggal_mulai"
                                    value="{{ old('tanggal_mulai', now()->toDateString()) }}" required>
                            </div>
                            <div class="col-6">
                                <label for="tanggalSelesai" class="form-label fw-semibold">Sampai tanggal</label>
                                <input type="date" class="form-control" id="tanggalSelesai" name="tanggal_selesai"
                                    value="{{ old('tanggal_selesai', now()->toDateString()) }}" required>
                            </div>
                            <div class="col-12">
                                <small class="text-muted">
                                    Maksimal {{ $aturan['durasi_maks_hari'] }} hari per pengajuan,
                                    paling lama {{ $aturan['mundur_maks_hari'] }} hari ke belakang.
                                    Sabtu & Minggu tidak dihitung.
                                </small>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="alasan" class="form-label fw-semibold">Alasan</label>
                            <textarea class="form-control" id="alasan" name="alasan" rows="3" maxlength="1000" required
                                placeholder="Contoh: Demam, ada surat keterangan dokter.">{{ old('alasan') }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label for="lampiran" class="form-label fw-semibold">Surat / Foto Bukti</label>
                            <input type="file" class="form-control" id="lampiran" name="lampiran"
                                accept="image/jpeg,image/png,application/pdf" required>
                            <small class="text-muted">JPG, PNG, atau PDF, maksimal {{ $aturan['lampiran_maks_kb'] / 1024 }} MB.</small>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-paper-plane me-1"></i> Kirim Pengajuan
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Riwayat --}}
        <div class="col-lg-7">
            <div class="izin-card">
                <h5 class="izin-card__title"><i class="fas fa-clock-rotate-left me-2"></i>Riwayat Pengajuan</h5>

                @forelse ($pengajuans as $p)
                    <div class="izin-item">
                        <div class="izin-item__atas">
                            <div>
                                <span class="fw-semibold text-capitalize">{{ $p->jenis }}</span>
                                <span class="text-muted small d-block">
                                    {{ $p->tanggal_mulai->translatedFormat('d M Y') }}
                                    @unless ($p->tanggal_mulai->equalTo($p->tanggal_selesai))
                                        – {{ $p->tanggal_selesai->translatedFormat('d M Y') }}
                                    @endunless
                                </span>
                            </div>
                            <span class="izin-badge {{ $labelStatus[$p->status][1] }}">{{ $labelStatus[$p->status][0] }}</span>
                        </div>
                        <p class="izin-item__alasan">{{ $p->alasan }}</p>
                        @if ($p->catatan_admin)
                            <p class="izin-item__catatan"><i class="fas fa-comment-dots me-1"></i>Catatan admin: {{ $p->catatan_admin }}</p>
                        @endif
                        <a href="{{ $p->lampiranUrl() }}" target="_blank" rel="noopener" class="small">
                            <i class="fas fa-paperclip me-1"></i>Lihat lampiran
                        </a>
                    </div>
                @empty
                    <p class="text-muted mb-0">Belum ada pengajuan izin.</p>
                @endforelse

                <div class="mt-3">
                    {{ $pengajuans->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
