@php($tones = [
    'none' => ['border-slate-200 bg-white', 'bg-slate-300'],
    'waiting' => ['border-slate-200 bg-white', 'bg-slate-400'],
    'copying' => ['border-sky-200 bg-sky-50', 'bg-sky-500'],
    'ready' => ['border-emerald-200 bg-emerald-50', 'bg-emerald-500'],
    'yellow' => ['border-amber-300 bg-amber-50', 'bg-amber-400'],
    'red' => ['border-red-300 bg-red-50', 'bg-red-600'],
    'quiet' => ['border-red-300 bg-red-50', 'bg-red-600'],
])
@foreach ($branches as $item)
    @php([$card, $dot] = $tones[$item['state']])
    <section class="rounded-2xl border p-5 {{ $card }}" data-offline-branch="{{ $item['branch']->code }}" data-offline-state="{{ $item['state'] }}">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-slate-500">{{ $item['branch']->code }}</p>
                <h2 class="text-lg font-extrabold text-clinic-950">{{ $item['branch']->name }}</h2>
            </div>
            <p class="flex items-center gap-2 font-bold text-slate-900"><span class="h-3 w-3 rounded-full {{ $dot }}" aria-hidden="true"></span>{{ $item['title'] }}</p>
        </div>
        @if ($item['detail'])<p class="mt-2 text-sm text-slate-700">{{ $item['detail'] }}</p>@endif
        @if ($item['reasons'])
            <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-slate-800">@foreach ($item['reasons'] as $reason)<li>{{ $reason }}</li>@endforeach</ul>
        @endif
        @if ($item['node'])
            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                <div><dt class="font-bold text-slate-600">PC</dt><dd>{{ $item['node']->name }}</dd></div>
                <div><dt class="font-bold text-slate-600">Alamat di jaringan cabang</dt><dd class="font-mono">{{ implode(' / ', $item['lan_urls']) ?: '-' }}</dd></div>
                <div><dt class="font-bold text-slate-600">Laporan terakhir</dt><dd>{{ $item['node']->last_seen_at?->diffForHumans() ?? 'Belum ada' }}</dd></div>
            </dl>
            <form method="POST" action="{{ route('admin.branches.edge-revoke', $item['branch']) }}" class="mt-4" onsubmit="return confirm(@js('Cabut PC '.$item['node']->name.'? PC itu tidak bisa lagi mengirim atau menarik data.'))">
                @csrf
                <button type="submit" class="text-sm font-bold text-red-700 hover:text-red-800">Cabut PC<span class="sr-only"> {{ $item['branch']->name }}</span></button>
            </form>
        @else
            <details class="mt-4 text-sm">
                <summary class="cursor-pointer font-bold text-clinic-700">Cara lain: kode pasang PC</summary>
                <p class="mt-2 text-slate-700">Untuk teknisi yang memasang dengan perintah, atau owner yang login dengan Google.</p>
                <form method="POST" action="{{ route('admin.branches.edge-code', $item['branch']) }}" class="mt-2">
                    @csrf
                    <button type="submit" class="font-bold text-clinic-600 hover:text-clinic-700">Buat kode pasang PC<span class="sr-only"> {{ $item['branch']->name }}</span></button>
                </form>
            </details>
        @endif
    </section>
@endforeach
