<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    protected array $permissionsToSync = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->permissionsToSync = $data['permissions'] ?? [];
        unset($data['permissions']);

        return $data;
    }

    protected function afterCreate(): void
    {
        if (is_array($this->permissionsToSync)) {
            $this->record->syncPermissions($this->permissionsToSync);
        }
    }

    protected static bool $canCreateAnother = false;
    public function getTitle(): string
    {
        return 'Tambah Peran';
    }
}
