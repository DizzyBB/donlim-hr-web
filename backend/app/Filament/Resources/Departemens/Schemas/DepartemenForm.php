<?php

namespace App\Filament\Resources\Departemens\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DepartemenForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Informasi Departemen'))
                    ->icon('heroicon-o-briefcase')
                    ->schema([
                        TextInput::make('nama')
                            ->label(fn () => __('Nama Departemen'))
                            ->placeholder(fn () => __('Contoh: Human Resources'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(150),
                    ]),
            ]);
    }
}
