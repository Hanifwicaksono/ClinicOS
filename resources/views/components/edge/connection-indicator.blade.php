{{--
    Indikator koneksi Cloud/LAN Edge.
    mode: 'cloud' | 'edge'; wanOnline: true | false | null (belum dicek)
    Atribut data-edge-* dipakai resources/js/edge-status.js untuk memperbarui
    tampilan tanpa reload saat WAN atau koneksi LAN berubah.
--}}
@props([
    'mode' => 'cloud',
    'wanOnline' => null,
    'lastContactAt' => null,
    'statusUrl' => null,
])

@php
    $state = $mode === 'edge'
        ? ($wanOnline === false ? 'edge-offline' : 'edge-online')
        : 'cloud';
    $labels = [
        'cloud' => ['Terhubung ke cloud', 'Data langsung tersimpan di server pusat.'],
        'edge-online' => ['Edge LAN · WAN terhubung', 'Transaksi tersimpan di Edge lalu disinkronkan ke cloud.'],
        'edge-offline' => ['Edge LAN · WAN terputus', 'Layanan tetap berjalan. Transaksi menunggu dikirim ke cloud.'],
        'lan-lost' => ['Server LAN tidak terjangkau', 'Periksa jaringan klinik. Data di layar mungkin bukan yang terbaru.'],
    ];
    $tones = [
        'cloud' => 'border-clinic-200 bg-clinic-50 text-clinic-800',
        'edge-online' => 'border-teal-200 bg-teal-50 text-teal-800',
        'edge-offline' => 'border-amber-200 bg-amber-50 text-amber-900',
        'lan-lost' => 'border-red-200 bg-red-50 text-red-800',
    ];
    $dots = [
        'cloud' => 'bg-clinic-500',
        'edge-online' => 'bg-teal-500',
        'edge-offline' => 'bg-amber-500',
        'lan-lost' => 'bg-red-500',
    ];
@endphp

<div
    {{ $attributes->merge(['class' => 'inline-flex max-w-full items-start gap-3 rounded-2xl border px-4 py-3 text-sm '.$tones[$state]]) }}
    data-edge-indicator
    data-edge-state="{{ $state }}"
    data-edge-labels='@json($labels)'
    data-edge-tones='@json($tones)'
    data-edge-dots='@json($dots)'
    @if($statusUrl) data-edge-status-url="{{ $statusUrl }}" @endif
    role="status"
    aria-live="polite"
>
    <span class="mt-1.5 inline-block h-2.5 w-2.5 shrink-0 rounded-full {{ $dots[$state] }}" data-edge-dot aria-hidden="true"></span>
    <span class="min-w-0">
        <span class="block font-bold" data-edge-title>{{ $labels[$state][0] }}</span>
        <span class="block text-xs opacity-80" data-edge-description>{{ $labels[$state][1] }}</span>
        @if($mode === 'edge' && $lastContactAt)
            <span class="mt-1 block text-xs opacity-70" data-edge-contact>Kontak cloud terakhir {{ $lastContactAt->diffForHumans() }}</span>
        @endif
    </span>
</div>
