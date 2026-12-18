<?php

namespace App\Filament\Resources\TnaPlans\Widgets;

use App\Models\TnaPlan;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TnaStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $total = TnaPlan::count();
        $internal = TnaPlan::where('type', 'internal')->count();
        $external = TnaPlan::where('type', 'external')->count();
        $completed = TnaPlan::where('status', 'completed')->count();
        $estimated = (float) TnaPlan::sum('estimated_cost');
        $actual = (float) TnaPlan::sum('actual_cost');

        return [
            Stat::make(__('Total Program TNA'), number_format($total))
                ->description(__('Internal: :in | Eksternal: :ex', ['in' => $internal, 'ex' => $external]))
                ->color('primary'),
            Stat::make(__('Estimasi Anggaran'), 'Rp ' . number_format($estimated, 0, ',', '.'))
                ->description(__('Total rencana anggaran TNA'))
                ->color('info'),
            Stat::make(__('Realisasi Anggaran'), 'Rp ' . number_format($actual, 0, ',', '.'))
                ->description(__('Total biaya aktual terlaksana'))
                ->color('warning'),
            Stat::make(__('Program Terlaksana'), number_format($completed))
                ->description(__('Dari :total program terdaftar', ['total' => $total]))
                ->color('success'),
        ];
    }
}
