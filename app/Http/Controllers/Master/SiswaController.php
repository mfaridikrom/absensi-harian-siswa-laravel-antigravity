<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiswaController extends Controller
{
    public function index(Request $request): View
    {
        $kelasId = $request->input('kelas_id');
        $cari = trim((string) $request->input('cari', ''));

        $siswaList = Siswa::with(['kelas', 'user'])
            ->when($kelasId, fn ($q) => $q->where('kelas_id', $kelasId))
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('nama', 'like', "%{$cari}%")
                        ->orWhere('nis', 'like', "%{$cari}%");
                });
            })
            ->orderBy('kelas_id')
            ->orderBy('nama')
            ->get();

        $kelasList = Kelas::orderBy('nama')->get();

        return view('master.siswa.index', compact('siswaList', 'kelasList', 'kelasId', 'cari'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:50', 'unique:siswa,nis'],
            'nama' => ['required', 'string', 'max:255'],
            'kelas_id' => ['required', 'exists:kelas,id'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'is_sekretaris' => ['nullable', 'boolean'],
            'username' => ['nullable', 'string', 'max:100', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $userId = null;
            $isSekretaris = $request->boolean('is_sekretaris');

            if (! empty($validated['username'])) {
                $user = User::create([
                    'nama' => $validated['nama'],
                    'username' => $validated['username'],
                    'email' => $validated['email'] ?? null,
                    'password' => ! empty($validated['password']) ? $validated['password'] : $validated['nis'],
                    'role' => 'siswa',
                ]);
                $userId = $user->id;
            }

            if ($isSekretaris) {
                Siswa::where('kelas_id', $validated['kelas_id'])->update(['is_sekretaris' => false]);
            }

            Siswa::create([
                'user_id' => $userId,
                'nis' => $validated['nis'],
                'nama' => $validated['nama'],
                'kelas_id' => $validated['kelas_id'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'is_sekretaris' => $isSekretaris,
            ]);
        });

        return redirect()->route('master.siswa.index')->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function update(Request $request, Siswa $siswa): RedirectResponse
    {
        $validated = $request->validate([
            'nis' => ['required', 'string', 'max:50', Rule::unique('siswa', 'nis')->ignore($siswa->id)],
            'nama' => ['required', 'string', 'max:255'],
            'kelas_id' => ['required', 'exists:kelas,id'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'is_sekretaris' => ['nullable', 'boolean'],
            'username' => ['nullable', 'string', 'max:100', Rule::unique('users', 'username')->ignore($siswa->user_id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($siswa->user_id)],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($validated, $request, $siswa) {
            $isSekretaris = $request->boolean('is_sekretaris');
            $userId = $siswa->user_id;

            if ($siswa->user) {
                $userUpdate = [
                    'nama' => $validated['nama'],
                    'username' => ! empty($validated['username']) ? $validated['username'] : $siswa->user->username,
                    'email' => $validated['email'] ?? null,
                ];
                if (! empty($validated['password'])) {
                    $userUpdate['password'] = $validated['password'];
                }
                $siswa->user->update($userUpdate);
            } elseif (! empty($validated['username'])) {
                $user = User::create([
                    'nama' => $validated['nama'],
                    'username' => $validated['username'],
                    'email' => $validated['email'] ?? null,
                    'password' => ! empty($validated['password']) ? $validated['password'] : $validated['nis'],
                    'role' => 'siswa',
                ]);
                $userId = $user->id;
            }

            if ($isSekretaris) {
                Siswa::where('kelas_id', $validated['kelas_id'])
                    ->where('id', '!=', $siswa->id)
                    ->update(['is_sekretaris' => false]);
            }

            $siswa->update([
                'user_id' => $userId,
                'nis' => $validated['nis'],
                'nama' => $validated['nama'],
                'kelas_id' => $validated['kelas_id'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'is_sekretaris' => $isSekretaris,
            ]);
        });

        return redirect()->route('master.siswa.index')->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Siswa $siswa): RedirectResponse
    {
        DB::transaction(function () use ($siswa) {
            $linkedUser = $siswa->user;
            $siswa->delete();
            if ($linkedUser && $linkedUser->role === 'siswa') {
                $linkedUser->delete();
            }
        });

        return redirect()->route('master.siswa.index')->with('success', 'Data siswa berhasil dihapus.');
    }
}
