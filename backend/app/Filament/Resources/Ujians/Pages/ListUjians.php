<?php

namespace App\Filament\Resources\Ujians\Pages;

use App\Filament\Resources\Ujians\UjianResource;
use App\Models\UjianToken;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListUjians extends ListRecords
{
    protected static string $resource = UjianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('daftarToken')
                ->label(fn () => __('Daftar Token'))
                ->icon('heroicon-o-key')
                ->color('gray')
                ->modalHeading(fn () => __('Daftar Token Ujian'))
                ->modalDescription(fn () => __('Seluruh kode token ujian aktif dan riwayat sesi pelaksanaan.'))
                ->modalWidth('5xl')
                ->modalSubmitAction(false)
                ->modalCancelAction(fn (Action $action) => $action->label(__('Tutup'))->color('gray'))
                ->modalContent(fn () => view('filament.modals.daftar-token', [
                    'tokens' => UjianToken::with('ujian')->latest()->get(),
                ])),
            CreateAction::make(),
        ];
    }
}
