<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\CertificateTemplate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class CertificateGeneratorService
{
    /**
     * Generate PDF sertifikat untuk 1 record Certificate, simpan ke storage/app/public/certificates,
     * dan perbarui file_path + certificate_template_id.
     */
    public function generateAndSave(Certificate $certificate, CertificateTemplate $template): string
    {
        $certificate->loadMissing('karyawan.user');

        $pdfBinary = $this->renderPdfBinary($certificate, $template);

        $safeType = Str::slug((string) $certificate->certification_type) ?: 'sertifikat';
        $safeNik = Str::slug((string) ($certificate->karyawan?->nik ?? $certificate->id));
        $filename = "certificates/generated-{$safeNik}-{$safeType}-".now('Asia/Jakarta')->format('YmdHis').'-'.Str::random(4).'.pdf';

        Storage::disk('public')->put($filename, $pdfBinary);

        $certificate->update([
            'certificate_template_id' => $template->id,
            'file_path' => $filename,
        ]);

        return $filename;
    }

    /**
     * Generate massal untuk banyak sertifikat dan kemas menjadi file ZIP sementara siap unduh.
     *
     * @param  Collection<int, Certificate>  $certificates
     */
    public function generateBulkZip(Collection $certificates, CertificateTemplate $template): string
    {
        $tmpDir = storage_path('app/private/tmp');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0775, true);
        }

        $zipPath = $tmpDir.'/sertifikat-batch-'.now('Asia/Jakarta')->format('YmdHis').'-'.Str::random(5).'.zip';
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        foreach ($certificates as $cert) {
            $storedPath = $this->generateAndSave($cert, $template);
            $content = Storage::disk('public')->get($storedPath);
            $safeName = Str::slug(($cert->karyawan?->user?->name ?? 'karyawan').'-'.$cert->certification_type);
            $zip->addFromString("{$cert->id}-{$safeName}.pdf", $content);
        }

        $zip->close();

        return $zipPath;
    }

    public function renderPdfBinary(Certificate $certificate, CertificateTemplate $template): string
    {
        $values = $this->resolveFieldValues($certificate);
        $fields = is_array($template->layout_config) && $template->layout_config !== []
            ? $template->layout_config
            : CertificateTemplate::defaultLayout();

        $backgroundDataUri = $this->resolveBackgroundDataUri($template->background_path);
        $orientation = $template->orientation === 'portrait' ? 'portrait' : 'landscape';

        return Pdf::loadView('pdf.certificate-generated', [
            'certificate' => $certificate,
            'template' => $template,
            'fields' => $fields,
            'values' => $values,
            'backgroundDataUri' => $backgroundDataUri,
            'orientation' => $orientation,
        ])
            ->setPaper('a4', $orientation)
            ->output();
    }

    /**
     * @return array<string, string>
     */
    public function resolveFieldValues(Certificate $certificate): array
    {
        $certificate->loadMissing('karyawan.user');

        return [
            'nama' => (string) ($certificate->karyawan?->user?->name ?? '-'),
            'nik' => $certificate->karyawan?->nik ? 'NIK: '.$certificate->karyawan->nik : '-',
            'jenis_sertifikasi' => (string) ($certificate->certification_type ?? '-'),
            'nomor_sertifikat' => filled($certificate->certificate_number)
                ? 'No. '.$certificate->certificate_number
                : '-',
            'penerbit' => (string) ($certificate->issuer ?: 'PT Donlim Technology Indonesia'),
            'tanggal_terbit' => $certificate->issued_at
                ? $certificate->issued_at->translatedFormat('d F Y')
                : now('Asia/Jakarta')->translatedFormat('d F Y'),
            'tanggal_kedaluwarsa' => $certificate->expires_at
                ? 'Berlaku s/d '.$certificate->expires_at->translatedFormat('d M Y')
                : 'Berlaku Selamanya',
        ];
    }

    private function resolveBackgroundDataUri(?string $path): ?string
    {
        if (blank($path) || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $raw = Storage::disk('public')->get($path);
        $mime = Storage::disk('public')->mimeType($path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode($raw);
    }
}
