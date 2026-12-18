<?php

namespace App\Services;

use App\Models\TnaPlan;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TnaImportService
{
    private const FIELD_ALIASES = [
        'isi_pelatihan' => ['isipelatihan', '培训内容', 'title', 'judul'],
        'materi_ppt' => ['ppt', 'materippt', '材料'],
        'peserta_pelatihan' => ['pesertapelatihan', '培训对象'],
        'durasi_pelatihan' => ['durasipelatihan', '培训时数'],
        'jumlah_peserta' => ['jumlahpeserta', '预计受训人数'],
        'jumlah_realisasi_peserta' => ['jumlahrealisasipesertapelatihan', 'jumlahrealisasipeserta', '实际参训人数'],
        'waktu_pelatihan' => ['waktupelatihan', '培训时间月份', '培训时间'],
        'waktu_realisasi_pelaksanaan' => ['wakturealisasipelaksanaan', '实际实施时间'],
        'anggaran_biaya_juta' => ['anggaranbiayajuta', 'anggaranbiaya', '预算费用万', '预算费用'],
        'departemen_pelaksana' => ['departemenpelaksana', '实施部门'],
        'tindak_lanjut_koordinasi' => ['tindaklanjutdankoordinasi', '跟进协调'],
        'tujuan_pelatihan' => ['tujuanpelatihan', '培训目标'],
        'metode_pelatihan' => ['metodepelatihan', '培训方式'],
        'metode_penilaian' => ['metodepenilaian', '考核方式'],
        'pelaksanaan' => ['pelaksanaan', '执行'],
        'keterangan' => ['keterangan', '备注'],
        'jumlah_peserta_ujian' => ['jumlahpesertaujian', '考试人数'],
        'jumlah_lulus_ujian' => ['jumlahpesertayanglulusujian', 'jumlahlulusujian', '考试通过人数'],
    ];

    /**
     * @return array{inserted: int, duplicates: int, errors: list<string>}
     */
    public function import(string $filePath, string $originalFilename): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $existingFingerprints = TnaPlan::query()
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
            for ($i = 0; $i < $limit; $i++) {
                $mapped = array_map(fn ($cell) => $this->identifyColumn($cell), $rows[$i]);
                if (in_array('isi_pelatihan', $mapped, true)) {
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
                    $isi = $this->nullableStr($data['isi_pelatihan'] ?? null);
                    if ($isi === null) {
                        throw new \InvalidArgumentException('Isi Pelatihan wajib diisi.');
                    }

                    $departemen = $this->nullableStr($data['departemen_pelaksana'] ?? null);
                    $waktu = $this->nullableStr($data['waktu_pelatihan'] ?? null);
                    $fingerprint = hash('sha256', json_encode([
                        $this->norm($isi),
                        $this->norm($departemen ?? ''),
                        $this->norm($waktu ?? ''),
                    ]));

                    if (isset($existingFingerprints[$fingerprint])) {
                        $duplicates++;
                        continue;
                    }

                    TnaPlan::create([
                        'isi_pelatihan' => $isi,
                        'materi_ppt' => $this->nullableStr($data['materi_ppt'] ?? null),
                        'peserta_pelatihan' => $this->nullableStr($data['peserta_pelatihan'] ?? null),
                        'durasi_pelatihan' => $this->nullableStr($data['durasi_pelatihan'] ?? null),
                        'jumlah_peserta' => $this->nullableInt($data['jumlah_peserta'] ?? null),
                        'jumlah_realisasi_peserta' => $this->nullableInt($data['jumlah_realisasi_peserta'] ?? null),
                        'waktu_pelatihan' => $waktu,
                        'waktu_realisasi_pelaksanaan' => $this->nullableStr($data['waktu_realisasi_pelaksanaan'] ?? null),
                        'anggaran_biaya_juta' => $this->nullableDecimal($data['anggaran_biaya_juta'] ?? null),
                        'departemen_pelaksana' => $departemen,
                        'tindak_lanjut_koordinasi' => $this->nullableStr($data['tindak_lanjut_koordinasi'] ?? null),
                        'tujuan_pelatihan' => $this->nullableStr($data['tujuan_pelatihan'] ?? null),
                        'metode_pelatihan' => $this->nullableStr($data['metode_pelatihan'] ?? null),
                        'metode_penilaian' => $this->nullableStr($data['metode_penilaian'] ?? null),
                        'pelaksanaan' => $this->nullableStr($data['pelaksanaan'] ?? null),
                        'keterangan' => $this->nullableStr($data['keterangan'] ?? null),
                        'jumlah_peserta_ujian' => $this->nullableInt($data['jumlah_peserta_ujian'] ?? null),
                        'jumlah_lulus_ujian' => $this->nullableInt($data['jumlah_lulus_ujian'] ?? null),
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
        $sheet->setTitle('TNA');

        $this->writeHeader($sheet);

        $sheet->fromArray([
            1,
            'Pelatihan K3 Dasar',
            'Ada',
            'Operator Produksi',
            '4 Jam',
            30,
            28,
            'Desember 2026',
            '10 Desember 2026',
            5.5,
            'HRD / HSE',
            'Koordinasi jadwal dengan produksi',
            'Meningkatkan kesadaran keselamatan kerja',
            'Tatap Muka',
            'Tes Tertulis',
            'Terlaksana',
            'Contoh baris template',
            28,
            27,
        ], null, 'A2');

        $sheet->getStyle('A2:S2')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        return $spreadsheet;
    }

    /**
     * @param  Collection<int, TnaPlan>  $records
     */
    public function buildExport(Collection $records): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('TNA');

        $this->writeHeader($sheet);

        $no = 1;
        $row = 2;
        foreach ($records as $record) {
            $sheet->fromArray([
                $no,
                $record->isi_pelatihan ?? '-',
                $record->materi_ppt ?? '-',
                $record->peserta_pelatihan ?? '-',
                $record->durasi_pelatihan ?? '-',
                $record->jumlah_peserta,
                $record->jumlah_realisasi_peserta,
                $record->waktu_pelatihan ?? '-',
                $record->waktu_realisasi_pelaksanaan ?? '-',
                $record->anggaran_biaya_juta,
                $record->departemen_pelaksana ?? '-',
                $record->tindak_lanjut_koordinasi ?? '-',
                $record->tujuan_pelatihan ?? '-',
                $record->metode_pelatihan ?? '-',
                $record->metode_penilaian ?? '-',
                $record->pelaksanaan ?? '-',
                $record->keterangan ?? '-',
                $record->jumlah_peserta_ujian,
                $record->jumlah_lulus_ujian,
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
            'A1' => '序号',
            'B1' => "培训内容\nIsi Pelatihan",
            'C1' => "材料\n(PPT)",
            'D1' => "培训对象\nPeserta Pelatihan",
            'E1' => "培训时数\nDurasi Pelatihan",
            'F1' => "预计受训人数\nJumlah Peserta",
            'G1' => "实际参训人数\nJumlah realisasi peserta pelatihan",
            'H1' => "培训时间 (月份)\nWaktu Pelatihan",
            'I1' => "实际实施时间\nWaktu Realisasi Pelaksanaan",
            'J1' => "预算费用 (万)\nAnggaran Biaya (Juta)",
            'K1' => "实施部门\nDepartemen Pelaksana",
            'L1' => "跟进协调\nTindak lanjut dan koordinasi",
            'M1' => "培训目标\nTujuan Pelatihan",
            'N1' => "培训方式\nMetode Pelatihan",
            'O1' => "考核方式\nMetode Penilaian",
            'P1' => "执行\nPelaksanaan",
            'Q1' => "备注\nKeterangan",
            'R1' => "考试人数\nJumlah peserta ujian",
            'S1' => "考试通过人数\nJumlah peserta yang lulus ujian",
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

        $sheet->getRowDimension(1)->setRowHeight(48);

        $widths = [
            'A' => 7, 'B' => 24, 'C' => 12, 'D' => 20, 'E' => 16,
            'F' => 15, 'G' => 20, 'H' => 18, 'I' => 20, 'J' => 18,
            'K' => 20, 'L' => 24, 'M' => 24, 'N' => 18, 'O' => 18,
            'P' => 16, 'Q' => 22, 'R' => 16, 'S' => 20,
        ];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }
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

    private function nullableStr(mixed $val): ?string
    {
        $str = trim((string) ($val ?? ''));

        return ($str === '' || $str === '-') ? null : $str;
    }

    private function nullableInt(mixed $val): ?int
    {
        $str = trim((string) ($val ?? ''));
        if ($str === '' || ! is_numeric($str)) {
            return null;
        }

        return max(0, (int) $str);
    }

    private function nullableDecimal(mixed $val): ?string
    {
        $str = str_replace(',', '.', trim((string) ($val ?? '')));
        if ($str === '' || ! is_numeric($str)) {
            return null;
        }

        return number_format((float) $str, 2, '.', '');
    }

    private function norm(mixed $val): string
    {
        return preg_replace('/[^\p{L}\p{N}]/u', '', mb_strtolower((string) ($val ?? ''))) ?? '';
    }
}
