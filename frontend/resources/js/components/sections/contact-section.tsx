'use client';

import * as React from 'react';
import { useForm, usePage } from '@inertiajs/react';
import { AnimatePresence, motion } from 'motion/react';
import {
    AlertCircle,
    Check,
    CheckCircle2,
    Clock,
    Copy,
    ExternalLink,
    Loader2,
    Mail,
    MapPin,
    MessageSquareText,
    Search,
    Send,
    X,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import { Badge } from '@/components/ui/badge';
import { Button, buttonVariants } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { useLanguage } from '@/components/language-provider';
import { INDUSTRIAL_EASE, Reveal } from '@/components/ui/motion-primitives';

interface ContactSectionProps {
    selectedTopic: string;
    onTopicChange: (topic: string) => void;
}

interface FormErrors {
    name?: string;
    email?: string;
    message?: string;
}

interface InquirySuccessFlash {
    kode_inquiry: string;
    nama: string;
    perusahaan: string | null;
    topik: string;
    submitted_at: string;
}

interface InquiryStatusItem {
    kode_inquiry: string;
    perusahaan: string | null;
    topik: string;
    status: string;
    catatan_admin: string | null;
    created_at: string | null;
}

interface InquiryStatusLookup {
    query: string;
    mode: 'kode' | 'email';
    items: InquiryStatusItem[];
    error: string | null;
}

function getInquiryStatusMeta(status: string, locale: 'id' | 'zh') {
    switch (status) {
        case 'selesai':
            return {
                label: locale === 'zh' ? '已完成' : 'Selesai',
                badgeClass: 'border-emerald-200 bg-emerald-50 text-emerald-700',
                cardClass: 'border-emerald-200/90',
                calloutClass:
                    'border-emerald-200/80 bg-emerald-50/70 text-emerald-950',
                calloutTitle:
                    locale === 'zh'
                        ? '咨询已处理完成'
                        : 'Inquiry Telah Selesai Ditindaklanjuti',
                calloutDesc:
                    locale === 'zh'
                        ? '我们的团队已完成您的咨询处理，感谢您联系 PT Donlim Technology Indonesia。'
                        : 'Tim kami telah menyelesaikan tindak lanjut atas inquiry Anda. Terima kasih telah menghubungi PT Donlim Technology Indonesia.',
                stepIndex: 3,
                isCompletedAll: true,
            };
        case 'diproses':
            return {
                label: locale === 'zh' ? '处理中' : 'Diproses',
                badgeClass: 'border-blue-200 bg-blue-50 text-[#0547D4]',
                cardClass: 'border-blue-200/80',
                calloutClass: 'border-blue-200/80 bg-blue-50/60 text-slate-800',
                calloutTitle:
                    locale === 'zh'
                        ? '团队正在处理您的咨询'
                        : 'Inquiry Sedang Diproses Tim Terkait',
                calloutDesc:
                    locale === 'zh'
                        ? '您的消息已转交相关部门评估，我们的负责人将尽快通过邮件或电话与您联系。'
                        : 'Pesan Anda telah diteruskan ke departemen terkait untuk ditindaklanjuti. Tim kami akan menghubungi Anda melalui email atau telepon.',
                stepIndex: 2,
                isCompletedAll: false,
            };
        default:
            return {
                label: locale === 'zh' ? '已收到' : 'Menunggu Tindak Lanjut',
                badgeClass: 'border-amber-200 bg-amber-50 text-amber-700',
                cardClass: 'border-slate-200',
                calloutClass:
                    'border-amber-200/80 bg-amber-50/60 text-amber-950',
                calloutTitle:
                    locale === 'zh'
                        ? '咨询已送达，等待处理'
                        : 'Inquiry Terkirim & Menunggu Tindak Lanjut',
                calloutDesc:
                    locale === 'zh'
                        ? '您的消息已进入系统队列，我们的团队将在 1-2 个工作日内进行跟进。'
                        : 'Pesan Anda telah masuk ke sistem kami dan akan segera ditinjau oleh tim terkait dalam 1–2 hari kerja.',
                stepIndex: 1,
                isCompletedAll: false,
            };
    }
}

export function ContactSection({
    selectedTopic,
    onTopicChange,
}: ContactSectionProps) {
    const { t, locale } = useLanguage();
    const page = usePage<{
        flash?: {
            kontak_success?: InquirySuccessFlash | null;
        };
    }>();

    const [activeTab, setActiveTab] = React.useState<'submit' | 'status'>(
        'submit',
    );
    const [errors, setErrors] = React.useState<FormErrors>({});
    const [submitted, setSubmitted] = React.useState(false);
    const [copiedCode, setCopiedCode] = React.useState<string | null>(null);
    const [lookupQuery, setLookupQuery] = React.useState('');
    const [checkingStatus, setCheckingStatus] = React.useState(false);
    const [statusLookup, setStatusLookup] =
        React.useState<InquiryStatusLookup | null>(null);

    const form = useForm({
        nama: '',
        perusahaan: '',
        email: '',
        telepon: '',
        topik: selectedTopic,
        pesan: '',
    });

    React.useEffect(() => {
        form.setData('topik', selectedTopic);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [selectedTopic]);

    const handleCopyCode = (code: string) => {
        navigator.clipboard?.writeText(code).catch(() => {});
        setCopiedCode(code);
        window.setTimeout(() => {
            setCopiedCode((prev) => (prev === code ? null : prev));
        }, 1800);
    };

    const runStatusLookup = async (rawQuery: string) => {
        const trimmed = rawQuery.trim();
        if (!trimmed) {
            return;
        }
        setActiveTab('status');
        setLookupQuery(trimmed);
        setCheckingStatus(true);

        try {
            const response = await fetch(
                `/kontak/status?q=${encodeURIComponent(trimmed)}`,
                {
                    headers: { Accept: 'application/json' },
                },
            );
            const data = (await response.json()) as InquiryStatusLookup;
            setStatusLookup(data);
        } catch {
            setStatusLookup({
                query: trimmed,
                mode: trimmed.includes('@') ? 'email' : 'kode',
                items: [],
                error:
                    locale === 'zh'
                        ? '无法连接到服务器，请稍后重试。'
                        : 'Gagal terhubung ke server. Silakan coba beberapa saat lagi.',
            });
        } finally {
            setCheckingStatus(false);
        }
    };

    const handleLookupSubmit = (e: React.FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        void runStatusLookup(lookupQuery);
    };

    const handleSubmit = (e: React.FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        const nextErrors: FormErrors = {};

        if (!form.data.nama.trim()) {
            nextErrors.name = t.contact.validation.nameRequired;
        }
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailPattern.test(form.data.email.trim())) {
            nextErrors.email = t.contact.validation.emailInvalid;
        }
        if (form.data.pesan.trim().length < 15) {
            nextErrors.message = t.contact.validation.messageMin;
        }

        if (Object.keys(nextErrors).length > 0) {
            setErrors(nextErrors);
            return;
        }

        setErrors({});
        form.post('/kontak', {
            preserveScroll: true,
            onSuccess: () => {
                setSubmitted(true);
            },
        });
    };

    const handleReset = () => {
        form.reset();
        form.setData('topik', selectedTopic);
        form.clearErrors();
        setErrors({});
        setSubmitted(false);
    };

    const nameError = errors.name || form.errors.nama;
    const emailError = errors.email || form.errors.email;
    const messageError = errors.message || form.errors.pesan;
    const apiError = (form.errors as Record<string, string | undefined>).api;
    const successFlash = page.props.flash?.kontak_success ?? null;

    const getTopicLabel = (value: string) =>
        t.contact.fields.topics.find((item) => item.value === value)?.label ??
        value;

    const selectedTopicLabel = getTopicLabel(selectedTopic);

    return (
        <section id="contact" className="bg-[#F8FAFC] py-20 lg:py-28">
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                {/* Section Header */}
                <Reveal className="max-w-3xl">
                    <Badge variant="brand" className="mb-4">
                        {t.contact.eyebrow}
                    </Badge>
                    <h2 className="font-heading text-3xl leading-[1.18] font-semibold tracking-tight text-[#020617] sm:text-4xl">
                        {t.contact.title}
                    </h2>
                    <p className="mt-4 text-lg leading-relaxed text-slate-600">
                        {t.contact.subtitle}
                    </p>
                </Reveal>

                <div className="mt-12 grid gap-8 lg:grid-cols-12">
                    {/* Left: Plant Location & Departments (5 cols) */}
                    <Reveal className="flex flex-col gap-6 lg:col-span-5">
                        <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-7">
                            <div className="flex items-start gap-3.5">
                                <div className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#0F172A] text-[#FB9704]">
                                    <MapPin
                                        className="size-5"
                                        aria-hidden="true"
                                    />
                                </div>
                                <div>
                                    <p className="font-mono text-[11px] font-semibold tracking-wider text-[#0547D4] uppercase">
                                        {t.contact.coordinates}
                                    </p>
                                    <h3 className="mt-1 font-heading text-lg font-semibold text-[#020617]">
                                        {t.contact.plantTitle}
                                    </h3>
                                </div>
                            </div>

                            <address className="mt-5 space-y-1 text-sm leading-relaxed text-slate-700 not-italic">
                                {t.contact.plantAddress.map((line) => (
                                    <p key={line}>{line}</p>
                                ))}
                            </address>

                            <div className="mt-5 flex items-center gap-2.5 rounded-xl border border-slate-100 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                                <Clock
                                    className="size-4 shrink-0 text-[#0547D4]"
                                    aria-hidden="true"
                                />
                                <div>
                                    <span className="font-medium text-[#0F172A]">
                                        {t.contact.hoursLabel}:{' '}
                                    </span>
                                    <span>{t.contact.hoursValue}</span>
                                </div>
                            </div>

                            <a
                                href="https://www.google.com/maps/search/?api=1&query=Jatengland+Industrial+Park+Sayung+Demak+Jawa+Tengah"
                                target="_blank"
                                rel="noopener noreferrer"
                                className={cn(
                                    buttonVariants({
                                        variant: 'outline',
                                        size: 'lg',
                                    }),
                                    'mt-5 w-full justify-between',
                                )}
                            >
                                <span>{t.contact.mapButton}</span>
                                <ExternalLink
                                    className="size-4"
                                    aria-hidden="true"
                                />
                            </a>
                        </div>

                        <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-7">
                            <h3 className="font-heading text-base font-semibold text-[#020617]">
                                {t.contact.departmentsTitle}
                            </h3>
                            <ul className="mt-4 divide-y divide-slate-100">
                                {t.contact.departments.map((dept) => (
                                    <li
                                        key={dept.email}
                                        className="py-3.5 first:pt-0 last:pb-0"
                                    >
                                        <p className="font-heading text-sm font-semibold text-[#0F172A]">
                                            {dept.role}
                                        </p>
                                        <a
                                            href={`mailto:${dept.email}`}
                                            className="mt-1 inline-flex items-center gap-1.5 font-mono text-xs font-medium text-[#0547D4] transition-colors hover:text-[#0438AA] hover:underline"
                                        >
                                            <Mail
                                                className="size-3.5"
                                                aria-hidden="true"
                                            />
                                            {dept.email}
                                        </a>
                                        <p className="mt-1 text-xs text-slate-600">
                                            {dept.note}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    </Reveal>

                    {/* Right: Accessible Validated Inquiry Form + Status Check (7 cols) */}
                    <Reveal
                        delay={0.08}
                        className="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8 lg:col-span-7"
                    >
                        <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <h3 className="font-heading text-2xl font-semibold text-[#020617]">
                                    {activeTab === 'submit'
                                        ? t.contact.formTitle
                                        : locale === 'zh'
                                          ? '查询企业咨询进度'
                                          : 'Cek Status Inquiry Perusahaan'}
                                </h3>
                                <p className="mt-1.5 text-sm leading-relaxed text-slate-600">
                                    {activeTab === 'submit'
                                        ? t.contact.formSubtitle
                                        : locale === 'zh'
                                          ? '输入咨询编号 (INQ-...) 或提交时使用的邮箱，即可查看实时处理进度。'
                                          : 'Masukkan Kode Inquiry (INQ-...) atau Email yang digunakan saat mengirim pesan untuk memantau progres tindak lanjut.'}
                                </p>
                            </div>
                        </div>

                        {/* Tab Switcher */}
                        <div
                            role="tablist"
                            className="mt-5 inline-grid w-full grid-cols-2 rounded-xl border border-slate-200 bg-slate-50/80 p-1 sm:w-auto sm:min-w-[360px]"
                        >
                            <button
                                type="button"
                                role="tab"
                                aria-selected={activeTab === 'submit'}
                                onClick={() => setActiveTab('submit')}
                                className={`flex cursor-pointer items-center justify-center gap-2 rounded-lg px-4 py-2 text-xs font-semibold transition-all sm:text-sm ${
                                    activeTab === 'submit'
                                        ? 'bg-[#0547D4] text-white shadow-xs'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                <Send className="size-3.5" />
                                <span>
                                    {locale === 'zh'
                                        ? '发送咨询'
                                        : 'Kirim Inquiry'}
                                </span>
                            </button>
                            <button
                                type="button"
                                role="tab"
                                aria-selected={activeTab === 'status'}
                                onClick={() => setActiveTab('status')}
                                className={`flex cursor-pointer items-center justify-center gap-2 rounded-lg px-4 py-2 text-xs font-semibold transition-all sm:text-sm ${
                                    activeTab === 'status'
                                        ? 'bg-[#0547D4] text-white shadow-xs'
                                        : 'text-slate-600 hover:text-slate-900'
                                }`}
                            >
                                <Search className="size-3.5" />
                                <span>
                                    {locale === 'zh'
                                        ? '查询咨询进度'
                                        : 'Cek Status Inquiry'}
                                </span>
                            </button>
                        </div>

                        <AnimatePresence mode="wait">
                            {activeTab === 'status' ? (
                                <motion.div
                                    key="inquiry-status"
                                    initial={{ opacity: 0, y: 8 }}
                                    animate={{ opacity: 1, y: 0 }}
                                    exit={{ opacity: 0, y: -8 }}
                                    transition={{
                                        duration: 0.25,
                                        ease: INDUSTRIAL_EASE,
                                    }}
                                    className="mt-6 space-y-5"
                                >
                                    <form
                                        onSubmit={handleLookupSubmit}
                                        className="rounded-xl border border-slate-200 bg-slate-50/60 p-4 sm:p-5"
                                    >
                                        <Label
                                            htmlFor="lookup-inquiry"
                                            className="text-xs font-semibold text-slate-700"
                                        >
                                            {locale === 'zh'
                                                ? '咨询编号或邮箱'
                                                : 'Kode Inquiry atau Email'}
                                        </Label>
                                        <div className="mt-2 flex flex-col gap-2.5 sm:flex-row">
                                            <div className="relative flex-1">
                                                <Search className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                                                <Input
                                                    id="lookup-inquiry"
                                                    value={lookupQuery}
                                                    onChange={(e) =>
                                                        setLookupQuery(
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder={
                                                        locale === 'zh'
                                                            ? '例如：INQ-20261204-XXXXX 或 nama@perusahaan.com'
                                                            : 'Contoh: INQ-20261204-XXXXX atau nama@perusahaan.com'
                                                    }
                                                    className="h-11 rounded-xl bg-white pr-9 pl-10"
                                                    required
                                                />
                                                {lookupQuery && (
                                                    <button
                                                        type="button"
                                                        aria-label="Hapus pencarian"
                                                        onClick={() =>
                                                            setLookupQuery('')
                                                        }
                                                        className="absolute top-1/2 right-2.5 flex size-6 -translate-y-1/2 cursor-pointer items-center justify-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                                                    >
                                                        <X className="size-3.5" />
                                                    </button>
                                                )}
                                            </div>
                                            <Button
                                                type="submit"
                                                disabled={
                                                    checkingStatus ||
                                                    lookupQuery.trim() === ''
                                                }
                                                className="h-11 shrink-0 rounded-xl bg-[#0547D4] px-5 font-semibold hover:bg-[#043bb2]"
                                            >
                                                {checkingStatus ? (
                                                    <Loader2 className="mr-2 size-4 animate-spin" />
                                                ) : (
                                                    <Search className="mr-2 size-4" />
                                                )}
                                                {locale === 'zh'
                                                    ? '查询状态'
                                                    : 'Cek Status'}
                                            </Button>
                                        </div>
                                        <p className="mt-2 text-[11px] text-slate-500">
                                            {locale === 'zh'
                                                ? '系统自动识别咨询编号或邮箱；为保护隐私，不公开展示联系电话及详细留言内容。'
                                                : 'Sistem otomatis mendeteksi Kode Inquiry maupun Email. Demi privasi, nomor telepon dan isi pesan tidak ditampilkan ke publik.'}
                                        </p>
                                    </form>

                                    {statusLookup?.error && (
                                        <div
                                            role="alert"
                                            className="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700"
                                        >
                                            <AlertCircle className="size-4 shrink-0" />
                                            <span>{statusLookup.error}</span>
                                        </div>
                                    )}

                                    {statusLookup && !statusLookup.error && (
                                        <div className="space-y-4">
                                            {statusLookup.items.length === 0 ? (
                                                <div className="rounded-2xl border border-slate-200 bg-slate-50/50 p-7 text-center">
                                                    <div className="mx-auto mb-3 flex size-10 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                                        <Search className="size-4" />
                                                    </div>
                                                    <p className="text-sm font-semibold text-slate-800">
                                                        {locale === 'zh'
                                                            ? '未找到匹配的咨询记录'
                                                            : 'Data inquiry tidak ditemukan'}
                                                    </p>
                                                    <p className="mt-1 text-xs text-slate-500">
                                                        {locale === 'zh'
                                                            ? `请检查您输入的${statusLookup.mode === 'email' ? '邮箱' : '咨询编号'} “${statusLookup.query}” 是否正确。`
                                                            : `Pastikan ${statusLookup.mode === 'email' ? 'email' : 'kode inquiry'} "${statusLookup.query}" sudah sesuai dengan data pengajuan.`}
                                                    </p>
                                                </div>
                                            ) : (
                                                statusLookup.items.map(
                                                    (item) => {
                                                        const meta =
                                                            getInquiryStatusMeta(
                                                                item.status,
                                                                locale,
                                                            );
                                                        const steps = [
                                                            {
                                                                id: 1,
                                                                label:
                                                                    locale ===
                                                                    'zh'
                                                                        ? '已提交'
                                                                        : 'Terkirim',
                                                            },
                                                            {
                                                                id: 2,
                                                                label:
                                                                    locale ===
                                                                    'zh'
                                                                        ? '处理中'
                                                                        : 'Diproses',
                                                            },
                                                            {
                                                                id: 3,
                                                                label:
                                                                    locale ===
                                                                    'zh'
                                                                        ? '已完成'
                                                                        : 'Selesai',
                                                            },
                                                        ];
                                                        const line1Done =
                                                            meta.stepIndex >= 2;
                                                        const line2Done =
                                                            meta.stepIndex >= 3;

                                                        return (
                                                            <div
                                                                key={
                                                                    item.kode_inquiry
                                                                }
                                                                className={`rounded-2xl border bg-white p-5 shadow-2xs ${meta.cardClass}`}
                                                            >
                                                                <div className="flex flex-wrap items-start justify-between gap-3">
                                                                    <div>
                                                                        <button
                                                                            type="button"
                                                                            onClick={() =>
                                                                                handleCopyCode(
                                                                                    item.kode_inquiry,
                                                                                )
                                                                            }
                                                                            className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-blue-50 px-2.5 py-1 font-mono text-xs font-semibold text-[#0547D4] transition-colors hover:bg-blue-100"
                                                                            title="Salin kode inquiry"
                                                                        >
                                                                            <span>
                                                                                {
                                                                                    item.kode_inquiry
                                                                                }
                                                                            </span>
                                                                            {copiedCode ===
                                                                            item.kode_inquiry ? (
                                                                                <Check className="size-3 text-emerald-600" />
                                                                            ) : (
                                                                                <Copy className="size-3 opacity-70" />
                                                                            )}
                                                                        </button>
                                                                        <h4 className="mt-2 font-heading text-base font-bold text-[#020617]">
                                                                            {getTopicLabel(
                                                                                item.topik,
                                                                            )}
                                                                        </h4>
                                                                        <p className="mt-0.5 text-xs text-slate-500">
                                                                            {item.perusahaan
                                                                                ? `${item.perusahaan} · `
                                                                                : ''}
                                                                            {item.created_at ??
                                                                                ''}
                                                                        </p>
                                                                    </div>
                                                                    <span
                                                                        className={`inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold ${meta.badgeClass}`}
                                                                    >
                                                                        {meta.isCompletedAll ? (
                                                                            <CheckCircle2 className="size-3.5" />
                                                                        ) : (
                                                                            <Clock className="size-3.5" />
                                                                        )}
                                                                        {
                                                                            meta.label
                                                                        }
                                                                    </span>
                                                                </div>

                                                                {/* 3-Step Connected Stepper */}
                                                                <div className="mt-5 border-t border-slate-100 pt-5">
                                                                    <div className="relative mx-auto max-w-md">
                                                                        <div
                                                                            aria-hidden="true"
                                                                            className="pointer-events-none absolute top-4 right-[16.666%] left-[16.666%] grid grid-cols-2"
                                                                        >
                                                                            <div
                                                                                className={`h-0.5 rounded-full transition-colors ${
                                                                                    line1Done
                                                                                        ? meta.isCompletedAll
                                                                                            ? 'bg-emerald-500'
                                                                                            : 'bg-[#0547D4]'
                                                                                        : 'bg-slate-200'
                                                                                }`}
                                                                            />
                                                                            <div
                                                                                className={`h-0.5 rounded-full transition-colors ${
                                                                                    line2Done
                                                                                        ? 'bg-emerald-500'
                                                                                        : 'bg-slate-200'
                                                                                }`}
                                                                            />
                                                                        </div>

                                                                        <div className="relative grid grid-cols-3 gap-2">
                                                                            {steps.map(
                                                                                (
                                                                                    step,
                                                                                ) => {
                                                                                    const isCurrent =
                                                                                        meta.stepIndex ===
                                                                                        step.id;
                                                                                    const isCompleted =
                                                                                        meta.stepIndex >
                                                                                            step.id ||
                                                                                        (step.id ===
                                                                                            3 &&
                                                                                            meta.isCompletedAll);

                                                                                    let circleClass =
                                                                                        'border border-slate-200 bg-white text-slate-400';
                                                                                    if (
                                                                                        meta.isCompletedAll
                                                                                    ) {
                                                                                        circleClass =
                                                                                            step.id ===
                                                                                            3
                                                                                                ? 'bg-emerald-600 text-white ring-4 ring-emerald-100'
                                                                                                : 'bg-emerald-600 text-white';
                                                                                    } else if (
                                                                                        isCompleted
                                                                                    ) {
                                                                                        circleClass =
                                                                                            'bg-[#0547D4] text-white';
                                                                                    } else if (
                                                                                        isCurrent
                                                                                    ) {
                                                                                        circleClass =
                                                                                            'bg-[#0547D4] text-white ring-4 ring-blue-100';
                                                                                    }

                                                                                    let labelClass =
                                                                                        'text-slate-400';
                                                                                    if (
                                                                                        meta.isCompletedAll
                                                                                    ) {
                                                                                        labelClass =
                                                                                            step.id ===
                                                                                            3
                                                                                                ? 'text-emerald-700'
                                                                                                : 'text-slate-700';
                                                                                    } else if (
                                                                                        isCurrent
                                                                                    ) {
                                                                                        labelClass =
                                                                                            'text-[#0547D4]';
                                                                                    } else if (
                                                                                        isCompleted
                                                                                    ) {
                                                                                        labelClass =
                                                                                            'text-slate-700';
                                                                                    }

                                                                                    return (
                                                                                        <div
                                                                                            key={
                                                                                                step.id
                                                                                            }
                                                                                            className="flex flex-col items-center text-center"
                                                                                        >
                                                                                            <div
                                                                                                className={`flex size-8 items-center justify-center rounded-full text-xs font-bold transition-all ${circleClass}`}
                                                                                            >
                                                                                                {isCompleted ? (
                                                                                                    <Check className="size-4" />
                                                                                                ) : (
                                                                                                    step.id
                                                                                                )}
                                                                                            </div>
                                                                                            <span
                                                                                                className={`mt-1.5 text-xs font-semibold ${labelClass}`}
                                                                                            >
                                                                                                {
                                                                                                    step.label
                                                                                                }
                                                                                            </span>
                                                                                        </div>
                                                                                    );
                                                                                },
                                                                            )}
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                {/* Status Callout */}
                                                                <div
                                                                    className={`mt-5 rounded-xl border p-3.5 ${meta.calloutClass}`}
                                                                >
                                                                    <div className="flex items-start gap-2.5">
                                                                        {meta.isCompletedAll ? (
                                                                            <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-600" />
                                                                        ) : (
                                                                            <Clock className="mt-0.5 size-4 shrink-0 text-[#0547D4]" />
                                                                        )}
                                                                        <div className="min-w-0 flex-1">
                                                                            <p className="text-xs font-bold">
                                                                                {
                                                                                    meta.calloutTitle
                                                                                }
                                                                            </p>
                                                                            <p className="mt-0.5 text-xs leading-relaxed opacity-85">
                                                                                {
                                                                                    meta.calloutDesc
                                                                                }
                                                                            </p>
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                {item.catatan_admin && (
                                                                    <div className="mt-3 rounded-xl border border-slate-200/80 bg-slate-50/80 p-3.5">
                                                                        <div className="flex items-start gap-2.5">
                                                                            <MessageSquareText className="mt-0.5 size-4 shrink-0 text-[#0547D4]" />
                                                                            <div>
                                                                                <p className="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                                                                    {locale ===
                                                                                    'zh'
                                                                                        ? '团队回复备注'
                                                                                        : 'Catatan Tim Donlim'}
                                                                                </p>
                                                                                <p className="mt-1 text-xs leading-relaxed text-slate-700">
                                                                                    {
                                                                                        item.catatan_admin
                                                                                    }
                                                                                </p>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                )}
                                                            </div>
                                                        );
                                                    },
                                                )
                                            )}
                                        </div>
                                    )}
                                </motion.div>
                            ) : submitted ? (
                                <motion.div
                                    key="inquiry-success"
                                    role="status"
                                    aria-live="polite"
                                    initial={{ opacity: 0, y: 12 }}
                                    animate={{ opacity: 1, y: 0 }}
                                    exit={{ opacity: 0, y: -8 }}
                                    transition={{
                                        duration: 0.35,
                                        ease: INDUSTRIAL_EASE,
                                    }}
                                    className="mt-6 rounded-2xl border border-emerald-200 bg-emerald-50/75 p-6 sm:p-7"
                                >
                                    <div className="flex items-start gap-3.5">
                                        <CheckCircle2
                                            className="mt-0.5 size-6 shrink-0 text-[#047857]"
                                            aria-hidden="true"
                                        />
                                        <div className="min-w-0 flex-1">
                                            <h4 className="font-heading text-lg font-semibold text-[#020617]">
                                                {t.contact.successTitle}
                                            </h4>
                                            <p className="mt-1.5 text-sm leading-relaxed text-slate-700">
                                                {t.contact.successMessage}
                                            </p>

                                            {successFlash &&
                                                successFlash.kode_inquiry !==
                                                    '-' && (
                                                    <div className="mt-4 flex flex-wrap items-center gap-2">
                                                        <span className="text-xs font-semibold text-emerald-900">
                                                            {locale === 'zh'
                                                                ? '咨询编号：'
                                                                : 'Kode Inquiry:'}
                                                        </span>
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                handleCopyCode(
                                                                    successFlash.kode_inquiry,
                                                                )
                                                            }
                                                            className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-emerald-300/90 bg-white px-2.5 py-1 font-mono text-xs font-bold text-emerald-800 shadow-2xs transition-colors hover:bg-emerald-100/70"
                                                            title={
                                                                locale === 'zh'
                                                                    ? '复制咨询编号'
                                                                    : 'Salin kode inquiry'
                                                            }
                                                        >
                                                            <span>
                                                                {
                                                                    successFlash.kode_inquiry
                                                                }
                                                            </span>
                                                            {copiedCode ===
                                                            successFlash.kode_inquiry ? (
                                                                <span className="inline-flex items-center gap-1 font-sans text-[11px] font-semibold text-emerald-600">
                                                                    <Check className="size-3.5" />
                                                                    {locale ===
                                                                    'zh'
                                                                        ? '已复制'
                                                                        : 'Tersalin'}
                                                                </span>
                                                            ) : (
                                                                <span className="inline-flex items-center gap-1 font-sans text-[11px] font-medium text-emerald-700/80">
                                                                    <Copy className="size-3.5" />
                                                                    {locale ===
                                                                    'zh'
                                                                        ? '复制'
                                                                        : 'Salin'}
                                                                </span>
                                                            )}
                                                        </button>
                                                    </div>
                                                )}

                                            <p className="mt-2.5 text-xs leading-relaxed text-emerald-800/90">
                                                {locale === 'zh'
                                                    ? '您可随时在“查询咨询进度”标签页使用以上咨询编号或提交时的邮箱查询处理进度。'
                                                    : 'Pengajuan ini dapat dicek kapan saja melalui tab Cek Status Inquiry menggunakan Kode Inquiry di atas atau Email yang didaftarkan.'}
                                            </p>

                                            <dl className="mt-4 grid gap-2 rounded-xl border border-emerald-200/80 bg-white p-4 text-xs sm:grid-cols-2">
                                                <div>
                                                    <dt className="font-mono text-slate-500 uppercase">
                                                        {t.contact.fields.name}
                                                    </dt>
                                                    <dd className="mt-0.5 font-semibold text-[#0F172A]">
                                                        {successFlash?.nama ??
                                                            form.data.nama}
                                                    </dd>
                                                </div>
                                                <div>
                                                    <dt className="font-mono text-slate-500 uppercase">
                                                        {t.contact.fields.topic}
                                                    </dt>
                                                    <dd className="mt-0.5 font-semibold text-[#0547D4]">
                                                        {selectedTopicLabel}
                                                    </dd>
                                                </div>
                                            </dl>

                                            <div className="mt-5 flex flex-wrap items-center gap-2.5">
                                                {successFlash &&
                                                    successFlash.kode_inquiry !==
                                                        '-' && (
                                                        <Button
                                                            type="button"
                                                            size="default"
                                                            onClick={() =>
                                                                void runStatusLookup(
                                                                    successFlash.kode_inquiry,
                                                                )
                                                            }
                                                            className="bg-[#0547D4] hover:bg-[#043bb2]"
                                                        >
                                                            <Search className="mr-1.5 size-4" />
                                                            {locale === 'zh'
                                                                ? '查看进度'
                                                                : 'Cek Status'}
                                                        </Button>
                                                    )}
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="default"
                                                    onClick={handleReset}
                                                >
                                                    {t.contact.successReset}
                                                </Button>
                                            </div>
                                        </div>
                                    </div>
                                </motion.div>
                            ) : (
                                <motion.form
                                    key="inquiry-form"
                                    initial={{ opacity: 0 }}
                                    animate={{ opacity: 1 }}
                                    exit={{ opacity: 0 }}
                                    transition={{ duration: 0.25 }}
                                    onSubmit={handleSubmit}
                                    noValidate
                                    className="mt-7 space-y-5"
                                >
                                    {apiError && (
                                        <div
                                            role="alert"
                                            className="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs font-medium text-red-700"
                                        >
                                            <AlertCircle className="size-4 shrink-0" />
                                            <span>{apiError}</span>
                                        </div>
                                    )}

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <div className="space-y-2">
                                            <Label
                                                htmlFor="inquiry-name"
                                                className="text-sm font-medium text-[#0F172A]"
                                            >
                                                {t.contact.fields.name}{' '}
                                                <span className="text-destructive">
                                                    *
                                                </span>
                                            </Label>
                                            <Input
                                                id="inquiry-name"
                                                name="name"
                                                type="text"
                                                autoComplete="name"
                                                required
                                                value={form.data.nama}
                                                onChange={(e) => {
                                                    form.setData(
                                                        'nama',
                                                        e.target.value,
                                                    );
                                                    if (errors.name) {
                                                        setErrors((prev) => ({
                                                            ...prev,
                                                            name: undefined,
                                                        }));
                                                    }
                                                }}
                                                placeholder={
                                                    t.contact.fields
                                                        .namePlaceholder
                                                }
                                                aria-invalid={Boolean(
                                                    nameError,
                                                )}
                                                aria-describedby={
                                                    nameError
                                                        ? 'inquiry-name-error'
                                                        : undefined
                                                }
                                                className="h-11 rounded-lg border-slate-300 bg-white px-3.5 text-sm text-[#020617] placeholder:text-slate-400"
                                            />
                                            {nameError && (
                                                <p
                                                    id="inquiry-name-error"
                                                    role="alert"
                                                    className="text-xs font-medium text-destructive"
                                                >
                                                    {nameError}
                                                </p>
                                            )}
                                        </div>

                                        <div className="space-y-2">
                                            <Label
                                                htmlFor="inquiry-company"
                                                className="text-sm font-medium text-[#0F172A]"
                                            >
                                                {t.contact.fields.company}
                                            </Label>
                                            <Input
                                                id="inquiry-company"
                                                name="company"
                                                type="text"
                                                autoComplete="organization"
                                                value={form.data.perusahaan}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'perusahaan',
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder={
                                                    t.contact.fields
                                                        .companyPlaceholder
                                                }
                                                className="h-11 rounded-lg border-slate-300 bg-white px-3.5 text-sm text-[#020617] placeholder:text-slate-400"
                                            />
                                        </div>
                                    </div>

                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <div className="space-y-2">
                                            <Label
                                                htmlFor="inquiry-email"
                                                className="text-sm font-medium text-[#0F172A]"
                                            >
                                                {t.contact.fields.email}{' '}
                                                <span className="text-destructive">
                                                    *
                                                </span>
                                            </Label>
                                            <Input
                                                id="inquiry-email"
                                                name="email"
                                                type="email"
                                                autoComplete="email"
                                                required
                                                value={form.data.email}
                                                onChange={(e) => {
                                                    form.setData(
                                                        'email',
                                                        e.target.value,
                                                    );
                                                    if (errors.email) {
                                                        setErrors((prev) => ({
                                                            ...prev,
                                                            email: undefined,
                                                        }));
                                                    }
                                                }}
                                                placeholder={
                                                    t.contact.fields
                                                        .emailPlaceholder
                                                }
                                                aria-invalid={Boolean(
                                                    emailError,
                                                )}
                                                aria-describedby={
                                                    emailError
                                                        ? 'inquiry-email-error'
                                                        : undefined
                                                }
                                                className="h-11 rounded-lg border-slate-300 bg-white px-3.5 text-sm text-[#020617] placeholder:text-slate-400"
                                            />
                                            {emailError && (
                                                <p
                                                    id="inquiry-email-error"
                                                    role="alert"
                                                    className="text-xs font-medium text-destructive"
                                                >
                                                    {emailError}
                                                </p>
                                            )}
                                        </div>

                                        <div className="space-y-2">
                                            <Label
                                                htmlFor="inquiry-phone"
                                                className="text-sm font-medium text-[#0F172A]"
                                            >
                                                {t.contact.fields.phone}
                                            </Label>
                                            <Input
                                                id="inquiry-phone"
                                                name="phone"
                                                type="tel"
                                                autoComplete="tel"
                                                value={form.data.telepon}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'telepon',
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder={
                                                    t.contact.fields
                                                        .phonePlaceholder
                                                }
                                                className="h-11 rounded-lg border-slate-300 bg-white px-3.5 text-sm text-[#020617] placeholder:text-slate-400"
                                            />
                                        </div>
                                    </div>

                                    <div className="space-y-2">
                                        <Label
                                            htmlFor="inquiry-topic"
                                            className="text-sm font-medium text-[#0F172A]"
                                        >
                                            {t.contact.fields.topic}
                                        </Label>
                                        <select
                                            id="inquiry-topic"
                                            name="topic"
                                            value={selectedTopic}
                                            onChange={(e) =>
                                                onTopicChange(e.target.value)
                                            }
                                            className="flex h-11 w-full cursor-pointer rounded-lg border border-slate-300 bg-white px-3.5 text-sm text-[#020617] transition-colors outline-none focus-visible:border-[#0547D4] focus-visible:ring-3 focus-visible:ring-[#0547D4]/20"
                                        >
                                            {t.contact.fields.topics.map(
                                                (topic) => (
                                                    <option
                                                        key={topic.value}
                                                        value={topic.value}
                                                    >
                                                        {topic.label}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                    </div>

                                    <div className="space-y-2">
                                        <Label
                                            htmlFor="inquiry-message"
                                            className="text-sm font-medium text-[#0F172A]"
                                        >
                                            {t.contact.fields.message}{' '}
                                            <span className="text-destructive">
                                                *
                                            </span>
                                        </Label>
                                        <Textarea
                                            id="inquiry-message"
                                            name="message"
                                            rows={5}
                                            required
                                            value={form.data.pesan}
                                            onChange={(e) => {
                                                form.setData(
                                                    'pesan',
                                                    e.target.value,
                                                );
                                                if (errors.message) {
                                                    setErrors((prev) => ({
                                                        ...prev,
                                                        message: undefined,
                                                    }));
                                                }
                                            }}
                                            placeholder={
                                                t.contact.fields
                                                    .messagePlaceholder
                                            }
                                            aria-invalid={Boolean(messageError)}
                                            aria-describedby={
                                                messageError
                                                    ? 'inquiry-message-error'
                                                    : undefined
                                            }
                                            className="min-h-28 rounded-lg border-slate-300 bg-white p-3.5 text-sm text-[#020617] placeholder:text-slate-400"
                                        />
                                        {messageError && (
                                            <p
                                                id="inquiry-message-error"
                                                role="alert"
                                                className="text-xs font-medium text-destructive"
                                            >
                                                {messageError}
                                            </p>
                                        )}
                                    </div>

                                    <div className="pt-2">
                                        <Button
                                            type="submit"
                                            variant="default"
                                            size="xl"
                                            disabled={form.processing}
                                            className="w-full sm:w-auto"
                                        >
                                            {form.processing ? (
                                                <Loader2
                                                    className="size-4 animate-spin"
                                                    aria-hidden="true"
                                                />
                                            ) : (
                                                <Send
                                                    className="size-4"
                                                    aria-hidden="true"
                                                />
                                            )}
                                            {t.contact.fields.submit}
                                        </Button>
                                    </div>
                                </motion.form>
                            )}
                        </AnimatePresence>
                    </Reveal>
                </div>
            </div>
        </section>
    );
}
