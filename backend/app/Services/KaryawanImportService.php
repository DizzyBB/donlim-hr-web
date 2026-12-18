<?php

namespace App\Services;

use App\Models\Departemen;
use App\Models\Karyawan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory as SpreadsheetIOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KaryawanImportService
{
    /**
     * Memproses import data karyawan dari file spreadsheet (xlsx, xls, csv).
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
        $colNik = self::findColumnIndex($headers, ['nik', 'nomor induk', 'no induk']);
        $colNama = self::findColumnIndex($headers, ['nama lengkap', 'nama', 'name', 'nama karyawan']);
        $colEmail = self::findColumnIndex($headers, ['email', 'alamat email', 'e-mail']);
        $colDept = self::findColumnIndex($headers, ['departemen', 'divisi', 'bagian', 'department', 'dept']);
        $colPosisi = self::findColumnIndex($headers, ['posisi', 'jabatan', 'position']);
        $colRole = self::findColumnIndex($headers, ['hak akses', 'role', 'peran', 'akses']);
        $colPassword = self::findColumnIndex($headers, ['kata sandi', 'password', 'sandi', 'pass']);

        if ($colNik === -1 || $colNama === -1 || $colEmail === -1) {
            return [
                'imported' => 0,
                'skipped' => 0,
                'errors' => [__('Format kolom tidak valid. Kolom "NIK", "Nama Lengkap", dan "Email" wajib ada pada file Excel.')],
            ];
        }

        // Preload departemen aktif untuk efisiensi
        $departemens = Departemen::all();

        foreach ($rows as $index => $row) {
            $rowNumber = $index + 2;

            $nik = strtoupper(trim((string) ($row[$colNik] ?? '')));
            $nama = trim((string) ($row[$colNama] ?? ''));
            $email = Str::lower(trim((string) ($row[$colEmail] ?? '')));
            $deptText = $colDept !== -1 ? trim((string) ($row[$colDept] ?? '')) : '';
            $posisi = $colPosisi !== -1 ? trim((string) ($row[$colPosisi] ?? '')) : '';
            $roleText = $colRole !== -1 ? Str::lower(trim((string) ($row[$colRole] ?? ''))) : 'karyawan';
            $password = $colPassword !== -1 ? trim((string) ($row[$colPassword] ?? '')) : '';

            // Jika seluruh baris kosong, lewati
            if ($nik === '' && $nama === '' && $email === '') {
                continue;
            }

            // Validasi data wajib
            if ($nik === '' || $nama === '' || $email === '') {
                $errors[] = __("Baris :row: NIK, Nama Lengkap, dan Email wajib diisi.", ['row' => $rowNumber]);
                $skipped++;
                continue;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = __("Baris :row: Format email ':email' tidak valid.", ['row' => $rowNumber, 'email' => $email]);
                $skipped++;
                continue;
            }

            // Cek duplikasi NIK
            if (Karyawan::where('nik', $nik)->exists()) {
                $errors[] = __("Baris :row: Karyawan dengan NIK ':nik' sudah terdaftar.", ['row' => $rowNumber, 'nik' => $nik]);
                $skipped++;
                continue;
            }

            // Cari departemen berdasarkan kode atau nama
            $departemenId = null;
            if ($deptText !== '') {
                $deptLower = Str::lower($deptText);
                $matchedDept = $departemens->first(function ($d) use ($deptLower) {
                    return Str::lower($d->nama) === $deptLower;
                });
                $departemenId = $matchedDept?->id;
            }

            // Role valid: karyawan / administrator
            $finalRole = in_array($roleText, ['administrator', 'admin'], true) ? 'administrator' : 'karyawan';
            $finalPassword = $password !== '' ? $password : $defaultPassword;

            // Eksekusi dalam DB Transaction
            DB::beginTransaction();
            try {
                // Cek akun User berdasarkan email
                $user = User::where('email', $email)->first();

                if ($user) {
                    // Cek apakah user ini sudah dipakai oleh karyawan lain
                    if (Karyawan::where('user_id', $user->id)->exists()) {
                        DB::rollBack();
                        $errors[] = __("Baris :row: Email ':email' sudah terhubung ke data karyawan lain.", ['row' => $rowNumber, 'email' => $email]);
                        $skipped++;
                        continue;
                    }
                } else {
                    // Buat User akun baru
                    $user = User::create([
                        'name' => $nama,
                        'email' => $email,
                        'password' => Hash::make($finalPassword),
                    ]);
                }

                // Buat Karyawan
                Karyawan::create([
                    'user_id' => $user->id,
                    'nik' => $nik,
                    'posisi' => $posisi !== '' ? $posisi : null,
                    'departemen_id' => $departemenId,
                    'role' => $finalRole,
                ]);

                DB::commit();
                $imported++;
            } catch (\Throwable $e) {
                DB::rollBack();
                $errors[] = __("Baris :row: Gagal menyimpan data (:msg).", ['row' => $rowNumber, 'msg' => $e->getMessage()]);
                $skipped++;
            }
        }

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }

    /**
     * Download template Excel resmi untuk import Data Karyawan.
     */
    public static function downloadTemplate(): StreamedResponse
    {
        $headers = [
            'No',
            'NIK',
            'Nama Lengkap',
            'Email',
            'Departemen',
            'Posisi',
            'Hak Akses',
            'Kata Sandi',
        ];

        $samples = [
            [1, 'KRY001', 'Ahmad Fauzi', 'ahmad.fauzi@donlim.com', 'HRD', 'Staff Rekrutmen', 'karyawan', 'password123'],
            [2, 'KRY002', 'Dewi Lestari', 'dewi.lestari@donlim.com', 'PROD', 'Operator Produksi', 'karyawan', ''],
            [3, 'KRY003', 'Hendra Setiawan', 'hendra.setiawan@donlim.com', 'GA', 'Supervisor GA', 'karyawan', 'Donlim2026!'],
        ];

        return response()->streamDownload(function () use ($headers, $samples) {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Template Data Karyawan');

            // Baris Header
            $sheet->fromArray([$headers], null, 'A1');
            $sheet->getStyle('A1:H1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sheet->getStyle('A1:H1')->getFill()
                ->setFillType(Fill::FILL_SOLID)
                ->getStartColor()->setRGB('1E293B');

            // Baris Data Contoh
            $sheet->fromArray($samples, null, 'A2');

            // Auto-width kolom
            foreach (range('A', 'H') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, 'template-import-data-karyawan.xlsx', [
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
