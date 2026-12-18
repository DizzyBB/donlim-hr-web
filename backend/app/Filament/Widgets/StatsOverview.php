<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Certificates\CertificateResource;
use App\Filament\Resources\HasilUjians\HasilUjianResource;
use App\Filament\Resources\Karyawans\KaryawanResource;
use App\Filament\Resources\Soals\SoalResource;
use App\Filament\Resources\TrainingRequests\TrainingRequestResource;
use App\Filament\Resources\Ujians\UjianResource;
use App\Models\Certificate;
use App\Models\HasilUjian;
use App\Models\Karyawan;
use App\Models\Soal;
use App\Models\TrainingRequest;
use App\Models\Ujian;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->canAny([
            'view_dashboard_widget_karyawan',
            'view_dashboard_widget_soal',
            'view_dashboard_widget_ujian',
            'view_dashboard_widget_training',
            'view_dashboard_widget_grading',
            'view_dashboard_widget_certificate',
        ]);
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $stats = [];

        if ($user?->can('view_dashboard_widget_karyawan')) {
            $totalKaryawan = Karyawan::count();
            $stats[] = Stat::make(__('Total Karyawan'), $totalKaryawan)
                ->description(__('Klik untuk kelola karyawan'))
                ->descriptionIcon('heroicon-m-user-group')
                ->color('primary')
                ->url(KaryawanResource::getUrl('index'));
        }

        if ($user?->can('view_dashboard_widget_soal')) {
            $totalSoal = Soal::count();
            $stats[] = Stat::make(__('Bank Soal'), $totalSoal)
                ->description(__('Klik untuk kelola soal'))
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color('info')
                ->url(SoalResource::getUrl('index'));
        }

        if ($user?->can('view_dashboard_widget_ujian')) {
            $totalUjian = Ujian::count();
            $stats[] = Stat::make(__('Daftar Ujian'), $totalUjian)
                ->description(__('Klik untuk buat/lihat ujian'))
                ->descriptionIcon('heroicon-m-document-check')
                ->color('success')
                ->url(UjianResource::getUrl('index'));
        }

        if ($user?->can('view_dashboard_widget_training')) {
            $pendingTraining = TrainingRequest::where('status', 'pending')->count();
            $stats[] = Stat::make(__('Pending Training'), $pendingTraining)
                ->description(__('Menunggu persetujuan'))
                ->descriptionIcon('heroicon-m-clock')
                ->color($pendingTraining > 0 ? 'warning' : 'gray')
                ->url(TrainingRequestResource::getUrl('index'));
        }

        if ($user?->can('view_dashboard_widget_grading')) {
            $needGrading = HasilUjian::where('status', 'belum_dinilai')->count();
            $stats[] = Stat::make(__('Perlu Dinilai'), $needGrading)
                ->description(__('Klik untuk koreksi esai'))
                ->descriptionIcon('heroicon-m-pencil-square')
                ->color($needGrading > 0 ? 'danger' : 'gray')
                ->url(HasilUjianResource::getUrl('index'));
        }

        if ($user?->can('view_dashboard_widget_certificate')) {
            $today = now('Asia/Jakarta')->startOfDay();
            $expirySql = Certificate::effectiveExpirySql();
            $base = Certificate::query()
                ->where('is_renewed', false)
                ->whereRaw("{$expirySql} IS NOT NULL");

            $expired = (clone $base)
                ->whereRaw("DATE({$expirySql}) < ?", [$today->toDateString()])
                ->count();
            $h30 = (clone $base)
                ->whereRaw("DATE({$expirySql}) >= ? AND DATE({$expirySql}) <= ?", [
                    $today->toDateString(),
                    $today->copy()->addDays(30)->toDateString(),
                ])
                ->count();
            $h60_90 = (clone $base)
                ->whereRaw("DATE({$expirySql}) > ? AND DATE({$expirySql}) <= ?", [
                    $today->copy()->addDays(30)->toDateString(),
                    $today->copy()->addDays(90)->toDateString(),
                ])
                ->count();

            $urgent = $expired + $h30;
            $stats[] = Stat::make(__('Pengingat Sertifikat'), $urgent)
                ->description("{$expired} Expired · {$h30} H-30 · {$h60_90} H-60/90")
                ->descriptionIcon($expired > 0 ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-shield-check')
                ->color($expired > 0 ? 'danger' : ($h30 > 0 ? 'warning' : 'success'))
                ->url(CertificateResource::getUrl('index'));
        }

        return $stats;
    }
}
