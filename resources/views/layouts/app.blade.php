<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            $pageTitle = $title ?? (isset($header) && preg_match('/<h1[^>]*>(.*?)<\/h1>/s', (string) $header, $heading)
                ? html_entity_decode(trim(strip_tags($heading[1])), ENT_QUOTES)
                : null);
        @endphp
        <title>{{ filled($pageTitle) ? $pageTitle.' · ' : '' }}{{ config('app.name', 'ClinicOS') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&family=plus-jakarta-sans:600,700,800&display=swap" rel="stylesheet" />

        @if (config('edge.enabled'))
            <link rel="manifest" href="/manifest-edge.webmanifest">
            <link rel="apple-touch-icon" href="/assets/logo/ClinicOS%20green%20ribbon%20C%20symbol.png">
            <meta name="apple-mobile-web-app-title" content="ClinicOS">
        @endif
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <x-skip-link />
        @php
            $validationMessages = session('errors')?->all() ?? $errors->all();
            $isClinicalWorkspace = $attributes->has('clinical-workspace');
        @endphp
        <div class="min-h-screen">
            <livewire:layout.navigation />

            <div class="lg:pl-72">
                <x-edge.branch-pc-notice />
                <x-edge.home-screen-tip />
                @if (isset($header))
                    <header @class(['top-16 z-20 border-b border-slate-200 bg-white/95 backdrop-blur-sm lg:top-0', 'sticky' => $isClinicalWorkspace, 'sm:sticky' => ! $isClinicalWorkspace])>
                        <div @class(['mx-auto flex min-h-16 items-center px-4 sm:min-h-20 sm:px-6', 'py-3 sm:py-2' => ! $isClinicalWorkspace, 'max-w-[1680px] lg:px-6' => $isClinicalWorkspace, 'max-w-[1440px] lg:px-10' => ! $isClinicalWorkspace])>
                            {{ $header }}
                        </div>
                    </header>
                @endif

                <main id="main-content" tabindex="-1" @if($isClinicalWorkspace) data-clinical-workspace @endif @class(['scroll-mt-24 mx-auto min-w-0 [overflow-wrap:anywhere] px-4 py-5 sm:px-6 sm:py-7', 'max-w-[1680px] lg:px-6 lg:py-6' => $isClinicalWorkspace, 'max-w-[1440px] lg:px-10 lg:py-10' => ! $isClinicalWorkspace])>
                    @php
                        $subscriptionOverview = auth()->check()
                            ? app(\App\Services\SubscriptionService::class)->overviewFor(auth()->user())
                            : null;
                    @endphp

                    @if ($subscriptionOverview !== null)
                        @php
                            $subscriptionMessage = match ($subscriptionOverview['status']) {
                                \App\SubscriptionStatus::Trialing => "Trial {$subscriptionOverview['plan_name']} aktif, tersisa {$subscriptionOverview['remaining_days']} hari.",
                                \App\SubscriptionStatus::Free => $subscriptionOverview['seat_overage']
                                    ? (auth()->user()->isClinicOwner()
                                        ? 'Paket Free aktif. Nonaktifkan akun tambahan sebelum melanjutkan operasional.'
                                        : 'Paket Free melewati batas akun. Hubungi pemilik klinik.')
                                    : 'Paket Free aktif.',
                                \App\SubscriptionStatus::Expired => 'Subscription berakhir. Data tetap dapat dibaca, tetapi operasional klinik sedang hanya-baca.',
                                \App\SubscriptionStatus::Suspended => 'Akses operasional klinik sedang hanya-baca.',
                                default => $subscriptionOverview['pending_payment'] ? 'Pembayaran sedang menunggu konfirmasi DOKU.' : null,
                            };

                            if ($subscriptionOverview['pending_payment']) {
                                $subscriptionMessage = 'Pembayaran sedang menunggu konfirmasi DOKU.';
                            }

                            $subscriptionActionIsPlans = ! $subscriptionOverview['pending_payment']
                                && in_array($subscriptionOverview['status'], [
                                    \App\SubscriptionStatus::Trialing,
                                    \App\SubscriptionStatus::Free,
                                    \App\SubscriptionStatus::Expired,
                                ], true);
                        @endphp

                        @if ($subscriptionMessage !== null)
                            <div class="mb-6 flex items-center justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm font-semibold text-amber-900" role="status">
                                <span>{{ $subscriptionMessage }}</span>
                                @if (auth()->user()->isClinicOwner())
                                    <a href="{{ $subscriptionActionIsPlans ? route('onboarding.plans.index') : route('subscription.payments.index') }}" class="clinic-text-link min-w-11 shrink-0 font-extrabold text-amber-950 underline underline-offset-4" wire:navigate>
                                        {{ $subscriptionOverview['status'] === \App\SubscriptionStatus::Expired ? 'Perpanjang' : ($subscriptionActionIsPlans ? 'Lihat paket' : 'Kelola') }}
                                    </a>
                                @endif
                            </div>
                        @endif
                    @endif

                    @if (session('status'))
                        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-clinic-200 bg-clinic-50 px-5 py-4 text-sm font-medium text-clinic-700" role="status">
                            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.7-9.7a1 1 0 0 0-1.4-1.4L9 10.2 7.7 8.9a1 1 0 0 0-1.4 1.4l2 2a1 1 0 0 0 1.4 0l4-4Z" clip-rule="evenodd"/></svg>
                            {{ session('status') }}
                        </div>
                    @endif

                    <x-validation-errors :messages="$validationMessages" />
                    <div data-realtime-access-feedback hidden class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950" role="status" aria-live="polite">
                        <p data-realtime-access-message></p>
                        <button type="button" data-realtime-access-retry class="mt-2 min-h-11 font-bold underline">Periksa akses realtime lagi</button>
                    </div>
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>
