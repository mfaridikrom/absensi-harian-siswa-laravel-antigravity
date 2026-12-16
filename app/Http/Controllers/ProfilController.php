<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load(['siswa.kelas', 'guru.kelas']);

        return view('profil.edit', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $rules = [
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if ($request->filled('password')) {
            $rules['current_password'] = ['required', 'current_password'];
            $rules['password'] = ['required', 'string', 'min:6', 'confirmed'];
        }

        $validated = $request->validate($rules);

        $payload = [
            'nama' => $validated['nama'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
        ];

        if ($request->filled('password')) {
            $payload['password'] = $validated['password'];
        }

        if ($request->hasFile('foto')) {
            if ($user->foto && Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }
            $payload['foto'] = $request->file('foto')->store('foto-profil', 'public');
        }

        $user->update($payload);

        if ($user->siswa) {
            $user->siswa->update(['nama' => $validated['nama']]);
        }

        if ($user->guru) {
            $user->guru->update(['nama' => $validated['nama']]);
        }

        return redirect()->route('profil.edit')->with('success', 'Profil akun berhasil diperbarui.');
    }

    public function destroyFoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->foto) {
            if (Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }
            $user->update(['foto' => null]);
        }

        return redirect()->route('profil.edit')->with('success', 'Foto profil berhasil dihapus.');
    }
}
