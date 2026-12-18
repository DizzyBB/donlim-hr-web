<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\TrainingRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CalendarController extends Controller
{
    /** Palette warna cerah & kontras untuk setiap ruangan. */
    public static function getRoomColor(?int $roomId): string
    {
        if (! $roomId) {
            return '#64748b'; // Slate gray untuk tanpa ruangan / custom
        }

        $palette = [
            '#3b82f6', // blue
            '#8b5cf6', // violet
            '#10b981', // emerald
            '#f59e0b', // amber
            '#ec4899', // pink
            '#06b6d4', // cyan
            '#f97316', // orange
        ];

        return $palette[($roomId - 1) % count($palette)];
    }

    /**
     * FullCalendar otomatis mengirim ?start=...&end=... (ISO8601) sesuai range yang tampil.
     * Filter opsional: ?room_id=3&include_pending=0
     * Session-authenticated (bukan token) karena dipanggil dari halaman Blade yang sama.
     */
    public function events(Request $request): JsonResponse
    {
        $request->validate([
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
            'room_id' => ['nullable'],
            'include_pending' => ['nullable', 'boolean'],
        ]);

        $statuses = $request->boolean('include_pending', true)
            ? ['approved', 'pending']
            : ['approved'];

        $roomId = $request->room_id;

        $events = TrainingRequest::with(['room:id,name,capacity,location', 'karyawan.user:id,name', 'karyawan.departemen:id,nama', 'reviewer:id,name'])
            ->whereIn('status', $statuses)
            ->when($roomId !== null && $roomId !== '', function ($q) use ($roomId) {
                if ($roomId === 'custom' || $roomId === '0') {
                    $q->whereNull('room_id');
                } else {
                    $q->where('room_id', (int) $roomId);
                }
            })
            ->when($request->start && $request->end, fn ($q) => $q->overlapping($request->start, $request->end))
            ->orderBy('start_time')
            ->get()
            ->map(function (TrainingRequest $t) {
                $roomColor = self::getRoomColor($t->room_id);
                $isPending = ($t->status === 'pending');

                return [
                    'id' => $t->id,
                    'title' => $t->title,
                    'start' => $t->start_time->toIso8601String(),
                    'end' => $t->end_time->toIso8601String(),
                    'backgroundColor' => $isPending ? '#fef3c7' : '#ffffff',
                    'borderColor' => $isPending ? '#d97706' : $roomColor,
                    'textColor' => $isPending ? '#92400e' : '#0f172a',
                    'extendedProps' => [
                        'status' => $t->status,
                        'kind' => $t->kind,
                        'type' => $t->type,
                        'title' => $t->title,
                        'description' => $t->description,
                        'reason' => $t->reason,
                        'objective' => $t->objective,
                        'admin_note' => $t->admin_note,
                        'room_id' => $t->room_id,
                        'room' => $t->room?->name ?? $t->room_name_custom ?? 'Ruangan Khusus / Belum Ditentukan',
                        'room_capacity' => $t->room?->capacity,
                        'room_location' => $t->room?->location,
                        'room_color' => $roomColor,
                        'requester' => $t->karyawan?->nama ?? $t->karyawan?->user?->name ?? 'Pemohon',
                        'requester_nik' => $t->karyawan?->nik ?? '-',
                        'requester_dept' => $t->karyawan?->departemen?->nama ?? '-',
                        'requester_email' => $t->email ?? $t->karyawan?->email ?? '-',
                        'reviewer' => $t->reviewer?->name,
                        'reviewed_at' => $t->reviewed_at?->format('d M Y H:i'),
                        'mailto_url' => \App\Filament\Resources\TrainingRequests\Tables\TrainingRequestsTable::getMailtoUrl($t),
                    ],
                ];
            });

        return response()->json($events);
    }

    /**
     * Buat pengajuan Training atau Booking Ruangan langsung dari klik tanggal kalender.
     */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', TrainingRequest::class);

        $validated = $request->validate([
            'kind' => ['required', 'in:training,room'],
            'title' => ['required', 'string', 'max:255'],
            'karyawan_id' => ['required', 'exists:karyawans,id'],
            'type' => ['nullable', 'in:internal,external'],
            'estimated_budget' => ['nullable', 'numeric', 'min:0'],
            'room_id' => ['nullable'],
            'room_name_custom' => ['nullable', 'string', 'max:255'],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'status' => ['nullable', 'in:approved,pending'],
            'description' => ['nullable', 'string', 'max:1500'],
            'objective' => ['nullable', 'string', 'max:1500'],
        ], [
            'title.required' => 'Judul kegiatan wajib diisi.',
            'karyawan_id.required' => 'Pemohon / penanggung jawab wajib dipilih.',
            'end_time.after' => 'Waktu selesai harus setelah waktu mulai.',
        ]);

        $roomId = null;
        $roomCustom = null;
        if (! empty($validated['room_id']) && $validated['room_id'] !== 'custom') {
            $roomId = (int) $validated['room_id'];
        } else {
            $roomCustom = trim((string) ($validated['room_name_custom'] ?? '')) ?: null;
        }

        $status = $validated['status'] ?? TrainingRequest::STATUS_APPROVED;

        try {
            $created = DB::transaction(function () use ($validated, $roomId, $roomCustom, $status): TrainingRequest {
                if ($roomId && $status === TrainingRequest::STATUS_APPROVED) {
                    Room::whereKey($roomId)->lockForUpdate()->first();

                    $bentrok = TrainingRequest::query()
                        ->inRoom($roomId)
                        ->where('status', TrainingRequest::STATUS_APPROVED)
                        ->overlapping($validated['start_time'], $validated['end_time'])
                        ->exists();

                    if ($bentrok) {
                        throw new \Exception('Jadwal bentrok dengan pengajuan lain yang sudah disetujui di ruangan tersebut.');
                    }
                }

                $karyawan = \App\Models\Karyawan::with('user')->find((int) $validated['karyawan_id']);

                return TrainingRequest::create([
                    'karyawan_id' => (int) $validated['karyawan_id'],
                    'email' => $karyawan?->user?->email ?? auth()->user()?->email ?? 'hr@donlim.local',
                    'kind' => $validated['kind'],
                    'type' => $validated['kind'] === 'training' ? ($validated['type'] ?? 'internal') : 'internal',
                    'estimated_budget' => ($validated['kind'] === 'training' && ($validated['type'] ?? 'internal') === 'external')
                        ? ($validated['estimated_budget'] ?? null)
                        : null,
                    'title' => $validated['title'],
                    'room_id' => $roomId,
                    'room_name_custom' => $roomCustom,
                    'start_time' => $validated['start_time'],
                    'end_time' => $validated['end_time'],
                    'status' => $status,
                    'description' => $validated['description'] ?? null,
                    'objective' => $validated['objective'] ?? null,
                    'reviewed_by' => $status === TrainingRequest::STATUS_APPROVED ? auth()->id() : null,
                    'reviewed_at' => $status === TrainingRequest::STATUS_APPROVED ? now() : null,
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => "Jadwal \"{$created->title}\" berhasil ditambahkan.",
                'id' => $created->id,
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Setujui pengajuan langsung dari kalender via AJAX.
     */
    public function approve(TrainingRequest $trainingRequest, Request $request): JsonResponse
    {
        try {
            DB::transaction(function () use ($trainingRequest) {
                $current = TrainingRequest::whereKey($trainingRequest->id)->lockForUpdate()->firstOrFail();

                if ($current->room_id) {
                    Room::whereKey($current->room_id)->lockForUpdate()->first();

                    $bentrok = TrainingRequest::query()
                        ->inRoom($current->room_id)
                        ->where('status', TrainingRequest::STATUS_APPROVED)
                        ->where('id', '!=', $current->id)
                        ->overlapping($current->start_time, $current->end_time)
                        ->exists();

                    if ($bentrok) {
                        throw new \Exception('Tidak bisa disetujui: jadwal bentrok dengan pengajuan lain yang sudah disetujui di ruangan yang sama.');
                    }
                }

                $current->update([
                    'status' => TrainingRequest::STATUS_APPROVED,
                    'reviewed_by' => auth()->id(),
                    'reviewed_at' => now(),
                ]);
            });

            $trainingRequest->refresh();
            $mailto = \App\Filament\Resources\TrainingRequests\Tables\TrainingRequestsTable::getMailtoUrl($trainingRequest);

            return response()->json([
                'success' => true,
                'message' => "Pengajuan \"{$trainingRequest->title}\" berhasil disetujui.",
                'mailto' => $mailto,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Tolak pengajuan langsung dari kalender via AJAX.
     */
    public function reject(TrainingRequest $trainingRequest, Request $request): JsonResponse
    {
        $request->validate([
            'admin_note' => ['required', 'string', 'max:1000'],
        ]);

        $trainingRequest->update([
            'status' => TrainingRequest::STATUS_REJECTED,
            'admin_note' => $request->admin_note,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);

        $trainingRequest->refresh();
        $mailto = \App\Filament\Resources\TrainingRequests\Tables\TrainingRequestsTable::getMailtoUrl($trainingRequest);

        return response()->json([
            'success' => true,
            'message' => "Pengajuan \"{$trainingRequest->title}\" telah ditolak.",
            'mailto' => $mailto,
        ]);
    }
}
