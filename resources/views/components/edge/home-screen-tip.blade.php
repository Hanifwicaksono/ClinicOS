@if (config('edge.enabled'))
    <div class="hidden border-b border-sky-200 bg-sky-50" role="region" aria-label="Pasang ikon ClinicOS" data-home-screen-tip>
        <div class="mx-auto flex max-w-[1440px] flex-col gap-3 px-4 py-4 sm:flex-row sm:items-start sm:px-6 lg:px-10">
            <div class="min-w-0 flex-1 text-sm text-sky-950">
                <p class="font-bold">Pasang ikon ClinicOS di layar utama tablet ini</p>
                <p class="mt-1">Ikon itu selalu membuka PC cabang, juga saat internet mati.</p>
                <ul class="mt-2 list-disc space-y-1 pl-5">
                    <li><strong>Android (Chrome):</strong> ketuk menu ⋮ di kanan atas → <strong>Tambahkan ke layar utama</strong>.</li>
                    <li><strong>iPad (Safari):</strong> ketuk tombol Bagikan → <strong>Tambahkan ke Layar Utama</strong>.</li>
                </ul>
                <p class="mt-2">Alamat PC ini: <span class="font-mono">{{ request()->getSchemeAndHttpHost() }}</span></p>
            </div>
            <button type="button" class="shrink-0 text-sm font-bold text-sky-800 hover:text-sky-950" data-home-screen-tip-dismiss>Tutup</button>
        </div>
    </div>
@endif
