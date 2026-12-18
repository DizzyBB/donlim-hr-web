<?php

namespace App\Services;

use App\Models\CompensationRule;
use App\Models\TrainingAgreement;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TrainingAgreementImportService
{
    private const FIELD_ALIASES = [
        'agreement_number' => ['noperjanjianpelatihan', 'noperjanjian', 'agreementnumber'],
        'employee_name' => ['nama', 'namakaryawan', 'employeename'],
        'employee_nik' => ['nokaryawan', 'nik', 'employeenik'],
        'departemen' => ['departemen', 'department'],
        'posisi' => ['posisi', 'jabatan'],
        'training_title' => ['pelatihanyangdiikuti', 'judulpelatihan', 'pelatihan', 'trainingtitle'],
        'tanggal_pelatihan' => ['tanggalpelatihan', 'tglpelatihan'],
        'training_cost' => ['biayapelatihan', 'biaya', 'trainingcost'],
        'lama_kontrak' => ['lamakontrak'],
        'start_date' => ['kontrakawal', 'mulai', 'startdate'],
        'end_date' => ['kontrakakhir', 'berakhir', 'enddate'],
        'tanggal_resign' => ['tanggalresign', 'tglresign'],
        'lama_kontrak_berjalan' => ['lamakontrakberjalan'],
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
                if (in_array('training_title', $mapped, true) || in_array('employee_name', $mapped, true)) {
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
                    $trainingTitle = $this->nullableStr($data['training_title'] ?? null);
                    $employeeName = $this->nullableStr($data['employee_name'] ?? null);
                    if ($trainingTitle === null && $employeeName === null) {
                        throw new \InvalidArgumentException('Nama atau Pelatihan yang diikuti wajib diisi.');
                    }

                    $startDate = $this->parseDate($data['start_date'] ?? null);
                    $endDate = $this->parseDate($data['end_date'] ?? null);
                    $tanggalResign = $this->parseDate($data['tanggal_resign'] ?? null);
                    $trainingCost = $this->nullableDecimal($data['training_cost'] ?? null) ?? '0.00';
                    $lamaKontrak = $this->nullableStr($data['lama_kontrak'] ?? null)
                        ?? TrainingAgreement::formatDurationBetween($startDate, $endDate);
                    $lamaKontrakBerjalan = $this->nullableStr($data['lama_kontrak_berjalan'] ?? null)
                        ?? TrainingAgreement::formatDurationBetween($startDate, $tanggalResign);

                    $persenKompensasi = $this->nullableDecimal($data['persen_kompensasi'] ?? null);
                    $jumlahKompensasi = $this->nullableDecimal($data['jumlah_kompensasi'] ?? null);
                    if ($jumlahKompensasi === null && $persenKompensasi !== null && (float) $trainingCost > 0) {
                        $jumlahKompensasi = number_format(
                            CompensationRule::calculateAmount((float) $trainingCost, (float) $persenKompensasi),
                            2,
                            '.',
                            ''
                        );
                    }
                    $statusPembayaran = $this->nullableStr($data['status_pembayaran_kompensasi'] ?? null);
                    $caraPembayaran = $this->nullableStr($data['cara_pembayaran'] ?? null);
                    $alasanResign = $this->nullableStr($data['alasan_resign'] ?? null);

                    $agreement = TrainingAgreement::create([
                        'agreement_number' => $this->nullableStr($data['agreement_number'] ?? null),
                        'employee_name' => $employeeName ?? '-',
                        'employee_nik' => $this->nullableStr($data['employee_nik'] ?? null),
                        'departemen' => $this->nullableStr($data['departemen'] ?? null),
                        'posisi' => $this->nullableStr($data['posisi'] ?? $data['jabatan'] ?? null),
                        'training_title' => $trainingTitle ?? '-',
                        'tanggal_pelatihan' => $this->parseDate($data['tanggal_pelatihan'] ?? null),
                        'training_cost' => $trainingCost,
                        'lama_kontrak' => $lamaKontrak,
                        'start_date' => $startDate,
                        'end_date' => $endDate,
                        'tanggal_resign' => $tanggalResign,
                        'lama_kontrak_berjalan' => $lamaKontrakBerjalan,
                        'persen_kompensasi' => $persenKompensasi,
                        'jumlah_kompensasi' => $jumlahKompensasi,
                        'status_pembayaran_kompensasi' => $statusPembayaran,
                        'cara_pembayaran' => $caraPembayaran,
                        'alasan_resign' => $alasanResign,
                    ]);

                    // Sinkronkan juga ke Aturan Kompensasi jika data kompensasi tersedia di file import
                    if ($persenKompensasi !== null || $jumlahKompensasi !== null || $statusPembayaran !== null || $caraPembayaran !== null || $alasanResign !== null) {
                        CompensationRule::create([
                            'training_agreement_id' => $agreement->id,
                            'persen_kompensasi' => $persenKompensasi,
                            'jumlah_kompensasi' => $jumlahKompensasi,
                            'status_pembayaran_kompensasi' => $statusPembayaran,
                            'cara_pembayaran' => $caraPembayaran,
                            'alasan_resign' => $alasanResign,
                        ]);
                    }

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
        $sheet->setTitle('Perjanjian Pelatihan');

        $this->writeHeader($sheet);

        $sheet->fromArray([
            1,
            'AGR-2026-001',
            'Budi Santoso',
            'KRY001',
            'Produksi',
            'Operator',
            'Pelatihan K3 Umum',
            '2026-01-10',
            5000000,
            '12 Bulan',
            '2026-01-10',
            '2027-01-10',
            '',
            '6 Bulan',
            50,
            2500000,
            'Belum Dibayar',
            'Potong Gaji',
            '',
        ], null, 'A2');

        $sheet->getStyle('A2:S2')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        return $spreadsheet;
    }

    /**
     * @param  Collection<int, TrainingAgreement>  $records
     */
    public function buildExport(Collection $records): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Perjanjian Pelatihan');

        $this->writeHeader($sheet);

        $no = 1;
        $row = 2;
        foreach ($records as $item) {
            $comp = $item->latestCompensation;
            $persen = $comp?->persen_kompensasi ?? $item->persen_kompensasi;
            $jumlah = $comp?->jumlah_kompensasi ?? $item->jumlah_kompensasi;
            $status = $comp?->status_pembayaran_kompensasi ?? $item->status_pembayaran_kompensasi;
            $cara = $comp?->cara_pembayaran ?? $item->cara_pembayaran;
            $alasan = $comp?->alasan_resign ?? $item->alasan_resign;

            $sheet->fromArray([
                $no,
                $item->agreement_number ?? '-',
                $item->employee_name ?: ($item->karyawan?->user?->name ?? '-'),
                $item->employee_nik ?: ($item->karyawan?->nik ?? '-'),
                $item->departemen ?? '-',
                $item->posisi ?? '-',
                $item->training_title,
                $item->tanggal_pelatihan?->format('Y-m-d') ?? '-',
                (float) $item->training_cost,
                $item->lama_kontrak ?? '-',
                $item->start_date?->format('Y-m-d') ?? '-',
                $item->end_date?->format('Y-m-d') ?? '-',
                $item->tanggal_resign?->format('Y-m-d') ?? '-',
                $item->lama_kontrak_berjalan ?? '-',
                $persen !== null ? (float) $persen : '-',
                $jumlah !== null ? (float) $jumlah : '-',
                $status ?? '-',
                $cara ?? '-',
                $alasan ?? '-',
            ], null, "A{$row}");
            $no++;
            $row++;
        }

        if ($row > 2) {
            $lastRow = $row - 1;
            $sheet->getStyle("A2:S{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        }

        return $spreadsheet;
    }

    private function writeHeader(Worksheet $sheet): void
    {
        $headers = [
            'A1' => 'No',
            'B1' => 'No Perjanjian Pelatihan',
            'C1' => 'Nama',
            'D1' => 'No Karyawan',
            'E1' => 'Departemen',
            'F1' => 'Posisi',
            'G1' => 'Pelatihan yang diikuti',
            'H1' => 'Tanggal Pelatihan',
            'I1' => 'Biaya Pelatihan',
            'J1' => 'Lama Kontrak',
            'K1' => 'Kontrak Awal',
            'L1' => 'Kontrak Akhir',
            'M1' => 'Tanggal Resign',
            'N1' => 'Lama kontrak berjalan',
            'O1' => '% Kompensasi',
            'P1' => 'Jumlah kompensasi',
            'Q1' => 'Status Pembayaran Kompensasi',
            'R1' => 'Cara Pembayaran',
            'S1' => 'Alasan Resign',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $headerStyle = $sheet->getStyle('A1:S1');
        $headerStyle->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setWrapText(true);
        $headerStyle->getFont()->setBold(true);
        $headerStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        $sheet->getRowDimension(1)->setRowHeight(36);

        foreach (range('A', 'S') as $col) {
            $sheet->getColumnDimension($col)->setWidth($col === 'A' ? 6 : 18);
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

    public static function parseDecimal(mixed $val): ?string
    {
        if (is_int($val) || is_float($val)) {
            return number_format((float) $val, 2, '.', '');
        }

        $str = preg_replace('/[^\d.,\-]/', '', trim((string) ($val ?? ''))) ?? '';
        if ($str === '' || $str === '-') {
            return null;
        }

        $hasDot = str_contains($str, '.');
        $hasComma = str_contains($str, ',');

        if ($hasDot && $hasComma) {
            if (strrpos($str, ',') > strrpos($str, '.')) {
                $str = str_replace('.', '', $str);
                $str = str_replace(',', '.', $str);
            } else {
                $str = str_replace(',', '', $str);
            }
        } elseif ($hasDot) {
            $parts = explode('.', $str);
            if (count($parts) > 2 || (count($parts) === 2 && strlen($parts[1]) === 3 && $parts[0] !== '0')) {
                $str = str_replace('.', '', $str);
            }
        } elseif ($hasComma) {
            $parts = explode(',', $str);
            if (count($parts) > 2 || (count($parts) === 2 && strlen($parts[1]) === 3 && $parts[0] !== '0')) {
                $str = str_replace(',', '', $str);
            } else {
                $str = str_replace(',', '.', $str);
            }
        }

        if (! is_numeric($str)) {
            return null;
        }

        return number_format((float) $str, 2, '.', '');
    }

    private function nullableDecimal(mixed $val): ?string
    {
        return self::parseDecimal($val);
    }

    private function norm(mixed $val): string
    {
        return preg_replace('/[^\p{L}\p{N}]/u', '', mb_strtolower((string) ($val ?? ''))) ?? '';
    }
}
