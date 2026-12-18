import * as React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowUpRight,
    Briefcase,
    CalendarDays,
    CheckCircle2,
    FileCheck2,
    Loader2,
    MapPin,
    MessageSquareText,
    PartyPopper,
    SearchCheck,
    XCircle,
} from 'lucide-react';
import { PublicLayout } from '@/layouts/public-layout';
import { useLanguage } from '@/components/language-provider';
import { HrNoteCard } from '@/components/recruitment/hr-note-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface PemberkasanMcuSummary {
    jenis_kegiatan: string;
    status_verifikasi_hr: string;
    catatan_hr?: string | null;
}

interface StatusResult {
    found: boolean;
    kode_registrasi?: string | null;
    nik?: string | null;
    nama?: string;
    posisi?: string;
    departemen?: string;
    lokasi?: string;
    status?: string;
    catatan_hr?: string | null;
    tanggal_daftar?: string | null;
    pemberkasan_mcu?: PemberkasanMcuSummary | null;
}

interface StatusLamaranProps {
    nik?: string;
    statusResult?: StatusResult | null;
    apiError?: string | null;
}

const STAGES = [
    { key: 'submitted', id: 'Lamaran Diterima', zh: '已提交申请' },
    { key: 'screening', id: 'Seleksi Administrasi', zh: '简历筛选' },
    { key: 'psikotes', id: 'Psikotes Online', zh: '在线测评' },
    { key: 'interview', id: 'Wawancara HR & User', zh: '面试' },
    { key: 'mcu', id: 'Pemberkasan & MCU', zh: '入职体检' },
    { key: 'offering', id: 'Offering', zh: '录用通知' },
    { key: 'accepted', id: 'Diterima', zh: '已录用' },
] as const;

