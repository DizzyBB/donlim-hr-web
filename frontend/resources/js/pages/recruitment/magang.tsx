import { Head, Link } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowUpRight,
    CalendarDays,
    GraduationCap,
    MapPin,
    Users,
    X,
} from 'lucide-react';
import * as React from 'react';
import { useLanguage } from '@/components/language-provider';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { PublicLayout } from '@/layouts/public-layout';

interface LowonganMagangItem {
    id: number;
    judul: string;
    lokasi?: string;
    kuota?: number;
    deskripsi?: string | null;
    kualifikasi?: string | null;
    tanggal_tutup?: string | null;
    departemen?: { id: number; nama: string } | null;
}

interface MagangProps {
    lowongans?: LowonganMagangItem[];
    apiError?: string | null;
}

function MagangContent({ lowongans = [], apiError = null }: MagangProps) {
    const { locale } = useLanguage();
    const [selectedItem, setSelectedItem] =
        React.useState<LowonganMagangItem | null>(null);

    return (
        <section className="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <Badge variant="brand" className="mb-3">
                {locale === 'zh' ? '实习项目' : 'PROGRAM MAGANG'}
            </Badge>
            <h1 className="font-heading text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                {locale === 'zh'
                    ? 'Donlim 青年人才实习计划'
                    : 'Program Pemagangan Industri'}
            </h1>
            <p className="mt-3 max-w-2xl text-slate-600">
                {locale === 'zh'
                    ? '面向高校及职业院校学生，提供真实智能制造产线实践与导师辅导。'
                    : 'Kesempatan belajar langsung di fasilitas manufaktur kelas dunia bagi mahasiswa dan siswa SMK.'}
            </p>

            {apiError && (
                <div className="mt-6 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <AlertCircle className="size-5 shrink-0 text-red-600" />
                    <span>{apiError}</span>
                </div>
            )}

            {lowongans.length === 0 ? (
                <div className="mt-10 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-slate-500">
                    {locale === 'zh'
                        ? '目前暂无开放的实习岗位。'
                        : 'Belum ada program magang yang sedang dibuka saat ini.'}
                </div>
            ) : (
                <div className="mt-10 grid gap-6 md:grid-cols-3">
                    {lowongans.map((item) => (
                        <div
                            key={item.id}
                            className="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-xs transition-shadow hover:shadow-md"
                        >
                            <div>
                                <div className="mb-3 flex items-center justify-between">
                                    <GraduationCap className="size-6 text-[#0547D4]" />
                                    <Badge variant="secondary">
                                        {item.departemen?.nama ??
                                            (locale === 'zh'
                                                ? '实习'
                                                : 'Magang')}
                                    </Badge>
                                </div>
                                <h2 className="font-heading text-lg font-semibold text-slate-900">
                                    {item.judul}
                                </h2>
                                {item.deskripsi && (
                                    <p className="mt-2 line-clamp-3 text-sm text-slate-600">
                                        {item.deskripsi}
                                    </p>
                                )}
                                <div className="mt-3 space-y-1 text-xs text-slate-500">
                                    <p className="flex items-center gap-1.5">
                                        <MapPin className="size-3.5 text-slate-400" />
                                        {item.lokasi ||
                                            'JIPS Demak, Jawa Tengah'}
                                    </p>
                                    {item.kuota && (
                                        <p className="flex items-center gap-1.5">
                                            <Users className="size-3.5 text-slate-400" />
                                            {locale === 'zh'
                                                ? '招收人数'
                                                : 'Kuota'}
                                            : {item.kuota}
                                        </p>
                                    )}
                                    {item.tanggal_tutup && (
                                        <p className="flex items-center gap-1.5">
                                            <CalendarDays className="size-3.5 text-slate-400" />
                                            {locale === 'zh'
                                                ? '截止日期'
                                                : 'Tutup'}
                                            : {item.tanggal_tutup.slice(0, 10)}
                                        </p>
                                    )}
                                </div>
                            </div>
                            <div className="mt-6 flex items-center gap-2 border-t border-slate-100 pt-4">
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() => setSelectedItem(item)}
                                >
                                    {locale === 'zh' ? '详情' : 'Detail'}
                                </Button>
                                <Link
                                    href={`/karier/lamar?posisi=${encodeURIComponent(item.judul)}&lowongan_id=${item.id}`}
                                    className="flex-1"
                                >
                                    <Button size="sm" className="w-full">
                                        {locale === 'zh'
                                            ? '申请实习'
                                            : 'Daftar Magang'}
                                        <ArrowUpRight className="ml-1 size-3.5" />
                                    </Button>
                                </Link>
                            </div>
                        </div>
                    ))}
                </div>
            )}

            {/* Magang Detail Modal */}
            {selectedItem && (
                <div
                    role="dialog"
                    aria-modal="true"
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
                    onClick={() => setSelectedItem(null)}
                >
                    <div
                        className="max-h-[88vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="flex items-start justify-between gap-4 border-b border-slate-100 p-6">
                            <div>
                                <Badge variant="secondary" className="mb-2">
                                    {selectedItem.departemen?.nama ??
                                        (locale === 'zh' ? '实习' : 'Magang')}
                                </Badge>
                                <h2 className="font-heading text-xl font-bold text-slate-900">
                                    {selectedItem.judul}
                                </h2>
                            </div>
                            <button
                                type="button"
                                onClick={() => setSelectedItem(null)}
                                aria-label={locale === 'zh' ? '关闭' : 'Tutup'}
                                className="flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                            >
                                <X className="size-4" />
                            </button>
                        </div>
                        <div className="space-y-4 p-6 text-sm text-slate-600">
                            <div>
                                <h3 className="mb-1.5 font-heading text-sm font-semibold text-slate-900">
                                    {locale === 'zh'
                                        ? '实习说明'
                                        : 'Deskripsi Program'}
                                </h3>
                                <p className="leading-relaxed whitespace-pre-line">
                                    {selectedItem.deskripsi ||
                                        (locale === 'zh'
                                            ? '暂无详细说明。'
                                            : 'Belum ada deskripsi rinci untuk program ini.')}
                                </p>
                            </div>
                            {selectedItem.kualifikasi && (
                                <div className="rounded-xl border border-slate-200/80 bg-slate-50/70 p-4">
                                    <h3 className="mb-1.5 font-heading text-sm font-semibold text-slate-900">
                                        {locale === 'zh'
                                            ? '申请要求'
                                            : 'Kualifikasi'}
                                    </h3>
                                    <p className="leading-relaxed whitespace-pre-line">
                                        {selectedItem.kualifikasi}
                                    </p>
                                </div>
                            )}
                        </div>
                        <div className="flex items-center justify-end gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setSelectedItem(null)}
                            >
                                {locale === 'zh' ? '关闭' : 'Tutup'}
                            </Button>
                            <Link
                                href={`/karier/lamar?posisi=${encodeURIComponent(selectedItem.judul)}&lowongan_id=${selectedItem.id}`}
                            >
                                <Button>
                                    {locale === 'zh'
                                        ? '立即申请实习'
                                        : 'Daftar Magang'}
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

export default function MagangPage(props: MagangProps) {
    return (
        <PublicLayout>
            <Head title="Program Magang | PT Donlim Technology Indonesia" />
            <MagangContent {...props} />
        </PublicLayout>
    );
}
