<?php

namespace App\Services;

use App\Models\CompensationRule;
use App\Models\TrainingAgreement;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CompensationRuleImportService
{
    private const FIELD_ALIASES = [
        'agreement_number' => ['noperjanjianpelatihan', 'noperjanjian', 'agreementnumber'],
        'nama' => ['nama', 'namakaryawan', 'employeename'],
        'nik' => ['nik', 'nokaryawan', 'employeenik'],
        'persen_kompensasi' => ['kompensasi', 'persenkompensasi'],
        'jumlah_kompensasi' => ['jumlahkompensasi'],
        'status_pembayaran_kompensasi' => ['statuspembayarankompensasi', 'statuspembayaran'],
        'cara_pembayaran' => ['carapembayaran'],
        'alasan_resign' => ['alasanresign'],
    ];

    /**
     * @return array{inserted: int, errors: list<string>}
     */
    public function import(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);

        $agreementsByNumber = [];
        $agreementsByNik = [];
        $agreementsByName = [];
        $agreementCosts = [];

        foreach (TrainingAgreement::with('karyawan.user')->latest('id')->get() as $ta) {
            $agreementCosts[$ta->id] = (float) $ta->training_cost;

            $no = mb_strtoupper(trim((string) ($ta->agreement_number ?? '')));
            if ($no !== '' && ! isset($agreementsByNumber[$no])) {
                $agreementsByNumber[$no] = $ta->id;
            }
            $nik = mb_strtoupper(trim((string) ($ta->employee_nik ?: ($ta->karyawan?->nik ?? ''))));
            if ($nik !== '' && ! isset($agreementsByNik[$nik])) {
                $agreementsByNik[$nik] = $ta->id;
            }
            $name = mb_strtolower(trim((string) ($ta->employee_name ?: ($ta->karyawan?->user?->name ?? ''))));
            if ($name !== '' && ! isset($agreementsByName[$name])) {
                $agreementsByName[$name] = $ta->id;
            }
        }

        $inserted = 0;
        $errors = [];

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $sheetName = $sheet->getTitle();
            $rows = $sheet->toArray(null, true, true, false);
            $headerIndex = -1;
            $columnKeys = [];

            $limit = min(15, count($rows));
            for ($i = 0; $i < $limit; $i++) {
                $mapped = array_map(fn ($cell) => $this->identifyColumn($cell), $rows[$i]);
                if (in_array('persen_kompensasi', $mapped, true) || in_array('jumlah_kompensasi', $mapped, true)) {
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
                    $agreementNo = mb_strtoupper(trim((string) ($data['agreement_number'] ?? '')));
                    $nik = mb_strtoupper(trim((string) ($data['nik'] ?? '')));
                    $nama = mb_strtolower(trim((string) ($data['nama'] ?? '')));

                    $agreementId = ($agreementNo !== '' ? ($agreementsByNumber[$agreementNo] ?? null) : null)
                        ?? ($nik !== '' ? ($agreementsByNik[$nik] ?? null) : null)
                        ?? ($nama !== '' ? ($agreementsByName[$nama] ?? null) : null);

                    if ($agreementId === null) {
                        $ref = implode(' / ', array_filter([$agreementNo, $nik, trim((string) ($data['nama'] ?? ''))]));
                        throw new \InvalidArgumentException(
                            $ref !== ''
                                ? "Perjanjian Pelatihan untuk '{$ref}' tidak ditemukan."
                                : 'No Perjanjian, NIK, atau Nama wajib diisi dan cocok dengan Perjanjian Pelatihan.'
                        );
                    }

                    $persen = $this->nullableDecimal($data['persen_kompensasi'] ?? null);
                    $jumlah = $this->nullableDecimal($data['jumlah_kompensasi'] ?? null);
                    if ($jumlah === null && $persen !== null && ($agreementCosts[$agreementId] ?? 0) > 0) {
                        $jumlah = number_format(
                            CompensationRule::calculateAmount($agreementCosts[$agreementId], (float) $persen),
                            2,
                            '.',
                            ''
                        );
                    }

                    CompensationRule::create([
                        'training_agreement_id' => $agreementId,
                        'persen_kompensasi' => $persen,
                        'jumlah_kompensasi' => $jumlah,
                        'status_pembayaran_kompensasi' => $this->nullableStr($data['status_pembayaran_kompensasi'] ?? null),
                        'cara_pembayaran' => $this->nullableStr($data['cara_pembayaran'] ?? null),
                        'alasan_resign' => $this->nullableStr($data['alasan_resign'] ?? null),
                    ]);

                    $inserted++;
                } catch (\Throwable $e) {
                    $errors[] = "{$sheetName} baris {$rowNum}: {$e->getMessage()}";
                }
            }
        }

        return compact('inserted', 'errors');
    }

    public function buildTemplate(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kompensasi & Pembayaran');

        $this->writeHeader($sheet);

        $sheet->fromArray([
            1,
            'AGR-2026-001',
            'Budi Santoso',
            'KRY001',
            50,
            2500000,
            'Belum Dibayar',
            'Potong Gaji',
            'Mengundurkan diri sebelum masa kontrak berakhir',
        ], null, 'A2');

        $sheet->getStyle('A2:I2')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        return $spreadsheet;
    }

    /**
     * @param  Collection<int, CompensationRule>  $records
     */
    public function buildExport(Collection $records): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kompensasi & Pembayaran');

        $this->writeHeader($sheet);

        $no = 1;
        $row = 2;
        foreach ($records as $record) {
            $ta = $record->trainingAgreement;
            $sheet->fromArray([
                $no,
                $ta?->agreement_number ?? '-',
                $ta?->employee_name ?: ($ta?->karyawan?->user?->name ?? '-'),
                $ta?->employee_nik ?: ($ta?->karyawan?->nik ?? '-'),
                $record->persen_kompensasi !== null ? (float) $record->persen_kompensasi : '-',
                $record->jumlah_kompensasi !== null ? (float) $record->jumlah_kompensasi : '-',
                $record->status_pembayaran_kompensasi ?? '-',
                $record->cara_pembayaran ?? '-',
                $record->alasan_resign ?? '-',
            ], null, "A{$row}");
            $no++;
            $row++;
        }

        if ($row > 2) {
            $lastRow = $row - 1;
            $sheet->getStyle("A2:I{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }

        return $spreadsheet;
    }

    private function writeHeader(Worksheet $sheet): void
    {
        $headers = [
            'A1' => 'No',
            'B1' => 'No Perjanjian Pelatihan',
            'C1' => 'Nama',
            'D1' => 'NIK',
            'E1' => '% Kompensasi',
            'F1' => 'Jumlah kompensasi',
            'G1' => 'Status Pembayaran Kompensasi',
            'H1' => 'Cara Pembayaran',
            'I1' => 'Alasan Resign',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $headerStyle = $sheet->getStyle('A1:I1');
        $headerStyle->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
        $headerStyle->getFont()->setBold(true);
        $headerStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $sheet->getRowDimension(1)->setRowHeight(32);

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setWidth($col === 'A' ? 7 : ($col === 'I' ? 32 : 22));
        }
    }

    private function identifyColumn(mixed $headerValue): ?string
    {
        $normalized = $this->norm($headerValue);
        if ($normalized === '') {
            return null;
        }

        foreach (self::FIELD_ALIASES as $field => $aliases) {
            foreach ($aliases as $alias) {
                if ($this->norm($alias) === $normalized) {
                    return $field;
                }
            }
        }

        return null;
    }

    private function nullableStr(mixed $val): ?string
    {
        $str = trim((string) ($val ?? ''));

        return ($str === '' || $str === '-') ? null : $str;
    }

    private function nullableDecimal(mixed $val): ?string
    {
        return TrainingAgreementImportService::parseDecimal($val);
    }

    private function norm(mixed $val): string
    {
        return preg_replace('/[^\p{L}\p{N}]/u', '', mb_strtolower((string) ($val ?? ''))) ?? '';
    }
}
