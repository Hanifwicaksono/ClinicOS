<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Akses ditolak — {{ config('app.name', 'ClinicOS') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&family=plus-jakarta-sans:600,700,800" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased">
        <main class="relative flex min-h-screen items-center overflow-hidden bg-clinic-background px-5 py-12 sm:px-8">
            <div class="absolute -left-28 -top-28 h-80 w-80 rounded-full bg-clinic-100/70 blur-3xl"></div>
            <div class="absolute -bottom-32 -right-20 h-96 w-96 rounded-full bg-[#FCE7D2]/70 blur-3xl"></div>

            <div class="relative mx-auto w-full max-w-2xl text-center">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3">
                    <x-application-logo class="h-11 w-11" />
                    <span class="font-display text-2xl font-extrabold text-clinic-950">Clinic<span class="text-clinic-500">OS</span></span>
                </a>

                <p class="mt-10 text-sm font-bold uppercase tracking-[0.2em] text-clinic-600">Kode status: 403</p>
                <h1 class="mt-4 font-display text-4xl font-extrabold leading-tight text-clinic-950 sm:text-5xl">Akses ke halaman ini ditolak.</h1>
                <p class="mx-auto mt-5 max-w-xl text-base leading-7 text-slate-600">Akun Anda tidak memiliki izin untuk membuka halaman atau melakukan tindakan ini. Hubungi admin klinik jika Anda memerlukan akses.</p>

                <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                    <a href="{{ auth()->check() ? url('/dashboard') : url('/') }}" class="clinic-button-primary px-6">
                        {{ auth()->check() ? 'Kembali ke dashboard' : 'Kembali ke beranda' }}
                    </a>
                    <button type="button" onclick="history.back()" class="clinic-button-secondary px-6">Kembali satu langkah</button>
                </div>
            </div>
        </main>
    </body>
</html>
