import React, { useEffect, useMemo, useRef, useState } from 'react';
import {
    AlertCircle,
    ArrowLeft,
    Check,
    CheckCircle2,
    Clock,
    ExternalLink,
    Eye,
    FileCheck2,
    FileText,
    Link2,
    Loader2,
    Lock,
    MessageSquare,
    Paperclip,
    Phone,
    RefreshCw,
    RotateCcw,
    Save,
    Search,
    ShieldCheck,
    Trash2,
    Upload,
    User,
} from 'lucide-react';
import DocPreviewModal from '../kandidat-view/DocPreviewModal';

const VERIFIKASI_META = {
    pending: {
        dot: 'bg-amber-500',
        badge: 'border-amber-300 bg-amber-50 text-amber-800 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300',
        cardIdle:
            'border-gray-200 bg-white hover:border-amber-300 hover:bg-amber-50/40 dark:border-white/10 dark:bg-gray-800/60 dark:hover:border-amber-500/40 dark:hover:bg-amber-500/10',
        cardActive:
            'border-amber-500 bg-amber-50/80 ring-1 ring-amber-500/30 dark:border-amber-400 dark:bg-amber-500/15 dark:ring-amber-400/30',
        iconBg: 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300',
        Icon: Clock,
        desc: 'Berkas sedang dalam antrean pemeriksaan HR.',
    },
    verified: {
        dot: 'bg-emerald-500',
        badge: 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300',
        cardIdle:
            'border-gray-200 bg-white hover:border-emerald-300 hover:bg-emerald-50/40 dark:border-white/10 dark:bg-gray-800/60 dark:hover:border-emerald-500/40 dark:hover:bg-emerald-500/10',
        cardActive:
            'border-emerald-500 bg-emerald-50/80 ring-1 ring-emerald-500/30 dark:border-emerald-400 dark:bg-emerald-500/15 dark:ring-emerald-400/30',
        iconBg: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300',
        Icon: CheckCircle2,
        desc: 'Seluruh berkas valid dan siap diproses lanjut.',
    },
    revisi: {
        dot: 'bg-rose-500',
        badge: 'border-rose-300 bg-rose-50 text-rose-800 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300',
        cardIdle:
            'border-gray-200 bg-white hover:border-rose-300 hover:bg-rose-50/40 dark:border-white/10 dark:bg-gray-800/60 dark:hover:border-rose-500/40 dark:hover:bg-rose-500/10',
        cardActive:
            'border-rose-500 bg-rose-50/80 ring-1 ring-rose-500/30 dark:border-rose-400 dark:bg-rose-500/15 dark:ring-rose-400/30',
        iconBg: 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300',
        Icon: RefreshCw,
        desc: 'Ada dokumen yang kurang jelas atau perlu dilengkapi.',
    },
};

const QUICK_HR_TEMPLATES = [
    'Berkas lengkap. Jadwal MCU akan diinformasikan melalui WhatsApp.',
    'Mohon unggah ulang foto KTP dan Ijazah dengan resolusi yang lebih jelas.',
    'Jadwal MCU: Senin, pukul 08.00 WIB di Klinik Mitra Donlim (puasa mulai pukul 22.00).',
];

function getInitials(name) {
    if (!name) return '?';
    return name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase() ?? '')
        .join('');
}

