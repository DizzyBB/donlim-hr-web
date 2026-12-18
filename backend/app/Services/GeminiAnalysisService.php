<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\HasilPsikotes;
use App\Models\IntegrationLog;
use App\Models\Lamaran;
use App\Models\Offering;
use App\Models\RecruitmentNeed;
use App\Models\SystemSetting;
use App\Models\TrainingRequest;
use Illuminate\Support\Facades\Http;
use Throwable;

class GeminiAnalysisService
{
    /**
     * Kumpulkan metrik operasional HR terkini sebagai dasar analitik.
     *
     * @return array<string, mixed>
     */
    public function collectMetrics(): array
    {
        $stageCounts = Lamaran::query()
            ->selectRaw('LOWER(status) as st, COUNT(*) as total')
            ->groupBy('st')
            ->pluck('total', 'st')
            ->all();

        $totalLamaran = array_sum($stageCounts);
        $accepted = (int) ($stageCounts['accepted'] ?? 0);
        $conversionRate = $totalLamaran > 0 ? round(($accepted / $totalLamaran) * 100, 1) : 0.0;

        $avgPsikotes = round((float) (HasilPsikotes::whereNotNull('nilai')->avg('nilai') ?? 0), 2);
        $openNeeds = RecruitmentNeed::whereIn('status', ['SUBMITTED', 'APPROVED', 'OPEN', 'ON PROCESS', 'pending', 'approved', 'in_progress'])->count();
        $pendingOfferings = Offering::whereIn('status', ['draft', 'dikirim'])->count();
        $pendingTraining = TrainingRequest::where('status', 'pending')->count();

        $today = now('Asia/Jakarta')->startOfDay()->toDateString();
        $expirySql = Certificate::effectiveExpirySql();
        $expiredCerts = Certificate::query()
            ->where('is_renewed', false)
            ->whereRaw("{$expirySql} IS NOT NULL AND DATE({$expirySql}) < ?", [$today])
            ->count();

        return [
            'total_lamaran' => $totalLamaran,
            'stage_counts' => $stageCounts,
            'conversion_rate' => $conversionRate,
            'avg_psikotes' => $avgPsikotes,
            'open_needs' => $openNeeds,
            'pending_offerings' => $pendingOfferings,
            'pending_training' => $pendingTraining,
            'expired_certificates' => $expiredCerts,
        ];
    }

    /**
     * Jalankan analisis operasional menggunakan Gemini API (jika API key tersedia),
     * atau fallback ke analisis rule-based deterministik.
     *
     * @return array{mode: string, summary: string}
     */
    public function generateOperationalInsight(?string $customPrompt = null): array
    {
        $metrics = $this->collectMetrics();
        $apiKey = trim((string) SystemSetting::getValue('gemini_api_key', ''));

        if ($apiKey === '') {
            $summary = $this->buildRuleBasedSummary($metrics);
            IntegrationLog::create([
                'channel' => 'gemini',
                'event' => 'operational_analysis_fallback',
                'status' => 'success',
                'payload' => $metrics,
                'response' => $summary,
                'created_by' => auth()->id(),
            ]);

            return ['mode' => 'local', 'summary' => $summary];
        }

        $prompt = "Anda adalah konsultan HR profesional untuk PT Donlim Technology Indonesia. Analisa ringkas data operasional HR berikut dalam bahasa Indonesia (maksimal 5 poin rekomendasi konkret dan prioritas tindakan):\n"
            .json_encode($metrics, JSON_PRETTY_PRINT)
            .($customPrompt ? "\n\nFokus tambahan dari admin HR: {$customPrompt}" : '');

        try {
            $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$apiKey}";
            $res = Http::timeout(25)->post($endpoint, [
                'contents' => [
                    ['parts' => [['text' => $prompt]]],
                ],
            ]);

            if ($res->successful()) {
                $text = (string) data_get($res->json(), 'candidates.0.content.parts.0.text', '');
                if (trim($text) !== '') {
                    IntegrationLog::create([
                        'channel' => 'gemini',
                        'event' => 'operational_analysis_ai',
                        'status' => 'success',
                        'payload' => $metrics,
                        'response' => mb_substr($text, 0, 4000),
                        'created_by' => auth()->id(),
                    ]);

                    return ['mode' => 'gemini', 'summary' => trim($text)];
                }
            }

            $err = "HTTP {$res->status()}";
            IntegrationLog::create([
                'channel' => 'gemini',
                'event' => 'operational_analysis_ai',
                'status' => 'failed',
                'payload' => $metrics,
                'error_message' => $err,
                'created_by' => auth()->id(),
            ]);

            return ['mode' => 'local_fallback', 'summary' => $this->buildRuleBasedSummary($metrics)];
        } catch (Throwable $e) {
            IntegrationLog::create([
                'channel' => 'gemini',
                'event' => 'operational_analysis_ai',
                'status' => 'failed',
                'payload' => $metrics,
                'error_message' => $e->getMessage(),
                'created_by' => auth()->id(),
            ]);

            return ['mode' => 'local_fallback', 'summary' => $this->buildRuleBasedSummary($metrics)];
        }
    }

    /**
     * @param  array<string, mixed>  $m
     */
    private function buildRuleBasedSummary(array $m): string
    {
        $lines = [
            "Ringkasan Operasional HR (Analisis Otomatis Lokal):",
            "1. Rekrutmen: Total {$m['total_lamaran']} lamaran tercatat dengan rasio penerimaan {$m['conversion_rate']}% dan {$m['open_needs']} kebutuhan rekrutmen aktif.",
            "2. Offering & Seleksi: Terdapat {$m['pending_offerings']} offering masih berstatus draft/dikirim yang perlu follow-up konfirmasi kandidat.",
            "3. Asesmen Psikotes: Rata-rata nilai psikotes saat ini adalah {$m['avg_psikotes']} (KKM standar: 70).",
            "4. Training & Sertifikasi: {$m['pending_training']} permintaan training menunggu persetujuan dan {$m['expired_certificates']} sertifikat/lisensi berstatus Expired yang perlu segera diperpanjang.",
            "Tip: Masukkan Secret Gemini API Key pada menu Pengaturan Sistem untuk mengaktifkan analisis mendalam berbasis Gemini AI.",
        ];

        return implode("\n", $lines);
    }
}
