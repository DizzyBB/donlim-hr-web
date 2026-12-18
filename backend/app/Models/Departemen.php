<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Departemen extends Model
{
    use AuditsChanges, HasFactory;

    protected $table = 'departemens';

    protected $fillable = [
        'nama',
    ];

    /**
     * Relasi ke data Karyawan berdasarkan foreign key departemen_id.
     */
    public function karyawans(): HasMany
    {
        return $this->hasMany(Karyawan::class, 'departemen_id');
    }

    public function __toString(): string
    {
        return $this->nama ?? '';
    }
}
