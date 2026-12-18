<?php

namespace App\Filament\Resources\CompensationRules;

use App\Filament\Resources\CompensationRules\Pages\CreateCompensationRule;
use App\Filament\Resources\CompensationRules\Pages\EditCompensationRule;
use App\Filament\Resources\CompensationRules\Pages\ListCompensationRules;
use App\Filament\Resources\CompensationRules\Schemas\CompensationRuleForm;
use App\Filament\Resources\CompensationRules\Tables\CompensationRulesTable;
use App\Models\CompensationRule;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CompensationRuleResource extends Resource
{
    protected static ?string $model = CompensationRule::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-calculator';

    public static function getNavigationGroup(): ?string
    {
        return __('Training Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Aturan Kompensasi');
    }

    public static function getModelLabel(): string
    {
        return __('Aturan Kompensasi');
    }

    public static function form(Schema $schema): Schema
    {
        return CompensationRuleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CompensationRulesTable::configure($table);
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
            'index' => ListCompensationRules::route('/'),
            'create' => CreateCompensationRule::route('/create'),
            'edit' => EditCompensationRule::route('/{record}/edit'),
        ];
    }
}
