@props([
    'displayNumber',
    'poliLabel' => null,
    'doctorLabel' => null,
    'sessionLabel' => null,
    'status',
    'etaMinMinutes' => null,
    'etaMaxMinutes' => null,
    'confidence' => null,
    'isStale' => false,
])

@php
    $statusLabel = match ($status) {
        'CALLED' => 'Dipanggil',
        'WAITING' => 'Menunggu',
        'IN_PROGRESS' => 'Diperiksa',
        'BOOKED' => 'Belum check-in',
        'PAUSED' => 'Dijeda',
        'INTERRUPTED' => 'Pelayanan terinterupsi',
        'COMPLETED' => 'Selesai',
        'CANCELLED' => 'Dibatalkan',
        'NO_SHOW' => 'Tidak hadir',
        'SKIPPED' => 'Dilewati',
        default => 'Antrean',
    };
    $statusClasses = match ($status) {
        'CALLED' => 'bg-[#EAF2F0] text-clinic-600',
        'WAITING' => 'bg-[#FFF4E8] text-[#8A5427]',
        'IN_PROGRESS' => 'bg-[#EEF3F2] text-[#3D5F5C]',
        default => 'bg-slate-100 text-slate-600',
    };
    $hasEta = is_int($etaMinMinutes)
        && is_int($etaMaxMinutes)
        && $etaMinMinutes >= 0
        && $etaMaxMinutes >= $etaMinMinutes;
    $confidenceLabel = match ($confidence) {
        'high' => 'Keyakinan tinggi',
        'medium' => 'Keyakinan sedang',
        'low' => 'Keyakinan rendah',
        default => null,
    };
    $confidenceClasses = match ($confidence) {
        'high' => 'bg-clinic-50 text-clinic-700',
        'medium' => 'bg-amber-50 text-amber-700',
        'low' => 'bg-slate-100 text-slate-700',
        default => 'bg-slate-100 text-slate-600',
    };
@endphp

<article {{ $attributes->class([
    'clinic-card min-w-0 overflow-hidden p-5 sm:p-6',
    'ring-2 ring-clinic-200' => $status === 'CALLED',
]) }}>
    <div class="flex min-w-0 items-start justify-between gap-3">
        <p class="text-xs font-bold uppercase tracking-[0.14em] text-slate-500">Nomor antrean</p>
        <span class="shrink-0 rounded-full px-3 py-1.5 text-xs font-bold sm:text-sm {{ $statusClasses }}">{{ $statusLabel }}</span>
    </div>
    <p class="clinic-queue-number mt-3 text-3xl text-clinic-700 sm:text-4xl">{{ $displayNumber }}</p>

    <dl class="mt-6 grid min-w-0 gap-4 border-t border-slate-100 pt-4 sm:grid-cols-2">
        <div class="min-w-0">
            <dt class="text-xs font-bold uppercase tracking-wider text-slate-500">Poli</dt>
            <dd class="clinic-queue-label mt-1 break-words text-lg font-extrabold text-slate-900" title="{{ $poliLabel }}">
                {{ $poliLabel ?: 'Poli belum ditentukan' }}
            </dd>
        </div>
        @if ($doctorLabel || $sessionLabel)
            <div class="min-w-0 sm:text-right">
                @if ($doctorLabel)
                    <dt class="text-xs font-bold uppercase tracking-wider text-slate-500">Dokter</dt>
                    <dd class="clinic-queue-label mt-1 break-words font-bold text-slate-800" title="{{ $doctorLabel }}">{{ $doctorLabel }}</dd>
                @endif
                @if ($sessionLabel)
                    <dd class="mt-1 break-words text-sm text-slate-500">{{ $sessionLabel }}</dd>
                @endif
            </div>
        @endif
    </dl>

    @if ($status === 'CALLED')
        <p class="mt-5 rounded-2xl bg-clinic-50 p-4 font-bold text-clinic-800">Giliran Anda. Silakan menuju ruang pemeriksaan.</p>
    @elseif ($status === 'IN_PROGRESS')
        <p class="mt-5 rounded-2xl bg-slate-50 p-4 font-semibold text-slate-700">Pemeriksaan sedang berlangsung.</p>
    @elseif (! in_array($status, ['COMPLETED', 'CANCELLED', 'NO_SHOW', 'INTERRUPTED'], true))
    <div class="mt-5 rounded-2xl bg-slate-50 p-4">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Perkiraan waktu tunggu</p>
        @if ($hasEta)
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <p class="text-lg font-extrabold text-slate-900">{{ $etaMaxMinutes === 0 ? 'Giliran berikutnya' : 'Perkiraan '.($etaMinMinutes === $etaMaxMinutes ? $etaMaxMinutes : $etaMinMinutes.'–'.$etaMaxMinutes).' menit' }}</p>
                @if ($confidenceLabel && $etaMaxMinutes > 0)
                    <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $confidenceClasses }}">{{ $confidenceLabel }}</span>
                @endif
            </div>
            @if ($confidence === 'low' && $etaMaxMinutes > 0)
                <p class="mt-2 text-sm text-slate-600">Perkiraan dapat berubah.</p>
            @endif
        @else
            <p class="mt-2 text-sm font-semibold text-slate-600">Estimasi belum tersedia.</p>
        @endif

        @if ($isStale)
            <p class="mt-2 text-sm font-semibold text-amber-700">Data estimasi sudah lama. Menampilkan perkiraan terakhir.</p>
        @endif
    </div>
    @endif
</article>
