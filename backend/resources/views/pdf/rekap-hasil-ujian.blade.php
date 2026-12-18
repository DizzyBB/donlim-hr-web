<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Rekapitulasi Hasil Ujian CBT - PT Donlim Electronics Indonesia</title>
    <style>
        @page {
            margin: 10mm 12mm 12mm 12mm;
        }

        body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 10px;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Header */
        .header-table {
            margin-bottom: 12px;
            border-bottom: 2px solid #0547D4;
            padding-bottom: 8px;
        }

        .company-title {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .company-subtitle {
            font-size: 9px;
            color: #64748b;
            margin-top: 2px;
        }

        .doc-badge {
            text-align: right;
        }

        .doc-title {
            font-size: 13px;
            font-weight: bold;
            color: #0547D4;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .doc-ref {
            font-size: 9px;
            color: #64748b;
            margin-top: 2px;
        }

        /* Summary Stats Cards */
        .stats-table {
            width: 100%;
            margin-bottom: 12px;
        }

        .stats-table td {
            padding: 6px 10px;
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            text-align: center;
        }

        .stats-label {
            font-size: 8px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: bold;
        }

        .stats-value {
            font-size: 14px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 2px;
        }

        /* Main Data Table */
        .data-table {
            width: 100%;
            margin-bottom: 15px;
            border: 1px solid #cbd5e1;
        }

        .data-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-weight: bold;
            font-size: 8.5px;
            text-transform: uppercase;
            padding: 6px 4px;
            border: 1px solid #cbd5e1;
            text-align: left;
        }

        .data-table td {
            padding: 5px 4px;
            border: 1px solid #e2e8f0;
            font-size: 8.5px;
            vertical-align: middle;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        /* Badge */
        .badge {
            display: inline-block;
            padding: 2px 6px;
            font-size: 8px;
            font-weight: bold;
            border-radius: 2px;
            text-transform: uppercase;
        }

        .badge-lulus {
            background-color: #dcfce7;
            color: #15803d;
            border: 1px solid #86efac;
        }

        .badge-gagal {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
        }

        /* Signatures */
        .signature-table {
            width: 100%;
            margin-top: 20px;
            page-break-inside: avoid;
        }

        .signature-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            font-size: 9px;
            padding: 0 40px;
        }

        .signature-space {
            height: 45px;
        }

        .signature-name {
            font-weight: bold;
            border-top: 1px solid #94a3b8;
            padding-top: 4px;
            color: #0f172a;
        }

        .signature-role {
            font-size: 8px;
            color: #64748b;
        }

        /* Footer */
        .footer-note {
            margin-top: 15px;
            font-size: 7.5px;
            color: #94a3b8;
            border-top: 1px dashed #cbd5e1;
            padding-top: 4px;
            text-align: center;
        }
    </style>
