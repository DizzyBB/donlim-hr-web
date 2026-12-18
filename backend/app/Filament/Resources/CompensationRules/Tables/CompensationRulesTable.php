<?php

namespace App\Filament\Resources\CompensationRules\Tables;

use App\Models\CompensationRule;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class CompensationRulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('trainingAgreement.karyawan.user'))
            ->columns([
                TextColumn::make('no')
                    ->label('No')
                    ->rowIndex(),
                TextColumn::make('employee_name')
                    ->label(fn () => __('Nama'))
                    ->state(fn (CompensationRule $record): string => $record->trainingAgreement?->employee_name
                        ?: ($record->trainingAgreement?->karyawan?->user?->name ?? '-'))
                    ->weight('bold')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('trainingAgreement', fn (Builder $taq) => $taq
                        ->where('employee_name', 'like', "%{$search}%")
                        ->orWhereHas('karyawan.user', fn (Builder $uq) => $uq->where('name', 'like', "%{$search}%")))),
                TextColumn::make('employee_nik')
                    ->label('NIK')
                    ->state(fn (CompensationRule $record): string => $record->trainingAgreement?->employee_nik
                        ?: ($record->trainingAgreement?->karyawan?->nik ?? '-'))
                    ->fontFamily('mono')
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('trainingAgreement', fn (Builder $taq) => $taq
                        ->where('employee_nik', 'like', "%{$search}%")
                        ->orWhereHas('karyawan', fn (Builder $kq) => $kq->where('nik', 'like', "%{$search}%")))),
                TextColumn::make('training_info')
                    ->label(fn () => __('Perjanjian & Pelatihan'))
                    ->state(fn (CompensationRule $record): string => $record->trainingAgreement?->training_title ?? '-')
                    ->description(fn (CompensationRule $record): ?string => $record->trainingAgreement?->agreement_number)
                    ->wrap()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('trainingAgreement', fn (Builder $taq) => $taq
                        ->where('training_title', 'like', "%{$search}%")
                        ->orWhere('agreement_number', 'like', "%{$search}%"))),
                TextColumn::make('training_cost')
                    ->label(fn () => __('Biaya Pelatihan'))
                    ->state(fn (CompensationRule $record) => $record->trainingAgreement?->training_cost)
                    ->money('IDR', decimalPlaces: 0, locale: 'id')
                    ->placeholder('-'),
                TextColumn::make('persen_kompensasi')
                    ->label(fn () => __('% Kompensasi'))
                    ->suffix('%')
                    ->placeholder('-'),
                TextColumn::make('jumlah_kompensasi')
                    ->label(fn () => __('Jumlah kompensasi'))
                    ->money('IDR', decimalPlaces: 0, locale: 'id')
                    ->placeholder('-'),
                TextColumn::make('status_pembayaran_kompensasi')
                    ->label(fn () => __('Status Pembayaran Kompensasi'))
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
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('alasan_resign')
                    ->label(fn () => __('Alasan Resign'))
                    ->wrap()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('bukti_pembayaran_path')
                    ->label(fn () => __('Bukti Pembayaran'))
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? __('Lihat') : '-')
                    ->url(fn (CompensationRule $record): ?string => filled($record->bukti_pembayaran_path) ? Storage::disk('public')->url($record->bukti_pembayaran_path) : null)
                    ->openUrlInNewTab()
                    ->color('info')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('surat_pemberitahuan_path')
                    ->label(fn () => __('Surat Pemberitahuan Pembayaran Kompensasi'))
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? __('Lihat') : '-')
                    ->url(fn (CompensationRule $record): ?string => filled($record->surat_pemberitahuan_path) ? Storage::disk('public')->url($record->surat_pemberitahuan_path) : null)
                    ->openUrlInNewTab()
                    ->color('info')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status_pembayaran_kompensasi')
                    ->label(fn () => __('Status Pembayaran Kompensasi'))
                    ->options([
                        'Belum Dibayar' => __('Belum Dibayar'),
                        'Cicilan' => __('Cicilan'),
                        'Lunas' => __('Lunas'),
                        'Tidak Ada' => __('Tidak Ada'),
                    ]),
                SelectFilter::make('cara_pembayaran')
                    ->label(fn () => __('Cara Pembayaran'))
                    ->options(fn () => CompensationRule::query()
                        ->whereNotNull('cara_pembayaran')
                        ->where('cara_pembayaran', '!=', '')
                        ->distinct()
                        ->orderBy('cara_pembayaran')
                        ->pluck('cara_pembayaran', 'cara_pembayaran')
                        ->all()),
            ])
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
                Action::make('viewBukti')
                    ->label(__('Bukti'))
                    ->icon('heroicon-o-document-text')
                    ->color('info')
                    ->visible(fn (CompensationRule $record): bool => filled($record->bukti_pembayaran_path))
                    ->url(fn (CompensationRule $record): string => Storage::disk('public')->url((string) $record->bukti_pembayaran_path))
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
