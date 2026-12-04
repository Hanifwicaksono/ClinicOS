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
    /** @return array{pending: int, conflict: int, failed: int, synced_today: int, oldest_pending_at: ?CarbonImmutable, last_synced_at: ?CarbonImmutable, is_stale: bool, needs_attention: bool} */
    public function forClinic(int $clinicId): array
    {
        $counts = EdgeSyncOperation::query()
            ->where('clinic_id', $clinicId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $oldestPending = EdgeSyncOperation::query()
            ->where('clinic_id', $clinicId)
            ->whereIn('status', [EdgeSyncOperation::PENDING, EdgeSyncOperation::SENDING])
            ->min('created_at');

        $lastSynced = EdgeSyncOperation::query()->where('clinic_id', $clinicId)->max('synced_at');

        $syncedToday = EdgeSyncOperation::query()
            ->where('clinic_id', $clinicId)
            ->where('status', EdgeSyncOperation::SYNCED)
            ->where('synced_at', '>=', now()->startOfDay())
            ->count();

        $pending = (int) ($counts[EdgeSyncOperation::PENDING] ?? 0) + (int) ($counts[EdgeSyncOperation::SENDING] ?? 0);
        $conflict = (int) ($counts[EdgeSyncOperation::CONFLICT] ?? 0);
        $failed = (int) ($counts[EdgeSyncOperation::FAILED] ?? 0);
        $oldestPendingAt = $oldestPending ? CarbonImmutable::parse($oldestPending) : null;
        $isStale = $oldestPendingAt !== null && $oldestPendingAt->lt(now()->subSeconds(config('edge.stale_after_seconds')));

        return [
            'pending' => $pending,
            'conflict' => $conflict,
            'failed' => $failed,
            'synced_today' => $syncedToday,
            'oldest_pending_at' => $oldestPendingAt,
            'last_synced_at' => $lastSynced ? CarbonImmutable::parse($lastSynced) : null,
            'is_stale' => $isStale,
            'needs_attention' => $conflict > 0 || $failed > 0 || $isStale,
        ];
    }
}
