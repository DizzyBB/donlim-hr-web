<?php

namespace App\Filament\Resources\Roles\Schemas;

use App\Models\Role;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Informasi Peran'))
                    ->icon('heroicon-o-shield-check')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(fn () => __('Nama Peran'))
                            ->placeholder(fn () => __('Contoh: HR Admin, Trainer, Supervisor'))
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->disabled(fn (?Role $record) => $record?->name === 'Super Admin')
                            ->helperText(fn (?Role $record) => $record?->name === 'Super Admin' ? __('Nama peran bawaan Super Admin tidak dapat diubah.') : __('Nama unik untuk mengidentifikasi tingkat peran pengguna.')),

                        Hidden::make('guard_name')
                            ->default('web'),
                    ]),

                Section::make(fn () => __('Pengaturan Hak Akses (Permissions)'))
                    ->icon('heroicon-o-key')
                    ->description(fn () => __('Pilih modul dan hak akses spesifik yang diberikan kepada pengguna dengan peran ini.'))
                    ->columnSpanFull()
                    ->schema([
                        ViewField::make('permissions')
                            ->hiddenLabel()
                            ->view('filament.forms.components.permission-matrix')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
