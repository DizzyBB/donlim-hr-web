'use client';

import * as React from 'react';
import { Image } from '@/components/ui/image';
import { AnimatePresence, motion } from 'motion/react';
import {
    ArrowRight,
    CheckCircle2,
    Coffee,
    Flame,
    Globe2,
    LayoutGrid,
    Utensils,
    Zap,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useLanguage } from '@/components/language-provider';
import { INDUSTRIAL_EASE, Reveal } from '@/components/ui/motion-primitives';
import type {
    ProductCatalogItem,
    ProductFilterCategory,
} from '@/lib/company-data';

const categoryIcons: Record<
    ProductFilterCategory['icon'],
    React.ComponentType<{ className?: string }>
> = {
    grid: LayoutGrid,
    coffee: Coffee,
    flame: Flame,
    zap: Zap,
    utensils: Utensils,
};

interface ProductsTabsSectionProps {
    onSelectInquiryTopic: (topic: string) => void;
}

export function ProductsTabsSection({
    onSelectInquiryTopic,
}: ProductsTabsSectionProps) {
    const { locale, t } = useLanguage();
    const [activeCategory, setActiveCategory] = React.useState<string>('all');
    const [selectedProductId, setSelectedProductId] = React.useState<
        string | null
    >(null);

    const categoryCounts = React.useMemo(() => {
        const counts: Record<string, number> = { all: t.products.items.length };
        for (const item of t.products.items) {
            counts[item.categoryId] = (counts[item.categoryId] ?? 0) + 1;
        }
        return counts;
    }, [t.products.items]);

    const filteredItems = React.useMemo(() => {
        if (activeCategory === 'all') return t.products.items;
        return t.products.items.filter(
            (item) => item.categoryId === activeCategory,
        );
    }, [activeCategory, t.products.items]);

    const selectedProduct: ProductCatalogItem | null = React.useMemo(() => {
        if (!selectedProductId) return null;
        return (
            t.products.items.find((item) => item.id === selectedProductId) ??
            null
        );
    }, [selectedProductId, t.products.items]);

    const handleRequestSpec = () => {
        setSelectedProductId(null);
        onSelectInquiryTopic('b2b-oem');
        const contactEl = document.getElementById('contact');
        contactEl?.scrollIntoView({ behavior: 'smooth' });
    };

    return (
        <section
            id="products"
            className="border-b border-slate-200 bg-white py-20 lg:py-28"
        >
            <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                {/* Centered Editorial Header (Wavin /id/c style) */}
                <Reveal className="mx-auto max-w-2xl text-left md:text-center">
                    <Badge variant="brand" className="mb-4">
                        {t.products.eyebrow}
                    </Badge>
                    <h2 className="font-heading text-3xl leading-[1.14] font-semibold tracking-tight text-[#020617] sm:text-4xl lg:text-[2.65rem]">
                        {t.products.title}
                    </h2>
                    <p className="mt-5 text-base leading-relaxed text-slate-600 sm:text-lg">
                        {t.products.subtitle}
                    </p>
                </Reveal>

                {/* Compact Pill Category Filter Tabs */}
                <Reveal delay={0.08} className="mt-8 md:mt-10">
                    <div
                        role="tablist"
                        aria-label={t.products.title}
                        className="-mx-4 flex gap-2 overflow-x-auto px-4 pb-2 sm:mx-0 sm:px-0 md:flex-wrap md:justify-center md:overflow-visible md:pb-0"
                    >
                        {t.products.categories.map((category) => {
                            const Icon = categoryIcons[category.icon];
                            const isActive = activeCategory === category.id;
                            const count = categoryCounts[category.id] ?? 0;
                            return (
                                <button
                                    key={category.id}
                                    type="button"
                                    role="tab"
                                    aria-selected={isActive}
                                    onClick={() =>
                                        setActiveCategory(category.id)
                                    }
                                    className={cn(
                                        'relative inline-flex shrink-0 cursor-pointer items-center gap-2 rounded-full border px-4 py-2.5 text-sm font-medium transition-all duration-200 focus-visible:ring-2 focus-visible:ring-[#0547D4] focus-visible:outline-none',
                                        isActive
                                            ? 'border-[#0547D4] text-white shadow-sm shadow-blue-600/20'
                                            : 'border-slate-200 bg-slate-50/70 text-slate-700 hover:border-slate-300 hover:bg-white hover:text-[#020617]',
                                    )}
                                >
                                    {isActive && (
                                        <motion.span
                                            layoutId="product-category-tile-bg"
                                            transition={{
                                                type: 'spring',
                                                stiffness: 420,
                                                damping: 34,
                                            }}
                                            className="absolute inset-0 rounded-full bg-[#0547D4]"
                                        />
                                    )}
                                    <Icon
                                        className={cn(
                                            'relative z-10 size-4 shrink-0',
                                            isActive
                                                ? 'text-white'
                                                : 'text-[#0547D4]',
                                        )}
                                        aria-hidden="true"
                                    />
                                    <span className="relative z-10 font-heading text-xs font-semibold sm:text-sm">
                                        {category.label}
                                    </span>
                                    <span
                                        className={cn(
                                            'relative z-10 rounded-full px-1.5 py-0.5 font-mono text-[10px] leading-none font-semibold tabular-nums',
                                            isActive
                                                ? 'bg-white/20 text-white'
                                                : 'bg-slate-200/80 text-slate-600',
                                        )}
                                    >
                                        {count}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                </Reveal>

                {/* Hairline Divider + Animated 4-Column Product Card Grid */}
                <div className="mt-8 border-t border-slate-200/80 pt-7 md:mt-10 md:pt-8">
                    <div className="mb-6 flex items-center justify-between gap-3">
                        <p className="font-mono text-xs font-medium tracking-wider text-slate-500 uppercase">
                            <span className="font-semibold text-[#0F172A] tabular-nums">
                                {filteredItems.length}
                            </span>{' '}
                            {t.products.showingLabel}
                        </p>
                        {activeCategory !== 'all' && (
                            <button
                                type="button"
                                onClick={() => setActiveCategory('all')}
                                className="cursor-pointer text-xs font-semibold text-[#0547D4] hover:underline"
                            >
                                {locale === 'zh'
                                    ? '查看全部产品'
                                    : 'Tampilkan Semua'}
                            </button>
                        )}
                    </div>

                    <motion.div
                        layout
                        className="grid grid-cols-2 gap-3 sm:gap-6"
                    >
                        <AnimatePresence mode="popLayout">
                            {filteredItems.map((product) => (
                                <motion.article
                                    key={product.id}
                                    layout
                                    initial={{ opacity: 0, y: 14 }}
                                    animate={{ opacity: 1, y: 0 }}
                                    exit={{ opacity: 0, y: 8 }}
                                    transition={{
                                        duration: 0.3,
                                        ease: INDUSTRIAL_EASE,
                                    }}
                                    className="group flex flex-col overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-blue-200 hover:shadow-lg hover:shadow-slate-900/[0.05]"
                                >
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setSelectedProductId(product.id)
                                        }
                                        className="flex flex-1 cursor-pointer flex-col text-left focus-visible:ring-2 focus-visible:ring-[#0547D4] focus-visible:outline-none focus-visible:ring-inset"
                                    >
                                        <div className="relative aspect-[16/10] w-full overflow-hidden bg-slate-100">
                                            <Image
                                                src={product.image}
                                                alt={product.imageAlt}
                                                fill
                                                sizes="(max-width: 640px) 100vw, 50vw"
                                                className={cn(
                                                    'object-cover transition-transform duration-500 ease-out group-hover:scale-105',
                                                    product.imagePosition ??
                                                        'object-center',
                                                )}
                                            />
                                            <span className="absolute top-2 left-2 rounded-full border border-white/80 bg-white/90 px-2 py-0.5 font-mono text-[9px] font-semibold tracking-wider text-slate-800 shadow-2xs backdrop-blur-md sm:top-3 sm:left-3 sm:px-2.5 sm:text-[10px]">
                                                {product.code}
                                            </span>
                                        </div>

                                        <div className="flex flex-1 flex-col justify-between p-3 sm:p-5">
                                            <div>
                                                <span className="text-[10px] font-semibold tracking-wide text-[#0547D4] uppercase sm:text-[11px]">
                                                    {product.subcategory}
                                                </span>
                                                <h3 className="mt-1 font-heading text-sm leading-snug font-semibold text-[#020617] transition-colors duration-200 group-hover:text-[#0547D4] sm:text-base">
                                                    {product.name}
                                                </h3>
                                                <p className="mt-1.5 line-clamp-2 text-[11px] leading-relaxed text-slate-600 sm:mt-2 sm:text-xs">
                                                    {product.summary}
                                                </p>
                                            </div>

                                            {product.specs.length > 0 && (
                                                <div className="mt-2.5 hidden flex-wrap gap-1.5 sm:mt-3.5 sm:flex">
                                                    {product.specs
                                                        .slice(0, 2)
                                                        .map((spec) => (
                                                            <span
                                                                key={spec.label}
                                                                className="rounded-md bg-slate-100/90 px-2 py-0.5 text-[11px] font-medium text-slate-600"
                                                            >
                                                                {spec.value}
                                                            </span>
                                                        ))}
                                                </div>
                                            )}
                                        </div>

                                        <div className="flex w-full items-center justify-between border-t border-slate-100 px-3 py-2.5 text-[11px] font-semibold text-[#0547D4] transition-colors duration-200 group-hover:bg-blue-50/60 sm:px-5 sm:py-3 sm:text-xs">
                                            <span>
                                                {t.products.viewProductLabel}
                                            </span>
                                            <ArrowRight
                                                className="size-3.5 shrink-0 transition-transform duration-200 group-hover:translate-x-1"
                                                aria-hidden="true"
                                            />
                                        </div>
                                    </button>
                                </motion.article>
                            ))}
                        </AnimatePresence>
                    </motion.div>
                </div>
            </div>

            {/* Product Specification Quick-View Sheet */}
            <Sheet
                open={Boolean(selectedProduct)}
                onOpenChange={(open) => {
                    if (!open) setSelectedProductId(null);
                }}
            >
                <SheetContent
                    side="right"
                    className="w-full overflow-y-auto p-0 sm:max-w-lg"
                >
                    {selectedProduct && (
                        <div className="flex min-h-full flex-col">
                            <SheetHeader className="border-b border-slate-200 px-6 py-5">
                                <span className="font-mono text-xs font-semibold tracking-wider text-[#0547D4]">
                                    {selectedProduct.code}
                                </span>
                                <SheetTitle className="mt-1 text-left font-heading text-xl font-semibold text-[#020617]">
                                    {selectedProduct.name}
                                </SheetTitle>
                                <SheetDescription className="text-left text-sm text-slate-600">
                                    {selectedProduct.subcategory} · PT Donlim
                                    Technology Indonesia
                                </SheetDescription>
                            </SheetHeader>

                            <div className="flex-1 space-y-6 p-6">
                                <div className="relative aspect-[4/3] w-full overflow-hidden rounded-xl border border-slate-200 bg-[#F1F5F9]">
                                    <Image
                                        src={selectedProduct.image}
                                        alt={selectedProduct.imageAlt}
                                        fill
                                        sizes="(max-width: 640px) 100vw, 480px"
                                        className={cn(
                                            'object-cover',
                                            selectedProduct.imagePosition ??
                                                'object-center',
                                        )}
                                    />
                                </div>

                                <p className="text-sm leading-relaxed text-slate-700">
                                    {selectedProduct.summary}
                                </p>

                                <div>
                                    <h4 className="font-mono text-xs font-semibold tracking-wider text-slate-500 uppercase">
                                        {t.products.modelsHeading}
                                    </h4>
                                    <ul className="mt-3 space-y-2">
                                        {selectedProduct.models.map((model) => (
                                            <li
                                                key={model}
                                                className="flex items-start gap-2.5 rounded-lg border border-slate-100 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-800"
                                            >
                                                <CheckCircle2
                                                    className="mt-0.5 size-4 shrink-0 text-[#0547D4]"
                                                    aria-hidden="true"
                                                />
                                                <span>{model}</span>
                                            </li>
                                        ))}
                                    </ul>
                                </div>

                                <div>
                                    <h4 className="font-mono text-xs font-semibold tracking-wider text-slate-500 uppercase">
                                        {t.products.specsHeading}
                                    </h4>
                                    <dl className="mt-3 grid grid-cols-2 gap-3">
                                        {selectedProduct.specs.map((spec) => (
                                            <div
                                                key={spec.label}
                                                className="rounded-xl border border-slate-200 bg-white px-3.5 py-3"
                                            >
                                                <dt className="font-mono text-[10px] font-medium text-slate-500 uppercase">
                                                    {spec.label}
                                                </dt>
                                                <dd className="mt-1 font-heading text-xs font-semibold text-[#0F172A]">
                                                    {spec.value}
                                                </dd>
                                            </div>
                                        ))}
                                    </dl>
                                </div>

                                <div>
                                    <p className="flex items-center gap-1.5 font-mono text-xs font-semibold tracking-wider text-slate-500 uppercase">
                                        <Globe2
                                            className="size-3.5 text-[#0547D4]"
                                            aria-hidden="true"
                                        />
                                        {t.products.marketsHeading}
                                    </p>
                                    <div className="mt-2.5 flex flex-wrap gap-2">
                                        {selectedProduct.exportMarkets.map(
                                            (market) => (
                                                <Badge
                                                    key={market}
                                                    variant="secondary"
                                                >
                                                    {market}
                                                </Badge>
                                            ),
                                        )}
                                    </div>
                                </div>
                            </div>

                            <div className="border-t border-slate-200 bg-slate-50 p-6">
                                <Button
                                    type="button"
                                    variant="default"
                                    size="lg"
                                    onClick={handleRequestSpec}
                                    className="w-full"
                                >
                                    {t.products.ctaLabel}
                                    <ArrowRight
                                        className="size-4"
                                        aria-hidden="true"
                                    />
                                </Button>
                            </div>
                        </div>
                    )}
                </SheetContent>
            </Sheet>
        </section>
    );
}
