<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Onboarding extends Model
{
    use AuditsChanges, SoftDeletes;

    protected $fillable = [
        'karyawan_id',
        'lamaran_id',
        'offering_id',
        'nama_karyawan',
        'posisi',
        'tanggal_mulai',
        'pic_user_id',
        'status',
        'checklist',
        'progress_percent',
        'catatan',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'checklist' => 'array',
        'progress_percent' => 'integer',
    ];

    /**
     * @return list<array{item: string, done: bool, note: string}>
     */
    public static function defaultChecklist(): array
    {
        return [
            ['item' => 'Penandatanganan Kontrak Kerja (PKWT / PKWTT)', 'done' => false, 'note' => ''],
            ['item' => 'Verifikasi Berkas Asli & Rekening Gaji', 'done' => false, 'note' => ''],
            ['item' => 'Pendaftaran BPJS Kesehatan & Ketenagakerjaan', 'done' => false, 'note' => ''],
            ['item' => 'Pembuatan ID Card, Seragam & APD Kerja', 'done' => false, 'note' => ''],
            ['item' => 'Induksi Perusahaan, Peraturan Kerja & K3', 'done' => false, 'note' => ''],
            ['item' => 'Pengenalan Tim & Serah Terima ke Departemen', 'done' => false, 'note' => ''],
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Onboarding $onboarding): void {
            if (! is_array($onboarding->checklist) || $onboarding->checklist === []) {
                $onboarding->checklist = self::defaultChecklist();
            }
        });

        static::saving(function (Onboarding $onboarding): void {
            $items = is_array($onboarding->checklist) ? array_values($onboarding->checklist) : [];
            $total = count($items);
            if ($total > 0) {
                $done = count(array_filter($items, fn ($row) => is_array($row) && ! empty($row['done'])));
                $progress = (int) round(($done / $total) * 100);
                $onboarding->progress_percent = $progress;
                $onboarding->status = match (true) {
                    $progress >= 100 => 'selesai',
                    $progress > 0 => 'berjalan',
                    default => 'belum_mulai',
                };
            }
        });
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function lamaran(): BelongsTo
    {
        return $this->belongsTo(Lamaran::class);
    }

    public function offering(): BelongsTo
    {
        return $this->belongsTo(Offering::class);
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }
}
