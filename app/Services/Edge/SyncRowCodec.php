<?php

namespace App\Services\Edge;

use Illuminate\Support\Facades\DB;

/**
 * Turns a database row into its travelling form and back. Local ids never leave a database: links are sent
 * as the uuid of the row they point to (or the name, for roles and permissions) and resolved on arrival.
 */
class SyncRowCodec
{
    /** @var array<string, array<string, string|null>> */
    private array $uuids = [];

    /**
     * @return array{table: string, uuid: string, op: string, data: array<string, mixed>, pivots: array<string, list<string>>}
     */
    public function encode(string $table, object $row): array
    {
        $data = $this->encodeValues($table, array_intersect_key((array) $row, SyncRegistry::columns($table)) + array_fill_keys(array_keys(SyncRegistry::columns($table)), null));

        return ['table' => $table, 'uuid' => $row->uuid, 'op' => 'upsert', 'data' => $data, 'pivots' => $this->pivots($table, (int) $row->id)];
    }

    /**
     * Column values in travelling form: links become uuids, everything not synced is left out.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function encodeValues(string $table, array $values): array
    {
        $foreignKeys = SyncRegistry::foreignKeys($table);
        $encoded = [];

        foreach (array_intersect_key($values, SyncRegistry::columns($table)) as $column => $value) {
            $encoded[$column] = isset($foreignKeys[$column]) && $value !== null ? $this->reference($foreignKeys[$column], (int) $value) : $value;
        }

        return $encoded;
    }

    /**
     * @return array{table: string, uuid: string, op: string, data: array<string, mixed>, pivots: array<string, list<string>>}
     */
    public function deletion(string $table, string $uuid): array
    {
        return ['table' => $table, 'uuid' => $uuid, 'op' => 'delete', 'data' => [], 'pivots' => []];
    }

    /**
     * The travelling reference to a row: its uuid, its name for roles and permissions, or null when the
     * target never leaves this database (a cloud-only payment, for example).
     */
    private function reference(string $table, int $id): ?string
    {
        if (in_array($table, SyncRegistry::BY_NAME, true)) {
            return $this->uuids[$table][$id] ??= DB::table($table)->where('id', $id)->value('name');
        }

        if (! isset(SyncRegistry::TABLES[$table])) {
            return null;
        }

        return $this->uuids[$table][$id] ??= DB::table($table)->where('id', $id)->value('uuid');
    }

    /**
     * @return array<string, list<string>>
     */
    private function pivots(string $table, int $id): array
    {
        $pivots = [];

        foreach (SyncRegistry::PIVOTS as $pivotTable => $pivot) {
            if ($pivot['parent'] !== $table) {
                continue;
            }

            $pivots[$pivotTable] = DB::table($pivotTable)
                ->where($pivot['parent_column'], $id)
                ->when(isset($pivot['morph']), fn ($query) => $query->where('model_type', $pivot['morph']))
                ->orderBy($pivot['other_column'])
                ->pluck($pivot['other_column'])
                ->map(fn (int $otherId): ?string => $this->reference($pivot['other'], $otherId))
                ->filter()->values()->all();
        }

        return $pivots;
    }
}
