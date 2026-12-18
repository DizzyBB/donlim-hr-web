<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminChatMessage;
use App\Models\AdminChatMessageReaction;
use App\Models\AdminChatMessageStar;
use App\Models\AdminChatParticipant;
use App\Models\AdminChatRoom;
use App\Models\Karyawan;
use App\Models\Lamaran;
use App\Models\Offering;
use App\Models\RecruitmentNeed;
use App\Models\User;
use App\Services\FeishuNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminChatController extends Controller
{
    public function unreadCount(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('view_admin_chat'), 403);

        return response()->json([
            'unread_count' => \App\Filament\Pages\AdminChatPage::unreadCountForUser($user),
        ]);
    }

    public function bootstrap(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('view_admin_chat'), 403);

        $rooms = $this->buildRoomList($user);
        $activeRoomId = (int) ($request->query('room_id') ?: ($rooms[0]['id'] ?? 0));

        $messages = [];
        if ($activeRoomId > 0) {
            $room = AdminChatRoom::find($activeRoomId);
            if ($room && $this->canAccessRoom($user, $room)) {
                $this->touchRead($room->id, $user->id);
                $messages = $this->fetchMessages($room->id, null, $user);
                // Reset unread on active room in payload
                foreach ($rooms as &$r) {
                    if ($r['id'] === $room->id) {
                        $r['unread_count'] = 0;
                    }
                }
                unset($r);
            }
        }

        $peers = User::query()
            ->where('id', '!=', $user->id)
            ->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Kandidat'))
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'email' => $u->email,
            ])
            ->values()
            ->all();

        $references = $this->quickReferences();

        return response()->json([
            'me' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'canCreateChannel' => $user->can('create_admin_chat_channels'),
            'rooms' => $rooms,
            'activeRoomId' => $activeRoomId,
            'messages' => $messages,
            'peers' => $peers,
            'references' => $references,
        ]);
    }

    public function messages(Request $request, AdminChatRoom $room): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('view_admin_chat') && $this->canAccessRoom($user, $room), 403);

        $afterId = $request->query('after_id') ? (int) $request->query('after_id') : null;
        $this->touchRead($room->id, $user->id);

        $sync = null;
        if ($afterId !== null && $afterId > 0) {
            $syncRows = AdminChatMessage::query()
                ->with('reactions')
                ->where('room_id', $room->id)
                ->latest('id')
                ->limit(60)
                ->get(['id', 'is_pinned']);

            $sync = [
                'min_id' => $syncRows->min('id') ?? 0,
                'existing_ids' => $syncRows->pluck('id')->values()->all(),
                'items' => $syncRows->mapWithKeys(fn (AdminChatMessage $m): array => [
                    $m->id => [
                        'is_pinned' => (bool) $m->is_pinned,
                        'reactions' => $this->formatReactions($m, $user->id),
                    ],
                ])->all(),
            ];
        }

        return response()->json([
            'messages' => $this->fetchMessages($room->id, $afterId, $user),
            'sync' => $sync,
            'rooms' => $this->buildRoomList($user),
        ]);
    }

    public function storeMessage(Request $request, AdminChatRoom $room, FeishuNotificationService $feishu): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('view_admin_chat') && $this->canAccessRoom($user, $room), 403);

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:3000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:5120'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx', 'max:5120'],
            'ref_type' => ['nullable', 'string', 'in:lamaran,offering,kebutuhan,interview'],
            'ref_id' => ['nullable', 'integer'],
            'ref_label' => ['nullable', 'string', 'max:255'],
            'reply_to_id' => ['nullable', 'integer', 'exists:admin_chat_messages,id'],
            'forward_feishu' => ['nullable', 'boolean'],
        ]);

        $body = trim((string) ($validated['body'] ?? ''));
        $files = [];
        if ($request->hasFile('attachments')) {
            $files = array_values(array_filter($request->file('attachments')));
        } elseif ($request->hasFile('attachment')) {
            $files = [$request->file('attachment')];
        }

        if ($body === '' && count($files) === 0 && empty($validated['ref_label'])) {
            return response()->json([
                'message' => 'Pesan atau lampiran tidak boleh kosong.',
            ], 422);
        }

        $created = [];
        if (count($files) === 0) {
            $created[] = AdminChatMessage::create([
                'room_id' => $room->id,
                'user_id' => $user->id,
                'reply_to_id' => $validated['reply_to_id'] ?? null,
                'body' => $body !== '' ? $body : null,
                'ref_type' => $validated['ref_type'] ?? null,
                'ref_id' => $validated['ref_id'] ?? null,
                'ref_label' => $validated['ref_label'] ?? null,
            ]);
        } else {
            foreach ($files as $idx => $file) {
                $isFirst = $idx === 0;
                $created[] = AdminChatMessage::create([
                    'room_id' => $room->id,
                    'user_id' => $user->id,
                    'reply_to_id' => $isFirst ? ($validated['reply_to_id'] ?? null) : null,
                    'body' => $isFirst && $body !== '' ? $body : null,
                    'attachment_path' => $file->store('admin-chat', 'public'),
                    'attachment_name' => $file->getClientOriginalName(),
                    'attachment_mime' => $file->getClientMimeType(),
                    'ref_type' => $isFirst ? ($validated['ref_type'] ?? null) : null,
                    'ref_id' => $isFirst ? ($validated['ref_id'] ?? null) : null,
                    'ref_label' => $isFirst ? ($validated['ref_label'] ?? null) : null,
                ]);
            }
        }

        $room->touch();
        $this->touchRead($room->id, $user->id);

        if ($request->boolean('forward_feishu')) {
            $roomTitle = $room->type === 'channel' ? "#{$room->name}" : 'Direct Message';
            $attachmentNames = collect($created)->pluck('attachment_name')->filter()->implode(', ');
            $feishuText = "[{$roomTitle}] {$user->name}: " . ($body !== '' ? $body : ($attachmentNames ?: 'Lampiran baru'));
            if (! empty($validated['ref_label'])) {
                $feishuText .= "\nRef: {$validated['ref_label']}";
            }
            $feishu->send('admin_chat', "Pesan Chat Admin ({$roomTitle})", $feishuText);
        }

        $formatted = collect($created)
            ->map(fn (AdminChatMessage $m) => $this->formatMessage($m->load(['sender', 'replyTo.sender', 'reactions', 'stars']), $user))
            ->values()
            ->all();

        return response()->json([
            'message' => $formatted[0],
            'messages' => $formatted,
        ], 201);
    }

    public function startDm(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('view_admin_chat'), 403);

        $validated = $request->validate([
            'nik' => ['required', 'string', 'max:50'],
        ]);

        $nik = trim((string) $validated['nik']);
        $karyawan = Karyawan::query()
            ->with('user')
            ->where('nik', $nik)
            ->first();

        if (! $karyawan || ! $karyawan->user) {
            return response()->json([
                'message' => "Nomor karyawan (NIK) '{$nik}' tidak ditemukan atau belum memiliki akun.",
            ], 422);
        }

        $targetId = (int) $karyawan->user_id;
        if ($targetId === $user->id) {
            return response()->json(['message' => 'Tidak dapat membuat DM dengan diri sendiri.'], 422);
        }

        $existingRoom = $this->getOrCreateDmRoom($user->id, $targetId);

        $this->touchRead($existingRoom->id, $user->id);

        return response()->json([
            'roomId' => $existingRoom->id,
            'rooms' => $this->buildRoomList($user),
            'messages' => $this->fetchMessages($existingRoom->id, null, $user),
        ]);
    }

    public function react(Request $request, AdminChatMessage $message): JsonResponse
    {
        $user = $request->user();
        $room = $message->room;
        abort_unless($user && $user->can('view_admin_chat') && $room && $this->canAccessRoom($user, $room), 403);

        $validated = $request->validate([
            'emoji' => ['required', 'string', 'max:16'],
        ]);

        $existing = AdminChatMessageReaction::query()
            ->where('message_id', $message->id)
            ->where('user_id', $user->id)
            ->where('emoji', $validated['emoji'])
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            AdminChatMessageReaction::create([
                'message_id' => $message->id,
                'user_id' => $user->id,
                'emoji' => $validated['emoji'],
            ]);
        }

        return response()->json([
            'message' => $this->formatMessage($message->fresh(['sender', 'replyTo.sender', 'reactions', 'stars']), $user),
        ]);
    }

    public function toggleStar(Request $request, AdminChatMessage $message): JsonResponse
    {
        $user = $request->user();
        $room = $message->room;
        abort_unless($user && $user->can('view_admin_chat') && $room && $this->canAccessRoom($user, $room), 403);

        $existing = AdminChatMessageStar::query()
            ->where('message_id', $message->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            AdminChatMessageStar::create([
                'message_id' => $message->id,
                'user_id' => $user->id,
            ]);
        }

        return response()->json([
            'message' => $this->formatMessage($message->fresh(['sender', 'replyTo.sender', 'reactions', 'stars']), $user),
        ]);
    }

    public function togglePin(Request $request, AdminChatMessage $message): JsonResponse
    {
        $user = $request->user();
        $room = $message->room;
        abort_unless($user && $user->can('view_admin_chat') && $room && $this->canAccessRoom($user, $room), 403);

        $nextPinned = ! $message->is_pinned;
        $message->update([
            'is_pinned' => $nextPinned,
            'pinned_by' => $nextPinned ? $user->id : null,
        ]);

        return response()->json([
            'message' => $this->formatMessage($message->fresh(['sender', 'replyTo.sender', 'reactions', 'stars']), $user),
        ]);
    }

    public function forward(Request $request, AdminChatMessage $message): JsonResponse
    {
        $user = $request->user();
        $sourceRoom = $message->room;
        abort_unless($user && $user->can('view_admin_chat') && $sourceRoom && $this->canAccessRoom($user, $sourceRoom), 403);

        $validated = $request->validate([
            'target_room_ids' => ['required', 'array', 'min:1'],
            'target_room_ids.*' => ['integer', 'exists:admin_chat_rooms,id'],
        ]);

        $count = $this->copyMessagesToRooms([$message], $validated['target_room_ids'], $user);

        return response()->json([
            'forwarded' => $count,
            'rooms' => $this->buildRoomList($user),
        ]);
    }

    public function bulkForward(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('view_admin_chat'), 403);

        $validated = $request->validate([
            'message_ids' => ['required', 'array', 'min:1'],
            'message_ids.*' => ['integer', 'exists:admin_chat_messages,id'],
            'target_room_ids' => ['required', 'array', 'min:1'],
            'target_room_ids.*' => ['integer', 'exists:admin_chat_rooms,id'],
        ]);

        $messages = AdminChatMessage::with('room')
            ->whereIn('id', $validated['message_ids'])
            ->orderBy('id')
            ->get()
            ->filter(fn (AdminChatMessage $m) => $m->room && $this->canAccessRoom($user, $m->room))
            ->values()
            ->all();

        $count = $this->copyMessagesToRooms($messages, $validated['target_room_ids'], $user);

        return response()->json([
            'forwarded' => $count,
            'rooms' => $this->buildRoomList($user),
        ]);
    }

    public function replyPrivately(Request $request, AdminChatMessage $message): JsonResponse
    {
        $user = $request->user();
        $sourceRoom = $message->room;
        abort_unless($user && $user->can('view_admin_chat') && $sourceRoom && $this->canAccessRoom($user, $sourceRoom), 403);

        if ((int) $message->user_id === $user->id) {
            return response()->json(['message' => 'Tidak dapat membalas secara pribadi ke diri sendiri.'], 422);
        }

        $dmRoom = $this->getOrCreateDmRoom($user->id, (int) $message->user_id);
        $this->touchRead($dmRoom->id, $user->id);

        return response()->json([
            'roomId' => $dmRoom->id,
            'rooms' => $this->buildRoomList($user),
            'messages' => $this->fetchMessages($dmRoom->id, null, $user),
            'replyTo' => $this->formatMessage($message->load(['sender', 'replyTo.sender', 'reactions', 'stars']), $user),
        ]);
    }

    public function destroyMessage(Request $request, AdminChatMessage $message): JsonResponse
    {
        $user = $request->user();
        $room = $message->room;
        abort_unless($user && $user->can('view_admin_chat') && $room && $this->canAccessRoom($user, $room), 403);
        abort_unless($this->canDeleteMessage($user, $message), 403);

        $message->delete();

        return response()->json(['deleted' => true, 'id' => $message->id]);
    }

    public function bulkDelete(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('view_admin_chat'), 403);

        $validated = $request->validate([
            'message_ids' => ['required', 'array', 'min:1'],
            'message_ids.*' => ['integer', 'exists:admin_chat_messages,id'],
        ]);

        $deletedIds = [];
        $messages = AdminChatMessage::with('room')->whereIn('id', $validated['message_ids'])->get();
        foreach ($messages as $msg) {
            if ($msg->room && $this->canAccessRoom($user, $msg->room) && $this->canDeleteMessage($user, $msg)) {
                $deletedIds[] = $msg->id;
                $msg->delete();
            }
        }

        return response()->json(['deleted_ids' => $deletedIds]);
    }

    private function getOrCreateDmRoom(int $userId, int $targetId): AdminChatRoom
    {
        $existingRoom = AdminChatRoom::query()
            ->where('type', 'dm')
            ->whereHas('participants', fn ($q) => $q->where('user_id', $userId))
            ->whereHas('participants', fn ($q) => $q->where('user_id', $targetId))
            ->first();

        if ($existingRoom) {
            return $existingRoom;
        }

        $room = AdminChatRoom::create([
            'type' => 'dm',
            'created_by' => $userId,
        ]);
        AdminChatParticipant::insert([
            ['room_id' => $room->id, 'user_id' => $userId, 'created_at' => now(), 'updated_at' => now()],
            ['room_id' => $room->id, 'user_id' => $targetId, 'created_at' => now(), 'updated_at' => now()],
        ]);

        return $room;
    }

    /**
     * @param  list<AdminChatMessage>  $messages
     * @param  list<int>  $targetRoomIds
     */
    private function copyMessagesToRooms(array $messages, array $targetRoomIds, User $user): int
    {
        $rooms = AdminChatRoom::whereIn('id', $targetRoomIds)->get()
            ->filter(fn (AdminChatRoom $r) => $this->canAccessRoom($user, $r));

        $count = 0;
        foreach ($rooms as $targetRoom) {
            foreach ($messages as $source) {
                AdminChatMessage::create([
                    'room_id' => $targetRoom->id,
                    'user_id' => $user->id,
                    'forwarded_from_id' => $source->id,
                    'body' => $source->body,
                    'attachment_path' => $source->attachment_path,
                    'attachment_name' => $source->attachment_name,
                    'attachment_mime' => $source->attachment_mime,
                    'ref_type' => $source->ref_type,
                    'ref_id' => $source->ref_id,
                    'ref_label' => $source->ref_label,
                ]);
                $count++;
            }
            $targetRoom->touch();
            $this->touchRead($targetRoom->id, $user->id);
        }

        return $count;
    }

    private function canDeleteMessage(User $user, AdminChatMessage $message): bool
    {
        return (int) $message->user_id === (int) $user->id
            || $user->hasRole(['Super Admin', 'super_admin']);
    }

    public function createChannel(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user && $user->can('create_admin_chat_channels'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'description' => ['nullable', 'string', 'max:200'],
        ]);

        $room = AdminChatRoom::create([
            'name' => trim($validated['name']),
            'type' => 'channel',
            'description' => trim((string) ($validated['description'] ?? '')) ?: null,
            'created_by' => $user->id,
        ]);

        $this->touchRead($room->id, $user->id);

        return response()->json([
            'roomId' => $room->id,
            'rooms' => $this->buildRoomList($user),
            'messages' => [],
        ], 201);
    }

    public function downloadAttachment(Request $request, AdminChatMessage $message): StreamedResponse
    {
        $user = $request->user();
        $room = $message->room;
        abort_unless($user && $user->can('view_admin_chat') && $room && $this->canAccessRoom($user, $room), 403);
        abort_unless($message->attachment_path && Storage::disk('public')->exists($message->attachment_path), 404);

        $filename = $message->attachment_name ?: basename($message->attachment_path);
        $mime = (string) ($message->attachment_mime ?? '');
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $forceDownload = $request->boolean('download');
        $isInline = ! $forceDownload && (
            str_starts_with($mime, 'image/')
            || $mime === 'application/pdf'
            || in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'], true)
        );

        if ($isInline) {
            return Storage::disk('public')->response($message->attachment_path, $filename, [
                'Content-Disposition' => 'inline; filename="' . addslashes($filename) . '"',
            ]);
        }

        return Storage::disk('public')->download($message->attachment_path, $filename);
    }

    public function previewAttachment(Request $request, AdminChatMessage $message): JsonResponse
    {
        $user = $request->user();
        $room = $message->room;
        abort_unless($user && $user->can('view_admin_chat') && $room && $this->canAccessRoom($user, $room), 403);
        abort_unless($message->attachment_path && Storage::disk('public')->exists($message->attachment_path), 404);

        $filename = $message->attachment_name ?: basename($message->attachment_path);
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (! in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            return response()->json([
                'type' => 'unsupported',
                'filename' => $filename,
                'extension' => strtoupper($ext),
            ]);
        }

        try {
            $fullPath = Storage::disk('public')->path($message->attachment_path);
            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($fullPath);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($fullPath);
            $sheet = $spreadsheet->getActiveSheet();
            $highestRow = min($sheet->getHighestRow(), 100);
            $highestColIndex = min(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn()), 20);

            $rows = [];
            for ($r = 1; $r <= $highestRow; $r++) {
                $rowVals = [];
                for ($c = 1; $c <= $highestColIndex; $c++) {
                    $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
                    $val = $sheet->getCell("{$colLetter}{$r}")->getFormattedValue();
                    $rowVals[] = $val === null ? '' : (string) $val;
                }
                $rows[] = $rowVals;
            }

            return response()->json([
                'type' => 'spreadsheet',
                'filename' => $filename,
                'sheet' => $sheet->getTitle(),
                'total_rows' => $sheet->getHighestRow(),
                'rows' => $rows,
            ]);
        } catch (\Throwable) {
            return response()->json([
                'type' => 'unsupported',
                'filename' => $filename,
                'extension' => strtoupper($ext),
            ]);
        }
    }

    private function canAccessRoom(User $user, AdminChatRoom $room): bool
    {
        if ($room->type === 'channel') {
            return true;
        }

        return $room->participants()->where('user_id', $user->id)->exists();
    }

    private function touchRead(int $roomId, int $userId): void
    {
        AdminChatParticipant::updateOrCreate(
            ['room_id' => $roomId, 'user_id' => $userId],
            ['last_read_at' => now()]
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildRoomList(User $user): array
    {
        $rooms = AdminChatRoom::query()
            ->with(['participants.user.karyawan'])
            ->where(function ($q) use ($user): void {
                $q->where('type', 'channel')
                    ->orWhereHas('participants', fn ($p) => $p->where('user_id', $user->id));
            })
            ->withCount('messages')
            ->orderByRaw("CASE WHEN type = 'channel' THEN 0 ELSE 1 END")
            ->orderByDesc('updated_at')
            ->get();

        return $rooms->map(function (AdminChatRoom $room) use ($user): array {
            $participant = $room->participants->firstWhere('user_id', $user->id);
            $lastRead = $participant?->last_read_at;

            $unreadCount = AdminChatMessage::query()
                ->where('room_id', $room->id)
                ->where('user_id', '!=', $user->id)
                ->when($lastRead, fn ($q) => $q->where('created_at', '>', $lastRead))
                ->count();

            $latestMsg = AdminChatMessage::query()
                ->with('sender')
                ->where('room_id', $room->id)
                ->latest('id')
                ->first();

            $displayName = $room->name;
            $peerInfo = null;
            if ($room->type === 'dm') {
                $other = $room->participants->firstWhere('user_id', '!=', $user->id)?->user;
                $displayName = $other?->name ?? 'Direct Message';
                $nik = $other?->karyawan?->nik;
                $peerInfo = $nik ? "NIK: {$nik}" : $other?->email;
            }

            return [
                'id' => $room->id,
                'type' => $room->type,
                'name' => $displayName,
                'slug' => $room->slug,
                'description' => $room->description ?: ($peerInfo ?? ''),
                'unread_count' => $unreadCount,
                'last_message' => $latestMsg
                    ? ($latestMsg->sender?->name . ': ' . ($latestMsg->body ?: ($latestMsg->attachment_name ?: $latestMsg->ref_label)))
                    : null,
                'last_at' => $latestMsg?->created_at?->timezone('Asia/Jakarta')->format('H:i'),
            ];
        })->values()->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchMessages(int $roomId, ?int $afterId, User $user): array
    {
        $query = AdminChatMessage::query()
            ->with(['sender', 'replyTo.sender', 'reactions', 'stars'])
            ->where('room_id', $roomId);

        if ($afterId !== null && $afterId > 0) {
            $query->where('id', '>', $afterId)->orderBy('id');
        } else {
            $query->latest('id')->limit(60);
        }

        $rows = $query->get();
        if ($afterId === null || $afterId <= 0) {
            $rows = $rows->reverse()->values();
        }

        return $rows->map(fn (AdminChatMessage $m) => $this->formatMessage($m, $user))->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMessage(AdminChatMessage $m, User $user): array
    {
        $myUserId = $user->id;
        $mime = (string) ($m->attachment_mime ?? '');
        $ext = $m->attachment_path ? strtolower(pathinfo($m->attachment_path, PATHINFO_EXTENSION)) : '';
        $isImage = str_starts_with($mime, 'image/') || in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);

        $reactions = $this->formatReactions($m, $myUserId);

        $replyTo = null;
        if ($m->replyTo) {
            $replyTo = [
                'id' => $m->replyTo->id,
                'sender_name' => $m->replyTo->sender?->name ?? 'Admin',
                'snippet' => $m->replyTo->body ?: ($m->replyTo->attachment_name ?: ($m->replyTo->ref_label ?: 'Pesan')),
            ];
        }

        return [
            'id' => $m->id,
            'room_id' => $m->room_id,
            'user_id' => $m->user_id,
            'sender_name' => $m->sender?->name ?? 'Admin',
            'is_mine' => $m->user_id === $myUserId,
            'can_delete' => $this->canDeleteMessage($user, $m),
            'body' => $m->body,
            'reply_to' => $replyTo,
            'is_forwarded' => $m->forwarded_from_id !== null,
            'is_pinned' => (bool) $m->is_pinned,
            'is_starred' => $m->stars->contains('user_id', $myUserId),
            'reactions' => $reactions,
            'attachment_url' => $m->attachment_url,
            'attachment_name' => $m->attachment_name,
            'attachment_mime' => $m->attachment_mime,
            'attachment_ext' => $ext,
            'preview_url' => $m->attachment_path ? "/admin/chat-api/messages/{$m->id}/preview" : null,
            'is_image' => $isImage,
            'ref_type' => $m->ref_type,
            'ref_id' => $m->ref_id,
            'ref_label' => $m->ref_label,
            'ref_url' => $m->referenceUrl(),
            'created_at' => $m->created_at?->timezone('Asia/Jakarta')->format('d M, H:i'),
        ];
    }

    /**
     * @return list<array{emoji: string, count: int, mine: bool}>
     */
    private function formatReactions(AdminChatMessage $m, int $myUserId): array
    {
        return $m->reactions
            ->groupBy('emoji')
            ->map(fn ($group, $emoji): array => [
                'emoji' => $emoji,
                'count' => $group->count(),
                'mine' => $group->contains('user_id', $myUserId),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{type: string, id: int, label: string}>
     */
    private function quickReferences(): array
    {
        $refs = [];

        foreach (Lamaran::query()->latest('id')->limit(10)->get(['id', 'kode_registrasi', 'nama_lengkap', 'posisi']) as $l) {
            $refs[] = [
                'type' => 'lamaran',
                'id' => $l->id,
                'label' => "Lamaran: {$l->nama_lengkap} — {$l->posisi} ({$l->kode_registrasi})",
            ];
        }

        foreach (Offering::query()->with('lamaran')->latest('id')->limit(8)->get(['id', 'kode_offering', 'lamaran_id', 'posisi']) as $o) {
            $refs[] = [
                'type' => 'offering',
                'id' => $o->id,
                'label' => "Offering {$o->kode_offering}: " . ($o->lamaran?->nama_lengkap ?? '-') . " ({$o->posisi})",
            ];
        }

        foreach (RecruitmentNeed::query()->latest('id')->limit(8)->get(['id', 'kode_kebutuhan', 'posisi']) as $n) {
            $refs[] = [
                'type' => 'kebutuhan',
                'id' => $n->id,
                'label' => "MRF {$n->kode_kebutuhan}: {$n->posisi}",
            ];
        }

        return $refs;
    }
}
