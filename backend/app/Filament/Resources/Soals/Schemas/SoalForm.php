<?php

namespace App\Filament\Resources\Soals\Schemas;

use App\Models\Departemen;
use App\Models\Posisi;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class SoalForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(fn () => __('Klasifikasi & Pertanyaan'))
                    ->icon('heroicon-o-question-mark-circle')
                    ->columns(['default' => 1, 'sm' => 2])
                    ->columnSpanFull()
                    ->schema([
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
                            ->required(),
                        TextInput::make('kategori')
                            ->label(fn () => __('Kategori'))
                            ->placeholder(__('Contoh: K3, Orientasi, Teknis'))
                            ->maxLength(100),
                        Select::make('departemen_id')
                            ->label(fn () => __('Departemen'))
                            ->options(fn () => Departemen::orderBy('nama')->pluck('nama', 'id')->all())
                            ->searchable()
                            ->preload()
                            ->native(false),
                        Select::make('posisi')
                            ->label(fn () => __('Posisi'))
                            ->options(fn () => Posisi::orderBy('nama')->pluck('nama', 'nama')->all())
                            ->searchable()
                            ->preload()
                            ->native(false),
                        Textarea::make('pertanyaan')
                            ->label(fn () => __('Teks Pertanyaan'))
                            ->placeholder(__('Tuliskan butir soal atau pertanyaan di sini...'))
                            ->rows(4)
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make(fn () => __('Kunci Jawaban'))
                    ->icon('heroicon-o-check-circle')
                    ->columns(['default' => 1, 'lg' => 12])
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('opsi')
                            ->label(fn () => __('Pilihan Opsi Jawaban'))
                            ->simple(
                                TextInput::make('item')
                                    ->prefix(function ($component) {
                                        $index = $component->getParentRepeaterItemIndex();
                                        return chr(65 + ($index % 26));
                                    })
                                    ->placeholder(__('Ketikkan isi teks pilihan jawaban...'))
                                    ->required()
                            )
                            ->addActionLabel(fn () => __('+ Tambah Opsi Jawaban'))
                            ->visible(fn ($get) => in_array($get('tipe'), ['pg', 'pg_kompleks']))
                            ->required(fn ($get) => in_array($get('tipe'), ['pg', 'pg_kompleks']))
                            ->minItems(2)
                            ->defaultItems(4)
                            ->live()
                            ->columnSpan(['default' => 12, 'lg' => 7]),

                        Select::make('jawaban_index')
                            ->label(fn () => __('Kunci Jawaban Benar (1 Jawaban)'))
                            ->helperText(fn () => __('Tentukan opsi mana yang merupakan jawaban benar.'))
                            ->options(function ($get) {
                                $opsi = $get('opsi') ?? [];
                                $options = [];
                                $i = 0;
                                foreach ($opsi as $item) {
                                    $teks = is_array($item) ? ($item['item'] ?? '') : $item;
                                    $huruf = chr(65 + ($i % 26));
                                    $preview = $teks ? ': ' . Str::limit(trim($teks), 40) : '';
                                    $options[$i] = "Opsi {$huruf}{$preview}";
                                    $i++;
                                }

                                return $options ?: [
                                    0 => 'Opsi A',
                                    1 => 'Opsi B',
                                    2 => 'Opsi C',
                                    3 => 'Opsi D',
                                ];
                            })
                            ->native(false)
                            ->visible(fn ($get) => $get('tipe') === 'pg')
                            ->required(fn ($get) => $get('tipe') === 'pg')
                            ->columnSpan(['default' => 12, 'lg' => 5]),

                        CheckboxList::make('kunci_ganda')
                            ->label(fn () => __('Kunci Jawaban Benar (Pilih Lebih Dari 1)'))
                            ->helperText(fn () => __('Centang semua opsi yang merupakan jawaban benar.'))
                            ->options(function ($get) {
                                $opsi = $get('opsi') ?? [];
                                $options = [];
                                $i = 0;
                                foreach ($opsi as $item) {
                                    $teks = is_array($item) ? ($item['item'] ?? '') : $item;
                                    $huruf = chr(65 + ($i % 26));
                                    $preview = $teks ? ': ' . Str::limit(trim($teks), 40) : '';
                                    $options[$i] = "Opsi {$huruf}{$preview}";
                                    $i++;
                                }

                                return $options ?: [
                                    0 => 'Opsi A',
                                    1 => 'Opsi B',
                                    2 => 'Opsi C',
                                    3 => 'Opsi D',
                                ];
                            })
                            ->columns(2)
                            ->visible(fn ($get) => $get('tipe') === 'pg_kompleks')
                            ->required(fn ($get) => $get('tipe') === 'pg_kompleks')
                            ->columnSpan(['default' => 12, 'lg' => 5]),

                        Select::make('jawaban_singkat')
                            ->label(fn () => __('Kunci Jawaban'))
                            ->options([
                                'benar' => __('Pernyataan Benar'),
                                'salah' => __('Pernyataan Salah'),
                            ])
                            ->native(false)
                            ->visible(fn ($get) => $get('tipe') === 'bs')
                            ->required(fn ($get) => $get('tipe') === 'bs')
                            ->columnSpan(['default' => 12, 'sm' => 6]),

                        Textarea::make('kunci')
                            ->label(fn () => __('Rubrik / Panduan Penilaian Jawaban Uraian'))
                            ->placeholder(__('Tuliskan poin-poin utama atau kata kunci yang harus ada pada jawaban peserta...'))
                            ->rows(4)
                            ->visible(fn ($get) => $get('tipe') === 'ur')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
