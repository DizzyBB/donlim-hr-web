<?php

namespace App\Models;

use App\Models\Concerns\AuditsChanges;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Kandidat extends Model
{
    use AuditsChanges, HasFactory, SoftDeletes;

    protected $table = 'kandidats';

    public const DOCUMENT_MAP = [
        'cv' => 'cv_path',
        'surat_lamaran' => 'surat_lamaran_path',
        'ktp' => 'ktp_path',
        'kk' => 'kk_path',
        'ijazah' => 'ijazah_path',
        'pas_foto' => 'pas_foto_path',
        'skck' => 'skck_path',
        'npwp_bpjs' => 'npwp_bpjs_path',
    ];

    protected $fillable = [
        'user_id',
        'nik',
        'no_hp',
        'sumber_rekrutmen',
        'sumber_rekrutmen_lainnya',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'status_pernikahan',
        'kontak_darurat',
        'ketersediaan_mulai_bekerja',
        'kesediaan_kerja_shift',
        'ketersediaan_relokasi',
        'sim',
        'organisasi',
        'prestasi',
        'pengalaman_proyek',
        'domisili',
        'alamat_ktp',
        'domisili_sama_ktp',
        'alamat_domisili',
        'pendidikan',
        'riwayat_pendidikan',
        'pengalaman',
        'riwayat_pekerjaan',
        'keahlian',
        'bahasa',
        'sertifikasi',
        'pelatihan',
        'cv_path',
        'surat_lamaran_path',
        'ktp_path',
        'kk_path',
        'ijazah_path',
        'pas_foto_path',
        'skck_path',
        'npwp_bpjs_path',
        'keterangan_berkas',
        'berkas_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'domisili_sama_ktp' => 'boolean',
            'alamat_ktp' => 'array',
            'alamat_domisili' => 'array',
            'riwayat_pendidikan' => 'array',
            'riwayat_pekerjaan' => 'array',
            'keahlian' => 'array',
            'bahasa' => 'array',
            'sertifikasi' => 'array',
            'pelatihan' => 'array',
            'berkas_updated_at' => 'datetime',
        ];
    }

    /**
     * @param  array<string, mixed>|null  $address
     */
    public static function formatAddressSummary(?array $address): string
    {
        if (! is_array($address)) {
            return '';
        }

        $parts = array_filter([
            trim((string) ($address['jalan'] ?? '')),
            trim((string) ($address['kelurahan'] ?? '')),
            trim((string) ($address['kecamatan'] ?? '')),
            trim((string) ($address['kota'] ?? '')),
            trim((string) ($address['provinsi'] ?? '')),
            trim((string) ($address['kode_pos'] ?? '')),
        ], fn (string $v): bool => $v !== '');

        return implode(', ', $parts);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, bool>
     */
    public function documentFlags(): array
    {
        $flags = [];
        foreach (self::DOCUMENT_MAP as $key => $column) {
            $flags[$key] = filled($this->{$column});
        }

        return $flags;
    }

    public function uploadedDocumentsCount(): int
    {
        return count(array_filter($this->documentFlags()));
    }

    /**
     * Salin/sinkronkan dokumen profil kandidat ke tabel pemberkasan_mcus
     * hanya ketika kandidat sudah masuk tahap Pemberkasan/MCU atau Diterima.
     */
    public function syncToPemberkasan(Lamaran $lamaran): ?PemberkasanMcu
    {
        if ($this->uploadedDocumentsCount() === 0) {
            return null;
        }

        $pemberkasan = PemberkasanMcu::query()
            ->where(function ($q) use ($lamaran): void {
                $q->where('lamaran_id', $lamaran->id);
                if (filled($this->nik)) {
                    $q->orWhere('nik', $this->nik);
                }
            })
            ->latest('created_at')
            ->first();

        $payload = [
            'lamaran_id' => $lamaran->id,
            'nik' => $this->nik ?: $lamaran->nik,
            'nama_lengkap' => $this->user?->name ?: $lamaran->nama_lengkap,
            'no_hp' => $this->no_hp ?: $lamaran->no_hp,
            'jenis_kegiatan' => 'PEMBERKASAN',
            'keterangan_pemberkasan' => $this->keterangan_berkas,
            'submitted_at' => $this->berkas_updated_at ?? now(),
        ];

        foreach (self::DOCUMENT_MAP as $column) {
            if (filled($this->{$column})) {
                $payload[$column] = $this->{$column};
            }
        }

        if ($pemberkasan) {
            $pemberkasan->fill($payload);
            $pemberkasan->save();

            return $pemberkasan;
        }

        return PemberkasanMcu::create($payload);
    }
}
