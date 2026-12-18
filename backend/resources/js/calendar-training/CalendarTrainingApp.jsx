import React, { useCallback, useEffect, useMemo, useState } from 'react';
import {
    Building2,
    Calendar as CalendarIcon,
    Check,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    Clock,
    ExternalLink,
    Loader2,
    Mail,
    MapPin,
    Plus,
    RefreshCw,
    Users,
    X,
    XCircle,
} from 'lucide-react';

const MONTHS_ID = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];
const MONTHS_ZH = [
    '一月',
    '二月',
    '三月',
    '四月',
    '五月',
    '六月',
    '七月',
    '八月',
    '九月',
    '十月',
    '十一月',
    '十二月',
];
const DAYS_ID = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
const DAYS_ZH = ['周一', '周二', '周三', '周四', '周五', '周六', '周日'];

function toDateKey(d) {
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${y}-${m}-${day}`;
}

function formatTime(iso) {
    if (!iso) return '-';
    const d = new Date(iso);
    return d.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    });
}

function formatDateTime(iso) {
    if (!iso) return '-';
    const d = new Date(iso);
    return d.toLocaleString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    });
}

function getMonday(date) {
    const d = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    const day = d.getDay();
    const diff = day === 0 ? -6 : 1 - day;
    d.setDate(d.getDate() + diff);
    return d;
}

function addDays(date, days) {
    const d = new Date(date.getFullYear(), date.getMonth(), date.getDate());
    d.setDate(d.getDate() + days);
    return d;
}

export default function CalendarTrainingApp({
    locale = 'id',
    rooms = [],
    karyawans = [],
    todayEvents = [],
    stats = { todayCount: 0, pendingCount: 0, approvedCount: 0 },
    endpoints = {},
    csrfToken = '',
}) {
    const isZh = locale === 'zh_CN';
    const months = isZh ? MONTHS_ZH : MONTHS_ID;
    const dayNames = isZh ? DAYS_ZH : DAYS_ID;

    const [viewMode, setViewMode] = useState('month'); // month | week | agenda
    const [cursorDate, setCursorDate] = useState(() => new Date());
    const [selectedRoom, setSelectedRoom] = useState(''); // '' | 'custom' | room.id
    const [includePending, setIncludePending] = useState(true);
    const [events, setEvents] = useState([]);
    const [loading, setLoading] = useState(true);
    const [activeEvent, setActiveEvent] = useState(null);
    const [actionLoading, setActionLoading] = useState(false);
    const [rejectMode, setRejectMode] = useState(false);
    const [rejectNote, setRejectNote] = useState('');
    const [toast, setToast] = useState(null);

    // Quick Create Modal (klik tanggal di kalender)
    const [createModalDate, setCreateModalDate] = useState(null);
    const [createSaving, setCreateSaving] = useState(false);
    const [createError, setCreateError] = useState(null);
    const [createForm, setCreateForm] = useState({
        kind: 'training',
        title: '',
        karyawan_id: karyawans[0]?.id ? String(karyawans[0].id) : '',
        type: 'internal',
        room_id: rooms[0]?.id ? String(rooms[0].id) : 'custom',
        room_name_custom: '',
        start_time: '09:00',
        end_time: '11:00',
        status: 'approved',
        description: '',
    });

    const openCreateForDate = (dateObj) => {
        const dateKey = toDateKey(dateObj);
        setCreateModalDate(dateKey);
        setCreateError(null);
        setCreateForm((prev) => ({
            ...prev,
            title: '',
            description: '',
            room_id:
                selectedRoom !== ''
                    ? String(selectedRoom)
                    : prev.room_id || (rooms[0]?.id ? String(rooms[0].id) : 'custom'),
        }));
    };

    const handleCreateSubmit = async (e) => {
        e.preventDefault();
        if (!createModalDate || !endpoints.storeUrl) return;
        setCreateError(null);
        setCreateSaving(true);

        try {
            const res = await fetch(endpoints.storeUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    ...createForm,
                    start_time: `${createModalDate} ${createForm.start_time}:00`,
                    end_time: `${createModalDate} ${createForm.end_time}:00`,
                }),
            });

            const json = await res.json();
            if (!res.ok || !json.success) {
                const firstErr =
                    json?.errors && Object.values(json.errors).flat()[0];
                setCreateError(
                    firstErr || json.message || 'Gagal menyimpan jadwal.',
                );
                return;
            }

            showToast('success', json.message);
            setCreateModalDate(null);
            fetchEvents();
        } catch {
            setCreateError('Terjadi kesalahan jaringan.');
        } finally {
            setCreateSaving(false);
        }
    };

    const showToast = (type, message) => {
        setToast({ type, message });
        setTimeout(() => setToast(null), 4500);
    };

    const dateRange = useMemo(() => {
        if (viewMode === 'week') {
            const start = getMonday(cursorDate);
            const end = addDays(start, 7);
            return { start, end };
        }
        const firstOfMonth = new Date(
            cursorDate.getFullYear(),
            cursorDate.getMonth(),
            1,
        );
        const start = getMonday(firstOfMonth);
        const end = addDays(start, 42);
        return { start, end };
    }, [cursorDate, viewMode]);

    const fetchEvents = useCallback(async () => {
        if (!endpoints.eventsUrl) return;
        setLoading(true);
        try {
            const params = new URLSearchParams({
                start: dateRange.start.toISOString(),
                end: dateRange.end.toISOString(),
                include_pending: includePending ? '1' : '0',
            });
            if (selectedRoom !== '') {
                params.set('room_id', String(selectedRoom));
            }
            const res = await fetch(
                `${endpoints.eventsUrl}?${params.toString()}`,
                {
                    headers: { Accept: 'application/json' },
                },
            );
            if (!res.ok) throw new Error('Gagal memuat jadwal.');
            const data = await res.json();
            setEvents(Array.isArray(data) ? data : []);
        } catch (err) {
            showToast(
                'error',
                isZh ? '无法加载日程数据。' : 'Gagal memuat data kalender.',
            );
        } finally {
            setLoading(false);
        }
    }, [
        dateRange.end,
        dateRange.start,
        endpoints.eventsUrl,
        includePending,
        isZh,
        selectedRoom,
    ]);

    useEffect(() => {
        fetchEvents();
    }, [fetchEvents]);

    // Group events by YYYY-MM-DD (supporting multi-day span)
    const eventsByDay = useMemo(() => {
        const map = {};
        for (const ev of events) {
            const s = new Date(ev.start);
            const e = new Date(ev.end || ev.start);
            const cur = new Date(s.getFullYear(), s.getMonth(), s.getDate());
            const last = new Date(e.getFullYear(), e.getMonth(), e.getDate());
            let guard = 0;
            while (cur <= last && guard < 31) {
                const key = toDateKey(cur);
                if (!map[key]) map[key] = [];
                map[key].push(ev);
                cur.setDate(cur.getDate() + 1);
                guard++;
            }
        }
        return map;
    }, [events]);

    const monthGridDays = useMemo(() => {
        const arr = [];
        for (let i = 0; i < 42; i++) {
            arr.push(addDays(dateRange.start, i));
        }
        return arr;
    }, [dateRange.start]);

    const weekDays = useMemo(() => {
        const mon = getMonday(cursorDate);
        return Array.from({ length: 7 }, (_, i) => addDays(mon, i));
    }, [cursorDate]);

    const handlePrev = () => {
        if (viewMode === 'week') {
            setCursorDate((d) => addDays(d, -7));
        } else {
            setCursorDate(
                (d) => new Date(d.getFullYear(), d.getMonth() - 1, 1),
            );
        }
    };

    const handleNext = () => {
        if (viewMode === 'week') {
            setCursorDate((d) => addDays(d, 7));
        } else {
            setCursorDate(
                (d) => new Date(d.getFullYear(), d.getMonth() + 1, 1),
            );
        }
    };

    const handleToday = () => setCursorDate(new Date());

    const openEventModal = (ev) => {
        setActiveEvent(ev);
        setRejectMode(false);
        setRejectNote('');
    };

    const handleApprove = async (id) => {
        setActionLoading(true);
        try {
            const res = await fetch(`${endpoints.approveBaseUrl}/${id}`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                showToast('error', json.message || 'Gagal menyetujui jadwal.');
                return;
            }
            showToast('success', json.message);
            setActiveEvent(null);
            fetchEvents();
        } catch {
            showToast('error', 'Terjadi kesalahan jaringan.');
        } finally {
            setActionLoading(false);
        }
    };

    const handleReject = async (id) => {
        if (!rejectNote.trim()) {
            showToast(
                'error',
                isZh ? '请填写拒绝原因。' : 'Alasan penolakan wajib diisi.',
            );
            return;
        }
        setActionLoading(true);
        try {
            const res = await fetch(`${endpoints.rejectBaseUrl}/${id}`, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ admin_note: rejectNote.trim() }),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                showToast('error', json.message || 'Gagal menolak jadwal.');
                return;
            }
            showToast('success', json.message);
            setActiveEvent(null);
            fetchEvents();
        } catch {
            showToast('error', 'Terjadi kesalahan jaringan.');
        } finally {
            setActionLoading(false);
        }
    };

    const todayKey = toDateKey(new Date());
    const currentMonthIdx = cursorDate.getMonth();
    const headerTitle = `${months[currentMonthIdx]} ${cursorDate.getFullYear()}`;

    const pendingTotal = useMemo(
        () =>
            events.filter((e) => e.extendedProps?.status === 'pending').length,
        [events],
    );

    return (
        <div className="space-y-5">
            {/* Toast */}
            {toast && (
                <div
                    role="alert"
                    className={`flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-xs font-semibold shadow-sm ${
                        toast.type === 'success'
                            ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-800/50 dark:bg-emerald-950/60 dark:text-emerald-200'
                            : 'border-rose-200 bg-rose-50 text-rose-800 dark:border-rose-800/50 dark:bg-rose-950/60 dark:text-rose-200'
                    }`}
                >
                    <span>{toast.message}</span>
                    <button
                        type="button"
                        onClick={() => setToast(null)}
                        className="cursor-pointer opacity-70 hover:opacity-100"
                    >
                        <X className="size-4" />
                    </button>
                </div>
            )}

            {/* Top Compact Stats */}
            <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div className="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs dark:border-white/10 dark:bg-gray-900">
                    <div>
                        <p className="text-xs font-medium text-slate-500 dark:text-slate-400">
                            {isZh ? '今日日程' : 'Agenda Hari Ini'}
                        </p>
                        <p className="mt-1 text-2xl font-bold text-slate-900 dark:text-white">
                            {stats.todayCount}
                        </p>
                    </div>
                    <div className="flex size-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-500/15 dark:text-blue-400">
                        <CalendarIcon className="size-5" />
                    </div>
                </div>

                <div className="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs dark:border-white/10 dark:bg-gray-900">
                    <div>
                        <p className="text-xs font-medium text-slate-500 dark:text-slate-400">
                            {isZh ? '待审批申请' : 'Menunggu Persetujuan'}
                        </p>
                        <p className="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400">
                            {stats.pendingCount}
                        </p>
                    </div>
                    <div className="flex size-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400">
                        <Clock className="size-5" />
                    </div>
                </div>

                <div className="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs dark:border-white/10 dark:bg-gray-900">
                    <div>
                        <p className="text-xs font-medium text-slate-500 dark:text-slate-400">
                            {isZh ? '已批准总计' : 'Jadwal Disetujui'}
                        </p>
                        <p className="mt-1 text-2xl font-bold text-emerald-600 dark:text-emerald-400">
                            {stats.approvedCount}
                        </p>
                    </div>
                    <div className="flex size-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 dark:text-emerald-400">
                        <CheckCircle2 className="size-5" />
                    </div>
                </div>
            </div>

            {/* Room Filter Pills + Toolbar */}
            <div className="rounded-2xl border border-slate-200/90 bg-white px-4 py-3 shadow-2xs dark:border-white/10 dark:bg-gray-900">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    {/* Month Nav */}
                    <div className="flex items-center gap-3">
                        <div className="inline-flex items-center divide-x divide-slate-200 overflow-hidden rounded-xl border border-slate-200 bg-slate-50/70 dark:divide-white/10 dark:border-white/10 dark:bg-white/5">
                            <button
                                type="button"
                                onClick={handlePrev}
                                aria-label={isZh ? '上一页' : 'Sebelumnya'}
                                className="flex h-8 w-8 cursor-pointer items-center justify-center text-slate-600 transition hover:bg-white hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white"
                            >
                                <ChevronLeft className="size-4" />
                            </button>
                            <button
                                type="button"
                                onClick={handleToday}
                                className="h-8 cursor-pointer px-3 text-xs font-semibold text-slate-700 transition hover:bg-white hover:text-slate-900 dark:text-slate-200 dark:hover:bg-white/10 dark:hover:text-white"
                            >
                                {isZh ? '今天' : 'Hari Ini'}
                            </button>
                            <button
                                type="button"
                                onClick={handleNext}
                                aria-label={isZh ? '下一页' : 'Berikutnya'}
                                className="flex h-8 w-8 cursor-pointer items-center justify-center text-slate-600 transition hover:bg-white hover:text-slate-900 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white"
                            >
                                <ChevronRight className="size-4" />
                            </button>
                        </div>
                        <div className="flex items-center gap-2">
                            <h2 className="text-base font-bold tracking-tight text-slate-900 sm:text-lg dark:text-white">
                                {headerTitle}
                            </h2>
                            {loading && (
                                <Loader2 className="size-4 animate-spin text-blue-600" />
                            )}
                        </div>
                    </div>

                    {/* View Switcher + Pending Toggle */}
                    <div className="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            onClick={() => setIncludePending((prev) => !prev)}
                            className={`inline-flex h-8 cursor-pointer items-center gap-1.5 rounded-xl border px-3 text-xs font-semibold transition ${
                                includePending
                                    ? 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300'
                                    : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:bg-gray-800 dark:text-slate-300 dark:hover:bg-white/5'
                            }`}
                        >
                            <span
                                className={`size-2 rounded-full ${
                                    includePending
                                        ? 'bg-amber-500'
                                        : 'bg-slate-300 dark:bg-slate-600'
                                }`}
                            />
                            <span>
                                {isZh ? '显示待审批' : 'Tampilkan Pending'}
                            </span>
                            {pendingTotal > 0 && (
                                <span
                                    className={`rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none ${
                                        includePending
                                            ? 'bg-amber-200/70 text-amber-900 dark:bg-amber-400/20 dark:text-amber-200'
                                            : 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300'
                                    }`}
                                >
                                    {pendingTotal}
                                </span>
                            )}
                        </button>

                        <div className="inline-flex h-8 items-center rounded-xl bg-slate-100 p-0.5 dark:bg-gray-800">
                            {[
                                { id: 'month', label: isZh ? '月' : 'Bulan' },
                                { id: 'week', label: isZh ? '周' : 'Minggu' },
                                { id: 'agenda', label: isZh ? '日程' : 'Agenda' },
                            ].map((tab) => (
                                <button
                                    key={tab.id}
                                    type="button"
                                    onClick={() => setViewMode(tab.id)}
                                    className={`cursor-pointer rounded-lg px-3 py-1 text-xs font-semibold transition ${
                                        viewMode === tab.id
                                            ? 'bg-white text-blue-600 shadow-2xs dark:bg-gray-900 dark:text-blue-400'
                                            : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'
                                    }`}
                                >
                                    {tab.label}
                                </button>
                            ))}
                        </div>

                        <button
                            type="button"
                            onClick={fetchEvents}
                            title={isZh ? '刷新' : 'Muat Ulang'}
                            aria-label={isZh ? '刷新' : 'Muat Ulang'}
                            className="flex size-8 cursor-pointer items-center justify-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5"
                        >
                            <RefreshCw className="size-3.5" />
                        </button>
                    </div>
                </div>

                {/* Room Filter Pills */}
                <div className="mt-3 flex flex-wrap items-center gap-1.5 border-t border-slate-100 pt-2.5 dark:border-white/5">
                    <button
                        type="button"
                        onClick={() => setSelectedRoom('')}
                        className={`cursor-pointer rounded-full px-3 py-1 text-xs font-semibold transition ${
                            selectedRoom === ''
                                ? 'bg-blue-600 text-white shadow-2xs'
                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70 dark:bg-gray-800 dark:text-slate-300 dark:hover:bg-gray-700'
                        }`}
                    >
                        {isZh ? '全部场地' : 'Semua Ruangan'}
                    </button>

                    {rooms.map((room) => {
                        const active = String(selectedRoom) === String(room.id);
                        return (
                            <button
                                key={room.id}
                                type="button"
                                onClick={() => setSelectedRoom(room.id)}
                                className={`inline-flex cursor-pointer items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold transition ${
                                    active
                                        ? 'bg-slate-900 text-white shadow-2xs dark:bg-white dark:text-slate-900'
                                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200/70 dark:bg-gray-800 dark:text-slate-200 dark:hover:bg-gray-700'
                                }`}
                            >
                                <span
                                    style={{ backgroundColor: room.color }}
                                    className="size-2 rounded-full"
                                />
                                <span>{room.name}</span>
                            </button>
                        );
                    })}

                    <button
                        type="button"
                        onClick={() => setSelectedRoom('custom')}
                        className={`cursor-pointer rounded-full px-3 py-1 text-xs font-semibold transition ${
                            selectedRoom === 'custom'
                                ? 'bg-slate-800 text-white shadow-2xs dark:bg-white dark:text-slate-900'
                                : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70 dark:bg-gray-800 dark:text-slate-300 dark:hover:bg-gray-700'
                        }`}
                    >
                        {isZh ? '特殊场地' : 'Ruangan Khusus'}
                    </button>
                </div>
            </div>

            {/* Main Grid: Calendar (8 cols) + Sidebar (4 cols) */}
            <div className="grid gap-5 lg:grid-cols-12">
                <div className="lg:col-span-8">
                    {/* MONTH VIEW */}
                    {viewMode === 'month' && (
                        <div className="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs dark:border-white/10 dark:bg-gray-900">
                            <div className="grid grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:border-white/10 dark:bg-gray-800/70 dark:text-slate-400">
                                {dayNames.map((d) => (
                                    <div key={d} className="py-2.5">
                                        {d}
                                    </div>
                                ))}
                            </div>
                            <div className="grid grid-cols-7 divide-x divide-y divide-slate-100 dark:divide-white/5">
                                {monthGridDays.map((day) => {
                                    const key = toDateKey(day);
                                    const isCurrentMonth =
                                        day.getMonth() === currentMonthIdx;
                                    const isToday = key === todayKey;
                                    const dayEvents = eventsByDay[key] || [];

                                    return (
                                        <div
                                            key={key}
                                            onClick={() => openCreateForDate(day)}
                                            title={
                                                isZh
                                                    ? '点击日期添加日程'
                                                    : 'Klik tanggal untuk ajukan Training / Ruangan'
                                            }
                                            className={`group min-h-[104px] cursor-pointer p-1.5 transition ${
                                                isCurrentMonth
                                                    ? 'bg-white hover:bg-blue-50/35 dark:bg-gray-900 dark:hover:bg-white/[0.03]'
                                                    : 'bg-slate-50/70 text-slate-400 hover:bg-slate-100/70 dark:bg-gray-950/40'
                                            }`}
                                        >
                                            <div className="mb-1 flex items-center justify-between px-1">
                                                <span
                                                    className={`inline-flex size-6 items-center justify-center rounded-full text-xs font-semibold ${
                                                        isToday
                                                            ? 'bg-blue-600 text-white'
                                                            : isCurrentMonth
                                                              ? 'text-slate-700 dark:text-slate-200'
                                                              : 'text-slate-400'
                                                    }`}
                                                >
                                                    {day.getDate()}
                                                </span>
                                                <span className="inline-flex items-center gap-1">
                                                    {dayEvents.length > 0 && (
                                                        <span className="text-[10px] font-medium text-slate-400">
                                                            {dayEvents.length}
                                                        </span>
                                                    )}
                                                    <span className="hidden size-5 items-center justify-center rounded-md bg-blue-50 text-blue-600 group-hover:inline-flex dark:bg-blue-500/20 dark:text-blue-400">
                                                        <Plus className="size-3" />
                                                    </span>
                                                </span>
                                            </div>

                                            <div className="space-y-1">
                                                {dayEvents
                                                    .slice(0, 3)
                                                    .map((ev) => {
                                                        const isPending =
                                                            ev.extendedProps
                                                                ?.status ===
                                                            'pending';
                                                        const color =
                                                            ev.extendedProps
                                                                ?.room_color ||
                                                            '#3b82f6';
                                                        return (
                                                            <button
                                                                key={`${key}-${ev.id}`}
                                                                type="button"
                                                                onClick={(e) => {
                                                                    e.stopPropagation();
                                                                    openEventModal(
                                                                        ev,
                                                                    );
                                                                }}
                                                                style={{
                                                                    borderLeftColor:
                                                                        isPending
                                                                            ? '#d97706'
                                                                            : color,
                                                                }}
                                                                className={`block w-full cursor-pointer truncate rounded-md border border-l-[3px] px-1.5 py-1 text-left text-[11px] font-medium transition hover:shadow-xs ${
                                                                    isPending
                                                                        ? 'border-amber-200 bg-amber-50/90 text-amber-900 dark:border-amber-700/40 dark:bg-amber-950/40 dark:text-amber-200'
                                                                        : 'border-slate-200 bg-slate-50/70 text-slate-800 hover:bg-white dark:border-white/10 dark:bg-gray-800 dark:text-slate-100'
                                                                }`}
                                                            >
                                                                <span className="mr-1 font-mono text-[10px] opacity-70">
                                                                    {formatTime(
                                                                        ev.start,
                                                                    )}
                                                                </span>
                                                                {ev.title}
                                                            </button>
                                                        );
                                                    })}
                                                {dayEvents.length > 3 && (
                                                    <button
                                                        type="button"
                                                        onClick={(e) => {
                                                            e.stopPropagation();
                                                            openEventModal(
                                                                dayEvents[3],
                                                            );
                                                        }}
                                                        className="w-full cursor-pointer px-1 text-left text-[10px] font-semibold text-blue-600 hover:underline"
                                                    >
                                                        +{dayEvents.length - 3}{' '}
                                                        lainnya
                                                    </button>
                                                )}
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </div>
                    )}

                    {/* WEEK VIEW */}
                    {viewMode === 'week' && (
                        <div className="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-gray-900">
                            <div className="divide-y divide-slate-100 dark:divide-white/5">
                                {weekDays.map((day, idx) => {
                                    const key = toDateKey(day);
                                    const isToday = key === todayKey;
                                    const dayEvents = eventsByDay[key] || [];
                                    return (
                                        <div
                                            key={key}
                                            onClick={() =>
                                                openCreateForDate(day)
                                            }
                                            className={`group flex cursor-pointer flex-col gap-3 px-4 py-3.5 transition sm:flex-row sm:items-start ${
                                                isToday
                                                    ? 'bg-blue-50/50 hover:bg-blue-50/80 dark:bg-blue-950/20 dark:hover:bg-blue-950/30'
                                                    : 'hover:bg-slate-50/80 dark:hover:bg-white/[0.02]'
                                            }`}
                                        >
                                            {/* Date Column */}
                                            <div className="flex shrink-0 items-center justify-between sm:w-28 sm:flex-col sm:items-start sm:justify-start sm:gap-1">
                                                <div className="flex items-center gap-2.5">
                                                    <span
                                                        className={`inline-flex size-8 items-center justify-center rounded-full text-xs font-bold ${
                                                            isToday
                                                                ? 'bg-blue-600 text-white shadow-2xs'
                                                                : 'bg-slate-100 text-slate-700 dark:bg-gray-800 dark:text-slate-200'
                                                        }`}
                                                    >
                                                        {day.getDate()}
                                                    </span>
                                                    <div>
                                                        <p
                                                            className={`text-xs font-bold uppercase tracking-wide ${
                                                                isToday
                                                                    ? 'text-blue-600 dark:text-blue-400'
                                                                    : 'text-slate-700 dark:text-slate-300'
                                                            }`}
                                                        >
                                                            {dayNames[idx]}
                                                        </p>
                                                        {isToday && (
                                                            <span className="text-[10px] font-semibold text-blue-600 dark:text-blue-400">
                                                                {isZh
                                                                    ? '今天'
                                                                    : 'Hari Ini'}
                                                            </span>
                                                        )}
                                                    </div>
                                                </div>
                                                <span className="inline-flex items-center gap-1 rounded-lg bg-blue-50 px-2 py-0.5 text-[11px] font-semibold text-blue-600 opacity-0 transition group-hover:opacity-100 sm:hidden dark:bg-blue-950/40 dark:text-blue-400">
                                                    + {isZh ? '申请' : 'Ajukan'}
                                                </span>
                                            </div>

                                            {/* Events Column */}
                                            <div className="min-w-0 flex-1">
                                                {dayEvents.length === 0 ? (
                                                    <div className="flex h-8 items-center justify-between">
                                                        <span className="text-xs text-slate-400 dark:text-slate-500">
                                                            {isZh
                                                                ? '暂无安排'
                                                                : 'Tidak ada jadwal'}
                                                        </span>
                                                        <span className="hidden items-center gap-1 rounded-lg px-2 py-1 text-[11px] font-semibold text-blue-600 opacity-0 transition group-hover:opacity-100 sm:inline-flex dark:text-blue-400">
                                                            +{' '}
                                                            {isZh
                                                                ? '点击申请'
                                                                : 'Ajukan di tanggal ini'}
                                                        </span>
                                                    </div>
                                                ) : (
                                                    <div className="space-y-1.5">
                                                        {dayEvents.map((ev) => {
                                                            const isPending =
                                                                ev.extendedProps
                                                                    ?.status ===
                                                                'pending';
                                                            const color =
                                                                ev.extendedProps
                                                                    ?.room_color ||
                                                                '#3b82f6';
                                                            return (
                                                                <button
                                                                    key={ev.id}
                                                                    type="button"
                                                                    onClick={(
                                                                        e,
                                                                    ) => {
                                                                        e.stopPropagation();
                                                                        openEventModal(
                                                                            ev,
                                                                        );
                                                                    }}
                                                                    className={`flex w-full cursor-pointer items-center gap-3 rounded-xl px-3 py-2 text-left transition ${
                                                                        isPending
                                                                            ? 'bg-amber-50/80 hover:bg-amber-100/70 dark:bg-amber-950/30 dark:hover:bg-amber-950/50'
                                                                            : 'bg-slate-50/90 hover:bg-slate-100 dark:bg-gray-800/70 dark:hover:bg-gray-800'
                                                                    }`}
                                                                >
                                                                    <span
                                                                        style={{
                                                                            backgroundColor:
                                                                                isPending
                                                                                    ? '#d97706'
                                                                                    : color,
                                                                        }}
                                                                        className="h-7 w-1 shrink-0 rounded-full"
                                                                    />
                                                                    <span className="w-24 shrink-0 font-mono text-xs font-medium text-slate-500 dark:text-slate-400">
                                                                        {formatTime(
                                                                            ev.start,
                                                                        )}{' '}
                                                                        –{' '}
                                                                        {formatTime(
                                                                            ev.end,
                                                                        )}
                                                                    </span>
                                                                    <div className="min-w-0 flex-1">
                                                                        <p className="truncate text-xs font-bold text-slate-900 dark:text-white">
                                                                            {
                                                                                ev.title
                                                                            }
                                                                        </p>
                                                                        <p className="truncate text-[11px] text-slate-500 dark:text-slate-400">
                                                                            {
                                                                                ev
                                                                                    .extendedProps
                                                                                    ?.room
                                                                            }
                                                                            {ev
                                                                                .extendedProps
                                                                                ?.requester
                                                                                ? ` · ${ev.extendedProps.requester}`
                                                                                : ''}
                                                                        </p>
                                                                    </div>
                                                                    <span
                                                                        className={`shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset ${
                                                                            isPending
                                                                                ? 'bg-amber-50 text-amber-700 ring-amber-200/70 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20'
                                                                                : 'bg-emerald-50 text-emerald-700 ring-emerald-200/70 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20'
                                                                        }`}
                                                                    >
                                                                        {isPending
                                                                            ? 'Pending'
                                                                            : 'Approved'}
                                                                    </span>
                                                                </button>
                                                            );
                                                        })}
                                                    </div>
                                                )}
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        </div>
                    )}

                    {/* AGENDA VIEW */}
                    {viewMode === 'agenda' && (
                        <div className="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs dark:border-white/10 dark:bg-gray-900">
                            {events.length === 0 ? (
                                <p className="py-12 text-center text-sm text-slate-400">
                                    {isZh
                                        ? '该时间段内暂无日程。'
                                        : 'Tidak ada jadwal pada rentang waktu ini.'}
                                </p>
                            ) : (
                                events.map((ev) => {
                                    const isPending =
                                        ev.extendedProps?.status === 'pending';
                                    return (
                                        <div
                                            key={ev.id}
                                            onClick={() => openEventModal(ev)}
                                            className="flex cursor-pointer flex-col justify-between gap-3 rounded-xl border border-slate-200 p-3.5 transition hover:border-blue-300 hover:bg-slate-50/60 sm:flex-row sm:items-center dark:border-white/10 dark:hover:bg-white/5"
                                        >
                                            <div className="flex items-start gap-3">
                                                <span
                                                    style={{
                                                        backgroundColor:
                                                            ev.extendedProps
                                                                ?.room_color ||
                                                            '#3b82f6',
                                                    }}
                                                    className="mt-1.5 size-2.5 shrink-0 rounded-full"
                                                />
                                                <div>
                                                    <div className="flex flex-wrap items-center gap-2">
                                                        <span className="font-mono text-xs font-semibold text-blue-600 dark:text-blue-400">
                                                            {formatDateTime(
                                                                ev.start,
                                                            )}{' '}
                                                            –{' '}
                                                            {formatTime(ev.end)}
                                                        </span>
                                                        <span
                                                            className={`rounded-full px-2 py-0.5 text-[10px] font-bold ${
                                                                isPending
                                                                    ? 'bg-amber-100 text-amber-800'
                                                                    : 'bg-emerald-100 text-emerald-800'
                                                            }`}
                                                        >
                                                            {isPending
                                                                ? 'Pending'
                                                                : 'Approved'}
                                                        </span>
                                                    </div>
                                                    <h3 className="mt-0.5 text-sm font-bold text-slate-900 dark:text-white">
                                                        {ev.title}
                                                    </h3>
                                                    <p className="text-xs text-slate-500">
                                                        {ev.extendedProps?.room}{' '}
                                                        ·{' '}
                                                        {
                                                            ev.extendedProps
                                                                ?.requester
                                                        }
                                                    </p>
                                                </div>
                                            </div>

                                            <span className="text-xs font-semibold text-blue-600">
                                                {isZh ? '查看详情' : 'Detail →'}
                                            </span>
                                        </div>
                                    );
                                })
                            )}
                        </div>
                    )}
                </div>

                {/* RIGHT SIDEBAR: Room Availability + Today Agenda */}
                <div className="space-y-4 lg:col-span-4">
                    {/* Room Availability */}
                    <div className="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-gray-900">
                        <div className="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-white/5">
                            <h3 className="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                <Building2 className="size-4 text-blue-600" />
                                {isZh ? '当前场地状态' : 'Ketersediaan Sekarang'}
                            </h3>
                            <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                {rooms.length}
                            </span>
                        </div>
                        <div className="divide-y divide-slate-100 dark:divide-white/5">
                            {rooms.length === 0 ? (
                                <p className="px-4 py-6 text-center text-xs text-slate-400">
                                    Belum ada ruangan aktif.
                                </p>
                            ) : (
                                rooms.map((room) => (
                                    <div
                                        key={room.id}
                                        className="px-4 py-3 transition hover:bg-slate-50/70 dark:hover:bg-white/[0.02]"
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <div className="flex min-w-0 items-center gap-2">
                                                <span
                                                    style={{
                                                        backgroundColor:
                                                            room.color,
                                                    }}
                                                    className="size-2.5 shrink-0 rounded-full"
                                                />
                                                <span className="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                    {room.name}
                                                </span>
                                            </div>
                                            <span
                                                className={`inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset ${
                                                    room.is_occupied
                                                        ? 'bg-rose-50 text-rose-700 ring-rose-200/70 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-500/20'
                                                        : 'bg-emerald-50 text-emerald-700 ring-emerald-200/70 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20'
                                                }`}
                                            >
                                                <span
                                                    className={`size-1.5 rounded-full ${
                                                        room.is_occupied
                                                            ? 'bg-rose-500'
                                                            : 'bg-emerald-500'
                                                    }`}
                                                />
                                                {room.is_occupied
                                                    ? isZh
                                                        ? '使用中'
                                                        : 'Dipakai'
                                                    : isZh
                                                      ? '空闲'
                                                      : 'Tersedia'}
                                            </span>
                                        </div>
                                        <div className="mt-1 flex items-center gap-3 pl-4.5 text-xs text-slate-500 dark:text-slate-400">
                                            {room.capacity && (
                                                <span className="inline-flex items-center gap-1">
                                                    <Users className="size-3" />
                                                    {room.capacity} org
                                                </span>
                                            )}
                                            {room.location && (
                                                <span className="inline-flex truncate items-center gap-1">
                                                    <MapPin className="size-3" />
                                                    {room.location}
                                                </span>
                                            )}
                                        </div>
                                        {room.is_occupied &&
                                            room.current_booking_title && (
                                                <div className="mt-1.5 flex items-center gap-1.5 pl-4.5 text-xs text-rose-600 dark:text-rose-400">
                                                    <Clock className="size-3 shrink-0" />
                                                    <span className="truncate font-medium">
                                                        {
                                                            room.current_booking_title
                                                        }
                                                    </span>
                                                    <span className="shrink-0 text-rose-500/80">
                                                        · s/d{' '}
                                                        {
                                                            room.current_booking_end
                                                        }
                                                    </span>
                                                </div>
                                            )}
                                    </div>
                                ))
                            )}
                        </div>
                    </div>

                    {/* Today's Agenda */}
                    <div className="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-2xs dark:border-white/10 dark:bg-gray-900">
                        <div className="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-white/5">
                            <h3 className="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                <Clock className="size-4 text-emerald-600" />
                                {isZh ? '今日日程' : 'Agenda Hari Ini'}
                            </h3>
                            <span className="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-600 dark:bg-white/10 dark:text-slate-300">
                                {todayEvents.length}
                            </span>
                        </div>
                        <div className="divide-y divide-slate-100 dark:divide-white/5">
                            {todayEvents.length === 0 ? (
                                <p className="px-4 py-6 text-center text-xs text-slate-400">
                                    {isZh
                                        ? '今日暂无日程安排。'
                                        : 'Tidak ada jadwal hari ini.'}
                                </p>
                            ) : (
                                todayEvents.map((ev) => {
                                    const matchedEvent = events.find(
                                        (item) =>
                                            String(item.id) === String(ev.id),
                                    );
                                    return (
                                        <div
                                            key={ev.id}
                                            onClick={() =>
                                                matchedEvent &&
                                                openEventModal(matchedEvent)
                                            }
                                            className={`flex items-stretch gap-3 px-4 py-3 transition ${
                                                matchedEvent
                                                    ? 'cursor-pointer hover:bg-slate-50/80 dark:hover:bg-white/[0.02]'
                                                    : ''
                                            }`}
                                        >
                                            <span
                                                style={{
                                                    backgroundColor:
                                                        ev.room_color ||
                                                        '#3b82f6',
                                                }}
                                                className="w-1 shrink-0 rounded-full"
                                            />
                                            <div className="min-w-0 flex-1">
                                                <div className="flex items-center justify-between gap-2">
                                                    <span className="font-mono text-xs font-medium text-slate-500 dark:text-slate-400">
                                                        {ev.start_time} –{' '}
                                                        {ev.end_time}
                                                    </span>
                                                    <span
                                                        className={`rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1 ring-inset ${
                                                            ev.status ===
                                                            'pending'
                                                                ? 'bg-amber-50 text-amber-700 ring-amber-200/70 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20'
                                                                : 'bg-emerald-50 text-emerald-700 ring-emerald-200/70 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20'
                                                        }`}
                                                    >
                                                        {ev.status === 'pending'
                                                            ? 'Pending'
                                                            : 'Approved'}
                                                    </span>
                                                </div>
                                                <p className="mt-1 truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                    {ev.title}
                                                </p>
                                                <p className="mt-0.5 truncate text-xs text-slate-500 dark:text-slate-400">
                                                    {ev.room} · {ev.requester}
                                                </p>
                                            </div>
                                        </div>
                                    );
                                })
                            )}
                        </div>
                    </div>
                </div>
            </div>

            {/* Quick Create Booking / Training Modal (from clicking date) */}
            {createModalDate && (
                <div
                    role="dialog"
                    aria-modal="true"
                    onClick={() => setCreateModalDate(null)}
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs"
                >
                    <form
                        onSubmit={handleCreateSubmit}
                        onClick={(e) => e.stopPropagation()}
                        className="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-white/10 dark:bg-gray-900"
                    >
                        <div className="flex items-start justify-between gap-3 border-b border-slate-100 pb-4 dark:border-white/10">
                            <div>
                                <p className="text-[11px] font-bold uppercase tracking-wider text-blue-600">
                                    {createModalDate}
                                </p>
                                <h3 className="mt-0.5 text-base font-bold text-slate-900 dark:text-white">
                                    {isZh
                                        ? '新增培训 / 场地预约'
                                        : 'Ajukan Training / Booking Ruangan'}
                                </h3>
                            </div>
                            <button
                                type="button"
                                onClick={() => setCreateModalDate(null)}
                                className="flex size-8 cursor-pointer items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5"
                            >
                                <X className="size-4" />
                            </button>
                        </div>

                        {createError && (
                            <div className="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700">
                                {createError}
                            </div>
                        )}

                        <div className="mt-4 space-y-3.5 text-xs">
                            <div className="grid grid-cols-2 gap-2 rounded-xl bg-slate-100 p-1 dark:bg-gray-800">
                                {[
                                    {
                                        id: 'training',
                                        label: isZh ? '培训申请' : 'Training',
                                    },
                                    {
                                        id: 'room',
                                        label: isZh
                                            ? '场地预约'
                                            : 'Booking Ruangan',
                                    },
                                ].map((opt) => (
                                    <button
                                        key={opt.id}
                                        type="button"
                                        onClick={() =>
                                            setCreateForm((p) => ({
                                                ...p,
                                                kind: opt.id,
                                            }))
                                        }
                                        className={`cursor-pointer rounded-lg py-2 font-semibold transition ${
                                            createForm.kind === opt.id
                                                ? 'bg-white text-blue-600 shadow-2xs dark:bg-gray-900 dark:text-blue-400'
                                                : 'text-slate-600 dark:text-slate-300'
                                        }`}
                                    >
                                        {opt.label}
                                    </button>
                                ))}
                            </div>

                            <div>
                                <label className="mb-1 block font-semibold text-slate-700 dark:text-slate-300">
                                    Judul Kegiatan *
                                </label>
                                <input
                                    type="text"
                                    required
                                    value={createForm.title}
                                    onChange={(e) =>
                                        setCreateForm((p) => ({
                                            ...p,
                                            title: e.target.value,
                                        }))
                                    }
                                    placeholder={
                                        createForm.kind === 'training'
                                            ? 'Misal: Pelatihan K3 / SOP Produksi'
                                            : 'Misal: Rapat Evaluasi Departemen'
                                    }
                                    className="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-900 outline-none focus:border-blue-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                />
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label className="mb-1 block font-semibold text-slate-700 dark:text-slate-300">
                                        Pemohon / PIC *
                                    </label>
                                    <select
                                        required
                                        value={createForm.karyawan_id}
                                        onChange={(e) =>
                                            setCreateForm((p) => ({
                                                ...p,
                                                karyawan_id: e.target.value,
                                            }))
                                        }
                                        className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-900 outline-none focus:border-blue-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                    >
                                        {karyawans.map((k) => (
                                            <option key={k.id} value={k.id}>
                                                {k.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div>
                                    <label className="mb-1 block font-semibold text-slate-700 dark:text-slate-300">
                                        Ruangan
                                    </label>
                                    <select
                                        value={createForm.room_id}
                                        onChange={(e) =>
                                            setCreateForm((p) => ({
                                                ...p,
                                                room_id: e.target.value,
                                            }))
                                        }
                                        className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-900 outline-none focus:border-blue-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                    >
                                        {rooms.map((r) => (
                                            <option key={r.id} value={r.id}>
                                                {r.name}
                                            </option>
                                        ))}
                                        <option value="custom">
                                            Ruangan Khusus / Lainnya
                                        </option>
                                    </select>
                                </div>
                            </div>

                            {createForm.room_id === 'custom' && (
                                <div>
                                    <label className="mb-1 block font-semibold text-slate-700 dark:text-slate-300">
                                        Nama Ruangan Khusus
                                    </label>
                                    <input
                                        type="text"
                                        value={createForm.room_name_custom}
                                        onChange={(e) =>
                                            setCreateForm((p) => ({
                                                ...p,
                                                room_name_custom: e.target.value,
                                            }))
                                        }
                                        placeholder="Misal: Ruang Meeting Lantai 3"
                                        className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-900 outline-none focus:border-blue-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                    />
                                </div>
                            )}

                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                <div>
                                    <label className="mb-1 block font-semibold text-slate-700 dark:text-slate-300">
                                        Jam Mulai *
                                    </label>
                                    <input
                                        type="time"
                                        required
                                        value={createForm.start_time}
                                        onChange={(e) =>
                                            setCreateForm((p) => ({
                                                ...p,
                                                start_time: e.target.value,
                                            }))
                                        }
                                        className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-900 outline-none focus:border-blue-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block font-semibold text-slate-700 dark:text-slate-300">
                                        Jam Selesai *
                                    </label>
                                    <input
                                        type="time"
                                        required
                                        value={createForm.end_time}
                                        onChange={(e) =>
                                            setCreateForm((p) => ({
                                                ...p,
                                                end_time: e.target.value,
                                            }))
                                        }
                                        className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-900 outline-none focus:border-blue-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                    />
                                </div>
                                <div className="col-span-2 sm:col-span-1">
                                    <label className="mb-1 block font-semibold text-slate-700 dark:text-slate-300">
                                        Status
                                    </label>
                                    <select
                                        value={createForm.status}
                                        onChange={(e) =>
                                            setCreateForm((p) => ({
                                                ...p,
                                                status: e.target.value,
                                            }))
                                        }
                                        className="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-900 outline-none focus:border-blue-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                    >
                                        <option value="approved">
                                            Langsung Disetujui
                                        </option>
                                        <option value="pending">
                                            Pending (Review)
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label className="mb-1 block font-semibold text-slate-700 dark:text-slate-300">
                                    Catatan / Keterangan (Opsional)
                                </label>
                                <textarea
                                    rows={2}
                                    value={createForm.description}
                                    onChange={(e) =>
                                        setCreateForm((p) => ({
                                            ...p,
                                            description: e.target.value,
                                        }))
                                    }
                                    placeholder="Jumlah peserta atau kebutuhan proyektor..."
                                    className="w-full rounded-xl border border-slate-200 p-2.5 text-xs text-slate-900 outline-none focus:border-blue-500 dark:border-white/15 dark:bg-gray-800 dark:text-white"
                                />
                            </div>
                        </div>

                        <div className="mt-5 flex justify-end gap-2 border-t border-slate-100 pt-4 dark:border-white/10">
                            <button
                                type="button"
                                onClick={() => setCreateModalDate(null)}
                                className="cursor-pointer rounded-xl border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={createSaving}
                                className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700 disabled:opacity-60"
                            >
                                {createSaving ? (
                                    <Loader2 className="size-3.5 animate-spin" />
                                ) : (
                                    <Plus className="size-3.5" />
                                )}
                                Simpan Jadwal
                            </button>
                        </div>
                    </form>
                </div>
            )}

            {/* Event Detail & Approval Modal */}
            {activeEvent && (
                <div
                    role="dialog"
                    aria-modal="true"
                    onClick={() => setActiveEvent(null)}
                    className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/55 p-4 backdrop-blur-xs"
                >
                    <div
                        onClick={(e) => e.stopPropagation()}
                        className="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-white/10 dark:bg-gray-900"
                    >
                        <div className="flex items-start justify-between gap-3 border-b border-slate-100 pb-4 dark:border-white/10">
                            <div>
                                <span
                                    className={`inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold ${
                                        activeEvent.extendedProps?.status ===
                                        'pending'
                                            ? 'bg-amber-100 text-amber-800'
                                            : 'bg-emerald-100 text-emerald-800'
                                    }`}
                                >
                                    {activeEvent.extendedProps?.status ===
                                    'pending'
                                        ? 'Menunggu Persetujuan'
                                        : 'Disetujui'}
                                </span>
                                <h3 className="mt-1.5 text-base font-bold text-slate-900 dark:text-white">
                                    {activeEvent.title}
                                </h3>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    {formatDateTime(activeEvent.start)} –{' '}
                                    {formatTime(activeEvent.end)} WIB
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => setActiveEvent(null)}
                                className="flex size-8 cursor-pointer items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5"
                            >
                                <X className="size-4" />
                            </button>
                        </div>

                        <div className="mt-4 space-y-3 text-xs">
                            <div className="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 dark:bg-gray-800/70">
                                <div>
                                    <span className="text-slate-400">
                                        Ruangan
                                    </span>
                                    <p className="mt-0.5 font-semibold text-slate-900 dark:text-white">
                                        {activeEvent.extendedProps?.room}
                                    </p>
                                </div>
                                <div>
                                    <span className="text-slate-400">
                                        Pemohon
                                    </span>
                                    <p className="mt-0.5 font-semibold text-slate-900 dark:text-white">
                                        {activeEvent.extendedProps?.requester} (
                                        {
                                            activeEvent.extendedProps
                                                ?.requester_dept
                                        }
                                        )
                                    </p>
                                </div>
                            </div>

                            {activeEvent.extendedProps?.description && (
                                <div>
                                    <span className="font-semibold text-slate-500">
                                        Deskripsi / Catatan
                                    </span>
                                    <p className="mt-1 rounded-xl border border-slate-200/80 p-2.5 text-slate-700 dark:border-white/10 dark:text-slate-300">
                                        {activeEvent.extendedProps.description}
                                    </p>
                                </div>
                            )}

                            {activeEvent.extendedProps?.objective && (
                                <div>
                                    <span className="font-semibold text-slate-500">
                                        Tujuan Pelatihan
                                    </span>
                                    <p className="mt-1 rounded-xl border border-slate-200/80 p-2.5 text-slate-700 dark:border-white/10 dark:text-slate-300">
                                        {activeEvent.extendedProps.objective}
                                    </p>
                                </div>
                            )}

                            {rejectMode && (
                                <div className="space-y-2 rounded-xl border border-rose-200 bg-rose-50/70 p-3">
                                    <label className="block font-semibold text-rose-800">
                                        Alasan Penolakan *
                                    </label>
                                    <textarea
                                        rows={3}
                                        value={rejectNote}
                                        onChange={(e) =>
                                            setRejectNote(e.target.value)
                                        }
                                        placeholder="Tuliskan alasan penolakan atau saran jadwal pengganti..."
                                        className="w-full rounded-lg border border-rose-200 bg-white p-2 text-xs text-slate-900 outline-none focus:border-rose-400"
                                    />
                                    <div className="flex justify-end gap-2">
                                        <button
                                            type="button"
                                            onClick={() => setRejectMode(false)}
                                            className="cursor-pointer rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-semibold text-slate-600"
                                        >
                                            Batal
                                        </button>
                                        <button
                                            type="button"
                                            disabled={actionLoading}
                                            onClick={() =>
                                                handleReject(activeEvent.id)
                                            }
                                            className="inline-flex cursor-pointer items-center gap-1 rounded-lg bg-rose-600 px-3 py-1.5 font-semibold text-white hover:bg-rose-700 disabled:opacity-60"
                                        >
                                            {actionLoading && (
                                                <Loader2 className="size-3.5 animate-spin" />
                                            )}
                                            Konfirmasi Tolak
                                        </button>
                                    </div>
                                </div>
                            )}
                        </div>

                        {/* Modal Footer Actions */}
                        <div className="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4 dark:border-white/10">
                            <div className="flex items-center gap-2">
                                <a
                                    href={`${endpoints.editBaseUrl}/${activeEvent.id}/edit`}
                                    className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:text-slate-200"
                                >
                                    <ExternalLink className="size-3.5" />
                                    Edit Lengkap
                                </a>
                                {activeEvent.extendedProps?.mailto_url && (
                                    <a
                                        href={
                                            activeEvent.extendedProps.mailto_url
                                        }
                                        className="inline-flex items-center gap-1 rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:text-slate-200"
                                    >
                                        <Mail className="size-3.5" />
                                        Email
                                    </a>
                                )}
                            </div>

                            {activeEvent.extendedProps?.status === 'pending' &&
                                !rejectMode && (
                                    <div className="flex items-center gap-2">
                                        <button
                                            type="button"
                                            disabled={actionLoading}
                                            onClick={() => setRejectMode(true)}
                                            className="inline-flex cursor-pointer items-center gap-1 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100"
                                        >
                                            <XCircle className="size-3.5" />
                                            Tolak
                                        </button>
                                        <button
                                            type="button"
                                            disabled={actionLoading}
                                            onClick={() =>
                                                handleApprove(activeEvent.id)
                                            }
                                            className="inline-flex cursor-pointer items-center gap-1 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-60"
                                        >
                                            {actionLoading ? (
                                                <Loader2 className="size-3.5 animate-spin" />
                                            ) : (
                                                <Check className="size-3.5" />
                                            )}
                                            Setujui
                                        </button>
                                    </div>
                                )}
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}
