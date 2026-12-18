<?php

namespace App\Filament\Resources\TnaPlans\Pages;

use App\Filament\Resources\TnaPlans\TnaPlanResource;
use App\Filament\Resources\TnaPlans\Widgets\TnaStatsOverview;
use App\Models\TnaPlan;
use App\Services\TnaImportService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ListTnaPlans extends ListRecords
{
    protected static string $resource = TnaPlanResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            TnaStatsOverview::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importTna')
                ->label(__('Impor TNA'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->modalHeading(__('Impor TNA (XLS / XLSX / CSV)'))
                ->modalDescription(__('Mendukung template standar TNA dan format rencana pelatihan tahunan internal/eksternal PT Donlim. Duplikat otomatis dilewati.'))
                ->form([
                    FileUpload::make('file')
                        ->label(__('Pilih File Excel / CSV'))
                        ->storeFiles(false)
                        ->acceptedFileTypes([
                            'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'text/csv',
                            'text/plain',
                        ])
                        ->maxSize(10240)
                        ->required(),
                ])
                ->action(function (array $data, TnaImportService $importer): void {
                    $uploaded = $data['file'] ?? null;
                    if (! $uploaded) {
                        return;
                    }

                    $result = $importer->import(
                        $uploaded->getRealPath(),
                        $uploaded->getClientOriginalName()
                    );

                    $body = __(':inserted baris disimpan, :duplicates duplikat dilewati.', [
                        'inserted' => $result['inserted'],
                        'duplicates' => $result['duplicates'],
                    ]);

                    if (! empty($result['errors'])) {
                        $body .= ' ' . count($result['errors']) . ' ' . __('baris bermasalah.');
                    }

                    Notification::make()
                        ->title(__('Impor TNA Selesai'))
                        ->body($body)
                        ->success()
                        ->send();
                }),

            Action::make('downloadTemplate')
                ->label(__('Template'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->action(function (TnaImportService $importer) {
                    $spreadsheet = $importer->buildTemplate();
                    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');

                    return response()->streamDownload(
                        fn () => $writer->save('php://output'),
                        'template-tna.xlsx',
                        ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
                    );
                }),

            Action::make('exportTna')
                ->label(__('Ekspor'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function (TnaImportService $importer) {
                    $records = $this->getFilteredTableQuery()->orderByDesc('id')->get();
                    $spreadsheet = $importer->buildExport($records);
                    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');

                    return response()->streamDownload(
                        fn () => $writer->save('php://output'),
                        'data-tna-' . now()->format('Ymd') . '.xlsx',
                        ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
                    );
                }),

            CreateAction::make()
                ->label(__('Tambah TNA')),
        ];
    }
}
