<?php

namespace App\Policies;

use App\Models\Onboarding;
use App\Models\User;

class OnboardingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_onboardings');
    }

    public function view(User $user, Onboarding $record): bool
    {
        return $user->can('view_onboardings');
    }

    public function create(User $user): bool
    {
        return $user->can('create_onboardings');
    }

    public function update(User $user, Onboarding $record): bool
    {
        return $user->can('edit_onboardings');
    }

    public function delete(User $user, Onboarding $record): bool
    {
        return $user->can('delete_onboardings');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_onboardings');
    }
}
