<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <script>window.BASE_URL = @json(url('/'));</script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('app.name'))</title>

    {{-- CSS utama --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/navbar/navbar.css') }}">

    @stack('styles')
</head>

<body class="@yield('body-class', 'bg-light')">

    <div class="top-info-bar d-none d-md-block">
        <div class="container">
            @include('partials.info-atas')
        </div>
    </div>

    <nav class="custom-navbar">
        <div class="container">
            <a class="navbar-brand" href="{{ route('pembimbing.pembimbing') }}">
                <img src="{{ asset('images/loogo.png') }}" alt="Logo BPS" width="40" class="me-2">
                <div class="brand-text">
                    <div class="subtitle">BADAN PUSAT STATISTIK</div>
                    <div class="main-title">KABUPATEN MUARA ENIM</div>
                </div>
            </a>

            <button class="navbar-toggler" type="button" id="navbarToggler">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="navbar-collapse" id="navbarNav">
                <ul class="nav-list ms-auto">
                    <li class="nav-item">
                        <a class="nav-link {{ Route::is('pembimbing.pembimbing') ? 'active' : '' }}"
                            href="{{ route('pembimbing.pembimbing') }}">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ Route::is('pembimbing.siswa') ? 'active' : '' }}"
                            href="{{ route('pembimbing.siswa') }}">Daftar Siswa</a>
                    </li>
                    @php
                        $pbPendingCount = 0;
                        $pbPendingLaporanCount = 0;
                        $pbPendingLogbookCount = 0;
                        if (auth()->check() && auth()->user() instanceof \App\Models\Pembimbing) {
                            try {
                                $pbId = auth()->user()->id_pembimbing;
                                $pbPendingCount = \App\Models\PengajuanSiswa::where('status', 'pending')
                                    ->whereHas('siswa', fn ($q) => $q->where('id_pembimbing', $pbId))
                                    ->count();
                                $pbPendingLogbookCount = \App\Models\Logbook::where('status', 'pending')
                                    ->whereHas('siswa', fn ($q) => $q->where('id_pembimbing', $pbId))
                                    ->count();
                                $pbPendingLaporanCount = \App\Models\LaporanAkhir::where('status', 'pending')
                                    ->whereHas('siswa', fn ($q) => $q->where('id_pembimbing', $pbId))
                                    ->count();
                            } catch (\Throwable $e) {
                                $pbPendingCount = 0;
                                $pbPendingLaporanCount = 0;
                            }
                        }
                    @endphp
                    <li class="nav-item">
                        <a class="nav-link {{ Route::is('pembimbing.pengajuan') ? 'active' : '' }}"
                            href="{{ route('pembimbing.pengajuan') }}">
                            Persetujuan
                            @if($pbPendingCount + $pbPendingLogbookCount > 0)
                                <span class="badge bg-danger rounded-pill ms-1" style="font-size: 0.7rem; padding: 0.25em 0.55em; vertical-align: text-top;">{{ $pbPendingCount + $pbPendingLogbookCount }}</span>
                            @endif
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link {{ Route::is('pembimbing.modul*') ? 'active' : '' }}"
                            href="{{ route('pembimbing.modul.index') }}">Modul</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ Route::is('pembimbing.evaluasi*') ? 'active' : '' }}"
                            href="{{ route('pembimbing.evaluasi') }}">
                            Penilaian
                            @if($pbPendingLaporanCount > 0)
                                <span class="badge bg-danger rounded-pill ms-1" style="font-size: 0.7rem; padding: 0.25em 0.55em; vertical-align: text-top;">{{ $pbPendingLaporanCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ Route::is('pembimbing.profil') ? 'active' : '' }}"
                            href="{{ route('pembimbing.profil') }}">Profil</a>
                    </li>
                </ul>
                <form action="{{ route('logout') }}" method="post" class="ms-2">
                    @csrf
                    <button type="submit" class="btn-logout">LOGOUT</button>
                </form>
            </div>

        </div>
    </nav>

    @yield('body')

    {{-- JS utama --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const toggler = document.getElementById('navbarToggler');
            const collapse = document.getElementById('navbarNav');

            if (toggler && collapse) {
                toggler.addEventListener('click', function() {
                    collapse.classList.toggle('show');
                });
            }
        });
    </script>
    @stack('scripts')

</body>

</html>
