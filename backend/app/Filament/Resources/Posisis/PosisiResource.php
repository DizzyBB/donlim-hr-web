<?php

namespace App\Filament\Resources\Posisis;

use App\Filament\Resources\Posisis\Pages\CreatePosisi;
use App\Filament\Resources\Posisis\Pages\EditPosisi;
use App\Filament\Resources\Posisis\Pages\ListPosisis;
use App\Filament\Resources\Posisis\Schemas\PosisiForm;
use App\Filament\Resources\Posisis\Tables\PosisisTable;
use App\Models\Posisi;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PosisiResource extends Resource
{
    protected static ?string $model = Posisi::class;

    protected static ?string $slug = 'posisis';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $modelLabel = 'Posisi';

    protected static ?string $pluralModelLabel = 'Data Posisi';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('Master Data');
    }

    public static function getNavigationLabel(): string
    {
        return __('Data Posisi');
    }

    public static function getModelLabel(): string
    {
        return __('Posisi');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Data Posisi');
    }

    public static function form(Schema $schema): Schema
    {
        return PosisiForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PosisisTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosisis::route('/'),
            'create' => CreatePosisi::route('/create'),
            'edit' => EditPosisi::route('/{record}/edit'),
        ];
    }
}
