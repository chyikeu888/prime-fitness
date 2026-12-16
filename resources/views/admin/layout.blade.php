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
        html { max-width: 100%; overflow-x: hidden; -webkit-text-size-adjust: 100%; }
        body { background: var(--bg); color: var(--text); font-family: var(--font-figtree), sans-serif; display: flex; min-height: 100vh; max-width: 100%; overflow-x: hidden; touch-action: manipulation; }
        a { color: inherit; text-decoration: none; }
        button { cursor: pointer; }
        button, a, input, select, textarea { touch-action: manipulation; }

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
            padding: 18px 20px;
            border-bottom: 1px solid var(--line);
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
        }
        .admin-sidebar-brand-main {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .admin-sidebar-brand-main img { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; }
        .admin-sidebar-brand-main span { font-family: var(--font-barlow); font-style: italic; font-weight: 900; font-size: 15px; line-height: 0.9; }
        .admin-sidebar-brand-main small { display: block; color: var(--muted); font-family: var(--font-figtree); font-style: normal; font-size: 7px; letter-spacing: .2em; margin-top: 5px; }
        .admin-sidebar-partner {
            width: 100%;
            padding-top: 8px;
            border-top: 1px dashed rgba(159, 178, 189, 0.2);
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 4px;
        }
        .admin-sidebar-partner-label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: .14em;
            color: var(--muted);
            font-weight: 700;
        }
        .admin-sidebar-partner img {
            width: auto;
            max-width: 100%;
            height: 36px;
            object-fit: contain;
        }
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
        .admin-main { margin-left: 220px; flex: 1; min-width: 0; width: 100%; display: flex; flex-direction: column; min-height: 100vh; transition: margin-left 0.22s ease; background: radial-gradient(circle at 92% 6%, rgba(41, 194, 236, 0.09), transparent 32%), var(--bg); }
        body.sidebar-collapsed .admin-main { margin-left: 0; }
        .admin-topbar {
            height: 58px; padding: 0 28px;
            display: flex; align-items: center; justify-content: space-between;
            border-bottom: 1px solid var(--line);
            background: rgba(15, 19, 26, 0.88);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            position: sticky; top: 0; z-index: 40;
        }
        .admin-topbar-left { display: flex; align-items: center; gap: 14px; min-width: 0; }
        .admin-sidebar-toggle {
            width: 36px; height: 36px; flex-shrink: 0;
            display: grid; place-items: center;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: var(--bg-2);
            color: var(--muted);
            transition: color 0.18s, border-color 0.18s, transform 0.15s, box-shadow 0.18s;
            -webkit-tap-highlight-color: transparent;
        }
        .admin-sidebar-toggle:hover { color: var(--cyan); border-color: var(--cyan); box-shadow: 0 0 14px rgba(41, 194, 236, 0.2); }
        .admin-sidebar-toggle:active { transform: scale(0.94); }
        .admin-sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 45;
            background: rgba(6, 10, 16, 0.65);
            backdrop-filter: blur(3px);
        }
        .admin-topbar h1 { font-family: var(--font-barlow); font-style: italic; font-size: 22px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .admin-topbar-info { display: flex; align-items: center; gap: 12px; color: var(--muted); font-size: 11px; flex-shrink: 0; }
        .admin-content { padding: 28px; flex: 1; min-width: 0; width: 100%; animation: adminFadeIn 0.28s ease-out; }
        @keyframes adminFadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
        @keyframes adminSheen { 0% { transform: translateX(-140%) skewX(-20deg); } 100% { transform: translateX(260%) skewX(-20deg); } }
        .admin-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
        .admin-grid-2 > * { min-width: 0; }

        .admin-nav a { transition: color .18s, background .18s, transform .18s; }
        .admin-nav a:hover { transform: translateX(3px); }

        /* Cards */
        .admin-stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 28px; }
        .admin-stat {
            position: relative; overflow: hidden;
            background: linear-gradient(160deg, rgba(30, 39, 52, 0.94) 0%, rgba(20, 26, 35, 0.98) 100%);
            border: 1px solid var(--line); border-radius: 10px;
            padding: 20px 22px;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05), 0 10px 24px rgba(0, 0, 0, 0.22);
            transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
        }
        .admin-stat:hover {
            transform: translateY(-3px);
            border-color: rgba(41, 194, 236, 0.38);
            box-shadow: inset 0 1px 0 rgba(41, 194, 236, 0.2), 0 16px 32px rgba(0, 0, 0, 0.34);
        }
        .admin-stat-label { color: var(--muted); font-size: 9px; text-transform: uppercase; letter-spacing: .12em; margin-bottom: 10px; }
        .admin-stat-value { font: italic 900 36px var(--font-barlow); color: var(--text); line-height: 1; }
        .admin-stat-value.cyan { color: var(--cyan); }
        .admin-stat-value.red { color: var(--red); }
        .admin-stat-sub { color: var(--muted); font-size: 10px; margin-top: 6px; }

        /* Tables */
        .admin-table-wrap {
            background: linear-gradient(180deg, rgba(28, 36, 48, 0.92), rgba(20, 26, 35, 0.98));
            border: 1px solid var(--line); border-radius: 10px;
            max-width: 100%; width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch;
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.22);
        }
        table { width: 100%; border-collapse: collapse; font-size: 12px; overflow-wrap: normal; word-break: normal; }
        th { padding: 12px 16px; text-align: left; color: var(--muted); font-size: 9px; text-transform: uppercase; letter-spacing: .1em; border-bottom: 1px solid var(--line); background: var(--bg-2); font-weight: 700; white-space: nowrap; }
        td { padding: 12px 16px; border-bottom: 1px solid rgba(159,178,189,.08); vertical-align: middle; overflow-wrap: normal; word-break: normal; transition: background-color 0.15s ease; }
        tr:last-child td { border-bottom: 0; }
        tr:hover td { background: rgba(41, 194, 236, 0.03); }
        .badge {
            display: inline-block; padding: 3px 10px; border-radius: 5px;
            font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: .06em;
        }
        .badge-active { background: rgba(41,194,236,.12); color: var(--cyan); }
        .badge-expiring { background: rgba(255,160,0,.12); color: #ffa000; }
        .badge-expired, .badge-blocked, .badge-unpaid { background: rgba(226,59,59,.12); color: var(--red); }
        .badge-pending { background: rgba(159,178,189,.1); color: var(--muted); }
        .badge-paid, .badge-allowed { background: rgba(41,194,236,.12); color: var(--cyan); }
        .badge-cash { background: rgba(100,180,100,.12); color: #7ec87e; }
        .badge-transfer { background: rgba(100,150,220,.12); color: #80a8e8; }
        .badge-qris { background: rgba(180,100,220,.12); color: #c880e8; }

        /* Buttons */
        .btn { position: relative; overflow: hidden; display: inline-flex; align-items: center; justify-content: center; text-align: center; gap: 7px; padding: 8px 18px; border-radius: 7px; font-size: 10px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; border: 0; transition: transform .18s cubic-bezier(0.22, 1, 0.36, 1), box-shadow .2s ease, opacity .2s ease, border-color .2s ease, color .2s ease, background .2s ease; }
        .btn:active { transform: scale(0.97); }
        .btn-cyan { background: linear-gradient(135deg, #35ccf4, #1eb6e0); color: var(--cyan-dark); box-shadow: 0 4px 14px rgba(41, 194, 236, 0.22); }
        .btn-cyan::before { content: ""; position: absolute; inset: 0; width: 42%; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.35), transparent); transform: translateX(-160%) skewX(-20deg); pointer-events: none; }
        .btn-cyan:hover { box-shadow: 0 8px 22px rgba(41, 194, 236, 0.34); transform: translateY(-1px); }
        .btn-cyan:hover::before { animation: adminSheen 0.6s ease; }
        .btn-outline { background: transparent; color: var(--muted); border: 1px solid var(--line); }
        .btn-outline:hover { color: var(--cyan); border-color: var(--cyan); background: rgba(41, 194, 236, 0.06); }
        .btn-red { background: rgba(226,59,59,.12); color: var(--red); }
        .btn-red:hover { background: var(--red); color: white; box-shadow: 0 6px 16px rgba(226, 59, 59, 0.28); }
        .btn-sm { padding: 5px 12px; font-size: 9px; }

        /* Forms */
        .admin-form { display: grid; gap: 20px; }
        .form-group { display: grid; gap: 7px; }
        .form-group label { color: #d5e0e5; font-size: 10px; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; }
        .form-control {
            width: 100%; background: var(--bg-2); border: 1px solid var(--line); border-radius: 8px;
            color: var(--text); padding: 12px 14px; font-family: inherit; font-size: 12px;
            outline: none; transition: border-color .2s, box-shadow .2s;
        }
        .form-control:focus { border-color: var(--cyan); box-shadow: 0 0 0 3px rgba(41, 194, 236, 0.14); }
        .form-control option { background: var(--bg-2); }
        textarea.form-control { resize: vertical; min-height: 90px; }

        /* Section header */
        .admin-section-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
        .admin-section-header h2 { font-family: var(--font-barlow); font-style: italic; font-size: 26px; }

        /* Flash */
        .flash { padding: 12px 18px; border-radius: 8px; font-size: 12px; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
        .flash-success { background: rgba(41,194,236,.1); border: 1px solid rgba(41,194,236,.3); color: var(--cyan); }
        .flash-error { background: rgba(226,59,59,.1); border: 1px solid rgba(226,59,59,.3); color: var(--red); }

        /* Search */
        .search-bar { display: flex; gap: 10px; margin-bottom: 18px; }
        .search-bar input, .search-bar select {
            background: var(--card); border: 1px solid var(--line); border-radius: 8px;
            color: var(--text); padding: 9px 14px; font-family: inherit; font-size: 11px;
            outline: none; flex: 1; transition: border-color .2s, box-shadow .2s;
        }
        .search-bar input:focus, .search-bar select:focus { border-color: var(--cyan); box-shadow: 0 0 0 3px rgba(41, 194, 236, 0.14); }

        /* Pagination */
        .pagination { display: flex; gap: 6px; margin-top: 18px; justify-content: flex-end; width: 100%; max-width: 100%; }
        ul.pagination { list-style: none; margin: 0; padding: 0; display: flex; flex-wrap: wrap; gap: 6px; justify-content: flex-end; max-width: 100%; }
        .pagination li { list-style: none; }
        .pagination a, .pagination span { display: inline-flex; align-items: center; justify-content: center; min-width: 34px; height: 34px; padding: 0 11px; background: var(--card); border: 1px solid var(--line); border-radius: 6px; font-size: 11px; color: var(--muted); transition: border-color .18s, color .18s, background .18s; }
        .pagination a:hover { border-color: var(--cyan); color: var(--cyan); background: rgba(41, 194, 236, 0.06); }
        .pagination .active span { background: var(--cyan); color: var(--cyan-dark); border-color: var(--cyan); font-weight: 700; }
        .pagination .disabled span { opacity: 0.45; }

        /* Quick links */
        .quick-links { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-top: 20px; }
        .quick-link {
            background: linear-gradient(160deg, rgba(30, 39, 52, 0.94) 0%, rgba(20, 26, 35, 0.98) 100%);
            border: 1px solid var(--line); border-radius: 10px;
            padding: 20px; transition: transform .22s ease, border-color .22s ease, box-shadow .22s ease;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05), 0 10px 24px rgba(0, 0, 0, 0.22);
        }
        .quick-link:hover { border-color: rgba(41,194,236,.42); transform: translateY(-3px); box-shadow: inset 0 1px 0 rgba(41, 194, 236, 0.2), 0 16px 32px rgba(0, 0, 0, 0.34); }
        .quick-link:active { transform: scale(0.98); }
        .quick-link-icon { width: 36px; height: 36px; border-radius: 8px; display: grid; place-items: center; background: rgba(255,255,255,.04); color: var(--muted); margin-bottom: 14px; transition: background .2s, color .2s, transform .2s; }
        .quick-link:hover .quick-link-icon { background: rgba(41,194,236,.14); color: var(--cyan); transform: scale(1.06); }
        .quick-link strong { display: block; font-size: 12px; margin-bottom: 4px; }
        .quick-link span { color: var(--muted); font-size: 10px; line-height: 1.4; }

        @media (max-width: 1024px) {
            .admin-stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .quick-links { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 900px) {
            .admin-sidebar { transform: translateX(-100%); }
            .admin-main { margin-left: 0; padding-top: 58px; }
            .admin-topbar {
                position: fixed;
                top: 0; left: 0; right: 0;
                z-index: 42;
                padding: 0 14px;
            }
            .admin-sidebar-toggle { width: 40px; height: 40px; }
            .admin-content { padding: 16px 16px calc(34px + env(safe-area-inset-bottom)); }
            .admin-grid-2 { grid-template-columns: 1fr; }
            .admin-section-header { flex-wrap: wrap; align-items: flex-start; gap: 12px; }
            .admin-section-header h2 { font-size: 22px; }
            .search-bar { flex-wrap: wrap; }
            .form-control,
            .search-bar input,
            .search-bar select,
            input:not([type="checkbox"]):not([type="radio"]),
            select,
            textarea {
                font-size: 16px !important;
            }
            body.sidebar-mobile-open { overflow: hidden; }
            body.sidebar-mobile-open .admin-sidebar { transform: translateX(0); }
            body.sidebar-mobile-open .admin-sidebar-backdrop { display: block; }
        }
        @media (max-width: 640px) {
            .admin-topbar-info { display: none; }
            .admin-stat-grid, .quick-links { gap: 10px; }
            .admin-stat { padding: 14px; min-width: 0; }
            .admin-stat-value { font-size: 28px; }
            .quick-link { padding: 14px; min-width: 0; }
            .search-bar { flex-direction: column; align-items: stretch; }
            .search-bar .btn { width: 100%; min-height: 42px; }
            .admin-table-wrap table { min-width: 540px; }
            .pagination, ul.pagination { justify-content: center; }
        }

        /* Popup Gagal Check-in (Akses Ditolak) */
        .checkin-denied-backdrop {
            position: fixed;
            inset: 0;
            z-index: 160;
            background: rgba(5, 8, 13, 0.8);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .checkin-denied-backdrop.is-closed {
            display: none;
        }
        .checkin-denied-card {
            position: relative;
            width: 100%;
            max-width: 500px;
            background: #101620;
            border: 1px solid rgba(159, 178, 189, 0.22);
            border-radius: 14px;
            padding: 36px 34px 32px;
            text-align: center;
            box-shadow: 0 28px 70px rgba(0, 0, 0, 0.68);
        }
        .checkin-denied-close {
            position: absolute;
            top: 18px;
            right: 18px;
            background: none;
            border: 0;
            color: #cbd5e1;
            padding: 4px;
            line-height: 1;
        }
        .checkin-denied-close:hover {
            color: #ffffff;
        }
        .checkin-denied-icon {
            width: 54px;
            height: 54px;
            margin: 0 auto;
            border-radius: 50%;
            border: 2.5px solid #ef4444;
            color: #ef4444;
            display: grid;
            place-items: center;
            box-shadow: 0 0 24px rgba(239, 68, 68, 0.16);
        }
        .checkin-denied-eyebrow {
            margin-top: 16px;
            color: #ef4444;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }
        .checkin-denied-title {
            margin-top: 10px;
            color: #ffffff;
            font-family: var(--font-figtree), sans-serif;
            font-size: 27px;
            font-weight: 800;
            letter-spacing: 0.02em;
            line-height: 1.2;
            text-transform: uppercase;
        }
        .checkin-denied-desc {
            margin-top: 12px;
            color: var(--muted);
            font-size: 13.5px;
            line-height: 1.6;
        }
        .checkin-denied-member {
            margin-top: 24px;
            background: #1a2330;
            border: 1px solid rgba(159, 178, 189, 0.14);
            border-radius: 10px;
            padding: 16px 22px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            text-align: left;
        }
        .checkin-denied-col + .checkin-denied-col {
            border-left: 1px solid rgba(159, 178, 189, 0.16);
            padding-left: 22px;
        }
        .checkin-denied-col:first-child {
            padding-right: 16px;
        }
        .checkin-denied-col small {
            display: block;
            color: var(--muted);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }
        .checkin-denied-col strong {
            display: block;
            margin-top: 5px;
            color: #ffffff;
            font-size: 16px;
            font-weight: 800;
            word-break: break-word;
        }
        .checkin-denied-btn {
            margin-top: 24px;
            min-width: 164px;
            height: 42px;
            padding: 0 28px;
            border-radius: 8px;
            border: 1px solid rgba(159, 178, 189, 0.34);
            background: transparent;
            color: #ffffff;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            transition: border-color 0.15s ease, color 0.15s ease, background 0.15s ease;
        }
        .checkin-denied-btn:hover {
            border-color: var(--cyan);
            color: var(--cyan);
            background: rgba(41, 194, 236, 0.06);
        }
        @media (max-width: 520px) {
            .checkin-denied-card { padding: 30px 20px 26px; }
            .checkin-denied-title { font-size: 22px; }
            .checkin-denied-member { grid-template-columns: 1fr; gap: 12px; }
            .checkin-denied-col + .checkin-denied-col { border-left: 0; border-top: 1px solid rgba(159, 178, 189, 0.16); padding-left: 0; padding-top: 12px; }
        }
    </style>
    @stack('styles')
</head>
<body>
<aside class="admin-sidebar">
    <div class="admin-sidebar-brand">
        <div class="admin-sidebar-brand-main">
            <img src="{{ asset('images/logo.png') }}" alt="Prime Fitness">
            <span>PRIME <small>FITNESS STUDIO</small></span>
        </div>
        <div class="admin-sidebar-partner">
            <span class="admin-sidebar-partner-label">In collaboration with</span>
            <img src="{{ asset('images/asah-partner.png') }}" alt="Asah led by Dicoding supported by GoTo">
        </div>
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
            Reminder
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
        @php $chatMenunggu = app(\App\Services\AiService::class)->jumlahPerluDibalas(); @endphp
        <a href="{{ route('admin.chat.index') }}" class="{{ request()->routeIs('admin.chat.*') ? 'active' : '' }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            Chat
            @if($chatMenunggu)
            <span id="chatNavBadge" title="{{ $chatMenunggu }} chat menunggu balasan" style="margin-left:auto;background:var(--red);color:#fff;font-size:11px;font-weight:800;min-width:22px;height:20px;padding:0 6px;display:inline-flex;align-items:center;justify-content:center;">{{ $chatMenunggu }}</span>
            @endif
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

@if(session('checkin_denied'))
@php $denied = session('checkin_denied'); @endphp
<div class="checkin-denied-backdrop" id="checkinDeniedModal" role="alertdialog" aria-modal="true" aria-labelledby="checkinDeniedTitle">
    <div class="checkin-denied-card">
        <button type="button" class="checkin-denied-close" data-close-checkin-denied aria-label="Tutup">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>

        <div class="checkin-denied-icon" aria-hidden="true">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="7" x2="12" y2="13"/><circle cx="12" cy="17" r="0.6" fill="currentColor"/></svg>
        </div>

        <div class="checkin-denied-eyebrow">AKSES DITOLAK</div>
        <h2 class="checkin-denied-title" id="checkinDeniedTitle">{{ $denied['reason_title'] ?? 'MASA AKTIF HABIS' }}</h2>

        <p class="checkin-denied-desc">
            @foreach(($denied['reason_lines'] ?? []) as $idx => $line)
                @if($idx > 0)<br>@endif{{ $line }}
            @endforeach
        </p>

        <div class="checkin-denied-member">
            <div class="checkin-denied-col">
                <small>Nama Member</small>
                <strong>{{ $denied['member_name'] ?? '—' }}</strong>
            </div>
            <div class="checkin-denied-col">
                <small>Kode Member</small>
                <strong>{{ $denied['member_code'] ?? '—' }}</strong>
            </div>
        </div>

        <button type="button" class="checkin-denied-btn" data-close-checkin-denied>TUTUP</button>
    </div>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.flash-message').forEach(function(el) {
        setTimeout(function() { el.style.opacity = '0'; setTimeout(function() { el.remove(); }, 400); }, 4000);
    });

    const deniedModal = document.getElementById('checkinDeniedModal');
    if (deniedModal) {
        const closeDenied = function() {
            deniedModal.classList.add('is-closed');
        };
        deniedModal.querySelectorAll('[data-close-checkin-denied]').forEach(function(btn) {
            btn.addEventListener('click', closeDenied);
        });
        deniedModal.addEventListener('click', function(e) {
            if (e.target === deniedModal) {
                closeDenied();
            }
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !deniedModal.classList.contains('is-closed')) {
                closeDenied();
            }
        });
    }

    const toggleBtn = document.getElementById('adminSidebarToggle');
    const backdrop = document.getElementById('adminSidebarBackdrop');
    const storageKey = 'prime_admin_sidebar_hidden';

    if (window.innerWidth > 900 && localStorage.getItem(storageKey) === '1') {
        document.body.classList.add('sidebar-collapsed');
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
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

    document.querySelectorAll('.admin-nav a').forEach(function(link) {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 900) {
                document.body.classList.remove('sidebar-mobile-open');
            }
        });
    });

    if (!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
        document.querySelectorAll('.admin-stat-value, .analytics-stat-val').forEach(function(el) {
            const raw = (el.textContent || '').trim();
            if (!/^\d{1,4}$/.test(raw)) return;
            const target = parseInt(raw, 10);
            if (target <= 0) return;
            const start = performance.now();
            const duration = 450;
            const tick = function(now) {
                const progress = Math.min(1, (now - start) / duration);
                const eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = String(Math.round(target * eased));
                if (progress < 1) requestAnimationFrame(tick);
                else el.textContent = raw;
            };
            requestAnimationFrame(tick);
        });
    }
});
</script>
@stack('scripts')
</body>
</html>
