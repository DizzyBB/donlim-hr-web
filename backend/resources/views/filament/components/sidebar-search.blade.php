<style>
.fi-sidebar-search-wrap {
    padding: 0 4px 10px;
}
.fi-sidebar-search-box {
    position: relative;
    display: flex;
    align-items: center;
}
.fi-sidebar-search-icon {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    width: 15px;
    height: 15px;
    color: var(--gray-400, #9ca3af);
    pointer-events: none;
    flex-shrink: 0;
}
.fi-sidebar-search-input {
    width: 100%;
    height: 36px;
    border-radius: 8px;
    border: 1px solid var(--gray-200, #e5e7eb);
    background-color: #ffffff;
    padding: 6px 30px 6px 32px;
    font-size: 13px;
    line-height: 1.4;
    color: var(--gray-900, #111827);
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease, background-color 0.15s ease;
    box-sizing: border-box;
}
.fi-sidebar-search-input::placeholder {
    color: var(--gray-400, #9ca3af);
}
.fi-sidebar-search-input:focus {
    border-color: var(--primary-500, #3b82f6);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary-500, #3b82f6) 15%, transparent);
}
.dark .fi-sidebar-search-input {
    border-color: rgba(255, 255, 255, 0.12);
    background-color: rgba(255, 255, 255, 0.05);
    color: var(--gray-100, #f3f4f6);
}
.dark .fi-sidebar-search-input::placeholder {
    color: var(--gray-500, #6b7280);
}
.dark .fi-sidebar-search-input:focus {
    border-color: var(--primary-400, #60a5fa);
    background-color: rgba(255, 255, 255, 0.08);
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--primary-400, #60a5fa) 18%, transparent);
}
.fi-sidebar-search-clear {
    position: absolute;
    right: 6px;
    top: 50%;
    transform: translateY(-50%);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border: none;
    border-radius: 6px;
    background: transparent;
    color: var(--gray-400, #9ca3af);
    cursor: pointer;
    padding: 0;
    transition: background-color 0.15s ease, color 0.15s ease;
}
.fi-sidebar-search-clear:hover {
    background-color: var(--gray-100, #f3f4f6);
    color: var(--gray-700, #374151);
}
.dark .fi-sidebar-search-clear:hover {
    background-color: rgba(255, 255, 255, 0.1);
    color: var(--gray-200, #e5e7eb);
}
.fi-sidebar-search-empty {
    margin: 8px 4px 0;
    font-size: 12px;
    color: var(--gray-500, #6b7280);
}
.dark .fi-sidebar-search-empty {
    color: var(--gray-400, #9ca3af);
}
</style>

<div
    x-data="{
        query: '',
        noResults: false,
        filterMenu() {
            const q = this.query.trim().toLowerCase();
            const nav = this.$el.closest('.fi-sidebar-nav') || document.querySelector('.fi-sidebar-nav');
            if (!nav) return;

            const groups = nav.querySelectorAll('.fi-sidebar-group');
            let visibleCount = 0;

            groups.forEach((group) => {
                const groupLabel = (group.querySelector('.fi-sidebar-group-label')?.textContent || '').toLowerCase();
                const items = group.querySelectorAll('.fi-sidebar-item');
                let groupHasMatch = false;

                items.forEach((item) => {
                    const text = (item.textContent || '').toLowerCase();
                    const matched = !q || text.includes(q) || groupLabel.includes(q);
                    item.style.display = matched ? '' : 'none';
                    if (matched) {
                        groupHasMatch = true;
                        visibleCount++;
                    }
                });

                group.style.display = (!q || groupHasMatch) ? '' : 'none';

                if (q && groupHasMatch) {
                    const list = group.querySelector('.fi-sidebar-group-items');
                    if (list) list.style.display = '';
                }
            });

            this.noResults = q.length > 0 && visibleCount === 0;
        },
        clear() {
            this.query = '';
            this.filterMenu();
        }
    }"
    x-init="$nextTick(() => filterMenu())"
    x-show="$store.sidebar ? $store.sidebar.isOpen : true"
    x-transition.opacity.duration.150ms
    class="fi-sidebar-search-wrap"
>
    <div class="fi-sidebar-search-box">
        <svg class="fi-sidebar-search-icon" width="15" height="15" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 5.64 5.64a7.5 7.5 0 0 0 11.01 11.01Z" />
        </svg>
        <input
            type="text"
            x-model="query"
            @input="filterMenu()"
            @keydown.escape.prevent="clear()"
            placeholder="{{ __('Cari menu...') }}"
            aria-label="{{ __('Cari menu') }}"
            class="fi-sidebar-search-input"
        />
        <button
            type="button"
            x-show="query.length > 0"
            x-cloak
            @click="clear()"
            title="{{ __('Hapus pencarian') }}"
            class="fi-sidebar-search-clear"
        >
            <svg width="14" height="14" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    <p
        x-show="noResults"
        x-cloak
        class="fi-sidebar-search-empty"
    >
        {{ __('Menu tidak ditemukan.') }}
    </p>
</div>
