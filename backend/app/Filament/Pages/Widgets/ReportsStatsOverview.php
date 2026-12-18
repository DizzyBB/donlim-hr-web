<?php

namespace App\Filament\Pages\Widgets;

use App\Filament\Resources\Certificates\CertificateResource;
use App\Filament\Resources\HasilUjians\HasilUjianResource;
use App\Filament\Resources\Karyawans\KaryawanResource;
use App\Filament\Resources\TnaPlans\TnaPlanResource;
use App\Filament\Resources\TrainingAgreements\TrainingAgreementResource;
use App\Filament\Resources\TrainingRequests\TrainingRequestResource;
use App\Models\Certificate;
use App\Models\HasilUjian;
use App\Models\Karyawan;
use App\Models\TnaPlan;
use App\Models\TrainingAgreement;
use App\Models\TrainingRequest;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReportsStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $pendingRequests = TrainingRequest::where('status', 'pending')->count();
        $tnaBudget = (float) TnaPlan::sum('estimated_cost');
        $urgentCerts = Certificate::where('is_renewed', false)
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<=', now('Asia/Jakarta')->addDays(30)->toDateString())
            ->count();
        $avgScore = HasilUjian::where('status', 'selesai_dinilai')->avg('nilai_total');

        return [
            Stat::make(__('Total Karyawan'), number_format(Karyawan::count()))
                ->description(__('Master data karyawan terdaftar'))
                ->descriptionIcon('heroicon-m-users')
                ->color('primary')
                ->url(KaryawanResource::getUrl('index')),

            Stat::make(__('Permohonan Training'), number_format(TrainingRequest::count()))
                ->description(__(':count menunggu persetujuan', ['count' => $pendingRequests]))
                ->descriptionIcon('heroicon-m-clipboard-document-check')
                ->color($pendingRequests > 0 ? 'warning' : 'success')
                ->url(TrainingRequestResource::getUrl('index')),

            Stat::make(__('Program TNA'), number_format(TnaPlan::count()))
                ->description(__('Anggaran: Rp :amount', ['amount' => number_format($tnaBudget, 0, ',', '.')]))
                ->descriptionIcon('heroicon-m-academic-cap')
                ->color('info')
                ->url(TnaPlanResource::getUrl('index')),

            Stat::make(__('Perjanjian & Biaya'), number_format(TrainingAgreement::count()))
                ->description(__(':active ikatan dinas aktif', ['active' => TrainingAgreement::where('status', 'active')->count()]))
                ->descriptionIcon('heroicon-m-document-text')
                ->color('gray')
                ->url(TrainingAgreementResource::getUrl('index')),

            Stat::make(__('Database Sertifikat'), number_format(Certificate::count()))
                ->description(__(':urgent perlu perhatian (<=30 hari / expired)', ['urgent' => $urgentCerts]))
                ->descriptionIcon('heroicon-m-bell-alert')
                ->color($urgentCerts > 0 ? 'danger' : 'success')
                ->url(CertificateResource::getUrl('index')),

            Stat::make(__('Hasil Ujian CBT'), number_format(HasilUjian::count()))
                ->description($avgScore !== null ? __('Rata-rata nilai: :avg', ['avg' => number_format((float) $avgScore, 1)]) : __('Belum ada nilai selesai'))
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('success')
                ->url(HasilUjianResource::getUrl('index')),
        ];
    }
}
