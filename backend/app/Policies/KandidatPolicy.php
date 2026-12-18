<?php

namespace App\Policies;

use App\Models\Kandidat;
use App\Models\User;

class KandidatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_kandidats');
    }

    public function view(User $user, Kandidat $kandidat): bool
    {
        return $user->can('view_kandidats');
    }

    public function create(User $user): bool
    {
        return $user->can('create_kandidats');
    }

    public function update(User $user, Kandidat $kandidat): bool
    {
        return $user->can('edit_kandidats');
    }

    public function delete(User $user, Kandidat $kandidat): bool
    {
        return $user->can('delete_kandidats');
    }
}
