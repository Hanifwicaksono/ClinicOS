<?php

namespace App\Services\Edge;

use App\Models\EdgeSyncOperation;
use Carbon\CarbonImmutable;

/**
 * Menghitung kondisi sinkronisasi Edge per klinik untuk badge, halaman
 * Sinkronisasi, dan endpoint status yang dipolling Staff Web.
 */
class PendingSyncCounter
{
    public function __construct(private EdgeConnectionState $connection) {}

    /** @return array{pending: int, conflict: int, failed: int, oldest_pending_at: ?CarbonImmutable, last_synced_at: ?CarbonImmutable, is_stale: bool, needs_attention: bool} */
    public function forClinic(int $clinicId): array
    {
        $counts = EdgeSyncOperation::query()
            ->where('clinic_id', $clinicId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        // Only a node has unsent changes; on the cloud every write is already where it belongs.
        $unsent = config('edge.enabled') ? EdgeSyncAgent::unsent()->where('clinic_id', $clinicId) : null;
        $pending = $unsent ? $unsent->clone()->distinct()->count('row_uuid') : 0;
        $oldestPending = $unsent?->min('created_at');

        $conflict = (int) ($counts[EdgeSyncOperation::CONFLICT] ?? 0);
        $failed = (int) ($counts[EdgeSyncOperation::FAILED] ?? 0);
        $oldestPendingAt = $oldestPending ? CarbonImmutable::parse($oldestPending) : null;
        $isStale = $oldestPendingAt !== null && $oldestPendingAt->lt(now()->subSeconds(config('edge.stale_after_seconds')));

        return [
            'pending' => $pending,
            'conflict' => $conflict,
            'failed' => $failed,
            'oldest_pending_at' => $oldestPendingAt,
            'last_synced_at' => $this->connection->lastSyncedAt(),
            'is_stale' => $isStale,
            'needs_attention' => $conflict > 0 || $failed > 0 || $isStale,
        ];
    }
}
