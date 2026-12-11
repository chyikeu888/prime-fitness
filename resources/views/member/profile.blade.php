@extends('layouts.member')
@section('title', 'Profil Member')

@section('content')
@php
    $firstName = strtoupper(explode(' ', trim($member->full_name))[0] ?? $member->full_name);
    $restName = strtoupper(trim(substr(trim($member->full_name), strlen(explode(' ', trim($member->full_name))[0] ?? ''))));
    $ringRadius = 46;
    $ringCircumference = 2 * pi() * $ringRadius;
    $ringOffset = $ringCircumference * (1 - ($completion['percent'] / 100));
    $formatNum = fn (?float $val) => $val !== null ? rtrim(rtrim(number_format($val, 1, '.', ''), '0'), '.') : null;
    $heightDisplay = $formatNum($member->height_cm);
    $weightDisplay = $formatNum($member->weight_kg);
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
            <a href="{{ route('member.dashboard') }}">Beranda</a>
            <a href="{{ route('member.payments') }}">Pembayaran</a>
            <a href="{{ route('member.profile') }}" class="active">Profil</a>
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
        <a href="{{ route('member.dashboard') }}">Beranda</a>
        <a href="{{ route('member.payments') }}">Pembayaran</a>
        <a href="{{ route('member.profile') }}" class="active">Profil</a>
    </div>

    {{-- Main Content --}}
    <div class="container member-main profile-main">

        @if(session('success'))
        <div class="flash-message profile-flash profile-flash--success">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
            <span>{{ session('success') }}</span>
        </div>
        @endif

        @if($errors->any())
        <div class="flash-message profile-flash profile-flash--error">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
            <span>Periksa kembali input profil Anda sebelum menyimpan.</span>
        </div>
        @endif

        {{-- 1. Profile Hero Banner --}}
        <section class="profile-hero">
            <div class="profile-hero-left">
                <div class="profile-avatar-lg">{{ $member->initials }}</div>
                <div class="profile-hero-copy">
                    <span class="dashboard-eyebrow">Member Profile</span>
                    <h1>
                        {{ $firstName }}@if($restName) <span>{{ $restName }}</span>@endif
                    </h1>
                    <p>Pantau status membership, kelengkapan data tubuh, dan riwayat aktivitas gym Anda dalam satu halaman.</p>
                    <div class="profile-hero-meta">
                        <span class="profile-meta-code">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M7 10h4m-4 4h2m7-4h1m-1 4h1"/></svg>
                            {{ $member->member_code }}
                        </span>
                        <span>
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                            Member sejak {{ $member->created_at?->format('M Y') ?? '-' }}
                        </span>
                        <span class="profile-status-pill profile-status-pill--{{ $member->status }}">
                            <i></i>
                            {{ $member->status_label }}
                        </span>
                    </div>
                </div>
            </div>

            <div class="profile-hero-qr">
                <button type="button" class="profile-qr-card" id="openMemberQrModalBtn" title="Klik untuk memperbesar QR Code">
                    <div id="memberQrBox" class="profile-qr-box" data-qr-payload="{{ $member->qr_payload }}" aria-label="QR Code Member {{ $member->member_code }}"></div>
                    <div class="profile-qr-meta">
                        <span>QR CHECK-IN</span>
                        <strong>{{ $member->member_code }}</strong>
                        <small>Ketuk untuk perbesar</small>
                    </div>
                </button>
            </div>
        </section>

        {{-- 2. 4-Column Quick Stats --}}
        <section class="profile-stats-grid">
            <article class="profile-stat-card">
                <div class="profile-stat-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7v10M3 9v6M18 7v10M21 9v6M6 12h12"/></svg>
                </div>
                <div class="profile-stat-body">
                    <span class="dashboard-eyebrow">Total Check-In</span>
                    <div class="profile-stat-value">
                        <strong>{{ $totalCheckIns }}</strong>
                    </div>
                    <small>Sesi gym tercatat</small>
                </div>
            </article>

            <article class="profile-stat-card">
                <div class="profile-stat-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </div>
                <div class="profile-stat-body">
                    <span class="dashboard-eyebrow">Sisa Masa Aktif</span>
                    <div class="profile-stat-value">
                        <strong>{{ $member->days_remaining }}</strong>
                        <span>hari</span>
                    </div>
                    <small>Status: {{ $member->status_label }}</small>
                </div>
            </article>

            <article class="profile-stat-card">
                <div class="profile-stat-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                </div>
                <div class="profile-stat-body">
                    <span class="dashboard-eyebrow">Bulan Ini</span>
                    <div class="profile-stat-value">
                        <strong>{{ $monthCheckIns }}</strong>
                    </div>
                    <small>Check-in bulan berjalan</small>
                </div>
            </article>

            <article class="profile-stat-card">
                <div class="profile-stat-icon">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 3 14h9l-1 8 10-12h-9l1-8Z"/></svg>
                </div>
                <div class="profile-stat-body">
                    <span class="dashboard-eyebrow">Paket Aktif</span>
                    <div class="profile-stat-value">
                        <strong class="profile-stat-value--text">{{ $member->plan?->name ?? 'Belum Ada' }}</strong>
                    </div>
                    <small>Kategori: {{ $member->category_label }}</small>
                </div>
            </article>
        </section>

        {{-- 3. Profile Completion + BMI --}}
        <section class="profile-metrics-grid">
            {{-- Kelengkapan Profil --}}
            <article class="profile-card">
                <div class="profile-card-head">
                    <div>
                        <span class="dashboard-eyebrow">Profile Status</span>
                        <h2>Kelengkapan Profil</h2>
                    </div>
                    <button type="button" class="profile-inline-action" data-open-profile-modal>Lengkapi</button>
                </div>

                <div class="profile-completion-body">
                    <div class="profile-ring-wrap">
                        <svg class="profile-ring" viewBox="0 0 112 112" aria-hidden="true">
                            <circle class="profile-ring-track" cx="56" cy="56" r="{{ $ringRadius }}" />
                            <circle
                                class="profile-ring-progress"
                                cx="56"
                                cy="56"
                                r="{{ $ringRadius }}"
                                stroke-dasharray="{{ number_format($ringCircumference, 2, '.', '') }}"
                                stroke-dashoffset="{{ number_format($ringOffset, 2, '.', '') }}"
                            />
                        </svg>
                        <div class="profile-ring-center">
                            <strong>{{ $completion['percent'] }}%</strong>
                            <span>COMPLETE</span>
                        </div>
                    </div>

                    <div class="profile-completion-info">
                        <p>Profil lengkap membantu Prime Fitness menampilkan informasi kebugaran dan data membership Anda dengan lebih akurat.</p>
                        <ul class="profile-checklist">
                            @foreach($completion['items'] as $item)
                            <li class="{{ $item['filled'] ? 'is-done' : '' }}">
                                @if($item['filled'])
                                <span class="profile-check-dot is-done">
                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
                                </span>
                                @else
                                <span class="profile-check-dot"></span>
                                @endif
                                <span>{{ $item['label'] }}</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </article>

            {{-- Body Mass Index --}}
            <article class="profile-card">
                <div class="profile-card-head">
                    <div>
                        <span class="dashboard-eyebrow">Body Measurement</span>
                        <h2>Body Mass Index</h2>
                    </div>
                    <span class="profile-head-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l2-6 4 12 2-6h6"/></svg>
                    </span>
                </div>

                <div class="profile-bmi-body">
                    <div class="profile-bmi-main">
                        <div class="profile-bmi-number">
                            {{ $bmi !== null ? number_format($bmi, 1) : '--.-' }}
                        </div>
                        <div class="profile-bmi-meta">
                            @if($bmiCategory && $bmi !== null)
                            <span class="profile-bmi-badge profile-bmi-badge--{{ $bmiCategory['key'] ?? 'empty' }}">{{ $bmiCategory['label'] ?? 'Belum Diukur' }}</span>
                            <p>BMI dihitung berdasarkan tinggi ({{ $heightDisplay }} cm) dan berat ({{ $weightDisplay }} kg) pada profil Anda.</p>
                            @else
                            <span class="profile-bmi-badge profile-bmi-badge--empty">Belum Diukur</span>
                            <p>Lengkapi tinggi badan dan berat badan melalui tombol Edit Profile untuk menghitung BMI Anda.</p>
                            @endif
                        </div>
                    </div>

                    <div class="profile-bmi-scale-wrap">
                        <div class="profile-bmi-scale">
                            @if($bmiCategory && $bmi !== null)
                            <span class="profile-bmi-marker" style="left: {{ $bmiCategory['percent'] ?? 0 }}%;" title="BMI {{ number_format($bmi, 1) }}"></span>
                            @endif
                        </div>
                        <div class="profile-bmi-labels">
                            <span>Under</span>
                            <span>Normal</span>
                            <span>Over</span>
                            <span>Obesity</span>
                        </div>
                    </div>
                </div>
            </article>
        </section>

        {{-- 4. Informasi Pribadi + Aktivitas Terbaru --}}
        <section class="profile-details-grid">
            {{-- Informasi Pribadi --}}
            <article class="profile-card">
                <div class="profile-card-head">
                    <div>
                        <span class="dashboard-eyebrow">Account Details</span>
                        <h2>Informasi Pribadi</h2>
                    </div>
                    <button type="button" class="profile-inline-action" data-open-profile-modal>Edit</button>
                </div>

                <div class="profile-fields-grid">
                    <div class="profile-field-box">
                        <small>Nama Lengkap</small>
                        <strong>{{ $member->full_name }}</strong>
                    </div>
                    <div class="profile-field-box">
                        <small>Email</small>
                        <strong>{{ $member->email ?? 'Belum diisi' }}</strong>
                    </div>
                    <div class="profile-field-box">
                        <small>Gender</small>
                        <strong class="{{ $member->gender ? '' : 'is-empty' }}">{{ $member->gender_label }}</strong>
                    </div>
                    <div class="profile-field-box">
                        <small>Umur</small>
                        <strong class="{{ $member->age !== null ? '' : 'is-empty' }}">
                            {{ $member->age !== null ? $member->age . ' tahun' : 'Belum diisi' }}
                        </strong>
                    </div>
                    <div class="profile-field-box">
                        <small>Tinggi Badan</small>
                        <strong class="{{ $heightDisplay ? '' : 'is-empty' }}">
                            {{ $heightDisplay ? $heightDisplay . ' cm' : 'Belum diisi' }}
                        </strong>
                    </div>
                    <div class="profile-field-box">
                        <small>Berat Badan</small>
                        <strong class="{{ $weightDisplay ? '' : 'is-empty' }}">
                            {{ $weightDisplay ? $weightDisplay . ' kg' : 'Belum diisi' }}
                        </strong>
                    </div>
                    <div class="profile-field-box">
                        <small>Fitness Level</small>
                        <strong class="{{ $member->fitness_level ? '' : 'is-empty' }}">{{ $member->fitness_level_label }}</strong>
                    </div>
                    <div class="profile-field-box">
                        <small>No. WhatsApp</small>
                        <strong>{{ $member->phone }}</strong>
                    </div>
                    <div class="profile-field-box">
                        <small>Kode Member</small>
                        <strong class="is-cyan">{{ $member->member_code }}</strong>
                    </div>
                    <div class="profile-field-box">
                        <small>Alamat</small>
                        <strong class="{{ $member->address ? '' : 'is-empty' }}">{{ $member->address ?: 'Belum diisi' }}</strong>
                    </div>
                </div>

                <div class="profile-field-box profile-field-box--full">
                    <small>Target / Bio Latihan</small>
                    <p class="{{ $member->fitness_goal ? '' : 'is-empty' }}">
                        {{ $member->fitness_goal ?: 'Belum ada target latihan yang ditambahkan.' }}
                    </p>
                </div>
            </article>

            {{-- Riwayat Check-In Terbaru --}}
            <article class="profile-card">
                <div class="profile-card-head">
                    <div>
                        <span class="dashboard-eyebrow">Activity History</span>
                        <h2>Check-In Terbaru</h2>
                    </div>
                    <span class="profile-head-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></svg>
                    </span>
                </div>

                @if($recentCheckIns->isEmpty())
                <div class="profile-empty-activity">
                    <div class="profile-stat-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7v10M3 9v6M18 7v10M21 9v6M6 12h12"/></svg>
                    </div>
                    <strong>Belum ada riwayat check-in</strong>
                    <p>Tunjukkan kode member <span style="color:var(--cyan);font-weight:700;">{{ $member->member_code }}</span> ke admin saat datang berlatih di studio.</p>
                </div>
                @else
                <div class="profile-activity-list">
                    @foreach($recentCheckIns as $checkIn)
                    <div class="profile-activity-item">
                        <div class="profile-activity-left">
                            <div class="profile-stat-icon {{ $checkIn->access_status === 'allowed' ? '' : 'is-blocked' }}">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7v10M3 9v6M18 7v10M21 9v6M6 12h12"/></svg>
                            </div>
                            <div>
                                <strong>{{ $checkIn->notes ?: 'Gym Session Check-In' }}</strong>
                                <small>{{ $checkIn->checked_in_at?->format('d M Y • H:i') }}</small>
                            </div>
                        </div>
                        <div class="profile-activity-right">
                            <strong class="{{ $checkIn->access_status === 'allowed' ? 'is-allowed' : 'is-blocked' }}">
                                {{ $checkIn->access_status === 'allowed' ? 'BERHASIL' : 'DITOLAK' }}
                            </strong>
                            <small>CHECK-IN</small>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </article>
        </section>

    </div>
