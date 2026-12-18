<?php

namespace App\Policies;

use App\Models\HasilPsikotes;
use App\Models\User;

class HasilPsikotesPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_hasil_psikotes');
    }

    public function view(User $user, HasilPsikotes $hasilPsikotes): bool
    {
        return $user->can('view_hasil_psikotes');
    }

    public function create(User $user): bool
    {
        return $user->can('create_hasil_psikotes');
    }

    public function update(User $user, HasilPsikotes $hasilPsikotes): bool
    {
        return $user->can('edit_hasil_psikotes');
    }

    public function delete(User $user, HasilPsikotes $hasilPsikotes): bool
    {
        return $user->can('delete_hasil_psikotes');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('delete_hasil_psikotes');
    }
}
