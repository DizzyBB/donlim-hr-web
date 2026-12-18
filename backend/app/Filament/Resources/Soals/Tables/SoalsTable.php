<?php

namespace App\Filament\Resources\Soals\Tables;

use App\Models\Soal;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SoalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('pertanyaan')
                    ->label(fn () => __('Pertanyaan'))
                    ->searchable()
                    ->limit(60)
                    ->tooltip(fn (Soal $record): string => $record->pertanyaan),
                TextColumn::make('tipe')
                    ->label(fn () => __('Tipe'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pg' => __('Pilihan Ganda'),
                        'pg_kompleks' => __('Pilihan Ganda Jawaban Ganda'),
                        'bs' => __('Benar / Salah'),
                        'ur' => __('Uraian'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pg' => 'primary',
                        'pg_kompleks' => 'success',
                        'bs' => 'info',
                        'ur' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('kategori')
                    ->label(fn () => __('Kategori'))
                    ->badge()
                    ->searchable(),
                TextColumn::make('departemen.nama')
                    ->label(fn () => __('Departemen'))
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('posisi')
                    ->label(fn () => __('Posisi'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('kunci')
                    ->label(fn () => __('Kunci Jawaban'))
                    ->state(function (Soal $record): string {
                        if ($record->tipe === 'pg') {
                            $idx = $record->jawaban_index;
                            $opsi = $record->opsi ?? [];
                            $letter = chr(65 + (int) $idx);
                            $text = $opsi[$idx] ?? '';
                            return "{$letter}. {$text}";
                        }
                        if ($record->tipe === 'pg_kompleks') {
                            $indices = json_decode($record->kunci ?? '[]', true) ?: [];
                            $letters = [];
                            foreach ($indices as $idx) {
                                $letters[] = chr(65 + (int) $idx);
                            }
                            return !empty($letters) ? implode(', ', $letters) : '-';
                        }
                        if ($record->tipe === 'bs') {
                            return ucfirst($record->jawaban_singkat ?? '-');
                        }
                        return $record->kunci ? \Illuminate\Support\Str::limit($record->kunci, 30) : '-';
                    })
                    ->limit(35),
                TextColumn::make('created_at')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('tipe')
                    ->options([
                        'pg' => __('Pilihan Ganda'),
                        'pg_kompleks' => __('Pilihan Ganda Jawaban Ganda'),
                        'bs' => __('Benar / Salah'),
                        'ur' => __('Uraian'),
                    ]),
                SelectFilter::make('kategori')
                    ->options(fn () => Soal::whereNotNull('kategori')->distinct()->pluck('kategori', 'kategori')->toArray()),
            ])
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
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
