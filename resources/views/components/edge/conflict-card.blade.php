{{--
    Kartu satu transaksi Edge yang konflik/gagal, lengkap dengan pilihan
    penyelesaian: pakai data cloud atau kirim ulang aksi dari Edge.
--}}
@props(['operation'])

@php
    $label = fn (?string $status) => $status ? (\App\QueueStatus::tryFrom($status)?->label() ?? $status) : 'belum diketahui';
    $actionLabels = ['check-in' => 'Check-in', 'call' => 'Panggil', 'skip' => 'Lewati', 'return' => 'Kembalikan ke antrean', 'cancel' => 'Batalkan', 'no-show' => 'Tidak hadir'];
    $isConflict = $operation->status === \App\Models\EdgeSyncOperation::CONFLICT;
@endphp

<article {{ $attributes->merge(['class' => 'clinic-card border-l-4 p-5 '.($isConflict ? 'border-l-red-500' : 'border-l-amber-500')]) }} data-edge-conflict-card>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.14em] {{ $isConflict ? 'text-red-700' : 'text-amber-800' }}">{{ $isConflict ? 'Konflik data' : 'Gagal dikirim' }}</p>
            <h3 class="mt-1 text-lg font-extrabold text-clinic-950">Antrean {{ $operation->queue?->display_number ?? '#'.$operation->entity_id }} · {{ $actionLabels[$operation->action] ?? $operation->action }}</h3>
            <p class="mt-1 text-sm text-slate-500">Oleh {{ $operation->user?->name ?? 'petugas' }} · {{ $operation->created_at->translatedFormat('d M H:i') }}</p>
        </div>
    </div>

    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
        <div class="rounded-2xl bg-slate-50 p-3"><dt class="text-xs font-bold uppercase tracking-wider text-slate-400">Di Edge (LAN)</dt><dd class="mt-1 font-bold text-clinic-950">{{ $label($operation->target_status) }}</dd></div>
        <div class="rounded-2xl bg-slate-50 p-3"><dt class="text-xs font-bold uppercase tracking-wider text-slate-400">Di cloud</dt><dd class="mt-1 font-bold text-clinic-950">{{ $label($operation->cloud_status) }}</dd></div>
    </dl>

    @if($operation->last_error)
        <p class="mt-3 text-sm text-slate-600">{{ $operation->last_error }}</p>
    @endif

    <div class="mt-4 flex flex-wrap gap-3">
        @if($operation->cloud_status)
            <form method="POST" action="{{ route('edge.operations.resolve', $operation) }}">
                @csrf
                <input type="hidden" name="choice" value="cloud">
                <x-clinic-button variant="primary">Pakai data cloud</x-clinic-button>
            </form>
        @endif
        <form method="POST" action="{{ route('edge.operations.resolve', $operation) }}">
            @csrf
            <input type="hidden" name="choice" value="retry">
            <x-clinic-button variant="secondary">Kirim ulang dari Edge</x-clinic-button>
        </form>
    </div>
</article>
