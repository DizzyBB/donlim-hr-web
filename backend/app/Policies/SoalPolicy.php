<?php

namespace App\Policies;

use App\Models\Soal;
use App\Models\User;

class SoalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_soals');
    }

    public function view(User $user, Soal $soal): bool
    {
        return $user->can('view_soals');
    }

    public function create(User $user): bool
    {
        return $user->can('create_soals');
    }

    public function update(User $user, Soal $soal): bool
    {
        return $user->can('edit_soals');
    }

    public function delete(User $user, Soal $soal): bool
    {
        return $user->can('delete_soals');
    }
}
