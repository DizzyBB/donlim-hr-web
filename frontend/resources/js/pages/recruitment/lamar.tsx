import * as React from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    Briefcase,
    Check,
    CheckCircle2,
    Copy,
    FileUp,
    Loader2,
    MapPin,
    Send,
    ShieldAlert,
    UserCheck,
} from 'lucide-react';
import { PublicLayout } from '@/layouts/public-layout';
import { useLanguage } from '@/components/language-provider';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

interface PosisiItem {
    id: number;
    nama: string;
}

interface LamaranSuccess {
    kode_registrasi: string;
    nama_lengkap: string;
    posisi: string;
    nik: string;
}

interface CandidateProfilePrefill {
    nama_lengkap: string;
    nik: string;
    no_hp: string;
    email: string;
    domisili: string;
    pendidikan: string;
    pengalaman: string;
}

interface LamarProps {
    posisi?: string;
    lowonganId?: number | null;
    posisis?: PosisiItem[];
    candidateProfile?: CandidateProfilePrefill | null;
}

function LamarContent({
    posisi = '',
    lowonganId = null,
    posisis = [],
    candidateProfile = null,
}: LamarProps) {
    const { locale } = useLanguage();
    const page = usePage<{
        flash?: { lamaran_success?: LamaranSuccess | null };
    }>();
    const successData = page.props.flash?.lamaran_success ?? null;
    const [copiedCode, setCopiedCode] = React.useState(false);

    const handleCopyCode = async (code: string) => {
        try {
            await navigator.clipboard.writeText(code);
            setCopiedCode(true);
            window.setTimeout(() => setCopiedCode(false), 2000);
        } catch {
            // Abaikan jika clipboard API dibatasi
        }
    };

    const { data, setData, post, processing, errors, reset } = useForm<{
        lowongan_id: number | string;
        posisi: string;
        nama_lengkap: string;
        nik: string;
        no_hp: string;
        email: string;
        domisili: string;
        pendidikan: string;
        pengalaman: string;
        cv: File | null;
        persetujuan: boolean;
    }>({
        lowongan_id: lowonganId ?? '',
        posisi: posisi || posisis[0]?.nama || '',
        nama_lengkap: candidateProfile?.nama_lengkap ?? '',
        nik: candidateProfile?.nik ?? '',
        no_hp: candidateProfile?.no_hp ?? '',
        email: candidateProfile?.email ?? '',
        domisili: candidateProfile?.domisili ?? '',
        pendidikan: candidateProfile?.pendidikan || 'SMA/SMK',
        pengalaman: candidateProfile?.pengalaman ?? '',
        cv: null,
        persetujuan: false,
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/karier/lamar', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => reset('cv', 'pengalaman', 'persetujuan'),
        });
    };

    if (successData) {
        return (
            <section className="mx-auto max-w-2xl px-4 py-16 sm:px-6">
                <div className="rounded-3xl border border-emerald-200 bg-white p-8 text-center shadow-sm sm:p-10">
                    <div className="mx-auto mb-4 flex size-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                        <CheckCircle2 className="size-8" />
                    </div>
                    <Badge variant="secondary" className="mb-3">
                        {locale === 'zh' ? '申请已提交' : 'LAMARAN TERKIRIM'}
                    </Badge>
                    <h1 className="font-heading text-2xl font-bold text-slate-900 sm:text-3xl">
                        {locale === 'zh'
                            ? '感谢您的申请！'
                            : 'Terima kasih, lamaran Anda telah diterima!'}
                    </h1>
                    <p className="mt-2 text-sm text-slate-600">
                        {locale === 'zh'
                            ? '我们的招聘团队将审核您的资料，请保存好以下登记编号。'
                            : 'Tim HR PT Donlim Technology Indonesia akan meninjau berkas Anda. Simpan kode registrasi berikut untuk pemantauan.'}
                    </p>

                    <div className="mt-6 rounded-2xl border border-slate-200 bg-slate-50 p-5 text-left text-sm">
                        <div className="flex items-center justify-between gap-2 border-b border-slate-200 pb-3">
                            <span className="text-slate-500">
                                {locale === 'zh'
                                    ? '登记编号'
                                    : 'Kode Registrasi'}
                            </span>
                            <div className="flex items-center gap-2">
                                <span className="font-mono text-base font-bold text-[#0547D4]">
                                    {successData.kode_registrasi}
                                </span>
                                <button
                                    type="button"
                                    onClick={() =>
                                        handleCopyCode(
                                            successData.kode_registrasi,
                                        )
                                    }
                                    className="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900"
                                >
                                    {copiedCode ? (
                                        <>
                                            <Check className="size-3.5 text-emerald-600" />
                                            <span>
                                                {locale === 'zh'
                                                    ? '已复制'
                                                    : 'Tersalin'}
                                            </span>
                                        </>
                                    ) : (
                                        <>
                                            <Copy className="size-3.5" />
                                            <span>
                                                {locale === 'zh'
                                                    ? '复制'
                                                    : 'Salin'}
                                            </span>
                                        </>
                                    )}
                                </button>
                            </div>
                        </div>
                        <div className="mt-3 space-y-1.5 text-slate-700">
                            <p>
                                <span className="text-slate-500">
                                    {locale === 'zh' ? '姓名' : 'Nama'}:
                                </span>{' '}
                                <strong>{successData.nama_lengkap}</strong>
                            </p>
                            <p>
                                <span className="text-slate-500">
                                    {locale === 'zh' ? '应聘职位' : 'Posisi'}:
                                </span>{' '}
                                <strong>{successData.posisi}</strong>
                            </p>
                            <p>
                                <span className="text-slate-500">NIK:</span>{' '}
                                <strong className="font-mono">
                                    {successData.nik}
                                </strong>
                            </p>
                        </div>
                    </div>

                    <div className="mt-8 flex flex-wrap items-center justify-center gap-3">
                        <Link
                            href={`/status-lamaran?nik=${encodeURIComponent(successData.nik)}`}
                        >
                            <Button>
                                {locale === 'zh'
                                    ? '查询应聘进度'
                                    : 'Cek Status Lamaran'}
                            </Button>
                        </Link>
                        <Link href="/karier">
                            <Button variant="outline">
                                {locale === 'zh'
                                    ? '返回职位列表'
                                    : 'Kembali ke Lowongan'}
                            </Button>
                        </Link>
                    </div>
                </div>
            </section>
        );
    }

    return (
        <section className="mx-auto max-w-6xl px-4 py-12 sm:px-6">
            <Link
                href="/karier"
                className="mb-6 inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition-colors hover:text-[#0547D4]"
            >
                <ArrowLeft className="size-4" />
                {locale === 'zh'
                    ? '返回职位列表'
                    : 'Kembali ke Daftar Lowongan'}
            </Link>

            <div className="grid gap-8 lg:grid-cols-12 lg:items-start">
                {/* Left: Application Form */}
                <form
                    onSubmit={handleSubmit}
                    className="space-y-8 rounded-3xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8 lg:col-span-8"
                >
                    <div>
                        <Badge variant="brand" className="mb-2">
                            {locale === 'zh'
                                ? '在线申请表'
                                : 'FORMULIR LAMARAN ONLINE'}
                        </Badge>
                        <h1 className="font-heading text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                            {locale === 'zh'
                                ? '填写应聘资料'
                                : 'Lengkapi Data Lamaran Anda'}
                        </h1>
                        <p className="mt-1.5 text-sm text-slate-600">
                            {locale === 'zh'
                                ? '请确保填写的身份证号 (NIK) 与联系方式准确无误。'
                                : 'Pastikan NIK dan nomor WhatsApp aktif agar tim HR dapat menghubungi Anda untuk tahap selanjutnya.'}
                        </p>
                    </div>

                    {/* Step 1: Posisi */}
                    <div className="space-y-4 border-t border-slate-100 pt-6">
                        <div className="flex items-center gap-2">
                            <span className="flex size-6 items-center justify-center rounded-full bg-[#0547D4] font-mono text-xs font-bold text-white">
                                1
                            </span>
                            <h2 className="font-heading text-base font-semibold text-slate-900">
                                {locale === 'zh'
                                    ? '应聘职位'
                                    : 'Posisi yang Dilamar'}
                            </h2>
                        </div>

                        <div>
                            <Label htmlFor="posisi">
                                {locale === 'zh'
                                    ? '目标岗位'
                                    : 'Nama Posisi'}
                            </Label>
                            <Input
                                id="posisi"
                                list="posisi-options"
                                value={data.posisi}
                                onChange={(e) =>
                                    setData('posisi', e.target.value)
                                }
                                placeholder={
                                    locale === 'zh'
                                        ? '选择或输入职位名称'
                                        : 'Pilih atau ketik posisi'
                                }
                                className="mt-1.5"
                                required
                            />
                            <datalist id="posisi-options">
                                {posisis.map((j) => (
                                    <option key={j.id} value={j.nama} />
                                ))}
                            </datalist>
                            {errors.posisi && (
                                <p className="mt-1 text-xs text-red-600">
                                    {errors.posisi}
                                </p>
                            )}
                        </div>
                    </div>

                    {/* Step 2: Data Diri */}
                    <div className="space-y-4 border-t border-slate-100 pt-6">
                        <div className="flex items-center gap-2">
                            <span className="flex size-6 items-center justify-center rounded-full bg-[#0547D4] font-mono text-xs font-bold text-white">
                                2
                            </span>
                            <h2 className="font-heading text-base font-semibold text-slate-900">
                                {locale === 'zh'
                                    ? '个人基本信息'
                                    : 'Data Diri Kandidat'}
                            </h2>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <Label htmlFor="nama_lengkap">
                                    {locale === 'zh'
                                        ? '姓名（与身份证一致）'
                                        : 'Nama Lengkap (sesuai KTP)'}
                                </Label>
                                <Input
                                    id="nama_lengkap"
                                    value={data.nama_lengkap}
                                    onChange={(e) =>
                                        setData('nama_lengkap', e.target.value)
                                    }
                                    placeholder="Ahmad Santoso"
                                    className="mt-1.5"
                                    required
                                />
                                {errors.nama_lengkap && (
                                    <p className="mt-1 text-xs text-red-600">
                                        {errors.nama_lengkap}
                                    </p>
                                )}
                            </div>

                            <div>
                                <Label htmlFor="nik">
                                    {locale === 'zh'
                                        ? '身份证号 (16位 NIK)'
                                        : 'NIK (16 Digit KTP)'}
                                </Label>
                                <Input
                                    id="nik"
                                    value={data.nik}
                                    onChange={(e) =>
                                        setData(
                                            'nik',
                                            e.target.value
                                                .replace(/\D/g, '')
                                                .slice(0, 16),
                                        )
                                    }
                                    placeholder="3321xxxxxxxxxxxx"
                                    className="mt-1.5 font-mono"
                                    maxLength={16}
                                    required
                                />
                                {errors.nik && (
                                    <p className="mt-1 text-xs text-red-600">
                                        {errors.nik}
                                    </p>
                                )}
                            </div>

                            <div>
                                <Label htmlFor="no_hp">
                                    {locale === 'zh'
                                        ? '手机 / WhatsApp'
                                        : 'No. WhatsApp Aktif'}
                                </Label>
                                <Input
                                    id="no_hp"
                                    type="tel"
                                    value={data.no_hp}
                                    onChange={(e) =>
                                        setData('no_hp', e.target.value)
                                    }
                                    placeholder="0812xxxxxxxx"
                                    className="mt-1.5"
                                    required
                                />
                                {errors.no_hp && (
                                    <p className="mt-1 text-xs text-red-600">
                                        {errors.no_hp}
                                    </p>
                                )}
                            </div>

                            <div>
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    value={data.email}
                                    onChange={(e) =>
                                        setData('email', e.target.value)
                                    }
                                    placeholder="nama@email.com"
                                    className="mt-1.5"
                                    required
                                />
                                {errors.email && (
                                    <p className="mt-1 text-xs text-red-600">
                                        {errors.email}
                                    </p>
                                )}
                            </div>

                            <div className="sm:col-span-2">
                                <Label htmlFor="domisili">
                                    {locale === 'zh'
                                        ? '现居城市'
                                        : 'Domisili / Kota Saat Ini'}
                                </Label>
                                <Input
                                    id="domisili"
                                    value={data.domisili}
                                    onChange={(e) =>
                                        setData('domisili', e.target.value)
                                    }
                                    placeholder="Demak / Semarang, Jawa Tengah"
                                    className="mt-1.5"
                                    required
                                />
                                {errors.domisili && (
                                    <p className="mt-1 text-xs text-red-600">
                                        {errors.domisili}
                                    </p>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Step 3: Kualifikasi & CV */}
                    <div className="space-y-4 border-t border-slate-100 pt-6">
                        <div className="flex items-center gap-2">
                            <span className="flex size-6 items-center justify-center rounded-full bg-[#0547D4] font-mono text-xs font-bold text-white">
                                3
                            </span>
                            <h2 className="font-heading text-base font-semibold text-slate-900">
                                {locale === 'zh'
                                    ? '学历与简历 (CV)'
                                    : 'Kualifikasi & Unggah CV'}
                            </h2>
                        </div>

                        <div>
                            <Label htmlFor="pendidikan">
                                {locale === 'zh'
                                    ? '最高学历'
                                    : 'Pendidikan Terakhir'}
                            </Label>
                            <select
                                id="pendidikan"
                                value={data.pendidikan}
                                onChange={(e) =>
                                    setData('pendidikan', e.target.value)
                                }
                                className="mt-1.5 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                            >
                                <option value="SMA/SMK">SMA / SMK</option>
                                <option value="D3">Diploma (D3)</option>
                                <option value="S1/D4">Sarjana (S1 / D4)</option>
                                <option value="S2">Magister (S2)</option>
                            </select>
                        </div>

                        <div>
                            <Label htmlFor="pengalaman">
                                {locale === 'zh'
                                    ? '工作经历简述（选填）'
                                    : 'Ringkasan Pengalaman Kerja (Opsional)'}
                            </Label>
                            <Textarea
                                id="pengalaman"
                                value={data.pengalaman}
                                onChange={(e) =>
                                    setData('pengalaman', e.target.value)
                                }
                                placeholder={
                                    locale === 'zh'
                                        ? '简述您过往的相关工作经验...'
                                        : 'Ceritakan singkat pengalaman kerja atau keahlian relevan Anda...'
                                }
                                rows={3}
                                className="mt-1.5"
                            />
                        </div>

                        <div>
                            <Label htmlFor="cv-upload">
                                {locale === 'zh'
                                    ? '上传简历 (PDF, 最大 2MB)'
                                    : 'Unggah CV (Format PDF, Maks. 2MB)'}
                            </Label>
                            <label
                                htmlFor="cv-upload"
                                className="mt-1.5 flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/70 px-4 py-6 text-center transition-colors hover:border-[#0547D4] hover:bg-blue-50/40"
                            >
                                <FileUp className="mb-2 size-6 text-[#0547D4]" />
                                {data.cv ? (
                                    <span className="text-sm font-medium text-slate-900">
                                        {data.cv.name} (
                                        {(data.cv.size / 1024).toFixed(0)} KB)
                                    </span>
                                ) : (
                                    <>
                                        <span className="text-sm font-medium text-slate-700">
                                            {locale === 'zh'
                                                ? '点击选择 PDF 文件'
                                                : 'Klik untuk memilih file PDF'}
                                        </span>
                                        <span className="mt-0.5 text-xs text-slate-500">
                                            PDF max. 2MB
                                        </span>
                                    </>
                                )}
                                <input
                                    id="cv-upload"
                                    type="file"
                                    accept="application/pdf,.pdf"
                                    className="sr-only"
                                    onChange={(e) =>
                                        setData(
                                            'cv',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                            </label>
                            {errors.cv && (
                                <p className="mt-1 text-xs text-red-600">
                                    {errors.cv}
                                </p>
                            )}
                        </div>
                    </div>

                    {/* Declaration & Submit */}
                    <div className="space-y-4 border-t border-slate-100 pt-6">
                        <label className="flex cursor-pointer items-start gap-3 text-sm text-slate-600">
                            <input
                                type="checkbox"
                                checked={data.persetujuan}
                                onChange={(e) =>
                                    setData('persetujuan', e.target.checked)
                                }
                                className="mt-1 size-4 rounded border-slate-300 accent-[#0547D4]"
                                required
                            />
                            <span>
                                {locale === 'zh'
                                    ? '本人声明所填写的所有资料真实有效，如有虚假愿承担相应责任。'
                                    : 'Saya menyatakan bahwa seluruh data dan dokumen yang saya kirimkan adalah benar dan dapat dipertanggungjawabkan.'}
                            </span>
                        </label>
                        {errors.persetujuan && (
                            <p className="text-xs text-red-600">
                                {errors.persetujuan}
                            </p>
                        )}
                        {(errors as Record<string, string>).api && (
                            <div className="rounded-xl border border-red-200 bg-red-50 p-3 text-xs text-red-800">
                                {(errors as Record<string, string>).api}
                            </div>
                        )}

                        <Button
                            type="submit"
                            size="xl"
                            className="w-full"
                            disabled={processing}
                        >
                            {processing ? (
                                <Loader2 className="mr-2 size-4 animate-spin" />
                            ) : (
                                <Send className="mr-2 size-4" />
                            )}
                            {processing
                                ? locale === 'zh'
                                    ? '正在提交...'
                                    : 'Mengirim Lamaran...'
                                : locale === 'zh'
                                  ? '提交申请'
                                  : 'Kirim Lamaran Sekarang'}
                        </Button>
                    </div>
                </form>

                {/* Right: Sticky Summary & Recruitment Guide */}
                <aside className="space-y-5 lg:sticky lg:top-24 lg:col-span-4">
                    <div className="rounded-2xl border border-slate-200 bg-[#0B2559] p-6 text-white shadow-sm">
                        <span className="font-mono text-xs tracking-wider text-amber-300 uppercase">
                            PT DONLIM TECHNOLOGY INDONESIA
                        </span>
                        <h2 className="mt-2 font-heading text-xl font-bold">
                            {data.posisi ||
                                (locale === 'zh'
                                    ? '未选择职位'
                                    : 'Pilih Posisi')}
                        </h2>
                        <div className="mt-4 space-y-2 text-sm text-slate-200">
                            <p className="flex items-center gap-2">
                                <MapPin className="size-4 text-amber-400" />
                                Jatengland Industrial Park Sayung (JIPS), Demak
                            </p>
                            <p className="flex items-center gap-2">
                                <Briefcase className="size-4 text-amber-400" />
                                {locale === 'zh'
                                    ? '全职 · 制造基地'
                                    : 'Full-time · Onsite'}
                            </p>
                        </div>
                    </div>

                    <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
                        <div className="mb-3 flex items-center gap-2 font-heading text-sm font-semibold text-slate-900">
                            <UserCheck className="size-4 text-[#0547D4]" />
                            {locale === 'zh'
                                ? '后续流程'
                                : 'Tahapan Setelah Melamar'}
                        </div>
                        <ol className="space-y-2.5 text-xs text-slate-600">
                            <li>
                                1.{' '}
                                {locale === 'zh'
                                    ? 'HR 资料审核'
                                    : 'Verifikasi administrasi oleh tim HR'}
                            </li>
                            <li>
                                2.{' '}
                                {locale === 'zh'
                                    ? '获取在线测评 Token'
                                    : 'Pengiriman token Psikotes Online'}
                            </li>
                            <li>
                                3.{' '}
                                {locale === 'zh'
                                    ? 'HR 与部门面试'
                                    : 'Wawancara HR & User departemen'}
                            </li>
                            <li>
                                4.{' '}
                                {locale === 'zh'
                                    ? '体检 (MCU) 与入职'
                                    : 'Pemberkasan, MCU & Onboarding'}
                            </li>
                        </ol>
                    </div>

                    <div className="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-xs text-amber-950">
                        <div className="mb-1.5 flex items-center gap-2 font-semibold">
                            <ShieldAlert className="size-4 text-amber-700" />
                            {locale === 'zh'
                                ? '防诈骗提醒'
                                : 'Peringatan Resmi'}
                        </div>
                        {locale === 'zh'
                            ? 'PT Donlim Technology Indonesia 的所有招聘流程均不收取任何费用。'
                            : 'Seluruh proses rekrutmen PT Donlim Technology Indonesia tidak dipungut biaya apa pun (gratis).'}
                    </div>
                </aside>
            </div>
        </section>
    );
}

export default function LamarPage(props: LamarProps) {
    return (
        <PublicLayout>
            <Head title="Lamar Pekerjaan | PT Donlim Technology Indonesia" />
            <LamarContent {...props} />
        </PublicLayout>
    );
}
