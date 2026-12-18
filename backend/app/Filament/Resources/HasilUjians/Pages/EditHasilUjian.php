<?php

namespace App\Filament\Resources\HasilUjians\Pages;

use App\Filament\Resources\HasilUjians\HasilUjianResource;
use App\Models\SoalUjian;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditHasilUjian extends EditRecord
{
    protected static string $resource = HasilUjianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('downloadPdf')
                ->label(fn () => __('Download PDF'))
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->url(fn (): string => route('admin.hasil-ujians.pdf', $this->record))
                ->openUrlInNewTab(),
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($this->record) {
            if ($this->record->ujian?->tipe_ujian === 'kraepelin') {
                return $data;
            }

            $bobotMap = SoalUjian::where('ujian_id', $this->record->ujian_id)->pluck('bobot', 'soal_id');
            $totalBobotUjian = (float) $bobotMap->sum();

            // Isi nilai skor masing-masing butir soal uraian
            $totalManualDariButir = 0;
            $hasUraian = false;
            foreach ($this->record->jawaban->where('tipe', 'ur') as $j) {
                $hasUraian = true;
                $skor = (float) ($j->skor ?? 0);
                $data["skor_jawaban_{$j->id}"] = $skor;
                $totalManualDariButir += $skor;
            }

            // Pastikan nilai_pilihan_ganda (skor otomatis PG & BS) terisi akurat
            if ((float) ($data['nilai_pilihan_ganda'] ?? 0) == 0) {
                $mentahAuto = 0;
                $hasAuto = false;

                foreach ($this->record->jawaban as $j) {
                    $bobotSoal = (float) ($bobotMap[$j->soal_id] ?? 10);
                    if ($j->tipe === 'pg') {
                        $hasAuto = true;
                        $benar = $j->jawaban_index !== null && $j->soal && $j->jawaban_index === $j->soal->jawaban_index;
                        if ($benar) {
                            $mentahAuto += $bobotSoal;
                        }
                    } elseif ($j->tipe === 'pg_kompleks') {
                        $hasAuto = true;
                        $kunciArray = json_decode($j->soal?->kunci ?? '[]', true) ?: [];
                        sort($kunciArray);
                        $jawabanPeserta = json_decode($j->jawaban_teks ?? '[]', true) ?: [];
                        sort($jawabanPeserta);
                        $benar = !empty($kunciArray) && $kunciArray === $jawabanPeserta;
                        if ($benar) {
                            $mentahAuto += $bobotSoal;
                        }
                    } elseif ($j->tipe === 'bs') {
                        $hasAuto = true;
                        $jawabanPeserta = trim(strtolower((string) $j->jawaban_teks));
                        $kunci = trim(strtolower((string) ($j->soal?->jawaban_singkat ?? '')));
                        $benar = filled($jawabanPeserta) && filled($kunci) && $jawabanPeserta === $kunci;
                        if ($benar) {
                            $mentahAuto += $bobotSoal;
                        }
                    }
                }

                if ($hasAuto && $mentahAuto > 0) {
                    $maksimalMentah = $totalBobotUjian > 0 ? $totalBobotUjian : ($this->record->jawaban->count() * 10);
                    $nilaiAuto = $maksimalMentah > 0 ? round(($mentahAuto / $maksimalMentah) * 100, 2) : 0;
                    $data['nilai_pilihan_ganda'] = $nilaiAuto;
                }
            }

            if ($hasUraian && (float) ($data['nilai_manual'] ?? 0) == 0 && $totalManualDariButir > 0) {
                $data['nilai_manual'] = $totalManualDariButir;
            }

            $pg = (float) ($data['nilai_pilihan_ganda'] ?? 0);
            $manual = (float) ($data['nilai_manual'] ?? 0);
            $data['nilai_total'] = min(100, round($pg + $manual, 2));
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if ($this->record?->ujian?->tipe_ujian === 'kraepelin') {
            $data['nilai_pilihan_ganda'] = 0;
            $data['nilai_manual'] = 0;
            $data['nilai_total'] = min(100, round((float) ($data['nilai_total'] ?? $this->record->nilai_total ?? 0), 2));

            if (($data['status'] ?? '') === 'selesai_dinilai') {
                $data['dinilai_pada'] = now();
                $data['dinilai_oleh'] = auth()->id();
            }

            return $data;
        }

        // Simpan nilai skor masing-masing butir soal uraian ke tabel jawaban_pesertas
        $totalManual = 0;
        $adaInputButir = false;

        if ($this->record) {
            $soalUjian = SoalUjian::where('ujian_id', $this->record->ujian_id)->get()->keyBy('soal_id');
            foreach ($this->record->jawaban->where('tipe', 'ur') as $j) {
                if (isset($data["skor_jawaban_{$j->id}"])) {
                    $adaInputButir = true;
                    $bobot = (float) ($soalUjian[$j->soal_id]->bobot ?? 0);
                    $skor = (float) $data["skor_jawaban_{$j->id}"];
                    if ($bobot > 0 && $skor > $bobot) {
                        $skor = $bobot;
                    }
                    $j->update(['skor' => $skor]);
                    $totalManual += $skor;
                    unset($data["skor_jawaban_{$j->id}"]);
                }
            }
        }

        if ($totalManual > 0) {
            $data['nilai_manual'] = $totalManual;
        } elseif (isset($data['nilai_manual'])) {
            $data['nilai_manual'] = (float) $data['nilai_manual'];
        }

        $pg = (float) ($data['nilai_pilihan_ganda'] ?? 0);
        $manual = (float) ($data['nilai_manual'] ?? 0);
        $data['nilai_total'] = min(100, round($pg + $manual, 2));

        if (($data['status'] ?? '') === 'selesai_dinilai' || $manual > 0) {
            $data['status'] = 'selesai_dinilai';
            $data['dinilai_pada'] = now();
            $data['dinilai_oleh'] = auth()->id();
        }

        return $data;
    }
}
