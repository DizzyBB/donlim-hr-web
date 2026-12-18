<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Lowongan extends Model
{
    use AuditsChanges, HasFactory, SoftDeletes;

    protected $table = 'lowongans';

    protected $fillable = [
        'judul',
        'slug',
        'departemen_id',
        'posisi_id',
        'pic_user_id',
        'recruitment_need_id',
        'tipe',
        'lokasi',
        'kuota',
        'deskripsi',
        'kualifikasi',
        'status',
        'tanggal_buka',
        'tanggal_tutup',
    ];

    protected $casts = [
        'kuota' => 'integer',
        'tanggal_buka' => 'date',
        'tanggal_tutup' => 'date',
    ];

    protected static function booted(): void
    {
        static::creating(function (Lowongan $lowongan): void {
            if (blank($lowongan->slug) && filled($lowongan->judul)) {
                $base = Str::slug($lowongan->judul);
                $slug = $base;
                $counter = 2;

                while (self::where('slug', $slug)->exists()) {
                    $slug = "{$base}-{$counter}";
                    $counter++;
                }

                $lowongan->slug = $slug;
            }
        });
    }

    public function departemen(): BelongsTo
    {
        return $this->belongsTo(Departemen::class);
    }

    public function posisi(): BelongsTo
    {
        return $this->belongsTo(Posisi::class);
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function recruitmentNeed(): BelongsTo
    {
        return $this->belongsTo(RecruitmentNeed::class, 'recruitment_need_id');
    }
}
