<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIS LSPP — Sistem Informasi Sertifikasi</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 32px 20px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            background: #f8fafc;
            color: #0f172a;
        }
        .wrap {
            width: 100%;
            max-width: 920px;
        }
        .header {
            text-align: center;
            margin-bottom: 36px;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            background: #e0f2fe;
            color: #0369a1;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        h1 {
            margin: 0 0 8px;
            font-size: 28px;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: #0f172a;
        }
        .subtitle {
            margin: 0;
            font-size: 15px;
            color: #64748b;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }
        .card {
            display: flex;
            flex-direction: column;
            padding: 24px;
            border-radius: 14px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            text-decoration: none;
            color: inherit;
            transition: border-color .15s ease, box-shadow .15s ease, transform .15s ease;
        }
        .card:hover {
            border-color: #2563eb;
            box-shadow: 0 10px 25px -10px rgba(15, 23, 42, 0.14);
            transform: translateY(-2px);
        }
        .icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            margin-bottom: 16px;
        }
        .icon-blue { background: #eff6ff; color: #2563eb; }
        .icon-sky { background: #f0f9ff; color: #0284c7; }
        .icon-slate { background: #f1f5f9; color: #334155; }
        .card h2 {
            margin: 0 0 6px;
            font-size: 16px;
            font-weight: 600;
            color: #0f172a;
        }
        .card p {
            margin: 0 0 18px;
            font-size: 13.5px;
            line-height: 1.5;
            color: #64748b;
            flex: 1;
        }
        .cta {
            font-size: 13px;
            font-weight: 600;
            color: #2563eb;
        }
        .footer {
            margin-top: 28px;
            padding-top: 18px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 13px;
            color: #64748b;
        }
        .footer a {
            color: #2563eb;
            text-decoration: none;
            font-weight: 500;
        }
        .footer a:hover { text-decoration: underline; }
        @media (max-width: 720px) {
            .grid { grid-template-columns: 1fr; }
            .footer { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body>
<main class="wrap">
    <header class="header">
        <div class="badge">SIS LSPP</div>
        <h1>Sistem Informasi Sertifikasi</h1>
        <p class="subtitle">Lembaga Sertifikasi Profesi Perbankan</p>
    </header>

    <section class="grid" aria-label="Pilihan Akses">
        <a class="card" href="{{ route('portal.login', ['type' => 'partner']) }}">
            <div class="icon icon-blue" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="12" cy="7" r="4"/>
                </svg>
            </div>
            <h2>Portal Peserta Uji</h2>
            <p>Jadwal ujian, hasil uji, sertifikat, dan tagihan pribadi.</p>
            <span class="cta">Masuk sebagai Peserta →</span>
        </a>

        <a class="card" href="{{ route('portal.login', ['type' => 'pic']) }}">
            <div class="icon icon-sky" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 21h18"/>
                    <path d="M5 21V7l8-4v18"/>
                    <path d="M19 21V11l-6-4"/>
                    <path d="M9 9h1M9 13h1M9 17h1"/>
                </svg>
            </div>
            <h2>Portal PIC Institusi</h2>
            <p>Kelola pegawai, pendaftaran kegiatan, dan invoice institusi.</p>
            <span class="cta">Masuk sebagai PIC →</span>
        </a>

        <a class="card" href="/admin">
            <div class="icon icon-slate" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    <path d="m9 12 2 2 4-4"/>
                </svg>
            </div>
            <h2>Panel Admin</h2>
            <p>Pengelolaan kegiatan, bank soal, sertifikasi, dan keuangan.</p>
            <span class="cta">Buka Panel Admin →</span>
        </a>
    </section>

    <footer class="footer">
        <a href="{{ route('portal.activate') }}">Belum punya kata sandi? Aktivasi Akun Portal →</a>
        <span>Verifikasi sertifikat dapat diakses langsung melalui pemindaian QR pada sertifikat.</span>
    </footer>
</main>
</body>
</html>
