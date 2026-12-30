@extends('portal.layouts.app')
@php $portalRole = 'peserta'; @endphp
@section('portal_name', 'Portal Peserta')
@section('title', 'Sertifikat Saya')
@section('heading', 'Sertifikat Saya')
@section('user_label', $partner->name)

@php
    $certLabels = [
        'released' => ['Diterbitkan', 'b-success'],
        'expired' => ['Kadaluarsa', 'b-warn'],
        'draft' => ['Draf', 'b-gray'],
        'cancelled' => ['Dibatalkan', 'b-danger'],
    ];
    $typeLabels = [
        'kompetensi' => 'Uji Kompetensi',
        'refreshment' => 'Refreshment',
        'perpanjangan' => 'Perpanjangan',
        'metodologi' => 'Metodologi',
        'gelar_profesi' => 'Gelar Profesi',
    ];
@endphp

@section('content')
<div class="card">
    <h2>Daftar Sertifikat <x-portal.help-tip text="Gunakan tombol Verifikasi QR untuk membuka halaman keaslian sertifikat yang dapat dibagikan ke instansi atau publik." /></h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No. Sertifikat <x-portal.help-tip text="Nomor seri resmi sertifikat yang diterbitkan LSPP." /></th>
                    <th>Skema</th>
                    <th>Jenis</th>
                    <th>Berlaku Sampai</th>
                    <th>Status</th>
                    <th>QR Publik</th>
                </tr>
            </thead>
            <tbody>
            @forelse($certificates as $cert)
                @php [$cLabel, $cClass] = $certLabels[$cert->status] ?? [$cert->status, 'b-gray']; @endphp
                <tr>
                    <td class="mono">{{ $cert->code ?: '—' }}</td>
                    <td>{{ $cert->certificationScheme?->name ?? '—' }}</td>
                    <td>{{ $typeLabels[$cert->certificate_type] ?? ($cert->certificate_type ?: '—') }}</td>
                    <td>{{ $cert->expires_at?->format('d M Y') ?? '—' }}</td>
                    <td><span class="badge {{ $cClass }}">{{ $cLabel }}</span></td>
                    <td><a class="btn btn-sm btn-outline" target="_blank" href="{{ route('certificates.verify', ['token' => $cert->verification_token]) }}">Verifikasi QR</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Belum ada sertifikat.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $certificates->links() }}</div>
</div>
@endsection
