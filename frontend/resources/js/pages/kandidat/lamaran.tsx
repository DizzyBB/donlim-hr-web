import { Link } from '@inertiajs/react';
import {
    ArrowUpRight,
    CalendarDays,
    Check,
    CheckCircle2,
    MapPin,
    XCircle,
} from 'lucide-react';
import { useLanguage } from '@/components/language-provider';
import { HrNoteCard } from '@/components/recruitment/hr-note-card';
import { Button } from '@/components/ui/button';
import { CandidatePortalLayout } from '@/layouts/candidate-portal-layout';
import {
    GLASS_CARD,
    GLASS_INNER,
    PORTAL_ROUTES,
    STAGES,
    type CandidatePortalPageProps,
} from '@/types/candidate-portal';

function LamaranContent({
    lamarans = [],
    riwayatPsikotes = [],
}: CandidatePortalPageProps) {
    const { locale } = useLanguage();
    const isZh = locale === 'zh';
    const hasCompletedPsikotes = riwayatPsikotes.length > 0;

    return (
        <section className="space-y-5">
            <div className="flex flex-col items-center gap-3 text-center sm:flex-row sm:items-end sm:justify-between sm:text-left">
                <div>
                    <h1 className="font-heading text-xl font-bold tracking-tight text-[#0B2545]">
                        {isZh ? '我的申请' : 'Lamaran Saya'}
                    </h1>
                    <p className="mt-0.5 text-xs text-slate-600">
                        {isZh
                            ? '实时查看 PT Donlim HR 的选拔进度。'
                            : 'Pantau status seleksi secara real-time dari HR PT Donlim.'}
                    </p>
                </div>
                <Button
                    asChild
                    size="sm"
                    variant="outline"
                    className="rounded-xl border-white/90 bg-white/80 text-xs font-semibold backdrop-blur-md hover:bg-white"
                >
                    <Link href={PORTAL_ROUTES.lowongan}>
                        {isZh ? '+ 申请其他职位' : '+ Lamar Posisi Lain'}
                    </Link>
                </Button>
            </div>

            {lamarans.length === 0 ? (
                <div className={`${GLASS_CARD} px-6 py-12 text-center`}>
                    <p className="text-sm font-semibold text-slate-800">
                        {isZh
                            ? '暂无应聘申请记录'
                            : 'Belum ada lamaran tercatat'}
                    </p>
                    <p className="mt-1 text-xs text-slate-500">
                        {isZh
                            ? '浏览开放职位并提交您的第一份申请。'
                            : 'Jelajahi lowongan terbuka dan kirim lamaran pertama Anda.'}
                    </p>
                    <Button
                        asChild
                        size="sm"
                        className="mt-4 rounded-xl bg-gradient-to-r from-[#0547D4] to-[#2563EB] shadow-sm shadow-blue-600/20"
                    >
                        <Link href={PORTAL_ROUTES.lowongan}>
                            {isZh ? '浏览职位' : 'Cari Lowongan'}
                        </Link>
                    </Button>
                </div>
            ) : (
                <div className="space-y-4">
                    {lamarans.map((item) => {
                        const isRejected = item.status === 'rejected';
                        const isAccepted = item.status === 'accepted';
                        const activeIdx = isRejected
                            ? -1
                            : Math.max(
                                  0,
                                  STAGES.findIndex(
                                      (s) => s.key === item.status,
                                  ),
                              );

                        return (
                            <article
                                key={item.id}
                                className={`${GLASS_CARD} space-y-5 p-5 sm:p-6`}
                            >
                                <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                                    <div>
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="rounded-md bg-blue-500/10 px-2 py-0.5 font-mono text-[11px] font-semibold text-[#0547D4]">
                                                {item.kode_registrasi}
                                            </span>
                                            {item.departemen && (
                                                <span className="rounded-md bg-slate-900/[0.05] px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                                    {item.departemen}
                                                </span>
                                            )}
                                        </div>
                                        <h2 className="mt-2 font-heading text-lg font-bold text-[#0B2545] sm:text-xl">
                                            {item.posisi}
                                        </h2>
                                        <div className="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500">
                                            <span className="inline-flex items-center gap-1.5">
                                                <MapPin className="size-3.5 text-slate-400" />
                                                {item.lokasi}
                                            </span>
                                            {item.tanggal_daftar && (
                                                <span className="inline-flex items-center gap-1.5">
                                                    <CalendarDays className="size-3.5 text-slate-400" />
                                                    {item.tanggal_daftar}
                                                </span>
                                            )}
                                        </div>
                                    </div>

                                    <span
                                        className={`inline-flex shrink-0 items-center gap-1.5 self-start rounded-full border px-3 py-1 text-xs font-semibold shadow-2xs ${
                                            isAccepted
                                                ? 'border-emerald-200/90 bg-emerald-50/90 text-emerald-700'
                                                : isRejected
                                                  ? 'border-red-200/90 bg-red-50/90 text-red-700'
                                                  : 'border-blue-200/90 bg-blue-50/90 text-[#0547D4]'
                                        }`}
                                    >
                                        {isAccepted ? (
                                            <CheckCircle2 className="size-3.5" />
                                        ) : isRejected ? (
                                            <XCircle className="size-3.5" />
                                        ) : (
                                            <span className="size-1.5 rounded-full bg-[#0547D4]" />
                                        )}
                                        {isRejected
                                            ? isZh
                                                ? '未通过'
                                                : 'Belum Lolos'
                                            : (STAGES[activeIdx]?.[locale] ??
                                              item.status)}
                                    </span>
                                </div>

                                {!isRejected && (
                                    <div className={`${GLASS_INNER} px-4 py-4`}>
                                        <div className="mb-3 flex items-center justify-between text-[11px]">
                                            <span className="font-semibold text-slate-600">
                                                {locale === 'zh'
                                                    ? '选拔进度'
                                                    : 'Progres Seleksi'}
                                            </span>
                                            <span
                                                className={`font-mono font-semibold ${
                                                    isAccepted
                                                        ? 'text-emerald-700'
                                                        : 'text-[#0547D4]'
                                                }`}
                                            >
                                                {locale === 'zh'
                                                    ? `第 ${activeIdx + 1}/${STAGES.length} 阶段`
                                                    : `Tahap ${activeIdx + 1} dari ${STAGES.length}`}
                                            </span>
                                        </div>

                                        <div className="overflow-x-auto pt-2 pb-1">
                                            <ol className="grid min-w-[460px] grid-cols-6 gap-0">
                                                {STAGES.map((stage, idx) => {
                                                    const isDone =
                                                        idx < activeIdx ||
                                                        isAccepted;
                                                    const isCurrent =
                                                        idx === activeIdx &&
                                                        !isAccepted;
                                                    return (
                                                        <li
                                                            key={stage.key}
                                                            className="flex flex-col items-center text-center"
                                                        >
                                                            <div className="relative flex w-full items-center justify-center">
                                                                {idx > 0 && (
                                                                    <span
                                                                        className={`absolute right-1/2 left-0 h-[2.5px] ${
                                                                            idx <=
                                                                            activeIdx
                                                                                ? isAccepted
                                                                                    ? 'bg-emerald-500'
                                                                                    : 'bg-[#0547D4]'
                                                                                : 'bg-slate-200'
                                                                        }`}
                                                                    />
                                                                )}
                                                                {idx <
                                                                    STAGES.length -
                                                                        1 && (
                                                                    <span
                                                                        className={`absolute right-0 left-1/2 h-[2.5px] ${
                                                                            idx <
                                                                                activeIdx ||
                                                                            isAccepted
                                                                                ? isAccepted
                                                                                    ? 'bg-emerald-500'
                                                                                    : 'bg-[#0547D4]'
                                                                                : 'bg-slate-200'
                                                                        }`}
                                                                    />
                                                                )}
                                                                <span
                                                                    className={`relative z-10 flex size-8 items-center justify-center rounded-full text-xs font-bold transition-all ${
                                                                        isDone
                                                                            ? isAccepted
                                                                                ? 'bg-emerald-600 text-white shadow-xs'
                                                                                : 'bg-[#0547D4] text-white shadow-xs'
                                                                            : isCurrent
                                                                              ? 'bg-gradient-to-br from-[#0547D4] to-[#2563EB] text-white shadow-sm ring-4 shadow-blue-600/30 ring-blue-500/20'
                                                                              : 'border-2 border-slate-200 bg-white text-slate-500'
                                                                    }`}
                                                                >
                                                                    {isDone ? (
                                                                        <Check className="size-4" />
                                                                    ) : (
                                                                        idx + 1
                                                                    )}
                                                                </span>
                                                            </div>
                                                            <span
                                                                className={`mt-2 px-1 text-[11px] leading-tight ${
                                                                    isCurrent
                                                                        ? 'font-bold text-[#0547D4]'
                                                                        : isDone
                                                                          ? 'font-semibold text-slate-700'
                                                                          : 'font-medium text-slate-400'
                                                                }`}
                                                            >
                                                                {stage[locale]}
                                                            </span>
                                                        </li>
                                                    );
                                                })}
                                            </ol>
                                        </div>
                                    </div>
                                )}

                                {item.catatan_hr && (
                                    <HrNoteCard
                                        note={item.catatan_hr}
                                        title={
                                            isRejected
                                                ? isZh
                                                    ? 'HR 审核备注'
                                                    : 'Catatan HR'
                                                : `${isZh ? 'HR 备注' : 'Catatan HR'} · ${STAGES[activeIdx]?.[locale] ?? item.status}`
                                        }
                                        tone={
                                            isRejected
                                                ? 'danger'
                                                : isAccepted
                                                  ? 'success'
                                                  : 'info'
                                        }
                                    />
                                )}

                                {item.status === 'psikotes' &&
                                    (hasCompletedPsikotes ? (
                                        <div
                                            className={`${GLASS_INNER} flex items-center gap-2.5 border-emerald-200/70 bg-emerald-50/70 px-4 py-3 text-xs font-medium text-emerald-900`}
                                        >
                                            <CheckCircle2 className="size-4 shrink-0 text-emerald-600" />
                                            <span>
                                                {isZh
                                                    ? '您已完成在线测评，结果正在由 HR 团队审核中。'
                                                    : 'Anda sudah menyelesaikan Psikotes Online. Hasil sedang direview oleh tim HR.'}
                                            </span>
                                        </div>
                                    ) : (
                                        <div
                                            className={`${GLASS_INNER} flex flex-col items-center justify-between gap-3 px-4 py-3 text-center sm:flex-row sm:text-left`}
                                        >
                                            <p className="text-xs text-slate-700">
                                                {isZh
                                                    ? '您已进入在线测评阶段，请输入 HR 提供的口令 (Token) 开始测评。'
                                                    : 'Anda berada di tahap Psikotes Online. Masukkan token dari HR untuk memulai.'}
                                            </p>
                                            <Button
                                                asChild
                                                size="sm"
                                                className="rounded-xl bg-gradient-to-r from-[#0547D4] to-[#2563EB] text-xs"
                                            >
                                                <Link
                                                    href={
                                                        PORTAL_ROUTES.psikotes
                                                    }
                                                >
                                                    {isZh
                                                        ? '开始测评'
                                                        : 'Mulai Psikotes'}
                                                    <ArrowUpRight className="ml-1 size-3.5" />
                                                </Link>
                                            </Button>
                                        </div>
                                    ))}

                                {item.status === 'mcu' && (
                                    <div
                                        className={`${GLASS_INNER} flex flex-col items-center justify-between gap-3 border-blue-200/60 bg-blue-50/60 px-4 py-3 text-center sm:flex-row sm:text-left`}
                                    >
                                        <p className="text-xs text-slate-700">
                                            {isZh
                                                ? '请立即上传您的入职资料与体检 (MCU) 文件。'
                                                : 'Unggah berkas persyaratan Pemberkasan & MCU Anda sekarang.'}
                                        </p>
                                        <Button
                                            asChild
                                            size="sm"
                                            className="rounded-xl bg-gradient-to-r from-[#0547D4] to-[#2563EB] text-xs"
                                        >
                                            <Link href={PORTAL_ROUTES.profil}>
                                                {isZh
                                                    ? '上传文件'
                                                    : 'Unggah Berkas'}
                                                <ArrowUpRight className="ml-1 size-3.5" />
                                            </Link>
                                        </Button>
                                    </div>
                                )}
                            </article>
                        );
                    })}
                </div>
            )}
        </section>
    );
}

export default function CandidateLamaranPage(props: CandidatePortalPageProps) {
    return (
        <CandidatePortalLayout
            activeTab="lamaran"
            title={{ id: 'Lamaran Saya', zh: '我的申请' }}
            candidate={props.candidate}
            lamarans={props.lamarans}
            pemberkasanMcu={props.pemberkasanMcu}
            riwayatPsikotes={props.riwayatPsikotes}
            lowongans={props.lowongans}
            apiError={props.apiError}
        >
            <LamaranContent {...props} />
        </CandidatePortalLayout>
    );
}
