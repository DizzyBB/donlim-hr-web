<?php

namespace App\Policies;

use App\Models\ProposalKemitraan;
use App\Models\User;

class ProposalKemitraanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_proposal_kemitraans');
    }

    public function view(User $user, ProposalKemitraan $proposalKemitraan): bool
    {
        return $user->can('view_proposal_kemitraans');
    }

    public function create(User $user): bool
    {
        return $user->can('create_proposal_kemitraans');
    }

    public function update(User $user, ProposalKemitraan $proposalKemitraan): bool
    {
        return $user->can('edit_proposal_kemitraans');
    }

    public function delete(User $user, ProposalKemitraan $proposalKemitraan): bool
    {
        return $user->can('delete_proposal_kemitraans');
    }
}
