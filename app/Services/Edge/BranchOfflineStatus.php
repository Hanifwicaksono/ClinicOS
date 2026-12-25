<?php

namespace App\Services\Edge;

use App\Models\ClinicBranch;
use App\Models\EdgeNode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Cloud side: one plain-language state per branch, from the last report of its PC.
 */
class BranchOfflineStatus
{
    /** A PC syncs every minute; this long without a word means it is off or cut off. */
    public const QUIET_MINUTES = 10;

    /**
     * @return Collection<int, array{branch: ClinicBranch, node: EdgeNode|null, state: string, title: string, detail: string|null, reasons: list<string>, lan_urls: list<string>}>
     */
    public function forClinic(int $clinicId): Collection
    {
        $nodes = EdgeNode::query()->where('clinic_id', $clinicId)->where('is_active', true)->get()->keyBy('clinic_branch_id');

        return ClinicBranch::query()->where('clinic_id', $clinicId)->where('is_active', true)->orderBy('code')->get()
            ->map(fn (ClinicBranch $branch): array => ['branch' => $branch, 'node' => $node = $nodes->get($branch->id), ...$this->describe($node)]);
    }

    /** @return array{state: string, title: string, detail: string|null, reasons: list<string>, lan_urls: list<string>} */
    private function describe(?EdgeNode $node): array
    {
        $status = $node?->status ?? [];
        $base = ['detail' => null, 'reasons' => [], 'lan_urls' => $status['lan_urls'] ?? []];
        $reportedAt = isset($status['reported_at']) ? CarbonImmutable::parse($status['reported_at']) : null;

        return match (true) {
            $node === null => [...$base, 'state' => 'none', 'title' => 'Belum ada PC cabang', 'detail' => 'Cabang ini memakai cloud saja; tanpa internet, pelayanan berhenti.'],
            $reportedAt === null => [...$base, 'state' => 'waiting', 'title' => 'Menunggu PC terhubung', 'detail' => 'PC sudah terdaftar dan belum mengirim laporan pertama.'],
            $reportedAt->lt(now()->subMinutes(self::QUIET_MINUTES)) => [...$base, 'state' => 'quiet', 'title' => 'Tidak sinkron sejak '.$reportedAt->diffForHumans(), 'detail' => 'PC mati, internet cabang putus, atau layanan ClinicOS di PC berhenti. Pelayanan di cabang tetap bisa berjalan bila PC menyala.'],
            ($status['snapshot_progress'] ?? 0) < 100 => [...$base, 'state' => 'copying', 'title' => 'Menyalin data '.$status['snapshot_progress'].'%', 'detail' => 'Data klinik sedang disalin ke PC. Biarkan PC menyala.'],
            ($status['level'] ?? 'green') !== 'green' => [...$base, 'state' => $status['level'], 'title' => 'Perlu perhatian', 'reasons' => $status['reasons'] ?? []],
            default => [...$base, 'state' => 'ready', 'title' => 'Siap', 'detail' => 'Cabang tetap bisa melayani pasien saat internet mati.'],
        };
    }
}
