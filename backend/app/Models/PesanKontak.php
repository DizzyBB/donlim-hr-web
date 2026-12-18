<?php

namespace App\Models;

use App\Support\AdminNotificationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PesanKontak extends Model
{
    public const STATUS_BARU = 'baru';

    public const STATUS_DIPROSES = 'diproses';

    public const STATUS_SELESAI = 'selesai';

    protected $attributes = [
        'status' => self::STATUS_BARU,
    ];

    protected $fillable = [
        'kode_inquiry',
        'nama',
        'perusahaan',
        'email',
        'telepon',
        'topik',
        'pesan',
        'status',
        'catatan_admin',
    ];

    protected static function booted(): void
    {
        static::creating(function (PesanKontak $kontak): void {
            if (empty($kontak->kode_inquiry)) {
                $kontak->kode_inquiry = 'INQ-'.now('Asia/Jakarta')->format('Ymd').'-'.strtoupper(Str::random(5));
            }
            if (empty($kontak->status)) {
                $kontak->status = self::STATUS_BARU;
            }
        });

        static::created(function (PesanKontak $kontak): void {
            AdminNotificationService::notifyNewPesanKontak($kontak);
        });
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            self::STATUS_BARU => 'Baru',
            self::STATUS_DIPROSES => 'Diproses',
            self::STATUS_SELESAI => 'Selesai',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function topikOptions(): array
    {
        return [
            'b2b-oem' => 'Kemitraan Manufaktur OEM / ODM Global',
            'factory-audit' => 'Jadwal Kunjungan & Audit Pabrik',
            'supplier' => 'Registrasi Supplier / Vendor Lokal',
            'careers' => 'Informasi Karier & Rekrutmen HR',
            'general' => 'Pertanyaan Umum Korporasi',
        ];
    }
}
