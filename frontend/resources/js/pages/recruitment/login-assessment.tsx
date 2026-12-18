import * as React from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import { AlertCircle, KeyRound } from 'lucide-react';
import { PublicLayout } from '@/layouts/public-layout';
import { useLanguage } from '@/components/language-provider';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

function LoginAssessmentContent() {
    const { locale } = useLanguage();
    const form = useForm({
        nik: '',
        token: '',
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.post('/psikotes/start');
    };

    return (
        <section className="mx-auto max-w-md px-4 py-14 sm:px-6">
            <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <Badge variant="brand" className="mb-3">
                    {locale === 'zh' ? '在线测评入口' : 'PORTAL ASSESSMENT'}
                </Badge>
                <h1 className="font-heading text-2xl font-bold text-slate-900">
                    {locale === 'zh' ? '登录在线测评' : 'Login Assessment'}
                </h1>
                <p className="mt-1.5 text-sm text-slate-600">
                    {locale === 'zh'
                        ? '请输入您的 NIK 与 HR 发送的测评邀请码。'
                        : 'Masukkan NIK dan kode akses yang dikirimkan oleh tim HR.'}
                </p>

                <form onSubmit={handleSubmit} className="mt-6 space-y-4">
                    <div>
                        <Label htmlFor="assess-nik">NIK</Label>
                        <Input
                            id="assess-nik"
                            value={form.data.nik}
                            onChange={(e) =>
                                form.setData('nik', e.target.value)
                            }
                            placeholder="3321xxxxxxxxxxxx"
                            className="mt-1.5"
                            maxLength={32}
                        />
                        {form.errors.nik && (
                            <p className="mt-1 text-xs text-red-600">
                                {form.errors.nik}
                            </p>
                        )}
                    </div>
                    <div>
                        <Label htmlFor="assess-token">
                            {locale === 'zh'
                                ? '测评邀请码'
                                : 'Kode Akses / Token'}
                        </Label>
                        <Input
                            id="assess-token"
                            value={form.data.token}
                            onChange={(e) =>
                                form.setData(
                                    'token',
                                    e.target.value.toUpperCase(),
                                )
                            }
                            placeholder="DLM-XXXX-XXXX"
                            className="mt-1.5 uppercase"
                            required
                        />
                        {form.errors.token && (
                            <p className="mt-1.5 flex items-center gap-1.5 text-xs text-red-600">
                                <AlertCircle className="size-3.5 shrink-0" />
                                <span>{form.errors.token}</span>
                            </p>
                        )}
                    </div>
                    <Button
                        type="submit"
                        className="w-full"
                        disabled={form.processing}
                    >
                        <KeyRound className="mr-2 size-4" />
                        {form.processing
                            ? locale === 'zh'
                                ? '验证中...'
                                : 'Memverifikasi...'
                            : locale === 'zh'
                              ? '进入测评'
                              : 'Masuk & Mulai Tes'}
                    </Button>
                    <p className="text-center text-xs text-slate-500">
                        {locale === 'zh'
                            ? '已有测评会话？'
                            : 'Sudah memiliki sesi aktif?'}{' '}
                        <Link
                            href="/psikotes"
                            className="font-medium text-blue-600 hover:underline"
                        >
                            {locale === 'zh'
                                ? '前往心理测评页'
                                : 'Buka Halaman Psikotes'}
                        </Link>
                    </p>
                </form>
            </div>
        </section>
    );
}

export default function LoginAssessmentPage() {
    return (
        <PublicLayout>
            <Head title="Login Assessment | PT Donlim Technology Indonesia" />
            <LoginAssessmentContent />
        </PublicLayout>
    );
}
