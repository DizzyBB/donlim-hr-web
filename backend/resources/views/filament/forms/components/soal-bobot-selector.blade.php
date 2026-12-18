@php
    $allSoals = \App\Models\Soal::orderBy('id', 'asc')->get();
    $soalPg = $allSoals->where('tipe', 'pg')->values();
    $soalPgk = $allSoals->where('tipe', 'pg_kompleks')->values();
    $soalBs = $allSoals->where('tipe', 'bs')->values();
    $soalUr = $allSoals->where('tipe', 'ur')->values();

    $pgIds = $soalPg->pluck('id')->all();
    $pgkIds = $soalPgk->pluck('id')->all();
    $bsIds = $soalBs->pluck('id')->all();
    $urIds = $soalUr->pluck('id')->all();

    $soalLookup = $allSoals->mapWithKeys(function ($s) {
        return [(string) $s->id => [
            'id' => $s->id,
            'tipe' => $s->tipe,
            'pertanyaan' => \Illuminate\Support\Str::limit(strip_tags($s->pertanyaan), 140),
        ]];
    })->all();
@endphp

<div x-data="{
    state: $wire.entangle('{{ $getStatePath() }}'),
    search: '',
    soalLookup: @js($soalLookup),
    pgIds: @js($pgIds),
    pgkIds: @js($pgkIds),
    bsIds: @js($bsIds),
    urIds: @js($urIds),

    init() {
        if (!this.state || typeof this.state !== 'object') {
            this.state = {};
        }
        const selectedIds = this.getSelectedIds();
        if (selectedIds.length > 0 && this.getTotalBobot() !== 100) {
            this.rebalanceAll();
        }
    },

    getSelectedIds() {
        if (!this.state) return [];
        return Object.keys(this.state).filter(k => this.state[k] && this.state[k].selected);
    },

    getSelectedList() {
        if (!this.state) return [];
        const ids = this.getSelectedIds();
        return ids.map(id => {
            const info = this.soalLookup[id] || { id: id, tipe: 'pg', pertanyaan: 'Soal #' + id };
            return {
                id: id,
                tipe: info.tipe,
                pertanyaan: info.pertanyaan,
                bobot: this.getBobot(id),
            };
        });
    },

    isSelected(id) {
        return !!(this.state && this.state[id] && this.state[id].selected);
    },

    toggle(id) {
        if (!this.state) this.state = {};
        if (!this.state[id]) {
            this.state[id] = { selected: true, bobot: 0 };
        } else {
            this.state[id].selected = !this.state[id].selected;
        }
        this.rebalanceAll();
    },

    removeSelected(id) {
        if (this.state && this.state[id]) {
            this.state[id].selected = false;
            this.rebalanceAll();
        }
    },

    clearAll() {
        if (!this.state) return;
        Object.keys(this.state).forEach(id => {
            if (this.state[id]) this.state[id].selected = false;
        });
    },

    getBobot(id) {
        if (this.state && this.state[id] && this.state[id].bobot !== undefined) {
            return this.state[id].bobot;
        }
        return 0;
    },

    onBobotInput(activeId, val) {
        if (!this.state || !this.state[activeId]) return;
        let num = parseFloat(val);
        if (isNaN(num)) num = 0;
        num = Math.max(0, Math.min(100, num));
        this.state[activeId].bobot = num;

        const selectedIds = this.getSelectedIds();
        const otherIds = selectedIds.filter(k => String(k) !== String(activeId));

        if (otherIds.length === 0) {
            this.state[activeId].bobot = 100;
            return;
        }

        const remaining = Math.max(0, 100 - num);
        const countOthers = otherIds.length;
        const base = Math.floor((remaining / countOthers) * 10) / 10;
        let allocated = 0;

        otherIds.forEach((id, idx) => {
            if (idx === countOthers - 1) {
                this.state[id].bobot = Math.round((remaining - allocated) * 10) / 10;
            } else {
                this.state[id].bobot = base;
                allocated += base;
            }
        });
    },

    rebalanceAll() {
        if (!this.state) return;
        const selectedIds = this.getSelectedIds();
        const count = selectedIds.length;
        if (count === 0) return;

        if (count === 1) {
            this.state[selectedIds[0]].bobot = 100;
            return;
        }

        const base = Math.floor((100 / count) * 10) / 10;
        let allocated = 0;
        selectedIds.forEach((id, idx) => {
            if (idx === count - 1) {
                this.state[id].bobot = Math.round((100 - allocated) * 10) / 10;
            } else {
                this.state[id].bobot = base;
                allocated += base;
            }
        });
    },

    toggleGroup(ids, select) {
        if (!this.state) this.state = {};
        ids.forEach(id => {
            if (!this.state[id]) {
                this.state[id] = { selected: select, bobot: 0 };
            } else {
                this.state[id].selected = select;
            }
        });
        this.rebalanceAll();
    },

    getSelectedCount() {
        return this.getSelectedIds().length;
    },

    getCountInGroup(ids) {
        if (!this.state) return 0;
        return ids.filter(id => this.isSelected(id)).length;
    },

    getTotalBobot() {
        if (!this.state) return 0;
        let total = 0;
        Object.values(this.state).forEach(i => {
            if (i && i.selected) {
                total += (parseFloat(i.bobot) || 0);
            }
        });
        return Math.round(total * 10) / 10;
    }
}" class="soal-stage-container">

    <style>
        .soal-stage-container {
            display: flex;
            flex-direction: column;
            gap: 16px;
            width: 100%;
            font-family: inherit;
        }

        /* Hilangkan spinner number input */
        .soal-stage-container input[type="number"]::-webkit-inner-spin-button,
        .soal-stage-container input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .soal-stage-container input[type="number"] {
            -moz-appearance: textfield;
        }

        /* 1. SECTION ATAS: SOAL TERPILIH & PENGATURAN BOBOT */
        .soal-selected-stage {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 14px;
            padding: 16px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .soal-stage-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            padding-bottom: 12px;
            border-bottom: 1px solid #f1f5f9;
        }

        .soal-stage-title-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .soal-stage-title {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .soal-stage-pill {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
        }

        .soal-pill-perfect {
            background-color: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
        }

        .soal-pill-alert {
            background-color: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
        }

        .soal-pill-empty {
            background-color: #f1f5f9;
            color: #64748b;
            border: 1px solid #e2e8f0;
        }

        .soal-stage-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .soal-btn-subtle {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 5px 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 600;
            color: #475569;
            cursor: pointer;
            transition: all 0.15s;
        }
        .soal-btn-subtle:hover {
            background: #f1f5f9;
            color: #1e293b;
            border-color: #cbd5e1;
        }

        .soal-btn-link-danger {
            background: none;
            border: none;
            color: #ef4444;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            padding: 0;
        }
        .soal-btn-link-danger:hover { text-decoration: underline; }

        /* List Soal Terpilih */
        .soal-selected-grid {
            display: flex;
            flex-direction: column;
            gap: 8px;
            max-height: 280px;
            overflow-y: auto;
            padding-right: 4px;
        }

        .soal-selected-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 8px 12px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            transition: all 0.12s;
        }
        .soal-selected-item:hover {
            border-color: #cbd5e1;
            background: #ffffff;
        }

        .soal-selected-info {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
            min-width: 0;
        }

        .soal-badge-tipe-sm {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 22px;
            border-radius: 6px;
            font-size: 10px;
            font-weight: 800;
            flex-shrink: 0;
        }
        .soal-tipe-pg { background: #d1fae5; color: #065f46; }
        .soal-tipe-pgk { background: #e0e7ff; color: #3730a3; }
        .soal-tipe-bs { background: #dbeafe; color: #1e40af; }
        .soal-tipe-ur { background: #fef3c7; color: #92400e; }

        .soal-selected-title {
            font-size: 12px;
            color: #334155;
            font-weight: 500;
            margin: 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .soal-selected-weight-box {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }

        .soal-input-bobot-tray {
            width: 52px;
            height: 26px;
            text-align: center;
            font-size: 12px;
            font-weight: 700;
            color: #0f172a;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #ffffff;
            outline: none;
            padding: 0 4px;
            box-sizing: border-box;
            transition: all 0.15s;
        }
        .soal-input-bobot-tray:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
        }

        .soal-btn-delete-item {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            height: 22px;
            border-radius: 6px;
            border: 1px solid transparent;
            background: none;
            color: #94a3b8;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.15s;
        }
        .soal-btn-delete-item:hover {
            color: #ef4444;
            background: #fee2e2;
            border-color: #fca5a5;
        }

        .soal-empty-tray {
            padding: 24px;
            text-align: center;
            color: #94a3b8;
            font-size: 12px;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
        }

        /* 2. SECTION BAWAH: BANK SOAL */
        .soal-bank-section {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .soal-bank-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }

        .soal-bank-label {
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .soal-min-search {
            position: relative;
            flex: 1;
            min-width: 220px;
            max-width: 360px;
        }

        .soal-min-search input {
            width: 100%;
            height: 34px;
            padding: 6px 12px 6px 32px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 12px;
            color: #334155;
            outline: none;
            box-sizing: border-box;
            transition: all 0.15s;
        }
        .soal-min-search input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.1);
        }

        .soal-min-search svg {
            position: absolute;
            left: 9px;
            top: 50%;
            transform: translateY(-50%);
            width: 14px;
            height: 14px;
            color: #94a3b8;
            pointer-events: none;
        }

        /* Kolom Horizontal Minimalis */
        .soal-min-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            width: 100%;
            align-items: start;
        }

        @media (max-width: 1280px) {
            .soal-min-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .soal-min-grid {
                grid-template-columns: 1fr;
            }
        }

        .soal-min-col {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 12px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .soal-col-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 8px;
            border-bottom: 1px solid #f1f5f9;
        }

        .soal-header-left {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .soal-badge-type {
            font-size: 10px;
            font-weight: 700;
            padding: 1px 6px;
            border-radius: 6px;
            background: #f1f5f9;
            color: #475569;
        }

        .soal-title-text {
            font-size: 12px;
            font-weight: 700;
            color: #1e293b;
        }

        .soal-sub-count {
            font-size: 10px;
            color: #94a3b8;
            font-weight: 500;
        }

        .soal-header-actions {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 11px;
        }

        .soal-action-btn {
            background: none;
            border: none;
            padding: 0;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            color: #2563eb;
        }
        .soal-action-btn:hover { text-decoration: underline; }

        .soal-action-clear {
            color: #94a3b8;
        }
        .soal-action-clear:hover {
            color: #64748b;
        }

        .soal-min-scroll {
            max-height: 440px;
            overflow-y: auto;
            padding-right: 2px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        /* Card Soal Minimalis di Bawah */
        .soal-card-clean {
            padding: 8px 10px;
            border-radius: 9px;
            border: 1px solid #f1f5f9;
            background: #ffffff;
            transition: all 0.12s ease;
            display: flex;
            align-items: flex-start;
            gap: 8px;
            cursor: pointer;
            user-select: none;
        }
        .soal-card-clean:hover {
            border-color: #cbd5e1;
            background: #fbfcfe;
        }
        .soal-card-active {
            border-color: #93c5fd !important;
            background: #eff6ff !important;
        }

        .soal-input-check {
            width: 15px;
            height: 15px;
            margin-top: 2px;
            border-radius: 4px;
            border: 1.5px solid #cbd5e1;
            accent-color: #2563eb;
            cursor: pointer;
            flex-shrink: 0;
        }

        .soal-text-main {
            font-size: 12px;
            line-height: 1.4;
            color: #334155;
            font-weight: 500;
            margin: 0;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
            flex: 1;
        }

        .soal-tag-picked {
            display: inline-flex;
            align-items: center;
            font-size: 10px;
            font-weight: 700;
            color: #2563eb;
            background: #dbeafe;
            padding: 1px 6px;
            border-radius: 4px;
            flex-shrink: 0;
        }

        /* ================= DARK MODE STYLES ================= */
        .dark .soal-selected-stage,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-selected-stage {
            background: #18181b;
            border-color: #27272a;
            box-shadow: none;
        }

        .dark .soal-stage-header,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-stage-header {
            border-bottom-color: #27272a;
        }

        .dark .soal-stage-title,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-stage-title {
            color: #f4f4f5;
        }

        .dark .soal-btn-subtle,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-btn-subtle {
            background: #27272a;
            border-color: #3f3f46;
            color: #d4d4d8;
        }
        .dark .soal-btn-subtle:hover,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-btn-subtle:hover {
            background: #3f3f46;
            color: #ffffff;
            border-color: #52525b;
        }

        .dark .soal-selected-item,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-selected-item {
            background: #27272a;
            border-color: #3f3f46;
        }
        .dark .soal-selected-item:hover,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-selected-item:hover {
            background: #3f3f46;
            border-color: #52525b;
        }

        .dark .soal-selected-title,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-selected-title {
            color: #e4e4e7;
        }

        .dark .soal-input-bobot-tray,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-input-bobot-tray {
            background: #18181b;
            border-color: #3f3f46;
            color: #f4f4f5;
        }
        .dark .soal-input-bobot-tray:focus,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-input-bobot-tray:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
        }

        .dark .soal-empty-tray,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-empty-tray {
            background: #18181b;
            border-color: #27272a;
            color: #71717a;
        }

        .dark .soal-bank-label,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-bank-label {
            color: #e4e4e7;
        }

        .dark .soal-min-search input,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-min-search input {
            background: #18181b;
            border-color: #3f3f46;
            color: #f4f4f5;
        }
        .dark .soal-min-search input:focus,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-min-search input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
        }
        .dark .soal-min-search svg,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-min-search svg {
            color: #71717a;
        }

        .dark .soal-min-col,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-min-col {
            background: #18181b;
            border-color: #27272a;
        }

        .dark .soal-col-header,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-col-header {
            border-bottom-color: #27272a;
        }

        .dark .soal-badge-type,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-badge-type {
            background: #27272a;
            color: #a1a1aa;
        }

        .dark .soal-title-text,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-title-text {
            color: #f4f4f5;
        }

        .dark .soal-sub-count,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-sub-count {
            color: #71717a;
        }

        .dark .soal-card-clean,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-card-clean {
            background: #27272a;
            border-color: #3f3f46;
        }
        .dark .soal-card-clean:hover,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-card-clean:hover {
            background: #3f3f46;
            border-color: #52525b;
        }
        .dark .soal-card-active,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-card-active {
            background: rgba(30, 58, 138, 0.45) !important;
            border-color: #3b82f6 !important;
        }

        .dark .soal-input-check,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-input-check {
            border-color: #52525b;
            background: #18181b;
        }

        .dark .soal-text-main,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-text-main {
            color: #e4e4e7;
        }

        .dark .soal-tag-picked,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-tag-picked {
            background: rgba(30, 58, 138, 0.5);
            color: #93c5fd;
        }

        .dark .soal-pill-perfect,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-pill-perfect {
            background-color: rgba(20, 83, 45, 0.5);
            color: #86efac;
            border-color: rgba(34, 197, 94, 0.4);
        }

        .dark .soal-pill-alert,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-pill-alert {
            background-color: rgba(120, 53, 15, 0.45);
            color: #fde68a;
            border-color: rgba(245, 158, 11, 0.4);
        }

        .dark .soal-pill-empty,
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-pill-empty {
            background-color: #27272a;
            color: #a1a1aa;
            border-color: #3f3f46;
        }

        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-tipe-pg { background: rgba(6, 95, 70, 0.4) !important; color: #6ee7b7 !important; }
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-tipe-pgk { background: rgba(55, 48, 163, 0.4) !important; color: #a5b4fc !important; }
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-tipe-bs { background: rgba(30, 58, 138, 0.4) !important; color: #93c5fd !important; }
        :is(.dark, html.dark, body.dark, [data-theme="dark"]) .soal-tipe-ur { background: rgba(146, 64, 14, 0.4) !important; color: #fde68a !important; }
    </style>

    <!-- 1. SECTION ATAS: SOAL TERPILIH & PENGATURAN BOBOT -->
    <div class="soal-selected-stage">
        <div class="soal-stage-header">
            <div class="soal-stage-title-wrap">
                <span class="soal-stage-title">
                    <svg style="width: 16px; height: 16px; color: #2563eb;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
                    </svg>
                    <span>{{ __('Soal Terpilih') }} (<span x-text="getSelectedCount()"></span>)</span>
                </span>
                <span class="soal-stage-pill"
                      :class="getSelectedCount() === 0 ? 'soal-pill-empty' : (getTotalBobot() === 100 ? 'soal-pill-perfect' : 'soal-pill-alert')">
                    Total: <strong x-text="getTotalBobot()"></strong> / 100 {{ __('Poin') }}
                    <template x-if="getSelectedCount() > 0 && getTotalBobot() === 100">
                        <span>(100)</span>
                    </template>
                    <template x-if="getSelectedCount() > 0 && getTotalBobot() < 100">
                        <span>(-<span x-text="(100 - getTotalBobot()).toFixed(1)"></span>)</span>
                    </template>
                    <template x-if="getSelectedCount() > 0 && getTotalBobot() > 100">
                        <span>(+<span x-text="(getTotalBobot() - 100).toFixed(1)"></span>)</span>
                    </template>
                </span>
            </div>

            <div class="soal-stage-actions">
                <button type="button" @click="rebalanceAll()" class="soal-btn-subtle" title="{{ __('Bagi Rata (Target 100)') }}">
                    <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <rect x="4" y="2" width="16" height="20" rx="2" stroke-width="2"></rect>
                        <line x1="8" y1="6" x2="16" y2="6" stroke-width="2"></line>
                        <line x1="8" y1="10" x2="16" y2="10" stroke-width="2"></line>
                        <line x1="8" y1="14" x2="16" y2="14" stroke-width="2"></line>
                    </svg>
                    <span>{{ __('Bagi Rata (Target 100)') }}</span>
                </button>
                <template x-if="getSelectedCount() > 0">
                    <button type="button" @click="clearAll()" class="soal-btn-link-danger">
                        {{ __('Kosongkan') }}
                    </button>
                </template>
            </div>
        </div>

        <!-- Daftar Soal Terpilih -->
        <template x-if="getSelectedCount() === 0">
            <div class="soal-empty-tray">
                {{ __('Belum ada butir soal dipilih. Silakan centang soal pada bank soal di bawah untuk menambahkan ke sini.') }}
            </div>
        </template>

        <template x-if="getSelectedCount() > 0">
            <div class="soal-selected-grid">
                <template x-for="(item, index) in getSelectedList()" :key="item.id">
                    <div class="soal-selected-item">
                        <div class="soal-selected-info">
                            <span style="font-size: 11px; font-weight: 700; color: #94a3b8; width: 18px;" x-text="'#' + (index + 1)"></span>
                            <span class="soal-badge-tipe-sm"
                                  :class="item.tipe === 'pg' ? 'soal-tipe-pg' : (item.tipe === 'pg_kompleks' ? 'soal-tipe-pgk' : (item.tipe === 'bs' ? 'soal-tipe-bs' : 'soal-tipe-ur'))"
                                  x-text="item.tipe === 'pg_kompleks' ? 'PG GANDA' : item.tipe.toUpperCase()">
                            </span>
                            <p class="soal-selected-title" x-text="item.pertanyaan" :title="item.pertanyaan"></p>
                        </div>

                        <div class="soal-selected-weight-box">
                            <span style="font-size: 11px; font-weight: 600; color: #64748b;">{{ __('Bobot') }}:</span>
                            <input type="number" step="0.1" min="0" max="100"
                                   :value="item.bobot"
                                   @input="onBobotInput(item.id, $event.target.value)"
                                   class="soal-input-bobot-tray" />
                            <span style="font-size: 11px; color: #94a3b8;">{{ __('Poin') }}</span>

                            <button type="button" @click="removeSelected(item.id)" class="soal-btn-delete-item" title="Hapus">
                                &times;
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </template>
    </div>

    <!-- 2. SECTION BAWAH: PILIH DARI BANK SOAL -->
    <div class="soal-bank-section">
        <div class="soal-bank-bar">
            <div class="soal-bank-label">
                <svg style="width: 15px; height: 15px; color: #64748b;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                </svg>
                <span>{{ __('Pilih dari Bank Soal') }}</span>
            </div>

            <div class="soal-min-search">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="11" cy="11" r="8" stroke-width="2"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65" stroke-width="2"></line>
                </svg>
                <input type="text" x-model="search" placeholder="{{ __('Cari pertanyaan soal...') }}" />
            </div>
        </div>

        <!-- 3 Kolom Horizontal Minimalis -->
        <div class="soal-min-grid">

            <!-- 1. Pilihan Ganda -->
            <div class="soal-min-col">
                <div class="soal-col-header">
                    <div class="soal-header-left">
                        <span class="soal-badge-type">PG</span>
                        <div>
                            <div class="soal-title-text">{{ __('Pilihan Ganda') }}</div>
                            <div class="soal-sub-count"><span x-text="getCountInGroup(pgIds)"></span> / {{ $soalPg->count() }} {{ __('dipilih') }}</div>
                        </div>
                    </div>
                    <div class="soal-header-actions">
                        <button type="button" @click="toggleGroup(pgIds, true)" class="soal-action-btn">{{ __('Semua') }}</button>
                        <span class="text-slate-200 dark:text-zinc-700">|</span>
                        <button type="button" @click="toggleGroup(pgIds, false)" class="soal-action-btn soal-action-clear">{{ __('Batal') }}</button>
                    </div>
                </div>

                <div class="soal-min-scroll">
                    @forelse ($soalPg as $s)
                        <div x-show="search === '' || {{ Js::from(strtolower(strip_tags($s->pertanyaan))) }}.includes(search.toLowerCase())"
                             :class="isSelected({{ $s->id }}) ? 'soal-card-clean soal-card-active' : 'soal-card-clean'"
                             @click="toggle({{ $s->id }})">
                            <input type="checkbox" :checked="isSelected({{ $s->id }})" class="soal-input-check" @click.stop @change="toggle({{ $s->id }})" />
                            <p class="soal-text-main">{{ strip_tags($s->pertanyaan) }}</p>
                            <template x-if="isSelected({{ $s->id }})">
                                <span class="soal-tag-picked">{{ __('Terpilih') }}</span>
                            </template>
                        </div>
                    @empty
                        <p style="text-align: center; color: #94a3b8; font-size: 11px; padding: 16px 0;">Belum ada soal pilihan ganda.</p>
                    @endforelse
                </div>
            </div>

            <!-- 2. Pilihan Ganda Jawaban Ganda -->
            <div class="soal-min-col">
                <div class="soal-col-header">
                    <div class="soal-header-left">
                        <span class="soal-badge-type" style="background: #e0e7ff; color: #3730a3;">PGK</span>
                        <div>
                            <div class="soal-title-text">{{ __('PG Jawaban Ganda') }}</div>
                            <div class="soal-sub-count"><span x-text="getCountInGroup(pgkIds)"></span> / {{ $soalPgk->count() }} {{ __('dipilih') }}</div>
                        </div>
                    </div>
                    <div class="soal-header-actions">
                        <button type="button" @click="toggleGroup(pgkIds, true)" class="soal-action-btn">{{ __('Semua') }}</button>
                        <span class="text-slate-200 dark:text-zinc-700">|</span>
                        <button type="button" @click="toggleGroup(pgkIds, false)" class="soal-action-btn soal-action-clear">{{ __('Batal') }}</button>
                    </div>
                </div>

                <div class="soal-min-scroll">
                    @forelse ($soalPgk as $s)
                        <div x-show="search === '' || {{ Js::from(strtolower(strip_tags($s->pertanyaan))) }}.includes(search.toLowerCase())"
                             :class="isSelected({{ $s->id }}) ? 'soal-card-clean soal-card-active' : 'soal-card-clean'"
                             @click="toggle({{ $s->id }})">
                            <input type="checkbox" :checked="isSelected({{ $s->id }})" class="soal-input-check" @click.stop @change="toggle({{ $s->id }})" />
                            <p class="soal-text-main">{{ strip_tags($s->pertanyaan) }}</p>
                            <template x-if="isSelected({{ $s->id }})">
                                <span class="soal-tag-picked">{{ __('Terpilih') }}</span>
                            </template>
                        </div>
                    @empty
                        <p style="text-align: center; color: #94a3b8; font-size: 11px; padding: 16px 0;">Belum ada soal PG jawaban ganda.</p>
                    @endforelse
                </div>
            </div>

            <!-- 3. Benar / Salah -->
            <div class="soal-min-col">
                <div class="soal-col-header">
                    <div class="soal-header-left">
                        <span class="soal-badge-type">B/S</span>
                        <div>
                            <div class="soal-title-text">{{ __('Benar / Salah') }}</div>
                            <div class="soal-sub-count"><span x-text="getCountInGroup(bsIds)"></span> / {{ $soalBs->count() }} {{ __('dipilih') }}</div>
                        </div>
                    </div>
                    <div class="soal-header-actions">
                        <button type="button" @click="toggleGroup(bsIds, true)" class="soal-action-btn">{{ __('Semua') }}</button>
                        <span class="text-slate-200 dark:text-zinc-700">|</span>
                        <button type="button" @click="toggleGroup(bsIds, false)" class="soal-action-btn soal-action-clear">{{ __('Batal') }}</button>
                    </div>
                </div>

                <div class="soal-min-scroll">
                    @forelse ($soalBs as $s)
                        <div x-show="search === '' || {{ Js::from(strtolower(strip_tags($s->pertanyaan))) }}.includes(search.toLowerCase())"
                             :class="isSelected({{ $s->id }}) ? 'soal-card-clean soal-card-active' : 'soal-card-clean'"
                             @click="toggle({{ $s->id }})">
                            <input type="checkbox" :checked="isSelected({{ $s->id }})" class="soal-input-check" @click.stop @change="toggle({{ $s->id }})" />
                            <p class="soal-text-main">{{ strip_tags($s->pertanyaan) }}</p>
                            <template x-if="isSelected({{ $s->id }})">
                                <span class="soal-tag-picked">{{ __('Terpilih') }}</span>
                            </template>
                        </div>
                    @empty
                        <p style="text-align: center; color: #94a3b8; font-size: 11px; padding: 16px 0;">Belum ada soal benar/salah.</p>
                    @endforelse
                </div>
            </div>

            <!-- 4. Uraian / Esai -->
            <div class="soal-min-col">
                <div class="soal-col-header">
                    <div class="soal-header-left">
                        <span class="soal-badge-type">UR</span>
                        <div>
                            <div class="soal-title-text">{{ __('Uraian / Esai') }}</div>
                            <div class="soal-sub-count"><span x-text="getCountInGroup(urIds)"></span> / {{ $soalUr->count() }} {{ __('dipilih') }}</div>
                        </div>
                    </div>
                    <div class="soal-header-actions">
                        <button type="button" @click="toggleGroup(urIds, true)" class="soal-action-btn">{{ __('Semua') }}</button>
                        <span class="text-slate-200 dark:text-zinc-700">|</span>
                        <button type="button" @click="toggleGroup(urIds, false)" class="soal-action-btn soal-action-clear">{{ __('Batal') }}</button>
                    </div>
                </div>

                <div class="soal-min-scroll">
                    @forelse ($soalUr as $s)
                        <div x-show="search === '' || {{ Js::from(strtolower(strip_tags($s->pertanyaan))) }}.includes(search.toLowerCase())"
                             :class="isSelected({{ $s->id }}) ? 'soal-card-clean soal-card-active' : 'soal-card-clean'"
                             @click="toggle({{ $s->id }})">
                            <input type="checkbox" :checked="isSelected({{ $s->id }})" class="soal-input-check" @click.stop @change="toggle({{ $s->id }})" />
                            <p class="soal-text-main">{{ strip_tags($s->pertanyaan) }}</p>
                            <template x-if="isSelected({{ $s->id }})">
                                <span class="soal-tag-picked">{{ __('Terpilih') }}</span>
                            </template>
                        </div>
                    @empty
                        <p style="text-align: center; color: #94a3b8; font-size: 11px; padding: 16px 0;">Belum ada soal uraian.</p>
                    @endforelse
                </div>
            </div>

        </div>
    </div>

</div>
