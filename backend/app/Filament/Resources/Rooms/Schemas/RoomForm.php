<?php

namespace App\Filament\Resources\Rooms\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Data Ruangan'))
                    ->icon('heroicon-o-home-modern')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(fn () => __('Nama Ruangan'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('capacity')
                            ->label(fn () => __('Kapasitas'))
                            ->suffix(fn () => __('Orang'))
                            ->numeric()
                            ->minValue(1),
                        TextInput::make('location')
                            ->label(fn () => __('Lokasi'))
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label(fn () => __('Status Aktif'))
                            ->default(true)
                            ->required(),
                    ]),
            ]);
    }
}
