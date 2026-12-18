<?php

namespace App\Http\Controllers\Admin;

use App\Filament\Resources\Ujians\UjianResource;
use App\Http\Controllers\Controller;
use App\Models\Soal;
use App\Models\Ujian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UjianBuilderController extends Controller
{
    public function bankSoal(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Ujian::class);

        $search = trim((string) $request->query('q', ''));
        $tipe = trim((string) $request->query('tipe', ''));

        $query = Soal::query()->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('pertanyaan', 'like', "%{$search}%")
                    ->orWhere('kategori', 'like', "%{$search}%");
            });
        }

        if ($tipe !== '' && in_array($tipe, ['pg', 'pg_kompleks', 'bs', 'ur'], true)) {
            $query->where('tipe', $tipe);
        }

        $items = $query->limit(60)->get()->map(function (Soal $soal): array {
            return [
                'soal_id' => $soal->id,
                'tipe' => $soal->tipe,
                'bobot' => 10,
                'kategori' => $soal->kategori ?? '',
                'pertanyaan' => $soal->pertanyaan,
                'opsi' => is_array($soal->opsi) ? array_values($soal->opsi) : [],
                'jawaban_index' => $soal->jawaban_index ?? 0,
                'kunci_ganda' => $soal->tipe === 'pg_kompleks'
                    ? (json_decode((string) $soal->kunci, true) ?: [])
                    : [],
                'jawaban_singkat' => $soal->jawaban_singkat ?? 'benar',
                'kunci' => $soal->tipe === 'ur' ? ($soal->kunci ?? '') : '',
            ];
        })->values();

        return response()->json([
            'data' => $items,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Ujian::class);

        $validated = $this->validatePayload($request);

        if ($validated['tipe_ujian'] === Ujian::TIPE_KRAEPELIN) {
            abort_unless($request->user()?->can('create_kraepelin_ujians') ?? false, 403, 'Anda tidak memiliki hak akses untuk membuat Psikotes Kraepelin.');
        }

        /** @var Ujian $ujian */
        $ujian = DB::transaction(function () use ($validated): Ujian {
            $ujian = Ujian::create($this->extractUjianAttributes($validated));

            if ($validated['tipe_ujian'] === Ujian::TIPE_STANDAR) {
                UjianResource::syncQuestionsFromRepeater($ujian, $validated['butir_soal'] ?? []);
            }

            return $ujian;
        });

        return response()->json([
            'message' => 'Ujian berhasil dibuat.',
            'id' => $ujian->id,
            'redirect_url' => UjianResource::getUrl('index'),
            'edit_url' => UjianResource::getUrl('edit', ['record' => $ujian]),
        ], 201);
    }

    public function update(Request $request, Ujian $ujian): JsonResponse
    {
        Gate::authorize('update', $ujian);

        $validated = $this->validatePayload($request);

        if ($validated['tipe_ujian'] === Ujian::TIPE_KRAEPELIN) {
            abort_unless($request->user()?->can('create_kraepelin_ujians') ?? false, 403, 'Anda tidak memiliki hak akses untuk membuat Psikotes Kraepelin.');
        }

        DB::transaction(function () use ($ujian, $validated): void {
            $ujian->update($this->extractUjianAttributes($validated));

            if ($validated['tipe_ujian'] === Ujian::TIPE_STANDAR) {
                UjianResource::syncQuestionsFromRepeater($ujian, $validated['butir_soal'] ?? []);
            } else {
                $ujian->soal()->sync([]);
            }
        });

        return response()->json([
            'message' => 'Perubahan ujian berhasil disimpan.',
            'id' => $ujian->id,
            'redirect_url' => UjianResource::getUrl('index'),
            'edit_url' => UjianResource::getUrl('edit', ['record' => $ujian]),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        return $request->validate([
            'nama_ujian' => ['required', 'string', 'max:255'],
            'tipe_ujian' => ['required', Rule::in([Ujian::TIPE_STANDAR, Ujian::TIPE_KRAEPELIN])],
            'durasi_menit' => ['required', 'integer', 'min:1', 'max:480'],
            'jenis' => ['required', Rule::in(['karyawan_baru', 'departemen', 'perorangan'])],
            'departemen_id' => ['nullable', 'integer', 'exists:departemens,id', 'required_if:jenis,departemen'],
            'karyawan_id' => ['nullable', 'integer', 'exists:karyawans,id', 'required_if:jenis,perorangan'],
            'kraepelin_config' => ['nullable', 'array', 'required_if:tipe_ujian,kraepelin'],
            'kraepelin_config.jumlah_kolom' => ['required_if:tipe_ujian,kraepelin', 'integer', 'min:5', 'max:60'],
            'kraepelin_config.angka_per_kolom' => ['required_if:tipe_ujian,kraepelin', 'integer', 'min:10', 'max:50'],
            'kraepelin_config.detik_per_kolom' => ['required_if:tipe_ujian,kraepelin', 'integer', 'min:10', 'max:120'],
            'kraepelin_config.arah' => ['required_if:tipe_ujian,kraepelin', Rule::in(['bawah_ke_atas', 'atas_ke_bawah'])],
            'butir_soal' => ['nullable', 'array'],
            'butir_soal.*.soal_id' => ['nullable', 'integer'],
            'butir_soal.*.tipe' => ['required_with:butir_soal', Rule::in(['pg', 'pg_kompleks', 'bs', 'ur'])],
            'butir_soal.*.bobot' => ['required_with:butir_soal', 'numeric', 'min:1'],
            'butir_soal.*.kategori' => ['nullable', 'string', 'max:100'],
            'butir_soal.*.pertanyaan' => ['required_with:butir_soal', 'string'],
            'butir_soal.*.opsi' => ['nullable', 'array'],
            'butir_soal.*.jawaban_index' => ['nullable', 'integer', 'min:0'],
            'butir_soal.*.kunci_ganda' => ['nullable', 'array'],
            'butir_soal.*.jawaban_singkat' => ['nullable', Rule::in(['benar', 'salah'])],
            'butir_soal.*.kunci' => ['nullable', 'string'],
        ], [
            'nama_ujian.required' => 'Nama ujian wajib diisi.',
            'departemen_id.required_if' => 'Departemen wajib dipilih untuk target Per Departemen.',
            'karyawan_id.required_if' => 'Karyawan wajib dipilih untuk target Perorangan.',
            'butir_soal.*.pertanyaan.required_with' => 'Teks pertanyaan pada setiap soal wajib diisi.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function extractUjianAttributes(array $validated): array
    {
        $isKraepelin = $validated['tipe_ujian'] === Ujian::TIPE_KRAEPELIN;
        $kraepelinConfig = $isKraepelin ? [
            'jumlah_kolom' => (int) ($validated['kraepelin_config']['jumlah_kolom'] ?? 40),
            'angka_per_kolom' => (int) ($validated['kraepelin_config']['angka_per_kolom'] ?? 25),
            'detik_per_kolom' => (int) ($validated['kraepelin_config']['detik_per_kolom'] ?? 15),
            'arah' => (string) ($validated['kraepelin_config']['arah'] ?? 'bawah_ke_atas'),
        ] : null;

        $durasiMenit = $isKraepelin
            ? max(1, (int) ceil(($kraepelinConfig['jumlah_kolom'] * $kraepelinConfig['detik_per_kolom']) / 60))
            : (int) $validated['durasi_menit'];

        return [
            'nama_ujian' => trim((string) $validated['nama_ujian']),
            'tipe_ujian' => $validated['tipe_ujian'],
            'durasi_menit' => $durasiMenit,
            'jenis' => $validated['jenis'],
            'departemen_id' => $validated['jenis'] === 'departemen' ? $validated['departemen_id'] : null,
            'karyawan_id' => $validated['jenis'] === 'perorangan' ? $validated['karyawan_id'] : null,
            'kraepelin_config' => $kraepelinConfig,
        ];
    }
}
