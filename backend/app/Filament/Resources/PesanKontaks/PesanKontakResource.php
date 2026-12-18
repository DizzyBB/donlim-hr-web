<?php

namespace App\Filament\Resources\PesanKontaks;

use App\Filament\Resources\PesanKontaks\Pages\CreatePesanKontak;
use App\Filament\Resources\PesanKontaks\Pages\EditPesanKontak;
use App\Filament\Resources\PesanKontaks\Pages\ListPesanKontaks;
use App\Models\PesanKontak;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class PesanKontakResource extends Resource
{
    protected static ?string $model = PesanKontak::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string|UnitEnum|null $navigationGroup = 'Career';

    protected static ?string $modelLabel = 'Pesan Kontak';

    protected static ?string $pluralModelLabel = 'Pesan Kontak';

    protected static ?int $navigationSort = 6;

    public static function getModelLabel(): string
    {
        return __('Pesan Kontak');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Pesan Kontak');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Career');
    }

    public static function getNavigationLabel(): string
    {
        return __('Pesan Kontak');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('status', PesanKontak::STATUS_BARU)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Informasi Pengirim'))
                    ->icon('heroicon-o-user')
                    ->columns(2)
                    ->schema([
                        TextInput::make('kode_inquiry')
                            ->label(fn () => __('Kode Inquiry'))
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Otomatis saat disimpan')
                            ->columnSpanFull(),
                        TextInput::make('nama')
                            ->label(fn () => __('Nama Lengkap'))
                            ->required()
                            ->maxLength(150),
                        TextInput::make('perusahaan')
                            ->label(fn () => __('Perusahaan / Instansi'))
                            ->maxLength(150),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(150),
                        TextInput::make('telepon')
                            ->label(fn () => __('No. Telepon / WhatsApp'))
                            ->tel()
                            ->maxLength(50),
                        Select::make('topik')
                            ->label(fn () => __('Kategori Keperluan'))
                            ->options(PesanKontak::topikOptions())
                            ->default('b2b-oem')
                            ->native(false)
                            ->required(),
                        Select::make('status')
                            ->label('Status')
                            ->options(PesanKontak::statusOptions())
                            ->default(PesanKontak::STATUS_BARU)
                            ->native(false)
                            ->required(),
                        Textarea::make('pesan')
                            ->label(fn () => __('Isi Pesan'))
                            ->rows(4)
                            ->required()
                            ->columnSpanFull(),
                    ]),
                Section::make(fn () => __('Tindak Lanjut Admin / HR'))
                    ->icon('heroicon-o-chat-bubble-left-ellipsis')
                    ->schema([
                        Textarea::make('catatan_admin')
                            ->label(fn () => __('Catatan Internal Admin'))
                            ->rows(3)
                            ->placeholder('Catat hasil tindak lanjut atau balasan yang sudah dikirim...'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode_inquiry')
                    ->label(fn () => __('Kode'))
                    ->badge()
                    ->color('primary')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nama')
                    ->label(fn () => __('Pengirim'))
                    ->description(fn (PesanKontak $record): string => trim(($record->perusahaan ? $record->perusahaan.' · ' : '').$record->email))
                    ->searchable(['nama', 'perusahaan', 'email'])
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('telepon')
                    ->label(fn () => __('Telepon'))
                    ->placeholder('-')
                    ->copyable()
                    ->toggleable(),
                TextColumn::make('topik')
                    ->label(fn () => __('Kategori Keperluan'))
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (string $state): string => PesanKontak::topikOptions()[$state] ?? $state),
                TextColumn::make('pesan')
                    ->label(fn () => __('Ringkasan Pesan'))
                    ->limit(55)
                    ->tooltip(fn (PesanKontak $record): string => $record->pesan)
                    ->searchable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        PesanKontak::STATUS_SELESAI => 'success',
                        PesanKontak::STATUS_DIPROSES => 'info',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => PesanKontak::statusOptions()[$state] ?? $state)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(fn () => __('Masuk Pada'))
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(PesanKontak::statusOptions()),
                SelectFilter::make('topik')
                    ->label(fn () => __('Kategori Keperluan'))
                    ->options(PesanKontak::topikOptions()),
            ])
            ->defaultSort('created_at', 'desc')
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
            'index' => ListPesanKontaks::route('/'),
            'create' => CreatePesanKontak::route('/create'),
            'edit' => EditPesanKontak::route('/{record}/edit'),
        ];
    }
}
