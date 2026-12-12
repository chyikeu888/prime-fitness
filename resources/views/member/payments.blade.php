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
@endphp

<div class="page-transition">
<main class="member-page">

    {{-- Header --}}
    <header class="member-header">
        <a href="{{ route('home') }}" class="brand">
            <img src="{{ asset('images/logo.png') }}" alt="Prime Fitness">
            <span>PRIME <small>FITNESS STUDIO</small></span>
        </a>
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

    <div class="member-mobile-nav container">
        <a href="{{ route('member.dashboard') }}" class="{{ request()->routeIs('member.dashboard') ? 'active' : '' }}">Beranda</a>
        <a href="{{ route('member.payments') }}" class="{{ request()->routeIs('member.payments*') ? 'active' : '' }}">Pembayaran</a>
        <a href="{{ route('member.profile') }}" class="{{ request()->routeIs('member.profile') ? 'active' : '' }}">Profil</a>
    </div>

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
                <p>Pilih paket membership dan metode pembayaran (Tunai atau QRIS). Semua transaksi terhubung dua arah dengan database dan riwayat pembayaran admin.</p>
            </div>
            <div class="payment-hero-meta">
                <div>
                    <small>Paket Saat Ini</small>
                    <strong>{{ $member->plan?->name ?? 'Belum Ada Paket' }}</strong>
                </div>
                <div>
                    <small>Kategori</small>
                    <strong class="is-cyan">{{ $member->category_label }}</strong>
                </div>
                <div>
                    <small>Masa Aktif</small>
                    <strong>{{ $member->end_date ? $member->end_date->format('d M Y') : 'Belum Aktif' }}</strong>
                </div>
            </div>
        </section>

        {{-- Grid Pembayaran --}}
        <section class="payment-grid">
            {{-- Kiri: Pemilihan Paket & Metode Pembayaran atau Detail Tagihan Aktif --}}
            <article class="profile-card payment-card">
                <div class="profile-card-head">
                    <div>
                        <span class="dashboard-eyebrow">Proses Pembayaran</span>
                        <h2>{{ $pendingPayment ? 'Tagihan Aktif' : 'Pilih Paket & Metode' }}</h2>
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
                            <span>Paket</span>
                            <strong>{{ $pendingPayment->plan?->name ?? ($member->plan?->name ?? 'Membership') }}</strong>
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
                        @if($pendingPayment->registration_fee > 0)
                        <div class="payment-summary-row">
                            <span>Harga Paket</span>
                            <strong>Rp {{ number_format($pendingPayment->effective_package_amount, 0, ',', '.') }}</strong>
                        </div>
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
                    <form method="POST" action="{{ route('member.payments.store') }}" id="memberPaymentForm">
                        @csrf

                        <div class="payment-field-label">1. Pilih Paket Membership</div>
                        <div class="payment-plan-list">
                            @forelse($plans as $plan)
                                @php
                                    $planPrice = $member->category === 'student' ? $plan->student_price : $plan->general_price;
                                    $planTotal = $planPrice + $registrationFee;
                                    $planEnd = $periodStart->copy()->addMonths($plan->duration_months);
                                    $isChecked = (int) old('plan_id', $selectedPlan?->id) === (int) $plan->id;
                                @endphp
                                <label class="payment-plan-option">
                                    <input
                                        type="radio"
                                        name="plan_id"
                                        value="{{ $plan->id }}"
                                        data-plan-name="{{ $plan->name }}"
                                        data-package-price="Rp {{ number_format($planPrice, 0, ',', '.') }}"
                                        data-plan-price="Rp {{ number_format($planTotal, 0, ',', '.') }}"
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

                        <div class="payment-field-label">2. Pilih Metode Pembayaran</div>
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

            {{-- Kanan: Detail Metode Pembayaran (Tunai / Area QRIS Kosong) --}}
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
                    $previewPackagePrice = $pendingPayment
                        ? 'Rp ' . number_format($pendingPayment->effective_package_amount, 0, ',', '.')
                        : 'Rp ' . number_format($selectedPlanPrice, 0, ',', '.');
                    $activeRegFee = $pendingPayment ? (int) $pendingPayment->registration_fee : (int) $registrationFee;
                    $previewPrice = $pendingPayment
                        ? $pendingPayment->amount_formatted
                        : ($selectedPlan
                            ? 'Rp ' . number_format($selectedPlanPrice + $registrationFee, 0, ',', '.')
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
                        Setelah membuat tagihan Tunai, silakan lakukan pembayaran langsung di meja kasir Prime Fitness Studio dengan menyebutkan kode member <span class="is-cyan">{{ $member->member_code }}</span>. Admin akan mengonfirmasi pembayaran agar status membership langsung aktif.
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
                        Scan kode QRIS di atas melalui aplikasi m-banking atau e-wallet Anda sesuai nominal paket. Setelah membayar, klik <strong>Pembayaran Selesai</strong> dan tunjukkan bukti ke Admin untuk difoto &amp; diverifikasi.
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
                    <p>Pilih paket dan metode pembayaran (Tunai atau QRIS) di atas untuk memulai proses pembayaran.</p>
                </div>
            @else
                <div class="payment-table-wrap">
                    <table class="payment-table">
                        <thead>
                            <tr>
                                <th>Referensi</th>
                                <th>Paket</th>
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
                                <td>{{ $pay->plan?->name ?? 'Membership' }}</td>
                                <td class="is-cyan">
                                    {{ $pay->amount_formatted }}
                                    @if($pay->registration_fee > 0)
                                    <div style="font-size:10px;color:var(--muted);font-weight:500;">Paket Rp {{ number_format($pay->effective_package_amount, 0, ',', '.') }} + Daftar Rp {{ number_format($pay->registration_fee, 0, ',', '.') }}</div>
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
    const planRadios = document.querySelectorAll('input[name="plan_id"]');
    const methodRadios = document.querySelectorAll('input[name="method"]');
    const previewPlan = document.getElementById('qrisPreviewPlan');
    const previewPackagePrice = document.getElementById('previewPackagePrice');
    const previewAmount = document.getElementById('qrisPreviewAmount');
    const cashPanel = document.getElementById('cashMethodPanel');
    const qrisPanel = document.getElementById('qrisMethodPanel');
    const leftBadge = document.getElementById('paymentMethodBadgeLeft');
    const rightBadge = document.getElementById('paymentMethodBadgeRight');
    const panelEyebrow = document.getElementById('paymentPanelEyebrow');
    const panelTitle = document.getElementById('paymentPanelTitle');
    const submitLabel = document.getElementById('paymentSubmitLabel');

    if (planRadios.length && previewPlan && previewAmount) {
        planRadios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                if (this.checked) {
                    previewPlan.textContent = this.dataset.planName || '';
                    if (previewPackagePrice) {
                        previewPackagePrice.textContent = this.dataset.packagePrice || '';
                    }
                    previewAmount.textContent = this.dataset.planPrice || '';
                }
            });
        });
    }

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
