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
                            class="relative h-full inline-flex items-center px-1.5 text-[13px] font-semibold text-gray-900 transition-colors whitespace-nowrap"
                        >
                            <span>{{ __('Ujian CBT') }}</span>
                            <span class="absolute bottom-0 left-0 right-0 h-[2px] bg-gray-900 rounded-t-full"></span>
                        </a>

                        <a
                            href="{{ route('karyawan.training.index') }}"
                            class="relative h-full inline-flex items-center px-1.5 text-[13px] font-medium text-gray-500 hover:text-gray-900 transition-colors whitespace-nowrap"
                        >
                            <span>{{ __('Pengajuan Training') }}</span>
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
                                <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                                <h1 class="text-[22px] sm:text-[26px] font-semibold tracking-[-0.025em] text-gray-900 leading-tight">
                                    {{ __('Portal Ujian Kompetensi CBT') }}
                                </h1>
                            </div>
                            <p class="text-[12px] sm:text-[13px] text-gray-500 mt-0.5">
                                {{ __('Sistem evaluasi kemampuan online karyawan PT Donlim Indonesia.') }}
                            </p>
                        </div>

                        <!-- Right Status / Clock -->
                        <div class="flex items-center gap-2.5">
                            <div class="text-[11px] font-semibold text-gray-500 bg-[#F4F5F7] px-3 py-2 rounded-lg hidden sm:inline-flex items-center gap-1.5 border border-hairline">
                                <i class="fa-regular fa-clock text-gray-400"></i>
                                <span>{{ now()->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d M Y, H:i') }} WIB</span>
                            </div>
                        </div>
                    </div>

                    <!-- Alerts if session error exists -->
                    @if (session('error'))
                        <div class="mx-5 sm:mx-8 mt-4 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-circle-exclamation text-rose-500 text-sm"></i>
                                <span class="font-medium">{{ session('error') }}</span>
                            </div>
                            <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 cursor-pointer">
                                <i class="fa-solid fa-xmark text-xs"></i>
                            </button>
                        </div>
                    @endif

                    <div class="p-5 sm:p-8 space-y-6">

                        <!-- ==================== 1. UJIAN SEDANG BERLANGSUNG ==================== -->
                        @if ($sedangBerlangsung->isNotEmpty())
                            <div class="space-y-2.5">
                                @foreach ($sedangBerlangsung as $sb)
                                    <div
                                        class="p-3.5 sm:p-4 rounded-xl border border-slate-200/90 bg-white hover:border-slate-300 transition-all flex flex-col md:flex-row md:items-center justify-between gap-3 shadow-2xs">
                                        <div class="flex items-center gap-3">
                                            <div
                                                class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 border border-amber-200/60 flex items-center justify-center shrink-0 text-sm">
                                                <i class="fa-solid fa-hourglass-half"></i>
                                            </div>
                                            <div>
                                                <div class="flex items-center gap-2 mb-0.5">
                                                    <span class="inline-flex items-center gap-1.5 text-[10px] font-semibold text-amber-700 bg-amber-50 border border-amber-200/60 px-2 py-0.5 rounded">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                        {{ __('Sesi Ujian Sedang Berlangsung') }}
                                                    </span>
                                                    @if($sb->ujian?->jenis === 'karyawan_baru')
                                                        <span class="text-[10px] font-semibold text-blue-700 bg-blue-50 border border-blue-200/60 px-2 py-0.5 rounded">
                                                            {{ __('Karyawan Baru') }}
                                                        </span>
                                                    @endif
                                                </div>
                                                <h3 class="font-bold text-[14px] text-slate-900 leading-tight">
                                                    {{ $sb->ujian->nama_ujian }}
                                                </h3>
                                                <div class="flex items-center gap-2.5 mt-1 text-[11px] text-slate-500">
                                                    <span class="text-amber-700 font-medium">
                                                        {{ __('Sisa Waktu') }}: <strong class="text-slate-800 font-semibold">{{ floor($sb->sisaDetik() / 60) }} {{ __('Menit') }}</strong>
                                                    </span>
                                                    @if($sb->waktu_mulai)
                                                        <span class="text-slate-300">&bull;</span>
                                                        <span>{{ __('Dimulai') }}: {{ $sb->waktu_mulai->timezone(config('app.timezone', 'Asia/Jakarta'))->format('H:i') }} WIB</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                        <a href="{{ route('karyawan.ujian.kerjakan', $sb) }}"
                                            class="inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 active:scale-[0.98] text-white text-xs font-semibold shrink-0 transition-all shadow-2xs">
                                            <span>{{ __('Lanjutkan Sekarang') }}</span>
                                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <!-- ==================== 2. UJIAN TERSEDIA ==================== -->
                        <div class="corner-ticks rounded-xl border border-hairline bg-white p-5 space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-hairline flex-wrap gap-2">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-[#F5F6F8] text-blue-600 flex items-center justify-center text-xs font-bold border border-gray-100">
                                        <i class="fa-solid fa-file-signature"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-gray-900 text-[14px]">{{ __('Ujian yang Tersedia untuk Anda') }}</h3>
                                        <p class="text-[11px] text-gray-400">{{ __('Pilih modul ujian dan masukkan kode token dari pengawas untuk memulai.') }}</p>
                                    </div>
                                </div>
                                <span class="text-[11px] font-semibold text-gray-500 bg-[#F4F5F7] px-2.5 py-1 rounded-md border border-hairline">
                                    {{ $tersedia->count() }} {{ __('Modul Aktif') }}
                                </span>
                            </div>

                            @if ($tersedia->isEmpty())
                                <div class="text-center py-10 text-gray-400">
                                    <div class="w-12 h-12 mx-auto rounded-xl bg-gray-50 flex items-center justify-center text-gray-300 text-xl mb-2.5 border border-hairline">
                                        <i class="fa-regular fa-calendar-check"></i>
                                    </div>
                                    <p class="text-[13px] font-bold text-gray-700">{{ __('Tidak ada ujian yang sedang aktif untuk Anda saat ini.') }}</p>
                                    <span class="text-[11px] text-gray-400 mt-0.5 block">{{ __('Ujian baru akan muncul sesuai jadwal yang telah ditentukan oleh HRD.') }}</span>
                                </div>
                            @else
                                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 pt-1">
                                    @foreach ($tersedia as $ujian)
                                        <div class="p-4 rounded-xl border border-hairline hover:border-blue-300 bg-white hover:bg-blue-50/15 transition-all flex flex-col justify-between shadow-[0_1px_3px_rgba(0,0,0,0.02)] group">
                                            <div class="space-y-2.5">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $ujian->jenis === 'karyawan_baru' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200/60' : 'bg-blue-50 text-blue-700 border border-blue-200/60' }}">
                                                        {{ $ujian->jenis === 'karyawan_baru' ? __('Karyawan Baru') : __('Perorangan') }}
                                                    </span>

                                                    <span class="text-[10px] font-semibold text-gray-500 bg-gray-50 px-2 py-0.5 rounded border border-hairline flex items-center gap-1">
                                                        <i class="fa-regular fa-clock text-[9px]"></i>
                                                        <span>{{ $ujian->durasi_menit }} {{ __('Menit') }}</span>
                                                    </span>
                                                </div>

                                                <h4 class="font-bold text-gray-900 text-[13px] group-hover:text-blue-600 transition-colors line-clamp-2">
                                                    {{ $ujian->nama_ujian }}
                                                </h4>

                                                <div class="flex items-center gap-2 text-[11px] text-gray-500 pt-0.5">
                                                    <span class="flex items-center gap-1">
                                                        <i class="fa-solid fa-file-circle-question text-gray-400 text-[10px]"></i>
                                                        {{ $ujian->soal_count ?? $ujian->soals_count ?? $ujian->soal()->count() }} {{ __('Soal') }}
                                                    </span>
                                                    <span>&bull;</span>
                                                    <span>{{ __('Pass') }}: <strong>{{ $ujian->passing_grade }}</strong></span>
                                                </div>
                                            </div>

                                            <div class="pt-3 mt-3 border-t border-hairline flex items-center justify-between">
                                                <span class="text-[11px] text-gray-400 font-medium">{{ __('Perlu Token') }}</span>
                                                <button 
                                                    type="button" 
                                                    wire:click="bukaModalToken({{ $ujian->id }})" 
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-semibold rounded-lg shadow-xs transition-colors cursor-pointer"
                                                >
                                                    <i class="fa-solid fa-key text-[10px] text-amber-300"></i>
                                                    <span>{{ __('Mulai Ujian') }}</span>
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <!-- ==================== 3. RIWAYAT EVALUASI CBT ==================== -->
                        <div class="corner-ticks rounded-2xl border border-slate-200/80 bg-white shadow-xs overflow-hidden">
                            <div class="p-5 flex items-center justify-between border-b border-slate-200/80 flex-wrap gap-3 bg-gradient-to-r from-white via-white to-slate-50/50">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm font-bold border border-emerald-100/70 shadow-xs">
                                        <i class="fa-solid fa-clock-rotate-left"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-gray-900 text-[15px] tracking-tight">{{ __('Riwayat Hasil Evaluasi CBT') }}</h3>
                                        <p class="text-[12px] text-gray-500">{{ __('Rekapitulasi skor evaluasi kompetensi CBT yang telah Anda tempuh.') }}</p>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-700 bg-emerald-50/80 px-3 py-1 rounded-full border border-emerald-200/60 shadow-2xs">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    {{ $riwayat->count() }} {{ __('Selesai') }}
                                </span>
                            </div>

                            @if ($riwayat->isEmpty())
                                <div class="text-center py-12 px-4">
                                    <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 mx-auto flex items-center justify-center text-lg mb-3">
                                        <i class="fa-regular fa-clipboard"></i>
                                    </div>
                                    <p class="text-[14px] font-semibold text-gray-800">{{ __('Belum ada riwayat ujian yang diselesaikan.') }}</p>
                                    <span class="text-[12px] text-gray-400 mt-1 max-w-sm mx-auto block">{{ __('Hasil ujian dan nilai evaluasi CBT Anda akan tercatat secara otomatis di sini.') }}</span>
                                </div>
                            @else
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-[12px] border-collapse">
                                        <thead>
                                            <tr class="bg-slate-50/75 border-b border-slate-200/80 text-slate-500 font-bold text-[11px] uppercase tracking-wider">
                                                <th class="py-3 px-5">{{ __('Modul Ujian') }}</th>
                                                <th class="py-3 px-4">{{ __('Waktu Selesai') }}</th>
                                                <th class="py-3 px-4 text-center">{{ __('Nilai Total') }}</th>
                                                <th class="py-3 px-4 text-center">{{ __('Status') }}</th>
                                                <th class="py-3 px-5 text-right">{{ __('Aksi') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100">
                                            @foreach ($riwayat as $r)
                                                <tr class="hover:bg-slate-50/60 transition-colors group">
                                                    <td class="py-3.5 px-5">
                                                        <div class="font-bold text-gray-900 text-[13px] group-hover:text-blue-600 transition-colors">{{ $r->ujian?->nama_ujian }}</div>
                                                        <div class="flex items-center gap-2 mt-1">
                                                            <span class="inline-flex items-center gap-1 text-[11px] font-medium text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md">
                                                                <i class="fa-solid fa-bullseye text-[9px] text-slate-400"></i>
                                                                <span>{{ __('Passing Grade') }}: {{ $r->ujian?->passing_grade }} {{ __('Poin') }}</span>
                                                            </span>
                                                            @if ($r->ujian?->jenis === 'karyawan_baru')
                                                                <span class="text-[10px] font-semibold text-blue-700 bg-blue-50 border border-blue-200/60 px-1.5 py-0.5 rounded">
                                                                    {{ __('Karyawan Baru') }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td class="py-3.5 px-4">
                                                        <div class="flex items-center gap-1.5 text-gray-700 font-medium text-[12px]">
                                                            <i class="fa-regular fa-calendar-check text-slate-400 text-xs"></i>
                                                            <span>{{ $r->waktu_selesai?->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d M Y, H:i') }} WIB</span>
                                                        </div>
                                                        <span class="text-[10px] text-slate-400 block mt-0.5 ml-4">
                                                            {{ $r->waktu_selesai?->diffForHumans() }}
                                                        </span>
                                                    </td>
                                                    <td class="py-3.5 px-4 text-center">
                                                        @if ($r->status === 'selesai_dinilai')
                                                            <div class="inline-flex items-baseline gap-1 px-3 py-1 rounded-xl {{ $r->isLulus() ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/80' : 'bg-rose-50 text-rose-700 border border-rose-200/80' }} font-bold text-[14px] shadow-2xs">
                                                                <span>{{ number_format((float)($r->nilai_total ?? 0), 2) }}</span>
                                                                <span class="text-[10px] font-normal opacity-70">/100</span>
                                                            </div>
                                                        @else
                                                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-amber-50 text-amber-700 border border-amber-200/80 font-semibold text-[11px]">
                                                                <i class="fa-solid fa-hourglass-half text-[10px] animate-pulse"></i>
                                                                <span>{{ __('Koreksi Esai') }}</span>
                                                            </div>
                                                        @endif
                                                    </td>
                                                    <td class="py-3.5 px-4 text-center">
                                                        @if ($r->status === 'selesai_dinilai')
                                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $r->isLulus() ? 'bg-emerald-500/10 text-emerald-700 border border-emerald-200/80' : 'bg-rose-500/10 text-rose-700 border border-rose-200/80' }}">
                                                                <span class="w-1.5 h-1.5 rounded-full {{ $r->isLulus() ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                                                {{ $r->isLulus() ? __('Lulus') : __('Tidak Lulus') }}
                                                            </span>
                                                        @else
                                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-500/10 text-amber-700 border border-amber-200/80">
                                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                                {{ __('Menunggu Nilai') }}
                                                            </span>
                                                        @endif
                                                    </td>
                                                    <td class="py-3.5 px-5 text-right">
                                                        <div class="inline-flex items-center justify-end gap-2">
                                                            <a 
                                                                href="{{ route('admin.hasil-ujians.pdf', $r) }}" 
                                                                target="_blank" 
                                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 hover:text-slate-900 text-[11px] font-semibold shadow-2xs transition-all" 
                                                                title="{{ __('Unduh Hasil PDF') }}"
                                                            >
                                                                <i class="fa-regular fa-file-pdf text-rose-500 text-xs"></i>
                                                                <span>PDF</span>
                                                            </a>
                                                            <a 
                                                                href="{{ route('karyawan.ujian.hasil', $r) }}" 
                                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-semibold shadow-2xs hover:shadow transition-all"
                                                            >
                                                                <span>{{ __('Lihat Lembar Hasil') }}</span>
                                                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>

                    </div>
                </main>
        </div>

        <!-- ==================== MODAL: KONFIRMASI TOKEN UJIAN ==================== -->
        @if ($modalTokenOpen)
            <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/40 backdrop-blur-[2px] transition-opacity animate-fade-in overflow-y-auto">
                <div class="bg-white rounded-2xl max-w-md w-full p-6 sm:p-7 shadow-tooltip border border-hairline space-y-5 animate-modal my-8">
                    
                    <!-- Header -->
                    <div class="flex items-start justify-between gap-3 pb-3 border-b border-hairline">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-[#F5F6F8] border border-gray-100 text-blue-600 flex items-center justify-center text-base shrink-0">
                                <i class="fa-solid fa-key"></i>
                            </div>
                            <div>
                                <h2 class="text-[16px] font-bold text-gray-900 leading-tight">
                                    {{ __('Konfirmasi Token Ujian') }}
                                </h2>
                                <p class="text-[11px] text-gray-500 mt-0.5">
                                    {{ $selectedUjian ? $selectedUjian->nama_ujian : __('Masukkan kode token akses ujian CBT') }}
                                </p>
                            </div>
                        </div>

                        <button 
                            type="button" 
                            wire:click="tutupModalToken" 
                            class="w-7 h-7 rounded-lg hover:bg-gray-100 text-gray-400 hover:text-gray-700 flex items-center justify-center transition-colors cursor-pointer shrink-0"
                        >
                            <i class="fa-solid fa-xmark text-sm"></i>
                        </button>
                    </div>

                    <!-- Info Box Ujian Terpilih -->
                    @if ($selectedUjian)
                        <div class="p-3 bg-[#F8F9FA] border border-hairline rounded-xl space-y-1.5 text-[11px] text-gray-600">
                            <div class="flex items-center justify-between font-semibold">
                                <span class="text-gray-500">{{ __('Durasi Pengerjaan') }}:</span>
                                <span class="text-gray-900">{{ $selectedUjian->durasi_menit }} {{ __('Menit') }}</span>
                            </div>
                            <div class="flex items-center justify-between font-semibold">
                                <span class="text-gray-500">{{ __('Passing Grade') }}:</span>
                                <span class="text-gray-900">{{ $selectedUjian->passing_grade }} {{ __('Poin') }}</span>
                            </div>
                            <div class="flex items-center justify-between font-semibold">
                                <span class="text-gray-500">{{ __('Jumlah Butir Soal') }}:</span>
                                <span class="text-gray-900">{{ $selectedUjian->soal_count ?? $selectedUjian->soals_count ?? $selectedUjian->soal()->count() }} {{ __('Soal') }}</span>
                            </div>
                        </div>
                    @endif

                    <!-- Error Alert -->
                    @if ($tokenError)
                        <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-[11px] flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-exclamation text-rose-500 text-xs mt-0.5 shrink-0"></i>
                            <span class="font-medium leading-relaxed">{{ $tokenError }}</span>
                        </div>
                    @endif

                    <!-- Form Token -->
                    <form wire:submit="submitToken" class="space-y-4">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-gray-700 mb-1.5">
                                {{ __('Kode Token Akses') }} <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-gray-400">
                                    <i class="fa-solid fa-shield-halved text-xs"></i>
                                </span>
                                <input 
                                    type="text" 
                                    wire:model="tokenInput" 
                                    autofocus
                                    maxlength="50"
                                    placeholder="{{ __('MASUKKAN KODE TOKEN') }}" 
                                    class="w-full pl-10 pr-4 py-2.5 bg-white border border-gray-300 rounded-xl font-mono text-[14px] font-bold text-gray-900 placeholder-gray-400 focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/15 uppercase tracking-widest text-center shadow-xs"
                                />
                            </div>
                            <p class="text-[11px] text-gray-400 mt-2 flex items-start gap-1.5 leading-relaxed">
                                <i class="fa-solid fa-circle-info text-blue-500 text-xs mt-0.5 shrink-0"></i>
                                <span>{{ __('Kode token akses diberikan secara resmi oleh Pengawas Ujian / HRD pada saat sesi ujian dimulai.') }}</span>
                            </p>
                        </div>

                        <!-- Footer -->
                        <div class="pt-3 border-t border-hairline flex items-center justify-end gap-2.5">
                            <button 
                                type="button" 
                                wire:click="tutupModalToken" 
                                class="px-3.5 py-2 border border-hairline hover:bg-gray-50 text-gray-600 text-[12px] font-medium rounded-lg transition-colors cursor-pointer"
                            >
                                {{ __('Batal') }}
                            </button>
                            <button 
                                type="submit" 
                                wire:loading.attr="disabled" 
                                class="btn-dark-cta px-4 py-2 text-white text-[12px] font-semibold rounded-lg shadow-xs transition-all cursor-pointer flex items-center gap-2"
                            >
                                <span wire:loading.remove wire:target="submitToken">{{ __('Verifikasi & Mulai Ujian') }}</span>
                                <span wire:loading wire:target="submitToken" class="flex items-center gap-1.5">
                                    <i class="fa-solid fa-spinner animate-spin text-xs"></i>
                                    <span>{{ __('Memverifikasi...') }}</span>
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
                        placeholder="{{ __('Cari modul ujian, token, atau halaman...') }}"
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
                    <a href="{{ route('karyawan.training.index') }}" class="cmd-item w-full flex items-center justify-between px-2.5 py-2 rounded-lg hover:bg-gray-50 text-left text-[13px] text-gray-700">
                        <span class="flex items-center gap-2.5"><i class="fa-solid fa-graduation-cap text-emerald-500"></i> {{ __('Pengajuan Training & Ruangan') }}</span>
                        <span class="text-[11px] text-gray-400">Training</span>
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
