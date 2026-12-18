<?php

namespace App\Filament\Resources\Ujians\Pages;

use App\Filament\Resources\Ujians\UjianResource;
use App\Models\Departemen;
use App\Models\Karyawan;
use App\Models\Ujian;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUjian extends EditRecord
{
    protected static string $resource = UjianResource::class;

    protected string $view = 'filament.resources.ujians.builder';

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getBuilderProps(): array
    {
        /** @var Ujian $record */
        $record = $this->record;

        return [
            'mode' => 'edit',
            'canCreateKraepelin' => auth()->user()?->can('create_kraepelin_ujians') ?? false,
            'initialUjian' => [
                'id' => $record->id,
                'nama_ujian' => $record->nama_ujian,
                'tipe_ujian' => $record->tipe_ujian ?? Ujian::TIPE_STANDAR,
                'durasi_menit' => $record->durasi_menit,
                'jenis' => $record->jenis,
                'departemen_id' => $record->departemen_id,
                'karyawan_id' => $record->karyawan_id,
                'kraepelin_config' => $record->kraepelin_config,
                'butir_soal' => UjianResource::mapQuestionsForRepeater($record),
            ],
            'departemens' => Departemen::orderBy('nama')
                ->get(['id', 'nama'])
                ->map(fn (Departemen $d): array => ['id' => $d->id, 'nama' => $d->nama])
                ->all(),
            'karyawans' => Karyawan::with('user')
                ->get()
                ->map(fn (Karyawan $k): array => [
                    'id' => $k->id,
                    'label' => ($k->user?->name ?? 'Tanpa Nama')." ({$k->nik})",
                ])
                ->all(),
            'endpoints' => [
                'indexUrl' => UjianResource::getUrl('index'),
                'updateUrl' => route('admin.ujians-builder.update', $record),
                'bankSoalUrl' => route('admin.ujians-builder.bank-soal'),
            ],
            'csrfToken' => csrf_token(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['butir_soal'] = UjianResource::mapQuestionsForRepeater($this->record);

        return $data;
    }

    protected function afterSave(): void
    {
        UjianResource::syncQuestionsFromRepeater($this->record, $this->data['butir_soal'] ?? []);
    }
}
