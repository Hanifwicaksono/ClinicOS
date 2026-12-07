@props(['current', 'done' => null])
@php
    $labels = [1 => 'Akun', 2 => 'Profil klinik', 3 => 'Paket', 4 => 'Cabang', 5 => 'Layanan', 6 => 'Dokter', 7 => 'Jadwal', 8 => 'Selesai'];
    $done ??= range(1, max(1, $current - 1));
@endphp
<nav {{ $attributes->merge(['class' => 'mb-7']) }} aria-label="Langkah onboarding">
    <p class="text-sm font-bold text-clinic-700">Langkah {{ $current }} dari {{ count($labels) }} · {{ $labels[$current] }}</p>
    <ol class="mt-3 grid grid-cols-4 gap-2 sm:grid-cols-8">
        @foreach ($labels as $number => $label)
            @php($isDone = in_array($number, $done, true))
            <li @if ($number === $current) aria-current="step" @endif class="min-w-0">
                <span @class([
                    'block h-1.5 rounded-full',
                    'bg-clinic-500' => $isDone,
                    'bg-clinic-950' => ! $isDone && $number === $current,
                    'bg-slate-200' => ! $isDone && $number !== $current,
                ])></span>
                <span @class(['mt-1.5 block truncate text-xs', 'font-bold text-clinic-950' => $number === $current, 'text-slate-500' => $number !== $current])>
                    {{ $label }}<span class="sr-only">{{ $isDone ? ' (selesai)' : '' }}</span>
                </span>
            </li>
        @endforeach
    </ol>
</nav>
