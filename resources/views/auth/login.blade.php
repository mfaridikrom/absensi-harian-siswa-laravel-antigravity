<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — {{ config('app.name', 'Aplikasi Absensi Harian Siswa') }}</title>

    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:400,600,700&display=fallback">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2.0/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="{{ asset('css/app-custom.css') }}">
</head>
<body class="hold-transition login-page login-page-custom">
<div class="login-box" style="width: 420px; max-width: 94vw;">
    <div class="text-center mb-3 text-white">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2 shadow"
             style="width:58px;height:58px;background:#2563eb;font-size:1.5rem;">
            <i class="fas fa-user-check"></i>
        </div>
        <h3 class="font-weight-bold mb-0">Absensi Harian Siswa</h3>
        <small class="text-light">SD/MI &bull; SMP/MTs &bull; SMA/SMK</small>
    </div>

    <div class="card login-card-custom">
        <div class="card-body login-card-body p-4" style="border-radius: 16px;">
            <p class="login-box-msg text-muted mb-3">Silakan masuk menggunakan akun Anda</p>

            @if (session('success'))
                <div class="alert alert-success py-2 text-sm">
                    <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                </div>
            @endif

            @if (session('info'))
                <div class="alert alert-info py-2 text-sm">
                    <i class="fas fa-info-circle mr-1"></i> {{ session('info') }}
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger py-2 text-sm">
                    <i class="fas fa-exclamation-circle mr-1"></i> {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger py-2 text-sm">
                    <i class="fas fa-exclamation-circle mr-1"></i> {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.submit') }}" method="POST">
                @csrf
                <div class="form-group mb-3">
                    <label for="login" class="text-sm font-weight-semibold text-dark">Username atau Email</label>
                    <div class="input-group">
                        <input type="text"
                               name="login"
                               id="login"
                               value="{{ old('login') }}"
                               class="form-control @error('login') is-invalid @enderror"
                               placeholder="Masukkan username atau email"
                               required
                               autofocus>
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-user text-muted"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="form-group mb-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <label for="password" class="text-sm font-weight-semibold text-dark mb-1">Kata Sandi</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-weight-semibold text-primary">
                            Lupa kata sandi?
                        </a>
                    </div>
                    <div class="input-group">
                        <input type="password"
                               name="password"
                               id="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="Masukkan kata sandi"
                               required>
                        <div class="input-group-append">
                            <div class="input-group-text">
                                <span class="fas fa-lock text-muted"></span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row align-items-center mt-3 mb-3">
                    <div class="col-7">
                        <div class="icheck-primary">
                            <input type="checkbox" id="remember" name="remember" value="1">
                            <label for="remember" class="text-sm text-muted font-weight-normal mb-0">
                                Ingat saya
                            </label>
                        </div>
                    </div>
                    <div class="col-5">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="fas fa-sign-in-alt mr-1"></i> Masuk
                        </button>
                    </div>
                </div>
            </form>

            <div class="text-center my-3 position-relative">
                <hr class="my-2">
                <span class="px-2 bg-white text-muted text-xs" style="position:relative;top:-19px;">atau</span>
            </div>

            <a href="{{ route('auth.google') }}" class="btn btn-outline-danger btn-block font-weight-semibold mb-3" style="margin-top:-12px;">
                <i class="fab fa-google mr-2"></i> Masuk dengan Google
            </a>

            <div class="text-center text-sm text-muted mb-0">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-weight-bold text-primary">Daftar Akun</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2.0/dist/js/adminlte.min.js"></script>
</body>
</html>
