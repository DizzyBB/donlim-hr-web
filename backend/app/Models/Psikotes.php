<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Psikotes extends Model
{
    use AuditsChanges, HasFactory;

    protected $table = 'psikotes';

    protected $fillable = [
        'nama_ujian',
        'tipe_ujian',
        'durasi_menit',
        'jenis',
        'departemen_id',
        'karyawan_id',
        'kraepelin_config',
        'butir_soal',
    ];

    protected $casts = [
        'durasi_menit' => 'integer',
        'kraepelin_config' => 'array',
        'butir_soal' => 'array',
    ];

    public function departemen(): BelongsTo
    {
        return $this->belongsTo(Departemen::class);
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }
}
