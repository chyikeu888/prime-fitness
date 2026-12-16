@extends('admin.layout')
@section('title', 'Reminder')

@push('styles')
<style>
    .analytics-subtitle {
        color: var(--muted);
        font-size: 12px;
        margin-bottom: 20px;
    }

    .analytics-alert {
        margin-bottom: 18px;
        padding: 12px 16px;
        border-radius: 8px;
        font-size: 12px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .analytics-alert--warn {
        border: 1px solid rgba(251, 191, 36, 0.35);
        background: rgba(251, 191, 36, 0.08);
        color: #fcd34d;
    }
    .analytics-alert--info {
        border: 1px solid rgba(41, 194, 236, 0.3);
        background: rgba(41, 194, 236, 0.08);
        color: #bae6fd;
    }

    /* Stat Cards */
    .analytics-stat-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 20px;
    }
    .analytics-stat-card {
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 18px 20px;
        display: flex;
        align-items: flex-start;
        gap: 14px;
        text-decoration: none;
        color: inherit;
        transition: border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
    }
    .analytics-stat-card:hover {
        border-color: rgba(41, 194, 236, 0.45);
        transform: translateY(-2px);
    }
    .analytics-stat-card.is-selected {
        border-color: var(--cyan);
        box-shadow: 0 0 0 1px rgba(41, 194, 236, 0.25);
    }
    .analytics-stat-icon {
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        border-radius: 8px;
        display: grid;
        place-items: center;
        border: 1px solid rgba(159, 178, 189, 0.16);
        background: rgba(255, 255, 255, 0.03);
        color: var(--muted);
    }
    .analytics-stat-icon.is-green {
        color: #22c55e;
        background: rgba(34, 197, 94, 0.1);
        border-color: rgba(34, 197, 94, 0.25);
    }
    .analytics-stat-icon.is-red {
        color: #f45b69;
        background: rgba(244, 91, 105, 0.1);
        border-color: rgba(244, 91, 105, 0.25);
    }
    .analytics-stat-icon.is-amber {
        color: #eab308;
        background: rgba(234, 179, 8, 0.1);
        border-color: rgba(234, 179, 8, 0.25);
    }
    .analytics-stat-label {
        color: var(--muted);
        font-size: 9px;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        margin-bottom: 6px;
    }
    .analytics-stat-val {
        font: italic 900 34px var(--font-barlow);
        line-height: 1;
        color: var(--text);
    }
    .analytics-stat-val.is-green { color: #22c55e; }
    .analytics-stat-val.is-red { color: #f45b69; }
    .analytics-stat-val.is-amber { color: #eab308; }
    .analytics-stat-sub {
        color: var(--muted);
        font-size: 10px;
        margin-top: 6px;
    }

    /* Middle Grid */
    .analytics-mid-grid {
        display: grid;
        grid-template-columns: 380px 1fr;
        gap: 20px;
        margin-bottom: 20px;
    }
    .analytics-panel {
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: 10px;
        padding: 22px 24px;
    }
    .analytics-panel-title {
        font-family: var(--font-barlow);
        font-style: italic;
        font-weight: 800;
        font-size: 20px;
        color: var(--text);
        letter-spacing: 0.02em;
    }
    .analytics-panel-sub {
        color: var(--muted);
        font-size: 11px;
        margin-top: 3px;
        margin-bottom: 20px;
    }

    /* Donut */
    .analytics-donut-wrap {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 6px 0 4px;
    }
    .analytics-donut-box {
        position: relative;
        width: 184px;
        height: 184px;
    }
    .analytics-donut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        pointer-events: none;
    }
    .analytics-donut-center strong {
        font: italic 900 34px var(--font-barlow);
        line-height: 1;
        color: var(--text);
    }
    .analytics-donut-center span {
        color: var(--muted);
        font-size: 11px;
        margin-top: 4px;
    }
    .analytics-legend {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 16px;
        margin-top: 18px;
        font-size: 11px;
        color: var(--text);
    }
    .analytics-legend-item {
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }
    .analytics-dot {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }

    /* Segmentation */
    .analytics-seg-list {
        display: grid;
        gap: 16px;
    }
    .analytics-seg-head {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 7px;
        font-size: 12px;
    }
    .analytics-seg-left {
        display: flex;
        align-items: baseline;
        gap: 12px;
        flex-wrap: wrap;
    }
    .analytics-seg-left strong {
        color: var(--text);
        font-weight: 700;
    }
    .analytics-seg-left span {
        color: var(--muted);
        font-size: 11px;
    }
    .analytics-seg-right {
        color: var(--text);
        font-weight: 700;
        white-space: nowrap;
    }
    .analytics-seg-right small {
        color: var(--muted);
        font-weight: 500;
        font-size: 11px;
    }
    .analytics-bar-track {
        height: 8px;
        border-radius: 999px;
        background: rgba(159, 178, 189, 0.14);
        overflow: hidden;
    }
    .analytics-bar-fill {
        height: 100%;
        border-radius: 999px;
        transition: width 0.5s ease;
    }

    /* Priority Table */
    .analytics-priority-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 74px;
        padding: 4px 12px;
        border-radius: 4px;
        font-size: 9px;
        font-weight: 800;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }
    .analytics-priority-pill--high {
        background: rgba(244, 91, 105, 0.16);
        color: #ff7b86;
        border: 1px solid rgba(244, 91, 105, 0.3);
    }
    .analytics-priority-pill--medium {
        background: rgba(234, 179, 8, 0.14);
        color: #facc15;
        border: 1px solid rgba(234, 179, 8, 0.3);
    }
    .analytics-priority-pill--normal {
        background: rgba(159, 178, 189, 0.12);
        color: var(--muted);
        border: 1px solid rgba(159, 178, 189, 0.22);
    }

    /* WhatsApp Action Button & Modal */
    .wa-reminder-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 13px;
        border: 0;
        border-radius: 6px;
        background: #22c55e;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
        transition: background 0.15s ease, transform 0.15s ease;
    }
    .wa-reminder-btn:hover {
        background: #16a34a;
        transform: translateY(-1px);
    }

    .wa-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 120;
        background: rgba(6, 10, 16, 0.78);
        backdrop-filter: blur(4px);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .wa-modal-backdrop.is-open {
        display: flex;
    }
    .wa-modal-card {
        width: 100%;
        max-width: 540px;
        background: #131b26;
        border: 1px solid rgba(41, 194, 236, 0.45);
        border-radius: 12px;
        box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55), 0 0 0 1px rgba(41, 194, 236, 0.1);
        overflow: hidden;
    }
    .wa-modal-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        padding: 20px 22px 16px;
        border-bottom: 1px solid var(--line);
    }
    .wa-modal-title-wrap {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .wa-modal-icon {
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: rgba(34, 197, 94, 0.14);
        border: 1px solid rgba(34, 197, 94, 0.35);
        color: #22c55e;
        display: grid;
        place-items: center;
        flex-shrink: 0;
    }
    .wa-modal-head h3 {
        font-family: var(--font-figtree);
        font-size: 16px;
        font-weight: 800;
        color: var(--text);
        margin: 0;
    }
    .wa-modal-head p {
        font-size: 11px;
        color: var(--muted);
        margin-top: 3px;
    }
    .wa-modal-close {
        background: none;
        border: 0;
        color: var(--muted);
        padding: 4px;
        line-height: 1;
    }
    .wa-modal-close:hover {
        color: var(--text);
    }
    .wa-modal-body {
        padding: 18px 22px;
        display: grid;
        gap: 14px;
    }
    .wa-member-box {
        display: grid;
        grid-template-columns: 1fr 1fr;
        background: rgba(15, 19, 26, 0.65);
        border: 1px solid var(--line);
        border-radius: 8px;
        overflow: hidden;
    }
    .wa-member-cell {
        padding: 12px 14px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .wa-member-cell + .wa-member-cell {
        border-left: 1px solid var(--line);
    }
    .wa-member-cell svg {
        color: var(--muted);
        flex-shrink: 0;
    }
    .wa-member-cell small {
        display: block;
        color: var(--muted);
        font-size: 10px;
        margin-bottom: 2px;
    }
    .wa-member-cell strong {
        display: block;
        color: var(--text);
        font-size: 13px;
        font-weight: 800;
        word-break: break-word;
    }
    .wa-status-banner {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 10px 14px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 700;
    }
    .wa-status-banner.is-expiring {
        background: rgba(234, 179, 8, 0.12);
        border: 1px solid rgba(234, 179, 8, 0.32);
        color: #facc15;
    }
    .wa-status-banner.is-expired {
        background: rgba(244, 91, 105, 0.12);
        border: 1px solid rgba(244, 91, 105, 0.35);
        color: #ff7b86;
    }
    .wa-msg-label {
        display: block;
        color: var(--text);
        font-size: 11px;
        font-weight: 700;
        margin-bottom: 7px;
    }
    .wa-msg-textarea {
        width: 100%;
        min-height: 112px;
        padding: 12px 14px;
        border-radius: 8px;
        border: 1px solid rgba(41, 194, 236, 0.55);
        background: #0d131b;
        color: var(--text);
        font-family: var(--font-figtree);
        font-size: 13px;
        line-height: 1.55;
        resize: vertical;
    }
    .wa-msg-textarea:focus {
        outline: none;
        border-color: var(--cyan);
        box-shadow: 0 0 0 2px rgba(41, 194, 236, 0.18);
    }
    .wa-modal-foot {
        padding: 14px 22px 18px;
        border-top: 1px solid var(--line);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }
    .wa-modal-note {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: var(--muted);
        font-size: 10px;
    }
    .wa-modal-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        margin-left: auto;
    }
    .wa-btn-cancel {
        padding: 9px 16px;
        border-radius: 6px;
        border: 1px solid var(--line);
        background: rgba(255, 255, 255, 0.04);
        color: var(--text);
        font-size: 11px;
        font-weight: 700;
    }
    .wa-btn-cancel:hover {
        border-color: var(--muted);
    }
    .wa-btn-send {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 16px;
        border-radius: 6px;
        border: 0;
        background: #22c55e;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
    }
    .wa-btn-send:hover {
        background: #16a34a;
    }

    @media (max-width: 560px) {
        .wa-member-box {
            grid-template-columns: 1fr;
        }
        .wa-member-cell + .wa-member-cell {
            border-left: 0;
            border-top: 1px solid var(--line);
        }
    }

    @media (max-width: 1120px) {
        .analytics-mid-grid {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 960px) {
        .analytics-stat-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    .analytics-stat-grid--two {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        margin-bottom: 20px;
    }
    .analytics-stat-card,
    .analytics-panel {
        min-width: 0;
        overflow-wrap: break-word;
    }
    .analytics-panel table,
    .analytics-panel th,
    .analytics-panel td {
        overflow-wrap: normal;
        word-break: normal;
    }
    .analytics-donut-box svg {
        width: 100%;
        height: 100%;
        display: block;
    }

    @media (max-width: 560px) {
        .analytics-stat-grid,
        .analytics-stat-grid--two {
            grid-template-columns: 1fr;
        }
        .analytics-panel {
            padding: 18px 16px;
        }
        .analytics-donut-box {
            width: 172px;
            height: 172px;
            margin: 0 auto;
        }
        .analytics-donut-center {
            padding: 16px;
        }
        .analytics-donut-center strong {
            font-family: var(--font-figtree), sans-serif;
            font-style: normal;
            font-weight: 800;
            font-size: 28px;
            line-height: 1.05;
        }
        .analytics-donut-center span {
            font-size: 11px;
            margin-top: 4px;
        }
        .analytics-legend {
            gap: 8px 14px;
        }
    }
</style>
@endpush

@section('content')
@php
    $fmtNum = fn (int $n): string => number_format($n, 0, ',', '.');
    $fmtPct = fn (float $p): string => number_format($p, 2, ',', '.');
    $radius = 68;
    $circumference = 2 * pi() * $radius;
    $activeLen = $totalMembers > 0 ? ($activeCount / $totalMembers) * $circumference : 0;
    $expiredLen = $totalMembers > 0 ? ($expiredCount / $totalMembers) * $circumference : 0;
    $incompletePercent = $totalMembers > 0 ? round(($incompleteCount / $totalMembers) * 100, 2) : 0.0;
@endphp

<p class="analytics-subtitle">Pantau status keanggotaan dan siklus member berdasarkan data spreadsheet tersinkronisasi.</p>

@if(!empty($syncWarning))
<div class="analytics-alert analytics-alert--warn">
    <span>{{ $syncWarning }} (Menampilkan data terakhir di database.)</span>
</div>
@endif

@if($incompleteCount > 0)
<div class="analytics-alert analytics-alert--info">
    <span>Terdapat <strong>{{ $fmtNum($incompleteCount) }}</strong> member ({{ $fmtPct($incompletePercent) }}%) dengan tanggal berakhir kosong atau belum lengkap yang dipisahkan dari segmentasi masa aktif.</span>
</div>
@endif

{{-- 1. Kartu Statistik (Klik untuk melihat daftar member) --}}
<div class="analytics-stat-grid">
    <a href="{{ route('admin.analytics.index', ['category' => 'total']) }}#daftar-member" class="analytics-stat-card {{ $selectedCategory === 'total' ? 'is-selected' : '' }}">
        <div class="analytics-stat-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
        </div>
        <div>
            <div class="analytics-stat-label">Total Member</div>
            <div class="analytics-stat-val">{{ $fmtNum($totalMembers) }}</div>
            <div class="analytics-stat-sub">Seluruh data terdaftar</div>
        </div>
    </a>

    <a href="{{ route('admin.analytics.index', ['category' => 'active']) }}#daftar-member" class="analytics-stat-card {{ $selectedCategory === 'active' ? 'is-selected' : '' }}">
        <div class="analytics-stat-icon is-green">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="8" r="4"/><path d="M3 21a7 7 0 0 1 14 0"/><path d="m16 11 2 2 4-4"/></svg>
        </div>
        <div>
            <div class="analytics-stat-label">Member Aktif</div>
            <div class="analytics-stat-val is-green">{{ $fmtNum($activeCount) }}</div>
            <div class="analytics-stat-sub">{{ $fmtPct($activePercent) }}% dari total</div>
        </div>
    </a>

    <a href="{{ route('admin.analytics.index', ['category' => 'expired']) }}#daftar-member" class="analytics-stat-card {{ $selectedCategory === 'expired' ? 'is-selected' : '' }}">
        <div class="analytics-stat-icon is-red">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="8" r="4"/><path d="M3 21a7 7 0 0 1 14 0"/><path d="m17 9 4 4m0-4-4 4"/></svg>
        </div>
        <div>
            <div class="analytics-stat-label">Member Expired</div>
            <div class="analytics-stat-val is-red">{{ $fmtNum($expiredCount) }}</div>
            <div class="analytics-stat-sub">{{ $fmtPct($expiredPercent) }}% dari total</div>
        </div>
    </a>

    <a href="{{ route('admin.analytics.index', ['category' => 'expiring']) }}#daftar-member" class="analytics-stat-card {{ $selectedCategory === 'expiring' ? 'is-selected' : '' }}">
        <div class="analytics-stat-icon is-amber">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        </div>
        <div>
            <div class="analytics-stat-label">Segera Berakhir</div>
            <div class="analytics-stat-val is-amber">{{ $fmtNum($expiringSoonCount) }}</div>
            <div class="analytics-stat-sub">Sisa 0–3 hari</div>
        </div>
    </a>
</div>

{{-- 1b. Kartu Reminder Masa Aktif Personal Trainer (PT) --}}
<div class="analytics-stat-grid analytics-stat-grid--two">
    <a href="{{ route('admin.analytics.index', ['category' => 'pt_expiring']) }}#daftar-member" class="analytics-stat-card {{ $selectedCategory === 'pt_expiring' ? 'is-selected' : '' }}">
        <div class="analytics-stat-icon is-amber">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        </div>
        <div>
            <div class="analytics-stat-label">Reminder PT Segera Habis</div>
            <div class="analytics-stat-val is-amber">{{ $fmtNum($ptExpiringCount) }}</div>
            <div class="analytics-stat-sub">Masa aktif PT tinggal 0–3 hari lagi</div>
        </div>
    </a>

    <a href="{{ route('admin.analytics.index', ['category' => 'pt_expired']) }}#daftar-member" class="analytics-stat-card {{ $selectedCategory === 'pt_expired' ? 'is-selected' : '' }}">
        <div class="analytics-stat-icon is-red">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        </div>
        <div>
            <div class="analytics-stat-label">Reminder PT Lewat Expired</div>
            <div class="analytics-stat-val is-red">{{ $fmtNum($ptExpiredCount) }}</div>
            <div class="analytics-stat-sub">
                &ge;3h ({{ $ptMilestoneCounts[3] }}) · &ge;7h ({{ $ptMilestoneCounts[7] }}) · &ge;14h ({{ $ptMilestoneCounts[14] }}) · &ge;21h ({{ $ptMilestoneCounts[21] }}) · &ge;30h ({{ $ptMilestoneCounts[30] }})
            </div>
        </div>
    </a>
</div>

@if($filteredMembers !== null)
{{-- Daftar Member Berdasarkan Kategori Kartu --}}
<section id="daftar-member" class="analytics-panel" style="margin-bottom:20px;padding:22px 0 0;">
    <div style="padding:0 24px 16px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
        <div>
            <h2 class="analytics-panel-title">Daftar {{ $categoryLabels[$selectedCategory] }}</h2>
            <p class="analytics-panel-sub" style="margin-bottom:0;">Menampilkan {{ $fmtNum($filteredMembers->total()) }} member yang sesuai.</p>
        </div>
        <a href="{{ route('admin.analytics.index') }}" class="btn btn-outline btn-sm">Tutup Daftar</a>
    </div>

    <div style="padding:0 24px 16px;">
        <form method="GET" action="{{ route('admin.analytics.index') }}#daftar-member" class="search-bar" style="margin-bottom:0;">
            <input type="hidden" name="category" value="{{ $selectedCategory }}">
            @if($expiredDays)
            <input type="hidden" name="expired_days" value="{{ $expiredDays }}">
            @endif
            @if($expiringDays)
            <input type="hidden" name="expiring_days" value="{{ $expiringDays }}">
            @endif
            @if($ptOverdueDaysFilter)
            <input type="hidden" name="pt_overdue_days" value="{{ $ptOverdueDaysFilter }}">
            @endif
            @if($ptExpiringDaysFilter)
            <input type="hidden" name="pt_expiring_days" value="{{ $ptExpiringDaysFilter }}">
            @endif
            <input type="text" name="search" placeholder="Cari nama, nomor member, atau nama PT..." value="{{ $search }}">
            <button type="submit" class="btn btn-cyan">Cari</button>
            @if($search !== '' || $expiredDays !== null || $expiringDays !== null || $ptOverdueDaysFilter !== null || $ptExpiringDaysFilter !== null)
            <a href="{{ route('admin.analytics.index', ['category' => $selectedCategory]) }}#daftar-member" class="btn btn-outline">Reset</a>
            @endif
        </form>

        @if($selectedCategory === 'expired')
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;">
            <a
                href="{{ route('admin.analytics.index', array_filter(['category' => 'expired', 'expired_days' => $expiredDays === '5' ? null : '5', 'search' => $search ?: null])) }}#daftar-member"
                class="btn {{ $expiredDays === '5' ? 'btn-cyan' : 'btn-outline' }} btn-sm"
            >
                Expired 5 Hari
            </a>
            <a
                href="{{ route('admin.analytics.index', array_filter(['category' => 'expired', 'expired_days' => $expiredDays === '20' ? null : '20', 'search' => $search ?: null])) }}#daftar-member"
                class="btn {{ $expiredDays === '20' ? 'btn-cyan' : 'btn-outline' }} btn-sm"
            >
                Expired 20 Hari
            </a>
        </div>
        @elseif($selectedCategory === 'expiring')
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;">
            <a
                href="{{ route('admin.analytics.index', array_filter(['category' => 'expiring', 'expiring_days' => $expiringDays === '3' ? null : '3', 'search' => $search ?: null])) }}#daftar-member"
                class="btn {{ $expiringDays === '3' ? 'btn-cyan' : 'btn-outline' }} btn-sm"
            >
                3 Hari Akan Expired
            </a>
        </div>
        @elseif($selectedCategory === 'pt_expiring')
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;">
            <a
                href="{{ route('admin.analytics.index', array_filter(['category' => 'pt_expiring', 'pt_expiring_days' => $ptExpiringDaysFilter === '3' ? null : '3', 'search' => $search ?: null])) }}#daftar-member"
                class="btn {{ $ptExpiringDaysFilter === '3' ? 'btn-cyan' : 'btn-outline' }} btn-sm"
            >
                Tepat 3 Hari Lagi Habis
            </a>
        </div>
        @elseif($selectedCategory === 'pt_expired')
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;">
            @foreach([3 => '25rb', 7 => '50rb', 14 => '100rb', 21 => '150rb', 30 => '200rb'] as $mDays => $mFee)
            <a
                href="{{ route('admin.analytics.index', array_filter(['category' => 'pt_expired', 'pt_overdue_days' => (string) $ptOverdueDaysFilter === (string) $mDays ? null : (string) $mDays, 'search' => $search ?: null])) }}#daftar-member"
                class="btn {{ (string) $ptOverdueDaysFilter === (string) $mDays ? 'btn-cyan' : 'btn-outline' }} btn-sm"
            >
                Lewat &ge; {{ $mDays }} Hari ({{ $ptMilestoneCounts[$mDays] ?? 0 }}) • Denda {{ $mFee }}
            </a>
            @endforeach
        </div>
        @endif
    </div>

    @php
        $isPtCategory = in_array($selectedCategory, ['pt_expiring', 'pt_expired'], true);
        $showWaAction = in_array($selectedCategory, ['expiring', 'expired', 'pt_expiring', 'pt_expired'], true);
    @endphp

    <div id="waPreviewNotice" class="analytics-alert analytics-alert--info" style="display:none;margin:0 24px 16px;">
        <span id="waPreviewNoticeText"></span>
    </div>

    <div class="admin-table-wrap" style="border:0;border-top:1px solid var(--line);border-radius:0 0 10px 10px;">
        <table>
            <thead>
                <tr>
                    <th>Nomor Member</th>
                    <th>Nama</th>
                    @if($isPtCategory)
                    <th>Personal Trainer &amp; Sesi</th>
                    <th>Expired PT</th>
                    <th>Status &amp; Denda PT</th>
                    @else
                    <th>Tanggal Berakhir</th>
                    <th>Status</th>
                    @endif
                    @if($showWaAction)
                    <th style="text-align:right;">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @php $todayStart = now()->startOfDay(); @endphp
                @forelse($filteredMembers as $m)
                @php
                    $displayName = \Illuminate\Support\Str::title(strtolower(trim((string) $m->full_name)));
                    $phoneDisplay = trim((string) ($m->phone ?? '')) !== '' && trim((string) $m->phone) !== '-' ? $m->phone : 'Nomor belum tersedia';

                    if ($isPtCategory) {
                        $coachName = $m->personalTrainer?->name ?? 'Personal Trainer';
                        $ptEndDateIndo = $m->pt_expires_at ? $m->pt_expires_at->copy()->locale('id')->translatedFormat('d F Y') : '-';
                        $ptDiff = $m->pt_expires_at ? $todayStart->diffInDays($m->pt_expires_at->copy()->startOfDay(), false) : null;
                        $sesiText = $m->pt_session_status_text ?: $m->pt_session_label;
                        $ptPenalty = $m->pt_reactivation_penalty;

                        if ($selectedCategory === 'pt_expiring' && $ptDiff !== null) {
                            $statusBadge = 'expiring';
                            $statusText = $ptDiff === 0 ? 'Habis Hari Ini' : "Sisa {$ptDiff} hari lagi";
                            $waStatusLabel = $ptDiff === 0
                                ? "Sesi PT {$coachName} berakhir hari ini ({$ptEndDateIndo})"
                                : "Sesi PT {$coachName} tinggal {$ptDiff} hari lagi ({$ptEndDateIndo})";
                            $waDefaultMessage = $ptDiff === 0
                                ? "Halo {$displayName}, masa aktif sesi PT Anda bersama {$coachName} ({$sesiText}) berakhir hari ini ({$ptEndDateIndo}). Apakah Anda ingin memperpanjang sesi PT bersama {$coachName}? Yuk perpanjang melalui menu Pembayaran di Prime Fitness Studio. Terima kasih!"
                                : "Halo {$displayName}, masa aktif sesi PT Anda bersama {$coachName} ({$sesiText}) tinggal {$ptDiff} hari lagi (berakhir {$ptEndDateIndo}). Apakah Anda ingin memperpanjang sesi PT bersama {$coachName}? Yuk perpanjang sebelum habis melalui menu Pembayaran di Prime Fitness Studio. Terima kasih!";
                        } else {
                            $overdueAgo = $ptDiff !== null ? abs($ptDiff) : 0;
                            $statusBadge = 'expired';
                            $statusText = "Lewat {$overdueAgo} hari" . ($ptPenalty > 0 ? ' • Denda Rp ' . number_format($ptPenalty, 0, ',', '.') : '');
                            $waStatusLabel = "Sesi PT {$coachName} sudah lewat {$overdueAgo} hari" . ($ptPenalty > 0 ? ' (Denda Rp ' . number_format($ptPenalty, 0, ',', '.') . ')' : '');
                            $penaltySentence = $ptPenalty > 0
                                ? ' Karena sudah lewat dari ' . $overdueAgo . ' hari, reaktivasi dikenakan denda sebesar Rp ' . number_format($ptPenalty, 0, ',', '.') . '.'
                                : '';
                            $waDefaultMessage = "Halo {$displayName}, masa aktif sesi PT Anda bersama {$coachName} sudah lewat dari {$overdueAgo} hari ({$ptEndDateIndo}). Apakah Anda ingin memperpanjang sesi PT bersama {$coachName} atau tidak?{$penaltySentence} Silakan lakukan konfirmasi atau pembayaran di website Prime Fitness Studio. Terima kasih!";
                        }
                    } else {
                        $diffDays = null;
                        if (!$m->end_date) {
                            $statusBadge = 'pending';
                            $statusText = 'Belum Lengkap';
                        } else {
                            $diffDays = $todayStart->diffInDays($m->end_date->copy()->startOfDay(), false);
                            if ($diffDays > 3) {
                                $statusBadge = 'active';
                                $statusText = 'Aktif (' . $diffDays . ' hari)';
                            } elseif ($diffDays >= 0) {
                                $statusBadge = 'expiring';
                                $statusText = 'Segera Berakhir (' . $diffDays . ' hari)';
                            } else {
                                $statusBadge = 'expired';
                                $statusText = 'Expired (' . abs($diffDays) . ' hari)';
                            }
                        }

                        $endDateIndo = $m->end_date ? $m->end_date->copy()->locale('id')->translatedFormat('d F Y') : '-';

                        if ($selectedCategory === 'expiring' && $diffDays !== null) {
                            $waStatusLabel = $diffDays === 0
                                ? 'Berakhir hari ini (' . $endDateIndo . ')'
                                : 'Akan berakhir dalam ' . $diffDays . ' hari (' . $endDateIndo . ')';
                            $waDefaultMessage = $diffDays === 0
                                ? "Halo {$displayName}, masa keanggotaan Prime Fitness Studio Anda berakhir hari ini ({$endDateIndo}). Yuk, perpanjang keanggotaan Anda agar tetap bisa berlatih. Terima kasih!"
                                : "Halo {$displayName}, masa keanggotaan Prime Fitness Studio Anda akan berakhir pada {$endDateIndo}. Yuk, perpanjang keanggotaan Anda agar tetap bisa berlatih. Terima kasih!";
                        } else {
                            $expiredAgo = $diffDays !== null ? abs($diffDays) : 0;
                            $waStatusLabel = "Sudah expired {$expiredAgo} hari";
                            $waDefaultMessage = "Halo {$displayName}, membership Prime Fitness Studio Anda sudah berakhir sejak {$expiredAgo} hari yang lalu ({$endDateIndo}). Yuk, segera perpanjang membership agar tetap bisa berlatih dan menikmati semua fasilitas di Prime Fitness Studio. Terima kasih! 💪";
                        }
                    }
                @endphp
                <tr>
                    <td style="font-family:monospace;font-size:11px;color:var(--cyan);">{{ $m->member_code }}</td>
                    <td>
                        <a href="{{ route('admin.members.show', $m) }}" style="color:var(--text);font-weight:600;">{{ $m->full_name }}</a>
                    </td>
                    @if($isPtCategory)
                    <td style="font-size:11px;">
                        <div style="font-weight:600;color:var(--cyan);">{{ $m->personalTrainer?->name ?? '—' }}</div>
                        <div style="color:var(--muted);font-size:10px;">{{ $m->pt_session_status_text ?: $m->pt_session_label }}</div>
                    </td>
                    <td style="color:var(--muted);font-size:11px;">{{ $m->pt_expires_at?->format('d M Y') ?? '—' }}</td>
                    <td><span class="badge badge-{{ $statusBadge }}">{{ $statusText }}</span></td>
                    @else
                    <td style="color:var(--muted);font-size:11px;">{{ $m->end_date?->format('d M Y') ?? '—' }}</td>
                    <td><span class="badge badge-{{ $statusBadge }}">{{ $statusText }}</span></td>
                    @endif
                    @if($showWaAction)
                    <td style="text-align:right;">
                        <button
                            type="button"
                            class="wa-reminder-btn"
                            data-open-wa-modal
                            data-member-id="{{ $m->id }}"
                            data-member-name="{{ $m->full_name }}"
                            data-member-phone="{{ $phoneDisplay }}"
                            data-member-type="{{ $selectedCategory }}"
                            data-reminder-type="{{ $isPtCategory ? 'pt' : 'membership' }}"
                            data-member-status="{{ $waStatusLabel }}"
                            data-member-message="{{ $waDefaultMessage }}"
                        >
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                            Kirim Reminder
                        </button>
                    </td>
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="{{ ($isPtCategory ? 5 : 4) + ($showWaAction ? 1 : 0) }}" style="text-align:center;color:var(--muted);padding:34px;">Tidak ada member yang sesuai dengan pencarian atau kategori ini.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($filteredMembers->hasPages())
    <div style="padding:14px 24px 18px;">
        <div class="pagination" style="margin-top:0;">
            {{ $filteredMembers->links('pagination::default') }}
        </div>
    </div>
    @endif
</section>
@endif

{{-- 2 & 3. Donut Status + Segmentasi Masa Keanggotaan --}}
<div class="analytics-mid-grid">
    <section class="analytics-panel">
        <h2 class="analytics-panel-title">Status Keanggotaan</h2>
        <p class="analytics-panel-sub">Perbandingan member aktif dan expired.</p>

        <div class="analytics-donut-wrap">
            <div class="analytics-donut-box">
                <svg width="184" height="184" viewBox="0 0 180 180" aria-label="Grafik donat status keanggotaan">
                    <circle cx="90" cy="90" r="{{ $radius }}" fill="none" stroke="rgba(159, 178, 189, 0.14)" stroke-width="20"/>
                    @if($totalMembers > 0)
                    <circle
                        cx="90" cy="90" r="{{ $radius }}"
                        fill="none"
                        stroke="#f45b69"
                        stroke-width="20"
                        stroke-dasharray="{{ number_format($expiredLen, 3, '.', '') }} {{ number_format($circumference, 3, '.', '') }}"
                        stroke-dashoffset="-{{ number_format($activeLen, 3, '.', '') }}"
                        transform="rotate(-90 90 90)"
                    />
                    <circle
                        cx="90" cy="90" r="{{ $radius }}"
                        fill="none"
                        stroke="#22c55e"
                        stroke-width="20"
                        stroke-dasharray="{{ number_format($activeLen, 3, '.', '') }} {{ number_format($circumference, 3, '.', '') }}"
                        stroke-dashoffset="0"
                        transform="rotate(-90 90 90)"
                    />
                    @endif
                </svg>
                <div class="analytics-donut-center">
                    <strong>{{ $fmtNum($totalMembers) }}</strong>
                    <span>Total Member</span>
                </div>
            </div>

            <div class="analytics-legend">
                <span class="analytics-legend-item">
                    <i class="analytics-dot" style="background:#22c55e;"></i>
                    Aktif {{ $fmtPct($activePercent) }}%
                </span>
                <span class="analytics-legend-item">
                    <i class="analytics-dot" style="background:#f45b69;"></i>
                    Expired {{ $fmtPct($expiredPercent) }}%
                </span>
                @if($incompleteCount > 0)
                <span class="analytics-legend-item">
                    <i class="analytics-dot" style="background:var(--muted);"></i>
                    Belum Lengkap {{ $fmtPct($incompletePercent) }}%
                </span>
                @endif
            </div>
        </div>
    </section>

    <section class="analytics-panel">
        <h2 class="analytics-panel-title">Segmentasi Masa Keanggotaan</h2>
        <p class="analytics-panel-sub">Distribusi member berdasarkan sisa masa aktif.</p>

        <div class="analytics-seg-list">
            @foreach($segments as $seg)
            <div>
                <div class="analytics-seg-head">
                    <div class="analytics-seg-left">
                        <strong>{{ $seg['label'] }}</strong>
                        <span>{{ $seg['criteria'] }}</span>
                    </div>
                    <div class="analytics-seg-right">
                        {{ $fmtNum($seg['count']) }} <small>({{ $fmtPct($seg['percent']) }}%)</small>
                    </div>
                </div>
                <div class="analytics-bar-track">
                    <div class="analytics-bar-fill" style="width: {{ min(100, max($seg['count'] > 0 ? 1.5 : 0, $seg['percent'])) }}%; background: {{ $seg['color'] }};"></div>
                </div>
            </div>
            @endforeach
        </div>
    </section>
</div>

{{-- 4. Tabel Prioritas Tindak Lanjut --}}
<section class="analytics-panel" style="padding: 22px 0 0;">
    <div style="padding: 0 24px 16px;">
        <h2 class="analytics-panel-title">Prioritas Tindak Lanjut</h2>
        <p class="analytics-panel-sub" style="margin-bottom:0;">Rekomendasi tindak lanjut berdasarkan segmen keanggotaan.</p>
    </div>

    <div class="admin-table-wrap" style="border:0;border-top:1px solid var(--line);border-radius:0 0 10px 10px;">
        <table>
            <thead>
                <tr>
                    <th>Segmen Member</th>
                    <th>Jumlah</th>
                    <th>Kriteria</th>
                    <th>Tindakan yang Disarankan</th>
                    <th style="text-align:right;">Prioritas</th>
                </tr>
            </thead>
            <tbody>
                @foreach($followUps as $row)
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;font-weight:700;">
                            <i class="analytics-dot" style="background:{{ $row['dot'] }};"></i>
                            <span>{{ $row['label'] }}</span>
                        </div>
                    </td>
                    <td style="font-weight:700;">{{ $fmtNum($row['count']) }}</td>
                    <td style="color:var(--muted);">{{ $row['criteria'] }}</td>
                    <td>{{ $row['action'] }}</td>
                    <td style="text-align:right;">
                        <span class="analytics-priority-pill analytics-priority-pill--{{ $row['badge'] }}">{{ $row['priority'] }}</span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

{{-- Modal Kirim Reminder WhatsApp --}}
<div id="waReminderModal" class="wa-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="waModalTitle">
    <div class="wa-modal-card">
        <div class="wa-modal-head">
            <div class="wa-modal-title-wrap">
                <div class="wa-modal-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                </div>
                <div>
                    <h3 id="waModalTitle">Kirim Reminder WhatsApp</h3>
                    <p id="waModalSubtitle">Kirim pengingat masa aktif member melalui WhatsApp.</p>
                </div>
            </div>
            <button type="button" class="wa-modal-close" id="waModalCloseBtn" aria-label="Tutup modal">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('admin.analytics.send-reminder') }}" id="waReminderForm">
            @csrf
            <input type="hidden" name="member_id" id="waModalMemberId" value="">
            <input type="hidden" name="reminder_type" id="waModalReminderType" value="membership">

            <div class="wa-modal-body">
                <div class="wa-member-box">
                    <div class="wa-member-cell">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        <div>
                            <small>Nama Member</small>
                            <strong id="waModalMemberName">—</strong>
                        </div>
                    </div>
                    <div class="wa-member-cell">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        <div>
                            <small>Nomor WhatsApp</small>
                            <strong id="waModalMemberPhone">—</strong>
                        </div>
                    </div>
                </div>

                <div id="waModalStatusBanner" class="wa-status-banner is-expiring">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                    <span id="waModalStatusText">—</span>
                </div>

                <div>
                    <label for="waModalMessage" class="wa-msg-label">Pesan Reminder</label>
                    <textarea id="waModalMessage" name="message" class="wa-msg-textarea" required maxlength="2000"></textarea>
                </div>
            </div>

            <div class="wa-modal-foot">
                <span class="wa-modal-note">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><circle cx="12" cy="8" r="0.7" fill="currentColor"/></svg>
                    Pengiriman langsung melalui WhatsApp API (Fonnte)
                </span>
                <div class="wa-modal-actions">
                    <button type="button" class="wa-btn-cancel" id="waModalCancelBtn">Batal</button>
                    <button type="submit" class="wa-btn-send" id="waModalSendBtn">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                        Kirim Reminder
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('waReminderModal');
    if (!modal) return;

    const formEl = document.getElementById('waReminderForm');
    const memberIdEl = document.getElementById('waModalMemberId');
    const reminderTypeEl = document.getElementById('waModalReminderType');
    const subtitleEl = document.getElementById('waModalSubtitle');
    const nameEl = document.getElementById('waModalMemberName');
    const phoneEl = document.getElementById('waModalMemberPhone');
    const statusBannerEl = document.getElementById('waModalStatusBanner');
    const statusTextEl = document.getElementById('waModalStatusText');
    const messageEl = document.getElementById('waModalMessage');
    const closeBtn = document.getElementById('waModalCloseBtn');
    const cancelBtn = document.getElementById('waModalCancelBtn');
    const sendBtn = document.getElementById('waModalSendBtn');

    function openModal(btn) {
        const type = btn.getAttribute('data-member-type') || 'expiring';
        const reminderType = btn.getAttribute('data-reminder-type') || 'membership';
        memberIdEl.value = btn.getAttribute('data-member-id') || '';
        if (reminderTypeEl) reminderTypeEl.value = reminderType;
        nameEl.textContent = btn.getAttribute('data-member-name') || '—';
        phoneEl.textContent = btn.getAttribute('data-member-phone') || '—';
        statusTextEl.textContent = btn.getAttribute('data-member-status') || '—';
        messageEl.value = btn.getAttribute('data-member-message') || '';

        if (type === 'expired' || type === 'pt_expired') {
            subtitleEl.textContent = reminderType === 'pt'
                ? 'Kirim pengingat perpanjangan & denda sesi PT melalui WhatsApp.'
                : 'Kirim pengingat perpanjangan membership melalui WhatsApp.';
            statusBannerEl.classList.remove('is-expiring');
            statusBannerEl.classList.add('is-expired');
        } else {
            subtitleEl.textContent = reminderType === 'pt'
                ? 'Kirim pengingat masa aktif sesi PT hampir habis melalui WhatsApp.'
                : 'Kirim pengingat masa aktif member melalui WhatsApp.';
            statusBannerEl.classList.remove('is-expired');
            statusBannerEl.classList.add('is-expiring');
        }

        if (sendBtn) {
            sendBtn.disabled = false;
        }

        modal.classList.add('is-open');
        messageEl.focus();
    }

    function closeModal() {
        modal.classList.remove('is-open');
    }

    document.querySelectorAll('[data-open-wa-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            openModal(this);
        });
    });

    closeBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', function (e) {
        if (e.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal.classList.contains('is-open')) {
            closeModal();
        }
    });

    if (formEl && sendBtn) {
        formEl.addEventListener('submit', function () {
            sendBtn.disabled = true;
        });
    }
});
</script>
@endpush
