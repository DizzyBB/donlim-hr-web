<?php

namespace App\Services;

use App\Models\HasilPsikotes;
use App\Models\IntegrationLog;
use App\Models\Lamaran;
use App\Models\SystemSetting;

class DataRetentionService
{
    /**
     * Arsipkan (soft-delete) data lamaran ditolak & hasil psikotes lama melebihi batas retensi.
     *
     * @return array{days: int, archived_lamarans: int, archived_psikotes: int}
     */
    public function runCleanup(?int $daysOverride = null): array
    {
        $days = max(30, $daysOverride ?? (int) SystemSetting::getValue('retention_days', 365));
        $cutoff = now('Asia/Jakarta')->subDays($days);

        $archivedLamarans = Lamaran::query()
            ->where('status', 'rejected')
            ->where('updated_at', '<', $cutoff)
            ->delete();

        $archivedPsikotes = HasilPsikotes::query()
            ->where('created_at', '<', $cutoff)
            ->delete();

        IntegrationLog::create([
            'channel' => 'retention',
            'event' => 'data_retention_cleanup',
            'status' => 'success',
            'payload' => ['retention_days' => $days, 'cutoff' => $cutoff->toDateTimeString()],
            'response' => "Diarsipkan ke Trash: {$archivedLamarans} lamaran ditolak, {$archivedPsikotes} hasil psikotes lama.",
            'created_by' => auth()->id(),
        ]);

        return [
            'days' => $days,
            'archived_lamarans' => (int) $archivedLamarans,
            'archived_psikotes' => (int) $archivedPsikotes,
        ];
    }
}
