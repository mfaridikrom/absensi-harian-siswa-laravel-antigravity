<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\HariLibur;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunPelajaran;
use App\Models\User;
use App\Notifications\InformasiAbsensiNotification;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $today = Carbon::today();
        $tahunMulai = $today->month >= 7 ? $today->year : ($today->year - 1);
        $semesterAktif = $today->month >= 7 ? 'ganjil' : 'genap';

        // 1. Tahun Pelajaran Aktif
        $tpAktif = TahunPelajaran::create([
            'nama' => "{$tahunMulai}/" . ($tahunMulai + 1),
            'semester' => $semesterAktif,
            'is_aktif' => true,
        ]);

        // 2. Administrator (1 admin)
        $admin = User::create([
            'nama' => 'Administrator Sekolah',
            'username' => 'admin',
            'email' => 'admin@sekolah.sch.id',
            'password' => 'password',
            'role' => 'admin',
        ]);

        // 3. Kelas (2 kelas)
        $kelasA = Kelas::create([
            'nama' => 'VII-A',
            'tingkat' => 'VII',
            'wali_kelas_id' => null,
        ]);

        $kelasB = Kelas::create([
            'nama' => 'VII-B',
            'tingkat' => 'VII',
            'wali_kelas_id' => null,
        ]);

        // 4. Guru: 3 guru (1 wali kelas, 1 guru piket, 1 guru pengajar)
        $userWali = User::create([
            'nama' => 'Budi Santoso, S.Pd.',
            'username' => 'walikelas',
            'email' => 'walikelas@sekolah.sch.id',
            'password' => 'password',
            'role' => 'wali_kelas',
        ]);

        $guruWali = Guru::create([
            'user_id' => $userWali->id,
            'nip' => '198504122010011001',
            'nama' => 'Budi Santoso, S.Pd.',
            'is_wali_kelas' => true,
            'kelas_id' => $kelasA->id,
        ]);

        $kelasA->update(['wali_kelas_id' => $guruWali->id]);

        $userPiket = User::create([
            'nama' => 'Siti Aminah, S.Pd.',
            'username' => 'gurupiket',
            'email' => 'gurupiket@sekolah.sch.id',
            'password' => 'password',
            'role' => 'guru_piket',
        ]);

        Guru::create([
            'user_id' => $userPiket->id,
            'nip' => '198807232014022002',
            'nama' => 'Siti Aminah, S.Pd.',
            'is_wali_kelas' => false,
            'kelas_id' => null,
        ]);

        Guru::create([
            'user_id' => null,
            'nip' => '199103152018011003',
            'nama' => 'Ahmad Fauzi, S.Pd.',
            'is_wali_kelas' => false,
            'kelas_id' => null,
        ]);

        // 5. Siswa: 10 siswa (1 sekretaris)
        $userSiswaDemo = User::create([
            'nama' => 'Andi Pratama',
            'username' => 'siswa',
            'email' => 'siswa@sekolah.sch.id',
            'password' => 'password',
            'role' => 'siswa',
        ]);

        $userSekretaris = User::create([
            'nama' => 'Putri Maharani',
            'username' => 'sekretaris',
            'email' => 'sekretaris@sekolah.sch.id',
            'password' => 'password',
            'role' => 'siswa',
        ]);

        $dataSiswa = [
            // Kelas VII-A (5 siswa, 1 sekretaris)
            ['user_id' => $userSiswaDemo->id, 'nis' => '2026001', 'nama' => 'Andi Pratama', 'kelas_id' => $kelasA->id, 'jenis_kelamin' => 'L', 'is_sekretaris' => false],
            ['user_id' => $userSekretaris->id, 'nis' => '2026002', 'nama' => 'Putri Maharani', 'kelas_id' => $kelasA->id, 'jenis_kelamin' => 'P', 'is_sekretaris' => true],
            ['user_id' => null, 'nis' => '2026003', 'nama' => 'Rizky Ramadhan', 'kelas_id' => $kelasA->id, 'jenis_kelamin' => 'L', 'is_sekretaris' => false],
            ['user_id' => null, 'nis' => '2026004', 'nama' => 'Dewi Lestari', 'kelas_id' => $kelasA->id, 'jenis_kelamin' => 'P', 'is_sekretaris' => false],
            ['user_id' => null, 'nis' => '2026005', 'nama' => 'Fajar Nugroho', 'kelas_id' => $kelasA->id, 'jenis_kelamin' => 'L', 'is_sekretaris' => false],

            // Kelas VII-B (5 siswa)
            ['user_id' => null, 'nis' => '2026006', 'nama' => 'Muhammad Ilham', 'kelas_id' => $kelasB->id, 'jenis_kelamin' => 'L', 'is_sekretaris' => false],
            ['user_id' => null, 'nis' => '2026007', 'nama' => 'Nabila Azzahra', 'kelas_id' => $kelasB->id, 'jenis_kelamin' => 'P', 'is_sekretaris' => false],
            ['user_id' => null, 'nis' => '2026008', 'nama' => 'Dimas Saputra', 'kelas_id' => $kelasB->id, 'jenis_kelamin' => 'L', 'is_sekretaris' => false],
            ['user_id' => null, 'nis' => '2026009', 'nama' => 'Citra Kirana', 'kelas_id' => $kelasB->id, 'jenis_kelamin' => 'P', 'is_sekretaris' => false],
            ['user_id' => null, 'nis' => '2026010', 'nama' => 'Bagas Adi Putra', 'kelas_id' => $kelasB->id, 'jenis_kelamin' => 'L', 'is_sekretaris' => false],
        ];

        $semuaSiswa = collect();
        foreach ($dataSiswa as $row) {
            $semuaSiswa->push(Siswa::create($row));
        }

        // 6. Beberapa Hari Libur (internal & nasional)
        $liburInternalDay = $today->day === 10 ? 11 : 10;
        $liburNasionalDay = $today->day === 25 ? 24 : 25;
        $maxDay = $today->daysInMonth;
        $liburNasionalDay = min($liburNasionalDay, $maxDay);

        $daftarLibur = [
            [
                'tanggal' => Carbon::createFromDate($today->year, $today->month, $liburInternalDay)->toDateString(),
                'keterangan' => 'Rapat Evaluasi Akademik Sekolah',
                'jenis' => 'internal',
            ],
            [
                'tanggal' => Carbon::createFromDate($today->year, $today->month, $liburNasionalDay)->toDateString(),
                'keterangan' => 'Hari Libur Nasional',
                'jenis' => 'nasional',
            ],
            [
                'tanggal' => Carbon::createFromDate($today->year, 8, 17)->toDateString(),
                'keterangan' => 'Hari Kemerdekaan Republik Indonesia',
                'jenis' => 'nasional',
            ],
            [
                'tanggal' => Carbon::createFromDate($today->year, 1, 1)->toDateString(),
                'keterangan' => 'Tahun Baru Masehi',
                'jenis' => 'nasional',
            ],
        ];

        $tanggalLiburSet = [];
        foreach ($daftarLibur as $item) {
            HariLibur::create($item);
            $tanggalLiburSet[$item['tanggal']] = true;
        }

        // 7. Data Absensi Contoh 1 Bulan (30 hari terakhir sampai hari ini)
        $mulai = $today->copy()->subDays(29);
        $cursor = $mulai->copy();
        $dayCounter = 0;

        while ($cursor->lte($today)) {
            $dateStr = $cursor->toDateString();
            $isToday = $cursor->isSameDay($today);

            // Lewati akhir pekan & hari libur (kecuali hari ini agar data ketidakhadiran hari ini selalu tersedia untuk demo)
            if (! $isToday && ($cursor->isWeekend() || isset($tanggalLiburSet[$dateStr]))) {
                $cursor->addDay();
                continue;
            }

            $dayCounter++;

            foreach ($semuaSiswa as $index => $siswa) {
                $pencatatId = $siswa->kelas_id === $kelasA->id ? $userWali->id : $userPiket->id;

                if ($isToday) {
                    // Hari ini: buat variasi ketidakhadiran jelas (1 sakit, 1 izin, 1 alfa, sisanya hadir)
                    [$status, $ket] = match ($index) {
                        2 => ['sakit', 'Demam disertai surat keterangan orang tua'],
                        4 => ['izin', 'Keperluan keluarga mendesak'],
                        7 => ['alfa', 'Tanpa keterangan'],
                        default => ['hadir', null],
                    };
                } else {
                    $mod = ($dayCounter + ($index * 3)) % 17;
                    [$status, $ket] = match ($mod) {
                        0 => ['sakit', 'Sakit flu'],
                        5 => ['izin', 'Izin kegiatan keluarga'],
                        11 => ['alfa', null],
                        default => ['hadir', null],
                    };
                }

                Absensi::create([
                    'siswa_id' => $siswa->id,
                    'kelas_id' => $siswa->kelas_id,
                    'tahun_pelajaran_id' => $tpAktif->id,
                    'tanggal' => $dateStr,
                    'status' => $status,
                    'keterangan' => $ket,
                    'dicatat_oleh' => $pencatatId,
                ]);
            }

            $cursor->addDay();
        }

        // 8. Notifikasi contoh terkini
        foreach ([$admin, $userWali, $userPiket] as $penerima) {
            $penerima->notify(new InformasiAbsensiNotification(
                judul: 'Rekap Kehadiran Hari Ini Tercatat',
                pesan: 'Absensi harian Kelas VII-A dan VII-B untuk tanggal ' . $today->translatedFormat('d F Y') . ' telah diperbarui (terdapat 3 siswa tidak hadir).',
                tipe: 'info',
                url: route('ketidakhadiran.index', [], false),
            ));
        }
    }
}
