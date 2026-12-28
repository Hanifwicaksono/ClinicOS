@php
    $progress = config('edge.enabled') ? \App\Services\Edge\EdgePullAgent::snapshotProgress() : 100;
@endphp
@if($progress < 100)
    <div {{ $attributes->merge(['class' => 'rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-950']) }} role="status" data-edge-snapshot-progress>
        <p class="font-bold">Menyiapkan data cabang… {{ $progress }}%</p>
        <p class="mt-1 leading-6">PC cabang sedang menyalin data klinik dari cloud. Akun staf bisa dipakai setelah salinan selesai; biarkan PC tetap menyala dan terhubung internet.</p>
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-amber-100" role="progressbar" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres salinan data cabang">
            <div class="h-full bg-amber-500" style="width: {{ $progress }}%"></div>
        </div>
    </div>
@endif
