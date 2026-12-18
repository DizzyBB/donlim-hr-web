'use client';

import * as React from 'react';
import { Link, usePage } from '@inertiajs/react';
import { Image } from '@/components/ui/image';
import { motion } from 'motion/react';
import {
    ArrowUpRight,
    ChevronDown,
    ChevronRight,
    MapPin,
    Menu,
    UserRound,
    X,
} from 'lucide-react';
import { cn } from '@/lib/utils';
import { Button, buttonVariants } from '@/components/ui/button';
import {
    Sheet,
    SheetClose,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useLanguage } from '@/components/language-provider';
import { recruitmentNavData } from '@/lib/recruitment-data';
import { INDUSTRIAL_EASE } from '@/components/ui/motion-primitives';

export function SiteHeader() {
    const { locale, setLocale, t } = useLanguage();
    const page = usePage<{
        auth?: {
            candidate?: { name?: string } | null;
        };
    }>();
    const currentUrl = page.url;
    const loggedInCandidate = page.props.auth?.candidate ?? null;
    const rNav = recruitmentNavData[locale];
    const [mobileOpen, setMobileOpen] = React.useState(false);
    const [exploreOpen, setExploreOpen] = React.useState(false);
    const [mobileExploreOpen, setMobileExploreOpen] = React.useState(false);
    const exploreRef = React.useRef<HTMLDivElement>(null);
    const closeTimerRef = React.useRef<number | null>(null);
    const currentPath = currentUrl.split('?')[0];

    const openExplore = React.useCallback(() => {
        if (closeTimerRef.current !== null) {
            window.clearTimeout(closeTimerRef.current);
            closeTimerRef.current = null;
        }
        setExploreOpen(true);
    }, []);

    const scheduleCloseExplore = React.useCallback(() => {
        if (closeTimerRef.current !== null) {
            window.clearTimeout(closeTimerRef.current);
        }
        closeTimerRef.current = window.setTimeout(() => {
            setExploreOpen(false);
            closeTimerRef.current = null;
        }, 160);
    }, []);

    React.useEffect(() => {
        const handleOutside = (event: MouseEvent) => {
            if (
                exploreRef.current &&
                !exploreRef.current.contains(event.target as Node)
            ) {
                setExploreOpen(false);
            }
        };
        const handleEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setExploreOpen(false);
            }
        };
        document.addEventListener('mousedown', handleOutside);
        document.addEventListener('keydown', handleEscape);
        return () => {
            document.removeEventListener('mousedown', handleOutside);
            document.removeEventListener('keydown', handleEscape);
            if (closeTimerRef.current !== null) {
                window.clearTimeout(closeTimerRef.current);
            }
        };
    }, []);

    const isActivePath = (href: string) => currentPath === href;

    return (
        <>
            <a
                href="#main-content"
                className="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:left-4 focus:z-[100] focus:rounded-lg focus:bg-[#0547D4] focus:px-4 focus:py-2.5 focus:font-heading focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg"
            >
                {t.skipToContent}
            </a>

            <motion.header
                initial={{ opacity: 0, y: -12 }}
                animate={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.45, ease: INDUSTRIAL_EASE }}
                className="fixed inset-x-3 top-3 z-50 sm:inset-x-4 sm:top-4"
            >
                <div className="mx-auto flex h-14 max-w-7xl items-center justify-between gap-3 rounded-2xl border border-slate-200/90 bg-white/95 px-3.5 shadow-sm backdrop-blur-md sm:h-16 sm:gap-4 sm:px-6">
                    {/* Official Donlim Logo */}
                    <Link
                        href="/"
                        className="flex shrink-0 items-center gap-3 rounded-lg focus-visible:ring-2 focus-visible:ring-[#0547D4] focus-visible:outline-none"
                        aria-label="PT Donlim Technology Indonesia"
                    >
                        <Image
                            src="/image/donlim.svg"
                            alt="PT Donlim Technology Indonesia"
                            width={118}
                            height={38}
                            priority
                            className="h-8 w-auto shrink-0 object-contain sm:h-9"
                        />
                        <span className="hidden border-l border-slate-200 pl-3 font-mono text-[11px] font-medium tracking-wider text-slate-600 uppercase xl:inline-block">
                            {locale === 'zh' ? '印尼制造基地' : 'Indonesia'}
                        </span>
                    </Link>

                    {/* Desktop Navigation */}
                    <nav
                        aria-label={t.nav.mobileSubtitle}
                        className="hidden items-center gap-0.5 lg:flex"
                    >
                        {t.nav.items.slice(0, 2).map((item) => (
                            <a
                                key={item.href}
                                href={
                                    item.href.startsWith('#')
                                        ? `/${item.href}`
                                        : item.href
                                }
                                className="cursor-pointer rounded-lg px-2.5 py-2 text-sm font-medium text-slate-700 transition-colors duration-200 hover:bg-slate-100 hover:text-[#0547D4] focus-visible:ring-2 focus-visible:ring-[#0547D4] focus-visible:outline-none"
                            >
                                {item.label}
                            </a>
                        ))}

                        <Link
                            href="/karier"
                            className="cursor-pointer rounded-lg px-2.5 py-2 text-sm font-medium text-slate-700 transition-colors duration-200 hover:bg-slate-100 hover:text-[#0547D4] focus-visible:ring-2 focus-visible:ring-[#0547D4] focus-visible:outline-none"
                        >
                            {rNav.karier}
                        </Link>

                        {/* Jelajahi Dropdown */}
                        <div
                            ref={exploreRef}
                            className="relative"
                            onMouseEnter={openExplore}
                            onMouseLeave={scheduleCloseExplore}
                        >
                            <button
                                type="button"
                                onClick={() =>
                                    exploreOpen
                                        ? setExploreOpen(false)
                                        : openExplore()
                                }
                                aria-expanded={exploreOpen}
                                className={cn(
                                    'inline-flex cursor-pointer items-center gap-1 rounded-lg px-2.5 py-2 text-sm font-medium transition-colors duration-200 hover:bg-slate-100 hover:text-[#0547D4] focus-visible:ring-2 focus-visible:ring-[#0547D4] focus-visible:outline-none',
                                    exploreOpen
                                        ? 'bg-slate-100 text-[#0547D4]'
                                        : 'text-slate-700',
                                )}
                            >
                                {rNav.jelajahi}
                                <ChevronDown
                                    className={cn(
                                        'size-3.5 transition-transform duration-200',
                                        exploreOpen && 'rotate-180',
                                    )}
                                />
                            </button>

                            {exploreOpen && (
                                <div
                                    onMouseEnter={openExplore}
                                    onMouseLeave={scheduleCloseExplore}
                                    className="absolute top-full left-0 z-[60] w-64 pt-2"
                                >
                                    <div className="rounded-xl border border-slate-200 bg-white p-2 shadow-xl">
                                        {rNav.exploreItems.map((sub) =>
                                            sub.href.includes('#') ? (
                                                <a
                                                    key={sub.href + sub.label}
                                                    href={sub.href}
                                                    onClick={() =>
                                                        setExploreOpen(false)
                                                    }
                                                    className="block cursor-pointer rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-[#0547D4]"
                                                >
                                                    {sub.label}
                                                </a>
                                            ) : (
                                                <Link
                                                    key={sub.href + sub.label}
                                                    href={sub.href}
                                                    onClick={() =>
                                                        setExploreOpen(false)
                                                    }
                                                    className="block cursor-pointer rounded-lg px-3 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 hover:text-[#0547D4]"
                                                >
                                                    {sub.label}
                                                </Link>
                                            ),
                                        )}
                                    </div>
                                </div>
                            )}
                        </div>
                    </nav>

                    {/* Right Actions: Masuk + Language Toggle + CTA */}
                    <div className="flex items-center gap-2 sm:gap-2.5">
                        <Link
                            href={
                                loggedInCandidate
                                    ? '/kandidat'
                                    : '/kandidat/masuk'
                            }
                            className={cn(
                                buttonVariants({
                                    variant: loggedInCandidate
                                        ? 'default'
                                        : 'outline',
                                    size: 'sm',
                                }),
                                'hidden sm:inline-flex',
                            )}
                        >
                            <UserRound
                                className="size-3.5"
                                aria-hidden="true"
                            />
                            <span className="max-w-[120px] truncate">
                                {loggedInCandidate?.name
                                    ? loggedInCandidate.name.split(' ')[0]
                                    : locale === 'zh'
                                      ? '登录'
                                      : 'Masuk'}
                            </span>
                        </Link>
                        <div
                            role="group"
                            aria-label={t.nav.languageLabel}
                            className="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5"
                        >
                            {(['id', 'zh'] as const).map((code) => {
                                const isActive = locale === code;
                                return (
                                    <button
                                        key={code}
                                        type="button"
                                        onClick={() => setLocale(code)}
                                        aria-pressed={isActive}
                                        className={cn(
                                            'relative cursor-pointer rounded-md px-2.5 py-1 text-xs font-medium transition-colors duration-200 focus-visible:ring-2 focus-visible:ring-[#0547D4] focus-visible:outline-none',
                                            code === 'id' ? 'font-mono' : '',
                                            isActive
                                                ? 'text-white'
                                                : 'text-slate-600 hover:text-[#0F172A]',
                                        )}
                                    >
                                        {isActive && (
                                            <motion.span
                                                layoutId="lang-switcher-pill"
                                                transition={{
                                                    type: 'spring',
                                                    stiffness: 420,
                                                    damping: 34,
                                                }}
                                                className="absolute inset-0 rounded-md bg-[#0F172A]"
                                            />
                                        )}
                                        <span className="relative z-10">
                                            {code === 'id' ? 'ID' : '中文'}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>

                        <a
                            href="#contact"
                            className={cn(
                                buttonVariants({
                                    variant: 'default',
                                    size: 'default',
                                }),
                                'hidden sm:inline-flex',
                            )}
                        >
                            {t.nav.cta}
                            <ArrowUpRight
                                className="size-4"
                                aria-hidden="true"
                            />
                        </a>

                        {/* Mobile Drawer */}
                        <div className="lg:hidden">
                            <Sheet
                                open={mobileOpen}
                                onOpenChange={setMobileOpen}
                            >
                                <SheetTrigger asChild>
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        aria-label={t.nav.openMenuLabel}
                                        className="size-9 rounded-xl border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                                    >
                                        <Menu
                                            className="size-5"
                                            aria-hidden="true"
                                        />
                                    </Button>
                                </SheetTrigger>
                                <SheetContent
                                    side="right"
                                    showCloseButton={false}
                                    className="flex w-[88vw] max-w-[360px] flex-col gap-0 border-l border-slate-200 bg-white p-0"
                                >
                                    {/* Clean Brand + Single Close Button */}
                                    <SheetHeader className="shrink-0 border-b border-slate-200/80 bg-[#F8FAFC] px-5 pt-5 pb-4">
                                        <div className="flex items-center justify-between gap-3">
                                            <Link
                                                href="/"
                                                onClick={() =>
                                                    setMobileOpen(false)
                                                }
                                                className="inline-flex shrink-0 items-center rounded-md focus-visible:ring-2 focus-visible:ring-[#0547D4] focus-visible:outline-none"
                                            >
                                                <Image
                                                    src="/image/donlim.svg"
                                                    alt="PT Donlim Technology Indonesia"
                                                    width={100}
                                                    height={32}
                                                    className="h-7 w-auto shrink-0 object-contain"
                                                />
                                            </Link>
                                            <SheetClose asChild>
                                                <Button
                                                    variant="outline"
                                                    size="icon"
                                                    aria-label={
                                                        locale === 'zh'
                                                            ? '关闭菜单'
                                                            : 'Tutup menu'
                                                    }
                                                    className="size-8 shrink-0 rounded-lg border-slate-200 bg-white text-slate-600 hover:bg-slate-100 hover:text-[#0F172A]"
                                                >
                                                    <X
                                                        className="size-4"
                                                        aria-hidden="true"
                                                    />
                                                </Button>
                                            </SheetClose>
                                        </div>
                                        <div className="pt-2.5 text-left">
                                            <SheetTitle className="font-heading text-sm font-semibold text-[#020617]">
                                                {t.nav.mobileTitle}
                                            </SheetTitle>
                                            <SheetDescription className="mt-0.5 text-xs text-slate-500">
                                                {t.nav.mobileSubtitle}
                                            </SheetDescription>
                                        </div>
                                    </SheetHeader>

                                    {/* Scrollable Unified Navigation Body (matches Desktop) */}
                                    <nav
                                        aria-label={t.nav.mobileSubtitle}
                                        className="flex-1 overflow-y-auto px-4 py-4"
                                    >
                                        <ul className="space-y-0.5">
                                            {t.nav.items
                                                .slice(0, 2)
                                                .map((item) => (
                                                    <li key={item.href}>
                                                        <a
                                                            href={
                                                                item.href.startsWith(
                                                                    '#',
                                                                )
                                                                    ? `/${item.href}`
                                                                    : item.href
                                                            }
                                                            onClick={() =>
                                                                setMobileOpen(
                                                                    false,
                                                                )
                                                            }
                                                            className="group flex min-h-[42px] cursor-pointer items-center justify-between rounded-xl px-3 py-2 text-sm font-medium text-slate-700 transition-colors duration-200 hover:bg-[#EFF6FF] hover:text-[#0547D4] focus-visible:ring-2 focus-visible:ring-[#0547D4] focus-visible:outline-none"
                                                        >
                                                            <span>
                                                                {item.label}
                                                            </span>
                                                            <ChevronRight
                                                                className="size-4 text-slate-400 transition-transform duration-200 group-hover:translate-x-0.5 group-hover:text-[#0547D4]"
                                                                aria-hidden="true"
                                                            />
                                                        </a>
                                                    </li>
                                                ))}

                                            {[
                                                {
                                                    href: '/karier',
                                                    label: rNav.karier,
                                                },
                                            ].map((sub) => {
                                                const active = isActivePath(
                                                    sub.href,
                                                );
                                                return (
                                                    <li key={sub.href}>
                                                        <Link
                                                            href={sub.href}
                                                            onClick={() =>
                                                                setMobileOpen(
                                                                    false,
                                                                )
                                                            }
                                                            className={cn(
                                                                'group flex min-h-[42px] items-center justify-between rounded-xl px-3 py-2 text-sm font-medium transition-colors',
                                                                active
                                                                    ? 'bg-[#EFF6FF] font-semibold text-[#0547D4]'
                                                                    : 'text-slate-700 hover:bg-slate-50 hover:text-[#0547D4]',
                                                            )}
                                                        >
                                                            <span>
                                                                {sub.label}
                                                            </span>
                                                            <ChevronRight
                                                                className={cn(
                                                                    'size-4 transition-transform duration-200 group-hover:translate-x-0.5',
                                                                    active
                                                                        ? 'text-[#0547D4]'
                                                                        : 'text-slate-400 group-hover:text-[#0547D4]',
                                                                )}
                                                                aria-hidden="true"
                                                            />
                                                        </Link>
                                                    </li>
                                                );
                                            })}

                                            {/* Jelajahi Dropdown */}
                                            <li>
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setMobileExploreOpen(
                                                            (prev) => !prev,
                                                        )
                                                    }
                                                    aria-expanded={
                                                        mobileExploreOpen
                                                    }
                                                    className={cn(
                                                        'flex min-h-[42px] w-full cursor-pointer items-center justify-between rounded-xl px-3 py-2 text-sm font-medium transition-colors',
                                                        mobileExploreOpen
                                                            ? 'bg-slate-100/80 text-[#0547D4]'
                                                            : 'text-slate-700 hover:bg-slate-50 hover:text-[#0547D4]',
                                                    )}
                                                >
                                                    <span>{rNav.jelajahi}</span>
                                                    <ChevronDown
                                                        className={cn(
                                                            'size-4 transition-transform duration-200',
                                                            mobileExploreOpen &&
                                                                'rotate-180 text-[#0547D4]',
                                                        )}
                                                        aria-hidden="true"
                                                    />
                                                </button>

                                                {mobileExploreOpen && (
                                                    <ul className="mt-1 ml-3 space-y-0.5 border-l border-slate-200 pl-2.5">
                                                        {rNav.exploreItems.map(
                                                            (sub) => {
                                                                const active =
                                                                    isActivePath(
                                                                        sub.href,
                                                                    );
                                                                return (
                                                                    <li
                                                                        key={
                                                                            sub.href +
                                                                            sub.label
                                                                        }
                                                                    >
                                                                        <Link
                                                                            href={
                                                                                sub.href
                                                                            }
                                                                            onClick={() =>
                                                                                setMobileOpen(
                                                                                    false,
                                                                                )
                                                                            }
                                                                            className={cn(
                                                                                'flex min-h-[38px] items-center justify-between rounded-lg px-3 py-1.5 text-sm font-medium transition-colors',
                                                                                active
                                                                                    ? 'bg-[#EFF6FF] font-semibold text-[#0547D4]'
                                                                                    : 'text-slate-600 hover:bg-slate-50 hover:text-[#0547D4]',
                                                                            )}
                                                                        >
                                                                            <span>
                                                                                {
                                                                                    sub.label
                                                                                }
                                                                            </span>
                                                                            <ChevronRight
                                                                                className={cn(
                                                                                    'size-3.5',
                                                                                    active
                                                                                        ? 'text-[#0547D4]'
                                                                                        : 'text-slate-400',
                                                                                )}
                                                                                aria-hidden="true"
                                                                            />
                                                                        </Link>
                                                                    </li>
                                                                );
                                                            },
                                                        )}
                                                    </ul>
                                                )}
                                            </li>
                                        </ul>
                                    </nav>

                                    {/* Bottom Utility & Primary CTA Footer */}
                                    <div className="mt-auto shrink-0 space-y-2.5 border-t border-slate-200 bg-[#F8FAFC] p-4">
                                        <div className="flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2">
                                            <span className="inline-flex min-w-0 items-center gap-1.5 text-xs font-medium text-slate-700">
                                                <MapPin
                                                    className="size-3.5 shrink-0 text-[#0547D4]"
                                                    aria-hidden="true"
                                                />
                                                <span className="truncate">
                                                    JIPS Blok G-2, Demak
                                                </span>
                                            </span>
                                            <div
                                                role="group"
                                                aria-label={t.nav.languageLabel}
                                                className="inline-flex shrink-0 items-center rounded-md border border-slate-200 bg-slate-50 p-0.5"
                                            >
                                                {(['id', 'zh'] as const).map(
                                                    (code) => {
                                                        const isActive =
                                                            locale === code;
                                                        return (
                                                            <button
                                                                key={code}
                                                                type="button"
                                                                onClick={() =>
                                                                    setLocale(
                                                                        code,
                                                                    )
                                                                }
                                                                aria-pressed={
                                                                    isActive
                                                                }
                                                                className={cn(
                                                                    'cursor-pointer rounded px-2 py-0.5 text-[11px] font-semibold transition-colors',
                                                                    code ===
                                                                        'id'
                                                                        ? 'font-mono'
                                                                        : '',
                                                                    isActive
                                                                        ? 'bg-[#0F172A] text-white'
                                                                        : 'text-slate-600 hover:text-[#0F172A]',
                                                                )}
                                                            >
                                                                {code === 'id'
                                                                    ? 'ID'
                                                                    : '中文'}
                                                            </button>
                                                        );
                                                    },
                                                )}
                                            </div>
                                        </div>

                                        <div className="grid grid-cols-2 gap-2">
                                            <Link
                                                href={
                                                    loggedInCandidate
                                                        ? '/kandidat'
                                                        : '/kandidat/masuk'
                                                }
                                                onClick={() =>
                                                    setMobileOpen(false)
                                                }
                                                className={cn(
                                                    buttonVariants({
                                                        variant: 'outline',
                                                        size: 'default',
                                                    }),
                                                    'h-10 w-full rounded-xl bg-white',
                                                )}
                                            >
                                                <UserRound
                                                    className="size-4 shrink-0"
                                                    aria-hidden="true"
                                                />
                                                <span className="truncate">
                                                    {loggedInCandidate?.name
                                                        ? loggedInCandidate.name.split(
                                                              ' ',
                                                          )[0]
                                                        : locale === 'zh'
                                                          ? '登录'
                                                          : 'Masuk'}
                                                </span>
                                            </Link>
                                            <a
                                                href="/#contact"
                                                onClick={() =>
                                                    setMobileOpen(false)
                                                }
                                                className={cn(
                                                    buttonVariants({
                                                        variant: 'default',
                                                        size: 'default',
                                                    }),
                                                    'h-10 w-full rounded-xl',
                                                )}
                                            >
                                                <span className="truncate">
                                                    {t.nav.cta}
                                                </span>
                                                <ArrowUpRight
                                                    className="size-4 shrink-0"
                                                    aria-hidden="true"
                                                />
                                            </a>
                                        </div>
                                    </div>
                                </SheetContent>
                            </Sheet>
                        </div>
                    </div>
                </div>
            </motion.header>
        </>
    );
}
