<?php

namespace App\Policies;

use App\Models\Offering;
use App\Models\User;

class OfferingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_offerings');
    }

    public function view(User $user, Offering $record): bool
    {
        return $user->can('view_offerings');
    }

    public function create(User $user): bool
    {
        return $user->can('create_offerings');
    }

    public function update(User $user, Offering $record): bool
    {
        return $user->can('edit_offerings');
    }

    public function delete(User $user, Offering $record): bool
    {
        return $user->can('delete_offerings');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_offerings');
    }
}
