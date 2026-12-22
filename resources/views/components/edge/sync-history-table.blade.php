{{--
    Riwayat catatan sinkron Edge: baris yang konflik atau ditolak cloud, beserta
    apakah petugas sudah mengeceknya.
--}}
@props(['operations'])

@php
    $statusLabels = [
        'CONFLICT' => ['Konflik', 'bg-red-50 text-red-800'],
        'FAILED' => ['Ditolak', 'bg-amber-50 text-amber-900'],
        'RESOLVED' => ['Sudah dicek', 'bg-slate-100 text-slate-600'],
    ];
    $tableLabels = ['patients' => 'Pasien', 'patient_allergies' => 'Alergi pasien', 'appointments' => 'Janji temu', 'queues' => 'Antrean', 'visits' => 'Kunjungan'];
@endphp

<div {{ $attributes->merge(['class' => 'clinic-card overflow-hidden']) }} data-edge-sync-history>
    @if($operations->isEmpty())
        <p class="p-6 text-sm text-slate-500">Belum ada catatan sinkron. Data yang tersinkron tanpa masalah tidak dicatat di sini.</p>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="whitespace-nowrap px-5 py-3">Waktu</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3">Data</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3">Status</th>
                        <th scope="col" class="px-5 py-3">Keterangan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($operations as $operation)
                        @php([$label, $tone] = $statusLabels[$operation->status] ?? [$operation->status, 'bg-slate-100 text-slate-700'])
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $operation->created_at->translatedFormat('d M H:i:s') }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-bold text-clinic-950">{{ $operation->entity_type === 'queues' && $operation->queue ? 'Antrean '.$operation->queue->display_number : ($tableLabels[$operation->entity_type] ?? $operation->entity_type).' #'.$operation->entity_id }}</td>
                            <td class="whitespace-nowrap px-5 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $tone }}">{{ $label }}</span></td>
                            <td class="px-5 py-3 text-slate-600">{{ $operation->last_error ?? '—' }}</td>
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
