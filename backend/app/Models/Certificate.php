<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Certificate extends Model
{
    use AuditsChanges, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'karyawan_id' => 'integer',
        'issued_at' => 'date',
        'expires_at' => 'date',
        'license_issued_at' => 'date',
        'license_expires_at' => 'date',
        'renewed_from_at' => 'date',
        'renewed_until_at' => 'date',
        'is_renewed' => 'boolean',
    ];

    public static function effectiveExpirySql(): string
    {
        return 'COALESCE(renewed_until_at, expires_at, license_expires_at)';
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(CertificateTemplate::class, 'certificate_template_id');
    }

    public function previousCertificate(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_id');
    }

    public function renewedCertificate(): HasOne
    {
        return $this->hasOne(self::class, 'previous_id');
    }

    public function displayEmployeeName(): string
    {
        return $this->employee_name ?: ($this->karyawan?->user?->name ?? '-');
    }

    public function displayEmployeeNik(): string
    {
        return $this->employee_nik ?: ($this->karyawan?->nik ?? '-');
    }

    public function displayEmployeeDepartemen(): string
    {
        return $this->employee_departemen ?: ($this->karyawan?->departemen?->nama ?? '-');
    }

    public function displayEmployeePosisi(): string
    {
        return $this->employee_posisi ?: ($this->karyawan?->posisi ?? '-');
    }

    /**
     * Dukung single-path lama maupun multi-file JSON array secara transparan.
     */
    protected function filePath(): Attribute
    {
        return Attribute::make(
            get: function ($value): array {
                if (blank($value)) {
                    return [];
                }

                if (is_array($value)) {
                    return array_values(array_filter($value, fn ($v) => is_string($v) && trim($v) !== ''));
                }

                $raw = trim((string) $value);
                if (str_starts_with($raw, '[')) {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        return array_values(array_filter($decoded, fn ($v) => is_string($v) && trim($v) !== ''));
                    }
                }

                return [$raw];
            },
            set: function ($value): ?string {
                if (blank($value)) {
                    return null;
                }

                if (is_string($value)) {
                    $trimmed = trim($value);
                    if ($trimmed === '') {
                        return null;
                    }
                    if (str_starts_with($trimmed, '[')) {
                        return $trimmed;
                    }

                    return json_encode([$trimmed], JSON_UNESCAPED_SLASHES);
                }

                if (is_array($value)) {
                    $clean = array_values(array_filter($value, fn ($v) => is_string($v) && trim($v) !== ''));

                    return $clean !== [] ? json_encode($clean, JSON_UNESCAPED_SLASHES) : null;
                }

                return null;
            },
        );
    }

    /**
     * @return list<string>
     */
    public function attachmentPaths(): array
    {
        return is_array($this->file_path) ? $this->file_path : [];
    }

    /**
     * Tanggal berakhir efektif: prioritas Masa Berlaku Setelah -> Sertifikat -> Lisensi.
     */
    public function effectiveExpiresAt(): ?Carbon
    {
        return $this->renewed_until_at ?? $this->expires_at ?? $this->license_expires_at;
    }

    public function daysLeft(): ?int
    {
        $expiryDate = $this->effectiveExpiresAt();
        if (! $expiryDate) {
            return null;
        }

        $today = now('Asia/Jakarta')->startOfDay();
        $expiry = $expiryDate->copy()->timezone('Asia/Jakarta')->startOfDay();

        return (int) $today->diffInDays($expiry, false);
    }

    public function reminderCategory(): string
    {
        $days = $this->daysLeft();

        if ($days === null) {
            return __('Tanpa Kedaluwarsa');
        }

        return match (true) {
            $days < 0 => 'Expired',
            $days <= 30 => 'H-30',
            $days <= 60 => 'H-60',
            $days <= 90 => 'H-90',
            default => __('Aktif'),
        };
    }
}
