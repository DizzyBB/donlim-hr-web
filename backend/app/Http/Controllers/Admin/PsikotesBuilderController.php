<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Resources\Psikotes\PsikotesResource;
use App\Http\Controllers\Controller;
use App\Models\Psikotes;
use App\Models\Ujian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PsikotesBuilderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('create_psikotes') ?? false, 403);

        $validated = $this->validatePayload($request);

        if ($validated['tipe_ujian'] === Ujian::TIPE_KRAEPELIN) {
            abort_unless($request->user()?->can('create_kraepelin_psikotes') ?? false, 403, 'Anda tidak memiliki hak akses untuk membuat Psikotes Kraepelin.');
        }

        $psikotes = Psikotes::create($validated);

        return response()->json([
            'message' => 'Psikotes berhasil dibuat.',
            'id' => $psikotes->id,
            'redirect_url' => PsikotesResource::getUrl('index'),
            'edit_url' => PsikotesResource::getUrl('edit', ['record' => $psikotes]),
        ], 201);
    }

    public function update(Request $request, Psikotes $psikotes): JsonResponse
    {
        abort_unless($request->user()?->can('edit_psikotes') ?? false, 403);

        $validated = $this->validatePayload($request);

        if ($validated['tipe_ujian'] === Ujian::TIPE_KRAEPELIN) {
            abort_unless($request->user()?->can('create_kraepelin_psikotes') ?? false, 403, 'Anda tidak memiliki hak akses untuk membuat Psikotes Kraepelin.');
        }

        $psikotes->update($validated);

        return response()->json([
            'message' => 'Psikotes berhasil diperbarui.',
            'id' => $psikotes->id,
            'redirect_url' => PsikotesResource::getUrl('index'),
            'edit_url' => PsikotesResource::getUrl('edit', ['record' => $psikotes]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'nama_ujian' => ['required', 'string', 'max:255'],
            'tipe_ujian' => ['required', 'in:standar,kraepelin'],
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:360'],
            'jenis' => ['nullable', 'string', 'max:50'],
            'departemen_id' => ['nullable', 'integer', 'exists:departemens,id'],
            'karyawan_id' => ['nullable', 'integer', 'exists:karyawans,id'],
            'kraepelin_config' => ['nullable', 'array'],
            'butir_soal' => ['nullable', 'array'],
        ]);
    }
}
