<?php

namespace App\Filament\Pages\Widgets;

use App\Models\TrainingRequest;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class TrainingRequestsMonthlyChart extends ChartWidget
{
    protected ?string $maxHeight = '280px';

    public function getHeading(): string
    {
        return __('Tren Training & Pemakaian Ruangan');
    }

    protected function getFilters(): ?array
    {
        $currentYear = (int) now('Asia/Jakarta')->year;
        $years = TrainingRequest::query()
            ->whereNotNull('start_time')
            ->get(['start_time'])
            ->toBase()
            ->map(fn (TrainingRequest $r) => Carbon::parse($r->start_time)->year)
            ->push($currentYear)
            ->unique()
            ->sortDesc()
            ->values();

        $options = [];
        foreach ($years as $year) {
            $options[(string) $year] = (string) $year;
        }

        return $options;
    }

    protected function getData(): array
    {
        $year = (int) ($this->filter ?: now('Asia/Jakarta')->year);

        $trainingCounts = array_fill(1, 12, 0);
        $roomCounts = array_fill(1, 12, 0);

        $records = TrainingRequest::query()
            ->whereYear('start_time', $year)
            ->get(['kind', 'start_time']);

        foreach ($records as $record) {
            $month = (int) Carbon::parse($record->start_time)->month;
            if ($record->kind === 'room') {
                $roomCounts[$month]++;
            } else {
                $trainingCounts[$month]++;
            }
        }

        $labels = [];
        for ($m = 1; $m <= 12; $m++) {
            $labels[] = Carbon::createFromDate($year, $m, 1)->translatedFormat('M');
        }

        return [
            'datasets' => [
                [
                    'label' => __('Training'),
                    'data' => array_values($trainingCounts),
                    'backgroundColor' => 'rgba(59, 130, 246, 0.85)',
                    'borderColor' => '#2563eb',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
                ],
                [
                    'label' => __('Ruangan'),
                    'data' => array_values($roomCounts),
                    'backgroundColor' => 'rgba(16, 185, 129, 0.85)',
                    'borderColor' => '#059669',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
