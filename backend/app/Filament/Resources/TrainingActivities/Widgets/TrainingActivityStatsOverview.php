<?php

namespace App\Filament\Resources\TrainingActivities\Widgets;

use App\Models\TrainingActivity;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TrainingActivityStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $total = TrainingActivity::count();
        $completed = TrainingActivity::where('status', 'completed')->count();
        $estimated = (float) TrainingActivity::sum('estimated_cost');
        $actual = (float) TrainingActivity::sum('actual_cost');
        $variance = $estimated - $actual;

        return [
            Stat::make(__('Total Kegiatan'), number_format($total))
                ->description(__(':count kegiatan selesai', ['count' => $completed]))
                ->color('primary'),
            Stat::make(__('Estimasi Anggaran'), 'Rp ' . number_format($estimated, 0, ',', '.'))
                ->description(__('Total rencana anggaran kegiatan'))
                ->color('info'),
            Stat::make(__('Realisasi Anggaran'), 'Rp ' . number_format($actual, 0, ',', '.'))
                ->description(__('Total biaya aktual terealisasi'))
                ->color('warning'),
            Stat::make(
                __('Selisih Anggaran'),
                ($variance >= 0 ? '+' : '-') . 'Rp ' . number_format(abs($variance), 0, ',', '.')
            )
                ->description($variance >= 0 ? __('Dalam batas anggaran') : __('Melebihi estimasi anggaran'))
                ->color($variance >= 0 ? 'success' : 'danger'),
        ];
    }
}
