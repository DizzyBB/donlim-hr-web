<?php

namespace App\Filament\Pages;

use App\Models\Room;
use Filament\Pages\Page;
use UnitEnum;

class CalendarTraining extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static string|UnitEnum|null $navigationGroup = 'Training Management';

    protected static ?string $navigationLabel = 'Kalender Jadwal';

    protected static ?string $title = 'Kalender Pelatihan & Ruangan';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.calendar-training';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view_calendar_training') ?? false;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Training Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Kalender Jadwal');
    }

    public function getTitle(): string|\Illuminate\Contracts\Support\Htmlable
    {
        return __('Kalender Pelatihan & Ruangan');
    }

    public function getViewData(): array
    {
        $rooms = Room::where('is_active', true)->orderBy('name')->get();
        $now = now();
        $today = today();

        $roomsWithMeta = $rooms->map(function (Room $room) use ($now) {
            $color = \App\Http\Controllers\CalendarController::getRoomColor($room->id);
            $currentBooking = \App\Models\TrainingRequest::where('room_id', $room->id)
                ->where('status', \App\Models\TrainingRequest::STATUS_APPROVED)
                ->where('start_time', '<=', $now)
                ->where('end_time', '>=', $now)
                ->first();

            $room->color = $color;
            $room->is_occupied = (bool) $currentBooking;
            $room->current_booking = $currentBooking;
            return $room;
        });

        $todayEvents = \App\Models\TrainingRequest::with(['room', 'karyawan.user', 'karyawan.departemen'])
            ->whereIn('status', [\App\Models\TrainingRequest::STATUS_APPROVED, \App\Models\TrainingRequest::STATUS_PENDING])
            ->whereDate('start_time', '<=', $today)
            ->whereDate('end_time', '>=', $today)
            ->orderBy('start_time')
            ->get()
            ->map(function ($ev) {
                $ev->room_color = \App\Http\Controllers\CalendarController::getRoomColor($ev->room_id);
                return $ev;
            });

        return [
            'rooms' => $roomsWithMeta,
            'todayEvents' => $todayEvents,
            'pendingCount' => \App\Models\TrainingRequest::where('status', \App\Models\TrainingRequest::STATUS_PENDING)->count(),
            'approvedCount' => \App\Models\TrainingRequest::where('status', \App\Models\TrainingRequest::STATUS_APPROVED)->count(),
            'todayCount' => $todayEvents->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getCalendarProps(): array
    {
        $data = $this->getViewData();

        $rooms = collect($data['rooms'])->map(fn (Room $r): array => [
            'id' => $r->id,
            'name' => $r->name,
            'capacity' => $r->capacity,
            'location' => $r->location,
            'color' => $r->color,
            'is_occupied' => (bool) $r->is_occupied,
            'current_booking_title' => $r->current_booking?->title,
            'current_booking_end' => $r->current_booking?->end_time?->timezone('Asia/Jakarta')->format('H:i'),
        ])->values()->all();

        $todayEvents = collect($data['todayEvents'])->map(fn ($ev): array => [
            'id' => $ev->id,
            'title' => $ev->title,
            'status' => $ev->status,
            'start_time' => $ev->start_time?->timezone('Asia/Jakarta')->format('H:i'),
            'end_time' => $ev->end_time?->timezone('Asia/Jakarta')->format('H:i'),
            'room' => $ev->room?->name ?? $ev->room_name_custom ?? __('Ruangan Khusus'),
            'room_color' => $ev->room_color,
            'requester' => $ev->karyawan?->user?->name ?? $ev->karyawan?->nama ?? 'Pemohon',
        ])->values()->all();

        $karyawans = \App\Models\Karyawan::with('user:id,name')
            ->get()
            ->map(fn (\App\Models\Karyawan $k): array => [
                'id' => $k->id,
                'label' => ($k->user?->name ?? 'Tanpa Nama')." ({$k->nik})",
            ])
            ->sortBy('label')
            ->values()
            ->all();

        return [
            'locale' => app()->getLocale(),
            'rooms' => $rooms,
            'karyawans' => $karyawans,
            'todayEvents' => $todayEvents,
            'stats' => [
                'todayCount' => $data['todayCount'],
                'pendingCount' => $data['pendingCount'],
                'approvedCount' => $data['approvedCount'],
            ],
            'endpoints' => [
                'eventsUrl' => route('training.calendar.events'),
                'storeUrl' => route('training.calendar.store'),
                'approveBaseUrl' => url('/admin/calendar-training/approve'),
                'rejectBaseUrl' => url('/admin/calendar-training/reject'),
                'editBaseUrl' => url('/admin/training-requests'),
            ],
            'csrfToken' => csrf_token(),
        ];
    }
}
