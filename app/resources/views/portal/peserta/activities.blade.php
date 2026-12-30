@extends('portal.layouts.app')
@php $portalRole = 'peserta'; @endphp
@section('portal_name', 'Portal Peserta')
@section('title', 'Kegiatan Saya')
@section('heading', 'Kegiatan & Pendaftaran')
@section('user_label', $partner->name)

@php
    $statusLabels = [
        'registered' => ['Terdaftar', 'b-info'],
        'approved' => ['Disetujui', 'b-info'],
        'attend' => ['Hadir', 'b-success'],
        'absence' => ['Tidak Hadir', 'b-danger'],
        'cancelled' => ['Dibatalkan', 'b-danger'],
        'rejected' => ['Ditolak', 'b-danger'],
    ];
@endphp

@section('content')
<div class="card">
    <h2>Riwayat Pendaftaran Saya <x-portal.help-tip text="Daftar seluruh kegiatan yang pernah atau sedang Anda ikuti. Pembatalan mandiri hanya tersedia sebelum hari pelaksanaan." /></h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kegiatan</th>
                    <th>Sesi</th>
                    <th>Skema</th>
                    <th>Metode <x-portal.help-tip text="Tanda DPT berarti peserta juga mengikuti Daftar Pertanyaan Tertulis / Ujian Tertulis." /></th>
                    <th>Tgl Uji</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($enrollments as $row)
                @php [$sLabel, $sClass] = $statusLabels[$row->status] ?? [$row->status, 'b-gray']; @endphp
                <tr>
                    <td><strong>{{ $row->activity?->name ?? '—' }}</strong></td>
                    <td>{{ $row->session?->name ?? '—' }}</td>
                    <td>{{ $row->certificationScheme?->name ?? '—' }}</td>
                    <td>
                        {{ $row->testMethod?->code ?? '—' }}
                        @if($row->is_dpt)<span class="badge b-info">DPT</span>@endif
                    </td>
                    <td>{{ $row->exam_date?->format('d M Y') ?? '—' }}</td>
                    <td><span class="badge {{ $sClass }}">{{ $sLabel }}</span></td>
                    <td>
                        @if(in_array($row->status, ['registered', 'approved'], true))
                            <form method="POST" action="{{ route('portal.peserta.activities.cancel', $row) }}" onsubmit="return confirm('Batalkan pendaftaran ini?')">
                                @csrf
                                <button class="btn btn-sm btn-danger" type="submit">Batalkan</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Belum ada pendaftaran kegiatan.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $enrollments->links() }}</div>
</div>

<div class="card">
    <h2>Kegiatan Publik Mendatang <x-portal.help-tip text="Kegiatan terbuka yang dapat Anda daftar secara mandiri." /></h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kegiatan</th><th>Tgl Uji</th><th>TUK / Kota</th><th>Daftar Sesi & Skema</th></tr></thead>
            <tbody>
            @forelse($openActivities as $act)
                <tr>
                    <td>
                        <strong>{{ $act->name }}</strong>
                        <span class="subtext">{{ $act->activity_type === 'refreshment' ? 'Sertifikasi Ulang / Refreshment' : 'Uji Kompetensi' }}</span>
                    </td>
                    <td>{{ $act->exam_at?->format('d M Y') }}</td>
                    <td>
                        {{ $act->tukLocation?->name ?? '—' }}
                        <span class="subtext">{{ $act->city?->name ?? '' }}</span>
                    </td>
                    <td>
                        @foreach($act->schemes as $sch)
                            <form method="POST" action="{{ route('portal.peserta.activities.register') }}" style="display:flex;gap:8px;align-items:center;margin-bottom:6px;flex-wrap:wrap;">
                                @csrf
                                <input type="hidden" name="activity_id" value="{{ $act->id }}">
                                <input type="hidden" name="activity_session_id" value="{{ $sch->activity_session_id }}">
                                <input type="hidden" name="activity_scheme_id" value="{{ $sch->id }}">
                                <span style="font-size:12.5px;">{{ $sch->certificationScheme?->name }} ({{ $sch->testMethod?->code }})</span>
                                <button type="submit" class="btn btn-sm">Daftar</button>
                            </form>
                        @endforeach
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="empty">Belum ada kegiatan publik mendatang.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
