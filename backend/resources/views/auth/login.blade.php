<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Donlim HR — {{ __('Masuk Portal') }}</title>
    <link rel="shortcut icon" href="{{ asset('assets/images/favicon.svg') }}" type="image/x-icon" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    class="min-h-screen bg-[#F9FAFB] text-slate-900 antialiased font-sans flex flex-col selection:bg-[#0547D4] selection:text-white">

    <!-- ==================== CLEAN MINIMAL HEADER ==================== -->
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-sm border-b border-slate-200/80">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <img src="{{ asset('assets/images/logo/donlim.svg') }}" alt="Donlim" class="h-7 w-auto">
                <span class="hidden sm:inline-block h-4 w-px bg-slate-200"></span>
                <span class="hidden sm:inline-block text-xs font-semibold text-slate-500">
                    {{ __('Human Resources') }}
                </span>
            </a>

            <div class="flex items-center gap-3">
                <div class="inline-flex items-center text-xs font-medium text-slate-400">
                    <a href="{{ route('lang.switch', 'id') }}"
                        class="px-1.5 py-0.5 rounded transition-colors {{ app()->getLocale() === 'id' ? 'text-slate-900 font-semibold' : 'hover:text-slate-700' }}">
                        ID
                    </a>
                    <span class="text-slate-300">/</span>
                    <a href="{{ route('lang.switch', 'zh_CN') }}"
                        class="px-1.5 py-0.5 rounded transition-colors {{ app()->getLocale() === 'zh_CN' ? 'text-slate-900 font-semibold' : 'hover:text-slate-700' }}">
                        中文
                    </a>
                </div>

                <a href="{{ url('/') }}"
                    class="inline-flex items-center px-3 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 font-medium text-xs transition-colors">
                    &larr; {{ __('Beranda') }}
                </a>
            </div>
        </div>
    </header>

    <!-- ==================== CLEAN CENTERED LOGIN CARD ==================== -->
    <main class="flex-1 flex items-center justify-center px-4 py-12 sm:px-6">
        <div class="w-full max-w-[400px]">
            <div class="mb-6">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    {{ __('Masuk ke Portal') }}
                </h1>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-7 shadow-2xs">
                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800"
                        role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                @if (session('status'))
                    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs sm:text-sm text-emerald-800"
                        role="alert">
                        {{ session('status') }}
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="nik" class="block text-xs font-medium text-slate-700 mb-1.5">
                            {{ __('Email atau NIK Karyawan') }}
                        </label>
                        <input type="text" id="nik" name="nik" value="{{ old('nik') }}"
                            placeholder="nama@donlim.com / KRY001" required autofocus autocomplete="username"
                            class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition @error('nik') border-rose-400 @enderror" />
                    </div>

                    <div>
                        <label for="password" class="block text-xs font-medium text-slate-700 mb-1.5">
                            {{ __('Kata Sandi') }}
                        </label>
                        <div class="relative">
                            <input type="password" id="password" name="password"
                                placeholder="{{ __('Masukkan kata sandi') }}" required autocomplete="current-password"
                                class="w-full h-10 pl-3.5 pr-10 bg-white border border-slate-200 rounded-lg text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition @error('password') border-rose-400 @enderror" />
                            <button type="button" id="btnTogglePassword"
                                class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-slate-600 transition-colors cursor-pointer"
                                title="{{ __('Lihat kata sandi') }}" aria-label="Toggle password visibility">
                                <svg id="iconEyeOpen" xmlns="http://www.w3.org/2000/svg" class="size-4"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0" />
                                    <circle cx="12" cy="12" r="3" />
                                </svg>
                                <svg id="iconEyeClosed" xmlns="http://www.w3.org/2000/svg" class="size-4 hidden"
                                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                    stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49" />
                                    <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242" />
                                    <path
                                        d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143" />
                                    <path d="m2 2 20 20" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-0.5">
                        <label for="remember"
                            class="inline-flex items-center gap-2 cursor-pointer select-none text-xs text-slate-600">
                            <input type="checkbox" id="remember" name="remember" value="1"
                                {{ old('remember') ? 'checked' : '' }}
                                class="size-4 rounded border-slate-300 text-[#0547D4] focus:ring-[#0547D4] cursor-pointer" />
                            <span>{{ __('Ingat Saya') }}</span>
                        </label>
                    </div>

                    <div class="pt-1">
                        <button type="submit"
                            class="w-full h-10 px-5 bg-[#0547D4] hover:bg-[#043bb2] text-white font-semibold text-sm rounded-lg transition-colors cursor-pointer">
                            {{ __('Masuk') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- ==================== MINIMAL FOOTER ==================== -->
    <footer class="border-t border-slate-200/80 bg-white py-5">
        <div
            class="max-w-5xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400">
            <span>&copy; {{ date('Y') }} {{ __('PT Donlim Indonesia') }}</span>
            <div class="flex items-center gap-5">
                <a href="{{ url('/') }}"
                    class="hover:text-slate-700 transition-colors">{{ __('Layanan HR') }}</a>
            </div>
        </div>
    </footer>

    <script>
        document.getElementById('btnTogglePassword')?.addEventListener('click', function() {
            const input = document.getElementById('password');
            const eyeOpen = document.getElementById('iconEyeOpen');
            const eyeClosed = document.getElementById('iconEyeClosed');
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            eyeOpen.classList.toggle('hidden', isHidden);
            eyeClosed.classList.toggle('hidden', !isHidden);
        });
    </script>
</body>

</html>
