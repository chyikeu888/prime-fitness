@extends('layouts.app')
@section('title', 'Prime Fitness Studio — Gym Serius untuk Hasil Nyata')

@section('content')
<div class="page-transition" id="top">

{{-- ══ HEADER ══ --}}
<header class="site-header">
    <a href="{{ route('home') }}" class="brand" aria-label="Prime Fitness Studio">
        <img src="{{ asset('images/logo.png') }}" alt="Prime Fitness">
        <span>PRIME <small>FITNESS STUDIO</small></span>
    </a>
    <nav>
        <button onclick="document.getElementById('fasilitas').scrollIntoView({behavior:'smooth'})">Fasilitas</button>
        <button onclick="document.getElementById('paket').scrollIntoView({behavior:'smooth'})">Paket</button>
        <button onclick="document.getElementById('lokasi').scrollIntoView({behavior:'smooth'})">Lokasi</button>
        <button onclick="document.getElementById('tentang').scrollIntoView({behavior:'smooth'})">Tentang</button>
        <a href="{{ route('login') }}" class="mobile-login">Masuk</a>
    </nav>
    <a href="{{ route('login') }}" class="angle-btn desktop-login"><span>Masuk</span></a>
    <button class="menu-toggle" id="menuToggle" aria-expanded="false" aria-label="Menu">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>
</header>

{{-- ══ HERO ══ --}}
<section class="hero">
    <img src="{{ asset('images/gym-1.png') }}" alt="Prime Fitness Gym">
    <div class="hero-overlay"></div>
    <div class="container hero-content">
        <div class="section-label">Prime Fitness Studio</div>
        <h1>TEMPAT<br><span>LATIHAN</span><br>TERBAIK</h1>
        <p>Gym yang serius untuk hasil yang nyata. Fasilitas lengkap, peralatan terawat, dan suasana yang mendorong kamu untuk terus berkembang.</p>
        <div class="hero-actions">
            <a href="{{ route('register') }}" class="angle-btn">
                <span>Daftar Sekarang
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                </span>
            </a>
            <button class="angle-btn angle-btn--outline" onclick="document.getElementById('paket').scrollIntoView({behavior:'smooth'})">
                <span>Lihat Paket</span>
            </button>
        </div>
    </div>
    <div class="hero-features">
        <div class="hero-feature">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 7v10M3 9v6M18 7v10M21 9v6M6 12h12"/></svg>
            <div>
                <strong>Peralatan Lengkap</strong>
                <span>Free weight & machine tersedia</span>
            </div>
        </div>
        <div class="hero-feature">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/></svg>
            <div>
                <strong>Alat Terawat</strong>
                <span>Perawatan rutin terjadwal</span>
            </div>
        </div>
        <div class="hero-feature">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            <div>
                <strong>Jam Fleksibel</strong>
                <span>Buka setiap hari</span>
            </div>
        </div>
    </div>
</section>

{{-- ══ ABOUT / SPLIT SECTION 1 ══ --}}
<section class="container split-section" id="tentang">
    <div class="cut-image">
        <img src="{{ asset('images/gym-2.png') }}" alt="Gym Interior">
        <span class="image-index">01</span>
    </div>
    <div class="split-copy">
        <div class="section-label">Tentang Kami</div>
        <h2>Gym yang <span>Serius</span> untuk Hasil yang Nyata</h2>
        <p>Prime Fitness Studio hadir untuk kamu yang ingin berlatih dengan serius. Kami menyediakan peralatan berkualitas dalam suasana yang kondusif agar setiap sesi latihanmu lebih produktif dan efektif.</p>
        <div class="stat-row">
            <div>
                <strong>3+</strong>
                <span>Tahun Berpengalaman</span>
            </div>
            <div>
                <strong>500+</strong>
                <span>Member Aktif</span>
            </div>
            <div>
                <strong>100%</strong>
                <span>Alat Terawat</span>
            </div>
        </div>
    </div>
</section>

