<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Blacklist extends Model
{
    use AuditsChanges, HasFactory;

    public const SUMBER_KANDIDAT = 'kandidat';

    public const SUMBER_KARYAWAN = 'karyawan';

    public const SUMBER_MANUAL = 'manual';

    public const TIPE_PERMANEN = 'permanen';

    public const TIPE_SEMENTARA = 'sementara';

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_DICABUT = 'dicabut';

    protected $fillable = [
        'nik',
        'nama',
        'email',
        'no_hp',
        'sumber',
        'kandidat_id',
        'karyawan_id',
        'posisi_terakhir',
        'departemen_terakhir',
        'kategori',
        'tipe',
        'berlaku_sampai',
        'alasan',
        'bukti_path',
        'status',
        'dibuat_oleh',
        'dicabut_oleh',
        'dicabut_pada',
        'alasan_pencabutan',
    ];

    protected $attributes = [
        'sumber' => self::SUMBER_MANUAL,
        'tipe' => self::TIPE_PERMANEN,
        'status' => self::STATUS_AKTIF,
    ];

    protected function casts(): array
    {
        return [
            'berlaku_sampai' => 'date',
            'dicabut_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $record): void {
            if (empty($record->dibuat_oleh) && auth()->check()) {
                $record->dibuat_oleh = auth()->id();
            }
            if (filled($record->email)) {
                $record->email = strtolower(trim((string) $record->email));
            }
            if (filled($record->nik)) {
                $record->nik = trim((string) $record->nik);
            }
        });

        static::updating(function (self $record): void {
            if (filled($record->email)) {
                $record->email = strtolower(trim((string) $record->email));
            }
            if (filled($record->nik)) {
                $record->nik = trim((string) $record->nik);
            }
        });
    }

    public static function sumberOptions(): array
    {
        return [
            self::SUMBER_KANDIDAT => 'Kandidat',
            self::SUMBER_KARYAWAN => 'Karyawan',
            self::SUMBER_MANUAL => 'Input Manual',
        ];
    }

    public static function kategoriOptions(): array
    {
        return [
            'pemalsuan_dokumen' => 'Pemalsuan Dokumen / Ijazah',
            'pelanggaran_disiplin' => 'Pelanggaran Disiplin / PHK',
            'mangkir' => 'Mangkir / Tidak Hadir Jadwal',
            'resign_tidak_prosedural' => 'Resign Tidak Prosedural',
            'mcu_berat' => 'Tidak Lolos MCU Berat',
            'lainnya' => 'Lainnya',
        ];
    }

    public static function tipeOptions(): array
    {
        return [
            self::TIPE_PERMANEN => 'Permanen',
            self::TIPE_SEMENTARA => 'Sementara (Masa Tunggu)',
        ];
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_AKTIF => 'Aktif',
            self::STATUS_DICABUT => 'Dicabut',
        ];
    }

    public function kandidat(): BelongsTo
    {
        return $this->belongsTo(Kandidat::class);
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function pencabut(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicabut_oleh');
    }

    /**
     * Scope entri blacklist yang sedang aktif berlaku hari ini.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_AKTIF)
            ->where(function (Builder $q): void {
                $q->where('tipe', self::TIPE_PERMANEN)
                    ->orWhereNull('berlaku_sampai')
                    ->orWhereDate('berlaku_sampai', '>=', now()->toDateString());
            });
    }

    public function isCurrentlyActive(): bool
    {
        if ($this->status !== self::STATUS_AKTIF) {
            return false;
        }

        if ($this->tipe === self::TIPE_SEMENTARA && $this->berlaku_sampai !== null) {
            return $this->berlaku_sampai->endOfDay()->isFuture() || $this->berlaku_sampai->isToday();
        }

        return true;
    }

    /**
     * Cari entri blacklist aktif yang cocok berdasarkan NIK, Email, atau No. HP.
     */
    public static function findActiveMatch(?string $nik = null, ?string $email = null, ?string $noHp = null): ?self
    {
        $cleanNik = trim((string) $nik);
        $cleanEmail = strtolower(trim((string) $email));
        $cleanHp = preg_replace('/\D/', '', (string) $noHp) ?? '';

        if ($cleanNik === '' && $cleanEmail === '' && strlen($cleanHp) < 9) {
            return null;
        }

        return self::query()
            ->active()
            ->where(function (Builder $q) use ($cleanNik, $cleanEmail, $cleanHp): void {
                $hasCondition = false;

                if ($cleanNik !== '') {
                    $q->where('nik', $cleanNik);
                    $hasCondition = true;
                }

                if ($cleanEmail !== '') {
                    $hasCondition
                        ? $q->orWhereRaw('LOWER(email) = ?', [$cleanEmail])
                        : $q->whereRaw('LOWER(email) = ?', [$cleanEmail]);
                    $hasCondition = true;
                }

                if (strlen($cleanHp) >= 9) {
                    $hasCondition
                        ? $q->orWhereRaw("REPLACE(REPLACE(REPLACE(REPLACE(no_hp, '-', ''), ' ', ''), '+', ''), '.', '') = ?", [$cleanHp])
                        : $q->whereRaw("REPLACE(REPLACE(REPLACE(REPLACE(no_hp, '-', ''), ' ', ''), '+', ''), '.', '') = ?", [$cleanHp]);
                }
            })
            ->latest('id')
            ->first();
    }

    public static function findActiveForKandidat(Kandidat $kandidat): ?self
    {
        return self::query()
            ->active()
            ->where(function (Builder $q) use ($kandidat): void {
                $q->where('kandidat_id', $kandidat->id);

                if (filled($kandidat->nik)) {
                    $q->orWhere('nik', trim((string) $kandidat->nik));
                }

                $email = strtolower(trim((string) ($kandidat->user?->email ?? '')));
                if ($email !== '') {
                    $q->orWhereRaw('LOWER(email) = ?', [$email]);
                }
            })
            ->latest('id')
            ->first();
    }

    public static function findActiveForKaryawan(Karyawan $karyawan): ?self
    {
        return self::query()
            ->active()
            ->where(function (Builder $q) use ($karyawan): void {
                $q->where('karyawan_id', $karyawan->id);

                if (filled($karyawan->nik)) {
                    $q->orWhere('nik', trim((string) $karyawan->nik));
                }

                $email = strtolower(trim((string) ($karyawan->user?->email ?? '')));
                if ($email !== '') {
                    $q->orWhereRaw('LOWER(email) = ?', [$email]);
                }
            })
            ->latest('id')
            ->first();
    }

    public static function findActiveForLamaran(Lamaran $lamaran): ?self
    {
        return self::findActiveMatch($lamaran->nik, $lamaran->email, $lamaran->no_hp);
    }
}
