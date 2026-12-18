<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kode Verifikasi Pendaftaran</title>
</head>
<body style="font-family: Arial, sans-serif; background:#f4f7fb; padding:24px; color:#0f172a;">
    <div style="max-width:520px; margin:0 auto; background:#ffffff; border-radius:16px; padding:28px; border:1px solid #e2e8f0;">
        <h2 style="margin:0 0 12px; color:#0547d4;">Verifikasi Email Kandidat — Donlim HR</h2>
        <p style="margin:0 0 16px; font-size:14px; line-height:1.6;">
            Halo <strong>{{ $candidateName }}</strong>,<br>
            Gunakan kode verifikasi 6 digit di bawah ini untuk menyelesaikan pendaftaran akun Portal Kandidat Anda:
        </p>
        <div style="text-align:center; margin:24px 0; padding:16px; background:#eff6ff; border:1px dashed #3b82f6; border-radius:12px;">
            <span style="font-size:32px; font-weight:700; letter-spacing:8px; color:#0547d4;">{{ $code }}</span>
        </div>
        <p style="margin:0 0 8px; font-size:12px; color:#475569;">
            Kode ini berlaku selama <strong>10 menit</strong>. Jangan bagikan kode ini kepada siapa pun.
        </p>
        <p style="margin:0; font-size:12px; color:#94a3b8;">
            Jika Anda tidak merasa mendaftar di Portal Kandidat Donlim HR, abaikan email ini.
        </p>
    </div>
</body>
</html>
