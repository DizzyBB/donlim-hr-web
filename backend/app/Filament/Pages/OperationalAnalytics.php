<?php

namespace App\Filament\Pages;

use App\Models\Lamaran;
use App\Models\SystemSetting;
use App\Services\GeminiAnalysisService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class OperationalAnalytics extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static string|UnitEnum|null $navigationGroup = 'Management';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'analisis-operasional';

    protected string $view = 'filament.pages.operational-analytics';

    public string $customPrompt = '';

    public ?string $aiResult = null;

    public ?string $aiMode = null;

    public static function getNavigationGroup(): ?string
    {
        return __('Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Analisis Operasional & AI');
    }

    public function getTitle(): string
    {
        return __('Analisis Data Operasional & Gemini AI');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view_operational_analytics') ?? false;
    }

    /**
     * @return array{mode: string, summary: string}
     */
    public function runAiAnalysis(GeminiAnalysisService $service, ?string $prompt = null): array
    {
        $finalPrompt = trim((string) ($prompt ?? $this->customPrompt)) ?: null;
        $res = $service->generateOperationalInsight($finalPrompt);
        $this->aiMode = $res['mode'];
        $this->aiResult = $res['summary'];

        Notification::make()
            ->title($res['mode'] === 'gemini' ? __('Analisis Gemini AI selesai') : __('Ringkasan otomatis lokal selesai'))
            ->success()
            ->send();

        return $res;
    }

    /**
     * @return array<string, mixed>
     */
    public function getReactProps(): array
    {
        $metrics = app(GeminiAnalysisService::class)->collectMetrics();

        $bySource = Lamaran::query()
            ->leftJoin('recruitment_sources', 'lamarans.recruitment_source_id', '=', 'recruitment_sources.id')
            ->selectRaw("COALESCE(recruitment_sources.name, lamarans.sumber_rekrutmen, 'Website / Tidak Tercatat') as source_name, COUNT(*) as total")
            ->groupBy(DB::raw("COALESCE(recruitment_sources.name, lamarans.sumber_rekrutmen, 'Website / Tidak Tercatat')"))
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'source_name' => (string) $row->source_name,
                'total' => (int) $row->total,
            ])
            ->values()
            ->all();

        $byPic = Lamaran::query()
            ->leftJoin('users', 'lamarans.pic_user_id', '=', 'users.id')
            ->selectRaw("COALESCE(users.name, 'Belum Ditugaskan') as pic_name, COUNT(*) as total, SUM(CASE WHEN LOWER(lamarans.status) = 'accepted' THEN 1 ELSE 0 END) as accepted")
            ->groupBy(DB::raw("COALESCE(users.name, 'Belum Ditugaskan')"))
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($row) => [
                'pic_name' => (string) $row->pic_name,
                'total' => (int) $row->total,
                'accepted' => (int) $row->accepted,
            ])
            ->values()
            ->all();

        return [
            'wireId' => $this->getId(),
            'metrics' => $metrics,
            'bySource' => $bySource,
            'byPic' => $byPic,
            'hasGeminiKey' => SystemSetting::hasSecret('gemini_api_key'),
            'settingsUrl' => url('/admin/pengaturan-sistem'),
            'initialAiResult' => $this->aiResult,
            'initialAiMode' => $this->aiMode,
        ];
    }

    protected function getViewData(): array
    {
        return [
            'reactProps' => $this->getReactProps(),
        ];
    }
}
