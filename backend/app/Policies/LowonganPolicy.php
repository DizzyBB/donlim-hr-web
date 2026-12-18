<?php

namespace App\Policies;

use App\Models\Lowongan;
use App\Models\User;

class LowonganPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_lowongans');
    }

    public function view(User $user, Lowongan $lowongan): bool
    {
        return $user->can('view_lowongans');
    }

    public function create(User $user): bool
    {
        return $user->can('create_lowongans');
    }

    public function update(User $user, Lowongan $lowongan): bool
    {
        return $user->can('edit_lowongans');
    }

    public function delete(User $user, Lowongan $lowongan): bool
    {
        return $user->can('delete_lowongans');
    }
}
