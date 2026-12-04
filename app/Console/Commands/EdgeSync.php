<?php

namespace App\Console\Commands;

use App\Services\Edge\EdgeSyncAgent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('edge:sync')]
#[Description('Kirim backlog transaksi Edge Node ke cloud (dijalankan scheduler tiap menit).')]
class EdgeSync extends Command
{
    public function handle(EdgeSyncAgent $agent): int
    {
        if (! config('edge.enabled')) {
            $this->warn('EDGE_MODE tidak aktif di mesin ini.');

            return self::SUCCESS;
        }

        $stats = $agent->run();
        $wan = match ($stats['wan']) {
            true => 'terhubung',
            false => 'terputus',
            default => 'tidak dicek',
        };

        $this->table(['Dipulihkan', 'Dikirim', 'Sinkron', 'Konflik', 'Gagal', 'Dicoba ulang', 'WAN'], [[
            $stats['recovered'], $stats['sent'], $stats['synced'], $stats['conflicts'], $stats['failed'], $stats['retried'], $wan,
        ]]);

        return self::SUCCESS;
    }
}
