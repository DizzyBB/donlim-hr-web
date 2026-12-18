import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    Check,
    CheckCircle2,
    Clock,
    Copy,
    FileCheck2,
    FileText,
    FileUp,
    GraduationCap,
    Loader2,
    MessageSquareText,
    Search,
    Send,
    X,
    XCircle,
} from 'lucide-react';
import * as React from 'react';
import { useLanguage } from '@/components/language-provider';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { PublicLayout } from '@/layouts/public-layout';

interface CampusPartner {
    name: string;
    zhName: string;
    logo: string;
}

const CAMPUS_PARTNERS: CampusPartner[] = [
    {
        name: 'Universitas Brawijaya',
        zhName: '布拉维加亚大学 (Universitas Brawijaya)',
        logo: '/image/kampus/ub.svg',
    },
    {
        name: 'Universitas Jenderal Soedirman',
        zhName: '苏迪尔曼将军大学 (Universitas Jenderal Soedirman)',
        logo: '/image/kampus/unsoed.png',
    },
    {
        name: 'Universitas Padjadjaran',
        zhName: '巴查查兰大学 (Universitas Padjadjaran)',
        logo: '/image/kampus/unpad.png',
    },
    {
        name: 'STBA Pontianak',
        zhName: '坤甸外语高等学院 (STBA Pontianak)',
        logo: '/image/kampus/stba-pontianak.png',
    },
    {
        name: 'Universitas Sebelas Maret (UNS)',
        zhName: '三一一大学 (Universitas Sebelas Maret)',
        logo: '/image/kampus/uns.png',
    },
    {
        name: 'Universitas An Nuur',
        zhName: '安努尔大学 (Universitas An Nuur)',
        logo: '/image/kampus/UNAN.png',
    },
];

const PROGRAM_OPTIONS = [
    {
        value: 'magang_pkl',
        id: 'Program Magang / PKL',
        zh: '实习 / 实践项目',
    },
    {
        value: 'campus_hiring',
        id: 'Campus Hiring / Rekrutmen',
        zh: '校园招聘',
    },
    {
        value: 'pelatihan_seminar',
        id: 'Pelatihan / Kuliah Tamu / Seminar',
        zh: '培训 / 客座讲座 / 研讨会',
    },
    {
        value: 'riset_kolaborasi',
        id: 'Riset & Kolaborasi Industri',
        zh: '科研与产业合作',
    },
    {
        value: 'mandarin_talent',
        id: 'Kolaborasi Talenta Bahasa Mandarin',
        zh: '中文人才合作',
    },
    {
        value: 'lainnya',
        id: 'Lainnya',
        zh: '其他合作',
    },
] as const;

