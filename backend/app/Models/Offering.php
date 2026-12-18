<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Offering extends Model
{
    use AuditsChanges, SoftDeletes;

    protected $fillable = [
        'kode_offering',
        'lamaran_id',
        'tanggal_offering',
        'posisi',
        'departemen_id',
        'jenis_kontrak',
        'lama_kontrak_bulan',
        'gaji_pokok',
        'tunjangan',
        'tunjangan_kinerja',
        'komponen_lain',
        'total_kompensasi',
        'tanggal_mulai_kerja',
        'berlaku_sampai',
        'lokasi_kerja',
        'tanggapan_kandidat',
        'catatan',
        'status',
        'responded_at',
        'created_by',
    ];

    protected $casts = [
        'tanggal_offering' => 'date',
        'lama_kontrak_bulan' => 'integer',
        'gaji_pokok' => 'decimal:2',
        'tunjangan' => 'decimal:2',
        'tunjangan_kinerja' => 'decimal:2',
        'total_kompensasi' => 'decimal:2',
        'tanggal_mulai_kerja' => 'date',
        'berlaku_sampai' => 'date',
        'responded_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Offering $offering): void {
            if (blank($offering->kode_offering)) {
                $prefix = 'OFR-'.now('Asia/Jakarta')->format('Ym').'-';
                do {
                    $code = $prefix.strtoupper(Str::random(4));
                } while (self::withTrashed()->where('kode_offering', $code)->exists());
                $offering->kode_offering = $code;
            }
            if (blank($offering->created_by) && auth()->check()) {
                $offering->created_by = auth()->id();
            }
        });

        static::saving(function (Offering $offering): void {
            $offering->total_kompensasi = round(
                (float) ($offering->gaji_pokok ?? 0)
                + (float) ($offering->tunjangan ?? 0)
                + (float) ($offering->tunjangan_kinerja ?? 0),
                2
            );
        });
    }

    public function lamaran(): BelongsTo
    {
        return $this->belongsTo(Lamaran::class);
    }

    public function departemen(): BelongsTo
    {
        return $this->belongsTo(Departemen::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function onboarding(): HasOne
    {
        return $this->hasOne(Onboarding::class, 'offering_id');
    }
}
