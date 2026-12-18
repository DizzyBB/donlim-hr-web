<?php

namespace App\Policies;

use App\Models\PemberkasanMcu;
use App\Models\User;

class PemberkasanMcuPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_pemberkasan_mcus');
    }

    public function view(User $user, PemberkasanMcu $pemberkasanMcu): bool
    {
        return $user->can('view_pemberkasan_mcus');
    }

    public function create(User $user): bool
    {
        return $user->can('create_pemberkasan_mcus');
    }

    public function update(User $user, PemberkasanMcu $pemberkasanMcu): bool
    {
        return $user->can('edit_pemberkasan_mcus') || $user->can('verify_pemberkasan_mcus');
    }

    public function delete(User $user, PemberkasanMcu $pemberkasanMcu): bool
    {
        return $user->can('delete_pemberkasan_mcus');
    }
}
