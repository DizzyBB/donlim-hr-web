<?php

namespace App\Livewire\Karyawan;

use App\Models\HasilUjian;
use App\Models\JawabanPeserta;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class PengerjaanUjian extends Component
{
    public HasilUjian $hasilUjian;
    public int $currentIndex = 0;
    public int $sisaDetik = 0;
    public array $soalList = [];
    public bool $modalSelesaiOpen = false;
    public string $teksUraian = '';

    protected const POIN_MENTAH = ['pg' => 5, 'bs' => 10, 'ur' => 20];

    public function mount(HasilUjian $hasilUjian)
    {
        // Pastikan hasil ujian milik karyawan yang sedang login
        abort_unless((int) $hasilUjian->karyawan_id === (int) auth('karyawan')->id(), 403);

        if ($hasilUjian->status !== 'berlangsung') {
            return redirect()->route('karyawan.ujian.hasil', $hasilUjian);
        }

        if ($hasilUjian->sisaDetik() <= 0) {
            $this->finalisasi($hasilUjian);
            return redirect()->route('karyawan.ujian.hasil', $hasilUjian)
                ->with('info', 'Waktu pengerjaan sudah habis, jawabanmu otomatis dikumpulkan.');
        }

        $this->hasilUjian = $hasilUjian;
        $this->sisaDetik = max(0, $hasilUjian->sisaDetik());

        $this->muatDaftarSoal();
    }

    public function muatDaftarSoal()
    {
        // Otomatis generate butir jawaban jika belum terinisialisasi
        if ($this->hasilUjian->status === 'berlangsung' && ! $this->hasilUjian->jawaban()->exists()) {
            $this->hasilUjian->generateJawabanPeserta();
        }

        $this->hasilUjian->load([
            'ujian',
            'karyawan.user',
            'jawaban' => fn ($q) => $q->orderBy('urutan'),
            'jawaban.soal',
        ]);

        $bobotMap = \App\Models\SoalUjian::where('ujian_id', $this->hasilUjian->ujian_id)
            ->pluck('bobot', 'soal_id');

        $this->soalList = $this->hasilUjian->jawaban->map(function (JawabanPeserta $j, $i) use ($bobotMap) {
            $bobot = (float) ($bobotMap[$j->soal_id] ?? 10);

            $item = [
                'jawaban_id' => $j->id,
                'urutan' => $j->urutan,
                'tipe' => $j->tipe,
                'bobot' => $bobot,
                'pertanyaan' => $j->soal->pertanyaan,
                'jawaban_index' => $j->jawaban_index,
                'jawaban_teks' => $j->jawaban_teks,
                'terjawab' => ($j->tipe === 'pg' && $j->jawaban_index !== null)
                    || ($j->tipe === 'pg_kompleks' && !empty(json_decode($j->jawaban_teks ?? '[]', true)))
                    || (in_array($j->tipe, ['bs', 'ur']) && filled($j->jawaban_teks)),
            ];

            if (in_array($j->tipe, ['pg', 'pg_kompleks'])) {
                $opsi = $j->soal->opsi ?? [];
                $urutanOpsi = $j->urutan_opsi ?? array_keys($opsi);
                $item['opsi'] = collect($urutanOpsi)->map(function ($idx, $pos) use ($opsi) {
                    return [
                        'index' => $idx,
                        'huruf' => chr(65 + $pos),
                        'teks' => $opsi[$idx] ?? '',
                    ];
                })->toArray();
            }

            return $item;
        })->toArray();

        $this->syncTeksUraianAktif();
    }

    public function pilihOpsi(int $jawabanId, int $optionIndex)
    {
        if ($this->hasilUjian->status !== 'berlangsung') {
            return;
        }

        JawabanPeserta::where('id', $jawabanId)
            ->where('hasil_ujian_id', $this->hasilUjian->id)
            ->update([
                'jawaban_index' => $optionIndex,
            ]);

        // Perbarui state lokal
        foreach ($this->soalList as &$soal) {
            if ($soal['jawaban_id'] === $jawabanId) {
                $soal['jawaban_index'] = $optionIndex;
                $soal['terjawab'] = true;
                break;
            }
        }
    }

    public function pilihOpsiGanda(int $jawabanId, int $optionIndex)
    {
        if ($this->hasilUjian->status !== 'berlangsung') {
            return;
        }

        $jawaban = JawabanPeserta::where('id', $jawabanId)
            ->where('hasil_ujian_id', $this->hasilUjian->id)
            ->first();

        if (! $jawaban) {
            return;
        }

        $current = json_decode($jawaban->jawaban_teks ?? '[]', true) ?: [];
        if (in_array($optionIndex, $current)) {
            $current = array_values(array_diff($current, [$optionIndex]));
        } else {
            $current[] = $optionIndex;
            sort($current);
        }

        $jawaban->update([
            'jawaban_teks' => json_encode($current),
        ]);

        foreach ($this->soalList as &$soal) {
            if ($soal['jawaban_id'] === $jawabanId) {
                $soal['jawaban_teks'] = json_encode($current);
                $soal['terjawab'] = ! empty($current);
                break;
            }
        }
    }

    public function pilihBenarSalah(int $jawabanId, string $pilihan)
    {
        if ($this->hasilUjian->status !== 'berlangsung') {
            return;
        }

        $pilihan = strtolower($pilihan);
        if (! in_array($pilihan, ['benar', 'salah'])) {
            return;
        }

        JawabanPeserta::where('id', $jawabanId)
            ->where('hasil_ujian_id', $this->hasilUjian->id)
            ->update([
                'jawaban_teks' => $pilihan,
            ]);

        foreach ($this->soalList as &$soal) {
            if ($soal['jawaban_id'] === $jawabanId) {
                $soal['jawaban_teks'] = $pilihan;
                $soal['terjawab'] = true;
                break;
            }
        }
    }

    public function simpanUraianAktif(): void
    {
        if ($this->hasilUjian->status !== 'berlangsung') {
            return;
        }

        $currentSoal = $this->soalList[$this->currentIndex] ?? null;
        if (! $currentSoal || $currentSoal['tipe'] !== 'ur') {
            return;
        }

        $teks = trim($this->teksUraian);
        $jawabanId = (int) $currentSoal['jawaban_id'];

        JawabanPeserta::where('id', $jawabanId)
            ->where('hasil_ujian_id', $this->hasilUjian->id)
            ->update([
                'jawaban_teks' => $teks === '' ? null : $teks,
            ]);

        $this->soalList[$this->currentIndex]['jawaban_teks'] = $teks;
        $this->soalList[$this->currentIndex]['terjawab'] = $teks !== '';
    }

    public function syncTeksUraianAktif(): void
    {
        $soal = $this->soalList[$this->currentIndex] ?? null;
        if ($soal && $soal['tipe'] === 'ur') {
            $this->teksUraian = (string) ($soal['jawaban_teks'] ?? '');
        } else {
            $this->teksUraian = '';
        }
    }

    public function updatedTeksUraian($value): void
    {
        $this->simpanUraianAktif();
    }

    public function simpanUraian(int $jawabanId, string $teks)
    {
        if ($this->hasilUjian->status !== 'berlangsung') {
            return;
        }

        $teks = trim($teks);

        JawabanPeserta::where('id', $jawabanId)
            ->where('hasil_ujian_id', $this->hasilUjian->id)
            ->update([
                'jawaban_teks' => $teks === '' ? null : $teks,
            ]);

        foreach ($this->soalList as $idx => &$soal) {
            if ($soal['jawaban_id'] === $jawabanId) {
                $soal['jawaban_teks'] = $teks;
                $soal['terjawab'] = $teks !== '';
                if ($idx === $this->currentIndex) {
                    $this->teksUraian = $teks;
                }
                break;
            }
        }
    }

    public function lompatSoal(int $index)
    {
        if (isset($this->soalList[$index])) {
            $this->simpanUraianAktif();
            $this->currentIndex = $index;
            $this->syncTeksUraianAktif();
        }
    }

    public function pindahSoal(int $index)
    {
        $this->lompatSoal($index);
    }

    public function keSoal(int $index)
    {
        $this->lompatSoal($index);
    }

    public function nextSoal()
    {
        if ($this->currentIndex < count($this->soalList) - 1) {
            $this->simpanUraianAktif();
            $this->currentIndex++;
            $this->syncTeksUraianAktif();
        }
    }

    public function prevSoal()
    {
        if ($this->currentIndex > 0) {
            $this->simpanUraianAktif();
            $this->currentIndex--;
            $this->syncTeksUraianAktif();
        }
    }

    public function bukaModalSelesai()
    {
        $this->simpanUraianAktif();
        $this->modalSelesaiOpen = true;
    }

    public function tutupModalSelesai()
    {
        $this->modalSelesaiOpen = false;
    }

    public function selesaikanUjian()
    {
        $this->finalisasi($this->hasilUjian);

        return redirect()->route('karyawan.ujian.hasil', $this->hasilUjian);
    }

    public function waktuHabis()
    {
        $this->finalisasi($this->hasilUjian);

        return redirect()->route('karyawan.ujian.hasil', $this->hasilUjian)
            ->with('info', 'Waktu ujian telah berakhir. Jawaban Anda berhasil dikumpulkan secara otomatis.');
    }

    protected function finalisasi(HasilUjian $hasilUjian): void
    {
        DB::transaction(function () use ($hasilUjian) {
            $hasil = HasilUjian::with(['ujian', 'jawaban.soal'])
                ->lockForUpdate()
                ->find($hasilUjian->id);

            if (! $hasil || $hasil->status !== 'berlangsung') {
                return;
            }

            $bobotMap = \App\Models\SoalUjian::where('ujian_id', $hasil->ujian_id)
                ->pluck('bobot', 'soal_id');
            $totalBobotUjian = (float) $bobotMap->sum();

            $mentahPG = 0;
            $adaYangPerluDinilai = false;

            foreach ($hasil->jawaban as $j) {
                $bobotSoal = (float) ($bobotMap[$j->soal_id] ?? 10);

                if ($j->tipe === 'pg') {
                    $benar = $j->jawaban_index !== null
                        && $j->soal
                        && $j->jawaban_index === $j->soal->jawaban_index;
                    $skor = $benar ? $bobotSoal : 0;
                    $mentahPG += $skor;

                    $j->update(['benar' => $benar, 'skor' => $skor]);
                } elseif ($j->tipe === 'pg_kompleks') {
                    $kunciArray = json_decode($j->soal?->kunci ?? '[]', true) ?: [];
                    sort($kunciArray);
                    $jawabanPeserta = json_decode($j->jawaban_teks ?? '[]', true) ?: [];
                    sort($jawabanPeserta);
                    $benar = !empty($kunciArray) && $kunciArray === $jawabanPeserta;
                    $skor = $benar ? $bobotSoal : 0;
                    $mentahPG += $skor;

                    $j->update(['benar' => $benar, 'skor' => $skor]);
                } elseif ($j->tipe === 'bs') {
                    // Soal Benar / Salah / Jawaban Singkat dinilai otomatis berdasarkan jawaban_singkat
                    $jawabanPeserta = trim(strtolower((string) $j->jawaban_teks));
                    $kunci = trim(strtolower((string) ($j->soal?->jawaban_singkat ?? '')));
                    $benar = filled($jawabanPeserta) && filled($kunci) && $jawabanPeserta === $kunci;
                    $skor = $benar ? $bobotSoal : 0;
                    $mentahPG += $skor;

                    $j->update(['benar' => $benar, 'skor' => $skor]);
                } elseif ($j->tipe === 'ur') {
                    if (blank($j->jawaban_teks)) {
                        $j->update(['benar' => false, 'skor' => 0]);
                    } else {
                        $adaYangPerluDinilai = true;
                    }
                }
            }

            $update = [
                'waktu_selesai' => now()->min($hasil->batasWaktu()),
            ];

            $maksimalMentah = $totalBobotUjian > 0 ? $totalBobotUjian : $hasil->jawaban->count() * 10;
            $nilaiPG = $maksimalMentah > 0 ? round(($mentahPG / $maksimalMentah) * 100, 2) : 0;

            if ($adaYangPerluDinilai) {
                $update += [
                    'status' => 'belum_dinilai',
                    'nilai_pilihan_ganda' => $nilaiPG,
                    'nilai_manual' => 0,
                    'nilai_total' => $nilaiPG,
                ];
            } else {
                $update += [
                    'status' => 'selesai_dinilai',
                    'nilai_pilihan_ganda' => $nilaiPG,
                    'nilai_manual' => 0,
                    'nilai_total' => $nilaiPG,
                    'dinilai_pada' => now(),
                ];
            }

            $hasil->update($update);
        });
    }

    public function render()
    {
        $soalAktif = $this->soalList[$this->currentIndex] ?? null;
        $totalSoal = count($this->soalList);
        $totalTerjawab = collect($this->soalList)->where('terjawab', true)->count();
        $totalBelum = $totalSoal - $totalTerjawab;

        return view('livewire.karyawan.pengerjaan-ujian', [
            'soalAktif' => $soalAktif,
            'totalSoal' => $totalSoal,
            'totalTerjawab' => $totalTerjawab,
            'totalBelum' => $totalBelum,
        ]);
    }
}
