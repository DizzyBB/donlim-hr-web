<?php

namespace App\Filament\Resources\TrainingAgreements\Schemas;

use App\Filament\Resources\CompensationRules\CompensationRuleResource;
use App\Models\Karyawan;
use App\Models\TrainingAgreement;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class TrainingAgreementForm
{
    protected static function syncContractDuration(Get $get, Set $set): void
    {
        $duration = TrainingAgreement::formatDurationBetween($get('start_date'), $get('end_date'));
        if ($duration !== null) {
            $set('lama_kontrak', $duration);
        }
    }

    protected static function syncRunningDuration(Get $get, Set $set): void
    {
        $duration = TrainingAgreement::formatDurationBetween($get('start_date'), $get('tanggal_resign'));
        if ($duration !== null) {
            $set('lama_kontrak_berjalan', $duration);
        }
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Data Perjanjian Pelatihan'))
                    ->icon('heroicon-o-document-text')
                    ->columns(2)
                    ->schema([
                        Select::make('karyawan_id')
                            ->label(fn () => __('Pilih dari Master Karyawan (Opsional — Autofill)'))
                            ->options(fn () => Karyawan::with(['user', 'departemen'])
                                ->orderBy('nik')
                                ->get()
                                ->mapWithKeys(function (Karyawan $k): array {
                                    $name = $k->user?->name ?? 'Tanpa Nama';
                                    $dept = $k->departemen?->nama ? " · {$k->departemen->nama}" : '';

                                    return [$k->id => "{$name} ({$k->nik}){$dept}"];
                                })
                                ->all())
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set): void {
                                if (! $state) {
                                    return;
                                }

                                $karyawan = Karyawan::with(['user', 'departemen'])->find($state);
                                if (! $karyawan) {
                                    return;
                                }

                                if ($karyawan->user?->name) {
                                    $set('employee_name', $karyawan->user->name);
                                }
                                if ($karyawan->nik) {
                                    $set('employee_nik', $karyawan->nik);
                                }
                                if ($karyawan->departemen?->nama) {
                                    $set('departemen', $karyawan->departemen->nama);
                                }
                                if (filled($karyawan->posisi)) {
                                    $set('posisi', $karyawan->posisi);
                                }
                            })
                            ->columnSpanFull(),
                        TextInput::make('agreement_number')
                            ->label(fn () => __('No Perjanjian Pelatihan'))
                            ->maxLength(255),
                        TextInput::make('employee_name')
                            ->label(fn () => __('Nama'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('employee_nik')
                            ->label(fn () => __('No Karyawan'))
                            ->maxLength(255),
                        TextInput::make('departemen')
                            ->label(fn () => __('Departemen'))
                            ->maxLength(255),
                        TextInput::make('posisi')
                            ->label(fn () => __('Posisi'))
                            ->maxLength(255),
                        TextInput::make('training_title')
                            ->label(fn () => __('Pelatihan yang diikuti'))
                            ->required()
                            ->maxLength(255),
                        DatePicker::make('tanggal_pelatihan')
                            ->label(fn () => __('Tanggal Pelatihan')),
                        TextInput::make('training_cost')
                            ->label(fn () => __('Biaya Pelatihan'))
                            ->numeric()
                            ->prefix('Rp')
                            ->default(0)
                            ->minValue(0),
                        DatePicker::make('start_date')
                            ->label(fn () => __('Kontrak Awal'))
                            ->live()
                            ->afterStateUpdated(function (Get $get, Set $set): void {
                                self::syncContractDuration($get, $set);
                                self::syncRunningDuration($get, $set);
                            }),
                        DatePicker::make('end_date')
                            ->label(fn () => __('Kontrak Akhir'))
                            ->afterOrEqual('start_date')
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::syncContractDuration($get, $set)),
                        TextInput::make('lama_kontrak')
                            ->label(fn () => __('Lama Kontrak'))
                            ->helperText(fn () => __('Otomatis terhitung dari Kontrak Awal – Kontrak Akhir'))
                            ->placeholder('12 Bulan / 1 Tahun')
                            ->maxLength(255),
                        DatePicker::make('tanggal_resign')
                            ->label(fn () => __('Tanggal Resign'))
                            ->afterOrEqual('start_date')
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::syncRunningDuration($get, $set)),
                        TextInput::make('lama_kontrak_berjalan')
                            ->label(fn () => __('Lama kontrak berjalan'))
                            ->helperText(fn () => __('Otomatis terhitung dari Kontrak Awal – Tanggal Resign'))
                            ->maxLength(255),
                    ]),

                Section::make(fn () => __('Ringkasan Kompensasi & Pembayaran'))
                    ->description(fn () => __('Dikelola terpusat pada menu Aturan Kompensasi dan otomatis tersinkronisasi ke sini.'))
                    ->icon('heroicon-o-banknotes')
                    ->visible(fn (?TrainingAgreement $record): bool => $record !== null)
                    ->schema([
                        Placeholder::make('compensation_summary')
                            ->hiddenLabel()
                            ->content(function (?TrainingAgreement $record): HtmlString {
                                if (! $record) {
                                    return new HtmlString('');
                                }

                                $comp = $record->latestCompensation;
                                $persen = $comp?->persen_kompensasi ?? $record->persen_kompensasi;
                                $jumlah = $comp?->jumlah_kompensasi ?? $record->jumlah_kompensasi;
                                $status = $comp?->status_pembayaran_kompensasi ?? $record->status_pembayaran_kompensasi;
                                $cara = $comp?->cara_pembayaran ?? $record->cara_pembayaran;
                                $alasan = $comp?->alasan_resign ?? $record->alasan_resign;

                                $manageUrl = $comp
                                    ? CompensationRuleResource::getUrl('edit', ['record' => $comp])
                                    : CompensationRuleResource::getUrl('create');
                                $manageLabel = $comp
                                    ? __('Kelola di Aturan Kompensasi')
                                    : __('Tambah Data Kompensasi');

                                if ($persen === null && $jumlah === null && $status === null) {
                                    return new HtmlString(
                                        '<div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 14px;border-radius:10px;border:1px dashed #cbd5e1;background:#f8fafc;">'
                                        .'<span style="font-size:13px;color:#475569;">'.e(__('Belum ada data kompensasi & pembayaran untuk perjanjian ini.')).'</span>'
                                        .'<a href="'.e($manageUrl).'" style="font-size:12px;font-weight:600;color:#2563eb;text-decoration:underline;">'.e($manageLabel).' →</a>'
                                        .'</div>'
                                    );
                                }

                                $jumlahFmt = $jumlah !== null ? 'Rp '.number_format((float) $jumlah, 0, ',', '.') : '-';
                                $persenFmt = $persen !== null ? number_format((float) $persen, 2).'%' : '-';
                                $statusColor = match ($status) {
                                    'Lunas' => '#15803d',
                                    'Cicilan' => '#b45309',
                                    'Belum Dibayar' => '#b91c1c',
                                    default => '#475569',
                                };

                                return new HtmlString(
                                    '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:10px;">'
                                    .'<div style="padding:10px 12px;border-radius:8px;border:1px solid #e2e8f0;background:#f8fafc;"><div style="font-size:11px;color:#64748b;">% Kompensasi</div><div style="font-size:15px;font-weight:700;margin-top:2px;">'.e($persenFmt).'</div></div>'
                                    .'<div style="padding:10px 12px;border-radius:8px;border:1px solid #e2e8f0;background:#f8fafc;"><div style="font-size:11px;color:#64748b;">Jumlah Kompensasi</div><div style="font-size:15px;font-weight:700;margin-top:2px;">'.e($jumlahFmt).'</div></div>'
                                    .'<div style="padding:10px 12px;border-radius:8px;border:1px solid #e2e8f0;background:#f8fafc;"><div style="font-size:11px;color:#64748b;">Status Pembayaran</div><div style="font-size:14px;font-weight:700;color:'.$statusColor.';margin-top:2px;">'.e($status ?? '-').'</div></div>'
                                    .'<div style="padding:10px 12px;border-radius:8px;border:1px solid #e2e8f0;background:#f8fafc;"><div style="font-size:11px;color:#64748b;">Cara Pembayaran</div><div style="font-size:14px;font-weight:600;margin-top:2px;">'.e($cara ?? '-').'</div></div>'
                                    .'</div>'
                                    .($alasan ? '<div style="font-size:12px;color:#475569;margin-bottom:8px;"><strong>Alasan Resign:</strong> '.e($alasan).'</div>' : '')
                                    .'<a href="'.e($manageUrl).'" style="font-size:12px;font-weight:600;color:#2563eb;text-decoration:underline;">'.e($manageLabel).' →</a>'
                                );
                            }),
                    ]),
            ]);
    }
}
