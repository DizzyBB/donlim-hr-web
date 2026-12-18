<?php

namespace App\Filament\Resources\CareerRecords\Pages;

use App\Filament\Resources\CareerRecords\CareerRecordResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditCareerRecord extends EditRecord
{
    protected static string $resource = CareerRecordResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
