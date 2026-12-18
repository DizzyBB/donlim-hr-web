import { Head, Link } from '@inertiajs/react';
import { AlertCircle, ArrowUpRight, CalendarDays, Clock } from 'lucide-react';
import * as React from 'react';
import { useLanguage } from '@/components/language-provider';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { PublicLayout } from '@/layouts/public-layout';
import { CATEGORY_TABS, DUMMY_NEWS } from '@/lib/berita-data';

interface NewsPostItem {
    id: number;
    title: string;
    slug: string;
    category?: string | null;
    excerpt?: string | null;
    content?: string | null;
    cover_image_url?: string | null;
    published_at?: string | null;
    created_at?: string | null;
    author?: { name?: string } | null;
}

interface DocumentItem {
    id: number;
    name?: string;
    title?: string;
    judul?: string;
    category?: string;
    kategori?: string;
    description?: string;
    ringkasan?: string;
    created_at?: string;
}

interface BeritaProps {
    newsPosts?: NewsPostItem[];
    documents?: DocumentItem[];
    apiError?: string | null;
}

function BeritaContent({ newsPosts = [], documents = [], apiError = null }: BeritaProps) {
    const { locale } = useLanguage();
    const [activeCategory, setActiveCategory] = React.useState<string>('all');

    const hasLiveNews = newsPosts.length > 0;
    const hasLiveDocs = !hasLiveNews && documents.length > 0;

    const filteredDummy = React.useMemo(() => {
        if (activeCategory === 'all') {
            return DUMMY_NEWS;
        }
        return DUMMY_NEWS.filter((item) => item.categoryKey === activeCategory);
    }, [activeCategory]);

    const featured = filteredDummy[0] ?? null;
    const restArticles = filteredDummy.slice(1);

    return (
        <section className="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            {/* Header */}
            <div className="mb-8 max-w-2xl">
                <div className="mb-3 flex items-center gap-2.5">
                    <span
                        className="h-0.5 w-5 rounded-full bg-amber-500"
                        aria-hidden="true"
                    />
                    <span className="text-xs font-semibold tracking-[0.14em] text-[#0547D4] uppercase">
                        {locale === 'zh' ? '新闻动态' : 'BERITA & PENGUMUMAN'}
                    </span>
                </div>
                <h1 className="font-heading text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                    {locale === 'zh'
                        ? '最新招聘与企业资讯'
                        : 'Berita & Informasi Terkini'}
                </h1>
                <p className="mt-3 text-slate-600">
                    {locale === 'zh'
                        ? '了解 PT Donlim Technology Indonesia 的最新招聘公告、校企合作动态与园区制造新闻。'
                        : 'Ikuti informasi terbaru seputar rekrutmen, kemitraan kampus, pelatihan, dan perkembangan PT Donlim Technology Indonesia.'}
                </p>
            </div>

            {apiError && hasLiveDocs && (
                <div className="mb-6 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <AlertCircle className="size-5 shrink-0 text-red-600" />
                    <span>{apiError}</span>
                </div>
            )}

            {hasLiveNews ? (
                <div className="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    {newsPosts.map((post) => (
                        <article
                            key={post.id}
                            className="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs transition-shadow hover:shadow-md"
                        >
                            {post.cover_image_url && (
                                <Link
                                    href={`/berita/${post.slug}`}
                                    className="block h-44 overflow-hidden bg-slate-100"
                                >
                                    <img
                                        src={post.cover_image_url}
                                        alt={post.title}
                                        loading="lazy"
                                        className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                    />
                                </Link>
                            )}
                            <div className="flex flex-1 flex-col justify-between p-6">
                                <div>
                                    <div className="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                        <Badge variant="brand">
                                            {post.category || 'Berita'}
                                        </Badge>
                                        {(post.published_at || post.created_at) && (
                                            <span className="inline-flex items-center gap-1">
                                                <CalendarDays className="size-3.5" />
                                                {(post.published_at || post.created_at || '').slice(0, 10)}
                                            </span>
                                        )}
                                    </div>
                                    <Link href={`/berita/${post.slug}`}>
                                        <h2 className="font-heading text-lg font-semibold text-slate-900 transition-colors group-hover:text-[#0547D4]">
                                            {post.title}
                                        </h2>
                                    </Link>
                                    {post.excerpt && (
                                        <p className="mt-2 line-clamp-3 text-sm leading-relaxed text-slate-600">
                                            {post.excerpt}
                                        </p>
                                    )}
                                </div>
                                <div className="mt-5 flex items-center justify-between border-t border-slate-100 pt-4">
                                    <span className="text-xs text-slate-500">
                                        {post.author?.name || 'Tim HR Donlim'}
                                    </span>
                                    <Link
                                        href={`/berita/${post.slug}`}
                                        className="inline-flex items-center gap-1 text-xs font-semibold text-[#0547D4] hover:underline"
                                    >
                                        {locale === 'zh' ? '阅读全文' : 'Baca Selengkapnya'}
                                        <ArrowUpRight className="size-3.5" />
                                    </Link>
                                </div>
                            </div>
                        </article>
                    ))}
                </div>
            ) : hasLiveDocs ? (
                <div className="mt-8 grid gap-6 md:grid-cols-2">
                    {documents.map((item) => (
                        <article
                            key={item.id}
                            className="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs transition-shadow hover:shadow-md"
                        >
                            <div className="mb-3 flex items-center justify-between">
                                <Badge variant="secondary">
                                    {item.category ?? item.kategori ?? 'Info'}
                                </Badge>
                                {item.created_at && (
                                    <span className="flex items-center gap-1.5 text-xs text-slate-500">
                                        <CalendarDays className="size-3.5" />
                                        {item.created_at.slice(0, 10)}
                                    </span>
                                )}
                            </div>
                            <h2 className="font-heading text-lg font-semibold text-slate-900">
                                {item.title ??
                                    item.judul ??
                                    item.name ??
                                    `Dokumen #${item.id}`}
                            </h2>
                            {(item.description ?? item.ringkasan) && (
                                <p className="mt-2 text-sm text-slate-600">
                                    {item.description ?? item.ringkasan}
                                </p>
                            )}
                        </article>
                    ))}
                </div>
            ) : (
                <>
                    {/* Category Filter Bar */}
                    <div
                        role="group"
                        aria-label={
                            locale === 'zh'
                                ? '新闻分类筛选'
                                : 'Filter kategori berita'
                        }
                        className="mb-8 flex flex-wrap items-center gap-2"
                    >
                        {CATEGORY_TABS.map((tab) => {
                            const isActive = activeCategory === tab.key;
                            return (
                                <button
                                    key={tab.key}
                                    type="button"
                                    aria-pressed={isActive}
                                    onClick={() => setActiveCategory(tab.key)}
                                    className={`cursor-pointer rounded-full border px-3.5 py-1.5 text-[13px] font-medium transition-all ${
                                        isActive
                                            ? 'border-[#0547D4] bg-[#0547D4] text-white shadow-xs'
                                            : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50'
                                    }`}
                                >
                                    {locale === 'zh' ? tab.zh : tab.id}
                                </button>
                            );
                        })}
                    </div>

                    {/* Featured Article */}
                    {featured && (
                        <article className="mb-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs transition-shadow hover:shadow-md md:grid md:grid-cols-12">
                            <Link
                                href={`/berita/${featured.slug}`}
                                className="relative block h-56 overflow-hidden bg-slate-100 md:col-span-5 md:h-auto"
                            >
                                <img
                                    src={featured.image}
                                    alt={featured.title[locale]}
                                    className="h-full w-full object-cover transition-transform duration-500 hover:scale-105"
                                />
                            </Link>
                            <div className="flex flex-col justify-between p-6 sm:p-8 md:col-span-7">
                                <div>
                                    <div className="mb-3 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                                        <Badge variant="brand">
                                            {featured.category[locale]}
                                        </Badge>
                                        <span className="inline-flex items-center gap-1">
                                            <CalendarDays className="size-3.5" />
                                            {featured.date}
                                        </span>
                                        <span className="inline-flex items-center gap-1">
                                            <Clock className="size-3.5" />
                                            {featured.readTime[locale]}
                                        </span>
                                    </div>
                                    <Link href={`/berita/${featured.slug}`}>
                                        <h2 className="font-heading text-xl font-bold tracking-tight text-slate-900 transition-colors hover:text-[#0547D4] sm:text-2xl">
                                            {featured.title[locale]}
                                        </h2>
                                    </Link>
                                    <p className="mt-3 text-sm leading-relaxed text-slate-600">
                                        {featured.summary[locale]}
                                    </p>
                                </div>
                                <div className="mt-6">
                                    <Link href={`/berita/${featured.slug}`}>
                                        <Button variant="outline" size="sm">
                                            {locale === 'zh'
                                                ? '阅读全文'
                                                : 'Baca Selengkapnya'}
                                            <ArrowUpRight className="ml-1 size-3.5" />
                                        </Button>
                                    </Link>
                                </div>
                            </div>
                        </article>
                    )}

                    {/* Remaining Articles Grid */}
                    {restArticles.length > 0 && (
                        <div className="grid gap-6 md:grid-cols-2">
                            {restArticles.map((item) => (
                                <article
                                    key={item.id}
                                    className="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs transition-shadow hover:shadow-md"
                                >
                                    <Link
                                        href={`/berita/${item.slug}`}
                                        className="block h-44 overflow-hidden bg-slate-100"
                                    >
                                        <img
                                            src={item.image}
                                            alt={item.title[locale]}
                                            loading="lazy"
                                            className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                        />
                                    </Link>
                                    <div className="flex flex-1 flex-col justify-between p-6">
                                        <div>
                                            <div className="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                                <Badge variant="secondary">
                                                    {item.category[locale]}
                                                </Badge>
                                                <span className="inline-flex items-center gap-1">
                                                    <CalendarDays className="size-3.5" />
                                                    {item.date}
                                                </span>
                                            </div>
                                            <Link href={`/berita/${item.slug}`}>
                                                <h3 className="font-heading text-lg font-semibold text-slate-900 transition-colors group-hover:text-[#0547D4]">
                                                    {item.title[locale]}
                                                </h3>
                                            </Link>
                                            <p className="mt-2 line-clamp-3 text-sm leading-relaxed text-slate-600">
                                                {item.summary[locale]}
                                            </p>
                                        </div>
                                        <div className="mt-5 flex items-center justify-between border-t border-slate-100 pt-4">
                                            <span className="inline-flex items-center gap-1 text-xs text-slate-500">
                                                <Clock className="size-3.5" />
                                                {item.readTime[locale]}
                                            </span>
                                            <Link
                                                href={`/berita/${item.slug}`}
                                                className="inline-flex items-center gap-1 text-xs font-semibold text-[#0547D4] hover:underline"
                                            >
                                                {locale === 'zh'
                                                    ? '阅读全文'
                                                    : 'Baca Selengkapnya'}
                                                <ArrowUpRight className="size-3.5" />
                                            </Link>
                                        </div>
                                    </div>
                                </article>
                            ))}
                        </div>
                    )}
                </>
            )}
        </section>
    );
}

export default function BeritaPage(props: BeritaProps) {
    return (
        <PublicLayout>
            <Head title="Berita | PT Donlim Technology Indonesia" />
            <BeritaContent {...props} />
        </PublicLayout>
    );
}
