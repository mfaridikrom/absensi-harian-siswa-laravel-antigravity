<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunPelajaran;
use App\Services\SpreadsheetImportReader;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class ImportAbsensiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        Gate::authorize('importAny', Absensi::class);

        $managedIds = $user->managedKelasIds();
        $kelasList = Kelas::with('waliKelas')
            ->when($user->isWaliKelas(), fn ($q) => $q->whereIn('id', $managedIds))
            ->orderBy('nama')
            ->get();

        $selectedKelas = null;
        if ($request->filled('kelas_id')) {
            $selectedKelas = Kelas::with('waliKelas')->findOrFail((int) $request->input('kelas_id'));
            Gate::authorize('importKelas', [Absensi::class, $selectedKelas]);
        } else {
            $selectedKelas = $kelasList->first();
        }

        $preview = null;
        if ($request->filled('preview_token')) {
            $token = (string) $request->query('preview_token');
            $stored = $request->session()->get("import_absensi_preview.{$token}");
            if (is_array($stored) && (int) ($stored['user_id'] ?? 0) === (int) $user->id) {
                $preview = $stored;
            }
        }

        return view('import-absensi.index', compact(
            'kelasList',
            'selectedKelas',
            'preview'
        ));
    }

    public function downloadTemplate(Request $request): StreamedResponse|BinaryFileResponse
    {
        $user = $request->user();
        Gate::authorize('importAny', Absensi::class);

        $format = strtolower((string) $request->query('format', 'xlsx'));
        if (! in_array($format, ['xlsx', 'csv'], true)) {
            $format = 'xlsx';
        }

        $managedIds = $user->managedKelasIds();
        $kelas = null;
        if ($request->filled('kelas_id')) {
            $kelas = Kelas::findOrFail((int) $request->query('kelas_id'));
            Gate::authorize('importKelas', [Absensi::class, $kelas]);
        } elseif (! empty($managedIds)) {
            $kelas = Kelas::whereIn('id', $managedIds)->orderBy('nama')->first();
        }

        $today = Carbon::today()->toDateString();
        $headers = ['NIS', 'Nama Siswa', 'Tanggal', 'Status', 'Keterangan'];
        $sampleRows = [];

        $siswaSample = $kelas
            ? Siswa::where('kelas_id', $kelas->id)->orderBy('nama')->limit(5)->get()
            : collect();

        if ($siswaSample->isNotEmpty()) {
            $contohStatus = [
                ['H', ''],
                ['S', 'Demam disertai surat orang tua'],
                ['I', 'Keperluan keluarga'],
                ['A', 'Tanpa keterangan'],
                ['T', 'Datang terlambat 15 menit'],
            ];
            foreach ($siswaSample->values() as $idx => $s) {
                [$st, $ket] = $contohStatus[$idx % count($contohStatus)];
                $sampleRows[] = [$s->nis, $s->nama, $today, $st, $ket];
            }
        } else {
            $sampleRows = [
                ['2026001', 'Andi Pratama', $today, 'H', ''],
                ['2026002', 'Putri Maharani', $today, 'S', 'Demam'],
                ['2026003', 'Rizky Ramadhan', $today, 'I', 'Acara keluarga'],
                ['2026004', 'Dewi Lestari', $today, 'A', ''],
                ['2026005', 'Fajar Nugroho', $today, 'T', 'Terlambat 10 menit'],
            ];
        }

        $slugKelas = $kelas ? '-' . Str::slug($kelas->nama) : '';

        if ($format === 'csv') {
            $filename = "template-import-absensi{$slugKelas}.csv";

            return response()->streamDownload(function () use ($headers, $sampleRows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, $headers);
                foreach ($sampleRows as $r) {
                    fputcsv($out, $r);
                }
                fclose($out);
            }, $filename, [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
        }

        $filename = "template-import-absensi{$slugKelas}.xlsx";
        $tempFile = tempnam(sys_get_temp_dir(), 'tpl_absensi_') . '.xlsx';

        $writer = new XlsxWriter();
        $writer->openToFile($tempFile);
        $writer->addRow(Row::fromValues($headers));
        foreach ($sampleRows as $r) {
            $writer->addRow(Row::fromValues($r));
        }
        $writer->close();

        return response()->download($tempFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function preview(Request $request, SpreadsheetImportReader $reader): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('importAny', Absensi::class);

        $validated = $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
            'file' => ['required', 'file', 'max:5120'],
            'buat_siswa_baru' => ['nullable', 'boolean'],
        ]);

        $kelas = Kelas::findOrFail((int) $validated['kelas_id']);
        Gate::authorize('importKelas', [Absensi::class, $kelas]);

        $uploadedFile = $request->file('file');
        $ext = strtolower((string) $uploadedFile->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            throw ValidationException::withMessages([
                'file' => ['Format file harus berupa .xlsx, .xls, atau .csv (maksimal 5 MB).'],
            ]);
        }

        $buatSiswaBaru = $user->isAdmin() && $request->boolean('buat_siswa_baru');

        try {
            $rawRows = $reader->readRows($uploadedFile->getRealPath(), $ext);
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'file' => ['Gagal membaca file spreadsheet: ' . $e->getMessage()],
            ]);
        }

        if ($rawRows === []) {
            throw ValidationException::withMessages([
                'file' => ['File yang diunggah kosong atau tidak memiliki data baris.'],
            ]);
        }

        $colMap = ['nis' => 0, 'nama' => 1, 'tanggal' => 2, 'status' => 3, 'keterangan' => 4];
        $startIndex = 0;

        $firstRowNormalized = array_map(
            fn ($v) => strtolower(trim((string) $v)),
            $rawRows[0] ?? []
        );

        if (
            in_array('nis', $firstRowNormalized, true) ||
            in_array('tanggal', $firstRowNormalized, true) ||
            in_array('status', $firstRowNormalized, true)
        ) {
            $startIndex = 1;
            foreach ($firstRowNormalized as $idx => $colName) {
                if ($colName === 'nis' || str_contains($colName, 'nis')) {
                    $colMap['nis'] = $idx;
                } elseif (str_contains($colName, 'nama')) {
                    $colMap['nama'] = $idx;
                } elseif (str_contains($colName, 'tanggal') || $colName === 'tgl') {
                    $colMap['tanggal'] = $idx;
                } elseif (str_contains($colName, 'status')) {
                    $colMap['status'] = $idx;
                } elseif (str_contains($colName, 'keterangan') || $colName === 'ket') {
                    $colMap['keterangan'] = $idx;
                }
            }
        }

        $semuaSiswaByNis = Siswa::with('kelas')->get()->keyBy(fn (Siswa $s) => trim((string) $s->nis));

        $validRows = [];
        $invalidRows = [];

        for ($i = $startIndex; $i < count($rawRows); $i++) {
            $row = $rawRows[$i];
            $barisKe = $i + 1;

            $nis = trim((string) ($row[$colMap['nis']] ?? ''));
            $nama = trim((string) ($row[$colMap['nama']] ?? ''));
            $tanggalRaw = $row[$colMap['tanggal']] ?? '';
            $statusRaw = trim((string) ($row[$colMap['status']] ?? ''));
            $keterangan = trim((string) ($row[$colMap['keterangan']] ?? ''));

            // Lewati baris yang benar-benar kosong seluruh kolomnya
            if ($nis === '' && $nama === '' && trim((string) $tanggalRaw) === '' && $statusRaw === '' && $keterangan === '') {
                continue;
            }

            $alasanMasalah = [];
            $siswa = null;
            $akanBuatSiswa = false;
            $targetKelasId = $kelas->id;
            $targetKelasNama = $kelas->nama;

            // 1. Validasi NIS & kepemilikan kelas
            if ($nis === '') {
                $alasanMasalah[] = 'NIS wajib diisi';
            } else {
                $siswa = $semuaSiswaByNis->get($nis);
                if (! $siswa) {
                    if ($buatSiswaBaru) {
                        if ($nama === '') {
                            $alasanMasalah[] = 'NIS tidak ditemukan dan Nama Siswa kosong untuk pembuatan siswa baru';
                        } else {
                            $akanBuatSiswa = true;
                        }
                    } else {
                        $alasanMasalah[] = 'NIS tidak ditemukan';
                    }
                } else {
                    if ($user->isWaliKelas() && (int) $siswa->kelas_id !== (int) $kelas->id) {
                        $alasanMasalah[] = "Siswa berada di kelas lain ({$siswa->kelas?->nama}), bukan kelas {$kelas->nama}";
                    } else {
                        $targetKelasId = (int) $siswa->kelas_id;
                        $targetKelasNama = $siswa->kelas?->nama ?? $kelas->nama;
                        if ($nama === '') {
                            $nama = $siswa->nama;
                        }
                    }
                }
            }

            // 2. Validasi Tanggal
            $parsedDate = $this->parseSpreadsheetDate($tanggalRaw);
            if ($parsedDate === null) {
                $alasanMasalah[] = 'Tanggal salah format (gunakan YYYY-MM-DD atau DD/MM/YYYY)';
            }

            // 3. Validasi Status (H/S/I/A/T)
            $parsedStatus = $this->parseStatus($statusRaw);
            if ($parsedStatus === null) {
                $alasanMasalah[] = 'Status tidak dikenal (gunakan H, S, I, A, atau T)';
            }

            if ($alasanMasalah !== []) {
                $invalidRows[] = [
                    'baris' => $barisKe,
                    'nis' => $nis !== '' ? $nis : '-',
                    'nama' => $nama !== '' ? $nama : '-',
                    'tanggal' => trim((string) $tanggalRaw) !== '' ? (string) $tanggalRaw : '-',
                    'status' => $statusRaw !== '' ? $statusRaw : '-',
                    'keterangan' => $keterangan,
                    'alasan' => implode('; ', $alasanMasalah),
                ];
                continue;
            }

            $finalKeterangan = $keterangan;
            if ($parsedStatus['is_terlambat']) {
                if ($finalKeterangan === '') {
                    $finalKeterangan = 'Terlambat';
                } elseif (stripos($finalKeterangan, 'terlambat') === false) {
                    $finalKeterangan = 'Terlambat — ' . $finalKeterangan;
                }
            }

            $sudahAdaAbsensi = false;
            if ($siswa) {
                $sudahAdaAbsensi = Absensi::where('siswa_id', $siswa->id)
                    ->whereDate('tanggal', $parsedDate)
                    ->exists();
            }

            $validRows[] = [
                'baris' => $barisKe,
                'nis' => $nis,
                'nama' => $siswa?->nama ?? $nama,
                'kelas_id' => $targetKelasId,
                'kelas_nama' => $targetKelasNama,
                'tanggal' => $parsedDate,
                'status_kode' => $parsedStatus['kode'],
                'status_label' => $parsedStatus['label'],
                'status_db' => $parsedStatus['db'],
                'is_terlambat' => $parsedStatus['is_terlambat'],
                'keterangan' => $finalKeterangan,
                'akan_buat_siswa' => $akanBuatSiswa,
                'akan_perbarui' => $sudahAdaAbsensi,
            ];
        }

        if ($validRows === [] && $invalidRows === []) {
            throw ValidationException::withMessages([
                'file' => ['Tidak ada baris data absensi yang ditemukan di bawah baris header.'],
            ]);
        }

        $token = (string) Str::uuid();

        $request->session()->put("import_absensi_preview.{$token}", [
            'token' => $token,
            'user_id' => $user->id,
            'kelas_id' => $kelas->id,
            'kelas_nama' => $kelas->nama,
            'nama_file' => $uploadedFile->getClientOriginalName(),
            'buat_siswa_baru' => $buatSiswaBaru,
            'valid_rows' => $validRows,
            'invalid_rows' => $invalidRows,
        ]);

        return redirect()->route('import-absensi.index', [
            'kelas_id' => $kelas->id,
            'preview_token' => $token,
        ]);
    }

    public function commit(Request $request): RedirectResponse
    {
        $user = $request->user();
        Gate::authorize('importAny', Absensi::class);

        $validated = $request->validate([
            'preview_token' => ['required', 'string'],
        ]);

        $token = $validated['preview_token'];
        $preview = $request->session()->get("import_absensi_preview.{$token}");

        if (! is_array($preview) || (int) ($preview['user_id'] ?? 0) !== (int) $user->id) {
            return redirect()
                ->route('import-absensi.index')
                ->with('error', 'Data pratinjau import tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang file.');
        }

        $kelas = Kelas::findOrFail((int) $preview['kelas_id']);
        Gate::authorize('importKelas', [Absensi::class, $kelas]);

        $validRows = $preview['valid_rows'] ?? [];
        if ($validRows === []) {
            $request->session()->forget("import_absensi_preview.{$token}");

            return redirect()
                ->route('import-absensi.index', ['kelas_id' => $kelas->id])
                ->with('error', 'Tidak terdapat baris valid untuk disimpan.');
        }

        $tahunPelajaran = TahunPelajaran::aktif() ?? TahunPelajaran::first();
        if (! $tahunPelajaran) {
            return redirect()
                ->route('import-absensi.index', ['kelas_id' => $kelas->id])
                ->with('error', 'Belum ada Tahun Pelajaran yang terdaftar. Silakan tambahkan Tahun Pelajaran terlebih dahulu.');
        }

        $buatSiswaBaru = $user->isAdmin() && ! empty($preview['buat_siswa_baru']);
        $jumlahDisimpan = 0;
        $jumlahSiswaBaru = 0;

        DB::transaction(function () use ($validRows, $buatSiswaBaru, $kelas, $tahunPelajaran, $user, &$jumlahDisimpan, &$jumlahSiswaBaru) {
            foreach ($validRows as $row) {
                $siswa = Siswa::where('nis', $row['nis'])->first();

                if (! $siswa) {
                    if (! $buatSiswaBaru) {
                        continue;
                    }
                    $siswa = Siswa::create([
                        'nis' => $row['nis'],
                        'nama' => $row['nama'],
                        'kelas_id' => $kelas->id,
                        'jenis_kelamin' => 'L',
                        'is_sekretaris' => false,
                    ]);
                    $jumlahSiswaBaru++;
                }

                if ($user->isWaliKelas() && ! in_array((int) $siswa->kelas_id, $user->managedKelasIds(), true)) {
                    abort(403, 'Anda tidak memiliki hak akses untuk menyimpan absensi kelas lain.');
                }

                Absensi::updateOrCreate(
                    [
                        'siswa_id' => $siswa->id,
                        'tanggal' => $row['tanggal'],
                    ],
                    [
                        'kelas_id' => $siswa->kelas_id,
                        'tahun_pelajaran_id' => $tahunPelajaran->id,
                        'status' => $row['status_db'],
                        'keterangan' => $row['keterangan'] !== '' ? $row['keterangan'] : null,
                        'dicatat_oleh' => $user->id,
                    ]
                );

                $jumlahDisimpan++;
            }
        });

        $request->session()->forget("import_absensi_preview.{$token}");

        $pesan = "Import selesai! {$jumlahDisimpan} baris data absensi berhasil disimpan/diperbarui.";
        if ($jumlahSiswaBaru > 0) {
            $pesan .= " ({$jumlahSiswaBaru} siswa baru berhasil ditambahkan ke Kelas {$kelas->nama}).";
        }

        return redirect()
            ->route('import-absensi.index', ['kelas_id' => $kelas->id])
            ->with('success', $pesan);
    }

    private function parseSpreadsheetDate(mixed $raw): ?string
    {
        if ($raw instanceof \DateTimeInterface) {
            return $raw->format('Y-m-d');
        }

        $str = trim((string) $raw);
        if ($str === '') {
            return null;
        }

        // Nomor serial tanggal Excel (mis. 46373)
        if (preg_match('/^\d{5}(\.\d+)?$/', $str)) {
            $serial = (int) floor((float) $str);
            if ($serial >= 25569 && $serial <= 80000) {
                $unix = ($serial - 25569) * 86400;

                return gmdate('Y-m-d', $unix);
            }
        }

        // YYYY-MM-DD atau YYYY/MM/DD
        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/', $str, $m)) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            $d = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }

            return null;
        }

        // DD/MM/YYYY atau DD-MM-YYYY
        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $str, $m)) {
            $d = (int) $m[1];
            $mo = (int) $m[2];
            $y = (int) $m[3];
            if (checkdate($mo, $d, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mo, $d);
            }

            return null;
        }

        return null;
    }

    /**
     * @return array{kode: string, label: string, db: string, is_terlambat: bool}|null
     */
    private function parseStatus(string $raw): ?array
    {
        $val = strtoupper(trim($raw));

        return match ($val) {
            'H', 'HADIR' => [
                'kode' => 'H',
                'label' => 'Hadir',
                'db' => 'hadir',
                'is_terlambat' => false,
            ],
            'S', 'SAKIT' => [
                'kode' => 'S',
                'label' => 'Sakit',
                'db' => 'sakit',
                'is_terlambat' => false,
            ],
            'I', 'IZIN', 'IJIN' => [
                'kode' => 'I',
                'label' => 'Izin',
                'db' => 'izin',
                'is_terlambat' => false,
            ],
            'A', 'ALFA', 'ALPHA', 'ALPA' => [
                'kode' => 'A',
                'label' => 'Alfa',
                'db' => 'alfa',
                'is_terlambat' => false,
            ],
            'T', 'TERLAMBAT' => [
                'kode' => 'T',
                'label' => 'Hadir (Terlambat)',
                'db' => 'hadir',
                'is_terlambat' => true,
            ],
            default => null,
        };
    }
}
