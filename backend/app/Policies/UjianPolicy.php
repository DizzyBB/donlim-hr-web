<?php

namespace App\Policies;

use App\Models\Ujian;
use App\Models\User;

class UjianPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_ujians');
    }

    public function view(User $user, Ujian $ujian): bool
    {
        return $user->can('view_ujians');
    }

    public function create(User $user): bool
    {
        return $user->can('create_ujians');
    }

    public function update(User $user, Ujian $ujian): bool
    {
        return $user->can('edit_ujians');
    }

    public function delete(User $user, Ujian $ujian): bool
    {
        return $user->can('delete_ujians');
    }
}
