<?php

namespace App\Filament\Resources\CareerRecords;

use App\Filament\Resources\CareerRecords\Pages\CreateCareerRecord;
use App\Filament\Resources\CareerRecords\Pages\EditCareerRecord;
use App\Filament\Resources\CareerRecords\Pages\ListCareerRecords;
use App\Filament\Resources\CareerRecords\Schemas\CareerRecordForm;
use App\Filament\Resources\CareerRecords\Tables\CareerRecordsTable;
use App\Models\CareerRecord;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class CareerRecordResource extends Resource
{
    protected static ?string $model = CareerRecord::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    public static function getNavigationGroup(): ?string
    {
        return __('Career');
    }

    public static function getNavigationLabel(): string
    {
        return __('Karir & Promosi');
    }

    public static function getModelLabel(): string
    {
        return __('Catatan Karir');
    }

    public static function form(Schema $schema): Schema
    {
        return CareerRecordForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CareerRecordsTable::configure($table);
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
            'index' => ListCareerRecords::route('/'),
            'create' => CreateCareerRecord::route('/create'),
            'edit' => EditCareerRecord::route('/{record}/edit'),
        ];
    }
}
