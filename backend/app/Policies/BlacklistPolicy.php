<?php

namespace App\Policies;

use App\Models\Blacklist;
use App\Models\User;

class BlacklistPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_blacklists');
    }

    public function view(User $user, Blacklist $blacklist): bool
    {
        return $user->can('view_blacklists');
    }

    public function create(User $user): bool
    {
        return $user->can('create_blacklists');
    }

    public function update(User $user, Blacklist $blacklist): bool
    {
        return $user->can('edit_blacklists');
    }

    public function delete(User $user, Blacklist $blacklist): bool
    {
        return $user->can('delete_blacklists');
    }
}
