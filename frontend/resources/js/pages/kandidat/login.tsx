import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowLeft,
    Eye,
    EyeOff,
    Info,
    Loader2,
    LogIn,
} from 'lucide-react';
import * as React from 'react';
import { GoogleAuthButton } from '@/components/kandidat/GoogleAuthButton';
import { useLanguage } from '@/components/language-provider';
import { Button } from '@/components/ui/button';
import { Image } from '@/components/ui/image';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PublicLayout } from '@/layouts/public-layout';

function CandidateLoginContent() {
    const { locale } = useLanguage();
    const page = usePage<{
        flash?: {
            kandidat_notice?: string | null;
        };
    }>();
    const notice = page.props.flash?.kandidat_notice ?? null;
    const [showPassword, setShowPassword] = React.useState(false);
    const form = useForm({
        identifier: '',
        password: '',
        remember: true,
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/kandidat/masuk');
    };

    return (
        <section className="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-[#EAF2FF] via-[#F6F9FF] to-[#FFF5EB] px-4 py-12 sm:px-6">
            {/* Ambient Soft Glass Orbs */}
            <div
                aria-hidden="true"
                className="pointer-events-none fixed inset-0 overflow-hidden"
            >
                <div className="absolute -top-28 -left-24 size-96 rounded-full bg-blue-400/20 blur-3xl" />
                <div className="absolute top-12 -right-24 size-80 rounded-full bg-amber-300/22 blur-3xl" />
                <div className="absolute -bottom-32 left-1/3 size-96 rounded-full bg-indigo-300/18 blur-3xl" />
            </div>

            <div className="relative z-10 w-full max-w-md">
                <div className="mb-5 flex items-center justify-between px-1">
                    <Link href="/" className="inline-flex items-center">
                        <Image
                            src="/image/donlim.svg"
                            alt="PT Donlim Technology Indonesia"
                            width={112}
                            height={36}
                            className="h-7 w-auto object-contain"
                        />
                    </Link>
                    <Link
                        href="/"
                        className="inline-flex items-center gap-1 rounded-full border border-white/80 bg-white/70 px-3 py-1 text-xs font-medium text-slate-600 backdrop-blur-md transition-colors hover:bg-white hover:text-[#0547D4]"
                    >
                        <ArrowLeft className="size-3.5" />
                        {locale === 'zh' ? '返回首页' : 'Beranda'}
                    </Link>
                </div>

                <div className="rounded-3xl border border-white/85 bg-white/72 p-6 shadow-[0_12px_40px_rgba(15,23,42,0.07)] ring-1 ring-slate-900/[0.04] backdrop-blur-2xl sm:p-8">
                    <span className="inline-flex items-center gap-1.5 rounded-full border border-white/90 bg-white/80 px-2.5 py-0.5 text-[11px] font-semibold text-[#0547D4] shadow-2xs">
                        <span className="size-1.5 rounded-full bg-[#0547D4]" />
                        {locale === 'zh' ? '候选人门户' : 'Portal Kandidat'}
                    </span>
                    <h1 className="mt-3 font-heading text-2xl font-bold text-[#0B2545]">
                        {locale === 'zh'
                            ? '登录候选人账号'
                            : 'Masuk Portal Kandidat'}
                    </h1>
                    <p className="mt-1.5 text-sm text-slate-600">
                        {locale === 'zh'
                            ? '使用您的邮箱或 16 位身份证号 (NIK) 查看全部应聘进度、在线测评与入职资料。'
                            : 'Masuk dengan Email atau 16 digit NIK KTP untuk memantau lamaran, psikotes, dan pemberkasan Anda.'}
                    </p>

                    {notice && (
                        <div
                            role="status"
                            className="mt-4 flex items-start gap-2.5 rounded-2xl border border-blue-200/80 bg-blue-50/80 px-3.5 py-3 text-xs font-medium text-[#0B2545]"
                        >
                            <Info className="mt-0.5 size-4 shrink-0 text-[#0547D4]" />
                            <span>{notice}</span>
                        </div>
                    )}

                    <form onSubmit={handleSubmit} className="mt-6 space-y-4">
                        <div>
                            <Label
                                htmlFor="cand-identifier"
                                className="text-xs font-semibold text-slate-700"
                            >
                                {locale === 'zh'
                                    ? '邮箱或 16 位身份证号 (NIK)'
                                    : 'Email atau NIK KTP'}
                            </Label>
                            <Input
                                id="cand-identifier"
                                value={form.data.identifier}
                                onChange={(e) =>
                                    form.setData('identifier', e.target.value)
                                }
                                placeholder="nama@email.com / 3321xxxxxxxxxxxx"
                                className="mt-1.5 h-10 rounded-xl border-white/90 bg-white/85 shadow-2xs ring-1 ring-slate-200/70 focus:bg-white"
                                required
                            />
                            {form.errors.identifier && (
                                <p className="mt-1 flex items-center gap-1 text-xs text-red-600">
                                    <AlertCircle className="size-3.5 shrink-0" />
                                    {form.errors.identifier}
                                </p>
                            )}
                        </div>

                        <div>
                            <Label
                                htmlFor="cand-password"
                                className="text-xs font-semibold text-slate-700"
                            >
                                {locale === 'zh' ? '密码' : 'Kata Sandi'}
                            </Label>
                            <div className="relative mt-1.5">
                                <Input
                                    id="cand-password"
                                    type={showPassword ? 'text' : 'password'}
                                    value={form.data.password}
                                    onChange={(e) =>
                                        form.setData('password', e.target.value)
                                    }
                                    className="h-10 rounded-xl border-white/90 bg-white/85 pr-10 shadow-2xs ring-1 ring-slate-200/70 focus:bg-white"
                                    required
                                />
                                <button
                                    type="button"
                                    aria-label={
                                        showPassword
                                            ? locale === 'zh'
                                                ? '隐藏密码'
                                                : 'Sembunyikan kata sandi'
                                            : locale === 'zh'
                                              ? '显示密码'
                                              : 'Tampilkan kata sandi'
                                    }
                                    onClick={() =>
                                        setShowPassword((prev) => !prev)
                                    }
                                    className="absolute top-1/2 right-2.5 flex size-7 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-slate-400 transition-colors hover:bg-slate-100/80 hover:text-slate-700"
                                >
                                    {showPassword ? (
                                        <EyeOff className="size-4" />
                                    ) : (
                                        <Eye className="size-4" />
                                    )}
                                </button>
                            </div>
                            {form.errors.password && (
                                <p className="mt-1 text-xs text-red-600">
                                    {form.errors.password}
                                </p>
                            )}
                        </div>

                        <label className="flex cursor-pointer items-center gap-2 text-xs text-slate-600">
                            <input
                                type="checkbox"
                                checked={form.data.remember}
                                onChange={(e) =>
                                    form.setData('remember', e.target.checked)
                                }
                                className="size-4 rounded border-slate-300 text-[#0547D4]"
                            />
                            <span>
                                {locale === 'zh'
                                    ? '保持登录状态'
                                    : 'Ingat saya'}
                            </span>
                        </label>

                        <Button
                            type="submit"
                            disabled={form.processing}
                            className="h-10 w-full rounded-xl bg-gradient-to-r from-[#0547D4] to-[#2563EB] font-semibold shadow-md shadow-blue-600/20 hover:from-[#043bb2] hover:to-[#0547D4]"
                        >
                            {form.processing ? (
                                <Loader2 className="mr-2 size-4 animate-spin" />
                            ) : (
                                <LogIn className="mr-2 size-4" />
                            )}
                            {locale === 'zh' ? '立即登录' : 'Masuk'}
                        </Button>
                    </form>

                    <div className="my-4 flex items-center gap-3">
                        <div className="h-px flex-1 bg-slate-200/80" />
                        <span className="text-[11px] font-medium text-slate-400">
                            {locale === 'zh' ? '或' : 'atau'}
                        </span>
                        <div className="h-px flex-1 bg-slate-200/80" />
                    </div>

                    <GoogleAuthButton
                        label={
                            locale === 'zh'
                                ? '使用 Google 账号登录'
                                : 'Lanjutkan dengan Google'
                        }
                    />

                    <p className="mt-6 text-center text-xs text-slate-600">
                        {locale === 'zh'
                            ? '还没有候选人账号？'
                            : 'Belum punya akun kandidat?'}{' '}
                        <Link
                            href="/kandidat/daftar"
                            className="font-semibold text-[#0547D4] hover:underline"
                        >
                            {locale === 'zh' ? '立即注册' : 'Daftar Sekarang'}
                        </Link>
                    </p>
                </div>
            </div>
        </section>
    );
}

export default function CandidateLoginPage() {
    return (
        <PublicLayout examMode>
            <Head title="Masuk Portal Kandidat | PT Donlim Technology Indonesia" />
            <CandidateLoginContent />
        </PublicLayout>
    );
}
