<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atur Kata Sandi Baru — SIS LSPP</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 20px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #0f172a;
        }
        .card { width: 100%; max-width: 440px; background: #fff; border-radius: 16px; padding: 32px; box-shadow: 0 20px 50px rgba(0,0,0,.28); }
        h1 { margin: 4px 0 6px; font-size: 21px; }
        p.sub { margin: 0 0 20px; font-size: 13px; color: #64748b; }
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
        .alert-error { background: #fee2e2; color: #991b1b; padding: 10px 12px; border-radius: 8px; font-size: 13px; margin-bottom: 14px; }
    </style>
</head>
<body>
<div class="card">
    <h1>Atur Kata Sandi Baru</h1>
    <p class="sub">Akun {{ $accountType === 'pic' ? 'PIC Institusi' : 'Peserta Uji' }}: <strong>{{ $email }}</strong></p>

    @if($errors->any())
        <div class="alert-error">
            @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('portal.reset-password.submit') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="field">
            <label for="password">Kata Sandi Baru (min. 8 karakter)</label>
            <div class="pw-wrap">
                <input id="password" type="password" name="password" minlength="8" required>
                <button type="button" class="pw-toggle" data-toggle-pw="password" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>
        </div>
        <div class="field">
            <label for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
            <div class="pw-wrap">
                <input id="password_confirmation" type="password" name="password_confirmation" minlength="8" required>
                <button type="button" class="pw-toggle" data-toggle-pw="password_confirmation" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
            </div>
        </div>
        <button type="submit" class="btn">Simpan Kata Sandi</button>
    </form>
</div>
<script>
(() => {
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
