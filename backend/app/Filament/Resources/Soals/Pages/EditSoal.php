<?php

namespace App\Filament\Resources\Soals\Pages;

use App\Filament\Resources\Soals\SoalResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSoal extends EditRecord
{
    protected static string $resource = SoalResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (($data['tipe'] ?? '') === 'pg_kompleks') {
            $data['kunci_ganda'] = json_decode($data['kunci'] ?? '[]', true) ?: [];
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (($data['tipe'] ?? '') === 'pg_kompleks') {
            $kunci = array_values(array_map('intval', $data['kunci_ganda'] ?? []));
            $data['kunci'] = json_encode($kunci);
            $data['jawaban_index'] = null;
            $data['jawaban_singkat'] = null;
        } elseif (($data['tipe'] ?? '') === 'pg') {
            $data['kunci'] = null;
            $data['jawaban_singkat'] = null;
        } elseif (($data['tipe'] ?? '') === 'bs') {
            $data['opsi'] = null;
            $data['jawaban_index'] = null;
            $data['kunci'] = null;
        } elseif (($data['tipe'] ?? '') === 'ur') {
            $data['opsi'] = null;
            $data['jawaban_index'] = null;
            $data['jawaban_singkat'] = null;
        }

        unset($data['kunci_ganda']);

        return $data;
    }
}
