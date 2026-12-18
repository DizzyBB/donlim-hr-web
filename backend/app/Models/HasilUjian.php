<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use App\Support\AdminNotificationService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HasilUjian extends Model
{
    use AuditsChanges, HasFactory;

    protected $fillable = [
        'ujian_id',
        'karyawan_id',
        'lamaran_id',
        'nama_peserta',
        'token_ujian',
        'status',
        'nilai_pilihan_ganda',
        'nilai_manual',
        'nilai_total',
        'kraepelin_summary',
        'waktu_mulai',
        'waktu_selesai',
        'dinilai_pada',
        'dinilai_oleh',
    ];

    protected $casts = [
        'waktu_mulai' => 'datetime',
        'waktu_selesai' => 'datetime',
        'dinilai_pada' => 'datetime',
        'nilai_pilihan_ganda' => 'decimal:2',
        'nilai_manual' => 'decimal:2',
        'nilai_total' => 'decimal:2',
        'kraepelin_summary' => 'array',
    ];

    protected static function booted(): void
    {
        static::created(function (HasilUjian $hasil): void {
            if (in_array($hasil->status, ['selesai', 'selesai_dinilai', 'menunggu_penilaian', 'belum_dinilai'], true)) {
                AdminNotificationService::notifyPsikotesCompleted($hasil);
            }
        });

        static::updated(function (HasilUjian $hasil): void {
            if (
                $hasil->wasChanged('status')
                && in_array($hasil->status, ['selesai', 'selesai_dinilai', 'menunggu_penilaian', 'belum_dinilai'], true)
                && $hasil->getOriginal('status') === 'sedang_mengerjakan'
            ) {
                AdminNotificationService::notifyPsikotesCompleted($hasil);
            }
        });
    }

    public function ujian()
    {
        return $this->belongsTo(Ujian::class);
    }

    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function lamaran()
    {
        return $this->belongsTo(Lamaran::class);
    }

    public function getNamaPesertaTampilAttribute(): string
    {
        return $this->karyawan?->user?->name
            ?? $this->lamaran?->nama_lengkap
            ?? $this->nama_peserta
            ?? '-';
    }

    public function penilai()
    {
        return $this->belongsTo(User::class, 'dinilai_oleh');
    }

    public function jawaban()
    {
        return $this->hasMany(JawabanPeserta::class);
    }

    /**
     * Batas akhir pengerjaan = waktu mulai + durasi pengerjaan ujian.
     */
    public function batasWaktu(): CarbonInterface
    {
        $mulai = $this->waktu_mulai;

        return $mulai->copy()->addMinutes($this->ujian->durasi_menit ?? 60);
    }

    /**
     * Sisa detik sampai batas waktu. Bernilai negatif kalau batas sudah lewat.
     */
    public function sisaDetik(): int
    {
        return $this->batasWaktu()->getTimestamp() - now()->getTimestamp();
    }

    public function scopeStatus($query, ?string $status)
    {
        return $status ? $query->where('status', $status) : $query;
    }

    /**
     * Butuh penilaian manual kalau ada jawaban tipe bs/ur yang skornya masih null.
     */
    public function getPerluDinilaiAttribute(): bool
    {
        return $this->status === 'belum_dinilai';
    }

    public function getTotalNilaiAttribute(): ?float
    {
        return $this->nilai_total !== null ? (float) $this->nilai_total : null;
    }

    public function getStatusLulusAttribute(): string
    {
        if ($this->status !== 'selesai_dinilai' || $this->nilai_total === null) {
            return 'menunggu';
        }

        $passingGrade = $this->ujian?->passing_grade ?? 70;

        return ((float) $this->nilai_total >= (float) $passingGrade) ? 'lulus' : 'tidak_lulus';
    }

    public function isLulus(): bool
    {
        return $this->status_lulus === 'lulus';
    }

    /**
     * Inisialisasi butir soal dan opsi ke jawaban_peserta jika belum ada.
     */
    public function generateJawabanPeserta(): void
    {
        if ($this->jawaban()->exists()) {
            return;
        }

        $ujian = $this->ujian;
        if (! $ujian) {
            return;
        }

        $daftarSoal = $ujian->soal()->orderBy('soals.id')->get();
        if ($daftarSoal->isEmpty()) {
            return;
        }

        foreach ($daftarSoal->values() as $i => $soal) {
            $urutanOpsi = null;
            if (in_array($soal->tipe, ['pg', 'pg_kompleks'])) {
                $urutanOpsi = array_keys($soal->opsi ?? []);
            }

            JawabanPeserta::create([
                'hasil_ujian_id' => $this->id,
                'soal_id' => $soal->id,
                'tipe' => $soal->tipe,
                'urutan' => $i + 1,
                'urutan_opsi' => $urutanOpsi,
            ]);
        }
    }
}
