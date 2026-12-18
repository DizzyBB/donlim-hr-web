import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
    ExternalLink,
    FileText,
    Hash,
    Link2,
    Loader2,
    MessageSquare,
    Paperclip,
    Pin,
    Plus,
    Search,
    Send,
    Star,
    Trash2,
    UserPlus,
    Users,
    Webhook,
    X,
} from 'lucide-react';
import ChatAttachmentModal from './ChatAttachmentModal';
import ChatMessageBody from './ChatMessageBody';
import { ChatForwardModal, ChatMessageActionsDropdown } from './ChatMessageMenu';
import { mergePolledMessages, useChatMessageActions } from './useChatMessageActions';

function getInitials(name) {
    const parts = (name || 'A').trim().split(/\s+/).filter(Boolean);
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase();
}

export default function AdminChatApp({ csrfToken, endpoints }) {
    const [loading, setLoading] = useState(true);
    const [me, setMe] = useState(null);
    const [canCreateChannel, setCanCreateChannel] = useState(false);
    const [rooms, setRooms] = useState([]);
    const [activeRoomId, setActiveRoomId] = useState(null);
    const [messages, setMessages] = useState([]);
    const [peers, setPeers] = useState([]);
    const [references, setReferences] = useState([]);
    const [roomSearch, setRoomSearch] = useState('');

    // Composer state
    const [body, setBody] = useState('');
    const [attachments, setAttachments] = useState([]); // [{ id, file, previewUrl }]
    const [selectedRef, setSelectedRef] = useState(null);
    const [showRefPicker, setShowRefPicker] = useState(false);
    const [forwardFeishu, setForwardFeishu] = useState(false);
    const [sending, setSending] = useState(false);
    const [errorMsg, setErrorMsg] = useState(null);

    // Modals
    const [showDmModal, setShowDmModal] = useState(false);
    const [dmNik, setDmNik] = useState('');
    const [dmError, setDmError] = useState('');
    const [showChannelModal, setShowChannelModal] = useState(false);
    const [newChannelName, setNewChannelName] = useState('');
    const [newChannelDesc, setNewChannelDesc] = useState('');
    const [creating, setCreating] = useState(false);
    const [previewFile, setPreviewFile] = useState(null);
    const [toastMsg, setToastMsg] = useState('');

    const showToast = useCallback((msg) => {
        setToastMsg(msg);
        setTimeout(() => setToastMsg(''), 2500);
    }, []);

    const {
        replyTo,
        setReplyTo,
        forwardTargets,
        setForwardTargets,
        forwarding,
        selectMode,
        setSelectMode,
        selectedIds,
        setSelectedIds,
        handleReply,
        handleReact,
        handleToggleStar,
        handleTogglePin,
        handleCopy,
        handleDelete,
        handleReplyPrivately,
        handleConfirmForward,
        enterSelectMode,
        toggleSelectId,
        handleBulkCopy,
        handleBulkDelete,
    } = useChatMessageActions({
        csrfToken,
        setMessages,
        setRooms,
        setActiveRoomId,
        onToast: showToast,
    });

    const pinnedMessages = useMemo(() => messages.filter((m) => m.is_pinned), [messages]);

    const handleFilesSelected = useCallback(
        (fileList) => {
            const incoming = Array.from(fileList || []);
            if (incoming.length === 0) return;
            setAttachments((prev) => {
                const remaining = Math.max(0, 10 - prev.length);
                if (incoming.length > remaining) {
                    showToast('Maksimal 10 file per pengiriman.');
                }
                const next = incoming.slice(0, remaining).map((file, i) => ({
                    id: `${Date.now()}-${i}-${file.name}`,
                    file,
                    previewUrl: file.type?.startsWith('image/') ? URL.createObjectURL(file) : null,
                }));
                return [...prev, ...next];
            });
        },
        [showToast]
    );

    const removeAttachment = useCallback((id) => {
        setAttachments((prev) => {
            const target = prev.find((item) => item.id === id);
            if (target?.previewUrl) URL.revokeObjectURL(target.previewUrl);
            return prev.filter((item) => item.id !== id);
        });
    }, []);

    const clearAttachments = useCallback(() => {
        setAttachments((prev) => {
            prev.forEach((item) => item.previewUrl && URL.revokeObjectURL(item.previewUrl));
            return [];
        });
        if (fileInputRef.current) fileInputRef.current.value = '';
    }, []);

    const messagesEndRef = useRef(null);
    const fileInputRef = useRef(null);
    const lastMessageIdRef = useRef(0);

    const scrollToBottom = useCallback(() => {
        setTimeout(() => {
            messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
        }, 50);
    }, []);

    const loadBootstrap = useCallback(async (targetRoomId = null) => {
        try {
            const url = targetRoomId
                ? `${endpoints.bootstrap}?room_id=${targetRoomId}`
                : endpoints.bootstrap;
            const res = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error('Gagal memuat data chat.');
            const data = await res.json();
            setMe(data.me);
            setCanCreateChannel(Boolean(data.canCreateChannel));
            setRooms(data.rooms || []);
            setActiveRoomId(data.activeRoomId || null);
            const msgs = data.messages || [];
            setMessages(msgs);
            lastMessageIdRef.current = msgs.length > 0 ? msgs[msgs.length - 1].id : 0;
            setPeers(data.peers || []);
            setReferences(data.references || []);
            scrollToBottom();
        } catch (err) {
            setErrorMsg(err.message);
        } finally {
            setLoading(false);
        }
    }, [endpoints.bootstrap, scrollToBottom]);

    useEffect(() => {
        loadBootstrap();
    }, [loadBootstrap]);

    const pollRoom = useCallback(async () => {
        if (!activeRoomId || document.hidden) return;
        try {
            const afterId = lastMessageIdRef.current || 0;
            const res = await fetch(
                `${endpoints.messagesBase}/${activeRoomId}/messages?after_id=${afterId}`,
                {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                },
            );
            if (!res.ok) return;
            const data = await res.json();
            if (Array.isArray(data.rooms)) {
                setRooms(data.rooms);
            }
            let addedNew = false;
            setMessages((prev) => {
                const { next, changed, hasNewMessages } = mergePolledMessages(prev, data);
                if (!changed) return prev;
                if (next.length > 0) {
                    lastMessageIdRef.current = next[next.length - 1].id;
                }
                addedNew = hasNewMessages;
                return next;
            });
            if (addedNew) {
                scrollToBottom();
            }
        } catch {
            // Abaikan error polling sementara
        }
    }, [activeRoomId, endpoints.messagesBase, scrollToBottom]);

    // Smart cPanel-friendly polling: 5s interval, only when tab is visible
    useEffect(() => {
        if (!activeRoomId) return;
        const timer = setInterval(pollRoom, 5000);
        const onVisibility = () => {
            if (!document.hidden) {
                pollRoom();
            }
        };
        document.addEventListener('visibilitychange', onVisibility);
        return () => {
            clearInterval(timer);
            document.removeEventListener('visibilitychange', onVisibility);
        };
    }, [activeRoomId, pollRoom]);

    const handleSelectRoom = async (roomId) => {
        if (roomId === activeRoomId) return;
        setActiveRoomId(roomId);
        setMessages([]);
        lastMessageIdRef.current = 0;
        setErrorMsg(null);
        try {
            const res = await fetch(`${endpoints.messagesBase}/${roomId}/messages`, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const data = await res.json();
            const msgs = data.messages || [];
            setMessages(msgs);
            lastMessageIdRef.current = msgs.length > 0 ? msgs[msgs.length - 1].id : 0;
            if (Array.isArray(data.rooms)) setRooms(data.rooms);
            scrollToBottom();
        } catch {
            // ignore
        }
    };

    const handleSend = async (e) => {
        e?.preventDefault();
        if (!activeRoomId || sending) return;
        if (!body.trim() && attachments.length === 0 && !selectedRef) return;

        setSending(true);
        setErrorMsg(null);
        try {
            const fd = new FormData();
            if (body.trim()) fd.append('body', body.trim());
            attachments.forEach((item) => fd.append('attachments[]', item.file));
            if (selectedRef) {
                fd.append('ref_type', selectedRef.type);
                fd.append('ref_id', String(selectedRef.id));
                fd.append('ref_label', selectedRef.label);
            }
            if (replyTo) fd.append('reply_to_id', String(replyTo.id));
            if (forwardFeishu) fd.append('forward_feishu', '1');

            const res = await fetch(`${endpoints.messagesBase}/${activeRoomId}/messages`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
                body: fd,
            });
            const data = await res.json();
            if (!res.ok) {
                throw new Error(data.message || 'Gagal mengirim pesan.');
            }
            const createdList = Array.isArray(data.messages)
                ? data.messages
                : data.message
                ? [data.message]
                : [];
            if (createdList.length > 0) {
                setMessages((prev) => {
                    const seen = new Set(prev.map((m) => m.id));
                    const fresh = createdList.filter((m) => !seen.has(m.id));
                    if (fresh.length > 0) {
                        lastMessageIdRef.current = fresh[fresh.length - 1].id;
                        return [...prev, ...fresh];
                    }
                    return prev;
                });
            }
            setBody('');
            clearAttachments();
            setSelectedRef(null);
            setReplyTo(null);
            setForwardFeishu(false);
            scrollToBottom();
        } catch (err) {
            setErrorMsg(err.message);
        } finally {
            setSending(false);
        }
    };

    const handleStartDm = async (e) => {
        e.preventDefault();
        if (!dmNik.trim()) return;
        setCreating(true);
        setDmError('');
        try {
            const res = await fetch(endpoints.startDm, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ nik: dmNik.trim() }),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Gagal memulai DM.');
            setRooms(data.rooms || []);
            setActiveRoomId(data.roomId);
            const msgs = data.messages || [];
            setMessages(msgs);
            lastMessageIdRef.current = msgs.length > 0 ? msgs[msgs.length - 1].id : 0;
            setDmNik('');
            setShowDmModal(false);
            scrollToBottom();
        } catch (err) {
            setDmError(err.message);
        } finally {
            setCreating(false);
        }
    };

    const handleCreateChannel = async (e) => {
        e.preventDefault();
        if (!newChannelName.trim() || creating) return;
        setCreating(true);
        try {
            const res = await fetch(endpoints.createChannel, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    name: newChannelName.trim(),
                    description: newChannelDesc.trim(),
                }),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Gagal membuat channel.');
            setRooms(data.rooms || []);
            setActiveRoomId(data.roomId);
            setMessages([]);
            lastMessageIdRef.current = 0;
            setNewChannelName('');
            setNewChannelDesc('');
            setShowChannelModal(false);
        } catch (err) {
            setErrorMsg(err.message);
        } finally {
            setCreating(false);
        }
    };

    const activeRoom = useMemo(
        () => rooms.find((r) => r.id === activeRoomId) || null,
        [rooms, activeRoomId],
    );

    const filteredChannels = useMemo(() => {
        const term = roomSearch.trim().toLowerCase();
        return rooms.filter(
            (r) =>
                r.type === 'channel' &&
                (!term || r.name.toLowerCase().includes(term)),
        );
    }, [rooms, roomSearch]);

    const filteredDms = useMemo(() => {
        const term = roomSearch.trim().toLowerCase();
        return rooms.filter(
            (r) =>
                r.type === 'dm' &&
                (!term || r.name.toLowerCase().includes(term)),
        );
    }, [rooms, roomSearch]);

    if (loading) {
        return (
            <div className="flex h-[540px] items-center justify-center rounded-xl border border-gray-200 bg-white dark:border-white/10 dark:bg-gray-900">
                <div className="flex items-center gap-2 text-sm text-gray-500">
                    <Loader2 className="size-4 animate-spin" />
                    <span>Memuat ruang obrolan...</span>
                </div>
            </div>
        );
    }

    return (
        <div className="flex h-[calc(100vh-12rem)] min-h-[560px] flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs md:flex-row dark:border-white/10 dark:bg-gray-900">
            {/* Left Sidebar: Channels & Direct Messages */}
            <aside className="flex w-full shrink-0 flex-col border-b border-gray-200 bg-gray-50/70 md:w-80 md:border-r md:border-b-0 dark:border-white/10 dark:bg-gray-950/40">
                <div className="border-b border-gray-200 p-3.5 dark:border-white/10">
                    <div className="relative">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-gray-400" />
                        <input
                            type="text"
                            value={roomSearch}
                            onChange={(e) => setRoomSearch(e.target.value)}
                            placeholder="Cari channel atau admin..."
                            className="w-full rounded-lg border border-gray-300 bg-white py-2 pr-3 pl-9 text-xs text-gray-900 placeholder:text-gray-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-none dark:border-white/15 dark:bg-gray-900 dark:text-white"
                        />
                    </div>
                </div>

                <div className="flex-1 space-y-4 overflow-y-auto p-3">
                    {/* Channels */}
                    <div>
                        <div className="mb-1.5 flex items-center justify-between px-2">
                            <span className="text-[11px] font-bold tracking-wider text-gray-500 uppercase dark:text-gray-400">
                                Channel Tim HR
                            </span>
                            {canCreateChannel && (
                                <button
                                    type="button"
                                    onClick={() => setShowChannelModal(true)}
                                    title="Buat channel baru"
                                    className="flex size-6 cursor-pointer items-center justify-center rounded-md text-gray-500 hover:bg-gray-200/70 hover:text-primary-600 dark:hover:bg-white/10"
                                >
                                    <Plus className="size-3.5" />
                                </button>
                            )}
                        </div>
                        <div className="space-y-1">
                            {filteredChannels.map((room) => {
                                const active = room.id === activeRoomId;
                                return (
                                    <button
                                        key={room.id}
                                        type="button"
                                        onClick={() => handleSelectRoom(room.id)}
                                        className={`flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left transition ${
                                            active
                                                ? 'bg-primary-600 text-white shadow-2xs'
                                                : 'text-gray-700 hover:bg-gray-200/60 dark:text-gray-200 dark:hover:bg-white/5'
                                        }`}
                                    >
                                        <div className="flex min-w-0 items-center gap-2">
                                            <Hash className={`size-4 shrink-0 ${active ? 'text-white/90' : 'text-gray-400'}`} />
                                            <div className="min-w-0">
                                                <p className="truncate text-xs font-semibold">
                                                    {room.name}
                                                </p>
                                                {room.last_message && (
                                                    <p className={`truncate text-[11px] ${active ? 'text-white/80' : 'text-gray-500 dark:text-gray-400'}`}>
                                                        {room.last_message}
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                        {room.unread_count > 0 && !active && (
                                            <span className="shrink-0 rounded-full bg-primary-600 px-1.5 py-0.5 text-[10px] font-bold text-white">
                                                {room.unread_count}
                                            </span>
                                        )}
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    {/* Direct Messages */}
                    <div>
                        <div className="mb-1.5 flex items-center justify-between px-2">
                            <span className="text-[11px] font-bold tracking-wider text-gray-500 uppercase dark:text-gray-400">
                                Pesan Langsung (DM)
                            </span>
                            <button
                                type="button"
                                onClick={() => setShowDmModal(true)}
                                title="Mulai chat pribadi"
                                className="flex size-6 cursor-pointer items-center justify-center rounded-md text-gray-500 hover:bg-gray-200/70 hover:text-primary-600 dark:hover:bg-white/10"
                            >
                                <UserPlus className="size-3.5" />
                            </button>
                        </div>
                        {filteredDms.length === 0 ? (
                            <button
                                type="button"
                                onClick={() => setShowDmModal(true)}
                                className="flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-dashed border-gray-300 px-3 py-2.5 text-xs font-medium text-gray-500 hover:border-primary-400 hover:text-primary-600 dark:border-white/10 dark:text-gray-400"
                            >
                                <UserPlus className="size-3.5" />
                                Mulai DM dengan Admin
                            </button>
                        ) : (
                            <div className="space-y-1">
                                {filteredDms.map((room) => {
                                    const active = room.id === activeRoomId;
                                    return (
                                        <button
                                            key={room.id}
                                            type="button"
                                            onClick={() => handleSelectRoom(room.id)}
                                            className={`flex w-full cursor-pointer items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left transition ${
                                                active
                                                    ? 'bg-primary-600 text-white shadow-2xs'
                                                    : 'text-gray-700 hover:bg-gray-200/60 dark:text-gray-200 dark:hover:bg-white/5'
                                            }`}
                                        >
                                            <div className="flex min-w-0 items-center gap-2">
                                                <span
                                                    className={`flex size-7 shrink-0 items-center justify-center rounded-full text-[11px] font-bold ${
                                                        active
                                                            ? 'bg-white/20 text-white'
                                                            : 'bg-primary-50 text-primary-700 dark:bg-primary-500/20 dark:text-primary-300'
                                                    }`}
                                                >
                                                    {getInitials(room.name)}
                                                </span>
                                                <div className="min-w-0">
                                                    <p className="truncate text-xs font-semibold">
                                                        {room.name}
                                                    </p>
                                                    {room.last_message && (
                                                        <p className={`truncate text-[11px] ${active ? 'text-white/80' : 'text-gray-500 dark:text-gray-400'}`}>
                                                            {room.last_message}
                                                        </p>
                                                    )}
                                                </div>
                                            </div>
                                            {room.unread_count > 0 && !active && (
                                                <span className="shrink-0 rounded-full bg-primary-600 px-1.5 py-0.5 text-[10px] font-bold text-white">
                                                    {room.unread_count}
                                                </span>
                                            )}
                                        </button>
                                    );
                                })}
                            </div>
                        )}
                    </div>
                </div>
            </aside>

            {/* Right Main Chat Area */}
            <section className="flex min-w-0 flex-1 flex-col">
                {/* Room Header */}
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-5 py-3.5 dark:border-white/10">
                    <div className="flex items-center gap-2.5">
                        <span className="flex size-9 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-400">
                            {activeRoom?.type === 'dm' ? (
                                <Users className="size-4.5" />
                            ) : (
                                <Hash className="size-4.5" />
                            )}
                        </span>
                        <div>
                            <h3 className="text-sm font-bold text-gray-900 dark:text-white">
                                {activeRoom?.name || 'Pilih Ruang Obrolan'}
                            </h3>
                            <p className="text-xs text-gray-500 dark:text-gray-400">
                                {activeRoom?.description || 'Ruang komunikasi internal tim HR Donlim'}
                            </p>
                        </div>
                    </div>

                    <span className="inline-flex items-center gap-1.5 rounded-full bg-success-50 px-2.5 py-1 text-[11px] font-semibold text-success-700 dark:bg-success-500/15 dark:text-success-300">
                        <span className="size-1.5 rounded-full bg-success-500" />
                        Aktif · Sync otomatis 5 dtk
                    </span>
                </div>

                {errorMsg && (
                    <div className="mx-5 mt-3 flex items-center justify-between rounded-lg border border-danger-200 bg-danger-50 px-3 py-2 text-xs text-danger-700 dark:border-danger-500/30 dark:bg-danger-500/15 dark:text-danger-300">
                        <span>{errorMsg}</span>
                        <button type="button" onClick={() => setErrorMsg(null)} className="cursor-pointer">
                            <X className="size-3.5" />
                        </button>
                    </div>
                )}

                {toastMsg && (
                    <div className="mx-5 mt-2 rounded-lg border border-primary-200 bg-primary-50 px-3 py-1.5 text-xs font-medium text-primary-700 dark:border-primary-500/30 dark:bg-primary-500/15 dark:text-primary-300">
                        {toastMsg}
                    </div>
                )}

                {pinnedMessages.length > 0 && (
                    <div className="flex items-center justify-between gap-2 border-b border-amber-200/70 bg-amber-50/80 px-5 py-2 text-xs text-amber-900 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200">
                        <div className="flex min-w-0 items-center gap-2">
                            <Pin className="size-3.5 shrink-0 text-amber-600" />
                            <span className="truncate font-medium">
                                <b>Disematkan:</b> {pinnedMessages[pinnedMessages.length - 1].body || pinnedMessages[pinnedMessages.length - 1].attachment_name || 'Pesan'}
                            </span>
                        </div>
                        <button
                            type="button"
                            onClick={() => handleTogglePin(pinnedMessages[pinnedMessages.length - 1])}
                            className="shrink-0 cursor-pointer text-[11px] font-semibold underline"
                        >
                            Lepas
                        </button>
                    </div>
                )}

                {/* Messages Feed */}
                <div className="flex-1 space-y-3 overflow-y-auto bg-gray-50/40 px-5 py-4 dark:bg-gray-950/20">
                    {messages.length === 0 ? (
                        <div className="flex h-full flex-col items-center justify-center text-center">
                            <span className="flex size-12 items-center justify-center rounded-2xl bg-gray-100 text-gray-400 dark:bg-gray-800">
                                <MessageSquare className="size-6" />
                            </span>
                            <p className="mt-3 text-sm font-semibold text-gray-700 dark:text-gray-200">
                                Belum ada pesan di ruang ini
                            </p>
                            <p className="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                Mulai koordinasi dengan mengirim pesan, lampiran berkas, atau tautan data kandidat.
                            </p>
                        </div>
                    ) : (
                        messages.map((msg) => (
                            <div
                                key={msg.id}
                                onClick={() => selectMode && toggleSelectId(msg.id)}
                                className={`group flex gap-2.5 ${msg.is_mine ? 'flex-row-reverse' : 'flex-row'} ${
                                    selectMode ? 'cursor-pointer rounded-xl p-1 hover:bg-gray-100/70 dark:hover:bg-white/5' : ''
                                }`}
                            >
                                {selectMode && (
                                    <input
                                        type="checkbox"
                                        checked={selectedIds.includes(msg.id)}
                                        onChange={() => toggleSelectId(msg.id)}
                                        onClick={(e) => e.stopPropagation()}
                                        className="mt-2 self-start rounded border-gray-300 text-primary-600"
                                    />
                                )}
                                <span
                                    className={`flex size-8 shrink-0 items-center justify-center rounded-full text-[11px] font-bold ${
                                        msg.is_mine
                                            ? 'bg-primary-600 text-white'
                                            : 'bg-gray-200 text-gray-700 dark:bg-gray-800 dark:text-gray-200'
                                    }`}
                                >
                                    {getInitials(msg.sender_name)}
                                </span>

                                <div className={`max-w-[75%] space-y-1 ${msg.is_mine ? 'items-end text-right' : 'items-start text-left'}`}>
                                    <div className={`flex items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400 ${msg.is_mine ? 'justify-end' : 'justify-start'}`}>
                                        <span className="font-semibold text-gray-700 dark:text-gray-300">
                                            {msg.is_mine ? (me?.name || 'Saya') : msg.sender_name}
                                        </span>
                                        <span>{msg.created_at}</span>
                                        {msg.is_starred && <Star className="size-3 fill-amber-400 text-amber-400" />}
                                        {msg.is_pinned && <Pin className="size-3 text-amber-600" />}
                                    </div>

                                    <div
                                        className={`relative inline-block rounded-2xl px-4 py-2.5 text-left text-sm shadow-2xs ${
                                            msg.is_mine
                                                ? 'rounded-tr-xs bg-primary-600 text-white'
                                                : 'rounded-tl-xs border border-gray-200 bg-white text-gray-800 dark:border-white/10 dark:bg-gray-900 dark:text-gray-100'
                                        }`}
                                    >
                                        <div className={`absolute top-1.5 ${msg.is_mine ? 'left-1.5' : 'right-1.5'}`}>
                                            <ChatMessageActionsDropdown
                                                msg={msg}
                                                isChannel={activeRoom?.type === 'channel'}
                                                onReply={handleReply}
                                                onReplyPrivately={(m) => handleReplyPrivately(m, true)}
                                                onReact={handleReact}
                                                onToggleStar={handleToggleStar}
                                                onTogglePin={handleTogglePin}
                                                onForward={(m) => setForwardTargets([m.id])}
                                                onCopy={handleCopy}
                                                onChatWithSender={(m) => handleReplyPrivately(m, false)}
                                                onDelete={handleDelete}
                                                onSelectMode={enterSelectMode}
                                            />
                                        </div>

                                        {msg.is_forwarded && (
                                            <p className={`mb-1 text-[10px] italic ${msg.is_mine ? 'text-white/75' : 'text-gray-400'}`}>
                                                Diteruskan
                                            </p>
                                        )}

                                        {msg.reply_to && (
                                            <div
                                                className={`mb-2 rounded-lg border-l-2 px-2.5 py-1 text-xs ${
                                                    msg.is_mine
                                                        ? 'border-white/60 bg-white/15 text-white/95'
                                                        : 'border-primary-500 bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200'
                                                }`}
                                            >
                                                <p className="font-bold">{msg.reply_to.sender_name}</p>
                                                <p className="truncate opacity-90">{msg.reply_to.snippet}</p>
                                            </div>
                                        )}

                                        {msg.body && <ChatMessageBody body={msg.body} isMine={msg.is_mine} />}

                                        {msg.ref_label && (
                                            <a
                                                href={msg.ref_url || '#'}
                                                className={`mt-2 flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition ${
                                                    msg.is_mine
                                                        ? 'border-white/25 bg-white/15 text-white hover:bg-white/25'
                                                        : 'border-primary-200 bg-primary-50 text-primary-700 hover:bg-primary-100 dark:border-primary-500/30 dark:bg-primary-500/15 dark:text-primary-300'
                                                }`}
                                            >
                                                <Link2 className="size-3.5 shrink-0" />
                                                <span className="truncate">{msg.ref_label}</span>
                                                <ExternalLink className="size-3 shrink-0" />
                                            </a>
                                        )}

                                        {msg.attachment_url && (
                                            <div className="mt-2">
                                                {msg.is_image ? (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            setPreviewFile({
                                                                url: msg.attachment_url,
                                                                downloadUrl: msg.attachment_url,
                                                                previewUrl: msg.preview_url,
                                                                name: msg.attachment_name,
                                                                mime: msg.attachment_mime,
                                                                ext: msg.attachment_ext,
                                                                isImage: true,
                                                            })
                                                        }
                                                        className="block cursor-pointer overflow-hidden rounded-lg border border-black/10"
                                                    >
                                                        <img
                                                            src={msg.attachment_url}
                                                            alt={msg.attachment_name || 'Lampiran'}
                                                            className="max-h-56 w-auto object-contain"
                                                        />
                                                    </button>
                                                ) : (
                                                    <button
                                                        type="button"
                                                        onClick={() =>
                                                            setPreviewFile({
                                                                url: msg.attachment_url,
                                                                downloadUrl: msg.attachment_url,
                                                                previewUrl: msg.preview_url,
                                                                name: msg.attachment_name,
                                                                mime: msg.attachment_mime,
                                                                ext: msg.attachment_ext,
                                                                isImage: false,
                                                            })
                                                        }
                                                        className={`inline-flex cursor-pointer items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-xs font-semibold ${
                                                            msg.is_mine
                                                                ? 'border-white/25 bg-white/15 text-white hover:bg-white/25'
                                                                : 'border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200'
                                                        }`}
                                                    >
                                                        <FileText className="size-3.5" />
                                                        <span className="truncate">{msg.attachment_name || 'Pratinjau Lampiran'}</span>
                                                    </button>
                                                )}
                                            </div>
                                        )}
                                    </div>

                                    {Array.isArray(msg.reactions) && msg.reactions.length > 0 && (
                                        <div className={`flex flex-wrap gap-1 ${msg.is_mine ? 'justify-end' : 'justify-start'}`}>
                                            {msg.reactions.map((r) => (
                                                <button
                                                    key={r.emoji}
                                                    type="button"
                                                    onClick={() => handleReact(msg, r.emoji)}
                                                    className={`inline-flex cursor-pointer items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] transition ${
                                                        r.mine
                                                            ? 'border-primary-300 bg-primary-50 text-primary-700 dark:border-primary-500/40 dark:bg-primary-500/20 dark:text-primary-200'
                                                            : 'border-gray-200 bg-white text-gray-700 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200'
                                                    }`}
                                                >
                                                    <span>{r.emoji}</span>
                                                    <span className="font-semibold">{r.count}</span>
                                                </button>
                                            ))}
                                        </div>
                                    )}
                                </div>
                            </div>
                        ))
                    )}
                    <div ref={messagesEndRef} />
                </div>

                {/* Multi-select action bar */}
                {selectMode && (
                    <div className="flex items-center justify-between border-t border-gray-200 bg-gray-50 px-4 py-2.5 text-xs dark:border-white/10 dark:bg-gray-800">
                        <span className="font-semibold text-gray-700 dark:text-gray-200">
                            {selectedIds.length} pesan dipilih
                        </span>
                        <div className="flex items-center gap-2">
                            <button
                                type="button"
                                disabled={selectedIds.length === 0}
                                onClick={() => handleBulkCopy(messages)}
                                className="cursor-pointer rounded-lg border border-gray-300 bg-white px-2.5 py-1 font-semibold text-gray-700 disabled:opacity-40 dark:border-white/15 dark:bg-gray-900 dark:text-gray-200"
                            >
                                Salin
                            </button>
                            <button
                                type="button"
                                disabled={selectedIds.length === 0}
                                onClick={() => setForwardTargets(selectedIds)}
                                className="cursor-pointer rounded-lg bg-primary-600 px-2.5 py-1 font-semibold text-white disabled:opacity-40"
                            >
                                Teruskan
                            </button>
                            <button
                                type="button"
                                disabled={selectedIds.length === 0}
                                onClick={handleBulkDelete}
                                className="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-rose-600 px-2.5 py-1 font-semibold text-white disabled:opacity-40"
                            >
                                <Trash2 className="size-3" /> Hapus
                            </button>
                            <button
                                type="button"
                                onClick={() => {
                                    setSelectMode(false);
                                    setSelectedIds([]);
                                }}
                                className="cursor-pointer text-gray-500 hover:text-gray-800 dark:text-gray-400"
                            >
                                Batal
                            </button>
                        </div>
                    </div>
                )}

                {/* Composer */}
                <form
                    onSubmit={handleSend}
                    className="border-t border-gray-200 bg-white p-3.5 dark:border-white/10 dark:bg-gray-900"
                >
                    {replyTo && (
                        <div className="mb-2.5 flex items-center justify-between gap-2 rounded-xl border-l-4 border-primary-500 bg-primary-50/70 px-3 py-2 text-xs dark:bg-primary-500/10">
                            <div className="min-w-0">
                                <p className="font-bold text-primary-700 dark:text-primary-300">
                                    Membalas {replyTo.sender_name}
                                </p>
                                <p className="truncate text-gray-600 dark:text-gray-300">{replyTo.snippet}</p>
                            </div>
                            <button type="button" onClick={() => setReplyTo(null)} className="cursor-pointer text-gray-400">
                                <X className="size-4" />
                            </button>
                        </div>
                    )}
                    {(attachments.length > 0 || selectedRef) && (
                        <div className="mb-2.5 flex flex-wrap gap-2">
                            {selectedRef && (
                                <span className="inline-flex items-center gap-1.5 rounded-full border border-primary-200 bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-700 dark:border-primary-500/30 dark:bg-primary-500/15 dark:text-primary-300">
                                    <Link2 className="size-3" />
                                    <span className="max-w-xs truncate">{selectedRef.label}</span>
                                    <button type="button" onClick={() => setSelectedRef(null)} className="cursor-pointer">
                                        <X className="size-3.5" />
                                    </button>
                                </span>
                            )}
                            {attachments.map((item) => (
                                <div
                                    key={item.id}
                                    className="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-gray-50 px-2.5 py-1.5 text-xs font-medium text-gray-700 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200"
                                >
                                    <button
                                        type="button"
                                        onClick={() =>
                                            item.previewUrl &&
                                            setPreviewFile({
                                                url: item.previewUrl,
                                                name: item.file.name,
                                                mime: item.file.type,
                                                ext: item.file.name?.split('.').pop(),
                                                isImage: item.file.type?.startsWith('image/'),
                                            })
                                        }
                                        className="flex cursor-pointer items-center gap-2 text-left hover:text-primary-600"
                                        title="Klik untuk pratinjau sebelum kirim"
                                    >
                                        {item.previewUrl ? (
                                            <img
                                                src={item.previewUrl}
                                                alt={item.file.name}
                                                className="size-8 rounded-md object-cover"
                                            />
                                        ) : (
                                            <Paperclip className="size-3.5 shrink-0" />
                                        )}
                                        <span className="max-w-xs truncate">{item.file.name}</span>
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => removeAttachment(item.id)}
                                        className="cursor-pointer text-gray-400 hover:text-rose-500"
                                    >
                                        <X className="size-3.5" />
                                    </button>
                                </div>
                            ))}
                        </div>
                    )}

                    {showRefPicker && (
                        <div className="mb-2.5 max-h-44 overflow-y-auto rounded-xl border border-gray-200 bg-gray-50 p-2 dark:border-white/10 dark:bg-gray-800">
                            <div className="mb-1.5 flex items-center justify-between px-2">
                                <span className="text-[11px] font-bold text-gray-500 uppercase dark:text-gray-400">
                                    Pilih Data HR untuk Disisipkan
                                </span>
                                <button type="button" onClick={() => setShowRefPicker(false)} className="cursor-pointer text-gray-400">
                                    <X className="size-3.5" />
                                </button>
                            </div>
                            <div className="space-y-1">
                                {references.map((ref, idx) => (
                                    <button
                                        key={`${ref.type}-${ref.id}-${idx}`}
                                        type="button"
                                        onClick={() => {
                                            setSelectedRef(ref);
                                            setShowRefPicker(false);
                                        }}
                                        className="flex w-full cursor-pointer items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-xs text-gray-700 hover:bg-primary-50 hover:text-primary-700 dark:text-gray-200 dark:hover:bg-primary-500/20"
                                    >
                                        <Link2 className="size-3.5 shrink-0 text-primary-500" />
                                        <span className="truncate">{ref.label}</span>
                                    </button>
                                ))}
                            </div>
                        </div>
                    )}

                    <div className="flex items-end gap-2">
                        <input
                            ref={fileInputRef}
                            type="file"
                            multiple
                            accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                            className="sr-only"
                            onChange={(e) => {
                                handleFilesSelected(e.target.files);
                                e.target.value = '';
                            }}
                        />

                        <button
                            type="button"
                            onClick={() => fileInputRef.current?.click()}
                            title="Lampirkan file (maks 5MB)"
                            className="flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-gray-200 bg-gray-50 text-gray-600 transition hover:border-primary-300 hover:text-primary-600 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300"
                        >
                            <Paperclip className="size-4" />
                        </button>

                        <button
                            type="button"
                            onClick={() => setShowRefPicker((v) => !v)}
                            title="Sisipkan tautan data HR (Lamaran / Offering / MRF)"
                            className={`flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg border transition ${
                                showRefPicker || selectedRef
                                    ? 'border-primary-500 bg-primary-50 text-primary-600 dark:bg-primary-500/15 dark:text-primary-300'
                                    : 'border-gray-200 bg-gray-50 text-gray-600 hover:border-primary-300 hover:text-primary-600 dark:border-white/10 dark:bg-gray-800 dark:text-gray-300'
                            }`}
                        >
                            <Link2 className="size-4" />
                        </button>

                        <textarea
                            rows={1}
                            value={body}
                            onChange={(e) => setBody(e.target.value)}
                            onKeyDown={(e) => {
                                if (e.key === 'Enter' && !e.shiftKey) {
                                    e.preventDefault();
                                    handleSend();
                                }
                            }}
                            placeholder="Tulis pesan... (Enter untuk kirim, Shift+Enter baris baru)"
                            className="max-h-28 min-h-[40px] flex-1 resize-none rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder:text-gray-400 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                        />

                        <button
                            type="submit"
                            disabled={sending || (!body.trim() && attachments.length === 0 && !selectedRef)}
                            className="inline-flex h-10 shrink-0 cursor-pointer items-center gap-1.5 rounded-lg bg-primary-600 px-4 text-sm font-semibold text-white transition hover:bg-primary-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            {sending ? <Loader2 className="size-4 animate-spin" /> : <Send className="size-4" />}
                            <span className="hidden sm:inline">Kirim</span>
                        </button>
                    </div>

                    <div className="mt-2 flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400">
                        <label className="inline-flex cursor-pointer items-center gap-1.5">
                            <input
                                type="checkbox"
                                checked={forwardFeishu}
                                onChange={(e) => setForwardFeishu(e.target.checked)}
                                className="size-3.5 rounded border-gray-300 text-primary-600"
                            />
                            <Webhook className="size-3 text-info-500" />
                            <span>Teruskan juga notifikasi pesan ini ke Feishu</span>
                        </label>
                    </div>
                </form>
            </section>

            {/* Modal Start Direct Message via NIK */}
            {showDmModal && (
                <div
                    onClick={() => {
                        setShowDmModal(false);
                        setDmError('');
                    }}
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
                >
                    <form
                        onSubmit={handleStartDm}
                        onClick={(e) => e.stopPropagation()}
                        className="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-5 shadow-xl dark:border-white/10 dark:bg-gray-900"
                    >
                        <div className="mb-4 flex items-center justify-between">
                            <h4 className="text-base font-bold text-gray-900 dark:text-white">
                                Tambah Direct Message (DM)
                            </h4>
                            <button
                                type="button"
                                onClick={() => {
                                    setShowDmModal(false);
                                    setDmError('');
                                }}
                                className="cursor-pointer text-gray-400"
                            >
                                <X className="size-4" />
                            </button>
                        </div>
                        <p className="mb-3 text-xs text-gray-500 dark:text-gray-400">
                            Masukkan <b>Nomor Karyawan (NIK)</b> rekan yang ingin dihubungi. Setelah ditemukan, kontak DM akan otomatis tersimpan di daftar Anda.
                        </p>
                        {dmError && (
                            <div className="mb-3 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                                {dmError}
                            </div>
                        )}
                        <div className="mb-4">
                            <label className="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-200">
                                Nomor Karyawan (NIK)
                            </label>
                            <input
                                type="text"
                                required
                                autoFocus
                                value={dmNik}
                                onChange={(e) => setDmNik(e.target.value)}
                                placeholder="Contoh: KRY001 atau 2026001"
                                className="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-900 focus:border-primary-500 focus:bg-white focus:outline-none dark:border-white/10 dark:bg-gray-800 dark:text-white"
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => {
                                    setShowDmModal(false);
                                    setDmError('');
                                }}
                                className="cursor-pointer rounded-xl border border-gray-200 px-3.5 py-2 text-xs font-semibold text-gray-700 dark:border-white/10 dark:text-gray-300"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={creating || !dmNik.trim()}
                                className="cursor-pointer rounded-xl bg-primary-600 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-700 disabled:opacity-50"
                            >
                                {creating ? 'Mencari...' : 'Cari & Simpan DM'}
                            </button>
                        </div>
                    </form>
                </div>
            )}

            {/* Modal Create Channel */}
            {showChannelModal && (
                <div
                    onClick={() => setShowChannelModal(false)}
                    className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs"
                >
                    <form
                        onClick={(e) => e.stopPropagation()}
                        onSubmit={handleCreateChannel}
                        className="w-full max-w-md space-y-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-xl dark:border-white/10 dark:bg-gray-900"
                    >
                        <div className="flex items-center justify-between">
                            <h4 className="text-base font-bold text-gray-900 dark:text-white">
                                Buat Channel Koordinasi Baru
                            </h4>
                            <button type="button" onClick={() => setShowChannelModal(false)} className="cursor-pointer text-gray-400">
                                <X className="size-4" />
                            </button>
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                Nama Channel
                            </label>
                            <input
                                type="text"
                                required
                                value={newChannelName}
                                onChange={(e) => setNewChannelName(e.target.value)}
                                placeholder="Contoh: Onboarding Batch Desember"
                                className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                            />
                        </div>
                        <div>
                            <label className="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300">
                                Deskripsi Singkat (Opsional)
                            </label>
                            <input
                                type="text"
                                value={newChannelDesc}
                                onChange={(e) => setNewChannelDesc(e.target.value)}
                                placeholder="Topik diskusi pada channel ini..."
                                className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                            />
                        </div>
                        <div className="flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={() => setShowChannelModal(false)}
                                className="cursor-pointer rounded-lg border border-gray-300 px-4 py-2 text-xs font-semibold text-gray-700 dark:border-white/15 dark:text-gray-200"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={creating}
                                className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white hover:bg-primary-700 disabled:opacity-50"
                            >
                                {creating && <Loader2 className="size-3.5 animate-spin" />}
                                Buat Channel
                            </button>
                        </div>
                    </form>
                </div>
            )}

            <ChatAttachmentModal attachment={previewFile} onClose={() => setPreviewFile(null)} />

            <ChatForwardModal
                open={forwardTargets.length > 0}
                rooms={rooms}
                count={forwardTargets.length}
                submitting={forwarding}
                onClose={() => setForwardTargets([])}
                onConfirm={handleConfirmForward}
            />
        </div>
    );
}
