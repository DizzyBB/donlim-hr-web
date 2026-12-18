<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Blacklist;
use App\Models\Kandidat;
use App\Models\Lamaran;
use App\Models\PemberkasanMcu;
use App\Support\ApiResourceRegistry;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class ResourceController extends Controller
{
    /**
     * Alias kompatibilitas ke registry deklaratif seluruh resource API.
     *
     * @var array<string, array<string, mixed>>
     */
    public const RESOURCES = ApiResourceRegistry::RESOURCES;

    /**
     * List all available API resources so frontends can discover the data bank endpoints.
     */
    public function catalog(): JsonResponse
    {
        $endpoints = [];
        foreach (ApiResourceRegistry::RESOURCES as $slug => $config) {
            $endpoints[$slug] = [
                'endpoint' => url("/api/v1/{$slug}"),
                'readonly' => (bool) ($config['readonly'] ?? false),
                'searchable' => $config['searchable'],
                'filterable' => $config['filterable'],
                'relations' => $config['with'],
            ];
        }

        return response()->json([
            'version' => 'v1',
            'resources' => $endpoints,
        ]);
    }

    public function index(Request $request, string $resource): JsonResponse
    {
        $config = $this->resolveConfig($resource);
        $modelClass = $config['model'];

        $this->authorizeAction($request, 'viewAny', $modelClass);

        /** @var Builder<Model> $query */
        $query = $modelClass::query();

        if (! empty($config['with'])) {
            $query->with($config['with']);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '' && ! empty($config['searchable'])) {
            $query->where(function (Builder $q) use ($config, $search): void {
                foreach ($config['searchable'] as $column) {
                    $q->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        foreach ($config['filterable'] ?? [] as $filterColumn) {
            if ($request->query->has($filterColumn) && $request->query($filterColumn) !== '') {
                $query->where($filterColumn, $request->query($filterColumn));
            }
        }

        $sortBy = (string) $request->query('sort_by', $config['default_sort'][0]);
        $sortDir = strtolower((string) $request->query('sort_dir', $config['default_sort'][1])) === 'asc' ? 'asc' : 'desc';
        $table = (new $modelClass)->getTable();

        if (Schema::hasColumn($table, $sortBy)) {
            $query->orderBy($sortBy, $sortDir);
        } else {
            $query->orderBy($config['default_sort'][0], $config['default_sort'][1]);
        }

        if ($request->boolean('all')) {
            return response()->json([
                'data' => $query->get(),
            ]);
        }

        $perPage = max(1, min(100, (int) $request->query('per_page', 15)));

        return response()->json($query->paginate($perPage));
    }

    public function show(Request $request, string $resource, int|string $id): JsonResponse
    {
        $config = $this->resolveConfig($resource);
        $modelClass = $config['model'];

        $record = $modelClass::with($config['with'] ?? [])->findOrFail($id);
        $this->authorizeAction($request, 'view', $record);

        return response()->json([
            'data' => $record,
        ]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $config = $this->resolveConfig($resource);
        abort_if(! empty($config['readonly']), 403, 'Resource ini bersifat read-only.');

        $modelClass = $config['model'];
        $this->authorizeAction($request, 'create', $modelClass);

        $validated = $request->validate(
            $config['rules'] ?? [],
            ApiResourceRegistry::validationMessages(),
            ApiResourceRegistry::validationAttributes(),
        );
        $validated = $this->prepareAttributes($resource, $validated, $request);

        if ($resource === 'lamarans') {
            $nik = trim((string) ($validated['nik'] ?? ''));
            $email = strtolower(trim((string) ($validated['email'] ?? '')));
            $noHp = trim((string) ($validated['no_hp'] ?? ''));
            $lowonganId = $validated['lowongan_id'] ?? null;
            $posisi = strtolower(trim((string) ($validated['posisi'] ?? '')));

            $hasActiveDuplicate = Lamaran::query()
                ->whereNotIn('status', ['accepted', 'rejected'])
                ->where(function ($q) use ($nik, $email): void {
                    if ($nik !== '') {
                        $q->where('nik', $nik);
                    }
                    if ($email !== '') {
                        $nik !== ''
                            ? $q->orWhereRaw('LOWER(email) = ?', [$email])
                            : $q->whereRaw('LOWER(email) = ?', [$email]);
                    }
                })
                ->where(function ($q) use ($lowonganId, $posisi): void {
                    if (! empty($lowonganId)) {
                        $q->where('lowongan_id', $lowonganId);
                        if ($posisi !== '') {
                            $q->orWhereRaw('LOWER(posisi) = ?', [$posisi]);
                        }
                    } elseif ($posisi !== '') {
                        $q->whereRaw('LOWER(posisi) = ?', [$posisi]);
                    }
                })
                ->exists();

            if ($hasActiveDuplicate) {
                return response()->json([
                    'message' => 'Anda sudah memiliki lamaran yang sedang diproses untuk posisi ini. Tunggu hingga hasil seleksi final (Diterima/Ditolak) sebelum melamar kembali.',
                    'errors' => [
                        'posisi' => ['Anda sudah memiliki lamaran yang sedang diproses untuk posisi ini.'],
                    ],
                ], 422);
            }

            // Jika pelamar terdaftar di Blacklist aktif, lamaran tetap tercatat namun otomatis berstatus ditolak (rejected).
            if (Blacklist::findActiveMatch($nik, $email, $noHp) !== null) {
                $validated['status'] = 'rejected';
                if (empty($validated['catatan_hr'])) {
                    $validated['catatan_hr'] = 'Mohon maaf, lamaran Anda belum dapat diproses lebih lanjut pada periode ini.';
                }
            }
        }

        if ($resource === 'pemberkasan-mcus' && ! empty($validated['nik'])) {
            $existing = PemberkasanMcu::query()
                ->where('nik', trim((string) $validated['nik']))
                ->latest('created_at')
                ->first();

            if ($existing) {
                $existing->fill($validated);
                $existing->submitted_at = now();
                $existing->save();
                $record = $existing;
            } else {
                /** @var Model $record */
                $record = $modelClass::create($validated);
            }
        } else {
            /** @var Model $record */
            $record = $modelClass::create($validated);
        }

        if (! empty($config['with'])) {
            $record->load($config['with']);
        }

        return response()->json([
            'message' => 'Data berhasil dibuat.',
            'data' => $record,
        ], 201);
    }

    public function update(Request $request, string $resource, int|string $id): JsonResponse
    {
        $config = $this->resolveConfig($resource);
        abort_if(! empty($config['readonly']), 403, 'Resource ini bersifat read-only.');

        $modelClass = $config['model'];
        $record = $modelClass::findOrFail($id);
        $this->authorizeAction($request, 'update', $record);

        $rules = $config['update_rules'] ?? collect($config['rules'] ?? [])
            ->map(fn ($ruleSet) => array_merge(['sometimes'], (array) $ruleSet))
            ->all();

        $validated = $request->validate(
            $rules,
            ApiResourceRegistry::validationMessages(),
            ApiResourceRegistry::validationAttributes(),
        );
        $validated = $this->prepareAttributes($resource, $validated, $request);

        $record->update($validated);

        if (! empty($config['with'])) {
            $record->load($config['with']);
        }

        return response()->json([
            'message' => 'Data berhasil diperbarui.',
            'data' => $record,
        ]);
    }

    public function destroy(Request $request, string $resource, int|string $id): JsonResponse
    {
        $config = $this->resolveConfig($resource);
        abort_if(! empty($config['readonly']), 403, 'Resource ini bersifat read-only.');

        $modelClass = $config['model'];
        $record = $modelClass::findOrFail($id);
        $this->authorizeAction($request, 'delete', $record);

        $record->delete();

        return response()->json([
            'message' => 'Data berhasil dihapus.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveConfig(string $resource): array
    {
        abort_unless(isset(ApiResourceRegistry::RESOURCES[$resource]), 404, "Resource '{$resource}' tidak ditemukan.");

        return ApiResourceRegistry::RESOURCES[$resource];
    }

    private function authorizeAction(Request $request, string $ability, string|Model $target): void
    {
        $modelClass = is_string($target) ? $target : $target::class;

        if (Gate::getPolicyFor($modelClass) !== null) {
            Gate::authorize($ability, $target);

            return;
        }

        $user = $request->user();
        abort_if(! $user || $user->isKaryawan() || $user->isKandidat(), 403, 'Akses ditolak.');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function prepareAttributes(string $resource, array $attributes, ?Request $request = null): array
    {
        if ($resource === 'users') {
            if (! empty($attributes['password'])) {
                $attributes['password'] = Hash::make($attributes['password']);
            } else {
                unset($attributes['password']);
            }
        }

        if ($resource === 'roles' && empty($attributes['guard_name'])) {
            $attributes['guard_name'] = 'web';
        }

        if ($resource === 'internal-documents' && empty($attributes['uploaded_by'])) {
            $attributes['uploaded_by'] = auth()->id();
        }

        if ($resource === 'lamarans') {
            if ($request?->hasFile('cv')) {
                $attributes['cv_path'] = $request->file('cv')->store('cv', 'public');
            } elseif (empty($attributes['cv_path'])) {
                $nik = trim((string) ($attributes['nik'] ?? ''));
                $email = strtolower(trim((string) ($attributes['email'] ?? '')));
                if ($nik !== '' || $email !== '') {
                    $kandidatCv = Kandidat::query()
                        ->where(function ($q) use ($nik, $email): void {
                            if ($nik !== '') {
                                $q->where('nik', $nik);
                            }
                            if ($email !== '') {
                                $nik !== ''
                                    ? $q->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(email) = ?', [$email]))
                                    : $q->whereHas('user', fn ($u) => $u->whereRaw('LOWER(email) = ?', [$email]));
                            }
                        })
                        ->value('cv_path');

                    if (filled($kandidatCv)) {
                        $attributes['cv_path'] = $kandidatCv;
                    }
                }
            }
            unset($attributes['cv']);
        }

        if ($resource === 'proposal-kemitraans') {
            if ($request?->hasFile('proposal_file')) {
                $attributes['proposal_path'] = $request->file('proposal_file')->store('proposal-kemitraan', 'public');
            }
            unset($attributes['proposal_file']);
        }

        if ($resource === 'pemberkasan-mcus') {
            $fileMap = [
                'cv' => 'cv_path',
                'surat_lamaran' => 'surat_lamaran_path',
                'ktp' => 'ktp_path',
                'kk' => 'kk_path',
                'ijazah' => 'ijazah_path',
                'pas_foto' => 'pas_foto_path',
                'skck' => 'skck_path',
                'npwp_bpjs' => 'npwp_bpjs_path',
            ];

            foreach ($fileMap as $inputKey => $column) {
                if ($request?->hasFile($inputKey)) {
                    $attributes[$column] = $request->file($inputKey)->store('pemberkasan', 'public');
                }
                unset($attributes[$inputKey]);
            }

            if (empty($attributes['jenis_kegiatan'])) {
                $attributes['jenis_kegiatan'] = 'PEMBERKASAN';
            }
        }

        if ($resource === 'hasil-ujians') {
            if (! isset($attributes['nilai_total'])) {
                if (isset($attributes['nilai'])) {
                    $attributes['nilai_total'] = $attributes['nilai'];
                } elseif (isset($attributes['skor'])) {
                    $attributes['nilai_total'] = $attributes['skor'];
                }
            }
            unset($attributes['nilai'], $attributes['skor']);

            if (isset($attributes['status'])) {
                $attributes['status'] = match (strtolower((string) $attributes['status'])) {
                    'selesai', 'completed', 'finished', 'done' => 'selesai_dinilai',
                    'menunggu', 'pending', 'belum' => 'belum_dinilai',
                    default => $attributes['status'],
                };
            }
        }

        $dateTimeFields = [
            'waktu_mulai',
            'waktu_selesai',
            'start_time',
            'end_time',
            'masa_berlaku_mulai',
            'masa_berlaku_selesai',
        ];

        $appTimezone = config('app.timezone', 'Asia/Jakarta');
        foreach ($dateTimeFields as $field) {
            if (! empty($attributes[$field])) {
                $attributes[$field] = Carbon::parse($attributes[$field])
                    ->timezone($appTimezone)
                    ->format('Y-m-d H:i:s');
            }
        }

        return $attributes;
    }
}