</main>
</div>

{{-- Edit Profile Modal --}}
<div class="profile-modal {{ $errors->any() ? 'is-open' : '' }}" id="editProfileModal" aria-hidden="{{ $errors->any() ? 'false' : 'true' }}">
    <div class="profile-modal-backdrop" data-close-profile-modal></div>
    <div class="profile-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="editProfileTitle">
        <div class="profile-modal-head">
            <div>
                <span class="dashboard-eyebrow">Update Account</span>
                <h2 id="editProfileTitle">Edit Profil Member</h2>
            </div>
            <button type="button" class="profile-modal-close" data-close-profile-modal aria-label="Tutup">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('member.profile.update') }}" class="profile-modal-form">
            @csrf
            @method('PUT')

            <div class="profile-form-grid">
                <div class="profile-form-group">
                    <label for="full_name">Nama Lengkap *</label>
                    <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $member->full_name) }}" required>
                    @error('full_name')<span class="profile-form-error">{{ $message }}</span>@enderror
                </div>

                <div class="profile-form-group">
                    <label for="phone">Nomor WhatsApp *</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $member->phone) }}" required>
                    @error('phone')<span class="profile-form-error">{{ $message }}</span>@enderror
                </div>

                <div class="profile-form-group">
                    <label for="birth_date">Tanggal Lahir</label>
                    <input type="date" id="birth_date" name="birth_date" value="{{ old('birth_date', $member->birth_date?->format('Y-m-d')) }}">
                    @error('birth_date')<span class="profile-form-error">{{ $message }}</span>@enderror
                </div>

                <div class="profile-form-group">
                    <label for="gender">Gender</label>
                    <select id="gender" name="gender">
                        <option value="">Pilih gender</option>
                        <option value="male" {{ old('gender', $member->gender) === 'male' ? 'selected' : '' }}>Laki-laki</option>
                        <option value="female" {{ old('gender', $member->gender) === 'female' ? 'selected' : '' }}>Perempuan</option>
                    </select>
                    @error('gender')<span class="profile-form-error">{{ $message }}</span>@enderror
                </div>

                <div class="profile-form-group">
                    <label for="height_cm">Tinggi Badan (cm)</label>
                    <input type="number" step="0.1" min="80" max="250" id="height_cm" name="height_cm" placeholder="Contoh: 175" value="{{ old('height_cm', $heightDisplay) }}">
                    @error('height_cm')<span class="profile-form-error">{{ $message }}</span>@enderror
                </div>

                <div class="profile-form-group">
                    <label for="weight_kg">Berat Badan (kg)</label>
                    <input type="number" step="0.1" min="20" max="300" id="weight_kg" name="weight_kg" placeholder="Contoh: 67.5" value="{{ old('weight_kg', $weightDisplay) }}">
                    @error('weight_kg')<span class="profile-form-error">{{ $message }}</span>@enderror
                </div>

                <div class="profile-form-group">
                    <label for="fitness_level">Fitness Level</label>
                    <select id="fitness_level" name="fitness_level">
                        <option value="">Pilih level kebugaran</option>
                        <option value="beginner" {{ old('fitness_level', $member->fitness_level) === 'beginner' ? 'selected' : '' }}>Beginner</option>
                        <option value="intermediate" {{ old('fitness_level', $member->fitness_level) === 'intermediate' ? 'selected' : '' }}>Intermediate</option>
                        <option value="advanced" {{ old('fitness_level', $member->fitness_level) === 'advanced' ? 'selected' : '' }}>Advanced</option>
                    </select>
                    @error('fitness_level')<span class="profile-form-error">{{ $message }}</span>@enderror
                </div>

                <div class="profile-form-group">
                    <label for="address">Alamat</label>
                    <input type="text" id="address" name="address" placeholder="Alamat domisili" value="{{ old('address', $member->address) }}">
                    @error('address')<span class="profile-form-error">{{ $message }}</span>@enderror
                </div>

                <div class="profile-form-group profile-form-group--full">
                    <label for="fitness_goal">Target / Bio Latihan</label>
                    <textarea id="fitness_goal" name="fitness_goal" rows="3" placeholder="Contoh: Menurunkan lemak tubuh, menaikkan massa otot, atau menjaga stamina rutin 3x seminggu.">{{ old('fitness_goal', $member->fitness_goal) }}</textarea>
                    @error('fitness_goal')<span class="profile-form-error">{{ $message }}</span>@enderror
                </div>
            </div>

            <div class="profile-modal-footer">
                <button type="button" class="angle-btn angle-btn--outline" data-close-profile-modal>
                    <span>Batal</span>
                </button>
                <button type="submit" class="angle-btn">
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>
{{-- Modal Perbesar QR Code Member --}}
<div id="memberQrModal" class="profile-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="memberQrModalTitle">
    <div class="profile-modal-backdrop" data-close-qr-modal></div>
    <div class="profile-modal-dialog" style="max-width:400px;">
        <div class="profile-modal-head">
            <div>
                <span class="dashboard-eyebrow">QR Check-in Member</span>
                <h2 id="memberQrModalTitle">{{ strtoupper($member->full_name) }}</h2>
            </div>
            <button type="button" class="profile-modal-close" data-close-qr-modal aria-label="Tutup">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="profile-modal-body" style="text-align:center;padding:24px;">
            <div id="memberQrBoxLarge" class="profile-qr-box-lg" aria-label="QR Code Besar {{ $member->member_code }}"></div>
            <div style="margin-top:16px;font-family:monospace;font-size:15px;font-weight:800;color:var(--cyan);letter-spacing:0.06em;">{{ $member->member_code }}</div>
            <p style="margin-top:6px;color:var(--muted);font-size:12px;">Tunjukkan QR Code ini ke admin di meja check-in.</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const modal = document.getElementById('editProfileModal');
        if (!modal) return;

        const openModal = () => {
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        };

        const closeModal = () => {
            modal.classList.remove('is-open');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
        };

        document.querySelectorAll('[data-open-profile-modal]').forEach((btn) => {
            btn.addEventListener('click', openModal);
        });

        document.querySelectorAll('[data-close-profile-modal]').forEach((btn) => {
            btn.addEventListener('click', closeModal);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal.classList.contains('is-open')) {
                closeModal();
            }
        });

        if (modal.classList.contains('is-open')) {
            document.body.style.overflow = 'hidden';
        }
    })();
