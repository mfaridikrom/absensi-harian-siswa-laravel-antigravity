<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_berhasil_untuk_setiap_role_dengan_username_atau_email(): void
    {
        $akunPerRole = [
            ['login' => 'admin', 'password' => 'password', 'role' => 'admin'],
            ['login' => 'walikelas@sekolah.sch.id', 'password' => 'password', 'role' => 'wali_kelas'],
            ['login' => 'gurupiket', 'password' => 'password', 'role' => 'guru_piket'],
            ['login' => 'siswa', 'password' => 'password', 'role' => 'siswa'],
        ];

        foreach ($akunPerRole as $akun) {
            $response = $this->post(route('login.submit'), [
                'login' => $akun['login'],
                'password' => $akun['password'],
            ]);

            $response->assertRedirect(route('dashboard'));
            $this->assertAuthenticated();
            $this->assertSame($akun['role'], auth()->user()->role);

            $this->get(route('dashboard'))->assertOk();

            $this->post(route('logout'))->assertRedirect(route('login'));
            $this->assertGuest();
        }
    }

    public function test_login_gagal_jika_password_salah(): void
    {
        $response = $this->from(route('login'))->post(route('login.submit'), [
            'login' => 'admin',
            'password' => 'salah123',
        ]);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_login_dibatasi_maksimal_lima_percobaan_per_menit_per_ip_dan_identitas(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->from(route('login'))->post(route('login.submit'), [
                'login' => 'admin@sekolah.sch.id',
                'password' => 'password-salah',
            ])->assertRedirect(route('login'));
        }

        // Percobaan ke-6 dari IP + email yang sama terkena rate limit berbahasa Indonesia
        $blockedResponse = $this->from(route('login'))->post(route('login.submit'), [
            'login' => 'admin@sekolah.sch.id',
            'password' => 'password-salah',
        ]);

        $blockedResponse->assertRedirect(route('login'));
        $blockedResponse->assertSessionHasErrors('login');

        $pesanError = session('errors')->first('login');
        $this->assertStringContainsString('Terlalu banyak percobaan login', $pesanError);

        // Identitas berbeda dari IP yang sama masih dapat login normal
        $otherResponse = $this->post(route('login.submit'), [
            'login' => 'walikelas@sekolah.sch.id',
            'password' => 'password',
        ]);
        $otherResponse->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_hak_akses_administrator_penuh(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();

        $this->actingAs($admin)->get(route('master.siswa.index'))->assertOk();
        $this->actingAs($admin)->get(route('master.guru.index'))->assertOk();
        $this->actingAs($admin)->get(route('master.admin.index'))->assertOk();
        $this->actingAs($admin)->get(route('sekolah.tahun-pelajaran.index'))->assertOk();
        $this->actingAs($admin)->get(route('sekolah.kelas.index'))->assertOk();
        $this->actingAs($admin)->get(route('sekolah.hari-libur.index'))->assertOk();
        $this->actingAs($admin)->get(route('absensi.index'))->assertOk();
        $this->actingAs($admin)->get(route('rekapitulasi.index'))->assertOk();
        $this->actingAs($admin)->get(route('notifikasi.index'))->assertOk();
        $this->actingAs($admin)->get(route('profil.edit'))->assertOk();
    }

    public function test_hak_akses_wali_kelas_hanya_pada_kelas_yang_diampu(): void
    {
        $wali = User::where('username', 'walikelas')->firstOrFail();
        $kelasA = Kelas::where('nama', 'VII-A')->firstOrFail();
        $kelasB = Kelas::where('nama', 'VII-B')->firstOrFail();

        // Boleh mengakses kelas yang diampu (VII-A)
        $this->actingAs($wali)->get(route('kelas-ampu.index'))->assertOk();
        $this->actingAs($wali)->get(route('absensi.index', ['kelas_id' => $kelasA->id]))->assertOk();
        $this->actingAs($wali)->get(route('rekapitulasi.index', ['kelas_id' => $kelasA->id]))->assertOk();
        $this->actingAs($wali)->get(route('notifikasi.index'))->assertOk();
        $this->actingAs($wali)->get(route('profil.edit'))->assertOk();

        // Ditolak mengakses kelas lain (VII-B) dan menu khusus Admin
        $this->actingAs($wali)->get(route('absensi.index', ['kelas_id' => $kelasB->id]))->assertForbidden();
        $this->actingAs($wali)->get(route('rekapitulasi.index', ['kelas_id' => $kelasB->id]))->assertForbidden();
        $this->actingAs($wali)->get(route('master.siswa.index'))->assertForbidden();
        $this->actingAs($wali)->get(route('sekolah.tahun-pelajaran.index'))->assertForbidden();
        $this->actingAs($wali)->get(route('sekolah.hari-libur.index'))->assertForbidden();
    }

    public function test_hak_akses_guru_piket(): void
    {
        $piket = User::where('username', 'gurupiket')->firstOrFail();
        $kelasB = Kelas::where('nama', 'VII-B')->firstOrFail();

        // Boleh kelola absensi & rekap semua kelas, ketidakhadiran, notifikasi, profil
        $this->actingAs($piket)->get(route('absensi.index', ['kelas_id' => $kelasB->id]))->assertOk();
        $this->actingAs($piket)->get(route('rekapitulasi.index', ['kelas_id' => $kelasB->id]))->assertOk();
        $this->actingAs($piket)->get(route('ketidakhadiran.index'))->assertOk();
        $this->actingAs($piket)->get(route('notifikasi.index'))->assertOk();
        $this->actingAs($piket)->get(route('profil.edit'))->assertOk();

        // Ditolak mengakses master data & data sekolah
        $this->actingAs($piket)->get(route('master.guru.index'))->assertForbidden();
        $this->actingAs($piket)->get(route('sekolah.kelas.index'))->assertForbidden();
        $this->actingAs($piket)->get(route('kelas-ampu.index'))->assertForbidden();
    }

    public function test_hak_akses_siswa_reguler_dan_sekretaris_kelas(): void
    {
        $siswaReguler = User::where('username', 'siswa')->firstOrFail();
        $wali = User::where('username', 'walikelas')->firstOrFail();
        $kelasA = Kelas::where('nama', 'VII-A')->firstOrFail();
        $kelasB = Kelas::where('nama', 'VII-B')->firstOrFail();

        // Siswa reguler hanya bisa melihat dashboard, riwayat absensi sendiri, dan profil
        $this->actingAs($siswaReguler)->get(route('dashboard'))->assertOk();
        $this->actingAs($siswaReguler)->get(route('absensi.riwayat'))->assertOk();
        $this->actingAs($siswaReguler)->get(route('profil.edit'))->assertOk();

        // Siswa reguler ditolak mengakses kelola absensi, rekap, master, sekolah, notifikasi
        $this->actingAs($siswaReguler)->get(route('absensi.index'))->assertForbidden();
        $this->actingAs($siswaReguler)->get(route('rekapitulasi.index'))->assertForbidden();
        $this->actingAs($siswaReguler)->get(route('master.siswa.index'))->assertForbidden();
        $this->actingAs($siswaReguler)->get(route('notifikasi.index'))->assertForbidden();

        // Wali Kelas menunjuk Andi Pratama (siswaReguler) menjadi Sekretaris Kelas VII-A
        $dataSiswaReguler = Siswa::where('user_id', $siswaReguler->id)->firstOrFail();
        $this->actingAs($wali)
            ->patch(route('kelas-ampu.sekretaris', $kelasA), ['siswa_id' => $dataSiswaReguler->id])
            ->assertRedirect(route('kelas-ampu.index', ['kelas_id' => $kelasA->id]));

        $this->assertTrue($dataSiswaReguler->fresh()->is_sekretaris);

        // Setelah menjadi Sekretaris Kelas, siswa boleh mengelola absensi kelasnya sendiri (VII-A), tetapi tidak kelas lain (VII-B)
        $siswaReguler->unsetRelation('siswa');
        $this->actingAs($siswaReguler)->get(route('absensi.index', ['kelas_id' => $kelasA->id]))->assertOk();
        $this->actingAs($siswaReguler)->get(route('absensi.index', ['kelas_id' => $kelasB->id]))->assertForbidden();
        $this->actingAs($siswaReguler)->get(route('rekapitulasi.index'))->assertForbidden();
    }
}
