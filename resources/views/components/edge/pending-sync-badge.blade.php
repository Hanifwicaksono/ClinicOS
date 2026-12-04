{{--
    Badge jumlah transaksi Edge yang belum sinkron / konflik / stale.
    Disembunyikan bila semua sudah tersinkron.
--}}
@props([
    'pending' => 0,
    'conflict' => 0,
    'stale' => false,
    'href' => null,
])

@php
    $hidden = $pending === 0 && $conflict === 0 && ! $stale;
    $tone = $conflict > 0 ? 'border-red-200 bg-red-50 text-red-800' : ($stale ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-slate-200 bg-white text-slate-700');
    $tag = $href ? 'a' : 'span';
@endphp

<{{ $tag }}
    @if($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-xs font-bold '.$tone.($hidden ? ' hidden' : '')]) }}
    data-edge-pending-badge
>
    <span class="{{ $pending > 0 ? '' : 'hidden' }}" data-edge-pending-wrap><span data-edge-pending-count>{{ $pending }}</span> menunggu sinkron</span>
    <span class="{{ $conflict > 0 ? '' : 'hidden' }}" data-edge-conflict-wrap><span data-edge-conflict-count>{{ $conflict }}</span> konflik</span>
    <span class="{{ $stale ? '' : 'hidden' }}" data-edge-stale>data mungkin tertinggal</span>
</{{ $tag }}>
