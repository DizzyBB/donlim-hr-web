<?php

namespace App\Filament\Resources\Psikotes\Pages;

use App\Filament\Resources\Psikotes\PsikotesResource;
use App\Filament\Resources\Ujians\Pages\CreateUjian;

class CreatePsikotes extends CreateUjian
{
    protected static string $resource = PsikotesResource::class;

    public function getBuilderProps(): array
    {
        $props = parent::getBuilderProps();
        $props['canCreateKraepelin'] = auth()->user()?->can('create_kraepelin_psikotes') ?? false;
        $props['endpoints']['indexUrl'] = PsikotesResource::getUrl('index');
        $props['endpoints']['storeUrl'] = route('admin.psikotes-builder.store');

        return $props;
    }
}
