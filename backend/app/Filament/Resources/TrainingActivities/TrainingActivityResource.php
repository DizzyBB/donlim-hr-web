<?php

namespace App\Filament\Resources\TrainingActivities;

use App\Filament\Resources\TrainingActivities\Pages\CreateTrainingActivity;
use App\Filament\Resources\TrainingActivities\Pages\EditTrainingActivity;
use App\Filament\Resources\TrainingActivities\Pages\ListTrainingActivities;
use App\Filament\Resources\TrainingActivities\Schemas\TrainingActivityForm;
use App\Filament\Resources\TrainingActivities\Tables\TrainingActivitiesTable;
use App\Models\TrainingActivity;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TrainingActivityResource extends Resource
{
    protected static ?string $model = TrainingActivity::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    public static function getNavigationGroup(): ?string
    {
        return __('Training Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Kegiatan & Anggaran');
    }

    public static function getModelLabel(): string
    {
        return __('Kegiatan & Anggaran');
    }

    public static function form(Schema $schema): Schema
    {
        return TrainingActivityForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TrainingActivitiesTable::configure($table);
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
            'index' => ListTrainingActivities::route('/'),
            'create' => CreateTrainingActivity::route('/create'),
            'edit' => EditTrainingActivity::route('/{record}/edit'),
        ];
    }
}
