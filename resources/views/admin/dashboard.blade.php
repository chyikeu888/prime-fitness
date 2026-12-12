@extends('admin.layout')
@section('title', 'Dashboard')

@section('content')

@if(!empty($syncWarning))
<div style="margin-bottom:18px;padding:12px 16px;border-radius:8px;border:1px solid rgba(251,191,36,0.35);background:rgba(251,191,36,0.08);color:#fcd34d;font-size:13px;">
    {{ $syncWarning }}
</div>
@endif

{{-- Gmail API OAuth Status (OTP Aktivasi Member) --}}
<div style="margin-bottom:20px;padding:14px 18px;border-radius:8px;border:1px solid {{ !empty($gmailConnected) ? 'rgba(34,197,94,0.35)' : 'rgba(41,194,236,0.35)' }};background:{{ !empty($gmailConnected) ? 'rgba(34,197,94,0.06)' : 'rgba(41,194,236,0.06)' }};display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;">
    <div>
        <div style="font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:{{ !empty($gmailConnected) ? '#4ade80' : 'var(--cyan)' }};">
            Gmail API OAuth 2.0 (OTP Aktivasi Member)
        </div>
        <div style="font-size:13px;color:var(--text);margin-top:3px;">
            @if(!empty($gmailConnected))
                Terhubung dengan <strong style="color:#fff;">{{ $gmailSenderEmail ?? 'primefitnessstudio2@gmail.com' }}</strong> (scope <code>gmail.send</code>).
            @else
                Belum terhubung. Hubungkan akun <strong style="color:#fff;">{{ $gmailSenderEmail ?? 'primefitnessstudio2@gmail.com' }}</strong> untuk mengirim OTP aktivasi member lama.
            @endif
        </div>
    </div>
    <div style="display:flex;align-items:center;gap:10px;">
        @if(!empty($gmailConnected))
            <a href="{{ route('admin.google.oauth.connect') }}" class="btn btn-sm" style="border:1px solid var(--line);color:var(--text);">Hubungkan Ulang</a>
            <form method="POST" action="{{ route('admin.google.oauth.disconnect') }}" style="margin:0;">
                @csrf
                <button type="submit" class="btn btn-sm" style="border:1px solid rgba(239,68,68,0.45);color:#f87171;background:transparent;">Putuskan</button>
            </form>
        @else
            <a href="{{ route('admin.google.oauth.connect') }}" class="btn btn-cyan btn-sm">Hubungkan Gmail</a>
        @endif
    </div>
</div>

{{-- Stat Cards --}}
<div class="admin-stat-grid">
    <div class="admin-stat">
        <div class="admin-stat-label">Member Aktif</div>
        <div class="admin-stat-value cyan">{{ $stats['total_active'] }}</div>
        <div class="admin-stat-sub">status aktif</div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat-label">Hampir Berakhir</div>
        <div class="admin-stat-value" style="color:#ffa000;">{{ $stats['expiring'] }}</div>
        <div class="admin-stat-sub">≤ 7 hari tersisa</div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat-label">Check-in Hari Ini</div>
        <div class="admin-stat-value">{{ $stats['checkins_today'] }}</div>
        <div class="admin-stat-sub">{{ now()->format('d M Y') }}</div>
    </div>
    <div class="admin-stat">
        <div class="admin-stat-label">Expired</div>
        <div class="admin-stat-value red">{{ $stats['expired'] }}</div>
        <div class="admin-stat-sub">masa aktif habis</div>
    </div>
</div>