export default function PemberkasanEditApp({
    locale = 'id',
    canFullEdit = true,
    record = {},
    documents: initialDocuments = [],
    verifikasiOptions = {},
    lamaranOptions = [],
    endpoints = {},
    csrfToken = '',
}) {
    const isZh = locale === 'zh_CN';

    const [form, setForm] = useState({
        nik: record.nik || '',
        nama_lengkap: record.nama_lengkap || '',
        no_hp: record.no_hp || '',
        lamaran_id: record.lamaran_id || '',
        status_verifikasi_hr: record.status_verifikasi_hr || 'pending',
        keterangan_pemberkasan: record.keterangan_pemberkasan || '',
        catatan_hr: record.catatan_hr || '',
    });

    const [documents, setDocuments] = useState(initialDocuments);
    const [pendingFiles, setPendingFiles] = useState({}); // { [field]: { file, previewUrl, isImage } }
    const [removedFields, setRemovedFields] = useState({}); // { [field]: true }
    const [docFilter, setDocFilter] = useState('all'); // 'all' | 'uploaded' | 'missing'
    const [lamaranQuery, setLamaranQuery] = useState('');
    const [previewDoc, setPreviewDoc] = useState(null);

    const [saving, setSaving] = useState(false);
    const [errors, setErrors] = useState({});
    const [banner, setBanner] = useState(null); // { type: 'success' | 'error', text: string }

    const fileInputRefs = useRef({});
    const blobUrlsRef = useRef([]);

    useEffect(() => {
        return () => {
            blobUrlsRef.current.forEach((url) => URL.revokeObjectURL(url));
        };
    }, []);

    const photoUrl = useMemo(() => {
        const pasFoto = documents.find((d) => d.field === 'pas_foto_path');
        if (pendingFiles.pas_foto_path?.isImage) {
            return pendingFiles.pas_foto_path.previewUrl;
        }
        if (removedFields.pas_foto_path) {
            return null;
        }
        return pasFoto?.url || null;
    }, [documents, pendingFiles, removedFields]);

    const docStats = useMemo(() => {
        let uploaded = 0;
        documents.forEach((doc) => {
            const hasPending = Boolean(pendingFiles[doc.field]);
            const isRemoved = Boolean(removedFields[doc.field]);
            if (hasPending || (doc.url && !isRemoved)) {
                uploaded += 1;
            }
        });
        const total = documents.length || 9;
        return {
            uploaded,
            total,
            percent: total > 0 ? Math.round((uploaded / total) * 100) : 0,
        };
    }, [documents, pendingFiles, removedFields]);

    const filteredDocuments = useMemo(() => {
        return documents.filter((doc) => {
            const hasFile =
                Boolean(pendingFiles[doc.field]) ||
                (Boolean(doc.url) && !removedFields[doc.field]);
            if (docFilter === 'uploaded') return hasFile;
            if (docFilter === 'missing') return !hasFile;
            return true;
        });
    }, [documents, pendingFiles, removedFields, docFilter]);

    const filteredLamarans = useMemo(() => {
        const q = lamaranQuery.trim().toLowerCase();
        if (!q) return lamaranOptions;
        return lamaranOptions.filter(
            (opt) =>
                opt.label.toLowerCase().includes(q) ||
                opt.id === form.lamaran_id,
        );
    }, [lamaranOptions, lamaranQuery, form.lamaran_id]);

    const updateField = (key, value) => {
        setForm((prev) => ({ ...prev, [key]: value }));
        setErrors((prev) => {
            if (!prev[key]) return prev;
            const next = { ...prev };
            delete next[key];
            return next;
        });
    };

    const handleSelectFile = (doc, file) => {
        if (!file) return;
        const previewUrl = URL.createObjectURL(file);
        blobUrlsRef.current.push(previewUrl);
        const isImage = file.type.startsWith('image/');

        setPendingFiles((prev) => ({
            ...prev,
            [doc.field]: { file, previewUrl, isImage },
        }));
        setRemovedFields((prev) => {
            if (!prev[doc.field]) return prev;
            const next = { ...prev };
            delete next[doc.field];
            return next;
        });
        setErrors((prev) => {
            if (!prev[doc.field]) return prev;
            const next = { ...prev };
            delete next[doc.field];
            return next;
        });
    };

    const handleRemoveFile = (field) => {
        if (pendingFiles[field]) {
            setPendingFiles((prev) => {
                const next = { ...prev };
                delete next[field];
                return next;
            });
            return;
        }
        setRemovedFields((prev) => ({ ...prev, [field]: true }));
    };

    const handleUndoRemove = (field) => {
        setRemovedFields((prev) => {
            const next = { ...prev };
            delete next[field];
            return next;
        });
    };

    const handleAppendTemplate = (text) => {
        setForm((prev) => ({
            ...prev,
            catatan_hr: prev.catatan_hr.trim()
                ? `${prev.catatan_hr.trim()}\n${text}`
                : text,
        }));
    };

    const validateClient = () => {
        if (!canFullEdit) {
            setErrors({});
            return true;
        }
        const nextErrors = {};
        if (!form.nik || form.nik.trim().length !== 16) {
            nextErrors.nik = 'NIK KTP wajib 16 karakter.';
        }
        if (!form.nama_lengkap.trim()) {
            nextErrors.nama_lengkap = 'Nama lengkap wajib diisi.';
        }
        if (!form.no_hp.trim()) {
            nextErrors.no_hp = 'No. HP / WhatsApp wajib diisi.';
        }
        setErrors(nextErrors);
        return Object.keys(nextErrors).length === 0;
    };

    const handleSave = async (redirectAfter = false) => {
        if (!validateClient()) {
            setBanner({
                type: 'error',
                text: 'Periksa kembali kolom yang masih belum valid.',
            });
            return;
        }

        setSaving(true);
        setBanner(null);

        try {
            const payload = new FormData();
            payload.append('status_verifikasi_hr', form.status_verifikasi_hr);
            payload.append('catatan_hr', form.catatan_hr || '');

            if (canFullEdit) {
                payload.append('nik', form.nik.trim());
                payload.append('nama_lengkap', form.nama_lengkap.trim());
                payload.append('no_hp', form.no_hp.trim());
                payload.append('lamaran_id', form.lamaran_id || '');
                payload.append(
                    'keterangan_pemberkasan',
                    form.keterangan_pemberkasan || '',
                );

                Object.entries(pendingFiles).forEach(([field, item]) => {
                    if (item?.file) {
                        payload.append(field, item.file);
                    }
                });
                Object.entries(removedFields).forEach(([field, removed]) => {
                    if (removed) {
                        payload.append(`remove_${field}`, '1');
                    }
                });
            } else {
                if (pendingFiles.mcu_file_path?.file) {
                    payload.append('mcu_file_path', pendingFiles.mcu_file_path.file);
                }
                if (removedFields.mcu_file_path) {
                    payload.append('remove_mcu_file_path', '1');
                }
            }

            const res = await fetch(endpoints.updateUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: payload,
            });

            const data = await res.json().catch(() => ({}));

            if (!res.ok) {
                if (data?.errors) {
                    const flatErrors = {};
                    Object.entries(data.errors).forEach(([k, msgs]) => {
                        flatErrors[k] = Array.isArray(msgs) ? msgs[0] : msgs;
                    });
                    setErrors(flatErrors);
                }
                setBanner({
                    type: 'error',
                    text:
                        data?.message ||
                        'Gagal menyimpan perubahan. Silakan coba lagi.',
                });
                return;
            }

            if (Array.isArray(data.documents)) {
                setDocuments(data.documents);
            }
            setPendingFiles({});
            setRemovedFields({});
            setErrors({});

            if (redirectAfter && (data.redirect || endpoints.indexUrl)) {
                window.location.href = data.redirect || endpoints.indexUrl;
                return;
            }

            setBanner({
                type: 'success',
                text: data.message || 'Data Pemberkasan & MCU berhasil disimpan.',
            });
        } catch {
            setBanner({
                type: 'error',
                text: 'Terjadi kesalahan jaringan saat menyimpan data.',
            });
        } finally {
            setSaving(false);
        }
    };

    const activeVerifikasi =
        VERIFIKASI_META[form.status_verifikasi_hr] || VERIFIKASI_META.pending;

    return (
        <div className="space-y-5">
            {/* Top Summary Header Card */}
            <div className="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div className="flex items-center gap-4">
                        {photoUrl ? (
                            <img
                                src={photoUrl}
                                alt={form.nama_lengkap}
                                className="size-14 shrink-0 rounded-lg border border-gray-200 object-cover dark:border-white/10"
                            />
                        ) : (
                            <div className="flex size-14 shrink-0 items-center justify-center rounded-lg border border-primary-200 bg-primary-50 text-base font-bold text-primary-700 dark:border-primary-500/30 dark:bg-primary-500/15 dark:text-primary-300">
                                {getInitials(form.nama_lengkap)}
                            </div>
                        )}
                        <div className="min-w-0">
                            <div className="flex flex-wrap items-center gap-2.5">
                                <h2 className="truncate text-lg font-bold text-gray-900 dark:text-white">
                                    {form.nama_lengkap || 'Kandidat'}
                                </h2>
                                <span
                                    className={`inline-flex items-center gap-1.5 rounded-md border px-2.5 py-0.5 text-xs font-semibold ${activeVerifikasi.badge}`}
                                >
                                    <span
                                        className={`size-1.5 rounded-full ${activeVerifikasi.dot}`}
                                    />
                                    {verifikasiOptions[
                                        form.status_verifikasi_hr
                                    ] || form.status_verifikasi_hr}
                                </span>
                                {!canFullEdit && (
                                    <span className="inline-flex items-center gap-1 rounded-md border border-gray-200 bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300">
                                        <Lock className="size-3" />
                                        <span>Mode Upload MCU & Verifikasi</span>
                                    </span>
                                )}
                            </div>
                            <div className="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                                <span>
                                    NIK:{' '}
                                    <strong className="font-mono text-gray-700 dark:text-gray-200">
                                        {form.nik || '-'}
                                    </strong>
                                </span>
                                {form.no_hp && (
                                    <span className="inline-flex items-center gap-1">
                                        <Phone className="size-3.5" />
                                        {form.no_hp}
                                    </span>
                                )}
                                {record.submitted_at && (
                                    <span>Dikirim: {record.submitted_at}</span>
                                )}
                            </div>
                        </div>
                    </div>

                    {/* Completion Progress & Quick Actions */}
                    <div className="flex flex-wrap items-center gap-3">
                        <div className="min-w-[180px] rounded-lg border border-gray-200 bg-gray-50/70 px-3.5 py-2 dark:border-white/10 dark:bg-gray-800/60">
                            <div className="flex items-center justify-between text-xs font-semibold text-gray-700 dark:text-gray-200">
                                <span>Kelengkapan Berkas</span>
                                <span className="text-primary-600 dark:text-primary-400">
                                    {docStats.uploaded}/{docStats.total}
                                </span>
                            </div>
                            <div className="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                <div
                                    className="h-full rounded-full bg-primary-600 transition-all duration-300 dark:bg-primary-500"
                                    style={{ width: `${docStats.percent}%` }}
                                />
                            </div>
                        </div>

                        {record.wa_url && (
                            <a
                                href={record.wa_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                className="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 transition hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 dark:hover:bg-emerald-500/25"
                            >
                                <MessageSquare className="size-3.5" />
                                <span>Hubungi WA</span>
                                <ExternalLink className="size-3" />
                            </a>
                        )}

                        {endpoints.indexUrl && (
                            <a
                                href={endpoints.indexUrl}
                                className="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                            >
                                <ArrowLeft className="size-3.5" />
                                <span>Kembali</span>
                            </a>
                        )}
                    </div>
                </div>
            </div>

            {/* Notification Banner */}
            {banner && (
                <div
                    role="alert"
                    className={`flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-sm font-medium ${
                        banner.type === 'success'
                            ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-200'
                            : 'border-rose-300 bg-rose-50 text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-200'
                    }`}
                >
                    <div className="flex items-center gap-2.5">
                        {banner.type === 'success' ? (
                            <CheckCircle2 className="size-4 shrink-0" />
                        ) : (
                            <AlertCircle className="size-4 shrink-0" />
                        )}
                        <span>{banner.text}</span>
                    </div>
                    <button
                        type="button"
                        onClick={() => setBanner(null)}
                        className="text-xs font-semibold underline opacity-80 hover:opacity-100"
                    >
                        Tutup
                    </button>
                </div>
            )}

            {/* Main 2-Column Grid */}
            <div className="grid grid-cols-1 gap-5 lg:grid-cols-12">
                {/* Left Column: Identitas & Berkas */}
                <div className="space-y-5 lg:col-span-7">
                    {/* Identitas Kandidat */}
                    <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                        <div className="mb-4 flex items-center justify-between gap-2.5 border-b border-gray-100 pb-3 dark:border-white/10">
                            <div className="flex items-center gap-2.5">
                                <span className="flex size-8 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                                    <User className="size-4" />
                                </span>
                                <div>
                                    <h3 className="text-sm font-bold text-gray-900 dark:text-white">
                                        Identitas Kandidat
                                    </h3>
                                    <p className="text-xs text-gray-500 dark:text-gray-400">
                                        {canFullEdit
                                            ? 'Pastikan NIK dan kontak aktif kandidat sesuai.'
                                            : 'Data identitas kandidat bersifat read-only.'}
                                    </p>
                                </div>
                            </div>
                            {!canFullEdit && (
                                <span className="inline-flex items-center gap-1 rounded-md border border-gray-200 bg-gray-50 px-2 py-0.5 text-[11px] font-medium text-gray-500 dark:border-white/10 dark:bg-gray-800 dark:text-gray-400">
                                    <Lock className="size-3" />
                                    <span>Read-Only</span>
                                </span>
                            )}
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <div className="mb-1.5 flex items-center justify-between">
                                    <label className="text-xs font-semibold text-gray-700 dark:text-gray-200">
                                        NIK KTP <span className="text-rose-500">*</span>
                                    </label>
                                    <span className="text-[11px] font-mono text-gray-400">
                                        {form.nik.length}/16
                                    </span>
                                </div>
                                <input
                                    type="text"
                                    maxLength={16}
                                    disabled={!canFullEdit}
                                    readOnly={!canFullEdit}
                                    value={form.nik}
                                    onChange={(e) =>
                                        updateField(
                                            'nik',
                                            e.target.value.replace(/\s+/g, ''),
                                        )
                                    }
                                    className={`w-full rounded-lg border border-gray-200 px-3 py-2 font-mono text-sm transition focus:outline-none dark:border-white/10 ${
                                        canFullEdit
                                            ? 'bg-white text-gray-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 dark:bg-gray-800 dark:text-white'
                                            : 'cursor-not-allowed bg-gray-100 text-gray-600 dark:bg-gray-800/50 dark:text-gray-400'
                                    }`}
                                />
                                {errors.nik && (
                                    <p className="mt-1 text-xs text-rose-600 dark:text-rose-400">
                                        {errors.nik}
                                    </p>
                                )}
                            </div>

                            <div>
                                <label className="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-200">
                                    Nama Lengkap{' '}
                                    <span className="text-rose-500">*</span>
                                </label>
                                <input
                                    type="text"
                                    disabled={!canFullEdit}
                                    readOnly={!canFullEdit}
                                    value={form.nama_lengkap}
                                    onChange={(e) =>
                                        updateField('nama_lengkap', e.target.value)
                                    }
                                    className={`w-full rounded-lg border border-gray-200 px-3 py-2 text-sm transition focus:outline-none dark:border-white/10 ${
                                        canFullEdit
                                            ? 'bg-white text-gray-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 dark:bg-gray-800 dark:text-white'
                                            : 'cursor-not-allowed bg-gray-100 text-gray-600 dark:bg-gray-800/50 dark:text-gray-400'
                                    }`}
                                />
                                {errors.nama_lengkap && (
                                    <p className="mt-1 text-xs text-rose-600 dark:text-rose-400">
                                        {errors.nama_lengkap}
                                    </p>
                                )}
                            </div>

                            <div className="sm:col-span-2">
                                <label className="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-200">
                                    No. HP / WhatsApp{' '}
                                    <span className="text-rose-500">*</span>
                                </label>
                                <input
                                    type="tel"
                                    disabled={!canFullEdit}
                                    readOnly={!canFullEdit}
                                    value={form.no_hp}
                                    onChange={(e) =>
                                        updateField('no_hp', e.target.value)
                                    }
                                    className={`w-full rounded-lg border border-gray-200 px-3 py-2 text-sm transition focus:outline-none dark:border-white/10 ${
                                        canFullEdit
                                            ? 'bg-white text-gray-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 dark:bg-gray-800 dark:text-white'
                                            : 'cursor-not-allowed bg-gray-100 text-gray-600 dark:bg-gray-800/50 dark:text-gray-400'
                                    }`}
                                />
                                {errors.no_hp && (
                                    <p className="mt-1 text-xs text-rose-600 dark:text-rose-400">
                                        {errors.no_hp}
                                    </p>
                                )}
                            </div>
                        </div>
                    </section>

                    {/* Berkas Unggahan Kandidat */}
                    <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                        <div className="mb-4 flex flex-col gap-3 border-b border-gray-100 pb-3 sm:flex-row sm:items-center sm:justify-between dark:border-white/10">
                            <div className="flex items-center gap-2.5">
                                <span className="flex size-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-400">
                                    <Paperclip className="size-4" />
                                </span>
                                <div>
                                    <h3 className="text-sm font-bold text-gray-900 dark:text-white">
                                        Berkas Pemberkasan & MCU
                                    </h3>
                                    <p className="text-xs text-gray-500 dark:text-gray-400">
                                        Klik Pratinjau untuk memeriksa dokumen atau ganti file jika perlu.
                                    </p>
                                </div>
                            </div>

                            <div className="inline-flex rounded-lg border border-gray-200 bg-gray-50 p-0.5 text-xs dark:border-white/10 dark:bg-gray-800">
                                {[
                                    {
                                        key: 'all',
                                        label: `Semua (${documents.length})`,
                                    },
                                    {
                                        key: 'uploaded',
                                        label: `Ada (${docStats.uploaded})`,
                                    },
                                    {
                                        key: 'missing',
                                        label: `Kosong (${Math.max(0, docStats.total - docStats.uploaded)})`,
                                    },
                                ].map((tab) => (
                                    <button
                                        key={tab.key}
                                        type="button"
                                        onClick={() => setDocFilter(tab.key)}
                                        className={`cursor-pointer rounded-md px-2.5 py-1 font-semibold transition ${
                                            docFilter === tab.key
                                                ? 'bg-white text-gray-900 shadow-2xs dark:bg-gray-700 dark:text-white'
                                                : 'text-gray-500 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-200'
                                        }`}
                                    >
                                        {tab.label}
                                    </button>
                                ))}
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            {filteredDocuments.map((doc) => {
                                const pending = pendingFiles[doc.field];
                                const isRemoved = Boolean(
                                    removedFields[doc.field],
                                );
                                const activeUrl = pending
                                    ? pending.previewUrl
                                    : isRemoved
                                      ? null
                                      : doc.url;
                                const activeIsImage = pending
                                    ? pending.isImage
                                    : doc.is_image;
                                const activeName = pending
                                    ? pending.file.name
                                    : doc.filename;
                                const canEditDoc =
                                    canFullEdit ||
                                    doc.field === 'mcu_file_path';

                                return (
                                    <div
                                        key={doc.field}
                                        className={`flex flex-col justify-between rounded-lg border p-3.5 transition ${
                                            pending
                                                ? 'border-primary-300 bg-primary-50/40 dark:border-primary-500/40 dark:bg-primary-500/10'
                                                : isRemoved
                                                  ? 'border-rose-200 bg-rose-50/40 dark:border-rose-500/30 dark:bg-rose-500/10'
                                                  : !canFullEdit &&
                                                      doc.field ===
                                                          'mcu_file_path'
                                                    ? 'border-primary-300 bg-primary-50/20 ring-1 ring-primary-500/20 dark:border-primary-500/40 dark:bg-primary-500/5'
                                                    : activeUrl
                                                      ? 'border-gray-200 bg-gray-50/60 dark:border-white/10 dark:bg-gray-800/50'
                                                      : 'border-dashed border-gray-300 bg-white dark:border-white/15 dark:bg-gray-900'
                                        }`}
                                    >
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="flex min-w-0 items-center gap-2">
                                                <span
                                                    className={`flex size-7 shrink-0 items-center justify-center rounded-md ${
                                                        activeUrl
                                                            ? 'bg-primary-100 text-primary-600 dark:bg-primary-500/20 dark:text-primary-300'
                                                            : 'bg-gray-100 text-gray-400 dark:bg-gray-800 dark:text-gray-500'
                                                    }`}
                                                >
                                                    {activeUrl ? (
                                                        <FileCheck2 className="size-3.5" />
                                                    ) : (
                                                        <FileText className="size-3.5" />
                                                    )}
                                                </span>
                                                <div className="min-w-0">
                                                    <div className="truncate text-xs font-bold text-gray-800 dark:text-gray-100">
                                                        {doc.label}
                                                    </div>
                                                    <div className="truncate text-[11px] text-gray-500 dark:text-gray-400">
                                                        {pending
                                                            ? `Baru: ${activeName}`
                                                            : isRemoved
                                                              ? 'Akan dihapus saat disimpan'
                                                              : activeName ||
                                                                'Belum diunggah'}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <input
                                            ref={(el) => {
                                                fileInputRefs.current[
                                                    doc.field
                                                ] = el;
                                            }}
                                            type="file"
                                            accept={doc.accept}
                                            className="hidden"
                                            onChange={(e) => {
                                                const f = e.target.files?.[0];
                                                if (f) handleSelectFile(doc, f);
                                                e.target.value = '';
                                            }}
                                        />

                                        {(activeUrl || canEditDoc) && (
                                            <div className="mt-3 flex flex-wrap items-center gap-1.5">
                                                {activeUrl && (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            setPreviewDoc({
                                                                label: doc.label,
                                                                url: activeUrl,
                                                                is_image:
                                                                    activeIsImage,
                                                            })
                                                        }
                                                        className="inline-flex cursor-pointer items-center gap-1 rounded-md border border-primary-200 bg-primary-50 px-2.5 py-1 text-[11px] font-semibold text-primary-700 transition hover:bg-primary-100 dark:border-primary-500/30 dark:bg-primary-500/15 dark:text-primary-300 dark:hover:bg-primary-500/25"
                                                    >
                                                        <Eye className="size-3" />
                                                        <span>Pratinjau</span>
                                                    </button>
                                                )}

                                                {canEditDoc && (
                                                    <>
                                                        {isRemoved ? (
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    handleUndoRemove(
                                                                        doc.field,
                                                                    )
                                                                }
                                                                className="inline-flex cursor-pointer items-center gap-1 rounded-md border border-gray-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200"
                                                            >
                                                                <RotateCcw className="size-3" />
                                                                <span>Batalkan Hapus</span>
                                                            </button>
                                                        ) : (
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    fileInputRefs.current[
                                                                        doc.field
                                                                    ]?.click()
                                                                }
                                                                className="inline-flex cursor-pointer items-center gap-1 rounded-md border border-gray-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-gray-700 transition hover:border-primary-400 hover:text-primary-600 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200 dark:hover:border-primary-400 dark:hover:text-primary-300"
                                                            >
                                                                <Upload className="size-3" />
                                                                <span>
                                                                    {activeUrl
                                                                        ? 'Ganti'
                                                                        : 'Unggah'}
                                                                </span>
                                                            </button>
                                                        )}

                                                        {activeUrl && !isRemoved && (
                                                            <button
                                                                type="button"
                                                                onClick={() =>
                                                                    handleRemoveFile(
                                                                        doc.field,
                                                                    )
                                                                }
                                                                title="Hapus file"
                                                                className="inline-flex cursor-pointer items-center gap-1 rounded-md border border-rose-200 bg-white px-2 py-1 text-[11px] font-semibold text-rose-600 transition hover:bg-rose-50 dark:border-rose-500/30 dark:bg-gray-800 dark:text-rose-400 dark:hover:bg-rose-500/15"
                                                            >
                                                                <Trash2 className="size-3" />
                                                            </button>
                                                        )}
                                                    </>
                                                )}
                                            </div>
                                        )}

                                        {errors[doc.field] && (
                                            <p className="mt-1.5 text-[11px] text-rose-600 dark:text-rose-400">
                                                {errors[doc.field]}
                                            </p>
                                        )}
                                    </div>
                                );
                            })}
                        </div>
                    </section>
                </div>

                {/* Right Column: Sticky Verifikasi & Catatan HR */}
                <div className="lg:col-span-5">
                    <div className="sticky top-6 space-y-5">
                        <section className="rounded-xl border border-gray-200 bg-white p-5 shadow-xs dark:border-white/10 dark:bg-gray-900">
                            <div className="mb-4 flex items-center gap-2.5 border-b border-gray-100 pb-3 dark:border-white/10">
                                <span className="flex size-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                                    <ShieldCheck className="size-4" />
                                </span>
                                <div>
                                    <h3 className="text-sm font-bold text-gray-900 dark:text-white">
                                        Verifikasi & Catatan HR
                                    </h3>
                                    <p className="text-xs text-gray-500 dark:text-gray-400">
                                        Tentukan hasil verifikasi dan pesan untuk kandidat.
                                    </p>
                                </div>
                            </div>

                            {/* Status Verifikasi Visual Selector */}
                            <div className="space-y-2">
                                <label className="block text-xs font-semibold text-gray-700 dark:text-gray-200">
                                    Status Verifikasi{' '}
                                    <span className="text-rose-500">*</span>
                                </label>
                                <div className="space-y-2">
                                    {Object.entries(verifikasiOptions).map(
                                        ([val, label]) => {
                                            const meta =
                                                VERIFIKASI_META[val] ||
                                                VERIFIKASI_META.pending;
                                            const Icon = meta.Icon;
                                            const active =
                                                form.status_verifikasi_hr ===
                                                val;

                                            return (
                                                <button
                                                    key={val}
                                                    type="button"
                                                    onClick={() =>
                                                        updateField(
                                                            'status_verifikasi_hr',
                                                            val,
                                                        )
                                                    }
                                                    className={`flex w-full cursor-pointer items-center justify-between gap-3 rounded-lg border px-3.5 py-2.5 text-left transition ${
                                                        active
                                                            ? meta.cardActive
                                                            : meta.cardIdle
                                                    }`}
                                                >
                                                    <div className="flex items-center gap-3">
                                                        <span
                                                            className={`flex size-8 shrink-0 items-center justify-center rounded-md ${meta.iconBg}`}
                                                        >
                                                            <Icon className="size-4" />
                                                        </span>
                                                        <div>
                                                            <div className="text-xs font-bold text-gray-900 dark:text-white">
                                                                {label}
                                                            </div>
                                                            <div className="text-[11px] text-gray-500 dark:text-gray-400">
                                                                {meta.desc}
                                                            </div>
                                                        </div>
                                                    </div>
                                                    {active && (
                                                        <Check className="size-4 shrink-0 text-gray-800 dark:text-white" />
                                                    )}
                                                </button>
                                            );
                                        },
                                    )}
                                </div>
                            </div>

                            {/* Catatan dari Kandidat */}
                            <div className="mt-4">
                                <label className="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-200">
                                    Catatan dari Kandidat
                                </label>
                                <textarea
                                    rows={2}
                                    disabled={!canFullEdit}
                                    readOnly={!canFullEdit}
                                    value={form.keterangan_pemberkasan}
                                    onChange={(e) =>
                                        updateField(
                                            'keterangan_pemberkasan',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Keterangan tambahan dari kandidat..."
                                    className={`w-full rounded-lg border border-gray-200 px-3 py-2 text-sm placeholder:text-gray-400 focus:outline-none dark:border-white/10 ${
                                        canFullEdit
                                            ? 'bg-gray-50/70 text-gray-900 focus:border-primary-500 focus:bg-white focus:ring-2 focus:ring-primary-500/20 dark:bg-gray-800/70 dark:text-white'
                                            : 'cursor-not-allowed bg-gray-100 text-gray-600 dark:bg-gray-800/50 dark:text-gray-400'
                                    }`}
                                />
                            </div>

                            {/* Catatan HR */}
                            <div className="mt-4">
                                <label className="mb-1.5 block text-xs font-semibold text-gray-700 dark:text-gray-200">
                                    Catatan HR (termasuk info jadwal MCU jika ada)
                                </label>
                                <textarea
                                    rows={4}
                                    value={form.catatan_hr}
                                    onChange={(e) =>
                                        updateField('catatan_hr', e.target.value)
                                    }
                                    placeholder="Tulis catatan verifikasi atau jadwal MCU untuk kandidat..."
                                    className="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-none dark:border-white/10 dark:bg-gray-800 dark:text-white"
                                />

                                <div className="mt-2 flex flex-wrap gap-1.5">
                                    {QUICK_HR_TEMPLATES.map((tpl, idx) => (
                                        <button
                                            key={idx}
                                            type="button"
                                            onClick={() =>
                                                handleAppendTemplate(tpl)
                                            }
                                            className="cursor-pointer rounded-md border border-gray-200 bg-gray-50 px-2 py-1 text-[11px] font-medium text-gray-600 transition hover:border-primary-300 hover:bg-primary-50 hover:text-primary-700 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300 dark:hover:border-primary-500/40 dark:hover:bg-primary-500/15 dark:hover:text-primary-300"
                                        >
                                            + {tpl.slice(0, 32)}...
                                        </button>
                                    ))}
                                </div>
                            </div>

                            {/* Action Buttons */}
                            <div className="mt-5 flex flex-wrap items-center justify-end gap-2.5 border-t border-gray-100 pt-4 dark:border-white/10">
                                {endpoints.indexUrl && (
                                    <a
                                        href={endpoints.indexUrl}
                                        className="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                                    >
                                        Batal
                                    </a>
                                )}
                                <button
                                    type="button"
                                    disabled={saving}
                                    onClick={() => handleSave(true)}
                                    className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-primary-700 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-primary-500 dark:hover:bg-primary-600"
                                >
                                    {saving ? (
                                        <Loader2 className="size-3.5 animate-spin" />
                                    ) : (
                                        <Save className="size-3.5" />
                                    )}
                                    <span>Simpan</span>
                                </button>
                            </div>
                        </section>
                    </div>
                </div>
            </div>

            <DocPreviewModal
                doc={previewDoc}
                onClose={() => setPreviewDoc(null)}
                isZh={isZh}
            />
        </div>
    );
}
