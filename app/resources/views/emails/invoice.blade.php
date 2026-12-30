<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Tagihan {{ $invoice->invoice_number }}</title></head>
<body style="font-family: sans-serif; color: #0f172a; line-height: 1.5;">
    <h2>Tagihan Sertifikasi Profesi Perbankan (LSPP)</h2>
    <p>Nomor Invoice: <strong>{{ $invoice->invoice_number }}</strong></p>
    <p>Kepada: <strong>{{ $invoice->institution?->name ?? $invoice->customer?->name ?? '-' }}</strong></p>
    <p>Kegiatan: {{ $invoice->activity?->name ?? '-' }}</p>
    <p>Tanggal Jatuh Tempo: {{ $invoice->due_at?->format('d M Y') ?? '-' }}</p>
    <hr>
    <p>Subtotal: Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</p>
    <p>Biaya Admin: Rp {{ number_format($invoice->admin_fee, 0, ',', '.') }}</p>
    <p>Diskon: Rp {{ number_format($invoice->discount_amount, 0, ',', '.') }}</p>
    <p>DPP: Rp {{ number_format($invoice->tax_base_amount, 0, ',', '.') }}</p>
    <p>PPN ({{ $invoice->ppn_rate }}%): Rp {{ number_format($invoice->ppn_amount, 0, ',', '.') }}</p>
    <p><strong>Total Tagihan: Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}</strong></p>
    <p><em>Terbilang: {{ $invoice->terbilang }}</em></p>
</body>
</html>
