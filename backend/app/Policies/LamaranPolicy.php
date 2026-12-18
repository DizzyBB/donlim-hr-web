<?php

namespace App\Policies;

use App\Models\Lamaran;
use App\Models\User;

class LamaranPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_lamarans');
    }

    public function view(User $user, Lamaran $lamaran): bool
    {
        return $user->can('view_lamarans');
    }

    public function create(User $user): bool
    {
        return $user->can('create_lamarans');
    }

    public function update(User $user, Lamaran $lamaran): bool
    {
        return $user->can('edit_lamarans');
    }

    public function delete(User $user, Lamaran $lamaran): bool
    {
        return $user->can('delete_lamarans');
    }
}
