<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'Aplikasi Absensi Harian Siswa') }}</title>

    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:400,600,700&display=fallback">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2.0/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="{{ asset('css/app-custom.css') }}">
    @stack('styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
@php
    /** @var \App\Models\User $authUser */
    $authUser = auth()->user();
    $canSeeNotifikasi = $authUser && ($authUser->isAdmin() || $authUser->isWaliKelas() || $authUser->isGuruPiket());
    $unreadCount = $canSeeNotifikasi ? $authUser->unreadNotifications()->count() : 0;
    $recentNotifications = $canSeeNotifikasi ? $authUser->notifications()->limit(5)->get() : collect();
    $pendingApprovalCount = ($authUser && $authUser->isAdmin()) ? \App\Models\User::where('is_approved', false)->count() : 0;
    $inisial = strtoupper(substr(trim($authUser->nama ?? 'U'), 0, 1));
@endphp
<div class="wrapper">

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <span class="nav-link font-weight-bold text-dark">
                    <i class="fas fa-school text-primary mr-1"></i> Aplikasi Absensi Harian Siswa
                </span>
            </li>
        </ul>

        <ul class="navbar-nav ml-auto align-items-center">
            <li class="nav-item d-none d-md-inline-block mr-2">
                <span class="badge badge-light border px-2 py-1 text-muted">
                    <i class="far fa-clock mr-1"></i> {{ now()->translatedFormat('l, d F Y') }} (WITA)
                </span>
            </li>

            @if ($canSeeNotifikasi)
                <li class="nav-item dropdown">
                    <a class="nav-link" data-toggle="dropdown" href="#" title="Notifikasi">
                        <i class="far fa-bell"></i>
                        @if ($unreadCount > 0)
                            <span class="badge badge-danger navbar-badge">{{ $unreadCount }}</span>
                        @endif
                    </a>
                    <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right shadow border-0">
                        <span class="dropdown-item dropdown-header font-weight-bold">
                            {{ $unreadCount }} Notifikasi Belum Dibaca
                        </span>
                        <div class="dropdown-divider"></div>
                        @forelse ($recentNotifications as $notif)
                            <a href="{{ route('notifikasi.index') }}" class="dropdown-item {{ is_null($notif->read_at) ? 'bg-light font-weight-bold' : '' }}">
                                <div class="text-truncate text-sm">
                                    <i class="fas fa-info-circle text-primary mr-1"></i>
                                    {{ $notif->data['judul'] ?? 'Informasi Absensi' }}
                                </div>
                                <div class="text-muted text-xs text-truncate">{{ $notif->data['pesan'] ?? '' }}</div>
                            </a>
                            <div class="dropdown-divider"></div>
                        @empty
                            <span class="dropdown-item text-center text-muted text-sm py-3">Belum ada notifikasi</span>
                            <div class="dropdown-divider"></div>
                        @endforelse
                        <a href="{{ route('notifikasi.index') }}" class="dropdown-item dropdown-footer text-primary font-weight-bold">
                            Lihat Semua Notifikasi
                        </a>
                    </div>
                </li>
            @endif

            <li class="nav-item ml-2">
                <a href="{{ route('profil.edit') }}" class="nav-link d-flex align-items-center">
                    @if ($authUser->fotoUrl())
                        <img src="{{ $authUser->fotoUrl() }}" alt="Foto" class="avatar-circle mr-2" style="width:28px;height:28px;">
                    @else
                        <span class="avatar-circle mr-2" style="width:28px;height:28px;font-size:0.78rem;">{{ $inisial }}</span>
                    @endif
                    <span class="d-none d-sm-inline font-weight-semibold text-dark">{{ $authUser->nama }}</span>
                </a>
            </li>
        </ul>
    </nav>

    <!-- Main Sidebar Container (Gelap Navy) -->
    <aside class="main-sidebar sidebar-dark-primary sidebar-navy-custom elevation-4">
        <a href="{{ route('dashboard') }}" class="brand-link d-flex align-items-center">
            <span class="avatar-circle mr-2" style="width:34px;height:34px;background:#2563eb;">
                <i class="fas fa-user-check"></i>
            </span>
            <span class="brand-text font-weight-bold">Absensi Siswa</span>
        </a>

        <div class="sidebar">
            <div class="user-panel mt-3 pb-3 mb-3 d-flex align-items-center">
                <div class="image">
                    @if ($authUser->fotoUrl())
                        <img src="{{ $authUser->fotoUrl() }}" class="avatar-circle" alt="User">
                    @else
                        <span class="avatar-circle">{{ $inisial }}</span>
                    @endif
                </div>
                <div class="info">
                    <a href="{{ route('profil.edit') }}" class="d-block text-white font-weight-bold text-truncate" style="max-width: 165px;">
                        {{ $authUser->nama }}
                    </a>
                    <span class="badge badge-info text-xs">{{ $authUser->roleLabel() }}</span>
                </div>
            </div>

            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                    <!-- Dashboard -->
                    <li class="nav-item">
                        <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <!-- Informasi Ketidakhadiran Siswa -->
                    @if ($authUser->isAdmin() || $authUser->isWaliKelas() || $authUser->isGuruPiket() || $authUser->isSekretarisKelas())
                        <li class="nav-item">
                            <a href="{{ route('ketidakhadiran.index') }}" class="nav-link {{ request()->routeIs('ketidakhadiran.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-user-clock"></i>
                                <p>Informasi Ketidakhadiran Siswa</p>
                            </a>
                        </li>
                    @endif

                    <!-- Master Data (Admin) -->
                    @if ($authUser->isAdmin())
                        @php $masterOpen = request()->routeIs('master.*'); @endphp
                        <li class="nav-item {{ $masterOpen ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $masterOpen ? 'active' : '' }}">
                                <i class="nav-icon fas fa-users-cog"></i>
                                <p>
                                    Master Data
                                    <i class="right fas fa-angle-left"></i>
                                    @if ($pendingApprovalCount > 0)
                                        <span class="badge badge-warning right mr-3">{{ $pendingApprovalCount }}</span>
                                    @endif
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('master.pengguna.index') }}" class="nav-link {{ request()->routeIs('master.pengguna.*') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>
                                            Pengguna
                                            @if ($pendingApprovalCount > 0)
                                                <span class="right badge badge-warning">{{ $pendingApprovalCount }}</span>
                                            @endif
                                        </p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('master.siswa.index') }}" class="nav-link {{ request()->routeIs('master.siswa.*') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Data Siswa</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('master.guru.index') }}" class="nav-link {{ request()->routeIs('master.guru.*') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Data Guru</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('master.admin.index') }}" class="nav-link {{ request()->routeIs('master.admin.*') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Data Admin</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif

                    <!-- Pengelolaan Data Sekolah -->
                    @if ($authUser->isAdmin())
                        @php $sekolahOpen = request()->routeIs('sekolah.*'); @endphp
                        <li class="nav-item {{ $sekolahOpen ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $sekolahOpen ? 'active' : '' }}">
                                <i class="nav-icon fas fa-school"></i>
                                <p>
                                    Pengelolaan Data Sekolah
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('sekolah.tahun-pelajaran.index') }}" class="nav-link {{ request()->routeIs('sekolah.tahun-pelajaran.*') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Tahun Pelajaran</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('sekolah.kelas.index') }}" class="nav-link {{ request()->routeIs('sekolah.kelas.*') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Kelas</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('sekolah.hari-libur.index') }}" class="nav-link {{ request()->routeIs('sekolah.hari-libur.*') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Hari Libur</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @elseif ($authUser->isWaliKelas())
                        <li class="nav-item">
                            <a href="{{ route('kelas-ampu.index') }}" class="nav-link {{ request()->routeIs('kelas-ampu.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-chalkboard-teacher"></i>
                                <p>Pengelolaan Data Sekolah</p>
                            </a>
                        </li>
                    @endif

                    <!-- Absensi -->
                    @if ($authUser->isAdmin() || $authUser->isWaliKelas() || $authUser->isGuruPiket())
                        <li class="nav-item">
                            <a href="{{ route('absensi.index') }}" class="nav-link {{ request()->routeIs('absensi.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-clipboard-check"></i>
                                <p>Absensi</p>
                            </a>
                        </li>
                    @elseif ($authUser->isSekretarisKelas())
                        @php $absenOpen = request()->routeIs('absensi.*'); @endphp
                        <li class="nav-item {{ $absenOpen ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ $absenOpen ? 'active' : '' }}">
                                <i class="nav-icon fas fa-clipboard-check"></i>
                                <p>
                                    Absensi
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                <li class="nav-item">
                                    <a href="{{ route('absensi.index') }}" class="nav-link {{ request()->routeIs('absensi.index') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Kelola Absensi Kelas</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('absensi.riwayat') }}" class="nav-link {{ request()->routeIs('absensi.riwayat') ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Riwayat Absensi Saya</p>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @elseif ($authUser->isSiswa())
                        <li class="nav-item">
                            <a href="{{ route('absensi.riwayat') }}" class="nav-link {{ request()->routeIs('absensi.riwayat') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-clipboard-list"></i>
                                <p>Absensi</p>
                            </a>
                        </li>
                    @endif

                    <!-- Import Data Absensi (Admin & Wali Kelas) -->
                    @if ($authUser->canImportAbsensi())
                        <li class="nav-item">
                            <a href="{{ route('import-absensi.index') }}" class="nav-link {{ request()->routeIs('import-absensi.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-file-import"></i>
                                <p>Import Data</p>
                            </a>
                        </li>
                    @endif

                    <!-- Cetak Rekapitulasi -->
                    @if ($authUser->canViewRekap())
                        <li class="nav-item">
                            <a href="{{ route('rekapitulasi.index') }}" class="nav-link {{ request()->routeIs('rekapitulasi.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-print"></i>
                                <p>Cetak Rekapitulasi</p>
                            </a>
                        </li>
                    @endif

                    <!-- Notifikasi -->
                    @if ($canSeeNotifikasi)
                        <li class="nav-item">
                            <a href="{{ route('notifikasi.index') }}" class="nav-link {{ request()->routeIs('notifikasi.*') ? 'active' : '' }}">
                                <i class="nav-icon fas fa-bell"></i>
                                <p>
                                    Notifikasi
                                    @if ($unreadCount > 0)
                                        <span class="right badge badge-danger">{{ $unreadCount }}</span>
                                    @endif
                                </p>
                            </a>
                        </li>
                    @endif

                    <!-- Profil Akun -->
                    <li class="nav-item">
                        <a href="{{ route('profil.edit') }}" class="nav-link {{ request()->routeIs('profil.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-user-circle"></i>
                            <p>Profil Akun</p>
                        </a>
                    </li>

                    <!-- Logout -->
                    <li class="nav-item mt-2">
                        <form action="{{ route('logout') }}" method="POST" id="logout-sidebar-form">
                            @csrf
                            <button type="submit" class="nav-link text-left w-100 border-0 bg-transparent text-danger">
                                <i class="nav-icon fas fa-sign-out-alt"></i>
                                <p>Logout</p>
                            </button>
                        </form>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <section class="content-header no-print">
            <div class="container-fluid">
                <div class="row mb-1 align-items-center">
                    <div class="col-sm-7">
                        <h1 class="m-0 font-weight-bold text-dark" style="font-size: 1.45rem;">
                            @yield('page_title', 'Dashboard')
                        </h1>
                    </div>
                    <div class="col-sm-5 text-sm-right mt-2 mt-sm-0">
                        @yield('page_actions')
                    </div>
                </div>
            </div>
        </section>

        <section class="content pb-4">
            <div class="container-fluid">
                @include('partials.alerts')
                @yield('content')
            </div>
        </section>
    </div>

    <footer class="main-footer text-sm no-print">
        <strong>Aplikasi Absensi Harian Siswa</strong> — SD/MI, SMP/MTs, SMA/SMK.
        <div class="float-right d-none d-sm-inline-block text-muted">
            Zona Waktu: Asia/Makassar
        </div>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2.0/dist/js/adminlte.min.js"></script>
@stack('scripts')
</body>
</html>
