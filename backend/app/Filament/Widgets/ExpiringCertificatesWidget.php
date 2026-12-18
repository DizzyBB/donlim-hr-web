<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Certificates\CertificateResource;
use App\Models\Certificate;
use App\Models\Departemen;
use App\Support\AdminNotificationService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ExpiringCertificatesWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->can('view_dashboard_widget_certificate') ?? false;
    }

    /**
     * @return array{expired: int, h30: int, h60: int, h90: int}
     */
    protected function getCounts(): array
    {
        $today = now('Asia/Jakarta')->startOfDay();
        $expirySql = Certificate::effectiveExpirySql();
        $base = Certificate::query()
            ->where('is_renewed', false)
            ->whereRaw("{$expirySql} IS NOT NULL");

        return [
            'expired' => (clone $base)->whereRaw("DATE({$expirySql}) < ?", [$today->toDateString()])->count(),
            'h30' => (clone $base)->whereRaw("DATE({$expirySql}) >= ? AND DATE({$expirySql}) <= ?", [$today->toDateString(), $today->copy()->addDays(30)->toDateString()])->count(),
            'h60' => (clone $base)->whereRaw("DATE({$expirySql}) > ? AND DATE({$expirySql}) <= ?", [$today->copy()->addDays(30)->toDateString(), $today->copy()->addDays(60)->toDateString()])->count(),
            'h90' => (clone $base)->whereRaw("DATE({$expirySql}) > ? AND DATE({$expirySql}) <= ?", [$today->copy()->addDays(60)->toDateString(), $today->copy()->addDays(90)->toDateString()])->count(),
        ];
    }

    public function table(Table $table): Table
    {
        $today = now('Asia/Jakarta')->startOfDay();
        $cutoff90 = $today->copy()->addDays(90)->toDateString();
        $expirySql = Certificate::effectiveExpirySql();
        $counts = $this->getCounts();

        return $table
            ->heading(__('Pengingat Masa Berlaku Sertifikat & Lisensi'))
            ->description("Expired: {$counts['expired']} · H-30: {$counts['h30']} · H-60: {$counts['h60']} · H-90: {$counts['h90']}")
            ->query(
                Certificate::query()
                    ->with(['karyawan.user', 'karyawan.departemen'])
                    ->where('is_renewed', false)
                    ->whereRaw("{$expirySql} IS NOT NULL")
                    ->whereRaw("DATE({$expirySql}) <= ?", [$cutoff90])
                    ->orderByRaw("DATE({$expirySql}) asc")
            )
            ->defaultPaginationPageOption(5)
            ->paginationPageOptions([5, 10, 25])
            ->columns([
                TextColumn::make('employee_name')
                    ->label(__('Karyawan'))
                    ->state(fn (Certificate $record): string => $record->displayEmployeeName())
                    ->description(fn (Certificate $record): ?string => $record->displayEmployeeNik() !== '-' ? "NIK: {$record->displayEmployeeNik()}" : null)
                    ->weight('bold')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search): void {
                            $q->where('employee_name', 'like', "%{$search}%")
                                ->orWhere('employee_nik', 'like', "%{$search}%")
                                ->orWhereHas('karyawan', fn (Builder $kq) => $kq
                                    ->where('nik', 'like', "%{$search}%")
                                    ->orWhereHas('user', fn (Builder $uq) => $uq->where('name', 'like', "%{$search}%")));
                        });
                    }),
                TextColumn::make('employee_departemen')
                    ->label(__('Departemen'))
                    ->state(fn (Certificate $record): string => $record->displayEmployeeDepartemen()),
                TextColumn::make('certification_type')
                    ->label(__('Sertifikat / Lisensi'))
                    ->description(function (Certificate $record): ?string {
                        $parts = array_filter([
                            $record->certificate_number ? "No: {$record->certificate_number}" : null,
                            $record->license_name ? "Lisensi: {$record->license_name}" : null,
                        ]);

                        return $parts !== [] ? implode(' · ', $parts) : null;
                    })
                    ->searchable()
                    ->wrap(),
                TextColumn::make('effective_expires_at')
                    ->label(__('Berakhir'))
                    ->state(fn (Certificate $record): ?string => $record->effectiveExpiresAt()?->format('d M Y'))
                    ->description(function (Certificate $record): ?string {
                        if ($record->renewed_until_at) {
                            return __('Setelah perpanjangan');
                        }
                        if (! $record->expires_at && $record->license_expires_at) {
                            return __('Masa berlaku lisensi');
                        }

                        return null;
                    })
                    ->color(fn (Certificate $record): string => ($record->daysLeft() ?? 0) < 0 ? 'danger' : 'gray'),
                TextColumn::make('urgency')
                    ->label(__('Status Pengingat'))
                    ->badge()
                    ->state(function (Certificate $record): string {
                        $days = $record->daysLeft();
                        if ($days === null) {
                            return '-';
                        }
                        if ($days < 0) {
                            $late = abs($days);

                            return "Expired ({$late} hari lalu)";
                        }
                        if ($days === 0) {
                            return 'H-30 (Hari ini)';
                        }

                        return "{$record->reminderCategory()} ({$days} hari lagi)";
                    })
                    ->color(function (Certificate $record): string {
                        $days = $record->daysLeft() ?? 999;

                        return match (true) {
                            $days < 0 => 'danger',
                            $days <= 30 => 'warning',
                            $days <= 60 => 'info',
                            default => 'gray',
                        };
                    }),
            ])
            ->filters([
                SelectFilter::make('kategori')
                    ->label(__('Kategori'))
                    ->options([
                        'expired' => 'Expired',
                        'h30' => 'H-30 (≤ 30 hari)',
                        'h60' => 'H-60 (31–60 hari)',
                        'h90' => 'H-90 (61–90 hari)',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $cat = $data['value'] ?? null;
                        if (blank($cat)) {
                            return $query;
                        }

                        $today = now('Asia/Jakarta')->startOfDay();
                        $expirySql = Certificate::effectiveExpirySql();

                        return match ($cat) {
                            'expired' => $query->whereRaw("DATE({$expirySql}) < ?", [$today->toDateString()]),
                            'h30' => $query->whereRaw("DATE({$expirySql}) >= ? AND DATE({$expirySql}) <= ?", [$today->toDateString(), $today->copy()->addDays(30)->toDateString()]),
                            'h60' => $query->whereRaw("DATE({$expirySql}) > ? AND DATE({$expirySql}) <= ?", [$today->copy()->addDays(30)->toDateString(), $today->copy()->addDays(60)->toDateString()]),
                            'h90' => $query->whereRaw("DATE({$expirySql}) > ? AND DATE({$expirySql}) <= ?", [$today->copy()->addDays(60)->toDateString(), $today->copy()->addDays(90)->toDateString()]),
                            default => $query,
                        };
                    }),
                SelectFilter::make('departemen')
                    ->label(__('Departemen'))
                    ->options(function (): array {
                        $fromCert = Certificate::query()
                            ->whereNotNull('employee_departemen')
                            ->where('employee_departemen', '!=', '')
                            ->distinct()
                            ->pluck('employee_departemen')
                            ->all();
                        $fromMaster = Departemen::query()->orderBy('nama')->pluck('nama')->all();
                        $merged = array_values(array_unique(array_merge($fromCert, $fromMaster)));
                        sort($merged);

                        return array_combine($merged, $merged);
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;
                        if (blank($val)) {
                            return $query;
                        }

                        return $query->where(function (Builder $q) use ($val): void {
                            $q->where('employee_departemen', $val)
                                ->orWhereHas('karyawan.departemen', fn (Builder $dq) => $dq->where('nama', $val));
                        });
                    }),
            ])
            ->headerActions([
                Action::make('broadcastReminder')
                    ->label(__('Kirim Notifikasi Lonceng'))
                    ->icon('heroicon-o-bell-alert')
                    ->color('warning')
                    ->visible(fn (): bool => ($counts['expired'] + $counts['h30']) > 0 && (auth()->user()?->can('edit_certificates') ?? false))
                    ->requiresConfirmation()
                    ->modalHeading(__('Kirim Pengingat ke Notifikasi Admin?'))
                    ->modalDescription(__('Notifikasi pengingat akan dikirim ke ikon lonceng seluruh admin/HR yang memiliki akses Data Sertifikat.'))
                    ->action(function (): void {
                        $fresh = $this->getCounts();
                        AdminNotificationService::notifyExpiringCertificates(
                            $fresh['expired'],
                            $fresh['h30'],
                            $fresh['h60'],
                        );

                        Notification::make()
                            ->title(__('Notifikasi pengingat terkirim'))
                            ->body("Ringkasan ({$fresh['expired']} Expired, {$fresh['h30']} H-30) telah dikirim ke lonceng notifikasi HR.")
                            ->success()
                            ->send();
                    }),
                Action::make('viewAllCertificates')
                    ->label(__('Lihat Semua'))
                    ->icon('heroicon-o-arrow-right')
                    ->color('primary')
                    ->visible(fn (): bool => auth()->user()?->can('view_certificates') ?? false)
                    ->url(CertificateResource::getUrl('index')),
            ])
            ->recordActions([
                Action::make('quickRenew')
                    ->label(__('Perpanjang'))
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->visible(fn (): bool => auth()->user()?->can('edit_certificates') ?? false)
                    ->modalHeading(fn (Certificate $record): string => __('Perpanjang Sertifikat: :name', ['name' => $record->displayEmployeeName()]))
                    ->fillForm(fn (Certificate $record): array => [
                        'renewed_from_at' => now('Asia/Jakarta')->toDateString(),
                        'renewed_until_at' => now('Asia/Jakarta')->addYears(3)->toDateString(),
                        'is_renewed' => false,
                        'renewal_notes' => $record->renewal_notes,
                    ])
                    ->form([
                        DatePicker::make('renewed_from_at')
                            ->label(__('Masa Berlaku Setelah — Dari'))
                            ->required(),
                        DatePicker::make('renewed_until_at')
                            ->label(__('Masa Berlaku Setelah — Berakhir'))
                            ->afterOrEqual('renewed_from_at')
                            ->required(),
                        Toggle::make('is_renewed')
                            ->label(__('Nonaktifkan permanen dari pengingat'))
                            ->helperText(__('Biarkan nonaktif agar sistem tetap memantau Masa Berlaku Setelah yang baru.'))
                            ->default(false),
                        Textarea::make('renewal_notes')
                            ->label(__('Catatan Perpanjangan'))
                            ->rows(2),
                    ])
                    ->action(function (Certificate $record, array $data): void {
                        $record->update([
                            'renewed_from_at' => $data['renewed_from_at'],
                            'renewed_until_at' => $data['renewed_until_at'],
                            'is_renewed' => (bool) ($data['is_renewed'] ?? false),
                            'renewal_notes' => $data['renewal_notes'] ?? $record->renewal_notes,
                        ]);

                        Notification::make()
                            ->title(__('Masa berlaku sertifikat diperbarui'))
                            ->success()
                            ->send();
                    }),
                Action::make('editRecord')
                    ->label(__('Detail'))
                    ->icon('heroicon-o-pencil-square')
                    ->color('gray')
                    ->visible(fn (): bool => auth()->user()?->can('edit_certificates') ?? false)
                    ->url(fn (Certificate $record): string => CertificateResource::getUrl('edit', ['record' => $record])),
            ])
            ->emptyStateHeading(__('Semua sertifikat & lisensi dalam kondisi aman'))
            ->emptyStateDescription(__('Tidak ada sertifikat yang kedaluwarsa atau akan berakhir dalam 90 hari ke depan.'))
            ->emptyStateIcon('heroicon-o-check-badge');
    }
}
