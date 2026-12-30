@extends('portal.layouts.app')
@php $portalRole = 'pic'; @endphp
@section('portal_name', 'Portal PIC')
@section('title', 'Dashboard PIC')
@section('heading', 'Dashboard PIC Institusi')
@section('user_label', $pic->name.' · '.($pic->institution?->name ?? ''))

@php
    $statusLabels = [
        'registered' => ['Terdaftar', 'b-info'],
        'approved' => ['Disetujui', 'b-info'],
        'attend' => ['Hadir', 'b-success'],
        'absence' => ['Tidak Hadir', 'b-danger'],
        'cancelled' => ['Dibatalkan', 'b-danger'],
        'rejected' => ['Ditolak', 'b-danger'],
    ];
    $invLabels = [
        'draft' => ['Draf', 'b-gray'],
        'open' => ['Belum Lunas', 'b-info'],
        'paid' => ['Lunas', 'b-success'],
        'cancelled' => ['Dibatalkan', 'b-danger'],
    ];
@endphp

@section('content')
<div class="stats">
    <div class="stat"><div class="label">Pegawai / Asesi</div><div class="value">{{ $stats['employees'] }}</div></div>
    <div class="stat"><div class="label">Pendaftaran Kegiatan</div><div class="value">{{ $stats['enrollments'] }}</div></div>
    <div class="stat"><div class="label">Invoice Belum Lunas</div><div class="value">{{ $stats['unpaid_invoices'] }}</div></div>
    <div class="stat"><div class="label">Sertifikat Aktif</div><div class="value">{{ $stats['active_certificates'] }}</div></div>
    <div class="stat"><div class="label">Notifikasi Baru</div><div class="value">{{ $stats['unread_notifications'] }}</div></div>
</div>

<div class="card">
    <h2>Pendaftaran Pegawai Terbaru <x-portal.help-tip text="Daftar pegawai dari institusi Anda yang terakhir didaftarkan pada kegiatan sertifikasi." /></h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>NIA <x-portal.help-tip text="Nomor Induk Asesi 7 digit." /></th><th>Nama</th><th>Kegiatan</th><th>Skema</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($recentEnrollments as $row)
                @php [$sLabel, $sClass] = $statusLabels[$row->status] ?? [$row->status, 'b-gray']; @endphp
                <tr>
                    <td class="mono">{{ $row->partner?->nia ?? '—' }}</td>
                    <td><strong>{{ $row->partner?->name ?? '—' }}</strong></td>
                    <td>{{ $row->activity?->name ?? '—' }}</td>
                    <td>{{ $row->certificationScheme?->name ?? '—' }}</td>
                    <td><span class="badge {{ $sClass }}">{{ $sLabel }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">Belum ada pendaftaran pegawai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2>Invoice Terbaru</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>No. Invoice</th><th>Bidang</th><th>Tgl Tagihan</th><th class="num">Total</th><th>Status</th><th>Detail</th></tr></thead>
            <tbody>
            @forelse($recentInvoices as $inv)
                @php [$iLabel, $iClass] = $invLabels[$inv->status] ?? [$inv->status, 'b-gray']; @endphp
                <tr>
                    <td class="mono">{{ $inv->invoice_number }}</td>
                    <td>{{ $inv->fieldOfTest?->code ?? '—' }}</td>
                    <td>{{ $inv->issued_at?->format('d M Y') ?? '—' }}</td>
                    <td class="num">Rp {{ number_format($inv->total_amount, 0, ',', '.') }}</td>
                    <td><span class="badge {{ $iClass }}">{{ $iLabel }}</span></td>
                    <td><a class="btn btn-sm btn-outline" href="{{ route('portal.pic.invoices.show', $inv) }}">Detail</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Belum ada invoice.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
