<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Aktivasi / Reset Kata Sandi</title></head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #0f172a; line-height: 1.6;">
    <h2>Aktivasi / Reset Kata Sandi — Portal SIS LSPP</h2>
    <p>Halo <strong>{{ $recipientName }}</strong>,</p>
    <p>Kami menerima permintaan aktivasi atau pengaturan ulang kata sandi untuk akun <strong>{{ $accountTypeLabel }}</strong> Anda.</p>
    <p>
        <a href="{{ $resetUrl }}" style="display:inline-block;padding:10px 18px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;">
            Atur Kata Sandi Baru
        </a>
    </p>
    <p style="font-size:13px;color:#64748b;">Tautan ini berlaku selama 60 menit dan hanya dapat digunakan satu kali. Jika Anda tidak merasa meminta tautan ini, abaikan email ini.</p>
</body>
</html>
