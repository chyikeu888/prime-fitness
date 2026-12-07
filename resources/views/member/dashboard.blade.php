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
        <nav>
            <a href="{{ route('member.dashboard') }}" class="active">Beranda</a>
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
                <button class="angle-btn" onclick="alert('Hubungi admin untuk perpanjangan membership.')">
                    <span>Perpanjang Membership</span>
                </button>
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
                                        'Chest'     => 'Dada (Chest)',
                                        'Back'      => 'Punggung (Back)',
                                        'Legs'      => 'Kaki (Legs)',
                                        'Shoulders' => 'Bahu (Shoulders)',
                                        'Arms'      => 'Lengan (Arms)',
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
                                        'Advanced'     => 'Lanjutan (Advanced)',
                                    ] as $val => $label)
                                        <option value="{{ $val }}" {{ $level === $val ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                            </div>
                        </div>

                        <div class="workout-field">
                            <label for="filterEquipment">PERALATAN</label>
                            <div class="workout-select-wrap">
                                <select id="filterEquipment" name="equipment">
                                    @foreach([
                                        'Dumbbell'   => 'Dumbbell',
                                        'Barbell'    => 'Barbell',
                                        'Machine'    => 'Machine',
                                        'Bodyweight' => 'Bodyweight',
                                    ] as $val => $label)
                                        <option value="{{ $val }}" {{ $equipment === $val ? 'selected' : '' }}>{{ $label }}</option>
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
                                        'Strength'    => 'Strength',
                                        'Hypertrophy' => 'Hypertrophy',
                                        'Cardio'      => 'Cardio',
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

                <div class="workout-list">
                    @foreach($workouts as $workout)
                    <article class="workout-card" data-workout-id="{{ $workout['id'] }}">
                        <div class="workout-thumb" aria-hidden="true">
                            @if($workout['pose'] === 'bench-press')
                            <svg viewBox="0 0 160 90" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect x="34" y="54" width="92" height="10" rx="3" fill="#202a37"/>
                                <rect x="44" y="64" width="6" height="16" rx="2" fill="#171f29"/>
                                <rect x="110" y="64" width="6" height="16" rx="2" fill="#171f29"/>
                                <ellipse cx="80" cy="49" rx="28" ry="8" fill="#cbd5e1"/>
                                <circle cx="80" cy="37" r="7" fill="#e2e8f0"/>
                                <path d="M58 51 L48 75 M102 51 L112 75" stroke="#94a3b8" stroke-width="6" stroke-linecap="round"/>
                                <path d="M64 46 L58 22 M96 46 L102 22" stroke="#e2e8f0" stroke-width="5.5" stroke-linecap="round"/>
                                <rect x="48" y="16" width="20" height="5" rx="2" fill="#64748b"/>
                                <rect x="50" y="13" width="4" height="11" rx="1.5" fill="#94a3b8"/>
                                <rect x="62" y="13" width="4" height="11" rx="1.5" fill="#94a3b8"/>
                                <rect x="92" y="16" width="20" height="5" rx="2" fill="#64748b"/>
                                <rect x="94" y="13" width="4" height="11" rx="1.5" fill="#94a3b8"/>
                                <rect x="106" y="13" width="4" height="11" rx="1.5" fill="#94a3b8"/>
                            </svg>
                            @elseif($workout['pose'] === 'incline-press')
                            <svg viewBox="0 0 160 90" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M40 66 L96 42 L100 50 L44 74 Z" fill="#202a37"/>
                                <rect x="96" y="54" width="28" height="8" rx="3" fill="#202a37"/>
                                <rect x="48" y="68" width="6" height="12" rx="2" fill="#171f29"/>
                                <rect x="112" y="62" width="6" height="18" rx="2" fill="#171f29"/>
                                <path d="M56 54 L90 38" stroke="#cbd5e1" stroke-width="11" stroke-linecap="round"/>
                                <circle cx="96" cy="29" r="7" fill="#e2e8f0"/>
                                <path d="M56 55 L42 75 M64 58 L54 78" stroke="#94a3b8" stroke-width="6" stroke-linecap="round"/>
                                <path d="M84 40 L74 19 M92 42 L106 19" stroke="#e2e8f0" stroke-width="5.5" stroke-linecap="round"/>
                                <rect x="64" y="14" width="20" height="5" rx="2" fill="#64748b"/>
                                <rect x="66" y="11" width="4" height="11" rx="1.5" fill="#94a3b8"/>
                                <rect x="78" y="11" width="4" height="11" rx="1.5" fill="#94a3b8"/>
                                <rect x="96" y="14" width="20" height="5" rx="2" fill="#64748b"/>
                                <rect x="98" y="11" width="4" height="11" rx="1.5" fill="#94a3b8"/>
                                <rect x="110" y="11" width="4" height="11" rx="1.5" fill="#94a3b8"/>
                            </svg>
                            @else
                            <svg viewBox="0 0 160 90" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <rect x="34" y="54" width="92" height="10" rx="3" fill="#202a37"/>
                                <rect x="44" y="64" width="6" height="16" rx="2" fill="#171f29"/>
                                <rect x="110" y="64" width="6" height="16" rx="2" fill="#171f29"/>
                                <ellipse cx="80" cy="49" rx="26" ry="8" fill="#cbd5e1"/>
                                <circle cx="80" cy="36" r="7" fill="#e2e8f0"/>
                                <path d="M58 51 L48 75 M102 51 L112 75" stroke="#94a3b8" stroke-width="6" stroke-linecap="round"/>
                                <path d="M62 46 Q42 36 30 28 M98 46 Q118 36 130 28" stroke="#e2e8f0" stroke-width="5.5" stroke-linecap="round"/>
                                <rect x="20" y="24" width="18" height="5" rx="2" fill="#64748b" transform="rotate(-15 29 26)"/>
                                <rect x="122" y="24" width="18" height="5" rx="2" fill="#64748b" transform="rotate(15 131 26)"/>
                            </svg>
                            @endif
                        </div>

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
            </div>
        </section>

    </div>
</main>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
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
