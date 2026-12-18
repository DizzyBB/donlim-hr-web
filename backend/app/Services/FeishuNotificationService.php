<?php

namespace App\Services;

use App\Models\IntegrationLog;
use App\Models\SystemSetting;
use Illuminate\Support\Facades\Http;
use Throwable;

class FeishuNotificationService
{
    /**
     * @param  array<string, mixed>  $context
     * @return array{ok: bool, message: string}
     */
    public function send(string $event, string $title, string $content, array $context = []): array
    {
        $webhook = trim((string) SystemSetting::getValue('feishu_webhook_url', ''));

        if ($webhook === '') {
            IntegrationLog::create([
                'channel' => 'feishu',
                'event' => $event,
                'recipient' => 'Feishu Webhook (belum diatur)',
                'status' => 'failed',
                'payload' => ['title' => $title, 'content' => $content, ...$context],
                'error_message' => 'Webhook URL Feishu belum dikonfigurasi pada Pengaturan Sistem.',
                'created_by' => auth()->id(),
            ]);

            return ['ok' => false, 'message' => 'Webhook URL Feishu belum diatur di Pengaturan Sistem.'];
        }

        $payload = [
            'msg_type' => 'text',
            'content' => [
                'text' => "[Donlim HR] {$title}\n{$content}",
            ],
        ];

        try {
            $res = Http::timeout(10)->post($webhook, $payload);
            $ok = $res->successful();

            IntegrationLog::create([
                'channel' => 'feishu',
                'event' => $event,
                'recipient' => $webhook,
                'status' => $ok ? 'success' : 'failed',
                'payload' => $payload,
                'response' => mb_substr($res->body(), 0, 2000),
                'error_message' => $ok ? null : "HTTP {$res->status()}",
                'created_by' => auth()->id(),
            ]);

            return [
                'ok' => $ok,
                'message' => $ok ? 'Notifikasi Feishu berhasil dikirim.' : "Gagal mengirim ke Feishu (HTTP {$res->status()}).",
            ];
        } catch (Throwable $e) {
            IntegrationLog::create([
                'channel' => 'feishu',
                'event' => $event,
                'recipient' => $webhook,
                'status' => 'failed',
                'payload' => $payload,
                'error_message' => $e->getMessage(),
                'created_by' => auth()->id(),
            ]);

            return ['ok' => false, 'message' => 'Gagal menghubungi Feishu: '.$e->getMessage()];
        }
    }
}
