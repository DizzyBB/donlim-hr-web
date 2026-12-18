<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\Karyawan;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class CertificateImportService
{
    private const FIELD_ALIASES = [
        'nik' => ['nik', 'nokaryawan', 'nomorkaryawan', 'employeeid', '工号'],
        'name' => ['nama', 'name', 'namakaryawan', 'employeename', '姓名'],
        'departemen' => ['departemen', 'department', 'dept', '部门'],
        'posisi' => ['posisi', 'jabatan', 'position', '职务'],
        'certification_type' => ['jenissertifikasi', 'jenissertifikat', 'certificationtype', 'jenis', 'sertifikasi', 'title', 'judul', '证书类型'],
        'license_name' => ['lisensi', 'licensename', 'jenislisensi'],
        'certificate_number' => ['nomorsertifikat', 'nosertifikat', 'certificatenumber', 'nomor', 'number', '证书编号'],
        'ownership_type' => ['kepemilikansertifikat', 'ownershiptype', 'kepemilikan', 'sertifikat'],
        'ownership_perusahaan' => ['perusahaan', 'company', '公司'],
        'ownership_pribadi' => ['pribadi', 'personal', '个人'],
        'issuer' => ['penerbit', 'issuer', 'lembaga', 'namaperusahaan', '公司名称'],
        'issued_at' => ['tanggalterbit', 'issuedat', 'issued', 'tglterbit', 'berlakudari', 'masaberlakudari'],
        'expires_at' => ['tanggalkedaluwarsa', 'expiresat', 'expiry', 'masaberlaku', 'tglkedaluwarsa', 'berlakuberakhir', 'masaberlakuberakhir'],
        'mutasi' => ['mutasi', '调动'],
        'license_number' => ['nolisensi', 'nomorlisensi', 'licensenumber', '执照编号'],
        'license_issued_at' => ['lisensidari', 'masaberlakulisensidari', 'licenseissuedat'],
        'license_expires_at' => ['lisensiberakhir', 'masaberlakulisensiberakhir', 'licenseexpiresat'],
        'renewed_from_at' => ['setelahdari', 'masaberlakusetelahdari', 'renewedfromat'],
        'renewed_until_at' => ['setelahberakhir', 'masaberlakusetelahberakhir', 'reneweduntilat'],
        'renewal_notes' => ['catatan', 'notes', 'renewalnotes', 'keterangan'],
    ];

    /**
     * @return array{inserted: int, duplicates: int, errors: list<string>}
     */
    public function import(string $filePath, string $originalFilename): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $karyawanByNik = [];
        $karyawanByName = [];
        foreach (Karyawan::with('user:id,name')->get(['id', 'user_id', 'nik']) as $k) {
            $normNik = mb_strtoupper(trim((string) $k->nik));
            if ($normNik !== '') {
                $karyawanByNik[$normNik] = $k->id;
            }
            $normName = mb_strtolower(trim((string) ($k->user?->name ?? '')));
            if ($normName !== '' && ! isset($karyawanByName[$normName])) {
                $karyawanByName[$normName] = $k->id;
            }
        }
        $existingFingerprints = Certificate::query()
            ->whereNotNull('import_fingerprint')
            ->pluck('import_fingerprint')
            ->flip()
            ->all();

        $inserted = 0;
        $duplicates = 0;
        $errors = [];

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $sheetName = $sheet->getTitle();
            $rows = $sheet->toArray(null, true, true, false);
            $headerIndex = -1;
            $columnKeys = [];

            $limit = min(15, count($rows));
            $dataStartIndex = 0;
            for ($i = 0; $i < $limit; $i++) {
                $mapped = array_map(fn ($cell) => $this->identifyColumn($cell), $rows[$i]);
                if (in_array('certification_type', $mapped, true) && (in_array('nik', $mapped, true) || in_array('name', $mapped, true))) {
                    $headerIndex = $i;
                    $columnKeys = $mapped;
                    $dataStartIndex = $i + 1;

                    // Detect 2-row merged header (SERTIFIKAT / MASA BERLAKU / Masa Berlaku / Masa Berlaku Setelah)
                    if (isset($rows[$i + 1])) {
                        $nextRowNorm = array_map(fn ($c) => $this->norm($c), $rows[$i + 1]);
                        $hasSubHeader = collect($nextRowNorm)->contains(fn ($v) => str_contains($v, 'perusahaan') || str_contains($v, 'pribadi') || str_contains($v, 'dari') || str_contains($v, 'berakhir'));
                        if ($hasSubHeader) {
                            $columnKeys = $this->mapTwoRowHeader($rows[$i], $rows[$i + 1]);
                            $dataStartIndex = $i + 2;
                        }
                    }
                    break;
                }
            }

            if ($headerIndex < 0) {
                continue;
            }

            $totalRows = count($rows);
            for ($i = $dataStartIndex; $i < $totalRows; $i++) {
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
                    $nik = $this->nullableStr($data['nik'] ?? null) ?? '';
                    $normNik = mb_strtoupper($nik);
                    $name = $this->nullableStr($data['name'] ?? null) ?? '';
                    $normName = mb_strtolower($name);

                    $karyawanId = ($normNik !== '' ? ($karyawanByNik[$normNik] ?? null) : null)
                        ?? ($normName !== '' ? ($karyawanByName[$normName] ?? null) : null);

                    $type = trim((string) ($data['certification_type'] ?? ''));
                    if ($type === '') {
                        throw new \InvalidArgumentException('Jenis sertifikasi wajib diisi.');
                    }

                    $issuedAt = $this->parseDate($data['issued_at'] ?? null);
                    $expiresAt = $this->parseDate($data['expires_at'] ?? null);
                    $number = $this->nullableStr($data['certificate_number'] ?? null);

                    $ownership = $this->resolveOwnershipType($data);

                    $fingerprint = $this->fingerprint($karyawanId, $nik, $name, $type, $number, $issuedAt, $expiresAt);
                    if (isset($existingFingerprints[$fingerprint])) {
                        $duplicates++;
                        continue;
                    }

                    Certificate::create([
                        'karyawan_id' => $karyawanId,
                        'employee_nik' => $this->nullableStr($nik),
                        'employee_name' => $this->nullableStr($name),
                        'employee_departemen' => $this->nullableStr($data['departemen'] ?? null),
                        'employee_posisi' => $this->nullableStr($data['posisi'] ?? $data['jabatan'] ?? null),
                        'certification_type' => $type,
                        'license_name' => $this->nullableStr($data['license_name'] ?? null),
                        'certificate_number' => $number,
                        'ownership_type' => $ownership,
                        'issuer' => $this->nullableStr($data['issuer'] ?? null),
                        'issued_at' => $issuedAt,
                        'expires_at' => $expiresAt,
                        'mutasi' => $this->nullableStr($data['mutasi'] ?? null),
                        'license_number' => $this->nullableStr($data['license_number'] ?? null),
                        'license_issued_at' => $this->parseDate($data['license_issued_at'] ?? null),
                        'license_expires_at' => $this->parseDate($data['license_expires_at'] ?? null),
                        'renewed_from_at' => $this->parseDate($data['renewed_from_at'] ?? null),
                        'renewed_until_at' => $this->parseDate($data['renewed_until_at'] ?? null),
                        'renewal_notes' => $this->nullableStr($data['renewal_notes'] ?? null),
                        'is_renewed' => false,
                        'source_file' => $originalFilename,
                        'import_fingerprint' => $fingerprint,
                    ]);

                    $existingFingerprints[$fingerprint] = true;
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
        $sheet->setTitle('Sertifikat');

        $this->writeExactHeader($sheet);

        $sheet->fromArray([
            1,
            'Contoh Karyawan',
            'KRY001',
            'Produksi',
            'Operator',
            'Ahli K3 Umum',
            'SIO K3',
            'CERT-K3-2026-01',
            '✓',
            '',
            '2026-01-15',
            '2029-01-15',
            'Kemnaker RI',
            '',
            'LIC-K3-001',
            '2026-01-15',
            '2029-01-15',
            '',
            '',
        ], null, 'A3');

        $sheet->getStyle('A3:S3')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        return $spreadsheet;
    }

    /**
     * @param  Collection<int, Certificate>  $certificates
     */
    public function buildExport(Collection $certificates): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Sertifikat dan Lisensi');

        $this->writeExactHeader($sheet);

        $no = 1;
        $row = 3;
        foreach ($certificates as $cert) {
            $sheet->fromArray([
                $no,
                $cert->displayEmployeeName(),
                $cert->displayEmployeeNik(),
                $cert->displayEmployeeDepartemen(),
                $cert->displayEmployeePosisi(),
                $cert->certification_type,
                $cert->license_name ?? '-',
                $cert->certificate_number ?? '-',
                $cert->ownership_type === 'perusahaan' ? '✓' : '-',
                $cert->ownership_type === 'pribadi' ? '✓' : '-',
                $cert->issued_at?->format('Y-m-d'),
                $cert->expires_at?->format('Y-m-d'),
                $cert->issuer ?? '-',
                $cert->mutasi ?? '-',
                $cert->license_number ?? '-',
                $cert->license_issued_at?->format('Y-m-d'),
                $cert->license_expires_at?->format('Y-m-d'),
                $cert->renewed_from_at?->format('Y-m-d'),
                $cert->renewed_until_at?->format('Y-m-d'),
            ], null, "A{$row}");
            $no++;
            $row++;
        }

        if ($row > 3) {
            $lastRow = $row - 1;
            $sheet->getStyle("A3:S{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }

        return $spreadsheet;
    }

    private function writeExactHeader(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->setCellValue('A1', 'NO');
        $sheet->setCellValue('B1', "Nama\n姓名");
        $sheet->setCellValue('C1', "NIK\n工号");
        $sheet->setCellValue('D1', "DEPARTEMEN\n部门");
        $sheet->setCellValue('E1', "Posisi\n职务");
        $sheet->setCellValue('F1', "Jenis Sertifikat\n证书类型");
        $sheet->setCellValue('G1', 'Lisensi');
        $sheet->setCellValue('H1', "No Sertifikat\n证书编号");

        $sheet->setCellValue('I1', 'SERTIFIKAT');
        $sheet->setCellValue('I2', "PERUSAHAAN\n公司");
        $sheet->setCellValue('J2', "PRIBADI\n个人");

        $sheet->setCellValue('K1', 'MASA BERLAKU');
        $sheet->setCellValue('K2', "Dari\n起始日期");
        $sheet->setCellValue('L2', "Berakhir\n截止日期");

        $sheet->setCellValue('M1', "Nama Perusahaan\n公司名称");
        $sheet->setCellValue('N1', "Mutasi\n调动");
        $sheet->setCellValue('O1', "No Lisensi\n执照编号");

        $sheet->setCellValue('P1', 'Masa Berlaku');
        $sheet->setCellValue('P2', "Dari\n起始日期");
        $sheet->setCellValue('Q2', "Berakhir\n截止日期");

        $sheet->setCellValue('R1', 'Masa Berlaku Setelah');
        $sheet->setCellValue('R2', "Dari\n起始日期");
        $sheet->setCellValue('S2', "Berakhir\n截止日期");

        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'M', 'N', 'O'] as $col) {
            $sheet->mergeCells("{$col}1:{$col}2");
        }
        $sheet->mergeCells('I1:J1');
        $sheet->mergeCells('K1:L1');
        $sheet->mergeCells('P1:Q1');
        $sheet->mergeCells('R1:S1');

        $headerStyle = $sheet->getStyle('A1:S2');
        $headerStyle->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
        $headerStyle->getFont()->setBold(true);
        $headerStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $sheet->getRowDimension(1)->setRowHeight(24);
        $sheet->getRowDimension(2)->setRowHeight(36);

        $widths = [
            'A' => 6, 'B' => 22, 'C' => 14, 'D' => 16, 'E' => 16,
            'F' => 20, 'G' => 14, 'H' => 18, 'I' => 15, 'J' => 12,
            'K' => 14, 'L' => 14, 'M' => 20, 'N' => 14, 'O' => 16,
            'P' => 14, 'Q' => 14, 'R' => 14, 'S' => 14,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }
    }

    /**
     * @param  array<int, mixed>  $row1
     * @param  array<int, mixed>  $row2
     * @return array<int, ?string>
     */
    private function mapTwoRowHeader(array $row1, array $row2): array
    {
        $cols = max(count($row1), count($row2));
        $result = [];
        $currentGroup = '';
        $seenLicenseNo = false;

        for ($c = 0; $c < $cols; $c++) {
            $topRaw = trim((string) ($row1[$c] ?? ''));
            $subRaw = trim((string) ($row2[$c] ?? ''));

            if ($topRaw !== '') {
                $currentGroup = $this->norm($topRaw);
            }

            $topKey = $subRaw === '' ? $this->identifyColumn($topRaw) : null;
            if ($topKey !== null) {
                if ($topKey === 'license_number') {
                    $seenLicenseNo = true;
                }
                $result[$c] = $topKey;
                continue;
            }

            $subNorm = $this->norm($subRaw);
            if (str_contains($subNorm, 'perusahaan') || str_contains($subNorm, '公司')) {
                $result[$c] = 'ownership_perusahaan';
            } elseif (str_contains($subNorm, 'pribadi') || str_contains($subNorm, '个人')) {
                $result[$c] = 'ownership_pribadi';
            } elseif (str_contains($subNorm, 'dari') || str_contains($subNorm, '起始日期')) {
                if (str_contains($currentGroup, 'setelah')) {
                    $result[$c] = 'renewed_from_at';
                } elseif ($seenLicenseNo) {
                    $result[$c] = 'license_issued_at';
                } else {
                    $result[$c] = 'issued_at';
                }
            } elseif (str_contains($subNorm, 'berakhir') || str_contains($subNorm, '截止日期')) {
                if (str_contains($currentGroup, 'setelah')) {
                    $result[$c] = 'renewed_until_at';
                } elseif ($seenLicenseNo) {
                    $result[$c] = 'license_expires_at';
                } else {
                    $result[$c] = 'expires_at';
                }
            } else {
                $result[$c] = $this->identifyColumn($subRaw);
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolveOwnershipType(array $data): ?string
    {
        $raw = mb_strtolower(trim((string) ($data['ownership_type'] ?? '')));
        if (str_contains($raw, 'perusahaan') || str_contains($raw, 'company') || $raw === '公司') {
            return 'perusahaan';
        }
        if (str_contains($raw, 'pribadi') || str_contains($raw, 'personal') || $raw === '个人') {
            return 'pribadi';
        }

        $perusahaanMark = trim((string) ($data['ownership_perusahaan'] ?? ''));
        if ($perusahaanMark !== '' && $perusahaanMark !== '-') {
            return 'perusahaan';
        }

        $pribadiMark = trim((string) ($data['ownership_pribadi'] ?? ''));
        if ($pribadiMark !== '' && $pribadiMark !== '-') {
            return 'pribadi';
        }

        return null;
    }

    private function identifyColumn(mixed $headerValue): ?string
    {
        $raw = (string) ($headerValue ?? '');
        $candidates = array_filter(array_map('trim', preg_split('/\r?\n/', $raw) ?: [$raw]));
        $candidates[] = $raw;

        foreach ($candidates as $candidate) {
            $normalized = $this->norm($candidate);
            if ($normalized === '') {
                continue;
            }

            foreach (self::FIELD_ALIASES as $field => $aliases) {
                foreach ($aliases as $alias) {
                    if ($this->norm($alias) === $normalized) {
                        return $field;
                    }
                }
            }
        }

        return null;
    }

    private function parseDate(mixed $val): ?string
    {
        $str = trim((string) ($val ?? ''));
        if ($str === '' || $str === '-') {
            return null;
        }

        if (is_numeric($val)) {
            return ExcelDate::excelToDateTimeObject((float) $val)->format('Y-m-d');
        }

        return Carbon::parse($str)->format('Y-m-d');
    }

    private function nullableStr(mixed $val): ?string
    {
        $str = trim((string) ($val ?? ''));

        return ($str === '' || $str === '-') ? null : $str;
    }

    private function fingerprint(?int $karyawanId, string $nik, string $name, string $type, ?string $number, ?string $issued, ?string $expires): string
    {
        return hash('sha256', json_encode([
            $karyawanId ?? ($this->norm($nik) . '|' . $this->norm($name)),
            $this->norm($type),
            $this->norm($number ?? ''),
            $issued ?? '',
            $expires ?? '',
        ]));
    }

    private function norm(mixed $val): string
    {
        return preg_replace('/[^\p{L}\p{N}]/u', '', mb_strtolower((string) ($val ?? ''))) ?? '';
    }
}
