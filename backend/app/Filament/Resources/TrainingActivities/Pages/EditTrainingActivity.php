<?php

namespace App\Filament\Resources\TrainingActivities\Pages;

use App\Filament\Resources\TrainingActivities\TrainingActivityResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTrainingActivity extends EditRecord
{
    protected static string $resource = TrainingActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
