@extends('layouts.member')
@section('title', 'Dashboard Member')

@section('content')
<div class="page-transition">
<main class="member-page">

    {{-- Header --}}
    <header class="member-header">
        <a href="{{ route('home') }}" class="brand">
            <img src="{{ asset('images/logo.png') }}" alt="Prime Fitness">
            <span>PRIME <small>FITNESS STUDIO</small></span>
        </a>
<<<<<<< Updated upstream
        <nav>
            <a href="{{ route('member.dashboard') }}" class="active">Beranda</a>
=======
       <nav>
            <a href="{{ route('member.dashboard') }}"
            class="{{ request()->routeIs('member.dashboard') ? 'active' : '' }}">
                Beranda
            </a>

            <a href="{{ route('member.payments') }}"
            class="{{ request()->routeIs('member.payments*') ? 'active' : '' }}">
                Pembayaran
            </a>

            <a href="{{ route('member.profile') }}"
            class="{{ request()->routeIs('member.profile') ? 'active' : '' }}">
                Profil
            </a>
>>>>>>> Stashed changes
        </nav>
        <div class="member-account">
            <div class="member-avatar">{{ $member->initials }}</div>
            <div>
                <strong>{{ $member->full_name }}</strong>
                <small>{{ $member->member_code }}</small>
            </div>
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit" class="member-account button">Keluar</button>
            </form>
        </div>
    </header>

    <div class="member-mobile-nav container">
        <a href="{{ route('member.dashboard') }}" class="{{ request()->routeIs('member.dashboard') ? 'active' : '' }}">Beranda</a>
        <a href="{{ route('member.payments') }}" class="{{ request()->routeIs('member.payments*') ? 'active' : '' }}">Pembayaran</a>
        <a href="{{ route('member.profile') }}" class="{{ request()->routeIs('member.profile') ? 'active' : '' }}">Profil</a>
    </div>

    {{-- Main Content --}}
    <div class="container member-main">

        @if(session('success'))
        <div class="flash-message" style="margin-bottom:20px;padding:12px 18px;background:rgba(41,194,236,0.1);border:1px solid rgba(41,194,236,0.3);color:var(--cyan);font-size:12px;display:flex;align-items:center;gap:8px;">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
            {{ session('success') }}
        </div>
        @endif

        {{-- Welcome --}}
        <div class="member-welcome">
            <div>
                <div class="active-badge">
                    <i></i>
                    @if($member->status === 'active') Membership Aktif
                    @elseif($member->status === 'expiring') Masa Aktif Hampir Habis
                    @elseif($member->status === 'expired') Masa Aktif Habis
                    @else Menunggu Konfirmasi
                    @endif
                </div>
                <h1>HALO, <span>{{ strtoupper(explode(' ', $member->full_name)[0]) }}</span></h1>
                <p>
                    @if($member->status === 'pending')
                        Pendaftaran kamu sedang diproses. Admin akan segera mengaktifkan membership kamu.
                    @elseif($member->status === 'expired')
                        Masa aktif membership kamu sudah berakhir. Hubungi admin untuk perpanjangan.
                    @elseif($member->status === 'expiring')
                        Masa aktif membership kamu hampir habis. Segera perpanjang agar tidak terputus.
                    @else
                        Selamat datang kembali! Semangat latihan hari ini.
                    @endif
                </p>
            </div>
        </div>

        {{-- Membership Card --}}
        <div class="membership-card">
            <div class="membership-card-top">
                <div>
                    <span class="dashboard-eyebrow">Paket Membership</span>
                    <h2>{{ $member->plan?->name ?? 'Belum Ada Paket' }}</h2>
                    <p style="margin-top:6px;font-size:12px;">
                        Kategori: <strong style="color:var(--cyan);">{{ $member->category_label }}</strong>
                    </p>
                </div>
                @if($member->plan)
                <div class="membership-price">
                    <small>Harga {{ $member->category_label }}</small>
                    <strong>
                        Rp{{ number_format(
                            $member->category === 'student'
                                ? $member->plan->student_price
                                : $member->plan->general_price,
                            0, ',', '.'
                        ) }}
                    </strong>
                </div>
                @endif
            </div>

            @if($member->start_date && $member->end_date)
            <div class="membership-tracker">
                <div class="days-remaining">
                    <strong>{{ $member->days_remaining }}</strong>
                    <span>
                        HARI
                        <small>TERSISA</small>
                    </span>
                </div>
                <div style="flex:1;">
                    <div class="tracker-label" style="display:flex;justify-content:space-between;margin-bottom:10px;">
                        <span style="color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.08em;">Progress</span>
                        <span style="color:var(--cyan);font-size:10px;font-weight:700;">{{ $member->progress_percent }}%</span>
                    </div>
                    <div style="height:4px;background:rgba(159,178,189,0.15);border-radius:2px;">
                        <div style="height:4px;width:{{ $member->progress_percent }}%;background:var(--cyan);border-radius:2px;box-shadow:0 0 10px rgba(41,194,236,0.5);transition:width 1s ease;"></div>
                    </div>
                    <div class="tracker-dates" style="display:flex;justify-content:space-between;margin-top:10px;">
                        <span style="color:var(--muted);font-size:10px;">{{ $member->start_date->format('d M Y') }}</span>
                        <span style="color:var(--muted);font-size:10px;">{{ $member->end_date->format('d M Y') }}</span>
                    </div>
                </div>
            </div>

            <div class="membership-includes" style="display:grid;grid-template-columns:repeat(3,1fr);border-top:1px solid var(--line);">
                <div style="display:flex;align-items:center;gap:14px;min-height:72px;padding:0 24px;border-right:1px solid var(--line);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--cyan)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7v10M3 9v6M18 7v10M21 9v6M6 12h12"/></svg>
                    <div>
                        <div style="font-size:10px;text-transform:uppercase;letter-spacing:.08em;">Angkat Beban</div>
                        <div style="color:var(--muted);font-size:10px;">Akses penuh</div>
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:14px;min-height:72px;padding:0 24px;border-right:1px solid var(--line);">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--cyan)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l2-6 4 12 2-6h6"/></svg>
                    <div>
                        <div style="font-size:10px;text-transform:uppercase;letter-spacing:.08em;">Treadmill</div>
                        <div style="color:var(--muted);font-size:10px;">Akses penuh</div>
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:14px;min-height:72px;padding:0 24px;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--cyan)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="m15 9 5-5M17 4h3v3"/></svg>
                    <div>
                        <div style="font-size:10px;text-transform:uppercase;letter-spacing:.08em;">Area Boxing</div>
                        <div style="color:var(--muted);font-size:10px;">Akses penuh</div>
                    </div>
                </div>
            </div>
            @endif

            <div class="membership-card-footer" style="display:flex;align-items:center;justify-content:space-between;padding-top:28px;border-top:1px solid var(--line);margin-top:0;">
                <div>
                    <div style="color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.08em;margin-bottom:4px;">Kode Member</div>
                    <strong style="font:italic 900 20px var(--font-barlow);letter-spacing:.05em;color:var(--cyan);">{{ $member->member_code }}</strong>
                </div>
                <div style="text-align:right;">
                    <div style="color:var(--muted);font-size:10px;text-transform:uppercase;letter-spacing:.08em;margin-bottom:4px;">Status Pembayaran</div>
                    <span style="font-size:11px;font-weight:700;color:{{ $member->payment_status === 'paid' ? 'var(--cyan)' : 'var(--red)' }};">
                        {{ $member->payment_status === 'paid' ? '✓ Lunas' : '⚠ Belum Bayar' }}
                    </span>
                </div>
                <a href="{{ route('member.payments') }}" class="angle-btn" style="text-decoration:none;display:inline-flex;">
                    <span>Perpanjang Membership</span>
                </a>
            </div>
        </div>

        {{-- Info Grid --}}
        <div class="member-info-grid" style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-top:24px;">
            <article style="min-height:120px;padding:24px;background:var(--card);border:1px solid var(--line);">
                <span class="dashboard-eyebrow">Kode Member</span>
                <div style="font:italic 900 22px var(--font-barlow);margin-top:8px;color:var(--text);">{{ $member->member_code }}</div>
                <div style="color:var(--muted);font-size:11px;margin-top:4px;">Tunjukkan ke admin saat check-in</div>
            </article>
            <article style="min-height:120px;padding:24px;background:var(--card);border:1px solid var(--line);">
                <span class="dashboard-eyebrow">Kategori</span>
                <div style="font:italic 900 22px var(--font-barlow);margin-top:8px;color:var(--cyan);">{{ strtoupper($member->category_label) }}</div>
                <div style="color:var(--muted);font-size:11px;margin-top:4px;">
                    @if($member->category === 'student') Harga khusus pelajar / mahasiswa
                    @else Harga umum / reguler
                    @endif
                </div>
            </article>
            <article style="min-height:120px;padding:24px;background:var(--card);border:1px solid var(--line);">
                <span class="dashboard-eyebrow">Kontak WhatsApp</span>
                <div style="font:italic 900 22px var(--font-barlow);margin-top:8px;color:var(--text);">{{ $member->phone }}</div>
                <div style="color:var(--muted);font-size:11px;margin-top:4px;">Untuk notifikasi & perpanjangan</div>
            </article>
        </div>

    </div>
</main>
</div>
@endsection
