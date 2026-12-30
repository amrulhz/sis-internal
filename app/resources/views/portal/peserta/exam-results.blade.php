@extends('portal.layouts.app')
@php $portalRole = 'peserta'; @endphp
@section('portal_name', 'Portal Peserta')
@section('title', 'Hasil Uji')
@section('heading', 'Hasil Uji & Transkrip')
@section('user_label', $partner->name)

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
    <h2>Riwayat Hasil Ujian <x-portal.help-tip text="Nilai dan standar lulus hanya tampil apabila sudah disetujui dan dibuka oleh admin LSPP." /></h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kegiatan</th>
                    <th>Skema</th>
                    <th class="num">Nilai</th>
                    <th class="num">Standar <x-portal.help-tip text="Nilai minimal agar peserta dinyatakan Kompeten." /></th>
                    <th>Status</th>
                    <th>Transkrip <x-portal.help-tip text="Rincian nilai per unit kompetensi dan predikat ujian." /></th>
                </tr>
            </thead>
            <tbody>
            @forelse($results as $res)
                @php [$rLabel, $rClass] = $resultLabels[$res->status] ?? [$res->status, 'b-gray']; @endphp
                <tr>
                    <td><strong>{{ $res->activity?->name ?? '—' }}</strong></td>
                    <td>{{ $res->certificationScheme?->name ?? '—' }}</td>
                    <td class="num">{{ $res->is_visible ? number_format($res->score, 2) : '—' }}</td>
                    <td class="num">{{ $res->is_visible ? number_format($res->standard_score, 2) : '—' }}</td>
                    <td><span class="badge {{ $rClass }}">{{ $rLabel }}</span></td>
                    <td><a class="btn btn-sm btn-outline" href="{{ route('portal.peserta.transcript', $res) }}">Lihat Transkrip</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Belum ada hasil uji.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $results->links() }}</div>
</div>
@endsection
