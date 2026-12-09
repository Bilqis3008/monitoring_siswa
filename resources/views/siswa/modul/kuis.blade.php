@extends('layouts.nav.siswa')

@section('title', 'Post Test Modul Pembelajaran - Siswa Magang')
@section('body-class', 'dashboard-page')

@php
    $activeSub = $subMateri ?? null;
    $belajarUrl = $activeSub
        ? route('siswa.modul.belajar', ['id' => $modulSiswa->id_modul_siswa, 'sub' => $activeSub->id_sub_materi])
        : route('siswa.modul.belajar', $modulSiswa->id_modul_siswa);
    $submitKuisUrl = $activeSub
        ? route('siswa.modul.subMateri.submitKuis', [$modulSiswa->id_modul_siswa, $activeSub->id_sub_materi])
        : route('siswa.modul.submitKuis', $modulSiswa->id_modul_siswa);
    $ulangKuisUrl = $activeSub
        ? route('siswa.modul.subMateri.ulangKuis', [$modulSiswa->id_modul_siswa, $activeSub->id_sub_materi])
        : route('siswa.modul.ulangKuis', $modulSiswa->id_modul_siswa);
    $attemptNo = $percobaanKe ?? 1;
    $maxAttempt = $maxPercobaan ?? \App\Models\ModulSiswa::MAX_ATTEMPTS;
    $sisaSetelahIni = $sisaKesempatan ?? max(0, $maxAttempt - $attemptNo);
    $skorLalu = $skorSebelumnya ?? null;
    $kadaluarsa = $isKadaluarsa ?? $modulSiswa->isPastDeadline();
    $bisaUlangTimeout = $canRetakeAfterTimeout ?? (!$kadaluarsa && (($jumlahPercobaan ?? 0) < $maxAttempt));
    $formatSkor = fn($val) => $val === null ? '-' : (fmod((float) $val, 1) == 0.0 ? number_format((float) $val, 0) : number_format((float) $val, 2));
@endphp

@push('styles')
    <style>
        .timer-box {
            position: sticky;
            top: 80px;
            z-index: 100;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            border: 2px solid #ef4444;
            padding: 12px 20px;
        }
        .option-card {
            border: 1.5px solid #e2e8f0;
            border-radius: 14px;
            padding: 14px 18px;
            background: #ffffff;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .option-card:hover {
            border-color: #3b82f6;
            background: #f8fafc;
        }
        .option-card input[type="radio"]:checked + .option-text {
            color: #1d4ed8;
            font-weight: 700;
        }
        .timeout-card {
            background: #ffffff;
            border-radius: 24px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 40px rgba(15, 23, 42, 0.06);
            max-width: 650px;
            margin: 40px auto;
            padding: 40px;
            text-align: center;
        }
        .cooldown-clock-box {
            background: #fef2f2;
            border: 2px dashed #f87171;
            border-radius: 20px;
            padding: 20px;
            display: inline-block;
            margin: 20px 0;
            min-width: 200px;
        }
    </style>
@endpush

