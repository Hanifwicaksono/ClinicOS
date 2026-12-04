<?php

namespace App\Services\Edge;

use App\Models\Clinic;
use App\Models\EdgeNode;
use App\Models\EdgeSyncReceipt;
use App\Models\Queue;
use App\Models\User;
use App\Services\QueueWorkflowService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sisi cloud: menerapkan operasi dari Edge Node.
 * - idempotent: idempotency_key yang sama hanya diterapkan sekali
 * - aman: antrean dan user harus milik klinik Edge Node tersebut
 * - conflict: bila status cloud sudah berubah dari base_status Edge
 */
class EdgeSyncReceiver
{
    private const ACTIONS = ['check-in', 'call', 'skip', 'return', 'cancel', 'no-show'];

    public function __construct(private QueueWorkflowService $workflow) {}

    /** @return array<string, mixed> */
    public function apply(EdgeNode $node, array $operation): array
    {
        $key = (string) ($operation['idempotency_key'] ?? '');

        if ($receipt = EdgeSyncReceipt::query()->where('idempotency_key', $key)->first()) {
            return $this->duplicate($receipt, $node);
        }

        $result = $this->evaluate($node, $operation);

        try {
            EdgeSyncReceipt::query()->create([
                'edge_node_id' => $node->id,
                'idempotency_key' => $key,
                'action' => (string) ($operation['action'] ?? ''),
                'entity_id' => (int) ($operation['entity_id'] ?? 0),
                'outcome' => $result['outcome'],
                'response' => $result,
            ]);
        } catch (UniqueConstraintViolationException) {
            return $this->duplicate(EdgeSyncReceipt::query()->where('idempotency_key', $key)->firstOrFail(), $node);
        }

        return $result;
    }

    /** @return array<string, mixed> */
    private function evaluate(EdgeNode $node, array $operation): array
    {
        $key = (string) ($operation['idempotency_key'] ?? '');
        $action = (string) ($operation['action'] ?? '');

        if ($key === '' || ($operation['entity_type'] ?? null) !== 'queue' || ! in_array($action, self::ACTIONS, true)) {
            return $this->result($key, 'rejected', 'Format operasi tidak dikenali.');
        }

        $queue = Queue::query()->where('clinic_id', $node->clinic_id)->find((int) ($operation['entity_id'] ?? 0));
        $actor = User::query()->where('clinic_id', $node->clinic_id)->find((int) ($operation['user_id'] ?? 0));

        if ($queue === null || $actor === null) {
            return $this->result($key, 'rejected', 'Antrean atau petugas tidak terdaftar di klinik Edge Node ini.');
        }

        return DB::transaction(function () use ($key, $action, $operation, $queue, $actor): array {
            // Urutan kunci sama dengan QueueWorkflowService: klinik dulu, lalu antrean.
            Clinic::query()->lockForUpdate()->findOrFail($queue->clinic_id);
            $current = Queue::query()->lockForUpdate()->findOrFail($queue->id);

            if ($current->status->value === ($operation['target_status'] ?? null)) {
                return $this->result($key, 'applied', 'Status cloud sudah sama dengan Edge.', $current->status->value);
            }

            if ($current->status->value !== ($operation['base_status'] ?? null)) {
                return $this->result($key, 'conflict', "Di cloud antrean {$current->display_number} sudah berstatus {$current->status->label()}.", $current->status->value);
            }

            try {
                $updated = match ($action) {
                    'check-in' => $this->workflow->checkIn($current, $actor),
                    'call' => $this->workflow->call($current, $actor),
                    'skip' => $this->workflow->skip($current, $actor),
                    'return' => $this->workflow->returnToWaiting($current, $actor),
                    'cancel' => $this->workflow->cancel($current, $actor, $operation['payload']['reason'] ?? null),
                    'no-show' => $this->workflow->markNoShow($current, $actor),
                };
            } catch (ValidationException $exception) {
                return $this->result($key, 'conflict', collect($exception->errors())->flatten()->first() ?? 'Aksi tidak valid di cloud.', $current->fresh()->status->value);
            }

            return $this->result($key, 'applied', 'Diterapkan di cloud.', $updated->status->value);
        }, 3);
    }

    /** @return array<string, mixed> */
    private function duplicate(EdgeSyncReceipt $receipt, EdgeNode $node): array
    {
        if ($receipt->edge_node_id !== $node->id) {
            return $this->result($receipt->idempotency_key, 'rejected', 'Idempotency key milik Edge Node lain.');
        }

        return [...$receipt->response, 'outcome' => $receipt->outcome === 'applied' ? 'duplicate' : $receipt->outcome];
    }

    /** @return array<string, mixed> */
    private function result(string $key, string $outcome, string $message, ?string $cloudStatus = null): array
    {
        return ['idempotency_key' => $key, 'outcome' => $outcome, 'message' => $message, 'cloud_status' => $cloudStatus];
    }
}
