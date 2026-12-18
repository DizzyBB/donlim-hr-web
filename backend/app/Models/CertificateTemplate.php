<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class CertificateTemplate extends Model
{
    use AuditsChanges, HasFactory;

    protected $fillable = [
        'name',
        'description',
        'background_path',
        'orientation',
        'layout_config',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'layout_config' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public static function defaultLayout(): array
    {
        return [
            [
                'key' => 'nama',
                'label' => 'Nama Karyawan',
                'sample' => 'BUDI SANTOSO',
                'enabled' => true,
                'x' => 50,
                'y' => 45,
                'fontSize' => 30,
                'fontWeight' => 'bold',
                'color' => '#0F172A',
                'align' => 'center',
            ],
            [
                'key' => 'nik',
                'label' => 'NIK Karyawan',
                'sample' => 'NIK: KRY001',
                'enabled' => true,
                'x' => 50,
                'y' => 53,
                'fontSize' => 14,
                'fontWeight' => 'normal',
                'color' => '#475569',
                'align' => 'center',
            ],
            [
                'key' => 'jenis_sertifikasi',
                'label' => 'Jenis Sertifikasi',
                'sample' => 'Ahli K3 Umum',
                'enabled' => true,
                'x' => 50,
                'y' => 62,
                'fontSize' => 20,
                'fontWeight' => 'bold',
                'color' => '#0547D4',
                'align' => 'center',
            ],
            [
                'key' => 'nomor_sertifikat',
                'label' => 'Nomor Sertifikat',
                'sample' => 'No. CERT-2026-001',
                'enabled' => true,
                'x' => 50,
                'y' => 24,
                'fontSize' => 13,
                'fontWeight' => 'semibold',
                'color' => '#334155',
                'align' => 'center',
            ],
            [
                'key' => 'penerbit',
                'label' => 'Penerbit / Lembaga',
                'sample' => 'PT Donlim Technology Indonesia',
                'enabled' => true,
                'x' => 50,
                'y' => 70,
                'fontSize' => 13,
                'fontWeight' => 'normal',
                'color' => '#475569',
                'align' => 'center',
            ],
            [
                'key' => 'tanggal_terbit',
                'label' => 'Tanggal Terbit',
                'sample' => '07 Desember 2026',
                'enabled' => true,
                'x' => 28,
                'y' => 83,
                'fontSize' => 13,
                'fontWeight' => 'semibold',
                'color' => '#1E293B',
                'align' => 'center',
            ],
            [
                'key' => 'tanggal_kedaluwarsa',
                'label' => 'Tanggal Kedaluwarsa',
                'sample' => 'Berlaku s/d 07 Des 2029',
                'enabled' => false,
                'x' => 72,
                'y' => 83,
                'fontSize' => 12,
                'fontWeight' => 'normal',
                'color' => '#475569',
                'align' => 'center',
            ],
        ];
    }

    public function getBackgroundUrlAttribute(): ?string
    {
        return $this->background_path ? Storage::disk('public')->url($this->background_path) : null;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class, 'certificate_template_id');
    }
}
