<?php

namespace App\Services;

use App\Models\CompensationRule;
use App\Models\TrainingAgreement;
use Carbon\Carbon;

class CompensationCalculator
{
    /**
     * Hitung sisa masa ikatan dinas (dalam bulan) per hari ini.
     */
    public static function remainingMonths(TrainingAgreement $agreement, ?Carbon $asOf = null): int
    {
        if ($agreement->status === 'completed' || ! $agreement->end_date) {
            return 0;
        }

        $today = ($asOf ?? now('Asia/Jakarta'))->copy()->startOfDay();
        $end = $agreement->end_date->copy()->startOfDay();

        if ($end->lte($today)) {
            return 0;
        }

        $months = (int) ceil($today->floatDiffInMonths($end, false));

        if ($agreement->bond_months > 0) {
            return min($agreement->bond_months, max(0, $months));
        }

        return max(0, $months);
    }

    /**
     * Hitung estimasi ganti rugi berdasarkan CompensationRule yang aktif.
     *
     * @return array{amount: float, remaining_months: int, elapsed_months: int, rule: ?CompensationRule}
     */
    public static function estimate(TrainingAgreement $agreement, ?string $basisOverride = null, ?Carbon $asOf = null): array
    {
        $remaining = self::remainingMonths($agreement, $asOf);
        $bondMonths = max(0, (int) $agreement->bond_months);
        $elapsed = max(0, $bondMonths - $remaining);
        $cost = (float) $agreement->training_cost;

        if ($agreement->status === 'completed' || $cost <= 0 || $remaining <= 0) {
            return [
                'amount' => 0.0,
                'remaining_months' => $remaining,
                'elapsed_months' => $elapsed,
                'rule' => null,
            ];
        }

        $basis = strtoupper(trim((string) ($basisOverride ?: $agreement->termination_basis ?: 'RESIGN')));

        $rule = CompensationRule::query()
            ->where('is_active', true)
            ->whereRaw('UPPER(termination_basis) = ?', [$basis])
            ->where('min_months', '<=', $elapsed)
            ->where(function ($q) use ($elapsed): void {
                $q->whereNull('max_months')->orWhere('max_months', '>=', $elapsed);
            })
            ->orderByDesc('min_months')
            ->first();

        if (! $rule) {
            $proRata = $bondMonths > 0 ? ($remaining / $bondMonths) : 1.0;

            return [
                'amount' => round($cost * $proRata, 2),
                'remaining_months' => $remaining,
                'elapsed_months' => $elapsed,
                'rule' => null,
            ];
        }

        $rate = ((float) $rule->rate_percent) / 100;
        if ($rule->calc_mode === 'FLAT') {
            $amount = $cost * $rate;
        } else {
            $proRata = $bondMonths > 0 ? ($remaining / $bondMonths) : 1.0;
            $amount = $cost * $proRata * $rate;
        }

        return [
            'amount' => round(max(0.0, $amount), 2),
            'remaining_months' => $remaining,
            'elapsed_months' => $elapsed,
            'rule' => $rule,
        ];
    }

    /**
     * Daftar opsi dasar pengakhiran standar dari aturan kompensasi + default.
     *
     * @return array<string, string>
     */
    public static function basisOptions(): array
    {
        $defaults = [
            'RESIGN' => 'RESIGN',
            'PHK' => 'PHK',
            'KONTRAK_BERAKHIR' => 'KONTRAK_BERAKHIR',
            'PASAL_5_5' => 'PASAL_5_5',
        ];

        $fromDb = CompensationRule::query()
            ->whereNotNull('termination_basis')
            ->pluck('termination_basis')
            ->mapWithKeys(fn (string $b) => [strtoupper(trim($b)) => strtoupper(trim($b))])
            ->all();

        return array_merge($defaults, $fromDb);
    }
}
