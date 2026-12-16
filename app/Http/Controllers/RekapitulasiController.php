<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\HariLibur;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunPelajaran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RekapitulasiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        Gate::authorize('viewRekapAny', Absensi::class);

        $managedIds = $user->managedKelasIds();
        $kelasList = Kelas::with('waliKelas')
            ->when($user->isWaliKelas(), fn ($q) => $q->whereIn('id', $managedIds))
            ->orderBy('nama')
            ->get();

        $selectedKelas = null;
        if ($request->filled('kelas_id')) {
            $selectedKelas = Kelas::with('waliKelas')->findOrFail((int) $request->input('kelas_id'));
            Gate::authorize('viewRekapKelas', [Absensi::class, $selectedKelas]);
        } else {
            $selectedKelas = $kelasList->first();
        }

        $periode = $request->input('periode', 'bulanan');
        if (! in_array($periode, ['harian', 'bulanan', 'triwulan', 'semester'], true)) {
            $periode = 'bulanan';
        }

        $today = Carbon::today();
        $tanggal = Carbon::parse($request->input('tanggal', $today->toDateString()))->toDateString();
        $bulan = max(1, min(12, (int) $request->input('bulan', $today->month)));
        $tahun = max(2000, min(2100, (int) $request->input('tahun', $today->year)));

        $tahunPelajaranList = TahunPelajaran::orderByDesc('is_aktif')->orderByDesc('nama')->get();
        $tahunAktif = TahunPelajaran::aktif() ?? $tahunPelajaranList->first();
        $tahunPelajaranId = (int) $request->input('tahun_pelajaran_id', $tahunAktif?->id ?? 0);
        $selectedTahunPelajaran = $tahunPelajaranList->firstWhere('id', $tahunPelajaranId) ?? $tahunAktif;

        $daftarBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $siswaList = $selectedKelas
            ? Siswa::where('kelas_id', $selectedKelas->id)->orderBy('nama')->get()
            : collect();

        $kolomTanggal = [];
        $rekapRows = [];
        $totalKeseluruhan = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alfa' => 0];
        $judulPeriode = '';
        $hariLiburPeriode = collect();

        if ($periode === 'bulanan') {
            $awalBulan = Carbon::createFromDate($tahun, $bulan, 1)->startOfDay();
            $akhirBulan = $awalBulan->copy()->endOfMonth()->startOfDay();
            $daysInMonth = $awalBulan->daysInMonth;
            $judulPeriode = 'Bulan ' . $daftarBulan[$bulan] . ' ' . $tahun;

            $hariLiburPeriode = HariLibur::whereBetween('tanggal', [
                $awalBulan->toDateString(),
                $akhirBulan->toDateString(),
            ])->get()->keyBy(fn (HariLibur $h) => (int) $h->tanggal->day);

            for ($d = 1; $d <= 31; $d++) {
                if ($d <= $daysInMonth) {
                    $dt = Carbon::createFromDate($tahun, $bulan, $d);
                    $libur = $hariLiburPeriode->get($d);
                    $kolomTanggal[$d] = [
                        'day' => $d,
                        'valid' => true,
                        'date' => $dt->toDateString(),
                        'is_weekend' => $dt->isWeekend(),
                        'hari_nama' => $dt->translatedFormat('D'),
                        'libur' => $libur,
                    ];
                } else {
                    $kolomTanggal[$d] = [
                        'day' => $d,
                        'valid' => false,
                        'date' => null,
                        'is_weekend' => false,
                        'hari_nama' => '-',
                        'libur' => null,
                    ];
                }
            }

            $absensiBulan = $selectedKelas
                ? Absensi::where('kelas_id', $selectedKelas->id)
                    ->whereBetween('tanggal', [$awalBulan->toDateString(), $akhirBulan->toDateString()])
                    ->get()
                    ->groupBy('siswa_id')
                : collect();

            foreach ($siswaList as $siswa) {
                $catatanSiswa = $absensiBulan->get($siswa->id, collect())
                    ->keyBy(fn (Absensi $a) => (int) $a->tanggal->day);

                $harian = [];
                $counts = ['hadir' => 0, 'sakit' => 0, 'izin' => 0, 'alfa' => 0];

                for ($d = 1; $d <= 31; $d++) {
                    if ($d > $daysInMonth) {
                        $harian[$d] = null;
                        continue;
                    }
                    $rec = $catatanSiswa->get($d);
                    if ($rec) {
                        $counts[$rec->status]++;
                        $harian[$d] = match ($rec->status) {
                            'hadir' => 'H',
                            'sakit' => 'S',
                            'izin' => 'I',
                            'alfa' => 'A',
                        };
                    } else {
                        $harian[$d] = '';
                    }
                }

                $totalKeseluruhan['hadir'] += $counts['hadir'];
                $totalKeseluruhan['sakit'] += $counts['sakit'];
                $totalKeseluruhan['izin'] += $counts['izin'];
                $totalKeseluruhan['alfa'] += $counts['alfa'];

                $rekapRows[] = [
                    'siswa' => $siswa,
                    'harian' => $harian,
                    'counts' => $counts,
                ];
            }
        } elseif ($periode === 'harian') {
            $dt = Carbon::parse($tanggal);
            $judulPeriode = 'Harian — ' . $dt->translatedFormat('l, d F Y');
            $hariLiburPeriode = HariLibur::whereDate('tanggal', $tanggal)->get();

            $absensiHarian = $selectedKelas
                ? Absensi::with('pencatat')
                    ->where('kelas_id', $selectedKelas->id)
                    ->whereDate('tanggal', $tanggal)
                    ->get()
                    ->keyBy('siswa_id')
                : collect();

            foreach ($siswaList as $siswa) {
                $rec = $absensiHarian->get($siswa->id);
                if ($rec) {
                    $totalKeseluruhan[$rec->status]++;
                }
                $rekapRows[] = [
                    'siswa' => $siswa,
                    'absensi' => $rec,
                ];
            }
        } elseif ($periode === 'triwulan') {
            $awalPeriode = Carbon::createFromDate($tahun, $bulan, 1)->startOfMonth();
            $akhirPeriode = $awalPeriode->copy()->addMonths(2)->endOfMonth();
            $judulPeriode = '3 Bulan (' . $awalPeriode->translatedFormat('F Y') . ' s.d. ' . $akhirPeriode->translatedFormat('F Y') . ')';

            $absensiPeriode = $selectedKelas
                ? Absensi::where('kelas_id', $selectedKelas->id)
                    ->whereBetween('tanggal', [$awalPeriode->toDateString(), $akhirPeriode->toDateString()])
                    ->get()
                    ->groupBy('siswa_id')
                : collect();

            foreach ($siswaList as $siswa) {
                $records = $absensiPeriode->get($siswa->id, collect());
                $counts = [
                    'hadir' => $records->where('status', 'hadir')->count(),
                    'sakit' => $records->where('status', 'sakit')->count(),
                    'izin' => $records->where('status', 'izin')->count(),
                    'alfa' => $records->where('status', 'alfa')->count(),
                ];
                $total = array_sum($counts);
                $persen = $total > 0 ? round(($counts['hadir'] / $total) * 100, 1) : 0.0;

                foreach ($counts as $k => $v) {
                    $totalKeseluruhan[$k] += $v;
                }

                $rekapRows[] = [
                    'siswa' => $siswa,
                    'counts' => $counts,
                    'total' => $total,
                    'persentase' => $persen,
                ];
            }
        } else {
            // semester
            $judulPeriode = $selectedTahunPelajaran
                ? 'Semester ' . ucfirst($selectedTahunPelajaran->semester) . ' — Tahun Pelajaran ' . $selectedTahunPelajaran->nama
                : 'Rekapitulasi Semester';

            $absensiSemester = ($selectedKelas && $selectedTahunPelajaran)
                ? Absensi::where('kelas_id', $selectedKelas->id)
                    ->where('tahun_pelajaran_id', $selectedTahunPelajaran->id)
                    ->get()
                    ->groupBy('siswa_id')
                : collect();

            foreach ($siswaList as $siswa) {
                $records = $absensiSemester->get($siswa->id, collect());
                $counts = [
                    'hadir' => $records->where('status', 'hadir')->count(),
                    'sakit' => $records->where('status', 'sakit')->count(),
                    'izin' => $records->where('status', 'izin')->count(),
                    'alfa' => $records->where('status', 'alfa')->count(),
                ];
                $total = array_sum($counts);
                $persen = $total > 0 ? round(($counts['hadir'] / $total) * 100, 1) : 0.0;

                foreach ($counts as $k => $v) {
                    $totalKeseluruhan[$k] += $v;
                }

                $rekapRows[] = [
                    'siswa' => $siswa,
                    'counts' => $counts,
                    'total' => $total,
                    'persentase' => $persen,
                ];
            }
        }

        return view('rekapitulasi.index', compact(
            'kelasList',
            'selectedKelas',
            'periode',
            'tanggal',
            'bulan',
            'tahun',
            'daftarBulan',
            'tahunPelajaranList',
            'selectedTahunPelajaran',
            'kolomTanggal',
            'rekapRows',
            'totalKeseluruhan',
            'judulPeriode',
            'hariLiburPeriode'
        ));
    }
}
