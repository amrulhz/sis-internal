@php
    $initialType = old('account_type', in_array(request('type'), ['partner', 'pic'], true) ? request('type') : 'partner');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivasi Akun Portal — SIS LSPP</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 20px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #0f172a;
        }
        .card { width: 100%; max-width: 440px; background: #fff; border-radius: 16px; padding: 32px; box-shadow: 0 20px 50px rgba(0,0,0,.28); }
        .top-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
        .brand { font-size: 12px; letter-spacing: .08em; text-transform: uppercase; color: #64748b; font-weight: 700; }
        .home-link { font-size: 12.5px; color: #64748b; text-decoration: none; font-weight: 500; }
        .home-link:hover { color: #2563eb; }
        h1 { margin: 2px 0 6px; font-size: 21px; }
        p.sub { margin: 0 0 20px; font-size: 13px; color: #64748b; }
        .role-tabs {
            display: grid; grid-template-columns: 1fr 1fr; gap: 6px;
            padding: 4px; border-radius: 10px; background: #f1f5f9; margin-bottom: 18px;
        }
        .role-tab {
            border: 0; background: transparent; border-radius: 8px; padding: 9px 10px;
            font-size: 13px; font-weight: 600; color: #475569; cursor: pointer;
            transition: background .15s ease, color .15s ease, box-shadow .15s ease;
        }
        .role-tab.active {
            background: #ffffff; color: #0f172a;
            box-shadow: 0 1px 3px rgba(15, 23, 42, .12);
        }
        .field { margin-bottom: 14px; }
        .field.hidden { display: none; }
        .field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
        .field input { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 14px; }
        .btn { width: 100%; padding: 11px; border: none; border-radius: 10px; background: #2563eb; color: #fff; font-size: 14px; font-weight: 600; cursor: pointer; }
        .btn:hover { background: #1d4ed8; }
        .alert { padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 14px; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .back { display: block; text-align: center; margin-top: 16px; font-size: 13px; color: #2563eb; text-decoration: none; }
    </style>
</head>
<body>
<div class="card">
    <div class="top-row">
        <span class="brand">SIS LSPP</span>
        <a class="home-link" href="{{ route('home') }}">← Beranda</a>
    </div>
    <h1>Aktivasi / Reset Kata Sandi</h1>
    <p class="sub">Masukkan email terdaftar Anda untuk menerima tautan pembuatan kata sandi baru (berlaku 60 menit).</p>

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-error">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('portal.activate.submit') }}">
        @csrf
        <input id="account_type" type="hidden" name="account_type" value="{{ $initialType }}">

        <div class="role-tabs" role="tablist" aria-label="Pilih Jenis Akun">
            <button type="button" class="role-tab {{ $initialType === 'partner' ? 'active' : '' }}" data-role="partner" role="tab" aria-selected="{{ $initialType === 'partner' ? 'true' : 'false' }}">Peserta Uji</button>
            <button type="button" class="role-tab {{ $initialType === 'pic' ? 'active' : '' }}" data-role="pic" role="tab" aria-selected="{{ $initialType === 'pic' ? 'true' : 'false' }}">PIC Institusi</button>
        </div>

        <div class="field">
            <label for="email">Email Terdaftar</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required>
        </div>
        <div id="nia_field" class="field {{ $initialType === 'pic' ? 'hidden' : '' }}">
            <label for="nia">NIA (opsional)</label>
            <input id="nia" type="text" name="nia" value="{{ old('nia') }}" {{ $initialType === 'pic' ? 'disabled' : '' }}>
        </div>
        <button type="submit" class="btn">Kirim Tautan Aktivasi</button>
    </form>

    <a id="back_login" class="back" href="{{ route('portal.login', ['type' => $initialType]) }}">← Kembali ke Halaman Masuk</a>
</div>
<script>
(() => {
    const typeInput = document.getElementById('account_type');
    const niaField = document.getElementById('nia_field');
    const niaInput = document.getElementById('nia');
    const backLogin = document.getElementById('back_login');
    const loginBase = @json(route('portal.login'));
    const tabs = document.querySelectorAll('.role-tab');

    const applyRole = (role) => {
        const isPic = role === 'pic';
        typeInput.value = isPic ? 'pic' : 'partner';
        tabs.forEach((btn) => {
            const active = btn.dataset.role === typeInput.value;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        niaField.classList.toggle('hidden', isPic);
        niaInput.disabled = isPic;
        if (isPic) {
            niaInput.value = '';
        }
        backLogin.href = `${loginBase}?type=${typeInput.value}`;
    };

    tabs.forEach((btn) => btn.addEventListener('click', () => applyRole(btn.dataset.role)));
})();
</script>
</body>
</html>
