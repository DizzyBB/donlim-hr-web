<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class RecruitmentNeed extends Model
{
    use AuditsChanges, SoftDeletes;

    protected $fillable = [
        'kode_kebutuhan',
        'status',
        'tanggal',
        'departemen_id',
        'departemen_nama',
        'posisi_id',
        'posisi',
        'manager_perekrutan',
        'jumlah_dibutuhkan',
        'jumlah_terpenuhi',
        'sumber_perekrutan',
        'urgensi',
        'kemampuan_bahasa_mandarin',
        'kemampuan_berbahasa',
        'pendidikan_minimal',
        'usia_maksimal',
        'keterampilan_kunci',
        'persyaratan_jurusan',
        'persyaratan_posisi',
        'perkiraan_datang',
        'tanggung_jawab',
        'kisaran_gaji',
        'pewawancara_user',
        'jumlah_sudah_selesai',
        'waktu_kedatangan',
        'waktu_datang_sebenarnya',
        'status_rekrutmen',
        'pemohon',
        'kepala_unit',
        'persetujuan_kepala_unit',
        'tipe_personil',
        'jumlah_onboarding',
        'kekurangan',
        'keterangan',
        'lokasi_kerja',
        'pic_user_id',
        'pic_hr',
        'alasan',
        'alasan_rekrutmen',
        'deskripsi_pekerjaan',
        'prioritas',
        'target_tanggal_join',
        'estimasi_gaji',
        'kualifikasi',
        'catatan',
        'requested_by',
        'approved_by',
        'approved_at',
        'lowongan_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah_dibutuhkan' => 'integer',
        'jumlah_terpenuhi' => 'integer',
        'usia_maksimal' => 'integer',
        'perkiraan_datang' => 'date',
        'jumlah_sudah_selesai' => 'integer',
        'waktu_kedatangan' => 'date',
        'waktu_datang_sebenarnya' => 'date',
        'jumlah_onboarding' => 'integer',
        'kekurangan' => 'integer',
        'target_tanggal_join' => 'date',
        'estimasi_gaji' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (RecruitmentNeed $need): void {
            if (blank($need->kode_kebutuhan)) {
                $prefix = 'MRF-'.now('Asia/Jakarta')->format('Ym').'-';
                do {
                    $code = $prefix.strtoupper(Str::random(4));
                } while (self::withTrashed()->where('kode_kebutuhan', $code)->exists());
                $need->kode_kebutuhan = $code;
            }
            if (blank($need->requested_by) && auth()->check()) {
                $need->requested_by = auth()->id();
            }
            if (blank($need->tanggal)) {
                $need->tanggal = now('Asia/Jakarta')->toDateString();
            }
        });

        static::saving(function (RecruitmentNeed $need): void {
            $dibutuhkan = max(0, (int) ($need->jumlah_dibutuhkan ?? 0));
            $onboarding = max(0, (int) ($need->jumlah_onboarding ?? 0));
            $need->kekurangan = max(0, $dibutuhkan - $onboarding);
            $need->jumlah_terpenuhi = $onboarding;

            if (filled($need->departemen_id) && blank($need->departemen_nama)) {
                $need->departemen_nama = Departemen::whereKey($need->departemen_id)->value('nama');
            }
            if (filled($need->pic_user_id) && blank($need->pic_hr)) {
                $need->pic_hr = User::whereKey($need->pic_user_id)->value('name');
            }
        });
    }

    public function departemen(): BelongsTo
    {
        return $this->belongsTo(Departemen::class);
    }

    public function posisiMaster(): BelongsTo
    {
        return $this->belongsTo(Posisi::class, 'posisi_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(Lowongan::class);
    }
}
