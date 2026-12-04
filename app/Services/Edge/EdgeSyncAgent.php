<?php

namespace App\Services\Edge;

use App\Models\EdgeSyncOperation;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Sync Agent di Edge Node: mengirim backlog transaksi ke cloud secara
 * idempotent. Kiriman yang gagal dicoba ulang dengan jeda bertahap,
 * operasi yang macet di status SENDING dipulihkan otomatis.
 */
class EdgeSyncAgent
{
    public function __construct(private EdgeConnectionState $connection) {}

    /** @return array{recovered: int, sent: int, synced: int, conflicts: int, failed: int, retried: int, wan: bool|null} */
    public function run(): array
    {
        $stats = ['recovered' => $this->recoverStuckOperations(), 'sent' => 0, 'synced' => 0, 'conflicts' => 0, 'failed' => 0, 'retried' => 0, 'wan' => null];

        $operations = $this->claimBatch();

        if ($operations->isEmpty()) {
            $stats['wan'] = $this->ping();

            return $stats;
        }

        $stats['sent'] = $operations->count();
        $body = json_encode(['operations' => $operations->map(fn (EdgeSyncOperation $operation) => [
            'idempotency_key' => $operation->idempotency_key,
            'entity_type' => $operation->entity_type,
            'entity_id' => $operation->entity_id,
            'action' => $operation->action,
            'base_status' => $operation->base_status,
            'target_status' => $operation->target_status,
            'user_id' => $operation->user_id,
            'payload' => $operation->payload,
            'occurred_at' => $operation->created_at?->toIso8601String(),
        ])->values()], JSON_THROW_ON_ERROR);

        try {
            $timestamp = now()->getTimestamp();
            $response = Http::timeout(config('edge.http_timeout'))
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-Edge-Node' => (string) config('edge.node_key'),
                    'X-Edge-Timestamp' => (string) $timestamp,
                    'X-Edge-Signature' => EdgeSignature::sign((string) config('edge.node_secret'), $timestamp, $body),
                ])
                ->withBody($body, 'application/json')
                ->post(config('edge.cloud_url').'/edge-sync/push');
        } catch (ConnectionException $exception) {
            $this->connection->markWan(false);
            $stats['retried'] = $this->retryLater($operations, 'WAN tidak tersedia: '.$exception->getMessage());
            $stats['wan'] = false;

            return $stats;
        }

        $this->connection->markWan(true);
        $stats['wan'] = true;

        if (! $response->successful()) {
            $reason = match ($response->status()) {
                401, 403 => 'Ditolak cloud: identitas atau tanda tangan Edge Node tidak valid.',
                default => 'Cloud membalas HTTP '.$response->status().'.',
            };
            $stats['retried'] = $this->retryLater($operations, $reason);

            return $stats;
        }

        $results = collect($response->json('results', []))->keyBy('idempotency_key');

        foreach ($operations as $operation) {
            $result = $results->get($operation->idempotency_key);

            if ($result === null) {
                $stats['retried'] += $this->retryLater(collect([$operation]), 'Cloud tidak mengembalikan hasil untuk operasi ini.');

                continue;
            }

            match ($result['outcome'] ?? null) {
                'applied', 'duplicate' => $this->markSynced($operation, $result, $stats),
                'conflict' => $this->markConflict($operation, $result, $stats),
                default => $this->markFailed($operation, $result, $stats),
            };
        }

        $this->connection->markSynced();

        return $stats;
    }

    /** Operasi yang tertahan di SENDING (mis. proses mati di tengah) dikembalikan ke PENDING. */
    public function recoverStuckOperations(): int
    {
        return EdgeSyncOperation::query()
            ->where('status', EdgeSyncOperation::SENDING)
            ->where('sending_started_at', '<', now()->subSeconds(config('edge.sending_timeout_seconds')))
            ->update(['status' => EdgeSyncOperation::PENDING, 'available_at' => now(), 'last_error' => 'Dipulihkan setelah pengiriman terputus.']);
    }

    /** @return Collection<int, EdgeSyncOperation> */
    private function claimBatch(): Collection
    {
        return DB::transaction(function (): Collection {
            $operations = EdgeSyncOperation::query()
                ->where('status', EdgeSyncOperation::PENDING)
                ->where(fn ($query) => $query->whereNull('available_at')->orWhere('available_at', '<=', now()))
                ->orderBy('id')
                ->limit(config('edge.batch_size'))
                ->lockForUpdate()
                ->get();

            if ($operations->isNotEmpty()) {
                $claimed = ['status' => EdgeSyncOperation::SENDING, 'sending_started_at' => now()];
                EdgeSyncOperation::query()->whereKey($operations->modelKeys())->update($claimed);

                // Samakan model di memori dengan database, supaya perubahan
                // berikutnya (mis. kembali ke PENDING) benar-benar tersimpan.
                $operations->each(fn (EdgeSyncOperation $operation) => $operation->forceFill($claimed)->syncOriginal());
            }

            return $operations;
        });
    }

    /** @param Collection<int, EdgeSyncOperation> $operations */
    private function retryLater(Collection $operations, string $reason): int
    {
        foreach ($operations as $operation) {
            $attempts = $operation->attempts + 1;
            $giveUp = $attempts >= config('edge.max_attempts');

            $operation->update([
                'attempts' => $attempts,
                'status' => $giveUp ? EdgeSyncOperation::FAILED : EdgeSyncOperation::PENDING,
                'available_at' => now()->addSeconds(min(900, 15 * (2 ** ($attempts - 1)))),
                'sending_started_at' => null,
                'last_error' => $reason,
            ]);
        }

        return $operations->count();
    }

    private function markSynced(EdgeSyncOperation $operation, array $result, array &$stats): void
    {
        $operation->update([
            'status' => EdgeSyncOperation::SYNCED,
            'attempts' => $operation->attempts + 1,
            'synced_at' => now(),
            'cloud_status' => $result['cloud_status'] ?? $operation->target_status,
            'sending_started_at' => null,
            'last_error' => null,
        ]);
        $stats['synced']++;
    }

    private function markConflict(EdgeSyncOperation $operation, array $result, array &$stats): void
    {
        $operation->update([
            'status' => EdgeSyncOperation::CONFLICT,
            'attempts' => $operation->attempts + 1,
            'cloud_status' => $result['cloud_status'] ?? null,
            'sending_started_at' => null,
            'last_error' => $result['message'] ?? 'Status di cloud berbeda dengan Edge.',
        ]);
        $stats['conflicts']++;
    }

    private function markFailed(EdgeSyncOperation $operation, array $result, array &$stats): void
    {
        $operation->update([
            'status' => EdgeSyncOperation::FAILED,
            'attempts' => $operation->attempts + 1,
            'sending_started_at' => null,
            'last_error' => $result['message'] ?? 'Operasi ditolak cloud.',
        ]);
        $stats['failed']++;
    }

    private function ping(): ?bool
    {
        if (config('edge.cloud_url') === '') {
            return null;
        }

        try {
            $online = Http::timeout(config('edge.http_timeout'))->get(config('edge.cloud_url').'/up')->successful();
        } catch (ConnectionException) {
            $online = false;
        }

        $this->connection->markWan($online);

        return $online;
    }
}
