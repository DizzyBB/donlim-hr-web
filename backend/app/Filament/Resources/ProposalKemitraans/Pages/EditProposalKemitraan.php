<?php

namespace App\Filament\Resources\ProposalKemitraans\Pages;

use App\Filament\Resources\ProposalKemitraans\ProposalKemitraanResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProposalKemitraan extends EditRecord
{
    protected static string $resource = ProposalKemitraanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
