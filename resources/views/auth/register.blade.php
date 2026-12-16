@extends('layouts.app')
@section('title', 'Daftar Member — Prime Fitness')

@section('content')
<div class="page-transition">
<main class="register-page">
    <header class="register-header">
        <a href="{{ route('home') }}" class="back-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5m7-7-7 7 7 7"/></svg>
            <span>Kembali</span>
        </a>
        @include('partials.brand-lockup')
        <div aria-hidden="true"></div>
    </header>

    <div class="register-shell">
        <div class="register-intro">
            <div class="section-label">Daftar Membership</div>
            <h1>BUAT <span>AKUN</span></h1>
            <p>Isi data diri kamu untuk mendaftar sebagai member Prime Fitness Studio. Setelah mendaftar, tim kami akan mengkonfirmasi dan mengaktifkan membership kamu.</p>
        </div>

        {{-- Selected Plan --}}
        @if($selectedPlan)
        <div class="selected-plan">
            <div>
                <small>Paket dipilih</small>
                <strong>{{ $selectedPlan->name }}</strong>
            </div>
            <div class="selected-plan-prices">
                <span>
                    Pelajar
                    <b>Rp{{ number_format($selectedPlan->student_price, 0, ',', '.') }}</b>
                </span>
                <span>
                    Umum
                    <b>Rp{{ number_format($selectedPlan->general_price, 0, ',', '.') }}</b>
                </span>
            </div>
            <button type="button" onclick="window.location='{{ route('home') }}#paket'">Ganti Paket</button>
        </div>
        @endif

        @if($errors->any())
        <div style="margin-bottom:20px;padding:14px 18px;background:rgba(226,59,59,0.1);border:1px solid rgba(226,59,59,0.3);color:var(--red);font-size:12px;">
            <strong>Mohon perbaiki kesalahan berikut:</strong>
            <ul style="margin:8px 0 0 16px;">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        @if(session('success'))
        <div class="register-message">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
            {{ session('success') }}
        </div>
        @endif

        <form class="register-form" method="POST" action="{{ route('register') }}">
            @csrf
            <input type="hidden" name="plan_id" value="{{ $selectedPlan?->id }}">

            <label>
                Nama Lengkap
                <span class="input-wrap">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 22a8 8 0 0 1 16 0"/></svg>
                    <input type="text" name="full_name" placeholder="Masukkan nama lengkap" value="{{ old('full_name') }}" required>
                </span>
            </label>

            <label>
                Tanggal Lahir
                <span class="input-wrap input-wrap--date {{ old('birth_date') ? 'has-value' : '' }}" id="regBirthDateWrap">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                    <input type="date" id="regBirthDate" name="birth_date" value="{{ old('birth_date') }}" required>
                    <span class="date-hint" aria-hidden="true">Pilih tanggal lahir</span>
                </span>
            </label>

            <label>
                Alamat Rumah
                <span class="input-wrap input-wrap--textarea">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    <textarea name="address" placeholder="Masukkan alamat lengkap" rows="3" required>{{ old('address') }}</textarea>
                </span>
            </label>

            <label>
                Email
                <span class="input-wrap">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 22a8 8 0 0 1 16 0"/></svg>
                    <input type="email" name="email" placeholder="nama@email.com" value="{{ old('email') }}" autocomplete="email" required>
                </span>
            </label>

            <label>
                Nomor WhatsApp
                <span class="input-wrap">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l2-6 4 12 2-6h6"/></svg>
                    <input type="tel" name="phone" placeholder="Contoh: 0812 3456 7890" value="{{ old('phone') }}" required>
                </span>
            </label>

            <label>
                Kategori
                <span class="input-wrap" style="padding:0 16px;">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 22a8 8 0 0 1 16 0"/></svg>
                    <select name="category" style="flex:1;background:transparent;border:0;outline:0;color:var(--text);font-size:12px;padding:16px 0;">
                        <option value="general" {{ old('category') === 'general' ? 'selected' : '' }} style="background:var(--card)">Umum</option>
                        <option value="student" {{ old('category') === 'student' ? 'selected' : '' }} style="background:var(--card)">Pelajar / Mahasiswa</option>
                    </select>
                </span>
            </label>

            <label>
                Kata Sandi
                <span class="input-wrap">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
                    <input type="password" id="regPassword" name="password" placeholder="Minimal 8 karakter" minlength="8" required>
                    <button type="button" data-toggle-password="regPassword">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/><circle cx="12" cy="12" r="2.5"/></svg>
                        <span class="toggle-label">Lihat</span>
                    </button>
                </span>
            </label>

            <label>
                Konfirmasi Kata Sandi
                <span class="input-wrap">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
                    <input type="password" name="password_confirmation" placeholder="Ulangi kata sandi" minlength="8" required>
                </span>
            </label>

            <label class="register-consent">
                <input type="checkbox" name="consent" required>
                <span></span>
                <small>Saya menyetujui penggunaan data pribadi untuk proses pendaftaran membership Prime Fitness Studio.</small>
            </label>

            <button type="submit" class="angle-btn register-submit">
                <span>Buat Akun
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                </span>
            </button>
        </form>

        <p class="register-login">
            Sudah punya akun?
            <a href="{{ route('login') }}" style="color:var(--cyan);font-weight:700;text-decoration:none;">Masuk di sini</a>
        </p>
    </div>
</main>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const birthInput = document.getElementById('regBirthDate');
    const birthWrap = document.getElementById('regBirthDateWrap');
    if (birthInput && birthWrap) {
        const syncBirthState = () => birthWrap.classList.toggle('has-value', Boolean(birthInput.value));
        birthInput.addEventListener('input', syncBirthState);
        birthInput.addEventListener('change', syncBirthState);
        syncBirthState();
    }
});
</script>
@endpush
