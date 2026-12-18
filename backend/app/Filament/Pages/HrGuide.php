<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use UnitEnum;

class HrGuide extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static string|UnitEnum|null $navigationGroup = 'Management';

    protected static ?int $navigationSort = 8;

    protected static ?string $slug = 'panduan-hr';

    protected string $view = 'filament.pages.hr-guide';

    public static function getNavigationGroup(): ?string
    {
        return __('Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Panduan HR');
    }

    public function getTitle(): string
    {
        return __('Panduan Operasional HR — Donlim HRIS');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view_hr_guide') ?? false;
    }
}
