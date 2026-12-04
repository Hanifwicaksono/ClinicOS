<?php

namespace App\Services\Edge;

use App\Models\EdgeSyncOperation;
use App\Models\Queue;
use App\Models\User;
use App\QueueStatus;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Recovery conflict di Edge. Petugas memilih:
 * - "cloud": status cloud dianggap benar, antrean lokal disamakan
 * - "retry": aksi Edge dikirim ulang dengan status cloud sebagai dasar baru
 */
class EdgeConflictResolver
{
    public function __construct(private AuditLogger $auditLogger) {}

    public function resolve(EdgeSyncOperation $operation, string $choice, User $actor): EdgeSyncOperation
    {
        return DB::transaction(function () use ($operation, $choice, $actor): EdgeSyncOperation {
            $locked = EdgeSyncOperation::query()->lockForUpdate()->findOrFail($operation->id);

            if (! in_array($locked->status, [EdgeSyncOperation::CONFLICT, EdgeSyncOperation::FAILED], true)) {
                throw ValidationException::withMessages(['operation' => 'Operasi ini sudah tidak perlu diselesaikan.']);
            }

            if ($choice === 'cloud') {
                $cloudStatus = $locked->cloud_status ? QueueStatus::tryFrom($locked->cloud_status) : null;

                if ($cloudStatus === null) {
                    throw ValidationException::withMessages(['operation' => 'Status cloud belum diketahui, kirim ulang terlebih dahulu.']);
                }

                $queue = Queue::query()->where('clinic_id', $locked->clinic_id)->lockForUpdate()->findOrFail($locked->entity_id);
                $previous = $queue->status;
                $queue->update(['status' => $cloudStatus]);
                $this->auditLogger->record($actor, 'edge.conflict_resolved', $queue, [
                    'choice' => 'cloud', 'from' => $previous->value, 'to' => $cloudStatus->value, 'operation' => $locked->idempotency_key,
                ]);

                $locked->update(['status' => EdgeSyncOperation::RESOLVED, 'resolution' => 'cloud', 'resolved_at' => now(), 'resolved_by' => $actor->id]);

                return $locked;
            }

            // Kirim ulang: dasar status diganti dengan status cloud terakhir.
            $locked->update([
                'status' => EdgeSyncOperation::PENDING,
                'base_status' => $locked->cloud_status ?? $locked->base_status,
                'attempts' => 0,
                'available_at' => now(),
                'resolution' => 'retry',
                'resolved_by' => $actor->id,
            ]);
            $this->auditLogger->record($actor, 'edge.conflict_retried', $locked->queue, ['operation' => $locked->idempotency_key]);

            return $locked;
        });
    }
}
