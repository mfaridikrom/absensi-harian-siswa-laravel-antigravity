<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuruController extends Controller
{
    public function index(): View
    {
        $guruList = Guru::with(['kelas', 'kelasDiampu', 'user'])->orderBy('nama')->get();
        $kelasList = Kelas::orderBy('nama')->get();

        return view('master.guru.index', compact('guruList', 'kelasList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nip' => ['required', 'string', 'max:50', 'unique:guru,nip'],
            'nama' => ['required', 'string', 'max:255'],
            'is_wali_kelas' => ['nullable', 'boolean'],
            'kelas_id' => ['nullable', 'exists:kelas,id'],
            'role_akun' => ['nullable', Rule::in(['tanpa_akun', 'wali_kelas', 'guru_piket'])],
            'username' => ['nullable', 'string', 'max:100', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($validated, $request) {
            $isWaliKelas = $request->boolean('is_wali_kelas') || ($validated['role_akun'] ?? '') === 'wali_kelas';
            $kelasId = $isWaliKelas ? ($validated['kelas_id'] ?? null) : null;
            $roleAkun = $validated['role_akun'] ?? ($isWaliKelas ? 'wali_kelas' : 'tanpa_akun');

            $userId = null;
            if ($roleAkun !== 'tanpa_akun' && ! empty($validated['username'])) {
                $user = User::create([
                    'nama' => $validated['nama'],
                    'username' => $validated['username'],
                    'email' => $validated['email'] ?? null,
                    'password' => ! empty($validated['password']) ? $validated['password'] : $validated['nip'],
                    'role' => $isWaliKelas ? 'wali_kelas' : 'guru_piket',
                ]);
                $userId = $user->id;
            }

            if ($kelasId) {
                Guru::where('kelas_id', $kelasId)->update([
                    'kelas_id' => null,
                    'is_wali_kelas' => false,
                ]);
            }

            $guru = Guru::create([
                'user_id' => $userId,
                'nip' => $validated['nip'],
                'nama' => $validated['nama'],
                'is_wali_kelas' => $isWaliKelas,
                'kelas_id' => $kelasId,
            ]);

            if ($kelasId) {
                Kelas::where('id', $kelasId)->update(['wali_kelas_id' => $guru->id]);
            }
        });

        return redirect()->route('master.guru.index')->with('success', 'Data guru berhasil ditambahkan.');
    }

    public function update(Request $request, Guru $guru): RedirectResponse
    {
        $validated = $request->validate([
            'nip' => ['required', 'string', 'max:50', Rule::unique('guru', 'nip')->ignore($guru->id)],
            'nama' => ['required', 'string', 'max:255'],
            'is_wali_kelas' => ['nullable', 'boolean'],
            'kelas_id' => ['nullable', 'exists:kelas,id'],
            'role_akun' => ['nullable', Rule::in(['tanpa_akun', 'wali_kelas', 'guru_piket'])],
            'username' => ['nullable', 'string', 'max:100', Rule::unique('users', 'username')->ignore($guru->user_id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($guru->user_id)],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($validated, $request, $guru) {
            $roleAkun = $validated['role_akun'] ?? ($guru->user?->role ?? 'tanpa_akun');
            $isWaliKelas = $request->boolean('is_wali_kelas') || $roleAkun === 'wali_kelas';
            $kelasId = $isWaliKelas ? ($validated['kelas_id'] ?? null) : null;

            Kelas::where('wali_kelas_id', $guru->id)->update(['wali_kelas_id' => null]);

            if ($kelasId) {
                Guru::where('kelas_id', $kelasId)
                    ->where('id', '!=', $guru->id)
                    ->update([
                        'kelas_id' => null,
                        'is_wali_kelas' => false,
                    ]);
            }

            $userId = $guru->user_id;
            $targetRole = $isWaliKelas ? 'wali_kelas' : 'guru_piket';

            if ($guru->user) {
                if ($roleAkun === 'tanpa_akun') {
                    $oldUser = $guru->user;
                    $userId = null;
                    $guru->update(['user_id' => null]);
                    $oldUser->delete();
                } else {
                    $userUpdate = [
                        'nama' => $validated['nama'],
                        'username' => ! empty($validated['username']) ? $validated['username'] : $guru->user->username,
                        'email' => $validated['email'] ?? null,
                        'role' => $targetRole,
                    ];
                    if (! empty($validated['password'])) {
                        $userUpdate['password'] = $validated['password'];
                    }
                    $guru->user->update($userUpdate);
                }
            } elseif ($roleAkun !== 'tanpa_akun' && ! empty($validated['username'])) {
                $newUser = User::create([
                    'nama' => $validated['nama'],
                    'username' => $validated['username'],
                    'email' => $validated['email'] ?? null,
                    'password' => ! empty($validated['password']) ? $validated['password'] : $validated['nip'],
                    'role' => $targetRole,
                ]);
                $userId = $newUser->id;
            }

            $guru->update([
                'user_id' => $userId,
                'nip' => $validated['nip'],
                'nama' => $validated['nama'],
                'is_wali_kelas' => $isWaliKelas,
                'kelas_id' => $kelasId,
            ]);

            if ($kelasId) {
                Kelas::where('id', $kelasId)->update(['wali_kelas_id' => $guru->id]);
            }
        });

        return redirect()->route('master.guru.index')->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(Guru $guru): RedirectResponse
    {
        DB::transaction(function () use ($guru) {
            Kelas::where('wali_kelas_id', $guru->id)->update(['wali_kelas_id' => null]);
            $linkedUser = $guru->user;
            $guru->delete();
            if ($linkedUser && in_array($linkedUser->role, ['wali_kelas', 'guru_piket'], true)) {
                $linkedUser->delete();
            }
        });

        return redirect()->route('master.guru.index')->with('success', 'Data guru berhasil dihapus.');
    }
}
