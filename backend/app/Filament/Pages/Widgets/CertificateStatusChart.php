<?php

namespace App\Filament\Pages\Widgets;

use App\Models\Certificate;
use Filament\Widgets\ChartWidget;

class CertificateStatusChart extends ChartWidget
{
    protected ?string $maxHeight = '280px';

    public function getHeading(): string
    {
        return __('Status Database Sertifikat');
    }

    protected function getData(): array
    {
        $today = now('Asia/Jakarta')->startOfDay();
        $threshold = $today->copy()->addDays(30);

        $renewed = Certificate::where('is_renewed', true)->count();
        $expired = Certificate::where('is_renewed', false)
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '<', $today->toDateString())
            ->count();
        $expiringSoon = Certificate::where('is_renewed', false)
            ->whereNotNull('expires_at')
            ->whereDate('expires_at', '>=', $today->toDateString())
            ->whereDate('expires_at', '<=', $threshold->toDateString())
            ->count();
        $active = Certificate::where('is_renewed', false)
            ->where(function ($q) use ($threshold): void {
                $q->whereNull('expires_at')
                    ->orWhereDate('expires_at', '>', $threshold->toDateString());
            })
            ->count();

        return [
            'datasets' => [
                [
                    'label' => __('Sertifikat'),
                    'data' => [$active, $expiringSoon, $expired, $renewed],
                    'backgroundColor' => [
                        '#10b981',
                        '#f59e0b',
                        '#ef4444',
                        '#3b82f6',
                    ],
                    'borderWidth' => 0,
                ],
            ],
            'labels' => [
                __('Aktif (>30 Hari)'),
                __('Segera Expired (<=30 Hari)'),
                __('Sudah Expired'),
                __('Sudah Diperbarui'),
            ],
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }
}
