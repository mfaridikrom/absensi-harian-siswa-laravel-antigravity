<?php

use App\Http\Controllers\AbsensiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KelasAmpuController;
use App\Http\Controllers\KetidakhadiranController;
use App\Http\Controllers\Master\AdminController;
use App\Http\Controllers\Master\GuruController;
use App\Http\Controllers\Master\SiswaController;
use App\Http\Controllers\NotifikasiController;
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
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Informasi Ketidakhadiran Siswa (hari ini)
    Route::get('/ketidakhadiran', [KetidakhadiranController::class, 'index'])
        ->middleware('role:admin,wali_kelas,guru_piket,sekretaris')
        ->name('ketidakhadiran.index');

    // Master Data (Administrator)
    Route::prefix('master')->name('master.')->middleware('role:admin')->group(function () {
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
