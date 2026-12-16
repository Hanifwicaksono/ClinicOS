{{-- Data shape follows the billing document snapshot used by patient-billing/print. --}}
@props(['clinic', 'number', 'billNumber', 'patient', 'amountMinor', 'method', 'occurredAt', 'timezone', 'kind' => 'PAYMENT_RECEIPT'])
<article data-receipt {{ $attributes->class(['mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 text-slate-800 print:max-w-none print:rounded-none print:border-0 print:p-0']) }}>
    <header class="border-b border-slate-200 pb-4">
        <h2 class="text-lg font-extrabold text-clinic-950">{{ $clinic['name'] }}</h2>
        <p class="mt-1 text-sm leading-6 text-slate-600">{{ $clinic['address'] }}<br>{{ $clinic['phone'] }}</p>
    </header>
    <p class="mt-4 text-xs font-bold uppercase tracking-wider text-clinic-600">{{ ['PAYMENT_RECEIPT' => 'Kuitansi pembayaran', 'DEPOSIT_RECEIPT' => 'Kuitansi deposit', 'REFUND_RECEIPT' => 'Bukti pengembalian dana'][$kind] ?? 'Kuitansi' }}</p>
    <dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
        <dt class="text-slate-500">Nomor</dt><dd class="break-words font-semibold">{{ $number }}</dd>
        <dt class="text-slate-500">Tagihan</dt><dd class="break-words">{{ $billNumber }}</dd>
        <dt class="text-slate-500">Pasien</dt><dd class="break-words">{{ $patient }}</dd>
        <dt class="text-slate-500">Metode</dt><dd>{{ $method }}</dd>
        <dt class="text-slate-500">Tanggal</dt><dd>{{ \Carbon\CarbonImmutable::parse($occurredAt)->setTimezone($timezone)->translatedFormat('d M Y H:i') }} ({{ $timezone }})</dd>
    </dl>
    <div class="mt-5 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1 rounded-xl bg-clinic-50 p-4 print:border print:border-slate-300 print:bg-white">
        <span class="text-sm font-semibold">{{ $kind === 'REFUND_RECEIPT' ? 'Uang dikembalikan' : 'Uang diterima' }}</span>
        <x-billing.money class="text-xl font-extrabold tabular-nums text-clinic-950" :minor="$amountMinor" />
    </div>
</article>
