@extends('layouts.nav.admin')

@section('title', 'Koreksi Absensi - Monitoring Siswa')
@section('body-class', 'dashboard-page admin-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/siswa/izin.css') }}">
@endpush

@php
    $warnaStatus = [
        'hadir' => 'izin-badge--ok',
        'terlambat' => 'izin-badge--pending',
        'izin' => 'izin-badge--pending',
        'sakit' => 'izin-badge--pending',
        'alpa' => 'izin-badge--tolak',
    ];
@endphp

@section('body')
<div class="izin-wrapper">
    <div class="izin-header">
        <div>
            <h3 class="izin-title">Koreksi Absensi</h3>
            <p class="izin-subtitle">Pilih siswa dan bulan. Setiap perubahan wajib diberi alasan dan tercatat di riwayat.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @include('admin.partials.tombol-absensi-manual')
            <a href="{{ route('admin.holidays.index') }}" class="btn btn-outline-danger btn-sm">
                <i class="fas fa-calendar-times me-1"></i> Kalender Libur
            </a>
            <a href="{{ route('admin.notifikasiWa') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fab fa-whatsapp me-1"></i> Riwayat Notifikasi WA
            </a>
        </div>
    </div>

    <div class="d-flex justify-content-end mb-2">
        <a href="{{ route('admin.pengaturanAbsensi') }}" class="btn btn-outline-primary btn-sm">
            <i class="fas fa-sliders-h me-1"></i> Pengaturan Absensi (jam &amp; hari kerja)
        </a>
    </div>

    <form method="GET" action="{{ route('admin.absensi') }}" class="izin-card mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-7">
                <label for="pilihSiswa" class="form-label fw-semibold">Siswa</label>
                <select id="pilihSiswa" name="nisn" class="form-select" required>
                    <option value="">-- Pilih siswa --</option>
                    @foreach ($siswas as $s)
                        <option value="{{ $s->nisn }}" @selected($siswa?->nisn === $s->nisn)>
                            {{ $s->nama }} ({{ $s->nisn }}) – {{ $s->sekolah }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-7 col-md-3">
                <label for="pilihBulan" class="form-label fw-semibold">Bulan</label>
                <input type="month" id="pilihBulan" name="bulan" class="form-control" value="{{ $bulan }}">
            </div>
            <div class="col-5 col-md-2">
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-search me-1"></i> Tampilkan</button>
            </div>
        </div>
    </form>

    @if ($siswa)
        <div class="izin-card">
            <h5 class="izin-card__title">{{ $siswa->nama }} · {{ \Carbon\Carbon::parse($bulan.'-01')->translatedFormat('F Y') }}</h5>

            @if ($hari->isEmpty())
                <p class="text-muted mb-0">Belum ada hari kerja pada bulan ini.</p>
            @else
                <div class="table-responsive">
                    <table class="table izin-tabel mb-0">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Masuk</th>
                                <th>Pulang</th>
                                <th>Keterangan</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($hari as $h)
                                @php $a = $h['absensi']; @endphp
                                <tr>
                                    <td data-label="Tanggal" class="fw-semibold">
                                        {{ \Carbon\Carbon::parse($h['tanggal'])->translatedFormat('D, d M Y') }}
                                    </td>
                                    <td data-label="Status">
                                        @if ($a)
                                            <span class="izin-badge {{ $warnaStatus[$a->status] ?? '' }} text-capitalize">{{ $a->status }}</span>
                                        @else
                                            <span class="text-muted small">Belum ada data</span>
                                        @endif
                                    </td>
                                    <td data-label="Masuk">{{ $a?->jam_masuk ? substr($a->jam_masuk, 0, 5) : '-' }}</td>
                                    <td data-label="Pulang">{{ $a?->jam_pulang ? substr($a->jam_pulang, 0, 5) : '-' }}</td>
                                    <td data-label="Keterangan" class="small" style="max-width: 240px;">{{ $a?->keterangan ?? '-' }}</td>
                                    <td data-label="Aksi" class="text-end">
                                        {{-- Tanggal yang belum terjadi (mis. izin yang sudah disetujui) belum bisa dikoreksi --}}
                                        @if ($h['tanggal'] <= now()->toDateString())
                                            <a href="{{ route('admin.absensi.edit', [$siswa->nisn, $h['tanggal']]) }}" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-pen me-1"></i> {{ $a ? 'Edit' : 'Isi' }}
                                            </a>
                                        @else
                                            <span class="text-muted small">Belum terjadi</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
