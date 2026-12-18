import { Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowUpRight,
    CalendarDays,
    Check,
    CheckCircle2,
    Clock,
    MapPin,
    Share2,
    User,
} from 'lucide-react';
import * as React from 'react';
import { useLanguage } from '@/components/language-provider';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { PublicLayout } from '@/layouts/public-layout';
import { DUMMY_NEWS, findDummyNewsBySlug } from '@/lib/berita-data';

interface LiveNewsPost {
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

interface BeritaDetailProps {
    slug: string;
    newsPost?: LiveNewsPost | null;
}

function BeritaDetailContent({ slug, newsPost = null }: BeritaDetailProps) {
    const { locale } = useLanguage();
    const [copied, setCopied] = React.useState(false);

    const dummyArticle = findDummyNewsBySlug(slug);

    const handleCopyLink = async () => {
        try {
            await navigator.clipboard.writeText(window.location.href);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 2000);
        } catch {
            // Abaikan jika browser membatasi clipboard API
        }
    };

    if (newsPost) {
        const plainParagraphs = (newsPost.content || '')
            .replace(/<[^>]+>/g, '\n')
            .split(/\n+/)
            .map((p) => p.trim())
            .filter(Boolean);

        return (
            <article className="bg-white">
                <div className="mx-auto max-w-4xl px-4 pt-10 pb-12 sm:px-6 sm:pt-12">
                    <Link
                        href="/berita"
                        className="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-[#0547D4]"
                    >
                        <ArrowLeft className="size-4" />
                        {locale === 'zh' ? '返回新闻列表' : 'Kembali ke Berita'}
                    </Link>

                    <div className="mt-6 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                        <Badge variant="brand">{newsPost.category || 'Berita'}</Badge>
                        {(newsPost.published_at || newsPost.created_at) && (
                            <span className="inline-flex items-center gap-1">
                                <CalendarDays className="size-3.5" />
                                {(newsPost.published_at || newsPost.created_at || '').slice(0, 10)}
                            </span>
                        )}
                    </div>

                    <h1 className="mt-4 font-heading text-2xl font-bold tracking-tight text-[#0B2545] sm:text-4xl sm:leading-tight">
                        {newsPost.title}
                    </h1>

                    {newsPost.excerpt && (
                        <p className="mt-4 text-base leading-relaxed text-slate-600 sm:text-lg">
                            {newsPost.excerpt}
                        </p>
                    )}

                    <div className="mt-6 flex flex-wrap items-center justify-between gap-4 border-y border-slate-200/80 py-3.5 text-xs text-slate-500">
                        <span className="inline-flex items-center gap-1.5 font-medium text-slate-700">
                            <User className="size-3.5 text-[#0547D4]" />
                            {newsPost.author?.name || 'Tim HR PT Donlim Technology Indonesia'}
                        </span>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={handleCopyLink}
                            className="h-8 gap-1.5 text-xs"
                        >
                            {copied ? (
                                <>
                                    <Check className="size-3.5 text-emerald-600" />
                                    {locale === 'zh' ? '链接已复制' : 'Tautan Disalin'}
                                </>
                            ) : (
                                <>
                                    <Share2 className="size-3.5" />
                                    {locale === 'zh' ? '分享链接' : 'Bagikan'}
                                </>
                            )}
                        </Button>
                    </div>

                    {newsPost.cover_image_url && (
                        <div className="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
                            <img
                                src={newsPost.cover_image_url}
                                alt={newsPost.title}
                                className="max-h-[440px] w-full object-cover"
                            />
                        </div>
                    )}

                    <div className="mt-8 space-y-5 text-[15px] leading-relaxed text-slate-700 sm:text-base sm:leading-8">
                        {plainParagraphs.map((paragraph, idx) => (
                            <p key={idx}>{paragraph}</p>
                        ))}
                    </div>
                </div>
            </article>
        );
    }

    const article = dummyArticle;

