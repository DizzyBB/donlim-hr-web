import { useCallback, useState } from 'react';

export function mergePolledMessages(prev, data) {
    let next = prev;
    let changed = false;

    if (data?.sync && Array.isArray(data.sync.existing_ids)) {
        const existingSet = new Set(data.sync.existing_ids);
        const minId = data.sync.min_id || 0;
        const items = data.sync.items || {};

        const updated = [];
        for (const msg of next) {
            if (minId > 0 && msg.id >= minId && !existingSet.has(msg.id)) {
                changed = true;
                continue;
            }
            const patch = items[msg.id];
            if (patch) {
                const nextReactionsJson = JSON.stringify(patch.reactions || []);
                const prevReactionsJson = JSON.stringify(msg.reactions || []);
                if (
                    Boolean(patch.is_pinned) !== Boolean(msg.is_pinned) ||
                    nextReactionsJson !== prevReactionsJson
                ) {
                    changed = true;
                    updated.push({
                        ...msg,
                        is_pinned: Boolean(patch.is_pinned),
                        reactions: patch.reactions || [],
                    });
                    continue;
                }
            }
            updated.push(msg);
        }
        next = updated;
    }

    if (Array.isArray(data?.messages) && data.messages.length > 0) {
        const seen = new Set(next.map((m) => m.id));
        const fresh = data.messages.filter((m) => !seen.has(m.id));
        if (fresh.length > 0) {
            changed = true;
            next = [...next, ...fresh];
        }
    }

    return { next, changed, hasNewMessages: Array.isArray(data?.messages) && data.messages.length > 0 };
}

