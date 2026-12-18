<?php

namespace App\Filament\Resources\Psikotes;

use App\Filament\Resources\Psikotes\Pages\CreatePsikotes;
use App\Filament\Resources\Psikotes\Pages\EditPsikotes;
use App\Filament\Resources\Psikotes\Pages\ListPsikotes;
use App\Models\Psikotes;
use App\Models\Ujian;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PsikotesResource extends Resource
{
    protected static ?string $model = Psikotes::class;

    protected static ?string $slug = 'psikotes';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-puzzle-piece';

    protected static string|UnitEnum|null $navigationGroup = 'Examination';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('Examination');
    }

    public static function getNavigationLabel(): string
    {
        return __('Psikotes');
    }

    public static function getModelLabel(): string
    {
        return __('Psikotes');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Psikotes');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('view_psikotes') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('create_psikotes') ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('edit_psikotes') ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('delete_psikotes') ?? false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama_ujian')
                    ->label(fn () => __('Nama Psikotes'))
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('tipe_ujian')
                    ->label(fn () => __('Format'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => $state === Ujian::TIPE_KRAEPELIN ? 'Kraepelin' : 'Standar')
                    ->color(fn (?string $state): string => $state === Ujian::TIPE_KRAEPELIN ? 'primary' : 'info'),
                TextColumn::make('durasi_menit')
                    ->label(fn () => __('Durasi'))
                    ->suffix(' menit')
                    ->sortable(),
                TextColumn::make('butir_soal')
                    ->label(fn () => __('Jumlah Soal'))
                    ->state(fn (Psikotes $record): int => is_array($record->butir_soal) ? count($record->butir_soal) : 0)
                    ->badge()
                    ->color('gray'),
                TextColumn::make('created_at')
                    ->label(fn () => __('Dibuat'))
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([
                EditAction::make()
                    ->label(fn () => __('Kelola')),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPsikotes::route('/'),
            'create' => CreatePsikotes::route('/create'),
            'edit' => EditPsikotes::route('/{record}/edit'),
        ];
    }
}
