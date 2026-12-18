<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Interview extends Model
{
    use AuditsChanges, SoftDeletes;

    protected $fillable = [
        'lamaran_id',
        'tahap',
        'scheduled_at',
        'mode',
        'location_or_link',
        'interviewer_user_id',
        'interviewer_name',
        'skor_teknis',
        'skor_komunikasi',
        'skor_sikap',
        'skor_total',
        'rekomendasi',
        'status',
        'catatan',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'skor_teknis' => 'decimal:2',
        'skor_komunikasi' => 'decimal:2',
        'skor_sikap' => 'decimal:2',
        'skor_total' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (Interview $interview): void {
            $scores = array_filter(
                [$interview->skor_teknis, $interview->skor_komunikasi, $interview->skor_sikap],
                fn ($v) => $v !== null && $v !== ''
            );

            if ($scores !== []) {
                $avg = round(array_sum(array_map('floatval', $scores)) / count($scores), 2);
                $interview->skor_total = min(100, max(0, $avg));
            }
        });
    }

    public function lamaran(): BelongsTo
    {
        return $this->belongsTo(Lamaran::class);
    }

    public function interviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'interviewer_user_id');
    }

    public function displayInterviewer(): string
    {
        return $this->interviewer?->name ?: ($this->interviewer_name ?: '-');
    }
}
