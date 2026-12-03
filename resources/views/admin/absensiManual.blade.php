@extends('layouts.nav.admin')

@section('title', 'Persetujuan Absensi Manual - Monitoring Siswa')
@section('body-class', 'dashboard-page admin-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/siswa/izin.css') }}">
@endpush

@php
    $labelStatus = [
        'pending' => ['Menunggu', 'izin-badge--pending'],
        'valid' => ['Disetujui', 'izin-badge--ok'],
        'ditolak' => ['Ditolak', 'izin-badge--tolak'],
    ];
    $tabs = ['pending' => 'Menunggu', 'valid' => 'Disetujui', 'ditolak' => 'Ditolak', 'semua' => 'Semua'];
@endphp

@section('body')
<div class="izin-wrapper">
    <div class="izin-header">
        <div>
            <h3 class="izin-title">Persetujuan Absensi Manual</h3>
            <p class="izin-subtitle">
                Pengajuan absensi atau logbook yang terlewat dari peserta. Yang disetujui otomatis tercatat di absensi/logbook peserta.
            </p>
        </div>
        <a href="{{ route('admin.absensi') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-pen me-1"></i> Koreksi Absensi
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

    <ul class="nav nav-pills mb-3 flex-wrap gap-1">
        @foreach ($tabs as $kunci => $nama)
            <li class="nav-item">
                <a class="nav-link {{ $filter === $kunci ? 'active' : '' }}" href="{{ route('admin.absensiManual', ['status' => $kunci]) }}">
                    {{ $nama }}
                    @if ($kunci === 'pending' && $jumlahPending > 0)
                        <span class="badge bg-warning text-dark ms-1">{{ $jumlahPending }}</span>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>

    <div class="izin-card">
        @if ($pengajuans->isEmpty())
            <p class="text-muted mb-0">Tidak ada pengajuan.</p>
        @else
            <div class="table-responsive">
                <table class="table izin-tabel mb-0">
                    <thead>
                        <tr>
                            <th>Peserta</th>
                            <th>Jenis & Tanggal</th>
                            <th>Alasan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pengajuans as $p)
                            <tr>
                                <td data-label="Peserta">
                                    <span class="fw-semibold">{{ $p->siswa?->nama ?? '-' }}</span>
                                    <span class="d-block small text-muted">{{ $p->nisn }} · {{ $p->siswa?->sekolah ?? '-' }}</span>
                                </td>
                                <td data-label="Jenis & Tanggal">
                                    <span class="fw-semibold">{{ $p->jenis === 'absensi' ? 'Absensi' : 'Logbook' }}</span>
                                    <span class="d-block small text-muted">{{ \Carbon\Carbon::parse($p->tanggal)->translatedFormat('d M Y') }}</span>
                                    @if ($p->jenis === 'absensi')
                                        <span class="d-block small">
                                            Masuk <strong>{{ $p->jam_masuk ? substr($p->jam_masuk, 0, 5) : '--:--' }}</strong>
                                            · Pulang <strong>{{ $p->jam_pulang ? substr($p->jam_pulang, 0, 5) : '--:--' }}</strong>
                                        </span>
                                    @else
                                        <span class="d-block small" style="max-width: 240px;">{{ \Illuminate\Support\Str::limit($p->deskripsi, 160) }}</span>
                                    @endif
                                    <span class="d-block small text-muted">Diajukan {{ $p->created_at->translatedFormat('d M Y H:i') }}</span>
                                </td>
                                <td data-label="Alasan" style="max-width: 280px;">
                                    <div class="izin-item__alasan mt-0">{{ $p->alasan_terlambat }}</div>
                                    @if ($p->bukti)
                                        <a href="{{ asset('storage/'.$p->bukti) }}" target="_blank" rel="noopener" class="small">
                                            <i class="fas fa-paperclip me-1"></i>Lihat bukti
                                        </a>
                                    @endif
                                </td>
                                <td data-label="Status">
                                    <span class="izin-badge {{ $labelStatus[$p->status][1] ?? '' }}">{{ $labelStatus[$p->status][0] ?? $p->status }}</span>
                                    @if (! $p->isPending())
                                        <span class="d-block small text-muted mt-1">
                                            oleh {{ $p->admin?->nama ?? ($p->pembimbingPemroses ? 'pembimbing '.$p->pembimbingPemroses->nama : 'pembimbing') }}<br>
                                            {{ $p->diproses_pada?->translatedFormat('d M Y H:i') }}
                                        </span>
                                        @if ($p->catatan_penyetuju)
                                            <span class="d-block small mt-1">Catatan: {{ $p->catatan_penyetuju }}</span>
                                        @endif
                                    @endif
                                </td>
                                <td data-label="Aksi" class="text-end">
                                    @if ($p->isPending())
                                        <div class="d-flex flex-column gap-2 align-items-stretch align-items-md-end">
                                            <form action="{{ route('admin.absensiManual.setujui', $p->getKey()) }}" method="POST"
                                                onsubmit="return confirm('Setujui pengajuan ini? Data akan langsung tercatat di {{ $p->jenis === 'absensi' ? 'absensi' : 'logbook' }} peserta.');">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-sm w-100">
                                                    <i class="fas fa-check me-1"></i> Setujui
                                                </button>
                                            </form>

                                            <button class="btn btn-outline-danger btn-sm" type="button" data-bs-toggle="collapse"
                                                data-bs-target="#tolak-{{ $p->getKey() }}" aria-expanded="false">
                                                <i class="fas fa-times me-1"></i> Tolak
                                            </button>
                                            <div class="collapse" id="tolak-{{ $p->getKey() }}">
                                                <form action="{{ route('admin.absensiManual.tolak', $p->getKey()) }}" method="POST" class="text-start">
                                                    @csrf
                                                    <textarea name="catatan_penyetuju" class="form-control form-control-sm mb-2" rows="2"
                                                        maxlength="500" required placeholder="Alasan penolakan"></textarea>
                                                    <button type="submit" class="btn btn-danger btn-sm w-100">Kirim Penolakan</button>
                                                </form>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $pengajuans->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
</div>
@endsection
