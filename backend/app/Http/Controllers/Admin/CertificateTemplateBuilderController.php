<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CertificateTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class CertificateTemplateBuilderController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', CertificateTemplate::class);

        $validated = $this->validatePayload($request, isCreate: true);

        $bgPath = $request->file('background')->store('certificate-templates', 'public');

        $template = CertificateTemplate::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'background_path' => $bgPath,
            'orientation' => $validated['orientation'],
            'layout_config' => $this->decodeLayout($validated['layout_config']),
            'is_active' => filter_var($validated['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Template sertifikat berhasil dibuat.',
            'id' => $template->id,
            'redirect' => route('filament.admin.resources.certificate-templates.index'),
        ], 201);
    }

    public function update(Request $request, CertificateTemplate $certificateTemplate): JsonResponse
    {
        Gate::authorize('update', $certificateTemplate);

        $validated = $this->validatePayload($request, isCreate: false);

        $bgPath = $certificateTemplate->background_path;
        if ($request->hasFile('background')) {
            if ($bgPath && Storage::disk('public')->exists($bgPath)) {
                Storage::disk('public')->delete($bgPath);
            }
            $bgPath = $request->file('background')->store('certificate-templates', 'public');
        }

        $certificateTemplate->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'background_path' => $bgPath,
            'orientation' => $validated['orientation'],
            'layout_config' => $this->decodeLayout($validated['layout_config']),
            'is_active' => filter_var($validated['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
        ]);

        return response()->json([
            'message' => 'Template sertifikat berhasil diperbarui.',
            'id' => $certificateTemplate->id,
            'redirect' => route('filament.admin.resources.certificate-templates.index'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, bool $isCreate): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'orientation' => ['required', 'in:landscape,portrait'],
            'is_active' => ['nullable'],
            'layout_config' => ['required', 'string'],
            'background' => [$isCreate ? 'required' : 'nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
        ], [
            'name.required' => 'Nama template / tema wajib diisi.',
            'background.required' => 'Gambar template sertifikat wajib diunggah.',
            'background.image' => 'File template harus berupa gambar (PNG/JPG/WEBP).',
            'background.max' => 'Ukuran gambar template maksimal 5 MB.',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function decodeLayout(string $raw): array
    {
        $decoded = json_decode($raw, true);

        return is_array($decoded) && $decoded !== []
            ? array_values($decoded)
            : CertificateTemplate::defaultLayout();
    }
}
