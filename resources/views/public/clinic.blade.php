<x-public-layout :title="$clinic->name.' — ClinicOS'">
    @php($isPatientAccount = auth()->check() && auth()->user()->account_type === \App\UserAccountType::Patient && auth()->user()->hasRole('Patient'))
    {{--
        Tampilan profil klinik / public clinic.
        Data dan route tetap berasal dari controller ClinicOS.
        Stylesheet terpisah agar desain halaman ini tidak memengaruhi area admin/dokter.
    --}}
    <link rel="stylesheet" href="{{ asset('css/clinicos-clinic.css') }}">

    <div class="co-clinic-page" id="konten-utama">
        <section class="co-clinic-hero" aria-labelledby="clinic-heading">
            {{-- Aset ini mengikuti file yang tercatat pada audit: public/assets/logo/clinic-bg.png --}}
            <div class="co-clinic-hero-photo" aria-hidden="true"
                style="background-image: url('{{ asset('assets/logo/clinic-bg.png') }}')"></div>
            <div class="co-clinic-hero-overlay" aria-hidden="true"></div>
            <div class="co-clinic-hero-glow" aria-hidden="true"></div>

            <div class="co-clinic-container co-clinic-hero-inner">
                <div class="co-clinic-hero-copy">
                    <a class="co-clinic-back" href="{{ route('welcome') }}">
                        ClinicOS <span aria-hidden="true">/</span> Profil klinik
                    </a>

                    <div class="co-clinic-identity">
                        <span class="co-clinic-logo">
                            @if ($clinic->logo_path)
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($clinic->logo_path) }}" alt="Logo {{ $clinic->name }}">
                            @else
                                <span aria-hidden="true">{{ str($clinic->name)->substr(0, 1)->upper() }}</span>
                            @endif
                        </span>
                        <span class="co-clinic-eyebrow"><span class="co-clinic-live-dot" aria-hidden="true"></span> PROFIL KLINIK</span>
                    </div>

                    <h1 id="clinic-heading" title="{{ $clinic->name }}">{{ $clinic->name }}</h1>
                    <p class="co-clinic-hero-description">{{ $clinic->description ?: 'Pelayanan kesehatan dengan pendaftaran yang mudah dan jadwal yang transparan.' }}</p>

                    @if ($clinic->address || $clinic->phone)
                        <div class="co-clinic-contact" aria-label="Informasi kontak klinik">
                            @if ($clinic->address)
                                <span class="co-clinic-contact-item">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                                    <span class="co-clinic-address-summary">{{ $clinic->address }}</span>
                                </span>
                            @endif
                            @if ($clinic->phone)
                                <span class="co-clinic-contact-item">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M7.4 3h3l1 4-2 2a15 15 0 0 0 5.6 5.6l2-2 4 1v3a3 3 0 0 1-3.3 3A17.5 17.5 0 0 1 4.5 6.3 3 3 0 0 1 7.4 3Z"/></svg>
                                    {{ $clinic->phone }}
                                </span>
                            @endif
                        </div>
                        @if(mb_strlen($clinic->address ?? '') > 100)
                            <details class="co-clinic-address-details"><summary>Lihat alamat lengkap</summary><p>{{ $clinic->address }}</p></details>
                        @endif
                    @endif

                    <div class="co-clinic-hero-actions">
                        @if ($isPatientAccount)
                            <a href="{{ route('public.booking.create', $clinic) }}" class="co-clinic-button co-clinic-button-mint">
                                Buat booking
                            </a>
                            <a href="{{ route('patient.dashboard') }}" class="co-clinic-button co-clinic-button-glass">Dashboard pasien</a>
                        @elseif (auth()->guest())
                            <a href="{{ route('public.booking.create', $clinic) }}" class="co-clinic-button co-clinic-button-mint">
                                Masuk untuk booking
                            </a>
                        @endif
                        <a href="{{ route('public.queue.index', $clinic) }}" class="co-clinic-button co-clinic-button-glass">
                            Lihat antrean
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M8 5h11v14H8zM5 8h3M5 12h3M5 16h3M11 10h5M11 14h5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </a>
                    </div>
                </div>

                <aside class="co-clinic-overview" aria-label="Ringkasan informasi klinik">
                    <div class="co-clinic-overview-heading">
                        <span class="co-clinic-overview-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 20V7l8-4 8 4v13M4 20h16M9 20v-7h6v7M8 9h1m6 0h1" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </span>
                        <div><span class="co-clinic-mini-label">LAYANAN KLINIK</span><strong>Siap bantu kunjungan Anda</strong></div>
                    </div>
                    <div class="co-clinic-stats">
                        <div class="co-clinic-stat">
                            <span class="co-clinic-stat-icon co-clinic-stat-icon-green" aria-hidden="true">✚</span>
                            <strong>{{ $clinic->services->count() }}</strong>
                            <span>Layanan aktif</span>
                        </div>
                        <div class="co-clinic-stat">
                            <span class="co-clinic-stat-icon co-clinic-stat-icon-cream" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="8" r="3.2"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0" stroke-linecap="round"/></svg>
                            </span>
                            <strong>{{ $clinic->doctors->count() }}</strong>
                            <span>Dokter praktik</span>
                        </div>
                    </div>
                    <div class="co-clinic-steps">
                        <div class="co-clinic-steps-header"><span>ALUR KUNJUNGAN</span><span class="co-clinic-step-badge">3 langkah</span></div>
                        <div class="co-clinic-step"><span class="co-clinic-step-number">01</span><div><strong>Pilih layanan</strong><small>Lihat biaya dan durasi layanan</small></div></div>
                        <div class="co-clinic-step"><span class="co-clinic-step-number">02</span><div><strong>Atur jadwal</strong><small>Sesuaikan dengan sesi dokter</small></div></div>
                        <div class="co-clinic-step"><span class="co-clinic-step-number">03</span><div><strong>Pantau antrean</strong><small>Ikuti informasi antrean klinik</small></div></div>
                    </div>
                    <div class="co-clinic-overview-foot"><span class="co-clinic-overview-foot-dot" aria-hidden="true"></span> Informasi layanan terhubung ke ClinicOS</div>
                </aside>
            </div>
        </section>

        <div class="co-clinic-benefits" aria-label="Akses cepat">
            <div class="co-clinic-container co-clinic-benefit-inner">
                <a href="#layanan"><span class="co-clinic-benefit-symbol" aria-hidden="true">✚</span><span>Jelajahi layanan klinik</span></a>
                <a href="#dokter"><span class="co-clinic-benefit-symbol" aria-hidden="true">◷</span><span>Cek jadwal praktik</span></a>
                <a href="{{ route('public.queue.index', $clinic) }}"><span class="co-clinic-benefit-symbol" aria-hidden="true">☷</span><span>Informasi antrean</span></a>
            </div>
        </div>

        <section class="co-clinic-section co-clinic-services" id="layanan" aria-labelledby="services-heading">
            <div class="co-clinic-container">
                <div class="co-clinic-section-heading">
                    <div>
                        <span class="co-clinic-section-kicker">LAYANAN TERSEDIA</span>
                        <h2 id="services-heading">Perawatan yang Anda butuhkan,<br><span>semua ada di sini.</span></h2>
                    </div>
                    <p></p>
                </div>

                <div class="co-clinic-service-grid">
                    @forelse ($clinic->services as $service)
                        <article class="co-clinic-service-card">
                            <div class="co-clinic-service-top">
                                <span class="co-clinic-service-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3v18M3 12h18" stroke-linecap="round"/></svg>
                                </span>
                                <span class="co-clinic-service-index">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }} / LAYANAN</span>
                            </div>
                            <h3 title="{{ $service->name }}">{{ $service->name }}</h3>
                            <p>{{ $service->description ?: 'Informasi lengkap layanan dapat dilihat saat proses booking.' }}</p>
                            <div class="co-clinic-service-footer">
                                <div><small>BIAYA LAYANAN</small><strong>Rp {{ number_format((float) $service->price, 0, ',', '.') }}</strong></div>
                                <span class="co-clinic-duration">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2" stroke-linecap="round"/></svg>
                                    {{ $service->duration_minutes }} menit
                                </span>
                            </div>
                            @if ($isPatientAccount || auth()->guest())
                                <a class="co-clinic-service-link" href="{{ route('public.booking.create', $clinic) }}" aria-label="{{ $isPatientAccount ? 'Buat booking' : 'Masuk untuk booking' }} untuk {{ $service->name }}">
                                    {{ $isPatientAccount ? 'Buat booking' : 'Masuk untuk booking' }}
                                </a>
                            @endif
                        </article>
                    @empty
                        <div class="co-clinic-empty"><span aria-hidden="true">✚</span><h3>Layanan belum tersedia</h3><p>Belum ada layanan aktif yang ditampilkan oleh klinik.</p></div>
                    @endforelse
                </div>
            </div>
        </section>

        @if ($clinic->branches->count() > 1)
            <section class="co-clinic-section co-clinic-services" id="cabang" aria-labelledby="branches-heading">
                <div class="co-clinic-container">
                    <div class="co-clinic-section-heading">
                        <div>
                            <span class="co-clinic-section-kicker">CABANG KLINIK</span>
                            <h2 id="branches-heading">Pilih lokasi<br><span>yang paling dekat.</span></h2>
                        </div>
                        <p></p>
                    </div>

                    <div class="co-clinic-service-grid">
                        @foreach ($clinic->branches as $branch)
                            @php([$opening, $closing] = $branch->hours($clinic->settings))
                            <article class="co-clinic-service-card">
                                <div class="co-clinic-service-top">
                                    <span class="co-clinic-service-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s-7-5.5-7-11a7 7 0 0 1 14 0c0 5.5-7 11-7 11Zm0-8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/></svg>
                                    </span>
                                    @if ($opening)<span class="co-clinic-service-index">BUKA {{ $opening }} – {{ $closing }}</span>@endif
                                </div>
                                <h3 title="{{ $branch->name }}">{{ $branch->name }}</h3>
                                <p>{{ $branch->address ?: 'Alamat cabang belum diisi.' }}@if ($branch->phone)<br>Telp. {{ $branch->phone }}@endif</p>
                                <div class="co-clinic-schedule-list">
                                    @forelse ($schedulesByBranch->get($branch->id, collect()) as $row)
                                        <div class="co-clinic-schedule">
                                            <span>{{ $row['schedule']->day_name }} · {{ $row['doctor']->user?->name ?? 'Dokter' }}</span>
                                            <strong>{{ substr($row['schedule']->start_time, 0, 5) }} – {{ substr($row['schedule']->end_time, 0, 5) }}</strong>
                                        </div>
                                    @empty
                                        <p class="co-clinic-schedule-empty">Jadwal praktik di cabang ini belum tersedia.</p>
                                    @endforelse
                                </div>
                                @if ($isPatientAccount || auth()->guest())
                                    <a class="co-clinic-service-link" href="{{ route('public.booking.create', ['clinic' => $clinic, 'cabang' => $branch->slug]) }}" aria-label="{{ $isPatientAccount ? 'Booking di' : 'Masuk untuk booking di' }} {{ $branch->name }}">
                                        {{ $isPatientAccount ? 'Booking di cabang ini' : 'Masuk untuk booking' }} <span aria-hidden="true">↗</span>
                                    </a>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section class="co-clinic-section co-clinic-doctors" id="dokter" aria-labelledby="doctors-heading">
            <div class="co-clinic-container">
                <div class="co-clinic-section-heading">
                    <div>
                        <span class="co-clinic-section-kicker">DOKTER & JADWAL</span>
                        <h2 id="doctors-heading">Kenali dokter dan<br><span>waktu praktiknya.</span></h2>
                    </div>
                    <p></p>
                </div>

                <div class="co-clinic-doctor-grid">
                    @forelse ($clinic->doctors as $doctor)
                        <article class="co-clinic-doctor-card">
                            <div class="co-clinic-doctor-top">
                                <div class="co-clinic-doctor-avatar" aria-hidden="true">{{ str($doctor->user?->name ?? 'Dokter')->substr(0, 1)->upper() }}</div>
                                <div class="co-clinic-doctor-details">
                                    <h3 title="{{ $doctor->user?->name ?? 'Dokter' }}">{{ $doctor->user?->name ?? 'Dokter' }}</h3>
                                    <p>{{ $doctor->specialization ?: 'Dokter' }}</p>
                                </div>
                                <span class="co-clinic-doctor-tag">DOKTER</span>
                            </div>
                            <div class="co-clinic-schedules">
                                <div class="co-clinic-schedules-title"><span>JADWAL PRAKTIK</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/></svg></div>
                                <div class="co-clinic-schedule-list">
                                    @forelse ($doctor->schedules as $schedule)
                                        <div class="co-clinic-schedule">
                                            <span>{{ $schedule->day_name }}@if ($clinic->branches->count() > 1) · {{ $clinic->branches->firstWhere('id', $schedule->clinic_branch_id)?->name }}@endif</span>
                                            <strong>{{ substr($schedule->start_time, 0, 5) }} – {{ substr($schedule->end_time, 0, 5) }}</strong>
                                        </div>
                                    @empty
                                        <p class="co-clinic-schedule-empty">Jadwal praktik belum tersedia.</p>
                                    @endforelse
                                </div>
                            </div>
                            @if ($isPatientAccount || auth()->guest())
                                <a href="{{ route('public.booking.create', $clinic) }}" class="co-clinic-doctor-link">
                                    {{ $isPatientAccount ? 'Lanjut ke booking' : 'Masuk untuk booking' }}
                                </a>
                            @endif
                        </article>
                    @empty
                        <div class="co-clinic-empty"><span aria-hidden="true">◷</span><h3>Jadwal dokter belum tersedia</h3><p>Silakan cek kembali informasi praktik di lain waktu.</p></div>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="co-clinic-container co-clinic-last-wrap" id="booking" aria-labelledby="booking-heading">
            <div class="co-clinic-last-cta">
                <div class="co-clinic-last-orbit" aria-hidden="true"></div>
                <div class="co-clinic-last-copy">
                    <span class="co-clinic-last-label">LANGKAH SELANJUTNYA</span>
                    <h2 id="booking-heading">Sudah tahu mau periksa kapan?</h2>
                    <p>Atur kunjungan di {{ $clinic->name }} lewat proses booking ClinicOS.</p>
                </div>
                @if ($isPatientAccount || auth()->guest())
                    <a href="{{ route('public.booking.create', $clinic) }}" class="co-clinic-button co-clinic-button-white">
                        {{ $isPatientAccount ? 'Buat booking' : 'Masuk untuk booking' }}
                    </a>
                @endif
            </div>
        </section>
    </div>
</x-public-layout>
