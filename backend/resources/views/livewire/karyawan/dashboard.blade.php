@section('hide_topbar', true)

<div>
    <!-- Embedded Styles from saas_project_overview_dashboard.html -->
    <style>
        /* Base typography & smooth rendering */
        .saas-container {
            font-family: 'Inter', 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            color: #111827;
        }



        /* Subtle corner bracket accents like architectural UI grids */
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

        /* Smooth bar chart transitions */
        .chart-capacity-bar {
            transition: height 0.45s cubic-bezier(0.22, 1, 0.36, 1), background-color 0.25s ease;
        }

        .chart-fill-bar {
            transition: height 0.45s cubic-bezier(0.22, 1, 0.36, 1), background 0.25s ease, box-shadow 0.25s ease;
        }

        .chart-tooltip {
            transition: left 0.32s cubic-bezier(0.22, 1, 0.36, 1), top 0.32s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.2s ease, transform 0.25s ease;
        }

        /* Hide scrollbar for horizontal nav on small screens */
        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        /* Subtle dark button shine */
        .btn-dark-cta {
            background: linear-gradient(180deg, #27272A 0%, #18181B 100%);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.16), inset 0 1px 0 rgba(255, 255, 255, 0.14);
        }

        .btn-dark-cta:hover {
            background: linear-gradient(180deg, #323236 0%, #1F1F23 100%);
        }

        /* Modal & Toast entrance animations */
        @keyframes fadeSlideUp {
            from {
                opacity: 0;
                transform: translateY(8px) scale(0.98);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .animate-modal {
            animation: fadeSlideUp 0.18s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .border-hairline {
            border-color: #E2E8F0 !important;
        }

        .divide-hairline > :not([hidden]) ~ :not([hidden]) {
            border-color: #E2E8F0 !important;
        }

        .shadow-app {
            box-shadow: 0 10px 40px -12px rgba(15, 23, 42, 0.08), 0 0 0 1px rgba(15, 23, 42, 0.04);
        }

        .shadow-tooltip {
            box-shadow: 0 14px 30px -6px rgba(15, 23, 42, 0.14), 0 4px 10px -2px rgba(15, 23, 42, 0.05);
        }

        .shadow-row-hover {
            box-shadow: 0 6px 20px -6px rgba(15, 23, 42, 0.08), 0 1px 3px rgba(15, 23, 42, 0.04);
        }
    </style>

    <div class="saas-container min-h-screen w-full bg-white flex flex-col">

        <!-- Main Full Width Application Container (Edge-to-edge, Zero outer margin/padding) -->
        <div class="w-full min-h-screen bg-white flex flex-col">

            <!-- ==================== TOP NAVIGATION BAR (60px) ==================== -->
            <header
                class="h-[60px] border-b border-hairline flex items-center justify-between bg-white sticky top-0 z-30 shrink-0">
                <!-- Left: Logo + Horizontal Nav Tabs -->
                <div class="flex items-center h-full min-w-0 px-4 sm:px-6">
                    <a href="{{ route('karyawan.dashboard') }}"
                        class="flex items-center gap-2.5 mr-4 sm:mr-6 shrink-0 group focus:outline-none"
                        title="PT Donlim Electronics Indonesia">
                        <img src="{{ asset('assets/images/logo/donlim.svg') }}" alt="Donlim Logo"
                            class="h-6 sm:h-7 w-auto transition-transform duration-200 group-hover:scale-105">
                    </a>
                    <span class="h-4 w-px bg-gray-200 mr-4 sm:mr-6 hidden sm:block"></span>

                    <nav id="top-nav-tabs"
                        class="flex items-center h-full gap-1 sm:gap-2 md:gap-5 overflow-x-auto no-scrollbar">
                        <a href="{{ route('karyawan.dashboard') }}"
                            class="relative h-full inline-flex items-center px-1.5 text-[13px] font-semibold text-gray-900 transition-colors whitespace-nowrap">
                            <span>{{ __('Overview') }}</span>
                            <span class="absolute bottom-0 left-0 right-0 h-[2px] bg-gray-900 rounded-t-full"></span>
                        </a>

                        <a href="{{ route('karyawan.ujian.index') }}"
                            class="relative h-full inline-flex items-center px-1.5 text-[13px] font-medium text-gray-500 hover:text-gray-900 transition-colors whitespace-nowrap">
                            <span>{{ __('Ujian CBT') }}</span>
                            @if ($stats['total_tersedia'] > 0)
                                <span
                                    class="ml-1.5 px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-blue-50 text-blue-600 border border-blue-200/60">
                                    {{ $stats['total_tersedia'] }}
                                </span>
                            @endif
                        </a>

                        <a href="{{ route('karyawan.training.index') }}"
                            class="relative h-full inline-flex items-center px-1.5 text-[13px] font-medium text-gray-500 hover:text-gray-900 transition-colors whitespace-nowrap">
                            <span>{{ __('Pengajuan Training') }}</span>
                        </a>
                    </nav>
                </div>

                <!-- Right: Search/AI, Lang Switch, Notifications, Avatar, Logout -->
                <div class="flex items-center gap-2 sm:gap-2.5 pr-3 sm:pr-5 shrink-0">
                    <!-- Search or Ask AI Trigger -->
                    <button id="open-command-btn" onclick="openCommandModal()"
                        class="flex items-center justify-between gap-2 h-9 px-2.5 sm:px-3 w-9 sm:w-48 lg:w-56 rounded-lg border border-hairline bg-[#FAFAFB] hover:bg-gray-50 hover:border-gray-300 transition-colors text-left group cursor-pointer"
                        title="{{ __('Cari atau perintah cepat (⌘K)') }}">
                        <span class="flex items-center gap-2 text-[13px] text-gray-400 truncate">
                            <i
                                class="fa-solid fa-magnifying-glass text-xs text-gray-400 group-hover:text-gray-600 shrink-0"></i>
                            <span class="hidden sm:inline truncate">{{ __('Cari CBT & Training...') }}</span>
                        </span>
                        <kbd
                            class="hidden sm:inline-flex items-center gap-0.5 px-1.5 py-0.5 text-[11px] font-medium text-gray-500 bg-white border border-gray-200 rounded shadow-[0_1px_0_rgba(0,0,0,0.03)]">
                            ⌘ K
                        </kbd>
                    </button>

                    <!-- Language Switcher Pill -->
                    <div
                        class="hidden sm:flex items-center bg-[#F4F5F7] border border-hairline rounded-lg p-0.5 text-[11px] font-semibold">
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

                    <!-- Notification Bell Button -->
                    <div class="relative">
                        <button id="notif-btn" onclick="toggleNotifications()"
                            class="relative w-9 h-9 rounded-lg border border-hairline bg-white hover:bg-gray-50 flex items-center justify-center text-gray-600 transition-colors cursor-pointer"
                            aria-label="{{ __('Notifikasi') }}">
                            <i class="fa-regular fa-bell text-sm"></i>
                            @if ($sedangBerlangsung->isNotEmpty() || $stats['total_tersedia'] > 0)
                                <span id="notif-dot"
                                    class="absolute top-2 right-2.5 w-2 h-2 rounded-full bg-blue-500 ring-2 ring-white"></span>
                            @endif
                        </button>

                        <!-- Notifications Popover -->
                        <div id="notif-popover"
                            class="hidden absolute right-0 mt-2 w-80 bg-white rounded-xl border border-hairline shadow-tooltip p-3 z-50 animate-modal">
                            <div class="flex items-center justify-between pb-2 mb-2 border-b border-hairline">
                                <span class="text-xs font-semibold text-gray-900">{{ __('Notifikasi Sistem') }}</span>
                                <button onclick="markAllRead()"
                                    class="text-[11px] font-medium text-blue-600 hover:text-blue-700 cursor-pointer">{{ __('Tandai dibaca') }}</button>
                            </div>
                            <div class="space-y-2 text-xs">
                                @if ($sedangBerlangsung->isNotEmpty())
                                    @foreach ($sedangBerlangsung as $sb)
                                        <div class="p-2.5 rounded-lg bg-amber-50/80 border border-amber-200/60">
                                            <p class="font-bold text-amber-900">{{ __('Ujian Sedang Berlangsung') }}
                                            </p>
                                            <p class="text-amber-800 text-[11px] mt-0.5">{{ $sb->ujian->nama_ujian }}
                                                &bull; Sisa {{ floor($sb->sisaDetik() / 60) }} menit</p>
                                            <a href="{{ route('karyawan.ujian.kerjakan', $sb) }}"
                                                class="inline-block mt-1 text-[11px] font-bold text-amber-900 underline">{{ __('Lanjutkan Sekarang &rarr;') }}</a>
                                        </div>
                                    @endforeach
                                @endif

                                @if ($tersedia->isNotEmpty())
                                    <div class="p-2.5 rounded-lg bg-blue-50/60 border border-blue-100">
                                        <p class="font-bold text-blue-900">{{ __('Modul Ujian Baru Tersedia') }}</p>
                                        <p class="text-blue-700 text-[11px] mt-0.5">{{ $stats['total_tersedia'] }}
                                            {{ __('modul ujian siap dikerjakan.') }}</p>
                                    </div>
                                @endif

                                <div class="p-2 rounded-lg hover:bg-gray-50 transition-colors">
                                    <p class="font-medium text-gray-800">{{ __('Profil Terhubung') }}</p>
                                    <p class="text-gray-500 text-[11px] mt-0.5">{{ $karyawan->nama }}
                                        ({{ $karyawan->nik }}) &bull; {{ $karyawan->departemen?->nama ?? 'Umum' }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- User Avatar & Popover Info -->
                    <div class="flex items-center gap-2">
                        <button
                            onclick="showToast('{{ $karyawan->nama }} ({{ $karyawan->nik }}) - {{ $karyawan->posisi }}', 'info')"
                            class="w-9 h-9 rounded-full overflow-hidden border border-gray-200 hover:ring-2 hover:ring-blue-100 transition-all shrink-0 focus:outline-none cursor-pointer flex items-center justify-center bg-slate-900 text-white font-bold text-xs"
                            title="{{ $karyawan->nama }}">
                            {{ strtoupper(substr($karyawan->nama ?? 'K', 0, 2)) }}
                        </button>

                        <div class="hidden xl:flex flex-col text-left leading-tight">
                            <span
                                class="text-[12px] font-semibold text-gray-900 truncate max-w-[110px]">{{ $karyawan->nama }}</span>
                            <span class="text-[10px] text-gray-400 font-mono">{{ $karyawan->nik }}</span>
                        </div>
                    </div>

                    <!-- Logout Button -->
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" title="{{ __('Keluar') }}"
                            class="w-9 h-9 rounded-lg border border-hairline bg-white hover:bg-rose-50 hover:border-rose-200 text-gray-500 hover:text-rose-600 flex items-center justify-center transition-colors cursor-pointer">
                            <i class="fa-solid fa-arrow-right-from-bracket text-xs"></i>
                        </button>
                    </form>
                </div>
            </header>

            <!-- ==================== MAIN WORKSPACE AREA ==================== -->
            <main class="flex-1 flex flex-col min-w-0 bg-white">

                <!-- Overview Title & Controls Header Row -->
                <div
                    class="px-5 sm:px-8 pt-6 pb-5 flex flex-wrap items-center justify-between gap-4 border-b border-hairline">
                    <div class="flex items-center gap-3">
                        <div>
                            <h1 id="page-title"
                                class="text-[24px] sm:text-[28px] font-semibold tracking-[-0.025em] text-gray-900 leading-tight">
                                {{ __('Overview') }}
                            </h1>
                            <p class="text-[12px] sm:text-[13px] text-gray-500 mt-0.5">
                                {{ __('Selamat datang kembali, :nama (:posisi)', ['nama' => $karyawan->nama, 'posisi' => __($karyawan->posisi ?? 'Karyawan')]) }}
                            </p>
                        </div>
                    </div>

                    <!-- Right Status / Clock -->
                    <div class="flex items-center gap-2.5">
                        <div
                            class="text-[11px] font-semibold text-gray-500 bg-[#F4F5F7] px-3 py-2 rounded-lg hidden sm:inline-flex items-center gap-1.5 border border-hairline">
                            <i class="fa-regular fa-clock text-gray-400"></i>
                            <span>{{ now()->timezone(config('app.timezone', 'Asia/Jakarta'))->format('d M Y, H:i') }}
                                WIB</span>
                        </div>
                    </div>
                </div>

                <!-- Ongoing Exam Alert Banner (If Any) -->
                @if ($sedangBerlangsung->isNotEmpty())
                    <div class="px-5 sm:px-8 pt-6 space-y-2.5">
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

                <!-- Motivational Banner Carousel -->
                <div class="px-5 sm:px-8 pt-6">
                    <div 
                        x-data="{
                            current: 0,
                            total: 4,
                            timer: null,
                            init() {
                                this.timer = setInterval(() => {
                                    this.next();
                                }, 6500);
                            },
                            next() {
                                this.current = (this.current + 1) % this.total;
                            },
                            prev() {
                                this.current = (this.current - 1 + this.total) % this.total;
                            },
                            goTo(i) {
                                this.current = i;
                            }
                        }"
                        @mouseenter="if(timer) clearInterval(timer)"
                        @mouseleave="timer = setInterval(() => { next(); }, 6500)"
                        class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950 text-white border border-slate-800 shadow-md p-5 sm:p-7 group"
                    >
                        <!-- Ambient Decorative Glows -->
                        <div class="pointer-events-none absolute -top-16 -right-16 w-64 h-64 rounded-full bg-blue-500/15 blur-3xl"></div>
                        <div class="pointer-events-none absolute -bottom-16 -left-16 w-64 h-64 rounded-full bg-indigo-500/15 blur-3xl"></div>

                        <!-- Slides Container -->
                        <div class="relative z-10 min-h-[115px] sm:min-h-[95px] flex flex-col justify-center">
                            
                            <!-- Slide 1: Continuous Learning -->
                            <div 
                                x-show="current === 0" 
                                class="space-y-2 pr-12 sm:pr-24 transition-opacity duration-300"
                            >
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-500/15 border border-blue-400/30 text-[11px] font-semibold text-blue-300">
                                    <i class="fa-solid fa-wand-magic-sparkles text-[10px]"></i>
                                    <span>{{ __('Pengembangan Diri & Potensi') }}</span>
                                </div>
                                <h2 class="text-[17px] sm:text-[20px] font-bold text-white tracking-tight leading-snug">
                                    "{{ __('Keberhasilan dimulai dari kemauan untuk terus belajar dan mengasah kompetensi.') }}"
                                </h2>
                                <p class="text-[12px] sm:text-[13px] text-slate-300 max-w-3xl leading-relaxed">
                                    {{ __('Setiap modul evaluasi CBT dan pengajuan pelatihan adalah langkah nyata untuk memperkuat dedikasi dan masa depan karier Anda di PT Donlim Electronics Indonesia.') }}
                                </p>
                            </div>

                            <!-- Slide 2: Quality & Precision -->
                            <div 
                                x-show="current === 1" 
                                style="display: none;"
                                class="space-y-2 pr-12 sm:pr-24 transition-opacity duration-300"
                            >
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-400/30 text-[11px] font-semibold text-emerald-300">
                                    <i class="fa-solid fa-bullseye text-[10px]"></i>
                                    <span>{{ __('Komitmen Mutu & Presisi') }}</span>
                                </div>
                                <h2 class="text-[17px] sm:text-[20px] font-bold text-white tracking-tight leading-snug">
                                    "{{ __('Disiplin dan ketelitian hari ini adalah jaminan kualitas prima dan keselamatan kerja.') }}"
                                </h2>
                                <p class="text-[12px] sm:text-[13px] text-slate-300 max-w-3xl leading-relaxed">
                                    {{ __('Pegang teguh standar operasional tertinggi. Prestasi kerja terbaik lahir dari ketekunan dan konsistensi pada setiap proses yang kita jalankan.') }}
                                </p>
                            </div>

                            <!-- Slide 3: Teamwork & Synergy -->
                            <div 
                                x-show="current === 2" 
                                style="display: none;"
                                class="space-y-2 pr-12 sm:pr-24 transition-opacity duration-300"
                            >
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-500/15 border border-amber-400/30 text-[11px] font-semibold text-amber-300">
                                    <i class="fa-solid fa-people-group text-[10px]"></i>
                                    <span>{{ __('Kolaborasi & Sinergi Tim') }}</span>
                                </div>
                                <h2 class="text-[17px] sm:text-[20px] font-bold text-white tracking-tight leading-snug">
                                    "{{ __('Bersama tim yang solid dan saling mendukung, setiap tantangan menjadi peluang kemajuan.') }}"
                                </h2>
                                <p class="text-[12px] sm:text-[13px] text-slate-300 max-w-3xl leading-relaxed">
                                    {{ __('Manfaatkan ruang pertemuan dan program pelatihan internal untuk saling berbagi wawasan serta menciptakan lingkungan kerja yang produktif.') }}
                                </p>
                            </div>

                            <!-- Slide 4: Continuous Improvement (Kaizen) -->
                            <div 
                                x-show="current === 3" 
                                style="display: none;"
                                class="space-y-2 pr-12 sm:pr-24 transition-opacity duration-300"
                            >
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-indigo-500/15 border border-indigo-400/30 text-[11px] font-semibold text-indigo-300">
                                    <i class="fa-solid fa-lightbulb text-[10px]"></i>
                                    <span>{{ __('Kaizen & Inovasi Berkelanjutan') }}</span>
                                </div>
                                <h2 class="text-[17px] sm:text-[20px] font-bold text-white tracking-tight leading-snug">
                                    "{{ __('Perubahan positif dan perbaikan kecil setiap hari membawa lompatan kemajuan besar.') }}"
                                </h2>
                                <p class="text-[12px] sm:text-[13px] text-slate-300 max-w-3xl leading-relaxed">
                                    {{ __('Jangan pernah berhenti mengeksplorasi cara baru yang lebih efektif dan cerdas untuk memberikan kontribusi terbaik bagi perusahaan.') }}
                                </p>
                            </div>
                        </div>

                        <!-- Carousel Controls: Bottom Bar -->
                        <div class="relative z-10 mt-5 pt-3 border-t border-white/10 flex items-center justify-between">
                            
                            <!-- Indicators / Dots -->
                            <div class="flex items-center gap-1.5">
                                <button 
                                    type="button"
                                    @click="goTo(0)"
                                    :class="current === 0 ? 'w-6 bg-blue-400' : 'w-1.5 bg-white/30 hover:bg-white/60'"
                                    class="h-1.5 rounded-full transition-all duration-300 cursor-pointer"
                                    aria-label="Slide 1"
                                ></button>
                                <button 
                                    type="button"
                                    @click="goTo(1)"
                                    :class="current === 1 ? 'w-6 bg-blue-400' : 'w-1.5 bg-white/30 hover:bg-white/60'"
                                    class="h-1.5 rounded-full transition-all duration-300 cursor-pointer"
                                    aria-label="Slide 2"
                                ></button>
                                <button 
                                    type="button"
                                    @click="goTo(2)"
                                    :class="current === 2 ? 'w-6 bg-blue-400' : 'w-1.5 bg-white/30 hover:bg-white/60'"
                                    class="h-1.5 rounded-full transition-all duration-300 cursor-pointer"
                                    aria-label="Slide 3"
                                ></button>
                                <button 
                                    type="button"
                                    @click="goTo(3)"
                                    :class="current === 3 ? 'w-6 bg-blue-400' : 'w-1.5 bg-white/30 hover:bg-white/60'"
                                    class="h-1.5 rounded-full transition-all duration-300 cursor-pointer"
                                    aria-label="Slide 4"
                                ></button>
                                <span class="text-[11px] font-mono text-slate-400 ml-2 hidden sm:inline" x-text="(current + 1) + ' / ' + total">1 / 4</span>
                            </div>

                            <!-- Prev / Next Arrows -->
                            <div class="flex items-center gap-1.5">
                                <button 
                                    type="button" 
                                    @click="prev()" 
                                    class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 active:scale-95 text-white flex items-center justify-center transition-all cursor-pointer"
                                    title="{{ __('Slide Sebelumnya') }}"
                                    aria-label="Previous"
                                >
                                    <i class="fa-solid fa-chevron-left text-[10px]"></i>
                                </button>
                                <button 
                                    type="button" 
                                    @click="next()" 
                                    class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 active:scale-95 text-white flex items-center justify-center transition-all cursor-pointer"
                                    title="{{ __('Slide Berikutnya') }}"
                                    aria-label="Next"
                                >
                                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KPI Metric Bento Strip (4 Columns: Ujian Tersedia, Ujian Selesai, Rata-rata Skor, Training & Ruangan) -->
                <div class="px-5 sm:px-8 pt-4 pb-6">
                    <div
                        class="corner-ticks rounded-2xl border border-slate-200/80 bg-white grid grid-cols-2 lg:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-slate-100 shadow-xs">

                        <!-- KPI 1: Ujian Tersedia -->
                        <a href="{{ route('karyawan.ujian.index') }}"
                            class="p-4 sm:p-5 hover:bg-slate-50/70 transition-colors block group">
                            <p
                                class="text-[12px] font-medium text-gray-600 mb-2 group-hover:text-blue-600 transition-colors">
                                {{ __('Ujian Tersedia') }}</p>
                            <div class="flex items-baseline gap-2">
                                <span class="text-[28px] font-semibold tracking-tight text-gray-900 leading-none">
                                    {{ $stats['total_tersedia'] }}
                                </span>
                                <span class="inline-flex items-center gap-0.5 text-[11px] font-semibold text-blue-600">
                                    <span>{{ __('Modul') }}</span>
                                </span>
                            </div>
                            <p class="text-[11px] text-gray-400 mt-2 flex items-center gap-1 group-hover:text-blue-600 transition-colors">
                                {!! __('Buka portal ujian &rarr;') !!}
                            </p>
                        </a>

                        <!-- KPI 2: Ujian Selesai -->
                        <a href="{{ route('karyawan.ujian.index') }}"
                            class="p-4 sm:p-5 hover:bg-slate-50/70 transition-colors block group">
                            <p
                                class="text-[12px] font-medium text-gray-600 mb-2 group-hover:text-emerald-600 transition-colors">
                                {{ __('Ujian Selesai') }}</p>
                            <div class="flex items-baseline gap-2">
                                <span class="text-[28px] font-semibold tracking-tight text-gray-900 leading-none">
                                    {{ $stats['total_selesai'] }}
                                </span>
                                <span
                                    class="inline-flex items-center gap-0.5 text-[11px] font-semibold text-emerald-600">
                                    <span aria-hidden="true">&nearr;</span>
                                    {{ $stats['total_selesai'] > 0 ? '100%' : '0%' }}
                                </span>
                            </div>
                            <p class="text-[11px] text-gray-400 mt-2">
                                {{ __('Evaluasi CBT terselesaikan') }}
                            </p>
                        </a>

                        <!-- KPI 3: Rata-rata Skor CBT -->
                        <div class="p-4 sm:p-5">
                            <p class="text-[12px] font-medium text-gray-600 mb-2">{{ __('Rata-rata Skor') }}</p>
                            <div class="flex items-baseline gap-2">
                                <span class="text-[28px] font-semibold tracking-tight text-gray-900 leading-none">
                                    {{ $stats['rata_nilai'] }}
                                </span>
                                <span class="inline-flex items-center gap-0.5 text-[11px] font-semibold text-blue-600">
                                    <span>{{ __('Pass') }}: 70</span>
                                </span>
                            </div>
                            <p class="text-[11px] text-gray-400 mt-2">
                                {{ __('Evaluasi CBT Donlim') }}
                            </p>
                        </div>

                        <!-- KPI 4: Training & Ruangan -->
                        <a href="{{ route('karyawan.training.index') }}"
                            class="p-4 sm:p-5 hover:bg-slate-50/70 transition-colors block group">
                            <p
                                class="text-[12px] font-medium text-gray-600 mb-2 group-hover:text-emerald-600 transition-colors">
                                {{ __('Training & Ruangan') }}</p>
                            <div class="flex items-baseline gap-2">
                                <span class="text-[28px] font-semibold tracking-tight text-gray-900 leading-none">
                                    {{ $stats['total_training'] }}
                                </span>
                                <span
                                    class="inline-flex items-center gap-0.5 text-[11px] font-semibold text-emerald-600">
                                    <span aria-hidden="true">&nearr;</span> {{ __('Aktif') }}
                                </span>
                            </div>
                            <p class="text-[11px] text-gray-400 mt-2 flex items-center gap-1 group-hover:text-emerald-600 transition-colors">
                                {!! __('Permohonan & reservasi &rarr;') !!}
                            </p>
                        </a>
                    </div>
                </div>

            </main>
        </div>

        <!-- ==================== AI COMMAND PALETTE MODAL (⌘K) ==================== -->
        <div id="command-modal"
            class="hidden fixed inset-0 z-50 bg-gray-900/30 backdrop-blur-[2px] flex items-start justify-center pt-[12vh] px-4"
            onclick="closeModalOnBackdrop(event, 'command-modal')">
            <div
                class="w-full max-w-lg bg-white rounded-2xl border border-hairline shadow-tooltip overflow-hidden animate-modal">
                <div class="flex items-center gap-3 px-4 py-3.5 border-b border-hairline">
                    <i class="fa-solid fa-magnifying-glass text-blue-600 shrink-0 text-sm"></i>
                    <input id="command-input" type="text"
                        placeholder="{{ __('Cari modul ujian, riwayat nilai, atau permohonan training...') }}"
                        class="w-full text-[14px] text-gray-900 placeholder-gray-400 focus:outline-none bg-transparent"
                        oninput="filterCommandItems(this.value)" />
                    <kbd class="px-1.5 py-0.5 text-[11px] font-medium text-gray-400 bg-gray-100 rounded">ESC</kbd>
                </div>
                <div id="command-results" class="p-2 max-h-72 overflow-y-auto space-y-0.5 text-xs">
                    <p class="px-2.5 py-1.5 text-[11px] font-medium uppercase tracking-wider text-gray-400">
                        {{ __('Navigasi Cepat') }}</p>

                    <a href="{{ route('karyawan.ujian.index') }}"
                        class="cmd-item w-full flex items-center justify-between px-2.5 py-2 rounded-lg hover:bg-gray-50 text-left text-[13px] text-gray-700">
                        <span class="flex items-center gap-2.5"><i class="fa-solid fa-laptop-code text-blue-500"></i>
                            {{ __('Buka Portal Ujian CBT') }}</span>
                        <span class="text-[11px] text-gray-400">{{ $stats['total_tersedia'] }} Ujian</span>
                    </a>

                    <a href="{{ route('karyawan.training.index') }}"
                        class="cmd-item w-full flex items-center justify-between px-2.5 py-2 rounded-lg hover:bg-gray-50 text-left text-[13px] text-gray-700">
                        <span class="flex items-center gap-2.5"><i
                                class="fa-solid fa-graduation-cap text-emerald-500"></i>
                            {{ __('Pengajuan Pelatihan & Ruangan') }}</span>
                        <span class="text-[11px] text-gray-400">Training</span>
                    </a>

                    <button onclick="executeCommand('Masukkan Token Ujian CBT')"
                        class="cmd-item w-full flex items-center justify-between px-2.5 py-2 rounded-lg hover:bg-gray-50 text-left text-[13px] text-gray-700 cursor-pointer">
                        <span class="flex items-center gap-2.5"><i class="fa-solid fa-key text-amber-500"></i>
                            {{ __('Masukkan Kode Token Ujian') }}</span>
                        <span class="text-[11px] text-gray-400">Token</span>
                    </button>

                    <button onclick="executeCommand('Lihat Sertifikat & Riwayat')"
                        class="cmd-item w-full flex items-center justify-between px-2.5 py-2 rounded-lg hover:bg-gray-50 text-left text-[13px] text-gray-700 cursor-pointer">
                        <span class="flex items-center gap-2.5"><i class="fa-solid fa-trophy text-purple-500"></i>
                            {{ __('Lihat Transkrip Nilai & Kelulusan') }}</span>
                        <span class="text-[11px] text-gray-400">Nilai: {{ $stats['rata_nilai'] }}</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ==================== QUICK CREATE MODAL (+) ==================== -->
        <div id="create-modal"
            class="hidden fixed inset-0 z-50 bg-gray-900/30 backdrop-blur-[2px] flex items-center justify-center px-4"
            onclick="closeModalOnBackdrop(event, 'create-modal')">
            <div class="w-full max-w-md bg-white rounded-2xl border border-hairline shadow-tooltip p-5 animate-modal">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-[15px] font-semibold text-gray-900">{{ __('Aksi Cepat Karyawan') }}</h3>
                    <button onclick="closeCreateModal()"
                        class="w-7 h-7 rounded-lg hover:bg-gray-100 flex items-center justify-center text-gray-400 hover:text-gray-700 cursor-pointer">
                        <i class="fa-solid fa-xmark text-sm"></i>
                    </button>
                </div>
                <div class="space-y-3">
                    <a href="{{ route('karyawan.ujian.index') }}"
                        class="w-full p-3 rounded-xl border border-hairline hover:border-blue-300 hover:bg-blue-50/30 flex items-center gap-3 text-left transition-all">
                        <div
                            class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-key text-sm"></i>
                        </div>
                        <div>
                            <p class="text-[13px] font-bold text-gray-900">{{ __('Mulai Ujian CBT dengan Token') }}
                            </p>
                            <p class="text-[11px] text-gray-500">
                                {{ __('Buka modul ujian dan masukkan token dari pengawas.') }}</p>
                        </div>
                    </a>

                    <a href="{{ route('karyawan.training.index') }}"
                        class="w-full p-3 rounded-xl border border-hairline hover:border-emerald-300 hover:bg-emerald-50/30 flex items-center gap-3 text-left transition-all">
                        <div
                            class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-graduation-cap text-sm"></i>
                        </div>
                        <div>
                            <p class="text-[13px] font-bold text-gray-900">{{ __('Buat Pengajuan Training Baru') }}
                            </p>
                            <p class="text-[11px] text-gray-500">
                                {{ __('Ajukan permohonan kursus kompetensi & ruang meeting.') }}</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- ==================== TOAST NOTIFICATION CONTAINER ==================== -->
        <div id="toast-container" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

    </div>

    <!-- ==================== APPLICATION SCRIPTS ==================== -->
    <script>
        // 1. NOTIFICATIONS POPOVER
        function toggleNotifications() {
            const notif = document.getElementById('notif-popover');
            if (notif) notif.classList.toggle('hidden');
        }

        function markAllRead() {
            const dot = document.getElementById('notif-dot');
            const notif = document.getElementById('notif-popover');
            if (dot) dot.classList.add('hidden');
            if (notif) notif.classList.add('hidden');
            showToast('{{ __('Seluruh notifikasi telah ditandai dibaca.') }}', 'info');
        }

        // 5. COMMAND PALETTE MODAL (⌘K)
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

        function executeCommand(label) {
            closeCommandModal();
            showToast(label, 'success');
            if (label.includes('Token')) {
                window.location.href = "{{ route('karyawan.ujian.index') }}";
            }
        }

        // 6. QUICK CREATE MODAL (+)
        function openCreateModal() {
            const modal = document.getElementById('create-modal');
            if (modal) modal.classList.remove('hidden');
        }

        function closeCreateModal() {
            const modal = document.getElementById('create-modal');
            if (modal) modal.classList.add('hidden');
        }

        function closeModalOnBackdrop(event, modalId) {
            if (event.target.id === modalId) {
                document.getElementById(modalId).classList.add('hidden');
            }
        }

        // 7. TOAST NOTIFICATION SYSTEM
        function showToast(message, type = 'info') {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const toast = document.createElement('div');
            const dotColor = type === 'success' ? 'bg-emerald-500' : 'bg-blue-500';

            toast.className =
                'pointer-events-auto flex items-center gap-2.5 bg-gray-900 text-white text-[12px] font-medium px-3.5 py-2.5 rounded-xl shadow-lg animate-modal';
            toast.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${dotColor} shrink-0"></span><span>${message}</span>`;

            container.appendChild(toast);
            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(6px)';
                toast.style.transition = 'all 0.2s ease';
                setTimeout(() => toast.remove(), 220);
            }, 2600);
        }

        // 8. GLOBAL SHORTCUTS (⌘K / Ctrl+K & Escape) + OUTSIDE CLICK DISMISSAL
        document.addEventListener('keydown', (e) => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                openCommandModal();
            } else if (e.key === 'Escape') {
                closeCommandModal();
                closeCreateModal();
                const notifPop = document.getElementById('notif-popover');
                if (notifPop) notifPop.classList.add('hidden');
            }
        });

        document.addEventListener('click', (e) => {
            const notifBtn = document.getElementById('notif-btn');
            const notifPop = document.getElementById('notif-popover');
            if (notifBtn && notifPop && !notifBtn.contains(e.target) && !notifPop.contains(e.target)) {
                notifPop.classList.add('hidden');
            }
        });

        // 9. EVENT LISTENERS
    </script>
</div>
