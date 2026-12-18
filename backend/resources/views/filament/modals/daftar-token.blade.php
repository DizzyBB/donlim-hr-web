<div x-data="{
    search: '',
    copiedToken: null,
    copy(text) {
        navigator.clipboard.writeText(text);
        this.copiedToken = text;
        setTimeout(() => {
            if (this.copiedToken === text) this.copiedToken = null;
        }, 2000);
    }
}">

    <style>
        .token-modal-wrap {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .token-modal-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(156, 163, 175, 0.2);
        }
        .token-modal-search {
            flex: 1;
            min-width: 240px;
            max-width: 420px;
        }
        .token-modal-scroll {
            max-height: 60vh;
            overflow: auto;
            border: 1px solid rgba(156, 163, 175, 0.25);
            border-radius: 10px;
        }
        .token-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 13px;
        }
        .token-table thead th {
            position: sticky;
            top: 0;
            z-index: 5;
            background: #f8fafc;
            padding: 10px 14px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #64748b;
            border-bottom: 1px solid rgba(156, 163, 175, 0.25);
            white-space: nowrap;
        }
        .dark .token-modal-scroll,
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-modal-scroll {
            border-color: #27272a !important;
        }
        .dark .token-table thead th,
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-table thead th {
            background: #18181b !important;
            color: #a1a1aa !important;
            border-bottom-color: #27272a !important;
        }
        .token-table tbody tr {
            border-bottom: 1px solid rgba(156, 163, 175, 0.15);
            transition: background-color 0.15s ease;
        }
        .dark .token-table tbody tr,
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-table tbody tr {
            border-bottom-color: #27272a !important;
        }
        .token-table tbody tr:hover {
            background-color: rgba(156, 163, 175, 0.06);
        }
        .dark .token-table tbody tr:hover,
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-table tbody tr:hover {
            background-color: rgba(255, 255, 255, 0.03) !important;
        }
        .token-table tbody td {
            padding: 10px 14px;
            vertical-align: middle;
        }
        .token-code-tag {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 700;
            font-size: 13px;
            background: rgba(245, 158, 11, 0.12);
            color: #b45309;
            border: 1px solid rgba(245, 158, 11, 0.3);
            padding: 2px 8px;
            border-radius: 6px;
            letter-spacing: 0.05em;
            user-select: all;
        }
        .dark .token-code-tag,
        :is(.dark, html.dark, body.dark, [data-theme="dark"], :where(.dark, .dark *)) .token-code-tag {
            background: rgba(245, 158, 11, 0.2) !important;
            color: #fbbf24 !important;
            border-color: rgba(245, 158, 11, 0.4) !important;
        }
    </style>

    <div class="token-modal-wrap">
        <!-- Top Toolbar: Search + Quick Link -->
        <div class="token-modal-toolbar">
            <div class="token-modal-search">
                <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                    <x-filament::input
                        type="text"
                        x-model="search"
                        placeholder="{{ __('Cari token atau nama ujian...') }}"
                    />
                </x-filament::input.wrapper>
            </div>

            <x-filament::button
                tag="a"
                href="/admin/ujian-tokens"
                target="_blank"
                icon="heroicon-m-arrow-top-right-on-square"
                size="sm"
                color="gray"
            >
                {{ __('Buka Halaman Manajemen Token') }}
            </x-filament::button>
        </div>

        <!-- Token Table Container -->
        <div class="token-modal-scroll">
            <table class="token-table">
                <thead>
                    <tr>
                        <th>{{ __('Kode Token') }}</th>
                        <th>{{ __('Ujian Terkait') }}</th>
                        <th>{{ __('Keterangan / Sesi') }}</th>
                        <th style="text-align: center;">{{ __('Status') }}</th>
                        <th style="text-align: center;">{{ __('Penggunaan Kuota') }}</th>
                        <th>{{ __('Masa Berlaku') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($tokens as $t)
                        @php
                            $searchText = strtolower($t->token . ' ' . ($t->ujian?->nama_ujian ?? '') . ' ' . ($t->keterangan ?? ''));
                            $status = $t->status_label;
                            $statusColor = match($status) {
                                'Aktif' => 'success',
                                'Belum Mulai' => 'info',
                                'Kedaluwarsa' => 'warning',
                                'Kuota Habis' => 'danger',
                                default => 'gray',
                            };
                        @endphp
                        <tr x-show="!search || '{{ addslashes($searchText) }}'.includes(search.toLowerCase().trim())">
                            <!-- Kode Token + Copy Button -->
                            <td style="white-space: nowrap;">
                                <div style="display: inline-flex; align-items: center; gap: 6px;">
                                    <span class="token-code-tag">{{ $t->token }}</span>
                                    <button
                                        type="button"
                                        x-on:click="copy('{{ $t->token }}')"
                                        style="background: transparent; border: 1px solid rgba(156, 163, 175, 0.25); border-radius: 6px; padding: 4px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; line-height: 1;"
                                        :title="copiedToken === '{{ $t->token }}' ? '{{ __('Tersalin!') }}' : '{{ __('Salin Kode') }}'"
                                    >
                                        <template x-if="copiedToken === '{{ $t->token }}'">
                                            <svg style="width: 14px; height: 14px; color: #10b981;" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd"/>
                                            </svg>
                                        </template>
                                        <template x-if="copiedToken !== '{{ $t->token }}'">
                                            <svg style="width: 14px; height: 14px; color: #94a3b8;" viewBox="0 0 20 20" fill="currentColor">
                                                <path d="M7 3.5A1.5 1.5 0 0 1 8.5 2h3.879a1.5 1.5 0 0 1 1.06.44l3.122 3.12A1.5 1.5 0 0 1 17 6.622V12.5a1.5 1.5 0 0 1-1.5 1.5h-1v-3.379a3 3 0 0 0-.879-2.121L10.5 5.379A3 3 0 0 0 8.379 4.5H7v-1Z" />
                                                <path fill-rule="evenodd" d="M4.5 6A1.5 1.5 0 0 0 3 7.5v9A1.5 1.5 0 0 0 4.5 18h7a1.5 1.5 0 0 0 1.5-1.5v-5.879a1.5 1.5 0 0 0-.44-1.06L9.44 6.439A1.5 1.5 0 0 0 8.378 6H4.5Zm4.75 1.25a.75.75 0 0 0-1.5 0v2.5h-2.5a.75.75 0 0 0 0 1.5h2.5v2.5a.75.75 0 0 0 1.5 0v-2.5h2.5a.75.75 0 0 0 0-1.5h-2.5v-2.5Z" clip-rule="evenodd" />
                                            </svg>
                                        </template>
                                    </button>
                                </div>
                            </td>

                            <!-- Ujian Terkait -->
                            <td>
                                <div style="font-weight: 600;">
                                    {{ $t->ujian?->nama_ujian ?? __('Ujian telah dihapus') }}
                                </div>
                                <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                                    {{ $t->ujian?->jenis === 'karyawan_baru' ? __('Semua Karyawan Baru') : __('Perorangan') }}
                                    &bull; {{ $t->ujian?->durasi_menit ?? 60 }} {{ __('menit') }}
                                </div>
                            </td>

                            <!-- Keterangan / Sesi -->
                            <td style="font-size: 12px; color: #475569;">
                                {{ $t->keterangan ?: '-' }}
                            </td>

                            <!-- Status Badge -->
                            <td style="text-align: center; white-space: nowrap;">
                                <x-filament::badge :color="$statusColor">
                                    {{ __($status) }}
                                </x-filament::badge>
                            </td>

                            <!-- Kuota / Penggunaan -->
                            <td style="text-align: center; white-space: nowrap; font-size: 12px;">
                                <span style="font-weight: 700;">{{ $t->jumlah_digunakan }}</span>
                                <span style="color: #94a3b8;">/ {{ $t->kuota_penggunaan ?: '∞' }} {{ __('Peserta') }}</span>
                            </td>

                            <!-- Masa Berlaku -->
                            <td style="white-space: nowrap; font-size: 12px; color: #64748b;">
                                @if($t->masa_berlaku_mulai || $t->masa_berlaku_selesai)
                                    <div>{{ $t->masa_berlaku_mulai ? $t->masa_berlaku_mulai->format('d/m/Y H:i') : '-' }}</div>
                                    <div style="font-size: 11px; color: #94a3b8;">&darr; {{ __('s/d') }} {{ $t->masa_berlaku_selesai ? $t->masa_berlaku_selesai->format('d/m/Y H:i') : __('Seterusnya') }}</div>
                                @else
                                    <x-filament::badge color="success">
                                        {{ __('Tanpa Batas') }}
                                    </x-filament::badge>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding: 32px; text-align: center; color: #94a3b8; font-size: 13px;">
                                {{ __('Belum ada token ujian yang dibuat.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
