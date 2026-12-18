<?php

namespace App\Filament\Resources\Interviews;

use App\Filament\Resources\Interviews\Pages\CreateInterview;
use App\Filament\Resources\Interviews\Pages\EditInterview;
use App\Filament\Resources\Interviews\Pages\ListInterviews;
use App\Models\Interview;
use App\Models\Lamaran;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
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

class InterviewResource extends Resource
{
    protected static ?string $model = Interview::class;

    protected static ?string $slug = 'interviews';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|UnitEnum|null $navigationGroup = 'Recruitment';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('Recruitment');
    }

    public static function getNavigationLabel(): string
    {
        return __('Interview');
    }

    public static function getModelLabel(): string
    {
        return __('Interview');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Jadwal Interview'))
                ->columns(2)
                ->schema([
                    Select::make('lamaran_id')
                        ->label(__('Kandidat / Lamaran'))
                        ->options(fn () => Lamaran::latest('id')->get()->mapWithKeys(fn (Lamaran $l) => [
                            $l->id => "{$l->nama_lengkap} — {$l->posisi} ({$l->kode_registrasi})",
                        ])->all())
                        ->required()
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->columnSpanFull(),
                    Select::make('interviewer_user_id')
                        ->label(__('Interviewer'))
                        ->placeholder(__('Pilih'))
                        ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->required(),
                    Select::make('tahap')
                        ->label(__('Jenis'))
                        ->options([
                            'HR Interview' => 'HR Interview',
                            'User Interview' => 'User Interview',
                            'Manajer / Direksi Interview' => 'Manajer / Direksi Interview',
                            'Final Interview' => 'Final Interview',
                        ])
                        ->default('HR Interview')
                        ->native(false)
                        ->required(),
                    DateTimePicker::make('scheduled_at')
                        ->label(__('Tanggal dan waktu'))
                        ->seconds(false)
                        ->required(),
                    TextInput::make('location_or_link')
                        ->label(__('Meeting link'))
                        ->placeholder('https://meet.google.com/... atau lokasi ruangan')
                        ->maxLength(255),
                    Textarea::make('catatan')
                        ->label(__('Catatan'))
                        ->rows(3),
                    Textarea::make('rekomendasi')
                        ->label(__('Rekomendasi'))
                        ->rows(3),
                    Select::make('status')
                        ->label(__('Status'))
                        ->options([
                            'SCHEDULED' => 'SCHEDULED',
                            'COMPLETED' => 'COMPLETED',
                            'RESCHEDULED' => 'RESCHEDULED',
                            'NO SHOW' => 'NO SHOW',
                            'CANCELLED' => 'CANCELLED',
                        ])
                        ->default('SCHEDULED')
                        ->native(false)
                        ->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['lamaran', 'interviewer']))
            ->columns([
                TextColumn::make('lamaran.nama_lengkap')
                    ->label(__('Kandidat / Lamaran'))
                    ->weight('bold')
                    ->description(fn (Interview $r): ?string => $r->lamaran?->posisi)
                    ->searchable(),
                TextColumn::make('interviewer_display')
                    ->label(__('Interviewer'))
                    ->state(fn (Interview $r): string => $r->displayInterviewer()),
                TextColumn::make('tahap')
                    ->label(__('Jenis'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'hr' => 'HR Interview',
                        'user' => 'User Interview',
                        'direksi' => 'Manajer / Direksi Interview',
                        'final' => 'Final Interview',
                        default => (string) ($state ?? '-'),
                    })
                    ->color('info'),
                TextColumn::make('scheduled_at')
                    ->label(__('Tanggal dan waktu'))
                    ->dateTime('d M Y, H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('location_or_link')
                    ->label(__('Meeting link'))
                    ->limit(35)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('catatan')
                    ->label(__('Catatan'))
                    ->limit(35)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('rekomendasi')
                    ->label(__('Rekomendasi'))
                    ->limit(35)
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => strtoupper((string) ($state ?? '-')))
                    ->color(fn (?string $state): string => match (strtoupper((string) ($state ?? ''))) {
                        'COMPLETED', 'SELESAI' => 'success',
                        'SCHEDULED', 'TERJADWAL' => 'info',
                        'RESCHEDULED', 'DIJADWAL_ULANG' => 'warning',
                        default => 'danger',
                    }),
            ])
            ->defaultSort('scheduled_at', 'desc')
            ->filters([
                SelectFilter::make('tahap')
                    ->label(__('Jenis'))
                    ->options([
                        'HR Interview' => 'HR Interview',
                        'User Interview' => 'User Interview',
                        'Manajer / Direksi Interview' => 'Manajer / Direksi Interview',
                        'Final Interview' => 'Final Interview',
                    ]),
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options([
                        'SCHEDULED' => 'SCHEDULED',
                        'COMPLETED' => 'COMPLETED',
                        'RESCHEDULED' => 'RESCHEDULED',
                        'NO SHOW' => 'NO SHOW',
                        'CANCELLED' => 'CANCELLED',
                    ]),
            ])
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
            'index' => ListInterviews::route('/'),
            'create' => CreateInterview::route('/create'),
            'edit' => EditInterview::route('/{record}/edit'),
        ];
    }
}
