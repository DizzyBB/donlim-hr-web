<?php

namespace App\Filament\Resources\TnaPlans;

use App\Filament\Resources\TnaPlans\Pages\CreateTnaPlan;
use App\Filament\Resources\TnaPlans\Pages\EditTnaPlan;
use App\Filament\Resources\TnaPlans\Pages\ListTnaPlans;
use App\Filament\Resources\TnaPlans\Schemas\TnaPlanForm;
use App\Filament\Resources\TnaPlans\Tables\TnaPlansTable;
use App\Models\TnaPlan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TnaPlanResource extends Resource
{
    protected static ?string $model = TnaPlan::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    public static function getNavigationGroup(): ?string
    {
        return __('Training Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('TNA');
    }

    public static function getModelLabel(): string
    {
        return __('TNA');
    }

    public static function form(Schema $schema): Schema
    {
        return TnaPlanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TnaPlansTable::configure($table);
    }

    public static function getWidgets(): array
    {
        return [
            \App\Filament\Resources\TnaPlans\Widgets\TnaStatsOverview::class,
        ];
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTnaPlans::route('/'),
            'create' => CreateTnaPlan::route('/create'),
            'edit' => EditTnaPlan::route('/{record}/edit'),
        ];
    }
}
