<?php

namespace App\Filament\Resources\Lamarans\Pages;

use App\Filament\Resources\Lamarans\LamaranResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditLamaran extends EditRecord
{
    protected static string $resource = LamaranResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
