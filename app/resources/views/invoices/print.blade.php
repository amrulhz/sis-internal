<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }} — SIS LSPP</title>
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; color: #0f172a; margin: 24px auto; max-width: 820px; padding: 0 16px; }
        .head { display: flex; justify-content: space-between; align-items: start; border-bottom: 2px solid #0f172a; padding-bottom: 16px; margin-bottom: 20px; }
        h1 { margin: 0; font-size: 22px; }
        .meta p { margin: 3px 0; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; margin: 16px 0; font-size: 13px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #f1f5f9; }
        .num { text-align: right; white-space: nowrap; }
        .totals { width: 340px; margin-left: auto; }
        .totals td { border: none; border-bottom: 1px solid #e2e8f0; padding: 5px 8px; }
        .totals tr.grand td { font-weight: 700; font-size: 15px; border-top: 2px solid #0f172a; }
        .sign { display: flex; justify-content: space-between; margin-top: 40px; font-size: 13px; }
        @media print { .no-print { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom: 12px;">
        <button onclick="window.print()">Cetak Invoice</button>
    </div>
    <div class="head">
        <div>
            <div style="font-size: 12px; color: #64748b; text-transform: uppercase;">Lembaga Sertifikasi Profesi Perbankan (LSPP)</div>
            <h1>INVOICE</h1>
            <div style="font-size: 14px; font-weight: 600;">{{ $invoice->invoice_number }}</div>
        </div>
        <div class="meta" style="text-align: right;">
            <p><strong>Tanggal Tagihan:</strong> {{ $invoice->issued_at?->format('d M Y') ?? '-' }}</p>
            <p><strong>Jatuh Tempo:</strong> {{ $invoice->due_at?->format('d M Y') ?? '-' }}</p>
            <p><strong>Status:</strong> {{ strtoupper($invoice->status) }}</p>
        </div>
    </div>

    <div class="meta">
        <p><strong>Ditagihkan Kepada:</strong> {{ $invoice->institution?->name ?? $invoice->customer?->name ?? '-' }}</p>
        @if($invoice->pic)
            <p><strong>UP / PIC:</strong> {{ $invoice->pic->name }}</p>
        @endif
        <p><strong>Kegiatan:</strong> {{ $invoice->activity?->name ?? '-' }}</p>
        <p><strong>Bidang Uji:</strong> {{ $invoice->fieldOfTest?->name ?? '-' }} | <strong>TUK:</strong> {{ $invoice->tukLocation?->name ?? '-' }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Deskripsi / Skema</th>
                <th class="num">Qty</th>
                <th class="num">Harga Satuan</th>
                <th class="num">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse($invoice->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>
                        {{ $item->certificationScheme?->name ?? '-' }}
                        @if($item->description)<div style="font-size:11px;color:#64748b;">{{ $item->description }}</div>@endif
                    </td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;color:#64748b;">Belum ada rincian item.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="num">Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</td></tr>
        <tr><td>Biaya Admin Tambahan</td><td class="num">Rp {{ number_format($invoice->admin_fee, 0, ',', '.') }}</td></tr>
        <tr><td>Diskon</td><td class="num">(Rp {{ number_format($invoice->discount_amount, 0, ',', '.') }})</td></tr>
        <tr><td>Dasar Pengenaan Pajak (DPP)</td><td class="num">Rp {{ number_format($invoice->tax_base_amount, 0, ',', '.') }}</td></tr>
        <tr><td>PPN ({{ $invoice->ppn_rate }}%)</td><td class="num">Rp {{ number_format($invoice->ppn_amount, 0, ',', '.') }}</td></tr>
        <tr class="grand"><td>Total Tagihan</td><td class="num">Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}</td></tr>
        @if($invoice->pph_amount > 0)
            <tr><td>PPh ({{ $invoice->pph_rate }}%)</td><td class="num">(Rp {{ number_format($invoice->pph_amount, 2, ',', '.') }})</td></tr>
            <tr><td><strong>Net Diterima</strong></td><td class="num"><strong>Rp {{ number_format($invoice->net_received_amount, 0, ',', '.') }}</strong></td></tr>
        @endif
    </table>

    <p style="font-size: 13px;"><strong>Terbilang:</strong> <em>{{ $invoice->terbilang }}</em></p>

    <div class="sign">
        <div>
            @if($invoice->signatory_1_name)
                <p style="margin-bottom: 48px;">{{ $invoice->signatory_1_role }}</p>
                <strong>{{ $invoice->signatory_1_name }}</strong>
            @endif
        </div>
        <div style="text-align: right;">
            @if($invoice->signatory_2_name)
                <p style="margin-bottom: 48px;">{{ $invoice->signatory_2_role }}</p>
                <strong>{{ $invoice->signatory_2_name }}</strong>
            @endif
        </div>
    </div>
</body>
</html>
