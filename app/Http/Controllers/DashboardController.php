<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Guru;
use App\Models\HariLibur;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\TahunPelajaran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $hariIni = Carbon::today();
        $tahunAktif = TahunPelajaran::aktif();
        $liburHariIni = HariLibur::whereDate('tanggal', $hariIni->toDateString())->first();

        if ($user->isSiswa()) {
            $siswa = $user->siswa()->with(['kelas.waliKelas'])->first();
            $query = Absensi::query()->where('siswa_id', $siswa?->id ?? 0);
            if ($tahunAktif) {
                $query->where('tahun_pelajaran_id', $tahunAktif->id);
            }

            $ringkasan = [
                'hadir' => (clone $query)->where('status', 'hadir')->count(),
                'sakit' => (clone $query)->where('status', 'sakit')->count(),
                'izin' => (clone $query)->where('status', 'izin')->count(),
                'alfa' => (clone $query)->where('status', 'alfa')->count(),
            ];

            $riwayatTerbaru = Absensi::with(['pencatat'])
                ->where('siswa_id', $siswa?->id ?? 0)
                ->orderByDesc('tanggal')
                ->limit(10)
                ->get();

            return view('dashboard.siswa', compact(
                'user',
                'siswa',
                'hariIni',
                'tahunAktif',
                'liburHariIni',
                'ringkasan',
                'riwayatTerbaru'
            ));
        }

        $managedKelasIds = $user->managedKelasIds();
        $kelasList = Kelas::with(['waliKelas', 'sekretaris'])
            ->withCount('siswa')
            ->when($user->isWaliKelas(), fn ($q) => $q->whereIn('id', $managedKelasIds))
            ->orderBy('nama')
            ->get();

        $absensiHariIni = Absensi::whereDate('tanggal', $hariIni->toDateString())
            ->when($user->isWaliKelas(), fn ($q) => $q->whereIn('kelas_id', $managedKelasIds))
            ->get();

        $totalSiswaScope = Siswa::when($user->isWaliKelas(), fn ($q) => $q->whereIn('kelas_id', $managedKelasIds))->count();

        $ringkasanHariIni = [
            'total_siswa' => $totalSiswaScope,
            'hadir' => $absensiHariIni->where('status', 'hadir')->count(),
            'sakit' => $absensiHariIni->where('status', 'sakit')->count(),
            'izin' => $absensiHariIni->where('status', 'izin')->count(),
            'alfa' => $absensiHariIni->where('status', 'alfa')->count(),
        ];
        $ringkasanHariIni['belum_absen'] = max(
            0,
            $totalSiswaScope - ($ringkasanHariIni['hadir'] + $ringkasanHariIni['sakit'] + $ringkasanHariIni['izin'] + $ringkasanHariIni['alfa'])
        );

        $statistikMaster = [
            'total_siswa' => Siswa::count(),
            'total_guru' => Guru::count(),
            'total_kelas' => Kelas::count(),
        ];

        $rekapPerKelas = $kelasList->map(function (Kelas $kelas) use ($absensiHariIni) {
            $perKelas = $absensiHariIni->where('kelas_id', $kelas->id);
            $tercatat = $perKelas->count();

            return [
                'kelas' => $kelas,
                'hadir' => $perKelas->where('status', 'hadir')->count(),
                'sakit' => $perKelas->where('status', 'sakit')->count(),
                'izin' => $perKelas->where('status', 'izin')->count(),
                'alfa' => $perKelas->where('status', 'alfa')->count(),
                'tercatat' => $tercatat,
                'belum' => max(0, $kelas->siswa_count - $tercatat),
            ];
        });

        return view('dashboard.index', compact(
            'user',
            'hariIni',
            'tahunAktif',
            'liburHariIni',
            'ringkasanHariIni',
            'statistikMaster',
            'rekapPerKelas'
        ));
    }
}
