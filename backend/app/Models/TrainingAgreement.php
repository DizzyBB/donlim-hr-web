<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingAgreement extends Model
{
    use AuditsChanges, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'karyawan_id' => 'integer',
        'training_cost' => 'decimal:2',
        'bond_months' => 'integer',
        'start_date' => 'date',
        'end_date' => 'date',
        'tanggal_pelatihan' => 'date',
        'tanggal_resign' => 'date',
        'persen_kompensasi' => 'decimal:2',
        'jumlah_kompensasi' => 'decimal:2',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function compensationRules(): HasMany
    {
        return $this->hasMany(CompensationRule::class, 'training_agreement_id');
    }

    public function latestCompensation(): HasOne
    {
        return $this->hasOne(CompensationRule::class, 'training_agreement_id')->latestOfMany('id');
    }

    /**
     * Hitung durasi manusiawi (contoh: "12 Bulan", "1 Tahun 2 Bulan", "15 Hari") di antara dua tanggal.
     */
    public static function formatDurationBetween(mixed $start, mixed $end): ?string
    {
        if (blank($start) || blank($end)) {
            return null;
        }

        try {
            $startDate = $start instanceof Carbon ? $start->copy()->startOfDay() : Carbon::parse($start)->startOfDay();
            $endDate = $end instanceof Carbon ? $end->copy()->startOfDay() : Carbon::parse($end)->startOfDay();
        } catch (\Throwable) {
            return null;
        }

        if ($endDate->lt($startDate)) {
            return null;
        }

        $diff = $startDate->diff($endDate);
        $totalMonths = ($diff->y * 12) + $diff->m;

        if ($totalMonths === 0) {
            return $diff->d === 0 ? '0 Hari' : "{$diff->d} Hari";
        }

        if ($diff->d >= 15) {
            $totalMonths++;
        }

        if ($totalMonths < 12 || $totalMonths % 12 === 0) {
            return "{$totalMonths} Bulan";
        }

        $years = intdiv($totalMonths, 12);
        $months = $totalMonths % 12;

        return "{$years} Tahun {$months} Bulan";
    }

    /**
     * Sinkronkan ringkasan kompensasi dari record CompensationRule terbaru milik perjanjian ini.
     */
    public function syncFromLatestCompensation(): void
    {
        $latest = $this->compensationRules()->latest('id')->first();

        if (! $latest) {
            $this->updateQuietly([
                'persen_kompensasi' => null,
                'jumlah_kompensasi' => null,
                'status_pembayaran_kompensasi' => null,
                'cara_pembayaran' => null,
                'alasan_resign' => null,
                'bukti_pembayaran_path' => null,
                'surat_pemberitahuan_path' => null,
            ]);

            return;
        }

        $this->updateQuietly([
            'persen_kompensasi' => $latest->persen_kompensasi,
            'jumlah_kompensasi' => $latest->jumlah_kompensasi,
            'status_pembayaran_kompensasi' => $latest->status_pembayaran_kompensasi,
            'cara_pembayaran' => $latest->cara_pembayaran,
            'alasan_resign' => $latest->alasan_resign,
            'bukti_pembayaran_path' => $latest->bukti_pembayaran_path,
            'surat_pemberitahuan_path' => $latest->surat_pemberitahuan_path,
        ]);
    }
}
