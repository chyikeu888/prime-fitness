@php
    $ptTotal = (int) $member->pt_total_sessions;
    $ptUsed = (int) $member->pt_sessions_completed;
    $ptRemaining = (int) $member->pt_remaining_sessions;
    $ptPercent = $ptTotal > 0 ? (int) round(($ptUsed / $ptTotal) * 100) : 0;
    $isWarningState = $member->is_pt_ended || $member->is_pt_expired;
@endphp

<div class="member-pt-card {{ $isWarningState ? 'member-pt-card--ended' : '' }}" id="memberPtBanner">
    {{-- Header: Jasa PT + Status --}}
    <div class="member-pt-head">
        <div class="member-pt-brand">
            <span class="member-pt-badge">{{ $member->using_pt_label }}</span>
            <div>
                <span class="member-pt-eyebrow">Menggunakan Jasa Personal Trainer</span>
                <div class="member-pt-coach">{{ $member->personalTrainer->name }}</div>
            </div>
        </div>
        <div class="member-pt-head-right">
            @if($member->is_pt_expired)
            <a href="{{ route('member.payments') }}" class="member-pt-cta member-pt-cta--warn">Aktifkan Kembali PT</a>
            @elseif($member->pt_expires_at && $member->pt_days_remaining <= 3)
            <a href="{{ route('member.payments') }}" class="member-pt-cta">Perpanjang Sesi PT</a>
            @endif
            <span class="member-pt-status-pill {{ $isWarningState ? 'is-ended' : '' }}">
                @if($member->is_pt_expired)
                    PT Expired ({{ $member->pt_overdue_days }} Hari)
                @elseif($member->pt_expires_at && $member->pt_days_remaining <= 3)
                    Segera Berakhir ({{ $member->pt_days_remaining }} Hari Lagi)
                @elseif($member->is_pt_ended)
                    Sesi Selesai ({{ $ptUsed }}/{{ $ptTotal }})
                @else
                    Personal Trainer Aktif
                @endif
            </span>
        </div>
    </div>

    {{-- 3 Kolom Info Utama yang Mudah Dibaca --}}
    <div class="member-pt-grid">
        <div class="member-pt-cell">
            <span class="member-pt-cell-label">Paket Jasa PT</span>
            <strong class="member-pt-cell-val">{{ $member->pt_session_label ?: 'Aktif' }}</strong>
            <span class="member-pt-cell-sub">
                Bersama {{ $member->personalTrainer->name }}@if($ptTotal > 0) · Total {{ $ptTotal }} pertemuan @endif
            </span>
        </div>

        <div class="member-pt-cell">
            <span class="member-pt-cell-label">Sisa Sesi Pertemuan</span>
            @if($member->pt_sessions)
                @if($member->is_pt_ended)
                    <strong class="member-pt-cell-val is-amber">Pertemuan sesi berakhir</strong>
                @else
                    <strong class="member-pt-cell-val is-cyan">{{ $ptRemaining }} Sesi Tersisa</strong>
                @endif
                <span class="member-pt-cell-sub">
                    Sisa {{ $ptRemaining }}x sesi ({{ $ptUsed }}/{{ $ptTotal }} selesai)
                </span>
                @if($ptTotal > 0)
                <div class="member-pt-progress">
                    <span style="width:{{ $ptPercent }}%;"></span>
                </div>
                @endif
            @else
                <strong class="member-pt-cell-val">—</strong>
                <span class="member-pt-cell-sub">Belum ada paket sesi</span>
            @endif
        </div>

        <div class="member-pt-cell">
            <span class="member-pt-cell-label">Tanggal Berakhir PT</span>
            @if($member->pt_expires_at)
                @if($member->is_pt_expired)
                    <strong class="member-pt-cell-val is-amber">{{ $member->pt_expires_at->format('d M Y') }}</strong>
                    <span class="member-pt-cell-sub is-amber">
                        Masa Aktif PT Expired · Lewat {{ $member->pt_overdue_days }} hari{{ $member->pt_reactivation_penalty > 0 ? ' · Denda Rp ' . number_format($member->pt_reactivation_penalty, 0, ',', '.') : '' }}
                    </span>
                @else
                    <strong class="member-pt-cell-val">{{ $member->pt_expires_at->format('d M Y') }}</strong>
                    <span class="member-pt-cell-sub is-cyan">
                        Berlaku {{ $member->pt_days_remaining }} hari tersisa
                    </span>
                @endif
            @else
                <strong class="member-pt-cell-val">Aktif</strong>
                <span class="member-pt-cell-sub">Mengikuti masa aktif paket</span>
            @endif
        </div>
    </div>

    @if($member->pt_expires_at && ($member->is_pt_expired || $member->pt_days_remaining <= 3))
    <div class="member-pt-alert">
        @if($member->is_pt_expired)
            <strong>Pengingat Sesi PT:</strong> Sesi PT bersama <strong>{{ $member->personalTrainer->name }}</strong> sudah lewat <strong>{{ $member->pt_overdue_days }} hari</strong> ({{ $member->pt_expires_at->format('d M Y') }}). Apakah Anda ingin memperpanjang / mengaktifkan kembali?{{ $member->pt_reactivation_penalty > 0 ? ' (Denda Rp ' . number_format($member->pt_reactivation_penalty, 0, ',', '.') . ')' : '' }}
        @else
            <strong>Pengingat Sesi PT:</strong> Masa aktif sesi PT bersama <strong>{{ $member->personalTrainer->name }}</strong> tinggal <strong>{{ $member->pt_days_remaining }} hari lagi</strong> (berakhir {{ $member->pt_expires_at->format('d M Y') }}). Apakah Anda ingin memperpanjang sesi PT?
        @endif
    </div>
    @endif
</div>
