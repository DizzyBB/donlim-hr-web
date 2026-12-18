<?php

namespace App\Filament\Resources\Blacklists;

use App\Filament\Resources\Blacklists\Pages\CreateBlacklist;
use App\Filament\Resources\Blacklists\Pages\EditBlacklist;
use App\Filament\Resources\Blacklists\Pages\ListBlacklists;
use App\Models\Blacklist;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class BlacklistResource extends Resource
{
    protected static ?string $model = Blacklist::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-no-symbol';

    protected static string|UnitEnum|null $navigationGroup = 'Career';

    protected static ?string $modelLabel = 'Blacklist';

    protected static ?string $pluralModelLabel = 'Blacklist';

    protected static ?int $navigationSort = 8;

    public static function getModelLabel(): string
    {
        return __('Blacklist');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Blacklist');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Career');
    }

    public static function getNavigationLabel(): string
    {
        return __('Blacklist');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::active()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Identitas Terdaftar'))
                    ->icon('heroicon-o-identification')
                    ->columns(2)
                    ->schema([
                        TextInput::make('nama')
                            ->label(fn () => __('Nama Lengkap'))
                            ->required()
                            ->maxLength(150),
                        TextInput::make('nik')
                            ->label('NIK / No. KTP')
                            ->maxLength(32)
                            ->helperText('Identitas utama untuk mendeteksi pendaftaran/lamaran ulang.'),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->maxLength(150),
                        TextInput::make('no_hp')
                            ->label(fn () => __('No. HP / WhatsApp'))
                            ->tel()
                            ->maxLength(50),
                        Select::make('sumber')
                            ->label(fn () => __('Sumber Data'))
                            ->options(Blacklist::sumberOptions())
                            ->default(Blacklist::SUMBER_MANUAL)
                            ->native(false)
                            ->required(),
                        Select::make('status')
                            ->label('Status')
                            ->options(Blacklist::statusOptions())
                            ->default(Blacklist::STATUS_AKTIF)
                            ->native(false)
                            ->required(),
                        TextInput::make('posisi_terakhir')
                            ->label(fn () => __('Posisi Terakhir'))
                            ->maxLength(150)
                            ->placeholder('Opsional (untuk eks-karyawan)'),
                        TextInput::make('departemen_terakhir')
                            ->label(fn () => __('Departemen Terakhir'))
                            ->maxLength(150)
                            ->placeholder('Opsional (untuk eks-karyawan)'),
                    ]),

                Section::make(fn () => __('Detail & Masa Berlaku Blacklist'))
                    ->icon('heroicon-o-shield-exclamation')
                    ->columns(2)
                    ->schema([
                        Select::make('kategori')
                            ->label(fn () => __('Kategori Alasan'))
                            ->options(Blacklist::kategoriOptions())
                            ->default('pelanggaran_disiplin')
                            ->native(false)
                            ->required(),
                        Select::make('tipe')
                            ->label(fn () => __('Tipe Blacklist'))
                            ->options(Blacklist::tipeOptions())
                            ->default(Blacklist::TIPE_PERMANEN)
                            ->native(false)
                            ->live()
                            ->required(),
                        DatePicker::make('berlaku_sampai')
                            ->label(fn () => __('Berlaku Sampai'))
                            ->native(false)
                            ->displayFormat('d M Y')
                            ->visible(fn (Get $get): bool => $get('tipe') === Blacklist::TIPE_SEMENTARA)
                            ->required(fn (Get $get): bool => $get('tipe') === Blacklist::TIPE_SEMENTARA)
                            ->helperText('Setelah tanggal ini lewat, blokir otomatis berakhir.'),
                        FileUpload::make('bukti_path')
                            ->label(fn () => __('Lampiran Bukti (Opsional)'))
                            ->disk('public')
                            ->directory('blacklist-bukti')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(5120)
                            ->downloadable()
                            ->openable(),
                        Textarea::make('alasan')
                            ->label(fn () => __('Alasan & Kronologi'))
                            ->rows(3)
                            ->required()
                            ->columnSpanFull()
                            ->placeholder('Jelaskan alasan dimasukkannya ke daftar hitam...'),
                        Textarea::make('alasan_pencabutan')
                            ->label(fn () => __('Alasan Pencabutan'))
                            ->rows(2)
                            ->visible(fn (Get $get): bool => $get('status') === Blacklist::STATUS_DICABUT)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')
                    ->label(fn () => __('Nama & Identitas'))
                    ->description(fn (Blacklist $record): string => collect([
                        filled($record->nik) ? "NIK: {$record->nik}" : null,
                        filled($record->email) ? $record->email : null,
                        filled($record->no_hp) ? $record->no_hp : null,
                    ])->filter()->implode(' • '))
                    ->searchable(['nama', 'nik', 'email', 'no_hp'])
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('sumber')
                    ->label(fn () => __('Sumber'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Blacklist::sumberOptions()[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        Blacklist::SUMBER_KARYAWAN => 'warning',
                        Blacklist::SUMBER_KANDIDAT => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('kategori')
                    ->label(fn () => __('Kategori'))
                    ->formatStateUsing(fn (string $state): string => Blacklist::kategoriOptions()[$state] ?? $state)
                    ->description(fn (Blacklist $record): ?string => $record->alasan)
                    ->wrap()
                    ->limit(60),
                TextColumn::make('tipe')
                    ->label(fn () => __('Masa Berlaku'))
                    ->badge()
                    ->formatStateUsing(fn (Blacklist $record): string => $record->tipe === Blacklist::TIPE_SEMENTARA && $record->berlaku_sampai
                        ? 's/d '.$record->berlaku_sampai->format('d M Y')
                        : 'Permanen')
                    ->color(fn (Blacklist $record): string => $record->tipe === Blacklist::TIPE_PERMANEN ? 'danger' : 'warning'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (Blacklist $record): string => match (true) {
                        $record->status === Blacklist::STATUS_DICABUT => 'Dicabut',
                        ! $record->isCurrentlyActive() => 'Kedaluwarsa',
                        default => 'Aktif',
                    })
                    ->color(fn (Blacklist $record): string => match (true) {
                        $record->status === Blacklist::STATUS_DICABUT => 'gray',
                        ! $record->isCurrentlyActive() => 'success',
                        default => 'danger',
                    }),
                TextColumn::make('pembuat.name')
                    ->label(fn () => __('Oleh'))
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(fn () => __('Tanggal'))
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('sumber')
                    ->label(fn () => __('Sumber'))
                    ->options(Blacklist::sumberOptions()),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(Blacklist::statusOptions()),
                SelectFilter::make('tipe')
                    ->label(fn () => __('Tipe'))
                    ->options(Blacklist::tipeOptions()),
                SelectFilter::make('kategori')
                    ->label(fn () => __('Kategori'))
                    ->options(Blacklist::kategoriOptions()),
            ])
            ->recordActions([
                ViewAction::make()->label(fn () => __('Lihat')),
                Action::make('cabut')
                    ->label(__('Cabut'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Blacklist $record): bool => $record->status === Blacklist::STATUS_AKTIF)
                    ->modalHeading(fn (Blacklist $record): string => __('Cabut Blacklist: :name', ['name' => $record->nama]))
                    ->form([
                        Textarea::make('alasan_pencabutan')
                            ->label(__('Alasan Pencabutan'))
                            ->required()
                            ->rows(3)
                            ->placeholder(__('Jelaskan alasan pencabutan blacklist...')),
                    ])
                    ->action(function (Blacklist $record, array $data): void {
                        $record->update([
                            'status' => Blacklist::STATUS_DICABUT,
                            'dicabut_oleh' => auth()->id(),
                            'dicabut_pada' => now(),
                            'alasan_pencabutan' => $data['alasan_pencabutan'],
                        ]);

                        Notification::make()
                            ->title(__('Blacklist dicabut'))
                            ->body(__(':name telah dicabut dari daftar hitam.', ['name' => $record->nama]))
                            ->success()
                            ->send();
                    }),
                Action::make('aktifkanKembali')
                    ->label(__('Aktifkan'))
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (Blacklist $record): bool => $record->status === Blacklist::STATUS_DICABUT)
                    ->requiresConfirmation()
                    ->action(function (Blacklist $record): void {
                        $record->update([
                            'status' => Blacklist::STATUS_AKTIF,
                            'dicabut_oleh' => null,
                            'dicabut_pada' => null,
                        ]);

                        Notification::make()
                            ->title(__('Blacklist diaktifkan kembali'))
                            ->warning()
                            ->send();
                    }),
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
            'index' => ListBlacklists::route('/'),
            'create' => CreateBlacklist::route('/create'),
            'edit' => EditBlacklist::route('/{record}/edit'),
        ];
    }
}
