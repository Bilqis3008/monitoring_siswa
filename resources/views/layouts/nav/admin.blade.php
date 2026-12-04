<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('app.name'))</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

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
            <a class="navbar-brand" href="{{ route('admin.admin') }}">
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
                        <a class="nav-link {{ Route::is('admin.admin') ? 'active' : '' }}" href="{{ route('admin.admin') }}">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ Route::is('admin.kelolaSiswa') || Route::is('admin.kelolaPembimbing') ? 'active' : '' }}" href="{{ route('admin.kelolaSiswa') }}">Kelola Akun</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ Route::is('admin.rekap') ? 'active' : '' }}" href="{{ route('admin.rekap') }}">Rekap</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ Route::is('admin.absensi*') ? 'active' : '' }}" href="{{ route('admin.absensi') }}">Absensi</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ Route::is('admin.holidays*') ? 'active' : '' }}" href="{{ route('admin.holidays.index') }}">Kalender Libur</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ Route::is('admin.izin') ? 'active' : '' }}" href="{{ route('admin.izin') }}">Izin</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ Route::is('admin.masterData') ? 'active' : '' }}" href="{{ route('admin.masterData') }}">Data Master</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ Route::is('admin.profil') ? 'active' : '' }}" href="{{ route('admin.profil') }}">Profil</a>
                    </li>
                </ul>
                <form action="{{ route('logout') }}" method="post" class="btn-logout-pimpinan">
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