<x-filament-panels::page>
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/admin-pages/index.jsx'])

    <script id="trash-center-props" type="application/json">
        @json($reactProps)
    </script>

    <div id="trash-center-root" wire:ignore>
        <div class="flex flex-col items-center justify-center rounded-xl border border-gray-200 bg-white py-16 text-sm text-gray-500 dark:border-white/10 dark:bg-gray-900">
            <span class="font-semibold">{{ __('Memuat Pusat Pemulihan Data (Trash)...') }}</span>
        </div>
    </div>
</x-filament-panels::page>
