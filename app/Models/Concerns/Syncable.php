<?php

namespace App\Models\Concerns;

use App\Services\Edge\SyncRegistry;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Facades\DB;

/**
 * A model whose rows travel between the cloud and Edge Nodes. The row gets a uuid on create, and every
 * insert, update and delete is written to sync_changes inside the same transaction as the write itself.
 * Query-builder writes skip model events, so synced tables must be written through their models.
 */
trait Syncable
{
    use HasUuids;

    public static function bootSyncable(): void
    {
        static::created(fn (self $model) => $model->recordSyncChange('upsert'));
        static::updated(function (self $model): void {
            $ignored = array_filter([$model->getUpdatedAtColumn(), ...SyncRegistry::LOCAL_COLUMNS[$model->getTable()] ?? []]);
            $changed = array_diff_key($model->getChanges(), array_flip($ignored));

            // A change to columns that never travel (a session counter, say) is nothing to sync.
            if ($changed !== []) {
                $model->recordSyncChange('upsert', array_intersect_key($model->getRawOriginal(), $changed));
            }
        });
        static::deleted(fn (self $model) => $model->recordSyncChange('delete'));
    }

    /**
     * Only the uuid column is generated; the bigint primary key stays local to each database.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * Record a change the model events cannot see, such as links in a pivot table that travel with this row.
     */
    public function markSyncChanged(): void
    {
        if ($this->exists) {
            $this->recordSyncChange('upsert', []);
        }
    }

    /**
     * @param  array<string, mixed>|null  $previous  values the changed columns had before an update
     */
    protected function recordSyncChange(string $operation, ?array $previous = null): void
    {
        $attributes = $this->getAttributes();
        $connection = DB::connection($this->getConnectionName());

        // A model loaded with a narrow select misses the uuid and scope columns in memory, but the row has them.
        if (! isset($attributes['uuid'])) {
            $attributes += (array) $connection->table($this->getTable())->where($this->getKeyName(), $this->getKey())->first();
        }

        $connection->table('sync_changes')->insert([
            'table_name' => $this->getTable(),
            'row_uuid' => $attributes['uuid'],
            'clinic_id' => SyncRegistry::clinicIdFor($this->getTable(), $attributes, $this->getConnectionName()),
            'operation' => $operation,
            'previous' => $previous === null ? null : json_encode($previous),
            'created_at' => now(),
        ]);
    }
}
