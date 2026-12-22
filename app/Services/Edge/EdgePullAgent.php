<?php

namespace App\Services\Edge;

use Illuminate\Http\Client\ConnectionException;
use RuntimeException;

/**
 * Edge side of the pull, run by `edge:sync` every minute. A new node first copies its clinic table by table
 * (resumable, with progress for the screen), then follows the cloud's change feed from where the copy began.
 */
class EdgePullAgent
{
    /** Leave room before the next scheduler minute; the next run resumes where this one stopped. */
    private const TIME_BUDGET_SECONDS = 45;

    public function __construct(private EdgePullApplier $applier, private EdgeConnectionState $connection, private EdgeCloudClient $cloud) {}

    /**
     * @return array{snapshot_progress: int, pulled: int, applied: int, skipped: int, wan: bool, error: string|null}
     */
    public function run(): array
    {
        $stats = $this->runOnce();
        // Kept for the status page, which shows why a node that is online still does not sync.
        EdgeState::put('pull_error', $stats['error']);

        return $stats;
    }

    /** @return array<string, mixed> */
    private function runOnce(): array
    {
        $startedAt = microtime(true);
        $stats = ['snapshot_progress' => self::snapshotProgress(), 'pulled' => 0, 'applied' => 0, 'skipped' => 0, 'wan' => true, 'error' => null];
        $inBudget = fn (): bool => microtime(true) - $startedAt < self::TIME_BUDGET_SECONDS;

        try {
            while (! EdgeState::get('snapshot_done', false) && $inBudget()) {
                $this->copyNextSnapshotPage($stats);
            }

            while (EdgeState::get('snapshot_done', false) && $inBudget()) {
                if (! $this->pullNextChanges($stats)) {
                    break;
                }
            }
        } catch (ConnectionException) {
            $this->connection->markWan(false);
            $stats['wan'] = false;

            return $stats;
        } catch (RuntimeException $exception) {
            $this->connection->markWan(true);
            $stats['error'] = $exception->getMessage();

            return $stats;
        }

        $this->connection->markWan(true);
        $this->connection->markSynced();
        $stats['snapshot_progress'] = self::snapshotProgress();

        return $stats;
    }

    /**
     * Share of tables already copied, 0–100, shown while a new node prepares its data.
     */
    public static function snapshotProgress(): int
    {
        if (EdgeState::get('snapshot_done', false)) {
            return 100;
        }

        return (int) floor(100 * EdgeState::get('snapshot_table_index', 0) / count(self::snapshotTables()));
    }

    /** @param array{pulled: int, applied: int, skipped: int} $stats */
    private function copyNextSnapshotPage(array &$stats): void
    {
        $tables = self::snapshotTables();
        $index = (int) EdgeState::get('snapshot_table_index', 0);
        $afterId = (int) EdgeState::get('snapshot_after_id', 0);

        $page = $this->post('/edge-sync/snapshot', ['table' => $tables[$index], 'after_id' => $afterId]);
        $this->count($stats, $page['rows'], $this->applier->apply($page['rows']));

        // The feed resumes from the oldest cursor any page reported, so nothing changed during the copy is lost.
        EdgeState::put('pull_cursor', min((int) EdgeState::get('pull_cursor', PHP_INT_MAX), (int) $page['cursor']));

        if (! $page['done']) {
            EdgeState::put('snapshot_after_id', (int) $page['next_after_id']);

            return;
        }

        EdgeState::put('snapshot_after_id', 0);
        EdgeState::put('snapshot_table_index', $index + 1);

        if ($index + 1 >= count($tables)) {
            EdgeState::put('snapshot_done', true);
        }
    }

    /**
     * @param  array{pulled: int, applied: int, skipped: int}  $stats
     * @return bool whether more changes are waiting
     */
    private function pullNextChanges(array &$stats): bool
    {
        $page = $this->post('/edge-sync/pull', ['cursor' => (int) EdgeState::get('pull_cursor', 0)]);
        $this->count($stats, $page['changes'], $this->applier->apply($page['changes']));
        EdgeState::put('pull_cursor', (int) $page['next_cursor']);

        return (bool) $page['has_more'];
    }

    /**
     * @param  array{pulled: int, applied: int, skipped: int}  $stats
     * @param  array{applied: int, skipped: int}  $result
     */
    private function count(array &$stats, array $items, array $result): void
    {
        $stats['pulled'] += count($items);
        $stats['applied'] += $result['applied'];
        $stats['skipped'] += $result['skipped'];
    }

    /** @return array<string, mixed> */
    private function post(string $path, array $payload): array
    {
        $response = $this->cloud->post($path, $payload);

        if (! $response->successful()) {
            throw new RuntimeException($response->json('message') ?? "Cloud membalas HTTP {$response->status()} untuk {$path}.");
        }

        return $response->json();
    }

    /**
     * @return list<string>
     */
    private static function snapshotTables(): array
    {
        return array_values(array_intersect(SyncRegistry::applyOrder(), SyncRegistry::pulledTables()));
    }
}
