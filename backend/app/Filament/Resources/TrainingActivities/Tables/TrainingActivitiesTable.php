<?php

namespace App\Filament\Resources\TrainingActivities\Tables;

use App\Models\TrainingActivity;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TrainingActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(fn () => __('Nama Kegiatan'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category')
                    ->label(fn () => __('Kategori'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'training' => __('Pelatihan'),
                        'workshop' => __('Workshop / Seminar'),
                        'certification' => __('Sertifikasi'),
                        'other' => __('Lainnya'),
                        default => $state ?? '-',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'certification' => 'success',
                        'workshop' => 'info',
                        'other' => 'gray',
                        default => 'primary',
                    }),
                TextColumn::make('planned_period')
                    ->label(fn () => __('Periode'))
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('estimated_cost')
                    ->label(fn () => __('Anggaran'))
                    ->money('IDR', decimalPlaces: 0, locale: 'id')
                    ->sortable(),
                TextColumn::make('actual_cost')
                    ->label(fn () => __('Realisasi'))
                    ->money('IDR', decimalPlaces: 0, locale: 'id')
                    ->sortable(),
                TextColumn::make('variance')
                    ->label(fn () => __('Selisih'))
                    ->state(fn (TrainingActivity $record): float => (float) $record->estimated_cost - (float) $record->actual_cost)
                    ->formatStateUsing(fn (float $state): string => ($state >= 0 ? '+' : '-') . 'Rp ' . number_format(abs($state), 0, ',', '.'))
                    ->color(fn (float $state): string => $state >= 0 ? 'success' : 'danger')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(fn () => __('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'planned' => __('Direncanakan'),
                        'ongoing' => __('Berlangsung'),
                        'completed' => __('Selesai'),
                        'cancelled' => __('Dibatalkan'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'ongoing' => 'info',
                        'cancelled' => 'danger',
                        default => 'warning',
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('category')
                    ->label(fn () => __('Kategori'))
                    ->options([
                        'training' => __('Pelatihan'),
                        'workshop' => __('Workshop / Seminar'),
                        'certification' => __('Sertifikasi'),
                        'other' => __('Lainnya'),
                    ]),
                SelectFilter::make('status')
                    ->label(fn () => __('Status'))
                    ->options([
                        'planned' => __('Direncanakan'),
                        'ongoing' => __('Berlangsung'),
                        'completed' => __('Selesai'),
                        'cancelled' => __('Dibatalkan'),
                    ]),
            ])
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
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
