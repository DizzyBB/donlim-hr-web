<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\AuditsChanges;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use AuditsChanges, HasApiTokens, HasFactory, HasRoles, Notifiable;

    public function isKaryawan(): bool
    {
        // Super Admin tidak pernah dianggap sebagai karyawan murni
        if ($this->hasRole(['Super Admin', 'super_admin'])) {
            return false;
        }

        // Jika memiliki role Spatie 'Karyawan' atau 'karyawan'
        if ($this->hasRole('Karyawan') || $this->hasRole('karyawan')) {
            return true;
        }

        // Jika terhubung ke profil karyawan dan tidak memiliki peran administrator apa pun
        if ($this->karyawan && strtolower((string) $this->karyawan->role) === 'karyawan' && $this->roles()->count() === 0) {
            return true;
        }

        return false;
    }

    public function isKandidat(): bool
    {
        if ($this->hasRole(['Super Admin', 'super_admin'])) {
            return false;
        }

        return $this->hasRole('Kandidat') || $this->hasRole('kandidat');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->isKaryawan() || $this->isKandidat()) {
            return false;
        }

        return true;
    }

    public function karyawan(): HasOne
    {
        return $this->hasOne(Karyawan::class);
    }

    public function kandidat(): HasOne
    {
        return $this->hasOne(Kandidat::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
