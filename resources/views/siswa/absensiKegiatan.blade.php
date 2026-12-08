@extends('layouts.nav.siswa')

@section('title', 'Absensi & Kegiatan - SIM Magang')
@section('body-class', 'absensi-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/siswa/absensiKegiatan-siswa.css') }}">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        window.tailwind = window.tailwind || {};
        window.tailwind.config = {
            corePlugins: { preflight: false }
        };
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .navbar-collapse.collapse {
            visibility: visible !important;
        }
    </style>
@endpush

@push('scripts')
    <script src="{{ asset('assets/js/siswa/absensi-kamera.js') }}"></script>
    <script src="{{ asset('assets/js/siswa/absensiKegiatan-siswa.js') }}"></script>
    <script src="{{ asset('assets/js/siswa/absensi-manual.js') }}"></script>
@endpush

@section('body')
    @php
        // Tab yang terbuka: dari session (setelah simpan) atau dari error validasi form Absensi Manual.
        $tabAktif = session('active_tab')
            ?? (($errors->hasBag('manual') && $errors->getBag('manual')->any()) ? 'manual' : 'absensi');
    @endphp
    <div class="page-wrapper" 
         data-absensi-detail="{{ route('siswa.absensi.detail') }}"
         data-logbook-detail="{{ route('siswa.logbook.detail') }}"
         data-absensi-store="{{ route('siswa.absensi.store') }}"
         data-csrf-token="{{ csrf_token() }}"
         data-storage-url="{{ asset('storage') }}">
        <div class="page-header">
            <div>
                <h2 class="page-title">Absensi & Kegiatan Harian</h2>
                <p class="page-subtitle">
                    Kelola kehadiran dan laporan aktivitas magang kamu di sini.
                </p>
            </div>

            <div class="current-date-badge">
                <i class="fas fa-calendar-alt"></i>
                <span id="currentDateDisplay">
                    {{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}
                </span>
            </div>
        </div>


        <!-- Notifications (Moved to Global Area) -->
        <div class="notifications-area">
            @if (session('success'))
                <div class="ui-alert ui-alert-success mb-4 p-3 rounded-3 bg-success bg-opacity-10 text-success border border-success border-opacity-20 d-flex align-items-center gap-2">
                    <i class="fas fa-check-circle"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="ui-alert ui-alert-danger mb-4 p-3 rounded-3 bg-danger bg-opacity-10 text-danger border border-danger border-opacity-20 d-flex align-items-center gap-2">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
        </div>

        <!-- Custom Tabs -->
        <div class="tabs-wrapper">
            <div class="tabs-nav" role="tablist">
                <button class="tab-button {{ $tabAktif === 'absensi' ? 'active' : '' }}" id="tab-absensi"
                    data-bs-toggle="pill" data-bs-target="#pills-absensi" type="button" role="tab"
                    aria-selected="{{ $tabAktif === 'absensi' ? 'true' : 'false' }}">
                    <i class="fas fa-calendar-check"></i>
                    <span>Absensi</span>
                </button>

                <button class="tab-button {{ $tabAktif === 'logbook' ? 'active' : '' }}" id="tab-logbook"
                    data-bs-toggle="pill" data-bs-target="#pills-logbook" type="button" role="tab"
                    aria-selected="{{ $tabAktif === 'logbook' ? 'true' : 'false' }}">
                    <i class="fas fa-edit"></i>
                    <span>Logbook</span>
                </button>

                <button class="tab-button {{ $tabAktif === 'manual' ? 'active' : '' }}" id="tab-manual"
                    data-bs-toggle="pill" data-bs-target="#pills-manual" type="button" role="tab"
                    aria-selected="{{ $tabAktif === 'manual' ? 'true' : 'false' }}">
                    <i class="fas fa-user-edit"></i>
                    <span>Absensi Manual</span>
                </button>
            </div>
        </div>

        <div class="tab-content" id="pills-tabContent">

            <!-- TAB ABSENSI -->
            <div class="tab-pane fade {{ $tabAktif === 'absensi' ? 'show active' : '' }}" id="pills-absensi"
                role="tabpanel">
                <div class="content-grid">
                    <!-- Left: Action Card -->
                    <div class="action-section">
                        <div class="ui-card">

                            <div class="clock-section">
                                <span class="clock-label">Waktu Saat Ini</span>
                                <h1 class="real-time-clock" id="realtimeClock">--:--</h1>
                                <div class="location-badge">
                                    <i class="fas fa-map-marker-alt fa-lg"></i>
                                    <span>{{ $user->perusahaan }}</span>
                                </div>
                            </div>

                            <div class="action-forms mt-4">
                                @if($isFinished)
                                    <div class="bg-primary bg-opacity-10 p-4 rounded-4 text-center border border-primary border-opacity-20">
                                        <div class="text-primary mb-2">
                                            <i class="fas fa-graduation-cap fa-3x"></i>
                                        </div>
                                        <h6 class="fw-bold text-dark mb-1">Masa Magang Berakhir</h6>
                                        <p class="text-muted small mb-0">Terima kasih telah menyelesaikan program magang. Fitur absensi telah dinonaktifkan.</p>
                                    </div>
                                @elseif($liburHariIni)
                                    <div class="rounded-2xl border {{ $liburHariIni['jenis'] === 'nasional' ? 'bg-rose-50 border-rose-200' : 'bg-amber-50 border-amber-200' }} p-4 text-center">
                                        <div class="w-12 h-12 rounded-xl mx-auto mb-2.5 flex items-center justify-center text-xl {{ $liburHariIni['jenis'] === 'nasional' ? 'bg-rose-100 text-rose-600' : 'bg-amber-100 text-amber-600' }}">
                                            <i class="fas {{ $liburHariIni['jenis'] === 'nasional' ? 'fa-calendar-times' : 'fa-umbrella-beach' }}"></i>
                                        </div>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold mb-1.5 {{ $liburHariIni['jenis'] === 'nasional' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $liburHariIni['jenis'] === 'nasional' ? 'Hari Libur Nasional' : 'Akhir Pekan Libur' }}
                                        </span>
                                        <h6 class="text-base font-bold text-slate-800 mb-1">{{ $liburHariIni['title'] }}</h6>
                                        @if(!empty($liburHariIni['description']))
                                            <p class="text-xs text-slate-600 mb-2">{{ $liburHariIni['description'] }}</p>
                                        @endif
                                        <p class="text-xs text-slate-500 mb-3">
                                            Absensi otomatis dinonaktifkan pada hari libur dan tidak dihitung sebagai alpa.
                                        </p>
                                        <button type="button" disabled
                                                class="w-full py-3 px-4 rounded-xl bg-slate-200 text-slate-500 font-bold text-sm border-0 cursor-not-allowed flex items-center justify-center gap-2">
                                            <i class="fas fa-ban"></i>
                                            <span>ABSENSI DINONAKTIFKAN</span>
                                        </button>
                                    </div>
                                @elseif (!$absensiHariIni)
                                    <!-- Check In Form -->
                                    <form id="formAbsensiMasuk" enctype="multipart/form-data">
                                        @csrf
                                        <input type="hidden" name="type" value="masuk">
                                        @include('siswa.partials.absen-kamera', ['label' => 'Foto Selfie di Lokasi'])

                                        <button class="btn-action-main btn-checkin" type="submit" disabled>
                                            <div class="icon-box-white">
                                                <i class="fas fa-fingerprint"></i>
                                            </div>
                                            <div class="btn-text-content">
                                                <span class="btn-title">ABSEN MASUK</span>
                                                <span class="btn-subtitle">Jadwal: {{ $jadwalMasuk }}</span>
                                            </div>
                                        </button>
                                    </form>
                                @elseif (in_array($absensiHariIni->status, ['izin', 'sakit']))
                                    <div class="bg-light p-4 rounded-4 text-center border">
                                        <div class="text-warning mb-2">
                                            <i class="fas fa-envelope-open-text fa-3x"></i>
                                        </div>
                                        <h6 class="fw-bold text-dark mb-1">Hari Ini Tercatat {{ ucfirst($absensiHariIni->status) }}</h6>
                                        <p class="text-muted small mb-0">Pengajuan izin kamu untuk hari ini sudah disetujui admin.</p>
                                    </div>
                                @elseif(!$absensiHariIni->jam_pulang)
                                    <!-- Check Out Form -->
                                    <form id="formAbsensiPulang" enctype="multipart/form-data">
                                        @csrf
                                        <input type="hidden" name="type" value="pulang">

                                        @include('siswa.partials.absen-kamera', ['label' => 'Foto Selfie Pulang'])

                                        <button class="btn-action-main btn-checkout" type="submit" disabled>
                                            <div class="icon-box-white">
                                                <i class="fas fa-sign-out-alt"></i>
                                            </div>
                                            <div class="btn-text-content">
                                                <span class="btn-title">ABSEN PULANG</span>
                                                <span class="btn-subtitle">Jadwal: {{ $jadwalPulang }}</span>
                                            </div>
                                        </button>
                                    </form>
                                @else
                                    <div class="bg-light p-4 rounded-4 text-center border">
                                        <div class="text-success mb-2">
                                            <i class="fas fa-check-double fa-3x"></i>
                                        </div>
                                        <h6 class="fw-bold text-dark mb-1">Absensi Selesai</h6>
                                        <p class="text-muted small mb-0">Kamu sudah melakukan absen masuk & pulang hari
                                            ini.</p>
                                    </div>
                                @endif

                                @unless ($isFinished)
                                    <a href="{{ route('siswa.izin') }}" class="btn btn-outline-secondary w-100 mt-3">
                                        <i class="fas fa-file-medical me-1"></i> Ajukan Izin / Sakit
                                    </a>
                                @endunless
                            </div>
                        </div>
                    </div>

                    <!-- Right: History & Status -->
                    <div class="history-section">
                        <div class="ui-card">
                            <div class="section-header">
                                <i class="fas fa-history"></i>
                                <h5>Riwayat Absensi</h5>
                            </div>
                            <div class="table-container">
                                <table class="ui-table">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Masuk</th>
                                            <th>Pulang</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($absensis as $absen)
                                            <tr>
                                                <td data-label="Tanggal" class="fw-bold">
                                                    {{ \Carbon\Carbon::parse($absen->tanggal)->translatedFormat('d M Y') }}
                                                </td>
                                                <td data-label="Masuk">
                                                    <div class="time-cell">
                                                        <span
                                                            class="time-val in">{{ $absen->jam_masuk ? \Carbon\Carbon::parse($absen->jam_masuk)->format('H:i') : '--:--' }}</span>
                                                        @if ($absen->foto_masuk)
                                                            <a href="{{ $absen->fotoUrl('masuk') }}"
                                                                target="_blank" class="img-link">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td data-label="Pulang">
                                                    <div class="time-cell">
                                                        <span
                                                            class="time-val out">{{ $absen->jam_pulang ? \Carbon\Carbon::parse($absen->jam_pulang)->format('H:i') : '--:--' }}</span>
                                                        @if ($absen->foto_pulang)
                                                            <a href="{{ $absen->fotoUrl('pulang') }}"
                                                                target="_blank" class="img-link">
                                                                <i class="fas fa-eye"></i>
                                                            </a>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td data-label="Status" class="text-center">
                                                    @if ($absen->verifikasi == 'verified')
                                                        <span class="badge-ui badge-success">
                                                            <i class="fas fa-check"></i>
                                                        </span>
                                                    @elseif($absen->verifikasi == 'rejected')
                                                        <span class="badge-ui badge-danger">
                                                            <i class="fas fa-times"></i>
                                                        </span>
                                                    @else
                                                        <span class="badge-ui badge-warning">
                                                            <i class="fas fa-clock"></i>
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-5 text-muted">Belum ada riwayat
                                                    absensi.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="history-footer">
                                <button class="btn-history-more" data-bs-toggle="modal"
                                    data-bs-target="#modalHistoryDetail">
                                    <i class="fas fa-external-link-alt"></i> Detail Lengkap
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- KALENDER KEHADIRAN & LIBUR NASIONAL (TAILWIND CSS) --}}
                @php
                    $calCurrentId = $calMonthStart->copy()->locale('id');
                    $calPrev = $calMonthStart->copy()->subMonthNoOverflow();
                    $calNext = $calMonthStart->copy()->addMonthNoOverflow();
                    $namaBulanList = [
                        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
                    ];
                    $tahunSekarang = (int) now()->year;
                    $tahunDipilih = (int) $calMonthStart->year;
                    $tahunList = range(min($tahunSekarang - 2, $tahunDipilih), max($tahunSekarang + 2, $tahunDipilih));
                    $isCurrentMonth = $calMonthStart->format('Y-m') === now(config('absensi.timezone'))->format('Y-m');
                @endphp
                <div class="mt-6 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4 pb-4 mb-4 border-b border-slate-100">
                        <div class="flex items-start gap-3">
                            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-lg shrink-0">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h5 class="text-base font-bold text-slate-800 m-0">
                                        Kalender Kehadiran &amp; Libur Nasional
                                    </h5>
                                    <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full text-xs font-extrabold bg-blue-600 text-white shadow-sm">
                                        <i class="far fa-calendar"></i>
                                        {{ $calCurrentId->translatedFormat('F Y') }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1 mb-0">
                                    Tanggal merah &amp; akhir pekan libur dikecualikan dari hitungan alpa.
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Hadir: {{ $rekapBulanIni['hadir'] }}</span>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">Izin/Sakit: {{ $rekapBulanIni['izin_sakit'] }}</span>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">Alpa: {{ $rekapBulanIni['alpa'] }}</span>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">Libur: {{ $rekapBulanIni['libur'] }}</span>

                            <div class="inline-flex flex-wrap items-center gap-1.5 ml-0 sm:ml-1">
                                <a href="{{ route('siswa.absensi', ['bulan' => $calPrev->format('Y-m')]) }}"
                                   class="w-8 h-8 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 flex items-center justify-center no-underline transition" title="Bulan Sebelumnya ({{ $calPrev->copy()->locale('id')->translatedFormat('F Y') }})">
                                    <i class="fas fa-chevron-left text-xs"></i>
                                </a>

                                <form method="GET" action="{{ route('siswa.absensi') }}" class="inline-flex items-center gap-1 m-0">
                                    <input type="hidden" name="bulan" id="calBulanHidden" value="{{ $calMonthStart->format('Y-m') }}">
                                    <select id="calSelectBulan" aria-label="Pilih Bulan"
                                            onchange="document.getElementById('calBulanHidden').value = document.getElementById('calSelectTahun').value + '-' + String(this.value).padStart(2, '0'); this.form.submit();"
                                            class="h-8 px-2 rounded-lg border border-blue-200 bg-blue-50/70 text-blue-800 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                                        @foreach($namaBulanList as $num => $namaBln)
                                            <option value="{{ $num }}" @selected((int) $calMonthStart->month === $num)>{{ $namaBln }}</option>
                                        @endforeach
                                    </select>
                                    <select id="calSelectTahun" aria-label="Pilih Tahun"
                                            onchange="document.getElementById('calBulanHidden').value = this.value + '-' + String(document.getElementById('calSelectBulan').value).padStart(2, '0'); this.form.submit();"
                                            class="h-8 px-2 rounded-lg border border-blue-200 bg-blue-50/70 text-blue-800 text-xs font-bold focus:outline-none focus:ring-2 focus:ring-blue-500 cursor-pointer">
                                        @foreach($tahunList as $thn)
                                            <option value="{{ $thn }}" @selected($tahunDipilih === $thn)>{{ $thn }}</option>
                                        @endforeach
                                    </select>
                                </form>

                                <a href="{{ route('siswa.absensi', ['bulan' => $calNext->format('Y-m')]) }}"
                                   class="w-8 h-8 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 flex items-center justify-center no-underline transition" title="Bulan Berikutnya ({{ $calNext->copy()->locale('id')->translatedFormat('F Y') }})">
                                    <i class="fas fa-chevron-right text-xs"></i>
                                </a>

                                @unless($isCurrentMonth)
                                    <a href="{{ route('siswa.absensi') }}"
                                       class="px-2.5 h-8 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center justify-center no-underline transition">
                                        Bulan Ini
                                    </a>
                                @endunless
                            </div>
                        </div>
                    </div>

                    {{-- Header Hari --}}
                    <div class="grid grid-cols-7 gap-1.5 text-center text-xs font-bold text-slate-400 uppercase mb-2">
                        <div>Sen</div>
                        <div>Sel</div>
                        <div>Rab</div>
                        <div>Kam</div>
                        <div>Jum</div>
                        <div class="{{ $weekendOff ? 'text-rose-500' : '' }}">Sab</div>
                        <div class="{{ $weekendOff ? 'text-rose-500' : '' }}">Min</div>
                    </div>

                    {{-- Grid Tanggal --}}
                    <div class="grid grid-cols-7 gap-1.5">
                        @foreach($calendarDays as $cell)
                            @if($cell === null)
                                <div class="min-h-[64px] rounded-xl bg-slate-50/60"></div>
                            @else
                                @php
                                    $hol = $cell['holiday'];
                                    $absen = $cell['absensi'];
                                    $boxClass = 'bg-white border-slate-200 text-slate-700';
                                    $badgeHtml = '';

                                    if ($hol) {
                                        $boxClass = 'bg-rose-50 border-rose-200 text-rose-700';
                                        $badgeHtml = '<span class="text-[10px] font-bold leading-tight text-rose-700 line-clamp-2">' . e($hol->title) . '</span>';
                                    } elseif ($cell['is_off']) {
                                        $boxClass = 'bg-slate-100 border-slate-200 text-slate-500';
                                        $badgeHtml = '<span class="text-[10px] font-semibold text-slate-400">Akhir Pekan</span>';
                                    } elseif ($absen) {
                                        if (in_array($absen->status, ['hadir', 'terlambat'], true)) {
                                            $boxClass = 'bg-emerald-50 border-emerald-200 text-emerald-800';
                                            $badgeHtml = '<span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700">' . ($absen->status === 'terlambat' ? 'Telat' : 'Hadir') . '</span>';
                                        } elseif (in_array($absen->status, ['izin', 'sakit'], true)) {
                                            $boxClass = 'bg-amber-50 border-amber-200 text-amber-800';
                                            $badgeHtml = '<span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-amber-100 text-amber-800">' . ucfirst($absen->status) . '</span>';
                                        } elseif ($absen->status === 'alpa') {
                                            $boxClass = 'bg-red-50 border-red-200 text-red-700';
                                            $badgeHtml = '<span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-red-100 text-red-700">Alpa</span>';
                                        }
                                    } elseif ($cell['is_alpa']) {
                                        $boxClass = 'bg-red-50 border-red-200 text-red-700';
                                        $badgeHtml = '<span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-red-100 text-red-700">Alpa</span>';
                                    }

                                    if ($cell['is_today']) {
                                        $boxClass .= ' ring-2 ring-blue-500 ring-offset-1';
                                    }
                                @endphp
                                <div class="min-h-[64px] rounded-xl border p-1.5 flex flex-col justify-between {{ $boxClass }}"
                                     title="{{ $hol ? $hol->title . ($hol->description ? ' — ' . $hol->description : '') : ($cell['is_off'] ? 'Akhir Pekan Libur' : '') }}">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold">{{ $cell['day'] }}</span>
                                        @if($cell['is_today'])
                                            <span class="w-2 h-2 rounded-full bg-blue-600 inline-block" title="Hari Ini"></span>
                                        @endif
                                    </div>
                                    <div class="mt-1 overflow-hidden">
                                        {!! $badgeHtml !!}
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    {{-- Legenda & Daftar Libur Bulan Ini --}}
                    <div class="mt-4 pt-3 border-t border-slate-100 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
                            <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-rose-100 border border-rose-300 inline-block"></span> Tanggal Merah</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-slate-200 border border-slate-300 inline-block"></span> Akhir Pekan ({{ $weekendOff ? 'Libur' : 'Masuk' }})</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-emerald-100 border border-emerald-300 inline-block"></span> Hadir</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-amber-100 border border-amber-300 inline-block"></span> Izin/Sakit</span>
                            <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-red-100 border border-red-300 inline-block"></span> Alpa</span>
                        </div>
                    </div>

                    @if($holidaysInMonth->isNotEmpty())
                        <div class="mt-3 p-3.5 rounded-xl bg-rose-50/70 border border-rose-100">
                            <div class="text-xs font-bold text-rose-700 mb-2 flex items-center gap-1.5">
                                <i class="fas fa-flag"></i> Daftar Tanggal Merah Bulan {{ $calCurrentId->translatedFormat('F Y') }}:
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                @foreach($holidaysInMonth as $hol)
                                    <div class="bg-white rounded-lg border border-rose-100 px-3 py-2 flex items-start gap-2.5">
                                        <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[11px] font-bold shrink-0">
                                            {{ $hol->date->copy()->locale('id')->translatedFormat('d M') }}
                                        </span>
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-slate-800 truncate" title="{{ $hol->title }}">{{ $hol->title }}</div>
                                            @if($hol->description)
                                                <div class="text-[11px] text-slate-500 truncate">{{ $hol->description }}</div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- TAB LOGBOOK -->
            <div class="tab-pane fade {{ $tabAktif === 'logbook' ? 'show active' : '' }}" id="pills-logbook"
                role="tabpanel">
                <div class="content-grid">
                    <!-- Form Input Logbook -->
                    <div class="logbook-form-section">
                        <div class="ui-card">
                            @if($isFinished)
                                <div class="text-center py-4">
                                    <div class="bg-primary bg-opacity-10 p-4 rounded-4 text-center border border-primary border-opacity-20">
                                        <div class="text-primary mb-2">
                                            <i class="fas fa-book fa-3x"></i>
                                        </div>
                                        <h6 class="fw-bold text-dark mb-1">Logbook Selesai</h6>
                                        <p class="text-muted small mb-0">Masa magang Anda telah berakhir. Anda tetap dapat melihat seluruh riwayat kegiatan.</p>
                                    </div>
                                </div>
                            @elseif (!$logbookHariIni)
                                <form action="{{ route('siswa.logbook.store') }}" method="POST"
                                    enctype="multipart/form-data">
                                    @csrf
                                    <input type="hidden" name="tanggal" value="{{ date('Y-m-d') }}">

                                    @if ($errors->any())
                                        <div class="alert alert-danger p-2 mb-3 small">
                                            <ul class="mb-0">
                                                @foreach ($errors->all() as $error)
                                                    <li>{{ $error }}</li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif
                                    <div class="form-group text-center mb-4">
                                        <div class="clock-section">
                                            <span class="clock-label">Waktu Saat Ini</span>
                                            <h1 class="real-time-clock" id="logbookRealtimeClock">--:--</h1>
                                            <div class="location-badge">
                                                <i class="fas fa-map-marker-alt fa-lg"></i>
                                                <span>{{ $user->perusahaan }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label-custom">Deskripsi Kegiatan</label>
                                        <textarea name="kegiatan" class="form-control-custom" rows="5"
                                            placeholder="Tuliskan detail pekerjaan, kendala, atau hasil hari ini..." required></textarea>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label-custom">Foto Bukti (Opsional)</label>
                                        <input type="file" name="foto" class="form-control-custom" accept="image/*">
                                    </div>
                                    <button type="submit" class="btn-submit">
                                        <i class="fas fa-paper-plane me-2"></i> Simpan Kegiatan
                                    </button>
                                </form>
                            @else
                                <div class="text-center py-4">
                                    <div class="bg-light p-4 rounded-4 text-center border">
                                        <div class="text-success mb-2">
                                            <i class="fas fa-check-double fa-3x"></i>
                                        </div>
                                        <h6 class="fw-bold text-dark mb-1">Kegiatan Selesai</h6>
                                        <p class="text-muted small mb-0">Kamu sudah mengisi laporan kegiatan hari ini.</p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- History Logbook List -->
                    <div class="logbook-history-section">
                        <div class="ui-card">
                            <div class="section-header">
                                <i class="fas fa-tasks"></i>
                                <h5>Riwayat Kegiatan</h5>
                            </div>

                            <div class="table-container">
                                <table class="ui-table">
                                    <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Jam</th>
                                            <th>Detail Pekerjaan</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($logbooks as $log)
                                            <tr>
                                                <td data-label="Tanggal" class="w-nowrap fw-bold">
                                                    {{ \Carbon\Carbon::parse($log->tanggal)->translatedFormat('d M Y') }}
                                                </td>
                                                <td data-label="Jam">
                                                    <span class="badge bg-light text-dark border">
                                                        {{ $log->created_at ? $log->created_at->format('H:i') : '--:--' }}
                                                    </span>
                                                </td>
                                                <td data-label="Detail">
                                                    <div class="log-content-wrapper">
                                                        <div class="text-dark">
                                                            {{ Str::limit($log->kegiatan, 120) }}
                                                        </div>
                                                        @if ($log->catatan_pembimbing)
                                                            <div
                                                                class="mt-2 p-2 rounded-3 bg-light border-start border-3 border-primary small">
                                                                <span class="text-primary fw-bold">Catatan:</span>
                                                                "{{ $log->catatan_pembimbing }}"
                                                            </div>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td data-label="Status" class="text-center">
                                                    @if ($log->status == 'verified')
                                                        <span class="badge-ui badge-success">
                                                            <i class="fas fa-check"></i>
                                                        </span>
                                                    @elseif($log->status == 'rejected')
                                                        <span class="badge-ui badge-danger">
                                                            <i class="fas fa-times"></i>
                                                        </span>
                                                    @else
                                                        <span class="badge-ui badge-warning">
                                                            <i class="fas fa-clock"></i>
                                                        </span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="4" class="text-center py-5 text-muted">Belum ada riwayat
                                                    kegiatan.</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB ABSENSI MANUAL (dulu "Lupa Isi") -->
            <div class="tab-pane fade {{ $tabAktif === 'manual' ? 'show active' : '' }}" id="pills-manual" role="tabpanel">
                @include('siswa.partials.absensi-manual')
            </div>
        </div>
    </div>

    <!-- Modal Riwayat Detai (Floating Above) -->
    <div class="modal fade" id="modalHistoryDetail" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content modal-content-premium">
                <div class="modal-header-premium">
                    <div class="d-flex align-items-center gap-3">
                        <div class="header-icon">
                            <i class="fas fa-history text-white"></i>
                        </div>
                        <div>
                            <h5 class="modal-title text-white fw-bold mb-0">Riwayat Lengkap</h5>
                            <p class="modal-subtitle text-white-50">Lihat semua data absensi dan kegiatan kamu.</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-0">
                    <!-- Tab Switcher inside Modal -->
                    <div class="modal-tab-nav">
                        <button class="modal-tab-btn btn-modal-tab active" data-tab="absensi">
                            <i class="fas fa-calendar-check me-1"></i> Absensi
                        </button>
                        <button class="modal-tab-btn btn-modal-tab" data-tab="kegiatan">
                            <i class="fas fa-edit me-1"></i> Kegiatan
                        </button>
                    </div>

                    <!-- Navigation Bar -->
                    <div class="pagination-nav-bar px-4 py-3">
                        <button id="btnPrevPage" class="btn-nav-page">
                            <i class="fas fa-chevron-left me-1"></i> Sebelumnya
                        </button>
                        <div class="page-indicator fw-bold text-primary">
                            Halaman <span id="currentPageNum">1</span>
                        </div>
                        <button id="btnNextPage" class="btn-nav-page">
                            Selanjutnya <i class="fas fa-chevron-right ms-1"></i>
                        </button>
                    </div>

                    <!-- Content Area -->
                    <div class="history-table-wrapper px-3 pb-3">
                        <div id="absensiTableArea">
                            <table class="history-detail-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Detail Waktu</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody id="historyAbsensiBody">
                                    <!-- AJAX Content -->
                                </tbody>
                            </table>
                        </div>

                        <div id="kegiatanTableArea" class="hidden">
                            <table class="history-detail-table">
                                <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Waktu</th>
                                        <th class="min-w-250">Kegiatan</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody id="historyKegiatanBody">
                                    <!-- AJAX Content -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
