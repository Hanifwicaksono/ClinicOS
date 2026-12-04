<x-app-layout>
    <x-slot name="header">
        <div class="flex w-full flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-clinic-600">Resilient Edge Mode</p>
                <h1 class="mt-1 text-xl font-extrabold text-clinic-950">Sinkronisasi Edge</h1>
            </div>
            @if($edgeEnabled)
                <form method="POST" action="{{ route('edge.sync.run') }}">
                    @csrf
                    <x-clinic-button variant="primary">Sinkronkan sekarang</x-clinic-button>
                </form>
            @endif
        </div>
    </x-slot>

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <x-edge.connection-indicator :mode="$edgeEnabled ? 'edge' : 'cloud'" :wan-online="$wanOnline" :last-contact-at="$lastContactAt" :status-url="route('edge.status')" />
        <x-edge.pending-sync-badge :pending="$summary['pending']" :conflict="$summary['conflict']" :stale="$summary['is_stale']" />
    </div>

    @unless($edgeEnabled)
        <div class="mb-6 rounded-2xl border border-slate-200 bg-white px-5 py-4 text-sm text-slate-600">
            Server ini berjalan dalam mode cloud. Riwayat di bawah hanya terisi pada mesin Edge Node di LAN klinik.
        </div>
    @endunless

    <div class="mb-8 grid grid-cols-2 gap-3 lg:grid-cols-5">
        @foreach([
            ['Menunggu sinkron', $summary['pending']],
            ['Konflik', $summary['conflict']],
            ['Gagal', $summary['failed']],
            ['Tersinkron hari ini', $summary['synced_today']],
            ['Sinkron terakhir', $summary['last_synced_at']?->diffForHumans() ?? '—'],
        ] as [$label, $value])
            <div class="clinic-card p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">{{ $label }}</p>
                <p class="mt-2 text-2xl font-extrabold text-clinic-950">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    @if($conflicts->isNotEmpty())
        <section class="mb-8" aria-labelledby="edge-conflicts">
            <h2 id="edge-conflicts" class="mb-3 text-lg font-extrabold text-clinic-950">Perlu diselesaikan</h2>
            <div class="grid gap-4 lg:grid-cols-2">
                @foreach($conflicts as $operation)
                    <x-edge.conflict-card :operation="$operation" />
                @endforeach
            </div>
        </section>
    @endif

    <section aria-labelledby="edge-history">
        <h2 id="edge-history" class="mb-3 text-lg font-extrabold text-clinic-950">Riwayat sinkronisasi</h2>
        <x-edge.sync-history-table :operations="$operations" />
    </section>
</x-app-layout>
