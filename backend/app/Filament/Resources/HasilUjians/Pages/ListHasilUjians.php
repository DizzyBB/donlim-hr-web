<?php

namespace App\Filament\Resources\HasilUjians\Pages;

use App\Filament\Resources\HasilUjians\HasilUjianResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListHasilUjians extends ListRecords
{
    protected static string $resource = HasilUjianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadRekapPdf')
                ->label(fn () => __('Download Rekap PDF'))
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->url(fn (): string => route('admin.hasil-ujians.rekap-pdf'))
                ->openUrlInNewTab(),
            CreateAction::make(),
        ];
    }
}

