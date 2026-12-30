@extends('portal.layouts.app')
@php $portalRole = 'pic'; @endphp
@section('portal_name', 'Portal PIC')
@section('title', 'Hasil Uji Pegawai')
@section('heading', 'Hasil Uji Pegawai')
@section('user_label', $pic->institution?->name ?? $pic->name)

@php
    $resultLabels = [
        'competent' => ['Kompeten', 'b-success'],
        'not_competent' => ['Belum Kompeten', 'b-danger'],
        'absent' => ['Absen', 'b-warn'],
        'rescheduled' => ['Dijadwalkan Ulang', 'b-info'],
        'not_continued' => ['Tidak Dilanjutkan', 'b-warn'],
        'aborted' => ['Gugur', 'b-danger'],
    ];
@endphp

@section('content')
<div class="card">
    <h2>Rekap Hasil Uji <x-portal.help-tip text="Nilai angka hanya ditampilkan setelah hasil ujian disetujui dan dibuka oleh admin LSPP." /></h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>NIA</th><th>Nama</th><th>Kegiatan</th><th>Skema</th><th class="num">Nilai</th><th>Status</th></tr></thead>
            <tbody>
            @forelse($results as $res)
                @php [$rLabel, $rClass] = $resultLabels[$res->status] ?? [$res->status, 'b-gray']; @endphp
                <tr>
                    <td class="mono">{{ $res->partner?->nia ?? '—' }}</td>
                    <td><strong>{{ $res->partner?->name ?? '—' }}</strong></td>
                    <td>{{ $res->activity?->name ?? '—' }}</td>
                    <td>{{ $res->certificationScheme?->name ?? '—' }}</td>
                    <td class="num">{{ $res->is_visible ? number_format($res->score, 2) : '—' }}</td>
                    <td><span class="badge {{ $rClass }}">{{ $rLabel }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Belum ada hasil uji pegawai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $results->links() }}</div>
</div>
@endsection
