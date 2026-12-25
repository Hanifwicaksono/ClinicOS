<x-guest-layout>
    <div class="mx-auto w-full max-w-md" data-edge-connect>
        <h1 class="text-2xl font-extrabold text-clinic-950">Hubungkan PC ini</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">PC ini akan menjadi PC cabang: staf cabang membuka ClinicOS lewat PC ini, dan pelayanan tetap jalan saat internet mati.</p>

        @if ($pending === null)
            <form method="POST" action="{{ route('edge.connect.login') }}" class="mt-6 space-y-4">
                @csrf
                <p class="text-sm text-slate-700">Masuk dengan akun <strong>admin klinik</strong> di {{ $cloudUrl ?: 'cloud' }}. Password tidak disimpan di PC ini.</p>
                <div>
                    <x-input-label for="email" value="Email" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email')" required autofocus autocomplete="username" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="password" value="Password" />
                    <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" required autocomplete="current-password" />
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>
                <x-primary-button class="w-full justify-center">Lanjut</x-primary-button>
            </form>
        @else
            <form method="POST" action="{{ route('edge.connect.register') }}" class="mt-6 space-y-4">
                @csrf
                <fieldset>
                    <legend class="text-sm font-bold text-slate-900">Pilih cabang tempat PC ini dipasang ({{ $pending['clinic_name'] }})</legend>
                    <div class="mt-3 space-y-2">
                        @foreach ($pending['branches'] as $branch)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 has-[:checked]:border-clinic-500 has-[:checked]:bg-clinic-50">
                                <input type="radio" name="branch_id" value="{{ $branch['id'] }}" class="mt-1" required @checked(old('branch_id', count($pending['branches']) === 1 ? $branch['id'] : null) == $branch['id'])>
                                <span>
                                    <span class="font-bold text-slate-900">{{ $branch['name'] }}</span> <span class="text-xs text-slate-500">{{ $branch['code'] }}</span>
                                    @if ($branch['pc_name'])<span class="mt-1 block text-xs text-amber-800">Sudah memakai PC "{{ $branch['pc_name'] }}"</span>@endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('branch_id')" class="mt-2" />
                </fieldset>
                @if (collect($pending['branches'])->whereNotNull('pc_name')->isNotEmpty())
                    <label class="flex items-start gap-3 text-sm text-slate-700">
                        <input type="checkbox" name="replace" value="1" class="mt-1" @checked(old('replace'))>
                        <span>Ganti PC lama di cabang itu. PC lama tidak bisa sinkron lagi; data yang belum terkirim dari PC lama akan hilang.</span>
                    </label>
                    <x-input-error :messages="$errors->get('replace')" />
                @endif
                <x-primary-button class="w-full justify-center">Hubungkan</x-primary-button>
            </form>
            <form method="POST" action="{{ route('edge.connect.cancel') }}" class="mt-3 text-center">
                @csrf
                <button type="submit" class="text-sm font-bold text-clinic-600 hover:text-clinic-700">Masuk dengan akun lain</button>
            </form>
        @endif

        <p class="mt-8 text-xs leading-5 text-slate-500">Masuk dengan Google atau tidak punya password? Buat <strong>kode pasang PC</strong> di cloud (menu Mode offline → Cara lain), lalu minta teknisi memakai kode itu.</p>
    </div>
</x-guest-layout>
