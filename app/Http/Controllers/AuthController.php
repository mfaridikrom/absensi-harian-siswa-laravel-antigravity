<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\InformasiAbsensiNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $identifier = trim((string) ($request->input('login') ?? $request->input('username') ?? $request->input('email') ?? ''));

        $request->merge(['login' => $identifier]);

        $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                'login' => [__('auth.failed')],
            ]);
        }

        if (! $user->is_approved) {
            throw ValidationException::withMessages([
                'login' => ['Akun Anda masih menunggu persetujuan Administrator. Silakan tunggu hingga akun disetujui.'],
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $username = User::generateUniqueUsername(Str::before($validated['email'], '@'));

        $newUser = User::create([
            'nama' => trim($validated['nama']),
            'username' => $username,
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'wali_kelas',
            'is_approved' => false,
        ]);

        $admins = User::where('role', 'admin')->where('is_approved', true)->get();
        foreach ($admins as $admin) {
            $admin->notify(new InformasiAbsensiNotification(
                judul: 'Pendaftaran Akun Baru Menunggu Persetujuan',
                pesan: "{$newUser->nama} ({$newUser->email}) mendaftar sebagai Wali Kelas dan menunggu persetujuan.",
                tipe: 'warning',
                url: route('master.pengguna.index', ['status' => 'menunggu'], false),
            ));
        }

        return redirect()
            ->route('login')
            ->with('success', 'Pendaftaran berhasil! Akun Wali Kelas Anda sedang menunggu persetujuan Administrator sebelum dapat digunakan untuk masuk.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
