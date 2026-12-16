<?php

namespace App\Http\Controllers\Sekolah;

use App\Http\Controllers\Controller;
use App\Models\HariLibur;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HariLiburController extends Controller
{
    public function index(Request $request): View
    {
        $today = Carbon::today();
        $bulan = max(1, min(12, (int) $request->input('bulan', $today->month)));
        $tahun = max(2000, min(2100, (int) $request->input('tahun', $today->year)));

        $awalBulan = Carbon::createFromDate($tahun, $bulan, 1)->startOfDay();
        $akhirBulan = $awalBulan->copy()->endOfMonth()->startOfDay();

        $hariLiburList = HariLibur::orderBy('tanggal')->get();

        $liburBulanMap = HariLibur::whereBetween('tanggal', [
            $awalBulan->toDateString(),
            $akhirBulan->toDateString(),
        ])
            ->orderBy('tanggal')
            ->get()
            ->groupBy(fn (HariLibur $item) => $item->tanggal->toDateString());

        $mulaiGrid = $awalBulan->copy()->startOfWeek(Carbon::MONDAY);
        $akhirGrid = $akhirBulan->copy()->endOfWeek(Carbon::SUNDAY);

        $kalenderMinggu = [];
        $cursor = $mulaiGrid->copy();
        while ($cursor->lte($akhirGrid)) {
            $minggu = [];
            for ($i = 0; $i < 7; $i++) {
                $dateKey = $cursor->toDateString();
                $minggu[] = [
                    'tanggal' => $cursor->copy(),
                    'date_key' => $dateKey,
                    'in_month' => $cursor->month === $bulan,
                    'is_weekend' => $cursor->isWeekend(),
                    'is_today' => $cursor->isSameDay($today),
                    'libur' => $liburBulanMap->get($dateKey, collect()),
                ];
                $cursor->addDay();
            }
            $kalenderMinggu[] = $minggu;
        }

        $daftarBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return view('sekolah.hari-libur.index', compact(
            'hariLiburList',
            'kalenderMinggu',
            'bulan',
            'tahun',
            'awalBulan',
            'daftarBulan'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'keterangan' => ['required', 'string', 'max:255'],
            'jenis' => ['required', Rule::in(['internal', 'nasional'])],
        ]);

        $libur = HariLibur::create($validated);

        return redirect()->route('sekolah.hari-libur.index', [
            'bulan' => $libur->tanggal->month,
            'tahun' => $libur->tanggal->year,
        ])->with('success', 'Data hari libur berhasil ditambahkan.');
    }

    public function update(Request $request, HariLibur $hariLibur): RedirectResponse
    {
        $validated = $request->validate([
            'tanggal' => ['required', 'date'],
            'keterangan' => ['required', 'string', 'max:255'],
            'jenis' => ['required', Rule::in(['internal', 'nasional'])],
        ]);

        $hariLibur->update($validated);

        return redirect()->route('sekolah.hari-libur.index', [
            'bulan' => $hariLibur->tanggal->month,
            'tahun' => $hariLibur->tanggal->year,
        ])->with('success', 'Data hari libur berhasil diperbarui.');
    }

    public function destroy(HariLibur $hariLibur): RedirectResponse
    {
        $bulan = $hariLibur->tanggal->month;
        $tahun = $hariLibur->tanggal->year;
        $hariLibur->delete();

        return redirect()->route('sekolah.hari-libur.index', [
            'bulan' => $bulan,
            'tahun' => $tahun,
        ])->with('success', 'Data hari libur berhasil dihapus.');
    }
}
