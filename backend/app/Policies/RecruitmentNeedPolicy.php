<?php

namespace App\Policies;

use App\Models\RecruitmentNeed;
use App\Models\User;

class RecruitmentNeedPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_recruitment_needs');
    }

    public function view(User $user, RecruitmentNeed $record): bool
    {
        return $user->can('view_recruitment_needs');
    }

    public function create(User $user): bool
    {
        return $user->can('create_recruitment_needs');
    }

    public function update(User $user, RecruitmentNeed $record): bool
    {
        return $user->can('edit_recruitment_needs');
    }

    public function delete(User $user, RecruitmentNeed $record): bool
    {
        return $user->can('delete_recruitment_needs');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_recruitment_needs');
    }
}
