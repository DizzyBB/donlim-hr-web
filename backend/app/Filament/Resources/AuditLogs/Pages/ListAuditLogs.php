<?php

namespace App\Filament\Resources\AuditLogs\Pages;

use App\Filament\Resources\AuditLogs\AuditLogResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Spatie\Activitylog\Models\Activity;

class ListAuditLogs extends ListRecords
{
    protected static string $resource = AuditLogResource::class;

    public function getTabs(): array
    {
        $eventCounts = Activity::query()
            ->selectRaw('event, COUNT(*) as total')
            ->groupBy('event')
            ->pluck('total', 'event');

        $todayStart = now('Asia/Jakarta')->startOfDay()->utc();
        $todayCount = Activity::query()
            ->where('created_at', '>=', $todayStart)
            ->count();

        $createdCount = (int) ($eventCounts['created'] ?? 0);
        $updatedCount = (int) ($eventCounts['updated'] ?? 0);
        $deletedCount = (int) ($eventCounts['deleted'] ?? 0);
        $authCount = (int) ($eventCounts['login'] ?? 0) + (int) ($eventCounts['logout'] ?? 0);

        return [
            'all' => Tab::make(__('Semua')),
            'today' => Tab::make(__('Hari Ini'))
                ->badge($todayCount > 0 ? $todayCount : null)
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('created_at', '>=', $todayStart)),
            'created' => Tab::make(__('Dibuat'))
                ->badge($createdCount > 0 ? $createdCount : null)
                ->badgeColor('success')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('event', 'created')),
            'updated' => Tab::make(__('Diubah'))
                ->badge($updatedCount > 0 ? $updatedCount : null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('event', 'updated')),
            'deleted' => Tab::make(__('Dihapus'))
                ->badge($deletedCount > 0 ? $deletedCount : null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('event', 'deleted')),
            'auth' => Tab::make('Login / Logout')
                ->badge($authCount > 0 ? $authCount : null)
                ->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('event', ['login', 'logout'])),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportAuditLogs')
                ->label(__('Ekspor Excel'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->action(function () {
                    $logs = Activity::with('causer')
                        ->latest('created_at')
                        ->limit(2000)
                        ->get();

                    $spreadsheet = new Spreadsheet();
                    $sheet = $spreadsheet->getActiveSheet();
                    $sheet->setTitle('Audit Trail');
                    $sheet->fromArray([
                        'Waktu (WIB)',
                        'Pelaku',
                        'Email',
                        'Modul',
                        'Aksi',
                        'ID Data',
                        'Deskripsi',
                        'Perubahan Atribut',
                    ], null, 'A1');

                    $row = 2;
                    foreach ($logs as $log) {
                        $sheet->fromArray([
                            $log->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                            $log->causer?->name ?? 'Sistem',
                            $log->causer?->email ?? '-',
                            $log->log_name ?? '-',
                            $log->event ?? '-',
                            $log->subject_id ?? '-',
                            $log->description,
                            $log->attribute_changes?->isNotEmpty() ? $log->attribute_changes->toJson() : '-',
                        ], null, "A{$row}");
                        $row++;
                    }

                    foreach (range('A', 'H') as $col) {
                        $sheet->getColumnDimension($col)->setAutoSize(true);
                    }

                    $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');

                    return response()->streamDownload(
                        fn () => $writer->save('php://output'),
                        'audit-trail-' . now('Asia/Jakarta')->format('Ymd-His') . '.xlsx',
                        ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
                    );
                }),
        ];
    }
}