{{-- ══ FASILITAS ══ --}}
<section class="facility-wrap" id="fasilitas">
    <div class="container split-section split-reverse">
        <div class="split-copy">
            <div class="section-label">Fasilitas</div>
            <h2>Semua yang <span>Kamu Butuhkan</span> Ada di Sini</h2>
            <p>Dari angkat beban hingga kardio, Prime Fitness menyediakan peralatan lengkap yang dirawat secara rutin agar latihan kamu selalu optimal.</p>
            <ul class="check-list">
                @php
                $facilities = [
                    ['icon' => '<path d="M6 7v10M3 9v6M18 7v10M21 9v6M6 12h12"/>', 'title' => 'Angkat Beban', 'desc' => 'Pilihan mesin dan free weight untuk melatih seluruh bagian tubuh.'],
                    ['icon' => '<path d="M3 12h4l2-6 4 12 2-6h6"/>', 'title' => 'Treadmill', 'desc' => 'Tingkatkan stamina atau lakukan pemanasan dengan treadmill.'],
                    ['icon' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="m15 9 5-5M17 4h3v3"/>', 'title' => 'Area Boxing', 'desc' => 'Salurkan energi dan latih ketahanan di area boxing.'],
                    ['icon' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/>', 'title' => 'Alat Terawat', 'desc' => 'Latihan lebih nyaman dengan peralatan yang dirawat secara rutin.'],
                ];
                @endphp
                @foreach($facilities as $f)
                <li>
                    <i>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
                    </i>
                    <span><strong>{{ $f['title'] }}</strong> — {{ $f['desc'] }}</span>
                </li>
                @endforeach
            </ul>
        </div>
        <div class="cut-image cut-image--right">
            <img src="{{ asset('images/gym-3.png') }}" alt="Fasilitas Gym">
            <span class="image-index">02</span>
        </div>
    </div>
</section>

{{-- ══ FASILITAS CARDS ══ --}}
<section class="classes container" id="fasilitas-detail">
    <div class="section-heading">
        <div>
            <div class="section-label">Apa yang Tersedia</div>
            <h2>Area <span>Latihan</span></h2>
        </div>
        <p>Setiap area dirancang untuk mendukung jenis latihan yang berbeda agar kamu bisa fokus dan berkembang.</p>
    </div>
    <div class="class-grid">
        @php
        $classCards = [
            ['icon' => '<path d="M6 7v10M3 9v6M18 7v10M21 9v6M6 12h12"/>', 'no' => '01', 'title' => 'Angkat Beban', 'desc' => 'Pilihan mesin dan free weight lengkap untuk melatih seluruh bagian tubuh dari dada, punggung, kaki, hingga bahu.'],
            ['icon' => '<path d="M3 12h4l2-6 4 12 2-6h6"/>', 'no' => '02', 'title' => 'Treadmill', 'desc' => 'Tingkatkan stamina kardiovaskular atau lakukan pemanasan sebelum sesi latihan utama.'],
            ['icon' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/><path d="m15 9 5-5M17 4h3v3"/>', 'no' => '03', 'title' => 'Area Boxing', 'desc' => 'Salurkan energi dan latih ketahanan, koordinasi, serta refleks di area boxing kami.'],
            ['icon' => '<path d="M20.8 5.8a5.5 5.5 0 0 0-7.8 0L12 6.9l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 22l8.8-8.4a5.5 5.5 0 0 0 0-7.8Z"/>', 'no' => '04', 'title' => 'Lingkungan Suportif', 'desc' => 'Suasana gym yang kondusif dan staff yang siap membantu pemula maupun yang sudah berpengalaman.'],
        ];
        @endphp
        @foreach($classCards as $card)
        <div class="class-card">
            <span class="card-no">{{ $card['no'] }}</span>
            <i>
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $card['icon'] !!}</svg>
            </i>
            <h3>{{ $card['title'] }}</h3>
            <p>{{ $card['desc'] }}</p>
        </div>
        @endforeach
    </div>
</section>

{{-- ══ PRICING ══ --}}
<section class="pricing" id="paket">
    <div class="container">
        <div class="center-heading">
            <div class="section-label">Paket Membership</div>
            <h2>Pilih <span>Paket</span> yang Sesuai</h2>
            <p>Tersedia pilihan harga untuk pelajar dan umum. Semakin lama, semakin hemat.</p>
        </div>
        <div class="plan-grid">
            @foreach($plans as $plan)
            @php $featured = $plan->duration_months === 3; @endphp
            <div class="plan-card {{ $featured ? 'featured' : '' }}">
                @if($featured)
                <div class="popular">Terpopuler</div>
                @endif
                <div class="plan-image">
                    <img src="{{ asset('images/gym-' . $loop->iteration . '.png') }}" alt="{{ $plan->name }}">
                </div>
                <div class="plan-body">
                    <h3>{{ $plan->name }}</h3>
                    <div class="price-list">
                        <div class="price-row">
                            <span>Pelajar <small>/ {{ $plan->duration_months }} bulan</small></span>
                            <strong><small>Rp</small>{{ number_format($plan->student_price, 0, ',', '.') }}</strong>
                        </div>
                        <div class="price-row">
                            <span>Umum <small>/ {{ $plan->duration_months }} bulan</small></span>
                            <strong><small>Rp</small>{{ number_format($plan->general_price, 0, ',', '.') }}</strong>
                        </div>
                    </div>
                    <ul>
                        @if($plan->duration_months == 1)
                        <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg> Harga normal bulanan</li>
                        <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg> Akses semua fasilitas</li>
                        <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg> Fleksibel tanpa komitmen panjang</li>
                        @elseif($plan->duration_months == 3)
                        <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg> Pelajar hemat Rp20.000</li>
                        <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg> Umum hemat Rp30.000</li>
                        <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg> Diskon hingga 6%</li>
                        @else
                        <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg> Pelajar hemat Rp40.000</li>
                        <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg> Umum hemat Rp70.000</li>
                        <li><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg> Diskon hingga 7%</li>
                        @endif
                    </ul>
                    <a href="{{ route('register', ['plan' => $plan->id]) }}" class="angle-btn">
                        <span>Pilih Paket <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-5-5 5 5-5 5"/></svg></span>
                    </a>
                </div>
            </div>
            @endforeach
        </div>
        <div class="pricing-notes">
            <p>* Harga berlaku untuk membership gym saja, tidak termasuk sesi personal trainer.</p>
            <p>* Bukti status pelajar (kartu pelajar/mahasiswa) diperlukan untuk harga pelajar.</p>
        </div>
    </div>
</section>

{{-- ══ TESTIMONIALS ══ --}}
<section class="testimonials container">
    <div class="section-heading">
        <div>
            <div class="section-label">Testimoni</div>
            <h2>Kata <span>Member</span> Kami</h2>
        </div>
        <p>Ratusan member telah merasakan manfaat berlatih di Prime Fitness Studio.</p>
    </div>
    <div class="testimonial-grid">
        @php
        $testimonials = [
            ['name' => 'Rizal A.', 'role' => 'Member 2 Tahun', 'quote' => 'Alat-alatnya lengkap dan terawat. Saya sudah 2 tahun di sini dan tidak pernah ada masalah. Recommended banget buat yang mau serius latihan.', 'initial' => 'R'],
            ['name' => 'Dinda P.', 'role' => 'Member 8 Bulan', 'quote' => 'Suasananya enak, tidak terlalu ramai. Saya bisa fokus latihan tanpa distraksi. Harganya juga sangat terjangkau untuk fasilitas sebagus ini.', 'initial' => 'D'],
            ['name' => 'Bima S.', 'role' => 'Member 1 Tahun', 'quote' => 'Sebagai pemula, staf di sini sangat membantu. Mereka sabar menjelaskan cara pakai alat yang benar. Sekarang sudah jauh lebih percaya diri latihan sendiri.', 'initial' => 'B'],
        ];
        @endphp
        @foreach($testimonials as $t)
        <div class="quote-card">
            <div class="stars">★★★★★</div>
            <p>{{ $t['quote'] }}</p>
            <div class="quote-person">
                <span>{{ $t['initial'] }}</span>
                <div>
                    <strong>{{ $t['name'] }}</strong>
                    <small>{{ $t['role'] }}</small>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</section>

{{-- ══ LOCATION ══ --}}
<section class="location-section" id="lokasi">
    <div class="container location-grid">
        <div class="map-card">
            <div class="map-lines"></div>
            <div class="map-pin">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
            </div>
            <div class="map-label">
                <strong>Prime Fitness Studio</strong>
                <small>Klik untuk buka peta</small>
            </div>
            <a href="https://maps.google.com" target="_blank" rel="noopener" style="position:absolute;inset:0;z-index:4;"></a>
        </div>
        <div class="location-copy">
            <div class="section-label">Lokasi & Jam Buka</div>
            <h2>Temukan <span>Kami</span></h2>
            <p>Lokasi strategis yang mudah dijangkau dari berbagai penjuru kota.</p>
            <div class="info-row">
                <i><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg></i>
                <div>
                    <strong>Alamat</strong>
                    <span>Jl. Kesehatan No. 1, Kota Anda</span>
                </div>
            </div>
            <div class="info-row">
                <i><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></i>
                <div>
                    <strong>Jam Operasional</strong>
                    <span>Senin – Jumat: 06.00 – 22.00</span>
                    <span>Sabtu – Minggu: 07.00 – 20.00</span>
                </div>
            </div>
            <div class="info-row">
                <i><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l2-6 4 12 2-6h6"/></svg></i>
                <div>
                    <strong>Kontak</strong>
                    <span>WhatsApp: 0812-XXXX-XXXX</span>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ══ FAQ ══ --}}
