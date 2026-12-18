<?php

namespace App\Filament\Resources\Ujians;

use App\Filament\Resources\Ujians\Pages\CreateUjian;
use App\Filament\Resources\Ujians\Pages\EditUjian;
use App\Filament\Resources\Ujians\Pages\ListUjians;
use App\Filament\Resources\Ujians\Schemas\UjianForm;
use App\Filament\Resources\Ujians\Tables\UjiansTable;
use App\Models\Soal;
use App\Models\Ujian;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class UjianResource extends Resource
{
    protected static ?string $model = Ujian::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Examination';

    protected static ?string $modelLabel = 'Ujian';

    protected static ?string $pluralModelLabel = 'Daftar Ujian';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('Examination');
    }

    public static function getNavigationLabel(): string
    {
        return __('Daftar Ujian');
    }

    public static function getModelLabel(): string
    {
        return __('Ujian');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Daftar Ujian');
    }

    public static function form(Schema $schema): Schema
    {
        return UjianForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UjiansTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            \App\Filament\Resources\Ujians\RelationManagers\TokensRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUjians::route('/'),
            'create' => CreateUjian::route('/create'),
            'edit' => EditUjian::route('/{record}/edit'),
        ];
    }

    /**
     * Create/update Soal records from the Repeater items and sync pivot weights on Ujian.
     *
     * @param  array<int|string, array<string, mixed>>  $items
     */
    public static function syncQuestionsFromRepeater(Ujian $ujian, array $items): void
    {
        $sync = [];

        foreach ($items as $item) {
            $tipe = $item['tipe'] ?? 'pg';
            $payload = [
                'tipe' => $tipe,
                'pertanyaan' => $item['pertanyaan'] ?? '',
                'kategori' => $item['kategori'] ?? null,
                'opsi' => null,
                'jawaban_index' => null,
                'jawaban_singkat' => null,
                'kunci' => null,
            ];

            if (in_array($tipe, ['pg', 'pg_kompleks'], true)) {
                $rawOpsi = $item['opsi'] ?? [];
                $payload['opsi'] = array_values(array_map(
                    fn ($o) => is_array($o) ? (string) ($o['item'] ?? '') : (string) $o,
                    $rawOpsi
                ));

                if ($tipe === 'pg') {
                    $payload['jawaban_index'] = isset($item['jawaban_index']) ? (int) $item['jawaban_index'] : 0;
                } else {
                    $kunci = array_values(array_map('intval', $item['kunci_ganda'] ?? []));
                    $payload['kunci'] = json_encode($kunci);
                }
            } elseif ($tipe === 'bs') {
                $payload['jawaban_singkat'] = $item['jawaban_singkat'] ?? 'benar';
            } elseif ($tipe === 'ur') {
                $payload['kunci'] = $item['kunci'] ?? null;
            }

            $soal = ! empty($item['soal_id'])
                ? Soal::find($item['soal_id'])
                : null;

            if ($soal) {
                $soal->update($payload);
            } else {
                $soal = Soal::create($payload);
            }

            $sync[$soal->id] = [
                'bobot' => (float) ($item['bobot'] ?? 10),
            ];
        }

        $ujian->soal()->sync($sync);
    }

    /**
     * Map an Ujian's attached Soal records into the Repeater state format.
     *
     * @return list<array<string, mixed>>
     */
    public static function mapQuestionsForRepeater(Ujian $ujian): array
    {
        return $ujian->soal()->orderBy('soal_ujian.id')->get()->map(function (Soal $soal): array {
            $item = [
                'soal_id' => $soal->id,
                'tipe' => $soal->tipe,
                'bobot' => (float) ($soal->pivot->bobot ?? 10),
                'kategori' => $soal->kategori,
                'pertanyaan' => $soal->pertanyaan,
                'opsi' => $soal->opsi ?? [],
                'jawaban_index' => $soal->jawaban_index,
                'jawaban_singkat' => $soal->jawaban_singkat,
                'kunci' => $soal->kunci,
            ];

            if ($soal->tipe === 'pg_kompleks') {
                $item['kunci_ganda'] = json_decode($soal->kunci ?? '[]', true) ?: [];
            }

            return $item;
        })->all();
    }
}
