<?php

namespace App\Filament\Resources\TrainingActivities\Pages;

use App\Filament\Resources\TrainingActivities\TrainingActivityResource;
use App\Filament\Resources\TrainingActivities\Widgets\TrainingActivityStatsOverview;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class ListTrainingActivities extends ListRecords
{
    protected static string $resource = TrainingActivityResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            TrainingActivityStatsOverview::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportActivities')
                ->label(__('Ekspor'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    $records = $this->getFilteredTableQuery()->orderByDesc('id')->get();
                    $spreadsheet = new Spreadsheet();
                    $sheet = $spreadsheet->getActiveSheet();
                    $sheet->setTitle('Kegiatan & Anggaran');
                    $sheet->fromArray([
                        __('Nama Kegiatan'),
                        __('Kategori'),
                        __('Periode'),
                        __('Anggaran Estimasi (Rp)'),
                        __('Biaya Aktual (Rp)'),
                        __('Selisih'),
                        __('Status'),
                        __('Catatan'),
                    ], null, 'A1');

                    $row = 2;
                    foreach ($records as $item) {
                        $variance = (float) $item->estimated_cost - (float) $item->actual_cost;
                        $sheet->fromArray([
                            $item->title,
                            match ($item->category) {
                                'training' => __('Pelatihan'),
                                'workshop' => __('Workshop / Seminar'),
                                'certification' => __('Sertifikasi'),
                                'other' => __('Lainnya'),
                                default => $item->category,
                            },
                            $item->planned_period ?? '-',
                            (float) $item->estimated_cost,
                            (float) $item->actual_cost,
                            $variance,
                            match ($item->status) {
                                'planned' => __('Direncanakan'),
                                'ongoing' => __('Berlangsung'),
                                'completed' => __('Selesai'),
                                'cancelled' => __('Dibatalkan'),
                                default => $item->status,
                            },
                            $item->notes ?? '-',
                        ], null, "A{$row}");
                        $row++;
                    }

                    foreach (range('A', 'H') as $col) {
                        $sheet->getColumnDimension($col)->setAutoSize(true);
                    }

                    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');

                    return response()->streamDownload(
                        fn () => $writer->save('php://output'),
                        'laporan-kegiatan-anggaran-' . now('Asia/Jakarta')->format('Ymd') . '.xlsx',
                        ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
                    );
                }),
            CreateAction::make(),
        ];
    }
}
