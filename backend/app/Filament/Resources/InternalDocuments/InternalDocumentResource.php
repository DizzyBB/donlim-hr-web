<?php

namespace App\Filament\Resources\InternalDocuments;

use App\Filament\Resources\InternalDocuments\Pages\CreateInternalDocument;
use App\Filament\Resources\InternalDocuments\Pages\EditInternalDocument;
use App\Filament\Resources\InternalDocuments\Pages\ListInternalDocuments;
use App\Filament\Resources\InternalDocuments\Schemas\InternalDocumentForm;
use App\Filament\Resources\InternalDocuments\Tables\InternalDocumentsTable;
use App\Models\InternalDocument;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class InternalDocumentResource extends Resource
{
    protected static ?string $model = InternalDocument::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-folder-open';

    public static function getNavigationGroup(): ?string
    {
        return __('Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Internal Documents');
    }

    public static function getModelLabel(): string
    {
        return __('Dokumen Internal');
    }

    public static function form(Schema $schema): Schema
    {
        return InternalDocumentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return InternalDocumentsTable::configure($table);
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
            'index' => ListInternalDocuments::route('/'),
            'create' => CreateInternalDocument::route('/create'),
            'edit' => EditInternalDocument::route('/{record}/edit'),
        ];
    }
}
