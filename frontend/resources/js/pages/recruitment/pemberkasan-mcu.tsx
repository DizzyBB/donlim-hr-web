import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    ArrowUpRight,
    CheckCircle2,
    FileCheck2,
    FileUp,
    Info,
    Loader2,
    RotateCcw,
    X,
} from 'lucide-react';
import * as React from 'react';
import { useLanguage } from '@/components/language-provider';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PublicLayout } from '@/layouts/public-layout';

type FileFieldKey =
    | 'ktp'
    | 'kk'
    | 'ijazah'
    | 'pas_foto'
    | 'skck'
    | 'npwp_bpjs'
    | 'mcu_file';

interface PemberkasanSuccessFlash {
    nik: string;
    nama_lengkap: string;
    no_hp: string;
    uploaded_files: string[];
    submitted_at: string;
}

interface PageProps {
    flash?: {
        pemberkasan_mcu_success?: PemberkasanSuccessFlash | null;
    };
    [key: string]: unknown;
}

interface PemberkasanMcuPageProps {
    initialNik?: string;
    initialNama?: string;
    initialNoHp?: string;
}

interface UploadFieldConfig {
    key: FileFieldKey;
    label: { id: string; zh: string };
    hint: { id: string; zh: string };
    accept: string;
    required: boolean;
}

const REQUIRED_FILES: UploadFieldConfig[] = [
    {
        key: 'ktp',
        label: { id: 'KTP (Asli / Scan)', zh: '身份证 (KTP)' },
        hint: {
            id: 'PDF, JPG, atau PNG (maks. 2 MB)',
            zh: 'PDF / JPG / PNG，最大 2 MB',
        },
        accept: '.pdf,.jpg,.jpeg,.png',
        required: true,
    },
    {
        key: 'kk',
        label: { id: 'Kartu Keluarga (KK)', zh: '户口本 (KK)' },
        hint: {
            id: 'PDF, JPG, atau PNG (maks. 2 MB)',
            zh: 'PDF / JPG / PNG，最大 2 MB',
        },
        accept: '.pdf,.jpg,.jpeg,.png',
        required: true,
    },
    {
        key: 'ijazah',
        label: { id: 'Ijazah Terakhir', zh: '最高学历毕业证' },
        hint: {
            id: 'PDF, JPG, atau PNG (maks. 2 MB)',
            zh: 'PDF / JPG / PNG，最大 2 MB',
        },
        accept: '.pdf,.jpg,.jpeg,.png',
        required: true,
    },
    {
        key: 'pas_foto',
        label: { id: 'Pas Foto Latar Merah', zh: '红底免冠证件照' },
        hint: { id: 'JPG atau PNG (maks. 2 MB)', zh: 'JPG / PNG，最大 2 MB' },
        accept: '.jpg,.jpeg,.png',
        required: true,
    },
];

const OPTIONAL_FILES: UploadFieldConfig[] = [
    {
        key: 'skck',
        label: { id: 'SKCK Aktif', zh: '有效无犯罪记录证明 (SKCK)' },
        hint: {
            id: 'Opsional (bisa menyusul) • PDF/JPG/PNG maks. 2 MB',
            zh: '可选（可后补）• PDF/JPG/PNG 最大 2 MB',
        },
        accept: '.pdf,.jpg,.jpeg,.png',
        required: false,
    },
    {
        key: 'npwp_bpjs',
        label: { id: 'NPWP / BPJS', zh: '税号 (NPWP) / 社保卡 (BPJS)' },
        hint: {
            id: 'Opsional (jika sudah memiliki) • PDF/JPG/PNG maks. 2 MB',
            zh: '可选（如有）• PDF/JPG/PNG 最大 2 MB',
        },
        accept: '.pdf,.jpg,.jpeg,.png',
        required: false,
    },
    {
        key: 'mcu_file',
        label: {
            id: 'Bukti / Surat Pengantar MCU',
            zh: '体检凭证 / 通知单 (MCU)',
        },
        hint: {
            id: 'Opsional jika sudah mengikuti MCU • PDF/JPG/PNG maks. 2 MB',
            zh: '可选（如已完成体检）• PDF/JPG/PNG 最大 2 MB',
        },
        accept: '.pdf,.jpg,.jpeg,.png',
        required: false,
    },
];

function formatFileSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

