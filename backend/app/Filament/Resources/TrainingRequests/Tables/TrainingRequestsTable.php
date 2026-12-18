<?php

namespace App\Filament\Resources\TrainingRequests\Tables;

use App\Models\Room;
use App\Models\TrainingRequest;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class TrainingRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('karyawan.user.name')
                    ->label(fn () => __('Pemohon'))
                    ->description(fn (TrainingRequest $record): string => 'NIK: ' . ($record->karyawan?->nik ?? '-') . ($record->email ? ' • ' . $record->email : ''))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(fn () => __('Email'))
                    ->icon('heroicon-m-envelope')
                    ->copyable()
                    ->copyMessage('Alamat email disalin!')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('title')
                    ->label(fn () => __('Judul Pelatihan'))
                    ->searchable()
                    ->limit(35)
                    ->tooltip(fn ($record) => $record->title),
                TextColumn::make('kind')
                    ->label(fn () => __('Jenis'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'training' => __('Training'),
                        'room' => __('Ruangan'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'training' => 'primary',
                        'room' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('type')
                    ->label(fn () => __('Tipe'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'internal' => __('Internal'),
                        'external' => __('Eksternal'),
                        default => ucfirst($state),
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'internal' => 'gray',
                        'external' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('estimated_budget')
                    ->label(fn () => __('Estimasi Anggaran'))
                    ->money('IDR', decimalPlaces: 0, locale: 'id')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('lokasi')
                    ->label(fn () => __('Ruangan'))
                    ->state(fn (TrainingRequest $record): string => $record->room?->name ?? $record->room_name_custom ?? '-'),
                TextColumn::make('start_time')
                    ->label(fn () => __('Waktu Pelaksanaan'))
                    ->formatStateUsing(fn (TrainingRequest $record): string => $record->start_time->format('d/m/Y H:i') . ' - ' . $record->end_time->format('H:i'))
                    ->sortable(),
                TextColumn::make('status')
                    ->label(fn () => __('Status'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => __('Pending'),
                        'approved' => __('Disetujui'),
                        'rejected' => __('Ditolak'),
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label(fn () => __('Status'))
                    ->options([
                        'pending' => __('Pending'),
                        'approved' => __('Disetujui'),
                        'rejected' => __('Ditolak'),
                    ]),
                SelectFilter::make('kind')
                    ->label(fn () => __('Jenis'))
                    ->options([
                        'training' => __('Training'),
                        'room' => __('Pesan Ruang Saja'),
                    ]),
            ])
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
                Action::make('approve')
                    ->label(fn () => __('Setujui'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (TrainingRequest $record): bool => $record->status === TrainingRequest::STATUS_PENDING)
                    ->requiresConfirmation()
                    ->modalHeading(fn () => __('Konfirmasi Persetujuan'))
                    ->modalDescription(fn () => __('Apakah Anda yakin ingin menyetujui pengajuan pelatihan/ruangan ini?'))
                    ->action(function (TrainingRequest $record, $action) {
                        try {
                            DB::transaction(function () use ($record) {
                                $current = TrainingRequest::whereKey($record->id)->lockForUpdate()->firstOrFail();

                                if ($current->room_id) {
                                    Room::whereKey($current->room_id)->lockForUpdate()->first();

                                    $bentrok = TrainingRequest::query()
                                        ->inRoom($current->room_id)
                                        ->where('status', TrainingRequest::STATUS_APPROVED)
                                        ->where('id', '!=', $current->id)
                                        ->overlapping($current->start_time, $current->end_time)
                                        ->exists();

                                    if ($bentrok) {
                                        throw new \Exception('Tidak bisa disetujui: jadwal bentrok dengan pengajuan lain yang sudah disetujui di ruangan yang sama.');
                                    }
                                }

                                $current->update([
                                    'status' => TrainingRequest::STATUS_APPROVED,
                                    'reviewed_by' => auth()->id(),
                                    'reviewed_at' => now(),
                                ]);
                            });

                            $record->refresh();
                            $emailActions = [];
                            if (! empty($record->email ?? $record->karyawan?->email)) {
                                $emailActions[] = Action::make('sendEmailNotification')
                                    ->label(fn () => __('Kirim Email Konfirmasi'))
                                    ->icon('heroicon-o-envelope')
                                    ->color('info')
                                    ->button()
                                    ->url(static::getMailtoUrl($record))
                                    ->openUrlInNewTab();
                            }

                            Notification::make()
                                ->title('Pengajuan Disetujui')
                                ->body("Pengajuan \"{$record->title}\" berhasil disetujui.")
                                ->success()
                                ->actions($emailActions)
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Gagal Menyetujui')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('reject')
                    ->label(fn () => __('Tolak'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (TrainingRequest $record): bool => $record->status === TrainingRequest::STATUS_PENDING)
                    ->form([
                        Textarea::make('admin_note')
                            ->label(fn () => __('Alasan Penolakan'))
                            ->required()
                            ->placeholder(fn () => __('Tuliskan alasan penolakan...')),
                    ])
                    ->action(function (TrainingRequest $record, array $data) {
                        $record->update([
                            'status' => TrainingRequest::STATUS_REJECTED,
                            'admin_note' => $data['admin_note'],
                            'reviewed_by' => auth()->id(),
                            'reviewed_at' => now(),
                        ]);

                        $record->refresh();
                        $emailActions = [];
                        if (! empty($record->email ?? $record->karyawan?->email)) {
                            $emailActions[] = Action::make('sendEmailNotification')
                                ->label(fn () => __('Kirim Email Penolakan'))
                                ->icon('heroicon-o-envelope')
                                ->color('info')
                                ->button()
                                ->url(static::getMailtoUrl($record))
                                ->openUrlInNewTab();
                        }

                        Notification::make()
                            ->title('Pengajuan Ditolak')
                            ->body("Pengajuan \"{$record->title}\" telah ditolak.")
                            ->warning()
                            ->actions($emailActions)
                            ->send();
                    }),
                Action::make('sendEmail')
                    ->label(fn () => __('Kirim Email'))
                    ->icon('heroicon-o-envelope')
                    ->color('info')
                    ->url(fn (TrainingRequest $record): string => static::getMailtoUrl($record))
                    ->openUrlInNewTab()
                    ->visible(fn (TrainingRequest $record): bool => in_array($record->status, [TrainingRequest::STATUS_APPROVED, TrainingRequest::STATUS_REJECTED]) && ! empty($record->email ?? $record->karyawan?->email)),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getMailtoUrl(TrainingRequest $record): string
    {
        $email = $record->email ?? $record->karyawan?->email ?? '';
        $nama = $record->karyawan?->nama ?? $record->karyawan?->user?->name ?? 'Pemohon';
        $statusText = match ($record->status) {
            TrainingRequest::STATUS_APPROVED => 'DISETUJUI',
            TrainingRequest::STATUS_REJECTED => 'DITOLAK',
            default => strtoupper($record->status),
        };

        $subject = match ($record->status) {
            TrainingRequest::STATUS_APPROVED => 'Konfirmasi Persetujuan Pengajuan Training - ' . $record->title,
            TrainingRequest::STATUS_REJECTED => 'Konfirmasi Penolakan Pengajuan Training - ' . $record->title,
            default => 'Konfirmasi Pengajuan Training - ' . $record->title,
        };

        $body = "Halo {$nama},\n\nPengajuan training/ruangan Anda:\n\"{$record->title}\"\n\nStatus saat ini: {$statusText}"
            . ($record->admin_note ? "\nCatatan HRD: {$record->admin_note}" : '')
            . "\n\nTerima kasih,\nHRD PT Donlim Indonesia";

        return 'mailto:' . $email . '?subject=' . rawurlencode($subject) . '&body=' . rawurlencode($body);
    }
}
