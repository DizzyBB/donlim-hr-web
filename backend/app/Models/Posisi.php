<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Posisi extends Model
{
    use AuditsChanges, HasFactory;

    protected $table = 'posisis';

    protected $fillable = [
        'nama',
    ];

    public function karyawans(): HasMany
    {
        return $this->hasMany(Karyawan::class, 'posisi', 'nama');
    }
}