<section class="faq-section container">
    <div class="section-heading">
        <div>
            <div class="section-label">FAQ</div>
            <h2>Pertanyaan <span>Umum</span></h2>
        </div>
    </div>
    @php
    $faqs = [
        ['q' => 'Apakah pemula bisa berlatih di Prime Fitness?', 'a' => 'Tentu. Tim kami akan membantu mengenalkan alat dan menyusun pola latihan dasar agar kamu bisa mulai dengan aman dan percaya diri.'],
        ['q' => 'Fasilitas apa saja yang tersedia?', 'a' => 'Prime Fitness menyediakan alat-alat angkat beban, treadmill, dan area boxing. Saat ini kami tidak menyediakan kelas olahraga.'],
        ['q' => 'Apa saja yang perlu dibawa saat latihan?', 'a' => 'Cukup bawa pakaian olahraga, sepatu bersih, handuk kecil, dan botol minum. Loker tersedia untuk menyimpan barang bawaan kamu.'],
        ['q' => 'Bagaimana cara mendaftar membership?', 'a' => 'Klik tombol "Daftar Sekarang" di halaman ini, pilih paket yang sesuai, isi form pendaftaran, lalu lakukan pembayaran di lokasi gym.'],
        ['q' => 'Apakah ada masa percobaan gratis?', 'a' => 'Saat ini kami belum menyediakan masa percobaan gratis. Namun kamu bisa mengunjungi gym kami untuk melihat fasilitas secara langsung sebelum mendaftar.'],
    ];
    @endphp
    <div class="faq-list">
        @foreach($faqs as $i => $faq)
        <div class="faq-item">
            <button type="button">
                <span>
                    <b>0{{ $i + 1 }}</b>
                    {{ $faq['q'] }}
                </span>
                <i>+</i>
            </button>
            <div class="faq-answer">
                <p>{{ $faq['a'] }}</p>
            </div>
        </div>
        @endforeach
    </div>
