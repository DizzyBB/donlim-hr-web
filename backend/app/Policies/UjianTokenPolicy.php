<?php

namespace App\Policies;

use App\Models\UjianToken;
use App\Models\User;

class UjianTokenPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_ujian_tokens') || $user->can('view_psikotes_tokens');
    }

    public function view(User $user, UjianToken $token): bool
    {
        return $token->isPsikotesToken()
            ? $user->can('view_psikotes_tokens')
            : $user->can('view_ujian_tokens');
    }

    public function create(User $user): bool
    {
        return $user->can('create_ujian_tokens') || $user->can('create_psikotes_tokens');
    }

    public function update(User $user, UjianToken $token): bool
    {
        return $token->isPsikotesToken()
            ? $user->can('edit_psikotes_tokens')
            : $user->can('edit_ujian_tokens');
    }

    public function delete(User $user, UjianToken $token): bool
    {
        return $token->isPsikotesToken()
            ? $user->can('delete_psikotes_tokens')
            : $user->can('delete_ujian_tokens');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_ujian_tokens') || $user->can('delete_psikotes_tokens');
    }
}
