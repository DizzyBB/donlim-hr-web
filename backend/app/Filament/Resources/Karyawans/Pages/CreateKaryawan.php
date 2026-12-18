<?php

namespace App\Filament\Resources\Karyawans\Pages;

use App\Filament\Resources\Karyawans\KaryawanResource;
use Filament\Resources\Pages\CreateRecord;

class CreateKaryawan extends CreateRecord
{
    protected static string $resource = KaryawanResource::class;
    protected static bool $canCreateAnother = false;
    public function getTitle(): string
    {
        return 'Tambah Karyawan';
    }

    protected function afterCreate(): void
    {
        $this->record->syncUserRole();
    }
}
