<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\HariLibur;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunPelajaran;
use App\Models\User;
use App\Notifications\InformasiAbsensiNotification;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AbsensiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        Gate::authorize('manageAny', Absensi::class);

        $managedIds = $user->managedKelasIds();
        $kelasList = Kelas::with(['waliKelas', 'sekretaris'])
            ->whereIn('id', $managedIds)
            ->orderBy('nama')
            ->get();

        $selectedKelas = null;
        if ($request->filled('kelas_id')) {
            $selectedKelas = Kelas::with(['waliKelas', 'sekretaris'])->findOrFail((int) $request->input('kelas_id'));
            Gate::authorize('manageKelas', [Absensi::class, $selectedKelas]);
        } else {
            $selectedKelas = $kelasList->first();
        }

        $tanggalInput = $request->input('tanggal', Carbon::today()->toDateString());
        $tanggal = Carbon::parse($tanggalInput)->toDateString();
        $tanggalCarbon = Carbon::parse($tanggal);

        $tahunAktif = TahunPelajaran::aktif() ?? TahunPelajaran::first();
        $hariLibur = HariLibur::whereDate('tanggal', $tanggal)->first();

        $siswaList = collect();
        $absensiMap = collect();

        if ($selectedKelas) {
            $siswaList = Siswa::where('kelas_id', $selectedKelas->id)
                ->orderBy('nama')
                ->get();

            $absensiMap = Absensi::with('pencatat')
                ->where('kelas_id', $selectedKelas->id)
                ->whereDate('tanggal', $tanggal)
                ->get()
                ->keyBy('siswa_id');
        }

        return view('absensi.index', compact(
            'kelasList',
            'selectedKelas',
            'tanggal',
            'tanggalCarbon',
            'tahunAktif',
            'hariLibur',
            'siswaList',
            'absensiMap'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'kelas_id' => ['required', 'exists:kelas,id'],
            'tanggal' => ['required', 'date'],
            'absensi' => ['required', 'array', 'min:1'],
        ]);

        $kelas = Kelas::with('waliKelas.user')->findOrFail((int) $validated['kelas_id']);
        Gate::authorize('manageKelas', [Absensi::class, $kelas]);

        $tanggal = Carbon::parse($validated['tanggal'])->toDateString();
        $tahunPelajaran = TahunPelajaran::aktif() ?? TahunPelajaran::first();

        if (! $tahunPelajaran) {
            throw ValidationException::withMessages([
                'kelas_id' => ['Belum ada Tahun Pelajaran yang terdaftar. Silakan tambahkan Tahun Pelajaran terlebih dahulu.'],
            ]);
        }

        $allowedStatuses = ['hadir', 'sakit', 'izin', 'alfa'];
        $normalizedEntries = [];

        foreach ($validated['absensi'] as $siswaId => $entry) {
            $status = is_array($entry) ? ($entry['status'] ?? null) : $entry;
            $keterangan = is_array($entry) ? ($entry['keterangan'] ?? null) : null;

            if (! in_array($status, $allowedStatuses, true)) {
                throw ValidationException::withMessages([
                    "absensi.{$siswaId}.status" => ['Status kehadiran harus salah satu dari: hadir, sakit, izin, alfa.'],
                ]);
            }

            $normalizedEntries[(int) $siswaId] = [
                'status' => $status,
                'keterangan' => $keterangan !== null && trim((string) $keterangan) !== '' ? trim((string) $keterangan) : null,
            ];
        }

        $validSiswaIds = Siswa::where('kelas_id', $kelas->id)
            ->whereIn('id', array_keys($normalizedEntries))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $counts = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alfa' => 0];

        DB::transaction(function () use ($validSiswaIds, $normalizedEntries, $kelas, $tahunPelajaran, $tanggal, $user, &$counts) {
            foreach ($validSiswaIds as $siswaId) {
                $item = $normalizedEntries[$siswaId];
                $counts[$item['status']]++;

                Absensi::updateOrCreate(
                    [
                        'siswa_id' => $siswaId,
                        'tanggal' => $tanggal,
                    ],
                    [
                        'kelas_id' => $kelas->id,
                        'tahun_pelajaran_id' => $tahunPelajaran->id,
                        'status' => $item['status'],
                        'keterangan' => $item['keterangan'],
                        'dicatat_oleh' => $user->id,
                    ]
                );
            }
        });

        $tanggalFormatted = Carbon::parse($tanggal)->translatedFormat('d F Y');
        $ringkasanTeks = "H: {$counts['hadir']}, S: {$counts['sakit']}, I: {$counts['izin']}, A: {$counts['alfa']}";

        $penerimaIds = User::whereIn('role', ['admin', 'guru_piket'])->pluck('id')->all();
        if ($kelas->waliKelas?->user_id) {
            $penerimaIds[] = $kelas->waliKelas->user_id;
        }
        $penerimaIds = array_values(array_unique($penerimaIds));

        $penerimaList = User::whereIn('id', $penerimaIds)->get();
        foreach ($penerimaList as $penerima) {
            $penerima->notify(new InformasiAbsensiNotification(
                judul: "Absensi Kelas {$kelas->nama} Diperbarui",
                pesan: "Absensi kelas {$kelas->nama} tanggal {$tanggalFormatted} telah dicatat oleh {$user->nama} ({$ringkasanTeks}).",
                tipe: ($counts['alfa'] > 0 ? 'warning' : 'info'),
                url: route('absensi.index', ['kelas_id' => $kelas->id, 'tanggal' => $tanggal]),
            ));
        }

        return redirect()
            ->route('absensi.index', ['kelas_id' => $kelas->id, 'tanggal' => $tanggal])
            ->with('success', "Data absensi kelas {$kelas->nama} tanggal {$tanggalFormatted} berhasil disimpan.");
    }

    public function riwayat(Request $request): View
    {
        $user = $request->user();
        Gate::authorize('viewOwnHistory', Absensi::class);

        $siswa = $user->siswa()->with(['kelas.waliKelas'])->firstOrFail();

        $bulan = $request->filled('bulan') ? max(1, min(12, (int) $request->input('bulan'))) : null;
        $tahun = $request->filled('tahun') ? max(2000, min(2100, (int) $request->input('tahun'))) : null;

        $query = Absensi::with(['tahunPelajaran', 'pencatat'])
            ->where('siswa_id', $siswa->id);

        if ($bulan && $tahun) {
            $awal = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth()->toDateString();
            $akhir = Carbon::createFromDate($tahun, $bulan, 1)->endOfMonth()->toDateString();
            $query->whereBetween('tanggal', [$awal, $akhir]);
        } elseif ($tahun) {
            $query->whereBetween('tanggal', ["{$tahun}-01-01", "{$tahun}-12-31"]);
        }

        $riwayatList = $query->orderByDesc('tanggal')->get();

        $ringkasan = [
            'hadir' => $riwayatList->where('status', 'hadir')->count(),
            'sakit' => $riwayatList->where('status', 'sakit')->count(),
            'izin' => $riwayatList->where('status', 'izin')->count(),
            'alfa' => $riwayatList->where('status', 'alfa')->count(),
        ];

        $daftarBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return view('absensi.riwayat', compact(
            'siswa',
            'riwayatList',
            'ringkasan',
            'bulan',
            'tahun',
            'daftarBulan'
        ));
    }
}
