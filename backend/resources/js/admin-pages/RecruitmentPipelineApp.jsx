import React, { useMemo, useState } from 'react';
import {
    ArrowRight,
    Briefcase,
    CheckCircle2,
    ExternalLink,
    Filter,
    GripVertical,
    Loader2,
    RotateCcw,
    Search,
    Tag,
    UserCheck,
    Users,
    XCircle,
} from 'lucide-react';
import { callLivewire } from './wire';

const STAGE_STYLES = {
    submitted: {
        dot: 'bg-gray-400',
        pill: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
        border: 'border-t-gray-400',
    },
    screening: {
        dot: 'bg-info-500',
        pill: 'bg-info-50 text-info-700 dark:bg-info-500/15 dark:text-info-300',
        border: 'border-t-info-500',
    },
    psikotes: {
        dot: 'bg-primary-500',
        pill: 'bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300',
        border: 'border-t-primary-500',
    },
    interview: {
        dot: 'bg-warning-500',
        pill: 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-warning-300',
        border: 'border-t-warning-500',
    },
    mcu: {
        dot: 'bg-info-600',
        pill: 'bg-info-50 text-info-700 dark:bg-info-500/15 dark:text-info-300',
        border: 'border-t-info-600',
    },
    offering: {
        dot: 'bg-primary-600',
        pill: 'bg-primary-50 text-primary-700 dark:bg-primary-500/15 dark:text-primary-300',
        border: 'border-t-primary-600',
    },
    accepted: {
        dot: 'bg-success-500',
        pill: 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-300',
        border: 'border-t-success-500',
    },
};

