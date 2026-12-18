<?php

namespace App\Livewire\Karyawan;

use App\Models\HasilUjian;
use App\Models\JawabanPeserta;
use App\Models\Ujian;
use App\Models\UjianToken;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class DaftarUjian extends Component
{
    // Token Modal State
    public bool $modalTokenOpen = false;
    public ?int $selectedUjianId = null;
    public ?Ujian $selectedUjian = null;
    public string $tokenInput = '';
    public ?string $tokenError = null;

    public function mount(): void
    {
        if (request()->has('ujian_id')) {
            $id = (int) request('ujian_id');
            if ($id > 0 && Ujian::where('id', $id)->exists()) {
                $this->bukaModalToken($id);
            }
        }
    }

    public function render()
    {
        $karyawan = auth('karyawan')->user();

        // Otomatis finalisasi ujian yang waktunya sudah habis
        HasilUjian::with('ujian')
            ->where('karyawan_id', $karyawan->id)
            ->where('status', 'berlangsung')
            ->get()
            ->each(function (HasilUjian $h) {
                if ($h->sisaDetik() <= 0) {
                    $this->finalisasi($h);
                }
            });

        $sedangBerlangsung = HasilUjian::with('ujian')
            ->where('karyawan_id', $karyawan->id)
            ->where('status', 'berlangsung')
            ->get();

        $tersedia = Ujian::query()
            ->withCount('soal')
            ->has('soal')
            ->forKaryawan($karyawan)
            ->whereDoesntHave('hasilUjian', fn ($q) => $q->where('karyawan_id', $karyawan->id))
            ->latest()
            ->get();

        $riwayat = HasilUjian::with('ujian')
            ->where('karyawan_id', $karyawan->id)
            ->where('status', '!=', 'berlangsung')
            ->latest('waktu_selesai')
            ->limit(10)
            ->get();

        return view('livewire.karyawan.daftar-ujian', [
            'sedangBerlangsung' => $sedangBerlangsung,
            'tersedia' => $tersedia,
            'riwayat' => $riwayat,
        ]);
    }

    public function bukaModalToken(?int $ujianId = null): void
    {
        $this->tokenInput = '';
        $this->tokenError = null;
        $this->selectedUjianId = $ujianId ?: null;
        $this->selectedUjian = $ujianId ? Ujian::withCount('soal')->find($ujianId) : null;
        $this->modalTokenOpen = true;
    }

    public function tutupModalToken(): void
    {
        $this->modalTokenOpen = false;
        $this->selectedUjianId = null;
        $this->selectedUjian = null;
        $this->tokenInput = '';
        $this->tokenError = null;
    }

    public function submitToken(): mixed
    {
        $this->tokenError = null;
        $tokenClean = strtoupper(trim($this->tokenInput));

        if (empty($tokenClean)) {
            $this->tokenError = __('Kode token ujian wajib diisi.');
            return null;
        }

        $karyawan = auth('karyawan')->user();
        if (! $karyawan) {
            return redirect()->route('login');
        }

        $tokenQuery = UjianToken::with('ujian')
            ->whereRaw('UPPER(token) = ?', [$tokenClean]);

        if ($this->selectedUjianId) {
            $tokenRecord = (clone $tokenQuery)->where('ujian_id', $this->selectedUjianId)->first()
                ?? $tokenQuery->first();
        } else {
            $tokenRecord = $tokenQuery->first();
        }

        if (! $tokenRecord) {
            $this->tokenError = __('Token ujian tidak valid. Pastikan Anda memasukkan kode token yang benar dari pengawas/HRD.');
            return null;
        }

        if (! $tokenRecord->is_active) {
            $this->tokenError = __('Token ujian ini telah dinonaktifkan oleh panitia/HRD.');
            return null;
        }

        // Jika user memilih ujian tertentu, pastikan token cocok dengan ujian tersebut
        if ($this->selectedUjianId && (int) $tokenRecord->ujian_id !== (int) $this->selectedUjianId) {
            $namaUjian = $this->selectedUjian?->nama_ujian ?? __('ujian terpilih');
            $this->tokenError = __('Token ini bukan untuk :ujian. Silakan masukkan token yang sesuai.', ['ujian' => $namaUjian]);
            return null;
        }

        if ($tokenRecord->masa_berlaku_mulai && now()->lt($tokenRecord->masa_berlaku_mulai)) {
            $mulai = $tokenRecord->masa_berlaku_mulai->timezone(config('app.timezone', 'Asia/Jakarta'))->translatedFormat('d F Y, H:i');
            $this->tokenError = __('Token ujian ini baru dapat digunakan mulai tanggal :mulai WIB.', ['mulai' => $mulai]);
            return null;
        }

        if ($tokenRecord->masa_berlaku_selesai && now()->gt($tokenRecord->masa_berlaku_selesai)) {
            $this->tokenError = __('Masa berlaku token ujian ini telah berakhir (kedaluwarsa). Silakan hubungi pengawas.');
            return null;
        }

        if ($tokenRecord->kuota_penggunaan !== null && $tokenRecord->jumlah_digunakan >= $tokenRecord->kuota_penggunaan) {
            $this->tokenError = __('Batas kuota peserta untuk token ujian ini telah terpenuhi.');
            return null;
        }

        $ujian = $tokenRecord->ujian;
        if (! $ujian) {
            $this->tokenError = __('Paket ujian untuk token ini tidak ditemukan.');
            return null;
        }

        if (! $this->bolehDiikuti($ujian, $karyawan)) {
            $this->tokenError = __('Ujian ini tidak tersedia untuk Anda.');
            return null;
        }

        if ($ujian->soal()->count() === 0) {
            $this->tokenError = __('Ujian ini belum memiliki butir soal aktif. Silakan hubungi pengawas ujian.');
            return null;
        }

        $sudahAda = HasilUjian::where('ujian_id', $ujian->id)
            ->where('karyawan_id', $karyawan->id)
            ->first();

        if ($sudahAda) {
            if ($sudahAda->status === 'berlangsung') {
                $this->modalTokenOpen = false;
                return redirect()->route('karyawan.ujian.kerjakan', $sudahAda);
            }

            $this->tokenError = __('Anda sudah pernah mengerjakan dan menyelesaikan sesi ujian ini.');
            return null;
        }

        $tokenRecord->increment('jumlah_digunakan');

        try {
            $hasil = DB::transaction(function () use ($ujian, $karyawan) {
                $durasi = $ujian->durasi_menit ?? 60;
                $mulai = now();
                $selesai = $mulai->copy()->addMinutes($durasi);

                $hasil = HasilUjian::create([
                    'ujian_id' => $ujian->id,
                    'karyawan_id' => $karyawan->id,
                    'status' => 'berlangsung',
                    'waktu_mulai' => $mulai,
                    'waktu_selesai' => $selesai,
                ]);

                $daftarSoal = $ujian->soal()->orderBy('soals.id')->get();

                foreach ($daftarSoal->values() as $i => $soal) {
                    $urutanOpsi = null;
                    if (in_array($soal->tipe, ['pg', 'pg_kompleks'])) {
                        $urutanOpsi = array_keys($soal->opsi ?? []);
                    }

                    JawabanPeserta::create([
                        'hasil_ujian_id' => $hasil->id,
                        'soal_id' => $soal->id,
                        'tipe' => $soal->tipe,
                        'urutan' => $i + 1,
                        'urutan_opsi' => $urutanOpsi,
                    ]);
                }

                return $hasil;
            });
        } catch (UniqueConstraintViolationException $e) {
            $this->modalTokenOpen = false;
            return redirect()->route('karyawan.ujian.index');
        }

        $this->modalTokenOpen = false;
        return redirect()->route('karyawan.ujian.kerjakan', $hasil);
    }

    public function mulai(int $ujianId, ?string $token = null)
    {
        if ($token !== null) {
            $this->selectedUjianId = $ujianId;
            $this->tokenInput = $token;
            return $this->submitToken();
        }

        $this->bukaModalToken($ujianId);
    }

    protected function bolehDiikuti(Ujian $ujian, $karyawan): bool
    {
        return $ujian->isAccessibleBy($karyawan);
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
                } elseif ($j->tipe === 'bs') {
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
}
