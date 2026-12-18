import React, { useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
import { Download, FileSpreadsheet, FileText, Image as ImageIcon, Loader2, X } from 'lucide-react';

export default function ChatAttachmentModal({ attachment, onClose }) {
    const [sheetData, setSheetData] = useState(null);
    const [loadingSheet, setLoadingSheet] = useState(false);

    const ext = (attachment?.ext || attachment?.name?.split('.').pop() || '').toLowerCase();
    const isImage = Boolean(attachment?.isImage || ['jpg', 'jpeg', 'png', 'webp', 'gif'].includes(ext));
    const isPdf = ext === 'pdf' || attachment?.mime === 'application/pdf';
    const isSpreadsheet = ['xlsx', 'xls', 'csv'].includes(ext);

    useEffect(() => {
        if (!attachment) return;
        const onKeyDown = (e) => {
            if (e.key === 'Escape') {
                e.stopPropagation();
                onClose();
            }
        };
        document.addEventListener('keydown', onKeyDown, true);
        return () => document.removeEventListener('keydown', onKeyDown, true);
    }, [attachment, onClose]);

    useEffect(() => {
        setSheetData(null);
        if (!attachment || !isSpreadsheet || !attachment.previewUrl) return;

        let cancelled = false;
        setLoadingSheet(true);
        fetch(attachment.previewUrl, { headers: { Accept: 'application/json' } })
            .then((res) => (res.ok ? res.json() : null))
            .then((data) => {
                if (!cancelled) setSheetData(data);
            })
            .catch(() => {
                if (!cancelled) setSheetData(null);
            })
            .finally(() => {
                if (!cancelled) setLoadingSheet(false);
            });

        return () => {
            cancelled = true;
        };
    }, [attachment, isSpreadsheet]);

    if (!attachment) return null;

    const downloadHref = attachment.downloadUrl
        ? `${attachment.downloadUrl}${attachment.downloadUrl.includes('?') ? '&' : '?'}download=1`
        : attachment.url;

    return createPortal(
        <div
            role="dialog"
            aria-modal="true"
            aria-label={attachment.name || 'Pratinjau File'}
            onClick={onClose}
            className="fixed inset-0 z-[9999] flex flex-col bg-gray-950/90 backdrop-blur-xs"
        >
            {/* Header ala WhatsApp Viewer */}
            <div
                onClick={(e) => e.stopPropagation()}
                className="flex items-center justify-between gap-3 border-b border-white/10 bg-gray-900/95 px-4 py-3 text-white"
            >
                <div className="flex min-w-0 items-center gap-3">
                    <span className="flex size-9 shrink-0 items-center justify-center rounded-lg bg-white/10 text-blue-300">
                        {isImage ? (
                            <ImageIcon className="size-4" />
                        ) : isSpreadsheet ? (
                            <FileSpreadsheet className="size-4 text-emerald-400" />
                        ) : (
                            <FileText className="size-4" />
                        )}
                    </span>
                    <div className="min-w-0">
                        <p className="truncate text-sm font-semibold text-white">
                            {attachment.name || 'Lampiran'}
                        </p>
                        <p className="text-[11px] text-gray-400">
                            {isImage
                                ? 'Pratinjau Gambar'
                                : isPdf
                                ? 'Pratinjau PDF'
                                : isSpreadsheet
                                ? `Pratinjau Spreadsheet${sheetData?.sheet ? ` · Sheet: ${sheetData.sheet}` : ''}`
                                : 'Pratinjau Dokumen'}
                        </p>
                    </div>
                </div>

                <div className="flex shrink-0 items-center gap-2">
                    {downloadHref && (
                        <a
                            href={downloadHref}
                            download={attachment.name || true}
                            className="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-blue-700"
                        >
                            <Download className="size-3.5" />
                            <span>Unduh</span>
                        </a>
                    )}
                    <button
                        type="button"
                        onClick={onClose}
                        aria-label="Tutup pratinjau"
                        className="flex size-8 cursor-pointer items-center justify-center rounded-lg bg-white/10 text-gray-200 transition hover:bg-white/20"
                    >
                        <X className="size-4" />
                    </button>
                </div>
            </div>

            {/* Content Area */}
            <div
                onClick={onClose}
                className="flex flex-1 items-center justify-center overflow-auto p-4 sm:p-6"
            >
                <div
                    onClick={(e) => e.stopPropagation()}
                    className="flex max-h-full w-full max-w-5xl items-center justify-center"
                >
                    {isImage ? (
                        <img
                            src={attachment.url}
                            alt={attachment.name || 'Lampiran'}
                            className="max-h-[82vh] max-w-full rounded-xl object-contain shadow-2xl"
                        />
                    ) : isPdf ? (
                        <iframe
                            src={attachment.url}
                            title={attachment.name || 'Pratinjau PDF'}
                            className="h-[82vh] w-full rounded-xl border border-white/10 bg-white shadow-2xl"
                        />
                    ) : isSpreadsheet ? (
                        <div className="flex max-h-[82vh] w-full flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xl dark:border-white/10 dark:bg-gray-900">
                            {loadingSheet ? (
                                <div className="flex items-center justify-center gap-2 py-20 text-sm text-gray-500">
                                    <Loader2 className="size-5 animate-spin text-blue-600" />
                                    <span>Memuat pratinjau Excel...</span>
                                </div>
                            ) : sheetData?.type === 'spreadsheet' && Array.isArray(sheetData.rows) ? (
                                <>
                                    <div className="flex items-center justify-between border-b border-gray-200 bg-emerald-50/70 px-4 py-2 text-xs text-emerald-800 dark:border-white/10 dark:bg-emerald-500/10 dark:text-emerald-300">
                                        <span className="font-semibold">
                                            Sheet: {sheetData.sheet || 'Sheet1'}
                                        </span>
                                        <span>
                                            Menampilkan {sheetData.rows.length} dari {sheetData.total_rows} baris
                                        </span>
                                    </div>
                                    <div className="flex-1 overflow-auto">
                                        <table className="min-w-full border-collapse text-left text-xs">
                                            <tbody>
                                                {sheetData.rows.map((row, rIdx) => (
                                                    <tr
                                                        key={rIdx}
                                                        className={
                                                            rIdx === 0
                                                                ? 'sticky top-0 bg-gray-100 font-bold text-gray-900 dark:bg-gray-800 dark:text-white'
                                                                : 'border-t border-gray-100 text-gray-700 hover:bg-gray-50 dark:border-white/5 dark:text-gray-200 dark:hover:bg-white/5'
                                                        }
                                                    >
                                                        <td className="border-r border-gray-200 bg-gray-50 px-2.5 py-1.5 text-center text-[10px] font-semibold text-gray-400 dark:border-white/10 dark:bg-gray-800/60">
                                                            {rIdx + 1}
                                                        </td>
                                                        {row.map((cell, cIdx) => (
                                                            <td
                                                                key={cIdx}
                                                                className="max-w-[220px] truncate border-r border-gray-100 px-3 py-1.5 dark:border-white/5"
                                                                title={cell}
                                                            >
                                                                {cell}
                                                            </td>
                                                        ))}
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                </>
                            ) : (
                                <div className="flex flex-col items-center justify-center gap-3 py-16 text-center">
                                    <FileSpreadsheet className="size-12 text-emerald-500" />
                                    <p className="text-sm font-semibold text-gray-800 dark:text-gray-100">
                                        {attachment.name}
                                    </p>
                                    <p className="text-xs text-gray-500 dark:text-gray-400">
                                        Pratinjau langsung belum tersedia untuk file ini sebelum dikirim.
                                    </p>
                                    {downloadHref && (
                                        <a
                                            href={downloadHref}
                                            download={attachment.name || true}
                                            className="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700"
                                        >
                                            <Download className="size-3.5" />
                                            Unduh File
                                        </a>
                                    )}
                                </div>
                            )}
                        </div>
                    ) : (
                        <div className="flex w-full max-w-md flex-col items-center justify-center gap-3 rounded-2xl border border-gray-200 bg-white p-8 text-center shadow-2xl dark:border-white/10 dark:bg-gray-900">
                            <FileText className="size-12 text-blue-500" />
                            <p className="break-all text-sm font-bold text-gray-900 dark:text-white">
                                {attachment.name}
                            </p>
                            <p className="text-xs text-gray-500 dark:text-gray-400">
                                Klik tombol di bawah untuk mengunduh dokumen ini.
                            </p>
                            {downloadHref && (
                                <a
                                    href={downloadHref}
                                    download={attachment.name || true}
                                    className="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700"
                                >
                                    <Download className="size-3.5" />
                                    Unduh Dokumen
                                </a>
                            )}
                        </div>
                    )}
                </div>
            </div>
        </div>,
        document.body
    );
}
