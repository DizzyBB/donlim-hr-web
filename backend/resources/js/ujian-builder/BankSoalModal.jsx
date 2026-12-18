import React, { useEffect, useState } from 'react';
import { Check, Loader2, Search, X } from 'lucide-react';

const TIPE_BADGE = {
    pg: 'Pilihan Ganda',
    pg_kompleks: 'PG Kompleks',
    bs: 'Benar / Salah',
    ur: 'Uraian',
};

export default function BankSoalModal({
    open,
    onClose,
    bankSoalUrl,
    existingSoalIds,
    onImport,
}) {
    const [query, setQuery] = useState('');
    const [tipe, setTipe] = useState('');
    const [loading, setLoading] = useState(false);
    const [items, setItems] = useState([]);
    const [selectedIds, setSelectedIds] = useState([]);

    useEffect(() => {
        if (!open) return;
        let cancelled = false;

        const fetchItems = async () => {
            setLoading(true);
            try {
                const params = new URLSearchParams();
                if (query.trim()) params.set('q', query.trim());
                if (tipe) params.set('tipe', tipe);
                const res = await fetch(`${bankSoalUrl}?${params.toString()}`, {
                    headers: { Accept: 'application/json' },
                });
                const json = await res.json();
                if (!cancelled) {
                    setItems(Array.isArray(json.data) ? json.data : []);
                }
            } catch {
                if (!cancelled) setItems([]);
            } finally {
                if (!cancelled) setLoading(false);
            }
        };

        const timer = window.setTimeout(fetchItems, 200);
        return () => {
            cancelled = true;
            window.clearTimeout(timer);
        };
    }, [open, query, tipe, bankSoalUrl]);

    if (!open) return null;

    const toggleSelect = (id) => {
        setSelectedIds((prev) =>
            prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id],
        );
    };

    const handleConfirm = () => {
        const chosen = items.filter((item) =>
            selectedIds.includes(item.soal_id),
        );
        onImport(chosen);
        setSelectedIds([]);
        onClose();
    };

    return (
        <div
            role="dialog"
            aria-modal="true"
            className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-xs"
            onClick={onClose}
        >
            <div
                className="flex max-h-[85vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-white/10 dark:bg-gray-900"
                onClick={(e) => e.stopPropagation()}
            >
                <div className="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-white/10">
                    <div>
                        <h3 className="text-base font-bold text-slate-900 dark:text-white">
                            Ambil Soal dari Bank Soal
                        </h3>
                        <p className="text-xs text-slate-500 dark:text-slate-400">
                            Pilih satu atau beberapa soal yang sudah tersimpan
                            di database.
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={onClose}
                        className="flex size-8 cursor-pointer items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-white/10"
                    >
                        <X className="size-4" />
                    </button>
                </div>

                {/* Search & Type Filters */}
                <div className="flex flex-col gap-2.5 border-b border-slate-200 bg-slate-50/70 px-5 py-3 sm:flex-row dark:border-white/10 dark:bg-white/5">
                    <div className="relative flex-1">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                        <input
                            type="text"
                            value={query}
                            onChange={(e) => setQuery(e.target.value)}
                            placeholder="Cari teks pertanyaan atau kategori..."
                            className="h-9 w-full rounded-xl border border-slate-200 bg-white pr-3 pl-9 text-xs text-slate-800 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-white"
                        />
                    </div>
                    <select
                        value={tipe}
                        onChange={(e) => setTipe(e.target.value)}
                        className="h-9 rounded-xl border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 outline-none focus:border-blue-500 dark:border-white/10 dark:bg-gray-800 dark:text-slate-200"
                    >
                        <option value="">Semua Tipe</option>
                        <option value="pg">Pilihan Ganda</option>
                        <option value="pg_kompleks">PG Kompleks</option>
                        <option value="bs">Benar / Salah</option>
                        <option value="ur">Uraian</option>
                    </select>
                </div>

                {/* List */}
                <div className="flex-1 space-y-2 overflow-y-auto p-5">
                    {loading ? (
                        <div className="flex items-center justify-center py-12 text-slate-400">
                            <Loader2 className="mr-2 size-5 animate-spin" />
                            <span className="text-xs">Memuat bank soal...</span>
                        </div>
                    ) : items.length === 0 ? (
                        <div className="py-12 text-center text-xs text-slate-500">
                            Tidak ada soal yang cocok di Bank Soal.
                        </div>
                    ) : (
                        items.map((item) => {
                            const alreadyAdded = existingSoalIds.includes(
                                item.soal_id,
                            );
                            const checked = selectedIds.includes(item.soal_id);
                            return (
                                <button
                                    key={item.soal_id}
                                    type="button"
                                    disabled={alreadyAdded}
                                    onClick={() => toggleSelect(item.soal_id)}
                                    className={`flex w-full cursor-pointer items-start gap-3 rounded-xl border p-3.5 text-left transition-all ${
                                        alreadyAdded
                                            ? 'cursor-not-allowed border-slate-100 bg-slate-50 opacity-55 dark:border-white/5 dark:bg-white/5'
                                            : checked
                                              ? 'border-blue-500 bg-blue-50/60 dark:border-blue-400 dark:bg-blue-500/15'
                                              : 'border-slate-200 bg-white hover:border-slate-300 dark:border-white/10 dark:bg-gray-800/60'
                                    }`}
                                >
                                    <span
                                        className={`mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-md border ${
                                            checked || alreadyAdded
                                                ? 'border-blue-600 bg-blue-600 text-white'
                                                : 'border-slate-300 bg-white dark:border-white/20 dark:bg-gray-900'
                                        }`}
                                    >
                                        {(checked || alreadyAdded) && (
                                            <Check className="size-3.5" />
                                        )}
                                    </span>
                                    <div className="min-w-0 flex-1">
                                        <div className="flex flex-wrap items-center gap-1.5">
                                            <span className="rounded-md bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700 dark:bg-blue-500/20 dark:text-blue-300">
                                                {TIPE_BADGE[item.tipe] ??
                                                    item.tipe}
                                            </span>
                                            {item.kategori && (
                                                <span className="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                                    {item.kategori}
                                                </span>
                                            )}
                                            {alreadyAdded && (
                                                <span className="text-[10px] font-semibold text-emerald-600">
                                                    Sudah di ujian ini
                                                </span>
                                            )}
                                        </div>
                                        <p className="mt-1.5 line-clamp-2 text-xs leading-relaxed font-medium text-slate-800 dark:text-slate-100">
                                            {item.pertanyaan}
                                        </p>
                                    </div>
                                </button>
                            );
                        })
                    )}
                </div>

                {/* Footer */}
                <div className="flex items-center justify-between border-t border-slate-200 px-5 py-3.5 dark:border-white/10">
                    <span className="text-xs text-slate-500">
                        {selectedIds.length} soal dipilih
                    </span>
                    <div className="flex items-center gap-2">
                        <button
                            type="button"
                            onClick={onClose}
                            className="cursor-pointer rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300"
                        >
                            Batal
                        </button>
                        <button
                            type="button"
                            disabled={selectedIds.length === 0}
                            onClick={handleConfirm}
                            className="cursor-pointer rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Tambahkan ({selectedIds.length})
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}
