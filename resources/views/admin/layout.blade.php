{{-- Admin Layout --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — Prime Fitness</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:ital,wght@0,400;0,700;0,900;1,400;1,700;1,900&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --font-barlow: 'Barlow Condensed', sans-serif;
            --font-figtree: 'Figtree', sans-serif;
            --cyan: #29c2ec;
            --cyan-dark: #04202a;
            --bg: #0f131a;
            --bg-2: #141a23;
            --card: #1a212c;
            --text: #eef6fa;
            --muted: #9fb2bd;
            --red: #e23b3b;
            --line: rgba(159,178,189,0.18);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: var(--bg); color: var(--text); font-family: var(--font-figtree), sans-serif; display: flex; min-height: 100vh; }
        a { color: inherit; text-decoration: none; }
        button { cursor: pointer; }

        /* Sidebar */
        .admin-sidebar {
            width: 220px;
            flex-shrink: 0;
            background: var(--bg-2);
            border-right: 1px solid var(--line);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0; bottom: 0; left: 0;
            z-index: 50;
            overflow-y: auto;
            transition: transform 0.22s ease;
        }
        body.sidebar-collapsed .admin-sidebar {
            transform: translateX(-100%);
        }
        .admin-sidebar-brand {
            padding: 22px 20px;
            border-bottom: 1px solid var(--line);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .admin-sidebar-brand img { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; }
        .admin-sidebar-brand span { font-family: var(--font-barlow); font-style: italic; font-weight: 900; font-size: 15px; line-height: 0.9; }
        .admin-sidebar-brand small { display: block; color: var(--muted); font-family: var(--font-figtree); font-style: normal; font-size: 7px; letter-spacing: .2em; margin-top: 5px; }
        .admin-nav { padding: 14px 0; flex: 1; }
        .admin-nav-group { padding: 10px 20px 4px; color: #3d5060; font-size: 9px; font-weight: 800; letter-spacing: .18em; text-transform: uppercase; }
        .admin-nav a {
            display: flex; align-items: center; gap: 10px;
            padding: 10px 20px;
            color: var(--muted); font-size: 11px; font-weight: 600; letter-spacing: .04em;
            transition: color .15s, background .15s;
            border-left: 2px solid transparent;
        }
        .admin-nav a:hover { color: var(--text); background: rgba(255,255,255,.03); }
        .admin-nav a.active { color: var(--cyan); background: rgba(41,194,236,.06); border-left-color: var(--cyan); }
        .admin-nav a svg { opacity: .7; }
        .admin-nav a.active svg { opacity: 1; }
        .admin-sidebar-footer { padding: 16px 20px; border-top: 1px solid var(--line); }
        .admin-sidebar-footer form { display: inline; }
        .admin-sidebar-footer button { background: none; border: 0; color: var(--muted); font-size: 11px; display: flex; align-items: center; gap: 8px; }
        .admin-sidebar-footer button:hover { color: var(--red); }

        /* Main */
        .admin-main { margin-left: 220px; flex: 1; display: flex; flex-direction: column; min-height: 100vh; transition: margin-left 0.22s ease; }
        body.sidebar-collapsed .admin-main { margin-left: 0; }
        .admin-topbar {
            height: 58px; padding: 0 28px;
            display: flex; align-items: center; justify-content: space-between;
            border-bottom: 1px solid var(--line);
            background: var(--bg);
            position: sticky; top: 0; z-index: 10;
        }
        .admin-topbar-left { display: flex; align-items: center; gap: 14px; }
        .admin-sidebar-toggle {
            width: 34px; height: 34px;
            display: grid; place-items: center;
            border-radius: 6px;
            border: 1px solid var(--line);
            background: var(--bg-2);
            color: var(--muted);
            transition: color 0.15s, border-color 0.15s;
        }
        .admin-sidebar-toggle:hover { color: var(--cyan); border-color: var(--cyan); }
        .admin-sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 45;
            background: rgba(6, 10, 16, 0.65);
        }
        .admin-topbar h1 { font-family: var(--font-barlow); font-style: italic; font-size: 22px; }
        .admin-topbar-info { display: flex; align-items: center; gap: 12px; color: var(--muted); font-size: 11px; }
        .admin-content { padding: 28px; flex: 1; }

        /* Cards */
        .admin-stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 28px; }
        .admin-stat { background: var(--card); border: 1px solid var(--line); padding: 20px 22px; }
        .admin-stat-label { color: var(--muted); font-size: 9px; text-transform: uppercase; letter-spacing: .12em; margin-bottom: 10px; }
        .admin-stat-value { font: italic 900 36px var(--font-barlow); color: var(--text); line-height: 1; }
        .admin-stat-value.cyan { color: var(--cyan); }
        .admin-stat-value.red { color: var(--red); }
        .admin-stat-sub { color: var(--muted); font-size: 10px; margin-top: 6px; }

        /* Tables */
        .admin-table-wrap { background: var(--card); border: 1px solid var(--line); overflow: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; }
        th { padding: 12px 16px; text-align: left; color: var(--muted); font-size: 9px; text-transform: uppercase; letter-spacing: .1em; border-bottom: 1px solid var(--line); background: var(--bg-2); font-weight: 700; }
        td { padding: 12px 16px; border-bottom: 1px solid rgba(159,178,189,.08); vertical-align: middle; }
        tr:last-child td { border-bottom: 0; }
        tr:hover td { background: rgba(255,255,255,.015); }
        .badge {
            display: inline-block; padding: 3px 10px;
            font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em;
        }
        .badge-active { background: rgba(41,194,236,.12); color: var(--cyan); }
        .badge-expiring { background: rgba(255,160,0,.12); color: #ffa000; }
        .badge-expired, .badge-blocked, .badge-unpaid, .badge-cancelled { background: rgba(226,59,59,.12); color: var(--red); }
        .badge-pending { background: rgba(159,178,189,.1); color: var(--muted); }
        .badge-paid, .badge-allowed { background: rgba(41,194,236,.12); color: var(--cyan); }
        .badge-cash { background: rgba(100,180,100,.12); color: #7ec87e; }
        .badge-transfer { background: rgba(100,150,220,.12); color: #80a8e8; }
        .badge-qris { background: rgba(180,100,220,.12); color: #c880e8; }

        /* Buttons */
        .btn { display: inline-flex; align-items: center; gap: 7px; padding: 8px 18px; font-size: 10px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; border: 0; transition: all .2s; }
        .btn-cyan { background: var(--cyan); color: var(--cyan-dark); }
        .btn-cyan:hover { opacity: .9; }
        .btn-outline { background: transparent; color: var(--muted); border: 1px solid var(--line); }
        .btn-outline:hover { color: var(--cyan); border-color: var(--cyan); }
        .btn-red { background: rgba(226,59,59,.12); color: var(--red); }
        .btn-red:hover { background: var(--red); color: white; }
        .btn-sm { padding: 5px 12px; font-size: 9px; }

        /* Forms */
        .admin-form { display: grid; gap: 20px; }
        .form-group { display: grid; gap: 7px; }
        .form-group label { color: #d5e0e5; font-size: 10px; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; }
        .form-control {
            width: 100%; background: var(--bg-2); border: 1px solid var(--line);
            color: var(--text); padding: 12px 14px; font-family: inherit; font-size: 12px;
            outline: none; transition: border-color .2s;
        }
        .form-control:focus { border-color: var(--cyan); }
        .form-control option { background: var(--bg-2); }
        textarea.form-control { resize: vertical; min-height: 90px; }

        /* Section header */
        .admin-section-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
        .admin-section-header h2 { font-family: var(--font-barlow); font-style: italic; font-size: 26px; }

        /* Flash */
        .flash { padding: 12px 18px; font-size: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
        .flash-success { background: rgba(41,194,236,.1); border: 1px solid rgba(41,194,236,.3); color: var(--cyan); }
        .flash-error { background: rgba(226,59,59,.1); border: 1px solid rgba(226,59,59,.3); color: var(--red); }

        /* Search */
        .search-bar { display: flex; gap: 10px; margin-bottom: 18px; }
        .search-bar input, .search-bar select {
            background: var(--card); border: 1px solid var(--line);
            color: var(--text); padding: 9px 14px; font-family: inherit; font-size: 11px;
            outline: none; flex: 1;
        }
        .search-bar input:focus, .search-bar select:focus { border-color: var(--cyan); }

        /* Pagination */
        .pagination { display: flex; gap: 6px; margin-top: 18px; justify-content: flex-end; }
        .pagination a, .pagination span { padding: 6px 12px; background: var(--card); border: 1px solid var(--line); font-size: 11px; color: var(--muted); }
        .pagination a:hover { border-color: var(--cyan); color: var(--cyan); }
        .pagination .active span { background: var(--cyan); color: var(--cyan-dark); border-color: var(--cyan); }

        /* Quick links */
        .quick-links { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-top: 20px; }
        .quick-link {
            background: var(--card); border: 1px solid var(--line);
            padding: 20px; transition: all .2s;
        }
        .quick-link:hover { border-color: rgba(41,194,236,.3); transform: translateY(-2px); }
        .quick-link-icon { width: 36px; height: 36px; display: grid; place-items: center; background: rgba(255,255,255,.04); color: var(--muted); margin-bottom: 14px; }
        .quick-link:hover .quick-link-icon { background: rgba(41,194,236,.1); color: var(--cyan); }
        .quick-link strong { display: block; font-size: 12px; margin-bottom: 4px; }
        .quick-link span { color: var(--muted); font-size: 10px; line-height: 1.4; }

        @media (max-width: 1024px) {
            .admin-stat-grid { grid-template-columns: repeat(2, 1fr); }
            .quick-links { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 900px) {
            .admin-sidebar { transform: translateX(-100%); }
            .admin-main { margin-left: 0; }
            body.sidebar-mobile-open .admin-sidebar { transform: translateX(0); }
            body.sidebar-mobile-open .admin-sidebar-backdrop { display: block; }
        }
    </style>
    @stack('styles')
</head>
<body>
<aside class="admin-sidebar">
    <div class="admin-sidebar-brand">
        <img src="{{ asset('images/logo.png') }}" alt="Prime Fitness">
        <span>PRIME <small>FITNESS STUDIO</small></span>
    </div>
    <nav class="admin-nav">
        <div class="admin-nav-group">Utama</div>
        <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
            Dashboard
        </a>
        <div class="admin-nav-group">Membership</div>
        <a href="{{ route('admin.members.index') }}" class="{{ request()->routeIs('admin.members.*') ? 'active' : '' }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 22a8 8 0 0 1 16 0"/></svg>
            Member
        </a>
        <a href="{{ route('admin.plans.index') }}" class="{{ request()->routeIs('admin.plans.*') ? 'active' : '' }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
            Paket
        </a>
        <a href="{{ route('admin.analytics.index') }}" class="{{ request()->routeIs('admin.analytics.*') ? 'active' : '' }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><rect x="7" y="10" width="3" height="7"/><rect x="12" y="6" width="3" height="11"/><rect x="17" y="13" width="3" height="4"/></svg>
            Analitik Member
        </a>
        <div class="admin-nav-group">Operasional</div>
        <a href="{{ route('admin.payments.index') }}" class="{{ request()->routeIs('admin.payments.*') ? 'active' : '' }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            Pembayaran
        </a>
        <a href="{{ route('admin.checkins.index') }}" class="{{ request()->routeIs('admin.checkins.*') ? 'active' : '' }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            Check-in
        </a>
        <a href="{{ route('admin.reminders.index') }}" class="{{ request()->routeIs('admin.reminders.*') ? 'active' : '' }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
            Pengingat
        </a>
    </nav>
    <div class="admin-sidebar-footer">
        <div style="color:var(--muted);font-size:10px;margin-bottom:8px;">
            {{ auth('admin')->user()?->name ?? 'Admin' }}
        </div>
        <form method="POST" action="{{ route('admin.logout') }}">
            @csrf
            <button type="submit">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Keluar
            </button>
        </form>
    </div>
</aside>

<div class="admin-sidebar-backdrop" id="adminSidebarBackdrop"></div>

<main class="admin-main">
    <div class="admin-topbar">
        <div class="admin-topbar-left">
            <button type="button" class="admin-sidebar-toggle" id="adminSidebarToggle" title="Sembunyikan / Tampilkan Sidebar" aria-label="Toggle Sidebar">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/></svg>
            </button>
            <h1>@yield('title', 'Dashboard')</h1>
        </div>
        <div class="admin-topbar-info">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            {{ now()->isoFormat('dddd, D MMMM Y') }}
        </div>
    </div>
    <div class="admin-content">
        @if(session('success'))
        <div class="flash flash-success flash-message">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
            {{ session('success') }}
        </div>
        @endif
        @if(session('error'))
        <div class="flash flash-error flash-message">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>
            {{ session('error') }}
        </div>
        @endif
        @yield('content')
    </div>
</main>
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.flash-message').forEach(function(el) {
        setTimeout(function() { el.style.opacity = '0'; setTimeout(function() { el.remove(); }, 400); }, 4000);
    });

    const toggleBtn = document.getElementById('adminSidebarToggle');
    const backdrop = document.getElementById('adminSidebarBackdrop');
    const storageKey = 'prime_admin_sidebar_hidden';

    if (window.innerWidth > 900 && localStorage.getItem(storageKey) === '1') {
        document.body.classList.add('sidebar-collapsed');
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            if (window.innerWidth <= 900) {
                document.body.classList.toggle('sidebar-mobile-open');
            } else {
                const collapsed = document.body.classList.toggle('sidebar-collapsed');
                localStorage.setItem(storageKey, collapsed ? '1' : '0');
            }
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function() {
            document.body.classList.remove('sidebar-mobile-open');
        });
    }
});
</script>
@stack('scripts')
</body>
</html>
