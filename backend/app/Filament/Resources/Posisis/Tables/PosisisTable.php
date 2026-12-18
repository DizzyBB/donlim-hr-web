<?php

namespace App\Filament\Resources\Posisis\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PosisisTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')
                    ->label(fn () => __('Nama Posisi'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('karyawans_count')
                    ->counts('karyawans')
                    ->label(fn () => __('Jumlah Karyawan'))
                    ->badge()
                    ->color('info')
                    ->suffix(fn () => ' ' . __('orang'))
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(fn () => __('Dibuat'))
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
