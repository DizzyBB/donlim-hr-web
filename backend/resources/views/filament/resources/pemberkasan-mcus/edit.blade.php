<x-filament-panels::page>
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/pemberkasan-edit/index.jsx'])

    <script id="pemberkasan-edit-props" type="application/json">
        @json($this->getEditorProps())
    </script>

    <div id="pemberkasan-edit-root" wire:ignore>
        <div class="flex items-center justify-center rounded-xl border border-gray-200 bg-white py-16 text-sm text-gray-500 dark:border-white/10 dark:bg-gray-900 dark:text-gray-400">
            {{ __('Memuat Editor Pemberkasan & MCU...') }}
        </div>
    </div>
</x-filament-panels::page>
