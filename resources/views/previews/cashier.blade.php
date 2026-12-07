@php
    // Mock data only: shapes match PatientBillingService::balances(), clinical review lines, transactions and document snapshots.
    $balance = fn (array $overrides): array => $overrides + ['billed_minor' => 250_000_00, 'paid_minor' => 0, 'writeoff_minor' => 0, 'due_minor' => 250_000_00, 'excess_minor' => 0, 'unallocated_minor' => 0, 'refund_status' => 'NONE'];
    $statuses = [
        'DRAFT' => $balance(['status' => 'DRAFT', 'billed_minor' => 0, 'due_minor' => 0]),
        'NO_PAYMENT_DUE' => $balance(['status' => 'NO_PAYMENT_DUE', 'billed_minor' => 0, 'due_minor' => 0]),
        'UNPAID' => $balance(['status' => 'UNPAID']),
        'PARTIALLY_PAID' => $balance(['status' => 'PARTIALLY_PAID', 'paid_minor' => 100_000_00, 'due_minor' => 150_000_00]),
        'PAID' => $balance(['status' => 'PAID', 'paid_minor' => 250_000_00, 'due_minor' => 0]),
        'SETTLED' => $balance(['status' => 'SETTLED', 'paid_minor' => 200_000_00, 'writeoff_minor' => 50_000_00, 'due_minor' => 0]),
        'UNKNOWN' => $balance(['status' => 'ON_HOLD']),
    ];
    $refunds = [
        'REFUND_DUE' => $balance(['status' => 'PAID', 'paid_minor' => 250_000_00, 'due_minor' => 0, 'unallocated_minor' => 30_000_00, 'refund_status' => 'REFUND_DUE']),
        'PENDING' => $balance(['status' => 'PAID', 'paid_minor' => 250_000_00, 'due_minor' => 0, 'refund_status' => 'PENDING']),
        'COMPLETED' => $balance(['status' => 'PAID', 'paid_minor' => 250_000_00, 'due_minor' => 0, 'refund_status' => 'COMPLETED']),
    ];
    $lines = [
        ['service_name' => 'Konsultasi Umum', 'quantity' => 1, 'legal_unit_minor' => 150_000_00, 'provided_minor' => 150_000_00],
        ['service_name' => 'Perawatan Luka', 'quantity' => 2, 'legal_unit_minor' => 75_000_00, 'provided_minor' => 100_000_00],
    ];
    $transaction = fn (int $id, string $status, string $method, int $amount, array $extra = []): array => $extra + [
        'id' => $id, 'kind' => 'PAYMENT', 'method' => $method, 'amount_minor' => $amount, 'status' => $status,
        'created_at' => '2026-12-05T02:15:00Z', 'verified_at' => null, 'failure_reason' => null,
    ];
    $transactions = [
        $transaction(101, 'VERIFIED', 'CASH', 100_000_00, ['verified_at' => '2026-12-05T02:16:00Z']),
        $transaction(102, 'PENDING_VERIFICATION', 'TRANSFER', 75_000_00),
        $transaction(103, 'FAILED', 'QRIS', 75_000_00, ['failure_reason' => 'Dana QRIS tidak masuk ke rekening klinik']),
    ];
    $document = [
        'id' => 1, 'document_number' => 'FIN-1-00000001', 'kind' => 'PAYMENT_RECEIPT', 'status' => 'ISSUED',
        'snapshot' => [
            'clinic' => ['name' => 'Klinik Sehat Sentosa', 'address' => 'Jl. Ir. H. Juanda No. 88, Bandung', 'phone' => '022-555-0101'],
            'patient' => ['name' => 'Siti Aminah'], 'bill_number' => 'BILL-2026-000456', 'amount_minor' => 100_000_00,
            'method' => 'CASH', 'occurred_at' => '2026-12-05T02:16:00Z', 'timezone' => 'Asia/Jakarta',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Preview Kasir - ClinicOS</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&family=plus-jakarta-sans:600,700,800" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-clinic-background px-4 py-8 font-sans text-clinic-text sm:px-8 sm:py-12">
        <main class="mx-auto max-w-5xl space-y-10">
            <header>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-clinic-600">Component preview - mock data</p>
                <h1 class="mt-2 text-3xl font-extrabold text-clinic-950">Kasir, invoice, dan status pembayaran</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Semua data di halaman ini contoh. Tombol tidak mengirim apa pun ke server.</p>
            </header>

            <section class="space-y-4" aria-labelledby="invoice-title">
                <h2 id="invoice-title" class="text-xl font-extrabold text-clinic-950">Rincian layanan</h2>
                <div class="grid gap-4 lg:grid-cols-2">
                    <x-billing.invoice-items title="Beberapa layanan, satu disesuaikan dokter" :lines="$lines" :total-minor="250_000_00" />
                    <div class="space-y-4">
                        <x-billing.invoice-items title="Satu layanan" :lines="[$lines[0]]" :total-minor="150_000_00" />
                        <x-billing.invoice-items title="Belum divalidasi" :lines="[]" :total-minor="0" />
                    </div>
                </div>
            </section>

            <section class="space-y-4" aria-labelledby="status-title">
                <h2 id="status-title" class="text-xl font-extrabold text-clinic-950">Status pembayaran</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    @foreach($statuses as $label => $state)
                        <x-billing.payment-status-card :balance="$state" />
                    @endforeach
                    <x-billing.payment-status-card :balance="$statuses['UNPAID']" :pending-verification-minor="75_000_00" />
                </div>
                <h3 class="font-bold text-clinic-950">Pengembalian dana</h3>
                <div class="grid gap-4 md:grid-cols-3">
                    @foreach($refunds as $state)
                        <x-billing.payment-status-card :balance="$state" />
                    @endforeach
                </div>
                <h3 class="font-bold text-clinic-950">Versi ringkas untuk daftar tagihan</h3>
                <div class="flex flex-wrap gap-3">
                    @foreach(['UNPAID', 'PARTIALLY_PAID', 'PAID', 'SETTLED'] as $status)
                        <x-billing.payment-status-card class="py-2" compact :balance="$statuses[$status]" />
                    @endforeach
                </div>
            </section>

            <section class="space-y-4" aria-labelledby="transactions-title">
                <h2 id="transactions-title" class="text-xl font-extrabold text-clinic-950">Transaksi</h2>
                <p class="text-sm text-slate-600">Klik "Catat ulang penerimaan" untuk mengisi form pada state gagal di bawah.</p>
                <x-billing.transaction-list :transactions="$transactions" timezone="Asia/Jakarta" operate />
            </section>

            <section class="space-y-4" aria-labelledby="states-title">
                <h2 id="states-title" class="text-xl font-extrabold text-clinic-950">State form penerimaan</h2>
                <div class="grid gap-4 lg:grid-cols-3">
                    @foreach(['loading' => 'Sedang mengirim', 'failed' => 'Gagal', 'success' => 'Berhasil'] as $state => $title)
                        <article data-mock-state="{{ $state }}" class="clinic-card space-y-4 p-5">
                            <h3 class="font-bold text-clinic-950">{{ $title }}</h3>
                            @if($state === 'success')
                                <x-billing.form-feedback>Penerimaan Rp 100.000 dicatat dan bukti terbit.</x-billing.form-feedback>
                                <x-billing.receipt-preview :document="$document" operate />
                            @else
                                <form class="space-y-4" action="#" onsubmit="return false" @if($state === 'loading') aria-busy="true" @else data-billing-receive @endif>
                                    <input type="hidden" name="request_id" value="00000000-0000-4000-8000-000000000000">
                                    <x-billing.form-feedback :error="$state === 'failed' ? 'Nominal melebihi sisa kewajiban. Isian masih ada. Periksa lalu kirim lagi.' : null" />
                                    <label class="clinic-label">Jenis<select class="clinic-input" name="kind" @disabled($state === 'loading')><option value="PAYMENT">Pembayaran tagihan final</option></select></label>
                                    <label class="clinic-label">Nominal (Rp)<input class="clinic-input" name="amount" type="number" value="300000" @disabled($state === 'loading')></label>
                                    <label class="clinic-label">Metode<select class="clinic-input" name="method" @disabled($state === 'loading')><option value="CASH">Tunai</option><option value="QRIS">QRIS</option><option value="TRANSFER">Transfer</option></select></label>
                                    <div class="flex flex-wrap gap-3">
                                        <button type="submit" class="clinic-button-primary" @disabled($state === 'loading')>{{ $state === 'loading' ? 'Menyimpan…' : 'Catat transaksi manual' }}</button>
                                        <button type="submit" class="clinic-button-secondary" @disabled($state === 'loading')>Simpan sebagai uang muka</button>
                                    </div>
                                </form>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        </main>
        {{-- Alpine ships with Livewire, which only auto-injects on pages that render a Livewire component. --}}
        @livewireScripts
    </body>
</html>
