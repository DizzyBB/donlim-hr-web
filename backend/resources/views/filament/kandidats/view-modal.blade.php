<div
    wire:ignore
    data-kandidat-view-root
    data-payload="{{ json_encode($payload, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}"
    x-data
    x-init="$nextTick(() => window.mountKandidatViewModal?.($el))"
>
    <div class="py-8 text-center text-xs text-slate-400">
        Memuat detail kandidat...
    </div>
</div>
