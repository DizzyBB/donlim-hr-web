import React, { useMemo, useState } from 'react';
import {
    AlertTriangle,
    Clock,
    Inbox,
    Loader2,
    RotateCcw,
    Search,
    Trash2,
} from 'lucide-react';
import { callLivewire } from './wire';

export default function TrashCenterApp(initialProps) {
    const [state, setState] = useState(initialProps);
    const [search, setSearch] = useState('');
    const [loadingModule, setLoadingModule] = useState(null);
    const [busyItemId, setBusyItemId] = useState(null);
    const [confirmDelete, setConfirmDelete] = useState(null);

    const activeModule = state.activeModule || 'lamarans';
    const modules = state.modules || [];
    const activeMeta = modules.find((m) => m.key === activeModule) || modules[0];

    const filteredItems = useMemo(() => {
        const term = search.trim().toLowerCase();
        return (state.items || []).filter((item) => {
            if (!term) return true;
            return `${item.title} ${item.deleted_at || ''}`.toLowerCase().includes(term);
        });
    }, [state.items, search]);

    const handleSelectModule = async (moduleKey) => {
        if (moduleKey === activeModule || loadingModule) return;
        setLoadingModule(moduleKey);
        try {
            const nextState = await callLivewire(state.wireId, 'fetchModule', moduleKey);
            if (nextState) {
                setState(nextState);
                setSearch('');
            }
        } catch (err) {
            console.error(err);
        } finally {
            setLoadingModule(null);
        }
    };

    const handleRestore = async (itemId) => {
        setBusyItemId(itemId);
        try {
            const nextState = await callLivewire(
                state.wireId,
                'restoreItem',
                activeModule,
                itemId,
            );
            if (nextState) setState(nextState);
        } catch (err) {
            console.error(err);
        } finally {
            setBusyItemId(null);
        }
    };

    const handleForceDelete = async (itemId) => {
        setBusyItemId(itemId);
        try {
            const nextState = await callLivewire(
                state.wireId,
                'forceDeleteItem',
                activeModule,
                itemId,
            );
            if (nextState) setState(nextState);
        } catch (err) {
            console.error(err);
        } finally {
            setBusyItemId(null);
            setConfirmDelete(null);
        }
    };

    return (
        <div className="space-y-5">
            {/* Summary Banner */}
            <div className="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                <div className="flex items-center gap-3">
                    <span className="flex size-10 items-center justify-center rounded-xl bg-danger-50 text-danger-600 dark:bg-danger-500/15 dark:text-danger-400">
                        <Trash2 className="size-5" />
                    </span>
                    <div>
                        <h3 className="text-base font-bold text-gray-900 dark:text-white">
                            Pusat Pemulihan Data (Soft Delete)
                        </h3>
                        <p className="text-xs text-gray-500 dark:text-gray-400">
                            Data yang dihapus tersimpan aman di Trash dan dapat dipulihkan kapan saja sebelum dihapus permanen.
                        </p>
                    </div>
                </div>
                <span className="rounded-full bg-gray-100 px-3.5 py-1.5 text-xs font-bold text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                    Total di Trash: {state.totalTrashed || 0} data
                </span>
            </div>

            {/* Module Tabs */}
            <div className="rounded-xl border border-gray-200 bg-white p-4 shadow-xs dark:border-white/10 dark:bg-gray-900">
                <p className="mb-3 text-xs font-semibold tracking-wider text-gray-500 uppercase dark:text-gray-400">
                    Pilih Modul Data
                </p>
                <div className="flex flex-wrap gap-2">
                    {modules.map((mod) => {
                        const isActive = mod.key === activeModule;
                        const isLoading = loadingModule === mod.key;
                        return (
                            <button
                                key={mod.key}
                                type="button"
                                disabled={Boolean(loadingModule)}
                                onClick={() => handleSelectModule(mod.key)}
                                className={`inline-flex cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-xs font-semibold transition ${
                                    isActive
                                        ? 'border-primary-600 bg-primary-600 text-white shadow-xs'
                                        : 'border-gray-200 bg-gray-50 text-gray-700 hover:border-primary-300 hover:bg-primary-50/60 hover:text-primary-700 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300 dark:hover:border-primary-500/40'
                                }`}
                            >
                                {isLoading && <Loader2 className="size-3 animate-spin" />}
                                <span>{mod.label}</span>
                                <span
                                    className={`rounded-full px-1.5 py-0.5 text-[10px] font-bold ${
                                        isActive
                                            ? 'bg-white/20 text-white'
                                            : mod.count > 0
                                              ? 'bg-danger-100 text-danger-700 dark:bg-danger-500/20 dark:text-danger-300'
                                              : 'bg-gray-200/80 text-gray-500 dark:bg-gray-700 dark:text-gray-400'
                                    }`}
                                >
                                    {mod.count}
                                </span>
                            </button>
                        );
                    })}
                </div>
            </div>

            {/* Active Module Records */}
            <div className="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs dark:border-white/10 dark:bg-gray-900">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4 dark:border-white/10">
                    <div>
                        <h4 className="text-sm font-bold text-gray-900 dark:text-white">
                            {activeMeta?.label || 'Data Terhapus'}
                        </h4>
                        <p className="text-xs text-gray-500 dark:text-gray-400">
                            Menampilkan {filteredItems.length} data terhapus pada modul ini
                        </p>
                    </div>
                    <div className="relative w-full sm:w-64">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-400" />
                        <input
                            type="text"
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari data terhapus..."
                            className="w-full rounded-lg border border-gray-300 bg-white py-2 pr-3 pl-9 text-xs text-gray-900 placeholder:text-gray-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        />
                    </div>
                </div>

                {filteredItems.length === 0 ? (
                    <div className="flex flex-col items-center justify-center px-6 py-14 text-center">
                        <span className="flex size-12 items-center justify-center rounded-2xl bg-gray-100 text-gray-400 dark:bg-gray-800">
                            <Inbox className="size-6" />
                        </span>
                        <p className="mt-3 text-sm font-semibold text-gray-700 dark:text-gray-200">
                            Tidak ada data terhapus pada modul ini
                        </p>
                        <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            Semua data pada modul {activeMeta?.label} dalam kondisi aktif atau belum pernah dihapus.
                        </p>
                    </div>
                ) : (
                    <div className="divide-y divide-gray-100 dark:divide-white/10">
                        {filteredItems.map((item) => {
                            const isBusy = busyItemId === item.id;
                            return (
                                <div
                                    key={item.id}
                                    className="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 transition hover:bg-gray-50/70 dark:hover:bg-white/[0.02]"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-semibold text-gray-900 dark:text-white">
                                            {item.title}
                                        </p>
                                        <p className="mt-0.5 flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
                                            <Clock className="size-3.5" />
                                            Dihapus pada {item.deleted_at || '-'} WIB
                                        </p>
                                    </div>

                                    <div className="flex shrink-0 items-center gap-2">
                                        <button
                                            type="button"
                                            disabled={isBusy}
                                            onClick={() => handleRestore(item.id)}
                                            className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-success-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-success-700 disabled:opacity-50"
                                        >
                                            {isBusy ? (
                                                <Loader2 className="size-3.5 animate-spin" />
                                            ) : (
                                                <RotateCcw className="size-3.5" />
                                            )}
                                            Pulihkan
                                        </button>

                                        <button
                                            type="button"
                                            disabled={isBusy}
                                            onClick={() => setConfirmDelete(item)}
                                            className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-danger-200 bg-danger-50 px-3 py-1.5 text-xs font-semibold text-danger-700 transition hover:bg-danger-100 disabled:opacity-50 dark:border-danger-500/30 dark:bg-danger-500/15 dark:text-danger-300"
                                        >
                                            <Trash2 className="size-3.5" />
                                            Hapus Permanen
                                        </button>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}
            </div>

            {/* Confirmation Modal for Permanent Delete */}
            {confirmDelete && (
                <div
                    onClick={() => setConfirmDelete(null)}
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
                >
                    <div
                        onClick={(e) => e.stopPropagation()}
                        className="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-xl dark:border-white/10 dark:bg-gray-900"
                    >
                        <div className="flex items-start gap-3">
                            <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-danger-50 text-danger-600 dark:bg-danger-500/15 dark:text-danger-400">
                                <AlertTriangle className="size-5" />
                            </span>
                            <div>
                                <h4 className="text-base font-bold text-gray-900 dark:text-white">
                                    Hapus Permanen Data Ini?
                                </h4>
                                <p className="mt-1 text-xs leading-relaxed text-gray-600 dark:text-gray-300">
                                    Data <strong>{confirmDelete.title}</strong> akan dihapus permanen dari database dan tidak dapat dipulihkan kembali.
                                </p>
                            </div>
                        </div>
                        <div className="mt-5 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setConfirmDelete(null)}
                                className="cursor-pointer rounded-lg border border-gray-300 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-white/15 dark:bg-gray-800 dark:text-gray-200"
                            >
                                Batal
                            </button>
                            <button
                                type="button"
                                disabled={busyItemId === confirmDelete.id}
                                onClick={() => handleForceDelete(confirmDelete.id)}
                                className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-danger-600 px-4 py-2 text-xs font-semibold text-white hover:bg-danger-700 disabled:opacity-50"
                            >
                                {busyItemId === confirmDelete.id && (
                                    <Loader2 className="size-3.5 animate-spin" />
                                )}
                                Ya, Hapus Permanen
                            </button>
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
