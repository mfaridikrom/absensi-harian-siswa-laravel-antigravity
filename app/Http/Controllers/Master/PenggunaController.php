<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\User;
use App\Notifications\InformasiAbsensiNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->input('status', '');
        $role = (string) $request->input('role', '');
        $cari = trim((string) $request->input('cari', ''));

        $penggunaList = User::with(['guru.kelasDiampu', 'guru.kelas', 'siswa.kelas'])
            ->when($status === 'menunggu', fn ($q) => $q->where('is_approved', false))
            ->when($status === 'disetujui', fn ($q) => $q->where('is_approved', true))
            ->when(in_array($role, ['admin', 'wali_kelas', 'guru_piket', 'siswa'], true), fn ($q) => $q->where('role', $role))
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('nama', 'like', "%{$cari}%")
                        ->orWhere('email', 'like', "%{$cari}%")
                        ->orWhere('username', 'like', "%{$cari}%");
                });
            })
            ->orderBy('is_approved')
            ->orderByDesc('created_at')
            ->get();

        $jumlahMenunggu = User::where('is_approved', false)->count();
        $kelasList = Kelas::with('waliKelas')->orderBy('nama')->get();

        return view('master.pengguna.index', compact(
            'penggunaList',
            'jumlahMenunggu',
            'kelasList',
            'status',
            'role',
            'cari'
        ));
    }

    public function approve(Request $request, User $pengguna): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['nullable', Rule::in(['admin', 'wali_kelas', 'guru_piket', 'siswa'])],
            'kelas_id' => ['nullable', 'exists:kelas,id'],
            'nip' => ['nullable', 'string', 'max:50'],
        ]);

        DB::transaction(function () use ($pengguna, $validated) {
            $targetRole = $validated['role'] ?? $pengguna->role;
            $kelasId = $targetRole === 'wali_kelas' ? ($validated['kelas_id'] ?? null) : null;

            $pengguna->update([
                'role' => $targetRole,
                'is_approved' => true,
            ]);

            $this->syncWaliKelasAssignment($pengguna, $targetRole, $kelasId, $validated['nip'] ?? null);

            $pengguna->notify(new InformasiAbsensiNotification(
                judul: 'Akun Anda Telah Disetujui',
                pesan: 'Administrator telah menyetujui akun Anda sebagai ' . $pengguna->fresh()->roleLabel() . '.',
                tipe: 'success',
                url: route('dashboard', [], false),
            ));
        });

        return redirect()
            ->route('master.pengguna.index')
            ->with('success', "Akun {$pengguna->nama} berhasil disetujui.");
    }

    public function update(Request $request, User $pengguna): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'max:100', Rule::unique('users', 'username')->ignore($pengguna->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($pengguna->id)],
            'role' => ['required', Rule::in(['admin', 'wali_kelas', 'guru_piket', 'siswa'])],
            'is_approved' => ['nullable', 'boolean'],
            'kelas_id' => ['nullable', 'exists:kelas,id'],
            'nip' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:6'],
        ]);

        if ($request->user()->id === $pengguna->id && (! $request->boolean('is_approved', true) || $validated['role'] !== 'admin')) {
            return redirect()
                ->route('master.pengguna.index')
                ->with('error', 'Tidak dapat menonaktifkan atau mengubah peran akun Administrator yang sedang digunakan.');
        }

        DB::transaction(function () use ($request, $pengguna, $validated) {
            $isApproved = $request->boolean('is_approved');
            $targetRole = $validated['role'];
            $kelasId = $targetRole === 'wali_kelas' ? ($validated['kelas_id'] ?? null) : null;

            $payload = [
                'nama' => $validated['nama'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? null,
                'role' => $targetRole,
                'is_approved' => $isApproved,
            ];

            if (! empty($validated['password'])) {
                $payload['password'] = $validated['password'];
            }

            $pengguna->update($payload);

            if ($pengguna->siswa) {
                $pengguna->siswa->update(['nama' => $validated['nama']]);
            }

            $this->syncWaliKelasAssignment($pengguna, $targetRole, $kelasId, $validated['nip'] ?? null);
        });

        return redirect()
            ->route('master.pengguna.index')
            ->with('success', "Data pengguna {$pengguna->nama} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $pengguna): RedirectResponse
    {
        if ($request->user()->id === $pengguna->id) {
            return redirect()
                ->route('master.pengguna.index')
                ->with('error', 'Tidak dapat menghapus akun yang sedang digunakan.');
        }

        if ($pengguna->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            return redirect()
                ->route('master.pengguna.index')
                ->with('error', 'Minimal harus terdapat satu akun Administrator aktif.');
        }

        DB::transaction(function () use ($pengguna) {
            if ($pengguna->guru) {
                Kelas::where('wali_kelas_id', $pengguna->guru->id)->update(['wali_kelas_id' => null]);
                $pengguna->guru->delete();
            }
            if ($pengguna->siswa) {
                $pengguna->siswa->update(['user_id' => null]);
            }
            $pengguna->delete();
        });

        return redirect()
            ->route('master.pengguna.index')
            ->with('success', 'Data pengguna berhasil dihapus.');
    }

    private function syncWaliKelasAssignment(User $pengguna, string $targetRole, ?int $kelasId, ?string $nip): void
    {
        $guru = $pengguna->guru()->first();

        if ($targetRole === 'wali_kelas') {
            if (! $guru) {
                $defaultNip = ($nip !== null && trim($nip) !== '')
                    ? trim($nip)
                    : 'WK-' . str_pad((string) $pengguna->id, 5, '0', STR_PAD_LEFT);

                if (Guru::where('nip', $defaultNip)->exists()) {
                    $defaultNip .= '-' . $pengguna->id;
                }

                $guru = Guru::create([
                    'user_id' => $pengguna->id,
                    'nip' => $defaultNip,
                    'nama' => $pengguna->nama,
                    'is_wali_kelas' => true,
                    'kelas_id' => null,
                ]);
            } else {
                $guruUpdate = [
                    'nama' => $pengguna->nama,
                    'is_wali_kelas' => true,
                ];
                if ($nip !== null && trim($nip) !== '' && ! Guru::where('nip', trim($nip))->where('id', '!=', $guru->id)->exists()) {
                    $guruUpdate['nip'] = trim($nip);
                }
                $guru->update($guruUpdate);
            }

            // Satu wali kelas hanya memegang satu kelas: lepaskan kelas lama milik guru ini
            Kelas::where('wali_kelas_id', $guru->id)
                ->when($kelasId, fn ($q) => $q->where('id', '!=', $kelasId))
                ->update(['wali_kelas_id' => null]);

            if ($kelasId) {
                // Lepaskan wali kelas sebelumnya pada kelas target
                Guru::where('kelas_id', $kelasId)
                    ->where('id', '!=', $guru->id)
                    ->update([
                        'kelas_id' => null,
                        'is_wali_kelas' => false,
                    ]);

                $guru->update([
                    'is_wali_kelas' => true,
                    'kelas_id' => $kelasId,
                ]);

                Kelas::where('id', $kelasId)->update(['wali_kelas_id' => $guru->id]);
            } else {
                $guru->update(['kelas_id' => null]);
            }

            return;
        }

        if ($guru) {
            Kelas::where('wali_kelas_id', $guru->id)->update(['wali_kelas_id' => null]);
            $guru->update([
                'nama' => $pengguna->nama,
                'is_wali_kelas' => false,
                'kelas_id' => null,
            ]);
        }
    }
}
