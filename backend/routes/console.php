<?php

use App\Models\Certificate;
use App\Models\UjianToken;
use App\Support\AdminNotificationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('hr:deactivate-expired-tokens', function () {
    $now = now();

    $deactivated = UjianToken::query()
        ->where('is_active', true)
        ->where(function ($query) use ($now): void {
            $query->where(function ($q) use ($now): void {
                $q->whereNotNull('masa_berlaku_selesai')
                    ->where('masa_berlaku_selesai', '<', $now);
            })->orWhere(function ($q): void {
                $q->whereNotNull('kuota_penggunaan')
                    ->whereColumn('jumlah_digunakan', '>=', 'kuota_penggunaan');
            });
        })
        ->update(['is_active' => false]);

    $this->info("Token ujian dinonaktifkan: {$deactivated}");
    if ($deactivated > 0) {
        Log::info('hr:deactivate-expired-tokens selesai', ['deactivated' => $deactivated]);
    }
})->purpose('Nonaktifkan token ujian yang sudah kedaluwarsa atau kuotanya habis');

Artisan::command('hr:check-expiring-certificates', function () {
    $today = now('Asia/Jakarta')->startOfDay();
    $expirySql = Certificate::effectiveExpirySql();
    $base = Certificate::query()
        ->where('is_renewed', false)
        ->whereRaw("{$expirySql} IS NOT NULL");

    $expiredCount = (clone $base)
        ->whereRaw("DATE({$expirySql}) < ?", [$today->toDateString()])
        ->count();

    $h30Count = (clone $base)
        ->whereRaw("DATE({$expirySql}) >= ? AND DATE({$expirySql}) <= ?", [
            $today->toDateString(),
            $today->copy()->addDays(30)->toDateString(),
        ])
        ->count();

    $h60Count = (clone $base)
        ->whereRaw("DATE({$expirySql}) > ? AND DATE({$expirySql}) <= ?", [
            $today->copy()->addDays(30)->toDateString(),
            $today->copy()->addDays(60)->toDateString(),
        ])
        ->count();

    $this->info("Sertifikat kedaluwarsa: {$expiredCount}, H-30: {$h30Count}, H-60: {$h60Count}");

    if ($expiredCount > 0 || $h30Count > 0) {
        AdminNotificationService::notifyExpiringCertificates($expiredCount, $h30Count, $h60Count);

        Log::warning('Pengingat masa berlaku sertifikat karyawan', [
            'expired' => $expiredCount,
            'expiring_within_30_days' => $h30Count,
            'expiring_within_60_days' => $h60Count,
        ]);
    }
})->purpose('Periksa, catat, dan kirim notifikasi lonceng untuk sertifikat karyawan yang kedaluwarsa atau akan segera berakhir');

Schedule::command('hr:deactivate-expired-tokens')
    ->hourly()
    ->timezone('Asia/Jakarta');

Schedule::command('hr:check-expiring-certificates')
    ->dailyAt('08:00')
    ->timezone('Asia/Jakarta');
