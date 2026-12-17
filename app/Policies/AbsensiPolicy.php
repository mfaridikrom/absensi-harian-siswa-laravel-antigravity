<?php

namespace App\Policies;

use App\Models\Kelas;
use App\Models\User;

class AbsensiPolicy
{
    public function manageAny(User $user): bool
    {
        return $user->canManageAbsensi();
    }

    public function manageKelas(User $user, Kelas $kelas): bool
    {
        return $user->canManageAbsensi((int) $kelas->id);
    }

    public function viewRekapAny(User $user): bool
    {
        return $user->canViewRekap();
    }

    public function viewRekapKelas(User $user, Kelas $kelas): bool
    {
        return $user->canViewRekap((int) $kelas->id);
    }

    public function importAny(User $user): bool
    {
        return $user->canImportAbsensi();
    }

    public function importKelas(User $user, Kelas $kelas): bool
    {
        return $user->canImportAbsensi((int) $kelas->id);
    }

    public function viewOwnHistory(User $user): bool
    {
        return $user->isSiswa();
    }
}
