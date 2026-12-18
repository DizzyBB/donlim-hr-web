<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompensationRule extends Model
{
    use AuditsChanges;

    protected $guarded = [];

    protected $casts = [
        'training_agreement_id' => 'integer',
        'min_months' => 'integer',
        'max_months' => 'integer',
        'rate_percent' => 'decimal:2',
        'is_active' => 'boolean',
        'jumlah_peserta' => 'integer',
        'jumlah_realisasi_peserta' => 'integer',
        'anggaran_biaya_juta' => 'decimal:2',
        'jumlah_peserta_ujian' => 'integer',
        'jumlah_lulus_ujian' => 'integer',
        'persen_kompensasi' => 'decimal:2',
        'jumlah_kompensasi' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function (CompensationRule $rule): void {
            if ($rule->jumlah_kompensasi === null && $rule->persen_kompensasi !== null && $rule->training_agreement_id) {
                $cost = (float) TrainingAgreement::whereKey($rule->training_agreement_id)->value('training_cost');
                if ($cost > 0) {
                    $rule->jumlah_kompensasi = round($cost * ((float) $rule->persen_kompensasi / 100), 2);
                }
            }
        });

        static::saved(function (CompensationRule $rule): void {
            $originalAgreementId = $rule->wasChanged('training_agreement_id')
                ? $rule->getOriginal('training_agreement_id')
                : null;

            if ($originalAgreementId && $originalAgreementId !== $rule->training_agreement_id) {
                TrainingAgreement::find($originalAgreementId)?->syncFromLatestCompensation();
            }

            if ($rule->training_agreement_id) {
                $rule->trainingAgreement()->first()?->syncFromLatestCompensation();
            }
        });

        static::deleted(function (CompensationRule $rule): void {
            if ($rule->training_agreement_id) {
                TrainingAgreement::find($rule->training_agreement_id)?->syncFromLatestCompensation();
            }
        });
    }

    public function trainingAgreement(): BelongsTo
    {
        return $this->belongsTo(TrainingAgreement::class, 'training_agreement_id');
    }

    /**
     * Hitung nominal kompensasi berdasarkan biaya pelatihan & persentase kompensasi.
     */
    public static function calculateAmount(float $trainingCost, float $percent): float
    {
        return round(max(0.0, $trainingCost) * (max(0.0, min(100.0, $percent)) / 100), 2);
    }
}
