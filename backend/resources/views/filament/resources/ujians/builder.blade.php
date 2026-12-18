<x-filament-panels::page>
    @viteReactRefresh
    @vite(['resources/js/ujian-builder/index.jsx'])

    <script id="ujian-builder-props" type="application/json">
        @json($this->getBuilderProps())
    </script>

    <div id="ujian-builder-root" wire:ignore>
        <div class="flex items-center justify-center rounded-2xl border border-slate-200 bg-white py-16 text-sm text-slate-500 dark:border-white/10 dark:bg-gray-900">
            Memuat React Exam Builder...
        </div>
    </div>

    @if (isset($this->record) && $this->record?->exists && $this->record instanceof \App\Models\Ujian)
        <div class="mt-6">
            @livewire(\App\Filament\Resources\Ujians\RelationManagers\TokensRelationManager::class, [
                'ownerRecord' => $this->record,
                'pageClass' => static::class,
            ])
        </div>
    @endif
</x-filament-panels::page>
