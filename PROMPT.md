# Prompt Antigravity — Aplikasi Absensi Harian Siswa (Laravel)

Cara pakai: buka folder ini di Antigravity, tempel perintah di
MULAI-DI-SINI.txt ke agent Antigravity, biarkan dia mengerjakan
sampai selesai dan test-nya hijau.

=== PROMPT ===
Buatkan aplikasi web Laravel lengkap di folder ini: APLIKASI ABSENSI
HARIAN SISWA. Kerjakan langsung sampai jalan (buat file, jalankan
migrasi, seeder, dan test), jangan hanya menjelaskan. Kalau ada
perintah yang gagal, perbaiki sendiri sampai berhasil.

PENTING: buat persis seperti spesifikasi di bawah ini saja.
JANGAN menambah fitur di luar daftar ini — tidak ada jadwal otomatis,
tidak ada check-in kode/QR, tidak ada versi kampus, tidak ada modul
nilai/keuangan/perpustakaan. Tulis kode sendiri dari nol; jangan
menyalin kode, aset, atau branding dari produk lain.

## Aplikasi
Aplikasi absensi harian siswa berbasis web untuk SD/MI, SMP/MTs,
dan SMA/SMK. Pengelolaan absensi dilakukan oleh Wali Kelas, yang
dapat menunjuk Sekretaris Kelas untuk bertanggung jawab mengelolanya.

## Stack
- Laravel (versi stabil yang kompatibel dengan PHP terpasang)
- Frontend Bootstrap + AdminLTE, Blade
- Database MySQL (siapkan juga opsi SQLite di .env.example supaya
  bisa langsung jalan lokal tanpa setup MySQL)
- Bahasa UI Bahasa Indonesia, timezone Asia/Makassar

## Role pengguna (4 role, hak akses middleware/policy)
1. Administrator: data pengguna (siswa, admin, guru), data sekolah,
   tahun pelajaran, kelas, hari libur internal & nasional,
   kelola absensi, rekapitulasi lengkap, notifikasi, profil akun.
2. Wali Kelas: data kelas yang diampu, kelola dan rekapitulasi
   absensi kelas yang diampu, menunjuk Sekretaris Kelas,
   notifikasi, profil akun.
3. Guru Piket: kelola absensi, rekapitulasi, notifikasi, profil akun.
4. Siswa: riwayat absensi sendiri, profil akun.
Sekretaris Kelas adalah siswa yang ditunjuk wali kelas dan boleh
mengelola absensi kelasnya.

## Fitur (persis ini saja)
- Login + Dashboard ringkasan kehadiran.
- Informasi Ketidakhadiran: menampilkan seluruh ketidakhadiran
  siswa di hari yang sama.
- Master Data: Siswa, Guru, Admin.
- Pengelolaan Data Sekolah: Tahun Pelajaran, Kelas, Hari Libur
  (internal & nasional).
- Kelola Absensi: input kehadiran siswa per kelas per hari
  (hadir, sakit, izin, alfa).
- Cetak Rekapitulasi: per hari, per bulan, per 3 bulan, per semester.
  Rekap bulanan matriks tanggal 1-31 berkode warna H/S/I/A,
  kolom akhir pekan merah muda, siap cetak (print CSS).
- Notifikasi informasi/pengingat absensi terkini.
- Profil Akun: edit profil, akun, dan foto profil.

## Tabel (migration + model + relasi)
- users: nama, username/email, password, role
  (admin|wali_kelas|guru_piket|siswa), foto nullable
- siswa: user_id nullable, nis, nama, kelas_id, jenis_kelamin,
  is_sekretaris boolean
- guru: user_id nullable, nip, nama, is_wali_kelas, kelas_id nullable
- kelas: nama, tingkat, wali_kelas_id nullable
- tahun_pelajaran: nama (mis. 2026/2027), semester (ganjil|genap),
  is_aktif boolean
- hari_libur: tanggal, keterangan, jenis (internal|nasional)
- absensi: siswa_id, kelas_id, tahun_pelajaran_id, tanggal,
  status (hadir|sakit|izin|alfa), keterangan nullable,
  dicatat_oleh user_id, unique(siswa_id, tanggal)
- notifications: bawaan Laravel database notifications

## Tampilan (AdminLTE)
- Sidebar gelap navy: Dashboard, Informasi Ketidakhadiran Siswa,
  Master Data, Pengelolaan Data Sekolah, Absensi,
  Cetak Rekapitulasi, Profil Akun, Logout.
- Konten terang, kartu putih membulat bayangan lembut, aksen biru,
  header tabel teal/hijau, badge status berwarna, filter
  Kelas/Bulan/Tahun di halaman rekap + tombol Cetak Rekapitulasi.
- Halaman login sederhana sesuai tema AdminLTE.

## Seeder & test
- Seeder: 1 admin, 3 guru (1 wali kelas, 1 guru piket), 2 kelas,
  10 siswa (1 sekretaris), tahun pelajaran aktif, beberapa hari
  libur, data absensi contoh 1 bulan.
- Akun demo ditulis di README (admin, wali kelas, guru piket, siswa).
- Feature test minimal: login per role, hak akses role,
  input absensi, informasi ketidakhadiran hari ini,
  rekap bulanan menghitung benar, hari libur tampil di kalender data.
  Jalankan test, pastikan hijau.
- README: cara install (composer install, .env, migrate --seed,
  php artisan serve), akun demo, cara ganti SQLite ke MySQL.
- Jangan commit .env asli; jangan hardcode kredensial.

Selesai mengerjakan, laporkan: perintah yang dijalankan, hasil test,
URL lokal, dan akun demo tiap role.
=== AKHIR PROMPT ===
