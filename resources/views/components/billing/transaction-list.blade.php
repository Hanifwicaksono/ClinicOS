{{-- Each transaction is a PatientTransaction or an array with the same keys. Verify/fail forms post to the existing routes, so server-side authorization is unchanged. --}}
@props(['transactions', 'timezone', 'operate' => false])
@php
    $meanings = [
        'PENDING_VERIFICATION' => 'Belum dihitung sampai dana dicek',
        'VERIFIED' => 'Dihitung sebagai pembayaran',
        'FAILED' => 'Tidak dihitung',
    ];
    $methods = ['CASH' => 'Tunai', 'QRIS' => 'QRIS', 'TRANSFER' => 'Transfer'];
@endphp
<section data-transactions {{ $attributes->class(['clinic-card p-5']) }}>
    <h2 class="text-lg font-bold">Transaksi dan verifikasi dana</h2>
    @forelse($transactions as $transaction)
        <article data-transaction data-status="{{ $transaction['status'] }}" class="mt-4 space-y-3 border-t pt-4">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                <p class="font-bold">#{{ $transaction['id'] }} · {{ $transaction['kind'] === 'DEPOSIT' ? 'Uang muka' : 'Pembayaran' }} · {{ $methods[$transaction['method']] ?? $transaction['method'] }}</p>
                <x-billing.money class="font-bold tabular-nums" :minor="$transaction['amount_minor']" />
                <x-status-badge :status="$transaction['status']" />
            </div>
            <p class="text-sm text-slate-600">
                {{ $meanings[$transaction['status']] ?? 'Status transaksi belum dikenali; jangan dihitung sebagai pembayaran' }}.
                Dicatat {{ \Carbon\CarbonImmutable::parse($transaction['created_at'])->setTimezone($timezone)->translatedFormat('d M Y H:i') }}@if($transaction['verified_at']), diverifikasi {{ \Carbon\CarbonImmutable::parse($transaction['verified_at'])->setTimezone($timezone)->translatedFormat('d M Y H:i') }}@endif.
            </p>
            @if($operate && $transaction['status'] === 'FAILED')
                @if(filled($transaction['failure_reason']))<p class="rounded-xl bg-red-50 p-3 text-sm text-red-800">Alasan gagal: {{ $transaction['failure_reason'] }}</p>@endif
                <button type="button" class="clinic-button-secondary" data-billing-retry
                    x-data x-on:click="$dispatch('billing-retry', @js(['kind' => $transaction['kind'], 'method' => $transaction['method'], 'amount' => \App\Services\PatientBillingService::amount((int) $transaction['amount_minor'])]))">
                    Catat ulang penerimaan
                </button>
            @endif
            @if($operate && $transaction['status'] === 'PENDING_VERIFICATION')
                <form class="space-y-3" method="POST" action="{{ route('patient-billing.transaction', [$transaction['id'], 'verify']) }}" data-care-form>@csrf<x-billing.form-feedback /><label class="clinic-label">Referensi pemeriksaan dana (tanpa kredensial bank)<input class="clinic-input" name="verification_reference" required maxlength="1000"></label><label class="flex gap-2"><input type="checkbox" name="funds_received_confirmed" value="1" required>Dana benar-benar masuk ke kas/rekening klinik</label><x-billing.submit-button>Verifikasi dana diterima</x-billing.submit-button></form>
                <form class="space-y-3" method="POST" action="{{ route('patient-billing.transaction', [$transaction['id'], 'fail']) }}" data-care-form>@csrf<x-billing.form-feedback /><label class="clinic-label">Alasan verifikasi gagal<input class="clinic-input" name="reason" required maxlength="2000"></label><x-billing.submit-button variant="secondary">Tandai gagal verifikasi</x-billing.submit-button></form>
            @endif
        </article>
    @empty
        <p class="mt-3">Belum ada transaksi.</p>
    @endforelse
</section>
