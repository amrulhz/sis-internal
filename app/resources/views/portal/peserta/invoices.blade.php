@extends('portal.layouts.app')
@php $portalRole = 'peserta'; @endphp
@section('portal_name', 'Portal Peserta')
@section('title', 'Tagihan Pribadi')
@section('heading', 'Tagihan Pribadi')
@section('user_label', $partner->name)

@php
    $invLabels = [
        'draft' => ['Draf', 'b-gray'],
        'open' => ['Belum Lunas', 'b-info'],
        'paid' => ['Lunas', 'b-success'],
        'cancelled' => ['Dibatalkan', 'b-danger'],
    ];
@endphp

@section('content')
@forelse($invoices as $inv)
    @php [$iLabel, $iClass] = $invLabels[$inv->status] ?? [$inv->status, 'b-gray']; @endphp
    <div class="card">
        <div style="display:flex;justify-content:space-between;align-items:start;gap:12px;flex-wrap:wrap;">
            <div>
                <h2 style="margin-bottom:4px;">{{ $inv->invoice_number }} <x-portal.help-tip text="Tagihan pribadi atas nama Anda. Setelah transfer, kirim konfirmasi di bawah agar diverifikasi tim keuangan." /></h2>
                <div class="muted">{{ $inv->activity?->name ?? '—' }} · Jatuh Tempo: {{ $inv->due_at?->format('d M Y') ?? '—' }}</div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:18px;font-weight:700;font-variant-numeric:tabular-nums;">Rp {{ number_format($inv->total_amount, 0, ',', '.') }}</div>
                <span class="badge {{ $iClass }}">{{ $iLabel }}</span>
            </div>
        </div>
        @if($inv->status !== 'paid')
            <form method="POST" action="{{ route('portal.peserta.invoices.confirmations.store', $inv) }}" style="margin-top:16px;">
                @csrf
                <div class="form-grid">
                    <div class="field"><label>Nominal Transfer</label><input type="number" name="amount" value="{{ $inv->total_amount }}" required></div>
                    <div class="field"><label>Bank Pengirim</label><input type="text" name="sender_bank_name" placeholder="BCA / Mandiri"></div>
                    <div class="field"><label>Nama Pengirim</label><input type="text" name="sender_account_name"></div>
                    <div class="field"><label>No. Referensi <x-portal.help-tip text="Nomor referensi atau bukti transfer dari m-banking / slip bank." /></label><input type="text" name="reference_no"></div>
                </div>
                <button class="btn btn-sm" style="margin-top:10px;" type="submit">Kirim Konfirmasi Pembayaran</button>
            </form>
        @endif
    </div>
@empty
    <div class="card"><p class="muted" style="margin:0;">Belum ada tagihan pribadi.</p></div>
@endforelse
<div class="pager">{{ $invoices->links() }}</div>
@endsection
