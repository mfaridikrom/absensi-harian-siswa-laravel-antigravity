<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use App\Notifications\InformasiAbsensiNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class KelasAmpuController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $managedIds = $user->managedKelasIds();

        $kelasList = Kelas::with(['waliKelas', 'sekretaris', 'siswa.user'])
            ->whereIn('id', $managedIds)
            ->orderBy('nama')
            ->get();

        $selectedKelas = null;
        if ($request->filled('kelas_id')) {
            $target = Kelas::with(['waliKelas', 'sekretaris', 'siswa.user'])->findOrFail((int) $request->input('kelas_id'));
            Gate::authorize('viewDiampu', $target);
            $selectedKelas = $target;
        } else {
            $selectedKelas = $kelasList->first();
        }

        return view('kelas-ampu.index', compact('kelasList', 'selectedKelas'));
    }

    public function updateSekretaris(Request $request, Kelas $kelas): RedirectResponse
    {
        Gate::authorize('appointSekretaris', $kelas);

        $validated = $request->validate([
            'siswa_id' => ['nullable', 'exists:siswa,id'],
        ]);

        $siswaId = $validated['siswa_id'] ?? null;

        if ($siswaId) {
            $siswa = Siswa::where('id', $siswaId)->where('kelas_id', $kelas->id)->firstOrFail();

            DB::transaction(function () use ($kelas, $siswa) {
                Siswa::where('kelas_id', $kelas->id)->update(['is_sekretaris' => false]);
                $siswa->update(['is_sekretaris' => true]);

                if (! $siswa->user_id) {
                    $baseUsername = 'siswa_' . strtolower($siswa->nis);
                    $username = User::where('username', $baseUsername)->exists()
                        ? $baseUsername . '_' . $siswa->id
                        : $baseUsername;

                    $newUser = User::create([
                        'nama' => $siswa->nama,
                        'username' => $username,
                        'password' => $siswa->nis,
                        'role' => 'siswa',
                    ]);
                    $siswa->update(['user_id' => $newUser->id]);
                    $siswa->setRelation('user', $newUser);
                }

                if ($siswa->user) {
                    $siswa->user->notify(new InformasiAbsensiNotification(
                        judul: 'Penunjukan Sekretaris Kelas',
                        pesan: "Anda telah ditunjuk sebagai Sekretaris Kelas {$kelas->nama} untuk membantu pengelolaan absensi harian.",
                        tipe: 'success',
                        url: route('absensi.index', ['kelas_id' => $kelas->id]),
                    ));
                }
            });

            return redirect()->route('kelas-ampu.index', ['kelas_id' => $kelas->id])
                ->with('success', "{$siswa->nama} berhasil ditunjuk sebagai Sekretaris Kelas {$kelas->nama}.");
        }

        Siswa::where('kelas_id', $kelas->id)->update(['is_sekretaris' => false]);

        return redirect()->route('kelas-ampu.index', ['kelas_id' => $kelas->id])
            ->with('success', "Penunjukan Sekretaris Kelas {$kelas->nama} berhasil dicabut.");
    }
}
