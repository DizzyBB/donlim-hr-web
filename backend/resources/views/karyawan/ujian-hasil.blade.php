@extends('layouts.layouts-karyawan')

@section('title', 'Ujian Selesai - ' . ($hasilUjian->ujian->nama_ujian ?? 'Hasil Ujian'))
@section('hide_topbar', true)

@section('content')
<div class="min-h-screen bg-gradient-to-b from-slate-50/80 via-white to-slate-100/50 flex items-center justify-center p-4 sm:p-6">

    <div class="w-full max-w-md bg-white rounded-3xl border border-slate-100 shadow-[0_20px_50px_rgba(15,23,42,0.06)] p-7 sm:p-9 text-center relative">
        
        <!-- Clean Circular Success Badge -->
        <div class="mx-auto mb-5 flex items-center justify-center w-16 h-16 rounded-full bg-emerald-50 ring-8 ring-emerald-50/60 text-emerald-600 transition-transform duration-300 hover:scale-105">
            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <!-- Status Pill -->
        <div class="mb-3">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold tracking-wide uppercase bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                Jawaban Berhasil Dikumpulkan
            </span>
        </div>

        <!-- Heading & Exam Name -->
        <h1 class="text-2xl sm:text-[26px] font-extrabold text-slate-900 tracking-tight mb-1">
            Ujian Selesai!
        </h1>
        <p class="text-sm font-medium text-slate-500 mb-6">
            {{ $hasilUjian->ujian->nama_ujian }}
        </p>

        <!-- Minimalist Message Box -->
        <div class="border-t border-slate-100 pt-5 mb-7 text-center space-y-1.5">
            <p class="text-sm font-semibold text-slate-800">
                Terima kasih telah menyelesaikan sesi ujian ini.
            </p>
            <p class="text-xs text-slate-500 leading-relaxed max-w-xs mx-auto">
                Seluruh lembar jawaban Anda telah tersimpan dengan aman dan akan ditinjau lebih lanjut oleh tim HR / pengawas ujian.
            </p>
            @if($hasilUjian->waktu_selesai)
                <div class="pt-2">
                    <span class="inline-flex items-center gap-1 text-[11px] text-slate-400 font-mono">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10" />
                            <polyline points="12 6 12 12 16 14" />
                        </svg>
                        <span>{{ $hasilUjian->waktu_selesai->format('d M Y, H:i') }} WIB</span>
                    </span>
                </div>
            @endif
        </div>

        <!-- Action Button -->
        <a 
            href="{{ route('welcome') }}" 
            class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 rounded-2xl bg-blue-600 hover:bg-blue-700 active:scale-[0.99] text-white font-semibold text-sm shadow-sm hover:shadow-md shadow-blue-500/20 transition-all duration-200 cursor-pointer"
        >
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
            </svg>
            <span>Kembali ke Halaman Utama</span>
        </a>

    </div>

</div>
@endsection
