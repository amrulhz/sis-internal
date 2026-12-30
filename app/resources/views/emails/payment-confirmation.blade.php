<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Konfirmasi Pembayaran</title></head>
<body style="font-family: sans-serif; color: #0f172a; line-height: 1.5;">
    <h2>Konfirmasi Pembayaran Diterima</h2>
    <p>Pembayaran untuk invoice <strong>{{ $confirmation->invoice?->invoice_number ?? '-' }}</strong> telah kami verifikasi.</p>
    <p>Nominal: <strong>Rp {{ number_format($confirmation->amount, 0, ',', '.') }}</strong></p>
    <p>Tanggal Pembayaran: {{ $confirmation->paid_at?->format('d M Y H:i') ?? '-' }}</p>
    <p>No. Referensi: {{ $confirmation->reference_no ?? '-' }}</p>
    <p>Terima kasih atas kerja sama Anda.</p>
</body>
</html>
