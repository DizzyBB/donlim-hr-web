<?php

namespace App\Policies;

use App\Models\Interview;
use App\Models\User;

class InterviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_interviews');
    }

    public function view(User $user, Interview $record): bool
    {
        return $user->can('view_interviews');
    }

    public function create(User $user): bool
    {
        return $user->can('create_interviews');
    }

    public function update(User $user, Interview $record): bool
    {
        return $user->can('edit_interviews');
    }

    public function delete(User $user, Interview $record): bool
    {
        return $user->can('delete_interviews');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_interviews');
    }
}
