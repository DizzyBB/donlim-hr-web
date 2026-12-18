<?php

namespace App\Filament\Resources\RecruitmentSources;

use App\Filament\Resources\RecruitmentSources\Pages\ListRecruitmentSources;
use App\Models\RecruitmentSource;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class RecruitmentSourceResource extends Resource
{
    protected static ?string $model = RecruitmentSource::class;

    protected static ?string $slug = 'sumber-rekrutmen';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';

    protected static string|UnitEnum|null $navigationGroup = 'Recruitment';

    protected static ?int $navigationSort = 10;

    public static function getNavigationGroup(): ?string
    {
        return __('Recruitment');
    }

    public static function getNavigationLabel(): string
    {
        return __('Sumber Rekrutmen');
    }

    public static function getModelLabel(): string
    {
        return __('Sumber Rekrutmen');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Detail Sumber Rekrutmen'))
                ->columns(2)
                ->schema([
                    TextInput::make('name')->label(__('Nama Sumber'))->required()->maxLength(255),
                    TextInput::make('code')->label(__('Kode'))->maxLength(50)->unique(ignoreRecord: true),
                    TextInput::make('description')->label(__('Keterangan'))->maxLength(255)->columnSpanFull(),
                    Toggle::make('is_active')->label(__('Aktif'))->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('Nama Sumber'))->searchable()->sortable()->weight('bold'),
                TextColumn::make('code')->label(__('Kode'))->badge()->color('info')->searchable(),
                TextColumn::make('lamarans_count')->label(__('Total Pelamar'))->counts('lamarans')->badge()->color('primary')->sortable(),
                TextColumn::make('description')->label(__('Keterangan'))->placeholder('-')->limit(50),
                IconColumn::make('is_active')->label(__('Aktif'))->boolean(),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRecruitmentSources::route('/'),
        ];
    }
}
