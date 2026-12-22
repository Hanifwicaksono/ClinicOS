{{--
    Kartu satu baris yang perlu dicek petugas setelah sinkron: konflik (cloud
    dan PC cabang sama-sama mengubah) atau ditolak cloud.
--}}
@props(['operation'])

@php
    $tableLabels = ['patients' => 'Pasien', 'patient_allergies' => 'Alergi pasien', 'appointments' => 'Janji temu', 'queues' => 'Antrean', 'visits' => 'Kunjungan'];
    $isConflict = $operation->status === \App\Models\EdgeSyncOperation::CONFLICT;
    $subject = $operation->entity_type === 'queues' && $operation->queue ? 'Antrean '.$operation->queue->display_number : ($tableLabels[$operation->entity_type] ?? $operation->entity_type).' #'.$operation->entity_id;
@endphp

<article {{ $attributes->merge(['class' => 'clinic-card border-l-4 p-5 '.($isConflict ? 'border-l-red-500' : 'border-l-amber-500')]) }} data-edge-conflict-card>
    <p class="text-xs font-bold uppercase tracking-[0.14em] {{ $isConflict ? 'text-red-700' : 'text-amber-800' }}">{{ $isConflict ? 'Konflik data' : 'Ditolak cloud' }}</p>
    <h3 class="mt-1 text-lg font-extrabold text-clinic-950">{{ $subject }}</h3>
    <p class="mt-1 text-sm text-slate-500">{{ $operation->created_at->translatedFormat('d M H:i') }}</p>

    @if($operation->last_error)
        <p class="mt-3 text-sm text-slate-600">{{ $operation->last_error }}</p>
    @endif

    <form method="POST" action="{{ route('edge.operations.resolve', $operation) }}" class="mt-4">
        @csrf
        <x-clinic-button variant="secondary">Tandai sudah dicek</x-clinic-button>
    </form>
</article>
