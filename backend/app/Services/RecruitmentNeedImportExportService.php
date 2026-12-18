<?php

namespace App\Services;

use App\Models\Departemen;
use App\Models\RecruitmentNeed;
use App\Models\User;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class RecruitmentNeedImportExportService
{
    /**
     * Urutan 34 kolom persis sesuai sheet "Candidates".
     *
     * @var array<string, string>
     */
    public const COLUMNS = [
        'status' => 'Status',
        'tanggal' => 'Tanggal',
        'departemen_nama' => 'Departemen',
        'posisi' => 'Posisi yang dibutuhkan',
        'manager_perekrutan' => 'Manager Perekrutan',
        'jumlah_dibutuhkan' => 'Jumlah Kebutuhan',
        'sumber_perekrutan' => 'Sumber perekrutan',
        'urgensi' => 'Urgensi',
        'kemampuan_bahasa_mandarin' => 'Kemampuan berbahasa mandarin',
        'kemampuan_berbahasa' => 'Kemampuan berbahasa',
        'pendidikan_minimal' => 'Pendidikan Minimal',
        'usia_maksimal' => 'Usia Maksimal',
        'keterampilan_kunci' => 'Ketrampilan Kunci',
        'persyaratan_jurusan' => 'Persyaratan Jurusan',
        'persyaratan_posisi' => 'Persyaratan Posisi',
        'perkiraan_datang' => 'Perkiraan datang',
        'tanggung_jawab' => 'Tanggung Jawab',
        'kisaran_gaji' => 'Kisaran gaji',
        'pewawancara_user' => 'Pewawancara User',
        'jumlah_sudah_selesai' => 'Jumlah Sudah Selesai',
        'waktu_kedatangan' => 'Waktu Kedatangan',
        'waktu_datang_sebenarnya' => 'Waktu datang Sebenarnya',
        'status_rekrutmen' => 'Status Rekrutmen',
        'pemohon' => 'Pemohon',
        'kepala_unit' => 'Kepala Unit',
        'persetujuan_kepala_unit' => 'Setuju atau tidak',
        'tipe_personil' => 'tipe personil/karyawan',
        'jumlah_onboarding' => 'Jumlah onboarding',
        'kekurangan' => 'Kekurangan',
        'keterangan' => 'KETERANGAN',
        'lokasi_kerja' => 'Lokasi kerja',
        'pic_hr' => 'PIC HR',
        'alasan_rekrutmen' => 'Alasan rekrutmen',
        'deskripsi_pekerjaan' => 'Deskripsi pekerjaan',
    ];

    private const FIELD_ALIASES = [
        'status' => ['status'],
        'tanggal' => ['tanggal', 'tgl'],
        'departemen_nama' => ['departemen', 'department', 'dept'],
        'posisi' => ['posisiyangdibutuhkan', 'posisi', 'jabatan'],
        'manager_perekrutan' => ['managerperekrutan', 'managerekrutmen', 'hiringmanager'],
        'jumlah_dibutuhkan' => ['jumlahkebutuhan', 'jumlahdibutuhkan', 'kebutuhan', 'qty', 'kuota'],
        'sumber_perekrutan' => ['sumberperekrutan', 'sumberrekrutmen', 'sumber'],
        'urgensi' => ['urgensi', 'prioritas'],
        'kemampuan_bahasa_mandarin' => ['kemampuanberbahasamandarin', 'bahasamandarin', 'mandarin'],
        'kemampuan_berbahasa' => ['kemampuanberbahasa', 'kemamouanberbahasa', 'bahasa'],
        'pendidikan_minimal' => ['pendidikanminimal', 'pendidikan'],
        'usia_maksimal' => ['usiamaksimal', 'usia', 'umur'],
        'keterampilan_kunci' => ['ketrampilankunci', 'keterampilankunci', 'skill'],
        'persyaratan_jurusan' => ['persyaratanjurusan', 'jurusan'],
        'persyaratan_posisi' => ['persyaratanposisi', 'persyaratan', 'kualifikasi'],
        'perkiraan_datang' => ['perkiraandatang', 'estimasi_datang'],
        'tanggung_jawab' => ['tanggungjawab'],
        'kisaran_gaji' => ['kisarangaji', 'gaji', 'estimasigaji'],
        'pewawancara_user' => ['pewawancarauser', 'interviewer'],
        'jumlah_sudah_selesai' => ['jumlahsudahselesai', 'selesai'],
        'waktu_kedatangan' => ['waktukedatangan'],
        'waktu_datang_sebenarnya' => ['waktudatangsebenarnya'],
        'status_rekrutmen' => ['statusrekrutmen'],
        'pemohon' => ['pemohon', 'requester'],
        'kepala_unit' => ['kepalaunit'],
        'persetujuan_kepala_unit' => ['setujuatutidak', 'setujuatautidak', 'persetujuan'],
        'tipe_personil' => ['tipepersonilkaryawan', 'tipepersonil', 'tipekaryawan'],
        'jumlah_onboarding' => ['jumlahonboarding', 'onboarding'],
        'kekurangan' => ['kekurangan'],
        'keterangan' => ['keterangan', 'catatan'],
        'lokasi_kerja' => ['lokasikerja', 'lokasi'],
        'pic_hr' => ['pichr', 'pic'],
        'alasan_rekrutmen' => ['alasanrekrutmen', 'alasan'],
        'deskripsi_pekerjaan' => ['deskripsipekerjaan', 'deskripsi'],
    ];

    /**
     * @return array{inserted: int, updated: int, skipped: int, errors: list<string>}
     */
    public function import(string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $departments = Departemen::pluck('id', 'nama')
            ->mapWithKeys(fn ($id, $name) => [mb_strtolower(trim((string) $name)) => $id])
            ->all();
        $users = User::pluck('id', 'name')
            ->mapWithKeys(fn ($id, $name) => [mb_strtolower(trim((string) $name)) => $id])
            ->all();

        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $sheetName = $sheet->getTitle();
            $rows = $sheet->toArray(null, true, true, false);
            $headerIndex = -1;
            $columnKeys = [];

            $limit = min(15, count($rows));
            for ($i = 0; $i < $limit; $i++) {
                $mapped = array_map(fn ($cell) => $this->identifyColumn($cell), $rows[$i]);
                if (in_array('posisi', $mapped, true)) {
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
                    $posisi = $this->clean($data['posisi'] ?? null);
                    if ($posisi === null) {
                        $skipped++;
                        continue;
                    }

                    $deptName = $this->clean($data['departemen_nama'] ?? null);
                    $deptId = $deptName !== null ? ($departments[mb_strtolower($deptName)] ?? null) : null;

                    $picHr = $this->clean($data['pic_hr'] ?? null);
                    $picUserId = $picHr !== null ? ($users[mb_strtolower($picHr)] ?? null) : null;

                    $jumlahKebutuhan = max(1, (int) ($this->cleanNumber($data['jumlah_dibutuhkan'] ?? 1) ?? 1));
                    $jumlahOnboarding = max(0, (int) ($this->cleanNumber($data['jumlah_onboarding'] ?? 0) ?? 0));
                    $jumlahSelesai = max(0, (int) ($this->cleanNumber($data['jumlah_sudah_selesai'] ?? 0) ?? 0));
                    $usiaMaksimal = $this->cleanNumber($data['usia_maksimal'] ?? null);

                    $payload = [
                        'status' => $this->normalizeStatus($this->clean($data['status'] ?? null)),
                        'tanggal' => $this->parseDate($data['tanggal'] ?? null),
                        'departemen_id' => $deptId,
                        'departemen_nama' => $deptName,
                        'posisi' => $posisi,
                        'manager_perekrutan' => $this->clean($data['manager_perekrutan'] ?? null),
                        'jumlah_dibutuhkan' => $jumlahKebutuhan,
                        'sumber_perekrutan' => $this->clean($data['sumber_perekrutan'] ?? null),
                        'urgensi' => $this->clean($data['urgensi'] ?? null) ?? 'Normal',
                        'kemampuan_bahasa_mandarin' => $this->clean($data['kemampuan_bahasa_mandarin'] ?? null),
                        'kemampuan_berbahasa' => $this->clean($data['kemampuan_berbahasa'] ?? null),
                        'pendidikan_minimal' => $this->clean($data['pendidikan_minimal'] ?? null),
                        'usia_maksimal' => $usiaMaksimal !== null ? (int) $usiaMaksimal : null,
                        'keterampilan_kunci' => $this->clean($data['keterampilan_kunci'] ?? null),
                        'persyaratan_jurusan' => $this->clean($data['persyaratan_jurusan'] ?? null),
                        'persyaratan_posisi' => $this->clean($data['persyaratan_posisi'] ?? null),
                        'perkiraan_datang' => $this->parseDate($data['perkiraan_datang'] ?? null),
                        'tanggung_jawab' => $this->clean($data['tanggung_jawab'] ?? null),
                        'kisaran_gaji' => $this->clean($data['kisaran_gaji'] ?? null),
                        'pewawancara_user' => $this->clean($data['pewawancara_user'] ?? null),
                        'jumlah_sudah_selesai' => $jumlahSelesai,
                        'waktu_kedatangan' => $this->parseDate($data['waktu_kedatangan'] ?? null),
                        'waktu_datang_sebenarnya' => $this->parseDate($data['waktu_datang_sebenarnya'] ?? null),
                        'status_rekrutmen' => $this->clean($data['status_rekrutmen'] ?? null) ?? 'Belum Dimulai',
                        'pemohon' => $this->clean($data['pemohon'] ?? null),
                        'kepala_unit' => $this->clean($data['kepala_unit'] ?? null),
                        'persetujuan_kepala_unit' => $this->clean($data['persetujuan_kepala_unit'] ?? null) ?? 'Menunggu',
                        'tipe_personil' => $this->clean($data['tipe_personil'] ?? null),
                        'jumlah_onboarding' => $jumlahOnboarding,
                        'kekurangan' => max(0, $jumlahKebutuhan - $jumlahOnboarding),
                        'keterangan' => $this->clean($data['keterangan'] ?? null),
                        'lokasi_kerja' => $this->clean($data['lokasi_kerja'] ?? null),
                        'pic_user_id' => $picUserId,
                        'pic_hr' => $picHr,
                        'alasan_rekrutmen' => $this->clean($data['alasan_rekrutmen'] ?? null),
                        'deskripsi_pekerjaan' => $this->clean($data['deskripsi_pekerjaan'] ?? null),
                    ];

                    RecruitmentNeed::create($payload);
                    $inserted++;
                } catch (\Throwable $e) {
                    $errors[] = "{$sheetName} baris {$rowNum}: {$e->getMessage()}";
                }
            }
        }

        return compact('inserted', 'updated', 'skipped', 'errors');
    }

    public function buildTemplate(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Candidates');

        $headers = array_values(self::COLUMNS);
        $colCount = count($headers);
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);

        foreach ($headers as $idx => $label) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}1", $label);
            $sheet->getColumnDimension($colLetter)->setWidth(20);
        }

        $headerStyle = $sheet->getStyle("A1:{$lastCol}1");
        $headerStyle->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF082E67');
        $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $headerStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getRowDimension(1)->setRowHeight(32);

        $sample = [
            'ON PROCESS',
            now('Asia/Jakarta')->format('Y-m-d'),
            'Produksi',
            'Operator Produksi',
            'Budi Santoso',
            5,
            'JobStreet',
            'Tinggi',
            'Tidak Wajib',
            'Indonesia',
            'SMA / SMK',
            30,
            'Ketelitian, siap kerja shift',
            'Semua Jurusan / Teknik',
            'Pengalaman manufaktur minimal 1 tahun',
            now('Asia/Jakarta')->addDays(14)->format('Y-m-d'),
            'Menjalankan mesin produksi sesuai SOP',
            'Rp 3.000.000 - Rp 4.000.000',
            'Supervisor Produksi',
            0,
            now('Asia/Jakarta')->addDays(21)->format('Y-m-d'),
            '',
            'Proses Pencarian',
            'Kepala Bagian Produksi',
            'Manager Produksi',
            'Setuju',
            'Kontrak (PKWT)',
            0,
            5,
            'Kebutuhan lini baru',
            'JIPS Demak, Jawa Tengah',
            'Admin HR',
            'Penambahan Tim (Expansion)',
            'Operasional produksi harian lini A',
        ];
        $sheet->fromArray($sample, null, 'A2');
        $sheet->getStyle("A2:{$lastCol}2")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);

        return $spreadsheet;
    }

    public function buildExport(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Candidates');

        $headers = array_values(self::COLUMNS);
        $colCount = count($headers);
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colCount);

        foreach ($headers as $idx => $label) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}1", $label);
            $sheet->getColumnDimension($colLetter)->setWidth(20);
        }

        $headerStyle = $sheet->getStyle("A1:{$lastCol}1");
        $headerStyle->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
        $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FF082E67');
        $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $headerStyle->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getRowDimension(1)->setRowHeight(32);

        $records = RecruitmentNeed::query()->with(['departemen', 'pic'])->orderByDesc('id')->get();
        $rowNum = 2;
        foreach ($records as $record) {
            $row = [
                $record->status,
                $record->tanggal?->format('Y-m-d') ?? '',
                $record->departemen?->nama ?? $record->departemen_nama ?? '',
                $record->posisi ?? '',
                $record->manager_perekrutan ?? '',
                $record->jumlah_dibutuhkan ?? 0,
                $record->sumber_perekrutan ?? '',
                $record->urgensi ?? '',
                $record->kemampuan_bahasa_mandarin ?? '',
                $record->kemampuan_berbahasa ?? '',
                $record->pendidikan_minimal ?? '',
                $record->usia_maksimal ?? '',
                $record->keterampilan_kunci ?? '',
                $record->persyaratan_jurusan ?? '',
                $record->persyaratan_posisi ?? '',
                $record->perkiraan_datang?->format('Y-m-d') ?? '',
                $record->tanggung_jawab ?? '',
                $record->kisaran_gaji ?? '',
                $record->pewawancara_user ?? '',
                $record->jumlah_sudah_selesai ?? 0,
                $record->waktu_kedatangan?->format('Y-m-d') ?? '',
                $record->waktu_datang_sebenarnya?->format('Y-m-d') ?? '',
                $record->status_rekrutmen ?? '',
                $record->pemohon ?? '',
                $record->kepala_unit ?? '',
                $record->persetujuan_kepala_unit ?? '',
                $record->tipe_personil ?? '',
                $record->jumlah_onboarding ?? 0,
                $record->kekurangan ?? 0,
                $record->keterangan ?? '',
                $record->lokasi_kerja ?? '',
                $record->pic?->name ?? $record->pic_hr ?? '',
                $record->alasan_rekrutmen ?? '',
                $record->deskripsi_pekerjaan ?? '',
            ];
            $sheet->fromArray($row, null, "A{$rowNum}");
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

    private function cleanNumber(mixed $val): ?float
    {
        if (is_numeric($val)) {
            return (float) $val;
        }
        $digits = preg_replace('/[^\d]/', '', (string) ($val ?? ''));

        return $digits !== '' ? (float) $digits : null;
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

    private function normalizeStatus(?string $raw): string
    {
        if ($raw === null) {
            return 'SUBMITTED';
        }
        $upper = mb_strtoupper(trim($raw));

        return match (true) {
            $upper === 'DRAFT' => 'DRAFT',
            in_array($upper, ['SUBMITTED', 'PENDING', 'MENUNGGU PERSETUJUAN'], true) => 'SUBMITTED',
            in_array($upper, ['APPROVED', 'DISETUJUI', 'SETUJU'], true) => 'APPROVED',
            $upper === 'OPEN' => 'OPEN',
            in_array($upper, ['ON PROCESS', 'ON_PROCESS', 'IN_PROGRESS', 'PROSES', 'PROSES REKRUTMEN'], true) => 'ON PROCESS',
            in_array($upper, ['FULFILLED', 'TERPENUHI', 'SELESAI', 'DONE'], true) => 'FULFILLED',
            in_array($upper, ['ON HOLD', 'ON_HOLD', 'DITUNDA'], true) => 'ON HOLD',
            in_array($upper, ['CANCELLED', 'CANCELED', 'DIBATALKAN', 'REJECTED', 'DITOLAK'], true) => 'CANCELLED',
            in_array($upper, ['CLOSED', 'DITUTUP'], true) => 'CLOSED',
            default => 'SUBMITTED',
        };
    }
}
