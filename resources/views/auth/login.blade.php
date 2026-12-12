@extends('layouts.app')
@section('title', 'Masuk — Prime Fitness')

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
                <h1>SELAMAT<br><span>DATANG</span><br>KEMBALI</h1>
                <p>Masuk ke akun Prime Fitness Studio kamu untuk melanjutkan aktivitas dan pengelolaan studio.</p>
            </div>
            <small>PRIME FITNESS STUDIO &copy; {{ date('Y') }}</small>
        </div>
    </div>

    {{-- Right Form --}}
    <div class="login-form-side">
        <div class="login-form-wrap">
            <button class="back-link" onclick="window.location='{{ route('home') }}'">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
                Kembali ke beranda
            </button>

            <div class="login-heading">
                <div class="section-label">Akses Akun</div>
                <h2>MASUK</h2>
                <p>Gunakan email dan kata sandi akun kamu.</p>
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

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <label>
                    Email
                    <span class="input-wrap">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 22a8 8 0 0 1 16 0"/></svg>
                        <input type="email" name="email" placeholder="nama@email.com" value="{{ old('email') }}" autocomplete="email" required autofocus>
                    </span>
                    @error('email')<span style="color:var(--red);font-size:10px;margin-top:3px;">{{ $message }}</span>@enderror
                </label>

                <label>
                    Kata Sandi
                    <span class="input-wrap">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
                        <input type="password" id="loginPassword" name="password" placeholder="Kata sandi kamu" autocomplete="current-password" required>
                        <button type="button" data-toggle-password="loginPassword">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                            <span class="toggle-label">Lihat</span>
                        </button>
                    </span>
                    @error('password')<span style="color:var(--red);font-size:10px;margin-top:3px;">{{ $message }}</span>@enderror
                </label>

                <div class="form-options">
                    <label class="checkbox">
                        <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
                        <span></span>
                        Ingat saya
                    </label>
                </div>

                <button type="submit" class="angle-btn submit-btn">
                    <span>Masuk
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                    </span>
                </button>
            </form>

            <p class="login-help">
                Belum punya akun?
                <a href="{{ route('register') }}" style="color:var(--cyan);font-weight:700;text-decoration:none;">Daftar di sini</a>
            </p>
            <p class="login-help" style="margin-top:8px;">
                Member lama dari gym?
                <a href="{{ route('member.activate') }}" style="color:var(--cyan);font-weight:700;text-decoration:none;">Aktivasi akun di sini</a>
            </p>
        </div>
    </div>
</main>
</div>
@endsection
