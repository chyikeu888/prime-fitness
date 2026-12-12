@extends('layouts.app')
@section('title', 'Aktivasi Akun Member — Prime Fitness')

@section('content')
<div class="page-transition">
<main class="login-page">
    {{-- Left Visual --}}
    <div class="login-visual">
        <img src="{{ asset('images/gym-2.png') }}" alt="Prime Fitness">
        <div class="login-tint"></div>
        <div class="login-visual-content">
            <div>
                <a href="{{ route('home') }}" class="brand">
                    <img src="{{ asset('images/logo.png') }}" alt="Prime Fitness">
                    <span class="text-white">PRIME <small>FITNESS STUDIO</small></span>
                </a>
            </div>
            <div>
                <h1>AKTIVASI<br><span>MEMBER</span><br>LAMA</h1>
                <p>Sudah terdaftar di Prime Fitness Studio sebelumnya? Hubungkan nomor member Anda dengan Gmail pribadi tanpa biaya tambahan.</p>
            </div>
            <small>PRIME FITNESS STUDIO &copy; {{ date('Y') }}</small>
        </div>
    </div>

    {{-- Right Form --}}
    <div class="login-form-side">
        <div class="login-form-wrap">
            <button class="back-link" type="button" onclick="window.location='{{ route('login') }}'">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
                Kembali ke halaman login
            </button>

            <div class="login-heading">
                <div class="section-label">Langkah {{ $step }} dari 3</div>
                <h2>AKTIVASI AKUN</h2>
                <p>
                    @if($step === 1)
                        Masukkan nomor member, nomor HP terdaftar, dan Gmail pribadi Anda.
                    @elseif($step === 2)
                        Masukkan 6 digit kode OTP yang dikirim ke <strong style="color:var(--cyan);">{{ $activationEmail }}</strong>.
                    @else
                        Buat kata sandi baru untuk masuk ke akun member Anda.
                    @endif
                </p>
            </div>

            {{-- Stepper --}}
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:18px;">
                @foreach([1 => '1. Data Member', 2 => '2. Kode OTP', 3 => '3. Password'] as $idx => $label)
                <div style="padding:8px 10px;border:1px solid {{ $step === $idx ? 'var(--cyan)' : 'var(--line)' }};background:{{ $step === $idx ? 'rgba(41,194,236,0.08)' : 'transparent' }};color:{{ $step >= $idx ? 'var(--text)' : 'var(--muted)' }};font-size:10px;font-weight:700;text-align:center;letter-spacing:.04em;">
                    {{ $label }}
                </div>
                @endforeach
            </div>

            @if(session('success'))
            <p class="form-message" style="color:var(--cyan);margin-top:16px;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
                {{ session('success') }}
            </p>
            @endif

            @if(session('error'))
            <p class="form-message" style="color:var(--red);margin-top:16px;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>
                {{ session('error') }}
            </p>
            @endif

            @if($step === 1)
            <form method="POST" action="{{ route('member.activate.send-otp') }}">
                @csrf
                <label>
                    Nomor Member
                    <span class="input-wrap">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h4m-4 4h2m7-4h1m-1 4h1"/></svg>
                        <input type="text" name="member_code" placeholder="Contoh: 1347" value="{{ old('member_code') }}" required autofocus>
                    </span>
                    @error('member_code')<span style="color:var(--red);font-size:10px;margin-top:3px;">{{ $message }}</span>@enderror
                </label>

                <label>
                    Nomor HP Terdaftar
                    <span class="input-wrap">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        <input type="text" name="phone" placeholder="0812xxxxxxxx" value="{{ old('phone') }}" required>
                    </span>
                    @error('phone')<span style="color:var(--red);font-size:10px;margin-top:3px;">{{ $message }}</span>@enderror
                </label>

                <label>
                    Gmail Pribadi
                    <span class="input-wrap">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>
                        <input type="email" name="email" placeholder="nama@gmail.com" value="{{ old('email') }}" autocomplete="email" required>
                    </span>
                    @error('email')<span style="color:var(--red);font-size:10px;margin-top:3px;">{{ $message }}</span>@enderror
                </label>

                <button type="submit" class="angle-btn submit-btn" style="margin-top:8px;">
                    <span>Kirim Kode OTP
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                    </span>
                </button>
            </form>

            @elseif($step === 2)
            <div style="margin-top:16px;padding:12px 14px;background:rgba(255,255,255,0.03);border:1px solid var(--line);font-size:11px;color:var(--muted);">
                No. Member: <strong style="color:var(--text);">{{ $memberCode }}</strong> • Gmail: <strong style="color:var(--cyan);">{{ $activationEmail }}</strong>
            </div>

            <form method="POST" action="{{ route('member.activate.verify-otp') }}">
                @csrf
                <label>
                    Kode OTP (6 Digit)
                    <span class="input-wrap">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
                        <input type="text" name="otp" inputmode="numeric" maxlength="6" placeholder="Masukkan 6 digit OTP" autocomplete="one-time-code" required autofocus>
                    </span>
                    @error('otp')<span style="color:var(--red);font-size:10px;margin-top:3px;">{{ $message }}</span>@enderror
                </label>

                <button type="submit" class="angle-btn submit-btn" style="margin-top:8px;">
                    <span>Verifikasi OTP
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                    </span>
                </button>
            </form>

            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:16px;flex-wrap:wrap;">
                <form method="POST" action="{{ route('member.activate.resend-otp') }}" style="margin:0;">
                    @csrf
                    <button type="submit" id="resendOtpBtn" data-cooldown="{{ $cooldownRemaining }}" style="background:none;border:0;color:var(--cyan);font-size:11px;font-weight:700;padding:0;" {{ $cooldownRemaining > 0 ? 'disabled' : '' }}>
                        {{ $cooldownRemaining > 0 ? "Kirim ulang OTP ({$cooldownRemaining}d)" : 'Kirim ulang kode OTP' }}
                    </button>
                </form>

                <form method="POST" action="{{ route('member.activate.reset') }}" style="margin:0;">
                    @csrf
                    <button type="submit" style="background:none;border:0;color:var(--muted);font-size:11px;padding:0;">Ubah nomor / Gmail</button>
                </form>
            </div>

            @else
            <div style="margin-top:16px;padding:12px 14px;background:rgba(41,194,236,0.06);border:1px solid rgba(41,194,236,0.3);font-size:11px;color:var(--text);">
                Gmail terverifikasi: <strong style="color:var(--cyan);">{{ $activationEmail }}</strong>
            </div>

            <form method="POST" action="{{ route('member.activate.set-password') }}">
                @csrf
                <label>
                    Kata Sandi Baru (min. 8 karakter)
                    <span class="input-wrap">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
                        <input type="password" id="activatePassword" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password" required autofocus>
                        <button type="button" data-toggle-password="activatePassword">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                            <span class="toggle-label">Lihat</span>
                        </button>
                    </span>
                    @error('password')<span style="color:var(--red);font-size:10px;margin-top:3px;">{{ $message }}</span>@enderror
                </label>

                <label>
                    Konfirmasi Kata Sandi
                    <span class="input-wrap">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
                        <input type="password" id="activatePasswordConfirm" name="password_confirmation" placeholder="Ulangi kata sandi baru" autocomplete="new-password" required>
                    </span>
                </label>

                <button type="submit" class="angle-btn submit-btn" style="margin-top:8px;">
                    <span>Aktifkan Akun
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                    </span>
                </button>
            </form>
            @endif

            <p class="login-help">
                Member baru?
                <a href="{{ route('register') }}" style="color:var(--cyan);font-weight:700;text-decoration:none;">Daftar di sini</a>
            </p>
        </div>
    </div>
</main>
</div>

@if($step === 2 && $cooldownRemaining > 0)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('resendOtpBtn');
    if (!btn) return;
    let remaining = parseInt(btn.getAttribute('data-cooldown') || '0', 10);
    if (remaining <= 0) return;

    const timer = setInterval(function () {
        remaining -= 1;
        if (remaining <= 0) {
            clearInterval(timer);
            btn.disabled = false;
            btn.textContent = 'Kirim ulang kode OTP';
        } else {
            btn.textContent = 'Kirim ulang OTP (' + remaining + 'd)';
        }
    }, 1000);
});
</script>
@endpush
@endif
@endsection
