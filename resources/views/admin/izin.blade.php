@extends('layouts.nav.admin')

@section('title', 'Persetujuan Izin - Monitoring Siswa')
@section('body-class', 'dashboard-page admin-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/siswa/izin.css') }}">
@endpush

@php
    $labelStatus = [
        'pending' => ['Menunggu', 'izin-badge--pending'],
        'disetujui' => ['Disetujui', 'izin-badge--ok'],
        'ditolak' => ['Ditolak', 'izin-badge--tolak'],
    ];
    $tabs = ['pending' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'semua' => 'Semua'];
@endphp

@section('body')
<div class="izin-wrapper">
    <div class="izin-header">
        <div>
            <h3 class="izin-title">Persetujuan Izin / Sakit</h3>
            <p class="izin-subtitle">
                Periksa lampiran lalu setujui atau tolak. Izin yang disetujui otomatis tercatat di absensi siswa.
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @include('admin.partials.tombol-absensi-manual')
            <a href="{{ route('admin.notifikasiWa') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fab fa-whatsapp me-1"></i> Riwayat Notifikasi WA
            </a>
        </div>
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
                <a class="nav-link {{ $filter === $kunci ? 'active' : '' }}" href="{{ route('admin.izin', ['status' => $kunci]) }}">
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
                            <th>Siswa</th>
                            <th>Jenis & Tanggal</th>
                            <th>Alasan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pengajuans as $p)
                            <tr>
                                <td data-label="Siswa">
                                    <span class="fw-semibold">{{ $p->siswa?->nama ?? '-' }}</span>
                                    <span class="d-block small text-muted">{{ $p->nisn }} · {{ $p->siswa?->sekolah ?? '-' }}</span>
                                </td>
                                <td data-label="Jenis & Tanggal">
                                    <span class="text-capitalize fw-semibold">{{ $p->jenis }}</span>
                                    <span class="d-block small text-muted">
                                        {{ $p->tanggal_mulai->translatedFormat('d M Y') }}
                                        @unless ($p->tanggal_mulai->equalTo($p->tanggal_selesai))
                                            – {{ $p->tanggal_selesai->translatedFormat('d M Y') }}
                                        @endunless
                                    </span>
                                    <span class="d-block small text-muted">Diajukan {{ $p->created_at->translatedFormat('d M Y H:i') }}</span>
                                </td>
                                <td data-label="Alasan" style="max-width: 280px;">
                                    <div class="izin-item__alasan mt-0">{{ $p->alasan }}</div>
                                    <a href="{{ $p->lampiranUrl() }}" target="_blank" rel="noopener" class="small">
                                        <i class="fas fa-paperclip me-1"></i>Lihat lampiran
                                    </a>
                                </td>
                                <td data-label="Status">
                                    <span class="izin-badge {{ $labelStatus[$p->status][1] }}">{{ $labelStatus[$p->status][0] }}</span>
                                    @if (! $p->isPending())
                                        <span class="d-block small text-muted mt-1">
                                            oleh {{ $p->admin?->nama ?? '-' }}<br>{{ $p->diproses_pada?->translatedFormat('d M Y H:i') }}
                                        </span>
                                        @if ($p->catatan_admin)
                                            <span class="d-block small mt-1">Catatan: {{ $p->catatan_admin }}</span>
                                        @endif
                                    @endif
                                </td>
                                <td data-label="Aksi" class="text-end">
                                    @if ($p->isPending())
                                        <div class="d-flex flex-column gap-2 align-items-stretch align-items-md-end">
                                            <form action="{{ route('admin.izin.setujui', $p) }}" method="POST"
                                                onsubmit="return confirm('Setujui izin ini? Absensi siswa pada rentang tanggal tersebut akan tercatat {{ $p->jenis }}.');">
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
                                                <form action="{{ route('admin.izin.tolak', $p) }}" method="POST" class="text-start">
                                                    @csrf
                                                    <textarea name="catatan_admin" class="form-control form-control-sm mb-2" rows="2"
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

            <div class="mt-3">
                {{ $pengajuans->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>
@endsection
