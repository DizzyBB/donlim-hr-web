<?php

namespace App\Filament\Resources\RecruitmentSources\Pages;

use App\Filament\Resources\RecruitmentSources\RecruitmentSourceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRecruitmentSources extends ListRecords
{
    protected static string $resource = RecruitmentSourceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label(__('Tambah Sumber')),
        ];
    }
}
