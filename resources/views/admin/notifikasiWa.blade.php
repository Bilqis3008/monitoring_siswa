@extends('layouts.nav.admin')

@section('title', 'Notifikasi WA - Monitoring Siswa')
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
    $labelPenerima = ['ortu' => 'Orang tua', 'pembimbing' => 'Pembimbing sekolah', 'guru' => 'Pembimbing sekolah'];
    $labelMode = [
        'log' => 'LOG — tidak ada WA yang dikirim, hanya dicatat',
        'test' => 'TEST — semua WA dialihkan ke nomor uji developer',
        'live' => 'LIVE — WA dikirim sungguhan ke orang tua dan pembimbing sekolah',
    ];
    // Contoh data untuk pratinjau format pesan.
    $contoh = [
        'absensi' => ['nama' => 'Ilham Ilham', 'jenis_absensi' => 'masuk', 'tanggal' => '25/11/2026', 'waktu' => '08:15:07', 'keterangan' => 'Terlambat 30 menit'],
        'izin' => ['nama' => 'Ilham Ilham', 'jenis_izin' => 'sakit', 'tanggal' => '30/11/2026 s.d. 01/12/2026', 'keterangan' => 'Disetujui admin'],
    ];
@endphp

@section('body')
<div class="izin-wrapper">
    <div class="izin-header">
        <div>
            <h3 class="izin-title">Notifikasi WA</h3>
            <p class="izin-subtitle">Pemberitahuan kehadiran ke orang tua dan guru pembimbing sekolah. Nomor tujuan diatur di data akun peserta (Kelola Akun).</p>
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
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
    @endif

    <ul class="nav nav-pills mb-3 gap-1">
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'riwayat' ? 'active' : '' }}" href="{{ route('admin.notifikasiWa') }}">Riwayat</a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'format' ? 'active' : '' }}" href="{{ route('admin.notifikasiWa', ['tab' => 'format']) }}">Format Pesan</a>
        </li>
    </ul>

    @if ($tab === 'riwayat')
        <div class="izin-card">
            @if ($notifikasis->isEmpty())
                <p class="text-muted mb-0">Belum ada notifikasi.</p>
            @else
                <div class="table-responsive">
                    <table class="table izin-tabel mb-0">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>Peserta</th>
                                <th>Jenis & Tujuan</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($notifikasis as $n)
                                <tr>
                                    <td data-label="Waktu" class="small">{{ $n->created_at->translatedFormat('d M Y H:i') }}</td>
                                    <td data-label="Peserta">{{ $n->siswa?->nama ?? '-' }}</td>
                                    <td data-label="Jenis & Tujuan">
                                        {{ $labelJenis[$n->jenis] ?? $n->jenis }}
                                        <span class="d-block small text-muted">{{ $labelPenerima[$n->penerima] ?? $n->penerima }} · {{ $n->nomorSamaran() }}</span>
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
    @else
        <p class="small text-muted">
            Ubah isi pesan sesuka hati. Teks di dalam kurung kurawal seperti <code>{nama}</code> akan diganti otomatis saat pesan dikirim
            (klik penandanya untuk menyisipkan). Format WhatsApp: <code>*tebal*</code>, <code>_miring_</code>.
        </p>

        <form method="POST" action="{{ route('admin.notifikasiWa.simpanFormat') }}" id="formFormatWa">
            @csrf
            @method('PUT')
            <div class="row g-3">
                @foreach ($formats as $kode => $f)
                    @php $grup = str_starts_with($kode, 'izin') ? 'izin' : 'absensi'; @endphp
                    <div class="col-lg-6">
                        <div class="izin-card h-100">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h5 class="izin-card__title mb-0">{{ $f['judul'] }}</h5>
                                @if ($f['diubah'])
                                    <span class="izin-badge izin-badge--pending">Diubah</span>
                                @else
                                    <span class="izin-badge izin-badge--ok">Bawaan</span>
                                @endif
                            </div>

                            <textarea name="format[{{ $kode }}]" rows="10" maxlength="1500" class="form-control font-monospace small wa-format"
                                data-contoh='@json($contoh[$grup])' aria-label="{{ $f['judul'] }}">{{ old("format.$kode", $f['isi']) }}</textarea>

                            <div class="d-flex flex-wrap gap-1 my-2">
                                @foreach ($f['penanda'] as $penanda => $arti)
                                    <button type="button" class="btn btn-light btn-sm border wa-penanda" data-penanda="{{ $penanda }}" title="{{ $arti }}">{{ $penanda }}</button>
                                @endforeach
                            </div>

                            <div class="small text-muted mb-1">Pratinjau (contoh data):</div>
                            <div class="wa-pratinjau"></div>

                            @if ($f['diubah'])
                                <button type="submit" form="kembalikan-{{ $kode }}" class="btn btn-link btn-sm px-0 mt-2"
                                    onclick="return confirm('Kembalikan format ini ke bawaan?')">
                                    <i class="fas fa-undo me-1"></i> Kembalikan ke bawaan
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex justify-content-end mt-3">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Format</button>
            </div>
        </form>

        {{-- Form terpisah (form tidak boleh bersarang) untuk tombol "Kembalikan ke bawaan" --}}
        @foreach ($formats as $kode => $f)
            @if ($f['diubah'])
                <form method="POST" action="{{ route('admin.notifikasiWa.kembalikanFormat', $kode) }}" id="kembalikan-{{ $kode }}" class="d-none">
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        @endforeach
    @endif
</div>
@endsection

@if ($tab === 'format')
    @push('scripts')
    <script>
        (function () {
            const escape = (s) => s.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

            // Tampilkan seperti di WhatsApp: *tebal*, _miring_, ganti penanda dengan contoh data.
            function pratinjau(textarea) {
                const contoh = JSON.parse(textarea.dataset.contoh);
                let teks = escape(textarea.value).replace(/\{([a-z_]+)\}/g, (m, k) => (k in contoh ? escape(contoh[k]) : m));
                teks = teks.replace(/\*([^*\n]+)\*/g, '<strong>$1</strong>').replace(/(^|\s)_([^_\n]+)_/g, '$1<em>$2</em>');
                textarea.closest('.izin-card').querySelector('.wa-pratinjau').innerHTML = teks;
            }

            document.querySelectorAll('.wa-format').forEach((t) => {
                pratinjau(t);
                t.addEventListener('input', () => pratinjau(t));
            });

            document.querySelectorAll('.wa-penanda').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const t = btn.closest('.izin-card').querySelector('.wa-format');
                    const awal = t.selectionStart ?? t.value.length;
                    t.setRangeText(btn.dataset.penanda, awal, t.selectionEnd ?? awal, 'end');
                    t.focus();
                    pratinjau(t);
                });
            });
        })();
    </script>
    @endpush
@endif
