<?php

namespace App\Filament\Resources\TrainingActivities\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TrainingActivityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Kegiatan & Anggaran Pelatihan'))
                    ->icon('heroicon-o-banknotes')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label(fn () => __('Nama Kegiatan'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('category')
                            ->label(fn () => __('Kategori'))
                            ->options([
                                'training' => __('Pelatihan'),
                                'workshop' => __('Workshop / Seminar'),
                                'certification' => __('Sertifikasi'),
                                'other' => __('Lainnya'),
                            ])
                            ->default('training')
                            ->native(false)
                            ->required(),
                        TextInput::make('planned_period')
                            ->label(fn () => __('Periode Pelaksanaan'))
                            ->placeholder('2026-Q1 / Mar 2026')
                            ->maxLength(255),
                        TextInput::make('estimated_cost')
                            ->label(fn () => __('Anggaran Estimasi (Rp)'))
                            ->numeric()
                            ->default(0)
                            ->prefix('Rp'),
                        TextInput::make('actual_cost')
                            ->label(fn () => __('Biaya Aktual (Rp)'))
                            ->numeric()
                            ->default(0)
                            ->prefix('Rp'),
                        Select::make('status')
                            ->label(fn () => __('Status'))
                            ->options([
                                'planned' => __('Direncanakan'),
                                'ongoing' => __('Berlangsung'),
                                'completed' => __('Selesai'),
                                'cancelled' => __('Dibatalkan'),
                            ])
                            ->default('planned')
                            ->native(false)
                            ->required(),
                        Textarea::make('notes')
                            ->label(fn () => __('Catatan'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
