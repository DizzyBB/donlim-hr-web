<?php

namespace App\Filament\Resources\CareerRecords\Pages;

use App\Filament\Resources\CareerRecords\CareerRecordResource;
use App\Filament\Resources\CareerRecords\Widgets\CareerRecordStatsOverview;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class ListCareerRecords extends ListRecords
{
    protected static string $resource = CareerRecordResource::class;

    protected function getHeaderWidgets(): array
    {
        return [
            CareerRecordStatsOverview::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportCareerRecords')
                ->label(__('Ekspor'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    $records = $this->getFilteredTableQuery()->with('karyawan.user')->orderByDesc('effective_date')->get();
                    $spreadsheet = new Spreadsheet();
                    $sheet = $spreadsheet->getActiveSheet();
                    $sheet->setTitle('Catatan Karir');
                    $sheet->fromArray([
                        __('NIK'),
                        __('Nama Karyawan'),
                        __('Jenis'),
                        __('Judul'),
                        __('Dari'),
                        __('Menjadi'),
                        __('Tanggal Efektif'),
                        __('Status'),
                        __('Catatan'),
                    ], null, 'A1');

                    $row = 2;
                    foreach ($records as $item) {
                        $sheet->fromArray([
                            $item->karyawan?->nik ?? '-',
                            $item->karyawan?->user?->name ?? '-',
                            match ($item->type) {
                                'mutation' => __('Mutasi'),
                                'promotion' => __('Promosi'),
                                'permanent' => __('Karyawan Tetap'),
                                'salary' => __('Kenaikan Gaji'),
                                'recommendation' => __('Rekomendasi Posisi'),
                                default => $item->type,
                            },
                            $item->title,
                            $item->from_value ?? '-',
                            $item->to_value ?? '-',
                            $item->effective_date?->format('Y-m-d') ?? '-',
                            match ($item->status) {
                                'approved' => __('Disetujui'),
                                'completed' => __('Selesai'),
                                'rejected' => __('Ditolak'),
                                default => __('Menunggu'),
                            },
                            $item->notes ?? '-',
                        ], null, "A{$row}");
                        $row++;
                    }

                    foreach (range('A', 'I') as $col) {
                        $sheet->getColumnDimension($col)->setAutoSize(true);
                    }

                    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');

                    return response()->streamDownload(
                        fn () => $writer->save('php://output'),
                        'laporan-catatan-karir-' . now('Asia/Jakarta')->format('Ymd') . '.xlsx',
                        ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
                    );
                }),
            CreateAction::make(),
        ];
    }
}
