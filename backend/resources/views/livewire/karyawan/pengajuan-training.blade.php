@section('hide_topbar', true)

<div>
    <!-- Embedded Styles from saas_project_overview_dashboard.html -->
    <style>
        .saas-container {
            font-family: 'Inter', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            color: #111827;
        }



        .corner-ticks {
            position: relative;
        }
        .corner-ticks::before,
        .corner-ticks::after {
            content: '';
            position: absolute;
            width: 6px;
            height: 6px;
            pointer-events: none;
            border-color: #CBD5E1;
            opacity: 0.9;
        }
        .corner-ticks::before {
            top: -1px;
            left: -1px;
            border-top: 1.5px solid #CBD5E1;
            border-left: 1.5px solid #CBD5E1;
            border-top-left-radius: 3px;
        }
        .corner-ticks::after {
            bottom: -1px;
            right: -1px;
            border-bottom: 1.5px solid #CBD5E1;
            border-right: 1.5px solid #CBD5E1;
            border-bottom-right-radius: 3px;
        }

        .btn-dark-cta {
            background: linear-gradient(180deg, #27272A 0%, #18181B 100%);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.16), inset 0 1px 0 rgba(255, 255, 255, 0.14);
        }
        .btn-dark-cta:hover {
            background: linear-gradient(180deg, #323236 0%, #1F1F23 100%);
        }

        @keyframes fadeSlideUp {
            from { opacity: 0; transform: translateY(8px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .animate-modal {
            animation: fadeSlideUp 0.18s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .border-hairline { border-color: #E2E8F0 !important; }
        .divide-hairline > :not([hidden]) ~ :not([hidden]) { border-color: #E2E8F0 !important; }
        .shadow-app { box-shadow: 0 10px 40px -12px rgba(15, 23, 42, 0.08), 0 0 0 1px rgba(15, 23, 42, 0.04); }
        .shadow-tooltip { box-shadow: 0 14px 30px -6px rgba(15, 23, 42, 0.14), 0 4px 10px -2px rgba(15, 23, 42, 0.05); }
    </style>

    <div class="saas-container min-h-screen w-full bg-white flex flex-col">

        <!-- Main Full Width Application Container (Edge-to-edge, Zero outer margin/padding) -->
        <div class="w-full min-h-screen bg-white flex flex-col">

            <!-- ==================== TOP NAVIGATION BAR (60px) ==================== -->
            <header class="h-[60px] border-b border-hairline flex items-center justify-between bg-white sticky top-0 z-30 shrink-0">
                <!-- Left: Logo + Horizontal Nav Tabs -->
                <div class="flex items-center h-full min-w-0 px-4 sm:px-6">
                    <a
                        href="{{ route('karyawan.dashboard') }}"
                        class="flex items-center gap-2.5 mr-4 sm:mr-6 shrink-0 group focus:outline-none"
                        title="PT Donlim Electronics Indonesia"
                    >
                        <img src="{{ asset('assets/images/logo/donlim.svg') }}" alt="Donlim Logo" class="h-6 sm:h-7 w-auto transition-transform duration-200 group-hover:scale-105">
                    </a>
                    <span class="h-4 w-px bg-gray-200 mr-4 sm:mr-6 hidden sm:block"></span>

                    <nav class="flex items-center h-full gap-1 sm:gap-2 md:gap-5 overflow-x-auto no-scrollbar">
                        <a
                            href="{{ route('karyawan.dashboard') }}"
                            class="relative h-full inline-flex items-center px-1.5 text-[13px] font-medium text-gray-500 hover:text-gray-900 transition-colors whitespace-nowrap"
                        >
                            <span>{{ __('Overview') }}</span>
                        </a>

                        <a
                            href="{{ route('karyawan.ujian.index') }}"
                            class="relative h-full inline-flex items-center px-1.5 text-[13px] font-medium text-gray-500 hover:text-gray-900 transition-colors whitespace-nowrap"
                        >
                            <span>{{ __('Ujian CBT') }}</span>
                        </a>

                        <a
                            href="{{ route('karyawan.training.index') }}"
                            class="relative h-full inline-flex items-center px-1.5 text-[13px] font-semibold text-gray-900 transition-colors whitespace-nowrap"
                        >
                            <span>{{ __('Pengajuan Training') }}</span>
                            <span class="absolute bottom-0 left-0 right-0 h-[2px] bg-gray-900 rounded-t-full"></span>
                        </a>
                    </nav>
                </div>

                <!-- Right: Search, Lang Switch, Notifications, Avatar, Logout -->
                <div class="flex items-center gap-2 sm:gap-2.5 pr-3 sm:pr-5 shrink-0">
                    <button
                        onclick="openCommandModal()"
                        class="flex items-center justify-between gap-2 h-9 px-2.5 sm:px-3 w-9 sm:w-48 lg:w-56 rounded-lg border border-hairline bg-[#FAFAFB] hover:bg-gray-50 hover:border-gray-300 transition-colors text-left group cursor-pointer"
                        title="{{ __('Cari atau perintah cepat (⌘K)') }}"
                    >
                        <span class="flex items-center gap-2 text-[13px] text-gray-400 truncate">
                            <i class="fa-solid fa-magnifying-glass text-xs text-gray-400 group-hover:text-gray-600 shrink-0"></i>
                            <span class="hidden sm:inline truncate">{{ __('Cari CBT & Training...') }}</span>
                        </span>
                        <kbd class="hidden sm:inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[11px] font-medium text-gray-500 bg-white border border-gray-200 rounded shadow-[0_1px_0_rgba(0,0,0,0.03)]">
                            ⌘ K
                        </kbd>
                    </button>

                    <!-- Language Switcher Pill -->
                    <div class="hidden sm:flex items-center bg-[#F4F5F7] border border-hairline rounded-lg p-0.5 text-[11px] font-semibold">
                        <a href="{{ route('lang.switch', 'id') }}" 
                           class="px-2 py-1 rounded transition-colors {{ app()->getLocale() === 'id' ? 'bg-white text-gray-900 shadow-xs' : 'text-gray-500 hover:text-gray-900' }}"
                           title="Bahasa Indonesia">
                            ID
                        </a>
                        <a href="{{ route('lang.switch', 'zh_CN') }}" 
                           class="px-2 py-1 rounded transition-colors {{ app()->getLocale() === 'zh_CN' ? 'bg-white text-gray-900 shadow-xs' : 'text-gray-500 hover:text-gray-900' }}"
                           title="中文 (Mandarin)">
                            中文
                        </a>
                    </div>

                    <!-- User Avatar -->
                    @php $userKaryawan = auth('karyawan')->user(); @endphp
                    <div class="flex items-center gap-2">
                        <button
                            onclick="showToast('{{ $userKaryawan?->nama }} ({{ $userKaryawan?->nik }})', 'info')"
                            class="w-9 h-9 rounded-full overflow-hidden border border-gray-200 hover:ring-2 hover:ring-blue-100 transition-all shrink-0 focus:outline-none cursor-pointer flex items-center justify-center bg-slate-900 text-white font-bold text-xs"
                            title="{{ $userKaryawan?->nama }}"
                        >
                            {{ strtoupper(substr($userKaryawan?->nama ?? 'K', 0, 2)) }}
                        </button>
                    </div>

                    <!-- Logout Button -->
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button
                            type="submit"
                            title="{{ __('Keluar') }}"
                            class="w-9 h-9 rounded-lg border border-hairline bg-white hover:bg-rose-50 hover:border-rose-200 text-gray-500 hover:text-rose-600 flex items-center justify-center transition-colors cursor-pointer"
                        >
                            <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
                        </button>
                    </form>
                </div>
            </header>

            <!-- ==================== MAIN CONTENT AREA ==================== -->
            <main class="flex-1 flex flex-col min-w-0 bg-white">

                    <!-- Header Row -->
                    <div class="px-5 sm:px-8 pt-6 pb-5 flex flex-wrap items-center justify-between gap-4 border-b border-hairline">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                <h1 class="text-[22px] sm:text-[26px] font-semibold tracking-[-0.025em] text-gray-900 leading-tight">
                                    {{ __('Pengajuan Pelatihan & Ruangan') }}
                                </h1>
                            </div>
                            <p class="text-[12px] sm:text-[13px] text-gray-500 mt-0.5">
                                {{ __('Kelola permohonan keikutsertaan pelatihan kompetensi serta reservasi ruang pertemuan/training.') }}
                            </p>
                        </div>

                        <!-- Right CTA Button -->
                        <div class="flex items-center gap-2.5">
                            <button 
                                type="button" 
                                wire:click="bukaModal" 
                                class="btn-dark-cta inline-flex items-center gap-2 h-9 px-4 rounded-lg text-white text-[12px] font-semibold transition-all cursor-pointer shadow-xs active:scale-95"
                            >
                                <i class="fa-solid fa-plus text-xs"></i>
                                <span>{{ __('Buat Pengajuan Baru') }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Alerts if session success exists -->
                    @if (session('success'))
                        <div class="mx-5 sm:mx-8 mt-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                                <span class="font-medium">{{ session('success') }}</span>
                            </div>
                            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 cursor-pointer">
                                <i class="fa-solid fa-xmark text-xs"></i>
                            </button>
                        </div>
                    @endif

                    <div class="p-5 sm:p-8 space-y-6">

                        <!-- Control Bar: Filter Pills & Search -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 flex-wrap">
                            <div class="inline-flex items-center gap-1 p-1 bg-[#F4F5F7] border border-hairline rounded-xl text-xs font-semibold overflow-x-auto shrink-0 max-w-full">
                                <button 
                                    type="button" 
                                    wire:click="$set('filterStatus', '')" 
                                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg transition-all cursor-pointer whitespace-nowrap {{ $filterStatus === '' ? 'bg-white text-gray-900 shadow-xs font-bold' : 'text-gray-500 hover:text-gray-900' }}"
                                >
                                    <span>{{ __('Semua') }}</span>
                                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ $filterStatus === '' ? 'bg-gray-900 text-white' : 'bg-gray-200 text-gray-700' }}">
                                        {{ $counts['all'] ?? 0 }}
                                    </span>
                                </button>

                                <button 
                                    type="button" 
                                    wire:click="$set('filterStatus', 'pending')" 
                                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg transition-all cursor-pointer whitespace-nowrap {{ $filterStatus === 'pending' ? 'bg-white text-amber-700 shadow-xs font-bold' : 'text-gray-500 hover:text-gray-900' }}"
                                >
                                    <span>{{ __('Menunggu') }}</span>
                                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ $filterStatus === 'pending' ? 'bg-amber-500 text-white' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $counts['pending'] ?? 0 }}
                                    </span>
                                </button>

                                <button 
                                    type="button" 
                                    wire:click="$set('filterStatus', 'approved')" 
                                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg transition-all cursor-pointer whitespace-nowrap {{ $filterStatus === 'approved' ? 'bg-white text-emerald-700 shadow-xs font-bold' : 'text-gray-500 hover:text-gray-900' }}"
                                >
                                    <span>{{ __('Disetujui') }}</span>
                                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ $filterStatus === 'approved' ? 'bg-emerald-600 text-white' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $counts['approved'] ?? 0 }}
                                    </span>
                                </button>

                                <button 
                                    type="button" 
                                    wire:click="$set('filterStatus', 'rejected')" 
                                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg transition-all cursor-pointer whitespace-nowrap {{ $filterStatus === 'rejected' ? 'bg-white text-rose-700 shadow-xs font-bold' : 'text-gray-500 hover:text-gray-900' }}"
                                >
                                    <span>{{ __('Ditolak') }}</span>
                                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold {{ $filterStatus === 'rejected' ? 'bg-rose-500 text-white' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $counts['rejected'] ?? 0 }}
                                    </span>
                                </button>
                            </div>

                            <!-- Search Input -->
                            <div class="relative w-full sm:w-72 shrink-0">
                                <span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); pointer-events: none; color: #94a3b8; font-size: 13px;">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                </span>
                                <input 
                                    type="text" 
                                    wire:model.live.debounce.300ms="search" 
                                    placeholder="{{ __('Cari judul atau ruangan...') }}" 
                                    style="width: 100%; padding: 8px 32px 8px 36px; border: 1px solid #EBECEF; border-radius: 12px; font-size: 13px; background: #ffffff; outline: none; transition: all 0.15s ease;"
                                    class="focus:ring-2 focus:ring-blue-500/15 focus:border-blue-500 text-gray-800 placeholder-gray-400"
                                />
                                @if ($search !== '')
                                    <button 
                                        type="button" 
                                        wire:click="$set('search', '')" 
                                        style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; cursor: pointer; border: none; background: none;"
                                        class="hover:text-gray-600"
                                    >
                                        <i class="fa-solid fa-circle-xmark text-xs"></i>
                                    </button>
                                @endif
                            </div>
                        </div>

                        <!-- Main Table / Content List -->
                        @if ($requests->count() > 0)
                            <div class="corner-ticks rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-xs">
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-xs sm:text-sm border-collapse">
                                        <thead>
                                            <tr class="bg-slate-50/75 border-b border-slate-200/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                                <th class="py-3.5 px-4 sm:px-6">{{ __('Judul & Kebutuhan') }}</th>
                                                <th class="py-3.5 px-4 whitespace-nowrap">{{ __('Kategori') }}</th>
                                                <th class="py-3.5 px-4 whitespace-nowrap">{{ __('Ruangan') }}</th>
                                                <th class="py-3.5 px-4 whitespace-nowrap">{{ __('Waktu Pelaksanaan') }}</th>
                                                <th class="py-3.5 px-4 text-center whitespace-nowrap">{{ __('Status') }}</th>
                                                <th class="py-3.5 px-4 sm:px-6 text-right whitespace-nowrap">{{ __('Aksi') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach ($requests as $item)
                                                <tr class="hover:bg-slate-50/60 transition-colors group">
                                                    <td class="py-3.5 px-4 sm:px-6">
                                                        <div class="font-bold text-gray-900 group-hover:text-blue-600 transition-colors line-clamp-1">{{ $item->title }}</div>
                                                        <div class="text-[11px] text-gray-500 line-clamp-1 mt-0.5">{{ $item->reason }}</div>
                                                    </td>
                                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-semibold {{ $item->kind === 'training' ? 'bg-blue-50 text-blue-700 border border-blue-200/60' : 'bg-purple-50 text-purple-700 border border-purple-200/60' }}">
                                                            {{ $item->kind === 'training' ? __('Pelatihan') : __('Ruangan Saja') }}
                                                        </span>
                                                    </td>
                                                    <td class="py-3.5 px-4 whitespace-nowrap text-gray-700 font-medium text-xs">
                                                        {{ $item->room?->name ?? ($item->room_name_custom ?: __('Tanpa Ruangan')) }}
                                                    </td>
                                                    <td class="py-3.5 px-4 whitespace-nowrap text-xs text-gray-600">
                                                        <div class="flex items-center gap-1.5 text-gray-700 font-medium text-[12px]">
                                                            <i class="fa-regular fa-calendar-check text-slate-400 text-xs"></i>
                                                            <span>{{ $item->start_time ? $item->start_time->format('d M Y') : '-' }}</span>
                                                        </div>
                                                        <div class="text-[11px] text-gray-400 ml-4">
                                                            {{ $item->start_time ? $item->start_time->format('H:i') : '' }} - {{ $item->end_time ? $item->end_time->format('H:i') : '' }} WIB
                                                        </div>
                                                    </td>
                                                    <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                                        @if ($item->status === 'approved')
                                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-500/10 text-emerald-700 border border-emerald-200/80">
                                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                                {{ __('Disetujui') }}
                                                            </span>
                                                        @elseif ($item->status === 'rejected')
                                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-500/10 text-rose-700 border border-rose-200/80">
                                                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                                {{ __('Ditolak') }}
                                                            </span>
                                                        @else
                                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-500/10 text-amber-700 border border-amber-200/80">
                                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                                {{ __('Menunggu') }}
                                                            </span>
                                                        @endif
                                                    </td>
                                                    <td class="py-3.5 px-4 sm:px-6 text-right whitespace-nowrap">
                                                        <button 
                                                            type="button" 
                                                            wire:click="lihatDetail({{ $item->id }})" 
                                                            class="inline-flex items-center gap-1 px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 hover:text-slate-900 rounded-lg text-xs font-semibold transition-all cursor-pointer border border-slate-200 shadow-2xs"
                                                        >
                                                            <i class="fa-regular fa-eye text-slate-400 text-[10px]"></i>
                                                            <span>{{ __('Detail') }}</span>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>

                                @if ($requests->hasPages())
                                    <div class="p-4 border-t border-hairline">
                                        {{ $requests->links() }}
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="corner-ticks rounded-xl border border-hairline bg-white p-12 text-center text-gray-400">
                                <div class="w-14 h-14 mx-auto rounded-xl bg-gray-50 flex items-center justify-center text-gray-300 text-2xl mb-3 border border-hairline">
                                    <i class="fa-solid fa-inbox"></i>
                                </div>
                                <h4 class="text-sm font-bold text-gray-700">{{ __('Tidak Ada Pengajuan') }}</h4>
                                <p class="text-xs text-gray-400 max-w-sm mx-auto mt-1 leading-relaxed">
                                    {{ __('Anda belum pernah membuat permohonan pelatihan atau reservasi ruangan.') }}
                                </p>
                                <div class="pt-4">
                                    <button 
                                        type="button" 
                                        wire:click="bukaModal" 
                                        class="btn-dark-cta inline-flex items-center gap-2 px-4 py-2 rounded-lg text-white text-xs font-semibold shadow-xs"
                                    >
                                        <i class="fa-solid fa-plus text-xs"></i>
                                        <span>{{ __('Buat Pengajuan Sekarang') }}</span>
                                    </button>
                                </div>
                            </div>
                        @endif

                    </div>
                </main>
        </div>

        <!-- ==================== MODAL DETAIL PENGAJUAN ==================== -->
        @if ($selectedRequest)
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/40 backdrop-blur-[2px] transition-opacity animate-fade-in overflow-y-auto">
                <div class="bg-white rounded-2xl max-w-xl w-full p-6 shadow-tooltip border border-hairline space-y-5 animate-modal my-8">
                    <div class="flex items-start justify-between gap-4 pb-4 border-b border-hairline">
                        <div>
                            <div class="flex items-center gap-2">
                                @if ($selectedRequest->status === 'approved')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        {{ __('Disetujui') }}
                                    </span>
                                @elseif ($selectedRequest->status === 'rejected')
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">
                                        {{ __('Ditolak') }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                        {{ __('Menunggu Review HRD') }}
                                    </span>
                                @endif

                                <span class="text-xs text-gray-400">
                                    &bull; {{ $selectedRequest->created_at->format('d M Y H:i') }}
                                </span>
                            </div>
                            <h2 class="text-[16px] font-bold text-gray-900 mt-1 leading-snug">
                                {{ $selectedRequest->title }}
                            </h2>
                        </div>

                        <button 
                            type="button" 
                            wire:click="tutupDetail" 
                            class="w-7 h-7 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-gray-700 flex items-center justify-center transition-colors cursor-pointer shrink-0"
                        >
                            <i class="fa-solid fa-xmark text-sm"></i>
                        </button>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div class="p-3 bg-[#F8F9FA] rounded-xl border border-hairline">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">
                                {{ __('Kategori & Tipe') }}
                            </span>
                            <div class="font-semibold text-gray-800">
                                {{ $selectedRequest->kind === 'training' ? __('Request Pelatihan') : __('Reservasi Ruangan') }}
                            </div>
                            <div class="text-gray-500 capitalize mt-0.5">
                                {{ $selectedRequest->type === 'internal' ? __('Pelatihan Internal') : __('Pelatihan Eksternal') }}
                            </div>
                            @if ($selectedRequest->type === 'external' && $selectedRequest->estimated_budget !== null)
                                <div class="text-blue-700 font-semibold mt-1">
                                    {{ __('Estimasi Anggaran') }}: Rp {{ number_format((float) $selectedRequest->estimated_budget, 0, ',', '.') }}
                                </div>
                            @endif
                        </div>

                        <div class="p-3 bg-[#F8F9FA] rounded-xl border border-hairline">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">
                                {{ __('Lokasi Ruangan') }}
                            </span>
                            <div class="font-semibold text-gray-800">
                                {{ $selectedRequest->room?->name ?? ($selectedRequest->room_name_custom ?: __('Tanpa Ruangan')) }}
                            </div>
                        </div>

                        <div class="col-span-2 p-3 bg-[#F8F9FA] rounded-xl border border-hairline">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">
                                {{ __('Jadwal Pelaksanaan') }}
                            </span>
                            <div class="font-semibold text-gray-800 flex items-center gap-2">
                                <i class="fa-regular fa-calendar text-gray-400"></i>
                                <span>{{ $selectedRequest->start_time ? $selectedRequest->start_time->format('l, d F Y') : '-' }}</span>
                            </div>
                            <div class="text-gray-600 mt-1 flex items-center gap-2">
                                <i class="fa-regular fa-clock text-gray-400"></i>
                                <span>
                                    {{ $selectedRequest->start_time ? $selectedRequest->start_time->format('H:i') : '' }} - {{ $selectedRequest->end_time ? $selectedRequest->end_time->format('H:i') : '' }} WIB
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">
                                {{ __('Alasan Kebutuhan') }}
                            </span>
                            <div class="p-3 bg-[#F8F9FA] rounded-xl border border-hairline text-gray-700 leading-relaxed whitespace-pre-wrap">
                                {{ $selectedRequest->reason }}
                            </div>
                        </div>

                        <div>
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">
                                {{ __('Sasaran / Target Output') }}
                            </span>
                            <div class="p-3 bg-[#F8F9FA] rounded-xl border border-hairline text-gray-700 leading-relaxed whitespace-pre-wrap">
                                {{ $selectedRequest->objective }}
                            </div>
                        </div>

                        @if ($selectedRequest->admin_note)
                            <div class="p-3.5 rounded-xl {{ $selectedRequest->status === 'approved' ? 'bg-emerald-50 border border-emerald-200 text-emerald-900' : 'bg-rose-50 border border-rose-200 text-rose-900' }}">
                                <div class="flex items-center gap-2 font-bold text-[11px] mb-1">
                                    <i class="fa-solid fa-message text-xs"></i>
                                    <span>{{ __('Catatan Review HRD') }}:</span>
                                </div>
                                <p class="text-xs leading-relaxed whitespace-pre-wrap">
                                    {{ $selectedRequest->admin_note }}
                                </p>
                            </div>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-hairline flex justify-end">
                        <button 
                            type="button" 
                            wire:click="tutupDetail" 
                            class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition-colors cursor-pointer"
                        >
                            {{ __('Tutup') }}
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <!-- ==================== MODAL FORM BUAT PENGAJUAN BARU ==================== -->
        @if ($modalOpen)
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/40 backdrop-blur-[2px] transition-opacity animate-fade-in overflow-y-auto">
                <div class="bg-white rounded-2xl max-w-2xl w-full p-6 sm:p-7 shadow-tooltip border border-hairline space-y-5 animate-modal my-8">
                    
                    <div class="flex items-start justify-between gap-4 pb-4 border-b border-hairline">
                        <div>
                            <h2 class="text-base sm:text-lg font-bold text-gray-900 flex items-center gap-2">
                                <i class="fa-solid fa-paper-plane text-blue-600 text-sm"></i>
                                <span>{{ __('Buat Permohonan Pelatihan Baru') }}</span>
                            </h2>
                            <p class="text-xs text-gray-500 mt-0.5">
                                {{ __('Isi formulir berikut dengan lengkap untuk ditinjau oleh HRD.') }}
                            </p>
                        </div>

                        <button 
                            type="button" 
                            wire:click="tutupModal" 
                            class="w-7 h-7 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-gray-700 flex items-center justify-center transition-colors cursor-pointer shrink-0"
                        >
                            <i class="fa-solid fa-xmark text-sm"></i>
                        </button>
                    </div>

                    <form wire:submit="simpan" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                                    {{ __('Kategori Permohonan') }} <span class="text-rose-500">*</span>
                                </label>
                                <div class="grid grid-cols-2 gap-2 p-1 bg-[#F4F5F7] rounded-xl border border-hairline">
                                    <button 
                                        type="button" 
                                        wire:click="$set('kind', 'training')" 
                                        class="py-2 text-xs font-semibold rounded-lg transition-all cursor-pointer {{ $kind === 'training' ? 'bg-white text-blue-600 shadow-xs' : 'text-gray-600 hover:text-gray-900' }}"
                                    >
                                        {{ __('Pelatihan') }}
                                    </button>
                                    <button 
                                        type="button" 
                                        wire:click="$set('kind', 'room')" 
                                        class="py-2 text-xs font-semibold rounded-lg transition-all cursor-pointer {{ $kind === 'room' ? 'bg-white text-purple-600 shadow-xs' : 'text-gray-600 hover:text-gray-900' }}"
                                    >
                                        {{ __('Ruangan Saja') }}
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                                    {{ __('Tipe Pelaksanaan') }} <span class="text-rose-500">*</span>
                                </label>
                                <div class="grid grid-cols-2 gap-2 p-1 bg-[#F4F5F7] rounded-xl border border-hairline">
                                    <button 
                                        type="button" 
                                        wire:click="$set('type', 'internal')" 
                                        class="py-2 text-xs font-semibold rounded-lg transition-all cursor-pointer {{ $type === 'internal' ? 'bg-white text-gray-900 shadow-xs' : 'text-gray-600 hover:text-gray-900' }}"
                                    >
                                        {{ __('Internal') }}
                                    </button>
                                    <button 
                                        type="button" 
                                        wire:click="$set('type', 'external')" 
                                        class="py-2 text-xs font-semibold rounded-lg transition-all cursor-pointer {{ $type === 'external' ? 'bg-white text-gray-900 shadow-xs' : 'text-gray-600 hover:text-gray-900' }}"
                                    >
                                        {{ __('Eksternal') }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        @if ($kind === 'training' && $type === 'external')
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
                                    {{ __('Estimasi Anggaran') }} <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-xs font-semibold text-gray-500">Rp</span>
                                    <input
                                        type="text"
                                        inputmode="numeric"
                                        autocomplete="off"
                                        wire:model="estimated_budget"
                                        x-on:input="$el.value = $el.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.')"
                                        placeholder="5.000.000"
                                        class="w-full pl-10 pr-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 transition-all shadow-xs"
                                    />
                                </div>
                                @error('estimated_budget') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
                                {{ __('Judul / Nama Pelatihan') }} <span class="text-rose-500">*</span>
                            </label>
                            <input 
                                type="text" 
                                wire:model="title" 
                                placeholder="{{ __('Contoh: Pelatihan Standard Operational Procedure (SOP) Produksi') }}" 
                                class="w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 transition-all shadow-xs"
                            />
                            @error('title') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
                                    {{ __('Email Konfirmasi') }} <span class="text-rose-500">*</span>
                                </label>
                                <input 
                                    type="email" 
                                    wire:model="email" 
                                    placeholder="karyawan@donlim.com" 
                                    class="w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 transition-all shadow-xs"
                                />
                                @error('email') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
                                    {{ __('Pilihan Ruangan') }}
                                </label>
                                <select 
                                    wire:model="room_id" 
                                    class="w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 transition-all shadow-xs cursor-pointer"
                                >
                                    <option value="">-- {{ __('Tanpa Ruangan / Lokasi Lain') }} --</option>
                                    @foreach ($rooms as $r)
                                        <option value="{{ $r->id }}">
                                            {{ $r->name }} ({{ __('Kapasitas: :cap orang', ['cap' => $r->capacity]) }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('room_id') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
                                    {{ __('Waktu Mulai') }} <span class="text-rose-500">*</span>
                                </label>
                                <input 
                                    type="datetime-local" 
                                    wire:model="start_time" 
                                    class="w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 transition-all shadow-xs"
                                />
                                @error('start_time') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
                                    {{ __('Waktu Selesai') }} <span class="text-rose-500">*</span>
                                </label>
                                <input 
                                    type="datetime-local" 
                                    wire:model="end_time" 
                                    class="w-full px-3.5 py-2.5 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 transition-all shadow-xs"
                                />
                                @error('end_time') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
                                {{ __('Alasan Kebutuhan Pelatihan') }} <span class="text-rose-500">*</span>
                            </label>
                            <textarea 
                                wire:model="reason" 
                                rows="2" 
                                placeholder="{{ __('Jelaskan latar belakang atau alasan mengapa training ini diperlukan...') }}" 
                                class="w-full px-3.5 py-2 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 transition-all shadow-xs"
                            ></textarea>
                            @error('reason') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
                                {{ __('Tujuan / Sasaran Output') }} <span class="text-rose-500">*</span>
                            </label>
                            <textarea 
                                wire:model="objective" 
                                rows="2" 
                                placeholder="{{ __('Hasil kompetensi apa yang diharapkan setelah pelatihan selesai...') }}" 
                                class="w-full px-3.5 py-2 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 transition-all shadow-xs"
                            ></textarea>
                            @error('objective') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-gray-700 mb-1">
                                {{ __('Keterangan Tambahan (Opsional)') }}
                            </label>
                            <textarea 
                                wire:model="description" 
                                rows="2" 
                                placeholder="{{ __('Informasi pendukung lainnya jika ada...') }}" 
                                class="w-full px-3.5 py-2 bg-white border border-gray-200 rounded-xl text-xs sm:text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 transition-all shadow-xs"
                            ></textarea>
                        </div>

                        <div class="pt-4 border-t border-hairline flex items-center justify-end gap-2.5">
                            <button 
                                type="button" 
                                wire:click="tutupModal" 
                                class="px-4 py-2 border border-hairline hover:bg-gray-50 text-gray-600 text-xs font-medium rounded-lg transition-colors cursor-pointer"
                            >
                                {{ __('Batal') }}
                            </button>
                            <button 
                                type="submit" 
                                wire:loading.attr="disabled" 
                                class="btn-dark-cta px-4 py-2 text-white text-xs font-semibold rounded-lg shadow-xs transition-all cursor-pointer flex items-center gap-2"
                            >
                                <span wire:loading.remove>{{ __('Kirim Pengajuan') }}</span>
                                <span wire:loading class="flex items-center gap-2">
                                    <i class="fa-solid fa-spinner animate-spin text-xs"></i>
                                    <span>{{ __('Menyimpan...') }}</span>
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- ==================== COMMAND PALETTE MODAL (⌘K) ==================== -->
        <div id="command-modal" class="hidden fixed inset-0 z-50 bg-gray-900/30 backdrop-blur-[2px] flex items-start justify-center pt-[12vh] px-4" onclick="closeModalOnBackdrop(event, 'command-modal')">
            <div class="w-full max-w-lg bg-white rounded-2xl border border-hairline shadow-tooltip overflow-hidden animate-modal">
                <div class="flex items-center gap-3 px-4 py-3.5 border-b border-hairline">
                    <i class="fa-solid fa-magnifying-glass text-blue-600 shrink-0 text-sm"></i>
                    <input
                        id="command-input"
                        type="text"
                        placeholder="{{ __('Cari pengajuan, ruangan, atau halaman...') }}"
                        class="w-full text-[14px] text-gray-900 placeholder-gray-400 focus:outline-none bg-transparent"
                        oninput="filterCommandItems(this.value)"
                    />
                    <kbd class="px-1.5 py-0.5 text-[11px] font-medium text-gray-400 bg-gray-100 rounded">ESC</kbd>
                </div>
                <div id="command-results" class="p-2 max-h-72 overflow-y-auto space-y-0.5 text-xs">
                    <p class="px-2.5 py-1.5 text-[11px] font-medium uppercase tracking-wider text-gray-400">{{ __('Navigasi Cepat') }}</p>
                    <a href="{{ route('karyawan.dashboard') }}" class="cmd-item w-full flex items-center justify-between px-2.5 py-2 rounded-lg hover:bg-gray-50 text-left text-[13px] text-gray-700">
                        <span class="flex items-center gap-2.5"><i class="fa-solid fa-gauge-high text-gray-500"></i> {{ __('Dashboard Overview') }}</span>
                        <span class="text-[11px] text-gray-400">Home</span>
                    </a>
                    <a href="{{ route('karyawan.ujian.index') }}" class="cmd-item w-full flex items-center justify-between px-2.5 py-2 rounded-lg hover:bg-gray-50 text-left text-[13px] text-gray-700">
                        <span class="flex items-center gap-2.5"><i class="fa-solid fa-laptop-code text-blue-500"></i> {{ __('Portal Ujian CBT') }}</span>
                        <span class="text-[11px] text-gray-400">CBT</span>
                    </a>
                </div>
            </div>
        </div>

        <div id="toast-container" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

    </div>

    <!-- Script Utilities -->
    <script>
        function openCommandModal() {
            const modal = document.getElementById('command-modal');
            if (modal) {
                modal.classList.remove('hidden');
                const input = document.getElementById('command-input');
                if (input) {
                    input.value = '';
                    filterCommandItems('');
                    setTimeout(() => input.focus(), 50);
                }
            }
        }

        function closeCommandModal() {
            const modal = document.getElementById('command-modal');
            if (modal) modal.classList.add('hidden');
        }

        function filterCommandItems(query) {
            const q = query.toLowerCase();
            document.querySelectorAll('.cmd-item').forEach((item) => {
                item.style.display = item.textContent.toLowerCase().includes(q) ? 'flex' : 'none';
            });
        }

        function closeModalOnBackdrop(event, modalId) {
            if (event.target.id === modalId) {
                document.getElementById(modalId).classList.add('hidden');
            }
        }

        function showToast(message, type = 'info') {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const toast = document.createElement('div');
            const dotColor = type === 'success' ? 'bg-emerald-500' : 'bg-blue-500';

            toast.className = 'pointer-events-auto flex items-center gap-2.5 bg-gray-900 text-white text-[12px] font-medium px-3.5 py-2.5 rounded-xl shadow-lg animate-modal';
            toast.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${dotColor} shrink-0"></span><span>${message}</span>`;

            container.appendChild(toast);
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(6px)';
                toast.style.transition = 'all 0.2s ease';
                setTimeout(() => toast.remove(), 220);
            }, 2600);
        }

        document.addEventListener('keydown', (e) => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                openCommandModal();
            } else if (e.key === 'Escape') {
                closeCommandModal();
            }
        });
    </script>
</div>