</head>
<body>

    <!-- Header -->
    <table class="header-table">
        <tr>
            <td style="width: 55%; vertical-align: middle;">
                @if(!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" style="height: 26px; width: auto; margin-bottom: 4px;" alt="Donlim Logo">
                @endif
                <div class="company-title">PT Donlim Electronics Indonesia</div>
                <div class="company-subtitle">Human Resources Department • Rekapitulasi Hasil Evaluasi Kompetensi CBT</div>
            </td>
            <td style="width: 45%; vertical-align: middle;" class="doc-badge">
                <div class="doc-title">Laporan Rekapitulasi Ujian CBT</div>
                <div class="doc-ref">Tanggal Cetak: {{ now()->format('d/m/Y H:i') }} WIB</div>
                <div class="doc-ref">Total Record: <strong>{{ $records->count() }} Peserta</strong></div>
            </td>
        </tr>
    </table>

    @php
        $totalPeserta = $records->count();
        $totalLulus = 0;
        $totalGagal = 0;
        $totalSkor = 0;

        foreach($records as $r) {
            $passingGrade = $r->ujian?->passing_grade ?? 70;
            $skor = (float) $r->nilai_total;
            $totalSkor += $skor;
            if ($skor >= $passingGrade) {
                $totalLulus++;
            } else {
                $totalGagal++;
            }
        }

        $rataRata = $totalPeserta > 0 ? round($totalSkor / $totalPeserta, 1) : 0;
        $persenLulus = $totalPeserta > 0 ? round(($totalLulus / $totalPeserta) * 100, 1) : 0;
    @endphp

    <!-- Metric Summary Cards -->
    <table class="stats-table">
        <tr>
            <td style="width: 25%;">
                <div class="stats-label">Total Peserta</div>
                <div class="stats-value">{{ $totalPeserta }} <span style="font-size: 9px; font-weight: normal; color: #64748b;">Orang</span></div>
            </td>
            <td style="width: 25%;">
                <div class="stats-label">Peserta Lulus</div>
                <div class="stats-value" style="color: #16a34a;">{{ $totalLulus }} <span style="font-size: 9px; font-weight: normal; color: #16a34a;">({{ $persenLulus }}%)</span></div>
            </td>
            <td style="width: 25%;">
                <div class="stats-label">Tidak Lulus</div>
                <div class="stats-value" style="color: #dc2626;">{{ $totalGagal }} <span style="font-size: 9px; font-weight: normal; color: #dc2626;">({{ 100 - $persenLulus }}%)</span></div>
            </td>
            <td style="width: 25%;">
                <div class="stats-label">Rata-rata Skor</div>
                <div class="stats-value" style="color: #0547D4;">{{ $rataRata }} <span style="font-size: 9px; font-weight: normal; color: #64748b;">/ 100</span></div>
            </td>
        </tr>
    </table>

    <!-- Data Table -->
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 3%;" class="text-center">No</th>
                <th style="width: 10%;">Waktu Selesai</th>
                <th style="width: 8%;">NIK</th>
                <th style="width: 16%;">Nama Peserta</th>
                <th style="width: 12%;">Departemen</th>
                <th style="width: 18%;">Nama Ujian</th>
                <th style="width: 7%;" class="text-center">Skor PG</th>
                <th style="width: 7%;" class="text-center">Skor Esai</th>
                <th style="width: 7%;" class="text-center">Total</th>
                <th style="width: 12%;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($records as $idx => $r)
                @php
                    $passingGrade = $r->ujian?->passing_grade ?? 70;
                    $skor = (float) $r->nilai_total;
                    $isLulus = $skor >= $passingGrade;
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>{{ $r->waktu_selesai ? $r->waktu_selesai->format('d/m/Y H:i') : '-' }}</td>
                    <td><strong>{{ $r->karyawan?->nik ?? '-' }}</strong></td>
                    <td>{{ $r->karyawan?->user?->name ?? ($r->karyawan?->nama ?? '-') }}</td>
                    <td>{{ $r->karyawan?->departemen?->nama ?? '-' }}</td>
                    <td>{{ $r->ujian?->nama_ujian ?? '-' }}</td>
                    <td class="text-center">{{ number_format((float) $r->nilai_pilihan_ganda, 1) }}</td>
                    <td class="text-center">{{ number_format((float) $r->nilai_manual, 1) }}</td>
                    <td class="text-center" style="font-weight: bold; color: #0547D4;">
                        {{ number_format($skor, 1) }}
                    </td>
                    <td class="text-center">
                        @if($isLulus)
                            <span class="badge badge-lulus">LULUS ({{ $skor }})</span>
                        @else
                            <span class="badge badge-gagal">TIDAK LULUS ({{ $skor }})</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 15px; color: #94a3b8;">
                        Tidak ada data hasil ujian yang ditemukan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Signature Block -->
    <table class="signature-table">
        <tr>
            <td>
                <div>Disusun Oleh,</div>
                <div class="signature-space"></div>
                <div class="signature-name">HR Administrator / CBT Proctor</div>
                <div class="signature-role">Human Resources Department</div>
            </td>
            <td>
                <div>Disetujui Oleh,</div>
                <div class="signature-space"></div>
                <div class="signature-name">HR &amp; GA Manager</div>
                <div class="signature-role">PT Donlim Electronics Indonesia</div>
            </td>
        </tr>
    </table>

    <!-- Footer Note -->
    <div class="footer-note">
        Dokumen rekapitulasi ini dikeluarkan secara resmi melalui Portal CBT PT Donlim Electronics Indonesia pada {{ now()->translatedFormat('d F Y H:i:s') }} WIB.
    </div>

</body>
</html>
