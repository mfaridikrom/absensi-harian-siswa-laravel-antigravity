<?php

namespace App\Policies;

use App\Models\Kelas;
use App\Models\User;

class KelasPolicy
{
    public function manage(User $user): bool
    {
        return $user->isAdmin();
    }

    public function viewDiampu(User $user, Kelas $kelas): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isWaliKelas() && in_array((int) $kelas->id, $user->managedKelasIds(), true);
    }

    public function appointSekretaris(User $user, Kelas $kelas): bool
    {
        return $this->viewDiampu($user, $kelas);
    }
}
