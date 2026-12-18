<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class UjianToken extends Model
{
    use AuditsChanges, HasFactory;

    protected $table = 'ujian_tokens';

    protected $fillable = [
        'ujian_id',
        'psikotes_id',
        'token',
        'keterangan',
        'is_active',
        'masa_berlaku_mulai',
        'masa_berlaku_selesai',
        'kuota_penggunaan',
        'jumlah_digunakan',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'masa_berlaku_mulai' => 'datetime',
        'masa_berlaku_selesai' => 'datetime',
        'kuota_penggunaan' => 'integer',
        'jumlah_digunakan' => 'integer',
    ];

    /**
     * Relasi ke Ujian (Daftar Ujian).
     */
    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class, 'ujian_id');
    }

    public function psikotes(): BelongsTo
    {
        return $this->belongsTo(Psikotes::class, 'psikotes_id');
    }

    public function isPsikotesToken(): bool
    {
        return $this->psikotes_id !== null;
    }

    public function isUjianToken(): bool
    {
        return $this->psikotes_id === null;
    }

    public function scopeOnlyUjian(Builder $query): Builder
    {
        return $query->whereNull('psikotes_id');
    }

    public function scopeOnlyPsikotes(Builder $query): Builder
    {
        return $query->whereNotNull('psikotes_id');
    }

    public static function generateCode(string $targetType = 'ujian'): string
    {
        $prefix = $targetType === 'psikotes' ? 'PSI' : 'UJN';

        return $prefix.'-'.strtoupper(Str::random(6));
    }

    /**
     * Mutator agar token selalu huruf kapital tanpa spasi.
     */
    public function setTokenAttribute($value): void
    {
        $this->attributes['token'] = strtoupper(trim($value));
    }

    /**
     * Cek apakah token saat ini valid dan dapat digunakan peserta.
     */
    public function isValidNow(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();

        if ($this->masa_berlaku_mulai && $now->lt($this->masa_berlaku_mulai)) {
            return false;
        }

        if ($this->masa_berlaku_selesai && $now->gt($this->masa_berlaku_selesai)) {
            return false;
        }

        if ($this->kuota_penggunaan !== null && $this->jumlah_digunakan >= $this->kuota_penggunaan) {
            return false;
        }

        return true;
    }

    /**
     * Label status token untuk badge dan tabel.
     */
    public function getStatusLabelAttribute(): string
    {
        if (! $this->is_active) {
            return 'Nonaktif';
        }

        $now = now();

        if ($this->kuota_penggunaan !== null && $this->jumlah_digunakan >= $this->kuota_penggunaan) {
            return 'Kuota Habis';
        }

        if ($this->masa_berlaku_selesai && $now->gt($this->masa_berlaku_selesai)) {
            return 'Kedaluwarsa';
        }

        if ($this->masa_berlaku_mulai && $now->lt($this->masa_berlaku_mulai)) {
            return 'Belum Mulai';
        }

        return 'Aktif';
    }

    /**
     * Warna status badge.
     */
    public function getStatusColorAttribute(): string
    {
        return match ($this->status_label) {
            'Aktif' => 'success',
            'Belum Mulai' => 'info',
            'Kedaluwarsa' => 'warning',
            'Kuota Habis', 'Nonaktif' => 'danger',
            default => 'gray',
        };
    }
}
