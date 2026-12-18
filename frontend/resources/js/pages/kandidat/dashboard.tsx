import { Link } from '@inertiajs/react';
import {
    ArrowUpRight,
    Briefcase,
    CheckCircle2,
    ClipboardCheck,
    Clock,
    FileCheck2,
    KeyRound,
    Sparkles,
    XCircle,
} from 'lucide-react';
import { useLanguage } from '@/components/language-provider';
import { HrNoteCard } from '@/components/recruitment/hr-note-card';
import { Button } from '@/components/ui/button';
import { CandidatePortalLayout } from '@/layouts/candidate-portal-layout';
import {
    getInitials,
    GLASS_CARD,
    GLASS_INNER,
    PORTAL_ROUTES,
    type CandidatePortalPageProps,
    type LamaranItem,
} from '@/types/candidate-portal';

function getStageBannerMeta(
    lamaran: LamaranItem,
    locale: 'id' | 'zh',
    hasCompletedPsikotes = false,
) {
    const pos = lamaran.posisi;

    switch (lamaran.status) {
        case 'accepted':
            return {
                title:
                    locale === 'zh' ? `已录用 · ${pos}` : `Diterima · ${pos}`,
                desc:
                    locale === 'zh'
                        ? '恭喜加入！HR 将联系您安排入职。'
                        : 'Selamat! Tim HR akan menghubungi untuk jadwal onboarding.',
                wrapClass:
                    'border-emerald-200/90 bg-emerald-50/85 text-emerald-950',
                iconWrapClass: 'bg-emerald-500/15 text-emerald-700',
                ctaLabel: locale === 'zh' ? '详情' : 'Detail',
                ctaHref: PORTAL_ROUTES.lamaran,
                ctaClass: 'bg-emerald-600 text-white hover:bg-emerald-700',
                icon: CheckCircle2,
            };
        case 'rejected':
            return {
                title:
                    locale === 'zh'
                        ? `未通过 · ${pos}`
                        : `Belum Lolos · ${pos}`,
                desc:
                    locale === 'zh'
                        ? '很抱歉暂未通过，欢迎关注其他职位。'
                        : 'Mohon maaf, Anda belum lolos pada periode ini.',
                wrapClass: 'border-rose-200/90 bg-rose-50/80 text-rose-950',
                iconWrapClass: 'bg-rose-500/15 text-rose-600',
                ctaLabel: locale === 'zh' ? '其他职位' : 'Lowongan',
                ctaHref: PORTAL_ROUTES.lowongan,
                ctaClass:
                    'border border-rose-200 bg-white text-rose-700 hover:bg-rose-50',
                icon: XCircle,
            };
        case 'mcu':
            return {
                title:
                    locale === 'zh'
                        ? `通过面试 · ${pos}`
                        : `Lolos Wawancara · ${pos}`,
                desc:
                    locale === 'zh'
                        ? '请尽快上传入职资料与体检证明。'
                        : 'Silakan unggah dokumen Pemberkasan & MCU.',
                wrapClass: 'border-blue-200/90 bg-blue-50/80 text-slate-900',
                iconWrapClass: 'bg-[#0547D4]/12 text-[#0547D4]',
                ctaLabel: locale === 'zh' ? '上传资料' : 'Unggah',
                ctaHref: PORTAL_ROUTES.profil,
                ctaClass: 'bg-[#0547D4] text-white hover:bg-[#043bb2]',
                icon: FileCheck2,
            };
        case 'interview':
            return {
                title:
                    locale === 'zh'
                        ? `通过测评 · ${pos}`
                        : `Lolos Psikotes · ${pos}`,
                desc:
                    locale === 'zh'
                        ? '已进入面试阶段，请留意 HR 通知。'
                        : 'Masuk tahap wawancara. Pantau WhatsApp/Email Anda.',
                wrapClass:
                    'border-indigo-200/90 bg-indigo-50/80 text-indigo-950',
                iconWrapClass: 'bg-indigo-500/15 text-indigo-700',
                ctaLabel: locale === 'zh' ? '进度' : 'Progres',
                ctaHref: PORTAL_ROUTES.lamaran,
                ctaClass: 'bg-indigo-600 text-white hover:bg-indigo-700',
                icon: Sparkles,
            };
        case 'psikotes':
            if (hasCompletedPsikotes) {
                return {
                    title:
                        locale === 'zh'
                            ? `测评已完成 · ${pos}`
                            : `Psikotes Selesai · ${pos}`,
                    desc:
                        locale === 'zh'
                            ? '您的在线测评已提交，正在等待 HR 审核结果。'
                            : 'Jawaban psikotes Anda telah dikirim dan sedang direview oleh HR.',
                    wrapClass:
                        'border-emerald-200/90 bg-emerald-50/80 text-emerald-950',
                    iconWrapClass: 'bg-emerald-500/15 text-emerald-700',
                    ctaLabel: locale === 'zh' ? '查看记录' : 'Riwayat',
                    ctaHref: PORTAL_ROUTES.psikotes,
                    ctaClass: 'bg-emerald-600 text-white hover:bg-emerald-700',
                    icon: CheckCircle2,
                };
            }
            return {
                title:
                    locale === 'zh'
                        ? `通过初审 · ${pos}`
                        : `Lolos Administrasi · ${pos}`,
                desc:
                    locale === 'zh'
                        ? '请使用 HR 令牌完成在线测评。'
                        : 'Lanjutkan Psikotes Online dengan token dari HR.',
                wrapClass: 'border-amber-200/90 bg-amber-50/85 text-amber-950',
                iconWrapClass: 'bg-amber-500/20 text-amber-700',
                ctaLabel: locale === 'zh' ? '去测评' : 'Psikotes',
                ctaHref: PORTAL_ROUTES.psikotes,
                ctaClass: 'bg-amber-400 text-slate-950 hover:bg-amber-300',
                icon: KeyRound,
            };
        case 'screening':
            return {
                title:
                    locale === 'zh'
                        ? `简历筛选中 · ${pos}`
                        : `Seleksi Administrasi · ${pos}`,
                desc:
                    locale === 'zh'
                        ? 'HR 正在审核您的简历与资料。'
                        : 'Tim HR sedang meninjau berkas Anda.',
                wrapClass: 'border-blue-200/80 bg-white/80 text-slate-900',
                iconWrapClass: 'bg-blue-500/12 text-[#0547D4]',
                ctaLabel: locale === 'zh' ? '进度' : 'Progres',
                ctaHref: PORTAL_ROUTES.lamaran,
                ctaClass:
                    'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50',
                icon: Clock,
            };
        default:
            return {
                title:
                    locale === 'zh'
                        ? `申请已提交 · ${pos}`
                        : `Lamaran Terkirim · ${pos}`,
                desc:
                    locale === 'zh'
                        ? '已进入 HR 初审队列，请耐心等待。'
                        : 'Masuk antrean seleksi administrasi HR.',
                wrapClass: 'border-white/85 bg-white/75 text-slate-900',
                iconWrapClass: 'bg-blue-500/10 text-[#0547D4]',
                ctaLabel: locale === 'zh' ? '进度' : 'Progres',
                ctaHref: PORTAL_ROUTES.lamaran,
                ctaClass:
                    'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50',
                icon: Clock,
            };
    }
}

