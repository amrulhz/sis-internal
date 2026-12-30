<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pembayaran #{{ $confirmation->id }} — SIS LSPP</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0f172a; margin: 24px auto; max-width: 720px; padding: 0 16px; }
        dl { display: grid; grid-template-columns: 200px 1fr; gap: 10px 14px; font-size: 14px; }
        dt { color: #64748b; }
        dd { margin: 0; font-weight: 600; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 12px;">
        <button onclick="window.print()">Cetak Bukti</button>
    </div>
    <h1>Bukti Konfirmasi Pembayaran</h1>
    <hr>
    <dl>
        <dt>Nomor Invoice</dt>
        <dd>{{ $confirmation->invoice?->invoice_number ?? '-' }}</dd>
        <dt>Institusi / Customer</dt>
        <dd>{{ $confirmation->invoice?->institution?->name ?? $confirmation->invoice?->customer?->name ?? '-' }}</dd>
        <dt>Tanggal Pembayaran</dt>
        <dd>{{ $confirmation->paid_at?->format('d M Y H:i') ?? '-' }}</dd>
        <dt>Jumlah Pembayaran</dt>
        <dd>Rp {{ number_format($confirmation->amount, 0, ',', '.') }}</dd>
        <dt>Potongan PPh</dt>
        <dd>{{ $confirmation->withhold_pph ? 'Ya (Rp '.number_format($confirmation->pph_amount, 0, ',', '.').')' : 'Tidak' }}</dd>
        <dt>No. Referensi</dt>
        <dd>{{ $confirmation->reference_no ?? '-' }}</dd>
        <dt>Bank Pengirim</dt>
        <dd>{{ $confirmation->sender_bank_name ?? '-' }} — {{ $confirmation->sender_account_name ?? '-' }}</dd>
        <dt>Bank Penerima</dt>
        <dd>{{ $confirmation->receiver_bank_name ?? '-' }} — {{ $confirmation->receiver_account_number ?? '-' }}</dd>
        <dt>Status</dt>
        <dd>{{ strtoupper($confirmation->status) }}</dd>
    </dl>
</body>
</html>
