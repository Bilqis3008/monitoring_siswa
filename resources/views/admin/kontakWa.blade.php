@extends('layouts.nav.admin')

@section('title', 'Kontak & Notifikasi WA - Monitoring Siswa')
@section('body-class', 'dashboard-page admin-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/siswa/izin.css') }}">
@endpush

@php
    $labelStatus = [
        'antre' => ['Antre', 'izin-badge--pending'],
        'terkirim' => ['Terkirim', 'izin-badge--ok'],
        'gagal' => ['Gagal', 'izin-badge--tolak'],
        'dilewati' => ['Dilewati', 'izin-badge--pending'],
    ];
    $labelJenis = ['absen_masuk' => 'Absen masuk', 'absen_pulang' => 'Absen pulang', 'izin_disetujui' => 'Izin disetujui'];
    $labelMode = [
        'log' => 'LOG — tidak ada WA yang dikirim, hanya dicatat',
        'test' => 'TEST — semua WA dialihkan ke nomor uji developer',
        'live' => 'LIVE — WA dikirim sungguhan ke orang tua/guru',
    ];
@endphp

@section('body')
<div class="izin-wrapper">
    <div class="izin-header">
        <div>
            <h3 class="izin-title">Kontak & Notifikasi WA</h3>
            <p class="izin-subtitle">Nomor orang tua untuk notifikasi kehadiran. Nomor guru diambil dari data guru.</p>
        </div>
    </div>

    {{-- Status konfigurasi (tanpa menampilkan nilai token) --}}
    <div class="alert {{ $statusWa['mode'] === 'live' ? 'alert-warning' : 'alert-info' }} small">
        <div><strong>Mode:</strong> {{ $labelMode[$statusWa['mode']] ?? $statusWa['mode'] }}</div>
        <div>
            Token Fonnte: {{ $statusWa['token_terisi'] ? 'sudah diisi' : 'belum diisi (WA_API_KEY)' }}
            @if ($statusWa['mode'] === 'test')
                · Nomor uji: {{ $statusWa['nomor_uji_terisi'] ? 'sudah diisi' : 'belum diisi (WA_TEST_NUMBER)' }}
            @endif
            @if ($statusWa['antrean'] !== 'sync')
                · Pastikan <code>php artisan queue:work</code> berjalan.
            @endif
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

    <ul class="nav nav-pills mb-3 gap-1">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'kontak' ? 'active' : '' }}" href="{{ route('admin.kontakWa') }}">Nomor Orang Tua</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'riwayat' ? 'active' : '' }}" href="{{ route('admin.kontakWa', ['tab' => 'riwayat']) }}">Riwayat Notifikasi</a>
        </li>
    </ul>

    @if ($tab === 'kontak')
        <div class="izin-card">
            <form method="GET" action="{{ route('admin.kontakWa') }}" class="d-flex gap-2 mb-3">
                <input type="search" name="q" value="{{ $cari }}" class="form-control" placeholder="Cari nama, NISN, atau sekolah">
                <button class="btn btn-outline-primary" type="submit"><i class="fas fa-search"></i></button>
            </form>

            <div class="table-responsive">
                <table class="table izin-tabel mb-0">
                    <thead>
                        <tr>
                            <th>Siswa</th>
                            <th>Guru (pembimbing sekolah)</th>
                            <th style="min-width: 260px;">No. WA Orang Tua</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($siswas as $s)
                            <tr>
                                <td data-label="Siswa">
                                    <span class="fw-semibold">{{ $s->nama }}</span>
                                    <span class="d-block small text-muted">{{ $s->nisn }} · {{ $s->sekolah }}</span>
                                </td>
                                <td data-label="Guru">
                                    @if ($s->guru)
                                        {{ $s->guru->nama }}
                                        <span class="d-block small {{ $s->guru->no_hp ? 'text-muted' : 'text-danger' }}">
                                            {{ $s->guru->no_hp ?: 'Nomor guru belum diisi' }}
                                        </span>
                                    @else
                                        <span class="small text-danger">Belum ada guru</span>
                                    @endif
                                </td>
                                <td data-label="No. WA Orang Tua">
                                    <form method="POST" action="{{ route('admin.kontakWa.update', $s->nisn) }}" class="d-flex gap-2">
                                        @csrf
                                        @method('PUT')
                                        <input type="tel" name="no_hp_ortu" value="{{ $s->no_hp_ortu }}" class="form-control form-control-sm"
                                            placeholder="0812xxxxxxxx" inputmode="tel" maxlength="25" aria-label="Nomor WA orang tua {{ $s->nama }}">
                                        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-muted">Tidak ada siswa.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $siswas->links('pagination::bootstrap-5') }}</div>
        </div>
    @else
        <div class="izin-card">
            @if ($notifikasis->isEmpty())
                <p class="text-muted mb-0">Belum ada notifikasi.</p>
            @else
                <div class="table-responsive">
                    <table class="table izin-tabel mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Siswa</th>
                                <th>Jenis & Tujuan</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($notifikasis as $n)
                                <tr>
                                    <td data-label="Waktu" class="small">{{ $n->created_at->translatedFormat('d M Y H:i') }}</td>
                                    <td data-label="Siswa">{{ $n->siswa?->nama ?? '-' }}</td>
                                    <td data-label="Jenis & Tujuan">
                                        {{ $labelJenis[$n->jenis] ?? $n->jenis }}
                                        <span class="d-block small text-muted text-capitalize">{{ $n->penerima }} · {{ $n->nomorSamaran() }}</span>
                                    </td>
                                    <td data-label="Status">
                                        <span class="izin-badge {{ $labelStatus[$n->status][1] ?? '' }}">{{ $labelStatus[$n->status][0] ?? $n->status }}</span>
                                        @if ($n->keterangan)
                                            <span class="d-block small text-muted mt-1">{{ $n->keterangan }}</span>
                                        @endif
                                        @if ($n->mode)
                                            <span class="d-block small text-muted">mode {{ $n->mode }} · {{ $n->percobaan }}x</span>
                                        @endif
                                    </td>
                                    <td data-label="Aksi" class="text-end">
                                        @if ($n->bisaKirimUlang())
                                            <form method="POST" action="{{ route('admin.notifikasiWa.kirimUlang', $n) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-rotate-right me-1"></i> Kirim ulang
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $notifikasis->links('pagination::bootstrap-5') }}</div>
            @endif
        </div>
    @endif
</div>
@endsection
