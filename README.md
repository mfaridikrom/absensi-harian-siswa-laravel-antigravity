# Aplikasi Absensi Harian Siswa

Aplikasi web pengelolaan absensi harian siswa untuk jenjang **SD/MI, SMP/MTs, dan SMA/SMK** yang dibangun dengan **Laravel 13**, **Bootstrap + AdminLTE**, serta dukungan database **MySQL** dan **SQLite** (antarmuka Bahasa Indonesia, zona waktu `Asia/Makassar`).

---

## Tangkapan Layar (Screenshots)

### Dashboard Ringkasan Kehadiran
![Dashboard Ringkasan Kehadiran](docs/screenshots/dashboard.png)

### Rekapitulasi Absensi Bulanan (Matriks Tanggal 1–31)
![Rekapitulasi Absensi Bulanan](docs/screenshots/rekapitulasi.png)

---

## Teknologi & Persyaratan Sistem

- **PHP** `^8.3`
- **Laravel Framework** `^13`
- **Frontend**: Blade, Bootstrap 4, AdminLTE 3, Font Awesome 6
- **Database**: MySQL / MariaDB (tersedia konfigurasi default **SQLite** di `.env.example` agar langsung siap dijalankan secara lokal)
- **Composer** `2.x`

---

## Hak Akses 5 Role Pengguna

Aplikasi menerapkan pembatasan hak akses berbasis middleware dan policy untuk **5 role**:

1. **Admin (`admin`)**: Mengelola master data pengguna (Siswa, Guru, Admin), pengelolaan data sekolah (Tahun Pelajaran, Kelas, Hari Libur Internal & Nasional), kelola absensi seluruh kelas, cetak rekapitulasi lengkap, notifikasi, dan profil akun.
2. **Wali Kelas (`wali_kelas`)**: Melihat data kelas yang diampu, menunjuk atau mencabut **Sekretaris Kelas**, mengelola dan mencetak rekapitulasi absensi khusus kelas yang diampu, notifikasi, serta profil akun.
3. **Guru Piket (`guru_piket`)**: Mengelola absensi harian lintas kelas, memantau informasi ketidakhadiran hari ini, mencetak rekapitulasi, notifikasi, dan profil akun.
4. **Siswa (`siswa`)**: Melihat ringkasan serta riwayat kehadiran pribadi dan mengelola profil akun.
5. **Sekretaris Kelas** *(siswa yang ditunjuk Wali Kelas, `is_sekretaris = true`)*: Memiliki seluruh akses Siswa ditambah wewenang mengelola input absensi harian untuk kelasnya sendiri.

---

## Fitur Utama

- **Autentikasi & Keamanan Login**: Login menggunakan username atau email disertai pembatas percobaan login (*rate limit* maksimal 5 percobaan per menit per kombinasi IP + akun dengan pesan Bahasa Indonesia).
- **Dashboard Ringkasan Kehadiran**: Statistik kehadiran harian per kelas dan ringkasan personal untuk siswa.
- **Informasi Ketidakhadiran Siswa**: Menampilkan seluruh ketidakhadiran siswa (`Sakit`, `Izin`, `Alfa`) pada hari yang sama.
- **Master Data**: CRUD data Siswa, Guru, dan Admin.
- **Pengelolaan Data Sekolah**: CRUD Tahun Pelajaran aktif, Kelas, serta Hari Libur Internal & Nasional lengkap dengan tampilan kalender bulanan.
- **Kelola Absensi Harian**: Pencatatan status `Hadir`, `Sakit`, `Izin`, dan `Alfa` beserta keterangan per kelas per hari.
- **Cetak Rekapitulasi**: Filter rekapitulasi **Per Hari**, **Per Bulan** (matriks tanggal 1–31 berkode warna `H/S/I/A` dengan kolom akhir pekan/hari libur merah muda), **Per 3 Bulan**, dan **Per Semester**, siap cetak dengan `@media print`.
- **Notifikasi Database**: Informasi pembaruan absensi terkini dan pengiriman pengingat kelas yang belum melengkapi absensi hari ini.
- **Profil Akun**: Pembaruan profil, username/email, kata sandi, dan foto profil.

---

## Cara Instalasi & Menjalankan Lokal

```bash
# 1. Instal dependensi Composer
composer install

# 2. Salin konfigurasi environment (.env.example menggunakan SQLite secara default)
cp .env.example .env
# (Windows PowerShell: Copy-Item .env.example .env)

# 3. Buat application key dan symbolic link storage
php artisan key:generate
php artisan storage:link

# 4. Pastikan file database SQLite tersedia, lalu jalankan migrasi & seeder
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed

# 5. Jalankan server lokal
php artisan serve
```

Akses aplikasi melalui browser di **http://127.0.0.1:8000** atau **http://localhost:8000**.

---

## Akun Demo (5 Role)

Data contoh dibuat otomatis saat menjalankan `php artisan migrate --seed`:

| Role | Username | Email | Password | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| **Admin** | `admin` | `admin@sekolah.sch.id` | `password` | Akses penuh seluruh modul |
| **Wali Kelas** | `walikelas` | `walikelas@sekolah.sch.id` | `password` | Mengampu Kelas `VII-A` & menunjuk Sekretaris Kelas |
| **Guru Piket** | `gurupiket` | `gurupiket@sekolah.sch.id` | `password` | Kelola absensi, ketidakhadiran, rekapitulasi, notifikasi |
| **Siswa** | `siswa` | `siswa@sekolah.sch.id` | `password` | Siswa reguler Kelas `VII-A` (riwayat absensi sendiri) |
| **Sekretaris Kelas** | `sekretaris` | `sekretaris@sekolah.sch.id` | `password` | Siswa Sekretaris Kelas `VII-A` (kelola absensi Kelas `VII-A`) |

---

## Cara Mengganti SQLite ke MySQL

1. Buat database baru di MySQL (contoh: `absensi_harian_siswa`).
2. Ubah konfigurasi database pada file `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=absensi_harian_siswa
DB_USERNAME=root
DB_PASSWORD=
```

3. Jalankan migrasi dan seeder pada database MySQL:

```bash
php artisan migrate --seed
```

---

## Pengujian Otomatis (Automated Tests)

Jalankan rangkaian *feature & unit test* dengan perintah:

```bash
php artisan test
```