{{-- Quick Links --}}
<div class="quick-links" style="margin-bottom:28px;">
    @foreach([
        ['route' => 'admin.members.index', 'icon' => '<circle cx="12" cy="8" r="4"/><path d="M4 22a8 8 0 0 1 16 0"/>', 'title' => 'Kelola Member', 'desc' => 'Tambah, edit, cek masa aktif'],
        ['route' => 'admin.payments.index', 'icon' => '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>', 'title' => 'Pembayaran', 'desc' => 'Catat transaksi & perpanjangan'],
        ['route' => 'admin.checkins.index', 'icon' => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>', 'title' => 'Check-in', 'desc' => 'Scan & catat kedatangan'],
        ['route' => 'admin.analytics.index', 'icon' => '<path d="M3 3v18h18"/><rect x="7" y="10" width="3" height="7"/><rect x="12" y="6" width="3" height="11"/><rect x="17" y="13" width="3" height="4"/>', 'title' => 'Reminder', 'desc' => 'Statistik & reminder WhatsApp'],
    ] as $ql)
    <a href="{{ route($ql['route']) }}" class="quick-link">
        <div class="quick-link-icon">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $ql['icon'] !!}</svg>
        </div>
        <strong>{{ $ql['title'] }}</strong>
        <span>{{ $ql['desc'] }}</span>
    </a>
    @endforeach
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">

    {{-- Recent Members --}}
    <div>
        <div class="admin-section-header">
            <h2>Member Terbaru</h2>
            <a href="{{ route('admin.members.create') }}" class="btn btn-cyan btn-sm">+ Tambah</a>
        </div>
        <div class="admin-table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Paket</th>
                        <th>Status</th>
                        <th>Berakhir</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentMembers as $m)
                    <tr>
                        <td>
                            <a href="{{ route('admin.members.show', $m) }}" style="color:var(--cyan);font-weight:600;">{{ $m->full_name }}</a>
                            <div style="color:var(--muted);font-size:9px;margin-top:2px;">{{ $m->member_code }}</div>
                        </td>
                        <td>{{ $m->plan?->name ?? '—' }}</td>
                        <td><span class="badge badge-{{ $m->status }}">{{ $m->status_label }}</span></td>
                        <td style="color:var(--muted);">{{ $m->end_date?->format('d M Y') ?? '—' }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:30px;">Belum ada member.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Paket Aktif & Recent Payments --}}
    <div>
        <div class="admin-section-header">
            <h2>Paket Aktif</h2>
            <a href="{{ route('admin.plans.index') }}" class="btn btn-outline btn-sm">Kelola</a>
        </div>
        <div class="admin-table-wrap" style="margin-bottom:20px;">
            @forelse($plans as $plan)
            <div style="padding:16px 18px;border-bottom:1px solid rgba(159,178,189,.08);display:flex;justify-content:space-between;align-items:center;">
                <div>
                    <div style="font-size:9px;color:var(--muted);letter-spacing:.1em;text-transform:uppercase;">{{ $plan->duration_months }} BULAN</div>
                    <div style="font-weight:700;margin-top:3px;">{{ $plan->name }}</div>
                </div>
                <div style="text-align:right;font-size:11px;">
                    <div style="color:var(--muted);font-size:9px;">Pelajar</div>
                    <div style="color:var(--cyan);font-weight:700;">Rp{{ number_format($plan->student_price,0,',','.') }}</div>
                </div>
                <div style="text-align:right;font-size:11px;">
                    <div style="color:var(--muted);font-size:9px;">Umum</div>
                    <div style="color:var(--cyan);font-weight:700;">Rp{{ number_format($plan->general_price,0,',','.') }}</div>
                </div>
            </div>
            @empty
            <div style="padding:28px;text-align:center;color:var(--muted);font-size:12px;">Belum ada paket.</div>
            @endforelse
        </div>

        <div class="admin-section-header">
            <h2>Pembayaran Terbaru</h2>
            <a href="{{ route('admin.payments.create') }}" class="btn btn-cyan btn-sm">+ Catat</a>
        </div>
        <div class="admin-table-wrap">
            @forelse($recentPayments as $pay)
            <div style="padding:13px 18px;border-bottom:1px solid rgba(159,178,189,.08);display:flex;align-items:center;gap:14px;">
                <div style="flex:1;">
                    <div style="font-size:11px;font-weight:600;">{{ $pay->member?->full_name ?? '—' }}</div>
                    <div style="color:var(--muted);font-size:9px;margin-top:2px;">{{ $pay->reference }}</div>
                </div>
                <span class="badge badge-{{ $pay->method }}">{{ $pay->method_label }}</span>
                <div style="color:var(--cyan);font-weight:700;font-size:12px;">{{ $pay->amount_formatted }}</div>
            </div>
            @empty
            <div style="padding:28px;text-align:center;color:var(--muted);font-size:12px;">Belum ada pembayaran.</div>
            @endforelse
        </div>
    </div>

</div>
@endsection
