<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(): View
    {
        $adminList = User::where('role', 'admin')->orderBy('nama')->get();

        return view('master.admin.index', compact('adminList'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', 'unique:users,username'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            'nama' => $validated['nama'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'password' => $validated['password'],
            'role' => 'admin',
        ]);

        return redirect()->route('master.admin.index')->with('success', 'Data administrator berhasil ditambahkan.');
    }

    public function update(Request $request, User $admin): RedirectResponse
    {
        abort_unless($admin->isAdmin(), 404);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($admin->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->id)],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        $payload = [
            'nama' => $validated['nama'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $admin->update($payload);

        return redirect()->route('master.admin.index')->with('success', 'Data administrator berhasil diperbarui.');
    }

    public function destroy(Request $request, User $admin): RedirectResponse
    {
        abort_unless($admin->isAdmin(), 404);

        if ($request->user()->id === $admin->id) {
            return redirect()->route('master.admin.index')->with('error', 'Tidak dapat menghapus akun administrator yang sedang digunakan.');
        }

        if (User::where('role', 'admin')->count() <= 1) {
            return redirect()->route('master.admin.index')->with('error', 'Minimal harus terdapat satu administrator aktif.');
        }

        $admin->delete();

        return redirect()->route('master.admin.index')->with('success', 'Data administrator berhasil dihapus.');
    }
}
