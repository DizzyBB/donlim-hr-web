import React, { useState } from 'react';
import {
    Archive,
    Building2,
    CheckCircle2,
    Clock,
    Eye,
    EyeOff,
    KeyRound,
    Loader2,
    Save,
    Send,
    ShieldCheck,
    Trash2,
    Webhook,
    XCircle,
} from 'lucide-react';
import { callLivewire } from './wire';

export default function SystemSettingsApp(initialProps) {
    const [wireId] = useState(initialProps.wireId);
    const [form, setForm] = useState({
        company_name: initialProps.settings?.company_name || '',
        company_address: initialProps.settings?.company_address || '',
        offering_signatory_name: initialProps.settings?.offering_signatory_name || '',
        psikotes_passing_grade: initialProps.settings?.psikotes_passing_grade || '70',
        retention_days: initialProps.settings?.retention_days || '365',
        feishu_webhook_url: initialProps.settings?.feishu_webhook_url || '',
        gemini_api_key: '',
    });
    const [hasGeminiKey, setHasGeminiKey] = useState(Boolean(initialProps.hasGeminiKey));
    const [logs, setLogs] = useState(initialProps.logs || []);
    const [showKey, setShowKey] = useState(false);
    const [busyAction, setBusyAction] = useState(null);
    const [banner, setBanner] = useState(null);

    const syncFromServer = (res, message) => {
        if (res?.settings) {
            setForm((prev) => ({
                ...prev,
                ...res.settings,
                gemini_api_key: '',
            }));
        }
        if (typeof res?.hasGeminiKey === 'boolean') {
            setHasGeminiKey(res.hasGeminiKey);
        }
        if (Array.isArray(res?.logs)) {
            setLogs(res.logs);
        }
        if (res?.lastActionResult) {
            setBanner({
                type: res.lastActionResult.ok ? 'success' : 'danger',
                text: res.lastActionResult.message,
            });
        } else if (message) {
            setBanner({ type: 'success', text: message });
        }
    };

    const handleSave = async (e) => {
        e.preventDefault();
        setBusyAction('save');
        setBanner(null);
        try {
            const res = await callLivewire(wireId, 'saveSettings', form);
            syncFromServer(res, 'Pengaturan sistem & integrasi berhasil disimpan.');
        } catch (err) {
            setBanner({ type: 'danger', text: err.message });
        } finally {
            setBusyAction(null);
        }
    };

    const handleClearKey = async () => {
        setBusyAction('clearKey');
        setBanner(null);
        try {
            const res = await callLivewire(wireId, 'clearGeminiKey');
            syncFromServer(res, 'Secret Gemini API Key berhasil dihapus.');
        } catch (err) {
            setBanner({ type: 'danger', text: err.message });
        } finally {
            setBusyAction(null);
        }
    };

    const handleTestFeishu = async () => {
        setBusyAction('feishu');
        setBanner(null);
        try {
            const res = await callLivewire(wireId, 'testFeishu');
            syncFromServer(res);
        } catch (err) {
            setBanner({ type: 'danger', text: err.message });
        } finally {
            setBusyAction(null);
        }
    };

    const handleRunRetention = async () => {
        setBusyAction('retention');
        setBanner(null);
        try {
            const res = await callLivewire(
                wireId,
                'runRetentionCleanup',
                Number(form.retention_days || 365),
            );
            syncFromServer(res);
        } catch (err) {
            setBanner({ type: 'danger', text: err.message });
        } finally {
            setBusyAction(null);
        }
    };

    const inputClass =
        'w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder:text-gray-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white';

    return (
        <div className="space-y-6">
            {banner && (
                <div
                    className={`flex items-center gap-2.5 rounded-xl border px-4 py-3 text-sm font-medium ${
                        banner.type === 'success'
                            ? 'border-success-200 bg-success-50 text-success-700 dark:border-success-500/30 dark:bg-success-500/15 dark:text-success-300'
                            : 'border-danger-200 bg-danger-50 text-danger-700 dark:border-danger-500/30 dark:bg-danger-500/15 dark:text-danger-300'
                    }`}
                >
                    {banner.type === 'success' ? (
                        <CheckCircle2 className="size-4 shrink-0" />
                    ) : (
                        <XCircle className="size-4 shrink-0" />
                    )}
                    <span>{banner.text}</span>
                </div>
            )}

            <form onSubmit={handleSave} className="space-y-6">
                {/* Section 1: General & Recruitment */}
                <div className="rounded-xl border border-gray-200 bg-white p-6 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div className="mb-5 flex items-center gap-3 border-b border-gray-100 pb-4 dark:border-white/10">
                        <span className="flex size-9 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                            <Building2 className="size-5" />
                        </span>
                        <div>
                            <h3 className="text-base font-bold text-gray-900 dark:text-white">
                                Pengaturan Umum &amp; Konfigurasi Rekrutmen
                            </h3>
                            <p className="text-xs text-gray-500 dark:text-gray-400">
                                Digunakan pada kop Offering Letter PDF, standar kelulusan psikotes, dan kebijakan retensi data.
                            </p>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label className="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                Nama Perusahaan (Kop Offering Letter)
                            </label>
                            <input
                                type="text"
                                value={form.company_name}
                                onChange={(e) => setForm({ ...form, company_name: e.target.value })}
                                className={inputClass}
                            />
                        </div>

                        <div>
                            <label className="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                Penandatangan Offering Letter
                            </label>
                            <input
                                type="text"
                                value={form.offering_signatory_name}
                                onChange={(e) => setForm({ ...form, offering_signatory_name: e.target.value })}
                                className={inputClass}
                            />
                        </div>

                        <div className="md:col-span-2">
                            <label className="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                Alamat Perusahaan
                            </label>
                            <input
                                type="text"
                                value={form.company_address}
                                onChange={(e) => setForm({ ...form, company_address: e.target.value })}
                                className={inputClass}
                            />
                        </div>

                        <div>
                            <label className="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                Standar KKM Psikotes (0–100)
                            </label>
                            <input
                                type="number"
                                min={1}
                                max={100}
                                value={form.psikotes_passing_grade}
                                onChange={(e) => setForm({ ...form, psikotes_passing_grade: e.target.value })}
                                className={inputClass}
                            />
                        </div>

                        <div>
                            <label className="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                Retensi Data (Hari sebelum diarsipkan ke Trash)
                            </label>
                            <input
                                type="number"
                                min={30}
                                value={form.retention_days}
                                onChange={(e) => setForm({ ...form, retention_days: e.target.value })}
                                className={inputClass}
                            />
                        </div>
                    </div>
                </div>

                {/* Section 2: External Integrations & Secrets */}
                <div className="rounded-xl border border-gray-200 bg-white p-6 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div className="mb-5 flex items-center gap-3 border-b border-gray-100 pb-4 dark:border-white/10">
                        <span className="flex size-9 items-center justify-center rounded-lg bg-info-50 text-info-600 dark:bg-info-500/15 dark:text-info-400">
                            <KeyRound className="size-5" />
                        </span>
                        <div>
                            <h3 className="text-base font-bold text-gray-900 dark:text-white">
                                Integrasi Eksternal: Secret Gemini API Key &amp; Feishu (Lark)
                            </h3>
                            <p className="text-xs text-gray-500 dark:text-gray-400">
                                API Key disimpan terenkripsi menggunakan Laravel Crypt di database dan tidak pernah ditampilkan ulang dalam bentuk teks biasa.
                            </p>
                        </div>
                    </div>

                    <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div>
                            <div className="mb-1.5 flex items-center justify-between gap-2">
                                <label className="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                    Secret Gemini API Key
                                </label>
                                {hasGeminiKey ? (
                                    <span className="inline-flex items-center gap-1 rounded-full bg-success-50 px-2 py-0.5 text-[11px] font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-300">
                                        <ShieldCheck className="size-3" />
                                        Tersimpan &amp; Terenkripsi
                                    </span>
                                ) : (
                                    <span className="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                        Belum Diatur
                                    </span>
                                )}
                            </div>
                            <div className="relative">
                                <input
                                    type={showKey ? 'text' : 'password'}
                                    value={form.gemini_api_key}
                                    onChange={(e) => setForm({ ...form, gemini_api_key: e.target.value })}
                                    placeholder={
                                        hasGeminiKey
                                            ? '•••••••••••••••• (isi jika ingin mengganti key)'
                                            : 'Masukkan Gemini API Key (AIza...)'
                                    }
                                    className={`${inputClass} pr-10`}
                                />
                                <button
                                    type="button"
                                    onClick={() => setShowKey((v) => !v)}
                                    className="absolute top-1/2 right-2.5 -translate-y-1/2 cursor-pointer text-gray-400 hover:text-gray-600 dark:hover:text-gray-200"
                                >
                                    {showKey ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
                                </button>
                            </div>
                            {hasGeminiKey && (
                                <button
                                    type="button"
                                    disabled={busyAction !== null}
                                    onClick={handleClearKey}
                                    className="mt-2 inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-danger-600 hover:underline dark:text-danger-400"
                                >
                                    <Trash2 className="size-3.5" />
                                    Hapus API Key tersimpan
                                </button>
                            )}
                        </div>

                        <div>
                            <label className="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-gray-700 dark:text-gray-300">
                                <Webhook className="size-3.5 text-gray-400" />
                                Feishu / Lark Bot Webhook URL
                            </label>
                            <input
                                type="url"
                                value={form.feishu_webhook_url}
                                onChange={(e) => setForm({ ...form, feishu_webhook_url: e.target.value })}
                                placeholder="https://open.feishu.cn/open-apis/bot/v2/hook/..."
                                className={inputClass}
                            />
                            <p className="mt-1.5 text-xs text-gray-500 dark:text-gray-400">
                                Simpan URL terlebih dahulu sebelum menjalankan uji kirim notifikasi.
                            </p>
                        </div>
                    </div>

                    {/* Action Bar */}
                    <div className="mt-6 flex flex-wrap items-center gap-3 border-t border-gray-100 pt-5 dark:border-white/10">
                        <button
                            type="submit"
                            disabled={busyAction !== null}
                            className="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-primary-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-primary-700 disabled:opacity-50"
                        >
                            {busyAction === 'save' ? (
                                <Loader2 className="size-4 animate-spin" />
                            ) : (
                                <Save className="size-4" />
                            )}
                            Simpan Pengaturan
                        </button>

                        <button
                            type="button"
                            disabled={busyAction !== null}
                            onClick={handleTestFeishu}
                            className="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-info-200 bg-info-50 px-4 py-2.5 text-sm font-semibold text-info-700 transition hover:bg-info-100 disabled:opacity-50 dark:border-info-500/30 dark:bg-info-500/15 dark:text-info-300"
                        >
                            {busyAction === 'feishu' ? (
                                <Loader2 className="size-4 animate-spin" />
                            ) : (
                                <Send className="size-4" />
                            )}
                            Uji Kirim Feishu
                        </button>

                        <button
                            type="button"
                            disabled={busyAction !== null}
                            onClick={handleRunRetention}
                            className="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-warning-200 bg-warning-50 px-4 py-2.5 text-sm font-semibold text-warning-700 transition hover:bg-warning-100 disabled:opacity-50 dark:border-warning-500/30 dark:bg-warning-500/15 dark:text-warning-300"
                        >
                            {busyAction === 'retention' ? (
                                <Loader2 className="size-4 animate-spin" />
                            ) : (
                                <Archive className="size-4" />
                            )}
                            Jalankan Retensi Data Sekarang
                        </button>
                    </div>
                </div>
            </form>

            {/* Section 3: Integration Logs Table */}
            <div className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-white/10 dark:bg-gray-900">
                <div className="flex items-center justify-between border-b border-gray-100 px-6 py-4 dark:border-white/10">
                    <div className="flex items-center gap-2">
                        <Clock className="size-4.5 text-primary-600 dark:text-primary-400" />
                        <h3 className="text-base font-bold text-gray-900 dark:text-white">
                            Log Feishu, Gemini AI, Email &amp; Retensi (20 Terbaru)
                        </h3>
                    </div>
                    <span className="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                        {logs.length} entri
                    </span>
                </div>

                {logs.length === 0 ? (
                    <div className="p-10 text-center text-sm text-gray-400">
                        Belum ada log integrasi tercatat.
                    </div>
                ) : (
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="border-b border-gray-200 bg-gray-50 text-xs font-semibold text-gray-600 uppercase dark:border-white/10 dark:bg-gray-800/70 dark:text-gray-300">
                                <tr>
                                    <th className="px-4 py-3">Waktu</th>
                                    <th className="px-4 py-3">Channel</th>
                                    <th className="px-4 py-3">Event</th>
                                    <th className="px-4 py-3">Status</th>
                                    <th className="px-4 py-3">Ringkasan / Error</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y divide-gray-100 dark:divide-white/10">
                                {logs.map((log) => (
                                    <tr key={log.id} className="hover:bg-gray-50/70 dark:hover:bg-white/[0.02]">
                                        <td className="whitespace-nowrap px-4 py-3 text-xs text-gray-500 dark:text-gray-400">
                                            {log.created_at}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span className="rounded-md bg-primary-50 px-2 py-0.5 text-xs font-semibold text-primary-700 uppercase dark:bg-primary-500/15 dark:text-primary-300">
                                                {log.channel}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 font-mono text-xs text-gray-700 dark:text-gray-300">
                                            {log.event}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={`inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                    log.status === 'success'
                                                        ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300'
                                                        : 'bg-danger-50 text-danger-700 dark:bg-danger-500/15 dark:text-danger-300'
                                                }`}
                                            >
                                                {log.status}
                                            </span>
                                        </td>
                                        <td className="max-w-md truncate px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                                            {log.response || '-'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </div>
    );
}
