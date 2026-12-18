import React, { useEffect } from 'react';
import { createPortal } from 'react-dom';
import { ExternalLink, Eye, X } from 'lucide-react';

export default function DocPreviewModal({ doc, onClose, isZh = false }) {
    useEffect(() => {
        if (!doc) return;
        const onKeyDown = (e) => {
            if (e.key === 'Escape') {
                e.stopPropagation();
                onClose();
            }
        };
        document.addEventListener('keydown', onKeyDown, true);
        return () => document.removeEventListener('keydown', onKeyDown, true);
    }, [doc, onClose]);

    if (!doc) return null;

    return createPortal(
        <div
            role="dialog"
            aria-modal="true"
            aria-label={doc.label}
            onClick={onClose}
            className="fixed inset-0 z-[9999] flex items-center justify-center bg-gray-950/60 p-4 backdrop-blur-xs"
        >
            <div
                onClick={(e) => e.stopPropagation()}
                className="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xl dark:border-white/10 dark:bg-gray-900"
            >
                <div className="flex items-center justify-between gap-3 border-b border-gray-200 px-5 py-3.5 dark:border-white/10">
                    <div className="flex min-w-0 items-center gap-2.5">
                        <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                            <Eye className="size-4" />
                        </span>
                        <div className="min-w-0">
                            <h3 className="truncate text-sm font-bold text-gray-900 dark:text-white">
                                {doc.label}
                            </h3>
                            <p className="text-[11px] text-gray-500 dark:text-gray-400">
                                {isZh ? '文件预览' : 'Pratinjau Dokumen'}
                            </p>
                        </div>
                    </div>
                    <div className="flex shrink-0 items-center gap-2">
                        <a
                            href={doc.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-primary-500 hover:text-primary-600 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200"
                        >
                            <span>
                                {isZh ? '新标签页打开' : 'Buka Tab Baru'}
                            </span>
                            <ExternalLink className="size-3.5" />
                        </a>
                        <button
                            type="button"
                            aria-label={isZh ? '关闭' : 'Tutup'}
                            onClick={onClose}
                            className="flex size-8 cursor-pointer items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-white/10"
                        >
                            <X className="size-4" />
                        </button>
                    </div>
                </div>
                <div className="flex-1 overflow-auto bg-gray-100/80 p-4 dark:bg-gray-950">
                    {doc.is_image ? (
                        <div className="flex min-h-[300px] items-center justify-center">
                            <img
                                src={doc.url}
                                alt={doc.label}
                                className="max-h-[72vh] w-auto rounded-lg border border-gray-200 bg-white object-contain shadow-sm dark:border-white/10"
                            />
                        </div>
                    ) : (
                        <iframe
                            src={doc.url}
                            title={doc.label}
                            className="h-[72vh] w-full rounded-lg border border-gray-200 bg-white dark:border-white/10"
                        />
                    )}
                </div>
            </div>
        </div>,
        document.body,
    );
}
