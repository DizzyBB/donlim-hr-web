<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Offering Letter — {{ $offering->kode_offering }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; line-height: 1.55; margin: 28px 34px; }
        .header { border-bottom: 2.5px solid #1d4ed8; padding-bottom: 12px; margin-bottom: 20px; }
        .company { font-size: 16px; font-weight: bold; color: #0f172a; letter-spacing: 0.3px; }
        .address { font-size: 10px; color: #475569; margin-top: 2px; }
        .doc-title { text-align: center; margin: 18px 0 14px; }
        .doc-title h1 { font-size: 15px; margin: 0; color: #0f172a; text-transform: uppercase; letter-spacing: 1px; }
        .doc-title p { font-size: 10px; color: #64748b; margin: 4px 0 0; }
        table.info { width: 100%; border-collapse: collapse; margin: 14px 0; }
        table.info td { padding: 6px 8px; border: 1px solid #cbd5e1; vertical-align: top; }
        table.info td.label { width: 34%; background: #f8fafc; font-weight: bold; color: #334155; }
        .highlight { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 6px; padding: 10px 12px; margin: 14px 0; }
        .signatures { width: 100%; margin-top: 38px; border-collapse: collapse; }
        .signatures td { width: 50%; vertical-align: top; text-align: center; }
        .sig-space { height: 58px; }
        .footer { margin-top: 28px; font-size: 9px; color: #94a3b8; text-align: center; border-top: 1px solid #e2e8f0; padding-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">{{ $companyName }}</div>
        <div class="address">{{ $companyAddress }}</div>
    </div>

    <div class="doc-title">
        <h1>Surat Penawaran Kerja (Offering Letter)</h1>
        <p>Nomor: {{ $offering->kode_offering }} &middot; Tanggal: {{ ($offering->tanggal_offering ?? now('Asia/Jakarta'))->format('d F Y') }}</p>
    </div>

    <p>Kepada Yth.<br>
        <strong>{{ $offering->lamaran?->nama_lengkap ?? '-' }}</strong><br>
        NIK: {{ $offering->lamaran?->nik ?? '-' }}<br>
        Email / HP: {{ $offering->lamaran?->email ?? '-' }} / {{ $offering->lamaran?->no_hp ?? '-' }}
    </p>

    <p>Dengan hormat,</p>
    <p>Berdasarkan hasil rangkaian seleksi rekrutmen yang telah Anda jalani, dengan senang hati kami menyampaikan penawaran kerja resmi dari <strong>{{ $companyName }}</strong> dengan rincian sebagai berikut:</p>

    <table class="info">
        <tr>
            <td class="label">Posisi</td>
            <td><strong>{{ $offering->posisi }}</strong></td>
        </tr>
        <tr>
            <td class="label">Departemen</td>
            <td>{{ $offering->departemen?->nama ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Status / Jenis Kontrak</td>
            <td>
                {{ $offering->jenis_kontrak }}
                @if ($offering->lama_kontrak_bulan)
                    ({{ $offering->lama_kontrak_bulan }} Bulan)
                @endif
            </td>
        </tr>
        <tr>
            <td class="label">Lokasi Kerja</td>
            <td>{{ $offering->lokasi_kerja ?: $companyAddress }}</td>
        </tr>
        <tr>
            <td class="label">Tanggal Mulai Kerja</td>
            <td>{{ $offering->tanggal_mulai_kerja?->format('d F Y') ?? 'Menunggu konfirmasi HRD' }}</td>
        </tr>
        <tr>
            <td class="label">Gaji Pokok</td>
            <td>Rp {{ number_format((float) $offering->gaji_pokok, 0, ',', '.') }} / bulan</td>
        </tr>
        <tr>
            <td class="label">Tunjangan</td>
            <td>Rp {{ number_format((float) $offering->tunjangan, 0, ',', '.') }} / bulan</td>
        </tr>
        @if ((float) $offering->tunjangan_kinerja > 0)
            <tr>
                <td class="label">Tunjangan Kinerja</td>
                <td>Rp {{ number_format((float) $offering->tunjangan_kinerja, 0, ',', '.') }} / bulan</td>
            </tr>
        @endif
        @if (filled($offering->komponen_lain))
            <tr>
                <td class="label">Komponen Lain</td>
                <td>{{ $offering->komponen_lain }}</td>
            </tr>
        @endif
        <tr>
            <td class="label">Total Kompensasi Bruto</td>
            <td><strong>Rp {{ number_format((float) $offering->total_kompensasi, 0, ',', '.') }} / bulan</strong></td>
        </tr>
        <tr>
            <td class="label">Batas Konfirmasi Penawaran</td>
            <td>{{ $offering->berlaku_sampai?->format('d F Y') ?? '-' }}</td>
        </tr>
    </table>

    @if ($offering->catatan)
        <div class="highlight">
            <strong>Ketentuan Tambahan:</strong><br>
            {!! nl2br(e($offering->catatan)) !!}
        </div>
    @endif

    <p>Apabila Anda menyetujui penawaran ini, mohon menandatangani surat ini dan mengembalikannya kepada tim HRD sebelum tanggal batas konfirmasi. Kami menantikan kontribusi terbaik Anda bersama {{ $companyName }}.</p>

    <table class="signatures">
        <tr>
            <td>
                Hormat kami,<br>
                <strong>{{ $companyName }}</strong>
                <div class="sig-space"></div>
                <strong>{{ $hrSignatory }}</strong><br>
                Human Resources Department
            </td>
            <td>
                Menyetujui,<br>
                <strong>Kandidat</strong>
                <div class="sig-space"></div>
                <strong>{{ $offering->lamaran?->nama_lengkap ?? '________________' }}</strong><br>
                Tanggal: ____ / ____ / ________
            </td>
        </tr>
    </table>

    <div class="footer">
        Dokumen ini diterbitkan secara resmi oleh sistem HRIS {{ $companyName }} &middot; {{ $offering->kode_offering }}
    </div>
</body>
</html>
