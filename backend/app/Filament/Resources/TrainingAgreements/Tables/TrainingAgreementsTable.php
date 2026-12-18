<?php

namespace App\Filament\Resources\TrainingAgreements\Tables;

use App\Models\TrainingAgreement;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class TrainingAgreementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['karyawan.user', 'latestCompensation']))
            ->columns([
                TextColumn::make('no')
                    ->label('No')
                    ->rowIndex(),
                TextColumn::make('agreement_number')
                    ->label(fn () => __('No Perjanjian Pelatihan'))
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('employee_name')
                    ->label(fn () => __('Nama'))
                    ->state(fn (TrainingAgreement $record): string => $record->employee_name ?: ($record->karyawan?->user?->name ?? '-'))
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('employee_nik')
                    ->label(fn () => __('No Karyawan'))
                    ->state(fn (TrainingAgreement $record): string => $record->employee_nik ?: ($record->karyawan?->nik ?? '-'))
                    ->fontFamily('mono')
                    ->searchable(),
                TextColumn::make('departemen')
                    ->label(fn () => __('Departemen'))
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('posisi')
                    ->label(fn () => __('Posisi'))
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('training_title')
                    ->label(fn () => __('Pelatihan yang diikuti'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('tanggal_pelatihan')
                    ->label(fn () => __('Tanggal Pelatihan'))
                    ->date('d M Y')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('training_cost')
                    ->label(fn () => __('Biaya Pelatihan'))
                    ->money('IDR', decimalPlaces: 0, locale: 'id')
                    ->sortable(),
                TextColumn::make('lama_kontrak')
                    ->label(fn () => __('Lama Kontrak'))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('start_date')
                    ->label(fn () => __('Kontrak Awal'))
                    ->date('d M Y')
                    ->placeholder('-'),
                TextColumn::make('end_date')
                    ->label(fn () => __('Kontrak Akhir'))
                    ->date('d M Y')
                    ->placeholder('-'),
                TextColumn::make('tanggal_resign')
                    ->label(fn () => __('Tanggal Resign'))
                    ->date('d M Y')
                    ->placeholder('-'),
                TextColumn::make('lama_kontrak_berjalan')
                    ->label(fn () => __('Lama kontrak berjalan'))
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('persen_kompensasi')
                    ->label(fn () => __('% Kompensasi'))
                    ->state(fn (TrainingAgreement $record) => $record->latestCompensation?->persen_kompensasi ?? $record->persen_kompensasi)
                    ->suffix('%')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('jumlah_kompensasi')
                    ->label(fn () => __('Jumlah kompensasi'))
                    ->state(fn (TrainingAgreement $record) => $record->latestCompensation?->jumlah_kompensasi ?? $record->jumlah_kompensasi)
                    ->money('IDR', decimalPlaces: 0, locale: 'id')
                    ->placeholder('-'),
                TextColumn::make('status_pembayaran_kompensasi')
                    ->label(fn () => __('Status Pembayaran Kompensasi'))
                    ->state(fn (TrainingAgreement $record) => $record->latestCompensation?->status_pembayaran_kompensasi ?? $record->status_pembayaran_kompensasi)
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Lunas' => 'success',
                        'Cicilan' => 'warning',
                        'Belum Dibayar' => 'danger',
                        default => 'gray',
                    })
                    ->placeholder('-'),
                TextColumn::make('cara_pembayaran')
                    ->label(fn () => __('Cara Pembayaran'))
                    ->state(fn (TrainingAgreement $record) => $record->latestCompensation?->cara_pembayaran ?? $record->cara_pembayaran)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('alasan_resign')
                    ->label(fn () => __('Alasan Resign'))
                    ->state(fn (TrainingAgreement $record) => $record->latestCompensation?->alasan_resign ?? $record->alasan_resign)
                    ->wrap()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('bukti_pembayaran_path')
                    ->label(fn () => __('Bukti Pembayaran'))
                    ->state(fn (TrainingAgreement $record) => $record->latestCompensation?->bukti_pembayaran_path ?? $record->bukti_pembayaran_path)
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? __('Lihat') : '-')
                    ->url(function (TrainingAgreement $record): ?string {
                        $path = $record->latestCompensation?->bukti_pembayaran_path ?? $record->bukti_pembayaran_path;

                        return filled($path) ? Storage::disk('public')->url($path) : null;
                    })
                    ->openUrlInNewTab()
                    ->color('info')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('surat_pemberitahuan_path')
                    ->label(fn () => __('Surat Pemberitahuan Pembayaran Kompensasi'))
                    ->state(fn (TrainingAgreement $record) => $record->latestCompensation?->surat_pemberitahuan_path ?? $record->surat_pemberitahuan_path)
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? __('Lihat') : '-')
                    ->url(function (TrainingAgreement $record): ?string {
                        $path = $record->latestCompensation?->surat_pemberitahuan_path ?? $record->surat_pemberitahuan_path;

                        return filled($path) ? Storage::disk('public')->url($path) : null;
                    })
                    ->openUrlInNewTab()
                    ->color('info')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('departemen')
                    ->label(fn () => __('Departemen'))
                    ->options(fn () => TrainingAgreement::query()
                        ->whereNotNull('departemen')
                        ->where('departemen', '!=', '')
                        ->distinct()
                        ->orderBy('departemen')
                        ->pluck('departemen', 'departemen')
                        ->all()),
                SelectFilter::make('status_pembayaran_kompensasi')
                    ->label(fn () => __('Status Pembayaran Kompensasi'))
                    ->options([
                        'Belum Dibayar' => __('Belum Dibayar'),
                        'Cicilan' => __('Cicilan'),
                        'Lunas' => __('Lunas'),
                        'Tidak Ada' => __('Tidak Ada'),
                    ]),
                TernaryFilter::make('resign')
                    ->label(fn () => __('Status Resign'))
                    ->placeholder(__('Semua'))
                    ->trueLabel(__('Sudah Resign'))
                    ->falseLabel(__('Belum Resign'))
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('tanggal_resign'),
                        false: fn (Builder $query) => $query->whereNull('tanggal_resign'),
                    ),
            ])
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
                Action::make('viewBukti')
                    ->label(__('Bukti'))
                    ->icon('heroicon-o-document-text')
                    ->color('info')
                    ->visible(fn (TrainingAgreement $record): bool => filled($record->latestCompensation?->bukti_pembayaran_path ?? $record->bukti_pembayaran_path))
                    ->url(fn (TrainingAgreement $record): string => Storage::disk('public')->url((string) ($record->latestCompensation?->bukti_pembayaran_path ?? $record->bukti_pembayaran_path)))
                    ->openUrlInNewTab(),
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