export function useChatMessageActions({
    csrfToken,
    setMessages,
    setRooms,
    setActiveRoomId,
    onToast,
    onBeforeReply,
}) {
    const [replyTo, setReplyTo] = useState(null);
    const [forwardTargets, setForwardTargets] = useState([]); // array of message IDs
    const [forwarding, setForwarding] = useState(false);
    const [selectMode, setSelectMode] = useState(false);
    const [selectedIds, setSelectedIds] = useState([]);

    const updateSingleMessage = useCallback(
        (updated) => {
            if (!updated) return;
            setMessages((prev) => prev.map((m) => (m.id === updated.id ? updated : m)));
        },
        [setMessages]
    );

    const handleReply = useCallback(
        (msg) => {
            setReplyTo({
                id: msg.id,
                sender_name: msg.is_mine ? 'Anda' : msg.sender_name,
                snippet: msg.body || msg.attachment_name || msg.ref_label || 'Pesan',
            });
            onBeforeReply?.();
        },
        [onBeforeReply]
    );

    const handleReact = useCallback(
        async (msg, emoji) => {
            try {
                const res = await fetch(`/admin/chat-api/messages/${msg.id}/react`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        Accept: 'application/json',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ emoji }),
                });
                const data = await res.json();
                if (res.ok && data.message) updateSingleMessage(data.message);
            } catch {
                onToast?.('Gagal memberi reaksi.');
            }
        },
        [csrfToken, updateSingleMessage, onToast]
    );

    const handleToggleStar = useCallback(
        async (msg) => {
            try {
                const res = await fetch(`/admin/chat-api/messages/${msg.id}/star`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        Accept: 'application/json',
                    },
                    credentials: 'same-origin',
                });
                const data = await res.json();
                if (res.ok && data.message) updateSingleMessage(data.message);
            } catch {
                onToast?.('Gagal mengubah status bintang.');
            }
        },
        [csrfToken, updateSingleMessage, onToast]
    );

    const handleTogglePin = useCallback(
        async (msg) => {
            try {
                const res = await fetch(`/admin/chat-api/messages/${msg.id}/pin`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        Accept: 'application/json',
                    },
                    credentials: 'same-origin',
                });
                const data = await res.json();
                if (res.ok && data.message) updateSingleMessage(data.message);
            } catch {
                onToast?.('Gagal menyematkan pesan.');
            }
        },
        [csrfToken, updateSingleMessage, onToast]
    );

    const handleCopy = useCallback(
        async (msg) => {
            const text = [msg.body, msg.ref_label, msg.attachment_name].filter(Boolean).join('\n');
            if (!text) return;
            try {
                await navigator.clipboard.writeText(text);
                onToast?.('Pesan disalin.');
            } catch {
                onToast?.('Gagal menyalin pesan.');
            }
        },
        [onToast]
    );

    const handleDelete = useCallback(
        async (msg) => {
            try {
                const res = await fetch(`/admin/chat-api/messages/${msg.id}`, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        Accept: 'application/json',
                    },
                    credentials: 'same-origin',
                });
                if (res.ok) {
                    setMessages((prev) => prev.filter((m) => m.id !== msg.id));
                } else {
                    onToast?.('Tidak dapat menghapus pesan ini.');
                }
            } catch {
                onToast?.('Gagal menghapus pesan.');
            }
        },
        [csrfToken, setMessages, onToast]
    );

    const handleReplyPrivately = useCallback(
        async (msg, quote = true) => {
            try {
                const res = await fetch(`/admin/chat-api/messages/${msg.id}/reply-privately`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        Accept: 'application/json',
                    },
                    credentials: 'same-origin',
                });
                const data = await res.json();
                if (!res.ok) {
                    onToast?.(data.message || 'Gagal membuka chat pribadi.');
                    return;
                }
                setRooms(data.rooms || []);
                setActiveRoomId(data.roomId);
                setMessages(data.messages || []);
                if (quote && data.replyTo) {
                    setReplyTo({
                        id: data.replyTo.id,
                        sender_name: data.replyTo.sender_name,
                        snippet:
                            data.replyTo.body ||
                            data.replyTo.attachment_name ||
                            data.replyTo.ref_label ||
                            'Pesan',
                    });
                } else {
                    setReplyTo(null);
                }
                onBeforeReply?.();
            } catch {
                onToast?.('Gagal membuka chat pribadi.');
            }
        },
        [csrfToken, setRooms, setActiveRoomId, setMessages, onToast, onBeforeReply]
    );

    const handleConfirmForward = useCallback(
        async (targetRoomIds) => {
            if (forwardTargets.length === 0 || targetRoomIds.length === 0) return;
            setForwarding(true);
            try {
                const isBulk = forwardTargets.length > 1;
                const url = isBulk
                    ? '/admin/chat-api/messages/bulk-forward'
                    : `/admin/chat-api/messages/${forwardTargets[0]}/forward`;
                const payload = isBulk
                    ? { message_ids: forwardTargets, target_room_ids: targetRoomIds }
                    : { target_room_ids: targetRoomIds };

                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        Accept: 'application/json',
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                if (res.ok) {
                    if (Array.isArray(data.rooms)) setRooms(data.rooms);
                    setForwardTargets([]);
                    setSelectMode(false);
                    setSelectedIds([]);
                    onToast?.('Pesan berhasil diteruskan.');
                } else {
                    onToast?.(data.message || 'Gagal meneruskan pesan.');
                }
            } catch {
                onToast?.('Gagal meneruskan pesan.');
            } finally {
                setForwarding(false);
            }
        },
        [forwardTargets, csrfToken, setRooms, onToast]
    );

    const enterSelectMode = useCallback((initialMsg) => {
        setSelectMode(true);
        setSelectedIds(initialMsg ? [initialMsg.id] : []);
    }, []);

    const toggleSelectId = useCallback((id) => {
        setSelectedIds((prev) => (prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id]));
    }, []);

    const handleBulkCopy = useCallback(
        async (messages) => {
            const chosen = messages.filter((m) => selectedIds.includes(m.id));
            const text = chosen
                .map((m) => `[${m.sender_name}] ${m.body || m.attachment_name || m.ref_label || ''}`)
                .join('\n');
            if (!text) return;
            try {
                await navigator.clipboard.writeText(text);
                onToast?.(`${chosen.length} pesan disalin.`);
                setSelectMode(false);
                setSelectedIds([]);
            } catch {
                onToast?.('Gagal menyalin pesan.');
            }
        },
        [selectedIds, onToast]
    );

    const handleBulkDelete = useCallback(async () => {
        if (selectedIds.length === 0) return;
        try {
            const res = await fetch('/admin/chat-api/messages/bulk-delete', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    Accept: 'application/json',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ message_ids: selectedIds }),
            });
            const data = await res.json();
            if (res.ok && Array.isArray(data.deleted_ids)) {
                const deleted = new Set(data.deleted_ids);
                setMessages((prev) => prev.filter((m) => !deleted.has(m.id)));
                setSelectMode(false);
                setSelectedIds([]);
            }
        } catch {
            onToast?.('Gagal menghapus pesan.');
        }
    }, [selectedIds, csrfToken, setMessages, onToast]);

    return {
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
    };
}
