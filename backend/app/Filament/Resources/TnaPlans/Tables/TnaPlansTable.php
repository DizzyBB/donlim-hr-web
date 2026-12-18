<?php

namespace App\Filament\Resources\TnaPlans\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TnaPlansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('no')
                    ->label('No')
                    ->rowIndex(),
                TextColumn::make('isi_pelatihan')
                    ->label(fn () => __('Isi Pelatihan'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('materi_ppt')
                    ->label('(PPT)')
                    ->placeholder('-'),
                TextColumn::make('peserta_pelatihan')
                    ->label(fn () => __('Peserta Pelatihan'))
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('durasi_pelatihan')
                    ->label(fn () => __('Durasi Pelatihan'))
                    ->placeholder('-'),
                TextColumn::make('jumlah_peserta')
                    ->label(fn () => __('Jumlah Peserta'))
                    ->numeric()
                    ->placeholder('-'),
                TextColumn::make('jumlah_realisasi_peserta')
                    ->label(fn () => __('Jumlah realisasi peserta pelatihan'))
                    ->numeric()
                    ->placeholder('-'),
                TextColumn::make('waktu_pelatihan')
                    ->label(fn () => __('Waktu Pelatihan'))
                    ->placeholder('-'),
                TextColumn::make('waktu_realisasi_pelaksanaan')
                    ->label(fn () => __('Waktu Realisasi Pelaksanaan'))
                    ->placeholder('-'),
                TextColumn::make('anggaran_biaya_juta')
                    ->label(fn () => __('Anggaran Biaya (Juta)'))
                    ->numeric(decimalPlaces: 2)
                    ->placeholder('-'),
                TextColumn::make('departemen_pelaksana')
                    ->label(fn () => __('Departemen Pelaksana'))
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('tindak_lanjut_koordinasi')
                    ->label(fn () => __('Tindak lanjut dan koordinasi'))
                    ->wrap()
                    ->placeholder('-'),
                TextColumn::make('tujuan_pelatihan')
                    ->label(fn () => __('Tujuan Pelatihan'))
                    ->wrap()
                    ->placeholder('-'),
                TextColumn::make('metode_pelatihan')
                    ->label(fn () => __('Metode Pelatihan'))
                    ->placeholder('-'),
                TextColumn::make('metode_penilaian')
                    ->label(fn () => __('Metode Penilaian'))
                    ->placeholder('-'),
                TextColumn::make('pelaksanaan')
                    ->label(fn () => __('Pelaksanaan'))
                    ->placeholder('-'),
                TextColumn::make('keterangan')
                    ->label(fn () => __('Keterangan'))
                    ->wrap()
                    ->placeholder('-'),
                TextColumn::make('jumlah_peserta_ujian')
                    ->label(fn () => __('Jumlah peserta ujian'))
                    ->numeric()
                    ->placeholder('-'),
                TextColumn::make('jumlah_lulus_ujian')
                    ->label(fn () => __('Jumlah peserta yang lulus ujian'))
                    ->numeric()
                    ->placeholder('-'),
            ])
            ->defaultSort('id', 'desc')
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
