<?php

namespace App\Policies;

use App\Models\TrainingActivity;
use App\Models\User;

class TrainingActivityPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_training_activities');
    }

    public function view(User $user, TrainingActivity $trainingActivity): bool
    {
        return $user->can('view_training_activities');
    }

    public function create(User $user): bool
    {
        return $user->can('create_training_activities');
    }

    public function update(User $user, TrainingActivity $trainingActivity): bool
    {
        return $user->can('edit_training_activities');
    }

    public function delete(User $user, TrainingActivity $trainingActivity): bool
    {
        return $user->can('delete_training_activities');
    }
}
