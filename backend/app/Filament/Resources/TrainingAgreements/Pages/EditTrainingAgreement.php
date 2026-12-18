<?php

namespace App\Filament\Resources\TrainingAgreements\Pages;

use App\Filament\Resources\TrainingAgreements\TrainingAgreementResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTrainingAgreement extends EditRecord
{
    protected static string $resource = TrainingAgreementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
