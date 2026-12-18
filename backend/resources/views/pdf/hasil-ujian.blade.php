<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Hasil Evaluasi Ujian CBT - {{ $hasil->karyawan?->user?->name ?? 'Peserta' }}</title>
    <style>
        @page {
            margin: 12mm 14mm 14mm 14mm;
        }

        body {
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
            padding: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Header section */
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

        /* Section styling */
        .section-title {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            color: #0f172a;
            margin-top: 14px;
            margin-bottom: 6px;
            padding-left: 6px;
            border-left: 3px solid #FB9704;
        }

        /* Info meta table */
        .info-table {
            width: 100%;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            margin-bottom: 12px;
        }

        .info-table td {
            padding: 5px 8px;
            vertical-align: top;
            font-size: 10px;
        }

        .info-label {
            color: #64748b;
            width: 25%;
            font-weight: 500;
        }

        .info-value {
            color: #0f172a;
            font-weight: bold;
            width: 25%;
        }

        /* Score Summary Box */
        .score-box-table {
            width: 100%;
            margin-bottom: 14px;
            border: 1px solid #cbd5e1;
        }

        .score-box-table td {
            text-align: center;
            padding: 8px 4px;
            border: 1px solid #cbd5e1;
        }

        .score-header {
            background-color: #f1f5f9;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            color: #475569;
        }

        .score-number {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 3px;
        }

        .score-total {
            font-size: 20px;
            font-weight: bold;
            color: #0547D4;
            margin-top: 2px;
        }

        /* Status Badge */
        .badge {
            display: inline-block;
            padding: 3px 8px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            border-radius: 3px;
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



        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        /* Signatures block */
        .signature-table {
            width: 100%;
            margin-top: 25px;
            page-break-inside: avoid;
        }

        .signature-table td {
            width: 33.33%;
            text-align: center;
            vertical-align: top;
            font-size: 9.5px;
            padding: 0 10px;
        }

        .signature-space {
            height: 55px;
        }

        .signature-name {
            font-weight: bold;
            border-top: 1px solid #94a3b8;
            padding-top: 4px;
            color: #0f172a;
        }

        .signature-role {
            font-size: 8.5px;
            color: #64748b;
        }

        /* Footer */
        .footer-note {
            margin-top: 20px;
            font-size: 8px;
            color: #94a3b8;
            border-top: 1px dashed #cbd5e1;
            padding-top: 5px;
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
                    <img src="{{ $logoBase64 }}" style="height: 28px; width: auto; margin-bottom: 4px;" alt="Donlim Logo">
                @endif
                <div class="company-title">PT Donlim Electronics Indonesia</div>
                <div class="company-subtitle">Human Resources &amp; Talent Development • Computer Based Test Portal</div>
            </td>
            <td style="width: 45%; vertical-align: middle;" class="doc-badge">
                <div class="doc-title">Lembar Hasil Evaluasi CBT</div>
                <div class="doc-ref">No. Dokumen: <strong>CBT-{{ str_pad($hasil->id, 5, '0', STR_PAD_LEFT) }}</strong></div>
                <div class="doc-ref">Waktu Cetak: {{ now()->format('d/m/Y H:i') }} WIB</div>
            </td>
        </tr>
    </table>

    <!-- Profil Peserta & Ujian -->
    <div class="section-title">Informasi Peserta &amp; Sesi Evaluasi</div>
    <table class="info-table">
        <tr>
            <td class="info-label">Nama Peserta</td>
            <td class="info-value">: {{ $hasil->karyawan?->user?->name ?? ($hasil->karyawan?->nama ?? 'Peserta CBT') }}</td>
            <td class="info-label">Modul Ujian</td>
            <td class="info-value">: {{ $hasil->ujian?->nama_ujian ?? '-' }}</td>
        </tr>
        <tr>
            <td class="info-label">NIK / ID Karyawan</td>
            <td class="info-value">: {{ $hasil->karyawan?->nik ?? '-' }}</td>
            <td class="info-label">Kategori Ujian</td>
            <td class="info-value">: {{ $hasil->ujian?->jenis === 'karyawan_baru' ? 'Karyawan Baru / Onboarding' : 'Perorangan / Karyawan' }}</td>
        </tr>
        <tr>
            <td class="info-label">Departemen</td>
            <td class="info-value">: {{ $hasil->karyawan?->departemen?->nama ?? '-' }}</td>
            <td class="info-label">Waktu Mulai</td>
            <td class="info-value">: {{ $hasil->waktu_mulai ? $hasil->waktu_mulai->format('d/m/Y H:i') : '-' }} WIB</td>
        </tr>
        <tr>
            <td class="info-label">Posisi</td>
            <td class="info-value">: {{ $hasil->karyawan?->posisi ?? '-' }}</td>
            <td class="info-label">Waktu Selesai</td>
            <td class="info-value">: {{ $hasil->waktu_selesai ? $hasil->waktu_selesai->format('d/m/Y H:i') : '-' }} WIB</td>
        </tr>
    </table>

    <!-- Ringkasan Hasil & Kelulusan -->
    <div class="section-title">Ringkasan Skor &amp; Hasil Evaluasi</div>
    @php
        $passingGrade = $hasil->ujian?->passing_grade ?? 70;
        $nilaiTotal = (float) $hasil->nilai_total;
        $isLulus = $nilaiTotal >= $passingGrade;
    @endphp
    <table class="score-box-table">
        <tr class="score-header">
            <td style="width: 50%; font-size: 10px; padding: 7px;">NILAI AKHIR TOTAL</td>
            <td style="width: 50%; font-size: 10px; padding: 7px;">STATUS KELULUSAN</td>
        </tr>
        <tr>
            <td style="background-color: #eff6ff; padding: 12px 8px;">
                <div class="score-total" style="font-size: 26px;">{{ number_format($nilaiTotal, 1) }}</div>
                <span style="font-size: 8.5px; color: #2563eb; font-weight: bold;">Skor Evaluasi Kumulatif (Maks: 100)</span>
            </td>
            <td style="padding: 12px 8px; vertical-align: middle;">
                @if($isLulus)
                    <div class="badge badge-lulus" style="font-size: 11px; padding: 5px 12px;">LULUS (PASSED)</div>
                @else
                    <div class="badge badge-gagal" style="font-size: 11px; padding: 5px 12px;">TIDAK LULUS</div>
                @endif
                <div style="font-size: 8.5px; color: #64748b; margin-top: 5px;">
                    {{ $hasil->status === 'selesai_dinilai' ? 'Penilaian Selesai' : ($hasil->status === 'belum_dinilai' ? 'Perlu Dinilai' : 'Sedang Berlangsung') }}
                </div>
            </td>
        </tr>
    </table>



    <!-- Tanda Tangan & Verifikasi -->
    <table class="signature-table">
        <tr>
            <td>
                <div>Peserta Ujian,</div>
                <div class="signature-space"></div>
                <div class="signature-name">{{ $hasil->karyawan?->user?->name ?? 'Peserta' }}</div>
                <div class="signature-role">NIK: {{ $hasil->karyawan?->nik ?? '-' }}</div>
            </td>
            <td>
                <div>Pengawas / Penilai,</div>
                <div class="signature-space"></div>
                <div class="signature-name">{{ $hasil->penilai?->user?->name ?? 'Tim Penguji CBT' }}</div>
                <div class="signature-role">Assessor / Evaluator</div>
            </td>
            <td>
                <div>Mengetahui,</div>
                <div class="signature-space"></div>
                <div class="signature-name">HR &amp; GA Department</div>
                <div class="signature-role">PT Donlim Electronics Indonesia</div>
            </td>
        </tr>
    </table>

    <!-- Footer Note -->
    <div class="footer-note">
        Dokumen ini dikeluarkan dan diverifikasi secara elektronik oleh Sistem HR CBT PT Donlim Electronics Indonesia.<br>
        Dicetak pada: {{ now()->translatedFormat('d F Y H:i:s') }} WIB • ID Dokumen: CBT-{{ $hasil->id }}
    </div>

</body>
</html>
