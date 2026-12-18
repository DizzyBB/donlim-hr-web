<?php

namespace App\Policies;

use App\Models\Psikotes;
use App\Models\User;

class PsikotesPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_psikotes');
    }

    public function view(User $user, Psikotes $psikotes): bool
    {
        return $user->can('view_psikotes');
    }

    public function create(User $user): bool
    {
        return $user->can('create_psikotes');
    }

    public function update(User $user, Psikotes $psikotes): bool
    {
        return $user->can('edit_psikotes');
    }

    public function delete(User $user, Psikotes $psikotes): bool
    {
        return $user->can('delete_psikotes');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_psikotes');
    }
}
