<?php

namespace App\Filament\Resources\Blacklists\Pages;

use App\Filament\Resources\Blacklists\BlacklistResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBlacklist extends CreateRecord
{
    protected static string $resource = BlacklistResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
