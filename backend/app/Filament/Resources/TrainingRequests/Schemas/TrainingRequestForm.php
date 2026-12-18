<?php

namespace App\Filament\Resources\TrainingRequests\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

class TrainingRequestForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Informasi Pengajuan'))
                    ->icon('heroicon-o-academic-cap')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label(fn () => __('Judul Kegiatan'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Select::make('karyawan_id')
                            ->label(fn () => __('Pemohon'))
                            ->options(fn () => \App\Models\Karyawan::with('user')->get()->mapWithKeys(fn ($k) => [$k->id => ($k->user?->name ?? 'Tanpa Nama') . " ({$k->nik})"]))
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        TextInput::make('email')
                            ->label(fn () => __('Email Pemohon / Konfirmasi'))
                            ->email()
                            ->maxLength(255)
                            ->placeholder('nama@donlim.com')
                            ->helperText(fn () => __('Alamat email pemohon untuk pengiriman konfirmasi status persetujuan dari HRD.'))
                            ->columnSpanFull(),
                        Select::make('kind')
                            ->label(fn () => __('Jenis Pengajuan'))
                            ->options([
                                'training' => __('Request Training'),
                                'room' => __('Pesan Ruang Training'),
                            ])
                            ->default('training')
                            ->native(false)
                            ->live()
                            ->required(),
                        Select::make('type')
                            ->label(fn () => __('Tipe Pelatihan'))
                            ->options([
                                'internal' => __('Internal'),
                                'external' => __('Eksternal'),
                            ])
                            ->default('internal')
                            ->native(false)
                            ->live()
                            ->visible(fn ($get) => $get('kind') === 'training')
                            ->required(fn ($get) => $get('kind') === 'training'),
                        TextInput::make('estimated_budget')
                            ->label(fn () => __('Estimasi Anggaran'))
                            ->prefix('Rp')
                            ->placeholder('5.000.000')
                            ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
                            ->stripCharacters('.')
                            ->formatStateUsing(fn ($state): ?string => filled($state) ? number_format((float) $state, 0, ',', '.') : null)
                            ->dehydrateStateUsing(function ($state): ?float {
                                $digits = preg_replace('/[^\d]/', '', (string) ($state ?? ''));

                                return $digits !== '' ? (float) $digits : null;
                            })
                            ->numeric()
                            ->minValue(0)
                            ->visible(fn ($get) => $get('kind') === 'training' && $get('type') === 'external')
                            ->required(fn ($get) => $get('kind') === 'training' && $get('type') === 'external')
                            ->columnSpanFull(),
                    ]),

                Section::make(fn () => __('Jadwal & Ruangan'))
                    ->icon('heroicon-o-calendar-days')
                    ->columns(2)
                    ->schema([
                        DateTimePicker::make('start_time')
                            ->label(fn () => __('Waktu Mulai'))
                            ->seconds(false)
                            ->required(),
                        DateTimePicker::make('end_time')
                            ->label(fn () => __('Waktu Selesai'))
                            ->seconds(false)
                            ->after('start_time')
                            ->required(),
                        Select::make('room_id')
                            ->label(fn () => __('Ruangan Terdaftar'))
                            ->relationship('room', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable(),
                        TextInput::make('room_name_custom')
                            ->label(fn () => __('Lokasi Lain (Opsional)'))
                            ->nullable(),
                    ]),

                Section::make(fn () => __('Detail Kebutuhan'))
                    ->icon('heroicon-o-document-text')
                    ->columns(2)
                    ->schema([
                        Textarea::make('reason')
                            ->label(fn () => __('Alasan Kebutuhan'))
                            ->rows(3)
                            ->visible(fn ($get) => $get('kind') === 'training')
                            ->nullable(),
                        Textarea::make('objective')
                            ->label(fn () => __('Tujuan Kompetensi'))
                            ->rows(3)
                            ->visible(fn ($get) => $get('kind') === 'training')
                            ->nullable(),
                        Textarea::make('description')
                            ->label(fn () => __('Keterangan'))
                            ->rows(2)
                            ->columnSpanFull()
                            ->nullable(),
                    ]),

                Section::make(fn () => __('Persetujuan'))
                    ->icon('heroicon-o-check-badge')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label(fn () => __('Status'))
                            ->options([
                                'pending' => __('Pending'),
                                'approved' => __('Disetujui'),
                                'rejected' => __('Ditolak'),
                            ])
                            ->default('pending')
                            ->native(false)
                            ->required(),
                        Textarea::make('admin_note')
                            ->label(fn () => __('Catatan Admin'))
                            ->rows(2)
                            ->nullable(),
                    ]),
            ]);
    }
}
