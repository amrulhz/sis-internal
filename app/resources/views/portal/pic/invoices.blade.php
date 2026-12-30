@extends('portal.layouts.app')
@php $portalRole = 'pic'; @endphp
@section('portal_name', 'Portal PIC')
@section('title', 'Invoice Perusahaan')
@section('heading', 'Daftar Invoice Perusahaan')
@section('user_label', $pic->institution?->name ?? $pic->name)

@php
    $invLabels = [
        'draft' => ['Draf', 'b-gray'],
        'open' => ['Belum Lunas', 'b-info'],
        'paid' => ['Lunas', 'b-success'],
        'cancelled' => ['Dibatalkan', 'b-danger'],
    ];
@endphp

@section('content')
<div class="card">
    <h2>Tagihan Perusahaan <x-portal.help-tip text="Total tagihan sudah dihitung sesuai rumus CR resmi: DPP = Subtotal + Biaya Admin − Diskon, ditambah PPN 11%." /></h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>No. Invoice</th><th>Kegiatan</th><th>Bidang</th><th>Tgl Tagihan</th><th>Jatuh Tempo</th><th class="num">Total</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($invoices as $inv)
                @php [$iLabel, $iClass] = $invLabels[$inv->status] ?? [$inv->status, 'b-gray']; @endphp
                <tr>
                    <td class="mono">{{ $inv->invoice_number }}</td>
                    <td>{{ $inv->activity?->name ?? '—' }}</td>
                    <td>{{ $inv->fieldOfTest?->code ?? '—' }}</td>
                    <td>{{ $inv->issued_at?->format('d M Y') ?? '—' }}</td>
                    <td>{{ $inv->due_at?->format('d M Y') ?? '—' }}</td>
                    <td class="num">Rp {{ number_format($inv->total_amount, 0, ',', '.') }}</td>
                    <td><span class="badge {{ $iClass }}">{{ $iLabel }}</span></td>
                    <td style="white-space:nowrap;">
                        <a class="btn btn-sm btn-outline" href="{{ route('portal.pic.invoices.show', $inv) }}">Detail</a>
                        <a class="btn btn-sm btn-outline" target="_blank" href="{{ route('portal.pic.invoices.print', $inv) }}">Cetak</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="empty">Belum ada invoice.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $invoices->links() }}</div>
</div>
@endsection
