{{-- CSS bar shell without a chart library; the width is display-only and the given value is always printed as text. --}}
@props(['title', 'items', 'money' => false, 'emptyTitle' => 'Belum ada data grafik', 'emptyDescription' => 'Grafik tampil setelah ada data pada periode ini.'])
@php($max = max([0, ...array_map(fn (array $item): int|float => $item['value'], $items)]))
<section data-report-chart {{ $attributes->class(['clinic-card p-5']) }}>
    <h2 class="font-bold text-clinic-950">{{ $title }}</h2>
    @if(count($items) === 0)
        <x-report.empty-state class="mt-4" :title="$emptyTitle" :description="$emptyDescription" />
    @else
        <ul class="mt-4 space-y-3">
            @foreach($items as $item)
                <li data-report-bar>
                    <div class="flex justify-between gap-3 text-sm"><span class="min-w-0 break-words text-slate-700">{{ $item['label'] }}</span><strong class="shrink-0 tabular-nums text-clinic-950">@if($money)<x-billing.money :minor="$item['value']" />@else{{ $item['value'] }}@endif</strong></div>
                    <div class="mt-1.5 h-2 rounded-full bg-slate-100" aria-hidden="true"><div class="h-2 rounded-full bg-clinic-500" style="width: {{ $max > 0 ? round($item['value'] / $max * 100, 1) : 0 }}%"></div></div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
