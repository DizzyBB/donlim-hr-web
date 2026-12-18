<?php

namespace App\Filament\Resources\CareerRecords\Schemas;

use App\Models\Departemen;
use App\Models\Karyawan;
use App\Models\Posisi;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class CareerRecordForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Catatan Karir Karyawan'))
                    ->icon('heroicon-o-briefcase')
                    ->columns(2)
                    ->schema([
                        Select::make('karyawan_id')
                            ->label(fn () => __('Karyawan'))
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => Karyawan::query()
                                ->with('user')
                                ->where('nik', 'like', "%{$search}%")
                                ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%"))
                                ->limit(30)
                                ->get()
                                ->mapWithKeys(fn (Karyawan $k) => [$k->id => ($k->user?->name ?? 'Tanpa Nama') . " ({$k->nik})"])
                                ->all())
                            ->getOptionLabelUsing(function ($value): ?string {
                                $k = Karyawan::with('user')->find($value);

                                return $k ? ($k->user?->name ?? 'Tanpa Nama') . " ({$k->nik})" : null;
                            })
                            ->live()
                            ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                                if (! $state || filled($get('from_value'))) {
                                    return;
                                }

                                $k = Karyawan::with('departemen')->find($state);
                                if ($k) {
                                    $current = collect([$k->posisi, $k->departemen?->nama])->filter()->implode(' - ');
                                    if ($current !== '') {
                                        $set('from_value', $current);
                                    }
                                }
                            })
                            ->required(),
                        Select::make('type')
                            ->label(fn () => __('Jenis Perubahan'))
                            ->options([
                                'mutation' => __('Mutasi (Mutation)'),
                                'promotion' => __('Promosi (Promotion)'),
                                'permanent' => __('Karyawan Tetap (Permanent Employee)'),
                                'salary' => __('Kenaikan Gaji (Salary Increase)'),
                                'recommendation' => __('Rekomendasi Posisi (Position Recommendation)'),
                            ])
                            ->default('mutation')
                            ->native(false)
                            ->required(),
                        TextInput::make('title')
                            ->label(fn () => __('Judul / Keterangan'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        TextInput::make('from_value')
                            ->label(fn () => __('Dari (Posisi / Dept / Nilai Lama)'))
                            ->maxLength(255),
                        TextInput::make('to_value')
                            ->label(fn () => __('Menjadi (Posisi / Dept / Nilai Baru)'))
                            ->datalist(fn () => Posisi::orderBy('nama')->pluck('nama')
                                ->merge(Departemen::orderBy('nama')->pluck('nama'))
                                ->unique()
                                ->values()
                                ->all())
                            ->maxLength(255),
                        DatePicker::make('effective_date')
                            ->label(fn () => __('Tanggal Efektif')),
                        Select::make('status')
                            ->label(fn () => __('Status'))
                            ->options([
                                'pending' => __('Menunggu'),
                                'approved' => __('Disetujui'),
                                'completed' => __('Selesai'),
                                'rejected' => __('Ditolak'),
                            ])
                            ->default('pending')
                            ->native(false)
                            ->required(),
                        Textarea::make('notes')
                            ->label(fn () => __('Catatan'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
