<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use App\Support\AdminNotificationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemberkasanMcu extends Model
{
    use AuditsChanges, HasFactory;

    protected $table = 'pemberkasan_mcus';

    protected $fillable = [
        'lamaran_id',
        'nik',
        'nama_lengkap',
        'no_hp',
        'cv_path',
        'surat_lamaran_path',
        'ktp_path',
        'kk_path',
        'ijazah_path',
        'pas_foto_path',
        'skck_path',
        'npwp_bpjs_path',
        'mcu_file_path',
        'jenis_kegiatan',
        'keterangan_pemberkasan',
        'status_verifikasi_hr',
        'catatan_hr',
        'submitted_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (PemberkasanMcu $record): void {
            if (empty($record->lamaran_id) && ! empty($record->nik)) {
                $record->lamaran_id = Lamaran::query()
                    ->where('nik', $record->nik)
                    ->latest('created_at')
                    ->value('id');
            }

            if (empty($record->submitted_at)) {
                $record->submitted_at = now();
            }

            if (empty($record->status_verifikasi_hr)) {
                $record->status_verifikasi_hr = 'pending';
            }
        });

        static::created(function (PemberkasanMcu $record): void {
            AdminNotificationService::notifyNewPemberkasanMcu($record);
        });
    }

    public function lamaran(): BelongsTo
    {
        return $this->belongsTo(Lamaran::class);
    }
}
