<?php

namespace App\Filament\Resources\HasilPsikotes\Pages;

use App\Filament\Resources\HasilPsikotes\HasilPsikotesResource;
use App\Models\HasilPsikotes;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListHasilPsikotes extends ListRecords
{
    protected static string $resource = HasilPsikotesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('recalculateAll')
                ->label(__('Hitung Ulang Semua Nilai'))
                ->icon('heroicon-o-calculator')
                ->color('info')
                ->visible(fn (): bool => auth()->user()?->can('edit_hasil_psikotes') ?? false)
                ->requiresConfirmation()
                ->modalHeading(__('Hitung Ulang Semua Nilai Psikotes?'))
                ->modalDescription(__('Sistem akan menghitung ulang nilai otomatis & status kelulusan (KKM 70) untuk seluruh data penilaian psikotes.'))
                ->action(function (): void {
                    $count = 0;
                    HasilPsikotes::with('psikotes')->chunkById(100, function ($records) use (&$count): void {
                        foreach ($records as $record) {
                            $record->recalculateScore();
                            $count++;
                        }
                    });

                    Notification::make()
                        ->title(__('Perhitungan otomatis selesai'))
                        ->body(__(':count data penilaian psikotes berhasil diperbarui.', ['count' => $count]))
                        ->success()
                        ->send();
                }),
            CreateAction::make()
                ->label(__('Tambah Penilaian')),
        ];
    }
}
