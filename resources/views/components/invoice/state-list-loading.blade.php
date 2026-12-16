<section aria-label="Memuat daftar invoice" class="space-y-3">
    @for ($i = 0; $i < 4; $i++)
        <div class="clinic-card animate-pulse p-5">
            <div class="h-4 w-2/5 rounded bg-slate-200"></div>
            <div class="mt-3 h-3 w-1/3 rounded bg-slate-100"></div>
            <div class="mt-5 h-8 w-1/4 rounded bg-slate-100"></div>
        </div>
    @endfor
</section>
