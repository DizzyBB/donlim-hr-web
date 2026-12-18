<?php

namespace App\Filament\Resources\CompensationRules\Pages;

use App\Filament\Resources\CompensationRules\CompensationRuleResource;
use App\Services\CompensationRuleImportService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ListCompensationRules extends ListRecords
{
    protected static string $resource = CompensationRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadTemplate')
                ->label(__('Template Excel'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->can('create_compensation_rules') ?? false)
                ->action(function (CompensationRuleImportService $service) {
                    $spreadsheet = $service->buildTemplate();
                    $tmpPath = storage_path('app/private/template-kompensasi-' . uniqid() . '.xlsx');
                    @mkdir(dirname($tmpPath), 0755, true);
                    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tmpPath);

                    return response()->download($tmpPath, 'template-aturan-kompensasi.xlsx')->deleteFileAfterSend(true);
                }),
            Action::make('importExcel')
                ->label(__('Import Excel'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('primary')
                ->visible(fn (): bool => auth()->user()?->can('create_compensation_rules') ?? false)
                ->modalHeading(__('Import Data Excel'))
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
                ->action(function (array $data, CompensationRuleImportService $service): void {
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
            Action::make('exportExcel')
                ->label(__('Ekspor Excel'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function (CompensationRuleImportService $service) {
                    $records = $this->getFilteredTableQuery()->with('trainingAgreement.karyawan.user')->get();
                    $spreadsheet = $service->buildExport($records);
                    $tmpPath = storage_path('app/private/export-kompensasi-' . uniqid() . '.xlsx');
                    @mkdir(dirname($tmpPath), 0755, true);
                    IOFactory::createWriter($spreadsheet, 'Xlsx')->save($tmpPath);

                    return response()->download(
                        $tmpPath,
                        'data-aturan-kompensasi-' . now('Asia/Jakarta')->format('Ymd-His') . '.xlsx'
                    )->deleteFileAfterSend(true);
                }),
            CreateAction::make(),
        ];
    }
}
