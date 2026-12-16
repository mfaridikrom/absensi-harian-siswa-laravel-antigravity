<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\HariLibur;
use App\Models\Kelas;
use App\Models\User;
use App\Notifications\InformasiAbsensiNotification;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $hariIni = Carbon::today();
        $liburHariIni = HariLibur::whereDate('tanggal', $hariIni->toDateString())->first();

        $managedIds = $user->managedKelasIds();
        $kelasScope = Kelas::with(['waliKelas.user', 'sekretaris.user'])
            ->withCount('siswa')
            ->when($user->isWaliKelas(), fn ($q) => $q->whereIn('id', $managedIds))
            ->orderBy('nama')
            ->get();

        $tercatatPerKelas = Absensi::whereDate('tanggal', $hariIni->toDateString())
            ->selectRaw('kelas_id, count(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');

        $statusKelasHariIni = $kelasScope->map(function (Kelas $kelas) use ($tercatatPerKelas) {
            $tercatat = (int) ($tercatatPerKelas[$kelas->id] ?? 0);

            return [
                'kelas' => $kelas,
                'tercatat' => $tercatat,
                'lengkap' => $kelas->siswa_count > 0 && $tercatat >= $kelas->siswa_count,
            ];
        });

        $notifikasiList = $user->notifications()->paginate(15);

        return view('notifikasi.index', compact(
            'hariIni',
            'liburHariIni',
            'statusKelasHariIni',
            'notifikasiList'
        ));
    }

    public function kirimPengingat(Request $request): RedirectResponse
    {
        $user = $request->user();
        $hariIni = Carbon::today();
        $tanggalFormatted = $hariIni->translatedFormat('d F Y');

        $managedIds = $user->managedKelasIds();
        $kelasScope = Kelas::with(['waliKelas.user', 'sekretaris.user'])
            ->withCount('siswa')
            ->when($user->isWaliKelas(), fn ($q) => $q->whereIn('id', $managedIds))
            ->get();

        $tercatatPerKelas = Absensi::whereDate('tanggal', $hariIni->toDateString())
            ->selectRaw('kelas_id, count(*) as total')
            ->groupBy('kelas_id')
            ->pluck('total', 'kelas_id');

        $jumlahDikirim = 0;

        foreach ($kelasScope as $kelas) {
            $tercatat = (int) ($tercatatPerKelas[$kelas->id] ?? 0);
            if ($kelas->siswa_count > 0 && $tercatat < $kelas->siswa_count) {
                $targets = collect();
                if ($kelas->waliKelas?->user) {
                    $targets->push($kelas->waliKelas->user);
                }
                if ($kelas->sekretaris?->user) {
                    $targets->push($kelas->sekretaris->user);
                }
                $guruPiketUsers = User::where('role', 'guru_piket')->get();
                $targets = $targets->merge($guruPiketUsers)->unique('id');

                foreach ($targets as $targetUser) {
                    $targetUser->notify(new InformasiAbsensiNotification(
                        judul: "Pengingat Absensi Kelas {$kelas->nama}",
                        pesan: "Absensi harian Kelas {$kelas->nama} untuk tanggal {$tanggalFormatted} belum lengkap ({$tercatat}/{$kelas->siswa_count} siswa). Mohon segera dilengkapi.",
                        tipe: 'warning',
                        url: route('absensi.index', ['kelas_id' => $kelas->id, 'tanggal' => $hariIni->toDateString()]),
                    ));
                    $jumlahDikirim++;
                }
            }
        }

        if ($jumlahDikirim === 0) {
            return redirect()->route('notifikasi.index')
                ->with('info', 'Seluruh kelas sudah melengkapi absensi hari ini atau belum ada penerima pengingat.');
        }

        return redirect()->route('notifikasi.index')
            ->with('success', "Pengingat absensi hari ini berhasil dikirim ({$jumlahDikirim} notifikasi).");
    }

    public function tandaiDibaca(Request $request, string $id): RedirectResponse
    {
        $notifikasi = $request->user()->notifications()->where('id', $id)->firstOrFail();
        $notifikasi->markAsRead();

        $targetUrl = $notifikasi->data['url'] ?? null;
        if ($request->boolean('buka') && $targetUrl) {
            return redirect()->to($targetUrl);
        }

        return redirect()->route('notifikasi.index')->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function tandaiSemuaDibaca(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return redirect()->route('notifikasi.index')->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
