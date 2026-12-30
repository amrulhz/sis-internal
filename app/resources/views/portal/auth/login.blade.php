@php
    $initialType = old('account_type', in_array(request('type'), ['partner', 'pic'], true) ? request('type') : 'partner');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Portal — SIS LSPP</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 20px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #0f172a;
        }
        .card { width: 100%; max-width: 440px; background: #ffffff; border-radius: 16px; padding: 32px; box-shadow: 0 20px 50px rgba(0,0,0,.28); }
        .top-row { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
        .brand { font-size: 12px; letter-spacing: .08em; text-transform: uppercase; color: #64748b; font-weight: 700; }
        .home-link { font-size: 12.5px; color: #64748b; text-decoration: none; font-weight: 500; }
        .home-link:hover { color: #2563eb; }
        h1 { margin: 2px 0 6px; font-size: 22px; }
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
        .field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; }
        .field input { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 10px; font-size: 14px; }
        .pw-wrap { position: relative; }
        .pw-wrap input { padding-right: 42px; }
        .pw-toggle {
            position: absolute; right: 8px; top: 50%; transform: translateY(-50%);
            border: 0; background: transparent; color: #64748b; cursor: pointer;
            padding: 4px; display: grid; place-items: center; border-radius: 6px;
        }
        .pw-toggle:hover { color: #0f172a; background: #f1f5f9; }
        .btn { width: 100%; padding: 11px; border: none; border-radius: 10px; background: #2563eb; color: #fff; font-size: 14px; font-weight: 600; cursor: pointer; }
        .btn:hover { background: #1d4ed8; }
        .alert { padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 14px; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .links { display: flex; justify-content: space-between; margin-top: 16px; font-size: 13px; }
        .links a { color: #2563eb; text-decoration: none; font-weight: 500; }
        .hint { margin-top: 16px; padding: 10px 12px; border-radius: 8px; background: #f8fafc; border: 1px solid #e2e8f0; font-size: 12px; color: #475569; }
    </style>
</head>
<body>
<div class="card">
    <div class="top-row">
        <span class="brand">SIS LSPP</span>
        <a class="home-link" href="{{ route('home') }}">← Beranda</a>
    </div>
    <h1>Portal Peserta & PIC</h1>
    <p class="sub">Masuk untuk mengelola kegiatan, hasil uji, sertifikat, dan tagihan.</p>

    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-error">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('portal.login.submit') }}">
        @csrf
        <input id="account_type" type="hidden" name="account_type" value="{{ $initialType }}">

        <div class="role-tabs" role="tablist" aria-label="Pilih Jenis Akun">
            <button type="button" class="role-tab {{ $initialType === 'partner' ? 'active' : '' }}" data-role="partner" role="tab" aria-selected="{{ $initialType === 'partner' ? 'true' : 'false' }}">Peserta Uji</button>
            <button type="button" class="role-tab {{ $initialType === 'pic' ? 'active' : '' }}" data-role="pic" role="tab" aria-selected="{{ $initialType === 'pic' ? 'true' : 'false' }}">PIC Institusi</button>
        </div>

        <div class="field">
            <label id="identifier_label" for="identifier">{{ $initialType === 'pic' ? 'Email PIC Institusi' : 'Email atau NIA' }}</label>
            <input id="identifier" type="text" name="identifier" value="{{ old('identifier') }}" required autofocus placeholder="{{ $initialType === 'pic' ? 'pic@institusi.co.id' : 'nama@institusi.co.id atau NIA' }}">
        </div>
        <div class="field">
            <label for="password">Kata Sandi</label>
            <div class="pw-wrap">
                <input id="password" type="password" name="password" required>
                <button type="button" class="pw-toggle" data-toggle-pw="password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>
        </div>
        <div class="field" style="display:flex;align-items:center;gap:8px;">
            <input id="remember" type="checkbox" name="remember" style="width:auto;">
            <label for="remember" style="margin:0;font-weight:400;">Ingat saya</label>
        </div>
        <button type="submit" class="btn">Masuk</button>
    </form>

    <div class="hint">
        Akun hasil migrasi dari sistem lama belum memiliki kata sandi aktif demi keamanan. Silakan gunakan <strong>Aktivasi Akun</strong> untuk membuat kata sandi baru.
    </div>

    <div class="links">
        <a id="activate_link" href="{{ route('portal.activate', ['type' => $initialType]) }}">Aktivasi / Lupa Kata Sandi</a>
        <a href="/admin">Login Admin →</a>
    </div>
</div>
<script>
(() => {
    const typeInput = document.getElementById('account_type');
    const idLabel = document.getElementById('identifier_label');
    const idInput = document.getElementById('identifier');
    const activateLink = document.getElementById('activate_link');
    const activateBase = @json(route('portal.activate'));
    const tabs = document.querySelectorAll('.role-tab');

    const applyRole = (role) => {
        const isPic = role === 'pic';
        typeInput.value = isPic ? 'pic' : 'partner';
        tabs.forEach((btn) => {
            const active = btn.dataset.role === typeInput.value;
            btn.classList.toggle('active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        idLabel.textContent = isPic ? 'Email PIC Institusi' : 'Email atau NIA';
        idInput.placeholder = isPic ? 'pic@institusi.co.id' : 'nama@institusi.co.id atau NIA';
        activateLink.href = `${activateBase}?type=${typeInput.value}`;
    };

    tabs.forEach((btn) => btn.addEventListener('click', () => applyRole(btn.dataset.role)));

    document.querySelectorAll('[data-toggle-pw]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.togglePw);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            btn.setAttribute('title', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        });
    });
})();
</script>
</body>
</html>
