<?php

namespace App\Http\Controllers;

use App\Models\HasilUjian;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class HasilUjianPdfController extends Controller
{
    /**
     * Get Base64 Data URI for Donlim Logo SVG.
     */
    protected function getLogoBase64(): string
    {
        $logoPath = public_path('assets/images/logo/donlim.svg');
        if (file_exists($logoPath)) {
            return 'data:image/svg+xml;base64,' . base64_encode(file_get_contents($logoPath));
        }
        return '';
    }

    /**
     * Download Individual CBT Exam Result PDF.
     */
    public function downloadSingle(HasilUjian $hasilUjian)
    {
        // Check authorization: Admin (web) or the participant employee (karyawan)
        if (!auth('web')->check() && (!auth('karyawan')->check() || auth('karyawan')->id() !== $hasilUjian->karyawan_id)) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $hasilUjian->loadMissing([
            'karyawan.user',
            'karyawan.departemen',
            'ujian',
            'jawaban.soal',
            'penilai.user',
        ]);

        $logoBase64 = $this->getLogoBase64();

        $pdf = Pdf::loadView('pdf.hasil-ujian', [
            'hasil' => $hasilUjian,
            'logoBase64' => $logoBase64,
        ])->setPaper('a4', 'portrait');

        $namaPeserta = Str::slug($hasilUjian->karyawan?->user?->name ?? 'peserta');
        $namaUjian = Str::slug($hasilUjian->ujian?->nama_ujian ?? 'cbt');
        $nik = $hasilUjian->karyawan?->nik ?? '000';
        $filename = "Hasil-Ujian-{$nik}-{$namaPeserta}-{$namaUjian}.pdf";

        return $pdf->download($filename);
    }

    /**
     * Download Summary / Rekapitulasi CBT Exam Results PDF.
     */
    public function downloadRekap(Request $request)
    {
        if (!auth('web')->check()) {
            abort(403, 'Akses hanya untuk Administrator.');
        }

        $query = HasilUjian::with([
            'karyawan.user',
            'karyawan.departemen',
            'ujian',
        ])->orderBy('waktu_selesai', 'desc');

        if ($request->filled('ids')) {
            $ids = array_filter(explode(',', (string) $request->query('ids')));
            if (!empty($ids)) {
                $query->whereIn('id', $ids);
            }
        }

        $records = $query->get();
        $logoBase64 = $this->getLogoBase64();

        $pdf = Pdf::loadView('pdf.rekap-hasil-ujian', [
            'records' => $records,
            'logoBase64' => $logoBase64,
            'filtered' => $request->filled('ids'),
        ])->setPaper('a4', 'landscape');

        $dateStr = now()->format('Ymd-His');
        return $pdf->download("Rekap-Hasil-Ujian-CBT-{$dateStr}.pdf");
    }
}
