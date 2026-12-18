<?php

namespace App\Filament\Resources\TrainingRequests\Pages;

use App\Filament\Resources\TrainingRequests\Tables\TrainingRequestsTable;
use App\Filament\Resources\TrainingRequests\TrainingRequestResource;
use App\Models\TrainingRequest;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTrainingRequest extends EditRecord
{
    protected static string $resource = TrainingRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendEmail')
                ->label(fn () => __('Kirim Email'))
                ->icon('heroicon-o-envelope')
                ->color('info')
                ->url(fn (): string => TrainingRequestsTable::getMailtoUrl($this->record))
                ->openUrlInNewTab()
                ->visible(fn (): bool => in_array($this->record->status, [TrainingRequest::STATUS_APPROVED, TrainingRequest::STATUS_REJECTED]) && ! empty($this->record->email ?? $this->record->karyawan?->email)),
            DeleteAction::make(),
        ];
    }
}