function StatusLamaranContent({
    nik: initialQuery = '',
    statusResult = null,
    apiError = null,
}: StatusLamaranProps) {
    const { locale } = useLanguage();
    const [query, setQuery] = React.useState(initialQuery);
    const [loading, setLoading] = React.useState(false);

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!query.trim()) return;

        setLoading(true);
        router.get(
            '/status-lamaran',
            { nik: query.trim() },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => setLoading(false),
            },
        );
    };

    const currentStatus = statusResult?.status ?? 'submitted';
    const isRejected = currentStatus === 'rejected';
    const isAccepted = currentStatus === 'accepted';
    const activeStepIndex = isRejected
        ? -1
        : Math.max(
              0,
              STAGES.findIndex((s) => s.key === currentStatus),
          );
    const progressPercent = isAccepted
        ? 100
        : isRejected
          ? 0
          : Math.round(((activeStepIndex + 1) / STAGES.length) * 100);

    return (
        <section className="mx-auto max-w-4xl px-4 py-14 sm:px-6">
            <div className="max-w-2xl">
                <Badge variant="brand" className="mb-3">
                    {locale === 'zh' ? '进度查询' : 'STATUS LAMARAN'}
                </Badge>
                <h1 className="font-heading text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                    {locale === 'zh'
                        ? '查询应聘进度'
                        : 'Cek Status Lamaran Anda'}
                </h1>
                <p className="mt-2 text-slate-600">
                    {locale === 'zh'
                        ? '输入您的 16 位身份证号 (NIK) 或登记编号 (DLM-...) 查看实时招聘阶段。'
                        : 'Masukkan 16 digit NIK atau Kode Registrasi (contoh: DLM-20261203-XXXXX) untuk memantau progres seleksi Anda secara real-time.'}
                </p>
            </div>

            <form
                onSubmit={handleSubmit}
                className="mt-8 flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:flex-row sm:items-end"
            >
                <div className="flex-1">
                    <Label htmlFor="nik-input">
                        {locale === 'zh'
                            ? '身份证号 (NIK) 或登记编号'
                            : 'NIK (16 Digit) atau Kode Registrasi'}
                    </Label>
                    <Input
                        id="nik-input"
                        value={query}
                        onChange={(e) => setQuery(e.target.value)}
                        placeholder="3321xxxxxxxxxxxx / DLM-20261203-XXXXX"
                        className="mt-1.5 font-mono"
                        required
                    />
                </div>
                <Button type="submit" size="lg" disabled={loading}>
                    {loading ? (
                        <Loader2 className="mr-2 size-4 animate-spin" />
                    ) : (
                        <SearchCheck className="mr-2 size-4" />
                    )}
                    {loading
                        ? locale === 'zh'
                            ? '查询中...'
                            : 'Mencari...'
                        : locale === 'zh'
                          ? '查询状态'
                          : 'Cek Status'}
                </Button>
            </form>

            {apiError && (
                <div className="mt-6 flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <AlertCircle className="mt-0.5 size-4 shrink-0 text-red-600" />
                    <span>{apiError}</span>
                </div>
            )}

            {statusResult &&
                !apiError &&
                (statusResult.found ? (
                    <div
                        className={`mt-8 space-y-6 rounded-3xl border bg-white p-6 shadow-sm sm:p-8 ${
                            isAccepted
                                ? 'border-emerald-200/90'
                                : 'border-slate-200'
                        }`}
                    >
                        {/* Candidate Summary Header */}
                        <div className="flex flex-col justify-between gap-4 border-b border-slate-100 pb-6 sm:flex-row sm:items-center">
                            <div>
                                {statusResult.kode_registrasi && (
                                    <span className="font-mono text-xs font-semibold text-[#0547D4]">
                                        {statusResult.kode_registrasi}
                                    </span>
                                )}
                                <h2 className="mt-1 font-heading text-2xl font-bold text-slate-900">
                                    {statusResult.nama}
                                </h2>
                                <div className="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-600">
                                    <span className="flex items-center gap-1.5">
                                        <Briefcase className="size-4 text-slate-400" />
                                        {statusResult.posisi}
                                    </span>
                                    <span className="flex items-center gap-1.5">
                                        <MapPin className="size-4 text-slate-400" />
                                        {statusResult.lokasi}
                                    </span>
                                    {statusResult.tanggal_daftar && (
                                        <span className="flex items-center gap-1.5">
                                            <CalendarDays className="size-4 text-slate-400" />
                                            {statusResult.tanggal_daftar}
                                        </span>
                                    )}
                                </div>
                            </div>

                            <div className="shrink-0">
                                {isRejected ? (
                                    <span className="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-3.5 py-1.5 text-xs font-semibold text-red-700">
                                        <XCircle className="size-3.5" />
                                        {locale === 'zh'
                                            ? '未通过'
                                            : 'Belum Lolos'}
                                    </span>
                                ) : isAccepted ? (
                                    <span className="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3.5 py-1.5 text-xs font-semibold text-emerald-700 shadow-2xs">
                                        <CheckCircle2 className="size-3.5 text-emerald-600" />
                                        {locale === 'zh'
                                            ? '已录用'
                                            : 'Diterima'}
                                    </span>
                                ) : (
                                    <span className="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-3.5 py-1.5 text-xs font-semibold text-[#0547D4]">
                                        {STAGES[activeStepIndex]?.[locale] ??
                                            currentStatus.toUpperCase()}
                                    </span>
                                )}
                            </div>
                        </div>

                        {/* Celebratory Banner when Accepted */}
                        {isAccepted && (
                            <div className="rounded-2xl border border-emerald-200 bg-gradient-to-br from-emerald-50 via-emerald-50/70 to-teal-50/50 p-5 sm:p-6">
                                <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                    <div className="flex items-start gap-3.5">
                                        <div className="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-white shadow-sm shadow-emerald-600/20">
                                            <PartyPopper className="size-5" />
                                        </div>
                                        <div>
                                            <h3 className="font-heading text-lg font-bold text-emerald-950">
                                                {locale === 'zh'
                                                    ? '恭喜！您已通过全部选拔并正式录用'
                                                    : 'Selamat! Lamaran Anda Diterima'}
                                            </h3>
                                            <p className="mt-1 text-sm leading-relaxed text-emerald-900/80">
                                                {locale === 'zh'
                                                    ? `欢迎加入 PT Donlim Technology Indonesia（${statusResult.posisi ?? ''}）。HR 团队将通过官方 WhatsApp 与邮件通知您的入职签约及报到时间。`
                                                    : `Selamat bergabung di PT Donlim Technology Indonesia untuk posisi ${statusResult.posisi ?? ''}. Tim HR akan segera menghubungi Anda melalui WhatsApp & email resmi terkait jadwal tanda tangan kontrak dan onboarding.`}
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div className="mt-4 flex flex-col gap-3 border-t border-emerald-200/70 pt-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div className="flex items-start gap-2 text-xs text-emerald-900/85">
                                        <FileCheck2 className="mt-0.5 size-4 shrink-0 text-emerald-600" />
                                        <span>
                                            {locale === 'zh'
                                                ? '请提前准备好身份证、户口本、毕业证及体检报告原件，以便顺利完成入职手续。'
                                                : 'Pastikan berkas asli (KTP, KK, Ijazah, NPWP, & hasil MCU) telah siap untuk proses onboarding.'}
                                        </span>
                                    </div>
                                    <Link
                                        href={`/pemberkasan-mcu?nik=${encodeURIComponent(statusResult.nik ?? initialQuery)}&nama=${encodeURIComponent(statusResult.nama ?? '')}`}
                                        className="shrink-0"
                                    >
                                        <Button
                                            size="sm"
                                            className="w-full bg-emerald-600 text-white hover:bg-emerald-700 sm:w-auto"
                                        >
                                            {locale === 'zh'
                                                ? '查看入职材料清单'
                                                : 'Panduan Pemberkasan'}
                                            <ArrowUpRight className="ml-1 size-3.5" />
                                        </Button>
                                    </Link>
                                </div>
                            </div>
                        )}

                        {/* Progress Stepper */}
                        {isRejected ? (
                            <div className="flex items-start gap-3 rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-900">
                                <XCircle className="mt-0.5 size-5 shrink-0 text-red-600" />
                                <div>
                                    <p className="font-semibold">
                                        {locale === 'zh'
                                            ? '感谢您的参与'
                                            : 'Terima kasih telah melamar di PT Donlim Technology Indonesia'}
                                    </p>
                                    <p className="mt-1 text-xs text-red-800">
                                        {locale === 'zh'
                                            ? '很遗憾本次未能继续推进，欢迎关注后续其他合适职位。'
                                            : 'Untuk saat ini lamaran Anda belum dapat kami lanjutkan ke tahap berikutnya. Anda tetap dapat melamar kembali pada lowongan lain yang sesuai.'}
                                    </p>
                                </div>
                            </div>
                        ) : (
                            <div>
                                <div className="mb-3 flex items-center justify-between gap-2">
                                    <h3 className="text-xs font-semibold tracking-wider text-slate-500 uppercase">
                                        {locale === 'zh'
                                            ? '招聘阶段进度'
                                            : 'Progres Tahapan Seleksi'}
                                    </h3>
                                    <span
                                        className={`text-xs font-semibold ${
                                            isAccepted
                                                ? 'text-emerald-700'
                                                : 'text-[#0547D4]'
                                        }`}
                                    >
                                        {isAccepted
                                            ? locale === 'zh'
                                                ? '100% — 全部阶段已完成'
                                                : '100% — Seluruh Tahap Selesai'
                                            : `${progressPercent}% (${activeStepIndex + 1}/${STAGES.length})`}
                                    </span>
                                </div>

                                {/* Progress Bar */}
                                <div className="mb-4 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div
                                        className={`h-full rounded-full transition-all duration-500 ${
                                            isAccepted
                                                ? 'bg-emerald-600'
                                                : 'bg-[#0547D4]'
                                        }`}
                                        style={{ width: `${progressPercent}%` }}
                                    />
                                </div>

                                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    {STAGES.map((stage, idx) => {
                                        const isCompleted =
                                            isAccepted || idx < activeStepIndex;
                                        const isCurrent =
                                            !isAccepted &&
                                            idx === activeStepIndex;
                                        const isFinalAcceptedStage =
                                            isAccepted &&
                                            stage.key === 'accepted';

                                        return (
                                            <div
                                                key={stage.key}
                                                className={`flex items-center gap-3 rounded-xl border p-3.5 transition-colors ${
                                                    isFinalAcceptedStage
                                                        ? 'border-emerald-400 bg-emerald-50 ring-1 ring-emerald-200'
                                                        : isCurrent
                                                          ? 'border-[#0547D4] bg-blue-50/70'
                                                          : isCompleted
                                                            ? 'border-emerald-200 bg-emerald-50/60'
                                                            : 'border-slate-200 bg-slate-50/50 opacity-70'
                                                }`}
                                            >
                                                <div
                                                    className={`flex size-7 shrink-0 items-center justify-center rounded-full font-mono text-xs font-bold ${
                                                        isCurrent
                                                            ? 'bg-[#0547D4] text-white'
                                                            : isCompleted
                                                              ? 'bg-emerald-600 text-white'
                                                              : 'bg-slate-200 text-slate-600'
                                                    }`}
                                                >
                                                    {isCompleted ? (
                                                        <CheckCircle2 className="size-4" />
                                                    ) : (
                                                        idx + 1
                                                    )}
                                                </div>
                                                <span
                                                    className={`text-xs font-semibold ${
                                                        isFinalAcceptedStage
                                                            ? 'text-emerald-900'
                                                            : isCurrent
                                                              ? 'text-[#0547D4]'
                                                              : isCompleted
                                                                ? 'text-emerald-800'
                                                                : 'text-slate-600'
                                                    }`}
                                                >
                                                    {stage[locale]}
                                                </span>
                                            </div>
                                        );
                                    })}
                                </div>
                            </div>
                        )}

                        {/* HR Notes */}
                        {statusResult.catatan_hr && (
                            <HrNoteCard
                                note={statusResult.catatan_hr}
                                title={
                                    locale === 'zh'
                                        ? 'HR 团队备注'
                                        : 'Catatan Tim HR'
                                }
                                tone={
                                    isRejected
                                        ? 'danger'
                                        : isAccepted
                                          ? 'success'
                                          : 'info'
                                }
                            />
                        )}

                        {/* Pemberkasan & MCU Verification Summary from HR */}
                        {statusResult.pemberkasan_mcu && (
                            <div className="rounded-2xl border border-slate-200 bg-slate-50/70 p-5 text-sm">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <span className="inline-flex items-center gap-2 font-semibold text-slate-900">
                                        <FileCheck2 className="size-4 text-[#0547D4]" />
                                        {locale === 'zh'
                                            ? '入职资料与体检 (MCU) 审核状态'
                                            : 'Status Verifikasi Pemberkasan & MCU'}
                                    </span>
                                    <span
                                        className={`inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold ${
                                            statusResult.pemberkasan_mcu
                                                .status_verifikasi_hr ===
                                            'verified'
                                                ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                                                : statusResult.pemberkasan_mcu
                                                        .status_verifikasi_hr ===
                                                    'revisi'
                                                  ? 'border-red-200 bg-red-50 text-red-700'
                                                  : 'border-amber-200 bg-amber-50 text-amber-800'
                                        }`}
                                    >
                                        {statusResult.pemberkasan_mcu
                                            .status_verifikasi_hr === 'verified'
                                            ? locale === 'zh'
                                                ? '已审核通过'
                                                : 'Terverifikasi HR'
                                            : statusResult.pemberkasan_mcu
                                                    .status_verifikasi_hr ===
                                                'revisi'
                                              ? locale === 'zh'
                                                  ? '需补充修改'
                                                  : 'Perlu Revisi'
                                              : locale === 'zh'
                                                ? '待 HR 审核'
                                                : 'Menunggu Verifikasi HR'}
                                    </span>
                                </div>
                                {statusResult.pemberkasan_mcu.catatan_hr && (
                                    <HrNoteCard
                                        note={
                                            statusResult.pemberkasan_mcu
                                                .catatan_hr
                                        }
                                        title={
                                            locale === 'zh'
                                                ? 'HR 审核备注'
                                                : 'Catatan Verifikasi HR'
                                        }
                                        tone={
                                            statusResult.pemberkasan_mcu
                                                .status_verifikasi_hr ===
                                            'revisi'
                                                ? 'danger'
                                                : statusResult.pemberkasan_mcu
                                                        .status_verifikasi_hr ===
                                                    'verified'
                                                  ? 'success'
                                                  : 'info'
                                        }
                                        className="mt-3"
                                    />
                                )}
                            </div>
                        )}

                        {/* Quick CTA when at MCU stage */}
                        {currentStatus === 'mcu' && (
                            <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-blue-200 bg-blue-50/70 p-5">
                                <div className="text-sm">
                                    <p className="font-semibold text-[#0B2545]">
                                        {locale === 'zh'
                                            ? '您已进入入职资料与体检 (MCU) 阶段'
                                            : 'Anda berada di tahap Pemberkasan & MCU'}
                                    </p>
                                    <p className="mt-0.5 text-xs text-slate-600">
                                        {locale === 'zh'
                                            ? '请尽快填写并提交您的资料提交及体检安排信息。'
                                            : 'Silakan laporkan jadwal pemberkasan dan MCU Anda melalui formulir resmi.'}
                                    </p>
                                </div>
                                <Link
                                    href={`/pemberkasan-mcu?nik=${encodeURIComponent(statusResult.nik ?? initialQuery)}&nama=${encodeURIComponent(statusResult.nama ?? '')}`}
                                >
                                    <Button>
                                        {locale === 'zh'
                                            ? '填写入职资料 / MCU'
                                            : 'Isi Form Pemberkasan & MCU'}
                                        <ArrowUpRight className="ml-1.5 size-4" />
                                    </Button>
                                </Link>
                            </div>
                        )}

                        {/* Quick CTA when at Psikotes stage */}
                        {currentStatus === 'psikotes' && (
                            <div className="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-[#0B2559] p-5 text-white">
                                <div className="text-sm">
                                    <p className="font-semibold text-amber-300">
                                        {locale === 'zh'
                                            ? '您已进入在线测评阶段'
                                            : 'Anda berada di tahap Psikotes Online'}
                                    </p>
                                    <p className="mt-0.5 text-xs text-slate-200">
                                        {locale === 'zh'
                                            ? '请使用 HR 发送的 Token 进入测评页面。'
                                            : 'Gunakan token dari tim HR untuk memulai tes.'}
                                    </p>
                                </div>
                                <Link
                                    href={`/psikotes?nik=${encodeURIComponent(statusResult.nik ?? initialQuery)}`}
                                >
                                    <Button className="bg-amber-500 text-slate-950 hover:bg-amber-400">
                                        {locale === 'zh'
                                            ? '前往测评'
                                            : 'Buka Halaman Psikotes'}
                                    </Button>
                                </Link>
                            </div>
                        )}
                    </div>
                ) : (
                    <div className="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
                        {locale === 'zh'
                            ? `未找到与 "${initialQuery}" 匹配的申请记录。`
                            : `Data lamaran dengan NIK atau Kode Registrasi "${initialQuery}" tidak ditemukan.`}
                    </div>
                ))}
        </section>
    );
}

export default function StatusLamaranPage(props: StatusLamaranProps) {
    return (
        <PublicLayout>
            <Head title="Cek Status Lamaran | PT Donlim Technology Indonesia" />
            <StatusLamaranContent {...props} />
        </PublicLayout>
    );
}
