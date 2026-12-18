<?php

namespace App\Filament\Resources\InternalDocuments\Tables;

use App\Models\InternalDocument;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class InternalDocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(fn () => __('Nama Dokumen'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category')
                    ->label(fn () => __('Kategori'))
                    ->badge(),
                TextColumn::make('uploader.name')
                    ->label(fn () => __('Diunggah Oleh'))
                    ->placeholder('-'),
                TextColumn::make('created_at')
                    ->label(fn () => __('Tanggal Unggah'))
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label(fn () => __('Kategori'))
                    ->options([
                        'general' => __('Umum'),
                        'sop' => __('SOP / Kebijakan'),
                        'attendance' => __('Daftar Hadir / Scan'),
                        'training_material' => __('Materi Pelatihan'),
                        'agreement' => __('Dokumen Perjanjian'),
                    ]),
            ])
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
                Action::make('download')
                    ->label(fn () => __('Unduh'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (InternalDocument $record): string => Storage::url($record->file_path))
                    ->openUrlInNewTab(),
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
