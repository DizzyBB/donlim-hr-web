<?php

namespace App\Filament\Resources\UjianTokens;

use App\Filament\Resources\UjianTokens\Pages\CreateUjianToken;
use App\Filament\Resources\UjianTokens\Pages\EditUjianToken;
use App\Filament\Resources\UjianTokens\Pages\ListUjianTokens;
use App\Filament\Resources\UjianTokens\Schemas\UjianTokenForm;
use App\Filament\Resources\UjianTokens\Tables\UjianTokensTable;
use App\Models\UjianToken;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class UjianTokenResource extends Resource
{
    protected static ?string $model = UjianToken::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-key';

    protected static string|UnitEnum|null $navigationGroup = 'Examination';

    protected static ?string $modelLabel = 'Token';

    protected static ?string $pluralModelLabel = 'Manajemen Token';

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('Examination');
    }

    public static function getNavigationLabel(): string
    {
        $user = auth()->user();
        $canUjian = $user?->can('view_ujian_tokens') ?? false;
        $canPsikotes = $user?->can('view_psikotes_tokens') ?? false;

        if ($canPsikotes && ! $canUjian) {
            return __('Token Psikotes');
        }
        if ($canUjian && ! $canPsikotes) {
            return __('Token Daftar Ujian');
        }

        return __('Manajemen Token');
    }

    public static function getModelLabel(): string
    {
        $user = auth()->user();
        $canUjian = $user?->can('view_ujian_tokens') ?? false;
        $canPsikotes = $user?->can('view_psikotes_tokens') ?? false;

        if ($canPsikotes && ! $canUjian) {
            return __('Token Psikotes');
        }
        if ($canUjian && ! $canPsikotes) {
            return __('Token Daftar Ujian');
        }

        return __('Token');
    }

    public static function getPluralModelLabel(): string
    {
        return self::getNavigationLabel();
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['ujian', 'psikotes']);
        $user = auth()->user();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        $canUjian = $user->can('view_ujian_tokens');
        $canPsikotes = $user->can('view_psikotes_tokens');

        if ($canUjian && $canPsikotes) {
            return $query;
        }

        if ($canPsikotes) {
            return $query->onlyPsikotes();
        }

        if ($canUjian) {
            return $query->onlyUjian();
        }

        return $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return UjianTokenForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UjianTokensTable::configure($table);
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
            'index' => ListUjianTokens::route('/'),
            'create' => CreateUjianToken::route('/create'),
            'edit' => EditUjianToken::route('/{record}/edit'),
        ];
    }
}
