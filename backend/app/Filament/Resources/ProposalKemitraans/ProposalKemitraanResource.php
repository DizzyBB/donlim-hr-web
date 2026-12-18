<?php

namespace App\Filament\Resources\ProposalKemitraans;

use App\Filament\Resources\ProposalKemitraans\Pages\CreateProposalKemitraan;
use App\Filament\Resources\ProposalKemitraans\Pages\EditProposalKemitraan;
use App\Filament\Resources\ProposalKemitraans\Pages\ListProposalKemitraans;
use App\Models\ProposalKemitraan;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;
use UnitEnum;

class ProposalKemitraanResource extends Resource
{
    protected static ?string $model = ProposalKemitraan::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|UnitEnum|null $navigationGroup = 'Career';

    protected static ?string $modelLabel = 'Proposal Kemitraan';

    protected static ?string $pluralModelLabel = 'Proposal Kemitraan Kampus';

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('Proposal Kemitraan');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Proposal Kemitraan Kampus');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Career');
    }

    public static function getNavigationLabel(): string
    {
        return __('Proposal Kemitraan');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('status', ProposalKemitraan::STATUS_MENUNGGU)->count();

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
                Section::make(fn () => __('Data Institusi & PIC Kampus'))
                    ->icon('heroicon-o-academic-cap')
                    ->columns(2)
                    ->schema([
                        TextInput::make('kode_proposal')
                            ->label('Kode Proposal')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Otomatis saat disimpan'),
                        Select::make('jenis_program')
                            ->label(fn () => __('Jenis Program Kemitraan'))
                            ->options(ProposalKemitraan::jenisProgramOptions())
                            ->default('magang_pkl')
                            ->native(false)
                            ->required(),
                        TextInput::make('nama_kampus')
                            ->label(fn () => __('Nama Universitas / Kampus / Sekolah'))
                            ->required()
                            ->maxLength(200)
                            ->columnSpanFull(),
                        TextInput::make('nama_pic')
                            ->label(fn () => __('Nama PIC / Penanggung Jawab'))
                            ->required()
                            ->maxLength(150),
                        TextInput::make('posisi_pic')
                            ->label(fn () => __('Posisi PIC'))
                            ->placeholder('Contoh: Kepala Pusat Karier / Dekan')
                            ->maxLength(120),
                        TextInput::make('email')
                            ->label('Email Resmi')
                            ->email()
                            ->required()
                            ->maxLength(150),
                        TextInput::make('no_hp')
                            ->label(fn () => __('No. HP / WhatsApp PIC'))
                            ->tel()
                            ->required()
                            ->maxLength(50),
                        Textarea::make('deskripsi_program')
                            ->label(fn () => __('Deskripsi Rencana Kerja Sama'))
                            ->rows(4)
                            ->required()
                            ->columnSpanFull(),
                        FileUpload::make('proposal_path')
                            ->label(fn () => __('Dokumen Proposal (PDF / DOCX)'))
                            ->disk('public')
                            ->directory('proposal-kemitraan')
                            ->acceptedFileTypes([
                                'application/pdf',
                                'application/msword',
                                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            ])
                            ->maxSize(5120)
                            ->downloadable()
                            ->openable()
                            ->columnSpanFull(),
                    ]),
                Section::make(fn () => __('Review & Persetujuan HR'))
                    ->icon('heroicon-o-clipboard-document-check')
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->label('Status Review')
                            ->options(ProposalKemitraan::statusOptions())
                            ->default(ProposalKemitraan::STATUS_MENUNGGU)
                            ->native(false)
                            ->required(),
                        Textarea::make('catatan_hr')
                            ->label(fn () => __('Catatan HR'))
                            ->rows(3)
                            ->placeholder('Catat hasil review, jadwal meeting, atau alasan persetujuan/penolakan...')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode_proposal')
                    ->label('Kode')
                    ->fontFamily('mono')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nama_kampus')
                    ->label(fn () => __('Kampus / Institusi'))
                    ->description(fn (ProposalKemitraan $record): string => trim($record->nama_pic.($record->posisi_pic ? ' · '.$record->posisi_pic : '')))
                    ->searchable(['nama_kampus', 'nama_pic', 'email'])
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('jenis_program')
                    ->label(fn () => __('Program'))
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (string $state): string => ProposalKemitraan::jenisProgramOptions()[$state] ?? $state),
                TextColumn::make('email')
                    ->label(fn () => __('Kontak'))
                    ->description(fn (ProposalKemitraan $record): string => (string) $record->no_hp)
                    ->toggleable(),
                TextColumn::make('proposal_path')
                    ->label(fn () => __('Dokumen'))
                    ->formatStateUsing(function (?string $state): HtmlString {
                        if (blank($state)) {
                            return new HtmlString('<span style="color:#94a3b8;font-size:12px;">-</span>');
                        }
                        $url = e(Storage::disk('public')->url($state));

                        return new HtmlString(
                            '<a href="'.$url.'" target="_blank" rel="noopener noreferrer" '
                            .'style="display:inline-flex;align-items:center;gap:4px;padding:3px 10px;'
                            .'border-radius:9999px;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;'
                            .'font-size:11px;font-weight:600;text-decoration:none;white-space:nowrap;">'
                            .'Lihat Proposal ↗</a>'
                        );
                    })
                    ->html(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        ProposalKemitraan::STATUS_DISETUJUI => 'success',
                        ProposalKemitraan::STATUS_DITOLAK => 'danger',
                        ProposalKemitraan::STATUS_DIREVIEW => 'info',
                        default => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => ProposalKemitraan::statusOptions()[$state] ?? $state)
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(fn () => __('Diajukan'))
                    ->dateTime('d M Y H:i')
                    ->timezone('Asia/Jakarta')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(ProposalKemitraan::statusOptions()),
                SelectFilter::make('jenis_program')
                    ->options(ProposalKemitraan::jenisProgramOptions()),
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
            'index' => ListProposalKemitraans::route('/'),
            'create' => CreateProposalKemitraan::route('/create'),
            'edit' => EditProposalKemitraan::route('/{record}/edit'),
        ];
    }
}
