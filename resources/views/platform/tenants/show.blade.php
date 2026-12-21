<x-app-layout>
    <x-slot name="header"><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-clinic-600">Tenant</p><h1 class="mt-1 text-xl font-extrabold text-clinic-950">{{ $clinic->name }}</h1></div></x-slot>

    <div class="grid gap-6 xl:grid-cols-[1.2fr_1fr]">
        <section class="clinic-card p-6"><h2 class="font-bold text-clinic-950">Profil nonmedis</h2><dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2"><div><dt class="text-slate-500">Slug</dt><dd class="mt-1 font-semibold text-slate-800">{{ $clinic->slug }}</dd></div><div><dt class="text-slate-500">Status</dt><dd class="mt-1 font-semibold text-slate-800">{{ $clinic->is_active ? 'Aktif' : 'Nonaktif' }}</dd></div><div><dt class="text-slate-500">Email klinik</dt><dd class="mt-1 font-semibold text-slate-800">{{ $clinic->email ?? '—' }}</dd></div><div><dt class="text-slate-500">Telepon</dt><dd class="mt-1 font-semibold text-slate-800">{{ $clinic->phone ?? '—' }}</dd></div><div class="sm:col-span-2"><dt class="text-slate-500">Alamat</dt><dd class="mt-1 font-semibold text-slate-800">{{ $clinic->address ?? '—' }}</dd></div></dl></section>

        <section class="clinic-card p-6"><h2 class="font-bold text-clinic-950">Owner</h2><p class="mt-5 font-semibold text-slate-900">{{ $clinic->owner?->name ?? 'Belum dipetakan' }}</p><p class="mt-1 text-sm text-slate-500">{{ $clinic->owner?->email }}</p></section>
    </div>

    <section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">@foreach ([['label' => 'Dokter', 'value' => $clinic->doctors_count], ['label' => 'Akun tenant', 'value' => $clinic->users_count], ['label' => 'Pasien', 'value' => $clinic->patients_count], ['label' => 'Booking', 'value' => $clinic->appointments_count]] as $metric)<article class="clinic-card p-5"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $metric['label'] }}</p><p class="mt-4 font-display text-3xl font-extrabold text-clinic-950">{{ $metric['value'] }}</p></article>@endforeach</section>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_1.2fr]">
        <section class="clinic-card p-6"><h2 class="font-bold text-clinic-950">Subscription saat ini</h2>@if ($subscription)<dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2"><div><dt class="text-slate-500">Paket</dt><dd class="mt-1 font-semibold text-slate-800">{{ $subscription->plan->name }}</dd></div><div><dt class="text-slate-500">Status</dt><dd class="mt-1 font-semibold text-slate-800">{{ \App\StatusLabel::for($subscription->status) }}</dd></div><div><dt class="text-slate-500">Mulai</dt><dd class="mt-1 font-semibold text-slate-800">{{ $subscription->starts_at?->timezone($clinic->settings?->timezone ?? config('app.timezone'))->translatedFormat('d M Y H:i') ?? '—' }}</dd></div><div><dt class="text-slate-500">Berakhir</dt><dd class="mt-1 font-semibold text-slate-800">{{ $subscription->ends_at?->subSecond()->timezone($clinic->settings?->timezone ?? config('app.timezone'))->translatedFormat('d M Y H:i') ?? 'Tanpa batas' }}</dd></div></dl>@else<p class="mt-4 text-sm text-slate-500">Belum ada subscription.</p>@endif</section>

        <section class="clinic-card p-6">
            <h2 class="font-bold text-clinic-950">Grant manual</h2>
            <p class="mt-2 text-sm text-slate-500">Paket setara atau lebih tinggi dijadwalkan setelah periode aktif. Downgrade ke paket lebih rendah berlaku langsung; periode aktif dan terjadwal dihentikan. Invoice tetap tersimpan dan refund tidak otomatis.</p>
            <form method="POST" action="{{ route('platform.subscription-grants.store', $clinic) }}" class="mt-5 space-y-4" x-data="{ submitting: false, catalogEmpty: @js($subscriptionPrices->isEmpty()) }" :aria-busy="submitting" @pageshow.window="submitting = false" @submit="if (submitting) { $event.preventDefault(); return; } submitting = true">
                @csrf
                <input type="hidden" name="grant_request_id" value="{{ old('grant_request_id', $grantRequestId) }}">
                <x-input-error :messages="$errors->get('grant_request_id')" />
                <div><label class="clinic-label" for="subscription_price_id">Paket dan durasi</label><select id="subscription_price_id" name="subscription_price_id" class="clinic-input" required><option value="">Pilih paket</option>@foreach ($subscriptionPrices as $price)<option value="{{ $price->id }}" @selected(old('subscription_price_id') == $price->id)>{{ $price->plan->name }} · {{ $price->duration_months }} bulan · Rp {{ number_format($price->amount, 0, ',', '.') }}</option>@endforeach</select><x-input-error :messages="$errors->get('subscription_price_id')" class="mt-2" /></div>
                <div><label class="clinic-label" for="reason">Alasan grant</label><textarea id="reason" name="reason" class="clinic-input min-h-24" maxlength="1000" required>{{ old('reason') }}</textarea><x-input-error :messages="$errors->get('reason')" class="mt-2" /></div>
                <x-clinic-button variant="primary" :disabled="$subscriptionPrices->isEmpty()" x-bind:disabled="submitting || catalogEmpty"><span x-show="!submitting">Berikan akses</span><span x-show="submitting" x-cloak role="status">Memproses…</span></x-clinic-button>
            </form>
        </section>
    </div>
    @if ($subscription && $subscription->plan->code !== 'free')
        <section class="clinic-card mt-6 p-6">
            <h2 class="font-bold text-clinic-950">Downgrade ke Free</h2>
            <p class="mt-2 text-sm text-slate-500">Berlaku langsung. Periode paket aktif dan terjadwal dihentikan; invoice dan rekam medis tetap tersimpan. Refund perlu diproses terpisah.</p>
            <form method="POST" action="{{ route('platform.subscription-grants.store', $clinic) }}" class="mt-5 space-y-4">
                @csrf
                <input type="hidden" name="plan_code" value="free">
                <div><label class="clinic-label" for="free_reason">Alasan downgrade</label><textarea id="free_reason" name="reason" class="clinic-input min-h-24" maxlength="1000" required>{{ old('plan_code') === 'free' ? old('reason') : '' }}</textarea><x-input-error :messages="$errors->get('plan_code')" class="mt-2" /><x-input-error :messages="$errors->get('reason')" class="mt-2" /></div>
                <x-clinic-button variant="danger">Terapkan Free sekarang</x-clinic-button>
            </form>
        </section>
    @endif
</x-app-layout>
