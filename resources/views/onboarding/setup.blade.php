<x-app-layout>
    <x-slot name="header"><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-clinic-600">Onboarding</p><h1 class="mt-1 text-xl font-extrabold text-clinic-950">Siapkan operasional klinik</h1></div></x-slot>

    <div class="mx-auto max-w-4xl">
        <x-onboarding.stepper :current="$currentStepNumber" :done="$doneStepNumbers" />

        @if ($nextStep === null)
            <section class="clinic-card p-6 text-center sm:p-10" role="status">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-clinic-500 text-2xl font-bold text-white" aria-hidden="true">✓</div>
                <h2 class="mt-5 text-2xl font-extrabold text-clinic-950">{{ $clinic->name }} siap menerima pasien</h2>
                <p class="mx-auto mt-3 max-w-xl text-sm leading-6 text-slate-500">Cabang, layanan, dokter, dan jadwal praktik sudah tersedia. Pasien sudah bisa booking lewat halaman klinik, dan tim bisa mulai melayani antrean.</p>
                <div class="mt-7 flex flex-col justify-center gap-3 sm:flex-row">
                    <x-clinic-button href="{{ route('admin.dashboard') }}" variant="primary" wire:navigate>Buka dashboard</x-clinic-button>
                    <x-clinic-button href="{{ route('public.clinic.show', $clinic) }}" variant="secondary" target="_blank" rel="noopener">Lihat halaman booking klinik</x-clinic-button>
                </div>
            </section>
        @else
            <div class="mb-6"><h2 class="text-2xl font-extrabold text-clinic-950">{{ $nextStep['label'] }}</h2><p class="mt-2 text-sm leading-6 text-slate-500">{{ $nextStep['description'] }}</p></div>
        @endif

        <ol class="mt-6 space-y-3">
            @foreach ($steps as $index => $step)
                @php($isNext = $step === $nextStep)
                <li @class(['clinic-card flex flex-col gap-4 p-5 sm:flex-row sm:items-center', 'ring-2 ring-clinic-500' => $isNext])>
                    <span @class(['flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-bold', 'bg-clinic-500 text-white' => $step['done'], 'bg-clinic-950 text-white' => $isNext, 'bg-slate-100 text-slate-500' => ! $step['done'] && ! $isNext])>
                        {{ $step['done'] ? '✓' : $index + 4 }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-bold text-slate-900">{{ $step['label'] }} <span class="sr-only">{{ $step['done'] ? '(selesai)' : '(belum selesai)' }}</span></p>
                        <p class="mt-1 text-sm text-slate-500">{{ $step['done'] ? 'Sudah diatur. Anda tetap bisa mengubahnya kapan saja.' : $step['description'] }}</p>
                    </div>
                    <div class="flex shrink-0 gap-2">
                        @if ($isNext)
                            <x-clinic-button href="{{ route($step['create_route'], ['from_setup' => 1]) }}" variant="primary" wire:navigate>{{ $step['create_label'] }}</x-clinic-button>
                        @else
                            <x-clinic-button href="{{ route($step['route']) }}" variant="secondary" wire:navigate>{{ $step['done'] ? 'Lihat' : 'Buka' }}</x-clinic-button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>

        @unless (config('edge.enabled'))
            <section class="clinic-card mt-6 flex flex-col gap-4 p-5 sm:flex-row sm:items-center" data-setup-offline>
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-sm font-bold text-slate-500" aria-hidden="true">+</span>
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-slate-900">Mode offline <span class="ml-1 rounded-full bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-600">Opsional</span></p>
                    <p class="mt-1 text-sm text-slate-500">Pasang PC cabang supaya pendaftaran, pemeriksaan, dan pembayaran tetap jalan saat internet mati.</p>
                </div>
                <x-clinic-button href="{{ route('admin.offline.index') }}" variant="secondary" wire:navigate>Atur</x-clinic-button>
            </section>
        @endunless

        @if ($nextStep !== null)
            <p class="mt-6 text-sm text-slate-500">Belum sempat sekarang? <a href="{{ route('admin.dashboard') }}" class="font-bold text-clinic-600 hover:text-clinic-700" wire:navigate>Lewati, lanjutkan nanti dari dashboard</a>.</p>
        @endif
    </div>
</x-app-layout>