    if (!article) {
        return (
            <section className="mx-auto max-w-3xl px-4 py-20 text-center sm:px-6">
                <h1 className="font-heading text-2xl font-bold text-slate-900">
                    {locale === 'zh'
                        ? '未找到该新闻文章'
                        : 'Berita Tidak Ditemukan'}
                </h1>
                <p className="mt-2 text-sm text-slate-600">
                    {locale === 'zh'
                        ? '您访问的文章可能已移除或链接无效。'
                        : 'Artikel yang Anda cari tidak tersedia atau tautan sudah berubah.'}
                </p>
                <div className="mt-6">
                    <Link href="/berita">
                        <Button variant="outline">
                            <ArrowLeft className="mr-1.5 size-4" />
                            {locale === 'zh'
                                ? '返回新闻列表'
                                : 'Kembali ke Berita'}
                        </Button>
                    </Link>
                </div>
            </section>
        );
    }

    const relatedArticles = DUMMY_NEWS.filter(
        (item) => item.slug !== article.slug,
    ).slice(0, 3);

    return (
        <article className="bg-white">
            {/* Top Back & Meta */}
            <div className="mx-auto max-w-4xl px-4 pt-10 pb-8 sm:px-6 sm:pt-12">
                <Link
                    href="/berita"
                    className="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-[#0547D4]"
                >
                    <ArrowLeft className="size-4" />
                    {locale === 'zh' ? '返回新闻列表' : 'Kembali ke Berita'}
                </Link>

                <div className="mt-6 flex flex-wrap items-center gap-3 text-xs text-slate-500">
                    <Badge variant="brand">{article.category[locale]}</Badge>
                    <span className="inline-flex items-center gap-1">
                        <CalendarDays className="size-3.5" />
                        {article.date}
                    </span>
                    <span className="inline-flex items-center gap-1">
                        <Clock className="size-3.5" />
                        {article.readTime[locale]}
                    </span>
                </div>

                <h1 className="mt-4 font-heading text-2xl font-bold tracking-tight text-[#0B2545] sm:text-4xl sm:leading-tight">
                    {article.title[locale]}
                </h1>

                <p className="mt-4 text-base leading-relaxed text-slate-600 sm:text-lg">
                    {article.summary[locale]}
                </p>

                <div className="mt-6 flex flex-wrap items-center justify-between gap-4 border-y border-slate-200/80 py-3.5 text-xs text-slate-500">
                    <div className="flex flex-wrap items-center gap-4">
                        <span className="inline-flex items-center gap-1.5 font-medium text-slate-700">
                            <User className="size-3.5 text-[#0547D4]" />
                            {article.author[locale]}
                        </span>
                        <span className="inline-flex items-center gap-1.5">
                            <MapPin className="size-3.5 text-slate-400" />
                            {article.location}
                        </span>
                    </div>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={handleCopyLink}
                        className="h-8 gap-1.5 text-xs"
                    >
                        {copied ? (
                            <>
                                <Check className="size-3.5 text-emerald-600" />
                                {locale === 'zh'
                                    ? '链接已复制'
                                    : 'Tautan Disalin'}
                            </>
                        ) : (
                            <>
                                <Share2 className="size-3.5" />
                                {locale === 'zh' ? '分享链接' : 'Bagikan'}
                            </>
                        )}
                    </Button>
                </div>

                {/* Cover Image */}
                <div className="mt-8 overflow-hidden rounded-2xl border border-slate-200 bg-slate-100">
                    <img
                        src={article.image}
                        alt={article.title[locale]}
                        className="max-h-[440px] w-full object-cover"
                    />
                </div>

                {/* Article Body */}
                <div className="mt-8 space-y-5 text-[15px] leading-relaxed text-slate-700 sm:text-base sm:leading-8">
                    {article.content[locale].map((paragraph, idx) => (
                        <p key={idx}>{paragraph}</p>
                    ))}
                </div>

                {/* Key Highlights Box */}
                <div className="mt-8 rounded-2xl border border-blue-100 bg-[#F8FAFF] p-6">
                    <h2 className="font-heading text-sm font-semibold tracking-wide text-[#0547D4] uppercase">
                        {locale === 'zh' ? '核心要点' : 'Poin Penting'}
                    </h2>
                    <ul className="mt-3 space-y-2.5">
                        {article.highlights[locale].map((point, idx) => (
                            <li
                                key={idx}
                                className="flex items-start gap-2.5 text-sm text-slate-700"
                            >
                                <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-[#0547D4]" />
                                <span>{point}</span>
                            </li>
                        ))}
                    </ul>
                </div>

                {/* Contextual CTA */}
                <div className="mt-8 flex flex-col items-start justify-between gap-4 rounded-2xl border border-slate-200 bg-slate-50/80 p-6 sm:flex-row sm:items-center">
                    <div>
                        <p className="font-heading text-base font-semibold text-slate-900">
                            {locale === 'zh'
                                ? '想加入 PT Donlim Technology Indonesia？'
                                : 'Tertarik bergabung bersama PT Donlim Technology Indonesia?'}
                        </p>
                        <p className="mt-1 text-sm text-slate-600">
                            {locale === 'zh'
                                ? '查看最新开放职位并在线提交您的简历。'
                                : 'Lihat daftar lowongan aktif dan kirim lamaran Anda secara online.'}
                        </p>
                    </div>
                    <Link href="/karier" className="shrink-0">
                        <Button>
                            {locale === 'zh'
                                ? '查看招聘职位'
                                : 'Lihat Lowongan'}
                            <ArrowUpRight className="ml-1.5 size-4" />
                        </Button>
                    </Link>
                </div>
            </div>

            {/* Related Articles */}
            <div className="border-t border-slate-200/80 bg-slate-50/50">
                <section className="mx-auto max-w-6xl px-4 py-12 sm:px-6">
                    <div className="mb-6 flex items-center justify-between">
                        <h2 className="font-heading text-xl font-bold text-[#0B2545]">
                            {locale === 'zh'
                                ? '更多新闻资讯'
                                : 'Berita Lainnya'}
                        </h2>
                        <Link
                            href="/berita"
                            className="text-sm font-medium text-[#0547D4] hover:underline"
                        >
                            {locale === 'zh' ? '查看全部' : 'Lihat Semua'}
                        </Link>
                    </div>

                    <div className="grid gap-6 md:grid-cols-3">
                        {relatedArticles.map((item) => (
                            <Link
                                key={item.id}
                                href={`/berita/${item.slug}`}
                                className="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs transition-shadow hover:shadow-md"
                            >
                                <div className="h-40 overflow-hidden bg-slate-100">
                                    <img
                                        src={item.image}
                                        alt={item.title[locale]}
                                        loading="lazy"
                                        className="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                    />
                                </div>
                                <div className="flex flex-1 flex-col justify-between p-5">
                                    <div>
                                        <div className="mb-2 flex items-center justify-between gap-2 text-xs text-slate-500">
                                            <Badge variant="secondary">
                                                {item.category[locale]}
                                            </Badge>
                                            <span>{item.date}</span>
                                        </div>
                                        <h3 className="line-clamp-2 font-heading text-base font-semibold text-slate-900 transition-colors group-hover:text-[#0547D4]">
                                            {item.title[locale]}
                                        </h3>
                                    </div>
                                    <span className="mt-4 inline-flex items-center gap-1 text-xs font-semibold text-[#0547D4]">
                                        {locale === 'zh'
                                            ? '阅读全文'
                                            : 'Baca Selengkapnya'}
                                        <ArrowUpRight className="size-3.5" />
                                    </span>
                                </div>
                            </Link>
                        ))}
                    </div>
                </section>
            </div>
        </article>
    );
}

export default function BeritaDetailPage({ slug, newsPost = null }: BeritaDetailProps) {
    const article = findDummyNewsBySlug(slug);
    const title = newsPost
        ? `${newsPost.title} | PT Donlim Technology Indonesia`
        : article
          ? `${article.title.id} | PT Donlim Technology Indonesia`
          : 'Berita | PT Donlim Technology Indonesia';

    return (
        <PublicLayout>
            <Head title={title} />
            <BeritaDetailContent slug={slug} newsPost={newsPost} />
        </PublicLayout>
    );
}
