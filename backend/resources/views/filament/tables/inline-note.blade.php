<div
    wire:ignore
    data-inline-note-root
    data-payload="{{ json_encode([
        'recordId' => $getRecord()->getKey(),
        'field' => $field,
        'value' => (string) ($getRecord()->{$field} ?? ''),
        'placeholder' => $placeholder ?? __('Tulis catatan HR...'),
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}"
>
    <span class="text-xs text-gray-600 dark:text-gray-300">
        {{ $getRecord()->{$field} ?: ($placeholder ?? '-') }}
    </span>
</div>
