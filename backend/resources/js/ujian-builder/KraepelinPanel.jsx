import React, { useMemo, useState } from 'react';
import {
    ArrowDown,
    ArrowUp,
    Calculator,
    Check,
    Clock,
    Grid3X3,
    RefreshCw,
    Sparkles,
    X,
} from 'lucide-react';

const PRESETS = [
    {
        id: 'screening',
        label: 'Screening Cepat',
        desc: '20 kolom × 20 angka · 15 dtk',
        config: {
            jumlah_kolom: 20,
            angka_per_kolom: 20,
            detik_per_kolom: 15,
            arah: 'bawah_ke_atas',
        },
    },
    {
        id: 'standar',
        label: 'Standar HR',
        desc: '40 kolom × 25 angka · 15 dtk',
        config: {
            jumlah_kolom: 40,
            angka_per_kolom: 25,
            detik_per_kolom: 15,
            arah: 'bawah_ke_atas',
        },
    },
    {
        id: 'intensif',
        label: 'Intensif Pabrik',
        desc: '50 kolom × 40 angka · 20 dtk',
        config: {
            jumlah_kolom: 50,
            angka_per_kolom: 40,
            detik_per_kolom: 20,
            arah: 'bawah_ke_atas',
        },
    },
];

function generateSampleGrid(cols, rows) {
    return Array.from({ length: cols }, () =>
        Array.from({ length: rows }, () => Math.floor(Math.random() * 9) + 1),
    );
}

