<?php

namespace App\Filament\Resources\PemberkasanMcus;

use App\Filament\Resources\PemberkasanMcus\Pages\CreatePemberkasanMcu;
use App\Filament\Resources\PemberkasanMcus\Pages\EditPemberkasanMcu;
use App\Filament\Resources\PemberkasanMcus\Pages\ListPemberkasanMcus;
use App\Filament\Resources\PemberkasanMcus\Schemas\PemberkasanMcuForm;
use App\Filament\Resources\PemberkasanMcus\Tables\PemberkasanMcusTable;
use App\Models\PemberkasanMcu;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PemberkasanMcuResource extends Resource
{
    protected static ?string $model = PemberkasanMcu::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Career';

    protected static ?string $modelLabel = 'Pemberkasan & MCU';

    protected static ?string $pluralModelLabel = 'Pemberkasan & MCU';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('Career');
    }

    public static function getNavigationLabel(): string
    {
        return __('Pemberkasan & MCU');
    }

    public static function getModelLabel(): string
    {
        return __('Pemberkasan & MCU');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Pemberkasan & MCU');
    }

    public static function form(Schema $schema): Schema
    {
        return PemberkasanMcuForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PemberkasanMcusTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPemberkasanMcus::route('/'),
            'create' => CreatePemberkasanMcu::route('/create'),
            'edit' => EditPemberkasanMcu::route('/{record}/edit'),
        ];
    }
}
