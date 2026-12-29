@props(['title' => 'ClinicOS'])
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ $title }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&family=plus-jakarta-sans:600,700,800&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
        @if (request()->routeIs('public.clinic.show'))
            @include('partials.ga4')
        @endif
    </head>
    <body class="min-h-screen min-w-0 [overflow-wrap:anywhere] bg-[#f7f8f5] font-sans antialiased">
        <x-skip-link />
        <header class="sticky top-0 z-40 bg-white/90 backdrop-blur-sm">
            <div class="mx-auto flex h-20 max-w-7xl items-center justify-between px-5 sm:px-8">
                <a href="{{ route('welcome') }}" class="flex min-h-11 items-center gap-3"><x-application-logo class="h-10 w-10" /><span class="font-display text-xl font-extrabold text-clinic-950">Clinic<span class="text-clinic-500">OS</span></span></a>
                @auth<x-clinic-button href="{{ route('dashboard') }}" variant="secondary">Dashboard</x-clinic-button>@else<a href="{{ route('login') }}" class="clinic-text-link text-sm font-bold text-slate-600 hover:text-clinic-600">Masuk</a>@endauth
            </div>
        </header>
        <main id="main-content" tabindex="-1" class="focus:outline-none">{{ $slot }}</main>
        <footer class="bg-white/80"><div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-5 py-8 text-sm text-slate-500 sm:px-8"><span>© {{ date('Y') }} ClinicOS</span><nav aria-label="Navigasi footer" class="flex flex-wrap gap-4"><a class="hover:text-clinic-700" href="https://docs.clinicos.my.id/pasien/booking-online/">Bantuan</a><a class="hover:text-clinic-700" href="https://docs.clinicos.my.id/legal/syarat-dan-ketentuan/">Syarat</a><a class="hover:text-clinic-700" href="https://docs.clinicos.my.id/legal/kebijakan-privasi/">Privasi</a></nav></div></footer>
        @livewireScripts
    </body>
</html>
