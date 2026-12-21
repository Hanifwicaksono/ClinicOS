{{-- Branch select renders only when branches are given; there is no "all branches" option so a report never mixes branches. --}}
@props(['from', 'to', 'timezone', 'title' => 'Periode laporan', 'branches' => [], 'branch' => null, 'action' => null])
<section data-report-filter {{ $attributes->class(['clinic-card p-5']) }}>
    <form method="GET" @if($action) action="{{ $action }}" @endif class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
        <div><p class="text-sm font-bold text-clinic-950">{{ $title }}</p><p class="mt-1 text-xs text-slate-500">Menggunakan zona waktu {{ $timezone }}.</p></div>
        <div @class(['grid gap-3', 'sm:grid-cols-[1fr_1fr_1fr_auto]' => $branches, 'sm:grid-cols-[1fr_1fr_auto]' => ! $branches])>
            @if($branches)
                <div><label class="clinic-label" for="report-branch">Cabang</label><select id="report-branch" class="clinic-input" name="branch">@foreach($branches as $id => $name)<option value="{{ $id }}" @selected((string) $id === (string) $branch)>{{ $name }}</option>@endforeach</select></div>
            @endif
            <div><label class="clinic-label" for="report-from">Dari</label><input id="report-from" class="clinic-input" name="from" type="date" value="{{ $from }}"></div>
            <div><label class="clinic-label" for="report-to">Sampai</label><input id="report-to" class="clinic-input" name="to" type="date" value="{{ $to }}"></div>
            <x-clinic-button variant="secondary" class="w-full self-end sm:w-auto">Terapkan</x-clinic-button>
        </div>
    </form>
</section>
