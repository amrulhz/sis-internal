@extends('portal.layouts.app')
@php $portalRole = 'peserta'; @endphp
@section('portal_name', 'Portal Peserta')
@section('title', 'Dashboard Peserta')
@section('heading', 'Dashboard Peserta')
@section('user_label', ($partner->name ?? 'Peserta').($partner->nia ? ' · '.$partner->nia : ''))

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
<div class="stats">
    <div class="stat"><div class="label">Kegiatan Diikuti</div><div class="value">{{ $stats['enrollments'] }}</div></div>
    <div class="stat"><div class="label">Hasil Kompeten <x-portal.help-tip text="Jumlah ujian yang telah dinyatakan Kompeten." /></div><div class="value">{{ $stats['competent_results'] }}</div></div>
    <div class="stat"><div class="label">Sertifikat Aktif</div><div class="value">{{ $stats['active_certificates'] }}</div></div>
    <div class="stat"><div class="label">Notifikasi Baru</div><div class="value">{{ $stats['unread_notifications'] }}</div></div>
</div>

<div class="card">
    <h2>Jadwal & Pendaftaran Terbaru <x-portal.help-tip text="Menampilkan kegiatan terbaru Anda beserta jadwal, ruang, nomor kursi, dan status kehadiran." /></h2>
    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>Kegiatan</th>
                <th>Skema</th>
                <th>Metode <x-portal.help-tip text="Jenis pelaksanaan ujian seperti E-Test, Tertulis (DPT), atau Verifikasi Portofolio." /></th>
                <th>Tgl Uji</th>
                <th>Ruang / Kursi <x-portal.help-tip text="Diisi setelah admin menjalankan alokasi kursi otomatis." /></th>
                <th>Status</th>
            </tr>
            </thead>
            <tbody>
            @forelse($upcoming as $row)
                @php [$sLabel, $sClass] = $statusLabels[$row->status] ?? [$row->status, 'b-gray']; @endphp
                <tr>
                    <td><strong>{{ $row->activity?->name ?? '—' }}</strong></td>
                    <td>{{ $row->certificationScheme?->name ?? '—' }}</td>
                    <td>
                        {{ $row->testMethod?->name ?? $row->testMethod?->code ?? '—' }}
                        @if($row->is_dpt)<span class="badge b-info">DPT</span>@endif
                    </td>
                    <td>{{ $row->exam_date?->format('d M Y') ?? '—' }}</td>
                    <td class="mono">{{ $row->room_name_snapshot ?? '—' }} {{ $row->seat_number ? '#'.$row->seat_number : '' }}</td>
                    <td><span class="badge {{ $sClass }}">{{ $sLabel }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Belum ada jadwal kegiatan aktif.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2>Notifikasi Terbaru</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Tanggal</th><th>Judul</th><th>Pesan</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($notifications as $notif)
                <tr>
                    <td>{{ $notif->sent_at?->format('d M Y H:i') ?? '—' }}</td>
                    <td><strong>{{ $notif->title }}</strong></td>
                    <td>{{ $notif->body }}</td>
                    <td><span class="badge {{ $notif->is_read ? 'b-gray' : 'b-warn' }}">{{ $notif->is_read ? 'Dibaca' : 'Baru' }}</span></td>
                    <td>
                        @if(!$notif->is_read)
                            <form method="POST" action="{{ route('portal.peserta.notifications.read', $notif) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline" type="submit">Tandai Dibaca</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">Belum ada notifikasi.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
