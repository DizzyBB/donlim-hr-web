<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Karyawan extends Authenticatable
{
    use AuditsChanges, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'user_id',
        'nik',
        'posisi',
        'departemen_id',
        'role',
    ];

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getNamaAttribute(): ?string
    {
        return $this->user?->name;
    }

    public function getEmailAttribute(): ?string
    {
        return $this->user?->email;
    }

    public function getAuthPassword(): string
    {
        return $this->user?->password ?? '';
    }

    public function ujian()
    {
        return $this->hasMany(Ujian::class);
    }

    public function trainingRequests()
    {
        return $this->hasMany(TrainingRequest::class);
    }

    public function departemen(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Departemen::class, 'departemen_id');
    }

    public function syncUserRole(): void
    {
        if (! $this->user || empty($this->role)) {
            return;
        }

        $matchedRole = Role::where('name', $this->role)->where('guard_name', 'web')->first();
        if ($matchedRole) {
            $this->user->syncRoles([$matchedRole]);
        }
    }

    public function isKaryawanBaru(): bool
    {
        $posisi = strtolower(trim($this->posisi ?? ''));
        if (empty($posisi)) {
            return false;
        }

        return str_contains($posisi, 'karyawan baru')
            || str_contains($posisi, 'baru')
            || str_contains($posisi, 'orientasi')
            || str_contains($posisi, 'trainee')
            || str_contains($posisi, 'magang')
            || str_contains($posisi, 'probation');
    }
}
