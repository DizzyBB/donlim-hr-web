<?php

namespace App\Filament\Resources\Lamarans;

use App\Filament\Resources\Lamarans\Pages\CreateLamaran;
use App\Filament\Resources\Lamarans\Pages\EditLamaran;
use App\Filament\Resources\Lamarans\Pages\ListLamarans;
use App\Filament\Resources\Lamarans\Schemas\LamaranForm;
use App\Filament\Resources\Lamarans\Tables\LamaransTable;
use App\Models\Lamaran;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class LamaranResource extends Resource
{
    protected static ?string $model = Lamaran::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-duplicate';

    protected static string|UnitEnum|null $navigationGroup = 'Career';

    protected static ?string $modelLabel = 'Lamaran';

    protected static ?string $pluralModelLabel = 'Lamaran / Pelamar';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('Career');
    }

    public static function getNavigationLabel(): string
    {
        return __('Lamaran / Pelamar');
    }

    public static function getModelLabel(): string
    {
        return __('Lamaran');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Lamaran / Pelamar');
    }

    public static function form(Schema $schema): Schema
    {
        return LamaranForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return LamaransTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLamarans::route('/'),
            'create' => CreateLamaran::route('/create'),
            'edit' => EditLamaran::route('/{record}/edit'),
        ];
    }
}
