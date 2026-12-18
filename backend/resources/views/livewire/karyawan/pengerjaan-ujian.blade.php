<div 
    class="container-xl py-6"
    x-data="{
        sisa: {{ $sisaDetik }},
        formattedTime() {
            if (this.sisa <= 0) return '00:00';
            const m = Math.floor(this.sisa / 60);
            const s = this.sisa % 60;
            return (m < 10 ? '0' : '') + m + ':' + (s < 10 ? '0' : '') + s;
        },
        init() {
            const timerInterval = setInterval(() => {
                if (this.sisa > 0) {
                    this.sisa--;
                } else {
                    clearInterval(timerInterval);
                    $wire.waktuHabis();
                }
            }, 1000);
        }
    }"
>
    <!-- ==================== EXAM TOPBAR ==================== -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 text-xs font-bold mb-1">
                <span class="w-2 h-2 rounded-full bg-blue-600 animate-pulse"></span> CBT Sedang Berlangsung
            </div>
            <h1 class="text-xl font-extrabold text-slate-900">{{ $hasilUjian->ujian->nama_ujian }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Peserta: <strong>{{ $hasilUjian->karyawan->nama }}</strong> &bull; NIK: <strong class="font-mono">{{ $hasilUjian->karyawan->nik }}</strong>
            </p>
        </div>

        <div class="flex items-center gap-4 self-end md:self-auto">
            <!-- Progress Pill -->
            <div class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-center">
                <span class="text-[11px] font-semibold text-slate-400 block uppercase tracking-wider">Progress</span>
                <span class="text-sm font-bold text-slate-800">{{ $totalTerjawab }} / {{ $totalSoal }} Terjawab</span>
            </div>

            <!-- Countdown Timer Pill -->
            <div 
                class="px-4 py-2 rounded-xl border font-mono font-bold text-center transition-colors"
                :class="sisa < 300 ? 'bg-rose-50 border-rose-300 text-rose-600 animate-pulse' : 'bg-slate-900 border-slate-900 text-white'"
            >
                <span class="text-[10px] block uppercase tracking-widest text-slate-400">Sisa Waktu</span>
                <span class="text-lg" x-text="formattedTime()">--:--</span>
            </div>
        </div>
    </div>

    <!-- ==================== EXAM MAIN WORKSPACE ==================== -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- LEFT: QUESTION DISPLAY (8 COLS) -->
        <div wire:key="question-card-{{ $soalAktif['jawaban_id'] ?? $currentIndex }}" class="lg:col-span-8 bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-sm space-y-6">
            @if ($soalAktif)
                <!-- Question Header -->
                <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                    <span class="px-3 py-1 rounded-lg bg-blue-50 text-blue-700 font-bold text-xs uppercase tracking-wider">
                        Soal Nomor {{ $currentIndex + 1 }} dari {{ $totalSoal }}
                    </span>
                    <div class="flex items-center gap-2 sm:gap-3">
                        <span class="px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 text-xs font-bold border border-slate-200">
                            {{ $soalAktif['bobot'] ?? 10 }} Poin
                        </span>
                        <span class="text-xs text-slate-400 font-medium uppercase tracking-wider">
                            {{ $soalAktif['tipe'] === 'pg' ? 'Pilihan Ganda' : ($soalAktif['tipe'] === 'pg_kompleks' ? 'Pilihan Ganda (Bisa Lebih Dari 1)' : ($soalAktif['tipe'] === 'bs' ? 'Benar / Salah' : 'Uraian')) }}
                        </span>
                    </div>
                </div>

                <!-- Question Text -->
                <div class="text-slate-800 text-base leading-relaxed font-medium">
                    {!! nl2br(e($soalAktif['pertanyaan'])) !!}
                </div>

                <!-- Answer Area -->
                <div class="pt-2">
                    @if ($soalAktif['tipe'] === 'pg')
                        <div class="space-y-3">
                            @foreach ($soalAktif['opsi'] ?? [] as $opt)
                                @php
                                    $terpilih = $soalAktif['jawaban_index'] === $opt['index'];
                                @endphp
                                <label 
                                    wire:click="pilihOpsi({{ $soalAktif['jawaban_id'] }}, {{ $opt['index'] }})" 
                                    class="flex items-center gap-3.5 p-4 rounded-xl border cursor-pointer transition-all {{ $terpilih ? 'border-blue-600 bg-blue-50/50 text-blue-900 font-semibold shadow-sm' : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50/60 text-slate-700' }}"
                                >
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-xs shrink-0 {{ $terpilih ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $opt['huruf'] }}
                                    </div>
                                    <div class="text-sm flex-1 leading-snug">{{ $opt['teks'] }}</div>
                                </label>
                            @endforeach
                        </div>
                    @elseif ($soalAktif['tipe'] === 'pg_kompleks')
                        <div class="mb-3">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>Pilihan Ganda Jawaban Ganda — Pilih satu atau lebih jawaban yang benar</span>
                            </span>
                        </div>
                        <div class="space-y-3">
                            @php
                                $terpilihArr = json_decode($soalAktif['jawaban_teks'] ?? '[]', true) ?: [];
                            @endphp
                            @foreach ($soalAktif['opsi'] ?? [] as $opt)
                                @php
                                    $terpilih = in_array($opt['index'], $terpilihArr);
                                @endphp
                                <label 
                                    wire:click="pilihOpsiGanda({{ $soalAktif['jawaban_id'] }}, {{ $opt['index'] }})" 
                                    class="flex items-center gap-3.5 p-4 rounded-xl border cursor-pointer transition-all {{ $terpilih ? 'border-emerald-600 bg-emerald-50/50 text-emerald-900 font-semibold shadow-sm' : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50/60 text-slate-700' }}"
                                >
                                    <div class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-xs shrink-0 {{ $terpilih ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600' }}">
                                        @if($terpilih)
                                            ✓
                                        @else
                                            {{ $opt['huruf'] }}
                                        @endif
                                    </div>
                                    <div class="text-sm flex-1 leading-snug">{{ $opt['teks'] }}</div>
                                </label>
                            @endforeach
                        </div>
                    @elseif ($soalAktif['tipe'] === 'bs')
                        <div class="grid grid-cols-2 gap-4">
                            @foreach (['benar' => 'BENAR', 'salah' => 'SALAH'] as $val => $label)
                                @php
                                    $terpilih = strtolower($soalAktif['jawaban_teks'] ?? '') === $val;
                                @endphp
                                <button 
                                    type="button" 
                                    wire:click="pilihBenarSalah({{ $soalAktif['jawaban_id'] }}, '{{ $val }}')" 
                                    class="p-4 rounded-xl border font-bold text-sm cursor-pointer transition-all text-center {{ $terpilih ? 'border-blue-600 bg-blue-600 text-white shadow-md' : 'border-slate-200 hover:bg-slate-50 text-slate-700' }}"
                                >
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    @else
                        <!-- Uraian Textarea -->
                        <div wire:key="uraian-container-{{ $soalAktif['jawaban_id'] }}">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Tuliskan Jawaban Uraian Anda:</label>
                            <textarea 
                                wire:key="textarea-uraian-{{ $soalAktif['jawaban_id'] }}"
                                wire:model.live.debounce.300ms="teksUraian" 
                                rows="5" 
                                placeholder="Ketik jawaban lengkap Anda di sini..." 
                                class="w-full p-4 border border-slate-300 rounded-xl text-sm focus:ring-2 focus:ring-blue-500/20 focus:border-blue-600 outline-none leading-relaxed"
                            ></textarea>
                            <div class="flex items-center justify-between text-xs text-slate-400 mt-1.5">
                                <span>Jawaban tersimpan otomatis secara real-time saat Anda berpindah soal atau mengetik.</span>
                                <span wire:loading wire:target="teksUraian" class="text-blue-600 font-semibold text-xs flex items-center gap-1">
                                    <svg class="w-3 h-3 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                    Menyimpan...
                                </span>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Action Navigation Buttons -->
                <div class="pt-6 border-t border-slate-100 flex items-center justify-between gap-3">
                    <button 
                        type="button" 
                        wire:click="pindahSoal({{ $currentIndex - 1 }})" 
                        @if ($currentIndex <= 0) disabled @endif
                        class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-xs font-semibold hover:bg-slate-50 disabled:opacity-40 disabled:cursor-not-allowed transition-all flex items-center gap-2 cursor-pointer"
                    >
                        <i class="fa-solid fa-arrow-left text-[10px]"></i>
                        <span>Sebelumnya</span>
                    </button>

                    <div class="flex items-center gap-2">
                        @if ($currentIndex < $totalSoal - 1)
                            <button 
                                type="button" 
                                wire:click="pindahSoal({{ $currentIndex + 1 }})" 
                                class="px-5 py-2.5 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-xs font-semibold shadow-md shadow-blue-700/20 transition-all flex items-center gap-2 cursor-pointer"
                            >
                                <span>Selanjutnya</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </button>
                        @else
                            <button 
                                type="button" 
                                wire:click="bukaModalSelesai" 
                                class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-md shadow-emerald-600/20 transition-all flex items-center gap-2 cursor-pointer"
                            >
                                <i class="fa-solid fa-check text-xs"></i>
                                <span>Kumpulkan Ujian</span>
                            </button>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <!-- RIGHT: QUESTION NAVIGATION GRID (4 COLS) -->
        <div class="lg:col-span-4 bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="font-bold text-slate-900 text-sm">Nomor Soal Ujian</h3>
                <span class="text-xs font-semibold text-slate-500">{{ $totalTerjawab }}/{{ $totalSoal }} Terisi</span>
            </div>

            <!-- Numbers Grid -->
            <div class="grid grid-cols-5 sm:grid-cols-6 lg:grid-cols-5 gap-2.5">
                @foreach ($soalList as $idx => $s)
                    @php
                        $sudahDijawab = $s['terjawab'] ?? false;
                        $sedangAktif = $idx === $currentIndex;
                    @endphp
                    <button 
                        type="button" 
                        wire:click="pindahSoal({{ $idx }})" 
                        class="h-10 rounded-xl font-bold text-xs flex items-center justify-center transition-all cursor-pointer relative {{ $sedangAktif ? 'ring-2 ring-blue-600 ring-offset-2' : '' }} {{ $sudahDijawab ? 'bg-emerald-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}"
                        title="Soal {{ $idx + 1 }}: {{ $sudahDijawab ? 'Sudah Dijawab' : 'Belum Dijawab' }}"
                    >
                        {{ $idx + 1 }}
                        @if ($sudahDijawab)
                            <span class="absolute top-1 right-1 w-1.5 h-1.5 rounded-full bg-white"></span>
                        @endif
                    </button>
                @endforeach
            </div>

            <!-- Legend Info -->
            <div class="pt-4 border-t border-slate-100 space-y-2 text-xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-4 h-4 rounded-md bg-emerald-600 shrink-0"></span>
                    <span class="text-slate-600">Sudah Dijawab ({{ $totalTerjawab }})</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="w-4 h-4 rounded-md bg-slate-100 border border-slate-200 shrink-0"></span>
                    <span class="text-slate-600">Belum Dijawab ({{ $totalBelum }})</span>
                </div>
                <div class="flex items-center gap-2.5">
                    <span class="w-4 h-4 rounded-md ring-2 ring-blue-600 ring-offset-1 bg-white shrink-0"></span>
                    <span class="text-slate-600">Soal Aktif Saat Ini</span>
                </div>
            </div>

            <!-- Submit Final Button -->
            <div class="pt-4 border-t border-slate-100">
                <button 
                    type="button" 
                    wire:click="bukaModalSelesai" 
                    class="w-full py-3 px-4 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded-xl shadow-md shadow-emerald-600/20 transition-all cursor-pointer flex items-center justify-center gap-2"
                >
                    <i class="fa-solid fa-circle-check"></i>
                    <span>Selesai & Kumpulkan Ujian</span>
                </button>
            </div>
        </div>

    </div>

    <!-- ==================== CONFIRMATION MODAL ==================== -->
    @if ($modalSelesaiOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm animate-fade-in">
            <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-md overflow-hidden">
                <div class="p-5 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
                    <h3 class="font-bold text-slate-900 text-base flex items-center gap-2">
                        <i class="fa-solid fa-circle-question text-amber-500"></i>
                        <span>Konfirmasi Pengumpulan Ujian</span>
                    </h3>
                    <button type="button" wire:click="tutupModalSelesai" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>

                <div class="p-6 space-y-4">
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Apakah Anda yakin ingin menyelesaikan dan mengumpulkan ujian ini sekarang?
                    </p>

                    <!-- Answer Summary Box -->
                    <div class="grid grid-cols-2 gap-3 text-center">
                        <div class="p-3.5 bg-emerald-50 rounded-xl border border-emerald-100">
                            <span class="text-xs text-emerald-700 font-semibold block">Sudah Dijawab</span>
                            <span class="text-2xl font-black text-emerald-800">{{ $totalTerjawab }}</span>
                        </div>
                        <div class="p-3.5 {{ $totalBelum > 0 ? 'bg-rose-50 border border-rose-100' : 'bg-slate-50 border border-slate-200' }} rounded-xl">
                            <span class="text-xs {{ $totalBelum > 0 ? 'text-rose-700' : 'text-slate-500' }} font-semibold block">Belum Dijawab</span>
                            <span class="text-2xl font-black {{ $totalBelum > 0 ? 'text-rose-800' : 'text-slate-800' }}">{{ $totalBelum }}</span>
                        </div>
                    </div>

                    @if ($totalBelum > 0)
                        <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start gap-2.5">
                            <i class="fa-solid fa-triangle-exclamation text-amber-600 mt-0.5 shrink-0"></i>
                            <div>Masih ada <strong>{{ $totalBelum }} soal</strong> yang belum dijawab. Jawaban yang kosong akan dihitung poin 0.</div>
                        </div>
                    @else
                        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-check text-emerald-600 mt-0.5 shrink-0"></i>
                            <div>Semua soal telah Anda jawab dengan lengkap!</div>
                        </div>
                    @endif
                </div>

                <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button 
                        type="button" 
                        wire:click="tutupModalSelesai" 
                        class="px-4 py-2 border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-xl transition-colors cursor-pointer"
                    >
                        Lanjut Mengerjakan
                    </button>
                    <button 
                        type="button" 
                        wire:click="selesaikanUjian" 
                        wire:loading.attr="disabled" 
                        class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl shadow-md transition-all cursor-pointer flex items-center gap-2"
                    >
                        <span wire:loading.remove wire:target="selesaikanUjian">Ya, Kumpulkan Sekarang</span>
                        <span wire:loading wire:target="selesaikanUjian"><i class="fa-solid fa-spinner animate-spin"></i> Mengumpulkan...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

</div>
