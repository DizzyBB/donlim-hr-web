<div
    wire:ignore
    data-inline-status-root
    data-payload="{{ json_encode([
        'recordId' => $getRecord()->getKey(),
        'field' => $field,
        'value' => (string) ($getRecord()->{$field} ?? ''),
        'noteField' => $noteField ?? 'catatan_hr',
        'noteValue' => (string) ($getRecord()->{$noteField ?? 'catatan_hr'} ?? ''),
        'options' => $options,
        'tones' => $tones,
    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }}"
>
    <span class="inline-flex rounded-lg bg-gray-100 px-2.5 py-1 text-xs font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-200">
        {{ $options[$getRecord()->{$field}] ?? $getRecord()->{$field} }}
    </span>
</div>
