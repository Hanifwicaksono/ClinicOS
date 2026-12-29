<x-app-layout>
    <x-slot name="header"><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-clinic-600">Profil klinik</p><h1 class="mt-1 text-xl font-extrabold text-clinic-950">Mode offline</h1></div></x-slot>

    <div class="mb-6 max-w-3xl">
        <h2 class="text-2xl font-extrabold text-clinic-950">Tetap melayani pasien saat internet mati</h2>
        <p class="mt-2 text-sm text-slate-600">Pasang ClinicOS di satu PC Windows di cabang. Staf cabang membuka ClinicOS lewat PC itu, dan data dikirim ke cloud setiap menit. Saat internet mati, pendaftaran, pemeriksaan, resep, dan pembayaran tetap jalan.</p>
    </div>

    <section class="clinic-card mb-6 p-5">
        <h2 class="font-bold text-clinic-950">Cara memasang</h2>
        <ol class="mt-3 list-decimal space-y-1 pl-5 text-sm text-slate-700">
            <li>Unduh installer di PC Windows yang selalu menyala di cabang (PC resepsionis juga bisa).</li>
            <li>Jalankan installer. Bila Windows menampilkan peringatan biru, pilih <strong>More info → Run anyway</strong>.</li>
            <li>Ikuti petunjuk di layar untuk menghubungkan PC ke cabang. Status di bawah berubah sendiri saat PC terhubung.</li>
        </ol>
        <p class="mt-3 text-sm text-slate-600">Panduan lengkap dengan langkah dan cara mengatasi masalah: <a class="font-semibold text-clinic-700 underline" href="https://docs.clinicos.my.id/pc-cabang/memasang/" target="_blank" rel="noopener">Memasang PC cabang</a>.</p>
        @if ($installerUrl)
            <x-clinic-button href="{{ $installerUrl }}" variant="primary" class="mt-4">Unduh installer</x-clinic-button>
        @else
            <p class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-700" data-offline-installer-pending>Installer satu file sedang disiapkan. Untuk sementara, teknisi memasang dengan installer di folder <code>installer/edge-windows</code> dan kode pasang PC (lihat "Cara lain" pada cabang).</p>
        @endif
    </section>

    @if (session('edge_activation'))
        <div class="mb-6 rounded-2xl border border-clinic-200 bg-clinic-50 p-5" role="status" data-edge-activation-code>
            <p class="font-bold text-clinic-950">Kode pasang PC untuk {{ session('edge_activation.branch') }}</p>
            <p class="mt-2 font-mono text-3xl font-extrabold tracking-[0.2em] text-clinic-950">{{ session('edge_activation.code') }}</p>
            <p class="mt-2 text-sm text-clinic-800">Berikan kode ini ke orang yang memasang PC cabang. Kode berlaku {{ session('edge_activation.hours') }} jam, hanya sekali pakai, dan tidak ditampilkan lagi.</p>
        </div>
    @endif
    @if (session('status'))<p class="mb-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">{{ session('status') }}</p>@endif
    <x-input-error :messages="$errors->get('edge')" class="mb-4" />

    <div class="grid gap-4 lg:grid-cols-2" data-offline-cards data-offline-cards-url="{{ route('admin.offline.cards') }}" aria-live="polite">
        @include('admin.offline.cards')
    </div>
</x-app-layout>
