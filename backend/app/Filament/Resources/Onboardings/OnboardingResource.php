<?php

namespace App\Filament\Resources\Onboardings;

use App\Filament\Resources\Onboardings\Pages\ListOnboardings;
use App\Models\Karyawan;
use App\Models\Onboarding;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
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

class OnboardingResource extends Resource
{
    protected static ?string $model = Onboarding::class;

    protected static ?string $slug = 'onboardings';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rocket-launch';

    protected static string|UnitEnum|null $navigationGroup = 'Recruitment';

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): ?string
    {
        return __('Recruitment');
    }

    public static function getNavigationLabel(): string
    {
        return __('Onboarding');
    }

    public static function getModelLabel(): string
    {
        return __('Onboarding');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Data Onboarding Karyawan Baru'))
                ->columns(2)
                ->schema([
                    Select::make('karyawan_id')
                        ->label(__('Karyawan Terdaftar (Opsional)'))
                        ->options(fn () => Karyawan::with('user')->orderByDesc('id')->get()->mapWithKeys(fn (Karyawan $k) => [
                            $k->id => ($k->user?->name ?? 'Tanpa Nama')." ({$k->nik})",
                        ])->all())
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function ($state, $set): void {
                            if (! $state) {
                                return;
                            }
                            $k = Karyawan::with('user')->find($state);
                            if ($k) {
                                $set('nama_karyawan', $k->user?->name ?? '');
                                $set('posisi', $k->posisi ?? '');
                            }
                        }),
                    TextInput::make('nama_karyawan')->label(__('Nama Karyawan'))->required()->maxLength(255),
                    TextInput::make('posisi')->label(__('Posisi'))->maxLength(255),
                    DatePicker::make('tanggal_mulai')->label(__('Tanggal Mulai Kerja'))->default(now('Asia/Jakarta')->toDateString()),
                    Select::make('pic_user_id')
                        ->label(__('PIC Onboarding'))
                        ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->preload()
                        ->native(false),
                    TextInput::make('progress_percent')
                        ->label(__('Progres Otomatis (%)'))
                        ->suffix('%')
                        ->disabled(),
                    Textarea::make('catatan')->label(__('Catatan'))->rows(2)->columnSpanFull(),
                ]),
            Section::make(__('Checklist Onboarding'))
                ->description(__('Centang item yang sudah selesai; progres dan status akan terhitung otomatis.'))
                ->schema([
                    Repeater::make('checklist')
                        ->hiddenLabel()
                        ->default(fn () => Onboarding::defaultChecklist())
                        ->columns(12)
                        ->schema([
                            Checkbox::make('done')->label(__('Selesai'))->columnSpan(2),
                            TextInput::make('item')->label(__('Tugas Onboarding'))->required()->columnSpan(6),
                            TextInput::make('note')->label(__('Catatan'))->placeholder('Opsional')->columnSpan(4),
                        ])
                        ->addActionLabel(__('Tambah Item Checklist')),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['karyawan', 'pic']))
            ->columns([
                TextColumn::make('nama_karyawan')
                    ->label(__('Karyawan'))
                    ->weight('bold')
                    ->description(fn (Onboarding $r): ?string => $r->karyawan?->nik ? "NIK: {$r->karyawan->nik}" : null)
                    ->searchable(),
                TextColumn::make('posisi')->label(__('Posisi'))->placeholder('-')->searchable(),
                TextColumn::make('tanggal_mulai')->label(__('Tanggal Masuk'))->date('d M Y')->placeholder('-')->sortable(),
                TextColumn::make('pic.name')->label(__('PIC'))->placeholder('-'),
                TextColumn::make('progress_percent')
                    ->label(__('Progres'))
                    ->badge()
                    ->formatStateUsing(fn ($s): string => ((int) $s).'%')
                    ->color(fn ($s): string => (int) $s >= 100 ? 'success' : ((int) $s > 0 ? 'info' : 'gray'))
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (?string $s): string => match ($s) {
                        'selesai' => __('Selesai'),
                        'berjalan' => __('Berjalan'),
                        default => __('Belum Mulai'),
                    })
                    ->color(fn (?string $s): string => match ($s) {
                        'selesai' => 'success',
                        'berjalan' => 'warning',
                        default => 'gray',
                    }),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'belum_mulai' => __('Belum Mulai'),
                    'berjalan' => __('Berjalan'),
                    'selesai' => __('Selesai'),
                ]),
            ])
            ->recordActions([
                EditAction::make()->label(__('Kelola Checklist')),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOnboardings::route('/'),
        ];
    }
}
