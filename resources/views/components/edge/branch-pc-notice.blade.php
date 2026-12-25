@php($branchPc = app(\App\Services\Edge\BranchPcFinder::class)->forStaff(auth()->user(), request()->ip()))
@if ($branchPc)
    <div class="border-b border-clinic-200 bg-clinic-50" role="region" aria-label="PC cabang" data-branch-pc-notice>
        <div class="mx-auto flex max-w-[1440px] flex-col gap-3 px-4 py-4 sm:flex-row sm:items-center sm:px-6 lg:px-10">
            <div class="min-w-0 flex-1">
                <p class="font-bold text-clinic-950">{{ $branchPc['branch'] }} memakai PC cabang</p>
                <p class="mt-1 text-sm text-clinic-800">Di jaringan cabang ini, buka ClinicOS lewat PC cabang supaya tetap jalan saat internet mati. Antrean, pemeriksaan, dan tagihan cabang ini hanya bisa diubah di sana.</p>
            </div>
            <x-clinic-button href="{{ $branchPc['url'] }}" variant="primary" class="shrink-0">Buka PC cabang</x-clinic-button>
        </div>
    </div>
@endif
