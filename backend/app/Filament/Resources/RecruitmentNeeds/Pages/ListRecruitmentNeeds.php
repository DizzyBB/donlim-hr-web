<?php

namespace App\Filament\Resources\RecruitmentNeeds\Pages;

use App\Filament\Resources\RecruitmentNeeds\RecruitmentNeedResource;
use App\Services\RecruitmentNeedImportExportService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ListRecruitmentNeeds extends ListRecords
{
    protected static string $resource = RecruitmentNeedResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importExcel')
                ->label(__('Import Excel'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->visible(fn (): bool => auth()->user()?->can('create_recruitment_needs') ?? false)
                ->modalHeading(__('Import Kebutuhan Rekrutmen (XLS / XLSX / CSV)'))
                ->modalDescription(__('Gunakan file Excel sesuai format 34 kolom sheet Candidates (atau unduh Template terlebih dahulu).'))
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
                ->action(function (array $data, RecruitmentNeedImportExportService $service): void {
                    $uploaded = $data['file'] ?? null;
                    if (! $uploaded) {
                        return;
                    }

                    $result = $service->import($uploaded->getRealPath());

                    $body = __(':inserted data kebutuhan rekrutmen berhasil diimpor.', [
                        'inserted' => $result['inserted'],
                    ]);

                    if ($result['skipped'] > 0) {
                        $body .= ' ' . __(':skipped baris dilewati (posisi kosong).', ['skipped' => $result['skipped']]);
                    }
                    if (! empty($result['errors'])) {
                        $body .= ' ' . count($result['errors']) . ' ' . __('baris bermasalah.');
                    }

                    Notification::make()
                        ->title(__('Import Kebutuhan Rekrutmen Selesai'))
                        ->body($body)
                        ->color(empty($result['errors']) ? 'success' : 'warning')
                        ->send();
                }),

            Action::make('downloadTemplate')
                ->label(__('Template Excel'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->action(function (RecruitmentNeedImportExportService $service) {
                    $spreadsheet = $service->buildTemplate();
                    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');

                    return response()->streamDownload(
                        fn () => $writer->save('php://output'),
                        'template-kebutuhan-rekrutmen.xlsx',
                        ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
                    );
                }),

            Action::make('exportExcel')
                ->label(__('Export Excel'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function (RecruitmentNeedImportExportService $service) {
                    $spreadsheet = $service->buildExport();
                    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                    $fileName = 'kebutuhan-rekrutmen-' . now('Asia/Jakarta')->format('Ymd-His') . '.xlsx';

                    return response()->streamDownload(
                        fn () => $writer->save('php://output'),
                        $fileName,
                        ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
                    );
                }),

            CreateAction::make()->label(__('Tambah Kebutuhan')),
        ];
    }
}
