<?php

namespace App\Filament\Resources\HasilUjians\Tables;

use App\Models\HasilUjian;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class HasilUjiansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('peserta')
                    ->label(fn () => __('Peserta'))
                    ->state(fn (HasilUjian $record): string => $record->nama_peserta_tampil)
                    ->description(function (HasilUjian $record): string {
                        if ($record->karyawan?->nik) {
                            return __('NIK: :nik', ['nik' => $record->karyawan->nik]);
                        }
                        if ($record->lamaran) {
                            $ref = $record->lamaran->kode_registrasi ?: __('NIK: :nik', ['nik' => $record->lamaran->nik]);

                            return __('Pelamar') . ' • ' . $ref;
                        }

                        return $record->token_ujian
                            ? __('Token: :token', ['token' => $record->token_ujian])
                            : __('Pelamar Baru');
                    })
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search): void {
                            $q->where('nama_peserta', 'like', "%{$search}%")
                                ->orWhere('token_ujian', 'like', "%{$search}%")
                                ->orWhereHas('karyawan', fn (Builder $kq) => $kq
                                    ->where('nik', 'like', "%{$search}%")
                                    ->orWhereHas('user', fn (Builder $uq) => $uq->where('name', 'like', "%{$search}%")))
                                ->orWhereHas('lamaran', fn (Builder $lq) => $lq
                                    ->where('nama_lengkap', 'like', "%{$search}%")
                                    ->orWhere('nik', 'like', "%{$search}%")
                                    ->orWhere('kode_registrasi', 'like', "%{$search}%"));
                        });
                    }),
                TextColumn::make('ujian.nama_ujian')
                    ->label(fn () => __('Nama Ujian'))
                    ->description(fn (HasilUjian $record): string => $record->ujian?->tipe_ujian === 'kraepelin'
                        ? __('Kraepelin (Tes Koran)')
                        : __('Soal CBT'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
                    ->label(fn () => __('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'berlangsung' => __('Sedang Berlangsung'),
                        'belum_dinilai' => __('Perlu Dinilai'),
                        'selesai_dinilai' => __('Selesai'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'berlangsung' => 'warning',
                        'belum_dinilai' => 'danger',
                        'selesai_dinilai' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('nilai_total')
                    ->label(fn () => __('Nilai Akhir'))
                    ->numeric(decimalPlaces: 1)
                    ->badge()
                    ->color(fn (float $state): string => $state >= 75 ? 'success' : ($state >= 60 ? 'warning' : 'danger'))
                    ->description(function (HasilUjian $record): ?string {
                        if ($record->ujian?->tipe_ujian === 'kraepelin' && is_array($record->kraepelin_summary)) {
                            $benar = (int) ($record->kraepelin_summary['total_benar'] ?? 0);
                            $dijawab = (int) ($record->kraepelin_summary['total_dijawab'] ?? 0);

                            return __('Benar: :benar/:dijawab', ['benar' => $benar, 'dijawab' => $dijawab]);
                        }

                        return null;
                    })
                    ->sortable(),
                TextColumn::make('nilai_pilihan_ganda')
                    ->label(fn () => __('Skor PG'))
                    ->formatStateUsing(fn ($state, HasilUjian $record): string => $record->ujian?->tipe_ujian === 'kraepelin'
                        ? '-'
                        : number_format((float) $state, 1))
                    ->toggleable(),
                TextColumn::make('nilai_manual')
                    ->label(fn () => __('Skor Uraian'))
                    ->formatStateUsing(fn ($state, HasilUjian $record): string => $record->ujian?->tipe_ujian === 'kraepelin'
                        ? '-'
                        : number_format((float) $state, 1))
                    ->toggleable(),
                TextColumn::make('waktu_selesai')
                    ->label(fn () => __('Waktu Selesai'))
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('waktu_selesai', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(fn () => __('Status'))
                    ->options([
                        'belum_dinilai' => __('Perlu Dinilai'),
                        'selesai_dinilai' => __('Selesai Dinilai'),
                        'berlangsung' => __('Sedang Berlangsung'),
                    ]),
                SelectFilter::make('ujian_id')
                    ->label(fn () => __('Nama Ujian'))
                    ->relationship('ujian', 'nama_ujian')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('kategori_peserta')
                    ->label(fn () => __('Kategori Peserta'))
                    ->options([
                        'karyawan' => __('Karyawan'),
                        'pelamar' => __('Pelamar / Kandidat'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;
                        if ($value === 'karyawan') {
                            return $query->whereNotNull('karyawan_id');
                        }
                        if ($value === 'pelamar') {
                            return $query->whereNull('karyawan_id');
                        }

                        return $query;
                    }),
            ])
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
                Action::make('downloadPdf')
                    ->label(fn () => __('Download PDF'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->url(fn (HasilUjian $record): string => route('admin.hasil-ujians.pdf', $record))
                    ->openUrlInNewTab(),
                EditAction::make()
                    ->label(fn () => __('Input / Koreksi Nilai')),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('downloadSelectedPdf')
                        ->label(fn () => __('Download Rekap Terpilih'))
                        ->icon('heroicon-o-document-arrow-down')
                        ->color('success')
                        ->action(function (Collection $records) {
                            $ids = $records->pluck('id')->join(',');
                            return redirect()->route('admin.hasil-ujians.rekap-pdf', ['ids' => $ids]);
                        }),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
