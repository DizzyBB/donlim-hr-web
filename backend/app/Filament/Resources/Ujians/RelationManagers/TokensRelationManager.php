<?php

namespace App\Filament\Resources\Ujians\RelationManagers;

use App\Models\UjianToken;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class TokensRelationManager extends RelationManager
{
    protected static string $relationship = 'tokens';

    protected static ?string $title = 'Token Ujian Terkait';

    protected static ?string $modelLabel = 'Token';

    protected static ?bool $isLazyLoaded = false;

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('Token Ujian Terkait');
    }

    public static function getModelLabel(): string
    {
        return __('Token');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('token')
                            ->label(fn () => __('Kode Token'))
                            ->required()
                            ->maxLength(50)
                            ->default(fn () => strtoupper(Str::random(6)))
                            ->suffixAction(
                                Action::make('generateRandom')
                                    ->icon('heroicon-m-arrow-path')
                                    ->tooltip(fn () => __('Generate Acak'))
                                    ->action(function ($set) {
                                        $set('token', strtoupper(Str::random(6)));
                                    })
                            ),
                        TextInput::make('keterangan')
                            ->label(fn () => __('Keterangan / Sesi'))
                            ->placeholder(fn () => __('Contoh: Sesi Pagi / Batch 1'))
                            ->maxLength(255),
                        Toggle::make('is_active')
                            ->label(fn () => __('Status Token Aktif'))
                            ->default(true),
                        TextInput::make('kuota_penggunaan')
                            ->label(fn () => __('Batas Kuota'))
                            ->numeric()
                            ->minValue(1)
                            ->placeholder(fn () => __('Tak terbatas'))
                            ->suffix(fn () => __('Peserta')),
                        DateTimePicker::make('masa_berlaku_mulai')
                            ->label(fn () => __('Mulai Berlaku'))
                            ->seconds(false),
                        DateTimePicker::make('masa_berlaku_selesai')
                            ->label(fn () => __('Berakhir'))
                            ->seconds(false),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('token')
            ->columns([
                TextColumn::make('token')
                    ->label(fn () => __('Kode Token'))
                    ->badge()
                    ->color('warning')
                    ->copyable()
                    ->copyMessage(fn () => __('Token disalin!'))
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('keterangan')
                    ->label(fn () => __('Keterangan'))
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label(fn () => __('Status'))
                    ->state(fn (UjianToken $record): string => __($record->status_label))
                    ->badge()
                    ->color(fn (UjianToken $record): string => $record->status_color),
                TextColumn::make('penggunaan')
                    ->label(fn () => __('Penggunaan'))
                    ->state(function (UjianToken $record): string {
                        $kuota = $record->kuota_penggunaan ? $record->kuota_penggunaan . ' ' . __('Peserta') : '∞ (' . __('Tanpa batas') . ')';
                        return "{$record->jumlah_digunakan} / {$kuota}";
                    })
                    ->badge(),
                IconColumn::make('is_active')
                    ->label(fn () => __('Aktif'))
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(fn () => __('Tambah Token')),
            ])
            ->recordActions([
                Action::make('regenerate')
                    ->label(fn () => __('Generate Ulang'))
                    ->icon('heroicon-m-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (UjianToken $record): void {
                        $newToken = strtoupper(Str::random(6));
                        $record->update(['token' => $newToken]);
                        Notification::make()
                            ->title(__('Token Berhasil Diperbarui'))
                            ->body(__('Token baru: :token', ['token' => $newToken]))
                            ->success()
                            ->send();
                    }),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
