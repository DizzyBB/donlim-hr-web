<?php

namespace App\Livewire\Karyawan;

use App\Models\HasilUjian;
use App\Models\TrainingRequest;
use App\Models\Ujian;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $karyawan = Auth::guard('karyawan')->user();
        if ($karyawan) {
            $karyawan->loadMissing(['user', 'departemen']);
        }
        $sekarang = now()->format('H:i:s');

        // 1. Ujian Sedang Berlangsung
        $sedangBerlangsung = HasilUjian::with('ujian')
            ->where('karyawan_id', $karyawan->id)
            ->where('status', 'berlangsung')
            ->get()
            ->filter(fn (HasilUjian $h) => $h->sisaDetik() > 0);

        // 2. Ujian yang Tersedia
        $tersedia = Ujian::query()
            ->withCount('soal')
            ->has('soal')
            ->forKaryawan($karyawan)
            ->whereDoesntHave('hasilUjian', fn ($q) => $q->where('karyawan_id', $karyawan->id))
            ->latest()
            ->take(4)
            ->get();

        // 3. Riwayat Ujian Selesai
        $riwayatUjian = HasilUjian::with('ujian')
            ->where('karyawan_id', $karyawan->id)
            ->where('status', '!=', 'berlangsung')
            ->latest('waktu_selesai')
            ->take(5)
            ->get();

        // 4. Riwayat Training Terakhir
        $riwayatTraining = TrainingRequest::with('room')
            ->where('karyawan_id', $karyawan->id)
            ->latest()
            ->take(5)
            ->get();

        // 5. Statistik Ringkasan
        $totalTersedia = Ujian::query()
            ->has('soal')
            ->forKaryawan($karyawan)
            ->whereDoesntHave('hasilUjian', fn ($q) => $q->where('karyawan_id', $karyawan->id))
            ->count();

        $totalSelesai = HasilUjian::where('karyawan_id', $karyawan->id)
            ->where('status', '!=', 'berlangsung')
            ->count();

        $totalTraining = TrainingRequest::where('karyawan_id', $karyawan->id)->count();

        $rataRataNilai = HasilUjian::where('karyawan_id', $karyawan->id)
            ->where('status', 'selesai_dinilai')
            ->whereNotNull('nilai_total')
            ->avg('nilai_total');

        return view('livewire.karyawan.dashboard', [
            'karyawan' => $karyawan,
            'sedangBerlangsung' => $sedangBerlangsung,
            'tersedia' => $tersedia,
            'riwayatUjian' => $riwayatUjian,
            'riwayatTraining' => $riwayatTraining,
            'stats' => [
                'total_tersedia' => $totalTersedia,
                'total_berlangsung' => $sedangBerlangsung->count(),
                'total_selesai' => $totalSelesai,
                'total_training' => $totalTraining,
                'rata_nilai' => $rataRataNilai ? round((float) $rataRataNilai, 1) : 0,
            ],
        ])->layout('layouts.layouts-karyawan', [
            'title' => 'Dashboard Karyawan',
        ]);
    }
}
