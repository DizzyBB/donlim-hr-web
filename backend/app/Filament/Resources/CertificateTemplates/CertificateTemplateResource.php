<?php

namespace App\Filament\Resources\CertificateTemplates;

use App\Filament\Resources\CertificateTemplates\Pages\CreateCertificateTemplate;
use App\Filament\Resources\CertificateTemplates\Pages\EditCertificateTemplate;
use App\Filament\Resources\CertificateTemplates\Pages\ListCertificateTemplates;
use App\Models\CertificateTemplate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CertificateTemplateResource extends Resource
{
    protected static ?string $model = CertificateTemplate::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-swatch';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('Certificate');
    }

    public static function getNavigationLabel(): string
    {
        return __('Template Sertifikat');
    }

    public static function getModelLabel(): string
    {
        return __('Template Sertifikat');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Template Sertifikat');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('background_path')
                    ->label(__('Preview'))
                    ->disk('public')
                    ->height(48)
                    ->width(72),
                TextColumn::make('name')
                    ->label(__('Nama Template / Tema'))
                    ->description(fn (CertificateTemplate $record): ?string => $record->description)
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('orientation')
                    ->label(__('Orientasi'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'portrait' ? 'Portrait' : 'Landscape')
                    ->color('info'),
                IconColumn::make('is_active')
                    ->label(__('Aktif'))
                    ->boolean(),
                TextColumn::make('certificates_count')
                    ->label(__('Digunakan'))
                    ->counts('certificates')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('updated_at')
                    ->label(__('Diperbarui'))
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCertificateTemplates::route('/'),
            'create' => CreateCertificateTemplate::route('/create'),
            'edit' => EditCertificateTemplate::route('/{record}/edit'),
        ];
    }
}
