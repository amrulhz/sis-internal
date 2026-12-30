@extends('portal.layouts.app')
@php $portalRole = 'peserta'; @endphp
@section('portal_name', 'Portal Peserta')
@section('title', 'Transkrip Nilai')
@section('heading', 'Transkrip Nilai')
@section('user_label', $partner->name)

@section('content')
<div class="card">
    <h2>{{ $examResult->certificationScheme?->name ?? 'Transkrip Hasil Uji' }}</h2>
    <p class="muted">Kegiatan: {{ $examResult->activity?->name ?? '-' }} | Status: <strong>{{ $examResult->status }}</strong></p>
    @if($transcript)
        <div class="stats">
            <div class="stat"><div class="label">Skor Keseluruhan</div><div class="value">{{ number_format($transcript->overall_score, 2) }}</div></div>
            <div class="stat"><div class="label">Predikat</div><div class="value" style="font-size:22px;">{{ $transcript->predicate ?? '-' }}</div></div>
        </div>

        <h3>Rincian per Unit Kompetensi</h3>
        <table>
            <thead><tr><th>Kode Unit</th><th>Nama Unit</th><th>Skor</th><th>Grade</th></tr></thead>
            <tbody>
            @foreach($transcript->unitScores as $u)
                <tr>
                    <td>{{ $u->unit_code ?? $u->competencyUnit?->code ?? '-' }}</td>
                    <td>{{ $u->competencyUnit?->name ?? '-' }}</td>
                    <td>{{ number_format($u->score, 2) }}</td>
                    <td><span class="badge b-info">{{ $u->grade ?? '-' }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <h3 style="margin-top:20px;">Rincian per Jenis Soal</h3>
        <table>
            <thead><tr><th>Jenis Soal</th><th>Skor</th><th>Grade</th></tr></thead>
            <tbody>
            @foreach($transcript->questionTypeScores as $qt)
                <tr>
                    <td>{{ $qt->questionType?->name ?? '-' }}</td>
                    <td>{{ number_format($qt->score, 2) }}</td>
                    <td><span class="badge b-info">{{ $qt->grade ?? '-' }}</span></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @else
        <p class="muted">Belum ada rincian jawaban untuk membentuk transkrip nilai.</p>
    @endif
    <div style="margin-top:16px;"><a class="btn btn-outline" href="{{ route('portal.peserta.exam-results') }}">← Kembali</a></div>
</div>
@endsection
