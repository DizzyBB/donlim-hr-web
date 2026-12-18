<?php

namespace App\Filament\Resources\ProposalKemitraans\Pages;

use App\Filament\Resources\ProposalKemitraans\ProposalKemitraanResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListProposalKemitraans extends ListRecords
{
    protected static string $resource = ProposalKemitraanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
