import { AlertTriangle, CheckCircle2, MessageSquareText } from 'lucide-react';
import { useLanguage } from '@/components/language-provider';

export type HrNoteTone = 'info' | 'success' | 'warning' | 'danger';

interface HrNoteCardProps {
    note: string;
    title?: string;
    tone?: HrNoteTone;
    className?: string;
}

const TONE_STYLES: Record<
    HrNoteTone,
    {
        container: string;
        iconBox: string;
        label: string;
        body: string;
    }
> = {
    info: {
        container:
            'border-blue-200/80 bg-gradient-to-br from-blue-50/85 to-white/85',
        iconBox: 'bg-[#0547D4]/10 text-[#0547D4] ring-1 ring-[#0547D4]/15',
        label: 'text-[#0547D4]',
        body: 'text-slate-700',
    },
    success: {
        container:
            'border-emerald-200/85 bg-gradient-to-br from-emerald-50/85 to-white/85',
        iconBox:
            'bg-emerald-500/12 text-emerald-700 ring-1 ring-emerald-500/20',
        label: 'text-emerald-800',
        body: 'text-emerald-950/85',
    },
    warning: {
        container:
            'border-amber-200/85 bg-gradient-to-br from-amber-50/85 to-white/85',
        iconBox: 'bg-amber-500/12 text-amber-700 ring-1 ring-amber-500/20',
        label: 'text-amber-800',
        body: 'text-amber-950/85',
    },
    danger: {
        container:
            'border-rose-200/85 bg-gradient-to-br from-rose-50/85 to-white/85',
        iconBox: 'bg-rose-500/12 text-rose-700 ring-1 ring-rose-500/20',
        label: 'text-rose-800',
        body: 'text-rose-950/85',
    },
};

export function HrNoteCard({
    note,
    title,
    tone = 'info',
    className = '',
}: HrNoteCardProps) {
    const { locale } = useLanguage();
    const isZh = locale === 'zh';
    const styles = TONE_STYLES[tone];

    const Icon =
        tone === 'danger' || tone === 'warning'
            ? AlertTriangle
            : tone === 'success'
              ? CheckCircle2
              : MessageSquareText;

    const resolvedTitle = title ?? (isZh ? 'HR 备注' : 'Catatan HR');

    return (
        <div
            className={`flex flex-col items-center justify-center gap-2 rounded-2xl border px-4 py-3.5 text-center shadow-2xs backdrop-blur-md ${styles.container} ${className}`}
        >
            <div className="flex items-center justify-center gap-2">
                <span
                    className={`flex size-7 shrink-0 items-center justify-center rounded-lg ${styles.iconBox}`}
                >
                    <Icon className="size-3.5" aria-hidden="true" />
                </span>
                <p
                    className={`text-[11px] font-bold tracking-wider uppercase ${styles.label}`}
                >
                    {resolvedTitle}
                </p>
            </div>
            <p
                className={`max-w-2xl text-xs leading-relaxed whitespace-pre-line sm:text-[13px] ${styles.body}`}
            >
                {note}
            </p>
        </div>
    );
}
