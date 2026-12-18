<?php

namespace App\Filament\Resources\PemberkasanMcus\Schemas;

use App\Models\Lamaran;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PemberkasanMcuForm
{
    public static function jenisKegiatanOptions(): array
    {
        return [
            'PEMBERKASAN_MCU' => __('Pemberkasan & MCU'),
            'PEMBERKASAN' => __('Pemberkasan Saja'),
            'MCU' => __('MCU Saja'),
        ];
    }

    public static function verifikasiOptions(): array
    {
        return [
            'pending' => __('Menunggu Verifikasi'),
            'verified' => __('Lengkap / Terverifikasi'),
            'revisi' => __('Perlu Revisi'),
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Identitas Kandidat'))
                    ->icon('heroicon-o-user')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nik')
                            ->label('NIK KTP')
                            ->required()
                            ->length(16)
                            ->maxLength(16),
                        TextInput::make('nama_lengkap')
                            ->label(fn () => __('Nama Lengkap'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('no_hp')
                            ->label(fn () => __('No. HP / WhatsApp'))
                            ->tel()
                            ->required()
                            ->maxLength(50)
                            ->columnSpanFull(),
                        Select::make('lamaran_id')
                            ->label(fn () => __('Tautan Lamaran (Opsional)'))
                            ->options(fn () => Lamaran::query()
                                ->latest('id')
                                ->limit(100)
                                ->get()
                                ->mapWithKeys(fn (Lamaran $l): array => [
                                    $l->id => "{$l->kode_registrasi} — {$l->nama_lengkap} ({$l->posisi})",
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->columnSpanFull(),
                    ]),

                Section::make(fn () => __('Berkas Unggahan Kandidat'))
                    ->icon('heroicon-o-paper-clip')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('cv_path')
                            ->label('CV / Daftar Riwayat Hidup')
                            ->disk('public')
                            ->directory('pemberkasan')
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('surat_lamaran_path')
                            ->label('Surat Lamaran')
                            ->disk('public')
                            ->directory('pemberkasan')
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('ktp_path')
                            ->label('KTP')
                            ->disk('public')
                            ->directory('pemberkasan')
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('kk_path')
                            ->label('Kartu Keluarga (KK)')
                            ->disk('public')
                            ->directory('pemberkasan')
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('ijazah_path')
                            ->label('Ijazah Terakhir')
                            ->disk('public')
                            ->directory('pemberkasan')
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('pas_foto_path')
                            ->label('Pas Foto Latar Merah')
                            ->disk('public')
                            ->directory('pemberkasan')
                            ->image()
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('skck_path')
                            ->label('SKCK Aktif')
                            ->disk('public')
                            ->directory('pemberkasan')
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('npwp_bpjs_path')
                            ->label('NPWP / BPJS')
                            ->disk('public')
                            ->directory('pemberkasan')
                            ->downloadable()
                            ->openable(),
                    ]),

                Section::make(fn () => __('Verifikasi & Catatan HR'))
                    ->icon('heroicon-o-shield-check')
                    ->columns(2)
                    ->schema([
                        Select::make('status_verifikasi_hr')
                            ->label(fn () => __('Status Verifikasi'))
                            ->options(self::verifikasiOptions())
                            ->default('pending')
                            ->native(false)
                            ->required(),
                        Textarea::make('keterangan_pemberkasan')
                            ->label(fn () => __('Catatan dari Kandidat'))
                            ->rows(2)
                            ->columnSpanFull(),
                        Textarea::make('catatan_hr')
                            ->label(fn () => __('Catatan HR (termasuk info jadwal MCU jika ada)'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
