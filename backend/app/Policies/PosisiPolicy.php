<?php

namespace App\Policies;

use App\Models\Posisi;
use App\Models\User;

class PosisiPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_posisis');
    }

    public function view(User $user, Posisi $posisi): bool
    {
        return $user->can('view_posisis');
    }

    public function create(User $user): bool
    {
        return $user->can('create_posisis');
    }

    public function update(User $user, Posisi $posisi): bool
    {
        return $user->can('edit_posisis');
    }

    public function delete(User $user, Posisi $posisi): bool
    {
        return $user->can('delete_posisis');
    }
}
