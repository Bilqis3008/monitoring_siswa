@extends('layouts.nav.siswa')

@section('title', 'Hasil Post Test - Siswa Magang')
@section('body-class', 'dashboard-page')

@php
    $activeSub = $subMateri ?? null;
    $activeProg = $subProgress ?? null;
    $displayScore = $activeSub ? ($activeProg->nilai_kuis ?? 0) : ($modulSiswa->nilai_kuis ?? 0);
    $formatSkor = fn($val) => $val === null ? '-' : (fmod((float) $val, 1) == 0.0 ? number_format((float) $val, 0) : number_format((float) $val, 2));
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
    $effectiveSelesai = $modulSiswa->effective_tgl_selesai;
    $isSingleQuizView = $activeSub || $subMateris->isEmpty();
    $riwayatList = $riwayatPercobaan ?? collect();
    $jmlPercobaan = $jumlahPercobaan ?? ($isSingleQuizView ? max($riwayatList->count(), (int) ($activeSub ? ($activeProg->jumlah_percobaan ?? 0) : ($modulSiswa->jumlah_percobaan ?? 0))) : 0);
    $batasPercobaan = $maxPercobaan ?? \App\Models\ModulSiswa::MAX_ATTEMPTS;
    $sisa = $sisaKesempatan ?? max(0, $batasPercobaan - $jmlPercobaan);
    $kadaluarsa = $isKadaluarsa ?? $modulSiswa->isPastDeadline();
    $belumMulai = $isBelumMulai ?? $modulSiswa->isBeforeStartDate();
    $bisaUlang = $canRetake ?? ($isSingleQuizView && !$kadaluarsa && !$belumMulai && $sisa > 0);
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

        <div class="d-inline-flex flex-column align-items-center p-4 rounded-4 mb-3" style="background: linear-gradient(135deg, #eff6ff, #dbeafe); min-width: 300px; margin: 0 auto;">
            <span class="text-uppercase small fw-bold text-primary" style="letter-spacing: 1px;">
                {{ $isSingleQuizView ? 'Skor Percobaan Terakhir (Nilai Akhir)' : 'Skor Nilai Akhir Modul' }}
            </span>
            <span class="display-3 fw-bold text-primary">{{ $formatSkor($displayScore) }}</span>
            <span class="text-muted small">dari total 100 poin</span>
            @if($kadaluarsa || ($isSingleQuizView && $sisa <= 0))
                <span class="badge bg-dark-subtle text-dark rounded-pill px-3 py-1 mt-2 fw-semibold">
                    <i class="fas fa-lock me-1"></i> Nilai Terakhir Terkunci
                </span>
            @endif
        </div>

        @if($isSingleQuizView)
            <div class="row g-3 justify-content-center mb-4 text-start" style="max-width: 720px; margin: 0 auto;">
                <div class="col-sm-4">
                    <div class="p-3 bg-light rounded-4 border h-100 text-center">
                        <small class="text-muted text-uppercase fw-bold d-block" style="font-size: 0.7rem;">Percobaan Terpakai</small>
                        <span class="fs-4 fw-bold text-dark">{{ $jmlPercobaan }} / {{ $batasPercobaan }}</span>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="p-3 rounded-4 border h-100 text-center {{ $sisa > 0 && !$kadaluarsa ? 'bg-success-subtle border-success-subtle' : 'bg-secondary-subtle' }}">
                        <small class="text-muted text-uppercase fw-bold d-block" style="font-size: 0.7rem;">Sisa Kesempatan</small>
                        <span class="fs-4 fw-bold {{ $sisa > 0 && !$kadaluarsa ? 'text-success' : 'text-secondary' }}">
                            {{ $kadaluarsa ? 0 : $sisa }}x
                        </span>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="p-3 bg-light rounded-4 border h-100 text-center">
                        <small class="text-muted text-uppercase fw-bold d-block" style="font-size: 0.7rem;">Batas Akses Modul</small>
                        <span class="fw-bold {{ $kadaluarsa ? 'text-danger' : 'text-dark' }} small d-block mt-1">
                            {{ $effectiveSelesai ? \Carbon\Carbon::parse($effectiveSelesai)->translatedFormat('d M Y') : 'Tanpa Batas' }}
                        </span>
                    </div>
                </div>
            </div>
        @endif

        <div class="alert alert-info border-0 rounded-4 small text-start mx-auto mb-4" style="max-width: 720px;">
            <i class="fas fa-info-circle me-1"></i>
            <strong>Ketentuan Nilai Kuis:</strong> Siswa dapat mengerjakan kuis maksimal <strong>{{ $batasPercobaan }}x percobaan</strong> (berhenti di percobaan ke-1 atau ke-2 tetap sah). <strong>Nilai akhir yang dipakai sistem dan masuk ke rekap adalah nilai dari percobaan paling terakhir</strong> (menimpa nilai sebelumnya, bukan nilai tertinggi atau rata-rata).
        </div>

        @if($kadaluarsa)
            <div class="alert alert-danger border-0 rounded-4 small text-start mx-auto mb-4" style="max-width: 720px;">
                <i class="fas fa-lock me-1"></i>
                <strong>Batas Waktu Akses Modul Berakhir:</strong> Batas tanggal akses modul ({{ \Carbon\Carbon::parse($effectiveSelesai)->translatedFormat('d F Y') }}) telah terlewati. Tombol mengulang Post Test dinonaktifkan dan skor percobaan terakhir Anda otomatis dikunci.
            </div>
        @elseif($isSingleQuizView && $sisa <= 0)
            <div class="alert alert-secondary border-0 rounded-4 small text-start mx-auto mb-4" style="max-width: 720px;">
                <i class="fas fa-lock me-1"></i>
                <strong>Batas Percobaan Tercapai:</strong> Anda sudah menggunakan seluruh {{ $batasPercobaan }}x kesempatan percobaan Post Test. Akses mengulang dikunci dan nilai percobaan ke-{{ $jmlPercobaan }} otomatis menjadi nilai akhir.
            </div>
        @endif

        <div class="d-flex justify-content-center flex-wrap gap-4 text-muted small mb-4">
            <div><i class="fas fa-calendar-alt text-primary me-1"></i> Tanggal: <strong>{{ \Carbon\Carbon::parse($displayDate)->translatedFormat('d F Y H:i') }}</strong></div>
            <div><i class="fas fa-stopwatch text-warning me-1"></i> Durasi: <strong>{{ $displayDurasi }} Menit</strong></div>
            @if($modulSiswa->modul->jp_formatted)
                <div><i class="fas fa-clock text-info me-1"></i> Jam Pelajaran: <strong>{{ $modulSiswa->modul->jp_formatted }} JP</strong></div>
            @endif
            <div><i class="fas fa-check-circle text-success me-1"></i> Total Soal: <strong>{{ $soals->count() }} Butir</strong></div>
        </div>

        <div class="d-flex justify-content-center gap-3 flex-wrap">
            @if($activeSub && isset($nextSubMateri) && $nextSubMateri && !$kadaluarsa)
                <a href="{{ route('siswa.modul.belajar', ['id' => $modulSiswa->id_modul_siswa, 'sub' => $nextSubMateri->id_sub_materi]) }}" class="btn btn-success rounded-pill px-4 py-2 fw-bold shadow-sm">
                    Lanjut Sub Materi: {{ $nextSubMateri->judul }} <i class="fas fa-arrow-right ms-1"></i>
                </a>
            @endif
            <a href="{{ $belajarUrl }}" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-bold">
                <i class="fas fa-book-reader me-1"></i> Baca Kembali Materi
            </a>
            @if($isSingleQuizView)
                @if($bisaUlang)
                    <form action="{{ $ulangUrl }}" method="POST" class="d-inline" onsubmit="return confirm('Anda memiliki sisa {{ $sisa }} kesempatan. Nilai percobaan baru nanti akan menimpa skor saat ini ({{ $formatSkor($displayScore) }}). Lanjutkan mengulang Post Test?');">
                        @csrf
                        <button type="submit" class="btn btn-outline-warning text-dark rounded-pill px-4 py-2 fw-bold">
                            <i class="fas fa-redo me-1"></i> Ulangi Post Test (Sisa {{ $sisa }}x)
                        </button>
                    </form>
                @else
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4 py-2 fw-bold" disabled title="{{ $kadaluarsa ? 'Batas waktu akses modul sudah lewat' : 'Batas maksimal 3x percobaan telah tercapai' }}">
                        <i class="fas fa-lock me-1"></i> {{ $kadaluarsa ? 'Deadline Lewat (Terkunci)' : 'Kesempatan Habis (3/3)' }}
                    </button>
                @endif
            @endif
            <a href="{{ route('siswa.modul.index') }}" class="btn btn-primary rounded-pill px-4 py-2 fw-bold">
                <i class="fas fa-th-large me-1"></i> Lihat Modul Lainnya
            </a>
        </div>
    </div>

    {{-- Riwayat Percobaan Kuis --}}
    @if($isSingleQuizView && $riwayatList->isNotEmpty())
        <div class="card border-0 shadow-sm rounded-4 p-4 mb-4 bg-white">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <h6 class="fw-bold text-dark mb-0">
                    <i class="fas fa-history text-primary me-2"></i>Riwayat Percobaan Post Test ({{ $riwayatList->count() }} dari {{ $batasPercobaan }})
                </h6>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-semibold small">
                    Nilai Akhir = Percobaan Paling Terakhir
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Percobaan</th>
                            <th>Waktu Selesai</th>
                            <th>Benar / Soal</th>
                            <th>Skor</th>
                            <th class="text-end">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($riwayatList as $riwayat)
                            @php $isTerakhir = $loop->last; @endphp
                            <tr class="{{ $isTerakhir ? 'table-primary' : '' }}">
                                <td class="fw-bold">Percobaan ke-{{ $riwayat->percobaan_ke }}</td>
                                <td class="small text-muted">{{ $riwayat->selesai_pada ? \Carbon\Carbon::parse($riwayat->selesai_pada)->translatedFormat('d M Y, H:i') : '-' }}</td>
                                <td class="small">{{ $riwayat->jumlah_benar !== null ? $riwayat->jumlah_benar . ' / ' . $riwayat->total_soal : ($riwayat->total_soal ?? $soals->count()) . ' soal' }}</td>
                                <td class="fw-bold">{{ $formatSkor($riwayat->nilai) }}</td>
                                <td class="text-end">
                                    @if($isTerakhir)
                                        <span class="badge bg-primary rounded-pill px-3 py-1">
                                            <i class="fas fa-check-circle me-1"></i> Dipakai Sistem (Nilai Akhir)
                                        </span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1">
                                            Tergantikan Percobaan Berikutnya
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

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
                        $subStats = ($subAttemptMap ?? [])[$sm->id_sub_materi] ?? null;
                        $subJml = $subStats['jumlahPercobaan'] ?? ($prog->jumlah_percobaan ?? 0);
                        $subSisa = $subStats['sisaKesempatan'] ?? max(0, $batasPercobaan - $subJml);
                    @endphp
                    <div class="p-3 bg-light rounded-4 border d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <span class="badge bg-primary rounded-pill px-2 py-1 me-1" style="font-size: 0.7rem;">Sub Materi #{{ $idx + 1 }}</span>
                            <strong class="text-dark">{{ $sm->judul }}</strong>
                            <div class="text-muted small mt-1">
                                {{ $sm->files->count() }} PDF &bull; {{ $sm->videos->count() }} Video &bull; {{ $sm->soals->count() }} Soal Post Test
                                @if($hasQuiz)
                                    &bull; Percobaan: <strong>{{ $subJml }}/{{ $batasPercobaan }}</strong>
                                    (Sisa: <strong>{{ $kadaluarsa ? 0 : $subSisa }}x</strong>)
                                @endif
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            @if($hasQuiz)
                                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 fw-bold">
                                    Nilai Terakhir: {{ $prog && $prog->nilai_kuis !== null ? $formatSkor($prog->nilai_kuis) : '-' }}
                                </span>
                                <a href="{{ route('siswa.modul.subMateri.hasil', [$modulSiswa->id_modul_siswa, $sm->id_sub_materi]) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold">
                                    {{ !$kadaluarsa && $subSisa > 0 ? 'Detail / Ulangi' : 'Lihat Riwayat' }}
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
