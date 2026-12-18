import React, { useState } from 'react';
import {
    AlertTriangle,
    Award,
    BarChart3,
    Briefcase,
    CheckCircle2,
    Cpu,
    Loader2,
    Settings,
    Sparkles,
    TrendingUp,
    UserCheck,
    Users,
} from 'lucide-react';
import { callLivewire } from './wire';

const QUICK_PROMPTS = [
    'Analisa bottleneck utama pada funnel rekrutmen saat ini dan berikan 3 langkah perbaikan cepat.',
    'Evaluasi efektivitas sumber rekrutmen dan beban kerja PIC HR.',
    'Ringkas kesiapan training & kepatuhan sertifikat yang segera kedaluwarsa.',
];

export default function OperationalAnalyticsApp(initialProps) {
    const { wireId, metrics = {}, bySource = [], byPic = [], hasGeminiKey, settingsUrl } = initialProps;
    const [prompt, setPrompt] = useState('');
    const [running, setRunning] = useState(false);
    const [aiResult, setAiResult] = useState(initialProps.initialAiResult || null);
    const [aiMode, setAiMode] = useState(initialProps.initialAiMode || null);

    const totalApplications = Number(metrics.total_lamarans ?? 0);
    const conversionRate = Number(metrics.conversion_rate_percent ?? 0);
    const openNeeds = Number(metrics.open_recruitment_needs ?? 0);
    const pendingOfferings = Number(metrics.pending_offerings ?? 0);
    const avgPsikotes = Number(metrics.avg_psikotes_score ?? 0);
    const passingGrade = Number(metrics.psikotes_passing_grade ?? 70);
    const pendingTraining = Number(metrics.pending_training_requests ?? 0);
    const expiredCerts = Number(metrics.expired_certificates ?? 0);

    const maxSource = Math.max(1, ...bySource.map((s) => Number(s.total || 0)));

    const handleRunAi = async (customText) => {
        const textToRun = typeof customText === 'string' ? customText : prompt;
        if (typeof customText === 'string') {
            setPrompt(customText);
        }
        setRunning(true);
        try {
            const res = await callLivewire(wireId, 'runAiAnalysis', textToRun);
            if (res && res.summary) {
                setAiMode(res.mode);
                setAiResult(res.summary);
            }
        } catch (err) {
            console.error(err);
        } finally {
            setRunning(false);
        }
    };

    const funnelStages = [
        { key: 'submitted', label: 'Submitted / Terkirim', color: 'bg-gray-500' },
        { key: 'screening', label: 'Screening', color: 'bg-info-500' },
        { key: 'psikotes', label: 'Psikotes', color: 'bg-primary-500' },
        { key: 'interview', label: 'Interview', color: 'bg-warning-500' },
        { key: 'mcu', label: 'Berkas & MCU', color: 'bg-info-600' },
        { key: 'offering', label: 'Offering', color: 'bg-primary-600' },
        { key: 'accepted', label: 'Diterima', color: 'bg-success-500' },
    ];
    const funnelCounts = metrics.funnel_by_status || {};
    const maxFunnel = Math.max(
        1,
        ...funnelStages.map((s) => Number(funnelCounts[s.key] || 0)),
    );

    return (
        <div className="space-y-6">
            {/* KPI Grid */}
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-semibold text-gray-500 dark:text-gray-400">
                            Total Lamaran &amp; Konversi
                        </span>
                        <span className="flex size-9 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                            <Users className="size-4.5" />
                        </span>
                    </div>
                    <div className="mt-3 flex items-baseline gap-2">
                        <span className="text-3xl font-bold text-gray-900 dark:text-white">
                            {totalApplications}
                        </span>
                        <span className="rounded-full bg-success-50 px-2 py-0.5 text-xs font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-300">
                            Konversi {conversionRate}%
                        </span>
                    </div>
                    <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Total pelamar masuk ke sistem ATS
                    </p>
                </div>

                <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-semibold text-gray-500 dark:text-gray-400">
                            Kebutuhan &amp; Offering Aktif
                        </span>
                        <span className="flex size-9 items-center justify-center rounded-lg bg-info-50 text-info-600 dark:bg-info-500/15 dark:text-info-400">
                            <Briefcase className="size-4.5" />
                        </span>
                    </div>
                    <div className="mt-3 flex items-baseline gap-2">
                        <span className="text-3xl font-bold text-gray-900 dark:text-white">
                            {openNeeds}
                        </span>
                        <span className="text-xs font-semibold text-gray-500 dark:text-gray-400">
                            MRF Aktif
                        </span>
                    </div>
                    <p className="mt-1 text-xs text-info-600 dark:text-info-400">
                        {pendingOfferings} Offering menunggu konfirmasi
                    </p>
                </div>

                <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-semibold text-gray-500 dark:text-gray-400">
                            Rata-rata Nilai Psikotes
                        </span>
                        <span className="flex size-9 items-center justify-center rounded-lg bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-400">
                            <Award className="size-4.5" />
                        </span>
                    </div>
                    <div className="mt-3 flex items-baseline gap-2">
                        <span className="text-3xl font-bold text-gray-900 dark:text-white">
                            {avgPsikotes.toFixed(1)}
                        </span>
                        <span className="text-xs font-medium text-gray-500 dark:text-gray-400">
                            / 100
                        </span>
                    </div>
                    <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        Standar KKM saat ini: <strong>{passingGrade.toFixed(2)}</strong>
                    </p>
                </div>

                <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-semibold text-gray-500 dark:text-gray-400">
                            Training &amp; Kepatuhan Sertifikat
                        </span>
                        <span className="flex size-9 items-center justify-center rounded-lg bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-400">
                            <AlertTriangle className="size-4.5" />
                        </span>
                    </div>
                    <div className="mt-3 flex items-baseline gap-2">
                        <span className="text-3xl font-bold text-gray-900 dark:text-white">
                            {pendingTraining}
                        </span>
                        <span className="text-xs font-semibold text-gray-500 dark:text-gray-400">
                            Request Pending
                        </span>
                    </div>
                    <p className="mt-1 text-xs font-medium text-danger-600 dark:text-danger-400">
                        {expiredCerts} Sertifikat sudah kedaluwarsa
                    </p>
                </div>
            </div>

            {/* Recruitment Funnel Overview */}
            <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                <div className="mb-4 flex items-center gap-2">
                    <BarChart3 className="size-5 text-primary-600 dark:text-primary-400" />
                    <h3 className="text-base font-bold text-gray-900 dark:text-white">
                        Distribusi Tahap Rekrutmen (Funnel)
                    </h3>
                </div>
                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-7">
                    {funnelStages.map((stage) => {
                        const count = Number(funnelCounts[stage.key] || 0);
                        const pct = Math.round((count / maxFunnel) * 100);
                        return (
                            <div
                                key={stage.key}
                                className="rounded-xl border border-gray-100 bg-gray-50/70 p-3 dark:border-white/10 dark:bg-gray-800/60"
                            >
                                <p className="truncate text-xs font-semibold text-gray-600 dark:text-gray-300">
                                    {stage.label}
                                </p>
                                <p className="mt-1 text-2xl font-bold text-gray-900 dark:text-white">
                                    {count}
                                </p>
                                <div className="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                    <div
                                        className={`h-full rounded-full ${stage.color}`}
                                        style={{ width: `${Math.max(count > 0 ? 12 : 0, pct)}%` }}
                                    />
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>

            {/* Source & PIC Breakdown */}
            <div className="grid grid-cols-1 gap-5 lg:grid-cols-2">
                <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div className="mb-4 flex items-center gap-2">
                        <TrendingUp className="size-5 text-primary-600 dark:text-primary-400" />
                        <h3 className="text-base font-bold text-gray-900 dark:text-white">
                            Efektivitas Sumber Rekrutmen
                        </h3>
                    </div>
                    {bySource.length === 0 ? (
                        <p className="rounded-lg border border-dashed border-gray-200 p-6 text-center text-sm text-gray-400 dark:border-white/10">
                            Belum ada data sumber rekrutmen.
                        </p>
                    ) : (
                        <div className="space-y-3.5">
                            {bySource.map((row, i) => {
                                const pct = Math.round((row.total / maxSource) * 100);
                                return (
                                    <div key={i}>
                                        <div className="mb-1 flex items-center justify-between text-sm">
                                            <span className="font-medium text-gray-800 dark:text-gray-200">
                                                {row.source_name}
                                            </span>
                                            <span className="font-bold text-primary-600 dark:text-primary-400">
                                                {row.total} pelamar
                                            </span>
                                        </div>
                                        <div className="h-2 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800">
                                            <div
                                                className="h-full rounded-full bg-primary-600 transition-all"
                                                style={{ width: `${Math.max(8, pct)}%` }}
                                            />
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </div>

                <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div className="mb-4 flex items-center gap-2">
                        <UserCheck className="size-5 text-success-600 dark:text-success-400" />
                        <h3 className="text-base font-bold text-gray-900 dark:text-white">
                            Beban Kerja &amp; Performa PIC Rekrutmen
                        </h3>
                    </div>
                    {byPic.length === 0 ? (
                        <p className="rounded-lg border border-dashed border-gray-200 p-6 text-center text-sm text-gray-400 dark:border-white/10">
                            Belum ada data PIC rekrutmen.
                        </p>
                    ) : (
                        <div className="divide-y divide-gray-100 dark:divide-white/10">
                            {byPic.map((row, i) => {
                                const rate = row.total > 0 ? Math.round((row.accepted / row.total) * 100) : 0;
                                return (
                                    <div
                                        key={i}
                                        className="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate text-sm font-semibold text-gray-900 dark:text-white">
                                                {row.pic_name}
                                            </p>
                                            <p className="text-xs text-gray-500 dark:text-gray-400">
                                                {row.total} kandidat ditangani · {row.accepted} diterima
                                            </p>
                                        </div>
                                        <span className="shrink-0 rounded-full bg-success-50 px-2.5 py-1 text-xs font-bold text-success-700 dark:bg-success-500/15 dark:text-success-300">
                                            {rate}% konversi
                                        </span>
                                    </div>
                                );
                            })}
                        </div>
                    )}
                </div>
            </div>

            {/* Gemini AI Assistant Section */}
            <div className="rounded-xl border border-primary-200/80 bg-white p-5 shadow-xs dark:border-primary-500/30 dark:bg-gray-900">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4 dark:border-white/10">
                    <div className="flex items-center gap-3">
                        <span className="flex size-10 items-center justify-center rounded-xl bg-primary-600 text-white shadow-xs">
                            <Sparkles className="size-5" />
                        </span>
                        <div>
                            <h3 className="text-base font-bold text-gray-900 dark:text-white">
                                Asisten Analisis Operasional &amp; Gemini AI
                            </h3>
                            <div className="mt-0.5 flex flex-wrap items-center gap-2 text-xs">
                                {hasGeminiKey ? (
                                    <span className="inline-flex items-center gap-1 rounded-full bg-success-50 px-2.5 py-0.5 font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-300">
                                        <CheckCircle2 className="size-3.5" />
                                        Gemini API Key Aktif
                                    </span>
                                ) : (
                                    <span className="inline-flex items-center gap-1 rounded-full bg-warning-50 px-2.5 py-0.5 font-semibold text-warning-700 dark:bg-warning-500/15 dark:text-warning-300">
                                        <Cpu className="size-3.5" />
                                        Mode Ringkasan Lokal Aktif (API Key belum diatur)
                                    </span>
                                )}
                                <a
                                    href={settingsUrl}
                                    className="inline-flex items-center gap-1 font-medium text-primary-600 hover:underline dark:text-primary-400"
                                >
                                    <Settings className="size-3" />
                                    Atur API Key
                                </a>
                            </div>
                        </div>
                    </div>

                    <button
                        type="button"
                        disabled={running}
                        onClick={() => handleRunAi()}
                        className="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-700 disabled:opacity-50"
                    >
                        {running ? (
                            <Loader2 className="size-4 animate-spin" />
                        ) : (
                            <Sparkles className="size-4" />
                        )}
                        {running ? 'Menganalisis Data...' : 'Jalankan Analisis Sekarang'}
                    </button>
                </div>

                {/* Quick Prompt Chips */}
                <div className="mt-4">
                    <p className="mb-2 text-xs font-semibold text-gray-500 dark:text-gray-400">
                        Pilihan Fokus Cepat:
                    </p>
                    <div className="flex flex-wrap gap-2">
                        {QUICK_PROMPTS.map((q, idx) => (
                            <button
                                key={idx}
                                type="button"
                                disabled={running}
                                onClick={() => handleRunAi(q)}
                                className="cursor-pointer rounded-full border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300 dark:hover:border-primary-500/40 dark:hover:bg-primary-500/15"
                            >
                                {q}
                            </button>
                        ))}
                    </div>
                </div>

                <div className="mt-4">
                    <label className="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                        Pertanyaan / Fokus Analisis Khusus (Opsional)
                    </label>
                    <textarea
                        rows={2}
                        value={prompt}
                        onChange={(e) => setPrompt(e.target.value)}
                        placeholder="Contoh: Departemen mana yang paling mendesak butuh percepatan rekrutmen bulan ini?"
                        className="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                    />
                </div>

                {aiResult && (
                    <div className="mt-5 rounded-xl border border-primary-200/70 bg-primary-50/40 p-5 dark:border-primary-500/30 dark:bg-primary-500/10">
                        <div className="mb-3 flex items-center justify-between">
                            <span className="inline-flex items-center gap-1.5 text-xs font-bold tracking-wider text-primary-700 uppercase dark:text-primary-300">
                                <Sparkles className="size-3.5" />
                                Hasil Analisis ({aiMode === 'gemini' ? 'Gemini AI' : 'Ringkasan Lokal'})
                            </span>
                        </div>
                        <div className="whitespace-pre-wrap text-sm leading-relaxed text-gray-800 dark:text-gray-100">
                            {aiResult}
                        </div>
                    </div>
                )}
            </div>
        </div>
    );
}
