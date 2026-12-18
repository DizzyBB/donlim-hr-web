<?php

namespace App\Models;

use App\Support\AdminNotificationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ProposalKemitraan extends Model
{
    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DIREVIEW = 'direview';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    protected $fillable = [
        'kode_proposal',
        'nama_kampus',
        'nama_pic',
        'posisi_pic',
        'email',
        'no_hp',
        'jenis_program',
        'deskripsi_program',
        'proposal_path',
        'status',
        'catatan_hr',
    ];

    protected static function booted(): void
    {
        static::creating(function (ProposalKemitraan $proposal): void {
            if (empty($proposal->kode_proposal)) {
                $proposal->kode_proposal = 'KMP-'.now('Asia/Jakarta')->format('Ymd').'-'.strtoupper(Str::random(5));
            }
            if (empty($proposal->status)) {
                $proposal->status = self::STATUS_MENUNGGU;
            }
        });

        static::created(function (ProposalKemitraan $proposal): void {
            AdminNotificationService::notifyNewProposalKemitraan($proposal);
        });
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_MENUNGGU => 'Menunggu Review',
            self::STATUS_DIREVIEW => 'Sedang Direview',
            self::STATUS_DISETUJUI => 'Disetujui',
            self::STATUS_DITOLAK => 'Ditolak',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function jenisProgramOptions(): array
    {
        return [
            'magang_pkl' => 'Program Magang / PKL',
            'campus_hiring' => 'Campus Hiring / Rekrutmen',
            'pelatihan_seminar' => 'Pelatihan / Kuliah Tamu / Seminar',
            'riset_kolaborasi' => 'Riset & Kolaborasi Industri',
            'mandarin_talent' => 'Kolaborasi Talenta Bahasa Mandarin',
            'lainnya' => 'Lainnya',
        ];
    }
}
