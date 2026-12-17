<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunPelajaran;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiWaliKelasIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_wali_kelas_a_tidak_bisa_membuka_atau_mengubah_data_kelas_b_dan_sebaliknya(): void
    {
        $kelasA = Kelas::where('nama', 'VII-A')->firstOrFail();
        $kelasB = Kelas::where('nama', 'VII-B')->firstOrFail();

        $waliA = User::where('username', 'walikelas')->firstOrFail();

        // Buat Wali Kelas B yang memegang Kelas VII-B
        $waliB = User::create([
            'nama' => 'Hendra Wijaya, S.Pd.',
            'username' => 'walikelas_b',
            'email' => 'walikelas.b@sekolah.sch.id',
            'password' => 'password',
            'role' => 'wali_kelas',
            'is_approved' => true,
        ]);

        $guruB = Guru::create([
            'user_id' => $waliB->id,
            'nip' => '198911102015021009',
            'nama' => $waliB->nama,
            'is_wali_kelas' => true,
            'kelas_id' => $kelasB->id,
        ]);
        $kelasB->update(['wali_kelas_id' => $guruB->id]);

        // Pastikan masing-masing wali kelas tepat memegang 1 kelasnya sendiri
        $this->assertSame([$kelasA->id], $waliA->fresh()->managedKelasIds());
        $this->assertSame([$kelasB->id], $waliB->fresh()->managedKelasIds());

        $siswaKelasB = Siswa::where('kelas_id', $kelasB->id)->firstOrFail();
        $siswaKelasA = Siswa::where('kelas_id', $kelasA->id)->firstOrFail();

        // 1. Daftar siswa / Kelas Ampu: Wali A bisa buka Kelas A (200), ditolak Kelas B (403)
        $this->actingAs($waliA)->get(route('kelas-ampu.index', ['kelas_id' => $kelasA->id]))->assertOk();
        $this->actingAs($waliA)->get(route('kelas-ampu.index', ['kelas_id' => $kelasB->id]))->assertForbidden();
        $this->actingAs($waliA)->patch(route('kelas-ampu.sekretaris', $kelasB), ['siswa_id' => $siswaKelasB->id])->assertForbidden();

        // 2. Kelola Absensi: Wali A ditolak melihat atau menyimpan absensi Kelas B (403)
        $this->actingAs($waliA)->get(route('absensi.index', ['kelas_id' => $kelasA->id]))->assertOk();
        $this->actingAs($waliA)->get(route('absensi.index', ['kelas_id' => $kelasB->id]))->assertForbidden();
        $this->actingAs($waliA)->post(route('absensi.store'), [
            'kelas_id' => $kelasB->id,
            'tanggal' => Carbon::today()->toDateString(),
            'absensi' => [
                $siswaKelasB->id => ['status' => 'hadir', 'keterangan' => ''],
            ],
        ])->assertForbidden();

        // 3. Rekapitulasi: Wali A ditolak membuka rekap Kelas B (403)
        $this->actingAs($waliA)->get(route('rekapitulasi.index', ['kelas_id' => $kelasA->id]))->assertOk();
        $this->actingAs($waliA)->get(route('rekapitulasi.index', ['kelas_id' => $kelasB->id]))->assertForbidden();

        // 4. Informasi Ketidakhadiran: Wali A hanya melihat siswa kelasnya & ditolak filter Kelas B (403)
        Absensi::query()->delete();
        $tp = TahunPelajaran::aktif();
        $hariIni = Carbon::today()->toDateString();

        Absensi::create([
            'siswa_id' => $siswaKelasA->id,
            'kelas_id' => $kelasA->id,
            'tahun_pelajaran_id' => $tp->id,
            'tanggal' => $hariIni,
            'status' => 'sakit',
            'keterangan' => 'Sakit Kelas A',
            'dicatat_oleh' => $waliA->id,
        ]);
        Absensi::create([
            'siswa_id' => $siswaKelasB->id,
            'kelas_id' => $kelasB->id,
            'tahun_pelajaran_id' => $tp->id,
            'tanggal' => $hariIni,
            'status' => 'alfa',
            'keterangan' => 'Alfa Kelas B',
            'dicatat_oleh' => $waliB->id,
        ]);

        $this->actingAs($waliA)->get(route('ketidakhadiran.index'))
            ->assertOk()
            ->assertSee($siswaKelasA->nama)
            ->assertDontSee($siswaKelasB->nama);

        $this->actingAs($waliA)->get(route('ketidakhadiran.index', ['kelas_id' => $kelasB->id]))
            ->assertForbidden();

        // 5. Import Data: Wali A bisa buka Import Kelas A (200), ditolak Kelas B (403)
        $this->actingAs($waliA)->get(route('import-absensi.index', ['kelas_id' => $kelasA->id]))->assertOk();
        $this->actingAs($waliA)->get(route('import-absensi.index', ['kelas_id' => $kelasB->id]))->assertForbidden();

        // 6. Sebaliknya Wali B bisa mengakses Kelas B (200) dan ditolak Kelas A (403)
        $this->actingAs($waliB)->get(route('kelas-ampu.index', ['kelas_id' => $kelasB->id]))->assertOk();
        $this->actingAs($waliB)->get(route('kelas-ampu.index', ['kelas_id' => $kelasA->id]))->assertForbidden();
        $this->actingAs($waliB)->get(route('absensi.index', ['kelas_id' => $kelasA->id]))->assertForbidden();
        $this->actingAs($waliB)->get(route('rekapitulasi.index', ['kelas_id' => $kelasA->id]))->assertForbidden();
        $this->actingAs($waliB)->get(route('ketidakhadiran.index', ['kelas_id' => $kelasA->id]))->assertForbidden();

        // 7. Sekretaris Kelas A tetap hanya bisa mengakses Kelas A
        $sekretarisA = User::where('username', 'sekretaris')->firstOrFail();
        $this->actingAs($sekretarisA)->get(route('ketidakhadiran.index', ['kelas_id' => $kelasB->id]))->assertForbidden();
    }
}
