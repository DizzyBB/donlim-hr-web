<?php

namespace App\Filament\Resources\Certificates\Tables;

use App\Models\Certificate;
use App\Models\Departemen;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

class CertificatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['karyawan.user', 'karyawan.departemen']))
            ->columns([
                TextColumn::make('no')
                    ->label('NO')
                    ->rowIndex(),
                TextColumn::make('employee_name')
                    ->label(fn () => __('Nama'))
                    ->state(fn (Certificate $record): string => $record->displayEmployeeName())
                    ->weight('bold')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search): void {
                            $q->where('employee_name', 'like', "%{$search}%")
                                ->orWhere('employee_nik', 'like', "%{$search}%")
                                ->orWhereHas('karyawan', fn (Builder $kq) => $kq
                                    ->where('nik', 'like', "%{$search}%")
                                    ->orWhereHas('user', fn (Builder $uq) => $uq->where('name', 'like', "%{$search}%")));
                        });
                    })
                    ->sortable(),
                TextColumn::make('employee_nik')
                    ->label('NIK')
                    ->state(fn (Certificate $record): string => $record->displayEmployeeNik())
                    ->fontFamily('mono')
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search): void {
                            $q->where('employee_nik', 'like', "%{$search}%")
                                ->orWhereHas('karyawan', fn (Builder $kq) => $kq->where('nik', 'like', "%{$search}%"));
                        });
                    })
                    ->sortable(),
                TextColumn::make('employee_departemen')
                    ->label(fn () => __('Departemen'))
                    ->state(fn (Certificate $record): string => $record->displayEmployeeDepartemen())
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search): void {
                            $q->where('employee_departemen', 'like', "%{$search}%")
                                ->orWhereHas('karyawan.departemen', fn (Builder $dq) => $dq->where('nama', 'like', "%{$search}%"));
                        });
                    })
                    ->sortable(),
                TextColumn::make('employee_posisi')
                    ->label(fn () => __('Posisi'))
                    ->state(fn (Certificate $record): string => $record->displayEmployeePosisi())
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search): void {
                            $q->where('employee_posisi', 'like', "%{$search}%")
                                ->orWhereHas('karyawan', fn (Builder $kq) => $kq->where('posisi', 'like', "%{$search}%"));
                        });
                    })
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('certification_type')
                    ->label(fn () => __('Jenis Sertifikat'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('certificate_number')
                    ->label(fn () => __('No Sertifikat'))
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('ownership_type')
                    ->label(fn () => __('Kepemilikan'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'perusahaan' => __('Perusahaan'),
                        'pribadi' => __('Pribadi'),
                        default => '-',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'perusahaan' => 'info',
                        'pribadi' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('effective_expires_at')
                    ->label(fn () => __('Berlaku Berakhir'))
                    ->state(fn (Certificate $record): ?string => $record->effectiveExpiresAt()?->format('d M Y'))
                    ->placeholder('-')
                    ->description(function (Certificate $record): ?string {
                        if ($record->renewed_until_at) {
                            return __('Setelah perpanjangan');
                        }
                        if (! $record->expires_at && $record->license_expires_at) {
                            return __('Masa berlaku lisensi');
                        }

                        return null;
                    })
                    ->color(fn (Certificate $record): string => ($record->daysLeft() !== null && $record->daysLeft() < 0 && ! $record->is_renewed) ? 'danger' : 'gray')
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderByRaw(Certificate::effectiveExpirySql()." {$direction}")),
                TextColumn::make('reminder_badge')
                    ->label(fn () => __('Pengingat'))
                    ->state(fn (Certificate $record): string => $record->is_renewed ? __('Diperpanjang') : $record->reminderCategory())
                    ->badge()
                    ->color(function (Certificate $record): string {
                        if ($record->is_renewed) {
                            return 'gray';
                        }
                        $days = $record->daysLeft();
                        if ($days === null) {
                            return 'gray';
                        }

                        return match (true) {
                            $days < 0 => 'danger',
                            $days <= 30 => 'warning',
                            $days <= 90 => 'info',
                            default => 'success',
                        };
                    }),
                TextColumn::make('license_name')
                    ->label(fn () => __('Lisensi'))
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('issued_at')
                    ->label(fn () => __('Berlaku Dari'))
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('expires_at')
                    ->label(fn () => __('Berlaku Awal Berakhir'))
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('issuer')
                    ->label(fn () => __('Nama Perusahaan'))
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('mutasi')
                    ->label(fn () => __('Mutasi'))
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('license_number')
                    ->label(fn () => __('No Lisensi'))
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('license_issued_at')
                    ->label(fn () => __('Lisensi Dari'))
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('license_expires_at')
                    ->label(fn () => __('Lisensi Berakhir'))
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('renewed_from_at')
                    ->label(fn () => __('Setelah Dari'))
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('renewed_until_at')
                    ->label(fn () => __('Setelah Berakhir'))
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_renewed')
                    ->label(fn () => __('Selesai'))
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('expires_at')
            ->filters([
                SelectFilter::make('departemen')
                    ->label(fn () => __('Departemen'))
                    ->options(function (): array {
                        $fromCert = Certificate::query()
                            ->whereNotNull('employee_departemen')
                            ->where('employee_departemen', '!=', '')
                            ->distinct()
                            ->pluck('employee_departemen')
                            ->all();
                        $fromMaster = Departemen::query()
                            ->orderBy('nama')
                            ->pluck('nama')
                            ->all();
                        $merged = array_values(array_unique(array_merge($fromCert, $fromMaster)));
                        sort($merged);

                        return array_combine($merged, $merged);
                    })
                    ->query(function (Builder $query, array $data): Builder {
                        $val = $data['value'] ?? null;
                        if (blank($val)) {
                            return $query;
                        }

                        return $query->where(function (Builder $q) use ($val): void {
                            $q->where('employee_departemen', $val)
                                ->orWhereHas('karyawan.departemen', fn (Builder $dq) => $dq->where('nama', $val));
                        });
                    }),
                SelectFilter::make('ownership_type')
                    ->label(fn () => __('Kepemilikan'))
                    ->options([
                        'perusahaan' => __('Perusahaan'),
                        'pribadi' => __('Pribadi'),
                    ]),
                SelectFilter::make('reminder_status')
                    ->label(fn () => __('Status Pengingat'))
                    ->options([
                        'expired' => 'Expired',
                        'h30' => 'H-30 (≤ 30 hari)',
                        'h60' => 'H-60 (31–60 hari)',
                        'h90' => 'H-90 (61–90 hari)',
                        'active' => __('Aktif (> 90 hari)'),
                        'renewed' => __('Sudah Diperpanjang'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $status = $data['value'] ?? null;
                        if (blank($status)) {
                            return $query;
                        }

                        if ($status === 'renewed') {
                            return $query->where('is_renewed', true);
                        }

                        $today = now('Asia/Jakarta')->startOfDay();
                        $expirySql = Certificate::effectiveExpirySql();

                        $query->where('is_renewed', false)->whereRaw("{$expirySql} IS NOT NULL");

                        return match ($status) {
                            'expired' => $query->whereRaw("DATE({$expirySql}) < ?", [$today->toDateString()]),
                            'h30' => $query->whereRaw("DATE({$expirySql}) >= ? AND DATE({$expirySql}) <= ?", [$today->toDateString(), $today->copy()->addDays(30)->toDateString()]),
                            'h60' => $query->whereRaw("DATE({$expirySql}) > ? AND DATE({$expirySql}) <= ?", [$today->copy()->addDays(30)->toDateString(), $today->copy()->addDays(60)->toDateString()]),
                            'h90' => $query->whereRaw("DATE({$expirySql}) > ? AND DATE({$expirySql}) <= ?", [$today->copy()->addDays(60)->toDateString(), $today->copy()->addDays(90)->toDateString()]),
                            'active' => $query->whereRaw("DATE({$expirySql}) > ?", [$today->copy()->addDays(90)->toDateString()]),
                            default => $query,
                        };
                    }),
                TernaryFilter::make('is_renewed')
                    ->label(fn () => __('Status Perpanjangan')),
            ])
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
                Action::make('viewFile')
                    ->label(function (Certificate $record): string {
                        $count = count($record->attachmentPaths());

                        return $count > 1 ? __('Lampiran')." ({$count})" : __('Lampiran');
                    })
                    ->icon('heroicon-o-document-text')
                    ->color('info')
                    ->visible(fn (Certificate $record): bool => count($record->attachmentPaths()) > 0)
                    ->modalHeading(fn (Certificate $record): string => __('Lampiran Sertifikat / Lisensi — :name', ['name' => $record->displayEmployeeName()]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Tutup'))
                    ->modalContent(function (Certificate $record): HtmlString {
                        $items = '';
                        foreach ($record->attachmentPaths() as $idx => $path) {
                            $url = e(Storage::disk('public')->url($path));
                            $name = e(basename($path));
                            $no = $idx + 1;
                            $items .= '<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 12px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;">'
                                .'<div style="font-size:13px;font-weight:600;color:#0f172a;word-break:break-all;">'.$no.'. '.$name.'</div>'
                                .'<div style="display:flex;gap:8px;flex-shrink:0;">'
                                .'<a href="'.$url.'" target="_blank" rel="noopener" style="padding:5px 10px;border-radius:7px;background:#2563eb;color:#fff;font-size:12px;font-weight:600;text-decoration:none;">'.e(__('Buka')).'</a>'
                                .'<a href="'.$url.'" download style="padding:5px 10px;border-radius:7px;border:1px solid #cbd5e1;background:#fff;color:#334155;font-size:12px;font-weight:600;text-decoration:none;">'.e(__('Unduh')).'</a>'
                                .'</div></div>';
                        }

                        return new HtmlString('<div style="display:flex;flex-direction:column;gap:8px;">'.$items.'</div>');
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
