<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;

class TnaPlan extends Model
{
    use AuditsChanges;
    protected $guarded = [];

    protected $casts = [
        'estimated_cost' => 'decimal:2',
        'actual_cost' => 'decimal:2',
        'participants_count' => 'integer',
        'plan_year' => 'integer',
        'current_competency' => 'decimal:2',
        'required_competency' => 'decimal:2',
        'jumlah_peserta' => 'integer',
        'jumlah_realisasi_peserta' => 'integer',
        'anggaran_biaya_juta' => 'decimal:2',
        'jumlah_peserta_ujian' => 'integer',
        'jumlah_lulus_ujian' => 'integer',
    ];
}
