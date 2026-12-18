<?php

namespace App\Policies;

use App\Models\CareerRecord;
use App\Models\User;

class CareerRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_career_records');
    }

    public function view(User $user, CareerRecord $careerRecord): bool
    {
        return $user->can('view_career_records');
    }

    public function create(User $user): bool
    {
        return $user->can('create_career_records');
    }

    public function update(User $user, CareerRecord $careerRecord): bool
    {
        return $user->can('edit_career_records');
    }

    public function delete(User $user, CareerRecord $careerRecord): bool
    {
        return $user->can('delete_career_records');
    }
}
