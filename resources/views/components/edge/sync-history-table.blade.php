{{--
    Tabel riwayat sinkronisasi Edge: setiap transaksi yang tercatat di outbox
    beserta status kirimnya ke cloud.
--}}
@props(['operations'])

@php
    $statusLabels = [
        'PENDING' => ['Menunggu kirim', 'bg-slate-100 text-slate-700'],
        'SENDING' => ['Sedang dikirim', 'bg-sky-50 text-sky-800'],
        'SYNCED' => ['Tersinkron', 'bg-clinic-50 text-clinic-800'],
        'CONFLICT' => ['Konflik', 'bg-red-50 text-red-800'],
        'FAILED' => ['Gagal', 'bg-amber-50 text-amber-900'],
        'RESOLVED' => ['Diselesaikan', 'bg-slate-100 text-slate-600'],
    ];
    $actionLabels = ['check-in' => 'Check-in', 'call' => 'Panggil', 'skip' => 'Lewati', 'return' => 'Kembali ke antrean', 'cancel' => 'Batalkan', 'no-show' => 'Tidak hadir'];
@endphp

<div {{ $attributes->merge(['class' => 'clinic-card overflow-hidden']) }} data-edge-sync-history>
    @if($operations->isEmpty())
        <p class="p-6 text-sm text-slate-500">Belum ada transaksi yang dicatat Edge Node.</p>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="whitespace-nowrap px-5 py-3">Waktu</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3">Antrean</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3">Aksi</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3">Petugas</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3">Status sinkron</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3">Percobaan</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3">Tersinkron</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($operations as $operation)
                        @php([$label, $tone] = $statusLabels[$operation->status] ?? [$operation->status, 'bg-slate-100 text-slate-700'])
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $operation->created_at->translatedFormat('d M H:i:s') }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-bold text-clinic-950">{{ $operation->queue?->display_number ?? '#'.$operation->entity_id }}</td>
                            <td class="whitespace-nowrap px-5 py-3">{{ $actionLabels[$operation->action] ?? $operation->action }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $operation->user?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $tone }}">{{ $label }}</span>
                                @if($operation->last_error && $operation->status !== 'SYNCED')
                                    <span class="mt-1 block max-w-xs truncate text-xs text-slate-500" title="{{ $operation->last_error }}">{{ $operation->last_error }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $operation->attempts }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $operation->synced_at?->translatedFormat('d M H:i:s') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if(method_exists($operations, 'links'))
            <div class="border-t border-slate-100 px-5 py-3">{{ $operations->links() }}</div>
        @endif
    @endif
</div>
