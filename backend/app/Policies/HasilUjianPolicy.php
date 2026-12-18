<?php

namespace App\Policies;

use App\Models\HasilUjian;
use App\Models\User;

class HasilUjianPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('view_hasil_ujians');
    }

    public function view(User $user, HasilUjian $hasilUjian): bool
    {
        return $user->can('view_hasil_ujians');
    }

    public function create(User $user): bool
    {
        return false; // Hasil ujian hanya dibuat otomatis saat karyawan menyelesaikan ujian
    }

    public function update(User $user, HasilUjian $hasilUjian): bool
    {
        return $user->can('edit_hasil_ujians');
    }

    public function delete(User $user, HasilUjian $hasilUjian): bool
    {
        return $user->can('delete_hasil_ujians');
    }
}
