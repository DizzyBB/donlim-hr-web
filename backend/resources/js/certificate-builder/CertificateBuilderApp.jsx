import React, { useEffect, useRef, useState } from 'react';
import {
    AlignCenter,
    AlignLeft,
    AlignRight,
    ArrowLeft,
    Eye,
    EyeOff,
    ImagePlus,
    Loader2,
    Move,
    RotateCcw,
    Save,
    Sparkles,
} from 'lucide-react';

const COLOR_SWATCHES = [
    '#0F172A',
    '#FFFFFF',
    '#0547D4',
    '#B45309',
    '#15803D',
    '#DC2626',
    '#334155',
];

export default function CertificateBuilderApp({
    mode = 'create',
    initialTemplate = null,
    defaultLayout = [],
    endpoints = {},
    csrfToken = '',
}) {
    const [name, setName] = useState(initialTemplate?.name ?? '');
    const [description, setDescription] = useState(
        initialTemplate?.description ?? '',
    );
    const [orientation, setOrientation] = useState(
        initialTemplate?.orientation ?? 'landscape',
    );
    const [isActive, setIsActive] = useState(
        initialTemplate?.is_active ?? true,
    );
    const [fields, setFields] = useState(() =>
        Array.isArray(initialTemplate?.layout_config) &&
        initialTemplate.layout_config.length > 0
            ? initialTemplate.layout_config
            : defaultLayout,
    );
    const [selectedKey, setSelectedKey] = useState(
        fields[0]?.key ?? 'nama',
    );
    const [bgFile, setBgFile] = useState(null);
    const [bgPreviewUrl, setBgPreviewUrl] = useState(
        initialTemplate?.background_url ?? null,
    );
    const [showSample, setShowSample] = useState(true);
    const [saving, setSaving] = useState(false);
    const [errorMsg, setErrorMsg] = useState(null);

    const canvasRef = useRef(null);
    const draggingRef = useRef(null);

    const selectedField =
        fields.find((f) => f.key === selectedKey) ?? fields[0] ?? null;

    useEffect(() => {
        return () => {
            if (bgPreviewUrl && bgPreviewUrl.startsWith('blob:')) {
                URL.revokeObjectURL(bgPreviewUrl);
            }
        };
    }, [bgPreviewUrl]);

    const handleFileChange = (e) => {
        const file = e.target.files?.[0] ?? null;
        if (!file) return;
        if (bgPreviewUrl && bgPreviewUrl.startsWith('blob:')) {
            URL.revokeObjectURL(bgPreviewUrl);
        }
        setBgFile(file);
        setBgPreviewUrl(URL.createObjectURL(file));
        setErrorMsg(null);
    };

    const updateField = (key, patch) => {
        setFields((prev) =>
            prev.map((f) => (f.key === key ? { ...f, ...patch } : f)),
        );
    };

    const handlePointerDown = (e, key) => {
        e.preventDefault();
        e.stopPropagation();
        setSelectedKey(key);
        const canvas = canvasRef.current;
        if (!canvas) return;
        const rect = canvas.getBoundingClientRect();
        draggingRef.current = { key, rect };
    };

    useEffect(() => {
        const handleMove = (e) => {
            if (!draggingRef.current) return;
            const { key, rect } = draggingRef.current;
            const clientX =
                e.touches && e.touches[0] ? e.touches[0].clientX : e.clientX;
            const clientY =
                e.touches && e.touches[0] ? e.touches[0].clientY : e.clientY;
            const x = Math.round(
                Math.max(2, Math.min(98, ((clientX - rect.left) / rect.width) * 100)),
            );
            const y = Math.round(
                Math.max(3, Math.min(97, ((clientY - rect.top) / rect.height) * 100)),
            );
            updateField(key, { x, y });
        };

        const handleUp = () => {
            draggingRef.current = null;
        };

        window.addEventListener('mousemove', handleMove);
        window.addEventListener('mouseup', handleUp);
        window.addEventListener('touchmove', handleMove, { passive: false });
        window.addEventListener('touchend', handleUp);
        return () => {
            window.removeEventListener('mousemove', handleMove);
            window.removeEventListener('mouseup', handleUp);
            window.removeEventListener('touchmove', handleMove);
            window.removeEventListener('touchend', handleUp);
        };
    }, []);

    const handleResetLayout = () => {
        setFields(defaultLayout);
    };

    const handleSave = async (e) => {
        e.preventDefault();
        setErrorMsg(null);

        if (!name.trim()) {
            setErrorMsg('Nama template / tema wajib diisi.');
            return;
        }
        if (mode === 'create' && !bgFile) {
            setErrorMsg('Silakan unggah gambar template sertifikat terlebih dahulu.');
            return;
        }

        setSaving(true);
        try {
            const formData = new FormData();
            formData.append('name', name.trim());
            formData.append('description', description.trim());
            formData.append('orientation', orientation);
            formData.append('is_active', isActive ? '1' : '0');
            formData.append('layout_config', JSON.stringify(fields));
            if (bgFile) {
                formData.append('background', bgFile);
            }

            const targetUrl =
                mode === 'edit' ? endpoints.updateUrl : endpoints.storeUrl;

            const res = await fetch(targetUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: formData,
            });

            const json = await res.json();
            if (!res.ok) {
                const firstErr =
                    json?.errors &&
                    Object.values(json.errors).flat()[0];
                setErrorMsg(
                    firstErr ||
                        json?.message ||
                        'Gagal menyimpan template sertifikat.',
                );
                return;
            }

            window.location.href = json.redirect || endpoints.indexUrl;
        } catch (err) {
            setErrorMsg('Koneksi gagal saat menyimpan template.');
        } finally {
            setSaving(false);
        }
    };

    const isPortrait = orientation === 'portrait';

    return (
        <form onSubmit={handleSave} className="space-y-5">
            {/* Top Bar */}
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs dark:border-white/10 dark:bg-gray-900">
                <div className="flex items-center gap-3">
                    <a
                        href={endpoints.indexUrl}
                        className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5"
                    >
                        <ArrowLeft className="size-3.5" />
                        Kembali
                    </a>
                    <div>
                        <h2 className="text-base font-bold text-slate-900 dark:text-white">
                            {mode === 'edit'
                                ? 'Edit Template Sertifikat (Visual Editor)'
                                : 'Buat Template Sertifikat (Visual Editor)'}
                        </h2>
                        <p className="text-xs text-slate-500 dark:text-slate-400">
                            Unggah gambar desain tema apa saja, lalu geser posisi teks langsung di kanvas.
                        </p>
                    </div>
                </div>

                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onClick={() => setShowSample((v) => !v)}
                        className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:text-slate-200 dark:hover:bg-white/5"
                    >
                        <Sparkles className="size-3.5 text-blue-600" />
                        {showSample ? 'Mode: Contoh Data' : 'Mode: Label Field'}
                    </button>
                    <button
                        type="button"
                        onClick={handleResetLayout}
                        className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:text-slate-200 dark:hover:bg-white/5"
                    >
                        <RotateCcw className="size-3.5" />
                        Reset Posisi
                    </button>
                    <button
                        type="submit"
                        disabled={saving}
                        className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-blue-700 disabled:opacity-60"
                    >
                        {saving ? (
                            <Loader2 className="size-3.5 animate-spin" />
                        ) : (
                            <Save className="size-3.5" />
                        )}
                        Simpan Template
                    </button>
                </div>
            </div>

            {errorMsg && (
                <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700 dark:border-rose-800/50 dark:bg-rose-950/40 dark:text-rose-300">
                    {errorMsg}
                </div>
            )}

            {/* Metadata + Upload */}
            <div className="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs md:grid-cols-4 dark:border-white/10 dark:bg-gray-900">
                <div className="md:col-span-2">
                    <label className="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Nama Template / Tema *
                    </label>
                    <input
                        type="text"
                        value={name}
                        onChange={(e) => setName(e.target.value)}
                        placeholder="Misal: Tema K3 Merah / Tema Corporate Biru"
                        className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        required
                    />
                </div>
                <div>
                    <label className="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Orientasi Kertas A4
                    </label>
                    <select
                        value={orientation}
                        onChange={(e) => setOrientation(e.target.value)}
                        className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                    >
                        <option value="landscape">Landscape (Mendatar)</option>
                        <option value="portrait">Portrait (Tegak)</option>
                    </select>
                </div>
                <div>
                    <label className="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Gambar Background *
                    </label>
                    <label className="flex cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-blue-300 bg-blue-50/50 px-3 py-2 text-xs font-semibold text-blue-700 transition hover:bg-blue-50 dark:border-blue-500/40 dark:bg-blue-500/10 dark:text-blue-300">
                        <ImagePlus className="size-4" />
                        <span>
                            {bgFile
                                ? bgFile.name.slice(0, 22)
                                : bgPreviewUrl
                                  ? 'Ganti Gambar Tema'
                                  : 'Upload PNG / JPG'}
                        </span>
                        <input
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            onChange={handleFileChange}
                            className="sr-only"
                        />
                    </label>
                </div>
                <div className="md:col-span-3">
                    <label className="mb-1 block text-xs font-semibold text-slate-700 dark:text-slate-300">
                        Deskripsi / Catatan Tema (Opsional)
                    </label>
                    <input
                        type="text"
                        value={description}
                        onChange={(e) => setDescription(e.target.value)}
                        placeholder="Digunakan untuk sertifikat pelatihan keselamatan kerja K3..."
                        className="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                    />
                </div>
                <div className="flex items-end pb-1">
                    <label className="flex cursor-pointer items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300">
                        <input
                            type="checkbox"
                            checked={isActive}
                            onChange={(e) => setIsActive(e.target.checked)}
                            className="size-4 rounded border-slate-300 text-blue-600"
                        />
                        Template Aktif (Siap Dipilih)
                    </label>
                </div>
            </div>

            {/* Visual Editor Split: Canvas + Field Inspector */}
            <div className="grid gap-5 lg:grid-cols-12">
                {/* Interactive Canvas */}
                <div className="rounded-2xl border border-slate-200 bg-slate-100/80 p-4 lg:col-span-8 dark:border-white/10 dark:bg-gray-900/60">
                    <div className="mb-2.5 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                        <span className="inline-flex items-center gap-1.5 font-medium">
                            <Move className="size-3.5 text-blue-600" />
                            Klik & geser teks di atas kanvas untuk mengatur posisi
                        </span>
                        <span>A4 {isPortrait ? 'Portrait' : 'Landscape'}</span>
                    </div>

                    <div className="flex justify-center overflow-auto">
                        <div
                            ref={canvasRef}
                            style={{
                                aspectRatio: isPortrait
                                    ? '210 / 297'
                                    : '297 / 210',
                                width: isPortrait ? '420px' : '100%',
                                maxWidth: isPortrait ? '420px' : '780px',
                            }}
                            className="relative select-none overflow-hidden rounded-xl border border-slate-300 bg-white shadow-md"
                        >
                            {bgPreviewUrl ? (
                                <img
                                    src={bgPreviewUrl}
                                    alt="Preview Template"
                                    draggable={false}
                                    className="pointer-events-none absolute inset-0 h-full w-full object-fill"
                                />
                            ) : (
                                <div className="flex h-full w-full flex-col items-center justify-center border-2 border-dashed border-slate-300 bg-slate-50 text-center text-slate-400">
                                    <ImagePlus className="mb-2 size-8 opacity-60" />
                                    <p className="text-xs font-semibold">
                                        Belum ada gambar template
                                    </p>
                                    <p className="text-[11px]">
                                        Unggah gambar PNG / JPG di atas untuk melihat pratinjau
                                    </p>
                                </div>
                            )}

                            {fields
                                .filter((f) => f.enabled)
                                .map((field) => {
                                    const isSelected = field.key === selectedKey;
                                    const align = field.align || 'center';
                                    const x = field.x ?? 50;
                                    let leftCss = `${x}%`;
                                    let widthCss = `${100 - x}%`;
                                    if (align === 'center') {
                                        leftCss = `${x - 40}%`;
                                        widthCss = '80%';
                                    } else if (align === 'right') {
                                        leftCss = `${Math.max(0, x - 60)}%`;
                                        widthCss = '60%';
                                    }

                                    return (
                                        <div
                                            key={field.key}
                                            onMouseDown={(e) =>
                                                handlePointerDown(e, field.key)
                                            }
                                            onTouchStart={(e) =>
                                                handlePointerDown(e, field.key)
                                            }
                                            style={{
                                                left: leftCss,
                                                top: `${field.y}%`,
                                                width: widthCss,
                                                fontSize: `${Math.round((field.fontSize || 16) * 0.72)}px`,
                                                fontWeight:
                                                    field.fontWeight === 'bold'
                                                        ? 700
                                                        : field.fontWeight ===
                                                            'semibold'
                                                          ? 600
                                                          : 400,
                                                color: field.color || '#0F172A',
                                                textAlign: align,
                                                transform: 'translateY(-50%)',
                                            }}
                                            className={`absolute cursor-move rounded px-1 leading-tight transition-shadow ${
                                                isSelected
                                                    ? 'ring-2 ring-blue-500 ring-offset-1 bg-blue-500/10'
                                                    : 'hover:ring-1 hover:ring-blue-400/70'
                                            }`}
                                        >
                                            {showSample
                                                ? field.sample
                                                : `{{${field.key}}}`}
                                        </div>
                                    );
                                })}
                        </div>
                    </div>
                </div>

                {/* Right Inspector */}
                <div className="space-y-4 lg:col-span-4">
                    {/* Field List */}
                    <div className="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs dark:border-white/10 dark:bg-gray-900">
                        <h3 className="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Elemen Data Sertifikat
                        </h3>
                        <div className="space-y-1.5">
                            {fields.map((field) => {
                                const active = field.key === selectedKey;
                                return (
                                    <div
                                        key={field.key}
                                        onClick={() => setSelectedKey(field.key)}
                                        className={`flex cursor-pointer items-center justify-between rounded-xl border px-3 py-2 text-xs transition ${
                                            active
                                                ? 'border-blue-500 bg-blue-50/70 font-semibold text-blue-900 dark:border-blue-500 dark:bg-blue-500/15 dark:text-blue-200'
                                                : 'border-slate-200 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5'
                                        }`}
                                    >
                                        <span className="truncate">
                                            {field.label}
                                        </span>
                                        <button
                                            type="button"
                                            title={
                                                field.enabled
                                                    ? 'Sembunyikan'
                                                    : 'Tampilkan'
                                            }
                                            onClick={(e) => {
                                                e.stopPropagation();
                                                updateField(field.key, {
                                                    enabled: !field.enabled,
                                                });
                                            }}
                                            className={`rounded-lg p-1 ${
                                                field.enabled
                                                    ? 'text-emerald-600 hover:bg-emerald-50'
                                                    : 'text-slate-400 hover:bg-slate-100'
                                            }`}
                                        >
                                            {field.enabled ? (
                                                <Eye className="size-3.5" />
                                            ) : (
                                                <EyeOff className="size-3.5" />
                                            )}
                                        </button>
                                    </div>
                                );
                            })}
                        </div>
                    </div>

                    {/* Selected Field Controls */}
                    {selectedField && (
                        <div className="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs dark:border-white/10 dark:bg-gray-900">
                            <div className="flex items-center justify-between">
                                <h3 className="text-xs font-bold text-slate-900 dark:text-white">
                                    Atur: {selectedField.label}
                                </h3>
                                <span className="font-mono text-[11px] text-slate-400">
                                    {selectedField.x}% , {selectedField.y}%
                                </span>
                            </div>

                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="mb-1 block text-[11px] font-medium text-slate-500">
                                        Posisi X (%)
                                    </label>
                                    <input
                                        type="number"
                                        min="0"
                                        max="100"
                                        value={selectedField.x}
                                        onChange={(e) =>
                                            updateField(selectedField.key, {
                                                x: Number(e.target.value),
                                            })
                                        }
                                        className="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-medium text-slate-500">
                                        Posisi Y (%)
                                    </label>
                                    <input
                                        type="number"
                                        min="0"
                                        max="100"
                                        value={selectedField.y}
                                        onChange={(e) =>
                                            updateField(selectedField.key, {
                                                y: Number(e.target.value),
                                            })
                                        }
                                        className="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                    />
                                </div>
                            </div>

                            <div className="grid grid-cols-2 gap-3">
                                <div>
                                    <label className="mb-1 block text-[11px] font-medium text-slate-500">
                                        Ukuran Font (px)
                                    </label>
                                    <input
                                        type="number"
                                        min="8"
                                        max="72"
                                        value={selectedField.fontSize}
                                        onChange={(e) =>
                                            updateField(selectedField.key, {
                                                fontSize: Number(e.target.value),
                                            })
                                        }
                                        className="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-[11px] font-medium text-slate-500">
                                        Ketebalan
                                    </label>
                                    <select
                                        value={selectedField.fontWeight || 'normal'}
                                        onChange={(e) =>
                                            updateField(selectedField.key, {
                                                fontWeight: e.target.value,
                                            })
                                        }
                                        className="w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                    >
                                        <option value="normal">Normal</option>
                                        <option value="semibold">Semi Bold</option>
                                        <option value="bold">Bold</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label className="mb-1 block text-[11px] font-medium text-slate-500">
                                    Perataan Teks
                                </label>
                                <div className="grid grid-cols-3 gap-1.5">
                                    {[
                                        { val: 'left', Icon: AlignLeft },
                                        { val: 'center', Icon: AlignCenter },
                                        { val: 'right', Icon: AlignRight },
                                    ].map(({ val, Icon }) => (
                                        <button
                                            key={val}
                                            type="button"
                                            onClick={() =>
                                                updateField(selectedField.key, {
                                                    align: val,
                                                })
                                            }
                                            className={`flex cursor-pointer items-center justify-center rounded-lg border py-1.5 ${
                                                selectedField.align === val
                                                    ? 'border-blue-500 bg-blue-50 text-blue-600 dark:bg-blue-500/20'
                                                    : 'border-slate-200 text-slate-500 dark:border-white/10'
                                            }`}
                                        >
                                            <Icon className="size-3.5" />
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <div>
                                <label className="mb-1.5 block text-[11px] font-medium text-slate-500">
                                    Warna Teks
                                </label>
                                <div className="flex flex-wrap items-center gap-2">
                                    {COLOR_SWATCHES.map((hex) => (
                                        <button
                                            key={hex}
                                            type="button"
                                            onClick={() =>
                                                updateField(selectedField.key, {
                                                    color: hex,
                                                })
                                            }
                                            style={{ backgroundColor: hex }}
                                            className={`size-6 cursor-pointer rounded-full border ${
                                                selectedField.color === hex
                                                    ? 'ring-2 ring-blue-500 ring-offset-1'
                                                    : 'border-slate-300'
                                            }`}
                                        />
                                    ))}
                                    <input
                                        type="color"
                                        value={selectedField.color || '#0F172A'}
                                        onChange={(e) =>
                                            updateField(selectedField.key, {
                                                color: e.target.value,
                                            })
                                        }
                                        className="h-6 w-8 cursor-pointer rounded border border-slate-200 bg-transparent p-0"
                                    />
                                </div>
                            </div>
                        </div>
                    )}
                </div>
            </div>
        </form>
    );
}
