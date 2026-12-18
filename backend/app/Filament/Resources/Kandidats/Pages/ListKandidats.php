<?php

namespace App\Filament\Resources\Kandidats\Pages;

use App\Filament\Resources\Kandidats\KandidatResource;
use App\Services\KandidatAccountImportExportService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ListKandidats extends ListRecords
{
    protected static string $resource = KandidatResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importExcel')
                ->label(__('Import Excel'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->visible(fn (): bool => auth()->user()?->can('create_kandidats') ?? false)
                ->modalHeading(__('Import Akun Kandidat (XLS / XLSX / CSV)'))
                ->modalDescription(__('Unggah file Excel berisi data akun kandidat. Password default otomatis menggunakan NIK jika kolom Password dikosongkan. Duplikat Email/NIK otomatis dilewati.'))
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
                ->action(function (array $data, KandidatAccountImportExportService $service): void {
                    $uploaded = $data['file'] ?? null;
                    if (! $uploaded) {
                        return;
                    }

                    $result = $service->import($uploaded->getRealPath());

                    $body = __('Berhasil import: :inserted akun baru, :duplicates duplikat dilewati.', [
                        'inserted' => $result['inserted'],
                        'duplicates' => $result['duplicates'],
                    ]);

                    if (! empty($result['errors'])) {
                        $body .= ' ' . implode(' | ', array_slice($result['errors'], 0, 3));
                    }

                    Notification::make()
                        ->title(empty($result['errors']) ? __('Import Akun Kandidat Berhasil') : __('Import Selesai dengan Catatan'))
                        ->body($body)
                        ->color(empty($result['errors']) ? 'success' : 'warning')
                        ->send();
                }),

            Action::make('downloadTemplate')
                ->label(__('Template Excel'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->action(function (KandidatAccountImportExportService $service) {
                    $spreadsheet = $service->buildTemplate();
                    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');

                    return response()->streamDownload(
                        fn () => $writer->save('php://output'),
                        'template-akun-kandidat.xlsx',
                        ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
                    );
                }),

            Action::make('exportExcel')
                ->label(__('Export Excel'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function (KandidatAccountImportExportService $service) {
                    $spreadsheet = $service->buildExport();
                    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                    $fileName = 'akun-kandidat-' . now('Asia/Jakarta')->format('Ymd-His') . '.xlsx';

                    return response()->streamDownload(
                        fn () => $writer->save('php://output'),
                        $fileName,
                        ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
                    );
                }),

            CreateAction::make(),
        ];
    }

    public function getFooter(): ?View
    {
        return view('filament.kandidats.scripts');
    }
}
