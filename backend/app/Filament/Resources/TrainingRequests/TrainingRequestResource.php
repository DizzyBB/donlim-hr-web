<?php

namespace App\Filament\Resources\TrainingRequests;

use App\Filament\Resources\TrainingRequests\Pages\CreateTrainingRequest;
use App\Filament\Resources\TrainingRequests\Pages\EditTrainingRequest;
use App\Filament\Resources\TrainingRequests\Pages\ListTrainingRequests;
use App\Filament\Resources\TrainingRequests\Schemas\TrainingRequestForm;
use App\Filament\Resources\TrainingRequests\Tables\TrainingRequestsTable;
use App\Models\TrainingRequest;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

use UnitEnum;

class TrainingRequestResource extends Resource
{
    protected static ?string $model = TrainingRequest::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|UnitEnum|null $navigationGroup = 'Training Management';

    protected static ?string $modelLabel = 'Pengajuan Training';

    protected static ?string $pluralModelLabel = 'Pengajuan Training & Ruang';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('Training Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Pengajuan Training & Ruang');
    }

    public static function getModelLabel(): string
    {
        return __('Pengajuan Training');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Pengajuan Training & Ruang');
    }

    public static function form(Schema $schema): Schema
    {
        return TrainingRequestForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TrainingRequestsTable::configure($table);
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
            'index' => ListTrainingRequests::route('/'),
            'create' => CreateTrainingRequest::route('/create'),
            'edit' => EditTrainingRequest::route('/{record}/edit'),
        ];
    }
}
