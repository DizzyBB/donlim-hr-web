import * as React from 'react';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    CheckCircle2,
    Clock,
    KeyRound,
    Laptop,
    Loader2,
    ShieldCheck,
} from 'lucide-react';
import { PublicLayout } from '@/layouts/public-layout';
import { useLanguage } from '@/components/language-provider';
import {
    ExamRunner,
    type PsikotesSuccess,
    type UjianData,
} from '@/components/psikotes/exam-runner';
import { KraepelinRunner } from '@/components/psikotes/kraepelin-runner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface PsikotesProps {
    token?: string;
    nik?: string;
    ujian?: UjianData | null;
    apiError?: string | null;
}

function PsikotesContent({
    token: initialToken = '',
    nik: initialNik = '',
    ujian = null,
    apiError = null,
}: PsikotesProps) {
    const { locale } = useLanguage();
    const page = usePage<{
        errors?: { token?: string; nik?: string };
        flash?: { psikotes_success?: PsikotesSuccess | null };
    }>();
    const successData = page.props.flash?.psikotes_success ?? null;
    const tokenError = page.props.errors?.token ?? apiError;
    const nikError = page.props.errors?.nik;

    const [nik, setNik] = React.useState(initialNik);
    const [token, setToken] = React.useState(initialToken);
    const [loading, setLoading] = React.useState(false);

    if (successData) {
        return (
            <section className="mx-auto max-w-2xl px-4 py-16 sm:px-6">
                <div className="rounded-3xl border border-emerald-200 bg-white p-8 text-center shadow-sm sm:p-10">
                    <div className="mx-auto mb-4 flex size-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                        <CheckCircle2 className="size-8" />
                    </div>
                    <Badge variant="secondary" className="mb-3">
                        {locale === 'zh' ? '测评完成' : 'PSIKOTES SELESAI'}
                    </Badge>
                    <h1 className="font-heading text-2xl font-bold text-slate-900 sm:text-3xl">
                        {locale === 'zh'
                            ? '感谢您完成在线测评！'
                            : 'Terima kasih, jawaban psikotes Anda telah direkam!'}
                    </h1>
                    <p className="mt-2 text-sm text-slate-600">
                        {locale === 'zh'
                            ? 'HR 团队将在评估后通知您下一阶段安排。'
                            : 'Tim HR PT Donlim Technology Indonesia akan meninjau hasil Anda dan menghubungi Anda untuk tahap berikutnya.'}
                    </p>

                    <div className="mt-6 space-y-2 rounded-2xl border border-slate-200 bg-slate-50 p-5 text-left text-sm text-slate-700">
                        <p>
                            <span className="text-slate-500">
                                {locale === 'zh' ? '测评名称' : 'Ujian'}:
                            </span>{' '}
                            <strong>{successData.nama_ujian}</strong>
                        </p>
                        <p>
                            <span className="text-slate-500">Token:</span>{' '}
                            <strong className="font-mono">
                                {successData.token}
                            </strong>
                        </p>
                        <p>
                            <span className="text-slate-500">
                                {locale === 'zh' ? '作答情况' : 'Soal Terjawab'}
                                :
                            </span>{' '}
                            <strong>
                                {successData.terjawab} /{' '}
                                {successData.total_soal}
                            </strong>
                        </p>
                        <p>
                            <span className="text-slate-500">
                                {locale === 'zh' ? '提交时间' : 'Waktu Selesai'}
                                :
                            </span>{' '}
                            <strong>{successData.waktu_selesai}</strong>
                        </p>
                        {successData.sync_note && !successData.synced && (
                            <p className="mt-2 rounded-lg border border-amber-200 bg-amber-50 p-2.5 text-xs text-amber-900">
                                {successData.sync_note}
                            </p>
                        )}
                    </div>

                    <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
                        <Link href="/status-lamaran">
                            <Button>
                                {locale === 'zh'
                                    ? '查询应聘进度'
                                    : 'Cek Status Lamaran'}
                            </Button>
                        </Link>
                        <Link href="/">
                            <Button variant="outline">
                                {locale === 'zh'
                                    ? '返回首页'
                                    : 'Kembali ke Beranda'}
                            </Button>
                        </Link>
                    </div>
                </div>
            </section>
        );
    }

    if (ujian) {
        if (ujian.tipe_ujian === 'kraepelin') {
            return <KraepelinRunner ujian={ujian} token={initialToken} />;
        }
        return <ExamRunner ujian={ujian} token={initialToken} />;
    }

    const rules = [
        {
            icon: Laptop,
            title:
                locale === 'zh'
                    ? '稳定的设备与网络'
                    : 'Perangkat & Koneksi Stabil',
            desc:
                locale === 'zh'
                    ? '建议使用带有摄像头的笔记本电脑或台式机，并确保网络稳定。'
                    : 'Gunakan laptop/PC dengan kamera aktif dan koneksi internet yang stabil.',
        },
        {
            icon: Clock,
            title: locale === 'zh' ? '限时作答' : 'Waktu Terbatas',
            desc:
                locale === 'zh'
                    ? '每个测评模块均有独立倒计时，请在规定时间内完成。'
                    : 'Setiap sub-tes memiliki batas waktu otomatis; kerjakan dengan fokus.',
        },
        {
            icon: ShieldCheck,
            title: locale === 'zh' ? '独立诚信作答' : 'Kejujuran & Kemandirian',
            desc:
                locale === 'zh'
                    ? '请独立完成测评，系统将自动记录异常切换窗口行为。'
                    : 'Kerjakan secara mandiri tanpa bantuan pihak lain atau membuka tab lain.',
        },
    ];

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!token.trim()) return;

        setLoading(true);
        router.post(
            '/psikotes/start',
            {
                nik: nik.trim(),
                token: token.trim().toUpperCase(),
            },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => setLoading(false),
            },
        );
    };

    return (
        <section className="mx-auto max-w-6xl px-4 py-14 sm:px-6">
            <div className="grid gap-10 lg:grid-cols-12 lg:items-start">
                <div className="lg:col-span-7">
                    <Badge variant="brand" className="mb-3">
                        {locale === 'zh' ? '在线测评' : 'PSIKOTES ONLINE'}
                    </Badge>
                    <h1 className="font-heading text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                        {locale === 'zh'
                            ? '在线心理测评与能力评估'
                            : 'Psikotes & Assessment Online'}
                    </h1>
                    <p className="mt-3 text-slate-600">
                        {locale === 'zh'
                            ? '请输入 HR 发送给您的测评令牌 (Token) 进入测试。开始前请先阅读以下须知。'
                            : 'Masukkan token psikotes yang diberikan oleh tim HR untuk memuat sesi tes secara real-time.'}
                    </p>

                    <div className="mt-8 space-y-4">
                        {rules.map((r) => (
                            <div
                                key={r.title}
                                className="flex items-start gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs"
                            >
                                <div className="rounded-xl bg-[#EFF6FF] p-2.5 text-[#0547D4]">
                                    <r.icon className="size-5" />
                                </div>
                                <div>
                                    <h2 className="font-heading text-base font-semibold text-slate-900">
                                        {r.title}
                                    </h2>
                                    <p className="mt-1 text-sm text-slate-600">
                                        {r.desc}
                                    </p>
                                </div>
                            </div>
                        ))}
                    </div>
                </div>

                <div className="lg:col-span-5">
                    <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                        <Badge variant="secondary" className="mb-3">
                            {locale === 'zh'
                                ? '输入令牌开始测试'
                                : 'MASUK KE SESI TES'}
                        </Badge>
                        <h2 className="font-heading text-xl font-bold text-slate-900">
                            {locale === 'zh'
                                ? '输入测评 Token'
                                : 'Masukkan Token Psikotes'}
                        </h2>
                        <p className="mt-1.5 text-sm text-slate-600">
                            {locale === 'zh'
                                ? '请填写 HR 发送给您的测评 Token。'
                                : 'Masukkan token ujian Anda untuk memverifikasi dan memulai tes.'}
                        </p>

                        <form
                            onSubmit={handleSubmit}
                            className="mt-6 space-y-4"
                        >
                            <div>
                                <Label htmlFor="psikotes-nik">
                                    {locale === 'zh'
                                        ? '身份证号 (NIK)'
                                        : 'NIK KTP (16 Digit)'}
                                </Label>
                                <Input
                                    id="psikotes-nik"
                                    inputMode="numeric"
                                    maxLength={16}
                                    value={nik}
                                    onChange={(e) =>
                                        setNik(
                                            e.target.value.replace(/\D/g, ''),
                                        )
                                    }
                                    placeholder="3321xxxxxxxxxxxx"
                                    className="mt-1.5 font-mono"
                                    required
                                />
                                {nikError && (
                                    <p className="mt-1 text-xs text-red-600">
                                        {nikError}
                                    </p>
                                )}
                            </div>

                            <div>
                                <Label htmlFor="psikotes-token">
                                    {locale === 'zh'
                                        ? '测评 Token'
                                        : 'Token Psikotes'}
                                </Label>
                                <Input
                                    id="psikotes-token"
                                    value={token}
                                    onChange={(e) =>
                                        setToken(e.target.value.toUpperCase())
                                    }
                                    placeholder="DLM-XXXX-XXXX"
                                    className="mt-1.5 font-mono uppercase"
                                    required
                                />
                            </div>

                            <Button
                                type="submit"
                                size="lg"
                                className="w-full"
                                disabled={loading}
                            >
                                {loading ? (
                                    <Loader2 className="mr-2 size-4 animate-spin" />
                                ) : (
                                    <KeyRound className="mr-2 size-4" />
                                )}
                                {loading
                                    ? locale === 'zh'
                                        ? '正在验证...'
                                        : 'Memverifikasi Token...'
                                    : locale === 'zh'
                                      ? '验证并进入测试'
                                      : 'Masuk ke Tes'}
                            </Button>

                            {tokenError && (
                                <div className="flex items-start gap-2 rounded-xl border border-red-200 bg-red-50 p-3.5 text-xs text-red-800">
                                    <AlertCircle className="mt-0.5 size-4 shrink-0 text-red-600" />
                                    <span>{tokenError}</span>
                                </div>
                            )}
                        </form>
                    </div>
                </div>
            </div>
        </section>
    );
}

export default function PsikotesPage(props: PsikotesProps) {
    const page = usePage<{
        flash?: { psikotes_success?: PsikotesSuccess | null };
    }>();
    const isExamActive = Boolean(
        props.ujian && !page.props.flash?.psikotes_success,
    );

    return (
        <PublicLayout examMode={isExamActive}>
            <Head title="Psikotes Online | PT Donlim Technology Indonesia" />
            <PsikotesContent {...props} />
        </PublicLayout>
    );
}