@section('body')
<div class="container py-4">

    @if(session('success'))
        <div class="alert alert-success border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center bg-success-subtle text-success-emphasis">
            <i class="fas fa-check-circle fs-5 me-2"></i> <div>{{ session('success') }}</div>
        </div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning border-0 rounded-4 shadow-sm mb-4 d-flex align-items-center bg-warning-subtle text-warning-emphasis">
            <i class="fas fa-exclamation-triangle fs-5 me-2"></i> <div>{{ session('warning') }}</div>
        </div>
    @endif

    {{-- KONDISI 1: WAKTU SUDAH HABIS (COOLDOWN 1 MENIT UNTUK MENGULANG KUIS) --}}
    @if($isWaktuHabis)
        <div class="timeout-card">
            <div style="width: 70px; height: 70px; border-radius: 20px; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 20px auto;">
                <i class="fas fa-hourglass-end"></i>
            </div>

            <h4 class="fw-bold text-dark mb-2">Waktu Pengerjaan Post Test Telah Habis</h4>
            <p class="text-muted mb-3" style="line-height: 1.6;">
                Waktu pengerjaan Post Test untuk modul <strong>{{ $modulSiswa->modul->judul }}</strong> telah habis sebelum jawaban berhasil dikirimkan.
            </p>

            <div class="alert alert-secondary border-0 rounded-3 small text-muted mb-4">
                <i class="fas fa-info-circle me-1"></i> Sesuai aturan, Anda dapat <strong>mengulang kembali Post Test</strong> setelah jeda waktu tunggu selama <strong>1 menit (60 detik)</strong>.
            </div>

            @if(!$bisaUlangTimeout)
                <div class="alert alert-danger border-0 rounded-3 small mb-4">
                    <i class="fas fa-lock me-1"></i>
                    {{ $kadaluarsa ? 'Batas waktu akses modul sudah lewat sehingga Post Test tidak dapat diulang.' : 'Kesempatan percobaan kuis sudah mencapai batas maksimal.' }}
                </div>
                <a href="{{ $belajarUrl }}" class="btn btn-light rounded-pill px-4 py-3 fw-bold border">
                    Kembali ke Materi
                </a>
            @elseif($sisaCooldown > 0)
                <div class="cooldown-clock-box">
                    <span class="text-muted small text-uppercase fw-bold d-block mb-1" style="font-size: 0.72rem;">Dapat Mengulang Dalam</span>
                    <span id="cooldownTimerText" class="fs-1 fw-bold text-danger font-monospace">
                        00:{{ str_pad($sisaCooldown, 2, '0', STR_PAD_LEFT) }}
                    </span>
                </div>

                <div id="cooldownActionContainer" class="mt-2">
                    <button type="button" id="btnCooldownWait" class="btn btn-secondary rounded-pill px-5 py-3 fw-bold shadow-sm" disabled>
                        <i class="fas fa-spinner fa-spin me-2"></i> Menunggu Jeda 1 Menit...
                    </button>
                    <a href="{{ $belajarUrl }}" class="btn btn-light rounded-pill px-4 py-3 fw-bold border ms-2">
                        Kembali ke Materi
                    </a>
                </div>
            @else
                <div class="cooldown-clock-box bg-success-subtle border-success">
                    <span class="text-success small text-uppercase fw-bold d-block mb-1" style="font-size: 0.72rem;">Status Jeda</span>
                    <span class="fs-3 fw-bold text-success">
                        <i class="fas fa-check-circle me-1"></i> Siap Mengulang
                    </span>
                </div>

                <div class="d-flex justify-content-center align-items-center gap-3 mt-3 flex-wrap">
                    <form action="{{ $ulangKuisUrl }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-success rounded-pill px-5 py-3 fw-bold fs-6 shadow">
                            <i class="fas fa-redo me-2"></i> Mulai Ulang Post Test Sekarang
                        </button>
                    </form>
                    <a href="{{ $belajarUrl }}" class="btn btn-light rounded-pill px-4 py-3 fw-bold border">
                        Kembali ke Materi
                    </a>
                </div>
            @endif
        </div>

    {{-- KONDISI 2: KUIS SEDANG BERLANGSUNG --}}
    @else
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
            <div>
                <h5 class="fw-bold mb-1">
                    <i class="fas fa-edit text-primary me-2"></i>
                    Post Test: {{ $activeSub ? $activeSub->judul : $modulSiswa->modul->judul }}
                </h5>
                    <small class="text-muted">
                    @if($activeSub)
                        Modul: <strong>{{ $modulSiswa->modul->judul }}</strong> &bull;
                    @endif
                    Jawablah pertanyaan pilihan ganda berikut sebelum waktu habis.
                </small>
            </div>

            {{-- Floating Timer --}}
            <div class="timer-box d-flex align-items-center gap-3">
                <i class="fas fa-clock fa-2x text-danger"></i>
                <div>
                    <div class="small fw-bold text-muted text-uppercase" style="font-size: 0.7rem;">Sisa Waktu Pengerjaan</div>
                    <div class="fw-bold fs-4 text-danger font-monospace" id="countdownTimer">--:--</div>
                </div>
            </div>
        </div>

        {{-- Info Percobaan, Skor Terakhir & Ketentuan Penilaian --}}
        <div class="alert alert-info border-0 rounded-4 shadow-sm mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="badge bg-primary rounded-pill px-3 py-2 fw-bold">
                        Percobaan ke-{{ $attemptNo }} dari {{ $maxAttempt }}
                    </span>
                    <span class="badge bg-white text-dark border rounded-pill px-3 py-2 fw-semibold">
                        Sisa Kesempatan Mengulang: {{ $sisaSetelahIni }}x
                    </span>
                    @if($skorLalu !== null)
                        <span class="badge bg-warning-subtle text-dark border rounded-pill px-3 py-2 fw-semibold">
                            Skor Percobaan Terakhir: {{ $formatSkor($skorLalu) }}
                        </span>
                    @endif
                </div>
                @if($modulSiswa->effective_tgl_selesai)
                    <span class="small fw-semibold text-danger">
                        <i class="far fa-calendar-alt me-1"></i> Batas Akses: {{ \Carbon\Carbon::parse($modulSiswa->effective_tgl_selesai)->translatedFormat('d M Y') }}
                    </span>
                @endif
            </div>
            <div class="small text-dark mt-1">
                <i class="fas fa-info-circle me-1"></i>
                Nilai akhir yang masuk ke rekap sistem adalah <strong>nilai dari percobaan paling terakhir</strong> (menimpa nilai percobaan sebelumnya).
            </div>
        </div>

        <form id="quizForm" action="{{ $submitKuisUrl }}" method="POST">
            @csrf

            <div class="d-flex flex-column gap-4 mb-5">
                @foreach($soals as $idx => $soal)
                    <div class="card border-0 shadow-sm rounded-4 p-4">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="badge bg-primary rounded-pill px-3 py-1 fw-bold">Nomor {{ $idx + 1 }}</span>
                        </div>

                        <p class="fs-6 fw-semibold text-dark mb-4" style="line-height: 1.6;">{{ $soal->pertanyaan }}</p>

                        <div class="row g-3">
                            @foreach(['a' => $soal->opsi_a, 'b' => $soal->opsi_b, 'c' => $soal->opsi_c, 'd' => $soal->opsi_d] as $key => $opsi)
                                <div class="col-md-6">
                                    <label class="option-card w-100">
                                        <input type="radio" name="jawaban[{{ $soal->id_soal }}]" value="{{ $key }}" class="form-check-input mt-0" style="width: 20px; height: 20px;" required>
                                        <span class="option-text flex-grow-1">
                                            <strong>{{ strtoupper($key) }}.</strong> {{ $opsi }}
                                        </span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4 text-end bg-white">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="text-muted small">Periksa kembali semua jawaban Anda sebelum mengumpulkan.</span>
                    <button type="submit" id="submitBtn" class="btn btn-success rounded-pill px-5 py-3 fw-bold fs-6 shadow">
                        <i class="fas fa-paper-plane me-2"></i> Kumpulkan Jawaban Post Test
                    </button>
                </div>
            </div>
        </form>

        <!-- Modal Konfirmasi Pengumpulan Jawaban -->
        <div class="modal fade" id="confirmSubmitModal" tabindex="-1" aria-labelledby="confirmSubmitLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <div class="modal-header border-bottom p-4">
                        <div class="d-flex align-items-center gap-2">
                            <i class="fas fa-question-circle text-primary fs-4"></i>
                            <h5 class="modal-title fw-bold text-dark" id="confirmSubmitLabel">Konfirmasi Pengumpulan</h5>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4 text-center">
                        <p class="fs-6 text-dark mb-0">Apakah Anda yakin ingin mengumpulkan seluruh jawaban Post Test (Percobaan ke-{{ $attemptNo }} dari {{ $maxAttempt }})?</p>
                        <small class="text-muted d-block mt-2">Nilai percobaan ini akan otomatis menjadi nilai terakhir yang dipakai oleh sistem.</small>
                    </div>
                    <div class="modal-footer border-top p-3 px-4 d-flex justify-content-between">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Periksa Kembali</button>
                        <button type="button" class="btn btn-primary rounded-pill px-5 fw-bold" id="confirmSubmitBtn">
                            <i class="fas fa-paper-plane me-2"></i> Ya, Kumpulkan
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Waktu Habis Saat Sedang Mengerjakan Kuis -->
        <div class="modal fade" id="timeUpModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="timeUpLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow text-center p-3">
                    <div class="modal-body p-4">
                        <div style="width: 60px; height: 60px; border-radius: 16px; background: #fee2e2; color: #dc2626; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; margin: 0 auto 16px auto;">
                            <i class="fas fa-hourglass-end"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-2" id="timeUpLabel">Waktu Pengerjaan Telah Habis!</h5>
                        <p class="text-muted small mb-3">
                            Waktu pengerjaan Post Test telah habis sebelum Anda mengumpulkan jawaban. Sesuai aturan, Anda dapat <strong>mengulang kembali Post Test ini</strong> setelah jeda waktu tunggu 1 menit (60 detik).
                        </p>
                        
                        <div class="p-3 bg-light rounded-4 border mb-4">
                            <span class="text-muted small text-uppercase fw-bold d-block mb-1" style="font-size: 0.7rem;">Dapat Mengulang Dalam</span>
                            <span id="liveModalCooldownTimer" class="fs-2 fw-bold text-danger font-monospace">01:00</span>
                        </div>

                        <div id="modalRetryBtnBox">
                            <button type="button" class="btn btn-secondary rounded-pill px-5 py-2 fw-bold" disabled id="btnModalWait">
                                <i class="fas fa-spinner fa-spin me-2"></i> Menunggu Jeda 1 Menit...
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>

