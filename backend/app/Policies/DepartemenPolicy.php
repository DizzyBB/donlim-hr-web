<?php

namespace App\Policies;

use App\Models\Departemen;
use App\Models\User;

class DepartemenPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_departemens');
    }

    public function view(User $user, Departemen $departemen): bool
    {
        return $user->can('view_departemens');
    }

    public function create(User $user): bool
    {
        return $user->can('create_departemens');
    }

    public function update(User $user, Departemen $departemen): bool
    {
        return $user->can('edit_departemens');
    }

    public function delete(User $user, Departemen $departemen): bool
    {
        return $user->can('delete_departemens');
    }
}
