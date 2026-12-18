<?php

namespace App\Policies;

use App\Models\RecruitmentSource;
use App\Models\User;

class RecruitmentSourcePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_recruitment_sources');
    }

    public function view(User $user, RecruitmentSource $record): bool
    {
        return $user->can('view_recruitment_sources');
    }

    public function create(User $user): bool
    {
        return $user->can('create_recruitment_sources');
    }

    public function update(User $user, RecruitmentSource $record): bool
    {
        return $user->can('edit_recruitment_sources');
    }

    public function delete(User $user, RecruitmentSource $record): bool
    {
        return $user->can('delete_recruitment_sources');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_recruitment_sources');
    }
}
