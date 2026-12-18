<?php

namespace App\Filament\Resources\TrainingAgreements\Pages;

use App\Filament\Resources\TrainingAgreements\TrainingAgreementResource;
use App\Filament\Resources\TrainingAgreements\Widgets\TrainingAgreementStatsOverview;
use App\Services\TrainingAgreementImportService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ListTrainingAgreements extends ListRecords
{
    protected static string $resource = TrainingAgreementResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            TrainingAgreementStatsOverview::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadTemplate')
                ->label(__('Template Excel'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('create_training_agreements') ?? false)
                ->action(function (TrainingAgreementImportService $service) {
                    $spreadsheet = $service->buildTemplate();
                    $tmpPath = storage_path('app/private/template-perjanjian-' . uniqid() . '.xlsx');
                    @mkdir(dirname($tmpPath), 0755, true);
                    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tmpPath);

                    return response()->download($tmpPath, 'template-perjanjian-pelatihan.xlsx')->deleteFileAfterSend(true);
                }),
            Action::make('importExcel')
                ->label(__('Import Excel'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('primary')
                ->visible(fn (): bool => auth()->user()?->can('create_training_agreements') ?? false)
                ->modalHeading(__('Import Data Perjanjian & Biaya (Excel)'))
                ->modalWidth('md')
                ->form([
                    FileUpload::make('file')
                        ->label(__('File Excel (.xlsx / .xls)'))
                        ->disk('local')
                        ->directory('temp-imports')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                        ])
                        ->maxSize(10240)
                        ->required()
                        ->helperText(__('Gunakan tombol "Template Excel" untuk format kolom yang sesuai.')),
                ])
                ->action(function (array $data, TrainingAgreementImportService $service): void {
                    $relativePath = (string) ($data['file'] ?? '');
                    $fullPath = Storage::disk('local')->path($relativePath);

                    try {
                        $result = $service->import($fullPath);
                    } finally {
                        if (Storage::disk('local')->exists($relativePath)) {
                            Storage::disk('local')->delete($relativePath);
                        }
                    }

                    $summary = __('Berhasil import :inserted baris data.', [
                        'inserted' => $result['inserted'],
                    ]);

                    if ($result['errors'] !== []) {
                        $previewErrors = implode("\n", array_slice($result['errors'], 0, 5));
                        Notification::make()
                            ->title(__('Import selesai dengan beberapa catatan'))
                            ->body($summary . "\n\n" . $previewErrors)
                            ->warning()
                            ->persistent()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title(__('Import Excel berhasil'))
                        ->body($summary)
                        ->success()
                        ->send();
                }),
            Action::make('exportAgreements')
                ->label(__('Ekspor'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function (TrainingAgreementImportService $service) {
                    $records = $this->getFilteredTableQuery()->with(['karyawan.user', 'latestCompensation'])->orderByDesc('id')->get();
                    $spreadsheet = $service->buildExport($records);
                    $tmpPath = storage_path('app/private/perjanjian-pelatihan-' . uniqid() . '.xlsx');
                    @mkdir(dirname($tmpPath), 0755, true);
                    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tmpPath);

                    return response()->download(
                        $tmpPath,
                        'perjanjian-pelatihan-' . now('Asia/Jakarta')->format('Ymd-His') . '.xlsx'
                    )->deleteFileAfterSend(true);
                }),
            CreateAction::make(),
        ];
    }
}
