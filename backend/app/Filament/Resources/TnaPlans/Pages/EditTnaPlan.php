<?php

namespace App\Filament\Resources\TnaPlans\Pages;

use App\Filament\Resources\TnaPlans\TnaPlanResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTnaPlan extends EditRecord
{
    protected static string $resource = TnaPlanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
