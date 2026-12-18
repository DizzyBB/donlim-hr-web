<?php

namespace App\Filament\Resources\Ujians\Tables;

use App\Models\Ujian;
use App\Models\UjianToken;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class UjiansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_ujian')
                    ->label(fn () => __('Nama Ujian'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('tipe_ujian')
                    ->label(fn () => __('Format'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === Ujian::TIPE_KRAEPELIN ? 'Kraepelin' : 'Standar')
                    ->color(fn (?string $state): string => $state === Ujian::TIPE_KRAEPELIN ? 'primary' : 'gray')
                    ->sortable(),
                TextColumn::make('token')
                    ->label(fn () => __('Token'))
                    ->state(fn (Ujian $record): string => $record->latestToken?->token ?? '-')
                    ->copyable(fn (string $state): bool => $state !== '-')
                    ->copyMessage(fn () => __('Token disalin!'))
                    ->badge(fn (string $state): bool => $state !== '-')
                    ->color('warning')
                    ->description(function (Ujian $record): ?string {
                        $count = $record->tokens()->count();
                        if ($count <= 1) {
                            return null;
                        }

                        return __('+ :count token lainnya', ['count' => $count - 1]);
                    })
                    ->placeholder('-'),
                TextColumn::make('jenis')
                    ->label(fn () => __('Kategori'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'karyawan_baru' => __('Semua Karyawan Baru'),
                        'departemen' => __('Per Departemen'),
                        'perorangan' => __('Perorangan'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'karyawan_baru' => 'success',
                        'departemen' => 'warning',
                        'perorangan' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('peserta')
                    ->label(fn () => __('Target Peserta'))
                    ->state(fn (Ujian $record): string => match ($record->jenis) {
                        'perorangan' => $record->karyawan?->nama ?? 'Karyawan dihapus',
                        'departemen' => $record->departemen?->nama ?? 'Departemen dihapus',
                        default => __('Semua Karyawan Baru'),
                    }),
                TextColumn::make('departemen.nama')
                    ->label(fn () => __('Departemen'))
                    ->badge()
                    ->color('gray')
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('durasi_menit')
                    ->label(fn () => __('Durasi'))
                    ->numeric()
                    ->suffix(fn () => ' '.__('menit'))
                    ->sortable(),
                TextColumn::make('soal_count')
                    ->label(fn () => __('Jumlah Soal'))
                    ->counts('soal')
                    ->formatStateUsing(function (mixed $state, Ujian $record): string {
                        if ($record->tipe_ujian === Ujian::TIPE_KRAEPELIN) {
                            $cols = (int) ($record->kraepelin_config['jumlah_kolom'] ?? 40);
                            $rows = (int) ($record->kraepelin_config['angka_per_kolom'] ?? 25);

                            return "{$cols} Kolom × {$rows}";
                        }

                        return (string) $state;
                    })
                    ->badge()
                    ->color('primary'),
                TextColumn::make('total_bobot')
                    ->label(fn () => __('Total Bobot'))
                    ->state(fn (Ujian $record): string => $record->tipe_ujian === Ujian::TIPE_KRAEPELIN
                        ? 'Otomatis'
                        : round((float) $record->soalUjian()->sum('bobot'), 1).' '.__('Poin'))
                    ->badge()
                    ->color(fn (Ujian $record): string => $record->tipe_ujian === Ujian::TIPE_KRAEPELIN
                        ? 'info'
                        : ((round((float) $record->soalUjian()->sum('bobot'), 1) == 100) ? 'success' : 'warning')),
                TextColumn::make('created_at')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('jenis')
                    ->options([
                        'karyawan_baru' => __('Semua Karyawan Baru'),
                        'departemen' => __('Per Departemen'),
                        'perorangan' => __('Perorangan'),
                    ]),
                SelectFilter::make('departemen_id')
                    ->label(fn () => __('Departemen'))
                    ->relationship('departemen', 'nama'),
            ])
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
                Action::make('kelolaToken')
                    ->label(fn () => __('Daftar Token'))
                    ->icon('heroicon-m-key')
                    ->color('info')
                    ->modalHeading(fn (Ujian $record) => __('Token Ujian: :ujian', ['ujian' => $record->nama_ujian]))
                    ->modalDescription(fn (Ujian $record) => __('Daftar seluruh kode token akses untuk ujian ini.'))
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn (Action $action) => $action->label(__('Tutup'))->color('gray'))
                    ->modalContent(fn (Ujian $record) => view('filament.modals.ujian-token-modal', [
                        'ujian' => $record,
                        'tokens' => $record->tokens()->latest()->get(),
                    ])),
                Action::make('generateToken')
                    ->label(fn () => __('Generate Token'))
                    ->icon('heroicon-m-arrow-path')
                    ->color('warning')
                    ->visible(fn (Ujian $record): bool => in_array($record->jenis, ['karyawan_baru', 'departemen'], true))
                    ->requiresConfirmation()
                    ->modalHeading(fn () => __('Generate Token Ujian'))
                    ->modalDescription(fn (Ujian $record): string => __('Buat kode token acak baru untuk :ujian?', ['ujian' => $record->nama_ujian]))
                    ->action(function (Ujian $record): void {
                        $newToken = strtoupper(Str::random(6));

                        UjianToken::create([
                            'ujian_id' => $record->id,
                            'token' => $newToken,
                            'keterangan' => __('Token Generate Cepat'),
                            'is_active' => true,
                        ]);

                        Notification::make()
                            ->title(__('Token Berhasil Dibuat'))
                            ->body(__('Token baru untuk :ujian: :token', ['ujian' => $record->nama_ujian, 'token' => $newToken]))
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (Ujian $record, $action) {
                        $jumlahHasil = $record->hasilUjian()->count();
                        if ($jumlahHasil > 0) {
                            Notification::make()
                                ->title(__('Gagal Menghapus'))
                                ->body(__('Ujian tidak bisa dihapus karena sudah ada hasil pengerjaan/penilaian yang terekam.'))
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
