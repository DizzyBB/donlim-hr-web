<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(fn () => __('Nama'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(fn () => __('Email'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label(fn () => __('Peran (Role)'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Super Admin' => 'danger',
                        'HR Admin' => 'warning',
                        'Trainer / Penguji' => 'success',
                        default => 'info',
                    })
                    ->separator(', ')
                    ->placeholder(fn () => __('Belum ada peran')),
                TextColumn::make('karyawan.nama')
                    ->label(fn () => __('Karyawan Terkait'))
                    ->description(fn (User $record): string => $record->karyawan ? 'NIK: ' . $record->karyawan->nik : '')
                    ->placeholder(fn () => __('Admin / Non-Karyawan'))
                    ->searchable(),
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
