<?php

namespace App\Filament\Pages;

use App\Models\Lamaran;
use App\Models\RecruitmentSource;
use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use UnitEnum;

class RecruitmentPipeline extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-view-columns';

    protected static string|UnitEnum|null $navigationGroup = 'Recruitment';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'recruitment-pipeline';

    protected string $view = 'filament.pages.recruitment-pipeline';

    public string $search = '';

    public string $picFilter = '';

    public string $sourceFilter = '';

    public static function getNavigationGroup(): ?string
    {
        return __('Recruitment');
    }

    public static function getNavigationLabel(): string
    {
        return __('Recruitment Pipeline');
    }

    public function getTitle(): string
    {
        return __('Recruitment Pipeline');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view_recruitment_pipeline') ?? false;
    }

    /**
     * @return array<string, array{label: string, next: ?string, badge: string}>
     */
    public function getStageDefinitions(): array
    {
        return [
            'submitted' => ['label' => 'Terkirim', 'next' => 'screening', 'badge' => 'gray'],
            'screening' => ['label' => 'Screening', 'next' => 'psikotes', 'badge' => 'info'],
            'psikotes' => ['label' => 'Psikotes', 'next' => 'interview', 'badge' => 'primary'],
            'interview' => ['label' => 'Interview', 'next' => 'mcu', 'badge' => 'warning'],
            'mcu' => ['label' => 'Berkas & MCU', 'next' => 'offering', 'badge' => 'info'],
            'offering' => ['label' => 'Offering', 'next' => 'accepted', 'badge' => 'primary'],
            'accepted' => ['label' => 'Diterima', 'next' => null, 'badge' => 'success'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function moveToStage(int $lamaranId, string $nextStage): array
    {
        abort_unless(auth()->user()?->can('edit_lamarans') ?? false, 403);

        $stages = array_keys($this->getStageDefinitions());
        if (! in_array($nextStage, [...$stages, 'rejected'], true)) {
            return $this->getReactProps();
        }

        $lamaran = Lamaran::find($lamaranId);
        if (! $lamaran) {
            return $this->getReactProps();
        }

        $lamaran->update(['status' => $nextStage]);

        Notification::make()
            ->title(__('Tahap kandidat diperbarui'))
            ->body("{$lamaran->nama_lengkap} dipindahkan ke tahap ".($this->getStageDefinitions()[$nextStage]['label'] ?? strtoupper($nextStage)).'.')
            ->success()
            ->send();

        return $this->getReactProps();
    }

    /**
     * @return array<string, mixed>
     */
    public function getReactProps(): array
    {
        $all = Lamaran::query()
            ->with(['pic', 'recruitmentSource'])
            ->latest('updated_at')
            ->get();

        $candidates = $all->map(fn (Lamaran $l): array => [
            'id' => $l->id,
            'nama_lengkap' => (string) $l->nama_lengkap,
            'kode_registrasi' => (string) ($l->kode_registrasi ?? ''),
            'posisi' => (string) ($l->posisi ?? '-'),
            'no_hp' => (string) ($l->no_hp ?? ''),
            'email' => (string) ($l->email ?? ''),
            'status' => strtolower((string) ($l->status ?? 'submitted')),
            'pic_id' => $l->pic_user_id ? (string) $l->pic_user_id : '',
            'pic_name' => $l->pic?->name ?? null,
            'source_id' => $l->recruitment_source_id ? (string) $l->recruitment_source_id : '',
            'source_name' => $l->recruitmentSource?->name ?? ($l->sumber_rekrutmen ?: null),
            'updated_at' => $l->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
            'edit_url' => url("/admin/lamarans/{$l->id}/edit"),
        ])->values()->all();

        return [
            'wireId' => $this->getId(),
            'stages' => $this->getStageDefinitions(),
            'candidates' => $candidates,
            'pics' => User::orderBy('name')->get(['id', 'name'])->map(fn ($u) => ['id' => (string) $u->id, 'name' => $u->name])->values()->all(),
            'sources' => RecruitmentSource::where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(fn ($s) => ['id' => (string) $s->id, 'name' => $s->name])->values()->all(),
            'canMove' => auth()->user()?->can('edit_lamarans') ?? false,
        ];
    }

    protected function getViewData(): array
    {
        return [
            'reactProps' => $this->getReactProps(),
        ];
    }
}
