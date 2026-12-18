<?php

namespace App\Filament\Resources\TrainingAgreements\Widgets;

use App\Models\TrainingAgreement;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TrainingAgreementStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $today = now('Asia/Jakarta')->toDateString();
        $soon = now('Asia/Jakarta')->addDays(30)->toDateString();

        $total = TrainingAgreement::count();
        $resigned = TrainingAgreement::whereNotNull('tanggal_resign')->count();
        $totalCost = (float) TrainingAgreement::sum('training_cost');
        $unpaidQuery = TrainingAgreement::whereIn('status_pembayaran_kompensasi', ['Belum Dibayar', 'Cicilan']);
        $unpaidCount = (clone $unpaidQuery)->count();
        $unpaidAmount = (float) (clone $unpaidQuery)->sum('jumlah_kompensasi');
        $expiringSoon = TrainingAgreement::whereNull('tanggal_resign')
            ->whereNotNull('end_date')
            ->whereDate('end_date', '>=', $today)
            ->whereDate('end_date', '<=', $soon)
            ->count();

        return [
            Stat::make(__('Total Perjanjian'), number_format($total))
                ->description(__(':count karyawan resign', ['count' => $resigned]))
                ->color('primary'),
            Stat::make(__('Total Biaya Pelatihan'), 'Rp '.number_format($totalCost, 0, ',', '.'))
                ->description(__('Akumulasi seluruh perjanjian pelatihan'))
                ->color('info'),
            Stat::make(__('Kompensasi Belum Lunas'), 'Rp '.number_format($unpaidAmount, 0, ',', '.'))
                ->description(__(':count perjanjian (Belum Dibayar / Cicilan)', ['count' => $unpaidCount]))
                ->color($unpaidCount > 0 ? 'danger' : 'success'),
            Stat::make(__('Segera Berakhir (≤30 Hari)'), number_format($expiringSoon))
                ->description(__('Ikatan dinas aktif berakhir ≤ 30 hari'))
                ->color($expiringSoon > 0 ? 'warning' : 'success'),
        ];
    }
}
