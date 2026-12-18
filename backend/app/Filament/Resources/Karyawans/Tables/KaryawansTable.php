<?php

namespace App\Filament\Resources\Karyawans\Tables;

use App\Models\Blacklist;
use App\Models\HasilUjian;
use App\Models\Karyawan;
use App\Models\Role;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class KaryawansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nik')
                    ->label('NIK')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label(fn () => __('Nama Lengkap'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.email')
                    ->label(fn () => __('Email'))
                    ->searchable(),
                TextColumn::make('posisi')
                    ->label(fn () => __('Posisi'))
                    ->searchable(),
                TextColumn::make('departemen.nama')
                    ->label(fn () => __('Departemen'))
                    ->searchable()
                    ->sortable()
                    ->badge(),
                TextColumn::make('role')
                    ->label(fn () => __('Hak Akses'))
                    ->badge()
                    ->color(fn (?string $state): string => match (strtolower((string) $state)) {
                        'super admin', 'administrator' => 'danger',
                        'karyawan' => 'info',
                        default => 'warning',
                    }),
                TextColumn::make('blacklist_status')
                    ->label(__('Blacklist'))
                    ->badge()
                    ->getStateUsing(fn (Karyawan $record): string => Blacklist::findActiveForKaryawan($record) ? __('Blacklist') : __('Normal'))
                    ->color(fn (string $state): string => $state === __('Blacklist') ? 'danger' : 'success'),
                TextColumn::make('created_at')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label(fn () => __('Hak Akses'))
                    ->options(fn () => Role::orderBy('name')->pluck('name', 'name')->all()),
                SelectFilter::make('departemen_id')
                    ->label('Departemen')
                    ->relationship('departemen', 'nama'),
            ])
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
                Action::make('blacklist')
                    ->label(__('Blacklist'))
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (Karyawan $record): bool => (auth()->user()?->can('create_blacklists') ?? false) && Blacklist::findActiveForKaryawan($record) === null)
                    ->modalHeading(fn (Karyawan $record): string => __('Masukkan Karyawan ke Blacklist: :name', ['name' => $record->nama ?? $record->nik]))
                    ->form([
                        Select::make('kategori')
                            ->label(__('Kategori Alasan'))
                            ->options(Blacklist::kategoriOptions())
                            ->default('pelanggaran_disiplin')
                            ->native(false)
                            ->required(),
                        Select::make('tipe')
                            ->label(__('Tipe Blacklist'))
                            ->options(Blacklist::tipeOptions())
                            ->default(Blacklist::TIPE_PERMANEN)
                            ->native(false)
                            ->live()
                            ->required(),
                        DatePicker::make('berlaku_sampai')
                            ->label(__('Berlaku Sampai'))
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->visible(fn (Get $get): bool => $get('tipe') === Blacklist::TIPE_SEMENTARA)
                            ->required(fn (Get $get): bool => $get('tipe') === Blacklist::TIPE_SEMENTARA),
                        Textarea::make('alasan')
                            ->label(__('Alasan & Kronologi'))
                            ->rows(3)
                            ->required()
                            ->placeholder(__('Misal: PHK karena pelanggaran berat / resign tidak prosedural...')),
                    ])
                    ->action(function (Karyawan $record, array $data): void {
                        Blacklist::create([
                            'nik' => $record->nik,
                            'nama' => $record->nama ?: ($record->nik ?? 'Karyawan'),
                            'email' => $record->email,
                            'sumber' => Blacklist::SUMBER_KARYAWAN,
                            'karyawan_id' => $record->id,
                            'posisi_terakhir' => $record->posisi,
                            'departemen_terakhir' => $record->departemen?->nama,
                            'kategori' => $data['kategori'],
                            'tipe' => $data['tipe'],
                            'berlaku_sampai' => $data['tipe'] === Blacklist::TIPE_SEMENTARA ? ($data['berlaku_sampai'] ?? null) : null,
                            'alasan' => $data['alasan'],
                            'status' => Blacklist::STATUS_AKTIF,
                            'dibuat_oleh' => auth()->id(),
                        ]);

                        Notification::make()
                            ->title('Karyawan dimasukkan ke Blacklist')
                            ->body(($record->nama ?? $record->nik).' telah dicatat di daftar hitam dan diblokir untuk rekrutmen ulang.')
                            ->danger()
                            ->send();
                    }),
                Action::make('cabutBlacklist')
                    ->label(__('Cabut Blacklist'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Karyawan $record): bool => (auth()->user()?->can('edit_blacklists') ?? false) && Blacklist::findActiveForKaryawan($record) !== null)
                    ->modalHeading(fn (Karyawan $record): string => __('Cabut Blacklist: :name', ['name' => $record->nama ?? $record->nik]))
                    ->form([
                        Textarea::make('alasan_pencabutan')
                            ->label(__('Alasan Pencabutan'))
                            ->rows(3)
                            ->required(),
                    ])
                    ->action(function (Karyawan $record, array $data): void {
                        $active = Blacklist::findActiveForKaryawan($record);
                        if ($active) {
                            $active->update([
                                'status' => Blacklist::STATUS_DICABUT,
                                'dicabut_oleh' => auth()->id(),
                                'dicabut_pada' => now(),
                                'alasan_pencabutan' => $data['alasan_pencabutan'],
                            ]);
                        }

                        Notification::make()
                            ->title('Blacklist karyawan dicabut')
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make()
                    ->before(function ($record, $action) {
                        if (HasilUjian::where('karyawan_id', $record->id)->exists()) {
                            Notification::make()
                                ->title('Gagal Menghapus')
                                ->body("Karyawan {$record->nama} tidak dapat dihapus karena memiliki riwayat ujian.")
                                ->danger()
                                ->send();
                            $action->halt();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
