{{-- Presentational only: `balance` is PatientBillingService::balances(); status meanings are documented in Development-Plan.md §H.2. --}}
@props(['balance', 'pendingVerificationMinor' => 0, 'compact' => false, 'forPatient' => false])
@php
    $status = (string) ($balance['status'] ?? '');
    [$title, $tone, $icon] = match ($status) {
        'DRAFT' => ['Tagihan belum final', 'border-slate-200 bg-slate-50 text-slate-800', '…'],
        'NO_PAYMENT_DUE' => ['Tanpa tagihan', 'border-slate-200 bg-slate-50 text-slate-800', '✓'],
        'UNPAID' => ['Belum dibayar', 'border-red-200 bg-red-50 text-red-900', '!'],
        'PARTIALLY_PAID' => ['Dibayar sebagian', 'border-amber-200 bg-amber-50 text-amber-900', '◐'],
        'PAID' => ['Lunas', 'border-clinic-200 bg-clinic-50 text-clinic-900', '✓'],
        'SETTLED' => ['Selesai dengan penghapusan piutang', 'border-sky-200 bg-sky-50 text-sky-900', '≡'],
        default => ['Status belum dikenali', 'border-slate-300 bg-white text-slate-800', '?'],
    };
    $refundStatus = (string) ($balance['refund_status'] ?? 'NONE');
@endphp
<section data-payment-status data-status="{{ $status }}" {{ $attributes->class(['rounded-2xl border p-4', $tone]) }}>
    <div class="flex items-start gap-3">
        <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-full bg-white/80 text-lg font-extrabold">{{ $icon }}</span>
        <div class="min-w-0">
            <p class="font-extrabold">{{ $title }}</p>
            @if($compact)
                @if((int) ($balance['due_minor'] ?? 0) > 0)<p class="text-sm">Sisa <x-billing.money class="font-semibold tabular-nums" :minor="$balance['due_minor']" /></p>@endif
            @else
                <p class="mt-1 text-sm leading-6">
                    @switch($status)
                        @case('DRAFT') Menunggu validasi layanan oleh dokter. Pembayaran belum bisa dicatat sebagai pelunasan. @break
                        @case('NO_PAYMENT_DUE') Layanan ini tidak memerlukan pembayaran. @break
                        @case('UNPAID') Sisa kewajiban <x-billing.money class="font-semibold" :minor="$balance['due_minor']" />. @break
                        @case('PARTIALLY_PAID') Terbayar <x-billing.money class="font-semibold" :minor="$balance['paid_minor']" /> dari <x-billing.money class="font-semibold" :minor="$balance['billed_minor']" />; sisa <x-billing.money class="font-semibold" :minor="$balance['due_minor']" />. @break
                        @case('PAID') Seluruh tagihan sudah dibayar dan dananya terverifikasi. @break
                        @case('SETTLED') Sebagian tagihan dihapus (write-off <x-billing.money class="font-semibold" :minor="$balance['writeoff_minor']" />). Ini bukan pelunasan tunai. @break
                        @default Hubungi admin klinik. Jangan anggap tagihan ini lunas.
                    @endswitch
                </p>
            @endif
        </div>
    </div>
    @unless($compact)
        @if((int) $pendingVerificationMinor > 0)
            <p data-pending-verification class="mt-3 rounded-xl bg-white/80 p-3 text-sm"><x-billing.money class="font-semibold" :minor="$pendingVerificationMinor" /> menunggu verifikasi dana dan belum dihitung sebagai pembayaran.</p>
        @endif
        @if($refundStatus !== 'NONE')
            <p data-refund-status="{{ $refundStatus }}" class="mt-3 rounded-xl bg-white/80 p-3 text-sm">
                @switch($refundStatus)
                    @case('REFUND_DUE') Ada kelebihan dana <x-billing.money class="font-semibold" :minor="max((int) $balance['excess_minor'], (int) $balance['unallocated_minor'])" /> yang perlu dikembalikan atau dialokasikan. @break
                    @case('PENDING') Pengembalian dana disetujui, menunggu diserahkan. @break
                    @case('COMPLETED') Dana sudah dikembalikan. @break
                    @default Status pengembalian dana belum dikenali.
                @endswitch
            </p>
        @endif
        <dl class="mt-4 grid gap-3 text-slate-800 sm:grid-cols-2">
            @foreach(array_filter([
                'due_minor' => 'Sisa kewajiban',
                'paid_minor' => 'Terbayar (terverifikasi)',
                'writeoff_minor' => (int) $balance['writeoff_minor'] !== 0 ? 'Write-off (bukan kas)' : null,
                'excess_minor' => ! $forPatient && (int) $balance['excess_minor'] !== 0 ? 'Kelebihan alokasi' : null,
                'unallocated_minor' => ! $forPatient && (int) $balance['unallocated_minor'] !== 0 ? 'Dana belum dialokasikan' : null,
            ]) as $key => $label)
                <div class="rounded-xl bg-white/80 p-3"><dt class="text-xs font-semibold text-slate-500">{{ $label }}</dt><dd class="mt-1 text-lg font-bold tabular-nums"><x-billing.money :minor="$balance[$key]" /></dd></div>
            @endforeach
        </dl>
    @endunless
</section>
