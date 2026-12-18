<?php

namespace App\Filament\Resources\Karyawans\Pages;

use App\Filament\Resources\Karyawans\KaryawanResource;
use App\Services\KaryawanImportService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class ListKaryawans extends ListRecords
{
    protected static string $resource = KaryawanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(fn () => __('Tambah Karyawan')),

            Action::make('import')
                ->label(fn () => __('Import Karyawan'))
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->modalHeading(fn () => __('Import Data Karyawan (Excel)'))
                ->modalDescription(fn () => __('Unggah berkas Excel (.xlsx) untuk mendaftarkan data karyawan dan akun login secara massal.'))
                ->modalSubmitActionLabel(fn () => __('Mulai Import'))
                ->form([
                    Placeholder::make('template_download_info')
                        ->hiddenLabel()
                        ->content(function () {
                            $excelUrl = route('admin.karyawans.template');
                            $title = __('Belum Memiliki Format Template?');
                            $desc = __('Unduh template Excel resmi agar NIK, nama, email, departemen, posisi, dan hak akses terbaca otomatis.');
                            $btn = __('Download Template Excel (.xlsx)');

                            return new HtmlString("
                                <div class='template-download-banner bg-slate-50 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 rounded-xl p-3.5 mb-2'>
                                    <div class='template-banner-body flex items-center justify-between flex-wrap gap-3'>
                                        <div>
                                            <div class='template-banner-title text-slate-900 dark:text-zinc-100 font-bold text-sm flex items-center gap-2'>
                                                <svg style='width: 16px; height: 16px; stroke: #2563eb; fill: none; stroke-width: 2;' viewBox='0 0 24 24'><path d='M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4'></path><polyline points='7 10 12 15 17 10'></polyline><line x1='12' y1='15' x2='12' y2='3'></line></svg>
                                                {$title}
                                            </div>
                                            <div class='template-banner-desc text-slate-500 dark:text-zinc-400 text-xs mt-1'>
                                                {$desc}
                                            </div>
                                        </div>
                                        <div>
                                            <a href='{$excelUrl}' target='_blank' class='template-download-btn inline-flex items-center gap-1.5 px-3.5 py-2 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-300 dark:border-emerald-700/50 rounded-lg text-emerald-800 dark:text-emerald-300 text-xs font-bold no-underline hover:bg-emerald-100 dark:hover:bg-emerald-900/50 transition-colors'>
                                                <svg style='width: 14px; height: 14px; stroke: currentColor; fill: none; stroke-width: 2;' viewBox='0 0 24 24'><path d='M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z'></path><polyline points='14 2 14 8 20 8'></polyline><line x1='8' y1='13' x2='16' y2='13'></line><line x1='8' y1='17' x2='16' y2='17'></line><polyline points='10 9 9 9 8 9'></polyline></svg>
                                                {$btn}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            ");
                        }),

                    FileUpload::make('file')
                        ->label(fn () => __('Unggah Berkas Excel (.xlsx, .csv)'))
                        ->disk('local')
                        ->directory('temp-imports')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'text/csv',
                            'application/csv',
                        ])
                        ->required(),

                    TextInput::make('default_password')
                        ->label(fn () => __('Kata Sandi Default'))
                        ->default('password123')
                        ->helperText(fn () => __('Digunakan bila akun User baru dibuat dan kolom Kata Sandi pada Excel kosong.'))
                        ->required(),
                ])
                ->action(function (array $data) {
                    $path = Storage::disk('local')->path($data['file']);
                    $defaultPassword = $data['default_password'] ?? 'password123';

                    try {
                        $result = KaryawanImportService::import($path, $defaultPassword);

                        $msg = __('Berhasil mengimpor :count data karyawan.', ['count' => $result['imported']]);
                        if ($result['skipped'] > 0) {
                            $msg .= ' ' . __(':skipped data dilewati (NIK duplikat / tidak valid).', ['skipped' => $result['skipped']]);
                        }

                        Notification::make()
                            ->title(__('Proses Import Selesai'))
                            ->body($msg)
                            ->status($result['imported'] > 0 ? 'success' : 'warning')
                            ->send();
                    } catch (\Throwable $e) {
                        Notification::make()
                            ->title(__('Gagal Mengimpor Data Karyawan'))
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    } finally {
                        if (file_exists($path)) {
                            @unlink($path);
                        }
                    }
                }),
        ];
    }
}
