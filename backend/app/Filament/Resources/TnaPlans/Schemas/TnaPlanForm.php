<?php

namespace App\Filament\Resources\TnaPlans\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TnaPlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Rencana & Realisasi Pelatihan (TNA)'))
                    ->icon('heroicon-o-clipboard-document-list')
                    ->columns(2)
                    ->schema([
                        TextInput::make('isi_pelatihan')
                            ->label(fn () => __('Isi Pelatihan'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('materi_ppt')
                            ->label('(PPT)')
                            ->maxLength(255),
                        TextInput::make('peserta_pelatihan')
                            ->label(fn () => __('Peserta Pelatihan'))
                            ->maxLength(255),
                        TextInput::make('durasi_pelatihan')
                            ->label(fn () => __('Durasi Pelatihan'))
                            ->maxLength(255),
                        TextInput::make('jumlah_peserta')
                            ->label(fn () => __('Jumlah Peserta'))
                            ->numeric()
                            ->minValue(0),
                        TextInput::make('jumlah_realisasi_peserta')
                            ->label(fn () => __('Jumlah realisasi peserta pelatihan'))
                            ->numeric()
                            ->minValue(0),
                        TextInput::make('waktu_pelatihan')
                            ->label(fn () => __('Waktu Pelatihan'))
                            ->placeholder('Bulan / Periode')
                            ->maxLength(255),
                        TextInput::make('waktu_realisasi_pelaksanaan')
                            ->label(fn () => __('Waktu Realisasi Pelaksanaan'))
                            ->maxLength(255),
                        TextInput::make('anggaran_biaya_juta')
                            ->label(fn () => __('Anggaran Biaya (Juta)'))
                            ->numeric()
                            ->minValue(0)
                            ->step('0.01'),
                        TextInput::make('departemen_pelaksana')
                            ->label(fn () => __('Departemen Pelaksana'))
                            ->maxLength(255),
                    ]),

                Section::make(fn () => __('Metode, Pelaksanaan & Hasil Ujian'))
                    ->icon('heroicon-o-academic-cap')
                    ->columns(2)
                    ->schema([
                        TextInput::make('metode_pelatihan')
                            ->label(fn () => __('Metode Pelatihan'))
                            ->maxLength(255),
                        TextInput::make('metode_penilaian')
                            ->label(fn () => __('Metode Penilaian'))
                            ->maxLength(255),
                        TextInput::make('pelaksanaan')
                            ->label(fn () => __('Pelaksanaan'))
                            ->maxLength(255),
                        TextInput::make('jumlah_peserta_ujian')
                            ->label(fn () => __('Jumlah peserta ujian'))
                            ->numeric()
                            ->minValue(0),
                        TextInput::make('jumlah_lulus_ujian')
                            ->label(fn () => __('Jumlah peserta yang lulus ujian'))
                            ->numeric()
                            ->minValue(0),
                        Textarea::make('tujuan_pelatihan')
                            ->label(fn () => __('Tujuan Pelatihan'))
                            ->rows(2)
                            ->columnSpanFull(),
                        Textarea::make('tindak_lanjut_koordinasi')
                            ->label(fn () => __('Tindak lanjut dan koordinasi'))
                            ->rows(2)
                            ->columnSpanFull(),
                        Textarea::make('keterangan')
                            ->label(fn () => __('Keterangan'))
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
