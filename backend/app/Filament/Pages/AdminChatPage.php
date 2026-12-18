<?php

namespace App\Filament\Pages;

use App\Models\AdminChatMessage;
use App\Models\AdminChatRoom;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Schema;
use UnitEnum;

class AdminChatPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-ellipsis';

    protected static string|UnitEnum|null $navigationGroup = 'Management';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'chat';

    protected string $view = 'filament.pages.admin-chat';

    public static function getNavigationGroup(): ?string
    {
        return __('Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Chat');
    }

    public function getTitle(): string
    {
        return __('Chat');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view_admin_chat') ?? false;
    }

    public static function unreadCountForUser(?\App\Models\User $user): int
    {
        if (! $user || ! $user->can('view_admin_chat') || ! Schema::hasTable('admin_chat_rooms')) {
            return 0;
        }

        $rooms = AdminChatRoom::query()
            ->with(['participants' => fn ($q) => $q->where('user_id', $user->id)])
            ->where(function ($q) use ($user): void {
                $q->where('type', 'channel')
                    ->orWhereHas('participants', fn ($p) => $p->where('user_id', $user->id));
            })
            ->get();

        $unread = 0;
        foreach ($rooms as $room) {
            $lastRead = $room->participants->first()?->last_read_at;
            $unread += AdminChatMessage::query()
                ->where('room_id', $room->id)
                ->where('user_id', '!=', $user->id)
                ->when($lastRead, fn ($q) => $q->where('created_at', '>', $lastRead))
                ->count();
        }

        return $unread;
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            $unread = static::unreadCountForUser(auth()->user());

            return $unread > 0 ? (string) $unread : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'primary';
    }

    /**
     * @return array<string, mixed>
     */
    public function getReactProps(): array
    {
        return [
            'csrfToken' => csrf_token(),
            'endpoints' => [
                'bootstrap' => route('admin.chat-api.bootstrap'),
                'messagesBase' => url('/admin/chat-api/rooms'),
                'startDm' => route('admin.chat-api.start-dm'),
                'createChannel' => route('admin.chat-api.create-channel'),
            ],
        ];
    }

    protected function getViewData(): array
    {
        return [
            'reactProps' => $this->getReactProps(),
        ];
    }
}
