<?php

namespace App\Filament\Resources\TrainingAgreements;

use App\Filament\Resources\TrainingAgreements\Pages\CreateTrainingAgreement;
use App\Filament\Resources\TrainingAgreements\Pages\EditTrainingAgreement;
use App\Filament\Resources\TrainingAgreements\Pages\ListTrainingAgreements;
use App\Filament\Resources\TrainingAgreements\Schemas\TrainingAgreementForm;
use App\Filament\Resources\TrainingAgreements\Tables\TrainingAgreementsTable;
use App\Models\TrainingAgreement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class TrainingAgreementResource extends Resource
{
    protected static ?string $model = TrainingAgreement::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    public static function getNavigationGroup(): ?string
    {
        return __('Training Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Perjanjian Pelatihan');
    }

    public static function getModelLabel(): string
    {
        return __('Perjanjian Pelatihan');
    }

    public static function form(Schema $schema): Schema
    {
        return TrainingAgreementForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TrainingAgreementsTable::configure($table);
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
            'index' => ListTrainingAgreements::route('/'),
            'create' => CreateTrainingAgreement::route('/create'),
            'edit' => EditTrainingAgreement::route('/{record}/edit'),
        ];
    }
}
