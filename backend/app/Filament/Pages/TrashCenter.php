<?php

namespace App\Filament\Pages;

use App\Models\Certificate;
use App\Models\HasilPsikotes;
use App\Models\Interview;
use App\Models\Kandidat;
use App\Models\Karyawan;
use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\NewsPost;
use App\Models\Offering;
use App\Models\Onboarding;
use App\Models\RecruitmentNeed;
use App\Models\TrainingAgreement;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use UnitEnum;

class TrashCenter extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-trash';

    protected static string|UnitEnum|null $navigationGroup = 'Management';

    protected static ?int $navigationSort = 7;

    protected static ?string $slug = 'trash';

    protected string $view = 'filament.pages.trash-center';

    public string $module = 'lamarans';

    public static function getNavigationGroup(): ?string
    {
        return __('Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Trash (Pemulihan Data)');
    }

    public function getTitle(): string
    {
        return __('Trash — Pemulihan Data Terhapus');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage_trash') ?? false;
    }

    /**
     * @return array<string, array{label: string, model: class-string, title: callable}>
     */
    public function modules(): array
    {
        return [
            'lamarans' => ['label' => 'Lamaran / Pelamar', 'model' => Lamaran::class, 'title' => fn ($r) => "{$r->nama_lengkap} — {$r->posisi} ({$r->kode_registrasi})"],
            'kandidats' => ['label' => 'Akun Kandidat', 'model' => Kandidat::class, 'title' => fn ($r) => "NIK: {$r->nik}"],
            'lowongans' => ['label' => 'Lowongan', 'model' => Lowongan::class, 'title' => fn ($r) => (string) $r->judul],
            'recruitment_needs' => ['label' => 'Kebutuhan Rekrutmen', 'model' => RecruitmentNeed::class, 'title' => fn ($r) => "{$r->kode_kebutuhan} — {$r->posisi}"],
            'interviews' => ['label' => 'Interview', 'model' => Interview::class, 'title' => fn ($r) => "Interview #{$r->id} ({$r->tahap})"],
            'offerings' => ['label' => 'Offering', 'model' => Offering::class, 'title' => fn ($r) => "{$r->kode_offering} — {$r->posisi}"],
            'onboardings' => ['label' => 'Onboarding', 'model' => Onboarding::class, 'title' => fn ($r) => "{$r->nama_karyawan} — {$r->posisi}"],
            'hasil_psikotes' => ['label' => 'Penilaian Psikotes', 'model' => HasilPsikotes::class, 'title' => fn ($r) => "{$r->nama_peserta} (Nilai: {$r->nilai})"],
            'karyawans' => ['label' => 'Karyawan', 'model' => Karyawan::class, 'title' => fn ($r) => "NIK: {$r->nik} — {$r->posisi}"],
            'certificates' => ['label' => 'Data Sertifikat', 'model' => Certificate::class, 'title' => fn ($r) => "{$r->displayEmployeeName()} — {$r->certification_type}"],
            'training_agreements' => ['label' => 'Perjanjian Pelatihan', 'model' => TrainingAgreement::class, 'title' => fn ($r) => "{$r->employee_name} — {$r->training_title}"],
            'news_posts' => ['label' => 'Berita Website', 'model' => NewsPost::class, 'title' => fn ($r) => (string) $r->title],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function restoreItem(string $moduleKey, int $id): array
    {
        abort_unless(static::canAccess(), 403);
        $meta = $this->modules()[$moduleKey] ?? null;
        if (! $meta) {
            return $this->getReactProps($moduleKey);
        }

        $record = $meta['model']::onlyTrashed()->find($id);
        if ($record) {
            $record->restore();
            Notification::make()->title(__('Data berhasil dipulihkan'))->success()->send();
        }

        return $this->getReactProps($moduleKey);
    }

    /**
     * @return array<string, mixed>
     */
    public function forceDeleteItem(string $moduleKey, int $id): array
    {
        abort_unless(static::canAccess(), 403);
        $meta = $this->modules()[$moduleKey] ?? null;
        if (! $meta) {
            return $this->getReactProps($moduleKey);
        }

        $record = $meta['model']::onlyTrashed()->find($id);
        if ($record) {
            $record->forceDelete();
            Notification::make()->title(__('Data dihapus permanen'))->danger()->send();
        }

        return $this->getReactProps($moduleKey);
    }

    /**
     * @return array<string, mixed>
     */
    public function fetchModule(string $moduleKey): array
    {
        abort_unless(static::canAccess(), 403);
        $this->module = $moduleKey;

        return $this->getReactProps($moduleKey);
    }

    /**
     * @return array<string, mixed>
     */
    public function getReactProps(?string $activeKey = null): array
    {
        $mods = $this->modules();
        $selectedKey = $activeKey && isset($mods[$activeKey]) ? $activeKey : $this->module;
        if (! isset($mods[$selectedKey])) {
            $selectedKey = array_key_first($mods);
        }

        $moduleList = [];
        $totalTrashed = 0;
        foreach ($mods as $key => $meta) {
            $count = $meta['model']::onlyTrashed()->count();
            $totalTrashed += $count;
            $moduleList[] = [
                'key' => $key,
                'label' => $meta['label'],
                'count' => $count,
            ];
        }

        $activeMeta = $mods[$selectedKey];
        $items = $activeMeta['model']::onlyTrashed()
            ->latest('deleted_at')
            ->limit(100)
            ->get()
            ->map(fn ($r) => [
                'id' => $r->id,
                'title' => (string) ($activeMeta['title'])($r),
                'deleted_at' => $r->deleted_at?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
            ])
            ->values()
            ->all();

        return [
            'wireId' => $this->getId(),
            'activeModule' => $selectedKey,
            'modules' => $moduleList,
            'items' => $items,
            'totalTrashed' => $totalTrashed,
        ];
    }

    protected function getViewData(): array
    {
        return [
            'reactProps' => $this->getReactProps(),
        ];
    }
}
