<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Preview Kuitansi - ClinicOS</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&family=plus-jakarta-sans:600,700,800" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-clinic-background px-4 py-8 font-sans text-clinic-text sm:px-8 sm:py-12 print:bg-white print:p-0">
        <main class="mx-auto max-w-xl space-y-6">
            <header class="print:hidden">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-clinic-600">Component preview - mock data</p>
                <h1 class="mt-2 text-3xl font-extrabold text-clinic-950">Kuitansi pasien</h1>
                <button type="button" class="clinic-button-secondary mt-4" onclick="window.print()">Cetak / simpan PDF</button>
            </header>

            <x-billing.receipt
                :clinic="['name' => 'Klinik Sehat Sentosa', 'address' => 'Jl. Kemang Raya No. 10, Jakarta Selatan', 'phone' => '021-555-0101']"
                number="RCPT-2026-000123"
                bill-number="BILL-2026-000456"
                patient="Budi Santoso"
                :amount-minor="350_000_50"
                method="QRIS"
                occurred-at="2026-11-26T03:15:00Z"
                timezone="Asia/Jakarta"
            />
        </main>
    </body>
</html>
