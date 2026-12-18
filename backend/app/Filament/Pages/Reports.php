<?php

namespace App\Filament\Pages;

use App\Filament\Pages\Widgets\CertificateStatusChart;
use App\Filament\Pages\Widgets\ReportsStatsOverview;
use App\Filament\Pages\Widgets\TrainingRequestsMonthlyChart;
use App\Filament\Resources\TrainingRequests\TrainingRequestResource;
use App\Models\Certificate;
use App\Models\TnaPlan;
use App\Models\TrainingAgreement;
use App\Models\TrainingRequest;
use App\Services\CertificateImportService;
use App\Services\TnaImportService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class Reports extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-pie';

    protected string $view = 'filament.pages.reports';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view_reports') ?? false;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Reports');
    }

    public function getTitle(): string
    {
        return __('Reports');
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ReportsStatsOverview::class,
            TrainingRequestsMonthlyChart::class,
            CertificateStatusChart::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('rekapHasilUjianPdf')
                ->label(__('Rekap PDF Hasil Ujian'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('primary')
                ->visible(fn (): bool => auth()->user()?->can('export_reports') ?? false)
                ->url(fn (): string => route('admin.hasil-ujians.rekap-pdf'))
                ->openUrlInNewTab(),

            ActionGroup::make([
                Action::make('exportTna')
                    ->label(__('Ekspor TNA (Excel)'))
                    ->icon('heroicon-o-academic-cap')
                    ->action(function (TnaImportService $importer) {
                        $spreadsheet = $importer->buildExport(TnaPlan::orderByDesc('id')->get());
                        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');

                        return response()->streamDownload(
                            fn () => $writer->save('php://output'),
                            'laporan-tna-' . now('Asia/Jakarta')->format('Ymd') . '.xlsx',
                            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
                        );
                    }),

                Action::make('exportCertificates')
                    ->label(__('Ekspor Sertifikat (Excel)'))
                    ->icon('heroicon-o-shield-check')
                    ->action(function (CertificateImportService $importer) {
                        $spreadsheet = $importer->buildExport(
                            Certificate::with('karyawan.user')->orderBy('expires_at')->get()
                        );
                        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');

                        return response()->streamDownload(
                            fn () => $writer->save('php://output'),
                            'laporan-sertifikat-' . now('Asia/Jakarta')->format('Ymd') . '.xlsx',
                            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
                        );
                    }),

                Action::make('exportAgreements')
                    ->label(__('Ekspor Perjanjian & Biaya (Excel)'))
                    ->icon('heroicon-o-document-text')
                    ->action(function () {
                        $records = TrainingAgreement::with('karyawan.user')->orderByDesc('id')->get();
                        $spreadsheet = new Spreadsheet();
                        $sheet = $spreadsheet->getActiveSheet();
                        $sheet->setTitle('Perjanjian & Biaya');
                        $sheet->fromArray([
                            __('No Perjanjian'),
                            __('NIK'),
                            __('Nama Karyawan'),
                            __('Judul Pelatihan'),
                            __('Biaya (Rp)'),
                            __('Ikatan Dinas (Bulan)'),
                            __('Mulai'),
                            __('Berakhir'),
                            __('Status'),
                        ], null, 'A1');

                        $row = 2;
                        foreach ($records as $item) {
                            $sheet->fromArray([
                                $item->agreement_number ?? '-',
                                $item->karyawan?->nik ?? '-',
                                $item->karyawan?->user?->name ?? $item->employee_name ?? '-',
                                $item->training_title,
                                (float) $item->training_cost,
                                $item->bond_months,
                                $item->start_date?->format('Y-m-d'),
                                $item->end_date?->format('Y-m-d'),
                                $item->status,
                            ], null, "A{$row}");
                            $row++;
                        }

                        foreach (range('A', 'I') as $col) {
                            $sheet->getColumnDimension($col)->setAutoSize(true);
                        }

                        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');

                        return response()->streamDownload(
                            fn () => $writer->save('php://output'),
                            'laporan-perjanjian-' . now('Asia/Jakarta')->format('Ymd') . '.xlsx',
                            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
                        );
                    }),

                Action::make('exportTrainingRequests')
                    ->label(__('Ekspor Training & Ruangan (Excel)'))
                    ->icon('heroicon-o-calendar-days')
                    ->action(fn () => $this->downloadTrainingRequestsExcel(false)),
            ])
                ->label(__('Ekspor Excel'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->visible(fn (): bool => auth()->user()?->can('export_reports') ?? false)
                ->button(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Rekap Permohonan Training & Ruangan'))
            ->query(
                TrainingRequest::query()
                    ->with(['karyawan.user', 'room'])
                    ->orderByDesc('start_time')
            )
            ->columns([
                TextColumn::make('title')
                    ->label(fn () => __('Judul Kegiatan'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('karyawan.user.name')
                    ->label(fn () => __('Pemohon'))
                    ->description(fn (TrainingRequest $record): string => 'NIK: ' . ($record->karyawan?->nik ?? '-'))
                    ->searchable(),
                TextColumn::make('kind')
                    ->label(fn () => __('Kategori'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === 'room' ? __('Ruangan') : __('Training'))
                    ->color(fn (?string $state): string => $state === 'room' ? 'info' : 'primary'),
                TextColumn::make('room.name')
                    ->label(fn () => __('Ruangan'))
                    ->placeholder(fn (TrainingRequest $record): string => $record->room_name_custom ?? '-'),
                TextColumn::make('start_time')
                    ->label(fn () => __('Tanggal'))
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(fn () => __('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'approved' => __('Disetujui'),
                        'rejected' => __('Ditolak'),
                        default => __('Pending'),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
            ])
            ->filters([
                SelectFilter::make('kind')
                    ->label(fn () => __('Kategori'))
                    ->options([
                        'training' => __('Training'),
                        'room' => __('Ruangan'),
                    ]),
                SelectFilter::make('status')
                    ->label(fn () => __('Status'))
                    ->options([
                        'pending' => __('Pending'),
                        'approved' => __('Disetujui'),
                        'rejected' => __('Ditolak'),
                    ]),
                SelectFilter::make('year')
                    ->label(fn () => __('Tahun'))
                    ->options(function (): array {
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
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        if (empty($data['value'])) {
                            return $query;
                        }

                        return $query->whereYear('start_time', (int) $data['value']);
                    }),
                SelectFilter::make('month')
                    ->label(fn () => __('Bulan Pelaksanaan'))
                    ->options(function (): array {
                        $options = [];
                        for ($m = 1; $m <= 12; $m++) {
                            $options[str_pad((string) $m, 2, '0', STR_PAD_LEFT)] = now()->month($m)->translatedFormat('F');
                        }

                        return $options;
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        if (empty($data['value'])) {
                            return $query;
                        }

                        return $query->whereMonth('start_time', (int) $data['value']);
                    }),
            ])
            ->headerActions([
                Action::make('exportFilteredTrainingRequests')
                    ->label(__('Ekspor Tabel (Excel)'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->visible(fn (): bool => auth()->user()?->can('export_reports') ?? false)
                    ->action(fn () => $this->downloadTrainingRequestsExcel(true)),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label(__('Lihat'))
                    ->icon('heroicon-o-eye')
                    ->url(fn (TrainingRequest $record): string => TrainingRequestResource::getUrl('edit', ['record' => $record])),
            ]);
    }

    protected function downloadTrainingRequestsExcel(bool $filtered = true)
    {
        $query = $filtered
            ? $this->getFilteredTableQuery()->with(['karyawan.user', 'room'])
            : TrainingRequest::query()->with(['karyawan.user', 'room'])->orderByDesc('start_time');

        $records = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Training & Ruangan');
        $sheet->fromArray([
            __('Judul Kegiatan'),
            __('NIK'),
            __('Pemohon'),
            __('Kategori'),
            __('Ruangan'),
            __('Mulai'),
            __('Selesai'),
            __('Status'),
        ], null, 'A1');

        $row = 2;
        foreach ($records as $item) {
            $sheet->fromArray([
                $item->title,
                $item->karyawan?->nik ?? '-',
                $item->karyawan?->user?->name ?? '-',
                $item->kind === 'room' ? __('Ruangan') : __('Training'),
                $item->room?->name ?? $item->room_name_custom ?? '-',
                $item->start_time?->format('Y-m-d H:i') ?? '-',
                $item->end_time?->format('Y-m-d H:i') ?? '-',
                match ($item->status) {
                    'approved' => __('Disetujui'),
                    'rejected' => __('Ditolak'),
                    default => __('Pending'),
                },
            ], null, "A{$row}");
            $row++;
        }

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');

        return response()->streamDownload(
            fn () => $writer->save('php://output'),
            'laporan-training-ruangan-' . now('Asia/Jakarta')->format('Ymd') . '.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }
}
