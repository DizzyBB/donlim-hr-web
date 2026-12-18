<?php

namespace App\Filament\Resources\Rooms\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RoomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(fn () => __('Nama Ruangan'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('capacity')
                    ->label(fn () => __('Kapasitas'))
                    ->numeric()
                    ->sortable()
                    ->suffix(fn () => ' ' . __('orang')),
                TextColumn::make('location')
                    ->label(fn () => __('Lokasi'))
                    ->searchable(),
                IconColumn::make('is_active')
                    ->label(fn () => __('Status Aktif'))
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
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
