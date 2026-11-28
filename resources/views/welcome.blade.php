<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F7F8F5">
    <meta name="description" content="ClinicOS membantu klinik mengelola pendaftaran, antrean, jadwal dokter, rekam medis, dan aktivitas tim dalam satu sistem.">
    <title>ClinicOS — Operasional klinik, lebih tertata</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="preload" as="image" href="{{ asset('assets/logo/clinic-bg-mobile.avif') }}" type="image/avif" media="(max-width: 700px)" fetchpriority="high">
    <link rel="preload" as="image" href="{{ asset('assets/logo/clinic-bg-desktop.avif') }}" type="image/avif" media="(min-width: 701px)" fetchpriority="high">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700&family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/clinicos-landing.css') }}">
    <noscript><style>@media(max-width:960px){.co-menu-button{display:none!important}}</style></noscript>
    @include('partials.ga4')
</head>
<body class="co-page">
    <a class="co-skip-link" href="#konten">Lewati navigasi</a>

    <header class="co-header" id="atas">
        <div class="co-container co-header-inner">
            <a href="{{ route('welcome') }}" class="flex items-center gap-3">
                <picture>
                    <source type="image/webp" srcset="{{ asset('assets/logo/clinic-wordmark-144.webp') }} 144w, {{ asset('assets/logo/clinic-wordmark-288.webp') }} 288w" sizes="144px">
                    <img src="{{ asset('assets/logo/clinic-wordmark-288.png') }}" alt="ClinicOS" width="144" height="48" class="h-12 w-auto object-contain" decoding="async">
                </picture>
            </a>

            <nav class="co-desktop-nav" aria-label="Navigasi utama">
                <a href="#cara-kerja">Alur kerja</a>
                <a href="#harga">Harga</a>
                <a href="#faq">FAQ</a>
            </nav>

            <div class="co-header-actions">
                @auth
                    <a class="co-btn co-btn-primary co-btn-small" href="{{ route('dashboard') }}">Buka dashboard <span aria-hidden="true">→</span></a>
                @else
                    <a class="co-login" href="{{ route('admin.login') }}">Masuk pengelola</a>
                    <a class="co-btn co-btn-primary co-btn-small" href="{{ route('register.clinic') }}">Daftarkan klinik <span aria-hidden="true">→</span></a>
                @endauth
            </div>
            <button class="co-menu-button" type="button" aria-label="Buka menu" aria-expanded="false" aria-controls="co-mobile-menu" data-co-menu-button>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" stroke-linecap="round"/></svg>
            </button>
        </div>
        <nav class="co-mobile-menu" id="co-mobile-menu" aria-label="Navigasi mobile">
            <script>document.getElementById('co-mobile-menu').hidden = true;</script>
            <a href="#cara-kerja">Alur kerja</a>
            <a href="#harga">Harga</a>
            <a href="#faq">FAQ</a>
            @auth
                <a class="co-mobile-cta" href="{{ route('dashboard') }}">Buka dashboard →</a>
            @else
                <a href="{{ route('admin.login') }}">Masuk pengelola</a>
                <a class="co-mobile-cta" href="{{ route('register.clinic') }}">Daftarkan klinik →</a>
            @endauth
        </nav>
    </header>

    <main id="konten">
        
            <section class="co-hero" aria-labelledby="hero-title">

            <div class="co-hero-grid co-container">
                <div class="co-hero-copy">
                    
                    <h1 id="hero-title">Klinik lebih teratur.<br><span>Pelayanan lebih fokus.</span></h1>
                    <p class="co-hero-description">Pendaftaran, antrean, pemeriksaan, dan rekam medis terhubung dalam satu sistem. Tim klinik dapat melanjutkan pelayanan tanpa berpindah-pindah aplikasi.</p>
                    <div class="co-hero-actions">
                        <a href="{{ route('register.clinic') }}" class="co-btn co-btn-primary co-btn-large">Daftarkan klinik <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
                        <a href="#cara-kerja" class="co-btn co-btn-outline co-btn-large">Lihat alur kerja <svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m6 8 4 4 4-4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
                    </div>
                    <div class="co-hero-footnote">
                        <span><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Mulai dari paket gratis</span>
                        <span><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Akses sesuai peran</span>
                        <span><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg> Alur pelayanan terhubung</span>
                    </div>
                </div>

                <div class="co-hero-visual" id="produk" role="img" aria-label="Ilustrasi dashboard ClinicOS: antrean simulasi A-014 sedang dilayani, berikutnya A-015.">
                    <div class="co-decor co-decor-one" aria-hidden="true"></div>
                    <div class="co-decor co-decor-two" aria-hidden="true"></div>
                    <div class="co-dashboard">
                        <aside class="co-dashboard-sidebar" aria-hidden="true">     
                            <div class="co-mini-logo"><picture><source type="image/webp" srcset="{{ asset('assets/logo/clinic-symbol-48.webp') }} 48w, {{ asset('assets/logo/clinic-symbol-96.webp') }} 96w" sizes="27px"><img src="{{ asset('assets/logo/clinic-symbol-96.png') }}" alt="" width="27" height="27" class="co-logo-image" decoding="async"></picture></div>
                            <div class="co-sidebar-icon co-sidebar-icon-active"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/></svg></div>
                            <div class="co-sidebar-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M4 5h16v14H4zM4 10h16M9 3v4M15 3v4"/></svg></div>
                            <div class="co-sidebar-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-4 3-6 7-6s7 2 7 6"/></svg></div>
                            <div class="co-sidebar-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M7 3h8l4 4v14H7zM15 3v5h5M10 12h6M10 16h6"/></svg></div>
                            <span class="co-sidebar-avatar">A</span>
                        </aside>
                        <div class="co-dashboard-body">
                            <div class="co-dashboard-topline"><span><span class="co-dashboard-breadcrumb">Workspace</span> / Ringkasan</span><span class="co-demo-tag">ILUSTRASI PRODUK</span></div>
                            <div class="co-dashboard-heading"><div><small>DASHBOARD KLINIK</small><h2>Ringkasan hari ini</h2></div><span class="co-online"><span></span> Sistem aktif</span></div>
                            <div class="co-kpi-grid">
                                <div class="co-kpi"><div class="co-kpi-label"><span>Pasien terdaftar</span><span class="co-kpi-icon co-icon-green">↗</span></div><strong>24</strong><small>Hari ini</small></div>
                                <div class="co-kpi"><div class="co-kpi-label"><span>Antrean berjalan</span><span class="co-kpi-icon co-icon-accent">↗</span></div><strong>08</strong><small>3 sedang dilayani</small></div>
                                <div class="co-kpi"><div class="co-kpi-label"><span>Dokter praktik</span><span class="co-kpi-icon co-icon-soft">✚</span></div><strong>03</strong><small>Dari 4 dokter</small></div>
                            </div>
                            <div class="co-dashboard-row">
                                <div class="co-activity-panel"><div class="co-panel-header"><h3>Alur kunjungan</h3><span>Minggu ini</span></div><div class="co-chart"><div class="co-chart-grid" aria-hidden="true"><span></span><span></span><span></span></div><div class="co-bars" aria-hidden="true"><div class="co-bar" style="--bar-height:52%"></div><div class="co-bar" style="--bar-height:72%"></div><div class="co-bar" style="--bar-height:60%"></div><div class="co-bar co-bar-highlight" style="--bar-height:89%"></div><div class="co-bar" style="--bar-height:69%"></div><div class="co-bar" style="--bar-height:78%"></div><div class="co-bar" style="--bar-height:42%"></div></div></div><div class="co-chart-axis"><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span></div></div>
                                <div class="co-next-panel"><div class="co-panel-header"><h3>Antrean</h3><span>Simulasi</span></div><div class="co-next-num">A-014</div><span class="co-next-status"><span></span> Sedang dilayani</span><div class="co-next-line"></div><div class="co-next-meta"><span>Berikutnya</span><strong>A-015</strong></div></div>
                            </div>
                            <div class="co-appointments"><div class="co-panel-header"><h3>Jadwal terdekat</h3><span>Lihat semua ↗</span></div><div class="co-appointment-row"><span class="co-appt-time">09:30</span><span class="co-appt-avatar">NA</span><span class="co-appt-text">Pemeriksaan umum<small>Poli umum</small></span><span class="co-appt-status">Berjalan</span></div><div class="co-appointment-row"><span class="co-appt-time">10:00</span><span class="co-appt-avatar co-appt-avatar-alt">DK</span><span class="co-appt-text">Konsultasi anak<small>Poli anak</small></span><span class="co-appt-wait">Menunggu</span></div></div>
                        </div>
                    </div>
                    <div class="co-floating-note"><span class="co-floating-icon"><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span><strong>Semua dalam satu alur</strong><small>Pendaftaran → pelayanan → selesai</small></span></div>
                </div>
            </div>
        </section>

        <section class="co-benefit-strip" aria-label="Keunggulan ClinicOS"><div class="co-container co-benefit-grid"><span>Dirancang untuk alur kerja klinik</span><div>Akses sesuai peran</div><div>Antrean terpusat</div><div>Rekam medis terstruktur</div></div></section>

        <section class="co-workflow-section" id="cara-kerja" aria-labelledby="workflow-title">
            <div class="co-container co-workflow-layout"><div data-co-reveal="left"><h2 id="workflow-title">Satu alur dari pendaftaran hingga rekam medis.</h2><p class="co-workflow-lede">ClinicOS menghubungkan pekerjaan resepsionis dan dokter dalam urutan yang jelas, sehingga setiap tahap pelayanan dapat dilanjutkan tanpa pencatatan ulang.</p><a href="{{ route('register.clinic') }}" class="co-text-link">Mulai atur klinik <span aria-hidden="true">→</span></a></div><ol class="co-steps" data-co-reveal-group><li data-co-reveal="right"><span class="co-step-number">01</span><div><h3>Pasien didaftarkan</h3><p>Data pasien dan kebutuhan kunjungan dicatat dalam konteks klinik yang sama.</p></div></li><li data-co-reveal="right"><span class="co-step-number">02</span><div><h3>Resepsionis melakukan check-in</h3><p>Kunjungan terjadwal masuk ke antrean pelayanan pada dokter dan sesi yang dipilih.</p></div></li><li data-co-reveal="right"><span class="co-step-number">03</span><div><h3>Antrean mengarahkan pelayanan</h3><p>Status antrean membantu staf mengetahui pasien yang menunggu, dipanggil, dan sedang dilayani.</p></div></li><li data-co-reveal="right"><span class="co-step-number">04</span><div><h3>Dokter menjalankan pemeriksaan</h3><p>Dokter yang ditugaskan melanjutkan kunjungan dan menyusun catatan pemeriksaan.</p></div></li><li data-co-reveal="right"><span class="co-step-number">05</span><div><h3>Rekam medis difinalisasi</h3><p>Hasil pemeriksaan disimpan sebagai catatan final dan koreksi penting dapat ditelusuri.</p></div></li></ol></div>
        </section>

        <section class="co-trust-section" id="keamanan" aria-labelledby="trust-title">
            <div class="co-container co-trust-layout">
                <div class="co-trust-heading">
                    <h2 id="trust-title">Data klinik dan rekam medis mengikuti kewenangan akses.</h2>
                    <p>ClinicOS membatasi akses berdasarkan klinik, peran, dan penugasan dalam pelayanan.</p>
                </div>
                <ul class="co-trust-list">
                    <li><h3>Akses sesuai klinik dan peran</h3><p>Pengguna bekerja dalam konteks klinik dan izin perannya.</p></li>
                    <li><h3>Pemeriksaan untuk dokter yang ditugaskan</h3><p>Dokter membuka kunjungan dan rekam medis sesuai penugasannya.</p></li>
                    <li><h3>Berkas medis disimpan privat</h3><p>Foto medis disajikan melalui akses yang memeriksa kewenangan.</p></li>
                    <li><h3>Koreksi rekam medis tercatat</h3><p>Perubahan catatan final menyimpan alasan, pelaku, waktu, dan revisi.</p></li>
                </ul>
            </div>
        </section>

        <section class="co-section co-pricing" id="harga" aria-labelledby="pricing-title"><div class="co-container"><div class="co-centered-heading" data-co-reveal="up"><h2 id="pricing-title">Mulai sesuai kebutuhan klinik.</h2><p>Pilih cakupan layanan saat pendaftaran dan tingkatkan paket ketika operasional berkembang.</p></div><div class="co-pricing-grid" data-co-reveal-group>
            <article class="co-price-card" data-co-reveal="scale"><div class="co-plan-label">UNTUK MEMULAI</div><h3>Free</h3><p class="co-plan-description">Gunakan alur dasar digitalisasi klinik.</p><div class="co-plan-price">Gratis</div><p class="co-plan-price-note">Tanpa biaya berlangganan</p><a class="co-btn co-btn-price-outline" href="{{ route('register.clinic', ['plan' => 'free']) }}">Mulai Free <span aria-hidden="true">→</span></a><div class="co-price-divider"></div><p class="co-includes">YANG DIDAPAT</p><ul><li>RME General termasuk</li><li>1 dokter</li><li>1 staf</li><li>Hingga 50 kunjungan per bulan</li></ul></article>
            <article class="co-price-card co-price-featured" data-co-reveal="scale"><div class="co-featured-badge">UNTUK PRAKTIK MANDIRI</div><div class="co-plan-label">PALING FLEKSIBEL</div><h3>Individual</h3><p class="co-plan-description">Kapasitas lebih besar untuk praktik sehari-hari.</p><div class="co-plan-price co-price-dynamic">{{ isset($monthlyPrices['individual']) ? 'Rp '.number_format($monthlyPrices['individual'], 0, ',', '.') : 'Harga belum tersedia' }}</div><p class="co-plan-price-note">{{ isset($monthlyPrices['individual']) ? 'Untuk 1 bulan' : 'Harga bulanan belum tersedia' }}</p><a class="co-btn co-btn-price-solid" href="{{ route('register.clinic', ['plan' => 'individual']) }}">Pilih Individual <span aria-hidden="true">→</span></a><div class="co-price-divider"></div><p class="co-includes">SEMUA YANG DIBUTUHKAN</p><ul><li>RME General termasuk</li><li>{{ $addonMonthlyPrice ? 'Odontogram opsional +Rp '.number_format($addonMonthlyPrice, 0, ',', '.').'/klinik/bulan' : 'Odontogram opsional belum tersedia' }}</li><li>1 dokter</li><li>Hingga 3 staf</li><li>Kunjungan tanpa batas</li><li>Dashboard manajemen</li></ul></article>
            <article class="co-price-card" data-co-reveal="scale"><div class="co-plan-label">UNTUK KLINIK BERKEMBANG</div><h3>Team</h3><p class="co-plan-description">Kapasitas untuk tim dan layanan yang terus bertambah.</p><div class="co-plan-price co-price-dynamic">{{ isset($monthlyPrices['team']) ? 'Rp '.number_format($monthlyPrices['team'], 0, ',', '.') : 'Harga belum tersedia' }}</div><p class="co-plan-price-note">{{ isset($monthlyPrices['team']) ? 'Untuk 1 bulan' : 'Harga bulanan belum tersedia' }}</p><a class="co-btn co-btn-price-outline" href="{{ route('register.clinic', ['plan' => 'team']) }}">Pilih Team <span aria-hidden="true">→</span></a><div class="co-price-divider"></div><p class="co-includes">UNTUK SELURUH TIM</p><ul><li>RME General termasuk</li><li>{{ $addonMonthlyPrice ? 'Odontogram opsional +Rp '.number_format($addonMonthlyPrice, 0, ',', '.').'/klinik/bulan' : 'Odontogram opsional belum tersedia' }}</li><li>Dokter tanpa batas</li><li>Staf tanpa batas</li><li>Kunjungan tanpa batas</li><li>Dashboard manajemen</li></ul></article>
        </div></div></section>

        <section class="co-section co-faq" id="faq" aria-labelledby="faq-title"><div class="co-container co-faq-layout"><div data-co-reveal="left"><h2 id="faq-title">Pertanyaan sebelum memulai.</h2><p>Informasi penting untuk menyiapkan akun dan operasional ClinicOS.</p></div><div class="co-faq-items" data-co-reveal-group><details data-co-reveal="right"><summary>Apakah ada paket gratis?<span aria-hidden="true">+</span></summary><p>Ada. Paket Free mencakup 1 dokter, 1 staf, dan hingga 50 kunjungan per bulan.</p></details><details data-co-reveal="right"><summary>Apakah paket dapat diubah ketika klinik berkembang?<span aria-hidden="true">+</span></summary><p>ClinicOS menyediakan paket Individual dan Team untuk kebutuhan pengguna dan kunjungan yang lebih besar. Pilih paket saat proses pendaftaran.</p></details><details data-co-reveal="right"><summary>Apakah akses staf dan dokter dibedakan?<span aria-hidden="true">+</span></summary><p>Ya. Akses dibatasi berdasarkan peran dan konteks klinik pengguna.</p></details><details data-co-reveal="right"><summary>Bagaimana cara mulai menggunakan ClinicOS?<span aria-hidden="true">+</span></summary><p>Daftarkan klinik, verifikasi akun, lalu ikuti onboarding untuk memilih paket dan menyiapkan operasional.</p></details></div></div></section>

        <section class="co-container co-final-wrap"><div class="co-final-cta" data-co-reveal="scale"><div class="co-final-orbit" aria-hidden="true"></div><div><h2>Mulai operasional klinik yang lebih tertata.</h2><p>Daftarkan klinik, pilih paket, lalu siapkan alur kerja untuk tim Anda.</p></div><a class="co-btn co-btn-white co-btn-large" href="{{ route('register.clinic') }}">Daftarkan klinik <span aria-hidden="true">→</span></a></div></section>
    </main>

    
    <footer class="co-footer"><div class="co-container co-footer-inner"> <a class="co-brand co-footer-brand" href="{{ route('welcome') }}"> <picture><source type="image/webp" srcset="{{ asset('assets/logo/clinic-symbol-48.webp') }} 48w, {{ asset('assets/logo/clinic-symbol-96.webp') }} 96w" sizes="42px"><img src="{{ asset('assets/logo/clinic-symbol-96.png') }}" alt="" aria-hidden="true" width="42" height="42" class="co-footer-logo" loading="lazy" decoding="async"></picture> <span>Clinic<span class="co-brand-highlight">OS</span> </span> </a> <span class="co-footer-copyright"> © {{ date('Y') }} ClinicOS. Dibuat untuk operasional klinik.</span> <nav aria-label="Navigasi footer"><a href="#cara-kerja">Alur kerja</a><a href="#keamanan">Keamanan</a><a href="#harga">Harga</a><a href="#faq">FAQ</a><a href="{{ route('admin.login') }}">Masuk pengelola</a> </nav></div></footer>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const toggle = document.querySelector('[data-co-menu-button]');
            const menu = document.getElementById('co-mobile-menu');
            if (!toggle || !menu) return;
            function setOpen(open, restoreFocus = false) {
                const focusWasInMenu = menu.contains(document.activeElement);
                menu.hidden = !open;
                toggle.setAttribute('aria-expanded', String(open));
                toggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
                if (!open && restoreFocus && focusWasInMenu) toggle.focus();
            }
            toggle.addEventListener('click', function () { setOpen(menu.hidden); });
            menu.querySelectorAll('a').forEach(function (link) {
                link.addEventListener('click', function () { setOpen(false); });
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !menu.hidden) setOpen(false, true);
            });
            document.addEventListener('click', function (event) {
                if (!menu.hidden && !menu.contains(event.target) && !toggle.contains(event.target)) setOpen(false);
            });
            window.addEventListener('resize', function () {
                if (window.innerWidth >= 960) setOpen(false);
            });
        });

        document.addEventListener('DOMContentLoaded', function () {
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

            document.querySelectorAll('.co-faq-items details').forEach(function (item) {
                const summary = item.querySelector('summary');
                const answer = item.querySelector('p');

                if (!summary || !answer || typeof item.animate !== 'function') return;

                summary.addEventListener('click', function (event) {
                    if (reducedMotion.matches) return;

                    event.preventDefault();
                    if (item.dataset.animating === 'true') return;

                    const opening = !item.open;
                    const startHeight = item.offsetHeight;
                    item.dataset.animating = 'true';
                    item.classList.toggle('is-closing', !opening);

                    if (opening) item.open = true;

                    const borderHeight = Number.parseFloat(window.getComputedStyle(item).borderBottomWidth) || 0;
                    const endHeight = opening ? item.offsetHeight : summary.offsetHeight + borderHeight;
                    item.style.overflow = 'hidden';

                    const containerAnimation = item.animate(
                        { height: [`${startHeight}px`, `${endHeight}px`] },
                        { duration: 320, easing: 'cubic-bezier(.2, .8, .2, 1)' }
                    );

                    const answerAnimation = answer.animate(
                        opening
                            ? [
                                { opacity: 0, transform: 'scaleY(.92)', clipPath: 'inset(0 0 100% 0)' },
                                { opacity: 1, transform: 'scaleY(1)', clipPath: 'inset(0)' },
                            ]
                            : [
                                { opacity: 1, transform: 'scaleY(1)', clipPath: 'inset(0)' },
                                { opacity: 0, transform: 'scaleY(.96)', clipPath: 'inset(0 0 100% 0)' },
                            ],
                        { duration: opening ? 280 : 200, easing: 'ease-out', fill: 'both' }
                    );

                    containerAnimation.addEventListener('finish', function () {
                        if (!opening) item.open = false;
                        answerAnimation.cancel();
                        item.classList.remove('is-closing');
                        item.style.overflow = '';
                        delete item.dataset.animating;
                    });
                });
            });
        });

        document.addEventListener('DOMContentLoaded', function () {
            const elements = Array.from(document.querySelectorAll('[data-co-reveal]'));
            const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

            if (elements.length === 0 || reducedMotion.matches || !('IntersectionObserver' in window)) return;

            document.documentElement.classList.add('co-reveal-ready');

            const observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;

                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                });
            }, {
                threshold: 0.12,
                rootMargin: '0px 0px -8% 0px',
            });

            elements.forEach(function (element) {
                observer.observe(element);
            });
        });
    </script>
</body>
</html>
