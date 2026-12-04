<?php

namespace App\Services\Edge;

use App\Models\EdgeSyncOperation;
use App\Models\Queue;
use App\Models\User;
use App\QueueStatus;
use Illuminate\Support\Str;

/**
 * Backlog transaksi di Edge Node. Setiap aksi yang sudah diterapkan di
 * database lokal disimpan di sini sampai Sync Agent berhasil mengirimnya.
 */
class EdgeOutbox
{
    public function record(Queue $queue, string $action, QueueStatus $baseStatus, QueueStatus $targetStatus, ?User $actor, array $payload = []): EdgeSyncOperation
    {
        return EdgeSyncOperation::query()->create([
            'clinic_id' => $queue->clinic_id,
            'user_id' => $actor?->id,
            'idempotency_key' => (string) Str::uuid(),
            'entity_type' => 'queue',
            'entity_id' => $queue->id,
            'action' => $action,
            'payload' => $payload ?: null,
            'base_status' => $baseStatus->value,
            'target_status' => $targetStatus->value,
            'status' => EdgeSyncOperation::PENDING,
            'available_at' => now(),
        ]);
    }
}
