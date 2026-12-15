@extends('layouts.member')
@section('title', 'Dashboard Member')

@section('content')
<div class="page-transition">
<main class="member-page">

    {{-- Header --}}
    <header class="member-header">
        @include('partials.brand-lockup')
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

            @if($member->personalTrainer)
            <div class="member-pt-banner {{ ($member->is_pt_ended || $member->is_pt_expired) ? 'member-pt-banner--ended' : '' }}" id="memberPtBanner">
                <div class="member-pt-left">
                    <span class="member-pt-badge">{{ $member->using_pt_label }}</span>
                    <span class="member-pt-coach">{{ $member->personalTrainer->name }}</span>
                    @if($member->pt_sessions)
                    <span class="member-pt-sessions">• {{ $member->pt_session_label }}</span>
                    <span class="member-pt-sessions {{ $member->is_pt_ended ? 'member-pt-sessions--ended' : '' }}">• {{ $member->pt_session_status_text }}</span>
                    @endif
                    @if($member->pt_expires_at)
                        @if($member->is_pt_expired)
                        <span class="member-pt-sessions member-pt-sessions--ended">
                            • Masa Aktif PT Expired ({{ $member->pt_expires_at->format('d M Y') }} · Lewat {{ $member->pt_overdue_days }} hari{{ $member->pt_reactivation_penalty > 0 ? ' · Denda Rp ' . number_format($member->pt_reactivation_penalty, 0, ',', '.') : '' }})
                        </span>
                        @else
                        <span class="member-pt-sessions">
                            • Masa Aktif PT s/d {{ $member->pt_expires_at->format('d M Y') }} ({{ $member->pt_days_remaining }} hari tersisa)
                        </span>
                        @endif
                    @endif
                </div>
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    @if($member->is_pt_expired)
                    <a href="{{ route('member.payments') }}" style="font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#04202a;background:#fbbf24;padding:5px 10px;text-decoration:none;">
                        Aktifkan Kembali PT
                    </a>
                    @elseif($member->pt_expires_at && $member->pt_days_remaining <= 3)
                    <a href="{{ route('member.payments') }}" style="font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#04202a;background:var(--cyan);padding:5px 10px;text-decoration:none;">
                        Perpanjang Sesi PT
                    </a>
                    @endif
                    <span class="member-pt-status {{ ($member->is_pt_ended || $member->is_pt_expired) ? 'member-pt-status--ended' : '' }}">
                        @if($member->is_pt_expired)
                            PT Expired ({{ $member->pt_overdue_days }} Hari)
                        @elseif($member->pt_expires_at && $member->pt_days_remaining <= 3)
                            Segera Berakhir ({{ $member->pt_days_remaining }} Hari Lagi)
                        @elseif($member->is_pt_ended)
                            Sesi Selesai ({{ $member->pt_sessions_completed }}/{{ $member->pt_total_sessions }})
                        @else
                            Personal Trainer Aktif
                        @endif
                    </span>
                </div>
            </div>
            @if($member->pt_expires_at && ($member->is_pt_expired || $member->pt_days_remaining <= 3))
            <div style="margin-top:10px;padding:10px 16px;background:rgba(245,158,11,0.09);border:1px solid rgba(245,158,11,0.35);color:#fde68a;font-size:12px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
                <span>
                    @if($member->is_pt_expired)
                        <strong>Pengingat Sesi PT:</strong> Sesi PT bersama <strong>{{ $member->personalTrainer->name }}</strong> sudah lewat <strong>{{ $member->pt_overdue_days }} hari</strong> ({{ $member->pt_expires_at->format('d M Y') }}). Apakah Anda ingin memperpanjang / mengaktifkan kembali?{{ $member->pt_reactivation_penalty > 0 ? ' (Denda Rp ' . number_format($member->pt_reactivation_penalty, 0, ',', '.') . ')' : '' }}
                    @else
                        <strong>Pengingat Sesi PT:</strong> Masa aktif sesi PT bersama <strong>{{ $member->personalTrainer->name }}</strong> tinggal <strong>{{ $member->pt_days_remaining }} hari lagi</strong> (berakhir {{ $member->pt_expires_at->format('d M Y') }}). Apakah Anda ingin memperpanjang sesi PT?
                    @endif
                </span>
            </div>
            @endif
            @endif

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

            @if(!$member->start_date || !$member->end_date)
                @if($member->personalTrainer)
                <div class="member-pt-banner" id="memberPtBanner" style="margin-top:0;border-top:1px solid var(--line);">
                    <div class="member-pt-left">
                        <span class="member-pt-badge">{{ $member->using_pt_label }}</span>
                        <span class="member-pt-coach">{{ $member->personalTrainer->name }}</span>
                        @if($member->pt_sessions)
                        <span class="member-pt-sessions">• {{ $member->pt_session_label }}</span>
                        @endif
                    </div>
                    <span class="member-pt-status">Personal Trainer Aktif</span>
                </div>
                @endif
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
                    <span>{{ $membershipActionLabel ?? 'MULAI MEMBERSHIP' }}</span>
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

        {{-- Section Rekomendasi Workout --}}
        <section id="rekomendasi-workout" class="workout-section">
            <div class="workout-hero">
                <div class="workout-badge">
                    <i></i>
                    <span>Rekomendasi Personal</span>
                </div>
                <h1>REKOMENDASI <span>WORKOUT</span></h1>
                <p>Latihan yang cocok dengan preferensi dan level kamu.</p>
            </div>

            {{-- Panel Filter: Sesuaikan Latihanmu --}}
            <div class="workout-filter-panel">
                <div class="workout-filter-title">SESUAIKAN LATIHANMU</div>
                <form method="GET" action="{{ route('member.dashboard') }}#rekomendasi-workout" class="workout-filter-form">
                    <div class="workout-filter-fields">
                        <div class="workout-field">
                            <label for="filterMuscle">TARGET OTOT</label>
                            <div class="workout-select-wrap">
                                <select id="filterMuscle" name="muscle">
                                    @foreach([
                                        'Chest'       => 'Dada (Chest)',
                                        'Upper Body'  => 'Tubuh Atas (Upper Body)',
                                        'Lower Body'  => 'Tubuh Bawah (Lower Body)',
                                        'Biceps'      => 'Biceps',
                                        'Triceps'     => 'Triceps',
                                        'Shoulders'   => 'Bahu (Shoulders)',
                                        'Lats'        => 'Lats (Punggung Lebar)',
                                        'Middle Back' => 'Punggung Tengah (Middle Back)',
                                        'Lower Back'  => 'Punggung Bawah (Lower Back)',
                                        'Forearms'    => 'Lengan Bawah (Forearms)',
                                        'Abdominals'  => 'Perut (Abdominals)',
                                        'Glutes'      => 'Glutes',
                                        'Hamstrings'  => 'Hamstrings',
                                    ] as $val => $label)
                                        <option value="{{ $val }}" {{ $muscle === $val ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                            </div>
                        </div>

                        <div class="workout-field">
                            <label for="filterLevel">LEVEL</label>
                            <div class="workout-select-wrap">
                                <select id="filterLevel" name="level">
                                    @foreach([
                                        'Beginner'     => 'Pemula (Beginner)',
                                        'Intermediate' => 'Menengah (Intermediate)',
                                        'Expert'       => 'Lanjutan (Expert)',
                                    ] as $val => $label)
                                        <option value="{{ $val }}" {{ $level === $val ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                            </div>
                        </div>

                        @php
                            $equipmentLabels = [
                                'Dumbbell'               => 'Dumbbell',
                                'Barbell'                => 'Barbell',
                                'Body Only'              => 'Tanpa Alat (Body Only)',
                                'Cable'                  => 'Cable',
                                'Bands'                  => 'Bands',
                                'Kettlebells'            => 'Kettlebells',
                                'E-Z Curl Bar'           => 'E-Z Curl Bar',
                                'Machine'                => 'Machine (Umum)',
                                'Smith Machine'          => 'Smith Machine',
                                'Chest Press Machine'    => 'Chest Press Machine',
                                'Pec Deck / Fly Machine' => 'Pec Deck / Fly Machine',
                                'Shoulder Press Machine' => 'Shoulder Press Machine',
                                'Lat Pulldown Machine'   => 'Lat Pulldown Machine',
                                'Row Machine'            => 'Row Machine',
                                'Leg Press Machine'      => 'Leg Press Machine',
                                'Hack Squat Machine'     => 'Hack Squat Machine',
                                'Leg Extension Machine'  => 'Leg Extension Machine',
                                'Leg Curl Machine'       => 'Leg Curl Machine',
                                'Calf Machine'           => 'Calf Machine',
                            ];
                        @endphp
                        <div class="workout-field">
                            <label for="filterEquipment">PERALATAN</label>
                            <div class="workout-select-wrap">
                                <select id="filterEquipment" name="equipment">
                                    <option value="all" {{ $equipment === 'all' ? 'selected' : '' }}>Semua Peralatan</option>
                                    @foreach($availableEquipments as $val)
                                        <option value="{{ $val }}" {{ $equipment === $val ? 'selected' : '' }}>{{ $equipmentLabels[$val] ?? $val }}</option>
                                    @endforeach
                                </select>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                            </div>
                        </div>

                        <div class="workout-field">
                            <label for="filterType">JENIS LATIHAN</label>
                            <div class="workout-select-wrap">
                                <select id="filterType" name="type">
                                    @foreach([
                                        'Strength'      => 'Strength',
                                        'Cardio'        => 'Cardio',
                                        'Stretching'    => 'Stretching',
                                        'Plyometrics'   => 'Plyometrics',
                                        'Powerlifting'  => 'Powerlifting',
                                        'Weightlifting' => 'Weightlifting',
                                        'Strongman'     => 'Strongman',
                                    ] as $val => $label)
                                        <option value="{{ $val }}" {{ $type === $val ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                            </div>
                        </div>
                    </div>

                    <div class="workout-filter-action">
                        <button type="submit" class="angle-btn workout-search-btn">
                            <span>Cari Rekomendasi</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Hasil: Latihan Untuk Kamu --}}
            <div class="workout-results">
                <div class="workout-results-head">
                    <h2>LATIHAN <span>UNTUK KAMU</span></h2>
                    <p>{{ count($workouts) }} rekomendasi berdasarkan pilihanmu.</p>
                </div>

                @if(!empty($workoutError))
                <div style="margin-bottom:14px;padding:12px 16px;border-radius:8px;border:1px solid rgba(251,191,36,0.35);background:rgba(251,191,36,0.08);color:#fcd34d;font-size:13px;">
                    {{ $workoutError }}
                </div>
                @endif

                @if(count($workouts) > 0)
                <div class="workout-list">
                    @foreach($workouts as $workout)
                    <article class="workout-card" data-workout-id="{{ $workout['id'] }}">
                        <div class="workout-info">
                            <h3>{{ $workout['name'] }}</h3>
                            <div class="workout-meta">
                                <span>{{ strtoupper($workout['muscle']) }}</span>
                                <i></i>
                                <span>{{ strtoupper($workout['level']) }}</span>
                                <i></i>
                                <span>{{ strtoupper($workout['equipment']) }}</span>
                            </div>
                        </div>

                        <div class="workout-target-wrap">
                            <label class="workout-target-pill">
                                <input type="checkbox" class="workout-check-input">
                                <span class="workout-check-box">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
                                </span>
                                <span class="workout-target-text">{{ $workout['target'] }}</span>
                            </label>
                        </div>
                    </article>
                    @endforeach
                </div>

                {{-- Footer Tip --}}
                <div class="workout-tip">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 11v5"/>
                        <circle cx="12" cy="8" r="0.7" fill="currentColor"/>
                    </svg>
                    <span>Centang latihan setelah selesai dilakukan.</span>
                </div>
                @elseif(empty($workoutError))
                <div style="padding:20px 24px;border-radius:8px;border:1px solid var(--line);background:rgba(20,26,35,0.75);color:var(--muted);font-size:13px;">
                    Tidak ada latihan yang cocok dengan kombinasi filter yang dipilih. Silakan ubah pilihan target otot, level, peralatan, atau jenis latihan.
                </div>
                @endif
            </div>
        </section>

    </div>
</main>
</div>
@include('member.partials.prima')
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const equipmentByBodyPart = @json($equipmentByBodyPart);
    const equipmentLabels = @json($equipmentLabels);
    const muscleSelect = document.getElementById('filterMuscle');
    const equipmentSelect = document.getElementById('filterEquipment');

    if (muscleSelect && equipmentSelect) {
        muscleSelect.addEventListener('change', function () {
            const currentVal = equipmentSelect.value;
            const allowed = equipmentByBodyPart[this.value] || [];

            equipmentSelect.innerHTML = '';

            const allOpt = document.createElement('option');
            allOpt.value = 'all';
            allOpt.textContent = 'Semua Peralatan';
            equipmentSelect.appendChild(allOpt);

            allowed.forEach(function (item) {
                const opt = document.createElement('option');
                opt.value = item;
                opt.textContent = equipmentLabels[item] || item;
                equipmentSelect.appendChild(opt);
            });

            if (currentVal !== 'all' && allowed.includes(currentVal)) {
                equipmentSelect.value = currentVal;
            } else {
                equipmentSelect.value = 'all';
            }
        });
    }

    document.querySelectorAll('.workout-check-input').forEach(function (checkbox) {
        checkbox.addEventListener('change', function () {
            const card = this.closest('.workout-card');
            if (card) {
                card.classList.toggle('is-completed', this.checked);
            }
        });
    });
});
</script>
@endpush
