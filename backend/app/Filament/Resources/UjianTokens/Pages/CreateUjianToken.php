<?php

namespace App\Filament\Resources\UjianTokens\Pages;

use App\Filament\Resources\UjianTokens\UjianTokenResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUjianToken extends CreateRecord
{
    protected static string $resource = UjianTokenResource::class;

    protected static ?string $title = 'Buat Token Baru';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $user = auth()->user();
        $isPsikotes = ! empty($data['psikotes_id']);

        if ($isPsikotes) {
            abort_unless($user?->can('create_psikotes_tokens') ?? false, 403, 'Anda tidak memiliki hak akses untuk membuat Token Psikotes.');
            $data['ujian_id'] = null;
        } else {
            abort_unless($user?->can('create_ujian_tokens') ?? false, 403, 'Anda tidak memiliki hak akses untuk membuat Token Daftar Ujian.');
            $data['psikotes_id'] = null;
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
