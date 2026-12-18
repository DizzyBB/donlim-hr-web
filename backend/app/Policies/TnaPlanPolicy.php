<?php

namespace App\Policies;

use App\Models\TnaPlan;
use App\Models\User;

class TnaPlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_tna_plans');
    }

    public function view(User $user, TnaPlan $tnaPlan): bool
    {
        return $user->can('view_tna_plans');
    }

    public function create(User $user): bool
    {
        return $user->can('create_tna_plans');
    }

    public function update(User $user, TnaPlan $tnaPlan): bool
    {
        return $user->can('edit_tna_plans');
    }

    public function delete(User $user, TnaPlan $tnaPlan): bool
    {
        return $user->can('delete_tna_plans');
    }
}
