@props(['title', 'description' => null])
<div data-report-empty {{ $attributes->class(['rounded-2xl border border-dashed border-slate-300 p-6 text-center']) }}>
    <p class="font-bold text-clinic-950">{{ $title }}</p>
    @if($description)<p class="mt-2 text-sm leading-6 text-slate-500">{{ $description }}</p>@endif
    @if(! $slot->isEmpty())<div class="mt-5">{{ $slot }}</div>@endif
</div>
