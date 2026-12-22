<?php

namespace App\Services\Edge;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\PermissionRegistrar;

/**
 * Edge side of the pull: writes rows from the cloud into the local database. It writes through the query
 * builder on purpose, so model hooks do not run twice and the rows are not logged as local changes.
 */
class EdgePullApplier
{
    /** @var array<string, array<string, int|null>> */
    private array $ids = [];

    /**
     * @param  list<array{table: string, uuid: string, op: string, data: array<string, mixed>, pivots?: array<string, list<string>>}>  $items
     * @param  bool  $keepUnsentLocal  false on the cloud, which has no unsent changes of its own to protect
     * @return array{applied: int, deleted: int, skipped: int, kept_local: int}
     */
    public function apply(array $items, bool $keepUnsentLocal = true): array
    {
        $stats = ['applied' => 0, 'deleted' => 0, 'skipped' => 0, 'kept_local' => 0];
        $order = array_flip(SyncRegistry::applyOrder());
        $items = array_values(array_filter($items, fn (array $item): bool => isset($order[$item['table']])));
        usort($items, fn (array $a, array $b): int => $order[$a['table']] <=> $order[$b['table']]);

        DB::transaction(function () use ($items, $keepUnsentLocal, &$stats): void {
            $withPivots = [];

            foreach ($items as $item) {
                if ($item['op'] === 'delete' || ($keepUnsentLocal && $this->hasUnsentLocalChange($item))) {
                    continue;
                }

                if ($this->upsert($item)) {
                    $stats['applied']++;
                    $withPivots[] = $item;
                } else {
                    $stats['skipped']++;
                }
            }

            foreach ($withPivots as $item) {
                $this->replacePivots($item);
            }

            $deletions = array_reverse(array_filter($items, fn (array $item): bool => $item['op'] === 'delete'));

            foreach ($deletions as $item) {
                if (($keepUnsentLocal && $this->hasUnsentLocalChange($item))) {
                    continue;
                }

                $stats['deleted'] += DB::table($item['table'])->where('uuid', $item['uuid'])->delete();
            }

            $stats['kept_local'] = count(array_filter($items, fn (array $item): bool => ($keepUnsentLocal && $this->hasUnsentLocalChange($item))));
            $this->resolveDeferred();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $stats;
    }

    /**
     * A branch or shared row this node changed and has not sent yet keeps its local version; the cloud's
     * version is applied after the local change is pushed (Fase 2). Cloud-owned rows always follow the cloud.
     *
     * @param  array{table: string, uuid: string}  $item
     */
    private function hasUnsentLocalChange(array $item): bool
    {
        if ((SyncRegistry::TABLES[$item['table']] ?? null) === SyncRegistry::OWNER_CLOUD) {
            return false;
        }

        return DB::table('sync_changes')
            ->where('id', '>', (int) EdgeState::get('pushed_change_id', 0))
            ->where('table_name', $item['table'])
            ->where('row_uuid', $item['uuid'])
            ->exists();
    }

    /** @param array{table: string, uuid: string, data: array<string, mixed>} $item */
    private function upsert(array $item): bool
    {
        $table = $item['table'];
        $columns = SyncRegistry::columns($table);
        $foreignKeys = SyncRegistry::foreignKeys($table);
        $values = [];
        $deferred = [];

        foreach (array_intersect_key($item['data'], $columns) as $column => $value) {
            if (! isset($foreignKeys[$column]) || $value === null) {
                $values[$column] = $value;

                continue;
            }

            $localId = $this->localId($foreignKeys[$column], (string) $value);

            if ($localId === null && ! $columns[$column]) {
                Log::warning('Edge pull: baris dilewati karena relasi wajib belum ada.', ['table' => $table, 'uuid' => $item['uuid'], 'column' => $column]);

                return false;
            }

            if ($localId === null && isset(SyncRegistry::TABLES[$foreignKeys[$column]])) {
                $deferred[$column] = [$foreignKeys[$column], (string) $value];
            }

            $values[$column] = $localId;
        }

        $query = DB::table($table);
        $existingId = $query->clone()->where('uuid', $item['uuid'])->value('id') ?? $this->globalMatch($table, $values);

        if ($existingId === null) {
            $existingId = $query->insertGetId([...$values, 'uuid' => $item['uuid']]);
        } else {
            $query->where('id', $existingId)->update([...$values, 'uuid' => $item['uuid']]);
        }

        $this->ids[$table][$item['uuid']] = (int) $existingId;

        // A link the cloud has since changed must not be overwritten later by an older pending one.
        DB::table('edge_deferred_refs')->where('table_name', $table)->where('row_uuid', $item['uuid'])
            ->whereNotIn('column_name', array_keys($deferred))->delete();

        foreach ($deferred as $column => [$refTable, $refUuid]) {
            DB::table('edge_deferred_refs')->updateOrInsert(
                ['table_name' => $table, 'row_uuid' => $item['uuid'], 'column_name' => $column],
                ['ref_table' => $refTable, 'ref_uuid' => $refUuid],
            );
        }

        return true;
    }

    /**
     * Platform-wide rows may already exist on the node from seeders under another uuid.
     *
     * @param  array<string, mixed>  $values
     */
    private function globalMatch(string $table, array $values): ?int
    {
        if (! isset(SyncRegistry::GLOBAL[$table])) {
            return null;
        }

        $id = DB::table($table)->where(array_intersect_key($values, array_flip(SyncRegistry::GLOBAL[$table])))->value('id');

        return $id === null ? null : (int) $id;
    }

    /** @param array{table: string, uuid: string, pivots?: array<string, list<string>>} $item */
    private function replacePivots(array $item): void
    {
        $parentId = $this->localId($item['table'], $item['uuid']);

        foreach ($item['pivots'] ?? [] as $pivotTable => $references) {
            $pivot = SyncRegistry::PIVOTS[$pivotTable] ?? null;

            if ($pivot === null || $pivot['parent'] !== $item['table'] || $parentId === null) {
                continue;
            }

            $morph = isset($pivot['morph']) ? ['model_type' => $pivot['morph']] : [];
            $timestamps = in_array('created_at', array_keys(SyncRegistry::columns($pivotTable)), true) ? ['created_at' => now(), 'updated_at' => now()] : [];
            DB::table($pivotTable)->where($pivot['parent_column'], $parentId)->where($morph)->delete();

            $rows = collect($references)
                ->map(fn (string $reference): ?int => $this->localId($pivot['other'], $reference))
                ->filter()->unique()
                ->map(fn (int $otherId): array => [$pivot['parent_column'] => $parentId, $pivot['other_column'] => $otherId, ...$morph, ...$timestamps])
                ->values()->all();

            DB::table($pivotTable)->insert($rows);
        }
    }

    private function resolveDeferred(): void
    {
        foreach (DB::table('edge_deferred_refs')->orderBy('id')->get() as $ref) {
            $localId = $this->localId($ref->ref_table, $ref->ref_uuid);

            if ($localId === null) {
                continue;
            }

            DB::table($ref->table_name)->where('uuid', $ref->row_uuid)->update([$ref->column_name => $localId]);
            DB::table('edge_deferred_refs')->where('id', $ref->id)->delete();
        }
    }

    /**
     * The local id of a row named by uuid, or by name for roles and permissions.
     */
    private function localId(string $table, string $reference): ?int
    {
        if (isset($this->ids[$table][$reference])) {
            return $this->ids[$table][$reference];
        }

        $column = in_array($table, SyncRegistry::BY_NAME, true) ? 'name' : 'uuid';
        $id = DB::table($table)->where($column, $reference)->value('id');

        return $id === null ? null : ($this->ids[$table][$reference] = (int) $id);
    }
}
