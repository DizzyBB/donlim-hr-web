<?php

namespace App\Filament\Resources\UjianTokens\Tables;

use App\Models\UjianToken;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UjianTokensTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('token')
                    ->label(fn () => __('Kode Token'))
                    ->badge()
                    ->color(fn (UjianToken $record): string => $record->isPsikotesToken() ? 'info' : 'warning')
                    ->copyable()
                    ->copyMessage('Kode token berhasil disalin!')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('jenis_paket')
                    ->label(fn () => __('Jenis'))
                    ->badge()
                    ->state(fn (UjianToken $record): string => $record->isPsikotesToken() ? __('Psikotes') : __('Daftar Ujian'))
                    ->color(fn (UjianToken $record): string => $record->isPsikotesToken() ? 'info' : 'warning'),

                TextColumn::make('paket_terkait')
                    ->label(fn () => __('Nama Paket'))
                    ->state(fn (UjianToken $record): string => $record->psikotes?->nama_ujian ?? $record->ujian?->nama_ujian ?? '-')
                    ->searchable(query: function ($query, string $search) {
                        return $query->where(function ($q) use ($search): void {
                            $q->whereHas('ujian', fn ($uq) => $uq->where('nama_ujian', 'like', "%{$search}%"))
                                ->orWhereHas('psikotes', fn ($pq) => $pq->where('nama_ujian', 'like', "%{$search}%"));
                        });
                    })
                    ->weight('bold')
                    ->description(function (UjianToken $record): string {
                        if ($record->psikotes) {
                            $durasi = ($record->psikotes->durasi_menit ?? 60).' '.__('menit');
                            $format = $record->psikotes->tipe_ujian === 'kraepelin' ? 'Kraepelin' : 'Standar';

                            return "Psikotes ({$format}) · {$durasi}";
                        }
                        if (! $record->ujian) {
                            return __('Paket telah dihapus');
                        }
                        $kategori = $record->ujian->jenis === 'karyawan_baru' ? __('Semua Karyawan Baru') : __('Perorangan');
                        $durasi = ($record->ujian->durasi_menit ?? 60).' '.__('menit');

                        return "Ujian · {$kategori} · {$durasi}";
                    }),

                TextColumn::make('keterangan')
                    ->label(fn () => __('Keterangan / Sesi'))
                    ->placeholder('-')
                    ->searchable()
                    ->limit(40),

                TextColumn::make('status')
                    ->label(fn () => __('Status'))
                    ->state(fn (UjianToken $record): string => __($record->status_label))
                    ->badge()
                    ->color(fn (UjianToken $record): string => $record->status_color),

                TextColumn::make('penggunaan')
                    ->label(fn () => __('Penggunaan Kuota'))
                    ->state(function (UjianToken $record): string {
                        $kuota = $record->kuota_penggunaan ? $record->kuota_penggunaan.' '.__('Peserta') : '∞ ('.__('Tanpa batas').')';

                        return "{$record->jumlah_digunakan} / {$kuota}";
                    })
                    ->badge()
                    ->color(fn (UjianToken $record): string => ($record->kuota_penggunaan && $record->jumlah_digunakan >= $record->kuota_penggunaan) ? 'danger' : 'info'),

                IconColumn::make('is_active')
                    ->label(fn () => __('Aktif'))
                    ->boolean()
                    ->sortable(),

                TextColumn::make('masa_berlaku')
                    ->label(fn () => __('Masa Berlaku'))
                    ->state(function (UjianToken $record): string {
                        if (! $record->masa_berlaku_mulai && ! $record->masa_berlaku_selesai) {
                            return __('Mengikuti Jadwal Paket');
                        }
                        $mulai = $record->masa_berlaku_mulai ? $record->masa_berlaku_mulai->format('d/m/y H:i') : __('Sekarang');
                        $selesai = $record->masa_berlaku_selesai ? $record->masa_berlaku_selesai->format('d/m/y H:i') : __('Tanpa Batas');

                        return "{$mulai} ".__('s/d')." {$selesai}";
                    })
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label(fn () => __('Dibuat'))
                    ->dateTime('d M Y, H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('psikotes_id')
                    ->label(fn () => __('Filter Psikotes'))
                    ->relationship('psikotes', 'nama_ujian')
                    ->searchable()
                    ->preload()
                    ->visible(fn (): bool => auth()->user()?->can('view_psikotes_tokens') ?? false),

                SelectFilter::make('ujian_id')
                    ->label(fn () => __('Filter Daftar Ujian'))
                    ->relationship('ujian', 'nama_ujian')
                    ->searchable()
                    ->preload()
                    ->visible(fn (): bool => auth()->user()?->can('view_ujian_tokens') ?? false),

                SelectFilter::make('is_active')
                    ->label(fn () => __('Status Aktif'))
                    ->options([
                        '1' => __('Aktif'),
                        '0' => __('Nonaktif'),
                    ]),
            ])
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
                Action::make('regenerate')
                    ->label(fn () => __('Generate Ulang'))
                    ->icon('heroicon-m-arrow-path')
                    ->color('warning')
                    ->visible(fn (UjianToken $record): bool => auth()->user()?->can('update', $record) ?? false)
                    ->requiresConfirmation()
                    ->modalHeading(fn () => __('Generate Kode Token Baru'))
                    ->modalDescription(fn (UjianToken $record): string => "Ganti kode token '{$record->token}' dengan kode acak baru? Kode lama tidak akan berlaku lagi.")
                    ->action(function (UjianToken $record): void {
                        $newToken = UjianToken::generateCode($record->isPsikotesToken() ? 'psikotes' : 'ujian');
                        $record->update(['token' => $newToken]);

                        $paketName = $record->psikotes?->nama_ujian ?? $record->ujian?->nama_ujian ?? '-';

                        Notification::make()
                            ->title('Token Berhasil Diperbarui')
                            ->body("Kode token baru untuk {$paketName}: {$newToken}")
                            ->success()
                            ->send();
                    }),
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
