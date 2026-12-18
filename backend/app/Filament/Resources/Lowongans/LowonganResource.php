<?php

namespace App\Filament\Resources\Lowongans;

use App\Filament\Resources\Lowongans\Pages\CreateLowongan;
use App\Filament\Resources\Lowongans\Pages\EditLowongan;
use App\Filament\Resources\Lowongans\Pages\ListLowongans;
use App\Filament\Resources\Lowongans\Schemas\LowonganForm;
use App\Filament\Resources\Lowongans\Tables\LowongansTable;
use App\Models\Lowongan;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class LowonganResource extends Resource
{
    protected static ?string $model = Lowongan::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static string|UnitEnum|null $navigationGroup = 'Career';

    protected static ?string $modelLabel = 'Lowongan';

    protected static ?string $pluralModelLabel = 'Lowongan';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('Career');
    }

    public static function getNavigationLabel(): string
    {
        return __('Lowongan');
    }

    public static function getModelLabel(): string
    {
        return __('Lowongan');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Lowongan');
    }

    public static function form(Schema $schema): Schema
    {
        return LowonganForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LowongansTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLowongans::route('/'),
            'create' => CreateLowongan::route('/create'),
            'edit' => EditLowongan::route('/{record}/edit'),
        ];
    }
}
