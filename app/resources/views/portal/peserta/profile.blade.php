@extends('portal.layouts.app')
@php $portalRole = 'peserta'; @endphp
@section('portal_name', 'Portal Peserta')
@section('title', 'Profil Saya')
@section('heading', 'Profil & Keamanan')
@section('user_label', $partner->name)

@section('content')
<div class="card">
    <h2>Data Profil <x-portal.help-tip text="Untuk mengubah nama resmi, NIA, NIK, atau institusi, silakan hubungi admin LSPP atau PIC institusi Anda." /></h2>
    <p class="muted">Nama: <strong>{{ $partner->name }}</strong> · NIA: <strong>{{ $partner->nia ?? '—' }}</strong> <x-portal.help-tip text="Nomor Induk Asesi 7 digit unik Anda." /> · Institusi: <strong>{{ $partner->institution?->name ?? '—' }}</strong></p>
    <form method="POST" action="{{ route('portal.peserta.profile.update') }}">
        @csrf @method('PUT')
        <div class="form-grid">
            <div class="field"><label>No. HP Pribadi</label><input type="text" name="personal_mobile" value="{{ old('personal_mobile', $partner->personal_mobile) }}"></div>
            <div class="field"><label>Alamat</label><input type="text" name="street" value="{{ old('street', $partner->street) }}"></div>
        </div>
        <button class="btn" style="margin-top:12px;" type="submit">Simpan Profil</button>
    </form>
</div>

<div class="card">
    <h2>Ubah Kata Sandi <x-portal.help-tip text="Gunakan minimal 8 karakter dengan kombinasi huruf dan angka agar akun tetap aman." /></h2>
    <form method="POST" action="{{ route('portal.peserta.profile.password') }}">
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
