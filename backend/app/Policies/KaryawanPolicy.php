<?php

namespace App\Policies;

use App\Models\Karyawan;
use App\Models\User;

class KaryawanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_karyawans');
    }

    public function view(User $user, Karyawan $karyawan): bool
    {
        return $user->can('view_karyawans');
    }

    public function create(User $user): bool
    {
        return $user->can('create_karyawans');
    }

    public function update(User $user, Karyawan $karyawan): bool
    {
        return $user->can('edit_karyawans');
    }

    public function delete(User $user, Karyawan $karyawan): bool
    {
        return $user->can('delete_karyawans');
    }
}
