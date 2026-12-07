<x-app-layout>
    @php($clinicalOnly = auth()->user()->hasRole('Doctor') && !auth()->user()->hasAnyRole(['Clinic Admin','Receptionist','Patient']))
    @php($filtered = request()->filled('status') || request()->filled('search'))
    <x-slot name="header"><h1 class="text-xl font-extrabold text-clinic-950">{{ auth()->user()->hasRole('Patient') ? 'Tagihan saya' : ($clinicalOnly ? 'Validasi layanan pasien' : 'Tagihan pasien') }}</h1></x-slot>
    <x-page-intro eyebrow="Pembayaran layanan" :title="$clinicalOnly ? 'Nilai layanan pada pemeriksaan Anda' : 'Invoice dan tindak lanjut pembayaran'" :description="$clinicalOnly ? 'Tinjau nilai layanan yang terhubung dengan pemeriksaan Anda.' : 'Cari invoice pasien, tinjau status, dan buka rincian tagihan.'">
        @if(auth()->user()->hasAnyRole(['Clinic Admin','Receptionist']))<x-clinic-button variant="secondary" href="{{ route('patient-billing.closings.index') }}">Tutup kas harian</x-clinic-button>@endif
    </x-page-intro>

    <form id="invoice-filter-form" method="GET" action="{{ route('patient-billing.index') }}" class="clinic-card mb-5 grid gap-4 p-5 sm:grid-cols-[minmax(0,1fr)_minmax(12rem,18rem)_auto]">
        <label class="clinic-label">Cari pasien atau nomor invoice
            <input class="clinic-input mt-2" type="search" name="search" value="{{ $search ?? '' }}" placeholder="Nama pasien atau nomor invoice">
        </label>
        <label class="clinic-label">Status
            <select class="clinic-input mt-2" name="status">
                <option value="" @selected(($status ?? '') === '')>Semua</option>
                <option value="draft" @selected(($status ?? '') === 'draft')>Draft</option>
                <option value="belum-dibayar" @selected(($status ?? '') === 'belum-dibayar')>Belum Dibayar</option>
                <option value="lunas" @selected(($status ?? '') === 'lunas')>Lunas</option>
                <option value="dibatalkan" disabled title="Belum tersedia: patient bill belum memiliki status dibatalkan">Dibatalkan — Belum tersedia</option>
            </select>
        </label>
        <div class="flex flex-wrap items-end gap-3">
            <button type="submit" class="clinic-button-primary">Terapkan</button>
            <a class="clinic-button-secondary" href="{{ route('patient-billing.index') }}">Reset filter</a>
        </div>
    </form>

    <div id="invoice-list-loading" class="hidden" aria-live="polite">
        @include('components.invoice.state-list-loading')
    </div>

    <div id="invoice-list-content">
        <section aria-label="Daftar invoice" class="space-y-3">
            @forelse($bills as $bill)
                <a class="clinic-list-link" href="{{ route('patient-billing.show',$bill) }}">
                    <div class="min-w-0">
                        <p class="font-extrabold text-clinic-950">{{ $bill->patient->name }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ $bill->service_name }}</p>
                        <p class="mt-3 text-xs font-semibold text-slate-500">{{ $bill->bill_number ?: '-' }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-4">
                        @if($bill->tasks->where('status','OPEN')->isNotEmpty())
                            <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-900">Perlu tindak lanjut</span>
                        @endif
                        <x-status-badge :status="$bill->invoice_status" />
                        <span class="text-sm font-bold text-clinic-700">Lihat rincian</span>
                    </div>
                </a>
            @empty
                @include('components.invoice.empty', ['filtered' => $filtered])
            @endforelse
        </section>
        @if($bills->hasPages())
            <div class="mt-6">{{ $bills->links() }}</div>
        @endif
    </div>

    <script>
        document.getElementById('invoice-filter-form')?.addEventListener('submit', () => {
            document.getElementById('invoice-list-content')?.classList.add('hidden');
            document.getElementById('invoice-list-loading')?.classList.remove('hidden');
        });
    </script>
    <section aria-label="Daftar tagihan" class="space-y-3">@forelse($bills as $bill)
    <a class="clinic-list-link" href="{{ route('patient-billing.show',$bill) }}"><div class="min-w-0"><p class="font-extrabold text-clinic-950">{{ $bill->patient->name }}</p><p class="mt-1 text-sm text-slate-500">{{ $bill->service_name }}</p><p class="mt-3 text-xs font-semibold text-slate-500">{{ $bill->bill_number }}</p></div><div class="flex flex-wrap items-center gap-4">@isset($balances[$bill->id])<x-billing.payment-status-card class="py-2" compact :balance="$balances[$bill->id]" />@endisset @if($bill->tasks->where('status','OPEN')->isNotEmpty())<span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-bold text-amber-900">Perlu tindak lanjut</span>@endif<span class="text-sm font-bold text-clinic-700">Lihat rincian</span></div></a>
    @empty<div class="clinic-card px-6 py-12 text-center"><h2 class="font-extrabold text-clinic-950">Belum ada tagihan</h2><p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">{{ auth()->user()->hasRole('Patient') ? 'Tagihan akan tersedia setelah klinik mencatat layanan yang Anda terima.' : 'Tagihan terhubung dengan layanan pasien. Buka detail booking untuk meninjau atau membuka tagihannya.' }}</p></div>@endforelse</section><div class="mt-6">{{ $bills->links() }}</div>
</x-app-layout>
