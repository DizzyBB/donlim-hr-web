<?php

namespace App\Filament\Resources\UjianTokens\Pages;

use App\Filament\Resources\UjianTokens\UjianTokenResource;
use App\Models\UjianToken;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListUjianTokens extends ListRecords
{
    protected static string $resource = UjianTokenResource::class;

    public function getTabs(): array
    {
        $user = auth()->user();
        $canUjian = $user?->can('view_ujian_tokens') ?? false;
        $canPsikotes = $user?->can('view_psikotes_tokens') ?? false;

        // Jika role hanya memiliki akses salah satu jenis token, daftar sudah otomatis terfilter tanpa tab
        if (! ($canUjian && $canPsikotes)) {
            return [];
        }

        $psikotesCount = UjianToken::onlyPsikotes()->count();
        $ujianCount = UjianToken::onlyUjian()->count();

        return [
            'psikotes' => Tab::make(__('Token Psikotes'))
                ->icon('heroicon-o-puzzle-piece')
                ->badge($psikotesCount)
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->onlyPsikotes()),
            'ujian' => Tab::make(__('Token Daftar Ujian'))
                ->icon('heroicon-o-academic-cap')
                ->badge($ujianCount)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->onlyUjian()),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        $user = auth()->user();
        if (($user?->can('view_ujian_tokens') ?? false) && ($user?->can('view_psikotes_tokens') ?? false)) {
            return 'psikotes';
        }

        return null;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(fn () => __('Buat Token Baru'))
                ->icon('heroicon-o-plus'),
        ];
    }
}
