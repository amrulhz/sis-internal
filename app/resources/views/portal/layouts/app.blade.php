<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal') — SIS LSPP</title>
    <style>
        :root {
            --bg: #f1f5f9;
            --surface: #ffffff;
            --navy: #0f172a;
            --primary: #2563eb;
            --primary-dark: #1d4ed8;
            --text: #0f172a;
            --muted: #64748b;
            --border: #e2e8f0;
            --border-strong: #cbd5e1;
            --success-bg: #dcfce7;
            --success-fg: #166534;
            --warn-bg: #fef3c7;
            --warn-fg: #92400e;
            --danger-bg: #fee2e2;
            --danger-fg: #991b1b;
            --info-bg: #dbeafe;
            --info-fg: #1e40af;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }
        .shell { display: grid; grid-template-columns: 248px 1fr; min-height: 100vh; }
        .sidebar {
            background: var(--navy);
            color: #e2e8f0;
            padding: 20px 14px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .brand { padding: 8px 12px 18px; border-bottom: 1px solid rgba(148,163,184,.2); margin-bottom: 10px; }
        .brand small { color: #94a3b8; font-size: 11px; letter-spacing: .08em; text-transform: uppercase; display: block; }
        .brand strong { font-size: 17px; color: #f8fafc; }
        .nav-link {
            display: block;
            padding: 10px 12px;
            border-radius: 8px;
            color: #cbd5e1;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: background-color .15s ease, color .15s ease;
        }
        .nav-link:hover, .nav-link.active { background: rgba(37,99,235,.26); color: #ffffff; }
        .sidebar-footer { margin-top: auto; padding-top: 14px; border-top: 1px solid rgba(148,163,184,.2); }
        .main { display: flex; flex-direction: column; min-width: 0; }
        .topbar {
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 14px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .topbar h1 { margin: 0; font-size: 19px; letter-spacing: -.01em; }
        .content { padding: 24px 28px; max-width: 1280px; width: 100%; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px; margin-bottom: 24px; }
        .stat {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 18px 20px;
            box-shadow: 0 1px 2px rgba(15,23,42,.03);
        }
        .stat .label {
            font-size: 12px;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: .04em;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .stat .value { font-size: 28px; font-weight: 700; margin-top: 4px; font-variant-numeric: tabular-nums; }
        .card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 20px 22px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(15,23,42,.04);
        }
        .card h2 {
            margin: 0 0 14px;
            font-size: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Enhanced Tables */
        .table-wrap {
            width: 100%;
            overflow-x: auto;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: var(--surface);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13.25px;
            font-variant-numeric: tabular-nums;
        }
        thead { position: sticky; top: 0; z-index: 2; }
        th, td {
            padding: 9px 12px;
            border-bottom: 1px solid var(--border);
            text-align: left;
            vertical-align: middle;
        }
        tbody tr:last-child td { border-bottom: none; }
        th {
            background: #f8fafc;
            font-weight: 700;
            color: #475569;
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: .045em;
            white-space: nowrap;
            border-bottom: 1px solid var(--border-strong);
        }
        tbody tr:nth-child(even) { background: #fbfdff; }
        tbody tr:hover { background: rgba(37, 99, 235, 0.045); }
        td.num, th.num { text-align: right; white-space: nowrap; }
        td.mono { font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 12.5px; white-space: nowrap; }
        td.actions, th.actions { text-align: right; white-space: nowrap; }
        .action-row { display: inline-flex; align-items: center; gap: 6px; flex-wrap: nowrap; }
        td.empty {
            text-align: center;
            color: var(--muted);
            padding: 28px 16px;
            background: #f8fafc;
        }
        .subtext { display: block; font-size: 12px; color: var(--muted); margin-top: 2px; }

        /* Badges */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
        }
        .b-success { background: var(--success-bg); color: var(--success-fg); }
        .b-warn { background: var(--warn-bg); color: var(--warn-fg); }
        .b-danger { background: var(--danger-bg); color: var(--danger-fg); }
        .b-info { background: var(--info-bg); color: var(--info-fg); }
        .b-gray { background: #e2e8f0; color: #334155; }

        /* Buttons & Forms */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 14px;
            border-radius: 8px;
            border: 1px solid transparent;
            background: var(--primary);
            color: #ffffff;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background-color .15s ease, border-color .15s ease;
        }
        .btn:hover { background: var(--primary-dark); }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .btn-outline { background: transparent; border-color: var(--border-strong); color: var(--text); }
        .btn-outline:hover { background: #f8fafc; }
        .btn-danger { background: #dc2626; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-ghost { background: transparent; color: #cbd5e1; border: 1px solid rgba(148,163,184,.3); width: 100%; }
        .btn-ghost:hover { background: rgba(255,255,255,.08); color: #fff; }
        .alert { padding: 12px 16px; border-radius: 10px; font-size: 13px; margin-bottom: 18px; }
        .alert-success { background: var(--success-bg); color: var(--success-fg); border: 1px solid #bbf7d0; }
        .alert-error { background: var(--danger-bg); color: var(--danger-fg); border: 1px solid #fecaca; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; }
        .field label {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 4px;
        }
        .field input, .field select, .field textarea {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid var(--border-strong);
            border-radius: 8px;
            font-size: 13px;
            background: #fff;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        .field input:focus, .field select:focus, .field textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37,99,235,.12);
        }
        .muted { color: var(--muted); font-size: 13px; }
        .pager { margin-top: 14px; font-size: 13px; }

        /* Search bar */
        .search-bar {
            display: flex;
            gap: 8px;
            margin-bottom: 14px;
            flex-wrap: wrap;
        }
        .search-bar input {
            flex: 1;
            min-width: 220px;
            padding: 8px 12px;
            border: 1px solid var(--border-strong);
            border-radius: 8px;
            font-size: 13px;
        }

        /* Help Tip Icon & Tooltip */
        .help-tip-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
            vertical-align: middle;
            margin-left: 4px;
            text-transform: none;
            letter-spacing: normal;
            font-weight: 400;
        }
        .help-tip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 16px;
            height: 16px;
            padding: 0;
            border-radius: 999px;
            border: 1px solid #94a3b8;
            background: #f8fafc;
            color: #475569;
            font-size: 10.5px;
            font-weight: 700;
            line-height: 1;
            cursor: help;
            transition: background-color .12s ease, color .12s ease, border-color .12s ease;
        }
        .help-tip:hover, .help-tip:focus-visible, .help-tip-wrap.is-open .help-tip {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
            outline: none;
        }
        .help-tip-box {
            position: absolute;
            bottom: calc(100% + 8px);
            left: 50%;
            transform: translateX(-50%);
            min-width: 210px;
            max-width: 280px;
            padding: 8px 10px;
            border-radius: 8px;
            background: #0f172a;
            color: #f8fafc;
            font-size: 12px;
            font-weight: 400;
            line-height: 1.45;
            white-space: normal;
            text-align: left;
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.25);
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity .12s ease, visibility .12s ease;
            z-index: 50;
        }
        .help-tip-box::after {
            content: "";
            position: absolute;
            top: 100%;
            left: 50%;
            transform: translateX(-50%);
            border: 5px solid transparent;
            border-top-color: #0f172a;
        }
        .help-tip-wrap:hover .help-tip-box,
        .help-tip-wrap:focus-within .help-tip-box,
        .help-tip-wrap.is-open .help-tip-box {
            opacity: 1;
            visibility: visible;
        }
        /* Open downward inside card headings so tooltips never overlap the topbar */
        .card h2 .help-tip-box,
        .stat .label .help-tip-box {
            bottom: auto;
            top: calc(100% + 8px);
        }
        .card h2 .help-tip-box::after,
        .stat .label .help-tip-box::after {
            top: auto;
            bottom: 100%;
            border-top-color: transparent;
            border-bottom-color: #0f172a;
        }

        @media (max-width: 820px) {
            .shell { grid-template-columns: 1fr; }
            .sidebar { flex-direction: row; flex-wrap: wrap; align-items: center; }
            .brand { border-bottom: none; margin-bottom: 0; padding: 4px 10px; }
            .sidebar-footer { margin-top: 0; border-top: none; padding-top: 0; margin-left: auto; }
            .content { padding: 16px; }
            .help-tip-box { left: auto; right: 0; transform: none; }
            .help-tip-box::after { left: auto; right: 6px; transform: none; }
        }
    </style>
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <small>LSPP</small>
            <strong>@yield('portal_name', 'Portal SIS')</strong>
        </div>

        @if(($portalRole ?? 'peserta') === 'pic')
            <a class="nav-link {{ request()->routeIs('portal.pic.dashboard') ? 'active' : '' }}" href="{{ route('portal.pic.dashboard') }}">Dashboard</a>
            <a class="nav-link {{ request()->routeIs('portal.pic.employees*') ? 'active' : '' }}" href="{{ route('portal.pic.employees') }}">Pegawai / Asesi</a>
            <a class="nav-link {{ request()->routeIs('portal.pic.activities*') ? 'active' : '' }}" href="{{ route('portal.pic.activities') }}">Kegiatan</a>
            <a class="nav-link {{ request()->routeIs('portal.pic.results*') ? 'active' : '' }}" href="{{ route('portal.pic.results') }}">Hasil Uji</a>
            <a class="nav-link {{ request()->routeIs('portal.pic.certificates*') ? 'active' : '' }}" href="{{ route('portal.pic.certificates') }}">Sertifikat</a>
            <a class="nav-link {{ request()->routeIs('portal.pic.invoices*') ? 'active' : '' }}" href="{{ route('portal.pic.invoices') }}">Invoice</a>
            <a class="nav-link {{ request()->routeIs('portal.pic.profile*') ? 'active' : '' }}" href="{{ route('portal.pic.profile') }}">Profil PIC</a>
        @else
            <a class="nav-link {{ request()->routeIs('portal.peserta.dashboard') ? 'active' : '' }}" href="{{ route('portal.peserta.dashboard') }}">Dashboard</a>
            <a class="nav-link {{ request()->routeIs('portal.peserta.activities*') ? 'active' : '' }}" href="{{ route('portal.peserta.activities') }}">Kegiatan</a>
            <a class="nav-link {{ request()->routeIs('portal.peserta.exam-results*', 'portal.peserta.transcript') ? 'active' : '' }}" href="{{ route('portal.peserta.exam-results') }}">Hasil Uji & Transkrip</a>
            <a class="nav-link {{ request()->routeIs('portal.peserta.certificates*') ? 'active' : '' }}" href="{{ route('portal.peserta.certificates') }}">Sertifikat</a>
            <a class="nav-link {{ request()->routeIs('portal.peserta.invoices*') ? 'active' : '' }}" href="{{ route('portal.peserta.invoices') }}">Tagihan Pribadi</a>
            <a class="nav-link {{ request()->routeIs('portal.peserta.profile*') ? 'active' : '' }}" href="{{ route('portal.peserta.profile') }}">Profil Saya</a>
        @endif

        <div class="sidebar-footer">
            <form method="POST" action="{{ route('portal.logout') }}">
                @csrf
                <button type="submit" class="btn btn-ghost">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <h1>@yield('heading', 'Dashboard')</h1>
            <span class="muted">@yield('user_label')</span>
        </header>
        <main class="content">
            @if(session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-error">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<script>
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.help-tip');
        document.querySelectorAll('.help-tip-wrap.is-open').forEach(function (wrap) {
            if (!btn || !wrap.contains(btn)) {
                wrap.classList.remove('is-open');
                const inner = wrap.querySelector('.help-tip');
                if (inner) inner.setAttribute('aria-expanded', 'false');
            }
        });
        if (btn) {
            e.preventDefault();
            e.stopPropagation();
            const wrap = btn.closest('.help-tip-wrap');
            const isOpen = wrap.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.help-tip-wrap.is-open').forEach(function (wrap) {
                wrap.classList.remove('is-open');
                const inner = wrap.querySelector('.help-tip');
                if (inner) inner.setAttribute('aria-expanded', 'false');
            });
        }
    });
</script>
</body>
</html>
