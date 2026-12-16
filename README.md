# Aplikasi Absensi Harian Siswa (Laravel)

Aplikasi web pengelolaan absensi harian siswa untuk jenjang **SD/MI, SMP/MTs, dan SMA/SMK** menggunakan **Laravel**, **Bootstrap + AdminLTE**, serta database **MySQL / SQLite** dengan antarmuka Bahasa Indonesia dan zona waktu `Asia/Makassar`.

## Fitur Aplikasi

- **Login & Dashboard** ringkasan kehadiran harian sesuai role pengguna.
- **Informasi Ketidakhadiran Siswa**: menampilkan seluruh ketidakhadiran siswa pada hari yang sama.
- **Master Data**: pengelolaan data Siswa, Guru, dan Administrator.
- **Pengelolaan Data Sekolah**: Tahun Pelajaran, Kelas, dan Hari Libur (Internal & Nasional beserta tampilan kalender data).
- **Data Kelas Diampu & Sekretaris Kelas**: Wali Kelas dapat melihat data kelas yang diampu serta menunjuk/mencabut siswa sebagai Sekretaris Kelas untuk mengelola absensi kelasnya.
- **Kelola Absensi & Riwayat Absensi**: input kehadiran siswa per kelas per hari (`Hadir`, `Sakit`, `Izin`, `Alfa`) serta riwayat kehadiran pribadi untuk siswa.
- **Cetak Rekapitulasi**: rekapitulasi per hari, per bulan (matriks tanggal 1–31 berkode warna `H/S/I/A` dengan kolom akhir pekan merah muda), per 3 bulan, dan per semester, lengkap dengan tombol **Cetak Rekapitulasi** (`@media print`).
- **Notifikasi**: informasi dan pengingat pengisian absensi terkini menggunakan Laravel Database Notifications.
- **Profil Akun**: ubah data profil, akun/kata sandi, dan unggah foto profil.

---

## Cara Instalasi & Menjalankan Lokal

Pastikan **PHP 8.2+** dan **Composer** sudah terpasang di perangkat Anda.

```bash
# 1. Instal dependensi PHP
composer install

# 2. Salin file konfigurasi environment (.env.example sudah siap memakai SQLite secara default)
cp .env.example .env
# (Di Windows PowerShell: Copy-Item .env.example .env)

# 3. Buat application key dan symbolic link storage untuk foto profil
php artisan key:generate
php artisan storage:link

# 4. Buat file database SQLite (jika belum ada) lalu jalankan migrasi beserta seeder data contoh
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed

# 5. Jalankan server lokal Laravel
php artisan serve
```

Buka aplikasi di browser melalui alamat: **http://127.0.0.1:8000** atau **http://localhost:8000**.

---

## Akun Demo Tiap Role

Seluruh akun demo dibuat otomatis melalui `php artisan migrate --seed` (dapat login menggunakan **Username** maupun **Email**):

| Role | Username | Email | Password | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| **Administrator** | `admin` | `admin@sekolah.sch.id` | `password` | Akses penuh seluruh modul |
| **Wali Kelas** | `walikelas` | `walikelas@sekolah.sch.id` | `password` | Mengampu Kelas `VII-A` & menunjuk Sekretaris Kelas |
| **Guru Piket** | `gurupiket` | `gurupiket@sekolah.sch.id` | `password` | Kelola absensi, ketidakhadiran, rekapitulasi, notifikasi |
| **Siswa** | `siswa` | `siswa@sekolah.sch.id` | `password` | Siswa reguler Kelas `VII-A` (riwayat absensi sendiri) |
| **Siswa (Sekretaris Kelas)** | `sekretaris` | `sekretaris@sekolah.sch.id` | `password` | Sekretaris Kelas `VII-A` (dapat kelola absensi Kelas `VII-A`) |

---

## Cara Mengganti SQLite ke MySQL

Secara bawaan `.env.example` dikonfigurasi menggunakan `DB_CONNECTION=sqlite` agar dapat langsung dijalankan secara lokal tanpa instalasi server database tambahan. Untuk beralih ke **MySQL**:

1. Buat database baru di MySQL (misalnya `absensi_harian_siswa`).
2. Buka file `.env`, lalu ubah bagian konfigurasi database menjadi:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=absensi_harian_siswa
DB_USERNAME=root
DB_PASSWORD=
```

*(Sesuaikan `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` dengan konfigurasi MySQL lokal Anda, misalnya di Laragon/XAMPP).*

3. Jalankan ulang migrasi dan seeder ke database MySQL:

```bash
php artisan migrate --seed
```

---

## Menjalankan Pengujian (Test)

```bash
php artisan test
```
