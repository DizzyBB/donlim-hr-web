<?php

namespace App\Filament\Resources\CompensationRules\Schemas;

use App\Models\CompensationRule;
use App\Models\TrainingAgreement;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class CompensationRuleForm
{
    protected static function syncCompensationAmount(Get $get, Set $set): void
    {
        $agreementId = $get('training_agreement_id');
        $persen = $get('persen_kompensasi');

        if (! $agreementId || $persen === null || $persen === '') {
            return;
        }

        $cost = (float) TrainingAgreement::whereKey($agreementId)->value('training_cost');
        if ($cost > 0) {
            $set('jumlah_kompensasi', CompensationRule::calculateAmount($cost, (float) $persen));
        }
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Kompensasi & Pembayaran'))
                    ->icon('heroicon-o-banknotes')
                    ->columns(2)
                    ->schema([
                        Select::make('training_agreement_id')
                            ->label(fn () => __('Perjanjian Pelatihan (Nama & NIK)'))
                            ->options(fn () => TrainingAgreement::with('karyawan.user')
                                ->latest('id')
                                ->get()
                                ->mapWithKeys(function (TrainingAgreement $ta): array {
                                    $name = $ta->employee_name ?: ($ta->karyawan?->user?->name ?? 'Tanpa Nama');
                                    $nik = $ta->employee_nik ?: ($ta->karyawan?->nik ?? '-');
                                    $no = $ta->agreement_number ? " ({$ta->agreement_number})" : '';
                                    $cost = 'Rp '.number_format((float) $ta->training_cost, 0, ',', '.');

                                    return [$ta->id => "{$name} — NIK: {$nik}{$no} · {$cost}"];
                                })
                                ->all())
                            ->required()
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::syncCompensationAmount($get, $set))
                            ->columnSpanFull(),
                        Placeholder::make('agreement_info')
                            ->label(fn () => __('Info Perjanjian Terpilih'))
                            ->visible(fn (Get $get): bool => filled($get('training_agreement_id')))
                            ->content(function (Get $get): HtmlString {
                                $agreement = TrainingAgreement::find($get('training_agreement_id'));
                                if (! $agreement) {
                                    return new HtmlString('-');
                                }

                                $costFmt = 'Rp '.number_format((float) $agreement->training_cost, 0, ',', '.');
                                $periode = ($agreement->start_date?->format('d M Y') ?? '-').' s/d '.($agreement->end_date?->format('d M Y') ?? '-');

                                return new HtmlString(
                                    '<div style="display:flex;flex-wrap:wrap;gap:16px;padding:10px 12px;border-radius:8px;border:1px solid #e2e8f0;background:#f8fafc;font-size:12px;color:#334155;">'
                                    .'<div><span style="color:#64748b;">Pelatihan:</span> <strong>'.e($agreement->training_title).'</strong></div>'
                                    .'<div><span style="color:#64748b;">Biaya Pelatihan:</span> <strong style="color:#1d4ed8;">'.e($costFmt).'</strong></div>'
                                    .'<div><span style="color:#64748b;">Kontrak:</span> <strong>'.e($periode).'</strong></div>'
                                    .'</div>'
                                );
                            })
                            ->columnSpanFull(),
                        TextInput::make('persen_kompensasi')
                            ->label(fn () => __('% Kompensasi'))
                            ->numeric()
                            ->suffix('%')
                            ->minValue(0)
                            ->maxValue(100)
                            ->step('0.01')
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Get $get, Set $set) => self::syncCompensationAmount($get, $set)),
                        TextInput::make('jumlah_kompensasi')
                            ->label(fn () => __('Jumlah kompensasi'))
                            ->helperText(fn () => __('Otomatis terhitung dari Biaya Pelatihan × % Kompensasi'))
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0),
                        Select::make('status_pembayaran_kompensasi')
                            ->label(fn () => __('Status Pembayaran Kompensasi'))
                            ->options([
                                'Belum Dibayar' => __('Belum Dibayar'),
                                'Cicilan' => __('Cicilan'),
                                'Lunas' => __('Lunas'),
                                'Tidak Ada' => __('Tidak Ada'),
                            ])
                            ->native(false)
                            ->searchable(),
                        TextInput::make('cara_pembayaran')
                            ->label(fn () => __('Cara Pembayaran'))
                            ->placeholder('Transfer / Potong Gaji / Tunai')
                            ->maxLength(255),
                        Textarea::make('alasan_resign')
                            ->label(fn () => __('Alasan Resign'))
                            ->rows(2)
                            ->columnSpanFull(),
                        FileUpload::make('bukti_pembayaran_path')
                            ->label(fn () => __('Bukti Pembayaran'))
                            ->disk('public')
                            ->directory('compensation-rules/bukti')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                            ->maxSize(10240)
                            ->downloadable()
                            ->openable(),
                        FileUpload::make('surat_pemberitahuan_path')
                            ->label(fn () => __('Surat Pemberitahuan Pembayaran Kompensasi'))
                            ->disk('public')
                            ->directory('compensation-rules/surat')
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                            ->maxSize(10240)
                            ->downloadable()
                            ->openable(),
                    ]),
            ]);
    }
}
