{{-- Presentational only: rows render in the given order; keys listed in `money` hold minor rupiah. --}}
@props(['title', 'columns', 'rows', 'money' => [], 'emptyTitle' => 'Belum ada data', 'emptyDescription' => 'Tidak ada data pada periode atau cabang ini.'])
<section data-report-table {{ $attributes->class(['clinic-card overflow-hidden']) }}>
    <h2 class="border-b border-slate-100 px-5 py-4 font-bold text-clinic-950">{{ $title }}</h2>
    @if(count($rows) === 0)
        <x-report.empty-state class="m-5" :title="$emptyTitle" :description="$emptyDescription" />
    @else
        <div class="overflow-x-auto clinic-table-scroll" tabindex="0" role="region" aria-label="{{ $title }}, geser untuk melihat kolom lainnya">
            <table class="clinic-table">
                <thead><tr>@foreach($columns as $key => $label)<th scope="col" @class(['text-right' => in_array($key, $money, true)])>{{ $label }}</th>@endforeach</tr></thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr data-report-row>@foreach($columns as $key => $label)<td @class(['text-right tabular-nums' => in_array($key, $money, true)])>@if(in_array($key, $money, true))<x-billing.money :minor="$row[$key] ?? 0" />@else{{ $row[$key] ?? '—' }}@endif</td>@endforeach</tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
