<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Informasi Akun'))
                    ->icon('heroicon-o-user-circle')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(fn () => __('Nama Lengkap'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label(fn () => __('Email'))
                            ->email()
                            ->unique(ignoreRecord: true)
                            ->required(),
                        Select::make('roles')
                            ->label(fn () => __('Peran Pengguna (Role)'))
                            ->relationship('roles', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->columnSpanFull()
                            ->helperText(fn () => __('Tentukan peran dan hak akses sistem untuk akun pengguna ini.')),
                        TextInput::make('password')
                            ->label(fn () => __('Kata Sandi'))
                            ->placeholder(fn (string $context): string => $context === 'create' ? __('Minimal 8 karakter') : __('Kosongkan jika tidak diubah'))
                            ->password()
                            ->revealable()
                            ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $context): bool => $context === 'create')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