</section>

{{-- ══ CTA BANNER ══ --}}
<section class="cta-wrap container">
    <div class="cta-banner">
        <div>
            <div class="section-label">Mulai Sekarang</div>
            <h2>Siap Mulai <span>Perjalanan</span> Fitnesmu?</h2>
            <p>Bergabunglah dengan ratusan member Prime Fitness dan wujudkan tubuh ideal yang selama ini kamu impikan.</p>
        </div>
        <a href="{{ route('register') }}" class="angle-btn">
            <span>Daftar Member
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
            </span>
        </a>
    </div>
</section>

{{-- ══ FOOTER ══ --}}
<footer>
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a href="{{ route('home') }}" class="brand">
                    <img src="{{ asset('images/logo.png') }}" alt="Prime Fitness">
                    <span>PRIME <small>FITNESS STUDIO</small></span>
                </a>
                <p>Gym yang serius untuk hasil yang nyata. Kami berkomitmen menyediakan fasilitas terbaik untuk mendukung perjalanan fitnesmu.</p>
                <span>© {{ date('Y') }} Prime Fitness Studio. Semua hak dilindungi.</span>
            </div>
            <div>
                <h4>Menu</h4>
                <button onclick="document.getElementById('tentang').scrollIntoView({behavior:'smooth'})">Tentang Kami</button>
                <button onclick="document.getElementById('fasilitas').scrollIntoView({behavior:'smooth'})">Fasilitas</button>
                <button onclick="document.getElementById('paket').scrollIntoView({behavior:'smooth'})">Paket</button>
                <button onclick="document.getElementById('lokasi').scrollIntoView({behavior:'smooth'})">Lokasi</button>
            </div>
            <div>
                <h4>Jam Buka</h4>
                <span>Senin – Jumat</span>
                <strong>06.00 – 22.00</strong>
                <span>Sabtu – Minggu</span>
                <strong>07.00 – 20.00</strong>
            </div>
            <div>
                <h4>Kontak</h4>
                <span>Jl. Kesehatan No. 1</span>
                <span>Kota Anda</span>
                <span>WhatsApp: 0812-XXXX-XXXX</span>
                <a href="{{ route('login') }}">Area Member</a>
                <a href="{{ route('admin.login') }}">Admin</a>
            </div>
        </div>
        <div class="footer-bottom">
            <span>Prime Fitness Studio &copy; {{ date('Y') }}</span>
            <span>Dibuat dengan semangat untuk kesehatan</span>
        </div>
    </div>
</footer>

</div>
@endsection
