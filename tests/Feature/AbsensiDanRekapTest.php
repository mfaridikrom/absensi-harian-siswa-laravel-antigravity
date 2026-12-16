<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\HariLibur;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunPelajaran;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AbsensiDanRekapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeder_memenuhi_spesifikasi_jumlah_data(): void
    {
        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertSame(3, Guru::count());
        $this->assertSame(1, Guru::where('is_wali_kelas', true)->count());
        $this->assertSame(1, User::where('role', 'guru_piket')->count());
        $this->assertSame(2, Kelas::count());
        $this->assertSame(10, Siswa::count());
        $this->assertSame(1, Siswa::where('is_sekretaris', true)->count());
        $this->assertNotNull(TahunPelajaran::aktif());
        $this->assertGreaterThanOrEqual(2, HariLibur::count());
        $this->assertGreaterThan(50, Absensi::count());
    }

    public function test_input_absensi_per_kelas_per_hari_dan_update_data(): void
    {
        $sekretaris = User::where('username', 'sekretaris')->firstOrFail();
        $kelasA = Kelas::where('nama', 'VII-A')->firstOrFail();
        $siswaKelasA = Siswa::where('kelas_id', $kelasA->id)->orderBy('id')->get();
        $tanggalUji = '2026-10-15';

        $payload = [];
        $statuses = ['hadir', 'sakit', 'izin', 'alfa', 'hadir'];
        foreach ($siswaKelasA->values() as $idx => $s) {
            $payload[$s->id] = [
                'status' => $statuses[$idx],
                'keterangan' => $statuses[$idx] !== 'hadir' ? 'Catatan ' . $statuses[$idx] : '',
            ];
        }

        $response = $this->actingAs($sekretaris)->post(route('absensi.store'), [
            'kelas_id' => $kelasA->id,
            'tanggal' => $tanggalUji,
            'absensi' => $payload,
        ]);

        $response->assertRedirect(route('absensi.index', ['kelas_id' => $kelasA->id, 'tanggal' => $tanggalUji]));

        foreach ($siswaKelasA->values() as $idx => $s) {
            $this->assertDatabaseHas('absensi', [
                'siswa_id' => $s->id,
                'kelas_id' => $kelasA->id,
                'tanggal' => $tanggalUji,
                'status' => $statuses[$idx],
                'dicatat_oleh' => $sekretaris->id,
            ]);
        }

        // Input ulang pada tanggal yang sama memperbarui status tanpa melanggar unique(siswa_id, tanggal)
        $siswaPertama = $siswaKelasA->first();
        $payload[$siswaPertama->id] = ['status' => 'izin', 'keterangan' => 'Izin lomba sekolah'];

        $this->actingAs($sekretaris)->post(route('absensi.store'), [
            'kelas_id' => $kelasA->id,
            'tanggal' => $tanggalUji,
            'absensi' => $payload,
        ])->assertRedirect();

        $this->assertSame(
            1,
            Absensi::where('siswa_id', $siswaPertama->id)->whereDate('tanggal', $tanggalUji)->count()
        );
        $this->assertDatabaseHas('absensi', [
            'siswa_id' => $siswaPertama->id,
            'tanggal' => $tanggalUji,
            'status' => 'izin',
            'keterangan' => 'Izin lomba sekolah',
        ]);
    }

    public function test_informasi_ketidakhadiran_menampilkan_seluruh_ketidakhadiran_hari_ini_saja(): void
    {
        Absensi::query()->delete();

        $admin = User::where('username', 'admin')->firstOrFail();
        $tp = TahunPelajaran::aktif();
        $hariIni = Carbon::today()->toDateString();
        $kemarin = Carbon::yesterday()->toDateString();

        $siswa1 = Siswa::where('nis', '2026001')->firstOrFail(); // Hadir hari ini
        $siswa2 = Siswa::where('nis', '2026002')->firstOrFail(); // Sakit hari ini
        $siswa3 = Siswa::where('nis', '2026006')->firstOrFail(); // Alfa hari ini (kelas VII-B)
        $siswa4 = Siswa::where('nis', '2026007')->firstOrFail(); // Sakit KEMARIN, tidak tercatat tidak hadir hari ini

        Absensi::create([
            'siswa_id' => $siswa1->id,
            'kelas_id' => $siswa1->kelas_id,
            'tahun_pelajaran_id' => $tp->id,
            'tanggal' => $hariIni,
            'status' => 'hadir',
            'dicatat_oleh' => $admin->id,
        ]);

        Absensi::create([
            'siswa_id' => $siswa2->id,
            'kelas_id' => $siswa2->kelas_id,
            'tahun_pelajaran_id' => $tp->id,
            'tanggal' => $hariIni,
            'status' => 'sakit',
            'keterangan' => 'Demam tinggi',
            'dicatat_oleh' => $admin->id,
        ]);

        Absensi::create([
            'siswa_id' => $siswa3->id,
            'kelas_id' => $siswa3->kelas_id,
            'tahun_pelajaran_id' => $tp->id,
            'tanggal' => $hariIni,
            'status' => 'alfa',
            'keterangan' => 'Tanpa kabar',
            'dicatat_oleh' => $admin->id,
        ]);

        Absensi::create([
            'siswa_id' => $siswa4->id,
            'kelas_id' => $siswa4->kelas_id,
            'tahun_pelajaran_id' => $tp->id,
            'tanggal' => $kemarin,
            'status' => 'sakit',
            'keterangan' => 'Sakit kemarin',
            'dicatat_oleh' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get(route('ketidakhadiran.index'));

        $response->assertOk();
        $response->assertSee($siswa2->nama);
        $response->assertSee('Demam tinggi');
        $response->assertSee($siswa3->nama);
        $response->assertSee('Tanpa kabar');
        $response->assertDontSee($siswa1->nama);
        $response->assertDontSee($siswa4->nama);
    }

    public function test_rekap_bulanan_dan_periode_lain_menghitung_dengan_benar(): void
    {
        Absensi::query()->delete();

        $admin = User::where('username', 'admin')->firstOrFail();
        $tp = TahunPelajaran::aktif();
        $kelasA = Kelas::where('nama', 'VII-A')->firstOrFail();
        $siswaA = Siswa::where('nis', '2026001')->firstOrFail();
        $siswaB = Siswa::where('nis', '2026002')->firstOrFail();

        // Uji pada bulan November 2026:
        // Siswa A: 3 Hadir, 1 Sakit, 2 Izin, 1 Alfa
        $catatanSiswaA = [
            '2026-11-02' => 'hadir',
            '2026-11-03' => 'hadir',
            '2026-11-04' => 'hadir',
            '2026-11-05' => 'sakit',
            '2026-11-06' => 'izin',
            '2026-11-09' => 'izin',
            '2026-11-10' => 'alfa',
        ];
        foreach ($catatanSiswaA as $tgl => $st) {
            Absensi::create([
                'siswa_id' => $siswaA->id,
                'kelas_id' => $kelasA->id,
                'tahun_pelajaran_id' => $tp->id,
                'tanggal' => $tgl,
                'status' => $st,
                'dicatat_oleh' => $admin->id,
            ]);
        }

        // Siswa B: 4 Hadir, 0 Sakit, 0 Izin, 2 Alfa (+ 1 data bulan Oktober yang tidak boleh ikut dihitung di rekap November)
        $catatanSiswaB = [
            '2026-11-02' => 'hadir',
            '2026-11-03' => 'hadir',
            '2026-11-04' => 'hadir',
            '2026-11-05' => 'hadir',
            '2026-11-06' => 'alfa',
            '2026-11-09' => 'alfa',
            '2026-10-20' => 'sakit',
        ];
        foreach ($catatanSiswaB as $tgl => $st) {
            Absensi::create([
                'siswa_id' => $siswaB->id,
                'kelas_id' => $kelasA->id,
                'tahun_pelajaran_id' => $tp->id,
                'tanggal' => $tgl,
                'status' => $st,
                'dicatat_oleh' => $admin->id,
            ]);
        }

        $response = $this->actingAs($admin)->get(route('rekapitulasi.index', [
            'periode' => 'bulanan',
            'kelas_id' => $kelasA->id,
            'bulan' => 11,
            'tahun' => 2026,
        ]));

        $response->assertOk();
        $response->assertSee('Cetak Rekapitulasi');
        $response->assertSee('col-weekend', false);

        $rows = collect($response->viewData('rekapRows'))->keyBy(fn ($r) => $r['siswa']->nis);
        $this->assertSame(['hadir' => 3, 'sakit' => 1, 'izin' => 2, 'alfa' => 1], $rows['2026001']['counts']);
        $this->assertSame(['hadir' => 4, 'sakit' => 0, 'izin' => 0, 'alfa' => 2], $rows['2026002']['counts']);

        $total = $response->viewData('totalKeseluruhan');
        $this->assertSame(['hadir' => 7, 'sakit' => 1, 'izin' => 2, 'alfa' => 3], $total);

        // Pastikan periode harian, 3 bulan (triwulan), dan semester juga akurat
        $resTriwulan = $this->actingAs($admin)->get(route('rekapitulasi.index', [
            'periode' => 'triwulan',
            'kelas_id' => $kelasA->id,
            'bulan' => 10,
            'tahun' => 2026,
        ]));
        $resTriwulan->assertOk();
        $rowsTriwulan = collect($resTriwulan->viewData('rekapRows'))->keyBy(fn ($r) => $r['siswa']->nis);
        // Oktober s.d. Desember mencakup sakit 2026-10-20 milik Siswa B
        $this->assertSame(['hadir' => 4, 'sakit' => 1, 'izin' => 0, 'alfa' => 2], $rowsTriwulan['2026002']['counts']);

        $this->actingAs($admin)->get(route('rekapitulasi.index', [
            'periode' => 'harian',
            'kelas_id' => $kelasA->id,
            'tanggal' => '2026-11-05',
        ]))->assertOk();

        $this->actingAs($admin)->get(route('rekapitulasi.index', [
            'periode' => 'semester',
            'kelas_id' => $kelasA->id,
            'tahun_pelajaran_id' => $tp->id,
        ]))->assertOk();
    }

    public function test_hari_libur_tampil_di_kalender_data(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->post(route('sekolah.hari-libur.store'), [
            'tanggal' => '2026-11-18',
            'keterangan' => 'Peringatan Hari Guru Internal',
            'jenis' => 'internal',
        ])->assertRedirect(route('sekolah.hari-libur.index', ['bulan' => 11, 'tahun' => 2026]));

        $this->actingAs($admin)->post(route('sekolah.hari-libur.store'), [
            'tanggal' => '2026-11-25',
            'keterangan' => 'Libur Nasional Khusus',
            'jenis' => 'nasional',
        ])->assertRedirect(route('sekolah.hari-libur.index', ['bulan' => 11, 'tahun' => 2026]));

        $response = $this->actingAs($admin)->get(route('sekolah.hari-libur.index', [
            'bulan' => 11,
            'tahun' => 2026,
        ]));

        $response->assertOk();
        $response->assertSee('id="kalender-hari-libur"', false);
        $response->assertSee('data-calendar-date="2026-11-18"', false);
        $response->assertSee('Peringatan Hari Guru Internal');
        $response->assertSee('cal-holiday-internal', false);
        $response->assertSee('data-calendar-date="2026-11-25"', false);
        $response->assertSee('Libur Nasional Khusus');
        $response->assertSee('cal-holiday-nasional', false);
    }

    public function test_edit_profil_akun_dan_unggah_foto_profil(): void
    {
        Storage::fake('public');

        $siswa = User::where('username', 'siswa')->firstOrFail();
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        $foto = UploadedFile::fake()->createWithContent('profil.png', $pngBytes);

        $response = $this->actingAs($siswa)->put(route('profil.update'), [
            'nama' => 'Andi Pratama Putra',
            'username' => 'siswa',
            'email' => 'andi.baru@sekolah.sch.id',
            'foto' => $foto,
        ]);

        $response->assertRedirect(route('profil.edit'));

        $siswa->refresh();
        $this->assertSame('Andi Pratama Putra', $siswa->nama);
        $this->assertSame('andi.baru@sekolah.sch.id', $siswa->email);
        $this->assertNotNull($siswa->foto);
        Storage::disk('public')->assertExists($siswa->foto);
    }

    public function test_master_data_sekolah_dan_notifikasi_berfungsi_dengan_benar(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $kelasB = Kelas::where('nama', 'VII-B')->firstOrFail();

        // Tambah Tahun Pelajaran baru
        $this->actingAs($admin)->post(route('sekolah.tahun-pelajaran.store'), [
            'nama' => '2027/2028',
            'semester' => 'ganjil',
            'is_aktif' => '1',
        ])->assertRedirect(route('sekolah.tahun-pelajaran.index'));
        $this->assertSame('2027/2028', TahunPelajaran::aktif()?->nama);

        // Tambah Kelas baru
        $this->actingAs($admin)->post(route('sekolah.kelas.store'), [
            'nama' => 'VIII-A',
            'tingkat' => 'VIII',
        ])->assertRedirect(route('sekolah.kelas.index'));
        $this->assertDatabaseHas('kelas', ['nama' => 'VIII-A', 'tingkat' => 'VIII']);

        // Tambah Siswa baru dengan akun
        $this->actingAs($admin)->post(route('master.siswa.store'), [
            'nis' => '2026099',
            'nama' => 'Zahra Aulia',
            'kelas_id' => $kelasB->id,
            'jenis_kelamin' => 'P',
            'username' => 'zahra99',
            'password' => 'password',
        ])->assertRedirect(route('master.siswa.index'));
        $this->assertDatabaseHas('siswa', ['nis' => '2026099', 'nama' => 'Zahra Aulia']);
        $this->assertDatabaseHas('users', ['username' => 'zahra99', 'role' => 'siswa']);

        // Kirim pengingat notifikasi (karena siswa baru di VII-B belum punya absensi hari ini)
        $this->actingAs($admin)->post(route('notifikasi.pengingat'))
            ->assertRedirect(route('notifikasi.index'));

        // Tandai semua notifikasi dibaca
        $this->actingAs($admin)->patch(route('notifikasi.baca-semua'))
            ->assertRedirect(route('notifikasi.index'));
        $this->assertSame(0, $admin->fresh()->unreadNotifications()->count());
    }
}
