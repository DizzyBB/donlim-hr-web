<?php

namespace App\Filament\Resources\Karyawans\Schemas;

use App\Models\Karyawan;
use App\Models\Posisi;
use App\Models\Role;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Hash;

class KaryawanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Akun Pengguna'))
                    ->icon('heroicon-o-link')
                    ->schema([
                        Select::make('user_id')
                            ->label(fn () => __('Akun User'))
                            ->relationship('user', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                TextInput::make('name')
                                    ->label(fn () => __('Nama Lengkap'))
                                    ->required(),
                                TextInput::make('email')
                                    ->label(fn () => __('Email'))
                                    ->email()
                                    ->unique('users', 'email')
                                    ->required(),
                                TextInput::make('password')
                                    ->label(fn () => __('Kata Sandi'))
                                    ->password()
                                    ->revealable()
                                    ->default('password123')
                                    ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                                    ->required(),
                            ])
                            ->columnSpanFull(),
                    ]),

                Section::make(fn () => __('Data Karyawan'))
                    ->icon('heroicon-o-identification')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nik')
                            ->label('NIK')
                            ->required()
                            ->unique(ignoreRecord: true),
                        Select::make('role')
                            ->label(fn () => __('Hak Akses'))
                            ->options(function (?Karyawan $record): array {
                                $options = Role::orderBy('name')->pluck('name', 'name')->all();
                                if ($record?->role && ! isset($options[$record->role])) {
                                    $options[$record->role] = $record->role;
                                }

                                return $options ?: ['Karyawan' => 'Karyawan'];
                            })
                            ->default('Karyawan')
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->required(),
                        Select::make('posisi')
                            ->label(fn () => __('Posisi'))
                            ->options(function (?Karyawan $record): array {
                                $options = Posisi::orderBy('nama')->pluck('nama', 'nama')->all();
                                if ($record?->posisi && ! isset($options[$record->posisi])) {
                                    $options[$record->posisi] = $record->posisi;
                                }

                                return $options;
                            })
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->createOptionForm([
                                TextInput::make('nama')
                                    ->label(fn () => __('Nama Posisi'))
                                    ->required(),
                            ])
                            ->createOptionUsing(function (array $data): string {
                                $posisi = Posisi::firstOrCreate(['nama' => $data['nama']]);

                                return $posisi->nama;
                            }),
                        Select::make('departemen_id')
                            ->label(fn () => __('Departemen'))
                            ->relationship('departemen', 'nama')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('nama')
                                    ->label(fn () => __('Nama Departemen'))
                                    ->required(),
                            ]),
                    ]),
            ]);
    }
}
