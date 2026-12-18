<?php

namespace App\Filament\Resources\Ujians\Schemas;

use App\Models\Departemen;
use App\Models\Karyawan;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class UjianForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Informasi Ujian'))
                    ->icon('heroicon-o-academic-cap')
                    ->columns(['default' => 1, 'md' => 2])
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('nama_ujian')
                            ->label(fn () => __('Nama Ujian'))
                            ->required()
                            ->maxLength(255),

                        TextInput::make('durasi_menit')
                            ->label(fn () => __('Durasi Pengerjaan'))
                            ->numeric()
                            ->default(60)
                            ->minValue(5)
                            ->suffix(fn () => __('menit'))
                            ->required(),

                        Select::make('jenis')
                            ->label(fn () => __('Target Peserta'))
                            ->options([
                                'karyawan_baru' => __('Semua Karyawan Baru'),
                                'departemen' => __('Per Departemen'),
                                'perorangan' => __('Perorangan'),
                            ])
                            ->default('karyawan_baru')
                            ->native(false)
                            ->live()
                            ->required(),

                        Select::make('departemen_id')
                            ->label(fn () => __('Departemen'))
                            ->placeholder(fn () => __('Pilih Departemen...'))
                            ->options(fn () => Departemen::orderBy('nama')->pluck('nama', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->required(fn ($get) => $get('jenis') === 'departemen'),

                        Select::make('karyawan_id')
                            ->label(fn () => __('Karyawan'))
                            ->options(fn () => Karyawan::with('user')->get()->mapWithKeys(fn ($k) => [$k->id => ($k->user?->name ?? 'Tanpa Nama') . " ({$k->nik})"]))
                            ->searchable()
                            ->preload()
                            ->native(false)
                            ->visible(fn ($get) => $get('jenis') === 'perorangan')
                            ->required(fn ($get) => $get('jenis') === 'perorangan')
                            ->columnSpanFull(),
                    ]),

                Section::make(fn () => __('Buat Soal & Bobot Nilai'))
                    ->description(fn () => __('Buat butir soal secara langsung untuk ujian ini. Total bobot disarankan berjumlah 100 poin.'))
                    ->icon('heroicon-o-pencil-square')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('butir_soal')
                            ->hiddenLabel()
                            ->addActionLabel(fn () => __('+ Tambah Soal Baru'))
                            ->defaultItems(0)
                            ->collapsible()
                            ->cloneable()
                            ->itemLabel(function (array $state): string {
                                $tipe = match ($state['tipe'] ?? 'pg') {
                                    'pg' => 'PG',
                                    'pg_kompleks' => 'PG Kompleks',
                                    'bs' => 'B/S',
                                    'ur' => 'Uraian',
                                    default => 'Soal',
                                };
                                $bobot = $state['bobot'] ?? 0;
                                $preview = Str::limit(trim(strip_tags((string) ($state['pertanyaan'] ?? ''))), 60);

                                return "[{$tipe} • {$bobot} Poin]" . ($preview !== '' ? " {$preview}" : '');
                            })
                            ->columns(['default' => 1, 'md' => 12])
                            ->schema([
                                Hidden::make('soal_id'),

                                Select::make('tipe')
                                    ->label(fn () => __('Tipe Soal'))
                                    ->options([
                                        'pg' => __('Pilihan Ganda (Satu Jawaban)'),
                                        'pg_kompleks' => __('Pilihan Ganda Jawaban Ganda'),
                                        'bs' => __('Benar / Salah'),
                                        'ur' => __('Uraian'),
                                    ])
                                    ->default('pg')
                                    ->native(false)
                                    ->live()
                                    ->required()
                                    ->columnSpan(['default' => 12, 'md' => 4]),

                                TextInput::make('bobot')
                                    ->label(fn () => __('Bobot Nilai'))
                                    ->numeric()
                                    ->default(10)
                                    ->minValue(1)
                                    ->suffix(__('Poin'))
                                    ->required()
                                    ->columnSpan(['default' => 12, 'md' => 4]),

                                TextInput::make('kategori')
                                    ->label(fn () => __('Kategori'))
                                    ->placeholder(__('Contoh: K3, Teknis, SOP'))
                                    ->maxLength(100)
                                    ->columnSpan(['default' => 12, 'md' => 4]),

                                Textarea::make('pertanyaan')
                                    ->label(fn () => __('Teks Pertanyaan'))
                                    ->placeholder(__('Tuliskan pertanyaan di sini...'))
                                    ->rows(3)
                                    ->required()
                                    ->columnSpanFull(),

                                Repeater::make('opsi')
                                    ->label(fn () => __('Pilihan Opsi Jawaban'))
                                    ->simple(
                                        TextInput::make('item')
                                            ->prefix(function ($component) {
                                                $index = $component->getParentRepeaterItemIndex();

                                                return chr(65 + ($index % 26));
                                            })
                                            ->placeholder(__('Ketikkan isi pilihan jawaban...'))
                                            ->required()
                                    )
                                    ->addActionLabel(fn () => __('+ Tambah Opsi'))
                                    ->visible(fn ($get) => in_array($get('tipe'), ['pg', 'pg_kompleks'], true))
                                    ->required(fn ($get) => in_array($get('tipe'), ['pg', 'pg_kompleks'], true))
                                    ->minItems(2)
                                    ->defaultItems(4)
                                    ->live()
                                    ->columnSpan(['default' => 12, 'md' => 7]),

                                Select::make('jawaban_index')
                                    ->label(fn () => __('Kunci Jawaban Benar'))
                                    ->options(fn ($get) => self::buildOptionLabels($get('opsi') ?? []))
                                    ->native(false)
                                    ->visible(fn ($get) => $get('tipe') === 'pg')
                                    ->required(fn ($get) => $get('tipe') === 'pg')
                                    ->columnSpan(['default' => 12, 'md' => 5]),

                                CheckboxList::make('kunci_ganda')
                                    ->label(fn () => __('Kunci Jawaban Benar (Lebih dari 1)'))
                                    ->options(fn ($get) => self::buildOptionLabels($get('opsi') ?? []))
                                    ->columns(2)
                                    ->visible(fn ($get) => $get('tipe') === 'pg_kompleks')
                                    ->required(fn ($get) => $get('tipe') === 'pg_kompleks')
                                    ->columnSpan(['default' => 12, 'md' => 5]),

                                Select::make('jawaban_singkat')
                                    ->label(fn () => __('Kunci Jawaban'))
                                    ->options([
                                        'benar' => __('Pernyataan Benar'),
                                        'salah' => __('Pernyataan Salah'),
                                    ])
                                    ->native(false)
                                    ->visible(fn ($get) => $get('tipe') === 'bs')
                                    ->required(fn ($get) => $get('tipe') === 'bs')
                                    ->columnSpan(['default' => 12, 'md' => 6]),

                                Textarea::make('kunci')
                                    ->label(fn () => __('Rubrik / Kata Kunci Uraian'))
                                    ->placeholder(__('Tuliskan kata kunci atau panduan penilaian uraian...'))
                                    ->rows(3)
                                    ->visible(fn ($get) => $get('tipe') === 'ur')
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    /**
     * @param  array<int, mixed>  $opsi
     * @return array<int, string>
     */
    private static function buildOptionLabels(array $opsi): array
    {
        $options = [];
        $i = 0;
        foreach ($opsi as $item) {
            $teks = is_array($item) ? ($item['item'] ?? '') : $item;
            $huruf = chr(65 + ($i % 26));
            $preview = $teks ? ': ' . Str::limit(trim((string) $teks), 35) : '';
            $options[$i] = "Opsi {$huruf}{$preview}";
            $i++;
        }

        return $options ?: [
            0 => 'Opsi A',
            1 => 'Opsi B',
            2 => 'Opsi C',
            3 => 'Opsi D',
        ];
    }
}
