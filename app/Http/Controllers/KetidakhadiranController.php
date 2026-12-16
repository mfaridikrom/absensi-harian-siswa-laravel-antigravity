<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\Kelas;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KetidakhadiranController extends Controller
{
    public function index(Request $request): View
    {
        $hariIni = Carbon::today();
        $kelasId = $request->input('kelas_id');
        $statusFilter = $request->input('status');

        $kelasList = Kelas::orderBy('nama')->get();

        $ketidakhadiran = Absensi::with(['siswa', 'kelas', 'pencatat'])
            ->whereDate('tanggal', $hariIni->toDateString())
            ->whereIn('status', ['sakit', 'izin', 'alfa'])
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when(in_array($statusFilter, ['sakit', 'izin', 'alfa'], true), fn ($q) => $q->where('status', $statusFilter))
            ->get()
            ->sortBy([
                fn (Absensi $a, Absensi $b) => strcmp($a->kelas?->nama ?? '', $b->kelas?->nama ?? ''),
                fn (Absensi $a, Absensi $b) => strcmp($a->siswa?->nama ?? '', $b->siswa?->nama ?? ''),
            ])
            ->values();

        $semuaHariIni = Absensi::whereDate('tanggal', $hariIni->toDateString())
            ->whereIn('status', ['sakit', 'izin', 'alfa'])
            ->get();

        $ringkasan = [
            'total' => $semuaHariIni->count(),
            'sakit' => $semuaHariIni->where('status', 'sakit')->count(),
            'izin' => $semuaHariIni->where('status', 'izin')->count(),
            'alfa' => $semuaHariIni->where('status', 'alfa')->count(),
        ];

        return view('ketidakhadiran.index', compact(
            'hariIni',
            'kelasList',
            'kelasId',
            'statusFilter',
            'ketidakhadiran',
            'ringkasan'
        ));
    }
}