function PemberkasanMcuContent({
    initialNik = '',
    initialNama = '',
    initialNoHp = '',
}: PemberkasanMcuPageProps) {
    const { locale } = useLanguage();
    const { flash } = usePage<PageProps>().props;
    const [dismissedSuccess, setDismissedSuccess] = React.useState(false);

    const form = useForm<{
        nik: string;
        nama_lengkap: string;
        no_hp: string;
        ktp: File | null;
        kk: File | null;
        ijazah: File | null;
        pas_foto: File | null;
        skck: File | null;
        npwp_bpjs: File | null;
        mcu_file: File | null;
        keterangan_pemberkasan: string;
        persetujuan: boolean;
    }>({
        nik: initialNik,
        nama_lengkap: initialNama,
        no_hp: initialNoHp,
        ktp: null,
        kk: null,
        ijazah: null,
        pas_foto: null,
        skck: null,
        npwp_bpjs: null,
        mcu_file: null,
        keterangan_pemberkasan: '',
        persetujuan: false,
    });

    const successData = !dismissedSuccess
        ? (flash?.pemberkasan_mcu_success ?? null)
        : null;

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        setDismissedSuccess(false);
        form.post('/pemberkasan-mcu', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset(
                    'ktp',
                    'kk',
                    'ijazah',
                    'pas_foto',
                    'skck',
                    'npwp_bpjs',
                    'mcu_file',
                    'keterangan_pemberkasan',
                    'persetujuan',
                );
            },
        });
    };

    const handleReset = () => {
        setDismissedSuccess(true);
        form.reset();
        form.clearErrors();
    };

    const apiError = (form.errors as Record<string, string | undefined>).api;

    const renderFileCard = (field: UploadFieldConfig) => {
        const selectedFile = form.data[field.key];
        const fieldError = form.errors[field.key];

        return (
            <div
                key={field.key}
                className={`rounded-xl border p-4 transition-colors ${
                    fieldError
                        ? 'border-red-300 bg-red-50/40'
                        : selectedFile
                          ? 'border-emerald-200 bg-emerald-50/40'
                          : 'border-slate-200 bg-slate-50/50 hover:border-slate-300'
                }`}
            >
                <div className="flex items-start justify-between gap-2">
                    <div>
                        <Label
                            htmlFor={`file-${field.key}`}
                            className="text-sm font-semibold text-slate-900"
                        >
                            {field.label[locale]}{' '}
                            {field.required && (
                                <span className="text-red-500">*</span>
                            )}
                        </Label>
                        <p className="mt-0.5 text-xs text-slate-500">
                            {field.hint[locale]}
                        </p>
                    </div>
                    {selectedFile && (
                        <button
                            type="button"
                            onClick={() => form.setData(field.key, null)}
                            aria-label={
                                locale === 'zh' ? '移除文件' : 'Hapus file'
                            }
                            className="flex size-7 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                        >
                            <X className="size-3.5" />
                        </button>
                    )}
                </div>

                <div className="mt-3">
                    {selectedFile ? (
                        <div className="flex items-center gap-2 rounded-lg border border-emerald-200 bg-white px-3 py-2 text-xs">
                            <FileCheck2 className="size-4 shrink-0 text-emerald-600" />
                            <span className="min-w-0 flex-1 truncate font-medium text-slate-800">
                                {selectedFile.name}
                            </span>
                            <span className="shrink-0 font-mono text-[11px] text-slate-500">
                                {formatFileSize(selectedFile.size)}
                            </span>
                        </div>
                    ) : (
                        <label
                            htmlFor={`file-${field.key}`}
                            className="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-dashed border-slate-300 bg-white px-3 py-2.5 text-xs font-medium text-slate-600 transition-colors hover:border-[#0547D4] hover:text-[#0547D4]"
                        >
                            <FileUp className="size-4" />
                            <span>
                                {locale === 'zh'
                                    ? '点击选择文件'
                                    : 'Pilih File untuk Diunggah'}
                            </span>
                            <input
                                id={`file-${field.key}`}
                                type="file"
                                accept={field.accept}
                                className="sr-only"
                                onChange={(e) =>
                                    form.setData(
                                        field.key,
                                        e.target.files?.[0] ?? null,
                                    )
                                }
                            />
                        </label>
                    )}
                </div>

                {fieldError && (
                    <p className="mt-1.5 flex items-center gap-1 text-xs text-red-600">
                        <AlertCircle className="size-3.5 shrink-0" />
                        {fieldError}
                    </p>
                )}
            </div>
        );
    };

    return (
        <section className="mx-auto max-w-5xl px-4 py-12 sm:px-6 sm:py-14">
            {/* Header */}
            <div className="mb-7">
                <div className="mb-3 flex items-center gap-2.5">
                    <span
                        className="h-0.5 w-5 rounded-full bg-amber-500"
                        aria-hidden="true"
                    />
                    <span className="text-xs font-semibold tracking-[0.14em] text-[#0547D4] uppercase">
                        {locale === 'zh'
                            ? 'DONLIM 招聘中心'
                            : 'DONLIM RECRUITMENT'}
                    </span>
                </div>
                <h1 className="font-heading text-3xl font-bold tracking-tight text-[#0B2545] sm:text-4xl">
                    {locale === 'zh'
                        ? '上传入职资料与体检文件'
                        : 'Unggah Berkas Pemberkasan & MCU'}
                </h1>
                <p className="mt-2.5 max-w-2xl text-sm text-slate-600">
                    {locale === 'zh'
                        ? '请上传清晰的电子版入职文件。HR 团队将审核您的资料并在系统中更新体检与报到安排。'
                        : 'Unggah berkas persyaratan pemberkasan Anda secara online. Tim HR akan memeriksa kelengkapan berkas dan menetapkan jadwal MCU / onboarding.'}
                </p>

                <div className="mt-4 flex items-start gap-2.5 rounded-xl border border-blue-100 bg-blue-50/70 px-4 py-3 text-xs leading-relaxed text-slate-700">
                    <Info className="mt-0.5 size-4 shrink-0 text-[#0547D4]" />
                    <span>
                        {locale === 'zh'
                            ? '本页面仅限已通过面试并收到 HR 资料提交/体检通知的候选人使用。'
                            : 'Halaman ini khusus bagi kandidat yang telah dinyatakan lolos wawancara dan menerima undangan Pemberkasan / MCU dari tim HR.'}
                    </span>
                </div>
            </div>

            {successData ? (
                <div className="rounded-2xl border border-emerald-200 bg-white p-6 shadow-xs sm:p-8">
                    <div className="flex items-start gap-3.5">
                        <div className="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 text-white">
                            <CheckCircle2 className="size-5" />
                        </div>
                        <div>
                            <h2 className="font-heading text-xl font-bold text-emerald-950">
                                {locale === 'zh'
                                    ? '入职资料已成功上传至 HR 系统'
                                    : 'Berkas Pemberkasan Berhasil Dikirim'}
                            </h2>
                            <p className="mt-1 text-sm text-slate-600">
                                {locale === 'zh'
                                    ? `提交时间：${successData.submitted_at}。HR 团队审核完成后将更新您的应聘进度。`
                                    : `Berkas diterima pada ${successData.submitted_at}. Tim HR akan memverifikasi berkas Anda dan memperbarui jadwal di halaman Status Lamaran.`}
                            </p>
                        </div>
                    </div>

                    <div className="mt-6 space-y-4 rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 text-sm">
                        <div className="grid gap-3 sm:grid-cols-3">
                            <div>
                                <p className="text-xs text-slate-500">
                                    NIK KTP
                                </p>
                                <p className="font-mono font-semibold text-slate-900">
                                    {successData.nik}
                                </p>
                            </div>
                            <div>
                                <p className="text-xs text-slate-500">
                                    {locale === 'zh' ? '姓名' : 'Nama Lengkap'}
                                </p>
                                <p className="font-semibold text-slate-900">
                                    {successData.nama_lengkap}
                                </p>
                            </div>
                            <div>
                                <p className="text-xs text-slate-500">No. HP</p>
                                <p className="font-medium text-slate-900">
                                    {successData.no_hp}
                                </p>
                            </div>
                        </div>

                        <div className="border-t border-slate-200/80 pt-3">
                            <p className="mb-2 text-xs font-medium text-slate-500">
                                {locale === 'zh'
                                    ? '已上传文件：'
                                    : 'Berkas yang Berhasil Diunggah:'}
                            </p>
                            <div className="flex flex-wrap gap-2">
                                {successData.uploaded_files.map((label) => (
                                    <Badge
                                        key={label}
                                        variant="secondary"
                                        className="border border-emerald-200 bg-emerald-50 text-emerald-800"
                                    >
                                        <CheckCircle2 className="mr-1 size-3 text-emerald-600" />
                                        {label}
                                    </Badge>
                                ))}
                            </div>
                        </div>
                    </div>

                    <div className="mt-6 flex flex-wrap items-center gap-3">
                        <Link
                            href={`/status-lamaran?nik=${encodeURIComponent(successData.nik)}`}
                        >
                            <Button>
                                {locale === 'zh'
                                    ? '查询审核进度'
                                    : 'Pantau Status Verifikasi'}
                                <ArrowUpRight className="ml-1.5 size-4" />
                            </Button>
                        </Link>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={handleReset}
                        >
                            <RotateCcw className="mr-1.5 size-4" />
                            {locale === 'zh'
                                ? '重新上传'
                                : 'Unggah Berkas Lain'}
                        </Button>
                    </div>
                </div>
            ) : (
                <form
                    onSubmit={handleSubmit}
                    noValidate
                    className="space-y-8 rounded-2xl border border-slate-200/90 bg-white p-6 shadow-xs sm:p-8"
                >
                    {apiError && (
                        <div className="flex items-start gap-2.5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                            <AlertCircle className="mt-0.5 size-4 shrink-0 text-red-600" />
                            <span>{apiError}</span>
                        </div>
                    )}

                    {/* 1. Identitas Singkat */}
                    <div>
                        <h2 className="font-heading text-lg font-bold text-[#0B2545]">
                            {locale === 'zh'
                                ? '1. 候选人身份信息'
                                : '1. Identitas Kandidat'}
                        </h2>
                        <div className="mt-4 grid gap-4 sm:grid-cols-3">
                            <div>
                                <Label
                                    htmlFor="mcu-nik"
                                    className="text-xs font-medium text-slate-700"
                                >
                                    NIK KTP{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <Input
                                    id="mcu-nik"
                                    inputMode="numeric"
                                    maxLength={16}
                                    value={form.data.nik}
                                    onChange={(e) =>
                                        form.setData(
                                            'nik',
                                            e.target.value.replace(/\D/g, ''),
                                        )
                                    }
                                    placeholder="3321xxxxxxxxxxxx"
                                    className="mt-1.5 h-10 font-mono"
                                    required
                                />
                                {form.errors.nik && (
                                    <p className="mt-1 flex items-center gap-1 text-xs text-red-600">
                                        <AlertCircle className="size-3.5 shrink-0" />
                                        {form.errors.nik}
                                    </p>
                                )}
                            </div>

                            <div>
                                <Label
                                    htmlFor="mcu-nama"
                                    className="text-xs font-medium text-slate-700"
                                >
                                    {locale === 'zh'
                                        ? '完整姓名'
                                        : 'Nama Lengkap'}{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <Input
                                    id="mcu-nama"
                                    value={form.data.nama_lengkap}
                                    onChange={(e) =>
                                        form.setData(
                                            'nama_lengkap',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Sesuai KTP / pendaftaran"
                                    className="mt-1.5 h-10"
                                    required
                                />
                                {form.errors.nama_lengkap && (
                                    <p className="mt-1 flex items-center gap-1 text-xs text-red-600">
                                        <AlertCircle className="size-3.5 shrink-0" />
                                        {form.errors.nama_lengkap}
                                    </p>
                                )}
                            </div>

                            <div>
                                <Label
                                    htmlFor="mcu-hp"
                                    className="text-xs font-medium text-slate-700"
                                >
                                    {locale === 'zh'
                                        ? '手机号 / WhatsApp'
                                        : 'No. HP / WhatsApp'}{' '}
                                    <span className="text-red-500">*</span>
                                </Label>
                                <Input
                                    id="mcu-hp"
                                    type="tel"
                                    value={form.data.no_hp}
                                    onChange={(e) =>
                                        form.setData('no_hp', e.target.value)
                                    }
                                    placeholder="08xxxxxxxxxx"
                                    className="mt-1.5 h-10"
                                    required
                                />
                                {form.errors.no_hp && (
                                    <p className="mt-1 flex items-center gap-1 text-xs text-red-600">
                                        <AlertCircle className="size-3.5 shrink-0" />
                                        {form.errors.no_hp}
                                    </p>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* 2. Berkas Wajib */}
                    <div className="border-t border-slate-100 pt-6">
                        <div className="mb-4 flex items-center justify-between gap-2">
                            <h2 className="font-heading text-lg font-bold text-[#0B2545]">
                                {locale === 'zh'
                                    ? '2. 必备文件上传'
                                    : '2. Berkas Wajib'}
                            </h2>
                            <span className="text-xs font-medium text-slate-500">
                                {locale === 'zh'
                                    ? '需上传全部 4 项'
                                    : 'Wajib unggah 4 berkas'}
                            </span>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            {REQUIRED_FILES.map(renderFileCard)}
                        </div>
                    </div>

                    {/* 3. Berkas Tambahan (Opsional) */}
                    <div className="border-t border-slate-100 pt-6">
                        <div className="mb-4 flex items-center justify-between gap-2">
                            <h2 className="font-heading text-lg font-bold text-[#0B2545]">
                                {locale === 'zh'
                                    ? '3. 补充文件（可选）'
                                    : '3. Berkas Tambahan (Opsional)'}
                            </h2>
                            <span className="text-xs text-slate-500">
                                {locale === 'zh'
                                    ? '如有可一并上传'
                                    : 'Unggah jika sudah tersedia'}
                            </span>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-3">
                            {OPTIONAL_FILES.map(renderFileCard)}
                        </div>
                    </div>

                    {/* 4. Catatan & Persetujuan */}
                    <div className="space-y-4 border-t border-slate-100 pt-6">
                        <div>
                            <Label
                                htmlFor="ket-pemberkasan"
                                className="text-xs font-medium text-slate-700"
                            >
                                {locale === 'zh'
                                    ? '补充说明（可选）'
                                    : 'Catatan untuk Tim HR (Opsional)'}
                            </Label>
                            <textarea
                                id="ket-pemberkasan"
                                value={form.data.keterangan_pemberkasan}
                                onChange={(e) =>
                                    form.setData(
                                        'keterangan_pemberkasan',
                                        e.target.value,
                                    )
                                }
                                placeholder={
                                    locale === 'zh'
                                        ? '例如：SKCK 正在办理中，预计下周一补交。'
                                        : 'Contoh: SKCK sedang diperpanjang dan akan menyusul hari Senin.'
                                }
                                className="mt-1.5 min-h-[76px] w-full rounded-lg border border-slate-200 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0547D4] focus:ring-2 focus:ring-[#0547D4]/15 focus:outline-none"
                            />
                        </div>

                        <div>
                            <label className="flex cursor-pointer items-start gap-2.5 text-xs leading-relaxed text-slate-700">
                                <input
                                    type="checkbox"
                                    checked={form.data.persetujuan}
                                    onChange={(e) =>
                                        form.setData(
                                            'persetujuan',
                                            e.target.checked,
                                        )
                                    }
                                    className="mt-0.5 size-4 rounded border-slate-300 text-[#0547D4] focus:ring-[#0547D4]"
                                />
                                <span>
                                    {locale === 'zh'
                                        ? '本人声明所上传文件真实有效，并同意将其用于 PT Donlim Technology Indonesia 的入职审核。'
                                        : 'Saya menyatakan seluruh berkas yang diunggah asli dan benar, serta menyetujui penggunaannya untuk proses administrasi rekrutmen PT Donlim Technology Indonesia.'}
                                </span>
                            </label>
                            {form.errors.persetujuan && (
                                <p className="mt-1.5 flex items-center gap-1 text-xs text-red-600">
                                    <AlertCircle className="size-3.5 shrink-0" />
                                    {form.errors.persetujuan}
                                </p>
                            )}
                        </div>

                        <Button
                            type="submit"
                            disabled={form.processing}
                            className="h-11 w-full rounded-lg bg-[#0547D4] text-sm font-semibold text-white hover:bg-[#0439AD]"
                        >
                            {form.processing && (
                                <Loader2 className="mr-2 size-4 animate-spin" />
                            )}
                            {locale === 'zh'
                                ? '提交入职资料文件'
                                : 'Kirim Berkas Pemberkasan'}
                        </Button>
                    </div>
                </form>
            )}
        </section>
    );
}

export default function PemberkasanMcuPage(props: PemberkasanMcuPageProps) {
    return (
        <PublicLayout>
            <Head title="Pemberkasan & MCU | PT Donlim Technology Indonesia" />
            <PemberkasanMcuContent {...props} />
        </PublicLayout>
    );
}
