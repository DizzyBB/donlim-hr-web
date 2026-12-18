<?php

namespace App\Filament\Resources\Certificates\Schemas;

use App\Models\Certificate;
use App\Models\Karyawan;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class CertificateForm
{
    public static function ownershipOptions(): array
    {
        return [
            'perusahaan' => __('Perusahaan (公司)'),
            'pribadi' => __('Pribadi (个人)'),
        ];
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Data Sertifikat Karyawan'))
                    ->icon('heroicon-o-shield-check')
                    ->columns(2)
                    ->schema([
                        Select::make('karyawan_id')
                            ->label(fn () => __('Tautan Data Karyawan (Opsional — Autofill)'))
                            ->options(fn () => Karyawan::with(['user', 'departemen'])
                                ->orderBy('nik')
                                ->get()
                                ->mapWithKeys(fn (Karyawan $k) => [
                                    $k->id => ($k->user?->name ?? 'Tanpa Nama')." ({$k->nik}".($k->departemen ? " · {$k->departemen->nama}" : '').($k->posisi ? " · {$k->posisi}" : '').')',
                                ]))
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set): void {
                                if (! $state) {
                                    return;
                                }

                                $karyawan = Karyawan::with(['user', 'departemen'])->find($state);
                                if (! $karyawan) {
                                    return;
                                }

                                if ($karyawan->user?->name) {
                                    $set('employee_name', $karyawan->user->name);
                                }
                                if (filled($karyawan->nik)) {
                                    $set('employee_nik', $karyawan->nik);
                                }
                                if ($karyawan->departemen?->nama) {
                                    $set('employee_departemen', $karyawan->departemen->nama);
                                }
                                if (filled($karyawan->posisi)) {
                                    $set('employee_posisi', $karyawan->posisi);
                                }
                            })
                            ->columnSpanFull(),
                        TextInput::make('employee_name')
                            ->label(fn () => __('Nama'))
                            ->required(fn (Get $get): bool => blank($get('karyawan_id')))
                            ->maxLength(255),
                        TextInput::make('employee_nik')
                            ->label('NIK')
                            ->maxLength(255),
                        TextInput::make('employee_departemen')
                            ->label(fn () => __('Departemen'))
                            ->maxLength(255),
                        TextInput::make('employee_posisi')
                            ->label(fn () => __('Posisi'))
                            ->maxLength(255),
                        TextInput::make('certification_type')
                            ->label(fn () => __('Jenis Sertifikat'))
                            ->placeholder('K3 Umum / Forklift / ISO 9001')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('certificate_number')
                            ->label(fn () => __('No Sertifikat'))
                            ->maxLength(255),
                        Select::make('ownership_type')
                            ->label(fn () => __('Kepemilikan Sertifikat'))
                            ->options(self::ownershipOptions())
                            ->native(false),
                        TextInput::make('issuer')
                            ->label(fn () => __('Nama Perusahaan / Penerbit'))
                            ->placeholder('PT / Kemnaker RI / BNSP')
                            ->maxLength(255),
                        DatePicker::make('issued_at')
                            ->label(fn () => __('Masa Berlaku Sertifikat — Dari')),
                        DatePicker::make('expires_at')
                            ->label(fn () => __('Masa Berlaku Sertifikat — Berakhir'))
                            ->afterOrEqual('issued_at'),
                        TextInput::make('mutasi')
                            ->label(fn () => __('Mutasi'))
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),

                Section::make(fn () => __('Data Lisensi & Masa Berlaku Setelah'))
                    ->icon('heroicon-o-identification')
                    ->columns(2)
                    ->schema([
                        TextInput::make('license_name')
                            ->label(fn () => __('Lisensi'))
                            ->placeholder('SIO / Lisensi K3 / dll.')
                            ->maxLength(255),
                        TextInput::make('license_number')
                            ->label(fn () => __('No Lisensi'))
                            ->maxLength(255),
                        DatePicker::make('license_issued_at')
                            ->label(fn () => __('Masa Berlaku Lisensi — Dari')),
                        DatePicker::make('license_expires_at')
                            ->label(fn () => __('Masa Berlaku Lisensi — Berakhir'))
                            ->afterOrEqual('license_issued_at'),
                        DatePicker::make('renewed_from_at')
                            ->label(fn () => __('Masa Berlaku Setelah — Dari')),
                        DatePicker::make('renewed_until_at')
                            ->label(fn () => __('Masa Berlaku Setelah — Berakhir'))
                            ->afterOrEqual('renewed_from_at'),
                        Select::make('previous_id')
                            ->label(fn () => __('Perpanjangan Dari Sertifikat'))
                            ->options(fn (?Certificate $record) => Certificate::with('karyawan.user')
                                ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
                                ->latest('id')
                                ->get()
                                ->mapWithKeys(fn (Certificate $c) => [
                                    $c->id => $c->displayEmployeeName().' - '.$c->certification_type.($c->certificate_number ? " ({$c->certificate_number})" : ''),
                                ]))
                            ->searchable()
                            ->preload()
                            ->native(false),
                        Toggle::make('is_renewed')
                            ->label(fn () => __('Sudah Diperpanjang (Nonaktif dari Pengingat)'))
                            ->default(false),
                        FileUpload::make('file_path')
                            ->label(fn () => __('Lampiran Sertifikat / Lisensi'))
                            ->helperText(fn () => __('Bisa mengunggah lebih dari 1 berkas (PDF, JPG, PNG, maks. 10 MB per berkas).'))
                            ->disk('public')
                            ->directory('certificates')
                            ->multiple()
                            ->reorderable()
                            ->appendFiles()
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                            ->maxSize(10240)
                            ->downloadable()
                            ->openable()
                            ->columnSpanFull(),
                        Textarea::make('renewal_notes')
                            ->label(fn () => __('Catatan Perpanjangan'))
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
