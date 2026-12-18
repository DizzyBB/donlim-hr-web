import React, { useEffect, useLayoutEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import {
    Brain,
    Check,
    ChevronDown,
    ClipboardList,
    Clock,
    FileText,
    HeartPulse,
    Loader2,
    Pencil,
    Search,
    Users,
    X,
} from 'lucide-react';

const TONE_CLASSES = {
    success:
        'border-emerald-300 bg-emerald-50 text-emerald-800 hover:bg-emerald-100/80 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300',
    danger:
        'border-rose-200 bg-rose-50 text-rose-800 hover:bg-rose-100/80 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300',
    warning:
        'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100/80 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
    info:
        'border-primary-200 bg-primary-50 text-primary-700 hover:bg-primary-100/80 dark:border-primary-500/30 dark:bg-primary-500/15 dark:text-primary-300',
    primary:
        'border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100/80 dark:border-indigo-500/30 dark:bg-indigo-500/15 dark:text-indigo-300',
    gray:
        'border-gray-200 bg-gray-100 text-gray-700 hover:bg-gray-200/70 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200',
};

const DOT_CLASSES = {
    success: 'bg-emerald-500',
    danger: 'bg-rose-500',
    warning: 'bg-amber-500',
    info: 'bg-primary-500',
    primary: 'bg-indigo-500',
    gray: 'bg-gray-400',
};

const STATUS_CHIP_META = {
    submitted: {
        icon: FileText,
        iconBg: 'bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-300',
        activePill:
            'border-amber-400 bg-amber-50 text-amber-900 dark:border-amber-500/60 dark:bg-amber-500/20 dark:text-amber-200',
    },
    screening: {
        icon: Search,
        iconBg: 'bg-primary-100 text-primary-600 dark:bg-primary-500/20 dark:text-primary-300',
        activePill:
            'border-primary-400 bg-primary-50 text-primary-900 dark:border-primary-500/60 dark:bg-primary-500/20 dark:text-primary-200',
    },
    psikotes: {
        icon: Brain,
        iconBg: 'bg-primary-100 text-primary-600 dark:bg-primary-500/20 dark:text-primary-300',
        activePill:
            'border-primary-400 bg-primary-50 text-primary-900 dark:border-primary-500/60 dark:bg-primary-500/20 dark:text-primary-200',
    },
    interview: {
        icon: Users,
        iconBg: 'bg-indigo-100 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-300',
        activePill:
            'border-indigo-400 bg-indigo-50 text-indigo-900 dark:border-indigo-500/60 dark:bg-indigo-500/20 dark:text-indigo-200',
    },
    mcu: {
        icon: HeartPulse,
        iconBg: 'bg-indigo-100 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-300',
        activePill:
            'border-indigo-400 bg-indigo-50 text-indigo-900 dark:border-indigo-500/60 dark:bg-indigo-500/20 dark:text-indigo-200',
    },
    accepted: {
        icon: Check,
        iconBg: 'bg-emerald-500 text-white',
        basePill:
            'border-emerald-300 bg-emerald-50/70 text-emerald-900 dark:border-emerald-500/35 dark:bg-emerald-500/10 dark:text-emerald-300',
        activePill:
            'border-emerald-500 bg-emerald-50 text-emerald-900 ring-2 ring-emerald-500/20 dark:border-emerald-400 dark:bg-emerald-500/20 dark:text-emerald-200',
    },
    verified: {
        icon: Check,
        iconBg: 'bg-emerald-500 text-white',
        basePill:
            'border-emerald-300 bg-emerald-50/70 text-emerald-900 dark:border-emerald-500/35 dark:bg-emerald-500/10 dark:text-emerald-300',
        activePill:
            'border-emerald-500 bg-emerald-50 text-emerald-900 ring-2 ring-emerald-500/20 dark:border-emerald-400 dark:bg-emerald-500/20 dark:text-emerald-200',
    },
    rejected: {
        icon: X,
        iconBg: 'bg-rose-500 text-white',
        basePill:
            'border-rose-200 bg-rose-50/70 text-rose-900 dark:border-rose-500/35 dark:bg-rose-500/10 dark:text-rose-300',
        activePill:
            'border-rose-500 bg-rose-50 text-rose-900 ring-2 ring-rose-500/20 dark:border-rose-400 dark:bg-rose-500/20 dark:text-rose-200',
    },
    revisi: {
        icon: X,
        iconBg: 'bg-rose-500 text-white',
        basePill:
            'border-rose-200 bg-rose-50/70 text-rose-900 dark:border-rose-500/35 dark:bg-rose-500/10 dark:text-rose-300',
        activePill:
            'border-rose-500 bg-rose-50 text-rose-900 ring-2 ring-rose-500/20 dark:border-rose-400 dark:bg-rose-500/20 dark:text-rose-200',
    },
    pending: {
        icon: Clock,
        iconBg: 'bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-300',
        activePill:
            'border-amber-400 bg-amber-50 text-amber-900 dark:border-amber-500/60 dark:bg-amber-500/20 dark:text-amber-200',
    },
};

async function callLivewireBatchUpdate(hostEl, recordId, fields) {
    const wireRoot = hostEl?.closest('[wire\\:id]');
    const wireId = wireRoot?.getAttribute('wire:id');
    const component =
        wireId && window.Livewire ? window.Livewire.find(wireId) : null;
    if (!component) {
        return false;
    }
    await component.call('inlineUpdateFields', recordId, fields);
    return true;
}

export function InlineStatusSelect({ data, hostEl }) {
    const [value, setValue] = useState(data?.value || '');
    const [note, setNote] = useState(data?.noteValue || '');
    const [draftStatus, setDraftStatus] = useState(data?.value || '');
    const [draftNote, setDraftNote] = useState(data?.noteValue || '');
    const [open, setOpen] = useState(false);
    const [saving, setSaving] = useState(false);
    const [coords, setCoords] = useState({ top: 0, left: 0 });
    const wrapRef = useRef(null);
    const popoverRef = useRef(null);

    const options = data?.options || {};
    const tones = data?.tones || {};
    const noteField = data?.noteField || 'catatan_hr';
    const currentTone = tones[value] || 'gray';
    const currentLabel = options[value] || value || '-';
    const currentMeta = STATUS_CHIP_META[value] || null;
    const CurrentIcon = currentMeta?.icon || null;

    useEffect(() => {
        const onNoteSynced = (e) => {
            if (e.detail?.recordId === data?.recordId) {
                setNote(e.detail.note || '');
                if (!open) setDraftNote(e.detail.note || '');
            }
        };
        window.addEventListener('inline-note-synced', onNoteSynced);
        return () =>
            window.removeEventListener('inline-note-synced', onNoteSynced);
    }, [data?.recordId, open]);

    const updatePosition = () => {
        if (!wrapRef.current) return;
        const rect = wrapRef.current.getBoundingClientRect();
        const popoverWidth = Math.min(440, window.innerWidth - 24);
        const measuredHeight = popoverRef.current?.offsetHeight || 360;
        const spaceBelow = window.innerHeight - rect.bottom - 12;
        const spaceAbove = rect.top - 12;
        const openUp = spaceBelow < measuredHeight && spaceAbove > spaceBelow;

        const left = Math.max(
            12,
            Math.min(rect.left, window.innerWidth - popoverWidth - 12),
        );

        let top = openUp ? rect.top - measuredHeight - 8 : rect.bottom + 8;
        top = Math.max(
            12,
            Math.min(top, window.innerHeight - measuredHeight - 12),
        );

        setCoords({ top, left });
    };

    useLayoutEffect(() => {
        if (!open) return;
        updatePosition();
        window.addEventListener('resize', updatePosition);
        window.addEventListener('scroll', updatePosition, true);
        return () => {
            window.removeEventListener('resize', updatePosition);
            window.removeEventListener('scroll', updatePosition, true);
        };
    }, [open]);

    useEffect(() => {
        if (!open) return;
        const onClickOutside = (e) => {
            const inTrigger = wrapRef.current?.contains(e.target);
            const inPopover = popoverRef.current?.contains(e.target);
            if (!inTrigger && !inPopover) {
                setOpen(false);
            }
        };
        const onEsc = (e) => {
            if (e.key === 'Escape') setOpen(false);
        };
        document.addEventListener('mousedown', onClickOutside);
        document.addEventListener('keydown', onEsc);
        return () => {
            document.removeEventListener('mousedown', onClickOutside);
            document.removeEventListener('keydown', onEsc);
        };
    }, [open]);

    const handleSaveBoth = async (e) => {
        e?.preventDefault?.();
        e?.stopPropagation?.();

        const trimmedNote = draftNote.trim();
        if (draftStatus === value && trimmedNote === note) {
            setOpen(false);
            return;
        }

        setSaving(true);
        try {
            const ok = await callLivewireBatchUpdate(hostEl, data.recordId, {
                [data.field]: draftStatus,
                [noteField]: trimmedNote,
            });
            if (ok) {
                setValue(draftStatus);
                setNote(trimmedNote);
                window.dispatchEvent(
                    new CustomEvent('inline-note-synced', {
                        detail: { recordId: data.recordId, note: trimmedNote },
                    }),
                );
                setOpen(false);
            }
        } finally {
            setSaving(false);
        }
    };

    return (
        <div
            ref={wrapRef}
            onClick={(e) => {
                e.preventDefault();
                e.stopPropagation();
            }}
            className="relative inline-block text-left"
        >
            <button
                type="button"
                disabled={saving}
                onClick={(e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    if (!open) {
                        setDraftStatus(value);
                        setDraftNote(note);
                    }
                    setOpen((prev) => !prev);
                }}
                className={`inline-flex cursor-pointer items-center gap-2 rounded-lg border py-1 pr-2.5 pl-1.5 text-xs font-semibold whitespace-nowrap shadow-2xs transition ${
                    TONE_CLASSES[currentTone] || TONE_CLASSES.gray
                }`}
            >
                {saving ? (
                    <span className="flex size-5 shrink-0 items-center justify-center rounded-md bg-white/60">
                        <Loader2 className="size-3 animate-spin" />
                    </span>
                ) : CurrentIcon ? (
                    <span
                        className={`flex size-5 shrink-0 items-center justify-center rounded-md ${currentMeta.iconBg}`}
                    >
                        <CurrentIcon className="size-3" />
                    </span>
                ) : (
                    <span
                        className={`ml-1 size-1.5 shrink-0 rounded-full ${
                            DOT_CLASSES[currentTone] || DOT_CLASSES.gray
                        }`}
                    />
                )}
                <span>{currentLabel}</span>
                <ChevronDown
                    className={`size-3.5 shrink-0 opacity-75 transition-transform ${
                        open ? 'rotate-180' : ''
                    }`}
                />
            </button>

            {open &&
                createPortal(
                    <div
                        ref={popoverRef}
                        style={{
                            position: 'fixed',
                            top: coords.top,
                            left: coords.left,
                        }}
                        onClick={(e) => {
                            e.preventDefault();
                            e.stopPropagation();
                        }}
                        className="z-[9999] max-h-[calc(100vh-24px)] w-[440px] max-w-[calc(100vw-24px)] overflow-y-auto rounded-xl border border-gray-200/90 bg-white shadow-2xl dark:border-white/10 dark:bg-gray-900"
                    >
                        {/* Modal Header */}
                        <div className="flex items-start justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-white/10">
                            <div className="flex items-center gap-3">
                                <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                                    <ClipboardList className="size-5" />
                                </span>
                                <div>
                                    <h4 className="text-sm font-bold text-gray-900 dark:text-white">
                                        Pilih Status
                                    </h4>
                                    <p className="text-xs text-gray-500 dark:text-gray-400">
                                        Tentukan status untuk data ini
                                    </p>
                                </div>
                            </div>
                            <button
                                type="button"
                                onClick={(e) => {
                                    e.preventDefault();
                                    e.stopPropagation();
                                    setOpen(false);
                                }}
                                aria-label="Tutup"
                                className="flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-full bg-gray-100 text-gray-500 transition hover:bg-gray-200 hover:text-gray-800 dark:bg-white/10 dark:text-gray-300"
                            >
                                <X className="size-4" />
                            </button>
                        </div>

                        {/* Body */}
                        <div className="space-y-4 px-5 py-4">
                            <div className="flex flex-wrap gap-2">
                                {Object.entries(options).map(
                                    ([optKey, optLabel]) => {
                                        const isSelected =
                                            optKey === draftStatus;
                                        const meta = STATUS_CHIP_META[
                                            optKey
                                        ] || {
                                            icon: Check,
                                            iconBg: 'bg-gray-100 text-gray-600',
                                            activePill:
                                                'border-primary-400 bg-primary-50 text-primary-900',
                                        };
                                        const Icon = meta.icon;
                                        return (
                                            <button
                                                key={optKey}
                                                type="button"
                                                onClick={(e) => {
                                                    e.preventDefault();
                                                    e.stopPropagation();
                                                    setDraftStatus(optKey);
                                                }}
                                                className={`inline-flex cursor-pointer items-center gap-2 rounded-lg border py-1.5 pr-3.5 pl-1.5 text-xs font-semibold whitespace-nowrap transition ${
                                                    isSelected
                                                        ? meta.activePill
                                                        : meta.basePill ||
                                                          'border-gray-200 bg-white text-gray-700 hover:border-gray-300 hover:bg-gray-50 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200'
                                                }`}
                                            >
                                                <span
                                                    className={`flex size-6 shrink-0 items-center justify-center rounded-md ${meta.iconBg}`}
                                                >
                                                    <Icon className="size-3.5" />
                                                </span>
                                                <span>{optLabel}</span>
                                            </button>
                                        );
                                    },
                                )}
                            </div>

                            {/* Catatan HR */}
                            <div>
                                <label className="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-gray-800 dark:text-gray-200">
                                    <FileText className="size-3.5 text-gray-500" />
                                    <span>Catatan HR</span>
                                    <span className="font-normal text-gray-400">
                                        (Opsional)
                                    </span>
                                </label>
                                <textarea
                                    rows={3}
                                    value={draftNote}
                                    onChange={(e) =>
                                        setDraftNote(e.target.value)
                                    }
                                    placeholder="Masukkan catatan tambahan jika ada..."
                                    className="w-full rounded-lg border border-gray-200 bg-white px-3.5 py-2.5 text-xs text-gray-900 placeholder:text-gray-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/15 focus:outline-none dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                />
                            </div>
                        </div>

                        {/* Footer */}
                        <div className="flex items-center justify-end gap-2.5 px-5 pb-4">
                            <button
                                type="button"
                                disabled={saving}
                                onClick={(e) => {
                                    e.preventDefault();
                                    e.stopPropagation();
                                    setOpen(false);
                                }}
                                className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300"
                            >
                                <X className="size-3.5" />
                                Batal
                            </button>
                            <button
                                type="button"
                                disabled={saving}
                                onClick={handleSaveBoth}
                                className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-primary-600 px-5 py-2 text-xs font-semibold text-white shadow-sm shadow-primary-600/25 transition hover:bg-primary-700 disabled:opacity-60"
                            >
                                {saving ? (
                                    <Loader2 className="size-3.5 animate-spin" />
                                ) : (
                                    <Check className="size-3.5" />
                                )}
                                Simpan
                            </button>
                        </div>
                    </div>,
                    document.body,
                )}
        </div>
    );
}

export function InlineNoteEditor({ data, hostEl }) {
    const [value, setValue] = useState(data?.value || '');
    const [draft, setDraft] = useState(data?.value || '');
    const [editing, setEditing] = useState(false);
    const [saving, setSaving] = useState(false);
    const textareaRef = useRef(null);

    useEffect(() => {
        const onNoteSynced = (e) => {
            if (e.detail?.recordId === data?.recordId) {
                setValue(e.detail.note || '');
                if (!editing) setDraft(e.detail.note || '');
            }
        };
        window.addEventListener('inline-note-synced', onNoteSynced);
        return () =>
            window.removeEventListener('inline-note-synced', onNoteSynced);
    }, [data?.recordId, editing]);

    useEffect(() => {
        if (editing) {
            textareaRef.current?.focus();
        }
    }, [editing]);

    const handleSave = async (e) => {
        e?.preventDefault?.();
        e?.stopPropagation?.();
        const trimmed = draft.trim();
        if (trimmed === value) {
            setEditing(false);
            return;
        }
        setSaving(true);
        try {
            const ok = await callLivewireBatchUpdate(hostEl, data.recordId, {
                [data.field]: trimmed,
            });
            if (ok) {
                setValue(trimmed);
                window.dispatchEvent(
                    new CustomEvent('inline-note-synced', {
                        detail: { recordId: data.recordId, note: trimmed },
                    }),
                );
                setEditing(false);
            }
        } finally {
            setSaving(false);
        }
    };

    if (editing) {
        return (
            <div
                onClick={(e) => {
                    e.preventDefault();
                    e.stopPropagation();
                }}
                className="min-w-[230px] max-w-[300px] space-y-1.5"
            >
                <textarea
                    ref={textareaRef}
                    rows={2}
                    value={draft}
                    onChange={(e) => setDraft(e.target.value)}
                    onKeyDown={(e) => {
                        if (e.key === 'Escape') {
                            setDraft(value);
                            setEditing(false);
                        } else if ((e.metaKey || e.ctrlKey) && e.key === 'Enter') {
                            handleSave(e);
                        }
                    }}
                    placeholder={data?.placeholder || 'Tulis catatan HR...'}
                    className="w-full rounded-xl border border-primary-400 bg-white px-2.5 py-1.5 text-xs text-gray-900 shadow-xs focus:ring-2 focus:ring-primary-500/20 focus:outline-none dark:border-primary-500/50 dark:bg-gray-900 dark:text-white"
                />
                <div className="flex items-center justify-end gap-1.5">
                    <button
                        type="button"
                        disabled={saving}
                        onClick={(e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            setDraft(value);
                            setEditing(false);
                        }}
                        className="inline-flex cursor-pointer items-center gap-1 rounded-lg border border-gray-200 bg-white px-2 py-1 text-[11px] font-medium text-gray-600 hover:bg-gray-50 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300"
                    >
                        <X className="size-3" />
                        Batal
                    </button>
                    <button
                        type="button"
                        disabled={saving}
                        onClick={handleSave}
                        className="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-primary-600 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-primary-700 disabled:opacity-60"
                    >
                        {saving ? (
                            <Loader2 className="size-3 animate-spin" />
                        ) : (
                            <Check className="size-3" />
                        )}
                        Simpan
                    </button>
                </div>
            </div>
        );
    }

    return (
        <button
            type="button"
            onClick={(e) => {
                e.preventDefault();
                e.stopPropagation();
                setDraft(value);
                setEditing(true);
            }}
            className="group flex max-w-[260px] min-w-[180px] cursor-pointer items-start justify-between gap-2 rounded-xl border border-transparent px-2.5 py-1.5 text-left transition hover:border-gray-200 hover:bg-gray-50/90 dark:hover:border-white/10 dark:hover:bg-white/5"
        >
            <span
                className={`text-xs leading-relaxed whitespace-normal ${
                    value
                        ? 'text-gray-700 dark:text-gray-200'
                        : 'italic text-gray-400 dark:text-gray-500'
                }`}
            >
                {value || data?.placeholder || 'Tulis catatan HR...'}
            </span>
            <Pencil className="mt-0.5 size-3 shrink-0 text-gray-400 opacity-0 transition group-hover:opacity-100" />
        </button>
    );
}
