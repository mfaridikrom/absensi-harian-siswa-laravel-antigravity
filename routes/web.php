<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\ImportAbsensiController;
use App\Http\Controllers\KelasAmpuController;
use App\Http\Controllers\KetidakhadiranController;
use App\Http\Controllers\Master\AdminController;
use App\Http\Controllers\Master\GuruController;
use App\Http\Controllers\Master\PenggunaController;
use App\Http\Controllers\Master\SiswaController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RekapitulasiController;
use App\Http\Controllers\Sekolah\HariLiburController;
use App\Http\Controllers\Sekolah\KelasController;
use App\Http\Controllers\Sekolah\TahunPelajaranController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.submit');

    // Daftar Akun Publik (default Wali Kelas menunggu persetujuan Admin)
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('daftar');
    Route::post('/register', [AuthController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.submit');

    // Google OAuth (Laravel Socialite)
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

    // Lupa & Reset Kata Sandi bawaan Laravel
    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])
        ->middleware('throttle:5,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'approved'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Informasi Ketidakhadiran Siswa (hari ini)
    Route::get('/ketidakhadiran', [KetidakhadiranController::class, 'index'])
        ->middleware('role:admin,wali_kelas,guru_piket,sekretaris')
        ->name('ketidakhadiran.index');

    // Master Data (Administrator)
    Route::prefix('master')->name('master.')->middleware('role:admin')->group(function () {
        Route::get('pengguna', [PenggunaController::class, 'index'])->name('pengguna.index');
        Route::patch('pengguna/{pengguna}/approve', [PenggunaController::class, 'approve'])->name('pengguna.approve');
        Route::put('pengguna/{pengguna}', [PenggunaController::class, 'update'])->name('pengguna.update');
        Route::delete('pengguna/{pengguna}', [PenggunaController::class, 'destroy'])->name('pengguna.destroy');

        Route::resource('siswa', SiswaController::class)->except(['create', 'show', 'edit']);
        Route::resource('guru', GuruController::class)->except(['create', 'show', 'edit']);
        Route::resource('admin', AdminController::class)->except(['create', 'show', 'edit']);
    });

    // Pengelolaan Data Sekolah (Administrator)
    Route::prefix('sekolah')->name('sekolah.')->middleware('role:admin')->group(function () {
        Route::patch('tahun-pelajaran/{tahunPelajaran}/aktifkan', [TahunPelajaranController::class, 'activate'])
            ->name('tahun-pelajaran.activate');
        Route::resource('tahun-pelajaran', TahunPelajaranController::class)
            ->parameters(['tahun-pelajaran' => 'tahunPelajaran'])
            ->except(['create', 'show', 'edit']);
        Route::resource('kelas', KelasController::class)->except(['create', 'show', 'edit']);
        Route::resource('hari-libur', HariLiburController::class)
            ->parameters(['hari-libur' => 'hariLibur'])
            ->except(['create', 'show', 'edit']);
    });

    // Data Kelas Diampu & Penunjukan Sekretaris Kelas (Wali Kelas & Admin)
    Route::middleware('role:admin,wali_kelas')->group(function () {
        Route::get('/kelas-ampu', [KelasAmpuController::class, 'index'])->name('kelas-ampu.index');
        Route::patch('/kelas-ampu/{kelas}/sekretaris', [KelasAmpuController::class, 'updateSekretaris'])
            ->name('kelas-ampu.sekretaris');
    });

    // Kelola Absensi (Admin, Wali Kelas, Guru Piket, Sekretaris Kelas)
    Route::middleware('role:admin,wali_kelas,guru_piket,sekretaris')->group(function () {
        Route::get('/absensi', [AbsensiController::class, 'index'])->name('absensi.index');
        Route::post('/absensi', [AbsensiController::class, 'store'])->name('absensi.store');
    });

    // Import File Data Absensi Excel/CSV (Admin & Wali Kelas)
    Route::prefix('import-absensi')->name('import-absensi.')->middleware('role:admin,wali_kelas')->group(function () {
        Route::get('/', [ImportAbsensiController::class, 'index'])->name('index');
        Route::get('/template', [ImportAbsensiController::class, 'downloadTemplate'])->name('template');
        Route::post('/pratinjau', [ImportAbsensiController::class, 'preview'])->name('preview');
        Route::post('/simpan', [ImportAbsensiController::class, 'commit'])->name('commit');
    });

    // Riwayat Absensi Sendiri (Siswa)
    Route::get('/riwayat-absensi', [AbsensiController::class, 'riwayat'])
        ->middleware('role:siswa')
        ->name('absensi.riwayat');

    // Cetak Rekapitulasi (Admin, Wali Kelas, Guru Piket)
    Route::get('/rekapitulasi', [RekapitulasiController::class, 'index'])
        ->middleware('role:admin,wali_kelas,guru_piket')
        ->name('rekapitulasi.index');

    // Notifikasi (Admin, Wali Kelas, Guru Piket)
    Route::middleware('role:admin,wali_kelas,guru_piket')->group(function () {
        Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
        Route::post('/notifikasi/pengingat', [NotifikasiController::class, 'kirimPengingat'])->name('notifikasi.pengingat');
        Route::patch('/notifikasi/baca-semua', [NotifikasiController::class, 'tandaiSemuaDibaca'])->name('notifikasi.baca-semua');
        Route::patch('/notifikasi/{id}/baca', [NotifikasiController::class, 'tandaiDibaca'])->name('notifikasi.baca');
    });

    // Profil Akun (Semua Role)
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');
    Route::delete('/profil/foto', [ProfilController::class, 'destroyFoto'])->name('profil.hapus-foto');
});