function DashboardContent({
    candidate,
    lamarans = [],
    pemberkasanMcu = null,
    riwayatPsikotes = [],
    lowongans = [],
}: CandidatePortalPageProps) {
    const { locale } = useLanguage();
    const initials = getInitials(candidate.name);
    const latestLamaran = lamarans[0] ?? null;

    const hasCompletedPsikotes = riwayatPsikotes.length > 0;
    const stageBanner = latestLamaran
        ? getStageBannerMeta(latestLamaran, locale, hasCompletedPsikotes)
        : null;

    const profileFields = [
        candidate.name,
        candidate.nik,
        candidate.no_hp,
        candidate.domisili,
        candidate.pendidikan,
        candidate.pengalaman,
    ];
    const profileCompletionPct = Math.round(
        (profileFields.filter((v) => v && v.trim() !== '').length /
            profileFields.length) *
            100,
    );

    return (
        <div className="space-y-5">
            {/* Frosted Glass Welcome Card */}
            <div
                className={`${GLASS_CARD} relative overflow-hidden p-5 sm:p-6`}
            >
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -top-12 -right-12 size-44 rounded-full bg-amber-300/20 blur-2xl"
                />
                <div
                    aria-hidden="true"
                    className="pointer-events-none absolute -bottom-14 left-1/4 size-44 rounded-full bg-blue-400/20 blur-2xl"
                />

                <div className="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="flex items-center gap-3.5">
                        <div className="hidden size-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-[#0547D4] to-[#2563EB] font-heading text-sm font-bold text-white shadow-md shadow-blue-600/25 sm:flex">
                            {initials}
                        </div>
                        <div>
                            <h1 className="font-heading text-xl font-bold tracking-tight text-[#0B2545] sm:text-2xl">
                                {locale === 'zh'
                                    ? `你好，${candidate.name}`
                                    : `Halo, ${candidate.name}`}
                            </h1>
                            <p className="mt-0.5 text-xs text-slate-600">
                                <span className="font-mono font-medium text-slate-700">
                                    {candidate.nik || '-'}
                                </span>{' '}
                                · {candidate.email}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {/* Dynamic Recruitment Stage Announcement Banner */}
            {latestLamaran &&
                stageBanner &&
                (() => {
                    const BannerIcon = stageBanner.icon;
                    return (
                        <div
                            role="status"
                            className={`rounded-xl border px-3 py-2.5 backdrop-blur-xl sm:rounded-2xl sm:px-4 sm:py-3 ${stageBanner.wrapClass}`}
                        >
                            <div className="flex items-center justify-between gap-2.5 sm:gap-4">
                                <div className="flex min-w-0 items-center gap-2.5 sm:gap-3">
                                    <span
                                        className={`flex size-8 shrink-0 items-center justify-center rounded-lg sm:size-9 sm:rounded-xl ${stageBanner.iconWrapClass}`}
                                    >
                                        <BannerIcon className="size-4" />
                                    </span>
                                    <div className="min-w-0">
                                        <p className="truncate text-xs font-bold sm:text-sm">
                                            {stageBanner.title}
                                        </p>
                                        <p className="line-clamp-2 text-[11px] leading-snug opacity-80 sm:line-clamp-1 sm:text-xs">
                                            {stageBanner.desc}
                                        </p>
                                    </div>
                                </div>

                                <Link
                                    href={stageBanner.ctaHref}
                                    className={`inline-flex shrink-0 items-center gap-1 rounded-lg px-2.5 py-1.5 text-[11px] font-semibold transition-colors sm:rounded-xl sm:px-3.5 sm:py-2 sm:text-xs ${stageBanner.ctaClass}`}
                                >
                                    {stageBanner.ctaLabel}
                                    <ArrowUpRight className="size-3.5" />
                                </Link>
                            </div>

                            {latestLamaran.catatan_hr && (
                                <HrNoteCard
                                    note={latestLamaran.catatan_hr}
                                    tone={
                                        latestLamaran.status === 'rejected'
                                            ? 'danger'
                                            : latestLamaran.status ===
                                                'accepted'
                                              ? 'success'
                                              : 'info'
                                    }
                                    className="mt-3"
                                />
                            )}
                        </div>
                    );
                })()}

            {/* 4 Glass Stat Cards */}
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <Link
                    href={PORTAL_ROUTES.lamaran}
                    className={`${GLASS_CARD} cursor-pointer p-4 text-left transition-all hover:-translate-y-0.5 hover:bg-white/85`}
                >
                    <div className="flex items-center justify-between">
                        <p className="text-xs font-medium text-slate-600">
                            {locale === 'zh' ? '我的申请' : 'Lamaran'}
                        </p>
                        <span className="flex size-7 items-center justify-center rounded-lg bg-blue-500/10 text-[#0547D4]">
                            <ClipboardCheck className="size-3.5" />
                        </span>
                    </div>
                    <p className="mt-2 font-heading text-2xl font-bold text-[#0B2545]">
                        {lamarans.length}
                    </p>
                </Link>

                <Link
                    href={PORTAL_ROUTES.lowongan}
                    className={`${GLASS_CARD} cursor-pointer p-4 text-left transition-all hover:-translate-y-0.5 hover:bg-white/85`}
                >
                    <div className="flex items-center justify-between">
                        <p className="text-xs font-medium text-slate-600">
                            {locale === 'zh' ? '招聘职位' : 'Lowongan'}
                        </p>
                        <span className="flex size-7 items-center justify-center rounded-lg bg-indigo-500/10 text-indigo-600">
                            <Briefcase className="size-3.5" />
                        </span>
                    </div>
                    <p className="mt-2 font-heading text-2xl font-bold text-indigo-950">
                        {lowongans.length}
                    </p>
                </Link>

                <Link
                    href={PORTAL_ROUTES.profil}
                    className={`${GLASS_CARD} cursor-pointer p-4 text-left transition-all hover:-translate-y-0.5 hover:bg-white/85`}
                >
                    <div className="flex items-center justify-between">
                        <p className="text-xs font-medium text-slate-600">
                            {locale === 'zh' ? '个人资料文件' : 'Berkas Profil'}
                        </p>
                        <span className="flex size-7 items-center justify-center rounded-lg bg-emerald-500/10 text-emerald-600">
                            <FileCheck2 className="size-3.5" />
                        </span>
                    </div>
                    <p className="mt-2 font-heading text-2xl font-bold text-emerald-950">
                        {pemberkasanMcu
                            ? `${pemberkasanMcu.uploaded_count}/8`
                            : '0/8'}
                    </p>
                </Link>

                <Link
                    href={PORTAL_ROUTES.psikotes}
                    className={`${GLASS_CARD} cursor-pointer p-4 text-left transition-all hover:-translate-y-0.5 hover:bg-white/85`}
                >
                    <div className="flex items-center justify-between">
                        <p className="text-xs font-medium text-slate-600">
                            {locale === 'zh' ? '在线测评' : 'Psikotes'}
                        </p>
                        <span className="flex size-7 items-center justify-center rounded-lg bg-amber-500/15 text-amber-600">
                            <KeyRound className="size-3.5" />
                        </span>
                    </div>
                    <p className="mt-2 font-heading text-2xl font-bold text-amber-950">
                        {riwayatPsikotes.length}
                    </p>
                </Link>
            </div>

            {/* 2-Column Glass Overview */}
            <div className="grid gap-4 lg:grid-cols-3">
                <section className={`${GLASS_CARD} p-5 lg:col-span-2`}>
                    <div className="mb-4 flex items-center justify-between">
                        <h2 className="text-sm font-semibold text-slate-900">
                            {locale === 'zh' ? '最新申请' : 'Lamaran Terbaru'}
                        </h2>
                        {lamarans.length > 0 && (
                            <Link
                                href={PORTAL_ROUTES.lamaran}
                                className="inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-[#0547D4] hover:underline"
                            >
                                {locale === 'zh' ? '查看全部' : 'Semua'}
                                <ArrowUpRight className="size-3.5" />
                            </Link>
                        )}
                    </div>

                    {latestLamaran ? (
                        <div
                            className={`${GLASS_INNER} flex flex-col justify-between gap-4 p-4 sm:flex-row sm:items-center`}
                        >
                            <div>
                                <span className="font-mono text-[11px] font-semibold text-[#0547D4]">
                                    {latestLamaran.kode_registrasi}
                                </span>
                                <h3 className="mt-0.5 text-base font-bold text-slate-900">
                                    {latestLamaran.posisi}
                                </h3>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    {latestLamaran.lokasi}
                                    {latestLamaran.tanggal_daftar
                                        ? ` · ${latestLamaran.tanggal_daftar}`
                                        : ''}
                                </p>
                            </div>
                            <div className="flex justify-center sm:justify-end">
                                <Button
                                    asChild
                                    size="sm"
                                    variant="outline"
                                    className="rounded-xl border-white/90 bg-white/85 text-xs font-semibold hover:bg-white"
                                >
                                    <Link href={PORTAL_ROUTES.lamaran}>
                                        {locale === 'zh'
                                            ? '查看进度'
                                            : 'Lihat Progres'}
                                        <ArrowUpRight className="ml-1 size-3.5" />
                                    </Link>
                                </Button>
                            </div>
                        </div>
                    ) : (
                        <div className="rounded-xl border border-dashed border-slate-300/80 bg-white/40 p-6 text-center">
                            <p className="text-sm font-semibold text-slate-800">
                                {locale === 'zh'
                                    ? '暂无进行中的申请'
                                    : 'Belum ada lamaran aktif'}
                            </p>
                            <p className="mt-1 text-xs text-slate-500">
                                {locale === 'zh'
                                    ? `当前有 ${lowongans.length} 个开放职位可直接投递。`
                                    : `Tersedia ${lowongans.length} posisi terbuka untuk dilamar langsung.`}
                            </p>
                            <Button
                                asChild
                                size="sm"
                                variant="outline"
                                className="mt-4 rounded-xl border-white/90 bg-white/85 text-xs font-semibold hover:bg-white"
                            >
                                <Link href={PORTAL_ROUTES.lowongan}>
                                    {locale === 'zh'
                                        ? '浏览职位'
                                        : 'Lihat Lowongan'}
                                </Link>
                            </Button>
                        </div>
                    )}
                </section>

                <section
                    className={`${GLASS_CARD} flex flex-col justify-between p-5`}
                >
                    <div>
                        <div className="flex items-center justify-between text-xs">
                            <span className="font-semibold text-slate-900">
                                {locale === 'zh'
                                    ? '资料完整度'
                                    : 'Kelengkapan Profil'}
                            </span>
                            <span className="font-mono font-bold text-[#0547D4]">
                                {profileCompletionPct}%
                            </span>
                        </div>
                        <div className="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-white/80 ring-1 ring-slate-200/60">
                            <div
                                className="h-full rounded-full bg-gradient-to-r from-[#0547D4] to-[#3B82F6] transition-all"
                                style={{
                                    width: `${profileCompletionPct}%`,
                                }}
                            />
                        </div>
                        <p className="mt-2.5 text-xs leading-relaxed text-slate-600">
                            {locale === 'zh'
                                ? '在门户投递职位时将自动填充您的个人资料。'
                                : 'Biodata otomatis terisi saat melamar lowongan di portal.'}
                        </p>
                    </div>

                    <div className="mt-4 flex justify-center border-t border-white/80 pt-3 sm:justify-start">
                        <Link
                            href={PORTAL_ROUTES.profil}
                            className="inline-flex cursor-pointer items-center gap-1 text-xs font-semibold text-[#0547D4] hover:underline"
                        >
                            {locale === 'zh'
                                ? '管理个人资料'
                                : 'Kelola Biodata'}
                            <ArrowUpRight className="size-3.5" />
                        </Link>
                    </div>
                </section>
            </div>
        </div>
    );
}

export default function CandidateDashboardPage(
    props: CandidatePortalPageProps,
) {
    return (
        <CandidatePortalLayout
            activeTab="dashboard"
            title={{ id: 'Dashboard', zh: '概览' }}
            candidate={props.candidate}
            lamarans={props.lamarans}
            pemberkasanMcu={props.pemberkasanMcu}
            riwayatPsikotes={props.riwayatPsikotes}
            lowongans={props.lowongans}
            apiError={props.apiError}
        >
            <DashboardContent {...props} />
        </CandidatePortalLayout>
    );
}
