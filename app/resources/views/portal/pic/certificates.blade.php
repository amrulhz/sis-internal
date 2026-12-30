@extends('portal.layouts.app')
@php $portalRole = 'pic'; @endphp
@section('portal_name', 'Portal PIC')
@section('title', 'Sertifikat Pegawai')
@section('heading', 'Sertifikat Pegawai')
@section('user_label', $pic->institution?->name ?? $pic->name)

@php
    $certLabels = [
        'released' => ['Diterbitkan', 'b-success'],
        'expired' => ['Kadaluarsa', 'b-warn'],
        'draft' => ['Draf', 'b-gray'],
        'cancelled' => ['Dibatalkan', 'b-danger'],
    ];
@endphp

@section('content')
<div class="card">
    <h2>Daftar Sertifikat Pegawai <x-portal.help-tip text="Klik Verifikasi untuk memeriksa keaslian sertifikat melalui halaman QR publik LSPP." /></h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>No. Sertifikat</th><th>NIA</th><th>Nama</th><th>Skema</th><th>Berlaku Sampai</th><th>Status</th><th>QR</th></tr></thead>
            <tbody>
            @forelse($certificates as $cert)
                @php [$cLabel, $cClass] = $certLabels[$cert->status] ?? [$cert->status, 'b-gray']; @endphp
                <tr>
                    <td class="mono">{{ $cert->code ?: '—' }}</td>
                    <td class="mono">{{ $cert->partner?->nia ?? '—' }}</td>
                    <td><strong>{{ $cert->partner?->name ?? '—' }}</strong></td>
                    <td>{{ $cert->certificationScheme?->name ?? '—' }}</td>
                    <td>{{ $cert->expires_at?->format('d M Y') ?? '—' }}</td>
                    <td><span class="badge {{ $cClass }}">{{ $cLabel }}</span></td>
                    <td><a class="btn btn-sm btn-outline" target="_blank" href="{{ route('certificates.verify', ['token' => $cert->verification_token]) }}">Verifikasi</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Belum ada sertifikat pegawai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $certificates->links() }}</div>
</div>
@endsection
