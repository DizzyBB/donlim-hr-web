import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import {
    ArrowLeft,
    ExternalLink,
    FileText,
    Hash,
    Link2,
    Maximize2,
    MessageSquare,
    Paperclip,
    Pin,
    Plus,
    Send,
    Star,
    Trash2,
    UserPlus,
    X,
} from 'lucide-react';
import ChatAttachmentModal from './ChatAttachmentModal';
import ChatMessageBody from './ChatMessageBody';
import { ChatForwardModal, ChatMessageActionsDropdown } from './ChatMessageMenu';
import { mergePolledMessages, useChatMessageActions } from './useChatMessageActions';

export default function AdminChatWidgetApp({
    csrfToken = '',
    initialUnreadCount = 0,
    fullPageUrl = '/admin/chat',
    endpoints = {},
}) {
    const [isOpen, setIsOpen] = useState(false);
    const [isHiddenOnFullPage, setIsHiddenOnFullPage] = useState(false);
    const [unreadCount, setUnreadCount] = useState(Number(initialUnreadCount || 0));

    const [loading, setLoading] = useState(false);
    const [rooms, setRooms] = useState([]);
    const [peers, setPeers] = useState([]);
    const [references, setReferences] = useState([]);
    const [canCreateChannel, setCanCreateChannel] = useState(false);
    const [activeRoomId, setActiveRoomId] = useState(null);
    const [viewMode, setViewMode] = useState('rooms'); // rooms | chat | new_channel | new_dm
    const [messages, setMessages] = useState([]);

    const [body, setBody] = useState('');
    const [attachments, setAttachments] = useState([]); // [{ id, file, previewUrl }]
    const [selectedRef, setSelectedRef] = useState(null);
    const [showRefPicker, setShowRefPicker] = useState(false);
    const [forwardFeishu, setForwardFeishu] = useState(false);
    const [sending, setSending] = useState(false);
    const [errorMsg, setErrorMsg] = useState('');

    const [newChannelName, setNewChannelName] = useState('');
    const [newChannelDesc, setNewChannelDesc] = useState('');
    const [dmNik, setDmNik] = useState('');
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
        onBeforeReply: () => setViewMode('chat'),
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

    const fileInputRef = useRef(null);
    const messagesEndRef = useRef(null);
    const activeRoomIdRef = useRef(activeRoomId);
    const messagesRef = useRef(messages);

    useEffect(() => {
        activeRoomIdRef.current = activeRoomId;
    }, [activeRoomId]);

    useEffect(() => {
        messagesRef.current = messages;
    }, [messages]);

    // Sembunyikan floating widget jika sedang berada di halaman penuh /admin/chat
    useEffect(() => {
        const checkRoute = () => {
            const path = window.location.pathname.replace(/\/+$/, '');
            const onFullPage = path === '/admin/chat';
            setIsHiddenOnFullPage(onFullPage);
            if (onFullPage) setIsOpen(false);
        };
        checkRoute();
        document.addEventListener('livewire:navigated', checkRoute);
        window.addEventListener('popstate', checkRoute);
        return () => {
            document.removeEventListener('livewire:navigated', checkRoute);
            window.removeEventListener('popstate', checkRoute);
        };
    }, []);

    const activeRoom = useMemo(
        () => rooms.find((r) => r.id === activeRoomId) || null,
        [rooms, activeRoomId]
    );

    const fetchUnreadCount = useCallback(async () => {
        if (document.hidden || isHiddenOnFullPage) return;
        try {
            const res = await fetch(endpoints.unreadCount || '/admin/chat-api/unread-count', {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            if (typeof data.unread_count === 'number') {
                setUnreadCount(data.unread_count);
            }
        } catch {
            // Abaikan error polling sementara
        }
    }, [endpoints.unreadCount, isHiddenOnFullPage]);

    const loadBootstrap = useCallback(
        async (targetRoomId = null) => {
            setLoading(true);
            setErrorMsg('');
            try {
                const url = targetRoomId
                    ? `${endpoints.bootstrap || '/admin/chat-api/bootstrap'}?room_id=${targetRoomId}`
                    : endpoints.bootstrap || '/admin/chat-api/bootstrap';
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error('Gagal memuat data chat.');
                const data = await res.json();
                const nextRooms = data.rooms || [];
                setRooms(nextRooms);
                setPeers(data.peers || []);
                setReferences(data.references || []);
                setCanCreateChannel(Boolean(data.canCreateChannel));
                setActiveRoomId(data.activeRoomId || null);
                setMessages(data.messages || []);
                const totalUnread = nextRooms.reduce((acc, r) => acc + (r.unread_count || 0), 0);
                setUnreadCount(totalUnread);
            } catch (e) {
                setErrorMsg(e.message || 'Gagal memuat chat.');
            } finally {
                setLoading(false);
            }
        },
        [endpoints.bootstrap]
    );

    // Buka widget pertama kali -> bootstrap
    useEffect(() => {
        if (isOpen && !isHiddenOnFullPage) {
            loadBootstrap(activeRoomIdRef.current);
        }
    }, [isOpen, isHiddenOnFullPage, loadBootstrap]);

    const pollRoomMessages = useCallback(async () => {
        if (document.hidden || !isOpen || isHiddenOnFullPage) return;
        const roomId = activeRoomIdRef.current;
        if (!roomId) return;

        const currentMsgs = messagesRef.current;
        const lastId = currentMsgs.length > 0 ? currentMsgs[currentMsgs.length - 1].id : 0;

        try {
            const url = `${endpoints.messagesBase || '/admin/chat-api/rooms'}/${roomId}/messages${lastId ? `?after_id=${lastId}` : ''}`;
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            setMessages((prev) => {
                const { next, changed } = mergePolledMessages(prev, data);
                return changed ? next : prev;
            });
            if (Array.isArray(data.rooms)) {
                setRooms(data.rooms);
                setUnreadCount(data.rooms.reduce((acc, r) => acc + (r.unread_count || 0), 0));
            }
        } catch {
            // Abaikan error polling
        }
    }, [endpoints.messagesBase, isOpen, isHiddenOnFullPage]);

    // Smart polling:
    // - Saat tertutup: cek unread count tiap 15 detik
    // - Saat terbuka: cek pesan aktif tiap 5 detik
    useEffect(() => {
        if (isHiddenOnFullPage) return undefined;

        const intervalMs = isOpen ? 5000 : 15000;
        const timer = setInterval(() => {
            if (isOpen) {
                pollRoomMessages();
            } else {
                fetchUnreadCount();
            }
        }, intervalMs);

        const onVis = () => {
            if (!document.hidden) {
                if (isOpen) pollRoomMessages();
                else fetchUnreadCount();
            }
        };
        document.addEventListener('visibilitychange', onVis);

        return () => {
            clearInterval(timer);
            document.removeEventListener('visibilitychange', onVis);
        };
    }, [isOpen, isHiddenOnFullPage, pollRoomMessages, fetchUnreadCount]);

    useEffect(() => {
        if (isOpen && viewMode === 'chat') {
            messagesEndRef.current?.scrollIntoView({ behavior: 'smooth' });
        }
    }, [messages.length, isOpen, viewMode]);

    const openRoom = async (roomId) => {
        setActiveRoomId(roomId);
        setViewMode('chat');
        setErrorMsg('');
        try {
            const res = await fetch(`${endpoints.messagesBase || '/admin/chat-api/rooms'}/${roomId}/messages`, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) return;
            const data = await res.json();
            setMessages(data.messages || []);
            if (Array.isArray(data.rooms)) {
                setRooms(data.rooms);
                setUnreadCount(data.rooms.reduce((acc, r) => acc + (r.unread_count || 0), 0));
            }
        } catch {
            setErrorMsg('Gagal memuat pesan.');
        }
    };

    const handleSend = async (e) => {
        e.preventDefault();
        if (!activeRoomId || sending) return;
        if (!body.trim() && attachments.length === 0 && !selectedRef) return;

        setSending(true);
        setErrorMsg('');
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

            const res = await fetch(`${endpoints.messagesBase || '/admin/chat-api/rooms'}/${activeRoomId}/messages`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: fd,
            });

            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Gagal mengirim pesan.');

            const createdList = Array.isArray(data.messages)
                ? data.messages
                : data.message
                ? [data.message]
                : [];
            if (createdList.length > 0) {
                setMessages((prev) => {
                    const seen = new Set(prev.map((m) => m.id));
                    const fresh = createdList.filter((m) => !seen.has(m.id));
                    return fresh.length > 0 ? [...prev, ...fresh] : prev;
                });
            }
            setBody('');
            clearAttachments();
            setSelectedRef(null);
            setReplyTo(null);
            setShowRefPicker(false);
            setForwardFeishu(false);
        } catch (err) {
            setErrorMsg(err.message || 'Gagal mengirim pesan.');
        } finally {
            setSending(false);
        }
    };

    const handleCreateChannel = async (e) => {
        e.preventDefault();
        if (!newChannelName.trim()) return;
        setErrorMsg('');
        try {
            const res = await fetch(endpoints.createChannel || '/admin/chat-api/channels', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    name: newChannelName.trim(),
                    description: newChannelDesc.trim(),
                }),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Gagal membuat channel.');
            setRooms(data.rooms || []);
            setActiveRoomId(data.roomId);
            setMessages(data.messages || []);
            setNewChannelName('');
            setNewChannelDesc('');
            setViewMode('chat');
        } catch (err) {
            setErrorMsg(err.message || 'Gagal membuat channel.');
        }
    };

    const handleStartDm = async (e) => {
        e.preventDefault();
        if (!dmNik.trim()) return;
        setErrorMsg('');
        try {
            const res = await fetch(endpoints.startDm || '/admin/chat-api/dm', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ nik: dmNik.trim() }),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.message || 'Gagal memulai DM.');
            setRooms(data.rooms || []);
            setActiveRoomId(data.roomId);
            setMessages(data.messages || []);
            setDmNik('');
            setViewMode('chat');
        } catch (err) {
            setErrorMsg(err.message || 'Gagal memulai DM.');
        }
    };

    if (isHiddenOnFullPage) return null;

    return (
        <>
            {/* Popup Mini Chat di Pojok Kanan Bawah */}
            {isOpen && (
                <div className="fixed bottom-20 right-5 z-50 flex h-[540px] max-h-[calc(100vh-6.5rem)] w-[380px] max-w-[calc(100vw-2rem)] flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-white/15 dark:bg-gray-900">
                    {/* Header */}
                    <div className="flex items-center justify-between border-b border-gray-200 bg-blue-600 px-3.5 py-2.5 text-white dark:border-white/10">
                        <div className="flex min-w-0 items-center gap-2">
                            {viewMode !== 'rooms' && (
                                <button
                                    type="button"
                                    onClick={() => setViewMode('rooms')}
                                    className="rounded-lg p-1 text-white/90 hover:bg-white/15"
                                    title="Daftar Ruang Chat"
                                >
                                    <ArrowLeft className="size-4" />
                                </button>
                            )}
                            <MessageSquare className="size-4 shrink-0" />
                            <div className="min-w-0">
                                <p className="truncate text-sm font-bold leading-tight">
                                    {viewMode === 'chat' && activeRoom
                                        ? `${activeRoom.type === 'channel' ? '#' : ''}${activeRoom.name}`
                                        : viewMode === 'new_channel'
                                        ? 'Channel Baru'
                                        : viewMode === 'new_dm'
                                        ? 'Mulai Pesan Langsung'
                                        : 'Chat'}
                                </p>
                            </div>
                        </div>

                        <div className="flex items-center gap-1">
                            <a
                                href={fullPageUrl}
                                className="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-semibold text-white/90 hover:bg-white/15"
                                title="Buka Halaman Penuh"
                            >
                                <Maximize2 className="size-3.5" />
                                <span className="hidden sm:inline">Layar Penuh</span>
                            </a>
                            <button
                                type="button"
                                onClick={() => setIsOpen(false)}
                                className="rounded-lg p-1 text-white/90 hover:bg-white/15"
                                title="Tutup"
                            >
                                <X className="size-4" />
                            </button>
                        </div>
                    </div>

                    {errorMsg && (
                        <div className="border-b border-rose-200 bg-rose-50 px-3 py-1.5 text-xs text-rose-700 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300">
                            {errorMsg}
                        </div>
                    )}

                    {/* Body: Room List */}
                    {viewMode === 'rooms' && (
                        <div className="flex flex-1 flex-col overflow-hidden">
                            <div className="flex items-center justify-between border-b border-gray-100 px-3 py-2 dark:border-white/10">
                                <span className="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    Channel & Direct Message
                                </span>
                                <div className="flex items-center gap-1">
                                    {canCreateChannel && (
                                        <button
                                            type="button"
                                            onClick={() => setViewMode('new_channel')}
                                            className="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-2 py-1 text-[11px] font-semibold text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:text-gray-200 dark:hover:bg-white/5"
                                        >
                                            <Plus className="size-3" /> Channel
                                        </button>
                                    )}
                                    <button
                                        type="button"
                                        onClick={() => setViewMode('new_dm')}
                                        className="inline-flex items-center gap-1 rounded-lg border border-gray-200 px-2 py-1 text-[11px] font-semibold text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:text-gray-200 dark:hover:bg-white/5"
                                    >
                                        <UserPlus className="size-3" /> DM
                                    </button>
                                </div>
                            </div>

                            <div className="flex-1 space-y-1 overflow-y-auto p-2">
                                {loading ? (
                                    <div className="py-12 text-center text-xs text-gray-500">Memuat obrolan...</div>
                                ) : rooms.length === 0 ? (
                                    <div className="py-12 text-center text-xs text-gray-500">
                                        Belum ada channel atau DM. Klik <b>+ Channel</b> atau <b>+ DM</b> untuk memulai.
                                    </div>
                                ) : (
                                    rooms.map((room) => (
                                        <button
                                            key={room.id}
                                            type="button"
                                            onClick={() => openRoom(room.id)}
                                            className={`flex w-full items-center justify-between rounded-xl px-2.5 py-2 text-left transition ${
                                                room.id === activeRoomId
                                                    ? 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300'
                                                    : 'hover:bg-gray-100 dark:hover:bg-white/5'
                                            }`}
                                        >
                                            <div className="flex min-w-0 items-center gap-2">
                                                {room.type === 'channel' ? (
                                                    <Hash className="size-4 shrink-0 text-gray-400" />
                                                ) : (
                                                    <span className="flex size-6 shrink-0 items-center justify-center rounded-full bg-blue-100 text-[11px] font-bold text-blue-700 dark:bg-blue-500/20 dark:text-blue-300">
                                                        {(room.name || 'A').slice(0, 1).toUpperCase()}
                                                    </span>
                                                )}
                                                <div className="min-w-0">
                                                    <p className="truncate text-xs font-semibold text-gray-900 dark:text-white">
                                                        {room.name}
                                                    </p>
                                                    {room.last_message && (
                                                        <p className="truncate text-[11px] text-gray-500 dark:text-gray-400">
                                                            {room.last_message}
                                                        </p>
                                                    )}
                                                </div>
                                            </div>
                                            {room.unread_count > 0 && (
                                                <span className="ml-2 shrink-0 rounded-full bg-blue-600 px-1.5 py-0.5 text-[10px] font-bold text-white">
                                                    {room.unread_count}
                                                </span>
                                            )}
                                        </button>
                                    ))
                                )}
                            </div>
                        </div>
                    )}

                    {/* Body: New Channel */}
                    {viewMode === 'new_channel' && (
                        <form onSubmit={handleCreateChannel} className="flex-1 space-y-3 overflow-y-auto p-4">
                            <div>
                                <label className="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-200">
                                    Nama Channel
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={newChannelName}
                                    onChange={(e) => setNewChannelName(e.target.value)}
                                    placeholder="misal: General HR"
                                    className="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-blue-500 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                />
                            </div>
                            <div>
                                <label className="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-200">
                                    Deskripsi (opsional)
                                </label>
                                <input
                                    type="text"
                                    value={newChannelDesc}
                                    onChange={(e) => setNewChannelDesc(e.target.value)}
                                    placeholder="Topik diskusi..."
                                    className="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-blue-500 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                />
                            </div>
                            <div className="flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => setViewMode('rooms')}
                                    className="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 dark:border-white/10 dark:text-gray-200"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    className="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700"
                                >
                                    Buat Channel
                                </button>
                            </div>
                        </form>
                    )}

                    {/* Body: New DM via NIK */}
                    {viewMode === 'new_dm' && (
                        <form onSubmit={handleStartDm} className="flex-1 space-y-3 overflow-y-auto p-4">
                            <p className="text-[11px] text-gray-500 dark:text-gray-400">
                                Masukkan <b>Nomor Karyawan (NIK)</b> yang ingin dihubungi. Setelah ditemukan, kontak akan tersimpan di daftar DM Anda.
                            </p>
                            <div>
                                <label className="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-200">
                                    Nomor Karyawan (NIK)
                                </label>
                                <input
                                    type="text"
                                    required
                                    autoFocus
                                    value={dmNik}
                                    onChange={(e) => setDmNik(e.target.value)}
                                    placeholder="Contoh: KRY001"
                                    className="w-full rounded-lg border border-gray-300 px-3 py-2 text-xs focus:border-blue-500 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                />
                            </div>
                            <div className="flex justify-end gap-2 pt-2">
                                <button
                                    type="button"
                                    onClick={() => {
                                        setViewMode('rooms');
                                        setErrorMsg('');
                                    }}
                                    className="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-semibold text-gray-700 dark:border-white/10 dark:text-gray-200"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    disabled={!dmNik.trim()}
                                    className="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-50"
                                >
                                    Cari & Simpan DM
                                </button>
                            </div>
                        </form>
                    )}

                    {/* Body: Active Chat */}
                    {viewMode === 'chat' && (
                        <>
                            {toastMsg && (
                                <div className="border-b border-blue-200 bg-blue-50 px-3 py-1 text-[11px] font-medium text-blue-700 dark:border-blue-500/20 dark:bg-blue-500/10 dark:text-blue-300">
                                    {toastMsg}
                                </div>
                            )}

                            {pinnedMessages.length > 0 && (
                                <div className="flex items-center justify-between gap-2 border-b border-amber-200/70 bg-amber-50/80 px-3 py-1.5 text-[11px] text-amber-900 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200">
                                    <div className="flex min-w-0 items-center gap-1.5">
                                        <Pin className="size-3 shrink-0 text-amber-600" />
                                        <span className="truncate font-medium">
                                            <b>Disematkan:</b> {pinnedMessages[pinnedMessages.length - 1].body || pinnedMessages[pinnedMessages.length - 1].attachment_name || 'Pesan'}
                                        </span>
                                    </div>
                                    <button
                                        type="button"
                                        onClick={() => handleTogglePin(pinnedMessages[pinnedMessages.length - 1])}
                                        className="shrink-0 cursor-pointer font-semibold underline"
                                    >
                                        Lepas
                                    </button>
                                </div>
                            )}

                            <div className="flex-1 space-y-2.5 overflow-y-auto bg-gray-50/70 p-3 dark:bg-gray-950/40">
                                {messages.length === 0 ? (
                                    <div className="py-12 text-center text-xs text-gray-500">
                                        Belum ada pesan di ruang ini.
                                    </div>
                                ) : (
                                    messages.map((msg) => (
                                        <div
                                            key={msg.id}
                                            onClick={() => selectMode && toggleSelectId(msg.id)}
                                            className={`group flex flex-col ${msg.is_mine ? 'items-end' : 'items-start'} ${
                                                selectMode ? 'cursor-pointer rounded-lg p-1 hover:bg-gray-100/70 dark:hover:bg-white/5' : ''
                                            }`}
                                        >
                                            <div className="mb-0.5 flex items-center gap-1.5 text-[10px] text-gray-500 dark:text-gray-400">
                                                {selectMode && (
                                                    <input
                                                        type="checkbox"
                                                        checked={selectedIds.includes(msg.id)}
                                                        onChange={() => toggleSelectId(msg.id)}
                                                        onClick={(e) => e.stopPropagation()}
                                                        className="rounded border-gray-300 text-blue-600"
                                                    />
                                                )}
                                                <span className="font-semibold text-gray-700 dark:text-gray-300">
                                                    {msg.is_mine ? 'Anda' : msg.sender_name}
                                                </span>
                                                <span>{msg.created_at}</span>
                                                {msg.is_starred && <Star className="size-2.5 fill-amber-400 text-amber-400" />}
                                                {msg.is_pinned && <Pin className="size-2.5 text-amber-600" />}
                                            </div>
                                            <div
                                                className={`relative max-w-[85%] rounded-2xl px-3 py-2 text-xs shadow-sm ${
                                                    msg.is_mine
                                                        ? 'rounded-tr-sm bg-blue-600 text-white'
                                                        : 'rounded-tl-sm border border-gray-200 bg-white text-gray-800 dark:border-white/10 dark:bg-gray-900 dark:text-gray-100'
                                                }`}
                                            >
                                                <div className={`absolute top-1 ${msg.is_mine ? 'left-1' : 'right-1'}`}>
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
                                                    <p className={`mb-0.5 text-[10px] italic ${msg.is_mine ? 'text-white/75' : 'text-gray-400'}`}>
                                                        Diteruskan
                                                    </p>
                                                )}

                                                {msg.reply_to && (
                                                    <div
                                                        className={`mb-1.5 rounded border-l-2 px-2 py-1 text-[11px] ${
                                                            msg.is_mine
                                                                ? 'border-white/60 bg-white/15 text-white/95'
                                                                : 'border-blue-500 bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200'
                                                        }`}
                                                    >
                                                        <p className="font-bold">{msg.reply_to.sender_name}</p>
                                                        <p className="truncate opacity-90">{msg.reply_to.snippet}</p>
                                                    </div>
                                                )}

                                                {msg.body && <ChatMessageBody body={msg.body} isMine={msg.is_mine} compact />}

                                                {msg.ref_label && msg.ref_url && (
                                                    <a
                                                        href={msg.ref_url}
                                                        className={`mt-1.5 flex items-center gap-1 rounded-lg border px-2 py-1 text-[11px] font-semibold ${
                                                            msg.is_mine
                                                                ? 'border-white/25 bg-white/15 text-white hover:bg-white/25'
                                                                : 'border-blue-200 bg-blue-50 text-blue-700 hover:bg-blue-100 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300'
                                                        }`}
                                                    >
                                                        <Link2 className="size-3 shrink-0" />
                                                        <span className="truncate">{msg.ref_label}</span>
                                                        <ExternalLink className="size-3 shrink-0" />
                                                    </a>
                                                )}

                                                {msg.attachment_url && (
                                                    <div className="mt-1.5">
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
                                                                    className="max-h-40 w-auto object-contain"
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
                                                                className={`inline-flex cursor-pointer items-center gap-1 rounded-lg border px-2 py-1 text-[11px] font-semibold ${
                                                                    msg.is_mine
                                                                        ? 'border-white/25 bg-white/15 text-white hover:bg-white/25'
                                                                        : 'border-gray-200 bg-gray-50 text-gray-700 hover:bg-gray-100 dark:border-white/10 dark:bg-gray-800 dark:text-gray-200'
                                                                }`}
                                                            >
                                                                <FileText className="size-3" />
                                                                <span className="max-w-[200px] truncate">
                                                                    {msg.attachment_name || 'Pratinjau Lampiran'}
                                                                </span>
                                                            </button>
                                                        )}
                                                    </div>
                                                )}
                                            </div>

                                            {Array.isArray(msg.reactions) && msg.reactions.length > 0 && (
                                                <div className={`mt-1 flex flex-wrap gap-1 ${msg.is_mine ? 'justify-end' : 'justify-start'}`}>
                                                    {msg.reactions.map((r) => (
                                                        <button
                                                            key={r.emoji}
                                                            type="button"
                                                            onClick={() => handleReact(msg, r.emoji)}
                                                            className={`inline-flex cursor-pointer items-center gap-1 rounded-full border px-1.5 py-0.5 text-[10px] ${
                                                                r.mine
                                                                    ? 'border-blue-300 bg-blue-50 text-blue-700 dark:border-blue-500/40 dark:bg-blue-500/20 dark:text-blue-200'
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
                                    ))
                                )}
                                <div ref={messagesEndRef} />
                            </div>

                            {selectMode && (
                                <div className="flex items-center justify-between border-t border-gray-200 bg-gray-50 px-3 py-2 text-[11px] dark:border-white/10 dark:bg-gray-800">
                                    <span className="font-semibold text-gray-700 dark:text-gray-200">
                                        {selectedIds.length} dipilih
                                    </span>
                                    <div className="flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            disabled={selectedIds.length === 0}
                                            onClick={() => handleBulkCopy(messages)}
                                            className="rounded border border-gray-300 bg-white px-2 py-0.5 font-semibold text-gray-700 disabled:opacity-40 dark:border-white/15 dark:bg-gray-900 dark:text-gray-200"
                                        >
                                            Salin
                                        </button>
                                        <button
                                            type="button"
                                            disabled={selectedIds.length === 0}
                                            onClick={() => setForwardTargets(selectedIds)}
                                            className="rounded bg-blue-600 px-2 py-0.5 font-semibold text-white disabled:opacity-40"
                                        >
                                            Teruskan
                                        </button>
                                        <button
                                            type="button"
                                            disabled={selectedIds.length === 0}
                                            onClick={handleBulkDelete}
                                            className="inline-flex items-center gap-0.5 rounded bg-rose-600 px-2 py-0.5 font-semibold text-white disabled:opacity-40"
                                        >
                                            <Trash2 className="size-3" /> Hapus
                                        </button>
                                        <button
                                            type="button"
                                            onClick={() => {
                                                setSelectMode(false);
                                                setSelectedIds([]);
                                            }}
                                            className="text-gray-500"
                                        >
                                            Batal
                                        </button>
                                    </div>
                                </div>
                            )}

                            {/* Composer */}
                            <form
                                onSubmit={handleSend}
                                className="border-t border-gray-200 bg-white p-2.5 dark:border-white/10 dark:bg-gray-900"
                            >
                                {replyTo && (
                                    <div className="mb-1.5 flex items-center justify-between gap-2 rounded-lg border-l-2 border-blue-500 bg-blue-50/80 px-2.5 py-1.5 text-[11px] dark:bg-blue-500/10">
                                        <div className="min-w-0">
                                            <p className="font-bold text-blue-700 dark:text-blue-300">
                                                Membalas {replyTo.sender_name}
                                            </p>
                                            <p className="truncate text-gray-600 dark:text-gray-300">{replyTo.snippet}</p>
                                        </div>
                                        <button type="button" onClick={() => setReplyTo(null)} className="text-gray-400">
                                            <X className="size-3.5" />
                                        </button>
                                    </div>
                                )}
                                {(attachments.length > 0 || selectedRef) && (
                                    <div className="mb-1.5 flex flex-wrap gap-1.5">
                                        {attachments.map((item) => (
                                            <span
                                                key={item.id}
                                                className="inline-flex items-center gap-1.5 rounded-md bg-gray-100 px-2 py-1 text-[11px] text-gray-700 dark:bg-white/10 dark:text-gray-200"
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
                                                    className="flex cursor-pointer items-center gap-1.5 hover:text-blue-600"
                                                    title="Pratinjau sebelum kirim"
                                                >
                                                    {item.previewUrl ? (
                                                        <img
                                                            src={item.previewUrl}
                                                            alt={item.file.name}
                                                            className="size-6 rounded object-cover"
                                                        />
                                                    ) : (
                                                        <Paperclip className="size-3" />
                                                    )}
                                                    <span className="max-w-[160px] truncate">{item.file.name}</span>
                                                </button>
                                                <button type="button" onClick={() => removeAttachment(item.id)}>
                                                    <X className="size-3" />
                                                </button>
                                            </span>
                                        ))}
                                        {selectedRef && (
                                            <span className="inline-flex items-center gap-1 rounded-md bg-blue-50 px-2 py-0.5 text-[11px] text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                                                <Link2 className="size-3" />
                                                <span className="max-w-[160px] truncate">{selectedRef.label}</span>
                                                <button type="button" onClick={() => setSelectedRef(null)}>
                                                    <X className="size-3" />
                                                </button>
                                            </span>
                                        )}
                                    </div>
                                )}

                                {showRefPicker && (
                                    <div className="mb-2 max-h-32 overflow-y-auto rounded-lg border border-gray-200 bg-gray-50 p-1.5 dark:border-white/10 dark:bg-gray-800">
                                        {references.map((r) => (
                                            <button
                                                key={`${r.type}-${r.id}`}
                                                type="button"
                                                onClick={() => {
                                                    setSelectedRef(r);
                                                    setShowRefPicker(false);
                                                }}
                                                className="block w-full truncate rounded px-2 py-1 text-left text-[11px] text-gray-700 hover:bg-blue-50 hover:text-blue-700 dark:text-gray-200 dark:hover:bg-blue-500/15"
                                            >
                                                {r.label}
                                            </button>
                                        ))}
                                    </div>
                                )}

                                <div className="flex items-center gap-1.5">
                                    <input
                                        ref={fileInputRef}
                                        type="file"
                                        multiple
                                        accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx"
                                        className="hidden"
                                        onChange={(e) => {
                                            handleFilesSelected(e.target.files);
                                            e.target.value = '';
                                        }}
                                    />
                                    <button
                                        type="button"
                                        onClick={() => fileInputRef.current?.click()}
                                        className="rounded-lg border border-gray-200 p-2 text-gray-600 hover:bg-gray-50 dark:border-white/10 dark:text-gray-300"
                                        title="Lampirkan file"
                                    >
                                        <Paperclip className="size-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setShowRefPicker((v) => !v)}
                                        className={`rounded-lg border p-2 ${
                                            showRefPicker
                                                ? 'border-blue-500 bg-blue-50 text-blue-600'
                                                : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-white/10 dark:text-gray-300'
                                        }`}
                                        title="Sematkan Data HR"
                                    >
                                        <Link2 className="size-3.5" />
                                    </button>
                                    <input
                                        type="text"
                                        value={body}
                                        onChange={(e) => setBody(e.target.value)}
                                        placeholder="Tulis pesan..."
                                        className="min-w-0 flex-1 rounded-lg border border-gray-300 px-2.5 py-1.5 text-xs focus:border-blue-500 focus:outline-none dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                    />
                                    <button
                                        type="submit"
                                        disabled={sending || (!body.trim() && attachments.length === 0 && !selectedRef)}
                                        className="inline-flex items-center justify-center rounded-lg bg-blue-600 p-2 text-white hover:bg-blue-700 disabled:opacity-50"
                                        title="Kirim"
                                    >
                                        <Send className="size-3.5" />
                                    </button>
                                </div>

                                <label className="mt-1.5 flex cursor-pointer items-center gap-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                                    <input
                                        type="checkbox"
                                        checked={forwardFeishu}
                                        onChange={(e) => setForwardFeishu(e.target.checked)}
                                        className="rounded border-gray-300 text-blue-600"
                                    />
                                    Teruskan juga ke Feishu
                                </label>
                            </form>
                        </>
                    )}
                </div>
            )}

            {/* Floating Trigger Button di Pojok Kanan Bawah */}
            <button
                type="button"
                onClick={() => setIsOpen((v) => !v)}
                aria-label="Buka Chat"
                className="fixed bottom-5 right-5 z-40 flex items-center gap-2 rounded-full bg-blue-600 px-4 py-3 text-white shadow-lg transition hover:bg-blue-700 active:scale-95"
            >
                {isOpen ? <X className="size-5" /> : <MessageSquare className="size-5" />}
                <span className="hidden text-xs font-bold sm:inline">Chat</span>
                {unreadCount > 0 && (
                    <span className="inline-flex min-w-[20px] items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[11px] font-bold leading-none text-white">
                        {unreadCount > 99 ? '99+' : unreadCount}
                    </span>
                )}
            </button>

            <ChatAttachmentModal attachment={previewFile} onClose={() => setPreviewFile(null)} />

            <ChatForwardModal
                open={forwardTargets.length > 0}
                rooms={rooms}
                count={forwardTargets.length}
                submitting={forwarding}
                onClose={() => setForwardTargets([])}
                onConfirm={handleConfirmForward}
            />
        </>
    );
}
