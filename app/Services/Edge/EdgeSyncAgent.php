<?php

namespace App\Services\Edge;

use App\Models\EdgeSyncOperation;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sync Agent di Edge Node: mengirim baris yang diubah di PC cabang (dari sync_changes) ke cloud. Kiriman
 * berbasis isi baris, jadi aman diulang; penanda `pushed_change_id` baru maju setelah cloud menjawab.
 * Hasil yang perlu dicek petugas (konflik, ditolak) dicatat di edge_sync_operations untuk halaman Sinkronisasi.
 */
class EdgeSyncAgent
{
    /**
     * Changes younger than this wait for the next run: an id is taken at insert but visible at commit, so a
     * transaction still open may yet commit an id below the watermark.
     */
    public const SETTLE_SECONDS = 2;

    private const BATCH_SIZE = 200;

    private const TIME_BUDGET_SECONDS = 20;

    public function __construct(private EdgeConnectionState $connection, private SyncRowCodec $codec, private EdgeCloudClient $cloud, private EdgeFileSync $files) {}

    /** @return array{sent: int, applied: int, conflicts: int, failed: int, files: int, wan: bool|null, error: string|null} */
    public function run(): array
    {
        $stats = $this->runOnce();
        // Kept for the status page, which shows why a node that is online still does not sync.
        EdgeState::put('push_error', $stats['error']);

        return $stats;
    }

    /** @return array<string, mixed> */
    private function runOnce(): array
    {
        $stats = ['sent' => 0, 'applied' => 0, 'conflicts' => 0, 'failed' => 0, 'files' => 0, 'wan' => null, 'error' => null];
        $startedAt = microtime(true);

        while (microtime(true) - $startedAt < self::TIME_BUDGET_SECONDS) {
            $changes = self::unsent()->where('created_at', '<=', now()->subSeconds(self::SETTLE_SECONDS))->orderBy('id')->limit(self::BATCH_SIZE)->get();

            if ($changes->isEmpty()) {
                break;
            }

            $rows = $this->rows($changes);

            try {
                $response = $this->cloud->post('/edge-sync/push', ['rows' => $rows]);
            } catch (ConnectionException) {
                $this->connection->markWan(false);
                $stats['wan'] = false;

                return $stats;
            }

            $this->connection->markWan(true);
            $stats['wan'] = true;

            if (! $response->successful()) {
                $stats['error'] = match ($response->status()) {
                    401, 403 => 'Ditolak cloud: identitas atau tanda tangan Edge Node tidak valid.',
                    default => $response->json('message') ?? 'Cloud membalas HTTP '.$response->status().'.',
                };

                return $stats;
            }

            DB::transaction(function () use ($response, $changes, &$stats): void {
                foreach ($response->json('results', []) as $result) {
                    $this->record($result, $changes, $stats);
                }

                EdgeState::put('pushed_change_id', (int) $changes->last()->id);
            });

            $stats['sent'] += count($rows);
            $this->connection->markSynced();

            if ($changes->count() < self::BATCH_SIZE) {
                break;
            }
        }

        // Photos go after the rows naming them, which the cloud checks before it stores a file.
        $stats['files'] = $this->files->uploadPending();

        return $stats;
    }

    /**
     * Changes of this node not yet accepted by the cloud. Cloud-owned tables never travel up.
     */
    public static function unsent(): Builder
    {
        $writable = array_keys(array_filter(SyncRegistry::TABLES, fn (string $owner): bool => $owner !== SyncRegistry::OWNER_CLOUD));

        return DB::table('sync_changes')
            ->where('id', '>', (int) EdgeState::get('pushed_change_id', 0))
            ->whereIn('table_name', $writable);
    }

    /**
     * One travelling row per changed row, with the values its columns had before the first unsent change.
     *
     * @param  Collection<int, object>  $changes
     * @return list<array<string, mixed>>
     */
    private function rows(Collection $changes): array
    {
        return $changes->groupBy(fn (object $change): string => $change->table_name.'|'.$change->row_uuid)
            ->map(function (Collection $rowChanges): array {
                $first = $rowChanges->first();
                $row = DB::table($first->table_name)->where('uuid', $first->row_uuid)->first();

                if ($row === null) {
                    return $this->codec->deletion($first->table_name, $first->row_uuid);
                }

                // A row created in this batch, or before the watermark but unknown to the cloud, travels whole.
                $previous = [];

                foreach ($rowChanges as $change) {
                    if ($change->previous === null) {
                        $previous = null;

                        break;
                    }

                    $previous += json_decode($change->previous, true);
                }

                return [...$this->codec->encode($first->table_name, $row), 'previous' => $previous === null ? null : $this->codec->encodeValues($first->table_name, $previous)];
            })->values()->all();
    }

    /**
     * @param  array{table: string, uuid: string, outcome: string, message: string|null}  $result
     * @param  Collection<int, object>  $changes
     * @param  array{applied: int, conflicts: int, failed: int}  $stats
     */
    private function record(array $result, Collection $changes, array &$stats): void
    {
        if ($result['outcome'] === 'applied') {
            $stats['applied']++;

            return;
        }

        $conflict = $result['outcome'] === 'conflict';
        $stats[$conflict ? 'conflicts' : 'failed']++;
        $change = $changes->first(fn (object $change): bool => $change->table_name === $result['table'] && $change->row_uuid === $result['uuid']);

        EdgeSyncOperation::query()->create([
            'clinic_id' => $change?->clinic_id ?? DB::table('clinics')->value('id'),
            'idempotency_key' => (string) Str::uuid(),
            'entity_type' => $result['table'],
            'entity_id' => (int) DB::table($result['table'])->where('uuid', $result['uuid'])->value('id'),
            'action' => 'sync',
            'payload' => ['uuid' => $result['uuid'], 'columns' => $result['columns'] ?? []],
            'status' => $conflict ? EdgeSyncOperation::CONFLICT : EdgeSyncOperation::FAILED,
            'last_error' => $result['message'],
            'synced_at' => now(),
        ]);
    }
}
