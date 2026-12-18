<x-filament-panels::page>
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/certificate-builder/index.jsx'])

    <script id="certificate-builder-props" type="application/json">
        @json($this->getBuilderProps())
    </script>

    <div id="certificate-builder-root" wire:ignore>
        <div class="flex items-center justify-center rounded-2xl border border-slate-200 bg-white py-16 text-sm text-slate-500 dark:border-white/10 dark:bg-gray-900">
            Memuat Visual Template Editor...
        </div>
    </div>
</x-filament-panels::page>
