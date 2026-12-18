<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ujian extends Model
{
    use AuditsChanges, HasFactory;

    public const TIPE_STANDAR = 'standar';

    public const TIPE_KRAEPELIN = 'kraepelin';

    protected $fillable = [
        'jenis',            // perorangan | karyawan_baru | departemen
        'nama_ujian',
        'tipe_ujian',       // standar | kraepelin
        'karyawan_id',      // hanya diisi untuk jenis "perorangan"
        'departemen_id',    // hanya diisi untuk jenis "departemen"
        'durasi_menit',
        'kraepelin_config', // JSON konfigurasi Kraepelin
    ];

    protected $attributes = [
        'durasi_menit' => 60,
        'tipe_ujian' => self::TIPE_STANDAR,
    ];

    protected $casts = [
        'durasi_menit' => 'integer',
        'kraepelin_config' => 'array',
    ];

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function departemen(): BelongsTo
    {
        return $this->belongsTo(Departemen::class);
    }

    public function soal()
    {
        return $this->belongsToMany(Soal::class, 'soal_ujian')->withPivot('bobot')->withTimestamps();
    }

    public function soalUjian()
    {
        return $this->hasMany(SoalUjian::class);
    }

    public function soals()
    {
        return $this->soal();
    }

    public function getPassingGradeAttribute(): int
    {
        return $this->attributes['passing_grade'] ?? 70;
    }

    public function hasilUjian()
    {
        return $this->hasMany(HasilUjian::class);
    }

    public function tokens()
    {
        return $this->hasMany(UjianToken::class, 'ujian_id');
    }

    public function latestToken()
    {
        return $this->hasOne(UjianToken::class, 'ujian_id')->latestOfMany();
    }

    public function activeTokens()
    {
        return $this->hasMany(UjianToken::class, 'ujian_id')->where('is_active', true);
    }

    public function scopeJenis($query, ?string $jenis)
    {
        return $jenis ? $query->where('jenis', $jenis) : $query;
    }

    public function scopeForKaryawan(Builder $query, Karyawan $karyawan): Builder
    {
        return $query->where(function (Builder $q) use ($karyawan) {
            $q->where(function (Builder $qq) use ($karyawan) {
                $qq->where('jenis', 'perorangan')->where('karyawan_id', $karyawan->id);
            });

            if ($karyawan->departemen_id) {
                $q->orWhere(function (Builder $qd) use ($karyawan) {
                    $qd->where('jenis', 'departemen')->where('departemen_id', $karyawan->departemen_id);
                });
            }

            if ($karyawan->isKaryawanBaru()) {
                $q->orWhere('jenis', 'karyawan_baru');
            }
        });
    }

    public function isAccessibleBy(Karyawan $karyawan): bool
    {
        if ($this->jenis === 'karyawan_baru') {
            return true;
        }

        if ($this->jenis === 'departemen') {
            return $this->departemen_id !== null && (int) $this->departemen_id === (int) $karyawan->departemen_id;
        }

        return $this->jenis === 'perorangan' && (int) $this->karyawan_id === (int) $karyawan->id;
    }

    public function getDurasiLabelAttribute(): string
    {
        return "{$this->durasi_menit} menit";
    }
}
