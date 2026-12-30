@extends('portal.layouts.app')
@php $portalRole = 'pic'; @endphp
@section('portal_name', 'Portal PIC')
@section('title', 'Kegiatan Institusi')
@section('heading', 'Kegiatan & Pendaftaran Pegawai')
@section('user_label', $pic->institution?->name ?? $pic->name)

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
    <h2>Daftarkan Pegawai ke Kegiatan Publik <x-portal.help-tip text="Pilih pegawai institusi Anda lalu klik Daftarkan pada sesi & skema yang diinginkan." /></h2>
    @forelse($openActivities as $act)
        <div style="border-top:1px solid #e2e8f0;padding:12px 0;">
            <strong>{{ $act->name }}</strong>
            <span class="muted"> · {{ $act->exam_at?->format('d M Y') }} · {{ $act->tukLocation?->name ?? '—' }}</span>
            @foreach($act->schemes as $sch)
                <form method="POST" action="{{ route('portal.pic.activities.enroll') }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:8px;">
                    @csrf
                    <input type="hidden" name="activity_id" value="{{ $act->id }}">
                    <input type="hidden" name="activity_session_id" value="{{ $sch->activity_session_id }}">
                    <input type="hidden" name="activity_scheme_id" value="{{ $sch->id }}">
                    <span style="font-size:12.5px;min-width:220px;">{{ $sch->certificationScheme?->name }} ({{ $sch->testMethod?->code }})</span>
                    <select name="partner_id" required style="padding:6px 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:12.5px;">
                        <option value="">Pilih pegawai...</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }} {{ $emp->nia ? '('.$emp->nia.')' : '' }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm">Daftarkan</button>
                </form>
            @endforeach
        </div>
    @empty
        <p class="muted" style="margin:0;">Belum ada kegiatan publik mendatang.</p>
    @endforelse
</div>

<div class="card">
    <h2>Daftar Peserta Institusi</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>NIA</th>
                    <th>Nama</th>
                    <th>Kegiatan</th>
                    <th>Skema</th>
                    <th>Metode <x-portal.help-tip text="Jenis pelaksanaan ujian peserta pada sesi tersebut." /></th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            @forelse($enrollments as $row)
                @php [$sLabel, $sClass] = $statusLabels[$row->status] ?? [$row->status, 'b-gray']; @endphp
                <tr>
                    <td class="mono">{{ $row->partner?->nia ?? '—' }}</td>
                    <td><strong>{{ $row->partner?->name ?? '—' }}</strong></td>
                    <td>{{ $row->activity?->name ?? '—' }}</td>
                    <td>{{ $row->certificationScheme?->name ?? '—' }}</td>
                    <td>{{ $row->testMethod?->code ?? '—' }}</td>
                    <td><span class="badge {{ $sClass }}">{{ $sLabel }}</span></td>
                    <td>
                        @if($row->status === 'registered')
                            <form method="POST" action="{{ route('portal.pic.activities.approve', $row) }}">
                                @csrf
                                <button class="btn btn-sm" type="submit">Setujui PIC</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">Belum ada pendaftaran peserta.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $enrollments->links() }}</div>
</div>
@endsection
