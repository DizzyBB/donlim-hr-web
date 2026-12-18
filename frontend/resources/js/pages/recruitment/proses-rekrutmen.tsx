import { Head, Link } from '@inertiajs/react';
import { PublicLayout } from '@/layouts/public-layout';
import { useLanguage } from '@/components/language-provider';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

function ProsesRekrutmenContent() {
    const { locale } = useLanguage();

    const steps = [
        {
            step: '01',
            title:
                locale === 'zh'
                    ? '在线投递简历'
                    : 'Registrasi & Lamaran Online',
            desc:
                locale === 'zh'
                    ? '选择合适岗位并提交完整个人资料与 NIK。'
                    : 'Pilih posisi yang sesuai dan lengkapi data diri serta NIK Anda.',
        },
        {
            step: '02',
            title: locale === 'zh' ? '简历初筛' : 'Seleksi Administrasi',
            desc:
                locale === 'zh'
                    ? 'HR 团队审核候选人资质与岗位匹配度。'
                    : 'Tim HR meninjau kesesuaian kualifikasi kandidat.',
        },
        {
            step: '03',
            title: locale === 'zh' ? '在线心理测评' : 'Psikotes Online',
            desc:
                locale === 'zh'
                    ? '通过线上系统完成能力与性格评估。'
                    : 'Mengerjakan tes kemampuan dasar & kepribadian secara online.',
        },
        {
            step: '04',
            title: locale === 'zh' ? '面试' : 'Wawancara HR & User',
            desc:
                locale === 'zh'
                    ? '与人力资源及用人部门主管进行面试沟通。'
                    : 'Sesi wawancara bersama tim HR dan kepala departemen terkait.',
        },
        {
            step: '05',
            title:
                locale === 'zh'
                    ? '体检与入职'
                    : 'Pemberkasan, MCU & Onboarding',
            desc:
                locale === 'zh'
                    ? '完成入职文件审核与健康体检 (MCU)，正式入职。'
                    : 'Verifikasi dokumen wajib, Medical Check-Up, dan orientasi kerja.',
        },
    ];

    return (
        <section className="mx-auto max-w-5xl px-4 py-14 sm:px-6">
            <Badge variant="brand" className="mb-3">
                {locale === 'zh' ? '招聘流程' : 'PROSES REKRUTMEN'}
            </Badge>
            <h1 className="font-heading text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                {locale === 'zh'
                    ? '透明高效的选拔流程'
                    : 'Tahapan Seleksi Kandidat'}
            </h1>
            <p className="mt-3 max-w-2xl text-slate-600">
                {locale === 'zh'
                    ? 'PT Donlim Technology Indonesia 的所有招聘流程均不收取任何费用。'
                    : 'Seluruh proses rekrutmen PT Donlim Technology Indonesia tidak dipungut biaya apa pun.'}
            </p>

            <div className="mt-10 space-y-4">
                {steps.map((s) => (
                    <div
                        key={s.step}
                        className="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 sm:flex-row sm:items-center sm:gap-6"
                    >
                        <span className="font-mono text-2xl font-bold text-[#0547D4]">
                            {s.step}
                        </span>
                        <div>
                            <h2 className="font-heading text-lg font-semibold text-slate-900">
                                {s.title}
                            </h2>
                            <p className="text-sm text-slate-600">{s.desc}</p>
                        </div>
                    </div>
                ))}
            </div>

            <div className="mt-8 flex gap-3">
                <Link href="/karier">
                    <Button>
                        {locale === 'zh' ? '查看开放职位' : 'Lihat Lowongan'}
                    </Button>
                </Link>
                <Link href="/status-lamaran">
                    <Button variant="outline">
                        {locale === 'zh' ? '查询进度' : 'Cek Status Lamaran'}
                    </Button>
                </Link>
            </div>
        </section>
    );
}

export default function ProsesRekrutmenPage() {
    return (
        <PublicLayout>
            <Head title="Proses Rekrutmen | PT Donlim Technology Indonesia" />
            <ProsesRekrutmenContent />
        </PublicLayout>
    );
}
