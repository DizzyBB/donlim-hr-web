<?php

namespace App\Filament\Resources\PemberkasanMcus\Pages;

use App\Filament\Resources\PemberkasanMcus\PemberkasanMcuResource;
use App\Filament\Resources\PemberkasanMcus\Schemas\PemberkasanMcuForm;
use App\Http\Controllers\Admin\PemberkasanMcuController;
use App\Models\Lamaran;
use App\Models\PemberkasanMcu;
use App\Support\WhatsAppHelper;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPemberkasanMcu extends EditRecord
{
    protected static string $resource = PemberkasanMcuResource::class;

    protected string $view = 'filament.resources.pemberkasan-mcus.edit';

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getEditorProps(): array
    {
        /** @var PemberkasanMcu $record */
        $record = $this->record;

        $lamarans = Lamaran::query()
            ->latest('id')
            ->limit(100)
            ->get(['id', 'kode_registrasi', 'nama_lengkap', 'posisi', 'status']);

        if ($record->lamaran_id && ! $lamarans->contains('id', $record->lamaran_id)) {
            $linked = Lamaran::query()
                ->where('id', $record->lamaran_id)
                ->first(['id', 'kode_registrasi', 'nama_lengkap', 'posisi', 'status']);
            if ($linked) {
                $lamarans->prepend($linked);
            }
        }

        return [
            'locale' => app()->getLocale(),
            'canFullEdit' => auth()->user()?->can('edit_pemberkasan_mcus') ?? false,
            'record' => [
                'id' => $record->id,
                'nik' => (string) ($record->nik ?? ''),
                'nama_lengkap' => (string) ($record->nama_lengkap ?? ''),
                'no_hp' => (string) ($record->no_hp ?? ''),
                'wa_url' => WhatsAppHelper::buildUrl(
                    $record->no_hp,
                    'Halo ' . ($record->nama_lengkap ?? '') . ', kami dari Tim HR PT Donlim Technology Indonesia.'
                ),
                'lamaran_id' => $record->lamaran_id ? (string) $record->lamaran_id : '',
                'status_verifikasi_hr' => (string) ($record->status_verifikasi_hr ?? 'pending'),
                'keterangan_pemberkasan' => (string) ($record->keterangan_pemberkasan ?? ''),
                'catatan_hr' => (string) ($record->catatan_hr ?? ''),
                'submitted_at' => $record->submitted_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
                'updated_at' => $record->updated_at?->timezone('Asia/Jakarta')->format('d M Y H:i'),
            ],
            'documents' => PemberkasanMcuController::buildDocumentsPayload($record),
            'verifikasiOptions' => PemberkasanMcuForm::verifikasiOptions(),
            'lamaranOptions' => $lamarans->map(fn (Lamaran $l): array => [
                'id' => (string) $l->id,
                'label' => "{$l->kode_registrasi} — {$l->nama_lengkap} ({$l->posisi})",
                'status' => (string) $l->status,
            ])->values()->all(),
            'endpoints' => [
                'indexUrl' => PemberkasanMcuResource::getUrl('index'),
                'updateUrl' => route('admin.pemberkasan-mcus-editor.update', $record),
            ],
            'csrfToken' => csrf_token(),
        ];
    }
}
