@extends('portal.layouts.app')
@php $portalRole = 'pic'; @endphp
@section('portal_name', 'Portal PIC')
@section('title', 'Detail Invoice')
@section('heading', 'Invoice '.$invoice->invoice_number)
@section('user_label', $pic->institution?->name ?? $pic->name)

@php
    $invLabels = [
        'draft' => ['Draf', 'b-gray'],
        'open' => ['Belum Lunas', 'b-info'],
        'paid' => ['Lunas', 'b-success'],
        'cancelled' => ['Dibatalkan', 'b-danger'],
    ];
    [$iLabel, $iClass] = $invLabels[$invoice->status] ?? [$invoice->status, 'b-gray'];
    $confLabels = [
        'uploaded' => ['Menunggu Verifikasi', 'b-warn'],
        'approved' => ['Disetujui', 'b-success'],
        'rejected' => ['Ditolak', 'b-danger'],
    ];
@endphp

@section('content')
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
        <div>
            <strong>{{ $invoice->activity?->name ?? '—' }}</strong>
            <div class="muted">Tagihan: {{ $invoice->issued_at?->format('d M Y') ?? '—' }} · Jatuh Tempo: {{ $invoice->due_at?->format('d M Y') ?? '—' }}</div>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
            <span class="badge {{ $iClass }}">{{ $iLabel }}</span>
            <a class="btn btn-sm btn-outline" target="_blank" href="{{ route('portal.pic.invoices.print', $invoice) }}">Cetak Invoice</a>
        </div>
    </div>

    <div class="table-wrap" style="margin-top:16px;">
        <table>
            <thead><tr><th>Skema</th><th class="num">Qty</th><th class="num">Harga Satuan</th><th class="num">Subtotal</th></tr></thead>
            <tbody>
            @forelse($invoice->items as $item)
                <tr>
                    <td>{{ $item->certificationScheme?->name ?? '—' }}</td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">Belum ada rincian item.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div class="stats" style="margin-top:18px;margin-bottom:0;">
        <div class="stat"><div class="label">DPP <x-portal.help-tip text="Dasar Pengenaan Pajak = Subtotal + Biaya Admin − Diskon (CR resmi)." /></div><div class="value" style="font-size:20px;">Rp {{ number_format($invoice->tax_base_amount, 0, ',', '.') }}</div></div>
        <div class="stat"><div class="label">PPN ({{ $invoice->ppn_rate }}%)</div><div class="value" style="font-size:20px;">Rp {{ number_format($invoice->ppn_amount, 0, ',', '.') }}</div></div>
        <div class="stat"><div class="label">Total Tagihan</div><div class="value" style="font-size:20px;">Rp {{ number_format($invoice->total_amount, 0, ',', '.') }}</div></div>
        <div class="stat"><div class="label">Net Diterima <x-portal.help-tip text="Nominal bersih setelah dikurangi potongan PPh 23 (jika ada)." /></div><div class="value" style="font-size:20px;">Rp {{ number_format($invoice->net_received_amount, 0, ',', '.') }}</div></div>
    </div>
</div>

@if($invoice->status !== 'paid')
    <div class="card">
        <h2>Kirim Konfirmasi Pembayaran Perusahaan</h2>
        <form method="POST" action="{{ route('portal.pic.invoices.confirmations.store', $invoice) }}">
            @csrf
            <div class="form-grid">
                <div class="field"><label>Nominal Transfer</label><input type="number" name="amount" value="{{ $invoice->net_received_amount > 0 ? $invoice->net_received_amount : $invoice->total_amount }}" required></div>
                <div class="field"><label>Bank Pengirim</label><input type="text" name="sender_bank_name"></div>
                <div class="field"><label>Nama Pengirim</label><input type="text" name="sender_account_name"></div>
                <div class="field"><label>No. Referensi</label><input type="text" name="reference_no"></div>
                <div class="field"><label><input type="checkbox" name="withhold_pph" value="1" style="width:auto;"> Potong PPh 23? <x-portal.help-tip text="Centang bila perusahaan Anda memotong PPh 23 dari total tagihan sebelum transfer." /></label><input type="number" name="pph_amount" value="{{ $invoice->pph_amount }}" placeholder="Nominal PPh"></div>
            </div>
            <button class="btn" style="margin-top:12px;" type="submit">Kirim Konfirmasi Pembayaran</button>
        </form>
    </div>
@endif

<div class="card">
    <h2>Riwayat Konfirmasi Pembayaran</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Tgl Bayar</th><th class="num">Nominal</th><th class="num">PPh</th><th>Referensi</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($invoice->confirmations as $conf)
                @php [$cLabel, $cClass] = $confLabels[$conf->status] ?? [$conf->status, 'b-info']; @endphp
                <tr>
                    <td>{{ $conf->paid_at?->format('d M Y H:i') ?? '—' }}</td>
                    <td class="num">Rp {{ number_format($conf->amount, 0, ',', '.') }}</td>
                    <td class="num">{{ $conf->withhold_pph ? 'Rp '.number_format($conf->pph_amount, 0, ',', '.') : '—' }}</td>
                    <td class="mono">{{ $conf->reference_no ?? '—' }}</td>
                    <td><span class="badge {{ $cClass }}">{{ $cLabel }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">Belum ada konfirmasi pembayaran.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
