<section class="clinic-card px-6 py-12 text-center" role="alert" data-invoice-forbidden>
    <h1 class="text-xl font-extrabold text-clinic-950">Anda tidak memiliki akses ke invoice ini</h1>
    <p class="mx-auto mt-3 max-w-lg text-sm leading-6 text-slate-600">Halaman ini hanya tersedia untuk staf atau pasien yang berhak pada klinik dan tagihan terkait.</p>
    <p class="mx-auto mt-2 max-w-lg text-sm text-slate-500">Tidak ada data tagihan yang ditampilkan. Kembali ke daftar atau hubungi Clinic Admin jika Anda merasa ini merupakan kesalahan.</p>
    <a class="clinic-button-primary mt-5 inline-flex" href="{{ route('patient-billing.index') }}">Kembali ke daftar invoice</a>
</section>
