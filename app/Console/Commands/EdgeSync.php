<?php

namespace App\Console\Commands;

use App\Services\Edge\EdgeHeartbeat;
use App\Services\Edge\EdgePullAgent;
use App\Services\Edge\EdgeSyncAgent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('edge:sync')]
#[Description('Kirim perubahan Edge Node ke cloud lalu tarik data klinik dari cloud (dijalankan scheduler tiap menit).')]
class EdgeSync extends Command
{
    public function handle(EdgeSyncAgent $agent, EdgePullAgent $pullAgent, EdgeHeartbeat $heartbeat): int
    {
        if (! config('edge.enabled')) {
            $this->warn('EDGE_MODE tidak aktif di mesin ini.');

            return self::SUCCESS;
        }

        $push = $agent->run();
        $wan = match ($push['wan']) {
            true => 'terhubung',
            false => 'terputus',
            default => 'tidak ada kiriman',
        };

        $this->table(['Dikirim', 'Diterapkan cloud', 'Konflik', 'Ditolak', 'Foto', 'WAN'], [[
            $push['sent'], $push['applied'], $push['conflicts'], $push['failed'], $push['files'], $wan,
        ]]);

        if ($push['error'] !== null) {
            $this->error($push['error']);
        }

        $pull = $pullAgent->run();
        $this->table(['Data cabang siap', 'Diterima', 'Diterapkan', 'Dilewati'], [[
            $pull['snapshot_progress'].'%', $pull['pulled'], $pull['applied'], $pull['skipped'],
        ]]);

        if ($pull['error'] !== null) {
            $this->error($pull['error']);
        }

        if (! $heartbeat->send()) {
            $this->warn('Laporan kondisi PC ke cloud belum terkirim; dicoba lagi di putaran berikutnya.');
        }

        return self::SUCCESS;
    }
}
