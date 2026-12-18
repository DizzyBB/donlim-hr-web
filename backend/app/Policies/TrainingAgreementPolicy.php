<?php

namespace App\Policies;

use App\Models\TrainingAgreement;
use App\Models\User;

class TrainingAgreementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_training_agreements');
    }

    public function view(User $user, TrainingAgreement $trainingAgreement): bool
    {
        return $user->can('view_training_agreements');
    }

    public function create(User $user): bool
    {
        return $user->can('create_training_agreements');
    }

    public function update(User $user, TrainingAgreement $trainingAgreement): bool
    {
        return $user->can('edit_training_agreements');
    }

    public function delete(User $user, TrainingAgreement $trainingAgreement): bool
    {
        return $user->can('delete_training_agreements');
    }
}