export default function RecruitmentPipelineApp(initialProps) {
    const [state, setState] = useState(initialProps);
    const [search, setSearch] = useState('');
    const [picFilter, setPicFilter] = useState('');
    const [sourceFilter, setSourceFilter] = useState('');
    const [busyId, setBusyId] = useState(null);
    const [dragItem, setDragItem] = useState(null);
    const [dragOverStage, setDragOverStage] = useState(null);

    const stages = state.stages || {};
    const stageKeys = Object.keys(stages);

    const filteredCandidates = useMemo(() => {
        const term = search.trim().toLowerCase();
        return (state.candidates || []).filter((c) => {
            if (picFilter && c.pic_id !== picFilter) return false;
            if (sourceFilter && c.source_id !== sourceFilter) return false;
            if (term) {
                const hay = `${c.nama_lengkap} ${c.posisi} ${c.kode_registrasi} ${c.email}`.toLowerCase();
                if (!hay.includes(term)) return false;
            }
            return true;
        });
    }, [state.candidates, search, picFilter, sourceFilter]);

    const grouped = useMemo(() => {
        const map = {};
        stageKeys.forEach((k) => {
            map[k] = [];
        });
        filteredCandidates.forEach((c) => {
            if (map[c.status]) {
                map[c.status].push(c);
            }
        });
        return map;
    }, [filteredCandidates, stageKeys]);

    const totalInPipeline = useMemo(
        () => stageKeys.reduce((acc, k) => acc + (grouped[k]?.length || 0), 0),
        [grouped, stageKeys],
    );
    const acceptedCount = grouped.accepted?.length || 0;
    const inProgressCount = Math.max(0, totalInPipeline - acceptedCount);
    const conversionRate =
        totalInPipeline > 0
            ? Math.round((acceptedCount / totalInPipeline) * 1000) / 10
            : 0;

    const handleMove = async (candidateId, targetStage) => {
        if (!state.canMove || busyId) return;
        setBusyId(candidateId);
        try {
            const nextState = await callLivewire(
                state.wireId,
                'moveToStage',
                candidateId,
                targetStage,
            );
            if (nextState && Array.isArray(nextState.candidates)) {
                setState(nextState);
            }
        } catch (err) {
            console.error(err);
        } finally {
            setBusyId(null);
            setDragItem(null);
            setDragOverStage(null);
        }
    };

    const hasActiveFilter = Boolean(search || picFilter || sourceFilter);

    return (
        <div className="space-y-5">
            {/* Top KPI Summary Cards */}
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div className="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-gray-500 dark:text-gray-400">
                            Total di Pipeline
                        </span>
                        <span className="flex size-8 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                            <Users className="size-4" />
                        </span>
                    </div>
                    <p className="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                        {totalInPipeline}
                    </p>
                    <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Kandidat aktif terfilter
                    </p>
                </div>

                <div className="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-gray-500 dark:text-gray-400">
                            Sedang Diproses
                        </span>
                        <span className="flex size-8 items-center justify-center rounded-lg bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-400">
                            <Briefcase className="size-4" />
                        </span>
                    </div>
                    <p className="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                        {inProgressCount}
                    </p>
                    <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Tahap Terkirim s.d. Offering
                    </p>
                </div>

                <div className="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-gray-500 dark:text-gray-400">
                            Kandidat Diterima
                        </span>
                        <span className="flex size-8 items-center justify-center rounded-lg bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-400">
                            <CheckCircle2 className="size-4" />
                        </span>
                    </div>
                    <p className="mt-2 text-2xl font-bold text-success-600 dark:text-success-400">
                        {acceptedCount}
                    </p>
                    <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Otomatis masuk Karyawan & Onboarding
                    </p>
                </div>

                <div className="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-gray-900">
                    <div className="flex items-center justify-between">
                        <span className="text-xs font-medium text-gray-500 dark:text-gray-400">
                            Rasio Konversi
                        </span>
                        <span className="flex size-8 items-center justify-center rounded-lg bg-info-50 text-info-600 dark:bg-info-500/15 dark:text-info-400">
                            <UserCheck className="size-4" />
                        </span>
                    </div>
                    <p className="mt-2 text-2xl font-bold text-primary-600 dark:text-primary-400">
                        {conversionRate}%
                    </p>
                    <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Persentase lolos hingga Diterima
                    </p>
                </div>
            </div>

            {/* Filter Toolbar */}
            <div className="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-gray-900">
                <div className="flex flex-wrap items-end gap-3">
                    <div className="min-w-[220px] flex-1">
                        <label className="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-gray-700 dark:text-gray-300">
                            <Search className="size-3.5 text-gray-400" />
                            Cari Kandidat / Posisi
                        </label>
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Ketik nama, posisi, atau kode registrasi..."
                            className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        />
                    </div>

                    <div className="w-full sm:w-52">
                        <label className="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-gray-700 dark:text-gray-300">
                            <Filter className="size-3.5 text-gray-400" />
                            PIC Rekrutmen
                        </label>
                        <select
                            value={picFilter}
                            onChange={(e) => setPicFilter(e.target.value)}
                            className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        >
                            <option value="">Semua PIC</option>
                            {(state.pics || []).map((pic) => (
                                <option key={pic.id} value={pic.id}>
                                    {pic.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    <div className="w-full sm:w-52">
                        <label className="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-gray-700 dark:text-gray-300">
                            <Tag className="size-3.5 text-gray-400" />
                            Sumber Rekrutmen
                        </label>
                        <select
                            value={sourceFilter}
                            onChange={(e) => setSourceFilter(e.target.value)}
                            className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        >
                            <option value="">Semua Sumber</option>
                            {(state.sources || []).map((src) => (
                                <option key={src.id} value={src.id}>
                                    {src.name}
                                </option>
                            ))}
                        </select>
                    </div>

                    {hasActiveFilter && (
                        <button
                            type="button"
                            onClick={() => {
                                setSearch('');
                                setPicFilter('');
                                setSourceFilter('');
                            }}
                            className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100 dark:border-white/15 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                        >
                            <RotateCcw className="size-4" />
                            Reset
                        </button>
                    )}
                </div>

                {state.canMove && (
                    <p className="mt-3 text-xs text-gray-500 dark:text-gray-400">
                        Tips: Anda bisa menarik kartu kandidat (drag &amp; drop) antar kolom tahap atau klik tombol <strong>Lanjut</strong> langsung pada kartu.
                    </p>
                )}
            </div>

            {/* Horizontal Kanban Columns */}
            <div className="overflow-x-auto pb-3">
                <div className="flex min-w-max gap-4">
                    {stageKeys.map((stageKey) => {
                        const meta = stages[stageKey];
                        const style = STAGE_STYLES[stageKey] || STAGE_STYLES.submitted;
                        const items = grouped[stageKey] || [];
                        const isDropTarget = dragOverStage === stageKey && dragItem && dragItem.status !== stageKey;

                        return (
                            <div
                                key={stageKey}
                                onDragOver={(e) => {
                                    if (!state.canMove) return;
                                    e.preventDefault();
                                    setDragOverStage(stageKey);
                                }}
                                onDragLeave={() => {
                                    if (dragOverStage === stageKey) setDragOverStage(null);
                                }}
                                onDrop={(e) => {
                                    e.preventDefault();
                                    if (dragItem && dragItem.status !== stageKey) {
                                        handleMove(dragItem.id, stageKey);
                                    }
                                    setDragOverStage(null);
                                }}
                                className={`flex w-76 shrink-0 flex-col rounded-xl border border-t-4 bg-gray-50/90 transition dark:bg-gray-900/60 ${style.border} ${
                                    isDropTarget
                                        ? 'border-primary-500 ring-2 ring-primary-500/30'
                                        : 'border-gray-200 dark:border-white/10'
                                }`}
                            >
                                {/* Column Header */}
                                <div className="flex items-center justify-between border-b border-gray-200/80 px-3.5 py-3 dark:border-white/10">
                                    <div className="flex items-center gap-2">
                                        <span className={`size-2.5 rounded-full ${style.dot}`} />
                                        <h3 className="text-sm font-bold text-gray-900 dark:text-white">
                                            {meta.label}
                                        </h3>
                                    </div>
                                    <span className={`rounded-full px-2.5 py-0.5 text-xs font-bold ${style.pill}`}>
                                        {items.length}
                                    </span>
                                </div>

                                {/* Cards List */}
                                <div className="flex min-h-[240px] flex-1 flex-col gap-3 p-3">
                                    {items.length === 0 ? (
                                        <div className="flex flex-1 items-center justify-center rounded-lg border border-dashed border-gray-300/80 bg-white/50 p-6 text-center text-xs text-gray-400 dark:border-white/10 dark:bg-gray-900/30">
                                            Belum ada kandidat di tahap ini
                                        </div>
                                    ) : (
                                        items.map((cand) => {
                                            const isBusy = busyId === cand.id;
                                            const nextStageKey = meta.next;
                                            const nextStageLabel = nextStageKey ? stages[nextStageKey]?.label : null;

                                            return (
                                                <div
                                                    key={cand.id}
                                                    draggable={state.canMove && !isBusy}
                                                    onDragStart={() => setDragItem(cand)}
                                                    onDragEnd={() => {
                                                        setDragItem(null);
                                                        setDragOverStage(null);
                                                    }}
                                                    className={`group rounded-xl border border-gray-200 bg-white p-3.5 shadow-2xs transition hover:border-primary-300 hover:shadow-sm dark:border-white/10 dark:bg-gray-900 dark:hover:border-primary-500/40 ${
                                                        state.canMove ? 'cursor-grab active:cursor-grabbing' : ''
                                                    } ${isBusy ? 'opacity-60' : ''}`}
                                                >
                                                    <div className="flex items-start justify-between gap-2">
                                                        <div className="min-w-0 flex-1">
                                                            <div className="flex items-center gap-1.5">
                                                                {state.canMove && (
                                                                    <GripVertical className="size-3.5 shrink-0 text-gray-300 group-hover:text-gray-400 dark:text-gray-600" />
                                                                )}
                                                                <p className="truncate text-sm font-bold text-gray-900 dark:text-white">
                                                                    {cand.nama_lengkap}
                                                                </p>
                                                            </div>
                                                            <p className="mt-0.5 truncate text-xs font-medium text-primary-600 dark:text-primary-400">
                                                                {cand.posisi}
                                                            </p>
                                                        </div>
                                                        <a
                                                            href={cand.edit_url}
                                                            title="Buka detail lamaran"
                                                            className="flex size-7 shrink-0 items-center justify-center rounded-lg border border-gray-200 text-gray-400 transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-600 dark:border-white/10 dark:hover:bg-primary-500/15"
                                                        >
                                                            <ExternalLink className="size-3.5" />
                                                        </a>
                                                    </div>

                                                    <div className="mt-2.5 flex flex-wrap items-center gap-1.5">
                                                        {cand.kode_registrasi && (
                                                            <span className="rounded-md bg-gray-100 px-2 py-0.5 font-mono text-[11px] font-medium text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                                                {cand.kode_registrasi}
                                                            </span>
                                                        )}
                                                        {cand.source_name && (
                                                            <span className="rounded-md bg-info-50 px-2 py-0.5 text-[11px] font-medium text-info-700 dark:bg-info-500/15 dark:text-info-300">
                                                                {cand.source_name}
                                                            </span>
                                                        )}
                                                        {cand.pic_name && (
                                                            <span className="rounded-md bg-gray-100 px-2 py-0.5 text-[11px] text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                                                                PIC: {cand.pic_name}
                                                            </span>
                                                        )}
                                                    </div>

                                                    {state.canMove && (nextStageKey || stageKey !== 'accepted') && (
                                                        <div className="mt-3 flex items-center gap-2 border-t border-gray-100 pt-2.5 dark:border-white/10">
                                                            {nextStageKey && (
                                                                <button
                                                                    type="button"
                                                                    disabled={isBusy}
                                                                    onClick={() => handleMove(cand.id, nextStageKey)}
                                                                    className="inline-flex flex-1 cursor-pointer items-center justify-center gap-1 rounded-lg bg-primary-600 px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-primary-700 disabled:opacity-50"
                                                                >
                                                                    {isBusy ? (
                                                                        <Loader2 className="size-3.5 animate-spin" />
                                                                    ) : (
                                                                        <>
                                                                            <span>Lanjut</span>
                                                                            <ArrowRight className="size-3" />
                                                                            <span className="truncate">{nextStageLabel}</span>
                                                                        </>
                                                                    )}
                                                                </button>
                                                            )}
                                                            {stageKey !== 'accepted' && (
                                                                <button
                                                                    type="button"
                                                                    disabled={isBusy}
                                                                    onClick={() => handleMove(cand.id, 'rejected')}
                                                                    title="Tolak lamaran"
                                                                    className="inline-flex cursor-pointer items-center justify-center gap-1 rounded-lg border border-danger-200 bg-danger-50 px-2.5 py-1.5 text-xs font-semibold text-danger-700 transition hover:bg-danger-100 disabled:opacity-50 dark:border-danger-500/30 dark:bg-danger-500/15 dark:text-danger-300"
                                                                >
                                                                    <XCircle className="size-3.5" />
                                                                    <span>Tolak</span>
                                                                </button>
                                                            )}
                                                        </div>
                                                    )}
                                                </div>
                                            );
                                        })
                                    )}
                                </div>
                            </div>
                        );
                    })}
                </div>
            </div>
        </div>
    );
}
