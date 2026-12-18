<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Donlim HR — {{ __('Portal Layanan Pelatihan & Ruangan') }}</title>
    <link rel="shortcut icon" href="{{ asset('assets/images/favicon.svg') }}" type="image/x-icon" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#F9FAFB] text-slate-900 antialiased font-sans flex flex-col selection:bg-[#0547D4] selection:text-white">

    <!-- ==================== CLEAN MINIMAL HEADER ==================== -->
    <header class="sticky top-0 z-50 bg-white/95 backdrop-blur-sm border-b border-slate-200/80">
        <div class="w-full px-4 sm:px-8 h-16 flex items-center justify-between gap-4">

            <!-- Brand -->
            <a href="{{ url('/') }}" class="flex items-center gap-3">
                <img src="{{ asset('assets/images/logo/donlim.svg') }}" alt="Donlim" class="h-7 w-auto">
                <span class="hidden sm:inline-block h-4 w-px bg-slate-200"></span>
                <span class="hidden sm:inline-block text-xs font-semibold text-slate-500">
                    {{ __('Human Resources') }}
                </span>
            </a>

            <!-- Minimal Nav -->
            <nav class="hidden md:flex items-center gap-6 text-[13px] font-medium text-slate-500">
                <button type="button" id="navBtnTraining" onclick="switchTab('training')"
                    class="cursor-pointer text-slate-900 font-semibold transition-colors">
                    {{ __('Request Training') }}
                </button>
                <button type="button" id="navBtnRoom" onclick="switchTab('room')"
                    class="cursor-pointer hover:text-slate-900 transition-colors">
                    {{ __('Pesan Ruang') }}
                </button>
            </nav>

            <!-- Right Controls -->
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

                @if (auth('karyawan')->check())
                    <a href="{{ route('karyawan.dashboard') }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#0547D4] hover:bg-[#043bb2] text-white font-medium text-xs transition-colors">
                        <span>{{ Str::limit(auth('karyawan')->user()->nama, 14) }}</span>
                    </a>
                @elseif(auth('web')->check())
                    <a href="{{ url('/admin') }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-medium text-xs transition-colors">
                        <span>{{ __('Admin Panel') }}</span>
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-medium text-xs transition-colors">
                        <span>{{ __('Masuk Portal') }}</span>
                    </a>
                @endif
            </div>
        </div>
    </header>

    <!-- ==================== CLEAN SINGLE-FOCUS WORKSPACE ==================== -->
    <main class="flex-1 py-10 sm:py-14">
        <section id="layanan" class="w-full px-4 sm:px-8">

            <!-- Minimal Heading & Underline Tabs -->
            <div class="mb-6">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">
                    {{ __('Layanan HR') }}
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ __('Ajukan permohonan pelatihan atau reservasi ruang secara langsung.') }}
                </p>

                <div class="mt-6 flex items-center justify-between border-b border-slate-200">
                    <div class="flex items-center gap-6">
                        <button type="button" id="tabBtnTraining" onclick="switchTab('training')"
                            class="cursor-pointer pb-3 text-sm font-semibold text-[#0547D4] border-b-2 border-[#0547D4] -mb-px transition-colors">
                            {{ __('Request Training') }}
                        </button>
                        <button type="button" id="tabBtnRoom" onclick="switchTab('room')"
                            class="cursor-pointer pb-3 text-sm font-medium text-slate-500 hover:text-slate-900 border-b-2 border-transparent -mb-px transition-colors">
                            {{ __('Pesan Ruang') }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- ==================== TAB 1: FORM REQUEST TRAINING ==================== -->
            <div id="panelTraining" class="bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-2xs">

                @if (session('success_training'))
                    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs sm:text-sm text-emerald-800">
                        <p class="font-semibold">{{ __('Permohonan Berhasil Dikirim') }}</p>
                        <p class="mt-0.5 text-emerald-700">{{ session('success_training') }}</p>
                    </div>
                @elseif($errors->training->any())
                    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800">
                        <p class="font-semibold">{{ __('Periksa kembali isian formulir:') }}</p>
                        <ul class="mt-1 list-disc list-inside space-y-0.5 text-rose-700">
                            @foreach ($errors->training->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('public.training.store') }}" method="POST" class="space-y-5">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">
                                {{ __('NIK Pemohon') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="nik" value="{{ old('nik') }}"
                                placeholder="KRY001" required
                                class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition @error('nik', 'training') border-rose-400 @enderror" />
                            @error('nik', 'training')
                                <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">
                                {{ __('Email Pemohon') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="email" name="email" value="{{ old('email') }}"
                                placeholder="nama@donlim.com" required
                                class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition @error('email', 'training') border-rose-400 @enderror" />
                            @error('email', 'training')
                                <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">
                            {{ __('Nama / Judul Pelatihan') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="title" value="{{ old('title') }}"
                            placeholder="{{ __('Judul topik pelatihan atau sertifikasi') }}" required
                            class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition @error('title', 'training') border-rose-400 @enderror" />
                        @error('title', 'training')
                            <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">
                            {{ __('Tipe Pelatihan') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="cursor-pointer">
                                <input type="radio" name="type" value="internal" class="peer sr-only training-type-radio"
                                    {{ old('type', 'internal') === 'internal' ? 'checked' : '' }}>
                                <div class="rounded-lg border border-slate-200 px-3.5 py-2.5 text-center transition peer-checked:border-[#0547D4] peer-checked:bg-blue-50/50 peer-checked:text-[#0547D4]">
                                    <p class="text-xs font-semibold">{{ __('Internal') }}</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">{{ __('Ruang & instruktur Donlim') }}</p>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="type" value="external" class="peer sr-only training-type-radio"
                                    {{ old('type') === 'external' ? 'checked' : '' }}>
                                <div class="rounded-lg border border-slate-200 px-3.5 py-2.5 text-center transition peer-checked:border-[#0547D4] peer-checked:bg-blue-50/50 peer-checked:text-[#0547D4]">
                                    <p class="text-xs font-semibold">{{ __('Eksternal') }}</p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">{{ __('Vendor / workshop luar') }}</p>
                                </div>
                            </label>
                        </div>
                        @error('type', 'training')
                            <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>

                    @php
                        $oldBudgetRaw = preg_replace('/[^\d]/', '', (string) old('estimated_budget', ''));
                        $oldBudgetFormatted = $oldBudgetRaw !== '' ? number_format((int) $oldBudgetRaw, 0, ',', '.') : '';
                    @endphp
                    <div id="trainingBudgetWrapper" style="display: {{ old('type') === 'external' ? 'block' : 'none' }};">
                        <label for="trainingBudget" class="block text-xs font-medium text-slate-700 mb-1.5">
                            {{ __('Estimasi Anggaran') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-xs font-semibold text-slate-500">Rp</span>
                            <input type="text" inputmode="numeric" autocomplete="off" name="estimated_budget" id="trainingBudget" value="{{ $oldBudgetFormatted }}"
                                placeholder="5.000.000"
                                class="w-full h-10 pl-10 pr-3.5 bg-white border border-slate-200 rounded-lg text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition @error('estimated_budget', 'training') border-rose-400 @enderror" />
                        </div>
                        <p class="text-[11px] text-slate-500 mt-1">{{ __('Perkiraan total biaya pelatihan eksternal (contoh: 5.000.000).') }}</p>
                        @error('estimated_budget', 'training')
                            <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">
                                {{ __('Alasan Kebutuhan') }} <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="reason" rows="3" required
                                placeholder="{{ __('Kendala operasional atau urgensi pelatihan...') }}"
                                class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-lg text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition @error('reason', 'training') border-rose-400 @enderror">{{ old('reason') }}</textarea>
                            @error('reason', 'training')
                                <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">
                                {{ __('Tujuan / Kompetensi') }} <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="objective" rows="3" required
                                placeholder="{{ __('Keahlian atau sertifikasi yang ditargetkan...') }}"
                                class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-lg text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition @error('objective', 'training') border-rose-400 @enderror">{{ old('objective') }}</textarea>
                            @error('objective', 'training')
                                <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">
                            {{ __('Catatan Tambahan') }}
                            <span class="text-slate-400 font-normal">({{ __('Opsional') }})</span>
                        </label>
                        <textarea name="description" rows="2"
                            placeholder="{{ __('Kebutuhan proyektor, modul, atau fasilitas pendukung...') }}"
                            class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-lg text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition">{{ old('description') }}</textarea>
                    </div>

                    <div id="trainingRoomWrapper" class="pt-4 border-t border-slate-100">
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">
                            {{ __('Ruangan Training') }} <span class="text-rose-500">*</span>
                        </label>
                        <select name="room_id" id="trainingRoom"
                            class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-sm text-slate-900 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition">
                            <option value="">{{ __('Pilih ruangan...') }}</option>
                            @foreach ($rooms as $room)
                                <option value="{{ $room->id }}" {{ old('room_id') == $room->id ? 'selected' : '' }}>
                                    {{ $room->name }} ({{ __('Kapasitas :cap orang', ['cap' => $room->capacity]) }})
                                </option>
                            @endforeach
                        </select>
                        @error('room_id', 'training')
                            <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">
                                {{ __('Waktu Mulai') }} <span class="text-rose-500">*</span>
                            </label>
                            <div class="dt-picker relative" data-name="start_time" data-value="{{ old('start_time') }}" data-placeholder="{{ __('Pilih tanggal & jam mulai') }}">
                                <input type="hidden" name="start_time" value="{{ old('start_time') }}" required>
                                <button type="button"
                                    class="dt-trigger w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-sm text-left flex items-center justify-between gap-2 hover:border-slate-300 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition cursor-pointer @error('start_time', 'training') border-rose-400 @enderror">
                                    <span class="dt-display truncate text-slate-400">{{ __('Pilih tanggal & jam mulai') }}</span>
                                    <i class="fa-regular fa-calendar text-slate-400 text-xs shrink-0"></i>
                                </button>
                            </div>
                            @error('start_time', 'training')
                                <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">
                                {{ __('Waktu Selesai') }} <span class="text-rose-500">*</span>
                            </label>
                            <div class="dt-picker relative" data-name="end_time" data-value="{{ old('end_time') }}" data-placeholder="{{ __('Pilih tanggal & jam selesai') }}">
                                <input type="hidden" name="end_time" value="{{ old('end_time') }}" required>
                                <button type="button"
                                    class="dt-trigger w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-sm text-left flex items-center justify-between gap-2 hover:border-slate-300 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition cursor-pointer @error('end_time', 'training') border-rose-400 @enderror">
                                    <span class="dt-display truncate text-slate-400">{{ __('Pilih tanggal & jam selesai') }}</span>
                                    <i class="fa-regular fa-calendar text-slate-400 text-xs shrink-0"></i>
                                </button>
                            </div>
                            @error('end_time', 'training')
                                <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="pt-3 flex justify-end">
                        <button type="submit"
                            class="w-full sm:w-auto px-6 h-10 bg-[#0547D4] hover:bg-[#043bb2] text-white font-semibold text-sm rounded-lg transition-colors cursor-pointer">
                            {{ __('Kirim Permohonan Training') }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- ==================== TAB 2: FORM PESAN RUANG ==================== -->
            <div id="panelRoom" class="bg-white rounded-2xl border border-slate-200/90 p-6 sm:p-8 shadow-2xs"
                style="display: none;">

                @if (session('success_room'))
                    <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs sm:text-sm text-emerald-800">
                        <p class="font-semibold">{{ __('Reservasi Berhasil Dikirim') }}</p>
                        <p class="mt-0.5 text-emerald-700">{{ session('success_room') }}</p>
                    </div>
                @elseif($errors->room->any())
                    <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs sm:text-sm text-rose-800">
                        <p class="font-semibold">{{ __('Periksa kembali isian formulir:') }}</p>
                        <ul class="mt-1 list-disc list-inside space-y-0.5 text-rose-700">
                            @foreach ($errors->room->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('public.room.store') }}" method="POST" class="space-y-5">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">
                                {{ __('NIK Penanggung Jawab') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="nik" value="{{ old('nik') }}"
                                placeholder="KRY001" required
                                class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition @error('nik', 'room') border-rose-400 @enderror" />
                            @error('nik', 'room')
                                <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">
                                {{ __('Email Penanggung Jawab') }} <span class="text-rose-500">*</span>
                            </label>
                            <input type="email" name="email" value="{{ old('email') }}"
                                placeholder="nama@donlim.com" required
                                class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition @error('email', 'room') border-rose-400 @enderror" />
                            @error('email', 'room')
                                <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">
                            {{ __('Nama Kegiatan / Agenda Rapat') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="title" value="{{ old('title') }}"
                            placeholder="{{ __('Contoh: Rapat Koordinasi Produksi Mingguan') }}" required
                            class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition @error('title', 'room') border-rose-400 @enderror" />
                        @error('title', 'room')
                            <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">
                            {{ __('Pilihan Ruangan') }} <span class="text-rose-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="cursor-pointer">
                                <input type="radio" name="room_choice" value="hrd" class="peer sr-only room-choice-radio"
                                    {{ old('room_choice', 'hrd') === 'hrd' ? 'checked' : '' }}>
                                <div class="rounded-lg border border-slate-200 px-3.5 py-2.5 text-center transition peer-checked:border-[#0547D4] peer-checked:bg-blue-50/50 peer-checked:text-[#0547D4]">
                                    <p class="text-xs font-semibold">{{ __('Ruang Pelatihan HRD') }}</p>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="room_choice" value="lainnya" class="peer sr-only room-choice-radio"
                                    {{ old('room_choice') === 'lainnya' ? 'checked' : '' }}>
                                <div class="rounded-lg border border-slate-200 px-3.5 py-2.5 text-center transition peer-checked:border-[#0547D4] peer-checked:bg-blue-50/50 peer-checked:text-[#0547D4]">
                                    <p class="text-xs font-semibold">{{ __('Ruangan Lainnya') }}</p>
                                </div>
                            </label>
                        </div>
                        @error('room_choice', 'room')
                            <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>

                    <div id="roomCustomContainer" style="{{ old('room_choice') == 'lainnya' ? '' : 'display:none;' }}">
                        <label class="block text-xs font-medium text-slate-700 mb-1.5">
                            {{ __('Nama / Lokasi Ruangan Lainnya') }} <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="room_name_custom" id="roomNameCustom"
                            value="{{ old('room_name_custom') }}"
                            placeholder="{{ __('Tuliskan nama atau lokasi ruangan alternatif') }}"
                            class="w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-slate-100">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">
                                {{ __('Waktu Mulai') }} <span class="text-rose-500">*</span>
                            </label>
                            <div class="dt-picker relative" data-name="start_time" data-value="{{ old('start_time') }}" data-placeholder="{{ __('Pilih tanggal & jam mulai') }}">
                                <input type="hidden" name="start_time" value="{{ old('start_time') }}" required>
                                <button type="button"
                                    class="dt-trigger w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-sm text-left flex items-center justify-between gap-2 hover:border-slate-300 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition cursor-pointer @error('start_time', 'room') border-rose-400 @enderror">
                                    <span class="dt-display truncate text-slate-400">{{ __('Pilih tanggal & jam mulai') }}</span>
                                    <i class="fa-regular fa-calendar text-slate-400 text-xs shrink-0"></i>
                                </button>
                            </div>
                            @error('start_time', 'room')
                                <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1.5">
                                {{ __('Waktu Selesai') }} <span class="text-rose-500">*</span>
                            </label>
                            <div class="dt-picker relative" data-name="end_time" data-value="{{ old('end_time') }}" data-placeholder="{{ __('Pilih tanggal & jam selesai') }}">
                                <input type="hidden" name="end_time" value="{{ old('end_time') }}" required>
                                <button type="button"
                                    class="dt-trigger w-full h-10 px-3.5 bg-white border border-slate-200 rounded-lg text-sm text-left flex items-center justify-between gap-2 hover:border-slate-300 focus:border-[#0547D4] focus:ring-2 focus:ring-blue-500/10 outline-none transition cursor-pointer @error('end_time', 'room') border-rose-400 @enderror">
                                    <span class="dt-display truncate text-slate-400">{{ __('Pilih tanggal & jam selesai') }}</span>
                                    <i class="fa-regular fa-calendar text-slate-400 text-xs shrink-0"></i>
                                </button>
                            </div>
                            @error('end_time', 'room')
                                <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div class="pt-3 flex items-center justify-between gap-4">
                        <span class="text-xs text-slate-400">
                            {{ __('Maksimal :hours jam per reservasi.', ['hours' => config('training.room_max_hours', 8)]) }}
                        </span>
                        <button type="submit"
                            class="w-full sm:w-auto px-6 h-10 bg-[#0547D4] hover:bg-[#043bb2] text-white font-semibold text-sm rounded-lg transition-colors cursor-pointer">
                            {{ __('Kirim Reservasi Ruangan') }}
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </main>

    <!-- ==================== MINIMAL FOOTER ==================== -->
    <footer class="border-t border-slate-200/80 bg-white py-5">
        <div class="w-full px-4 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-400">
            <span>&copy; {{ date('Y') }} {{ __('PT Donlim Indonesia') }}</span>
            <div class="flex items-center gap-5">
                <a href="{{ route('login') }}" class="hover:text-slate-700 transition-colors">{{ __('Login Portal') }}</a>
                <a href="{{ url('/admin') }}" class="hover:text-slate-700 transition-colors">{{ __('Admin Area') }}</a>
            </div>
        </div>
    </footer>

    <script>
        function switchTab(tab) {
            const panelTraining = document.getElementById('panelTraining');
            const panelRoom = document.getElementById('panelRoom');
            const btnTraining = document.getElementById('tabBtnTraining');
            const btnRoom = document.getElementById('tabBtnRoom');
            const navTraining = document.getElementById('navBtnTraining');
            const navRoom = document.getElementById('navBtnRoom');

            const activeTabClass = 'cursor-pointer pb-3 text-sm font-semibold text-[#0547D4] border-b-2 border-[#0547D4] -mb-px transition-colors';
            const inactiveTabClass = 'cursor-pointer pb-3 text-sm font-medium text-slate-500 hover:text-slate-900 border-b-2 border-transparent -mb-px transition-colors';

            if (tab === 'room') {
                panelTraining.style.display = 'none';
                panelRoom.style.display = 'block';
                btnRoom.className = activeTabClass;
                btnTraining.className = inactiveTabClass;
                if (navRoom && navTraining) {
                    navRoom.className = 'cursor-pointer text-slate-900 font-semibold transition-colors';
                    navTraining.className = 'cursor-pointer hover:text-slate-900 transition-colors';
                }
            } else {
                panelRoom.style.display = 'none';
                panelTraining.style.display = 'block';
                btnTraining.className = activeTabClass;
                btnRoom.className = inactiveTabClass;
                if (navRoom && navTraining) {
                    navTraining.className = 'cursor-pointer text-slate-900 font-semibold transition-colors';
                    navRoom.className = 'cursor-pointer hover:text-slate-900 transition-colors';
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const hasRoomError = {{ $errors->room->any() ? 'true' : 'false' }};
            const hasRoomSuccess = {{ session('success_room') ? 'true' : 'false' }};
            const isRoomHash = window.location.hash === '#pesan-ruang';

            if (hasRoomError || hasRoomSuccess || isRoomHash) {
                switchTab('room');
            }

            const typeRadios = document.querySelectorAll('.training-type-radio');
            const trainingRoom = document.getElementById('trainingRoom');
            const trainingRoomWrapper = document.getElementById('trainingRoomWrapper');
            const trainingBudget = document.getElementById('trainingBudget');
            const trainingBudgetWrapper = document.getElementById('trainingBudgetWrapper');
            const syncRoom = () => {
                const checked = document.querySelector('.training-type-radio:checked');
                const isInternal = !checked || checked.value === 'internal';
                const isExternal = !isInternal;
                if (trainingRoomWrapper) {
                    trainingRoomWrapper.style.display = isInternal ? 'block' : 'none';
                }
                if (trainingRoom) {
                    trainingRoom.disabled = !isInternal;
                    trainingRoom.required = isInternal;
                    if (!isInternal) trainingRoom.value = '';
                }
                if (trainingBudgetWrapper) {
                    trainingBudgetWrapper.style.display = isExternal ? 'block' : 'none';
                }
                if (trainingBudget) {
                    trainingBudget.disabled = !isExternal;
                    trainingBudget.required = isExternal;
                    if (!isExternal) trainingBudget.value = '';
                }
            };
            if (trainingBudget) {
                const formatIdrInput = (val) => {
                    const digits = String(val || '').replace(/\D/g, '');
                    return digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
                };
                trainingBudget.value = formatIdrInput(trainingBudget.value);
                trainingBudget.addEventListener('input', (e) => {
                    e.target.value = formatIdrInput(e.target.value);
                });
            }

            typeRadios.forEach((r) => r.addEventListener('change', syncRoom));
            syncRoom();

            const roomRadios = document.querySelectorAll('.room-choice-radio');
            const roomContainer = document.getElementById('roomCustomContainer');
            const roomNameCustom = document.getElementById('roomNameCustom');
            const syncCustom = () => {
                const checked = document.querySelector('.room-choice-radio:checked');
                const isCustom = checked && checked.value === 'lainnya';
                if (roomContainer) {
                    roomContainer.style.display = isCustom ? 'block' : 'none';
                }
                if (roomNameCustom) {
                    roomNameCustom.required = Boolean(isCustom);
                    if (!isCustom) roomNameCustom.value = '';
                }
            };
            roomRadios.forEach((r) => r.addEventListener('change', syncCustom));
            syncCustom();

            // ==================== CLEAN CUSTOM DATE & TIME PICKER ====================
            const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            const SHORT_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            const DAYS = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
            const HOURS = [...Array.from({ length: 23 }, (_, i) => i + 1), 0];   // 01..23, 00
            const MINUTES = [...Array.from({ length: 59 }, (_, i) => i + 1), 0]; // 01..59, 00

            const pad = (n) => String(n).padStart(2, '0');
            let openPopover = null;

            function closeAllPickers() {
                if (openPopover) {
                    openPopover.remove();
                    openPopover = null;
                }
            }

            document.addEventListener('mousedown', (e) => {
                if (openPopover && !openPopover.contains(e.target) && !e.target.closest('.dt-picker')) {
                    closeAllPickers();
                }
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeAllPickers();
            });

            function parseValue(val) {
                if (!val) return null;
                const m = /^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})/.exec(val);
                if (!m) return null;
                return {
                    year: Number(m[1]),
                    month: Number(m[2]) - 1,
                    day: Number(m[3]),
                    hour: Number(m[4]),
                    minute: Number(m[5]),
                };
            }

            function formatDisplay(st) {
                return `${pad(st.day)} ${SHORT_MONTHS[st.month]} ${st.year}, ${pad(st.hour)}:${pad(st.minute)} WIB`;
            }

            function formatHidden(st) {
                return `${st.year}-${pad(st.month + 1)}-${pad(st.day)}T${pad(st.hour)}:${pad(st.minute)}`;
            }

            document.querySelectorAll('.dt-picker').forEach((wrapper) => {
                const hiddenInput = wrapper.querySelector('input[type="hidden"]');
                const trigger = wrapper.querySelector('.dt-trigger');
                const display = wrapper.querySelector('.dt-display');
                const placeholder = wrapper.dataset.placeholder || 'Pilih tanggal & jam';
                const alignRight = wrapper.dataset.name === 'end_time';

                let state = parseValue(hiddenInput.value);

                const syncUI = () => {
                    if (state) {
                        hiddenInput.value = formatHidden(state);
                        display.textContent = formatDisplay(state);
                        display.className = 'dt-display truncate text-slate-900 font-medium';
                    } else {
                        hiddenInput.value = '';
                        display.textContent = placeholder;
                        display.className = 'dt-display truncate text-slate-400';
                    }
                };
                syncUI();

                trigger.addEventListener('click', () => {
                    if (openPopover && openPopover._owner === wrapper) {
                        closeAllPickers();
                        return;
                    }
                    closeAllPickers();

                    const now = new Date();
                    let viewYear = state ? state.year : now.getFullYear();
                    let viewMonth = state ? state.month : now.getMonth();
                    let selDay = state ? state.day : now.getDate();
                    let selYear = state ? state.year : now.getFullYear();
                    let selMonth = state ? state.month : now.getMonth();
                    let selHour = state ? state.hour : ((now.getHours() + 1) % 24);
                    let selMinute = state ? state.minute : 0;

                    const pop = document.createElement('div');
                    pop._owner = wrapper;
                    pop.className = `absolute z-50 mt-2 w-[360px] sm:w-[410px] max-w-[calc(100vw-2rem)] rounded-2xl border border-slate-200 bg-white p-4 shadow-xl ring-1 ring-slate-900/[0.04] ${alignRight ? 'right-0' : 'left-0'}`;

                    const render = (scrollToSelected = false) => {
                        const prevHourScroll = pop.querySelector('.dt-hour-col')?.scrollTop ?? null;
                        const prevMinScroll = pop.querySelector('.dt-min-col')?.scrollTop ?? null;

                        const firstDay = new Date(viewYear, viewMonth, 1).getDay();
                        const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
                        const todayY = now.getFullYear();
                        const todayM = now.getMonth();
                        const todayD = now.getDate();

                        let daysHtml = '';
                        for (let i = 0; i < firstDay; i++) {
                            daysHtml += '<span></span>';
                        }
                        for (let d = 1; d <= daysInMonth; d++) {
                            const isSelected = viewYear === selYear && viewMonth === selMonth && d === selDay;
                            const isToday = viewYear === todayY && viewMonth === todayM && d === todayD;
                            const cls = isSelected
                                ? 'bg-[#0547D4] text-white font-semibold shadow-2xs'
                                : isToday
                                    ? 'bg-blue-50 text-[#0547D4] font-semibold hover:bg-blue-100'
                                    : 'text-slate-700 hover:bg-slate-100';
                            daysHtml += `<button type="button" data-day="${d}" class="h-8 w-8 mx-auto rounded-lg text-xs transition cursor-pointer flex items-center justify-center ${cls}">${d}</button>`;
                        }

                        const hoursHtml = HOURS.map((h) => {
                            const active = h === selHour;
                            return `<button type="button" data-hour="${h}" class="w-full h-8 shrink-0 rounded-lg font-mono text-xs transition cursor-pointer flex items-center justify-center ${active ? 'bg-[#0547D4] text-white font-semibold shadow-2xs' : 'text-slate-700 hover:bg-slate-100'}">${pad(h)}</button>`;
                        }).join('');

                        const minsHtml = MINUTES.map((m) => {
                            const active = m === selMinute;
                            return `<button type="button" data-min="${m}" class="w-full h-8 shrink-0 rounded-lg font-mono text-xs transition cursor-pointer flex items-center justify-center ${active ? 'bg-[#0547D4] text-white font-semibold shadow-2xs' : 'text-slate-700 hover:bg-slate-100'}">${pad(m)}</button>`;
                        }).join('');

                        pop.innerHTML = `
                            <div class="flex gap-3">
                                <!-- Left: Calendar -->
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between mb-3">
                                        <button type="button" data-nav="-1" class="size-7 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 flex items-center justify-center cursor-pointer">
                                            <i class="fa-solid fa-chevron-left text-[10px]"></i>
                                        </button>
                                        <span class="text-xs font-bold text-slate-900">${MONTHS[viewMonth]} ${viewYear}</span>
                                        <button type="button" data-nav="1" class="size-7 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 flex items-center justify-center cursor-pointer">
                                            <i class="fa-solid fa-chevron-right text-[10px]"></i>
                                        </button>
                                    </div>
                                    <div class="grid grid-cols-7 gap-0.5 text-center mb-1">
                                        ${DAYS.map((d) => `<span class="text-[10px] font-semibold text-slate-400">${d}</span>`).join('')}
                                    </div>
                                    <div class="grid grid-cols-7 gap-0.5">${daysHtml}</div>
                                </div>

                                <!-- Right: Vertical Scrollable Hour & Minute Columns -->
                                <div class="w-[108px] shrink-0 border-l border-slate-100 pl-3 flex flex-col">
                                    <div class="grid grid-cols-2 gap-1.5 text-center mb-2">
                                        <span class="text-[10px] font-semibold text-slate-400">Jam</span>
                                        <span class="text-[10px] font-semibold text-slate-400">Menit</span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <div class="dt-hour-col h-[220px] overflow-y-auto flex flex-col gap-1 pr-0.5">${hoursHtml}</div>
                                        <div class="dt-min-col h-[220px] overflow-y-auto flex flex-col gap-1 pr-0.5">${minsHtml}</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer -->
                            <div class="mt-3 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <button type="button" data-action="clear" class="text-xs font-medium text-slate-400 hover:text-rose-600 cursor-pointer">Hapus</button>
                                    <span class="text-slate-200">|</span>
                                    <button type="button" data-action="today" class="text-xs font-semibold text-[#0547D4] hover:underline cursor-pointer">Hari ini</button>
                                </div>
                                <div class="flex items-center gap-2.5">
                                    <span class="font-mono text-xs font-bold text-slate-700">${pad(selHour)}:${pad(selMinute)}</span>
                                    <button type="button" data-action="apply" class="px-3.5 py-1.5 rounded-lg bg-[#0547D4] hover:bg-[#043bb2] text-white text-xs font-semibold cursor-pointer">Terapkan</button>
                                </div>
                            </div>
                        `;

                        const hourCol = pop.querySelector('.dt-hour-col');
                        const minCol = pop.querySelector('.dt-min-col');
                        if (scrollToSelected) {
                            const activeH = hourCol?.querySelector(`[data-hour="${selHour}"]`);
                            const activeM = minCol?.querySelector(`[data-min="${selMinute}"]`);
                            if (activeH) activeH.scrollIntoView({ block: 'center' });
                            if (activeM) activeM.scrollIntoView({ block: 'center' });
                        } else {
                            if (hourCol && prevHourScroll !== null) hourCol.scrollTop = prevHourScroll;
                            if (minCol && prevMinScroll !== null) minCol.scrollTop = prevMinScroll;
                        }

                        pop.querySelectorAll('[data-nav]').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                viewMonth += Number(btn.dataset.nav);
                                if (viewMonth < 0) { viewMonth = 11; viewYear -= 1; }
                                if (viewMonth > 11) { viewMonth = 0; viewYear += 1; }
                                render(false);
                            });
                        });

                        pop.querySelectorAll('[data-day]').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                selYear = viewYear;
                                selMonth = viewMonth;
                                selDay = Number(btn.dataset.day);
                                state = { year: selYear, month: selMonth, day: selDay, hour: selHour, minute: selMinute };
                                syncUI();
                                render(false);
                            });
                        });

                        pop.querySelectorAll('[data-hour]').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                selHour = Number(btn.dataset.hour);
                                state = { year: selYear, month: selMonth, day: selDay, hour: selHour, minute: selMinute };
                                syncUI();
                                render(false);
                            });
                        });

                        pop.querySelectorAll('[data-min]').forEach((btn) => {
                            btn.addEventListener('click', () => {
                                selMinute = Number(btn.dataset.min);
                                state = { year: selYear, month: selMonth, day: selDay, hour: selHour, minute: selMinute };
                                syncUI();
                                render(false);
                            });
                        });

                        pop.querySelector('[data-action="clear"]').addEventListener('click', () => {
                            state = null;
                            syncUI();
                            closeAllPickers();
                        });

                        pop.querySelector('[data-action="today"]').addEventListener('click', () => {
                            viewYear = now.getFullYear();
                            viewMonth = now.getMonth();
                            selYear = viewYear;
                            selMonth = viewMonth;
                            selDay = now.getDate();
                            state = { year: selYear, month: selMonth, day: selDay, hour: selHour, minute: selMinute };
                            syncUI();
                            render(false);
                        });

                        pop.querySelector('[data-action="apply"]').addEventListener('click', () => {
                            state = { year: selYear, month: selMonth, day: selDay, hour: selHour, minute: selMinute };
                            syncUI();
                            closeAllPickers();
                        });
                    };

                    wrapper.appendChild(pop);
                    openPopover = pop;
                    render(true);
                });
            });
        });
    </script>
</body>

</html>
