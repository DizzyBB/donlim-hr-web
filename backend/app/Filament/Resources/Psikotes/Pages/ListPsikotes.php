<?php

namespace App\Filament\Resources\Psikotes\Pages;

use App\Filament\Resources\Psikotes\PsikotesResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPsikotes extends ListRecords
{
    protected static string $resource = PsikotesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('Buat Psikotes')),
        ];
    }
}
