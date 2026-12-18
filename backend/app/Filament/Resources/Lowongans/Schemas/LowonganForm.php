<?php

namespace App\Filament\Resources\Lowongans\Schemas;

use App\Models\Departemen;
use App\Models\Posisi;
use App\Models\RecruitmentNeed;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class LowonganForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Informasi Lowongan'))
                    ->icon('heroicon-o-megaphone')
                    ->columns(2)
                    ->schema([
                        TextInput::make('judul')
                            ->label(fn () => __('Judul Lowongan'))
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, callable $set, callable $get): void {
                                if (blank($get('slug')) && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Slug')
                            ->placeholder(__('Otomatis dari judul jika dikosongkan'))
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),
                        Select::make('departemen_id')
                            ->label(fn () => __('Departemen'))
                            ->options(fn () => Departemen::orderBy('nama')->pluck('nama', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->native(false),
                        Select::make('posisi_id')
                            ->label(fn () => __('Posisi'))
                            ->options(fn () => Posisi::orderBy('nama')->pluck('nama', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->native(false),
                        Select::make('tipe')
                            ->label(fn () => __('Tipe Pekerjaan'))
                            ->options([
                                'full_time' => __('Full Time'),
                                'magang' => __('Magang'),
                                'kontrak' => __('Kontrak'),
                            ])
                            ->default('full_time')
                            ->native(false)
                            ->required(),
                        Select::make('status')
                            ->label(fn () => __('Status'))
                            ->options([
                                'draft' => __('Draft'),
                                'open' => __('Dibuka (Open)'),
                                'closed' => __('Ditutup (Closed)'),
                            ])
                            ->default('draft')
                            ->native(false)
                            ->required(),
                        TextInput::make('lokasi')
                            ->label(fn () => __('Lokasi Penempatan'))
                            ->default('JIPS Demak, Jawa Tengah')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('kuota')
                            ->label(fn () => __('Kuota'))
                            ->numeric()
                            ->default(1)
                            ->minValue(1)
                            ->required(),
                        DatePicker::make('tanggal_buka')
                            ->label(fn () => __('Tanggal Buka')),
                        DatePicker::make('tanggal_tutup')
                            ->label(fn () => __('Tanggal Tutup')),
                        Select::make('pic_user_id')
                            ->label(fn () => __('PIC Rekrutmen'))
                            ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->native(false),
                        Select::make('recruitment_need_id')
                            ->label(fn () => __('Kebutuhan Rekrutmen (MRF)'))
                            ->options(fn () => RecruitmentNeed::orderByDesc('id')->get()->mapWithKeys(fn (RecruitmentNeed $n) => [$n->id => "{$n->kode_kebutuhan} — {$n->posisi}"])->all())
                            ->searchable()
                            ->preload()
                            ->native(false),
                    ]),

                Section::make(fn () => __('Detail & Kualifikasi'))
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Textarea::make('deskripsi')
                            ->label(fn () => __('Deskripsi Pekerjaan'))
                            ->rows(4),
                        Textarea::make('kualifikasi')
                            ->label(fn () => __('Kualifikasi / Persyaratan'))
                            ->rows(4),
                    ]),
            ]);
    }
}
