<?php

namespace App\Filament\Resources\CareerRecords\Widgets;

use App\Models\CareerRecord;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CareerRecordStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $total = CareerRecord::count();
        $pending = CareerRecord::where('status', 'pending')->count();
        $promotions = CareerRecord::whereIn('type', ['promotion', 'permanent'])->count();
        $mutations = CareerRecord::whereIn('type', ['mutation', 'salary'])->count();
        $thisYear = CareerRecord::whereYear('effective_date', now('Asia/Jakarta')->year)->count();

        return [
            Stat::make(__('Total Catatan Karir'), number_format($total))
                ->description(__(':count menunggu persetujuan', ['count' => $pending]))
                ->color($pending > 0 ? 'warning' : 'primary'),
            Stat::make(__('Promosi & Karyawan Tetap'), number_format($promotions))
                ->description(__('Pengembangan & pengangkatan karyawan'))
                ->color('success'),
            Stat::make(__('Mutasi & Kenaikan Gaji'), number_format($mutations))
                ->description(__(':count perubahan efektif tahun ini', ['count' => $thisYear]))
                ->color('info'),
        ];
    }
}
