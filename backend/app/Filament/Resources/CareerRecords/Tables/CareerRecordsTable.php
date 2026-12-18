<?php

namespace App\Filament\Resources\CareerRecords\Tables;

use App\Models\CareerRecord;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CareerRecordsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('karyawan.user.name')
                    ->label(fn () => __('Karyawan'))
                    ->description(fn (CareerRecord $record): string => 'NIK: ' . ($record->karyawan?->nik ?? '-'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label(fn () => __('Jenis'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'mutation' => __('Mutasi'),
                        'promotion' => __('Promosi'),
                        'permanent' => __('Karyawan Tetap'),
                        'salary' => __('Kenaikan Gaji'),
                        'recommendation' => __('Rekomendasi Posisi'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'promotion', 'permanent' => 'success',
                        'salary' => 'warning',
                        'mutation' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('title')
                    ->label(fn () => __('Judul'))
                    ->searchable()
                    ->limit(35),
                TextColumn::make('from_value')
                    ->label(fn () => __('Dari'))
                    ->placeholder('-'),
                TextColumn::make('to_value')
                    ->label(fn () => __('Menjadi'))
                    ->placeholder('-'),
                TextColumn::make('effective_date')
                    ->label(fn () => __('Tanggal Efektif'))
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(fn () => __('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'approved' => __('Disetujui'),
                        'completed' => __('Selesai'),
                        'rejected' => __('Ditolak'),
                        default => __('Menunggu'),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'approved', 'completed' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
            ])
            ->defaultSort('effective_date', 'desc')
            ->filters([
                SelectFilter::make('type')
                    ->label(fn () => __('Jenis'))
                    ->options([
                        'mutation' => __('Mutasi'),
                        'promotion' => __('Promosi'),
                        'permanent' => __('Karyawan Tetap'),
                        'salary' => __('Kenaikan Gaji'),
                        'recommendation' => __('Rekomendasi Posisi'),
                    ]),
                SelectFilter::make('status')
                    ->label(fn () => __('Status'))
                    ->options([
                        'pending' => __('Menunggu'),
                        'approved' => __('Disetujui'),
                        'completed' => __('Selesai'),
                        'rejected' => __('Ditolak'),
                    ]),
                SelectFilter::make('effective_year')
                    ->label(fn () => __('Tahun Efektif'))
                    ->options(function (): array {
                        $currentYear = (int) now('Asia/Jakarta')->year;
                        $years = CareerRecord::query()
                            ->whereNotNull('effective_date')
                            ->get(['effective_date'])
                            ->toBase()
                            ->map(fn (CareerRecord $r) => Carbon::parse($r->effective_date)->year)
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

                        return $query->whereYear('effective_date', (int) $data['value']);
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
                Action::make('approve')
                    ->label(fn () => __('Setujui'))
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->visible(fn (CareerRecord $record): bool => $record->status === 'pending')
                    ->action(function (CareerRecord $record): void {
                        $record->update(['status' => 'approved']);
                        Notification::make()->title(__('Catatan karir disetujui'))->success()->send();
                    }),
                Action::make('complete')
                    ->label(fn () => __('Selesai'))
                    ->icon('heroicon-o-check-badge')
                    ->color('info')
                    ->visible(fn (CareerRecord $record): bool => in_array($record->status, ['pending', 'approved'], true))
                    ->action(function (CareerRecord $record): void {
                        $record->update(['status' => 'completed']);
                        Notification::make()->title(__('Catatan karir ditandai selesai'))->success()->send();
                    }),
                Action::make('reject')
                    ->label(fn () => __('Tolak'))
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (CareerRecord $record): bool => $record->status === 'pending')
                    ->action(function (CareerRecord $record): void {
                        $record->update(['status' => 'rejected']);
                        Notification::make()->title(__('Catatan karir ditolak'))->warning()->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
