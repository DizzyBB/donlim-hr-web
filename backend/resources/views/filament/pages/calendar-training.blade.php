<x-filament-panels::page>
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/calendar-training/index.jsx'])

    <script id="calendar-training-props" type="application/json">
        @json($this->getCalendarProps())
    </script>

    <div id="calendar-training-root" wire:ignore>
        <div class="flex flex-col items-center justify-center rounded-2xl border border-slate-200 bg-white py-16 text-sm text-slate-500 dark:border-white/10 dark:bg-gray-900">
            <span class="font-semibold">{{ __('Memuat Kalender Pelatihan & Ruangan...') }}</span>
            <span class="sr-only">{{ __('Semua Ruangan') }} · {{ __('Ketersediaan Sekarang') }}</span>
        </div>
    </div>
</x-filament-panels::page>
