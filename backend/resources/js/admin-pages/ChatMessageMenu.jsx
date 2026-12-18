import React, { useEffect, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import {
    CheckSquare,
    ChevronDown,
    Copy,
    Forward,
    MessageCircle,
    Pin,
    Reply,
    Send,
    SmilePlus,
    Star,
    Trash2,
    X,
} from 'lucide-react';

export const QUICK_REACTIONS = ['👍', '❤️', '😂', '😮', '😢', '🙏'];

export function ChatMessageActionsDropdown({
    msg,
    isChannel,
    onReply,
    onReplyPrivately,
    onReact,
    onToggleStar,
    onTogglePin,
    onForward,
    onCopy,
    onChatWithSender,
    onDelete,
    onSelectMode,
}) {
    const [open, setOpen] = useState(false);
    const [showReactions, setShowReactions] = useState(false);
    const containerRef = useRef(null);

    useEffect(() => {
        if (!open) return undefined;
        const onDocClick = (e) => {
            if (containerRef.current && !containerRef.current.contains(e.target)) {
                setOpen(false);
                setShowReactions(false);
            }
        };
        document.addEventListener('mousedown', onDocClick);
        return () => document.removeEventListener('mousedown', onDocClick);
    }, [open]);

    const runAction = (fn) => {
        setOpen(false);
        setShowReactions(false);
        fn?.();
    };

    return (
        <div ref={containerRef} className="relative inline-flex">
            <button
                type="button"
                onClick={(e) => {
                    e.stopPropagation();
                    setOpen((v) => !v);
                    setShowReactions(false);
                }}
                aria-label="Menu pesan"
                className={`flex size-5 cursor-pointer items-center justify-center rounded-full transition ${
                    open
                        ? 'opacity-100'
                        : 'opacity-70 hover:opacity-100 sm:opacity-0 sm:group-hover:opacity-100'
                } ${
                    msg.is_mine
                        ? 'bg-white/20 text-white hover:bg-white/30'
                        : 'bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700'
                }`}
            >
                <ChevronDown className="size-3.5" />
            </button>

            {open && (
                <div
                    onClick={(e) => e.stopPropagation()}
                    className={`absolute top-6 z-40 w-56 overflow-hidden rounded-2xl border border-gray-200/80 bg-white/95 py-1.5 text-gray-800 shadow-xl backdrop-blur-md dark:border-white/15 dark:bg-gray-900/95 dark:text-gray-100 ${
                        msg.is_mine ? 'right-0' : 'left-0'
                    }`}
                >
                    <button
                        type="button"
                        onClick={() => runAction(() => onReply(msg))}
                        className="flex w-full cursor-pointer items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium hover:bg-gray-100 dark:hover:bg-white/10"
                    >
                        <Reply className="size-3.5 text-gray-500" />
                        <span>Balas</span>
                    </button>

                    {!msg.is_mine && isChannel && (
                        <button
                            type="button"
                            onClick={() => runAction(() => onReplyPrivately(msg))}
                            className="flex w-full cursor-pointer items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium hover:bg-gray-100 dark:hover:bg-white/10"
                        >
                            <MessageCircle className="size-3.5 text-gray-500" />
                            <span>Balas Secara Pribadi</span>
                        </button>
                    )}

                    <div>
                        <button
                            type="button"
                            onClick={() => setShowReactions((v) => !v)}
                            className="flex w-full cursor-pointer items-center justify-between px-3.5 py-2 text-left text-xs font-medium hover:bg-gray-100 dark:hover:bg-white/10"
                        >
                            <span className="flex items-center gap-2.5">
                                <SmilePlus className="size-3.5 text-gray-500" />
                                <span>Beri Reaksi</span>
                            </span>
                            <ChevronDown
                                className={`size-3 text-gray-400 transition ${showReactions ? 'rotate-180' : ''}`}
                            />
                        </button>
                        {showReactions && (
                            <div className="flex items-center justify-between gap-1 border-y border-gray-100 bg-gray-50 px-2.5 py-1.5 dark:border-white/10 dark:bg-white/5">
                                {QUICK_REACTIONS.map((emoji) => (
                                    <button
                                        key={emoji}
                                        type="button"
                                        onClick={() => runAction(() => onReact(msg, emoji))}
                                        className="cursor-pointer rounded-lg p-1 text-base transition hover:scale-125 hover:bg-white dark:hover:bg-gray-800"
                                    >
                                        {emoji}
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>

                    <button
                        type="button"
                        onClick={() => runAction(() => onToggleStar(msg))}
                        className="flex w-full cursor-pointer items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium hover:bg-gray-100 dark:hover:bg-white/10"
                    >
                        <Star
                            className={`size-3.5 ${
                                msg.is_starred ? 'fill-amber-400 text-amber-400' : 'text-gray-500'
                            }`}
                        />
                        <span>{msg.is_starred ? 'Hapus bintang' : 'Beri bintang'}</span>
                    </button>

                    <button
                        type="button"
                        onClick={() => runAction(() => onTogglePin(msg))}
                        className="flex w-full cursor-pointer items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium hover:bg-gray-100 dark:hover:bg-white/10"
                    >
                        <Pin className={`size-3.5 ${msg.is_pinned ? 'text-blue-600' : 'text-gray-500'}`} />
                        <span>{msg.is_pinned ? 'Lepas sematan' : 'Sematkan'}</span>
                    </button>

                    <button
                        type="button"
                        onClick={() => runAction(() => onForward(msg))}
                        className="flex w-full cursor-pointer items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium hover:bg-gray-100 dark:hover:bg-white/10"
                    >
                        <Forward className="size-3.5 text-gray-500" />
                        <span>Teruskan</span>
                    </button>

                    <button
                        type="button"
                        onClick={() => runAction(() => onCopy(msg))}
                        className="flex w-full cursor-pointer items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium hover:bg-gray-100 dark:hover:bg-white/10"
                    >
                        <Copy className="size-3.5 text-gray-500" />
                        <span>Salin</span>
                    </button>

                    {!msg.is_mine && isChannel && (
                        <>
                            <div className="my-1 border-t border-gray-100 dark:border-white/10" />
                            <button
                                type="button"
                                onClick={() => runAction(() => onChatWithSender(msg))}
                                className="flex w-full cursor-pointer items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium hover:bg-gray-100 dark:hover:bg-white/10"
                            >
                                <MessageCircle className="size-3.5 text-blue-600" />
                                <span className="truncate">Chat dengan {msg.sender_name}</span>
                            </button>
                        </>
                    )}

                    {msg.can_delete && (
                        <>
                            <div className="my-1 border-t border-gray-100 dark:border-white/10" />
                            <button
                                type="button"
                                onClick={() => runAction(() => onDelete(msg))}
                                className="flex w-full cursor-pointer items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"
                            >
                                <Trash2 className="size-3.5" />
                                <span>Hapus</span>
                            </button>
                        </>
                    )}

                    <div className="my-1 border-t border-gray-100 dark:border-white/10" />
                    <button
                        type="button"
                        onClick={() => runAction(() => onSelectMode(msg))}
                        className="flex w-full cursor-pointer items-center gap-2.5 px-3.5 py-2 text-left text-xs font-medium hover:bg-gray-100 dark:hover:bg-white/10"
                    >
                        <CheckSquare className="size-3.5 text-gray-500" />
                        <span>Pilih pesan</span>
                    </button>
                </div>
            )}
        </div>
    );
}

export function ChatForwardModal({ open, rooms, count = 1, onClose, onConfirm, submitting = false }) {
    const [selectedRoomIds, setSelectedRoomIds] = useState([]);

    useEffect(() => {
        if (!open) setSelectedRoomIds([]);
    }, [open]);

    if (!open) return null;

    const toggleRoom = (id) => {
        setSelectedRoomIds((prev) => (prev.includes(id) ? prev.filter((r) => r !== id) : [...prev, id]));
    };

    return createPortal(
        <div
            onClick={onClose}
            className="fixed inset-0 z-[9998] flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
        >
            <div
                onClick={(e) => e.stopPropagation()}
                className="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-5 shadow-2xl dark:border-white/10 dark:bg-gray-900"
            >
                <div className="mb-3 flex items-center justify-between">
                    <h4 className="text-sm font-bold text-gray-900 dark:text-white">
                        Teruskan {count > 1 ? `${count} Pesan` : 'Pesan'} ke...
                    </h4>
                    <button type="button" onClick={onClose} className="cursor-pointer text-gray-400">
                        <X className="size-4" />
                    </button>
                </div>

                <div className="max-h-72 space-y-1.5 overflow-y-auto">
                    {rooms.length === 0 ? (
                        <p className="py-6 text-center text-xs text-gray-500">Belum ada ruang chat tujuan.</p>
                    ) : (
                        rooms.map((r) => {
                            const checked = selectedRoomIds.includes(r.id);
                            return (
                                <label
                                    key={r.id}
                                    className={`flex cursor-pointer items-center justify-between rounded-xl border px-3 py-2 text-xs transition ${
                                        checked
                                            ? 'border-blue-500 bg-blue-50 text-blue-700 dark:border-blue-500/50 dark:bg-blue-500/15 dark:text-blue-300'
                                            : 'border-gray-200 hover:bg-gray-50 dark:border-white/10 dark:hover:bg-white/5'
                                    }`}
                                >
                                    <span className="font-semibold">
                                        {r.type === 'channel' ? `#${r.name}` : r.name}
                                    </span>
                                    <input
                                        type="checkbox"
                                        checked={checked}
                                        onChange={() => toggleRoom(r.id)}
                                        className="rounded border-gray-300 text-blue-600"
                                    />
                                </label>
                            );
                        })
                    )}
                </div>

                <div className="mt-4 flex justify-end gap-2">
                    <button
                        type="button"
                        onClick={onClose}
                        className="cursor-pointer rounded-xl border border-gray-200 px-3.5 py-2 text-xs font-semibold text-gray-700 dark:border-white/10 dark:text-gray-300"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        disabled={submitting || selectedRoomIds.length === 0}
                        onClick={() => onConfirm(selectedRoomIds)}
                        className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                    >
                        <Send className="size-3.5" />
                        <span>Teruskan</span>
                    </button>
                </div>
            </div>
        </div>,
        document.body
    );
}
