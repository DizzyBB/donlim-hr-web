<?php

namespace App\Filament\Resources\HasilUjians\Schemas;

use App\Models\HasilUjian;
use App\Models\Karyawan;
use App\Models\SoalUjian;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class HasilUjianForm
{
    public static function configure(Schema $schema): Schema
    {
        $hasUraian = fn (?HasilUjian $record): bool => (bool) ($record && $record->jawaban()->where('tipe', 'ur')->exists());
        $isKraepelin = fn (?HasilUjian $record): bool => $record?->ujian?->tipe_ujian === 'kraepelin';

        return $schema
            ->columns(['default' => 1, 'lg' => 12])
            ->components([
                // 1. Informasi Sesi Ujian & Peserta (Full Width Header)
                Section::make(fn () => __('Informasi Sesi Ujian & Peserta'))
                    ->icon('heroicon-o-identification')
                    ->columnSpanFull()
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 4])
                    ->schema([
                        Select::make('ujian_id')
                            ->label(fn () => __('Ujian'))
                            ->relationship('ujian', 'nama_ujian')
                            ->searchable()
                            ->preload()
                            ->disabled(fn (string $context): bool => $context === 'edit')
                            ->required(),
                        Select::make('karyawan_id')
                            ->label(fn () => __('Peserta Ujian'))
                            ->options(fn () => Karyawan::with('user')->get()->mapWithKeys(fn ($k) => [$k->id => ($k->user?->name ?? 'Tanpa Nama') . " ({$k->nik})"]))
                            ->searchable()
                            ->preload()
                            ->visible(fn (string $context, ?HasilUjian $record): bool => $context === 'create' || filled($record?->karyawan_id))
                            ->disabled(fn (string $context): bool => $context === 'edit')
                            ->required(fn (string $context, ?HasilUjian $record): bool => $context === 'create' || filled($record?->karyawan_id)),
                        TextInput::make('peserta_pelamar_display')
                            ->label(fn () => __('Peserta Ujian (Pelamar)'))
                            ->visible(fn (string $context, ?HasilUjian $record): bool => $context === 'edit' && blank($record?->karyawan_id))
                            ->formatStateUsing(function (?HasilUjian $record): string {
                                if (! $record) {
                                    return '-';
                                }
                                $nama = $record->nama_peserta_tampil;
                                $kode = $record->lamaran?->kode_registrasi;
                                $nik = $record->lamaran?->nik;
                                $suffix = $kode ?: ($nik ? "NIK: {$nik}" : ($record->token_ujian ? "Token: {$record->token_ujian}" : null));

                                return $suffix ? "{$nama} ({$suffix})" : $nama;
                            })
                            ->disabled()
                            ->dehydrated(false),
                        // Waktu Mulai (Format Indonesia)
                        TextInput::make('waktu_mulai')
                            ->label(fn () => __('Waktu Mulai'))
                            ->formatStateUsing(fn ($state) => $state ? \Carbon\Carbon::parse($state)->timezone(config('app.timezone', 'Asia/Jakarta'))->translatedFormat('l, d F Y, H:i') . ' WIB' : '-')
                            ->disabled(fn (string $context): bool => $context === 'edit'),

                        // Waktu Selesai (Format Indonesia)
                        TextInput::make('waktu_selesai')
                            ->label(fn () => __('Waktu Selesai'))
                            ->formatStateUsing(fn ($state) => $state ? \Carbon\Carbon::parse($state)->timezone(config('app.timezone', 'Asia/Jakarta'))->translatedFormat('l, d F Y, H:i') . ' WIB' : '-')
                            ->disabled(fn (string $context): bool => $context === 'edit'),
                    ]),

                // 2. Lembar Jawaban Soal Uraian / Esai Peserta (Left / 7 cols)
                Section::make(fn () => __('Lembar Jawaban Uraian'))
                    ->icon('heroicon-o-document-text')
                    ->visible($hasUraian)
                    ->columnSpan(['default' => 12, 'lg' => 7])
                    ->schema(function (?HasilUjian $record) {
                        if (! $record) {
                            return [];
                        }

                        $record->loadMissing(['jawaban.soal', 'ujian']);
                        $soalUjian = SoalUjian::where('ujian_id', $record->ujian_id)->get()->keyBy('soal_id');
                        $jawabanManual = $record->jawaban->where('tipe', 'ur')->values();

                        if ($jawabanManual->isEmpty()) {
                            return [
                                Placeholder::make('no_uraian')
                                    ->hiddenLabel()
                                    ->content(new HtmlString('<p style="color: #94a3b8; font-size: 13px; font-style: italic;">' . __('Tidak ada soal bertipe uraian.') . '</p>')),
                            ];
                        }

                        $items = [];

                        // Setiap butir soal uraian
                        foreach ($jawabanManual as $index => $j) {
                            $nomor = $index + 1;
                            $bobot = (float) ($soalUjian[$j->soal_id]->bobot ?? 0);
                            $pertanyaan = e($j->soal?->pertanyaan ?? '-');
                            $jawabanPeserta = trim($j->jawaban_teks ?? '');
                            $kunci = trim($j->soal?->kunci ?? '');
                            $badgeSoal = __('Soal #:num', ['num' => $nomor]);
                            $badgeMaks = $bobot > 0 ? __('Maks. :bobot Poin', ['bobot' => $bobot]) : '';
                            $lblJawabanPeserta = __('Jawaban Peserta:');
                            $txtTidakDijawab = __('(Tidak dijawab)');
                            $lblKunci = __('Kunci / Acuan:');

                            $cardHtml = '<div class="uraian-container">';
                            // Header badge baris atas
                            $cardHtml .= '<div class="uraian-header">';
                            $cardHtml .= '<span class="uraian-badge-soal">' . e($badgeSoal) . '</span>';
                            if ($bobot > 0) {
                                $cardHtml .= '<span class="uraian-badge-maks">' . e($badgeMaks) . '</span>';
                            }
                            $cardHtml .= '</div>';

                            // Teks Pertanyaan (Terbaca di light mode & dark mode)
                            $cardHtml .= '<div class="uraian-pertanyaan text-slate-900 dark:text-zinc-100 font-bold text-sm leading-relaxed">' . nl2br($pertanyaan) . '</div>';

                            // Jawaban Peserta
                            $cardHtml .= '<div>';
                            $cardHtml .= '<div class="uraian-label text-slate-500 dark:text-zinc-400 text-[11px] font-bold uppercase tracking-wider mb-1">' . e($lblJawabanPeserta) . '</div>';
                            if (filled($jawabanPeserta)) {
                                $cardHtml .= '<div class="uraian-box-jawaban bg-slate-50 dark:bg-zinc-800/90 border border-slate-200 dark:border-zinc-700 rounded-lg p-3 text-sm text-slate-800 dark:text-zinc-100 leading-relaxed whitespace-pre-wrap">' . nl2br(e($jawabanPeserta)) . '</div>';
                            } else {
                                $cardHtml .= '<div class="uraian-box-empty bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/50 rounded-lg p-2.5 text-xs text-rose-600 dark:text-rose-400 italic">' . e($txtTidakDijawab) . '</div>';
                            }
                            $cardHtml .= '</div>';

                            // Kunci / Rubrik (jika ada)
                            if (filled($kunci)) {
                                $cardHtml .= '<div>';
                                $cardHtml .= '<div class="uraian-label-kunci text-emerald-700 dark:text-emerald-400 text-[11px] font-bold uppercase tracking-wider mb-1">' . e($lblKunci) . '</div>';
                                $cardHtml .= '<div class="uraian-box-kunci bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/50 rounded-lg p-3 text-xs text-emerald-900 dark:text-emerald-200 leading-relaxed whitespace-pre-wrap">' . nl2br(e($kunci)) . '</div>';
                                $cardHtml .= '</div>';
                            }
                            $cardHtml .= '</div>';

                            $items[] = Section::make()
                                ->schema([
                                    Placeholder::make("soal_preview_{$j->id}")
                                        ->hiddenLabel()
                                        ->content(new HtmlString($cardHtml)),

                                    TextInput::make("skor_jawaban_{$j->id}")
                                        ->label(fn () => __('Nilai (Maks. :bobot Poin)', ['bobot' => $bobot]))
                                        ->numeric()
                                        ->minValue(0)
                                        ->maxValue($bobot > 0 ? $bobot : 100)
                                        ->rules(['numeric', 'min:0', "max:{$bobot}"])
                                        ->validationMessages([
                                            'max' => fn () => __('Nilai Soal #:num tidak boleh melebihi :bobot poin.', ['num' => $nomor, 'bobot' => $bobot]),
                                            'min' => fn () => __('Nilai Soal #:num tidak boleh kurang dari 0.', ['num' => $nomor]),
                                        ])
                                        ->suffix(fn () => __('Poin'))
                                        ->placeholder("0 - {$bobot}")
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function ($state, $set, $get) use ($jawabanManual, $bobot, $nomor, $j) {
                                            $val = (float) ($state ?? 0);

                                            if ($bobot > 0 && $val > $bobot) {
                                                \Filament\Notifications\Notification::make()
                                                    ->title(__('Nilai Soal #:num Melebihi Maksimal!', ['num' => $nomor]))
                                                    ->body(__('Maksimal skor untuk Soal #:num adalah :bobot poin. Nilai disesuaikan ke batas maksimal :bobot poin.', ['num' => $nomor, 'bobot' => $bobot]))
                                                    ->warning()
                                                    ->send();

                                                $val = $bobot;
                                                $set("skor_jawaban_{$j->id}", $bobot);
                                            }

                                            $totalManual = 0;
                                            foreach ($jawabanManual as $item) {
                                                $current = (float) ($get("skor_jawaban_{$item->id}") ?? 0);
                                                if ($item->id === $j->id && $bobot > 0 && $current > $bobot) {
                                                    $current = $bobot;
                                                }
                                                $totalManual += $current;
                                            }

                                            $set('nilai_manual', $totalManual);
                                            $pg = (float) ($get('nilai_pilihan_ganda') ?? 0);
                                            $set('nilai_total', min(100, round($pg + $totalManual, 2)));
                                            if ($totalManual > 0 && $get('status') === 'belum_dinilai') {
                                                $set('status', 'selesai_dinilai');
                                            }
                                        }),
                                ]);
                        }

                        return $items;
                    }),

                // 2b. Ringkasan Hasil Tes Kraepelin (jika tipe_ujian === kraepelin)
                Section::make(fn () => __('Ringkasan Tes Kraepelin'))
                    ->icon('heroicon-o-squares-2x2')
                    ->visible($isKraepelin)
                    ->columnSpan(['default' => 12, 'lg' => 7])
                    ->schema([
                        Placeholder::make('kraepelin_detail_card')
                            ->hiddenLabel()
                            ->content(function (?HasilUjian $record): HtmlString {
                                $summary = is_array($record?->kraepelin_summary) ? $record->kraepelin_summary : null;
                                if (! $summary) {
                                    return new HtmlString('<p class="text-xs text-slate-500 italic">'.e(__('Rekap detail Kraepelin belum tersedia (tersimpan sebelum pembaruan).')).'</p>');
                                }

                                $dijawab = (int) ($summary['total_dijawab'] ?? 0);
                                $benar = (int) ($summary['total_benar'] ?? 0);
                                $salah = (int) ($summary['total_salah'] ?? 0);
                                $akurasi = number_format((float) ($summary['akurasi'] ?? 0), 2);
                                $avgCol = number_format((float) ($summary['rata_rata_per_kolom'] ?? 0), 1);

                                $html = '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:10px;margin-bottom:14px;">';
                                $cards = [
                                    [__('Total Dijawab'), (string) $dijawab, '#0f172a', '#f8fafc'],
                                    [__('Jawaban Benar'), (string) $benar, '#15803d', '#f0fdf4'],
                                    [__('Jawaban Salah'), (string) $salah, '#b91c1c', '#fef2f2'],
                                    [__('Akurasi'), $akurasi.'%', '#1d4ed8', '#eff6ff'],
                                    [__('Rata-rata / Kolom'), $avgCol, '#475569', '#f8fafc'],
                                ];
                                foreach ($cards as [$lbl, $val, $fg, $bg]) {
                                    $html .= '<div style="padding:10px 12px;border-radius:10px;border:1px solid #e2e8f0;background:'.$bg.';">'
                                        .'<div style="font-size:11px;color:#64748b;font-weight:600;">'.e($lbl).'</div>'
                                        .'<div style="font-size:18px;font-weight:700;color:'.$fg.';margin-top:2px;">'.e($val).'</div>'
                                        .'</div>';
                                }
                                $html .= '</div>';

                                $perKolom = is_array($summary['per_kolom'] ?? null) ? $summary['per_kolom'] : [];
                                if ($perKolom !== []) {
                                    $html .= '<div style="max-height:240px;overflow:auto;border:1px solid #e2e8f0;border-radius:10px;">'
                                        .'<table style="width:100%;border-collapse:collapse;font-size:12px;text-align:left;">'
                                        .'<thead><tr style="background:#f8fafc;border-bottom:1px solid #e2e8f0;">'
                                        .'<th style="padding:7px 10px;">'.e(__('Kolom')).'</th>'
                                        .'<th style="padding:7px 10px;">'.e(__('Dijawab')).'</th>'
                                        .'<th style="padding:7px 10px;">'.e(__('Benar')).'</th>'
                                        .'<th style="padding:7px 10px;">'.e(__('Salah')).'</th>'
                                        .'</tr></thead><tbody>';
                                    foreach ($perKolom as $row) {
                                        $k = (int) ($row['kolom'] ?? 0);
                                        $d = (int) ($row['dijawab'] ?? 0);
                                        $b = (int) ($row['benar'] ?? 0);
                                        $s = (int) ($row['salah'] ?? 0);
                                        $html .= '<tr style="border-bottom:1px solid #f1f5f9;">'
                                            .'<td style="padding:6px 10px;font-weight:600;">#'.$k.'</td>'
                                            .'<td style="padding:6px 10px;">'.$d.'</td>'
                                            .'<td style="padding:6px 10px;color:#15803d;font-weight:600;">'.$b.'</td>'
                                            .'<td style="padding:6px 10px;color:#b91c1c;">'.$s.'</td>'
                                            .'</tr>';
                                    }
                                    $html .= '</tbody></table></div>';
                                }

                                return new HtmlString($html);
                            }),
                    ]),

                // 3. Panel Penilaian & Rekapitulasi Skor (Right / 5 cols atau Full Width jika tidak ada uraian)
                Section::make(fn () => __('Panel Penilaian'))
                    ->icon('heroicon-o-calculator')
                    ->columnSpan(fn (?HasilUjian $record): array => ($hasUraian($record) || $isKraepelin($record))
                        ? ['default' => 12, 'lg' => 5]
                        : ['default' => 12, 'lg' => 12]
                    )
                    ->columns(fn (?HasilUjian $record): int => ($hasUraian($record) || $isKraepelin($record)) ? 1 : 3)
                    ->schema([
                        Placeholder::make('skor_preview_card')
                            ->hiddenLabel()
                            ->content(function ($get, ?HasilUjian $record): HtmlString {
                                if ($record?->ujian?->tipe_ujian === 'kraepelin') {
                                    $total = min(100, round((float) ($get('nilai_total') ?? $record->nilai_total ?? 0), 2));
                                } else {
                                    $pg = (float) ($get('nilai_pilihan_ganda') ?? 0);
                                    $manual = (float) ($get('nilai_manual') ?? 0);
                                    $total = min(100, round($pg + $manual, 2));
                                }
                                $passingGrade = (float) ($record?->ujian?->passing_grade ?? 70);
                                $isLulus = $total >= $passingGrade;
                                $status = $get('status') ?? 'belum_dinilai';

                                $statusBadge = match ($status) {
                                    'selesai_dinilai' => $isLulus
                                        ? '<span style="display: inline-block; font-size: 11px; font-weight: 700; padding: 2px 10px; border-radius: 9999px; background-color: #dcfce7; color: #15803d; border: 1px solid #86efac;">' . __('Lulus') . '</span>'
                                        : '<span style="display: inline-block; font-size: 11px; font-weight: 700; padding: 2px 10px; border-radius: 9999px; background-color: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5;">' . __('Tidak Lulus') . '</span>',
                                    'belum_dinilai' => '<span style="display: inline-block; font-size: 11px; font-weight: 700; padding: 2px 10px; border-radius: 9999px; background-color: #fef3c7; color: #b45309; border: 1px solid #fde68a;">' . __('Perlu Dinilai') . '</span>',
                                    default => '<span style="display: inline-block; font-size: 11px; font-weight: 700; padding: 2px 10px; border-radius: 9999px; background-color: #f1f5f9; color: #475569; border: 1px solid #cbd5e1;">' . __('Sedang Berlangsung') . '</span>',
                                };

                                $scoreColor = $status === 'selesai_dinilai'
                                    ? ($isLulus ? '#16a34a' : '#dc2626')
                                    : '#2563eb';

                                return new HtmlString('
                                    <div class="nilai-akhir-card bg-slate-50 dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-xl p-4 text-center mb-1.5 shadow-sm">
                                        <div class="nilai-akhir-label text-slate-500 dark:text-zinc-400 text-[11px] font-bold uppercase tracking-wider mb-1">
                                            ' . __('Nilai Akhir') . '
                                        </div>
                                        <div class="nilai-akhir-score" style="color: ' . $scoreColor . ';">
                                            ' . number_format($total, 1) . '
                                        </div>
                                        <div class="nilai-akhir-status">
                                            ' . $statusBadge . '
                                        </div>
                                        <div class="nilai-akhir-passing text-xs text-slate-500 dark:text-zinc-400">
                                            ' . __('Passing Grade:') . ' <strong class="text-slate-700 dark:text-zinc-200">' . $passingGrade . ' ' . __('Poin') . '</strong>
                                        </div>
                                    </div>
                                ');
                            })
                            ->columnSpanFull(),

                        TextInput::make('nilai_pilihan_ganda')
                            ->label(fn () => __('Nilai Otomatis (PG & BS)'))
                            ->visible(fn (?HasilUjian $record): bool => ! $isKraepelin($record))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(0.0)
                            ->suffix(fn () => __('Poin'))
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($set, $get) {
                                $pg = (float) ($get('nilai_pilihan_ganda') ?? 0);
                                $manual = (float) ($get('nilai_manual') ?? 0);
                                $set('nilai_total', min(100, round($pg + $manual, 2)));
                            }),

                        TextInput::make('nilai_manual')
                            ->label(fn () => __('Total Nilai Uraian'))
                            ->visible(fn (?HasilUjian $record): bool => ! $isKraepelin($record))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(function (?HasilUjian $record): float {
                                if (! $record) return 100.0;
                                $soalUjian = SoalUjian::where('ujian_id', $record->ujian_id)->get()->keyBy('soal_id');
                                $totalBobotUr = (float) $record->jawaban->where('tipe', 'ur')->sum(fn ($j) => (float) ($soalUjian[$j->soal_id]->bobot ?? 0));
                                return $totalBobotUr > 0 ? $totalBobotUr : 100.0;
                            })
                            ->suffix(fn () => __('Poin'))
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, $set, $get, ?HasilUjian $record) {
                                $val = (float) ($state ?? 0);
                                if ($record) {
                                    $soalUjian = SoalUjian::where('ujian_id', $record->ujian_id)->get()->keyBy('soal_id');
                                    $totalBobotUr = (float) $record->jawaban->where('tipe', 'ur')->sum(fn ($j) => (float) ($soalUjian[$j->soal_id]->bobot ?? 0));
                                    if ($totalBobotUr > 0 && $val > $totalBobotUr) {
                                        \Filament\Notifications\Notification::make()
                                            ->title(__('Total Nilai Uraian Melebihi Maksimal!'))
                                            ->body(__('Maksimal alokasi nilai uraian adalah :bobot poin. Nilai disesuaikan ke batas maksimal :bobot poin.', ['bobot' => $totalBobotUr]))
                                            ->warning()
                                            ->send();

                                        $val = $totalBobotUr;
                                        $set('nilai_manual', $val);
                                    }
                                }

                                $pg = (float) ($get('nilai_pilihan_ganda') ?? 0);
                                $set('nilai_total', min(100, round($pg + $val, 2)));
                                if ($val > 0 && $get('status') === 'belum_dinilai') {
                                    $set('status', 'selesai_dinilai');
                                }
                            })
                            ->required(fn (?HasilUjian $record): bool => ! $isKraepelin($record)),

                        TextInput::make('nilai_total')
                            ->label(fn (?HasilUjian $record): string => $isKraepelin($record)
                                ? __('Skor Akurasi Kraepelin (%)')
                                : __('Nilai Akhir'))
                            ->numeric()
                            ->live(onBlur: true)
                            ->minValue(0)
                            ->maxValue(100)
                            ->default(0.0)
                            ->suffix(fn () => __('Poin'))
                            ->required(),

                        Select::make('status')
                            ->label(fn () => __('Status Penilaian'))
                            ->options([
                                'berlangsung' => __('Sedang Berlangsung'),
                                'belum_dinilai' => __('Menunggu Penilaian Manual'),
                                'selesai_dinilai' => __('Selesai Dinilai'),
                            ])
                            ->native(false)
                            ->default('selesai_dinilai')
                            ->required()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
