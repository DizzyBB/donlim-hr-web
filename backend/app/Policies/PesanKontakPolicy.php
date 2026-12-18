<?php

namespace App\Policies;

use App\Models\PesanKontak;
use App\Models\User;

class PesanKontakPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_pesan_kontaks');
    }

    public function view(User $user, PesanKontak $pesanKontak): bool
    {
        return $user->can('view_pesan_kontaks');
    }

    public function create(User $user): bool
    {
        return $user->can('create_pesan_kontaks');
    }

    public function update(User $user, PesanKontak $pesanKontak): bool
    {
        return $user->can('edit_pesan_kontaks');
    }

    public function delete(User $user, PesanKontak $pesanKontak): bool
    {
        return $user->can('delete_pesan_kontaks');
    }
}
