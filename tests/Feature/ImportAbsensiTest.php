<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunPelajaran;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Tests\TestCase;

class ImportAbsensiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_hak_akses_menu_import_dan_unduh_template_excel_csv(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $wali = User::where('username', 'walikelas')->firstOrFail();
        $piket = User::where('username', 'gurupiket')->firstOrFail();
        $siswa = User::where('username', 'siswa')->firstOrFail();
        $sekretaris = User::where('username', 'sekretaris')->firstOrFail();

        $this->actingAs($admin)->get(route('import-absensi.index'))->assertOk();
        $this->actingAs($wali)->get(route('import-absensi.index'))->assertOk();

        $this->actingAs($piket)->get(route('import-absensi.index'))->assertForbidden();
        $this->actingAs($siswa)->get(route('import-absensi.index'))->assertForbidden();
        $this->actingAs($sekretaris)->get(route('import-absensi.index'))->assertForbidden();

        $csvRes = $this->actingAs($wali)->get(route('import-absensi.template', ['format' => 'csv']));
        $csvRes->assertOk();
        $this->assertStringContainsString('NIS,"Nama Siswa",Tanggal,Status,Keterangan', str_replace(["\xEF\xBB\xBF"], '', $csvRes->streamedContent()));

        $xlsxRes = $this->actingAs($admin)->get(route('import-absensi.template', ['format' => 'xlsx']));
        $xlsxRes->assertOk();
    }

    public function test_import_file_xlsx_pratinjau_validasi_update_tanpa_dobel_dan_nis_asing(): void
    {
        $wali = User::where('username', 'walikelas')->firstOrFail();
        $kelasA = Kelas::where('nama', 'VII-A')->firstOrFail();
        $tp = TahunPelajaran::aktif();

        $siswa1 = Siswa::where('nis', '2026001')->firstOrFail();
        $siswa2 = Siswa::where('nis', '2026002')->firstOrFail();

        // Buat data absensi lama untuk 2026001 tanggal 2026-11-20 (awal = alfa, akan diperbarui lewat import jadi H)
        Absensi::updateOrCreate(
            ['siswa_id' => $siswa1->id, 'tanggal' => '2026-11-20'],
            [
                'kelas_id' => $kelasA->id,
                'tahun_pelajaran_id' => $tp->id,
                'status' => 'alfa',
                'keterangan' => 'Lama',
                'dicatat_oleh' => $wali->id,
            ]
        );

        // Buat file contoh kecil .xlsx menggunakan OpenSpout
        $tmpPath = tempnam(sys_get_temp_dir(), 'uji_import_') . '.xlsx';
        $writer = new XlsxWriter();
        $writer->openToFile($tmpPath);
        $writer->addRow(Row::fromValues(['NIS', 'Nama Siswa', 'Tanggal', 'Status', 'Keterangan']));
        // 1. Valid (update existing 2026-11-20 dari alfa -> hadir)
        $writer->addRow(Row::fromValues(['2026001', 'Andi Pratama', '2026-11-20', 'H', 'Hadir tepat waktu']));
        // 2. Valid (status T = Terlambat + tanggal DD/MM/YYYY)
        $writer->addRow(Row::fromValues(['2026002', 'Putri Maharani', '21/11/2026', 'T', 'Macet di jalan']));
        // 3. Invalid: NIS tidak ditemukan
        $writer->addRow(Row::fromValues(['9999999', 'Siswa Asing', '2026-11-20', 'H', '']));
        // 4. Invalid: Tanggal salah format
        $writer->addRow(Row::fromValues(['2026001', 'Andi Pratama', '2026-13-45', 'S', '']));
        // 5. Invalid: Status tidak dikenal
        $writer->addRow(Row::fromValues(['2026002', 'Putri Maharani', '2026-11-22', 'BOLOS', '']));
        $writer->close();

        $uploaded = new UploadedFile(
            $tmpPath,
            'contoh-absensi.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        // Langkah 1: Pratinjau
        $previewRedirect = $this->actingAs($wali)->post(route('import-absensi.preview'), [
            'kelas_id' => $kelasA->id,
            'file' => $uploaded,
        ]);
        $previewRedirect->assertSessionHasNoErrors();
        $previewRedirect->assertRedirect();

        $previewPage = $this->actingAs($wali)->get($previewRedirect->headers->get('Location'));
        $previewPage->assertOk();
        $previewPage->assertSee('NIS tidak ditemukan');
        $previewPage->assertSee('Tanggal salah format');
        $previewPage->assertSee('Status tidak dikenal');

        $previewData = $previewPage->viewData('preview');
        $this->assertCount(2, $previewData['valid_rows']);
        $this->assertCount(3, $previewData['invalid_rows']);

        // Langkah 2: Simpan baris valid
        $commitRes = $this->actingAs($wali)->post(route('import-absensi.commit'), [
            'preview_token' => $previewData['token'],
        ]);
        $commitRes->assertRedirect(route('import-absensi.index', ['kelas_id' => $kelasA->id]));
        $commitRes->assertSessionHas('success');

        // Pastikan data lama diperbarui (bukan dobel)
        $this->assertSame(
            1,
            Absensi::where('siswa_id', $siswa1->id)->whereDate('tanggal', '2026-11-20')->count()
        );
        $this->assertDatabaseHas('absensi', [
            'siswa_id' => $siswa1->id,
            'tanggal' => '2026-11-20',
            'status' => 'hadir',
            'keterangan' => 'Hadir tepat waktu',
        ]);

        // Pastikan status T tersimpan dengan keterangan Terlambat
        $this->assertDatabaseHas('absensi', [
            'siswa_id' => $siswa2->id,
            'tanggal' => '2026-11-21',
            'status' => 'hadir',
            'keterangan' => 'Terlambat — Macet di jalan',
        ]);

        // Pastikan NIS belum terdaftar TIDAK dibuat otomatis
        $this->assertDatabaseMissing('siswa', ['nis' => '9999999']);

        @unlink($tmpPath);
    }

    public function test_opsi_admin_buat_siswa_baru_dari_file_csv(): void
    {
        $admin = User::where('username', 'admin')->firstOrFail();
        $kelasB = Kelas::where('nama', 'VII-B')->firstOrFail();

        $csvContent = implode("\n", [
            'NIS,Nama Siswa,Tanggal,Status,Keterangan',
            '2026888,Siswa Baru Import,2026-11-25,S,Demam',
        ]);

        $file = UploadedFile::fake()->createWithContent('import-baru.csv', $csvContent);

        $previewRedirect = $this->actingAs($admin)->post(route('import-absensi.preview'), [
            'kelas_id' => $kelasB->id,
            'file' => $file,
            'buat_siswa_baru' => '1',
        ]);
        $previewRedirect->assertRedirect();

        $previewPage = $this->actingAs($admin)->get($previewRedirect->headers->get('Location'));
        $previewData = $previewPage->viewData('preview');
        $this->assertCount(1, $previewData['valid_rows']);
        $this->assertCount(0, $previewData['invalid_rows']);

        $this->actingAs($admin)->post(route('import-absensi.commit'), [
            'preview_token' => $previewData['token'],
        ])->assertRedirect(route('import-absensi.index', ['kelas_id' => $kelasB->id]));

        $siswaBaru = Siswa::where('nis', '2026888')->first();
        $this->assertNotNull($siswaBaru);
        $this->assertSame($kelasB->id, $siswaBaru->kelas_id);

        $this->assertDatabaseHas('absensi', [
            'siswa_id' => $siswaBaru->id,
            'tanggal' => '2026-11-25',
            'status' => 'sakit',
            'keterangan' => 'Demam',
        ]);
    }

    public function test_wali_kelas_tidak_bisa_membuat_siswa_baru_atau_mengimpor_nis_kelas_lain_serta_dukung_xls(): void
    {
        $waliA = User::where('username', 'walikelas')->firstOrFail();
        $kelasA = Kelas::where('nama', 'VII-A')->firstOrFail();
        $siswaKelasB = Siswa::where('nis', '2026006')->firstOrFail(); // VII-B

        $xlsHtmlContent = <<<'HTML'
<table>
    <tr><th>NIS</th><th>Nama Siswa</th><th>Tanggal</th><th>Status</th><th>Keterangan</th></tr>
    <tr><td>2026001</td><td>Andi Pratama</td><td>2026-10-12</td><td>I</td><td>Izin lomba</td></tr>
    <tr><td>2026006</td><td>Muhammad Ilham</td><td>2026-10-12</td><td>H</td><td></td></tr>
    <tr><td>2026777</td><td>Siswa Baru Ditolak</td><td>2026-10-12</td><td>H</td><td></td></tr>
</table>
HTML;

        $file = UploadedFile::fake()->createWithContent('import-sekolah.xls', $xlsHtmlContent);

        $previewRedirect = $this->actingAs($waliA)->post(route('import-absensi.preview'), [
            'kelas_id' => $kelasA->id,
            'file' => $file,
            'buat_siswa_baru' => '1', // Harus diabaikan karena bukan Admin
        ]);
        $previewRedirect->assertSessionHasNoErrors();
        $previewRedirect->assertRedirect();

        $previewPage = $this->actingAs($waliA)->get($previewRedirect->headers->get('Location'));
        $previewData = $previewPage->viewData('preview');

        // Hanya 2026001 (VII-A) yang valid; 2026006 (VII-B) dan 2026777 (NIS baru) ditolak di pratinjau
        $this->assertCount(1, $previewData['valid_rows']);
        $this->assertCount(2, $previewData['invalid_rows']);
        $previewPage->assertSee('Siswa berada di kelas lain');
        $previewPage->assertSee('NIS tidak ditemukan');

        $this->actingAs($waliA)->post(route('import-absensi.commit'), [
            'preview_token' => $previewData['token'],
        ])->assertRedirect(route('import-absensi.index', ['kelas_id' => $kelasA->id]));

        $this->assertDatabaseMissing('siswa', ['nis' => '2026777']);
        $this->assertDatabaseMissing('absensi', ['siswa_id' => $siswaKelasB->id, 'tanggal' => '2026-10-12']);
    }
}
