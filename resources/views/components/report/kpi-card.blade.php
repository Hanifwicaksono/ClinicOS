@props(['label', 'value', 'description' => null, 'href' => null])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if($href) href="{{ $href }}" wire:navigate @endif data-kpi-card {{ $attributes->class(['clinic-card group block p-5', 'transition hover:-translate-y-0.5 hover:border-clinic-200 hover:shadow-elevated focus:outline-none focus-visible:ring-2 focus-visible:ring-clinic-500' => $href]) }}>
    <div class="flex items-start justify-between gap-3"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $label }}</p>@if($href)<span class="text-clinic-500 transition group-hover:translate-x-0.5" aria-hidden="true">→</span>@endif</div>
    <p class="mt-4 break-words font-display text-2xl font-extrabold text-clinic-950">{{ $value }}</p>
    @if($description)<p class="mt-2 text-xs leading-5 text-slate-500">{{ $description }}</p>@endif
</{{ $tag }}>
