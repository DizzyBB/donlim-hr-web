<?php

namespace App\Filament\Resources\Certificates\Widgets;

use App\Models\Certificate;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CertificateReminderStatsOverview extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        $today = now('Asia/Jakarta')->startOfDay();
        $expirySql = Certificate::effectiveExpirySql();
        $base = Certificate::query()
            ->where('is_renewed', false)
            ->whereRaw("{$expirySql} IS NOT NULL");

        $expired = (clone $base)->whereRaw("DATE({$expirySql}) < ?", [$today->toDateString()])->count();
        $h30 = (clone $base)->whereRaw("DATE({$expirySql}) >= ? AND DATE({$expirySql}) <= ?", [$today->toDateString(), $today->copy()->addDays(30)->toDateString()])->count();
        $h60 = (clone $base)->whereRaw("DATE({$expirySql}) > ? AND DATE({$expirySql}) <= ?", [$today->copy()->addDays(30)->toDateString(), $today->copy()->addDays(60)->toDateString()])->count();
        $h90 = (clone $base)->whereRaw("DATE({$expirySql}) > ? AND DATE({$expirySql}) <= ?", [$today->copy()->addDays(60)->toDateString(), $today->copy()->addDays(90)->toDateString()])->count();

        return [
            Stat::make('Expired', number_format($expired))
                ->description(__('Melewati batas berlaku'))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('danger'),
            Stat::make('H-30', number_format($h30))
                ->description(__('Kedaluwarsa <= 30 hari'))
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),
            Stat::make('H-60', number_format($h60))
                ->description(__('31 s/d 60 hari ke depan'))
                ->descriptionIcon('heroicon-m-calendar')
                ->color('info'),
            Stat::make('H-90', number_format($h90))
                ->description(__('61 s/d 90 hari ke depan'))
                ->descriptionIcon('heroicon-m-bell')
                ->color('gray'),
        ];
    }
}
