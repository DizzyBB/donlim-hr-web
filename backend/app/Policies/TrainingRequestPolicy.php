<?php

namespace App\Policies;

use App\Models\TrainingRequest;
use App\Models\User;

class TrainingRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_training_requests');
    }

    public function view(User $user, TrainingRequest $trainingRequest): bool
    {
        return $user->can('view_training_requests');
    }

    public function create(User $user): bool
    {
        return $user->can('create_training_requests');
    }

    public function update(User $user, TrainingRequest $trainingRequest): bool
    {
        return $user->can('edit_training_requests');
    }

    public function delete(User $user, TrainingRequest $trainingRequest): bool
    {
        return $user->can('delete_training_requests');
    }
}
