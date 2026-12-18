<?php

namespace App\Filament\Resources\RecruitmentNeeds;

use App\Filament\Resources\Lowongans\LowonganResource;
use App\Filament\Resources\RecruitmentNeeds\Pages\CreateRecruitmentNeed;
use App\Filament\Resources\RecruitmentNeeds\Pages\EditRecruitmentNeed;
use App\Filament\Resources\RecruitmentNeeds\Pages\ListRecruitmentNeeds;
use App\Models\Departemen;
use App\Models\Lowongan;
use App\Models\RecruitmentNeed;
use App\Models\RecruitmentSource;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class RecruitmentNeedResource extends Resource
{
    protected static ?string $model = RecruitmentNeed::class;

    protected static ?string $slug = 'kebutuhan-rekrutmen';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string|UnitEnum|null $navigationGroup = 'Recruitment';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('Recruitment');
    }

    public static function getNavigationLabel(): string
    {
        return __('Kebutuhan Rekrutmen');
    }

    public static function getModelLabel(): string
    {
        return __('Kebutuhan Rekrutmen');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make(__('Informasi Permintaan & Posisi'))
                ->icon('heroicon-o-clipboard-document-list')
                ->columns(1)
                ->schema([
                    Select::make('status')
                        ->label(__('Status'))
                        ->placeholder(__('Pilih'))
                        ->options([
                            'DRAFT' => 'DRAFT',
                            'SUBMITTED' => 'SUBMITTED',
                            'APPROVED' => 'APPROVED',
                            'OPEN' => 'OPEN',
                            'ON PROCESS' => 'ON PROCESS',
                            'FULFILLED' => 'FULFILLED',
                            'ON HOLD' => 'ON HOLD',
                            'CANCELLED' => 'CANCELLED',
                            'CLOSED' => 'CLOSED',
                        ])
                        ->default('SUBMITTED')
                        ->native(false)
                        ->required(),
                    DatePicker::make('tanggal')
                        ->label(__('Tanggal'))
                        ->default(now('Asia/Jakarta')->toDateString())
                        ->required(),
                    Select::make('departemen_id')
                        ->label(__('Departemen'))
                        ->options(fn () => Departemen::orderBy('nama')->pluck('nama', 'id')->all())
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if ($state) {
                                $set('departemen_nama', Departemen::whereKey($state)->value('nama'));
                            }
                        }),
                    TextInput::make('posisi')
                        ->label(__('Posisi yang dibutuhkan'))
                        ->required()
                        ->maxLength(255),
                    TextInput::make('manager_perekrutan')
                        ->label(__('Manager Perekrutan'))
                        ->maxLength(150),
                    TextInput::make('jumlah_dibutuhkan')
                        ->label(__('Jumlah Kebutuhan'))
                        ->numeric()
                        ->minValue(1)
                        ->default(1)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Get $get, Set $set): void {
                            $need = max(0, (int) ($get('jumlah_dibutuhkan') ?? 0));
                            $onb = max(0, (int) ($get('jumlah_onboarding') ?? 0));
                            $set('kekurangan', max(0, $need - $onb));
                        })
                        ->required(),
                    Select::make('sumber_perekrutan')
                        ->label(__('Sumber perekrutan'))
                        ->options(fn () => RecruitmentSource::where('is_active', true)->orderBy('name')->pluck('name', 'name')->all())
                        ->searchable()
                        ->preload()
                        ->native(false),
                    Select::make('urgensi')
                        ->label(__('Urgensi'))
                        ->options([
                            'Rendah' => 'Rendah',
                            'Normal' => 'Normal',
                            'Tinggi' => 'Tinggi',
                            'Mendesak' => 'Mendesak',
                        ])
                        ->default('Normal')
                        ->native(false),
                    Select::make('tipe_personil')
                        ->label(__('Tipe personil/karyawan'))
                        ->options([
                            'Karyawan Tetap (PKWTT)' => 'Karyawan Tetap (PKWTT)',
                            'Kontrak (PKWT)' => 'Kontrak (PKWT)',
                            'Operator / Harian' => 'Operator / Harian',
                            'Magang / Internship' => 'Magang / Internship',
                        ])
                        ->native(false),
                    TextInput::make('lokasi_kerja')
                        ->label(__('Lokasi kerja'))
                        ->default('JIPS Demak, Jawa Tengah')
                        ->maxLength(200),
                    TextInput::make('kisaran_gaji')
                        ->label(__('Kisaran gaji'))
                        ->placeholder('Contoh: Rp 5.000.000 - Rp 7.000.000')
                        ->maxLength(150),
                    Select::make('pic_user_id')
                        ->label(__('PIC HR'))
                        ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if ($state) {
                                $set('pic_hr', User::whereKey($state)->value('name'));
                            }
                        }),
                ]),

            Section::make(__('Persyaratan & Kualifikasi Kandidat'))
                ->icon('heroicon-o-academic-cap')
                ->columns(1)
                ->schema([
                    Select::make('kemampuan_bahasa_mandarin')
                        ->label(__('Kemampuan berbahasa mandarin'))
                        ->options([
                            'Tidak Wajib' => 'Tidak Wajib',
                            'Dasar' => 'Dasar',
                            'Menengah' => 'Menengah',
                            'Fasih / Aktif' => 'Fasih / Aktif',
                            'Native' => 'Native',
                        ])
                        ->default('Tidak Wajib')
                        ->native(false),
                    TextInput::make('kemampuan_berbahasa')
                        ->label(__('Kemampuan berbahasa'))
                        ->placeholder('Contoh: Indonesia, Inggris')
                        ->maxLength(150),
                    Select::make('pendidikan_minimal')
                        ->label(__('Pendidikan Minimal'))
                        ->options([
                            'SD / SMP' => 'SD / SMP',
                            'SMA / SMK' => 'SMA / SMK',
                            'D3' => 'D3',
                            'S1' => 'S1',
                            'S2' => 'S2',
                        ])
                        ->native(false),
                    TextInput::make('usia_maksimal')
                        ->label(__('Usia Maksimal'))
                        ->numeric()
                        ->minValue(17)
                        ->maxValue(70)
                        ->suffix('Tahun'),
                    TextInput::make('persyaratan_jurusan')
                        ->label(__('Persyaratan Jurusan'))
                        ->maxLength(200),
                    TextInput::make('keterampilan_kunci')
                        ->label(__('Ketrampilan Kunci'))
                        ->maxLength(500),
                    Textarea::make('persyaratan_posisi')
                        ->label(__('Persyaratan Posisi'))
                        ->rows(2)
                        ->columnSpanFull(),
                    Textarea::make('tanggung_jawab')
                        ->label(__('Tanggung Jawab'))
                        ->rows(2)
                        ->columnSpanFull(),
                    Textarea::make('deskripsi_pekerjaan')
                        ->label(__('Deskripsi pekerjaan'))
                        ->rows(2)
                        ->columnSpanFull(),
                    Textarea::make('alasan_rekrutmen')
                        ->label(__('Alasan rekrutmen'))
                        ->rows(2)
                        ->columnSpanFull(),
                ]),

            Section::make(__('Jadwal, Persetujuan & Realisasi Rekrutmen'))
                ->icon('heroicon-o-check-badge')
                ->columns(1)
                ->schema([
                    TextInput::make('pewawancara_user')
                        ->label(__('Pewawancara User'))
                        ->maxLength(150),
                    Select::make('status_rekrutmen')
                        ->label(__('Status Rekrutmen'))
                        ->options([
                            'Belum Dimulai' => 'Belum Dimulai',
                            'Proses Pencarian' => 'Proses Pencarian',
                            'Interview' => 'Interview',
                            'MCU' => 'MCU',
                            'Offering' => 'Offering',
                            'Selesai' => 'Selesai',
                            'Ditunda' => 'Ditunda',
                            'Dibatalkan' => 'Dibatalkan',
                        ])
                        ->default('Belum Dimulai')
                        ->native(false),
                    DatePicker::make('perkiraan_datang')
                        ->label(__('Perkiraan datang')),
                    DatePicker::make('waktu_kedatangan')
                        ->label(__('Waktu Kedatangan')),
                    DatePicker::make('waktu_datang_sebenarnya')
                        ->label(__('Waktu datang Sebenarnya')),
                    TextInput::make('jumlah_sudah_selesai')
                        ->label(__('Jumlah Sudah Selesai'))
                        ->numeric()
                        ->minValue(0)
                        ->default(0),
                    TextInput::make('jumlah_onboarding')
                        ->label(__('Jumlah onboarding'))
                        ->numeric()
                        ->minValue(0)
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Get $get, Set $set): void {
                            $need = max(0, (int) ($get('jumlah_dibutuhkan') ?? 0));
                            $onb = max(0, (int) ($get('jumlah_onboarding') ?? 0));
                            $set('kekurangan', max(0, $need - $onb));
                        }),
                    TextInput::make('kekurangan')
                        ->label(__('Kekurangan'))
                        ->numeric()
                        ->minValue(0)
                        ->default(1)
                        ->readOnly(),
                    TextInput::make('pemohon')
                        ->label(__('Pemohon'))
                        ->maxLength(150),
                    TextInput::make('kepala_unit')
                        ->label(__('Kepala Unit'))
                        ->maxLength(150),
                    Select::make('persetujuan_kepala_unit')
                        ->label(__('Setuju atau tidak'))
                        ->options([
                            'Menunggu' => 'Menunggu',
                            'Setuju' => 'Setuju',
                            'Tidak Setuju' => 'Tidak Setuju',
                        ])
                        ->default('Menunggu')
                        ->native(false),
                    Textarea::make('keterangan')
                        ->label(__('KETERANGAN'))
                        ->rows(2)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['departemen', 'pic', 'lowongan']))
            ->columns([
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => strtoupper((string) $state))
                    ->color(fn (?string $state): string => match (strtoupper((string) $state)) {
                        'FULFILLED' => 'success',
                        'APPROVED', 'OPEN', 'ON PROCESS', 'IN_PROGRESS' => 'info',
                        'SUBMITTED', 'PENDING', 'ON HOLD' => 'warning',
                        'CANCELLED', 'REJECTED', 'CLOSED' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('departemen_display')
                    ->label('Departemen')
                    ->state(fn (RecruitmentNeed $r): string => $r->departemen?->nama ?? $r->departemen_nama ?? '-')
                    ->searchable(['departemen_nama']),
                TextColumn::make('posisi')
                    ->label('Posisi yang dibutuhkan')
                    ->weight('bold')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('manager_perekrutan')
                    ->label('Manager Perekrutan')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('jumlah_dibutuhkan')
                    ->label('Jumlah Kebutuhan')
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('sumber_perekrutan')
                    ->label('Sumber perekrutan')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('urgensi')
                    ->label('Urgensi')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Mendesak' => 'danger',
                        'Tinggi' => 'warning',
                        'Normal' => 'info',
                        default => 'gray',
                    })
                    ->placeholder('-'),
                TextColumn::make('kemampuan_bahasa_mandarin')
                    ->label('Kemampuan berbahasa mandarin')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('kemampuan_berbahasa')
                    ->label('Kemampuan berbahasa')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('pendidikan_minimal')
                    ->label('Pendidikan Minimal')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('usia_maksimal')
                    ->label('Usia Maksimal')
                    ->suffix(' thn')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('keterampilan_kunci')
                    ->label('Ketrampilan Kunci')
                    ->limit(35)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('persyaratan_jurusan')
                    ->label('Persyaratan Jurusan')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('persyaratan_posisi')
                    ->label('Persyaratan Posisi')
                    ->limit(35)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('perkiraan_datang')
                    ->label('Perkiraan datang')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('tanggung_jawab')
                    ->label('Tanggung Jawab')
                    ->limit(35)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('kisaran_gaji')
                    ->label('Kisaran gaji')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('pewawancara_user')
                    ->label('Pewawancara User')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('jumlah_sudah_selesai')
                    ->label('Jumlah Sudah Selesai')
                    ->numeric()
                    ->alignCenter()
                    ->toggleable(),
                TextColumn::make('waktu_kedatangan')
                    ->label('Waktu Kedatangan')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('waktu_datang_sebenarnya')
                    ->label('Waktu datang Sebenarnya')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status_rekrutmen')
                    ->label('Status Rekrutmen')
                    ->badge()
                    ->color('info')
                    ->placeholder('-'),
                TextColumn::make('pemohon')
                    ->label('Pemohon')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('kepala_unit')
                    ->label('Kepala Unit')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('persetujuan_kepala_unit')
                    ->label('Setuju atau tidak')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Setuju' => 'success',
                        'Tidak Setuju' => 'danger',
                        default => 'warning',
                    })
                    ->placeholder('-'),
                TextColumn::make('tipe_personil')
                    ->label('Tipe personil/karyawan')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('jumlah_onboarding')
                    ->label('Jumlah onboarding')
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('kekurangan')
                    ->label('Kekurangan')
                    ->numeric()
                    ->badge()
                    ->color(fn ($state): string => (int) $state === 0 ? 'success' : 'warning')
                    ->alignCenter(),
                TextColumn::make('keterangan')
                    ->label('KETERANGAN')
                    ->limit(35)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('lokasi_kerja')
                    ->label('Lokasi kerja')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('pic_hr_display')
                    ->label('PIC HR')
                    ->state(fn (RecruitmentNeed $r): string => $r->pic?->name ?? $r->pic_hr ?? '-')
                    ->searchable(['pic_hr']),
                TextColumn::make('alasan_rekrutmen')
                    ->label('Alasan rekrutmen')
                    ->limit(35)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deskripsi_pekerjaan')
                    ->label('Deskripsi pekerjaan')
                    ->limit(35)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                SelectFilter::make('status')->options([
                    'DRAFT' => 'DRAFT',
                    'SUBMITTED' => 'SUBMITTED',
                    'APPROVED' => 'APPROVED',
                    'OPEN' => 'OPEN',
                    'ON PROCESS' => 'ON PROCESS',
                    'FULFILLED' => 'FULFILLED',
                    'ON HOLD' => 'ON HOLD',
                    'CANCELLED' => 'CANCELLED',
                    'CLOSED' => 'CLOSED',
                ]),
                SelectFilter::make('urgensi')->options([
                    'Mendesak' => 'Mendesak',
                    'Tinggi' => 'Tinggi',
                    'Normal' => 'Normal',
                    'Rendah' => 'Rendah',
                ]),
                SelectFilter::make('departemen_id')
                    ->label('Departemen')
                    ->relationship('departemen', 'nama'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label(__('Setujui'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (RecruitmentNeed $r): bool => in_array(strtoupper((string) $r->status), ['DRAFT', 'SUBMITTED', 'PENDING'], true) && (auth()->user()?->can('edit_recruitment_needs') ?? false))
                    ->action(function (RecruitmentNeed $r): void {
                        $r->update([
                            'status' => 'APPROVED',
                            'persetujuan_kepala_unit' => 'Setuju',
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);
                        Notification::make()->title(__('Kebutuhan rekrutmen disetujui'))->success()->send();
                    }),
                Action::make('publishLowongan')
                    ->label(__('Buat Lowongan'))
                    ->icon('heroicon-o-megaphone')
                    ->color('primary')
                    ->visible(fn (RecruitmentNeed $r): bool => $r->lowongan_id === null && in_array(strtoupper((string) $r->status), ['APPROVED', 'OPEN', 'ON PROCESS', 'IN_PROGRESS'], true) && (auth()->user()?->can('create_lowongans') ?? false))
                    ->requiresConfirmation()
                    ->action(function (RecruitmentNeed $r): void {
                        $lowongan = Lowongan::create([
                            'judul' => $r->posisi,
                            'departemen_id' => $r->departemen_id,
                            'posisi_id' => $r->posisi_id,
                            'pic_user_id' => $r->pic_user_id,
                            'recruitment_need_id' => $r->id,
                            'tipe' => 'full_time',
                            'lokasi' => $r->lokasi_kerja ?: 'JIPS Demak, Jawa Tengah',
                            'kuota' => $r->jumlah_dibutuhkan,
                            'deskripsi' => $r->deskripsi_pekerjaan,
                            'kualifikasi' => $r->persyaratan_posisi ?: $r->keterampilan_kunci,
                            'status' => 'open',
                            'tanggal_buka' => now('Asia/Jakarta')->toDateString(),
                        ]);
                        $r->update(['lowongan_id' => $lowongan->id, 'status' => 'ON PROCESS']);

                        Notification::make()
                            ->title(__('Lowongan berhasil dipublikasikan'))
                            ->body("Lowongan \"{$lowongan->judul}\" kini aktif di portal karier.")
                            ->success()
                            ->actions([
                                Action::make('open')->label(__('Lihat Lowongan'))->url(LowonganResource::getUrl('edit', ['record' => $lowongan])),
                            ])
                            ->send();
                    }),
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
            'index' => ListRecruitmentNeeds::route('/'),
            'create' => CreateRecruitmentNeed::route('/create'),
            'edit' => EditRecruitmentNeed::route('/{record}/edit'),
        ];
    }
}
