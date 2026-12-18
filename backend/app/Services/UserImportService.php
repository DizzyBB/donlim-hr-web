<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory as SpreadsheetIOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserImportService
{
    /**
     * Memproses import user dari file spreadsheet (xlsx, xls, csv).
     */
    public static function import(string $filePath, string $defaultPassword = 'password123'): array
    {
        $spreadsheet = SpreadsheetIOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        $imported = 0;
        $skipped = 0;
        $errors = [];

        if (count($rows) < 2) {
            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => [__('File Excel kosong atau tidak memiliki baris data.')],
            ];
        }

        // Ambil header di baris pertama
        $headers = array_map(fn ($h) => Str::lower(trim((string) $h)), array_shift($rows));

        // Deteksi index kolom
        $colNama = self::findColumnIndex($headers, ['nama lengkap', 'nama', 'name', 'nama pengguna']);
        $colEmail = self::findColumnIndex($headers, ['email', 'alamat email', 'e-mail']);
        $colPassword = self::findColumnIndex($headers, ['kata sandi', 'password', 'sandi', 'pass']);

        if ($colNama === -1 || $colEmail === -1) {
            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => [__('Format kolom tidak valid. Pastikan terdapat kolom "Nama Lengkap" dan "Email".')],
            ];
        }

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            $nama = trim((string) ($row[$colNama] ?? ''));
            $email = Str::lower(trim((string) ($row[$colEmail] ?? '')));
            $password = $colPassword !== -1 ? trim((string) ($row[$colPassword] ?? '')) : '';

            // Jika seluruh baris kosong, lewati
            if ($nama === '' && $email === '') {
                continue;
            }

            // Validasi nama & email
            if ($nama === '' || $email === '') {
                $errors[] = __("Baris :row: Nama dan Email wajib diisi.", ['row' => $rowNumber]);
                $skipped++;
                continue;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = __("Baris :row: Format email ':email' tidak valid.", ['row' => $rowNumber, 'email' => $email]);
                $skipped++;
                continue;
            }

            // Cek duplikasi email
            if (User::where('email', $email)->exists()) {
                $errors[] = __("Baris :row: Email ':email' sudah terdaftar.", ['row' => $rowNumber, 'email' => $email]);
                $skipped++;
                continue;
            }

            // Password final
            $finalPassword = $password !== '' ? $password : $defaultPassword;

            User::create([
                'name' => $nama,
                'email' => $email,
                'password' => Hash::make($finalPassword),
            ]);

            $imported++;
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * Download template Excel resmi untuk import User.
     */
    public static function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'No',
            'Nama Lengkap',
            'Email',
            'Kata Sandi',
        ];

        $samples = [
            [1, 'Budi Santoso', 'budi.santoso@donlim.com', 'password123'],
            [2, 'Siti Rahmawati', 'siti.rahmawati@donlim.com', ''],
            [3, 'Agus Prayogo', 'agus.prayogo@donlim.com', 'Donlim2026!'],
        ];

        return response()->streamDownload(function () use ($headers, $samples) {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Template User Accounts');

            // Baris Header
            $sheet->fromArray([$headers], null, 'A1');
            $sheet->getStyle('A1:D1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A1:D1')->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('1E293B');

            // Baris Data Contoh
            $sheet->fromArray($samples, null, 'A2');

            // Auto-width kolom
            foreach (range('A', 'D') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'template-import-user-accounts.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Mencari index kolom berdasarkan kemungkinan alias nama kolom.
     */
    protected static function findColumnIndex(array $headers, array $aliases): int
    {
        foreach ($headers as $index => $header) {
            foreach ($aliases as $alias) {
                if ($header === $alias || str_contains($header, $alias)) {
                    return $index;
                }
            }
        }
        return -1;
    }
}
