<?php

namespace App\Services;

use App\Models\Blacklist;
use App\Models\Kandidat;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class KandidatAccountImportExportService
{
    private const FIELD_ALIASES = [
        'name' => ['namalengkap', 'nama', 'namakandidat', 'name'],
        'email' => ['email', 'surel'],
        'nik' => ['nik', 'nikktp', 'noktp'],
        'no_hp' => ['nohp', 'nohpwhatsapp', 'hp', 'whatsapp', 'telepon', 'phone'],
        'domisili' => ['domisili', 'kota', 'alamat'],
        'pendidikan' => ['pendidikan', 'pendidikanterakhir'],
        'pengalaman' => ['pengalaman', 'pengalamankerja', 'ringkasanpengalaman'],
        'sumber_rekrutmen' => ['sumberrekrutmen', 'sumber'],
        'jenis_kelamin' => ['jeniskelamin', 'gender'],
        'tempat_lahir' => ['tempatlahir'],
        'tanggal_lahir' => ['tanggallahir', 'tgllahir'],
        'status_pernikahan' => ['statuspernikahan', 'pernikahan'],
        'kontak_darurat' => ['kontakdarurat'],
        'ketersediaan_mulai_bekerja' => ['ketersediaanmulai', 'ketersediaanmulaibekerja'],
        'kesediaan_kerja_shift' => ['kesediaanshift', 'kesediaankerjashift'],
        'ketersediaan_relokasi' => ['kesediaanrelokasi', 'ketersediaanrelokasi'],
        'sim' => ['sim'],
        'keterangan_berkas' => ['catatankandidat', 'keteranganberkas', 'keterangan'],
        'password' => ['password', 'katasandi', 'sandi'],
    ];

    /**
     * @return array{inserted: int, duplicates: int, errors: list<string>}
     */
    public function import(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $kandidatRole = Role::firstOrCreate([
            'name' => 'Kandidat',
            'guard_name' => 'web',
        ]);

        $inserted = 0;
        $duplicates = 0;
        $errors = [];

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $sheetName = $sheet->getTitle();
            $rows = $sheet->toArray(null, true, true, false);
            $headerIndex = -1;
            $columnKeys = [];

            $limit = min(15, count($rows));
            for ($i = 0; $i < $limit; $i++) {
                $mapped = array_map(fn ($cell) => $this->identifyColumn($cell), $rows[$i]);
                if (in_array('name', $mapped, true) && (in_array('email', $mapped, true) || in_array('nik', $mapped, true))) {
                    $headerIndex = $i;
                    $columnKeys = $mapped;
                    break;
                }
            }

            if ($headerIndex < 0) {
                continue;
            }

            $totalRows = count($rows);
            for ($i = $headerIndex + 1; $i < $totalRows; $i++) {
                $rawRow = $rows[$i];
                if (! collect($rawRow)->contains(fn ($v) => trim((string) $v) !== '')) {
                    continue;
                }

                $data = [];
                foreach ($columnKeys as $colIdx => $key) {
                    if ($key !== null && array_key_exists($colIdx, $rawRow)) {
                        $data[$key] = $rawRow[$colIdx];
                    }
                }

                $rowNum = $i + 1;

                try {
                    $name = $this->clean($data['name'] ?? null);
                    $email = $this->clean($data['email'] ?? null);
                    $nik = preg_replace('/\D/', '', (string) ($data['nik'] ?? '')) ?? '';

                    if ($name === null) {
                        throw new \InvalidArgumentException('Nama lengkap wajib diisi.');
                    }
                    if ($email === null || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                        throw new \InvalidArgumentException('Email tidak valid atau kosong.');
                    }
                    if (strlen($nik) !== 16) {
                        throw new \InvalidArgumentException('NIK KTP harus 16 digit angka.');
                    }

                    $lowerEmail = mb_strtolower($email);
                    $exists = User::whereRaw('LOWER(email) = ?', [$lowerEmail])->exists()
                        || Kandidat::withTrashed()->where('nik', $nik)->exists();

                    if ($exists) {
                        $duplicates++;
                        continue;
                    }

                    $plainPassword = $this->clean($data['password'] ?? null) ?? $nik;

                    DB::transaction(function () use ($name, $lowerEmail, $plainPassword, $nik, $data, $kandidatRole): void {
                        $user = User::create([
                            'name' => $name,
                            'email' => $lowerEmail,
                            'password' => Hash::make($plainPassword),
                        ]);
                        $user->assignRole($kandidatRole);

                        Kandidat::create([
                            'user_id' => $user->id,
                            'nik' => $nik,
                            'no_hp' => $this->clean($data['no_hp'] ?? null),
                            'domisili' => $this->clean($data['domisili'] ?? null),
                            'pendidikan' => $this->clean($data['pendidikan'] ?? null),
                            'pengalaman' => $this->clean($data['pengalaman'] ?? null),
                            'sumber_rekrutmen' => $this->clean($data['sumber_rekrutmen'] ?? null),
                            'jenis_kelamin' => $this->clean($data['jenis_kelamin'] ?? null),
                            'tempat_lahir' => $this->clean($data['tempat_lahir'] ?? null),
                            'tanggal_lahir' => $this->parseDate($data['tanggal_lahir'] ?? null),
                            'status_pernikahan' => $this->clean($data['status_pernikahan'] ?? null),
                            'kontak_darurat' => $this->clean($data['kontak_darurat'] ?? null),
                            'ketersediaan_mulai_bekerja' => $this->clean($data['ketersediaan_mulai_bekerja'] ?? null),
                            'kesediaan_kerja_shift' => $this->clean($data['kesediaan_kerja_shift'] ?? null),
                            'ketersediaan_relokasi' => $this->clean($data['ketersediaan_relokasi'] ?? null),
                            'sim' => $this->clean($data['sim'] ?? null),
                            'keterangan_berkas' => $this->clean($data['keterangan_berkas'] ?? null),
                        ]);
                    });

                    $inserted++;
                } catch (\Throwable $e) {
                    $errors[] = "{$sheetName} baris {$rowNum}: {$e->getMessage()}";
                }
            }
        }

        return compact('inserted', 'duplicates', 'errors');
    }

    public function buildTemplate(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Akun Kandidat');

        $headers = [
            'No',
            'Nama Lengkap',
            'Email',
            'NIK KTP',
            'No. HP / WhatsApp',
            'Domisili',
            'Pendidikan Terakhir',
            'Pengalaman Kerja',
            'Sumber Rekrutmen',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Status Pernikahan',
            'Kontak Darurat',
            'Ketersediaan Mulai',
            'Kesediaan Shift',
            'Kesediaan Relokasi',
            'SIM',
            'Catatan Kandidat',
            'Password',
        ];

        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        foreach ($headers as $idx => $label) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}1", $label);
            $sheet->getColumnDimension($colLetter)->setWidth($idx === 0 ? 6 : 22);
        }

        $headerStyle = $sheet->getStyle("A1:{$lastCol}1");
        $headerStyle->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF082E67');
        $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $headerStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $sheet->setCellValue('A2', 1);
        $sheet->setCellValue('B2', 'Dewi Lestari');
        $sheet->setCellValue('C2', 'dewi.lestari@example.com');
        $sheet->setCellValueExplicit('D2', '3321010101990009', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('E2', '081234567891', DataType::TYPE_STRING);
        $sheet->setCellValue('F2', 'Demak, Jawa Tengah');
        $sheet->setCellValue('G2', 'SMA/SMK');
        $sheet->setCellValue('H2', '2 tahun operator produksi');
        $sheet->setCellValue('I2', 'JobStreet');
        $sheet->setCellValue('J2', 'Perempuan');
        $sheet->setCellValue('K2', 'Demak');
        $sheet->setCellValue('L2', '1999-05-12');
        $sheet->setCellValue('M2', 'Belum Menikah');
        $sheet->setCellValue('N2', 'Budi - Ayah - 081299990000');
        $sheet->setCellValue('O2', 'Segera');
        $sheet->setCellValue('P2', 'Bersedia');
        $sheet->setCellValue('Q2', 'Bersedia jika diperlukan');
        $sheet->setCellValue('R2', 'SIM C');
        $sheet->setCellValue('S2', 'Siap bekerja');
        $sheet->setCellValue('T2', 'rahasia123');
        $sheet->getStyle("A2:{$lastCol}2")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        return $spreadsheet;
    }

    public function buildExport(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Akun Kandidat');

        $headers = [
            'No',
            'Nama Lengkap',
            'Email',
            'NIK KTP',
            'No. HP / WhatsApp',
            'Domisili',
            'Pendidikan Terakhir',
            'Pengalaman Kerja',
            'Sumber Rekrutmen',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Status Pernikahan',
            'Kontak Darurat',
            'Ketersediaan Mulai',
            'Kesediaan Shift',
            'Kesediaan Relokasi',
            'SIM',
            'Catatan Kandidat',
            'Status Blacklist',
            'Terdaftar',
        ];

        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        foreach ($headers as $idx => $label) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}1", $label);
            $sheet->getColumnDimension($colLetter)->setWidth($idx === 0 ? 6 : 22);
        }

        $headerStyle = $sheet->getStyle("A1:{$lastCol}1");
        $headerStyle->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF082E67');
        $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $headerStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $records = Kandidat::query()->with('user')->orderByDesc('created_at')->get();
        $rowNum = 2;
        foreach ($records as $idx => $k) {
            $isBlacklisted = Blacklist::findActiveForKandidat($k) !== null;
            $sheet->setCellValue("A{$rowNum}", $idx + 1);
            $sheet->setCellValue("B{$rowNum}", $k->user?->name ?? '-');
            $sheet->setCellValue("C{$rowNum}", $k->user?->email ?? '-');
            $sheet->setCellValueExplicit("D{$rowNum}", (string) ($k->nik ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$rowNum}", (string) ($k->no_hp ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValue("F{$rowNum}", $k->domisili ?? '');
            $sheet->setCellValue("G{$rowNum}", $k->pendidikan ?? '');
            $sheet->setCellValue("H{$rowNum}", $k->pengalaman ?? '');
            $sheet->setCellValue("I{$rowNum}", $k->sumber_rekrutmen ?? '');
            $sheet->setCellValue("J{$rowNum}", $k->jenis_kelamin ?? '');
            $sheet->setCellValue("K{$rowNum}", $k->tempat_lahir ?? '');
            $sheet->setCellValue("L{$rowNum}", $k->tanggal_lahir?->format('Y-m-d') ?? '');
            $sheet->setCellValue("M{$rowNum}", $k->status_pernikahan ?? '');
            $sheet->setCellValue("N{$rowNum}", $k->kontak_darurat ?? '');
            $sheet->setCellValue("O{$rowNum}", $k->ketersediaan_mulai_bekerja ?? '');
            $sheet->setCellValue("P{$rowNum}", $k->kesediaan_kerja_shift ?? '');
            $sheet->setCellValue("Q{$rowNum}", $k->ketersediaan_relokasi ?? '');
            $sheet->setCellValue("R{$rowNum}", $k->sim ?? '');
            $sheet->setCellValue("S{$rowNum}", $k->keterangan_berkas ?? '');
            $sheet->setCellValue("T{$rowNum}", $isBlacklisted ? 'Blacklist' : 'Normal');
            $sheet->setCellValue("U{$rowNum}", $k->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i') ?? '');
            $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
            $rowNum++;
        }

        return $spreadsheet;
    }

    private function identifyColumn(mixed $headerValue): ?string
    {
        $norm = preg_replace('/[^\p{L}\p{N}]/u', '', mb_strtolower((string) ($headerValue ?? ''))) ?? '';
        if ($norm === '') {
            return null;
        }

        foreach (self::FIELD_ALIASES as $field => $aliases) {
            foreach ($aliases as $alias) {
                if ($norm === $alias) {
                    return $field;
                }
            }
        }

        return null;
    }

    private function clean(mixed $val): ?string
    {
        $str = trim((string) ($val ?? ''));

        return ($str === '' || $str === '-') ? null : $str;
    }

    private function parseDate(mixed $val): ?string
    {
        if ($val === null || trim((string) $val) === '' || trim((string) $val) === '-') {
            return null;
        }

        if (is_numeric($val)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $val)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        try {
            return Carbon::parse(trim((string) $val))->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }
}
