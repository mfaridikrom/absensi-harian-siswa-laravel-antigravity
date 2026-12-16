<?php

namespace App\Http\Controllers\Sekolah;

use App\Http\Controllers\Controller;
use App\Models\TahunPelajaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TahunPelajaranController extends Controller
{
    public function index(): View
    {
        $tahunPelajaranList = TahunPelajaran::orderByDesc('is_aktif')
            ->orderByDesc('nama')
            ->get();

        return view('sekolah.tahun-pelajaran.index', compact('tahunPelajaranList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $isAktif = $request->boolean('is_aktif');
            if ($isAktif || TahunPelajaran::count() === 0) {
                TahunPelajaran::query()->update(['is_aktif' => false]);
                $isAktif = true;
            }

            TahunPelajaran::create([
                'nama' => $validated['nama'],
                'semester' => $validated['semester'],
                'is_aktif' => $isAktif,
            ]);
        });

        return redirect()->route('sekolah.tahun-pelajaran.index')
            ->with('success', 'Tahun pelajaran berhasil ditambahkan.');
    }

    public function update(Request $request, TahunPelajaran $tahunPelajaran): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:50'],
            'semester' => ['required', Rule::in(['ganjil', 'genap'])],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($validated, $request, $tahunPelajaran) {
            $isAktif = $request->boolean('is_aktif');
            if ($isAktif) {
                TahunPelajaran::where('id', '!=', $tahunPelajaran->id)->update(['is_aktif' => false]);
            }

            $tahunPelajaran->update([
                'nama' => $validated['nama'],
                'semester' => $validated['semester'],
                'is_aktif' => $isAktif,
            ]);
        });

        return redirect()->route('sekolah.tahun-pelajaran.index')
            ->with('success', 'Tahun pelajaran berhasil diperbarui.');
    }

    public function activate(TahunPelajaran $tahunPelajaran): RedirectResponse
    {
        DB::transaction(function () use ($tahunPelajaran) {
            TahunPelajaran::where('id', '!=', $tahunPelajaran->id)->update(['is_aktif' => false]);
            $tahunPelajaran->update(['is_aktif' => true]);
        });

        return redirect()->route('sekolah.tahun-pelajaran.index')
            ->with('success', 'Tahun pelajaran aktif berhasil diubah.');
    }

    public function destroy(TahunPelajaran $tahunPelajaran): RedirectResponse
    {
        if ($tahunPelajaran->is_aktif && TahunPelajaran::count() > 1) {
            return redirect()->route('sekolah.tahun-pelajaran.index')
                ->with('error', 'Aktifkan tahun pelajaran lain terlebih dahulu sebelum menghapus tahun pelajaran aktif.');
        }

        $tahunPelajaran->delete();

        return redirect()->route('sekolah.tahun-pelajaran.index')
            ->with('success', 'Tahun pelajaran berhasil dihapus.');
    }
}
