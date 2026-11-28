@extends('layouts.nav.admin')

@section('title', 'Edit Absensi - Monitoring Siswa')
@section('body-class', 'dashboard-page admin-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/siswa/izin.css') }}">
@endpush

@php
    $jam = fn ($nilai) => $nilai ? substr($nilai, 0, 5) : '';
    $namaKolom = ['status' => 'Status', 'jam_masuk' => 'Jam masuk', 'jam_pulang' => 'Jam pulang', 'keterangan' => 'Keterangan'];
@endphp

@section('body')
<div class="izin-wrapper">
    <div class="izin-header">
        <div>
            <h3 class="izin-title">Edit Absensi</h3>
            <p class="izin-subtitle">{{ $siswa->nama }} ({{ $siswa->nisn }}) · {{ $tanggal->translatedFormat('l, d F Y') }}</p>
        </div>
        <a href="{{ route('admin.absensi', ['nisn' => $siswa->nisn, 'bulan' => $tanggal->format('Y-m')]) }}" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-arrow-left me-1"></i> Kembali
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success d-flex align-items-center gap-2" role="alert">
            <i class="fas fa-check-circle"></i> {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-warning d-flex align-items-center gap-2" role="alert">
            <i class="fas fa-info-circle"></i> {{ session('error') }}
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
        <div class="col-lg-5">
            <form method="POST" action="{{ route('admin.absensi.update', [$siswa->nisn, $tanggal->toDateString()]) }}" class="izin-card">
                @csrf
                @method('PUT')
                <h5 class="izin-card__title">
                    {{ $absensi ? 'Ubah data' : 'Belum ada data — isi baru' }}
                </h5>

                <div class="mb-3">
                    <label for="status" class="form-label fw-semibold">Status</label>
                    <select id="status" name="status" class="form-select" required>
                        @foreach ($daftarStatus as $st)
                            <option value="{{ $st }}" @selected(old('status', $absensi?->status ?? 'hadir') === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label for="jamMasuk" class="form-label fw-semibold">Jam masuk</label>
                        <input type="time" id="jamMasuk" name="jam_masuk" class="form-control"
                            value="{{ old('jam_masuk', $jam($absensi?->jam_masuk)) }}">
                    </div>
                    <div class="col-6">
                        <label for="jamPulang" class="form-label fw-semibold">Jam pulang</label>
                        <input type="time" id="jamPulang" name="jam_pulang" class="form-control"
                            value="{{ old('jam_pulang', $jam($absensi?->jam_pulang)) }}">
                    </div>
                    <div class="col-12">
                        <small class="text-muted">Jam masuk wajib untuk status hadir/terlambat. Kosongkan untuk izin/sakit/alpa.</small>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="keterangan" class="form-label fw-semibold">Keterangan (tampil di data absensi)</label>
                    <textarea id="keterangan" name="keterangan" class="form-control" rows="2" maxlength="500">{{ old('keterangan', $absensi?->keterangan) }}</textarea>
                </div>

                <div class="mb-3">
                    <label for="alasan" class="form-label fw-semibold">Alasan perubahan <span class="text-danger">*</span></label>
                    <textarea id="alasan" name="alasan" class="form-control" rows="2" maxlength="500" required
                        placeholder="Contoh: GPS siswa error, dikonfirmasi pembimbing hadir pukul 07:10.">{{ old('alasan') }}</textarea>
                    <small class="text-muted">Tercatat di riwayat perubahan beserta nama admin dan waktunya.</small>
                </div>

                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save me-1"></i> Simpan Perubahan</button>
            </form>
        </div>

        <div class="col-lg-7">
            <div class="izin-card">
                <h5 class="izin-card__title"><i class="fas fa-clock-rotate-left me-2"></i>Riwayat Perubahan</h5>

                @forelse ($riwayat as $r)
                    <div class="izin-item">
                        <div class="izin-item__atas">
                            <span class="fw-semibold">{{ $r->admin?->nama ?? 'Admin (dihapus)' }}</span>
                            <span class="text-muted small">{{ $r->created_at->translatedFormat('d M Y H:i') }}</span>
                        </div>
                        <ul class="small mb-2 mt-2 ps-3">
                            @foreach (\App\Models\PerubahanAbsensi::bedakan($r->data_lama, $r->data_baru) as $kolom => $nilai)
                                <li>
                                    {{ $namaKolom[$kolom] ?? $kolom }}:
                                    <span class="text-muted">{{ $nilai['lama'] ?? '(kosong)' }}</span>
                                    → <strong>{{ $nilai['baru'] ?? '(kosong)' }}</strong>
                                </li>
                            @endforeach
                        </ul>
                        <p class="izin-item__catatan mb-0"><i class="fas fa-comment-dots me-1"></i>{{ $r->alasan }}</p>
                    </div>
                @empty
                    <p class="text-muted mb-0">Belum pernah diubah admin.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
