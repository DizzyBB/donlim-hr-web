import * as React from 'react';
import { Head, Link, router } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowUpRight,
    Briefcase,
    Building2,
    CalendarDays,
    ChevronLeft,
    ChevronRight,
    Loader2,
    MapPin,
    RotateCcw,
    Search,
    Users,
    X,
} from 'lucide-react';
import { PublicLayout } from '@/layouts/public-layout';
import { useLanguage } from '@/components/language-provider';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

interface DepartemenItem {
    id: number;
    nama: string;
}

interface LowonganItem {
    id: number;
    judul: string;
    tipe?: string;
    lokasi?: string;
    kuota?: number;
    deskripsi?: string | null;
    kualifikasi?: string | null;
    tanggal_tutup?: string | null;
    departemen?: { id: number; nama: string } | null;
    posisi?: { id: number; nama: string } | null;
}

interface KarierProps {
    lowongans?: LowonganItem[];
    departemens?: DepartemenItem[];
    search?: string;
    selectedDepartemenId?: number | null;
    apiError?: string | null;
}

const TIPE_LABELS: Record<string, { id: string; zh: string }> = {
    full_time: { id: 'Full-time', zh: '全职' },
    magang: { id: 'Magang', zh: '实习' },
    kontrak: { id: 'Kontrak', zh: '合同工' },
};

