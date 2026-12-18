<?php

namespace App\Filament\Pages;

use App\Models\IntegrationLog;
use App\Models\SystemSetting;
use App\Services\DataRetentionService;
use App\Services\FeishuNotificationService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use UnitEnum;

class SystemSettingsPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|UnitEnum|null $navigationGroup = 'Management';

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'pengaturan-sistem';

    protected string $view = 'filament.pages.system-settings';

    public string $company_name = '';

    public string $company_address = '';

    public string $offering_signatory_name = '';

    public string $psikotes_passing_grade = '70';

    public string $retention_days = '365';

    public string $feishu_webhook_url = '';

    public string $gemini_api_key = '';

    public static function getNavigationGroup(): ?string
    {
        return __('Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Pengaturan Sistem & Integrasi');
    }

    public function getTitle(): string
    {
        return __('Pengaturan Sistem, Secret API, Feishu & Retensi Data');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage_system_settings') ?? false;
    }

    public function mount(): void
    {
        $this->company_name = (string) SystemSetting::getValue('company_name', 'PT Donlim Technology Indonesia');
        $this->company_address = (string) SystemSetting::getValue('company_address', 'Kawasan Industri JIPS, Demak, Jawa Tengah, Indonesia');
        $this->offering_signatory_name = (string) SystemSetting::getValue('offering_signatory_name', 'HRD Manager');
        $this->psikotes_passing_grade = (string) SystemSetting::getValue('psikotes_passing_grade', '70');
        $this->retention_days = (string) SystemSetting::getValue('retention_days', '365');
        $this->feishu_webhook_url = (string) SystemSetting::getValue('feishu_webhook_url', '');
        $this->gemini_api_key = '';
    }

    /**
     * @param  array<string, mixed>|null  $payload
     * @return array<string, mixed>
     */
    public function saveSettings(?array $payload = null): array
    {
        abort_unless(static::canAccess(), 403);

        if (is_array($payload)) {
            $this->company_name = (string) ($payload['company_name'] ?? $this->company_name);
            $this->company_address = (string) ($payload['company_address'] ?? $this->company_address);
            $this->offering_signatory_name = (string) ($payload['offering_signatory_name'] ?? $this->offering_signatory_name);
            $this->psikotes_passing_grade = (string) ($payload['psikotes_passing_grade'] ?? $this->psikotes_passing_grade);
            $this->retention_days = (string) ($payload['retention_days'] ?? $this->retention_days);
            $this->feishu_webhook_url = (string) ($payload['feishu_webhook_url'] ?? $this->feishu_webhook_url);
            $this->gemini_api_key = (string) ($payload['gemini_api_key'] ?? '');
        }

        SystemSetting::setValue('company_name', trim($this->company_name), 'general', 'Nama Perusahaan');
        SystemSetting::setValue('company_address', trim($this->company_address), 'general', 'Alamat Perusahaan');
        SystemSetting::setValue('offering_signatory_name', trim($this->offering_signatory_name), 'recruitment', 'Penandatangan Offering Letter');
        SystemSetting::setValue('psikotes_passing_grade', max(1, min(100, (int) $this->psikotes_passing_grade)), 'recruitment', 'KKM Psikotes');
        SystemSetting::setValue('retention_days', max(30, (int) $this->retention_days), 'retention', 'Masa Retensi Data (Hari)');
        SystemSetting::setValue('feishu_webhook_url', trim($this->feishu_webhook_url), 'integration', 'Feishu Webhook URL');

        if (trim($this->gemini_api_key) !== '') {
            SystemSetting::setValue('gemini_api_key', trim($this->gemini_api_key), 'secret', 'Secret Gemini API Key', isSecret: true);
            $this->gemini_api_key = '';
        }

        Notification::make()
            ->title(__('Pengaturan sistem berhasil disimpan'))
            ->success()
            ->send();

        return $this->getReactProps();
    }

    /**
     * @return array<string, mixed>
     */
    public function clearGeminiKey(): array
    {
        abort_unless(static::canAccess(), 403);
        SystemSetting::setValue('gemini_api_key', null, 'secret', 'Secret Gemini API Key', isSecret: true);

        Notification::make()->title(__('Secret Gemini API Key dihapus'))->warning()->send();

        return $this->getReactProps();
    }

    /**
     * @return array<string, mixed>
     */
    public function testFeishu(FeishuNotificationService $feishu): array
    {
        abort_unless(static::canAccess(), 403);
        $res = $feishu->send('test_webhook', 'Uji Koneksi Feishu', 'Pesan uji coba dari Pengaturan Sistem Donlim HR pada '.now('Asia/Jakarta')->format('d M Y H:i').' WIB.');

        Notification::make()
            ->title($res['ok'] ? __('Feishu terhubung') : __('Pengiriman Feishu gagal'))
            ->body($res['message'])
            ->color($res['ok'] ? 'success' : 'danger')
            ->send();

        return array_merge($this->getReactProps(), ['lastActionResult' => $res]);
    }

    /**
     * @return array<string, mixed>
     */
    public function runRetentionCleanup(DataRetentionService $retention, ?int $days = null): array
    {
        abort_unless(static::canAccess(), 403);
        $res = $retention->runCleanup($days ?? (int) $this->retention_days);

        Notification::make()
            ->title(__('Retensi data selesai dijalankan'))
            ->body("Batas {$res['days']} hari: {$res['archived_lamarans']} lamaran ditolak & {$res['archived_psikotes']} hasil psikotes lama dipindahkan ke Trash.")
            ->success()
            ->send();

        return array_merge($this->getReactProps(), [
            'lastActionResult' => [
                'ok' => true,
                'message' => "Batas {$res['days']} hari: {$res['archived_lamarans']} lamaran ditolak & {$res['archived_psikotes']} hasil psikotes lama diarsipkan ke Trash.",
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getReactProps(): array
    {
        $logs = IntegrationLog::with('creator')
            ->latest('id')
            ->limit(20)
            ->get()
            ->map(fn (IntegrationLog $log): array => [
                'id' => $log->id,
                'created_at' => $log->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
                'channel' => (string) $log->channel,
                'event' => (string) $log->event,
                'status' => (string) $log->status,
                'response' => (string) ($log->response ?? ''),
                'creator' => $log->creator?->name ?? 'Sistem',
            ])
            ->values()
            ->all();

        return [
            'wireId' => $this->getId(),
            'settings' => [
                'company_name' => $this->company_name,
                'company_address' => $this->company_address,
                'offering_signatory_name' => $this->offering_signatory_name,
                'psikotes_passing_grade' => $this->psikotes_passing_grade,
                'retention_days' => $this->retention_days,
                'feishu_webhook_url' => $this->feishu_webhook_url,
            ],
            'hasGeminiKey' => SystemSetting::hasSecret('gemini_api_key'),
            'logs' => $logs,
        ];
    }

    protected function getViewData(): array
    {
        return [
            'reactProps' => $this->getReactProps(),
        ];
    }
}
