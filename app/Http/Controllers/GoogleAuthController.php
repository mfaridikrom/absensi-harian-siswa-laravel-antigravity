<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\InformasiAbsensiNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        if (empty(config('services.google.client_id')) || empty(config('services.google.client_secret'))) {
            return redirect()
                ->route('login')
                ->with('error', 'Konfigurasi Google OAuth belum diatur. Silakan hubungi Administrator.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()
                ->route('login')
                ->with('error', 'Autentikasi dengan Google gagal atau dibatalkan. Silakan coba kembali.');
        }

        $googleId = trim((string) $googleUser->getId());
        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $nama = trim((string) ($googleUser->getName() ?: $googleUser->getNickname() ?: Str::before($email, '@') ?: 'Pengguna Google'));

        if ($email === '') {
            return redirect()
                ->route('login')
                ->with('error', 'Akun Google tidak memiliki alamat email yang valid.');
        }

        $user = User::where('google_id', $googleId)
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            if ($user->google_id !== $googleId) {
                $user->update(['google_id' => $googleId]);
            }

            if (! $user->is_approved) {
                return redirect()
                    ->route('login')
                    ->with('info', 'Akun Google Anda sudah terhubung, namun masih menunggu persetujuan Administrator sebelum dapat masuk.');
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        $newUser = User::create([
            'nama' => $nama,
            'username' => User::generateUniqueUsername(Str::before($email, '@')),
            'email' => $email,
            'google_id' => $googleId,
            'password' => Str::random(32),
            'role' => 'wali_kelas',
            'is_approved' => false,
        ]);

        $admins = User::where('role', 'admin')->where('is_approved', true)->get();
        foreach ($admins as $admin) {
            $admin->notify(new InformasiAbsensiNotification(
                judul: 'Pendaftaran Google Baru Menunggu Persetujuan',
                pesan: "{$newUser->nama} ({$newUser->email}) mendaftar melalui Google sebagai Wali Kelas dan menunggu persetujuan.",
                tipe: 'warning',
                url: route('master.pengguna.index', ['status' => 'menunggu'], false),
            ));
        }

        return redirect()
            ->route('login')
            ->with('success', 'Pendaftaran melalui Google berhasil! Akun Wali Kelas Anda sedang menunggu persetujuan Administrator sebelum dapat digunakan untuk masuk.');
    }
}
