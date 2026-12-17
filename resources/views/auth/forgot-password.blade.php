<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lupa Kata Sandi — {{ config('app.name', 'Aplikasi Absensi Harian Siswa') }}</title>

    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:400,600,700&display=fallback">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2.0/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="{{ asset('css/app-custom.css') }}">
</head>
<body class="hold-transition login-page login-page-custom">
<div class="login-box" style="width: 420px; max-width: 94vw;">
    <div class="text-center mb-3 text-white">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2 shadow"
             style="width:56px;height:56px;background:#2563eb;font-size:1.45rem;">
            <i class="fas fa-key"></i>
        </div>
        <h3 class="font-weight-bold mb-0">Lupa Kata Sandi</h3>
        <small class="text-light">Atur ulang kata sandi melalui email</small>
    </div>

    <div class="card login-card-custom">
        <div class="card-body login-card-body p-4" style="border-radius: 16px;">
            <p class="text-muted text-sm mb-3">
                Masukkan alamat email akun Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi.
            </p>

            @if (session('success'))
                <div class="alert alert-success py-2 text-sm">
                    <i class="fas fa-check-circle mr-1"></i> {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger py-2 text-sm">
                    <i class="fas fa-exclamation-circle mr-1"></i> {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('password.email') }}" method="POST">
                @csrf
                <div class="form-group mb-3">
                    <label for="email" class="text-sm font-weight-semibold text-dark">Alamat Email</label>
                    <div class="input-group">
                        <input type="email"
                               name="email"
                               id="email"
                               value="{{ old('email') }}"
                               class="form-control @error('email') is-invalid @enderror"
                               placeholder="Masukkan email terdaftar"
                               required
                               autofocus>
                        <div class="input-group-append">
                            <div class="input-group-text"><span class="fas fa-envelope text-muted"></span></div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block mb-3">
                    <i class="fas fa-paper-plane mr-1"></i> Kirim Tautan Reset Kata Sandi
                </button>
            </form>

            <div class="text-center text-sm">
                <a href="{{ route('login') }}" class="font-weight-semibold text-primary">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali ke halaman Masuk
                </a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
