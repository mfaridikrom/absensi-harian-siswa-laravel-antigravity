<?php

namespace App\Http\Controllers\Sekolah;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KelasController extends Controller
{
    public function index(): View
    {
        $kelasList = Kelas::with(['waliKelas', 'sekretaris'])
            ->withCount('siswa')
            ->orderBy('tingkat')
            ->orderBy('nama')
            ->get();

        $guruList = Guru::orderBy('nama')->get();

        return view('sekolah.kelas.index', compact('kelasList', 'guruList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', 'unique:kelas,nama'],
            'tingkat' => ['required', 'string', 'max:50'],
            'wali_kelas_id' => ['nullable', 'exists:guru,id'],
        ]);

        DB::transaction(function () use ($validated) {
            $waliId = $validated['wali_kelas_id'] ?? null;

            if ($waliId) {
                Kelas::where('wali_kelas_id', $waliId)->update(['wali_kelas_id' => null]);
            }

            $kelas = Kelas::create([
                'nama' => $validated['nama'],
                'tingkat' => $validated['tingkat'],
                'wali_kelas_id' => $waliId,
            ]);

            if ($waliId) {
                $guru = Guru::find($waliId);
                if ($guru) {
                    $guru->update([
                        'is_wali_kelas' => true,
                        'kelas_id' => $kelas->id,
                    ]);
                    if ($guru->user && $guru->user->role !== 'admin') {
                        $guru->user->update(['role' => 'wali_kelas']);
                    }
                }
            }
        });

        return redirect()->route('sekolah.kelas.index')->with('success', 'Data kelas berhasil ditambahkan.');
    }

    public function update(Request $request, Kelas $kela): RedirectResponse
    {
        $kelas = $kela;

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100', Rule::unique('kelas', 'nama')->ignore($kelas->id)],
            'tingkat' => ['required', 'string', 'max:50'],
            'wali_kelas_id' => ['nullable', 'exists:guru,id'],
        ]);

        DB::transaction(function () use ($validated, $kelas) {
            $oldWaliId = $kelas->wali_kelas_id;
            $newWaliId = $validated['wali_kelas_id'] ?? null;

            if ($oldWaliId && (int) $oldWaliId !== (int) $newWaliId) {
                $oldGuru = Guru::find($oldWaliId);
                if ($oldGuru) {
                    $oldGuru->update([
                        'is_wali_kelas' => false,
                        'kelas_id' => null,
                    ]);
                    if ($oldGuru->user && $oldGuru->user->role === 'wali_kelas') {
                        $oldGuru->user->update(['role' => 'guru_piket']);
                    }
                }
            }

            if ($newWaliId) {
                Kelas::where('wali_kelas_id', $newWaliId)
                    ->where('id', '!=', $kelas->id)
                    ->update(['wali_kelas_id' => null]);
            }

            $kelas->update([
                'nama' => $validated['nama'],
                'tingkat' => $validated['tingkat'],
                'wali_kelas_id' => $newWaliId,
            ]);

            if ($newWaliId) {
                $newGuru = Guru::find($newWaliId);
                if ($newGuru) {
                    $newGuru->update([
                        'is_wali_kelas' => true,
                        'kelas_id' => $kelas->id,
                    ]);
                    if ($newGuru->user && $newGuru->user->role !== 'admin') {
                        $newGuru->user->update(['role' => 'wali_kelas']);
                    }
                }
            }
        });

        return redirect()->route('sekolah.kelas.index')->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(Kelas $kela): RedirectResponse
    {
        $kelas = $kela;

        DB::transaction(function () use ($kelas) {
            Guru::where('kelas_id', $kelas->id)->update([
                'is_wali_kelas' => false,
                'kelas_id' => null,
            ]);
            $kelas->delete();
        });

        return redirect()->route('sekolah.kelas.index')->with('success', 'Data kelas berhasil dihapus.');
    }
}
