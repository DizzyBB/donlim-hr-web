<?php

namespace App\Filament\Resources\Ujians\Pages;

use App\Filament\Resources\Ujians\UjianResource;
use App\Models\Departemen;
use App\Models\Karyawan;
use Filament\Resources\Pages\CreateRecord;

class CreateUjian extends CreateRecord
{
    protected static string $resource = UjianResource::class;

    protected string $view = 'filament.resources.ujians.builder';

    /**
     * @return array<string, mixed>
     */
    public function getBuilderProps(): array
    {
        return [
            'mode' => 'create',
            'canCreateKraepelin' => auth()->user()?->can('create_kraepelin_ujians') ?? false,
            'initialUjian' => null,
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
                'storeUrl' => route('admin.ujians-builder.store'),
                'bankSoalUrl' => route('admin.ujians-builder.bank-soal'),
            ],
            'csrfToken' => csrf_token(),
        ];
    }

    protected function afterCreate(): void
    {
        UjianResource::syncQuestionsFromRepeater($this->record, $this->data['butir_soal'] ?? []);
    }
}
