<?php

namespace App\Filament\Resources\AuditLogs\Tables;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class AuditLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['causer', 'subject']))
            ->columns([
                TextColumn::make('created_at')
                    ->label(fn () => __('Waktu'))
                    ->dateTime('d M Y H:i:s')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('causer.name')
                    ->label(fn () => __('Pelaku (Aktor)'))
                    ->default(__('Sistem'))
                    ->description(fn (Activity $record): ?string => $record->causer?->email ?? null)
                    ->searchable(),
                TextColumn::make('log_name')
                    ->label(fn () => __('Modul'))
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('event')
                    ->label(fn () => __('Aksi'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'created' => __('Dibuat'),
                        'updated' => __('Diubah'),
                        'deleted' => __('Dihapus'),
                        'login' => 'Login',
                        'logout' => 'Logout',
                        default => $state ?? '-',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'created' => 'success',
                        'updated' => 'warning',
                        'deleted' => 'danger',
                        'login' => 'info',
                        'logout' => 'gray',
                        default => 'info',
                    }),
                TextColumn::make('subject_id')
                    ->label(fn () => __('Objek / Data Terkait'))
                    ->state(fn (Activity $record): string => self::resolveSubjectTitle($record))
                    ->description(fn (Activity $record): ?string => self::resolveChangeSummary($record))
                    ->weight('medium')
                    ->wrap()
                    ->action(function (Activity $record, $livewire): void {
                        $livewire->mountTableAction('detail', (string) $record->getKey());
                    }),
                TextColumn::make('description')
                    ->label(fn () => __('Deskripsi'))
                    ->searchable()
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('log_name')
                    ->label(fn () => __('Modul'))
                    ->options(fn () => Activity::query()
                        ->whereNotNull('log_name')
                        ->distinct()
                        ->orderBy('log_name')
                        ->pluck('log_name', 'log_name')
                        ->all()),
                SelectFilter::make('event')
                    ->label(fn () => __('Aksi'))
                    ->options([
                        'created' => __('Dibuat'),
                        'updated' => __('Diubah'),
                        'deleted' => __('Dihapus'),
                        'login' => 'Login',
                        'logout' => 'Logout',
                    ]),
                SelectFilter::make('causer_id')
                    ->label(fn () => __('Pelaku'))
                    ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())
                    ->searchable(),
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('from')
                            ->label(__('Dari Tanggal')),
                        DatePicker::make('until')
                            ->label(__('Sampai Tanggal')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label(fn () => __('Detail'))
                    ->icon('heroicon-o-eye')
                    ->modalHeading(fn (Activity $record): string => __('Detail Aktivitas: :desc', ['desc' => $record->description]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('Tutup'))
                    ->schema(function (Activity $record): array {
                        $changes = $record->attribute_changes ?? collect();
                        $old = collect($changes->get('old', []))->map(fn ($v) => self::formatScalar($v))->all();
                        $new = collect($changes->get('attributes', []))->map(fn ($v) => self::formatScalar($v))->all();
                        $props = collect($record->properties ?? [])->map(fn ($v) => self::formatScalar($v))->all();

                        $components = [
                            TextEntry::make('actor')
                                ->label(__('Pelaku'))
                                ->state($record->causer?->name ?? __('Sistem')),
                            TextEntry::make('subject_label')
                                ->label(__('Data Terkait'))
                                ->state(self::resolveSubjectTitle($record)),
                            TextEntry::make('created_at')
                                ->label(__('Waktu'))
                                ->state($record->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i:s') . ' WIB'),
                        ];

                        if (! empty($props)) {
                            $components[] = KeyValueEntry::make('properties_data')
                                ->label(__('Informasi Tambahan'))
                                ->state($props);
                        }

                        if (! empty($new)) {
                            $components[] = KeyValueEntry::make('new_values')
                                ->label(__('Data Baru'))
                                ->state($new);
                        }

                        if (! empty($old)) {
                            $components[] = KeyValueEntry::make('old_values')
                                ->label(__('Data Sebelumnya'))
                                ->state($old);
                        }

                        return $components;
                    }),
            ]);
    }

    private static function resolveSubjectTitle(Activity $record): string
    {
        if (! $record->subject_id) {
            return '-';
        }

        $changes = $record->attribute_changes ?? collect();
        $snapshot = array_merge(
            (array) $changes->get('old', []),
            (array) $changes->get('attributes', [])
        );

        $subject = $record->subject;
        $label = null;

        $candidateFields = [
            'nama_ujian',
            'title',
            'nama',
            'name',
            'certification_type',
            'agreement_number',
            'token',
            'pertanyaan',
            'nik',
            'email',
        ];

        foreach ($candidateFields as $field) {
            $val = $subject?->{$field} ?? $snapshot[$field] ?? null;
            if ($val !== null && trim((string) $val) !== '') {
                $label = Str::limit(trim(strip_tags((string) $val)), 45);
                break;
            }
        }

        if ($label === null && $subject && method_exists($subject, 'getAttribute')) {
            $fallback = $subject->getAttribute('karyawan')?->nama
                ?? $subject->getAttribute('ujian')?->nama_ujian
                ?? null;
            if ($fallback) {
                $label = Str::limit((string) $fallback, 45);
            }
        }

        return $label
            ? "#{$record->subject_id} • {$label}"
            : "#{$record->subject_id}";
    }

    private static function resolveChangeSummary(Activity $record): ?string
    {
        if (in_array($record->event, ['login', 'logout'], true)) {
            $props = $record->properties ?? collect();
            $parts = array_filter([
                $props->get('ip') ? 'IP: ' . $props->get('ip') : null,
                $props->get('guard') ? 'Guard: ' . $props->get('guard') : null,
            ]);

            return $parts ? implode(' • ', $parts) : null;
        }

        $changes = $record->attribute_changes ?? collect();
        $old = (array) $changes->get('old', []);
        $new = (array) $changes->get('attributes', []);

        if ($record->event === 'updated' && ! empty($new)) {
            $items = [];
            foreach ($new as $key => $newVal) {
                if (in_array($key, ['updated_at', 'password', 'remember_token'], true)) {
                    continue;
                }
                $oldStr = Str::limit(self::formatScalar($old[$key] ?? '-'), 22);
                $newStr = Str::limit(self::formatScalar($newVal), 22);
                $items[] = "{$key}: {$oldStr} → {$newStr}";
            }

            if (empty($items)) {
                return null;
            }

            $shown = array_slice($items, 0, 2);
            $extra = count($items) - count($shown);

            return implode(' • ', $shown) . ($extra > 0 ? " (+{$extra} lainnya)" : '');
        }

        if ($record->event === 'created' && ! empty($new)) {
            $items = [];
            foreach ($new as $key => $val) {
                if (in_array($key, ['id', 'created_at', 'updated_at', 'password', 'remember_token', 'import_fingerprint'], true) || $val === null || $val === '') {
                    continue;
                }
                $items[] = "{$key}: " . Str::limit(self::formatScalar($val), 22);
                if (count($items) >= 2) {
                    break;
                }
            }

            return $items ? implode(' • ', $items) : null;
        }

        if ($record->event === 'deleted') {
            return __('Data dihapus permanen');
        }

        return null;
    }

    private static function formatScalar(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return is_scalar($value) ? (string) $value : (string) json_encode($value);
    }
}
