<?php

namespace App\Filament\Resources\HasilUjians;

use App\Filament\Resources\HasilUjians\Pages\CreateHasilUjian;
use App\Filament\Resources\HasilUjians\Pages\EditHasilUjian;
use App\Filament\Resources\HasilUjians\Pages\ListHasilUjians;
use App\Filament\Resources\HasilUjians\Schemas\HasilUjianForm;
use App\Filament\Resources\HasilUjians\Tables\HasilUjiansTable;
use App\Models\HasilUjian;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

use UnitEnum;

class HasilUjianResource extends Resource
{
    protected static ?string $model = HasilUjian::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';

    protected static string|UnitEnum|null $navigationGroup = 'Examination';

    protected static ?string $modelLabel = 'Hasil Ujian';

    protected static ?string $pluralModelLabel = 'Penilaian & Riwayat';

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return __('Examination');
    }

    public static function getNavigationLabel(): string
    {
        return __('Penilaian & Riwayat');
    }

    public static function getModelLabel(): string
    {
        return __('Hasil Ujian');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Penilaian & Riwayat');
    }

    public static function form(Schema $schema): Schema
    {
        return HasilUjianForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HasilUjiansTable::configure($table);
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
            'index' => ListHasilUjians::route('/'),
            'create' => CreateHasilUjian::route('/create'),
            'edit' => EditHasilUjian::route('/{record}/edit'),
        ];
    }
}
