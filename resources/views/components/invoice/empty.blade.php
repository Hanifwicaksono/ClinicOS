@props(['filtered' => false])
<section class="clinic-card px-6 py-12 text-center" data-invoice-empty>
    <h2 class="font-extrabold text-clinic-950">{{ $filtered ? 'Tidak ada hasil untuk filter atau pencarian' : 'Belum ada tagihan' }}</h2>
    <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">
        {{ $filtered ? 'Coba kata kunci lain atau reset filter untuk melihat seluruh invoice.' : 'Tagihan akan tersedia setelah klinik mencatat layanan yang diterima pasien.' }}
    </p>
    @if ($filtered)
        <a class="clinic-button-secondary mt-5 inline-flex" href="{{ route('patient-billing.index') }}">Reset filter</a>
    @endif
</section>