@push('scripts')
<script>
    @if($isWaktuHabis)
        // Logika Cooldown pada Halaman Waktu Habis
        let cooldownSeconds = {{ $sisaCooldown }};
        const timerText = document.getElementById('cooldownTimerText');
        const actionBox = document.getElementById('cooldownActionContainer');

        const canRetakeTimeout = {{ $bisaUlangTimeout ? 'true' : 'false' }};
        if (cooldownSeconds > 0 && timerText) {
            const cooldownInterval = setInterval(function() {
                cooldownSeconds--;
                if (cooldownSeconds <= 0) {
                    clearInterval(cooldownInterval);
                    timerText.textContent = "00:00";
                    if (!canRetakeTimeout) {
                        actionBox.innerHTML = `<a href="{{ $belajarUrl }}" class="btn btn-light rounded-pill px-4 py-3 fw-bold border">Kembali ke Materi</a>`;
                        return;
                    }
                    timerText.parentElement.className = "cooldown-clock-box bg-success-subtle border-success";
                    timerText.parentElement.innerHTML = `
                        <span class="text-success small text-uppercase fw-bold d-block mb-1" style="font-size: 0.72rem;">Status Jeda</span>
                        <span class="fs-3 fw-bold text-success"><i class="fas fa-check-circle me-1"></i> Siap Mengulang</span>
                    `;

                    actionBox.innerHTML = `
                        <form action="{{ $ulangKuisUrl }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success rounded-pill px-5 py-3 fw-bold fs-6 shadow">
                                <i class="fas fa-redo me-2"></i> Mulai Ulang Post Test Sekarang
                            </button>
                        </form>
                        <a href="{{ $belajarUrl }}" class="btn btn-light rounded-pill px-4 py-3 fw-bold border ms-2">
                            Kembali ke Materi
                        </a>
                    `;
                } else {
                    const secStr = String(cooldownSeconds).padStart(2, '0');
                    timerText.textContent = `00:${secStr}`;
                }
            }, 1000);
        }

    @else
        // Logika Timer Kuis yang Sedang Berjalan
        let remainingSeconds = Math.max(0, Math.floor({{ (int) $sisaDetik }}));
        const timerElement = document.getElementById('countdownTimer');
        const formElement = document.getElementById('quizForm');
        const submitBtn = document.getElementById('submitBtn');
        const confirmSubmitBtn = document.getElementById('confirmSubmitBtn');

        let isTimeExpired = false;

        function updateTimer() {
            if (remainingSeconds <= 0) {
                // STOP TIMER INTERVAL IMMEDIATELY
                clearInterval(timerInterval);
                isTimeExpired = true;
                timerElement.textContent = "00:00";

                // Nonaktifkan tombol submit kuis
                if (submitBtn) submitBtn.disabled = true;

                // Tampilkan Modal Waktu Habis dengan Jeda 1 Menit
                const timeUpEl = document.getElementById('timeUpModal');
                if (timeUpEl && typeof bootstrap !== 'undefined') {
                    const timeUpModal = new bootstrap.Modal(timeUpEl);
                    timeUpModal.show();

                    // Mulai hitung mundur jeda 60 detik di dalam modal
                    let modalCooldown = 60;
                    const modalTimerEl = document.getElementById('liveModalCooldownTimer');
                    const modalBtnBox = document.getElementById('modalRetryBtnBox');

                    const modalInterval = setInterval(function() {
                        modalCooldown--;
                        if (modalCooldown <= 0) {
                            clearInterval(modalInterval);
                            modalTimerEl.textContent = "00:00";
                            modalBtnBox.innerHTML = `
                                <form action="{{ $ulangKuisUrl }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-success rounded-pill px-5 py-3 fw-bold shadow">
                                        <i class="fas fa-redo me-2"></i> Mulai Ulang Post Test Sekarang
                                    </button>
                                </form>
                            `;
                        } else {
                            modalTimerEl.textContent = `00:${String(modalCooldown).padStart(2, '0')}`;
                        }
                    }, 1000);
                }
                return;
            }

            const minutes = Math.floor(remainingSeconds / 60);
            const seconds = Math.floor(remainingSeconds % 60);

            timerElement.textContent = 
                String(minutes).padStart(2, '0') + ":" + 
                String(seconds).padStart(2, '0');

            remainingSeconds--;
        }

        updateTimer();
        const timerInterval = setInterval(updateTimer, 1000);

        // Bootstrap 5 Modal Initialization
        const confirmModalEl = document.getElementById('confirmSubmitModal');
        let confirmModal = null;
        if (confirmModalEl && typeof bootstrap !== 'undefined') {
            confirmModal = new bootstrap.Modal(confirmModalEl);
        }

        // Handle submit button click
        submitBtn.addEventListener('click', function(e) {
            e.preventDefault();

            if (isTimeExpired) {
                alert('Waktu pengerjaan Post Test telah habis. Silakan ulangi Post Test setelah jeda 1 menit.');
                return;
            }
            
            // Cek validasi isian (apakah semua nomor sudah diisi)
            if (!formElement.checkValidity()) {
                formElement.reportValidity();
                return;
            }

            if (confirmModal) {
                confirmModal.show();
            } else {
                if (confirm('Apakah Anda yakin ingin mengumpulkan jawaban Post Test ini?')) {
                    formElement.submit();
                }
            }
        });

        // When user confirms in modal, submit form ONCE
        if (confirmSubmitBtn) {
            confirmSubmitBtn.addEventListener('click', function() {
                if (confirmModal) {
                    confirmModal.hide();
                }
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Mengirim Jawaban...';
                formElement.submit();
            });
        }
    @endif
</script>
@endpush
@endsection
