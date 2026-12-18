<?php

namespace App\Support;

use App\Models\HasilUjian;
use App\Models\Lamaran;
use App\Models\PemberkasanMcu;
use App\Models\PesanKontak;
use App\Models\ProposalKemitraan;
use App\Models\TrainingRequest;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AdminNotificationService
{
    /**
     * Ambil daftar user admin/HR yang berhak menerima notifikasi untuk permission tertentu.
     *
     * @return Collection<int, User>
     */
    public static function recipientsFor(string $permission): Collection
    {
        return User::query()
            ->with(['roles.permissions', 'permissions'])
            ->get()
            ->filter(function (User $user) use ($permission): bool {
                if ($user->isKandidat() || $user->isKaryawan()) {
                    return false;
                }

                if ($user->hasRole(['Super Admin', 'super_admin'])) {
                    return true;
                }

                return $user->checkPermissionTo($permission);
            })
            ->values();
    }

    public static function send(
        string $permission,
        string $title,
        string $body,
        string $icon,
        string $color = 'info',
        ?string $actionLabel = null,
        ?string $actionUrl = null,
    ): void {
        try {
            if (! Schema::hasTable('notifications')) {
                return;
            }

            $recipients = self::recipientsFor($permission);
            if ($recipients->isEmpty()) {
                return;
            }

            $notification = FilamentNotification::make()
                ->title($title)
                ->body($body)
                ->icon($icon)
                ->iconColor($color);

            if ($actionLabel !== null && $actionUrl !== null) {
                $notification->actions([
                    Action::make('view')
                        ->label($actionLabel)
                        ->url($actionUrl)
                        ->markAsRead(),
                ]);
            }

            Notification::sendNow($recipients, $notification->toDatabase());
        } catch (Throwable) {
            // Jangan menggagalkan transaksi utama jika pengiriman notifikasi gagal.
        }
    }

    public static function notifyNewLamaran(Lamaran $lamaran): void
    {
        $posisi = $lamaran->posisi ?: 'Posisi Terbuka';
        $kode = $lamaran->kode_registrasi ? " ({$lamaran->kode_registrasi})" : '';

        self::send(
            permission: 'view_lamarans',
            title: 'Lamaran Baru Masuk',
            body: "{$lamaran->nama_lengkap}{$kode} melamar posisi {$posisi}.",
            icon: 'heroicon-o-document-text',
            color: 'info',
            actionLabel: 'Lihat Lamaran',
            actionUrl: url("/admin/lamarans/{$lamaran->getKey()}/edit"),
        );
    }

    public static function notifyNewPemberkasanMcu(PemberkasanMcu $berkas): void
    {
        $nama = $berkas->nama_lengkap ?: ($berkas->nik ?: 'Kandidat');

        self::send(
            permission: 'view_pemberkasan_mcus',
            title: 'Pemberkasan & MCU Diunggah',
            body: "{$nama} telah mengunggah berkas administrasi / MCU untuk diverifikasi.",
            icon: 'heroicon-o-clipboard-document-check',
            color: 'success',
            actionLabel: 'Verifikasi Berkas',
            actionUrl: url("/admin/pemberkasan-mcus/{$berkas->getKey()}/edit"),
        );
    }

    public static function notifyPsikotesCompleted(HasilUjian $hasil): void
    {
        $nama = $hasil->nama_peserta_tampil !== '-' ? $hasil->nama_peserta_tampil : 'Peserta';
        $ujian = $hasil->ujian?->judul ?? 'Psikotes';

        self::send(
            permission: 'view_hasil_ujians',
            title: 'Psikotes Selesai Dikerjakan',
            body: "{$nama} telah menyelesaikan {$ujian}.",
            icon: 'heroicon-o-academic-cap',
            color: 'success',
            actionLabel: 'Lihat Hasil',
            actionUrl: url("/admin/hasil-ujians/{$hasil->getKey()}/edit"),
        );
    }

    public static function notifyNewPesanKontak(PesanKontak $kontak): void
    {
        $topik = PesanKontak::topikOptions()[$kontak->topik] ?? $kontak->topik;
        $kode = $kontak->kode_inquiry ? "[{$kontak->kode_inquiry}] " : '';
        $perusahaan = $kontak->perusahaan ? " ({$kontak->perusahaan})" : '';

        self::send(
            permission: 'view_pesan_kontaks',
            title: 'Inquiry Perusahaan Baru',
            body: "{$kode}{$kontak->nama}{$perusahaan} — {$topik}.",
            icon: 'heroicon-o-envelope',
            color: 'warning',
            actionLabel: 'Buka Pesan',
            actionUrl: url("/admin/pesan-kontaks/{$kontak->getKey()}/edit"),
        );
    }

    public static function notifyNewProposalKemitraan(ProposalKemitraan $proposal): void
    {
        $program = ProposalKemitraan::jenisProgramOptions()[$proposal->jenis_program] ?? $proposal->jenis_program;
        $kode = $proposal->kode_proposal ? "[{$proposal->kode_proposal}] " : '';

        self::send(
            permission: 'view_proposal_kemitraans',
            title: 'Proposal Kemitraan Kampus Baru',
            body: "{$kode}{$proposal->nama_kampus} mengajukan {$program}.",
            icon: 'heroicon-o-building-library',
            color: 'primary',
            actionLabel: 'Review Proposal',
            actionUrl: url("/admin/proposal-kemitraans/{$proposal->getKey()}/edit"),
        );
    }

    public static function notifyNewTrainingRequest(TrainingRequest $training): void
    {
        $judul = $training->title ?: 'Pengajuan Training';
        $pemohon = $training->karyawan?->nama_karyawan ?? ($training->email ?: 'Karyawan');

        self::send(
            permission: 'view_training_requests',
            title: 'Pengajuan Training Baru',
            body: "{$pemohon} mengajukan training \"{$judul}\".",
            icon: 'heroicon-o-sparkles',
            color: 'info',
            actionLabel: 'Tinjau Pengajuan',
            actionUrl: url("/admin/training-requests/{$training->getKey()}/edit"),
        );
    }

    public static function notifyExpiringCertificates(int $expiredCount, int $h30Count, int $h60Count = 0): void
    {
        if ($expiredCount <= 0 && $h30Count <= 0 && $h60Count <= 0) {
            return;
        }

        $parts = [];
        if ($expiredCount > 0) {
            $parts[] = "{$expiredCount} Expired";
        }
        if ($h30Count > 0) {
            $parts[] = "{$h30Count} akan berakhir ≤ 30 hari (H-30)";
        }
        if ($h60Count > 0) {
            $parts[] = "{$h60Count} dalam 31–60 hari (H-60)";
        }

        self::send(
            permission: 'view_certificates',
            title: $expiredCount > 0
                ? 'Pengingat Sertifikat Kedaluwarsa!'
                : 'Pengingat Masa Berlaku Sertifikat',
            body: 'Terdapat sertifikat/lisensi karyawan yang perlu segera diperpanjang: '.implode(', ', $parts).'.',
            icon: 'heroicon-o-shield-exclamation',
            color: $expiredCount > 0 ? 'danger' : 'warning',
            actionLabel: 'Buka Data Sertifikat',
            actionUrl: url('/admin/certificates'),
        );
    }
}
