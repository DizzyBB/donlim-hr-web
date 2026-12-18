<?php

namespace App\Filament\Resources\InternalDocuments\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InternalDocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Dokumen Internal HR'))
                    ->icon('heroicon-o-folder-open')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(fn () => __('Nama Dokumen'))
                            ->required()
                            ->maxLength(255),
                        Select::make('category')
                            ->label(fn () => __('Kategori'))
                            ->options([
                                'general' => __('Umum'),
                                'sop' => __('SOP / Kebijakan'),
                                'attendance' => __('Daftar Hadir / Scan'),
                                'training_material' => __('Materi Pelatihan'),
                                'agreement' => __('Dokumen Perjanjian'),
                            ])
                            ->default('general')
                            ->native(false)
                            ->required(),
                        FileUpload::make('file_path')
                            ->label(fn () => __('Berkas'))
                            ->directory('internal-documents')
                            ->required()
                            ->maxSize(20480)
                            ->columnSpanFull(),
                        Hidden::make('uploaded_by')
                            ->default(fn () => auth()->id()),
                    ]),
            ]);
    }
}