function KarierContent({
    lowongans = [],
    departemens = [],
    search: initialSearch = '',
    selectedDepartemenId = null,
    apiError = null,
}: KarierProps) {
    const { locale } = useLanguage();
    const [query, setQuery] = React.useState(initialSearch);
    const [loading, setLoading] = React.useState(false);
    const [selectedJob, setSelectedJob] = React.useState<LowonganItem | null>(
        null,
    );
    const deptScrollRef = React.useRef<HTMLDivElement>(null);
    const [canScrollLeft, setCanScrollLeft] = React.useState(false);
    const [canScrollRight, setCanScrollRight] = React.useState(false);

    const hasActiveFilter =
        selectedDepartemenId !== null || initialSearch.trim() !== '';
    const selectedDeptName = React.useMemo(
        () =>
            departemens.find((d) => d.id === selectedDepartemenId)?.nama ??
            null,
        [departemens, selectedDepartemenId],
    );

    const updateScrollIndicators = React.useCallback(() => {
        const el = deptScrollRef.current;
        if (!el) return;
        setCanScrollLeft(el.scrollLeft > 4);
        setCanScrollRight(el.scrollLeft + el.clientWidth < el.scrollWidth - 4);
    }, []);

    React.useEffect(() => {
        updateScrollIndicators();
        window.addEventListener('resize', updateScrollIndicators);
        return () =>
            window.removeEventListener('resize', updateScrollIndicators);
    }, [departemens, updateScrollIndicators]);

    const scrollDepartments = (direction: 'left' | 'right') => {
        const el = deptScrollRef.current;
        if (!el) return;
        el.scrollBy({
            left: direction === 'left' ? -240 : 240,
            behavior: 'smooth',
        });
    };

    const navigateFilter = (nextSearch: string, nextDeptId: number | null) => {
        setLoading(true);
        const params: Record<string, string | number> = {};
        if (nextSearch.trim()) params.search = nextSearch.trim();
        if (nextDeptId) params.departemen_id = nextDeptId;

        router.get('/karier', params, {
            preserveState: true,
            preserveScroll: true,
            onFinish: () => setLoading(false),
        });
    };

    const handleSearch = (e: React.FormEvent) => {
        e.preventDefault();
        navigateFilter(query, selectedDepartemenId);
    };

    const handleResetFilters = () => {
        setQuery('');
        navigateFilter('', null);
    };

    return (
        <section className="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <div className="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div className="max-w-2xl">
                    <Badge variant="brand" className="mb-3">
                        {locale === 'zh'
                            ? '招聘中心'
                            : 'DONLIM RECRUITMENT CENTER'}
                    </Badge>
                    <h1 className="font-heading text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                        {locale === 'zh' ? '探索职业机会' : 'Lowongan Karier'}
                    </h1>
                    <p className="mt-3 text-slate-600">
                        {locale === 'zh'
                            ? '加入 PT Donlim Technology Indonesia，在现代化智能制造基地开启您的职业新篇章。'
                            : 'Temukan posisi yang sedang dibuka di PT Donlim Technology Indonesia dan kirim lamaran Anda secara online.'}
                    </p>
                </div>
                <Link href="/status-lamaran" className="shrink-0">
                    <Button variant="outline" className="w-full sm:w-auto">
                        {locale === 'zh'
                            ? '查询应聘进度 (NIK)'
                            : 'Cek Status Lamaran (NIK)'}
                    </Button>
                </Link>
            </div>

            {apiError && (
                <div className="mb-6 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <AlertCircle className="size-5 shrink-0 text-red-600" />
                    <span>{apiError}</span>
                </div>
            )}

            {/* Unified Search & Department Filter Toolbar */}
            <div className="mb-8 rounded-2xl border border-slate-200/90 bg-white p-4 shadow-xs sm:p-5">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <form onSubmit={handleSearch} className="flex flex-1 gap-2">
                        <div className="relative flex-1">
                            <Search className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                            <Input
                                value={query}
                                onChange={(e) => setQuery(e.target.value)}
                                placeholder={
                                    locale === 'zh'
                                        ? '按职位名称或关键词搜索...'
                                        : 'Cari posisi atau kata kunci...'
                                }
                                className="h-10 pr-9 pl-10"
                            />
                            {query !== '' && (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setQuery('');
                                        if (initialSearch !== '') {
                                            navigateFilter(
                                                '',
                                                selectedDepartemenId,
                                            );
                                        }
                                    }}
                                    aria-label={
                                        locale === 'zh'
                                            ? '清除搜索'
                                            : 'Hapus pencarian'
                                    }
                                    className="absolute top-1/2 right-2.5 -translate-y-1/2 rounded-full p-1 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-600"
                                >
                                    <X className="size-3.5" />
                                </button>
                            )}
                        </div>
                        <Button
                            type="submit"
                            disabled={loading}
                            className="h-10 px-5"
                        >
                            {loading ? (
                                <Loader2 className="size-4 animate-spin" />
                            ) : locale === 'zh' ? (
                                '搜索'
                            ) : (
                                'Cari'
                            )}
                        </Button>
                    </form>
                </div>

                {departemens.length > 0 && (
                    <div className="mt-4 border-t border-slate-100 pt-4">
                        <div className="mb-2.5 flex items-center justify-between gap-2">
                            <div className="flex items-center gap-1.5 text-xs font-semibold tracking-wide text-slate-500 uppercase">
                                <Building2 className="size-3.5 text-slate-400" />
                                <span>
                                    {locale === 'zh'
                                        ? '按部门筛选'
                                        : 'Filter Departemen'}
                                </span>
                            </div>
                            <div className="flex items-center gap-3 text-xs text-slate-500">
                                <span>
                                    {locale === 'zh'
                                        ? `共 ${lowongans.length} 个职位`
                                        : `${lowongans.length} lowongan ditemukan`}
                                </span>
                                {hasActiveFilter && (
                                    <button
                                        type="button"
                                        onClick={handleResetFilters}
                                        className="inline-flex cursor-pointer items-center gap-1 font-medium text-[#0547D4] transition-colors hover:text-[#0437A6]"
                                    >
                                        <RotateCcw className="size-3" />
                                        {locale === 'zh'
                                            ? '重置筛选'
                                            : 'Reset Filter'}
                                    </button>
                                )}
                            </div>
                        </div>

                        <div className="relative flex items-center">
                            {canScrollLeft && (
                                <button
                                    type="button"
                                    onClick={() => scrollDepartments('left')}
                                    aria-label={
                                        locale === 'zh'
                                            ? '向左滚动'
                                            : 'Geser ke kiri'
                                    }
                                    className="absolute left-0 z-10 flex size-8 cursor-pointer items-center justify-center rounded-full border border-slate-200 bg-white/95 text-slate-600 shadow-sm backdrop-blur-xs transition-colors hover:bg-slate-50 hover:text-slate-900"
                                >
                                    <ChevronLeft className="size-4" />
                                </button>
                            )}

                            <div
                                ref={deptScrollRef}
                                onScroll={updateScrollIndicators}
                                role="group"
                                aria-label={
                                    locale === 'zh'
                                        ? '按部门筛选'
                                        : 'Filter Departemen'
                                }
                                className={`flex [scrollbar-width:none] flex-nowrap items-center gap-2 overflow-x-auto py-0.5 [&::-webkit-scrollbar]:hidden ${
                                    canScrollLeft ? 'pl-10' : ''
                                } ${canScrollRight ? 'pr-10' : ''}`}
                            >
                                <button
                                    type="button"
                                    aria-pressed={selectedDepartemenId === null}
                                    onClick={() => navigateFilter(query, null)}
                                    className={`shrink-0 cursor-pointer rounded-full border px-3.5 py-1.5 text-[13px] font-medium whitespace-nowrap transition-all ${
                                        selectedDepartemenId === null
                                            ? 'border-[#0547D4] bg-[#0547D4] text-white shadow-sm shadow-[#0547D4]/20'
                                            : 'border-slate-200 bg-slate-50/70 text-slate-700 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900'
                                    }`}
                                >
                                    {locale === 'zh'
                                        ? '全部部门'
                                        : 'Semua Departemen'}
                                </button>
                                {departemens.map((d) => {
                                    const isActive =
                                        selectedDepartemenId === d.id;
                                    return (
                                        <button
                                            key={d.id}
                                            type="button"
                                            aria-pressed={isActive}
                                            onClick={() =>
                                                navigateFilter(query, d.id)
                                            }
                                            className={`shrink-0 cursor-pointer rounded-full border px-3.5 py-1.5 text-[13px] font-medium whitespace-nowrap transition-all ${
                                                isActive
                                                    ? 'border-[#0547D4] bg-[#0547D4] text-white shadow-sm shadow-[#0547D4]/20'
                                                    : 'border-slate-200 bg-slate-50/70 text-slate-700 hover:border-slate-300 hover:bg-slate-100 hover:text-slate-900'
                                            }`}
                                        >
                                            {d.nama}
                                        </button>
                                    );
                                })}
                            </div>

                            {canScrollRight && (
                                <button
                                    type="button"
                                    onClick={() => scrollDepartments('right')}
                                    aria-label={
                                        locale === 'zh'
                                            ? '向右滚动'
                                            : 'Geser ke kanan'
                                    }
                                    className="absolute right-0 z-10 flex size-8 cursor-pointer items-center justify-center rounded-full border border-slate-200 bg-white/95 text-slate-600 shadow-sm backdrop-blur-xs transition-colors hover:bg-slate-50 hover:text-slate-900"
                                >
                                    <ChevronRight className="size-4" />
                                </button>
                            )}
                        </div>
                    </div>
                )}
            </div>

            {loading ? (
                <div className="flex items-center justify-center py-12 text-slate-500">
                    <Loader2 className="mr-2 size-5 animate-spin" />
                    {locale === 'zh'
                        ? '正在加载职位数据...'
                        : 'Memuat data lowongan dari HR API...'}
                </div>
            ) : lowongans.length === 0 ? (
                <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                    <p className="text-sm font-medium text-slate-700">
                        {hasActiveFilter
                            ? locale === 'zh'
                                ? `未找到符合条件的职位${selectedDeptName ? `（${selectedDeptName}）` : ''}。`
                                : `Tidak ada lowongan yang cocok${selectedDeptName ? ` di departemen ${selectedDeptName}` : ''}.`
                            : locale === 'zh'
                              ? '目前暂无开放的招聘职位。'
                              : 'Belum ada lowongan kerja yang sedang dibuka saat ini.'}
                    </p>
                    {hasActiveFilter && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={handleResetFilters}
                            className="mt-4"
                        >
                            <RotateCcw className="mr-1.5 size-3.5" />
                            {locale === 'zh'
                                ? '查看全部职位'
                                : 'Tampilkan Semua Lowongan'}
                        </Button>
                    )}
                </div>
            ) : (
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {lowongans.map((job) => {
                        const tipeLabel =
                            TIPE_LABELS[job.tipe ?? 'full_time']?.[locale] ??
                            job.tipe ??
                            'Full-time';

                        return (
                            <div
                                key={job.id}
                                className="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-xs transition-shadow hover:shadow-md"
                            >
                                <div>
                                    <div className="mb-3 flex items-center justify-between gap-2">
                                        <Badge variant="secondary">
                                            {job.departemen?.nama ??
                                                job.posisi?.nama ??
                                                'Umum'}
                                        </Badge>
                                        <span className="text-xs font-medium text-[#0547D4]">
                                            {tipeLabel}
                                        </span>
                                    </div>
                                    <h2 className="font-heading text-xl font-semibold text-slate-900">
                                        {job.judul}
                                    </h2>
                                    {job.deskripsi && (
                                        <p className="mt-2 line-clamp-2 text-sm text-slate-600">
                                            {job.deskripsi}
                                        </p>
                                    )}
                                    <div className="mt-3 space-y-1 text-xs text-slate-500">
                                        <p className="flex items-center gap-1.5">
                                            <MapPin className="size-3.5 text-slate-400" />
                                            {job.lokasi ||
                                                'JIPS Demak, Jawa Tengah'}
                                        </p>
                                        {job.kuota && (
                                            <p className="flex items-center gap-1.5">
                                                <Users className="size-3.5 text-slate-400" />
                                                {locale === 'zh'
                                                    ? '招聘人数'
                                                    : 'Kuota'}
                                                : {job.kuota}
                                            </p>
                                        )}
                                        {job.tanggal_tutup && (
                                            <p className="flex items-center gap-1.5">
                                                <CalendarDays className="size-3.5 text-slate-400" />
                                                {locale === 'zh'
                                                    ? '截止日期'
                                                    : 'Tutup'}
                                                :{' '}
                                                {job.tanggal_tutup.slice(0, 10)}
                                            </p>
                                        )}
                                    </div>
                                </div>
                                <div className="mt-6 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4">
                                    <span className="flex min-w-0 items-center gap-1.5 text-xs text-slate-500">
                                        <Briefcase className="size-3.5 shrink-0" />
                                        <span className="truncate">
                                            PT Donlim Indonesia
                                        </span>
                                    </span>
                                    <div className="flex shrink-0 items-center gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => setSelectedJob(job)}
                                        >
                                            {locale === 'zh'
                                                ? '详情'
                                                : 'Detail'}
                                        </Button>
                                        <Link
                                            href={`/karier/lamar?posisi=${encodeURIComponent(job.judul)}&lowongan_id=${job.id}`}
                                        >
                                            <Button size="sm">
                                                {locale === 'zh'
                                                    ? '立即申请'
                                                    : 'Lamar'}
                                                <ArrowUpRight className="ml-1 size-3.5" />
                                            </Button>
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        );
                    })}
                </div>
            )}

            {/* Job Detail Modal */}
            {selectedJob && (
                <div
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="job-detail-modal-title"
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
                    onClick={() => setSelectedJob(null)}
                >
                    <div
                        className="max-h-[88vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="flex items-start justify-between gap-4 border-b border-slate-100 p-6">
                            <div>
                                <div className="mb-2 flex flex-wrap items-center gap-2">
                                    <Badge variant="secondary">
                                        {selectedJob.departemen?.nama ??
                                            selectedJob.posisi?.nama ??
                                            'Umum'}
                                    </Badge>
                                    <Badge variant="brand">
                                        {TIPE_LABELS[
                                            selectedJob.tipe ?? 'full_time'
                                        ]?.[locale] ??
                                            selectedJob.tipe ??
                                            'Full-time'}
                                    </Badge>
                                </div>
                                <h2
                                    id="job-detail-modal-title"
                                    className="font-heading text-xl font-bold text-slate-900 sm:text-2xl"
                                >
                                    {selectedJob.judul}
                                </h2>
                                <div className="mt-2.5 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-500">
                                    <span className="inline-flex items-center gap-1">
                                        <MapPin className="size-3.5 text-slate-400" />
                                        {selectedJob.lokasi ||
                                            'JIPS Demak, Jawa Tengah'}
                                    </span>
                                    {selectedJob.kuota && (
                                        <span className="inline-flex items-center gap-1">
                                            <Users className="size-3.5 text-slate-400" />
                                            {locale === 'zh'
                                                ? '招聘人数'
                                                : 'Kuota'}
                                            : {selectedJob.kuota}
                                        </span>
                                    )}
                                    {selectedJob.tanggal_tutup && (
                                        <span className="inline-flex items-center gap-1">
                                            <CalendarDays className="size-3.5 text-slate-400" />
                                            {locale === 'zh'
                                                ? '截止日期'
                                                : 'Batas Lamaran'}
                                            :{' '}
                                            {selectedJob.tanggal_tutup.slice(
                                                0,
                                                10,
                                            )}
                                        </span>
                                    )}
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={() => setSelectedJob(null)}
                                aria-label={locale === 'zh' ? '关闭' : 'Tutup'}
                                className="flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition-colors hover:bg-slate-100 hover:text-slate-900"
                            >
                                <X className="size-4" />
                            </button>
                        </div>

                        <div className="space-y-5 p-6 text-sm text-slate-600">
                            <div>
                                <h3 className="mb-2 font-heading text-sm font-semibold text-slate-900">
                                    {locale === 'zh'
                                        ? '职位描述'
                                        : 'Deskripsi Pekerjaan'}
                                </h3>
                                <p className="leading-relaxed whitespace-pre-line">
                                    {selectedJob.deskripsi ||
                                        (locale === 'zh'
                                            ? '暂无详细职位描述。'
                                            : 'Belum ada deskripsi rinci untuk posisi ini.')}
                                </p>
                            </div>

                            {selectedJob.kualifikasi && (
                                <div className="rounded-xl border border-slate-200/80 bg-slate-50/70 p-4">
                                    <h3 className="mb-2 font-heading text-sm font-semibold text-slate-900">
                                        {locale === 'zh'
                                            ? '任职要求'
                                            : 'Kualifikasi'}
                                    </h3>
                                    <p className="leading-relaxed whitespace-pre-line">
                                        {selectedJob.kualifikasi}
                                    </p>
                                </div>
                            )}
                        </div>

                        <div className="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setSelectedJob(null)}
                            >
                                {locale === 'zh' ? '关闭' : 'Tutup'}
                            </Button>
                            <Link
                                href={`/karier/lamar?posisi=${encodeURIComponent(selectedJob.judul)}&lowongan_id=${selectedJob.id}`}
                            >
                                <Button>
                                    {locale === 'zh'
                                        ? '立即申请此职位'
                                        : 'Lamar Posisi Ini'}
                                    <ArrowUpRight className="ml-1.5 size-4" />
                                </Button>
                            </Link>
                        </div>
                    </div>
                </div>
            )}
        </section>
    );
}

export default function KarierPage(props: KarierProps) {
    return (
        <PublicLayout>
            <Head title="Karier & Lowongan | PT Donlim Technology Indonesia" />
            <KarierContent {...props} />
        </PublicLayout>
    );
}