</script>
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
<script>
    (function () {
        const box = document.getElementById('memberQrBox');
        const largeBox = document.getElementById('memberQrBoxLarge');
        const qrModal = document.getElementById('memberQrModal');
        const openBtn = document.getElementById('openMemberQrModalBtn');
        if (!box) return;
        const payload = box.getAttribute('data-qr-payload') || '';
        if (!payload || typeof qrcode !== 'function') return;

        function renderQr(target, size, svgSize) {
            if (!target) return;
            const qr = qrcode(0, 'M');
            qr.addData(payload);
            qr.make();
            target.innerHTML = qr.createSvgTag(size, 0);
            const svg = target.querySelector('svg');
            if (svg) {
                svg.setAttribute('width', String(svgSize));
                svg.setAttribute('height', String(svgSize));
                svg.style.display = 'block';
            }
        }

        renderQr(box, 4, 104);
        renderQr(largeBox, 8, 240);

        if (qrModal && openBtn) {
            const closeQrModal = () => {
                qrModal.classList.remove('is-open');
                qrModal.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            };

            openBtn.addEventListener('click', () => {
                qrModal.classList.add('is-open');
                qrModal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
            });

            qrModal.querySelectorAll('[data-close-qr-modal]').forEach((el) => {
                el.addEventListener('click', closeQrModal);
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && qrModal.classList.contains('is-open')) {
                    closeQrModal();
                }
            });
        }
    })();
</script>
@endpush
