@extends('portal.layouts.app')
@php $portalRole = 'pic'; @endphp
@section('portal_name', 'Portal PIC')
@section('title', 'Profil PIC')
@section('heading', 'Profil PIC & Keamanan')
@section('user_label', $pic->name)

@section('content')
<div class="card">
    <h2>Data Profil PIC <x-portal.help-tip text="Hubungi admin LSPP jika perlu mengubah nama, email login, atau institusi PIC." /></h2>
    <p class="muted">Nama: <strong>{{ $pic->name }}</strong> · Email: <strong>{{ $pic->email }}</strong> · Institusi: <strong>{{ $pic->institution?->name ?? '—' }}</strong></p>
    <form method="POST" action="{{ route('portal.pic.profile.update') }}">
        @csrf @method('PUT')
        <div class="form-grid">
            <div class="field"><label>Telepon Kantor</label><input type="text" name="phone" value="{{ old('phone', $pic->phone) }}"></div>
            <div class="field"><label>No. HP</label><input type="text" name="mobile" value="{{ old('mobile', $pic->mobile) }}"></div>
            <div class="field"><label>Alamat Tagihan <x-portal.help-tip text="Alamat tujuan pencetakan pada dokumen invoice perusahaan." /></label><input type="text" name="street_invoice" value="{{ old('street_invoice', $pic->street_invoice) }}"></div>
        </div>
        <button class="btn" style="margin-top:12px;" type="submit">Simpan Profil</button>
    </form>
</div>

<div class="card">
    <h2>Ubah Kata Sandi <x-portal.help-tip text="Gunakan minimal 8 karakter dengan kombinasi huruf dan angka." /></h2>
    <form method="POST" action="{{ route('portal.pic.profile.password') }}">
        @csrf @method('PUT')
        <div class="form-grid">
            <div class="field"><label>Kata Sandi Saat Ini</label><input type="password" name="current_password" required></div>
            <div class="field"><label>Kata Sandi Baru</label><input type="password" name="password" minlength="8" required></div>
            <div class="field"><label>Konfirmasi Kata Sandi Baru</label><input type="password" name="password_confirmation" minlength="8" required></div>
        </div>
        <button class="btn" style="margin-top:12px;" type="submit">Perbarui Kata Sandi</button>
    </form>
</div>
@endsection
