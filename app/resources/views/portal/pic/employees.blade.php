@extends('portal.layouts.app')
@php $portalRole = 'pic'; @endphp
@section('portal_name', 'Portal PIC')
@section('title', 'Pegawai / Asesi')
@section('heading', 'Daftar Pegawai / Asesi')
@section('user_label', $pic->institution?->name ?? $pic->name)

@section('content')
<div class="card">
    <h2>Tambah Pegawai / Asesi Baru <x-portal.help-tip text="Pegawai yang ditambahkan otomatis dikaitkan ke institusi Anda. Akun portal pegawai baru berstatus Belum Aktif sampai password disetel." /></h2>
    <form method="POST" action="{{ route('portal.pic.employees.store') }}">
        @csrf
        <div class="form-grid">
            <div class="field"><label>Nama Lengkap</label><input type="text" name="name" required></div>
            <div class="field"><label>Email <x-portal.help-tip text="Dipakai pegawai untuk aktivasi akun & login Portal Peserta." /></label><input type="email" name="email"></div>
            <div class="field"><label>NIA <x-portal.help-tip text="Kosongkan jika pegawai belum memiliki NIA LSPP." /></label><input type="text" name="nia"></div>
            <div class="field"><label>NIK <x-portal.help-tip text="16 digit angka sesuai KTP." /></label><input type="text" name="nik"></div>
            <div class="field"><label>No. HP</label><input type="text" name="personal_mobile"></div>
        </div>
        <button class="btn" style="margin-top:12px;" type="submit">Tambah Pegawai</button>
    </form>
</div>

<div class="card">
    <form method="GET" class="search-bar">
        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama, NIA, atau email...">
        <button class="btn btn-outline" type="submit">Cari</button>
    </form>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>NIA <x-portal.help-tip text="Nomor Induk Asesi 7 digit unik peserta." /></th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>No. HP</th>
                    <th>Aktivasi Akun <x-portal.help-tip text="Aktif = pegawai sudah mengatur password Portal Peserta; Belum Aktif = perlu aktivasi/reset oleh admin." /></th>
                </tr>
            </thead>
            <tbody>
            @forelse($employees as $emp)
                <tr>
                    <td class="mono">{{ $emp->nia ?? '—' }}</td>
                    <td><strong>{{ $emp->name }}</strong></td>
                    <td>{{ $emp->email ?? '—' }}</td>
                    <td>{{ $emp->personal_mobile ?? '—' }}</td>
                    <td><span class="badge {{ $emp->must_reset_password ? 'b-warn' : 'b-success' }}">{{ $emp->must_reset_password ? 'Belum Aktif' : 'Aktif' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty">Belum ada data pegawai.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pager">{{ $employees->links() }}</div>
</div>
@endsection
