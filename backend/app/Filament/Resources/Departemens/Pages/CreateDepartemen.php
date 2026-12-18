<?php

namespace App\Filament\Resources\Departemens\Pages;

use App\Filament\Resources\Departemens\DepartemenResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDepartemen extends CreateRecord
{
    protected static string $resource = DepartemenResource::class;
    protected static bool $canCreateAnother = false;
    public function getTitle(): string
    {
        return 'Tambah Departemen';
    }
}
