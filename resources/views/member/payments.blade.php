@extends('layouts.member')
@section('title', 'Pembayaran Membership')

@section('content')
@php
    $selectedMethod = $pendingPayment?->method ?? old('method', 'cash');
    if (!in_array($selectedMethod, ['cash', 'qris'], true)) {
        $selectedMethod = 'cash';
    }
    $activeMethodLabel = $selectedMethod === 'qris' ? 'QRIS' : 'Tunai';
    $qrisFullscreen = session('qris_fullscreen_success');
    $activePtSelection = old('pt_selection', $selectedPtSelection ?? 'none');
@endphp

<div class="page-transition">
<main class="member-page">

    {{-- Header --}}
    <header class="member-header">
        @include('partials.brand-lockup')
        <nav>
            <a href="{{ route('member.dashboard') }}" class="{{ request()->routeIs('member.dashboard') ? 'active' : '' }}">Beranda</a>
            <a href="{{ route('member.payments') }}" class="{{ request()->routeIs('member.payments*') ? 'active' : '' }}">Pembayaran</a>
            <a href="{{ route('member.profile') }}" class="{{ request()->routeIs('member.profile') ? 'active' : '' }}">Profil</a>
        </nav>
        <div class="member-account">
            <a href="{{ route('member.profile') }}" class="member-account-link" title="Profil Member">
                <div class="member-avatar">{{ $member->initials }}</div>
                <div>
                    <strong>{{ $member->full_name }}</strong>
                    <small>{{ $member->member_code }}</small>
                </div>
            </a>
            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit" class="member-account button">Keluar</button>
            </form>
        </div>
    </header>

    @include('member.partials.mobile-nav')

    {{-- Main Content --}}
    <div class="container member-main payment-main">

        @if(session('success'))
        <div class="flash-message profile-flash profile-flash--success">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
            <span>{{ session('success') }}</span>
        </div>
        @endif

        @if(session('error'))
        <div class="flash-message profile-flash profile-flash--error">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
            <span>{{ session('error') }}</span>
        </div>
        @endif

        @if($errors->any())
        <div class="flash-message profile-flash profile-flash--error">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
            <span>{{ $errors->first() }}</span>
        </div>
        @endif

        {{-- Heading & Status Ringkas --}}
        <section class="payment-hero">
            <div>
                <div class="active-badge">
                    <i></i>
                    @if($member->payment_status === 'paid') Status Pembayaran: Lunas
                    @else Status Pembayaran: Belum Bayar
                    @endif
                </div>
                <h1>PROSES <span>PEMBAYARAN</span></h1>
                <p>Pilih paket membership, opsi Personal Trainer (opsional), dan metode pembayaran (Tunai atau QRIS). Semua transaksi terhubung dua arah dengan database dan admin Prime Fitness.</p>
            </div>
            <div class="payment-hero-meta">
                <div>
                    <small>Paket Saat Ini</small>
                    <strong>{{ $member->plan?->name ?? 'Belum Ada Paket' }}</strong>
                </div>
                <div>
                    <small>Personal Trainer</small>
                    <strong class="is-cyan">{{ $member->personalTrainer ? $member->personalTrainer->name : 'Tidak Memakai PT' }}</strong>
                </div>
                <div>
                    <small>Masa Aktif PT</small>
                    <strong style="{{ $member->is_pt_expired ? 'color:#fbbf24;' : '' }}">
                        @if(!$member->personalTrainer)
                            Tidak Ada PT
                        @elseif($member->is_pt_expired)
                            Expired {{ $ptOverdueDays }} hari{{ $ptPenaltyAmount > 0 ? ' (Denda Rp ' . number_format($ptPenaltyAmount, 0, ',', '.') . ')' : '' }}
                        @elseif($member->pt_expires_at)
                            s/d {{ $member->pt_expires_at->format('d M Y') }} ({{ $member->pt_days_remaining }} hari)
                        @else
                            Aktif
                        @endif
                    </strong>
                </div>
                <div>
                    <small>Masa Aktif Membership</small>
                    <strong>{{ $member->end_date ? $member->end_date->format('d M Y') : 'Belum Aktif' }}</strong>
                </div>
            </div>
        </section>

        {{-- Grid Pembayaran --}}
        <section class="payment-grid">
            {{-- Kiri: Pemilihan Paket, PT (Opsional), Metode Pembayaran atau Detail Tagihan Aktif --}}
            <article class="profile-card payment-card">
                <div class="profile-card-head">
                    <div>
                        <span class="dashboard-eyebrow">Proses Pembayaran</span>
                        <h2>{{ $pendingPayment ? 'Tagihan Aktif' : 'Pilih Paket, PT & Metode' }}</h2>
                    </div>
                    <span class="payment-method-pill" id="paymentMethodBadgeLeft">{{ $activeMethodLabel }}</span>
                </div>

                @if($pendingPayment)
                    <div class="payment-summary-box">
                        <div class="payment-summary-row">
                            <span>Referensi Tagihan</span>
                            <strong class="is-mono">{{ $pendingPayment->reference }}</strong>
                        </div>
                        <div class="payment-summary-row">
                            <span>Paket Membership</span>
                            <strong>{{ $pendingPayment->plan?->name ?? ($member->plan?->name ?? 'Membership') }}</strong>
                        </div>
                        <div class="payment-summary-row">
                            <span>Personal Trainer</span>
                            <strong>
                                @if($pendingPayment->personalTrainer)
                                    {{ $pendingPayment->personalTrainer->name }} ({{ \App\Models\PersonalTrainer::formatSessionLabel($pendingPayment->pt_sessions, (int) $pendingPayment->pt_bonus_sessions) }})
                                @else
                                    Tidak Memakai PT
                                @endif
                            </strong>
                        </div>
                        <div class="payment-summary-row">
                            <span>Periode Aktif</span>
                            <strong>{{ $pendingPayment->period_start->format('d M Y') }} – {{ $pendingPayment->period_end->format('d M Y') }}</strong>
                        </div>
                        <div class="payment-summary-row">
                            <span>Metode Pembayaran</span>
                            <strong>{{ $pendingPayment->method_label }}</strong>
                        </div>
                        <div class="payment-summary-row">
                            <span>Status</span>
                            <span class="payment-status-badge payment-status-badge--pending">{{ $pendingPayment->status_label }}</span>
                        </div>
                        <div class="payment-summary-row">
                            <span>Bukti Pembayaran</span>
                            @if($pendingPayment->hasProof())
                                <a href="{{ route('member.payments.proof', $pendingPayment) }}" target="_blank" rel="noopener noreferrer" class="payment-proof-link">
                                    Lihat Bukti
                                </a>
                            @else
                                <strong style="color:var(--muted);">Difoto / diinput Admin saat verifikasi</strong>
                            @endif
                        </div>
                        @if($pendingPayment->registration_fee > 0 || $pendingPayment->additional_card_fee > 0 || $pendingPayment->pt_amount > 0 || $pendingPayment->pt_penalty_amount > 0)
                        <div class="payment-summary-row">
                            <span>Harga Paket Membership</span>
                            <strong>Rp {{ number_format($pendingPayment->effective_package_amount, 0, ',', '.') }}</strong>
                        </div>
                        @endif
                        @if($pendingPayment->additional_card_fee > 0)
                        <div class="payment-summary-row">
                            <span>Additional New Card (Kartu Hilang)</span>
                            <strong style="color:#fbbf24;">Rp {{ number_format($pendingPayment->additional_card_fee, 0, ',', '.') }}</strong>
                        </div>
                        @endif
                        @if($pendingPayment->pt_amount > 0)
                        <div class="payment-summary-row">
                            <span>Biaya Personal Trainer</span>
                            <strong style="color:var(--cyan);">Rp {{ number_format($pendingPayment->pt_amount, 0, ',', '.') }}</strong>
                        </div>
                        @endif
                        @if($pendingPayment->pt_penalty_amount > 0)
                        <div class="payment-summary-row">
                            <span>Denda Keterlambatan PT</span>
                            <strong style="color:#fbbf24;">Rp {{ number_format($pendingPayment->pt_penalty_amount, 0, ',', '.') }}</strong>
                        </div>
                        @endif
                        @if($pendingPayment->registration_fee > 0)
                        <div class="payment-summary-row">
                            <span>Biaya Pendaftaran</span>
                            <strong>Rp {{ number_format($pendingPayment->registration_fee, 0, ',', '.') }}</strong>
                        </div>
                        @endif
                        <div class="payment-summary-total">
                            <span>Total Pembayaran</span>
                            <strong>{{ $pendingPayment->amount_formatted }}</strong>
                        </div>
                    </div>

                    <p class="payment-note">
                        @if($pendingPayment->method === 'qris')
                            Setelah menyelesaikan transfer QRIS di m-banking Anda, tekan tombol <strong>Pembayaran Selesai</strong> lalu tunjukkan bukti transaksi kepada Admin agar difoto dan dikonfirmasi lunas.
                        @else
                            Tagihan Tunai sudah tersimpan di database dan tampil di panel Admin. Silakan bayar langsung di kasir agar dikonfirmasi Admin.
                        @endif
                    </p>

                    <div class="payment-actions">
                        @if($pendingPayment->method === 'qris')
                        <form method="POST" action="{{ route('member.payments.complete', $pendingPayment) }}">
                            @csrf
                            <button type="submit" class="angle-btn">
                                <span>Pembayaran Selesai</span>
                            </button>
                        </form>
                        @endif

                        <form method="POST" action="{{ route('member.payments.cancel', $pendingPayment) }}" onsubmit="return confirm('Batalkan tagihan pembayaran ini?')">
                            @csrf
                            <button type="submit" class="angle-btn angle-btn--outline">
                                <span>Batalkan Tagihan</span>
                            </button>
                        </form>
                    </div>
                @else
                    <form method="POST" action="{{ route('member.payments.store') }}" id="memberPaymentForm" data-reg-fee="{{ (int) $registrationFee }}" data-pt-penalty="{{ (int) ($ptPenaltyAmount ?? 0) }}" data-card-fee="{{ $additionalCardAddon->is_active ? (int) $additionalCardAddon->price : 0 }}">
                        @csrf

                        @if($member->personalTrainer && $member->is_pt_expired)
                        <div style="margin-bottom:18px;padding:12px 16px;background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.4);color:#fde68a;font-size:12px;line-height:1.55;">
                            <strong style="color:#fbbf24;display:block;margin-bottom:4px;">Masa Aktif Jasa PT Anda Sudah Berakhir ({{ $ptOverdueDays }} hari)</strong>
                            Jasa PT <strong>{{ $member->personalTrainer->name }}</strong> expired pada <strong>{{ $member->pt_expires_at->format('d M Y') }}</strong>.
                            @if($ptPenaltyAmount > 0)
                                Untuk mengaktifkan kembali PT, dikenakan <strong>denda keterlambatan Rp {{ number_format($ptPenaltyAmount, 0, ',', '.') }}</strong> (lewat 3 hari 25rb, 7 hari 50rb, 14 hari 100rb, 21 hari 150rb, 30 hari 200rb) dan otomatis masuk ke total pembayaran.
                            @else
                                Saat ini masih dalam masa tenggang (&lt; 3 hari), belum dikenakan denda keterlambatan.
                            @endif
                        </div>
                        @endif

                        {{-- Bagian 1: Paket Membership (Wajib) --}}
                        <div class="payment-field-label">1. Pilih Paket Membership (Wajib)</div>
                        <div class="payment-plan-list">
                            @forelse($plans as $plan)
                                @php
                                    $planPrice = $member->category === 'student' ? $plan->student_price : $plan->general_price;
                                    $planEnd = $periodStart->copy()->addMonths($plan->duration_months);
                                    $isChecked = (int) old('plan_id', $selectedPlan?->id) === (int) $plan->id;
                                @endphp
                                <label class="payment-plan-option">
                                    <input
                                        type="radio"
                                        name="plan_id"
                                        value="{{ $plan->id }}"
                                        data-plan-name="{{ $plan->name }}"
                                        data-package-raw="{{ $planPrice }}"
                                        data-package-price="Rp {{ number_format($planPrice, 0, ',', '.') }}"
                                        data-plan-period="{{ $periodStart->format('d M Y') }} – {{ $planEnd->format('d M Y') }}"
                                        {{ $isChecked ? 'checked' : '' }}
                                        required
                                    >
                                    <div class="payment-plan-body">
                                        <div>
                                            <strong>{{ $plan->name }}</strong>
                                            <small>{{ $plan->duration_months }} bulan • Periode {{ $periodStart->format('d M Y') }} – {{ $planEnd->format('d M Y') }}</small>
                                        </div>
                                        <span class="payment-plan-price">Rp {{ number_format($planPrice, 0, ',', '.') }}</span>
                                    </div>
                                </label>
                            @empty
                                <p class="payment-note">Belum ada paket membership aktif yang tersedia.</p>
                            @endforelse
                        </div>

                        @if($additionalCardAddon->is_active)
                        <div style="margin-top:12px;margin-bottom:20px;">
                            <label class="pt-none-option" style="border-color:rgba(245,158,11,0.38);background:rgba(245,158,11,0.05);">
                                <input
                                    type="checkbox"
                                    name="additional_new_card"
                                    id="memberAdditionalNewCard"
                                    value="1"
                                    {{ old('additional_new_card') ? 'checked' : '' }}
                                >
                                <div class="payment-plan-body">
                                    <div>
                                        <strong style="color:#fbbf24;">{{ $additionalCardAddon->name }}</strong>
                                        <small>{{ $additionalCardAddon->description }}</small>
                                    </div>
                                    <span class="pt-free-tag" style="color:#fbbf24;">+ {{ $additionalCardAddon->price_formatted }}</span>
                                </div>
                            </label>
                        </div>
                        @endif

                        {{-- Bagian 2: Personal Trainer Price List (Opsional & Dipisah) --}}
                        <div class="payment-field-label">2. Pilih Personal Trainer (Opsional)</div>
                        <div class="pt-selection-wrap">
                            {{-- Opsi Tanpa PT --}}
                            <label class="pt-none-option">
                                <input
                                    type="radio"
                                    name="pt_selection"
                                    value="none"
                                    data-pt-label="Tidak Memakai PT"
                                    data-pt-raw="0"
                                    data-applies-penalty="0"
                                    {{ $activePtSelection === 'none' ? 'checked' : '' }}
                                >
                                <div class="payment-plan-body">
                                    <div>
                                        <strong>Tidak Memakai PT</strong>
                                        <small>Latihan mandiri tanpa personal trainer (tidak dipungut biaya PT)</small>
                                    </div>
                                    <span class="pt-free-tag">Rp 0</span>
                                </div>
                            </label>

                            @if($member->personalTrainer && $member->is_pt_expired && $member->pt_remaining_sessions > 0)
                            <label class="pt-none-option" style="border-color:rgba(245,158,11,0.45);background:rgba(245,158,11,0.06);">
                                <input
                                    type="radio"
                                    name="pt_selection"
                                    value="reactivate"
                                    data-pt-label="Reaktivasi {{ $member->personalTrainer->name }} (Sisa {{ $member->pt_remaining_sessions }}x sesi)"
                                    data-pt-raw="0"
                                    data-applies-penalty="1"
                                    {{ $activePtSelection === 'reactivate' ? 'checked' : '' }}
                                >
                                <div class="payment-plan-body">
                                    <div>
                                        <strong style="color:#fbbf24;">Aktifkan Kembali Jasa PT Saat Ini ({{ $member->personalTrainer->name }})</strong>
                                        <small>Lanjutkan sisa {{ $member->pt_remaining_sessions }}x sesi • Masa aktif baru {{ $member->pt_package_expiry_days }} hari</small>
                                    </div>
                                    <span class="pt-free-tag" style="color:#fbbf24;">+ Denda Rp {{ number_format($ptPenaltyAmount, 0, ',', '.') }}</span>
                                </div>
                            </label>
                            @endif

                            {{-- Kartu Terpisah per Coach --}}
                            <div class="pt-coach-grid">
                                @foreach($trainers as $trainer)
                                <div class="pt-coach-card">
                                    <div class="pt-coach-head">
                                        <div>
                                            <div class="pt-coach-title-row">
                                                <strong>{{ strtoupper($trainer->name) }}</strong>
                                                @if($trainer->is_certified)
                                                <span class="pt-certified-pill">✓ CERTIFIED</span>
                                                @endif
                                            </div>
                                            @if($trainer->subtitle)
                                            <small class="pt-coach-subtitle">{{ $trainer->subtitle }}</small>
                                            @endif
                                        </div>
                                    </div>

                                    @if(!empty($trainer->specialties))
                                    <ul class="pt-specialties">
                                        @foreach($trainer->specialties as $spec)
                                        <li>✓ {{ $spec }}</li>
                                        @endforeach
                                    </ul>
                                    @endif

                                    <div class="pt-session-list">
                                        @foreach(($trainer->session_packages ?? []) as $pkg)
                                            @php
                                                $ptVal = $trainer->id . ':' . $pkg['sessions'];
                                                $sesiDesc = \App\Models\PersonalTrainer::formatSessionLabel((int) $pkg['sessions'], (int) ($pkg['bonus_sessions'] ?? 0));
                                                $pkgExp = (int) ($pkg['expiry_days'] ?? \App\Models\PersonalTrainer::defaultExpiryDaysForSessions((int) $pkg['sessions']));
                                            @endphp
                                            <label class="pt-session-option">
                                                <input
                                                    type="radio"
                                                    name="pt_selection"
                                                    value="{{ $ptVal }}"
                                                    data-pt-label="{{ $trainer->name }} ({{ $sesiDesc }} · Expired {{ $pkgExp }} hari)"
                                                    data-pt-raw="{{ (int) $pkg['price'] }}"
                                                    data-applies-penalty="1"
                                                    {{ $activePtSelection === $ptVal ? 'checked' : '' }}
                                                >
                                                <span class="pt-session-name">
                                                    {{ $pkg['sessions'] }}x sesi
                                                    @if(!empty($pkg['bonus_sessions']))
                                                    <em>(free {{ $pkg['bonus_sessions'] }} sesi)</em>
                                                    @endif
                                                    <small style="display:block;font-size:10px;color:var(--muted);">Expired {{ $pkgExp }} hari</small>
                                                </span>
                                                <strong class="pt-session-price">Rp {{ number_format((int) $pkg['price'], 0, ',', '.') }}</strong>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Bagian 3: Metode Pembayaran --}}
                        <div class="payment-field-label">3. Pilih Metode Pembayaran</div>
                        <div class="payment-method-grid">
                            <label class="payment-method-option">
                                <input
                                    type="radio"
                                    name="method"
                                    value="cash"
                                    {{ $selectedMethod === 'cash' ? 'checked' : '' }}
                                    required
                                >
                                <div class="payment-method-body">
                                    <strong>Tunai</strong>
                                    <small>Bayar langsung di kasir Prime Fitness</small>
                                </div>
                            </label>

                            <label class="payment-method-option">
                                <input
                                    type="radio"
                                    name="method"
                                    value="qris"
                                    {{ $selectedMethod === 'qris' ? 'checked' : '' }}
                                    required
                                >
                                <div class="payment-method-body">
                                    <strong>QRIS</strong>
                                    <small>Scan QRIS lewat m-banking Anda</small>
                                </div>
                            </label>
                        </div>

                        @if($plans->isNotEmpty())
                        <div class="payment-actions">
                            <button type="submit" class="angle-btn">
                                <span id="paymentSubmitLabel">Buat Pembayaran {{ $activeMethodLabel }}</span>
                            </button>
                        </div>
                        @endif
                    </form>
                @endif
            </article>

            {{-- Kanan: Rincian Total & Detail Metode Pembayaran (Tunai / QRIS) --}}
            <article class="profile-card payment-qris-card">
                <div class="profile-card-head">
                    <div>
                        <span class="dashboard-eyebrow" id="paymentPanelEyebrow">{{ $selectedMethod === 'qris' ? 'QRIS Payment' : 'Cash Payment' }}</span>
                        <h2 id="paymentPanelTitle">{{ $selectedMethod === 'qris' ? 'Kode QRIS' : 'Pembayaran Tunai' }}</h2>
                    </div>
                    <span class="payment-qris-tag" id="paymentMethodBadgeRight">{{ $activeMethodLabel }}</span>
                </div>

                @php
                    $selectedPlanPrice = $selectedPlan
                        ? ($member->category === 'student' ? $selectedPlan->student_price : $selectedPlan->general_price)
                        : 0;

                    $initialPtPrice = 0;
                    $initialPtPenalty = 0;
                    $initialPtLabel = 'Tidak Memakai PT';
                    if ($pendingPayment) {
                        $initialPtPrice = (int) $pendingPayment->pt_amount;
                        $initialPtPenalty = (int) $pendingPayment->pt_penalty_amount;
                        if ($pendingPayment->personalTrainer) {
                            $initialPtLabel = $pendingPayment->personalTrainer->name . ' (' . \App\Models\PersonalTrainer::formatSessionLabel($pendingPayment->pt_sessions, (int) $pendingPayment->pt_bonus_sessions) . ')';
                        }
                    } elseif ($activePtSelection === 'reactivate' && $member->personalTrainer) {
                        $initialPtPrice = 0;
                        $initialPtPenalty = (int) ($ptPenaltyAmount ?? 0);
                        $initialPtLabel = 'Reaktivasi ' . $member->personalTrainer->name . ' (Sisa ' . $member->pt_remaining_sessions . 'x sesi)';
                    } elseif ($activePtSelection !== 'none' && str_contains($activePtSelection, ':')) {
                        [$tId, $tSessions] = explode(':', $activePtSelection, 2);
                        $matchedTrainer = $trainers->firstWhere('id', (int) $tId);
                        $matchedPkg = $matchedTrainer?->findSessionPackage((int) $tSessions);
                        if ($matchedTrainer && $matchedPkg) {
                            $initialPtPrice = $matchedPkg['price'];
                            $initialPtPenalty = $member->is_pt_expired ? (int) ($ptPenaltyAmount ?? 0) : 0;
                            $initialPtLabel = $matchedTrainer->name . ' (' . \App\Models\PersonalTrainer::formatSessionLabel($matchedPkg['sessions'], $matchedPkg['bonus_sessions']) . ' · Expired ' . $matchedPkg['expiry_days'] . ' hari)';
                        }
                    }

                    $previewPackagePrice = $pendingPayment
                        ? 'Rp ' . number_format($pendingPayment->effective_package_amount, 0, ',', '.')
                        : 'Rp ' . number_format($selectedPlanPrice, 0, ',', '.');
                    $activeRegFee = $pendingPayment ? (int) $pendingPayment->registration_fee : (int) $registrationFee;
                    $activeCardFee = $pendingPayment
                        ? (int) $pendingPayment->additional_card_fee
                        : (($additionalCardAddon->is_active && old('additional_new_card')) ? (int) $additionalCardAddon->price : 0);
                    $previewPrice = $pendingPayment
                        ? $pendingPayment->amount_formatted
                        : ($selectedPlan
                            ? 'Rp ' . number_format($selectedPlanPrice + $registrationFee + $activeCardFee + $initialPtPrice + $initialPtPenalty, 0, ',', '.')
                            : 'Rp 0');
                    $previewName = $pendingPayment
                        ? ($pendingPayment->plan?->name ?? 'Membership')
                        : ($selectedPlan?->name ?? 'Pilih Paket');
                @endphp

                <div class="payment-summary-box" style="margin-bottom:18px;">
                    <div class="payment-summary-row">
                        <span id="qrisPreviewPlan">{{ $previewName }}</span>
                        <strong id="previewPackagePrice">{{ $previewPackagePrice }}</strong>
                    </div>
                    <div class="payment-summary-row">
                        <span id="previewPtLabel">PT: {{ $initialPtLabel }}</span>
                        <strong id="previewPtPrice" style="color:{{ $initialPtPrice > 0 ? 'var(--cyan)' : 'var(--muted)' }};">Rp {{ number_format($initialPtPrice, 0, ',', '.') }}</strong>
                    </div>
                    <div class="payment-summary-row" id="previewPtPenaltyRow" style="{{ $initialPtPenalty > 0 ? '' : 'display:none;' }}">
                        <span>Denda Reaktivasi PT (Lewat {{ $ptOverdueDays ?? 0 }} hari)</span>
                        <strong id="previewPtPenaltyPrice" style="color:#fbbf24;">Rp {{ number_format($initialPtPenalty, 0, ',', '.') }}</strong>
                    </div>
                    <div class="payment-summary-row" id="previewCardFeeRow" style="{{ $activeCardFee > 0 ? '' : 'display:none;' }}">
                        <span>{{ $additionalCardAddon->name }} (Kartu Hilang)</span>
                        <strong id="previewCardFeePrice" style="color:#fbbf24;">Rp {{ number_format($activeCardFee, 0, ',', '.') }}</strong>
                    </div>
                    @if($activeRegFee > 0)
                    <div class="payment-summary-row">
                        <span>Biaya Pendaftaran (1×)</span>
                        <strong style="color:var(--cyan);">Rp {{ number_format($activeRegFee, 0, ',', '.') }}</strong>
                    </div>
                    @endif
                    <div class="payment-summary-total">
                        <span>Total Bayar</span>
                        <strong id="qrisPreviewAmount">{{ $previewPrice }}</strong>
                    </div>
                </div>

                {{-- Panel untuk opsi Tunai --}}
                <div id="cashMethodPanel" class="payment-cash-box" style="{{ $selectedMethod === 'cash' ? '' : 'display:none;' }}">
                    <div class="payment-cash-icon">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/></svg>
                    </div>
                    <strong>Bayar Tunai di Lokasi Gym</strong>
                    <p>
                        Setelah membuat tagihan Tunai, silakan lakukan pembayaran langsung di meja kasir Prime Fitness Studio dengan menyebutkan kode member <span class="is-cyan">{{ $member->member_code }}</span>. Admin akan mengonfirmasi pembayaran agar status membership dan PT langsung aktif.
                    </p>
                </div>

                {{-- Panel untuk opsi QRIS --}}
                <div id="qrisMethodPanel" style="{{ $selectedMethod === 'qris' ? '' : 'display:none;' }}">
                    <div class="qris-image-box" id="qrisImageBox">
                        <img
                            src="{{ asset('images/qris-prime-fitness.jpg') }}"
                            alt="QRIS Prime Fitness Studio (NMID ID1025468681248)"
                        >
                    </div>

                    <a
                        href="{{ asset('images/qris-prime-fitness.jpg') }}"
                        download="QRIS-Prime-Fitness-Studio.jpg"
                        class="qris-download-btn"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/>
                            <line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>
                        <span>Download QR Code</span>
                    </a>

                    <p class="payment-qris-caption">
                        Scan kode QRIS di atas melalui aplikasi m-banking atau e-wallet Anda sesuai <strong>Total Bayar</strong> di atas. Setelah membayar, klik <strong>Pembayaran Selesai</strong> dan tunjukkan bukti ke Admin untuk difoto &amp; diverifikasi.
                    </p>
                </div>
            </article>
        </section>

        {{-- Riwayat Pembayaran (Sinkron Dua Arah dengan Database & Admin) --}}
        <section class="profile-card payment-history-card">
            <div class="profile-card-head">
                <div>
                    <span class="dashboard-eyebrow">Database Terhubung</span>
                    <h2>Riwayat Pembayaran</h2>
                </div>
                <span class="payment-history-count">{{ $payments->count() }} transaksi</span>
            </div>

            @if($payments->isEmpty())
                <div class="profile-empty-activity">
                    <strong>Belum ada transaksi pembayaran</strong>
                    <p>Pilih paket, opsi Personal Trainer, dan metode pembayaran (Tunai atau QRIS) di atas untuk memulai proses pembayaran.</p>
                </div>
            @else
                <div class="payment-table-wrap">
                    <table class="payment-table">
                        <thead>
                            <tr>
                                <th>Referensi</th>
                                <th>Paket &amp; PT</th>
                                <th>Nominal</th>
                                <th>Metode</th>
                                <th>Periode</th>
                                <th>Status</th>
                                <th>Bukti</th>
                                <th>Tanggal Bayar</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($payments as $pay)
                            <tr>
                                <td class="is-mono">{{ $pay->reference }}</td>
                                <td>
                                    <div>{{ $pay->plan?->name ?? 'Membership' }}</div>
                                    <div style="font-size:10px;color:{{ $pay->personalTrainer ? 'var(--cyan)' : 'var(--muted)' }};margin-top:2px;">
                                        @if($pay->personalTrainer)
                                            PT: {{ $pay->personalTrainer->name }} ({{ \App\Models\PersonalTrainer::formatSessionLabel($pay->pt_sessions, (int) $pay->pt_bonus_sessions) }})
                                        @else
                                            Tidak Memakai PT
                                        @endif
                                    </div>
                                </td>
                                <td class="is-cyan">
                                    {{ $pay->amount_formatted }}
                                    @if($pay->registration_fee > 0 || $pay->pt_amount > 0)
                                    <div style="font-size:10px;color:var(--muted);font-weight:500;">
                                        Paket Rp {{ number_format($pay->effective_package_amount, 0, ',', '.') }}
                                        @if($pay->pt_amount > 0) + PT Rp {{ number_format($pay->pt_amount, 0, ',', '.') }} @endif
                                        @if($pay->registration_fee > 0) + Daftar Rp {{ number_format($pay->registration_fee, 0, ',', '.') }} @endif
                                    </div>
                                    @endif
                                </td>
                                <td><span class="payment-method-pill">{{ $pay->method_label }}</span></td>
                                <td>{{ $pay->period_start->format('d M Y') }} – {{ $pay->period_end->format('d M Y') }}</td>
                                <td>
                                    <span class="payment-status-badge payment-status-badge--{{ $pay->status }}">
                                        {{ $pay->status_label }}
                                    </span>
                                </td>
                                <td>
                                    @if($pay->hasProof())
                                        <a href="{{ route('member.payments.proof', $pay) }}" target="_blank" rel="noopener noreferrer" class="payment-proof-link">Lihat Bukti</a>
                                    @else
                                        <span style="color:var(--muted);">—</span>
                                    @endif
                                </td>
                                <td>{{ $pay->paid_at?->format('d M Y') ?? '—' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

    </div>
</main>
</div>

{{-- Overlay Selayar Penuh Saat Pembayaran QRIS Selesai --}}
@if(is_array($qrisFullscreen))
<div class="qris-fullscreen-overlay" id="qrisFullscreenSuccess" role="dialog" aria-modal="true" aria-labelledby="qrisFullscreenTitle">
    <div class="qris-fullscreen-card">
        <div class="qris-fullscreen-check" aria-hidden="true">
            <svg class="qris-fullscreen-icon" width="76" height="76" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12.5 9.5 17 19 7.5"/>
            </svg>
        </div>

        <span class="dashboard-eyebrow">Pembayaran QRIS Selesai</span>
        <h2 id="qrisFullscreenTitle">PEMBAYARAN <span>SELESAI</span></h2>

        <div class="qris-fullscreen-message">
            🔔 Pembayaran QRIS Baru! Member: {{ $qrisFullscreen['member'] }} | Paket: {{ $qrisFullscreen['plan'] }} | Nominal: {{ $qrisFullscreen['amount'] }}. Silakan cek mutasi &amp; verifikasi ke Admin dengan cara menunjukan bukti kepada admin.
        </div>

        <div class="qris-fullscreen-meta">
            <span>Referensi: <strong class="is-mono">{{ $qrisFullscreen['reference'] }}</strong></span>
        </div>

        <div class="qris-fullscreen-actions">
            <button type="button" class="angle-btn" id="closeQrisFullscreenBtn">
                <span>Lihat Detail Tagihan</span>
            </button>
            <a href="{{ route('member.dashboard') }}" class="angle-btn angle-btn--outline" style="text-decoration:none;display:inline-flex;">
                <span>Kembali ke Beranda</span>
            </a>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const formEl = document.getElementById('memberPaymentForm');
    const regFee = formEl ? (Number(formEl.dataset.regFee || 0) || 0) : 0;
    const basePtPenalty = formEl ? (Number(formEl.dataset.ptPenalty || 0) || 0) : 0;
    const baseCardFee = formEl ? (Number(formEl.dataset.cardFee || 0) || 0) : 0;
    const planRadios = document.querySelectorAll('input[name="plan_id"]');
    const ptRadios = document.querySelectorAll('input[name="pt_selection"]');
    const cardCheckbox = document.getElementById('memberAdditionalNewCard');
    const methodRadios = document.querySelectorAll('input[name="method"]');
    const previewPlan = document.getElementById('qrisPreviewPlan');
    const previewPackagePrice = document.getElementById('previewPackagePrice');
    const previewPtLabel = document.getElementById('previewPtLabel');
    const previewPtPrice = document.getElementById('previewPtPrice');
    const previewPtPenaltyRow = document.getElementById('previewPtPenaltyRow');
    const previewPtPenaltyPrice = document.getElementById('previewPtPenaltyPrice');
    const previewCardFeeRow = document.getElementById('previewCardFeeRow');
    const previewCardFeePrice = document.getElementById('previewCardFeePrice');
    const previewAmount = document.getElementById('qrisPreviewAmount');
    const cashPanel = document.getElementById('cashMethodPanel');
    const qrisPanel = document.getElementById('qrisMethodPanel');
    const leftBadge = document.getElementById('paymentMethodBadgeLeft');
    const rightBadge = document.getElementById('paymentMethodBadgeRight');
    const panelEyebrow = document.getElementById('paymentPanelEyebrow');
    const panelTitle = document.getElementById('paymentPanelTitle');
    const submitLabel = document.getElementById('paymentSubmitLabel');

    function formatRp(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    }

    function updateTotalSummary() {
        const checkedPlan = document.querySelector('input[name="plan_id"]:checked');
        const checkedPt = document.querySelector('input[name="pt_selection"]:checked');
        if (!checkedPlan || !previewAmount) return;

        const pkgRaw = Number(checkedPlan.dataset.packageRaw || 0) || 0;
        const ptRaw = checkedPt ? (Number(checkedPt.dataset.ptRaw || 0) || 0) : 0;
        const appliesPenalty = checkedPt && checkedPt.dataset.appliesPenalty === '1';
        const penaltyRaw = appliesPenalty ? basePtPenalty : 0;
        const cardFeeRaw = (cardCheckbox && cardCheckbox.checked) ? baseCardFee : 0;
        const ptText = checkedPt ? (checkedPt.dataset.ptLabel || 'Tidak Memakai PT') : 'Tidak Memakai PT';

        if (previewPlan) previewPlan.textContent = checkedPlan.dataset.planName || '';
        if (previewPackagePrice) previewPackagePrice.textContent = formatRp(pkgRaw);
        if (previewPtLabel) previewPtLabel.textContent = 'PT: ' + ptText;
        if (previewPtPrice) {
            previewPtPrice.textContent = formatRp(ptRaw);
            previewPtPrice.style.color = ptRaw > 0 ? 'var(--cyan)' : 'var(--muted)';
        }
        if (previewPtPenaltyRow) previewPtPenaltyRow.style.display = penaltyRaw > 0 ? 'flex' : 'none';
        if (previewPtPenaltyPrice) previewPtPenaltyPrice.textContent = formatRp(penaltyRaw);
        if (previewCardFeeRow) previewCardFeeRow.style.display = cardFeeRaw > 0 ? 'flex' : 'none';
        if (previewCardFeePrice) previewCardFeePrice.textContent = formatRp(cardFeeRaw);
        previewAmount.textContent = formatRp(pkgRaw + regFee + cardFeeRaw + ptRaw + penaltyRaw);
    }

    planRadios.forEach(function (radio) {
        radio.addEventListener('change', updateTotalSummary);
    });
    ptRadios.forEach(function (radio) {
        radio.addEventListener('change', updateTotalSummary);
    });
    if (cardCheckbox) {
        cardCheckbox.addEventListener('change', updateTotalSummary);
    }
    updateTotalSummary();

    function syncMethodView(method) {
        const isQris = method === 'qris';
        const label = isQris ? 'QRIS' : 'Tunai';

        if (cashPanel) cashPanel.style.display = isQris ? 'none' : '';
        if (qrisPanel) qrisPanel.style.display = isQris ? '' : 'none';
        if (leftBadge) leftBadge.textContent = label;
        if (rightBadge) rightBadge.textContent = label;
        if (panelEyebrow) panelEyebrow.textContent = isQris ? 'QRIS Payment' : 'Cash Payment';
        if (panelTitle) panelTitle.textContent = isQris ? 'Kode QRIS' : 'Pembayaran Tunai';
        if (submitLabel) submitLabel.textContent = 'Buat Pembayaran ' + label;
    }

    if (methodRadios.length) {
        methodRadios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                if (this.checked) {
                    syncMethodView(this.value);
                }
            });
        });
    }

    const fullscreenOverlay = document.getElementById('qrisFullscreenSuccess');
    const closeFullscreenBtn = document.getElementById('closeQrisFullscreenBtn');
    if (fullscreenOverlay) {
        document.body.style.overflow = 'hidden';
        const closeOverlay = function () {
            fullscreenOverlay.style.display = 'none';
            document.body.style.overflow = '';
        };
        if (closeFullscreenBtn) {
            closeFullscreenBtn.addEventListener('click', closeOverlay);
        }
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeOverlay();
            }
        });
    }
});
</script>
@endpush
