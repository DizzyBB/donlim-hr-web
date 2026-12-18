<?php

namespace App\Filament\Resources\PemberkasanMcus\Pages;

use App\Filament\Concerns\HasInlineTableUpdates;
use App\Filament\Resources\PemberkasanMcus\PemberkasanMcuResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\View\View;

class ListPemberkasanMcus extends ListRecords
{
    use HasInlineTableUpdates;

    protected static string $resource = PemberkasanMcuResource::class;

    protected function allowedInlineFields(): array
    {
        return ['status_verifikasi_hr', 'catatan_hr'];
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    public function getFooter(): ?View
    {
        return view('filament.kandidats.scripts');
    }
}