function formatFileSize(bytes: number): string {
    if (bytes >= 1024 * 1024) {
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    }
    return `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

interface ProposalStatusItem {
    kode_proposal: string;
    nama_kampus: string;
    jenis_program: string;
    status: string;
    catatan_hr: string | null;
    has_proposal_file: boolean;
    created_at: string | null;
    updated_at: string | null;
}

interface ProposalStatusLookup {
    query: string;
    mode: 'kode' | 'email';
    items: ProposalStatusItem[];
    error: string | null;
}

function getProgramLabel(value: string, locale: 'id' | 'zh'): string {
    const found = PROGRAM_OPTIONS.find((opt) => opt.value === value);
    return found ? found[locale] : value;
}

function getStatusMeta(status: string, locale: 'id' | 'zh') {
    switch (status) {
        case 'disetujui':
            return {
                label: locale === 'zh' ? '已批准' : 'Disetujui',
                badgeClass: 'border-emerald-200 bg-emerald-50 text-emerald-700',
                cardClass: 'border-emerald-200/90',
                calloutClass:
                    'border-emerald-200/80 bg-emerald-50/70 text-emerald-950',
                calloutTitle:
                    locale === 'zh'
                        ? '合作提案已获批准'
                        : 'Proposal Kemitraan Disetujui',
                calloutDesc:
                    locale === 'zh'
                        ? '感谢您的合作意向。我们的 HR 团队将尽快联系贵校负责人（PIC）沟通后续安排与合作细节。'
                        : 'Selamat! Proposal kerja sama institusi Anda telah disetujui. Tim HR PT Donlim akan segera menghubungi PIC kampus untuk koordinasi jadwal dan tindak lanjut.',
                stepIndex: 3,
                isRejected: false,
                isApproved: true,
            };
        case 'ditolak':
            return {
                label: locale === 'zh' ? '未通过' : 'Ditolak',
                badgeClass: 'border-rose-200 bg-rose-50 text-rose-700',
                cardClass: 'border-rose-200/90',
                calloutClass: 'border-rose-200/80 bg-rose-50/70 text-rose-950',
                calloutTitle:
                    locale === 'zh'
                        ? '合作提案暂未通过'
                        : 'Proposal Belum Dapat Disetujui',
                calloutDesc:
                    locale === 'zh'
                        ? '非常感谢贵校的提案。目前该计划暂未匹配本期合作需求，欢迎您在下一周期再次提交或调整合作方案。'
                        : 'Terima kasih atas pengajuan kerja sama dari institusi Anda. Saat ini proposal belum dapat kami setujui untuk periode berjalan; Anda dapat mengajukan kembali pada periode berikutnya.',
                stepIndex: 3,
                isRejected: true,
                isApproved: false,
            };
        case 'direview':
            return {
                label: locale === 'zh' ? '审核中' : 'Sedang Direview',
                badgeClass: 'border-blue-200 bg-blue-50 text-[#0547D4]',
                cardClass: 'border-blue-200/80',
                calloutClass: 'border-blue-200/80 bg-blue-50/60 text-slate-800',
                calloutTitle:
                    locale === 'zh'
                        ? 'HR 团队正在评估提案'
                        : 'Proposal Sedang Ditinjau Tim HR',
                calloutDesc:
                    locale === 'zh'
                        ? '我们的 HR 团队正在审阅贵校的合作计划，审核完成后状态将在此页自动更新。'
                        : 'Tim HR sedang meninjau rencana program dan kesesuaian jadwal operasional. Status akan diperbarui secara berkala di halaman ini.',
                stepIndex: 2,
                isRejected: false,
                isApproved: false,
            };
        default:
            return {
                label: locale === 'zh' ? '待审核' : 'Menunggu Review',
                badgeClass: 'border-amber-200 bg-amber-50 text-amber-700',
                cardClass: 'border-slate-200',
                calloutClass:
                    'border-amber-200/80 bg-amber-50/60 text-amber-950',
                calloutTitle:
                    locale === 'zh'
                        ? '提案已送达，等待审核'
                        : 'Proposal Terkirim & Menunggu Review',
                calloutDesc:
                    locale === 'zh'
                        ? '您的提案已进入系统队列，HR 团队将按顺序进行初审。'
                        : 'Proposal Anda telah masuk ke antrean sistem dan akan segera ditinjau oleh tim HR PT Donlim.',
                stepIndex: 1,
                isRejected: false,
                isApproved: false,
            };
    }
}

function KemitraanKampusContent() {
    const { locale } = useLanguage();
    const page = usePage<{
        statusLookup?: ProposalStatusLookup | null;
        flash?: {
            proposal_kemitraan_success?: {
                kode_proposal: string;
                nama_kampus: string;
                jenis_program: string;
                submitted_at: string;
            } | null;
        };
    }>();

    const statusLookup = page.props.statusLookup ?? null;
    const [activeTab, setActiveTab] = React.useState<'submit' | 'status'>(
        statusLookup ? 'status' : 'submit',
    );
    const [lookupQuery, setLookupQuery] = React.useState(
        statusLookup?.query ?? '',
    );
    const [checkingStatus, setCheckingStatus] = React.useState(false);
    const [copiedCode, setCopiedCode] = React.useState<string | null>(null);

    React.useEffect(() => {
        if (statusLookup) {
            setActiveTab('status');
            setLookupQuery(statusLookup.query);
        }
    }, [statusLookup]);

    const runStatusLookup = (q: string) => {
        const trimmed = q.trim();
        if (!trimmed) {
            return;
        }
        setActiveTab('status');
        setLookupQuery(trimmed);
        router.get(
            '/kemitraan-kampus',
            { q: trimmed },
            {
                preserveState: true,
                preserveScroll: true,
                onStart: () => setCheckingStatus(true),
                onFinish: () => setCheckingStatus(false),
            },
        );
    };

    const handleLookupSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        runStatusLookup(lookupQuery);
    };

    const handleCopyCode = (code: string) => {
        navigator.clipboard?.writeText(code).catch(() => {});
        setCopiedCode(code);
        window.setTimeout(() => {
            setCopiedCode((prev) => (prev === code ? null : prev));
        }, 1800);
    };

    const form = useForm<{
        nama_kampus: string;
        nama_pic: string;
        posisi_pic: string;
        email: string;
        no_hp: string;
        jenis_program: string;
        deskripsi_program: string;
        proposal_file: File | null;
    }>({
        nama_kampus: '',
        nama_pic: '',
        posisi_pic: '',
        email: '',
        no_hp: '',
        jenis_program: 'magang_pkl',
        deskripsi_program: '',
        proposal_file: null,
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/kemitraan-kampus/proposal', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
            },
        });
    };

    const successData = page.props.flash?.proposal_kemitraan_success ?? null;
    const apiError = (form.errors as Record<string, string | undefined>).api;
    const fileTooLarge =
        form.data.proposal_file !== null &&
        form.data.proposal_file.size > 5 * 1024 * 1024;

    return (
        <div className="bg-white">
            {/* Hero Section */}
            <section className="mx-auto max-w-5xl px-4 pt-14 pb-12 sm:px-6 sm:pt-16 sm:pb-14">
                <div className="mb-4 flex items-center gap-2.5">
                    <span
                        className="h-0.5 w-5 rounded-full bg-amber-500"
                        aria-hidden="true"
                    />
                    <span className="text-xs font-semibold tracking-[0.14em] text-[#0547D4] uppercase">
                        {locale === 'zh' ? '校企合作' : 'KEMITRAAN KAMPUS'}
                    </span>
                </div>

                <h1 className="font-heading text-3xl font-bold tracking-tight text-[#0B2545] sm:text-4xl">
                    {locale === 'zh'
                        ? '教育与产业协作'
                        : 'Kolaborasi pendidikan dan industri'}
                </h1>

                <p className="mt-4 max-w-2xl text-base leading-relaxed text-slate-500">
                    {locale === 'zh'
                        ? '涵盖实习、实践、校园招聘、人才选拔、能力培养以及专业中文沟通等多元化合作项目。'
                        : 'Program magang, PKL, campus hiring, rekrutmen, pengembangan kompetensi, dan komunikasi profesional Mandarin.'}
                </p>
            </section>

            {/* Hairline Divider */}
            <div className="border-t border-slate-200/80" />

            {/* Jejaring Kampus Section */}
            <section className="mx-auto max-w-5xl px-4 py-12 sm:px-6 sm:py-16">
                <h2 className="font-heading text-2xl font-bold tracking-tight text-[#0B2545] sm:text-[28px]">
                    {locale === 'zh' ? '合作院校网络' : 'Jejaring kampus'}
                </h2>

                <ul className="mt-8 grid grid-cols-1 gap-x-12 sm:grid-cols-2">
                    {CAMPUS_PARTNERS.map((campus) => (
                        <li
                            key={campus.name}
                            className="flex items-center gap-4 border-b border-slate-200/80 py-5 transition-colors hover:border-slate-300"
                        >
                            <div className="flex size-12 shrink-0 items-center justify-center rounded-xl border border-slate-100 bg-white p-1.5 shadow-2xs">
                                <img
                                    src={campus.logo}
                                    alt={`Logo ${campus.name}`}
                                    loading="lazy"
                                    className="max-h-full max-w-full object-contain"
                                />
                            </div>
                            <span className="text-[15px] font-medium text-[#0B2545]">
                                {locale === 'zh' ? campus.zhName : campus.name}
                            </span>
                        </li>
                    ))}
                </ul>
            </section>

            {/* Hairline Divider */}
            <div className="border-t border-slate-200/80" />

            {/* Campus Partnership Proposal Form */}
            <section
                id="proposal-kemitraan"
                className="bg-[#F8FAFC] py-14 sm:py-18"
            >
                <div className="mx-auto max-w-3xl px-4 sm:px-6">
                    <div className="mb-6">
                        <div className="mb-3 inline-flex items-center gap-2 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-[#0547D4]">
                            <GraduationCap className="size-3.5" />
                            <span>
                                {locale === 'zh'
                                    ? '校园合作中心'
                                    : 'PORTAL KEMITRAAN KAMPUS'}
                            </span>
                        </div>
                        <h2 className="font-heading text-2xl font-bold tracking-tight text-[#0B2545] sm:text-3xl">
                            {activeTab === 'submit'
                                ? locale === 'zh'
                                    ? '申请成为校园合作伙伴'
                                    : 'Ajukan Proposal Kemitraan Kampus'
                                : locale === 'zh'
                                  ? '查询合作提案进度'
                                  : 'Cek Status Proposal Kemitraan'}
                        </h2>
                        <p className="mt-2 text-sm leading-relaxed text-slate-600">
                            {activeTab === 'submit'
                                ? locale === 'zh'
                                    ? '填写院校及负责人信息并上传合作提案，我们的 HR 团队将尽快审核并与您联系。'
                                    : 'Lengkapi informasi institusi dan unggah dokumen proposal kerja sama. Tim HR PT Donlim akan meninjau dan menghubungi PIC kampus Anda.'
                                : locale === 'zh'
                                  ? '输入提案编号 (KMP-...) 或提交时使用的官方邮箱，即可实时查看审核进度与 HR 备注。'
                                  : 'Masukkan Kode Proposal (KMP-...) atau Email resmi kampus yang digunakan saat pengajuan untuk memantau progres review secara real-time.'}
                        </p>

                        {/* Tab Switcher */}
                        <div
                            role="tablist"
                            className="mt-5 inline-grid w-full grid-cols-2 rounded-xl border border-slate-200 bg-white p-1 shadow-2xs sm:w-auto sm:min-w-[380px]"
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
                                        ? '提交合作提案'
                                        : 'Ajukan Proposal'}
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
                                        ? '查询提案进度'
                                        : 'Cek Status Proposal'}
                                </span>
                            </button>
                        </div>
                    </div>

                    {activeTab === 'submit' && successData && (
                        <div className="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50/80 p-5 shadow-2xs">
                            <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div className="flex items-start gap-3">
                                    <CheckCircle2 className="mt-0.5 size-5 shrink-0 text-emerald-600" />
                                    <div className="space-y-2 text-sm text-emerald-950">
                                        <div>
                                            <p className="font-semibold">
                                                {locale === 'zh'
                                                    ? '合作提案已成功提交！'
                                                    : 'Proposal kemitraan berhasil dikirim!'}
                                            </p>
                                            <p className="mt-0.5 text-xs text-emerald-800">
                                                {locale === 'zh'
                                                    ? `院校：${successData.nama_kampus} · ${successData.submitted_at}`
                                                    : `Institusi: ${successData.nama_kampus} · ${successData.submitted_at}`}
                                            </p>
                                        </div>

                                        {successData.kode_proposal !== '-' && (
                                            <div className="flex flex-wrap items-center gap-2">
                                                <span className="text-xs font-medium text-emerald-900">
                                                    {locale === 'zh'
                                                        ? '提案编号：'
                                                        : 'Kode Proposal:'}
                                                </span>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        handleCopyCode(
                                                            successData.kode_proposal,
                                                        )
                                                    }
                                                    className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-emerald-300/90 bg-white px-2.5 py-1 font-mono text-xs font-bold text-emerald-800 shadow-2xs transition-colors hover:bg-emerald-100/70"
                                                    title={
                                                        locale === 'zh'
                                                            ? '复制提案编号'
                                                            : 'Salin kode proposal'
                                                    }
                                                >
                                                    <span>
                                                        {
                                                            successData.kode_proposal
                                                        }
                                                    </span>
                                                    {copiedCode ===
                                                    successData.kode_proposal ? (
                                                        <span className="inline-flex items-center gap-1 font-sans text-[11px] font-semibold text-emerald-600">
                                                            <Check className="size-3.5" />
                                                            {locale === 'zh'
                                                                ? '已复制'
                                                                : 'Tersalin'}
                                                        </span>
                                                    ) : (
                                                        <span className="inline-flex items-center gap-1 font-sans text-[11px] font-medium text-emerald-700/80">
                                                            <Copy className="size-3.5" />
                                                            {locale === 'zh'
                                                                ? '复制'
                                                                : 'Salin'}
                                                        </span>
                                                    )}
                                                </button>
                                            </div>
                                        )}

                                        <p className="text-xs leading-relaxed text-emerald-800/90">
                                            {locale === 'zh'
                                                ? '您可随时在“查询提案进度”标签页使用以上提案编号或提交时的官方邮箱查询审核状态。'
                                                : 'Pengajuan ini dapat dicek kapan saja melalui tab Cek Status Proposal menggunakan Kode Proposal di atas atau Email resmi yang didaftarkan.'}
                                        </p>
                                    </div>
                                </div>
                                {successData.kode_proposal !== '-' && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            runStatusLookup(
                                                successData.kode_proposal,
                                            )
                                        }
                                        className="shrink-0 rounded-lg border-emerald-300 bg-white text-xs font-semibold text-emerald-800 hover:bg-emerald-50"
                                    >
                                        <Search className="mr-1.5 size-3.5" />
                                        {locale === 'zh'
                                            ? '查看进度'
                                            : 'Cek Status'}
                                    </Button>
                                )}
                            </div>
                        </div>
                    )}

                    {activeTab === 'submit' ? (
                        <form
                            onSubmit={handleSubmit}
                            className="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8"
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

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="sm:col-span-2">
                                    <Label
                                        htmlFor="prop-kampus"
                                        className="text-xs font-semibold text-slate-700"
                                    >
                                        {locale === 'zh'
                                            ? '院校 / 机构名称'
                                            : 'Nama Universitas / Kampus / Sekolah'}{' '}
                                        <span className="text-red-500">*</span>
                                    </Label>
                                    <Input
                                        id="prop-kampus"
                                        value={form.data.nama_kampus}
                                        onChange={(e) =>
                                            form.setData(
                                                'nama_kampus',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Contoh: Universitas Diponegoro / SMK Negeri 1 Demak"
                                        className="mt-1.5 h-10 rounded-xl"
                                        required
                                    />
                                    {form.errors.nama_kampus && (
                                        <p className="mt-1 text-xs text-red-600">
                                            {form.errors.nama_kampus}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <Label
                                        htmlFor="prop-pic"
                                        className="text-xs font-semibold text-slate-700"
                                    >
                                        {locale === 'zh'
                                            ? '负责人姓名 (PIC)'
                                            : 'Nama PIC / Penanggung Jawab'}{' '}
                                        <span className="text-red-500">*</span>
                                    </Label>
                                    <Input
                                        id="prop-pic"
                                        value={form.data.nama_pic}
                                        onChange={(e) =>
                                            form.setData(
                                                'nama_pic',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Nama lengkap PIC"
                                        className="mt-1.5 h-10 rounded-xl"
                                        required
                                    />
                                    {form.errors.nama_pic && (
                                        <p className="mt-1 text-xs text-red-600">
                                            {form.errors.nama_pic}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <Label
                                        htmlFor="prop-posisi"
                                        className="text-xs font-semibold text-slate-700"
                                    >
                                        {locale === 'zh'
                                            ? '职务 (选填)'
                                            : 'Posisi PIC (Opsional)'}
                                    </Label>
                                    <Input
                                        id="prop-posisi"
                                        value={form.data.posisi_pic}
                                        onChange={(e) =>
                                            form.setData(
                                                'posisi_pic',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Contoh: Kepala Pusat Karier / Humas"
                                        className="mt-1.5 h-10 rounded-xl"
                                    />
                                </div>

                                <div>
                                    <Label
                                        htmlFor="prop-email"
                                        className="text-xs font-semibold text-slate-700"
                                    >
                                        {locale === 'zh'
                                            ? '官方邮箱'
                                            : 'Email Resmi'}{' '}
                                        <span className="text-red-500">*</span>
                                    </Label>
                                    <Input
                                        id="prop-email"
                                        type="email"
                                        value={form.data.email}
                                        onChange={(e) =>
                                            form.setData(
                                                'email',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="kerjasama@kampus.ac.id"
                                        className="mt-1.5 h-10 rounded-xl"
                                        required
                                    />
                                    {form.errors.email && (
                                        <p className="mt-1 text-xs text-red-600">
                                            {form.errors.email}
                                        </p>
                                    )}
                                </div>

                                <div>
                                    <Label
                                        htmlFor="prop-hp"
                                        className="text-xs font-semibold text-slate-700"
                                    >
                                        {locale === 'zh'
                                            ? '联系电话 / WhatsApp'
                                            : 'No. HP / WhatsApp PIC'}{' '}
                                        <span className="text-red-500">*</span>
                                    </Label>
                                    <Input
                                        id="prop-hp"
                                        type="tel"
                                        value={form.data.no_hp}
                                        onChange={(e) =>
                                            form.setData(
                                                'no_hp',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="08xxxxxxxxxx"
                                        className="mt-1.5 h-10 rounded-xl"
                                        required
                                    />
                                    {form.errors.no_hp && (
                                        <p className="mt-1 text-xs text-red-600">
                                            {form.errors.no_hp}
                                        </p>
                                    )}
                                </div>

                                <div className="sm:col-span-2">
                                    <Label
                                        htmlFor="prop-program"
                                        className="text-xs font-semibold text-slate-700"
                                    >
                                        {locale === 'zh'
                                            ? '合作项目类型'
                                            : 'Jenis Program Kemitraan'}{' '}
                                        <span className="text-red-500">*</span>
                                    </Label>
                                    <select
                                        id="prop-program"
                                        value={form.data.jenis_program}
                                        onChange={(e) =>
                                            form.setData(
                                                'jenis_program',
                                                e.target.value,
                                            )
                                        }
                                        className="mt-1.5 flex h-10 w-full cursor-pointer rounded-xl border border-slate-200 bg-white px-3.5 text-sm text-slate-900 outline-none focus:border-[#0547D4]"
                                    >
                                        {PROGRAM_OPTIONS.map((opt) => (
                                            <option
                                                key={opt.value}
                                                value={opt.value}
                                            >
                                                {opt[locale]}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div className="sm:col-span-2">
                                    <Label
                                        htmlFor="prop-desc"
                                        className="text-xs font-semibold text-slate-700"
                                    >
                                        {locale === 'zh'
                                            ? '合作计划说明'
                                            : 'Deskripsi Rencana Kerja Sama'}{' '}
                                        <span className="text-red-500">*</span>
                                    </Label>
                                    <Textarea
                                        id="prop-desc"
                                        rows={4}
                                        value={form.data.deskripsi_program}
                                        onChange={(e) =>
                                            form.setData(
                                                'deskripsi_program',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Jelaskan rencana program, estimasi jumlah mahasiswa/peserta, periode pelaksanaan, dan kebutuhan kolaborasi..."
                                        className="mt-1.5 rounded-xl"
                                        required
                                    />
                                    {form.errors.deskripsi_program && (
                                        <p className="mt-1 text-xs text-red-600">
                                            {form.errors.deskripsi_program}
                                        </p>
                                    )}
                                </div>

                                <div className="sm:col-span-2">
                                    <Label
                                        htmlFor="prop-file"
                                        className="text-xs font-semibold text-slate-700"
                                    >
                                        {locale === 'zh'
                                            ? '上传合作提案文件 (PDF / DOCX, 最大 5 MB, 选填)'
                                            : 'Dokumen Proposal / MoU Draft (PDF / DOCX, maks. 5 MB, Opsional)'}
                                    </Label>
                                    <input
                                        id="prop-file"
                                        type="file"
                                        accept=".pdf,.doc,.docx"
                                        onChange={(e) =>
                                            form.setData(
                                                'proposal_file',
                                                e.target.files?.[0] ?? null,
                                            )
                                        }
                                        className="sr-only"
                                    />
                                    <div className="mt-1.5">
                                        {form.data.proposal_file ? (
                                            <div
                                                className={`flex items-center justify-between gap-3 rounded-xl border p-3 ${
                                                    fileTooLarge
                                                        ? 'border-red-200 bg-red-50/70'
                                                        : 'border-emerald-200 bg-emerald-50/50'
                                                }`}
                                            >
                                                <div className="flex min-w-0 items-center gap-2.5">
                                                    <FileText
                                                        className={`size-5 shrink-0 ${
                                                            fileTooLarge
                                                                ? 'text-red-600'
                                                                : 'text-emerald-700'
                                                        }`}
                                                    />
                                                    <div className="min-w-0">
                                                        <p className="truncate text-xs font-semibold text-slate-900">
                                                            {
                                                                form.data
                                                                    .proposal_file
                                                                    .name
                                                            }
                                                        </p>
                                                        <p
                                                            className={`text-[11px] ${
                                                                fileTooLarge
                                                                    ? 'font-medium text-red-600'
                                                                    : 'text-slate-500'
                                                            }`}
                                                        >
                                                            {formatFileSize(
                                                                form.data
                                                                    .proposal_file
                                                                    .size,
                                                            )}
                                                            {fileTooLarge
                                                                ? ' (Melebihi batas 5 MB)'
                                                                : ' · Siap dikirim'}
                                                        </p>
                                                    </div>
                                                </div>
                                                <div className="flex shrink-0 items-center gap-1.5">
                                                    <label
                                                        htmlFor="prop-file"
                                                        className="cursor-pointer rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:border-[#0547D4] hover:text-[#0547D4]"
                                                    >
                                                        Ganti
                                                    </label>
                                                    <button
                                                        type="button"
                                                        aria-label="Hapus file proposal"
                                                        onClick={() =>
                                                            form.setData(
                                                                'proposal_file',
                                                                null,
                                                            )
                                                        }
                                                        className="flex size-7 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-400 hover:text-red-600"
                                                    >
                                                        <X className="size-3.5" />
                                                    </button>
                                                </div>
                                            </div>
                                        ) : (
                                            <label
                                                htmlFor="prop-file"
                                                onDragOver={(e) =>
                                                    e.preventDefault()
                                                }
                                                onDrop={(e) => {
                                                    e.preventDefault();
                                                    const dropped =
                                                        e.dataTransfer
                                                            .files?.[0] ?? null;
                                                    if (dropped) {
                                                        form.setData(
                                                            'proposal_file',
                                                            dropped,
                                                        );
                                                    }
                                                }}
                                                className="flex cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border border-dashed border-slate-300 bg-slate-50/60 px-4 py-5 text-center transition-colors hover:border-[#0547D4] hover:bg-blue-50/30"
                                            >
                                                <FileUp className="size-5 text-[#0547D4]" />
                                                <p className="text-xs font-semibold text-slate-800">
                                                    {locale === 'zh'
                                                        ? '点击选择或拖拽提案文件到此处'
                                                        : 'Klik untuk pilih atau tarik file proposal ke sini'}
                                                </p>
                                                <p className="text-[11px] text-slate-500">
                                                    PDF, DOC, DOCX · Maksimal 5
                                                    MB
                                                </p>
                                            </label>
                                        )}
                                    </div>
                                    {form.errors.proposal_file && (
                                        <p className="mt-1 text-xs text-red-600">
                                            {form.errors.proposal_file}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div className="pt-2">
                                <Button
                                    type="submit"
                                    disabled={form.processing || fileTooLarge}
                                    className="h-11 w-full rounded-xl bg-[#0547D4] font-semibold hover:bg-[#043bb2] sm:w-auto sm:px-6"
                                >
                                    {form.processing ? (
                                        <Loader2 className="mr-2 size-4 animate-spin" />
                                    ) : (
                                        <Send className="mr-2 size-4" />
                                    )}
                                    {locale === 'zh'
                                        ? '提交合作提案'
                                        : 'Kirim Proposal Kemitraan'}
                                </Button>
                            </div>
                        </form>
                    ) : (
                        <div className="space-y-5">
                            {/* Search Box */}
                            <form
                                onSubmit={handleLookupSubmit}
                                className="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8"
                            >
                                <Label
                                    htmlFor="lookup-proposal"
                                    className="text-xs font-semibold text-slate-700"
                                >
                                    {locale === 'zh'
                                        ? '提案编号或官方邮箱'
                                        : 'Kode Proposal atau Email Resmi Kampus'}
                                </Label>
                                <div className="mt-2 flex flex-col gap-3 sm:flex-row">
                                    <div className="relative flex-1">
                                        <Search className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                                        <Input
                                            id="lookup-proposal"
                                            value={lookupQuery}
                                            onChange={(e) =>
                                                setLookupQuery(e.target.value)
                                            }
                                            placeholder={
                                                locale === 'zh'
                                                    ? '例如：KMP-20261204-XXXXX 或 kerjasama@kampus.ac.id'
                                                    : 'Contoh: KMP-20261204-XXXXX atau kerjasama@kampus.ac.id'
                                            }
                                            className="h-11 rounded-xl pr-9 pl-10"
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
                                        className="h-11 shrink-0 rounded-xl bg-[#0547D4] px-6 font-semibold hover:bg-[#043bb2]"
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
                                <p className="mt-2.5 text-[11px] text-slate-500">
                                    {locale === 'zh'
                                        ? '系统将自动识别提案编号或邮箱；为保护隐私，不公开展示负责人手机号及原始文件。'
                                        : 'Sistem otomatis mendeteksi Kode Proposal maupun Email. Demi privasi, nomor kontak PIC dan file dokumen tidak ditampilkan ke publik.'}
                                </p>
                            </form>

                            {/* Error Alert */}
                            {statusLookup?.error && (
                                <div
                                    role="alert"
                                    className="flex items-center gap-2 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-xs font-medium text-red-700"
                                >
                                    <AlertCircle className="size-4 shrink-0" />
                                    <span>{statusLookup.error}</span>
                                </div>
                            )}

                            {/* Lookup Results */}
                            {statusLookup && !statusLookup.error && (
                                <div className="space-y-4">
                                    {statusLookup.items.length === 0 ? (
                                        <div className="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-xs">
                                            <div className="mx-auto mb-3 flex size-11 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                                <Search className="size-5" />
                                            </div>
                                            <p className="text-sm font-semibold text-slate-800">
                                                {locale === 'zh'
                                                    ? '未找到匹配的合作提案'
                                                    : 'Proposal kemitraan tidak ditemukan'}
                                            </p>
                                            <p className="mt-1 text-xs text-slate-500">
                                                {locale === 'zh'
                                                    ? `请检查您输入的${statusLookup.mode === 'email' ? '官方邮箱' : '提案编号'} “${statusLookup.query}” 是否正确。`
                                                    : `Pastikan ${statusLookup.mode === 'email' ? 'email resmi' : 'kode proposal'} "${statusLookup.query}" sudah sesuai dengan data pengajuan.`}
                                            </p>
                                        </div>
                                    ) : (
                                        statusLookup.items.map((item) => {
                                            const meta = getStatusMeta(
                                                item.status,
                                                locale,
                                            );
                                            const steps = [
                                                {
                                                    id: 1,
                                                    label:
                                                        locale === 'zh'
                                                            ? '已提交'
                                                            : 'Terkirim',
                                                },
                                                {
                                                    id: 2,
                                                    label:
                                                        locale === 'zh'
                                                            ? 'HR 审核'
                                                            : 'Review HR',
                                                },
                                                {
                                                    id: 3,
                                                    label: meta.isRejected
                                                        ? locale === 'zh'
                                                            ? '未通过'
                                                            : 'Ditolak'
                                                        : locale === 'zh'
                                                          ? '已批准'
                                                          : 'Disetujui',
                                                },
                                            ];

                                            const line1Done =
                                                meta.stepIndex >= 2;
                                            const line2Done =
                                                meta.stepIndex >= 3;

                                            return (
                                                <div
                                                    key={item.kode_proposal}
                                                    className={`overflow-hidden rounded-2xl border bg-white p-6 shadow-xs transition-colors ${meta.cardClass}`}
                                                >
                                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                                        <div>
                                                            <div className="flex flex-wrap items-center gap-2">
                                                                <button
                                                                    type="button"
                                                                    onClick={() =>
                                                                        handleCopyCode(
                                                                            item.kode_proposal,
                                                                        )
                                                                    }
                                                                    className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-blue-50 px-2.5 py-1 font-mono text-xs font-semibold text-[#0547D4] transition-colors hover:bg-blue-100"
                                                                    title="Salin kode proposal"
                                                                >
                                                                    <span>
                                                                        {
                                                                            item.kode_proposal
                                                                        }
                                                                    </span>
                                                                    {copiedCode ===
                                                                    item.kode_proposal ? (
                                                                        <Check className="size-3 text-emerald-600" />
                                                                    ) : (
                                                                        <Copy className="size-3 opacity-70" />
                                                                    )}
                                                                </button>
                                                                {item.has_proposal_file && (
                                                                    <span className="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-600">
                                                                        <FileCheck2 className="size-3 text-emerald-600" />
                                                                        {locale ===
                                                                        'zh'
                                                                            ? '已附提案文件'
                                                                            : 'Dokumen Terlampir'}
                                                                    </span>
                                                                )}
                                                            </div>
                                                            <h3 className="mt-2.5 font-heading text-lg font-bold text-[#0B2545]">
                                                                {
                                                                    item.nama_kampus
                                                                }
                                                            </h3>
                                                            <p className="mt-0.5 text-xs font-medium text-slate-500">
                                                                {getProgramLabel(
                                                                    item.jenis_program,
                                                                    locale,
                                                                )}
                                                                {item.created_at
                                                                    ? ` · ${item.created_at}`
                                                                    : ''}
                                                            </p>
                                                        </div>
                                                        <span
                                                            className={`inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold ${meta.badgeClass}`}
                                                        >
                                                            {meta.isRejected ? (
                                                                <XCircle className="size-3.5" />
                                                            ) : meta.isApproved ? (
                                                                <CheckCircle2 className="size-3.5" />
                                                            ) : (
                                                                <Clock className="size-3.5" />
                                                            )}
                                                            {meta.label}
                                                        </span>
                                                    </div>

                                                    {/* 3-Step Connected Progress Stepper */}
                                                    <div className="mt-6 border-t border-slate-100 pt-6">
                                                        <div className="relative mx-auto max-w-xl">
                                                            {/* Connector Tracks */}
                                                            <div
                                                                aria-hidden="true"
                                                                className="pointer-events-none absolute top-4 right-[16.666%] left-[16.666%] grid grid-cols-2"
                                                            >
                                                                <div
                                                                    className={`h-0.5 rounded-full transition-colors ${
                                                                        line1Done
                                                                            ? meta.isApproved
                                                                                ? 'bg-emerald-500'
                                                                                : 'bg-[#0547D4]'
                                                                            : 'bg-slate-200'
                                                                    }`}
                                                                />
                                                                <div
                                                                    className={`h-0.5 rounded-full transition-colors ${
                                                                        line2Done
                                                                            ? meta.isRejected
                                                                                ? 'bg-rose-400'
                                                                                : 'bg-emerald-500'
                                                                            : 'bg-slate-200'
                                                                    }`}
                                                                />
                                                            </div>

                                                            <div className="relative grid grid-cols-3 gap-2">
                                                                {steps.map(
                                                                    (step) => {
                                                                        const isCurrent =
                                                                            meta.stepIndex ===
                                                                            step.id;
                                                                        const isCompleted =
                                                                            meta.stepIndex >
                                                                                step.id ||
                                                                            (step.id ===
                                                                                3 &&
                                                                                meta.isApproved);
                                                                        const isFinalRejected =
                                                                            step.id ===
                                                                                3 &&
                                                                            meta.isRejected;

                                                                        let circleClass =
                                                                            'border border-slate-200 bg-white text-slate-400';
                                                                        if (
                                                                            isFinalRejected
                                                                        ) {
                                                                            circleClass =
                                                                                'bg-rose-600 text-white ring-4 ring-rose-100';
                                                                        } else if (
                                                                            meta.isApproved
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
                                                                            isFinalRejected
                                                                        ) {
                                                                            labelClass =
                                                                                'text-rose-700';
                                                                        } else if (
                                                                            meta.isApproved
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
                                                                                    {isFinalRejected ? (
                                                                                        <X className="size-4" />
                                                                                    ) : isCompleted ? (
                                                                                        <Check className="size-4" />
                                                                                    ) : (
                                                                                        step.id
                                                                                    )}
                                                                                </div>
                                                                                <span
                                                                                    className={`mt-2 text-xs font-semibold ${labelClass}`}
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

                                                    {/* Outcome / Status Callout Banner */}
                                                    <div
                                                        className={`mt-6 rounded-xl border p-4 ${meta.calloutClass}`}
                                                    >
                                                        <div className="flex items-start gap-3">
                                                            {meta.isRejected ? (
                                                                <XCircle className="mt-0.5 size-4 shrink-0 text-rose-600" />
                                                            ) : meta.isApproved ? (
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

                                                    {/* HR Notes */}
                                                    {item.catatan_hr && (
                                                        <div className="mt-3 rounded-xl border border-slate-200/80 bg-slate-50/80 p-4">
                                                            <div className="flex items-start gap-2.5">
                                                                <MessageSquareText className="mt-0.5 size-4 shrink-0 text-[#0547D4]" />
                                                                <div>
                                                                    <p className="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">
                                                                        {locale ===
                                                                        'zh'
                                                                            ? 'HR 团队备注'
                                                                            : 'Catatan Tim HR'}
                                                                    </p>
                                                                    <p className="mt-1 text-xs leading-relaxed text-slate-700">
                                                                        {
                                                                            item.catatan_hr
                                                                        }
                                                                    </p>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    )}
                                                </div>
                                            );
                                        })
                                    )}
                                </div>
                            )}
                        </div>
                    )}
                </div>
            </section>
        </div>
    );
}

export default function KemitraanKampusPage() {
    return (
        <PublicLayout>
            <Head title="Kemitraan Kampus | PT Donlim Technology Indonesia" />
            <KemitraanKampusContent />
        </PublicLayout>
    );
}