export default function KraepelinPanel({ config, onChange }) {
    const [seed, setSeed] = useState(0);
    const [sampleAnswers, setSampleAnswers] = useState({});

    const previewCols = Math.min(6, Math.max(4, config.jumlah_kolom));
    const previewRows = Math.min(8, Math.max(5, config.angka_per_kolom));

    const sampleGrid = useMemo(
        () => generateSampleGrid(previewCols, previewRows),
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [previewCols, previewRows, seed],
    );

    const totalSeconds = config.jumlah_kolom * config.detik_per_kolom;
    const totalMinutes = Math.max(1, Math.ceil(totalSeconds / 60));
    const totalPairs =
        config.jumlah_kolom * Math.max(1, config.angka_per_kolom - 1);

    const updateField = (field, value) => {
        onChange({ ...config, [field]: value });
    };

    const handleRegenerate = () => {
        setSeed((s) => s + 1);
        setSampleAnswers({});
    };

    const handleAnswerChange = (colIdx, pairIdx, rawVal) => {
        const digit = rawVal.replace(/\D/g, '').slice(-1);
        setSampleAnswers((prev) => ({
            ...prev,
            [`${colIdx}-${pairIdx}`]: digit,
        }));
    };

    return (
        <div className="space-y-6">
            {/* Preset Selector */}
            <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-white/10 dark:bg-gray-900">
                <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-2.5">
                        <div className="flex size-9 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400">
                            <Grid3X3 className="size-4" />
                        </div>
                        <div>
                            <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                                Konfigurasi Psikotes Kraepelin
                            </h3>
                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                Atur jumlah kolom, panjang angka vertikal, dan
                                kecepatan perpindahan kolom.
                            </p>
                        </div>
                    </div>
                    <span className="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                        <Clock className="size-3.5" />
                        Estimasi {totalMinutes} menit ({totalPairs} penjumlahan)
                    </span>
                </div>

                <div className="mb-5 grid gap-2.5 sm:grid-cols-3">
                    {PRESETS.map((preset) => {
                        const isActive =
                            config.jumlah_kolom ===
                                preset.config.jumlah_kolom &&
                            config.angka_per_kolom ===
                                preset.config.angka_per_kolom &&
                            config.detik_per_kolom ===
                                preset.config.detik_per_kolom;
                        return (
                            <button
                                key={preset.id}
                                type="button"
                                onClick={() => onChange(preset.config)}
                                className={`cursor-pointer rounded-xl border p-3 text-left transition-all ${
                                    isActive
                                        ? 'border-blue-500 bg-blue-50/70 ring-2 ring-blue-500/15 dark:border-blue-400 dark:bg-blue-500/10'
                                        : 'border-slate-200 bg-slate-50/50 hover:border-slate-300 hover:bg-slate-50 dark:border-white/10 dark:bg-white/5'
                                }`}
                            >
                                <div className="flex items-center justify-between">
                                    <span className="text-xs font-bold text-slate-900 dark:text-white">
                                        {preset.label}
                                    </span>
                                    {isActive && (
                                        <Sparkles className="size-3.5 text-blue-600 dark:text-blue-400" />
                                    )}
                                </div>
                                <p className="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                    {preset.desc}
                                </p>
                            </button>
                        );
                    })}
                </div>

                {/* Numeric Sliders */}
                <div className="grid gap-5 sm:grid-cols-3">
                    <div className="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 dark:border-white/10 dark:bg-white/5">
                        <div className="flex items-center justify-between">
                            <label className="text-xs font-semibold text-slate-700 dark:text-slate-200">
                                Jumlah Kolom
                            </label>
                            <span className="font-mono text-sm font-bold text-blue-600 dark:text-blue-400">
                                {config.jumlah_kolom}
                            </span>
                        </div>
                        <input
                            type="range"
                            min={5}
                            max={60}
                            step={5}
                            value={config.jumlah_kolom}
                            onChange={(e) =>
                                updateField(
                                    'jumlah_kolom',
                                    Number(e.target.value),
                                )
                            }
                            className="mt-2.5 w-full accent-blue-600"
                        />
                        <div className="mt-1 flex justify-between text-[10px] text-slate-400">
                            <span>5 kolom</span>
                            <span>60 kolom</span>
                        </div>
                    </div>

                    <div className="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 dark:border-white/10 dark:bg-white/5">
                        <div className="flex items-center justify-between">
                            <label className="text-xs font-semibold text-slate-700 dark:text-slate-200">
                                Angka per Kolom
                            </label>
                            <span className="font-mono text-sm font-bold text-blue-600 dark:text-blue-400">
                                {config.angka_per_kolom}
                            </span>
                        </div>
                        <input
                            type="range"
                            min={10}
                            max={50}
                            step={5}
                            value={config.angka_per_kolom}
                            onChange={(e) =>
                                updateField(
                                    'angka_per_kolom',
                                    Number(e.target.value),
                                )
                            }
                            className="mt-2.5 w-full accent-blue-600"
                        />
                        <div className="mt-1 flex justify-between text-[10px] text-slate-400">
                            <span>10 angka</span>
                            <span>50 angka</span>
                        </div>
                    </div>

                    <div className="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 dark:border-white/10 dark:bg-white/5">
                        <div className="flex items-center justify-between">
                            <label className="text-xs font-semibold text-slate-700 dark:text-slate-200">
                                Durasi per Kolom
                            </label>
                            <span className="font-mono text-sm font-bold text-blue-600 dark:text-blue-400">
                                {config.detik_per_kolom} dtk
                            </span>
                        </div>
                        <input
                            type="range"
                            min={10}
                            max={60}
                            step={5}
                            value={config.detik_per_kolom}
                            onChange={(e) =>
                                updateField(
                                    'detik_per_kolom',
                                    Number(e.target.value),
                                )
                            }
                            className="mt-2.5 w-full accent-blue-600"
                        />
                        <div className="mt-1 flex justify-between text-[10px] text-slate-400">
                            <span>10 dtk</span>
                            <span>60 dtk</span>
                        </div>
                    </div>
                </div>

                {/* Direction */}
                <div className="mt-5">
                    <label className="text-xs font-semibold text-slate-700 dark:text-slate-200">
                        Arah Pengerjaan Kolom
                    </label>
                    <div className="mt-2 grid gap-2.5 sm:grid-cols-2">
                        <button
                            type="button"
                            onClick={() => updateField('arah', 'bawah_ke_atas')}
                            className={`flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 text-left transition-all ${
                                config.arah === 'bawah_ke_atas'
                                    ? 'border-blue-500 bg-blue-50/70 text-blue-900 dark:border-blue-400 dark:bg-blue-500/15 dark:text-blue-100'
                                    : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300'
                            }`}
                        >
                            <ArrowUp className="size-4 shrink-0 text-blue-600 dark:text-blue-400" />
                            <div>
                                <p className="text-xs font-bold">
                                    Bawah ke Atas (Standar Kraepelin)
                                </p>
                                <p className="text-[11px] opacity-75">
                                    Peserta menjumlahkan dari angka paling bawah
                                    naik ke atas.
                                </p>
                            </div>
                        </button>
                        <button
                            type="button"
                            onClick={() => updateField('arah', 'atas_ke_bawah')}
                            className={`flex cursor-pointer items-center gap-3 rounded-xl border px-4 py-3 text-left transition-all ${
                                config.arah === 'atas_ke_bawah'
                                    ? 'border-blue-500 bg-blue-50/70 text-blue-900 dark:border-blue-400 dark:bg-blue-500/15 dark:text-blue-100'
                                    : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300'
                            }`}
                        >
                            <ArrowDown className="size-4 shrink-0 text-blue-600 dark:text-blue-400" />
                            <div>
                                <p className="text-xs font-bold">
                                    Atas ke Bawah (Gaya Pauli)
                                </p>
                                <p className="text-[11px] opacity-75">
                                    Peserta menjumlahkan dari angka paling atas
                                    turun ke bawah.
                                </p>
                            </div>
                        </button>
                    </div>
                </div>
            </div>

            {/* Live Interactive Kraepelin Simulator Preview */}
            <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs dark:border-white/10 dark:bg-gray-900">
                <div className="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div className="flex items-center gap-2.5">
                        <div className="flex size-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                            <Calculator className="size-4" />
                        </div>
                        <div>
                            <h3 className="text-sm font-bold text-slate-900 dark:text-white">
                                Live Interactive Preview (Simulasi)
                            </h3>
                            <p className="text-xs text-slate-500 dark:text-slate-400">
                                Coba ketik digit satuan hasil penjumlahan 2
                                angka berurutan (mis. 7 + 8 = 15 → ketik{' '}
                                <strong>5</strong>).
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={handleRegenerate}
                        className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:bg-white/5 dark:text-slate-200"
                    >
                        <RefreshCw className="size-3.5" />
                        Acak Ulang Angka
                    </button>
                </div>

                <div className="overflow-x-auto rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 dark:border-white/10 dark:bg-black/20">
                    <div className="flex min-w-[520px] items-start justify-around gap-4">
                        {sampleGrid.map((col, colIdx) => (
                            <div
                                key={colIdx}
                                className="flex flex-col items-center"
                            >
                                <span className="mb-2 rounded-md bg-slate-200/80 px-2 py-0.5 font-mono text-[10px] font-bold text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                    K{colIdx + 1}
                                </span>
                                <div className="flex flex-col">
                                    {col.map((num, rowIdx) => {
                                        const hasPair = rowIdx < col.length - 1;
                                        const expected = hasPair
                                            ? (num + col[rowIdx + 1]) % 10
                                            : null;
                                        const key = `${colIdx}-${rowIdx}`;
                                        const val = sampleAnswers[key] ?? '';
                                        const isFilled = val !== '';
                                        const isCorrect =
                                            isFilled &&
                                            Number(val) === expected;

                                        return (
                                            <div
                                                key={rowIdx}
                                                className="flex items-center"
                                            >
                                                <span className="flex h-7 w-7 items-center justify-center font-mono text-sm font-bold text-slate-800 dark:text-slate-100">
                                                    {num}
                                                </span>
                                                {hasPair ? (
                                                    <div className="relative translate-y-3.5 pl-1">
                                                        <input
                                                            type="text"
                                                            inputMode="numeric"
                                                            maxLength={1}
                                                            value={val}
                                                            onChange={(e) =>
                                                                handleAnswerChange(
                                                                    colIdx,
                                                                    rowIdx,
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                            placeholder="·"
                                                            className={`size-6 rounded-md border text-center font-mono text-xs font-bold outline-none transition-colors ${
                                                                !isFilled
                                                                    ? 'border-slate-300 bg-white text-slate-800 focus:border-blue-500 dark:border-white/20 dark:bg-gray-800 dark:text-white'
                                                                    : isCorrect
                                                                      ? 'border-emerald-400 bg-emerald-50 text-emerald-700 dark:border-emerald-500 dark:bg-emerald-500/20 dark:text-emerald-300'
                                                                      : 'border-rose-400 bg-rose-50 text-rose-700 dark:border-rose-500 dark:bg-rose-500/20 dark:text-rose-300'
                                                            }`}
                                                        />
                                                        {isFilled && (
                                                            <span className="pointer-events-none absolute -top-1.5 -right-1.5 flex size-3.5 items-center justify-center rounded-full bg-white shadow-2xs dark:bg-gray-900">
                                                                {isCorrect ? (
                                                                    <Check className="size-2.5 text-emerald-600" />
                                                                ) : (
                                                                    <X className="size-2.5 text-rose-600" />
                                                                )}
                                                            </span>
                                                        )}
                                                    </div>
                                                ) : (
                                                    <span className="w-7" />
                                                )}
                                            </div>
                                        );
                                    })}
                                </div>
                            </div>
                        ))}
                    </div>
                </div>
                <p className="mt-2.5 text-[11px] text-slate-500 dark:text-slate-400">
                    Menampilkan cuplikan {previewCols} kolom × {previewRows}{' '}
                    angka. Saat ujian nyata, sistem akan otomatis men-generate{' '}
                    <strong>{config.jumlah_kolom} kolom</strong> ×{' '}
                    <strong>{config.angka_per_kolom} angka</strong> secara unik
                    untuk setiap peserta.
                </p>
            </div>
        </div>
    );
}
