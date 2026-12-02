@extends('layouts.nav.siswa')

@section('title', 'Hasil Post Test - Siswa Magang')
@section('body-class', 'dashboard-page')

@php
    $activeSub = $subMateri ?? null;
    $activeProg = $subProgress ?? null;
    $displayScore = $activeSub ? ($activeProg->nilai_kuis ?? 0) : ($modulSiswa->nilai_kuis ?? 0);
    $displayDate = $activeSub ? ($activeProg->kuis_selesai_pada ?? now()) : ($modulSiswa->kuis_selesai_pada ?? now());
    $displayDurasi = $activeSub ? ($activeSub->durasi_kuis ?: ($modulSiswa->modul->durasi_kuis ?? 15)) : ($modulSiswa->modul->durasi_kuis ?? 15);
    $ulangUrl = $activeSub
        ? route('siswa.modul.subMateri.ulangKuis', [$modulSiswa->id_modul_siswa, $activeSub->id_sub_materi])
        : route('siswa.modul.ulangKuis', $modulSiswa->id_modul_siswa);
    $belajarUrl = $activeSub
        ? route('siswa.modul.belajar', ['id' => $modulSiswa->id_modul_siswa, 'sub' => $activeSub->id_sub_materi])
        : route('siswa.modul.belajar', $modulSiswa->id_modul_siswa);
    $subMateris = $modulSiswa->modul->subMateris ?? collect();
    $progressMap = ($modulSiswa->subMateriProgress ?? collect())->keyBy('id_sub_materi');
@endphp

@section('body')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <a href="{{ route('siswa.modul.index') }}" class="btn btn-light rounded-pill px-3 border fw-bold">
            <i class="fas fa-arrow-left me-1"></i> Kembali ke Daftar Modul
        </a>
        <h5 class="fw-bold mb-0">Hasil Evaluasi Post Test</h5>
    </div>

    @if(session('success'))
        <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4">
            <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning border-0 rounded-4 shadow-sm mb-4">
            <i class="fas fa-exclamation-triangle me-2"></i> {{ session('warning') }}
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center mb-4 bg-white">
        <div class="mb-3">
            <div style="width: 90px; height: 90px; border-radius: 50%; background: #ecfdf5; color: #059669; display: inline-flex; align-items: center; justify-content: center; font-size: 2.5rem; margin-bottom: 1rem;">
                <i class="fas fa-award"></i>
            </div>
            @if($activeSub)
                <div>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 mb-2 fw-bold">
                        Sub Materi: {{ $activeSub->judul }}
                    </span>
                </div>
            @endif
            <h3 class="fw-bold text-dark">{{ $modulSiswa->modul->judul }}</h3>
            <p class="text-muted">
                {{ $activeSub ? 'Post Test Sub Materi Berhasil Diselesaikan' : 'Seluruh Post Test Modul Berhasil Diselesaikan' }}
            </p>
        </div>

        <div class="d-inline-flex flex-column align-items-center p-4 rounded-4 mb-4" style="background: linear-gradient(135deg, #eff6ff, #dbeafe); min-width: 280px; margin: 0 auto;">
            <span class="text-uppercase small fw-bold text-primary" style="letter-spacing: 1px;">
                {{ $activeSub ? 'Skor Nilai Sub Materi' : 'Skor Nilai Rata-rata Modul' }}
            </span>
            <span class="display-3 fw-bold text-primary">{{ number_format($displayScore, 0) }}</span>
            <span class="text-muted small">dari total 100 poin</span>
        </div>

        <div class="d-flex justify-content-center flex-wrap gap-4 text-muted small mb-4">
            <div><i class="fas fa-calendar-alt text-primary me-1"></i> Tanggal: <strong>{{ \Carbon\Carbon::parse($displayDate)->translatedFormat('d F Y H:i') }}</strong></div>
            <div><i class="fas fa-stopwatch text-warning me-1"></i> Durasi: <strong>{{ $displayDurasi }} Menit</strong></div>
            @if($modulSiswa->modul->jp_formatted)
                <div><i class="fas fa-clock text-info me-1"></i> Jam Pelajaran: <strong>{{ $modulSiswa->modul->jp_formatted }} JP</strong></div>
            @endif
            <div><i class="fas fa-check-circle text-success me-1"></i> Total Soal: <strong>{{ $soals->count() }} Butir</strong></div>
        </div>

        <div class="d-flex justify-content-center gap-3 flex-wrap">
            @if($activeSub && isset($nextSubMateri) && $nextSubMateri)
                <a href="{{ route('siswa.modul.belajar', ['id' => $modulSiswa->id_modul_siswa, 'sub' => $nextSubMateri->id_sub_materi]) }}" class="btn btn-success rounded-pill px-4 py-2 fw-bold shadow-sm">
                    Lanjut Sub Materi: {{ $nextSubMateri->judul }} <i class="fas fa-arrow-right ms-1"></i>
                </a>
            @endif
            <a href="{{ $belajarUrl }}" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-bold">
                <i class="fas fa-book-reader me-1"></i> Baca Kembali Materi
            </a>
            @if($activeSub || $subMateris->isEmpty())
                <form action="{{ $ulangUrl }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-outline-warning text-dark rounded-pill px-4 py-2 fw-bold">
                        <i class="fas fa-redo me-1"></i> Ulangi Post Test
                    </button>
                </form>
            @endif
            <a href="{{ route('siswa.modul.index') }}" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">
                <i class="fas fa-th-large me-1"></i> Lihat Modul Lainnya
            </a>
        </div>
    </div>

    {{-- Rincian Nilai Per Sub Materi --}}
    @if(!$activeSub && $subMateris->isNotEmpty())
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h6 class="fw-bold text-dark mb-3">
                <i class="fas fa-layer-group text-primary me-2"></i>Rincian Nilai Tiap Sub Materi
            </h6>
            <div class="d-flex flex-column gap-2">
                @foreach($subMateris as $idx => $sm)
                    @php
                        $prog = $progressMap->get($sm->id_sub_materi);
                        $hasQuiz = $sm->soals->count() > 0;
                    @endphp
                    <div class="p-3 bg-light rounded-4 border d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <span class="badge bg-primary rounded-pill px-2 py-1 me-1" style="font-size: 0.7rem;">Sub Materi #{{ $idx + 1 }}</span>
                            <strong class="text-dark">{{ $sm->judul }}</strong>
                            <div class="text-muted small mt-1">
                                {{ $sm->files->count() }} PDF &bull; {{ $sm->videos->count() }} Video &bull; {{ $sm->soals->count() }} Soal Post Test
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @if($hasQuiz)
                                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 fw-bold">
                                    Nilai: {{ $prog && $prog->nilai_kuis !== null ? number_format($prog->nilai_kuis, 0) : '-' }}
                                </span>
                                <a href="{{ route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $sm->id_sub_materi]) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold">
                                    Detail / Ulangi
                                </a>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-2">Tanpa Post Test</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
