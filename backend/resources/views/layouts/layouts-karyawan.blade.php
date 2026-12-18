<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('Portal Karyawan')) - Donlim HR</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="shortcut icon" href="{{ asset('assets/images/favicon.svg') }}" type="image/x-icon" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body class="@hasSection('hide_topbar') bg-white @else bg-slate-50 @endif text-slate-800 antialiased min-h-screen flex flex-col font-sans m-0 p-0">
    @sectionMissing('hide_topbar')
        <header class="bg-slate-900 text-white shadow-md border-b border-slate-800 sticky top-0 z-40">
            <div class="container-xl flex justify-between items-center py-3">
                <!-- Left: Brand Logo & Navigation Links -->
                <div class="flex items-center gap-6">
                    <a href="{{ route('karyawan.dashboard') }}" class="flex items-center gap-3">
                        <img src="{{ asset('assets/images/logo/donlim.svg') }}" alt="Donlim Logo" class="h-7 w-auto brightness-0 invert">
                        <span class="h-4 w-px bg-white/20 hidden sm:block"></span>
                        <span class="font-bold text-xs uppercase tracking-wider text-slate-300 hidden sm:block">{{ __('Portal Karyawan') }}</span>
                    </a>

                    <!-- Nav Links -->
                    <nav class="hidden md:flex items-center gap-1 text-xs font-semibold">
                        <a 
                            href="{{ route('karyawan.dashboard') }}" 
                            class="px-3 py-1.5 rounded-lg transition-colors {{ request()->routeIs('karyawan.dashboard') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}"
                        >
                            <i class="fa-solid fa-gauge-high mr-1.5"></i> {{ __('Dashboard') }}
                        </a>
                        <a 
                            href="{{ route('karyawan.ujian.index') }}" 
                            class="px-3 py-1.5 rounded-lg transition-colors {{ request()->routeIs('karyawan.ujian.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}"
                        >
                            <i class="fa-solid fa-laptop-code mr-1.5"></i> {{ __('Ujian CBT') }}
                        </a>
                        <a 
                            href="{{ route('karyawan.training.index') }}" 
                            class="px-3 py-1.5 rounded-lg transition-colors {{ request()->routeIs('karyawan.training.*') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800' }}"
                        >
                            <i class="fa-solid fa-graduation-cap mr-1.5"></i> {{ __('Pengajuan Training') }}
                        </a>
                    </nav>
                </div>

                <!-- Right: Language Switcher, User Info & Logout -->
                <div class="flex items-center gap-3">
                    <!-- Language Switcher Pill -->
                    <div class="flex items-center bg-slate-800 border border-slate-700 rounded-lg p-0.5 text-xs font-semibold">
                        <a href="{{ route('lang.switch', 'id') }}" 
                           class="px-2 py-1 rounded transition-colors {{ app()->getLocale() === 'id' ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-400 hover:text-white' }}"
                           title="Bahasa Indonesia">
                            ID
                        </a>
                        <a href="{{ route('lang.switch', 'zh_CN') }}" 
                           class="px-2 py-1 rounded transition-colors {{ app()->getLocale() === 'zh_CN' ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-400 hover:text-white' }}"
                           title="中文 (Mandarin)">
                            中文
                        </a>
                    </div>

                    <div class="text-right text-xs leading-tight hidden sm:block">
                        <div class="font-bold text-white">{{ auth('karyawan')->user()->nama ?? '-' }}</div>
                        <div class="text-slate-400 font-mono text-[11px]">{{ auth('karyawan')->user()->nik ?? '' }}</div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-700 hover:border-rose-700 bg-slate-800 hover:bg-rose-700 text-slate-200 hover:text-white text-xs font-medium transition-colors cursor-pointer flex items-center gap-1.5">
                            <i class="fa-solid fa-arrow-right-from-bracket text-[10px]"></i>
                            <span>{{ __('Keluar') }}</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Mobile Sub-navbar -->
            <div class="md:hidden border-t border-slate-800 bg-slate-950 px-4 py-2 flex items-center justify-around text-xs font-semibold">
                <a 
                    href="{{ route('karyawan.dashboard') }}" 
                    class="py-1 px-2.5 rounded-md transition-colors {{ request()->routeIs('karyawan.dashboard') ? 'text-blue-400 bg-slate-900' : 'text-slate-400' }}"
                >
                    <i class="fa-solid fa-gauge-high mr-1"></i> {{ __('Dashboard') }}
                </a>
                <a 
                    href="{{ route('karyawan.ujian.index') }}" 
                    class="py-1 px-2.5 rounded-md transition-colors {{ request()->routeIs('karyawan.ujian.*') ? 'text-blue-400 bg-slate-900' : 'text-slate-400' }}"
                >
                    <i class="fa-solid fa-laptop-code mr-1"></i> {{ __('Ujian CBT') }}
                </a>
                <a 
                    href="{{ route('karyawan.training.index') }}" 
                    class="py-1 px-2.5 rounded-md transition-colors {{ request()->routeIs('karyawan.training.*') ? 'text-blue-400 bg-slate-900' : 'text-slate-400' }}"
                >
                    <i class="fa-solid fa-graduation-cap mr-1"></i> {{ __('Pengajuan Training') }}
                </a>
            </div>
        </header>
    @endif

    <main class="flex-1 w-full m-0 p-0">
        @yield('content')
        {{ $slot ?? '' }}
    </main>

    @livewireScripts
    @stack('scripts')
</body>
</html>
