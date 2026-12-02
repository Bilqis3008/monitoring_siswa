<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('app.name'))</title>

    {{-- CSS utama --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/navbar/navbar.css') }}">

    @stack('styles')
</head>

<body class="@yield('body-class', 'bg-light')">

    <div class="top-info-bar d-none d-md-block">
        <div class="container">
            <div><i class="fas fa-clock"></i> 8:00AM - 4:00PM | Senin - Jum'at</div>
            <div><i class="fas fa-envelope"></i> bps1603@bps.go.id</div>
        </div>
    </div>
    <nav class="custom-navbar">
        <div class="container">
            <a class="navbar-brand" href="{{ route('siswa.siswa') }}">
                <img src="{{ asset('images/loogo.png') }}" alt="Logo BPS" width="40" class="me-2">
                <div class="brand-text">
                    <div class="subtitle">BADAN PUSAT STATISTIK</div>
                    <div class="main-title">KABUPATEN MUARA ENIM</div>
                </div>
            </a>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="nav-list ms-auto">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('siswa.siswa') ? 'active' : '' }}"
                            href="{{ route('siswa.siswa') }}">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('siswa.absensi') ? 'active' : '' }}"
                            href="{{ route('siswa.absensi') }}">Absensi & Kegiatan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('siswa.pengajuan') ? 'active' : '' }}"
                            href="{{ route('siswa.pengajuan') }}">Lupa Isi</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('siswa.modul*') ? 'active' : '' }}"
                            href="{{ route('siswa.modul.index') }}">Modul</a>
                    </li>
                    @php
                        $penilaianCount = 0;
                        if (auth()->check() && auth()->user() instanceof \App\Models\Siswa) {
                            $penilaianCount = \App\Models\Penilaian::where('nisn', auth()->user()->nisn)->count();
                        }
                    @endphp
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('siswa.laporan') ? 'active' : '' }}"
                            href="{{ route('siswa.laporan') }}">
                            Laporan
                            @if($penilaianCount > 0)
                                <span class="badge bg-danger rounded-pill ms-1" style="font-size: 0.7rem; padding: 0.25em 0.6em; vertical-align: text-top;">{{ $penilaianCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('siswa.profil') ? 'active' : '' }}"
                            href="{{ route('siswa.profil') }}">Profil</a>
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
    @stack('scripts')




</body>

</html>