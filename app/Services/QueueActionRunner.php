<?php

namespace App\Services;

use App\Models\Clinic;
use App\Models\Queue;
use App\Models\QueueActionRequest;
use App\Models\User;
use App\Services\Edge\EdgeOutbox;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Menjalankan aksi antrean (check-in, call, skip, ...) secara idempotent.
 * Request yang diulang dengan Idempotency-Key yang sama tidak mengubah
 * status dua kali, melainkan mengembalikan hasil pertama.
 * Saat Edge Mode aktif, setiap aksi yang berhasil juga dicatat ke outbox.
 */
class QueueActionRunner
{
    public function __construct(private EdgeOutbox $outbox) {}

    /**
     * @param  Closure(): Queue  $apply
     * @return array{message: string, replayed: bool}
     */
    public function run(Queue $queue, User $actor, string $action, ?string $idempotencyKey, string $message, Closure $apply, array $payload = []): array
    {
        if ($idempotencyKey !== null && ($existing = $this->find($queue->clinic_id, $idempotencyKey))) {
            return $this->replay($existing, $queue, $action);
        }

        try {
            return DB::transaction(function () use ($queue, $actor, $action, $idempotencyKey, $message, $apply, $payload): array {
                // Urutan kunci sama dengan QueueWorkflowService: klinik dulu, lalu antrean.
                Clinic::query()->lockForUpdate()->findOrFail($queue->clinic_id);
                $baseStatus = Queue::query()->lockForUpdate()->findOrFail($queue->id)->status;

                $updated = $apply();

                if ($idempotencyKey !== null) {
                    QueueActionRequest::query()->create([
                        'clinic_id' => $queue->clinic_id,
                        'queue_id' => $queue->id,
                        'user_id' => $actor->id,
                        'idempotency_key' => $idempotencyKey,
                        'action' => $action,
                        'response_message' => $message,
                    ]);
                }

                if (config('edge.enabled')) {
                    $this->outbox->record($updated, $action, $baseStatus, $updated->status, $actor, $payload);
                }

                return ['message' => $message, 'replayed' => false];
            }, 3);
        } catch (ValidationException|UniqueConstraintViolationException $exception) {
            // Request kembar yang kalah balapan: kembalikan hasil request pertama.
            if ($idempotencyKey !== null && ($existing = $this->find($queue->clinic_id, $idempotencyKey))) {
                return $this->replay($existing, $queue, $action);
            }

            throw $exception;
        }
    }

    private function find(int $clinicId, string $key): ?QueueActionRequest
    {
        return QueueActionRequest::query()
            ->where('clinic_id', $clinicId)
            ->where('idempotency_key', $key)
            ->first();
    }

    /** @return array{message: string, replayed: bool} */
    private function replay(QueueActionRequest $existing, Queue $queue, string $action): array
    {
        if ($existing->queue_id !== $queue->id || $existing->action !== $action) {
            throw new ConflictHttpException('Idempotency-Key ini sudah dipakai untuk aksi antrean lain.');
        }

        return ['message' => $existing->response_message, 'replayed' => true];
    }
}
