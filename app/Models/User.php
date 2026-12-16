<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'nama',
        'username',
        'email',
        'password',
        'role',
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
        ];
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

            $ids = Kelas::where('wali_kelas_id', $guru->id)->pluck('id')->map(fn ($id) => (int) $id)->all();
            if ($guru->kelas_id && ! in_array((int) $guru->kelas_id, $ids, true)) {
                $ids[] = (int) $guru->kelas_id;
            }

            return array_values(array_unique($ids));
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

        if ($this->isWaliKelas() || $this->isSekretarisKelas()) {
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
            $managedIds = $this->managedKelasIds();

            if ($kelasId === null) {
                return count($managedIds) > 0;
            }

            return in_array((int) $kelasId, $managedIds, true);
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
