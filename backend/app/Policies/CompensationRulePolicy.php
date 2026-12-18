<?php

namespace App\Policies;

use App\Models\CompensationRule;
use App\Models\User;

class CompensationRulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_compensation_rules');
    }

    public function view(User $user, CompensationRule $compensationRule): bool
    {
        return $user->can('view_compensation_rules');
    }

    public function create(User $user): bool
    {
        return $user->can('create_compensation_rules');
    }

    public function update(User $user, CompensationRule $compensationRule): bool
    {
        return $user->can('edit_compensation_rules');
    }

    public function delete(User $user, CompensationRule $compensationRule): bool
    {
        return $user->can('delete_compensation_rules');
    }
}
