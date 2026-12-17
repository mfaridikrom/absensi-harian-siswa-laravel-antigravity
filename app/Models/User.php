<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'nama',
        'username',
        'email',
        'google_id',
        'password',
        'role',
        'is_approved',
        'foto',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_approved' => 'boolean',
        ];
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification((string) $token));
    }

    public static function generateUniqueUsername(string $seed): string
    {
        $base = Str::lower((string) preg_replace('/[^a-zA-Z0-9_]/', '_', trim($seed)));
        $base = trim((string) preg_replace('/_+/', '_', $base), '_');
        if ($base === '') {
            $base = 'pengguna';
        }
        $base = Str::limit($base, 40, '');

        $candidate = $base;
        $counter = 1;
        while (static::where('username', $candidate)->exists()) {
            $candidate = $base . '_' . $counter;
            $counter++;
        }

        return $candidate;
    }

    public function siswa(): HasOne
    {
        return $this->hasOne(Siswa::class, 'user_id');
    }

    public function guru(): HasOne
    {
        return $this->hasOne(Guru::class, 'user_id');
    }

    public function absensiDicatat(): HasMany
    {
        return $this->hasMany(Absensi::class, 'dicatat_oleh');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isWaliKelas(): bool
    {
        return $this->role === 'wali_kelas';
    }

    public function isGuruPiket(): bool
    {
        return $this->role === 'guru_piket';
    }

    public function isSiswa(): bool
    {
        return $this->role === 'siswa';
    }

    public function isSekretarisKelas(): bool
    {
        if (! $this->isSiswa()) {
            return false;
        }

        $siswa = $this->relationLoaded('siswa') ? $this->siswa : $this->siswa()->first();

        return (bool) ($siswa?->is_sekretaris);
    }

    /**
     * Satu Wali Kelas hanya memegang satu kelas yang diampunya.
     *
     * @return array<int>
     */
    public function managedKelasIds(): array
    {
        if ($this->isAdmin() || $this->isGuruPiket()) {
            return Kelas::orderBy('nama')->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        if ($this->isWaliKelas()) {
            $guru = $this->relationLoaded('guru') ? $this->guru : $this->guru()->first();
            if (! $guru) {
                return [];
            }

            $kelasId = Kelas::where('wali_kelas_id', $guru->id)->value('id') ?? $guru->kelas_id;

            return $kelasId ? [(int) $kelasId] : [];
        }

        if ($this->isSekretarisKelas()) {
            $siswa = $this->relationLoaded('siswa') ? $this->siswa : $this->siswa()->first();

            return $siswa && $siswa->kelas_id ? [(int) $siswa->kelas_id] : [];
        }

        return [];
    }

    public function canManageAbsensi(?int $kelasId = null): bool
    {
        if ($this->isAdmin() || $this->isGuruPiket()) {
            return true;
        }

        if ($this->isWaliKelas()) {
            if ($kelasId === null) {
                return true;
            }

            return in_array((int) $kelasId, $this->managedKelasIds(), true);
        }

        if ($this->isSekretarisKelas()) {
            $managedIds = $this->managedKelasIds();

            if ($kelasId === null) {
                return count($managedIds) > 0;
            }

            return in_array((int) $kelasId, $managedIds, true);
        }

        return false;
    }

    public function canViewRekap(?int $kelasId = null): bool
    {
        if ($this->isAdmin() || $this->isGuruPiket()) {
            return true;
        }

        if ($this->isWaliKelas()) {
            if ($kelasId === null) {
                return true;
            }

            return in_array((int) $kelasId, $this->managedKelasIds(), true);
        }

        return false;
    }

    public function canImportAbsensi(?int $kelasId = null): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->isWaliKelas()) {
            if ($kelasId === null) {
                return true;
            }

            return in_array((int) $kelasId, $this->managedKelasIds(), true);
        }

        return false;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'admin' => 'Administrator',
            'wali_kelas' => 'Wali Kelas',
            'guru_piket' => 'Guru Piket',
            'siswa' => $this->isSekretarisKelas() ? 'Siswa (Sekretaris Kelas)' : 'Siswa',
            default => ucfirst((string) $this->role),
        };
    }

    public function fotoUrl(): ?string
    {
        return $this->foto ? asset('storage/' . $this->foto) : null;
    }
}
