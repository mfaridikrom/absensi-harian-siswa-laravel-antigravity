<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Akun — {{ config('app.name', 'Aplikasi Absensi Harian Siswa') }}</title>

    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:400,600,700&display=fallback">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.5.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2.0/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="{{ asset('css/app-custom.css') }}">
</head>
<body class="hold-transition register-page login-page-custom">
<div class="register-box" style="width: 440px; max-width: 94vw;">
    <div class="text-center mb-3 text-white">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2 shadow"
             style="width:56px;height:56px;background:#2563eb;font-size:1.45rem;">
            <i class="fas fa-user-plus"></i>
        </div>
        <h3 class="font-weight-bold mb-0">Daftar Akun Baru</h3>
        <small class="text-light">Pendaftaran Akun Wali Kelas</small>
    </div>

    <div class="card login-card-custom">
        <div class="card-body register-card-body p-4" style="border-radius: 16px;">
            <div class="alert alert-info py-2 text-xs mb-3">
                <i class="fas fa-info-circle mr-1"></i>
                Akun yang didaftarkan akan memiliki peran <strong>Wali Kelas</strong> dan memerlukan <strong>persetujuan Administrator</strong> sebelum dapat masuk.
            </div>

            @if ($errors->any())
                <div class="alert alert-danger py-2 text-sm">
                    <i class="fas fa-exclamation-circle mr-1"></i> {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('register.submit') }}" method="POST">
                @csrf
                <div class="form-group mb-3">
                    <label for="nama" class="text-sm font-weight-semibold text-dark">Nama Lengkap</label>
                    <div class="input-group">
                        <input type="text"
                               name="nama"
                               id="nama"
                               value="{{ old('nama') }}"
                               class="form-control @error('nama') is-invalid @enderror"
                               placeholder="Contoh: Budi Santoso, S.Pd."
                               required
                               autofocus>
                        <div class="input-group-append">
                            <div class="input-group-text"><span class="fas fa-user text-muted"></span></div>
                        </div>
                    </div>
                </div>

                <div class="form-group mb-3">
                    <label for="email" class="text-sm font-weight-semibold text-dark">Alamat Email</label>
                    <div class="input-group">
                        <input type="email"
                               name="email"
                               id="email"
                               value="{{ old('email') }}"
                               class="form-control @error('email') is-invalid @enderror"
                               placeholder="nama@sekolah.sch.id / nama@gmail.com"
                               required>
                        <div class="input-group-append">
                            <div class="input-group-text"><span class="fas fa-envelope text-muted"></span></div>
                        </div>
                    </div>
                </div>

                <div class="form-group mb-3">
                    <label for="password" class="text-sm font-weight-semibold text-dark">Kata Sandi</label>
                    <div class="input-group">
                        <input type="password"
                               name="password"
                               id="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="Minimal 6 karakter"
                               minlength="6"
                               required>
                        <div class="input-group-append">
                            <div class="input-group-text"><span class="fas fa-lock text-muted"></span></div>
                        </div>
                    </div>
                </div>

                <div class="form-group mb-3">
                    <label for="password_confirmation" class="text-sm font-weight-semibold text-dark">Konfirmasi Kata Sandi</label>
                    <div class="input-group">
                        <input type="password"
                               name="password_confirmation"
                               id="password_confirmation"
                               class="form-control"
                               placeholder="Ulangi kata sandi"
                               minlength="6"
                               required>
                        <div class="input-group-append">
                            <div class="input-group-text"><span class="fas fa-check-circle text-muted"></span></div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-block mb-3">
                    <i class="fas fa-user-plus mr-1"></i> Daftar Sekarang
                </button>
            </form>

            <a href="{{ route('auth.google') }}" class="btn btn-outline-danger btn-block font-weight-semibold mb-3">
                <i class="fab fa-google mr-2"></i> Masuk dengan Google
            </a>

            <div class="text-center text-sm text-muted">
                Sudah punya akun?
                <a href="{{ route('login') }}" class="font-weight-bold text-primary">Masuk di sini</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2.0/dist/js/adminlte.min.js"></script>
</body>
</html>
