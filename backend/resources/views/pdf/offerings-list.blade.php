<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Data Offering — {{ $companyName }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1e293b; margin: 20px 24px; }
        .header { border-bottom: 2px solid #1d4ed8; padding-bottom: 8px; margin-bottom: 14px; }
        .company { font-size: 14px; font-weight: bold; color: #0f172a; }
        .subtitle { font-size: 10px; color: #475569; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #1e3a8a; color: #ffffff; text-align: left; padding: 6px 7px; font-size: 9px; border: 1px solid #1e3a8a; }
        td { padding: 5px 7px; border: 1px solid #cbd5e1; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        .num { text-align: right; white-space: nowrap; }
        .badge { font-weight: bold; text-transform: uppercase; font-size: 8.5px; }
        .footer { margin-top: 16px; font-size: 8.5px; color: #64748b; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">{{ $companyName }} — Rekap Data Offering</div>
        <div class="subtitle">Dicetak pada: {{ now('Asia/Jakarta')->format('d M Y, H:i') }} WIB &middot; Total: {{ $offerings->count() }} data</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Kandidat</th>
                <th>Tgl Offering</th>
                <th>Posisi</th>
                <th class="num">Gaji Pokok</th>
                <th class="num">Tunjangan</th>
                <th class="num">Tunj. Kinerja</th>
                <th class="num">Total Kompensasi</th>
                <th>Komponen Lain</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($offerings as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->kode_offering }}</td>
                    <td>{{ $item->lamaran?->nama_lengkap ?? '-' }}</td>
                    <td>{{ $item->tanggal_offering?->format('d M Y') ?? '-' }}</td>
                    <td>{{ $item->posisi }}</td>
                    <td class="num">Rp {{ number_format((float) $item->gaji_pokok, 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format((float) $item->tunjangan, 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format((float) $item->tunjangan_kinerja, 0, ',', '.') }}</td>
                    <td class="num"><strong>Rp {{ number_format((float) $item->total_kompensasi, 0, ',', '.') }}</strong></td>
                    <td>{{ $item->komponen_lain ?: '-' }}</td>
                    <td class="badge">{{ strtoupper((string) $item->status) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" style="text-align: center; padding: 16px; color: #64748b;">Belum ada data offering.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        {{ $companyName }} &middot; {{ $companyAddress }}
    </div>
</body>
</html>
