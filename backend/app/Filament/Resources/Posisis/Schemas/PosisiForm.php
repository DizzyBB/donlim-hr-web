<?php

namespace App\Filament\Resources\Posisis\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PosisiForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Informasi Posisi'))
                    ->icon('heroicon-o-tag')
                    ->schema([
                        TextInput::make('nama')
                            ->label(fn () => __('Nama Posisi'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->placeholder('Contoh: Operator Produksi, Staff HRD, QC Supervisor'),
                    ]),
            ]);
    }
}
