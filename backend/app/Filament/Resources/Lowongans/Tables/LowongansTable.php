<?php

namespace App\Filament\Resources\Lowongans\Tables;

use App\Models\Lowongan;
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

class LowongansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('judul')
                    ->label(fn () => __('Judul Lowongan'))
                    ->description(fn (Lowongan $record): string => $record->lokasi)
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->wrap(),
                TextColumn::make('departemen.nama')
                    ->label(fn () => __('Departemen'))
                    ->badge()
                    ->color('gray')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('posisi.nama')
                    ->label(fn () => __('Posisi'))
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('tipe')
                    ->label(fn () => __('Tipe'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'full_time' => __('Full Time'),
                        'magang' => __('Magang'),
                        'kontrak' => __('Kontrak'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'full_time' => 'info',
                        'magang' => 'warning',
                        'kontrak' => 'primary',
                        default => 'gray',
                    }),
                TextColumn::make('kuota')
                    ->label(fn () => __('Kuota'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('tanggal_tutup')
                    ->label(fn () => __('Batas Lamaran'))
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(fn () => __('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'open' => __('Open'),
                        'closed' => __('Closed'),
                        default => __('Draft'),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'open' => 'success',
                        'closed' => 'danger',
                        default => 'warning',
                    }),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(fn () => __('Status'))
                    ->options([
                        'draft' => __('Draft'),
                        'open' => __('Open'),
                        'closed' => __('Closed'),
                    ]),
                SelectFilter::make('tipe')
                    ->label(fn () => __('Tipe'))
                    ->options([
                        'full_time' => __('Full Time'),
                        'magang' => __('Magang'),
                        'kontrak' => __('Kontrak'),
                    ]),
                SelectFilter::make('departemen_id')
                    ->label(fn () => __('Departemen'))
                    ->relationship('departemen', 'nama'),
            ])
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
                Action::make('setOpen')
                    ->label(fn () => __('Buka'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Lowongan $record): bool => $record->status !== 'open')
                    ->action(function (Lowongan $record): void {
                        $record->update(['status' => 'open']);
                        Notification::make()->title(__('Lowongan dibuka (Open)'))->success()->send();
                    }),
                Action::make('setClosed')
                    ->label(fn () => __('Tutup'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Lowongan $record): bool => $record->status === 'open')
                    ->action(function (Lowongan $record): void {
                        $record->update(['status' => 'closed']);
                        Notification::make()->title(__('Lowongan ditutup (Closed)'))->warning()->send();
                    }),
                Action::make('setDraft')
                    ->label(fn () => __('Draft'))
                    ->icon('heroicon-o-document')
                    ->color('gray')
                    ->visible(fn (Lowongan $record): bool => $record->status === 'closed')
                    ->action(function (Lowongan $record): void {
                        $record->update(['status' => 'draft']);
                        Notification::make()->title(__('Lowongan dikembalikan ke Draft'))->info()->send();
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
