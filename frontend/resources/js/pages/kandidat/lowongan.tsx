import { Link, useForm } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowUpRight,
    Check,
    CheckCircle2,
    ChevronDown,
    FileText,
    Loader2,
    MapPin,
    Search,
    Send,
    SlidersHorizontal,
    Users,
    X,
} from 'lucide-react';
import { motion } from 'motion/react';
import * as React from 'react';
import { toast } from 'sonner';
import { useLanguage } from '@/components/language-provider';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { CandidatePortalLayout } from '@/layouts/candidate-portal-layout';
import {
    GLASS_CARD,
    PEMBERKASAN_FILES,
    PORTAL_ROUTES,
    TIPE_LABELS,
    type CandidatePortalPageProps,
    type LamaranItem,
    type LowonganItem,
} from '@/types/candidate-portal';

function LowonganContent({
    candidate,
    lamarans = [],
    pemberkasanMcu = null,
    lowongans = [],
    departemens = [],
}: CandidatePortalPageProps) {
    const { locale } = useLanguage();
    const isZh = locale === 'zh';
    const [jobSearch, setJobSearch] = React.useState('');
    const [selectedDeptId, setSelectedDeptId] = React.useState<number | null>(
        null,
    );
    const [deptMenuOpen, setDeptMenuOpen] = React.useState(false);
    const deptMenuRef = React.useRef<HTMLDivElement | null>(null);
    const [detailJob, setDetailJob] = React.useState<LowonganItem | null>(null);
    const [applyJob, setApplyJob] = React.useState<LowonganItem | null>(null);

    React.useEffect(() => {
        if (!deptMenuOpen) return;
        const handleOutside = (e: MouseEvent) => {
            if (
                deptMenuRef.current &&
                !deptMenuRef.current.contains(e.target as Node)
            ) {
                setDeptMenuOpen(false);
            }
        };
        const handleEsc = (e: KeyboardEvent) => {
            if (e.key === 'Escape') setDeptMenuOpen(false);
        };
        document.addEventListener('mousedown', handleOutside);
        document.addEventListener('keydown', handleEsc);
        return () => {
            document.removeEventListener('mousedown', handleOutside);
            document.removeEventListener('keydown', handleEsc);
        };
    }, [deptMenuOpen]);

    const applyForm = useForm<{
        lowongan_id: number | null;
        posisi: string;
        domisili: string;
        pendidikan: string;
        pengalaman: string;
        cv: File | null;
        persetujuan: boolean;
    }>({
        lowongan_id: null,
        posisi: '',
        domisili: candidate.domisili,
        pendidikan: candidate.pendidikan || 'SMA/SMK',
        pengalaman: candidate.pengalaman,
        cv: null,
        persetujuan: true,
    });

    const profileFiles = pemberkasanMcu?.files ?? {};
    const profileFileUrls = pemberkasanMcu?.file_urls ?? {};
    const requiredProfileDocs = PEMBERKASAN_FILES.filter((f) => f.required);
    const missingRequiredDocs = requiredProfileDocs.filter(
        (f) => !profileFiles[f.key],
    );
    const uploadedDocsCount = PEMBERKASAN_FILES.filter((f) =>
        Boolean(profileFiles[f.key]),
    ).length;
    const hasCompleteProfileDocs = missingRequiredDocs.length === 0;
    const hasDomisili = candidate.domisili.trim().length > 0;
    const canSubmitQuickApply = hasCompleteProfileDocs && hasDomisili;

    const findActiveApplication = React.useCallback(
        (job: LowonganItem): LamaranItem | undefined => {
            const normalizedTitle = job.judul.trim().toLowerCase();
            return lamarans.find((item) => {
                if (item.status === 'accepted' || item.status === 'rejected') {
                    return false;
                }
                if (
                    typeof item.lowongan_id === 'number' &&
                    item.lowongan_id === job.id
                ) {
                    return true;
                }
                return item.posisi.trim().toLowerCase() === normalizedTitle;
            });
        },
        [lamarans],
    );

    const openApplyModal = (job: LowonganItem) => {
        if (findActiveApplication(job)) {
            return;
        }
        setDetailJob(null);
        applyForm.clearErrors();
        applyForm.setData({
            lowongan_id: job.id,
            posisi: job.judul,
            domisili: candidate.domisili,
            pendidikan: candidate.pendidikan || 'SMA/SMK',
            pengalaman: candidate.pengalaman,
            cv: null,
            persetujuan: true,
        });
        setApplyJob(job);
    };

    const handleApplySubmit = (e: React.FormEvent) => {
        e.preventDefault();
        const posisiLabel = applyForm.data.posisi;
        applyForm.post('/kandidat/lamar', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: (page) => {
                const flash = (
                    page.props as {
                        flash?: {
                            lamaran_success?: {
                                kode_registrasi?: string;
                                posisi?: string;
                            } | null;
                        };
                    }
                ).flash;
                const kode = flash?.lamaran_success?.kode_registrasi;
                const posisi = flash?.lamaran_success?.posisi || posisiLabel;
                setApplyJob(null);
                applyForm.reset('cv');
                toast.success(
                    locale === 'zh'
                        ? `申请成功！职位：${posisi}${kode ? `（编号：${kode}）` : ''}`
                        : `Lamaran untuk posisi ${posisi} berhasil dikirim${kode ? ` (${kode})` : ''}.`,
                );
            },
            onError: (errors) => {
                const firstError = Object.values(errors).find(
                    (msg): msg is string =>
                        typeof msg === 'string' && msg.trim().length > 0,
                );
                toast.error(
                    firstError ||
                        (locale === 'zh'
                            ? '提交申请失败，请检查个人资料与必填文件。'
                            : 'Gagal mengirim lamaran. Periksa kembali profil & dokumen Anda.'),
                );
            },
        });
    };

    const deptCounts = React.useMemo(() => {
        const map = new Map<number, number>();
        for (const job of lowongans) {
            const deptId = job.departemen?.id;
            if (typeof deptId === 'number') {
                map.set(deptId, (map.get(deptId) ?? 0) + 1);
            }
        }
        return map;
    }, [lowongans]);

    const selectedDeptName =
        selectedDeptId === null
            ? locale === 'zh'
                ? '全部部门'
                : 'Semua Departemen'
            : (departemens.find((d) => d.id === selectedDeptId)?.nama ??
              'Departemen');

    const filteredLowongans = React.useMemo(() => {
        const q = jobSearch.trim().toLowerCase();
        return lowongans.filter((job) => {
            if (
                selectedDeptId !== null &&
                job.departemen?.id !== selectedDeptId
            ) {
                return false;
            }
            if (!q) return true;
            const hay =
                `${job.judul} ${job.departemen?.nama ?? ''} ${job.lokasi ?? ''} ${job.deskripsi ?? ''}`.toLowerCase();
            return hay.includes(q);
        });
    }, [lowongans, jobSearch, selectedDeptId]);

    return (
        <>
            <section className="space-y-4">
                <div>
                    <h1 className="font-heading text-xl font-bold tracking-tight text-[#0B2545]">
                        {isZh ? '招聘职位' : 'Lowongan Kerja'}
                    </h1>
                    <p className="mt-0.5 text-xs text-slate-600">
                        {isZh
                            ? '使用您的账户个人资料直接在线投递职位。'
                            : 'Lamar langsung dari portal menggunakan biodata akun Anda.'}
                    </p>
                </div>

                {/* Glass 1-Row Search & Custom Glass Dept Dropdown */}
                <div className="relative z-30 flex flex-col gap-2 p-2 sm:flex-row sm:items-center">
                    <div
                        aria-hidden="true"
                        className="pointer-events-none absolute inset-0 rounded-2xl border border-white/80 bg-white/58 shadow-[0_8px_30px_rgba(15,23,42,0.05)] ring-1 ring-slate-900/[0.04] backdrop-blur-xl backdrop-saturate-150"
                    />

                    <div className="relative z-10 flex-1">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                        <input
                            type="text"
                            value={jobSearch}
                            onChange={(e) => setJobSearch(e.target.value)}
                            placeholder={
                                isZh ? '搜索职位...' : 'Cari lowongan...'
                            }
                            className="h-9 w-full rounded-xl bg-transparent pr-8 pl-9 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white/80 focus:outline-none"
                        />
                        {jobSearch !== '' && (
                            <button
                                type="button"
                                aria-label={
                                    isZh ? '清除搜索' : 'Hapus pencarian'
                                }
                                onClick={() => setJobSearch('')}
                                className="absolute top-1/2 right-2 flex size-5 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full text-slate-400 hover:bg-white hover:text-slate-600"
                            >
                                <X className="size-3.5" />
                            </button>
                        )}
                    </div>

                    {departemens.length > 0 && (
                        <>
                            <div className="relative z-10 hidden h-5 w-px bg-slate-200/80 sm:block" />
                            <div
                                ref={deptMenuRef}
                                className="relative z-20 sm:w-56"
                            >
                                <button
                                    type="button"
                                    aria-haspopup="listbox"
                                    aria-expanded={deptMenuOpen}
                                    onClick={() =>
                                        setDeptMenuOpen((prev) => !prev)
                                    }
                                    className={`flex h-9 w-full cursor-pointer items-center justify-between gap-2 rounded-xl border px-3 text-xs font-semibold transition-all focus:outline-none ${
                                        deptMenuOpen || selectedDeptId !== null
                                            ? 'border-blue-200/90 bg-blue-50/70 text-[#0547D4]'
                                            : 'border-white/80 bg-white/65 text-slate-700 hover:bg-white sm:border-transparent sm:bg-transparent'
                                    }`}
                                >
                                    <span className="flex min-w-0 items-center gap-2">
                                        <SlidersHorizontal className="size-3.5 shrink-0 opacity-75" />
                                        <span className="truncate">
                                            {selectedDeptName}
                                        </span>
                                    </span>
                                    <ChevronDown
                                        className={`size-3.5 shrink-0 transition-transform duration-200 ${
                                            deptMenuOpen ? 'rotate-180' : ''
                                        }`}
                                    />
                                </button>

                                {deptMenuOpen && (
                                    <motion.div
                                        role="listbox"
                                        initial={{
                                            opacity: 0,
                                            y: -6,
                                            scale: 0.98,
                                        }}
                                        animate={{
                                            opacity: 1,
                                            y: 0,
                                            scale: 1,
                                        }}
                                        transition={{ duration: 0.16 }}
                                        style={{
                                            backgroundColor:
                                                'rgba(255, 255, 255, 0.78)',
                                            backdropFilter:
                                                'blur(24px) saturate(180%)',
                                            WebkitBackdropFilter:
                                                'blur(24px) saturate(180%)',
                                        }}
                                        className="absolute top-full right-0 z-30 mt-2 max-h-64 w-full overflow-y-auto rounded-2xl border border-white/95 p-1.5 shadow-[0_18px_44px_rgba(15,23,42,0.14)] ring-1 ring-slate-900/[0.06] sm:w-64"
                                    >
                                        <button
                                            type="button"
                                            role="option"
                                            aria-selected={
                                                selectedDeptId === null
                                            }
                                            onClick={() => {
                                                setSelectedDeptId(null);
                                                setDeptMenuOpen(false);
                                            }}
                                            className={`flex w-full cursor-pointer items-center justify-between rounded-xl px-3 py-2 text-left text-xs transition-colors ${
                                                selectedDeptId === null
                                                    ? 'bg-[#0547D4]/10 font-semibold text-[#0547D4]'
                                                    : 'font-medium text-slate-700 hover:bg-white/90 hover:text-slate-950'
                                            }`}
                                        >
                                            <span>
                                                {locale === 'zh'
                                                    ? '全部部门'
                                                    : 'Semua Departemen'}
                                            </span>
                                            <span className="flex items-center gap-1.5">
                                                <span className="rounded-full bg-slate-900/[0.06] px-1.5 py-0.5 font-mono text-[10px]">
                                                    {lowongans.length}
                                                </span>
                                                {selectedDeptId === null && (
                                                    <Check className="size-3.5 text-[#0547D4]" />
                                                )}
                                            </span>
                                        </button>

                                        <div className="my-1 h-px bg-slate-200/60" />

                                        {departemens.map((d) => {
                                            const active =
                                                selectedDeptId === d.id;
                                            const count =
                                                deptCounts.get(d.id) ?? 0;
                                            return (
                                                <button
                                                    key={d.id}
                                                    type="button"
                                                    role="option"
                                                    aria-selected={active}
                                                    onClick={() => {
                                                        setSelectedDeptId(d.id);
                                                        setDeptMenuOpen(false);
                                                    }}
                                                    className={`flex w-full cursor-pointer items-center justify-between rounded-xl px-3 py-2 text-left text-xs transition-colors ${
                                                        active
                                                            ? 'bg-[#0547D4]/10 font-semibold text-[#0547D4]'
                                                            : 'font-medium text-slate-700 hover:bg-white/90 hover:text-slate-950'
                                                    }`}
                                                >
                                                    <span className="truncate">
                                                        {d.nama}
                                                    </span>
                                                    <span className="flex shrink-0 items-center gap-1.5">
                                                        {count > 0 && (
                                                            <span
                                                                className={`rounded-full px-1.5 py-0.5 font-mono text-[10px] ${
                                                                    active
                                                                        ? 'bg-[#0547D4]/15 text-[#0547D4]'
                                                                        : 'bg-slate-900/[0.06] text-slate-500'
                                                                }`}
                                                            >
                                                                {count}
                                                            </span>
                                                        )}
                                                        {active && (
                                                            <Check className="size-3.5 text-[#0547D4]" />
                                                        )}
                                                    </span>
                                                </button>
                                            );
                                        })}
                                    </motion.div>
                                )}
                            </div>
                        </>
                    )}
                </div>

                <div className="flex items-center justify-between px-1 text-xs text-slate-600">
                    <span>
                        <strong className="font-semibold text-slate-900">
                            {filteredLowongans.length}
                        </strong>{' '}
                        {isZh ? '个开放职位' : 'lowongan tersedia'}
                    </span>
                    {(jobSearch !== '' || selectedDeptId !== null) && (
                        <button
                            type="button"
                            onClick={() => {
                                setJobSearch('');
                                setSelectedDeptId(null);
                            }}
                            className="cursor-pointer font-semibold text-[#0547D4] hover:underline"
                        >
                            {isZh ? '重置' : 'Reset'}
                        </button>
                    )}
                </div>

                {filteredLowongans.length === 0 ? (
                    <div
                        className={`${GLASS_CARD} px-6 py-12 text-center text-sm text-slate-500`}
                    >
                        {isZh
                            ? '暂无匹配的招聘职位。'
                            : 'Tidak ada lowongan yang cocok.'}
                    </div>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2">
                        {filteredLowongans.map((job) => {
                            const tipeLabel =
                                TIPE_LABELS[job.tipe ?? 'full_time']?.[
                                    locale
                                ] ??
                                job.tipe ??
                                'Full-time';
                            const activeApp = findActiveApplication(job);
                            return (
                                <article
                                    key={job.id}
                                    className={`${GLASS_CARD} group flex flex-col justify-between p-5 transition-all hover:-translate-y-0.5 hover:bg-white/85`}
                                >
                                    <div>
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="inline-flex items-center rounded-md bg-blue-500/10 px-2.5 py-0.5 text-[11px] font-semibold text-[#0547D4]">
                                                {job.departemen?.nama ??
                                                    job.posisi?.nama ??
                                                    'Umum'}
                                            </span>
                                            <span className="rounded-full bg-emerald-500/10 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                                {tipeLabel}
                                            </span>
                                        </div>
                                        <h2 className="mt-3 font-heading text-base font-bold text-slate-900 transition-colors group-hover:text-[#0547D4]">
                                            {job.judul}
                                        </h2>
                                        {job.deskripsi && (
                                            <p className="mt-1.5 line-clamp-2 text-xs leading-relaxed text-slate-600">
                                                {job.deskripsi}
                                            </p>
                                        )}
                                        <div className="mt-3.5 flex flex-wrap items-center gap-x-3.5 gap-y-1 text-xs text-slate-500">
                                            <span className="inline-flex items-center gap-1">
                                                <MapPin className="size-3.5 text-slate-400" />
                                                {job.lokasi || 'JIPS Demak'}
                                            </span>
                                            {job.kuota && (
                                                <span className="inline-flex items-center gap-1">
                                                    <Users className="size-3.5 text-slate-400" />
                                                    {isZh
                                                        ? `招聘名额 ${job.kuota} 人`
                                                        : `Kuota ${job.kuota}`}
                                                </span>
                                            )}
                                        </div>
                                    </div>

                                    <div className="mt-5 grid grid-cols-2 gap-2.5 border-t border-white/80 pt-4 sm:flex sm:items-center sm:justify-end">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => setDetailJob(job)}
                                            className="h-9 w-full rounded-xl border-white/90 bg-white/80 text-xs font-semibold text-slate-700 hover:bg-white sm:w-auto sm:px-4"
                                        >
                                            {isZh ? '详情' : 'Detail'}
                                        </Button>
                                        {activeApp ? (
                                            <Button
                                                asChild
                                                variant="outline"
                                                size="sm"
                                                className="h-9 w-full rounded-xl border-emerald-200/90 bg-emerald-50/85 text-xs font-semibold text-emerald-700 hover:bg-emerald-100/80 sm:w-auto sm:px-4"
                                            >
                                                <Link
                                                    href={PORTAL_ROUTES.lamaran}
                                                >
                                                    <CheckCircle2 className="mr-1.5 size-3.5" />
                                                    {locale === 'zh'
                                                        ? '已申请'
                                                        : 'Sudah Dilamar'}
                                                </Link>
                                            </Button>
                                        ) : (
                                                <Button
                                                type="button"
                                                size="sm"
                                                onClick={() =>
                                                    openApplyModal(job)
                                                }
                                                className="h-9 w-full rounded-xl bg-gradient-to-r from-[#0547D4] to-[#2563EB] text-xs font-semibold text-white shadow-sm shadow-blue-600/20 hover:from-[#043bb2] hover:to-[#0547D4] sm:w-auto sm:px-4"
                                            >
                                                {isZh ? '申请' : 'Lamar'}
                                                <ArrowUpRight className="ml-1 size-3.5" />
                                            </Button>
                                        )}
                                    </div>
                                </article>
                            );
                        })}
                    </div>
                )}
            </section>

            {/* JOB DETAIL GLASS MODAL */}
            {detailJob && (
                <div
                    role="dialog"
                    aria-modal="true"
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 p-4 backdrop-blur-sm"
                    onClick={() => setDetailJob(null)}
                >
                    <div
                        className="max-h-[85vh] w-full max-w-xl overflow-y-auto rounded-2xl border border-white/85 bg-white/92 shadow-2xl backdrop-blur-2xl"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="flex items-start justify-between gap-4 border-b border-slate-200/60 p-5">
                            <div>
                                <span className="inline-flex rounded-md bg-blue-500/10 px-2 py-0.5 text-[11px] font-semibold text-[#0547D4]">
                                    {detailJob.departemen?.nama ?? 'Umum'}
                                </span>
                                <h2 className="mt-1.5 font-heading text-lg font-bold text-slate-900">
                                    {detailJob.judul}
                                </h2>
                            </div>
                            <button
                                type="button"
                                aria-label="Tutup"
                                onClick={() => setDetailJob(null)}
                                className="flex size-8 cursor-pointer items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                            >
                                <X className="size-4" />
                            </button>
                        </div>
                        <div className="space-y-4 p-5 text-sm text-slate-600">
                            <div>
                                <h3 className="mb-1 text-xs font-semibold text-slate-900 uppercase">
                                    {isZh ? '职位描述' : 'Deskripsi Pekerjaan'}
                                </h3>
                                <p className="leading-relaxed whitespace-pre-line">
                                    {detailJob.deskripsi ||
                                        (isZh
                                            ? '暂无详细描述。'
                                            : 'Belum ada deskripsi rinci.')}
                                </p>
                            </div>
                            {detailJob.kualifikasi && (
                                <div className="rounded-xl border border-slate-200/60 bg-slate-50/70 p-4">
                                    <h3 className="mb-1 text-xs font-semibold text-slate-900 uppercase">
                                        {isZh ? '任职要求' : 'Kualifikasi'}
                                    </h3>
                                    <p className="leading-relaxed whitespace-pre-line">
                                        {detailJob.kualifikasi}
                                    </p>
                                </div>
                            )}
                        </div>
                        <div className="grid grid-cols-2 gap-2 border-t border-slate-200/60 px-5 py-3.5 sm:flex sm:justify-end">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => setDetailJob(null)}
                                className="h-9 rounded-xl"
                            >
                                {isZh ? '关闭' : 'Tutup'}
                            </Button>
                            {findActiveApplication(detailJob) ? (
                                <Button
                                    asChild
                                    variant="outline"
                                    size="sm"
                                    className="h-9 rounded-xl border-emerald-200/90 bg-emerald-50/85 text-emerald-700 hover:bg-emerald-100/80"
                                >
                                    <Link href={PORTAL_ROUTES.lamaran}>
                                        <CheckCircle2 className="mr-1.5 size-3.5" />
                                        {locale === 'zh'
                                            ? '查看申请进度'
                                            : 'Lihat Progres Lamaran'}
                                    </Link>
                                </Button>
                            ) : (
                                <Button
                                    type="button"
                                    size="sm"
                                    onClick={() => openApplyModal(detailJob)}
                                    className="h-9 rounded-xl bg-gradient-to-r from-[#0547D4] to-[#2563EB]"
                                >
                                    Lamar Posisi Ini
                                </Button>
                            )}
                        </div>
                    </div>
                </div>
            )}

            {/* APPLY GLASS MODAL */}
            {applyJob && (
                <div
                    role="dialog"
                    aria-modal="true"
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/45 p-4 backdrop-blur-sm"
                    onClick={() => setApplyJob(null)}
                >
                    <form
                        onSubmit={handleApplySubmit}
                        className="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-white/85 bg-white/92 p-5 shadow-2xl backdrop-blur-2xl sm:p-6"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="mb-4 flex items-start justify-between gap-3 border-b border-slate-200/60 pb-4">
                            <div>
                                <p className="text-[11px] font-semibold tracking-wider text-[#0547D4] uppercase">
                                    {isZh ? '快速投递' : 'Lamar Cepat'}
                                </p>
                                <h2 className="mt-0.5 font-heading text-lg font-bold text-slate-900">
                                    {applyJob.judul}
                                </h2>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    {candidate.name} ·{' '}
                                    <span className="font-mono">
                                        {candidate.nik}
                                    </span>
                                </p>
                            </div>
                            <button
                                type="button"
                                aria-label="Tutup"
                                onClick={() => setApplyJob(null)}
                                className="flex size-8 cursor-pointer items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700"
                            >
                                <X className="size-4" />
                            </button>
                        </div>

                        <div className="space-y-4">
                            {(applyForm.errors.posisi ||
                                (
                                    applyForm.errors as Record<
                                        string,
                                        string | undefined
                                    >
                                ).api) && (
                                <div
                                    role="alert"
                                    className="flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700"
                                >
                                    <AlertCircle className="mt-0.5 size-4 shrink-0" />
                                    <span>
                                        {applyForm.errors.posisi ||
                                            (
                                                applyForm.errors as Record<
                                                    string,
                                                    string | undefined
                                                >
                                            ).api}
                                    </span>
                                </div>
                            )}

                            <div className="flex items-start justify-between gap-2.5 rounded-xl border border-blue-200/80 bg-blue-50/70 px-3.5 py-2.5 text-xs text-slate-700">
                                <div className="flex items-start gap-2">
                                    <AlertCircle className="mt-0.5 size-4 shrink-0 text-[#0547D4]" />
                                    <p className="leading-relaxed">
                                        {isZh ? (
                                            <>
                                                以下个人资料自动取自您的{' '}
                                                <strong>个人资料</strong>
                                                。如需修改或补充信息，请前往{' '}
                                                <Link
                                                    href={PORTAL_ROUTES.profil}
                                                    className="font-semibold text-[#0547D4] underline underline-offset-2 hover:text-[#043bb2]"
                                                >
                                                    个人资料页面
                                                </Link>
                                                。
                                            </>
                                        ) : (
                                            <>
                                                Data biodata di bawah diambil
                                                otomatis dari{' '}
                                                <strong>Profil</strong> Anda.
                                                Untuk mengubah atau melengkapi
                                                data, silakan perbarui di{' '}
                                                <Link
                                                    href={PORTAL_ROUTES.profil}
                                                    className="font-semibold text-[#0547D4] underline underline-offset-2 hover:text-[#043bb2]"
                                                >
                                                    Halaman Profil
                                                </Link>
                                                .
                                            </>
                                        )}
                                    </p>
                                </div>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <Label
                                        htmlFor="apply-domisili"
                                        className="text-xs font-semibold text-slate-700"
                                    >
                                        {isZh ? '现居地 *' : 'Domisili *'}
                                    </Label>
                                    <Input
                                        id="apply-domisili"
                                        value={applyForm.data.domisili}
                                        readOnly
                                        placeholder={
                                            isZh
                                                ? '尚未在个人资料中填写'
                                                : 'Belum diisi di Profil'
                                        }
                                        className="mt-1 h-9 cursor-not-allowed rounded-xl bg-slate-100/80 text-slate-600 focus-visible:ring-0"
                                        required
                                    />
                                    {applyForm.errors.domisili && (
                                        <p className="mt-1 text-xs text-red-600">
                                            {applyForm.errors.domisili}
                                        </p>
                                    )}
                                </div>
                                <div>
                                    <Label
                                        htmlFor="apply-edu"
                                        className="text-xs font-semibold text-slate-700"
                                    >
                                        {isZh
                                            ? '最高学历 *'
                                            : 'Pendidikan Terakhir *'}
                                    </Label>
                                    <Input
                                        id="apply-edu"
                                        value={applyForm.data.pendidikan}
                                        readOnly
                                        className="mt-1 h-9 cursor-not-allowed rounded-xl bg-slate-100/80 text-slate-600 focus-visible:ring-0"
                                        required
                                    />
                                    {applyForm.errors.pendidikan && (
                                        <p className="mt-1 text-xs text-red-600">
                                            {applyForm.errors.pendidikan}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div>
                                <Label
                                    htmlFor="apply-exp"
                                    className="text-xs font-semibold text-slate-700"
                                >
                                    {isZh
                                        ? '工作经历（选填）'
                                        : 'Pengalaman Kerja (Opsional)'}
                                </Label>
                                <textarea
                                    id="apply-exp"
                                    value={applyForm.data.pengalaman}
                                    readOnly
                                    placeholder={
                                        isZh
                                            ? '尚未在个人资料中填写'
                                            : 'Belum diisi di Profil'
                                    }
                                    className="mt-1 min-h-[68px] w-full cursor-not-allowed rounded-xl border border-slate-200 bg-slate-100/80 px-3 py-2 text-sm text-slate-600 focus:outline-none"
                                />
                            </div>

                            <div className="space-y-2.5">
                                <div className="flex items-center justify-between gap-2">
                                    <Label className="text-xs font-semibold text-slate-700">
                                        {isZh
                                            ? '个人资料文件（预览）'
                                            : 'Dokumen Profil (Preview)'}
                                    </Label>
                                    <span
                                        className={`rounded-full px-2.5 py-0.5 text-[11px] font-semibold ${
                                            hasCompleteProfileDocs
                                                ? 'bg-emerald-500/15 text-emerald-700'
                                                : 'bg-amber-500/15 text-amber-800'
                                        }`}
                                    >
                                        {uploadedDocsCount}/
                                        {PEMBERKASAN_FILES.length}{' '}
                                        {isZh ? '已保存' : 'Tersimpan'}
                                    </span>
                                </div>

                                <div className="grid grid-cols-2 gap-2">
                                    {PEMBERKASAN_FILES.map((doc) => {
                                        const isUploaded = Boolean(
                                            profileFiles[doc.key],
                                        );
                                        const url =
                                            profileFileUrls[doc.key] ?? null;
                                        const docLabel = isZh
                                            ? doc.labelZh
                                            : doc.label;

                                        if (isUploaded && url) {
                                            return (
                                                <a
                                                    key={doc.key}
                                                    href={url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    className="flex items-center justify-between gap-2 rounded-xl border border-emerald-200/80 bg-emerald-50/50 px-2.5 py-2 text-xs font-medium text-slate-800 transition-colors hover:border-[#0547D4] hover:bg-blue-50/60 hover:text-[#0547D4]"
                                                >
                                                    <span className="flex min-w-0 items-center gap-1.5">
                                                        <FileText className="size-3.5 shrink-0 text-emerald-600" />
                                                        <span className="truncate">
                                                            {docLabel}
                                                        </span>
                                                    </span>
                                                    <ArrowUpRight className="size-3.5 shrink-0 opacity-70" />
                                                </a>
                                            );
                                        }

                                        return (
                                            <div
                                                key={doc.key}
                                                className={`flex items-center justify-between gap-2 rounded-xl border px-2.5 py-2 text-xs ${
                                                    isUploaded
                                                        ? 'border-emerald-200/80 bg-emerald-50/50 text-slate-700'
                                                        : doc.required
                                                          ? 'border-rose-200/80 bg-rose-50/50 text-rose-700'
                                                          : 'border-slate-200/80 bg-slate-50/80 text-slate-400'
                                                }`}
                                            >
                                                <span className="truncate font-medium">
                                                    {docLabel}
                                                </span>
                                                <span className="shrink-0 text-[10px] font-semibold">
                                                    {isUploaded
                                                        ? isZh
                                                            ? '已就绪'
                                                            : 'Siap'
                                                        : doc.required
                                                          ? isZh
                                                            ? '未上传'
                                                            : 'Belum'
                                                          : isZh
                                                            ? '选填'
                                                            : 'Opsional'}
                                                </span>
                                            </div>
                                        );
                                    })}
                                </div>

                                {!canSubmitQuickApply && (
                                    <div className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-200 bg-amber-50/80 px-3 py-2 text-xs text-amber-900">
                                        <span>
                                            {!hasDomisili
                                                ? isZh
                                                    ? '个人资料中的现居地与必填文件尚未完善。'
                                                    : 'Domisili & dokumen wajib di Profil belum lengkap.'
                                                : isZh
                                                  ? `个人资料中仍有 ${missingRequiredDocs.length} 项必填文件未上传。`
                                                  : `Masih ada ${missingRequiredDocs.length} dokumen wajib yang belum diunggah di Profil.`}
                                        </span>
                                        <Link
                                            href={PORTAL_ROUTES.profil}
                                            className="inline-flex items-center gap-1 font-semibold text-[#0547D4] hover:underline"
                                        >
                                            {isZh
                                                ? '完善个人资料'
                                                : 'Lengkapi Profil'}
                                            <ArrowUpRight className="size-3.5" />
                                        </Link>
                                    </div>
                                )}

                                {applyForm.errors.cv && (
                                    <p className="text-xs text-red-600">
                                        {applyForm.errors.cv}
                                    </p>
                                )}
                            </div>

                            <label className="flex cursor-pointer items-start gap-2 text-xs text-slate-600">
                                <input
                                    type="checkbox"
                                    checked={applyForm.data.persetujuan}
                                    onChange={(e) =>
                                        applyForm.setData(
                                            'persetujuan',
                                            e.target.checked,
                                        )
                                    }
                                    className="mt-0.5 size-4 rounded border-slate-300"
                                />
                                <span>
                                    {isZh
                                        ? '本人声明此次应聘所使用的个人资料与文件均真实有效。'
                                        : 'Saya menyatakan data biodata dan dokumen profil yang digunakan untuk lamaran ini adalah benar.'}
                                </span>
                            </label>
                            {applyForm.errors.persetujuan && (
                                <p className="text-xs text-red-600">
                                    {applyForm.errors.persetujuan}
                                </p>
                            )}
                        </div>

                        <div className="mt-5 grid grid-cols-2 gap-2 border-t border-slate-200/60 pt-4 sm:flex sm:justify-end">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => setApplyJob(null)}
                                className="h-9 rounded-xl"
                            >
                                {isZh ? '取消' : 'Batal'}
                            </Button>
                            <Button
                                type="submit"
                                size="sm"
                                disabled={
                                    applyForm.processing || !canSubmitQuickApply
                                }
                                className="h-9 rounded-xl bg-gradient-to-r from-[#0547D4] to-[#2563EB]"
                            >
                                {applyForm.processing ? (
                                    <Loader2 className="mr-1.5 size-3.5 animate-spin" />
                                ) : (
                                    <Send className="mr-1.5 size-3.5" />
                                )}
                                {isZh ? '提交申请' : 'Kirim Lamaran'}
                            </Button>
                        </div>
                    </form>
                </div>
            )}
        </>
    );
}

export default function CandidateLowonganPage(props: CandidatePortalPageProps) {
    return (
        <CandidatePortalLayout
            activeTab="lowongan"
            title={{ id: 'Lowongan Kerja', zh: '招聘职位' }}
            candidate={props.candidate}
            lamarans={props.lamarans}
            pemberkasanMcu={props.pemberkasanMcu}
            riwayatPsikotes={props.riwayatPsikotes}
            lowongans={props.lowongans}
            apiError={props.apiError}
        >
            <LowonganContent {...props} />
        </CandidatePortalLayout>
    );
}
