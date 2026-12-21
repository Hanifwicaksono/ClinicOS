{{-- Presentational only: lines follow PatientBillClinicalReview::lines (minor rupiah), rendered in the given order. --}}
@props(['lines', 'totalMinor', 'title' => 'Rincian layanan'])
@php
    $isAdjusted = fn (array $line): bool => (int) $line['provided_minor'] < (int) $line['legal_unit_minor'] * (int) $line['quantity'];
@endphp
<section data-invoice-items {{ $attributes->class(['clinic-card overflow-hidden']) }}>
    <h2 class="border-b border-slate-100 px-5 py-4 font-bold text-clinic-950">{{ $title }}</h2>
    @if(count($lines) === 0)
        <x-report.empty-state class="m-5" title="Belum ada layanan yang disahkan dokter" description="Rincian tampil setelah dokter memvalidasi layanan kunjungan ini." />
    @else
        <div class="hidden sm:block">
        {{-- Four short columns fit without the 52rem minimum width that clinic-table sets for wide tables. --}}
        <table class="clinic-table min-w-0 [&_td]:px-3 [&_th]:px-3">
            <thead><tr><th scope="col" class="w-2/5">Layanan</th><th scope="col" class="text-right">Jumlah</th><th scope="col" class="text-right">Tarif</th><th scope="col" class="text-right">Diberikan</th></tr></thead>
            <tbody>
                @foreach($lines as $line)
                    <tr data-invoice-row>
                        <td>{{ $line['service_name'] }}@if($isAdjusted($line))<span class="mt-1 block text-xs font-semibold text-amber-700">Disesuaikan dokter</span>@endif</td>
                        <td class="text-right tabular-nums">{{ $line['quantity'] }}</td>
                        <td class="text-right tabular-nums"><x-billing.money :minor="$line['legal_unit_minor']" /></td>
                        <td class="text-right tabular-nums font-semibold"><x-billing.money :minor="$line['provided_minor']" /></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr><th scope="row" colspan="3" class="text-right">Total</th><td class="text-right tabular-nums font-extrabold"><x-billing.money :minor="$totalMinor" /></td></tr></tfoot>
        </table>
        </div>
        <ul class="divide-y divide-slate-100 sm:hidden">
            @foreach($lines as $line)
                <li data-invoice-card class="px-5 py-4">
                    <p class="font-semibold text-clinic-950">{{ $line['service_name'] }}</p>
                    @if($isAdjusted($line))<p class="mt-1 text-xs font-semibold text-amber-700">Disesuaikan dokter</p>@endif
                    <dl class="mt-2 grid grid-cols-2 gap-1 text-sm">
                        <dt class="text-slate-500">{{ $line['quantity'] }} × tarif</dt><dd class="text-right tabular-nums"><x-billing.money :minor="$line['legal_unit_minor']" /></dd>
                        <dt class="text-slate-500">Diberikan</dt><dd class="text-right font-semibold tabular-nums"><x-billing.money :minor="$line['provided_minor']" /></dd>
                    </dl>
                </li>
            @endforeach
            <li class="flex items-baseline justify-between px-5 py-4"><span class="font-semibold">Total</span><x-billing.money class="font-extrabold tabular-nums" :minor="$totalMinor" /></li>
        </ul>
    @endif
</section>
