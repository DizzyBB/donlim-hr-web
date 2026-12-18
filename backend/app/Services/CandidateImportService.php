<?php

namespace App\Services;

use App\Models\Lamaran;
use App\Models\Lowongan;
use App\Models\RecruitmentSource;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class CandidateImportService
{
    private const FIELD_ALIASES = [
        'nama_lengkap' => ['namalengkap', 'nama', 'namakandidat', 'name'],
        'nik' => ['nik', 'noktp', 'nikktp'],
        'no_hp' => ['nohp', 'hp', 'whatsapp', 'nowhatsapp', 'nohpwhatsapp', 'telepon', 'phone', 'nohpwa'],
        'email' => ['email', 'surel'],
        'posisi' => ['posisi', 'jabatan', 'lowongan', 'position'],
        'domisili' => ['domisili', 'kota', 'alamat'],
        'pendidikan' => ['pendidikan', 'pendidikanterakhir'],
        'pengalaman' => ['pengalaman', 'pengalamankerja'],
        'sumber_rekrutmen' => ['sumberrekrutmen', 'sumber', 'source', 'kanal'],
        'catatan_hr' => ['catatan', 'catatanhr', 'notes'],
    ];

    /**
     * @return array{inserted: int, duplicates: int, errors: list<string>}
     */
    public function import(string $filePath, ?int $defaultPicId = null): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sourcesByName = RecruitmentSource::query()
            ->get(['id', 'name', 'code'])
            ->reduce(function (array $carry, RecruitmentSource $s): array {
                $carry[mb_strtolower(trim($s->name))] = $s->id;
                if ($s->code) {
                    $carry[mb_strtolower(trim($s->code))] = $s->id;
                }

                return $carry;
            }, []);

        $lowongansByTitle = Lowongan::query()
            ->where('status', 'open')
            ->get(['id', 'judul'])
            ->mapWithKeys(fn (Lowongan $l) => [mb_strtolower(trim($l->judul)) => $l->id])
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
            for ($i = 0; $i < $limit; $i++) {
                $mapped = array_map(fn ($cell) => $this->identifyColumn($cell), $rows[$i]);
                if (in_array('nama_lengkap', $mapped, true) && (in_array('posisi', $mapped, true) || in_array('no_hp', $mapped, true))) {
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
                    $nama = $this->clean($data['nama_lengkap'] ?? null);
                    if ($nama === null) {
                        throw new \InvalidArgumentException('Nama lengkap wajib diisi.');
                    }

                    $nik = $this->clean($data['nik'] ?? null);
                    $posisi = $this->clean($data['posisi'] ?? null) ?? 'Pelamar Umum';
                    $sumber = $this->clean($data['sumber_rekrutmen'] ?? null) ?? 'Walk-in / Job Fair';
                    $sourceId = $sourcesByName[mb_strtolower($sumber)] ?? null;
                    $lowonganId = $lowongansByTitle[mb_strtolower($posisi)] ?? null;

                    if ($nik !== null && Lamaran::where('nik', $nik)->where('posisi', $posisi)->exists()) {
                        $duplicates++;
                        continue;
                    }

                    Lamaran::create([
                        'lowongan_id' => $lowonganId,
                        'recruitment_source_id' => $sourceId,
                        'sumber_rekrutmen' => $sumber,
                        'pic_user_id' => $defaultPicId,
                        'posisi' => $posisi,
                        'nama_lengkap' => $nama,
                        'nik' => $nik ?? '',
                        'no_hp' => $this->clean($data['no_hp'] ?? null) ?? '-',
                        'email' => $this->clean($data['email'] ?? null) ?? '-',
                        'domisili' => $this->clean($data['domisili'] ?? null) ?? '-',
                        'pendidikan' => $this->clean($data['pendidikan'] ?? null) ?? '-',
                        'pengalaman' => $this->clean($data['pengalaman'] ?? null),
                        'status' => 'submitted',
                        'catatan_hr' => $this->clean($data['catatan_hr'] ?? null),
                    ]);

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
        $sheet->setTitle('Import Kandidat');

        $headers = [
            'A1' => 'No',
            'B1' => 'Nama Lengkap',
            'C1' => 'NIK',
            'D1' => 'No HP / WhatsApp',
            'E1' => 'Email',
            'F1' => 'Posisi',
            'G1' => 'Domisili',
            'H1' => 'Pendidikan',
            'I1' => 'Pengalaman',
            'J1' => 'Sumber Rekrutmen',
            'K1' => 'Catatan HR',
        ];

        foreach ($headers as $cell => $text) {
            $sheet->setCellValue($cell, $text);
        }

        $style = $sheet->getStyle('A1:K1');
        $style->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $style->getFont()->setBold(true);
        $style->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $sheet->setCellValue('A2', 1);
        $sheet->setCellValue('B2', 'Andi Saputra');
        $sheet->setCellValueExplicit('C2', '3321010101990001', DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('D2', '081234567890', DataType::TYPE_STRING);
        $sheet->setCellValue('E2', 'andi.saputra@example.com');
        $sheet->setCellValue('F2', 'Operator Produksi');
        $sheet->setCellValue('G2', 'Demak');
        $sheet->setCellValue('H2', 'SMK');
        $sheet->setCellValue('I2', '2 tahun di manufaktur elektronik');
        $sheet->setCellValue('J2', 'Walk-in / Job Fair');
        $sheet->setCellValue('K2', 'Hasil job fair Demak');

        $sheet->getStyle('A2:K2')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setWidth($col === 'A' ? 6 : 20);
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
}
