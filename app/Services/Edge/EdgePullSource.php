<?php

namespace App\Services\Edge;

use App\Models\EdgeNode;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cloud side of the pull: what an Edge Node may read. Every query is limited to the node's clinic here on
 * the server; the node is never trusted to filter.
 */
class EdgePullSource
{
    /**
     * Changes younger than this are not served yet. Ids are handed out at insert but become visible at commit,
     * so a short transaction may still commit a lower id than one already read; waiting closes that gap.
     */
    public const SETTLE_SECONDS = 10;

    public function __construct(private SyncRowCodec $codec) {}

    /**
     * One page of a full copy of a table, for a node that starts empty.
     *
     * @return array{rows: list<array<string, mixed>>, next_after_id: int, done: bool, cursor: int}
     */
    public function snapshot(EdgeNode $node, string $table, int $afterId, int $limit): array
    {
        if (! in_array($table, SyncRegistry::pulledTables(), true)) {
            throw new InvalidArgumentException("Tabel {$table} tidak dikirim ke Edge Node.");
        }

        // A node receives every row of its clinic, not only its branch: decided in plan 8.2 so history is complete offline.
        // Read before the page so changes made while the copy runs are pulled again afterwards.
        $cursor = (int) $this->settled()->max('id');
        $rows = SyncRegistry::scopeQuery($table, $node->clinic_id)->where('id', '>', $afterId)->orderBy('id')->limit($limit)->get();

        return [
            'rows' => $rows->map(fn (object $row): array => $this->codec->encode($table, $row))->all(),
            'next_after_id' => (int) ($rows->last()->id ?? $afterId),
            'done' => $rows->count() < $limit,
            'cursor' => $cursor,
        ];
    }

    /**
     * Changes after a cursor, each with the row as it is now. A row changed twice in one page is sent once.
     *
     * @return array{changes: list<array<string, mixed>>, next_cursor: int, has_more: bool}
     */
    public function changes(EdgeNode $node, int $cursor, int $limit): array
    {
        $changes = $this->settled()
            ->where('id', '>', $cursor)
            ->whereIn('table_name', SyncRegistry::pulledTables())
            ->where(fn ($query) => $query->where('clinic_id', $node->clinic_id)
                ->orWhere(fn ($global) => $global->whereNull('clinic_id')->whereIn('table_name', array_keys(SyncRegistry::GLOBAL))))
            ->orderBy('id')->limit($limit)->get();

        $items = $changes->unique(fn (object $change): string => $change->table_name.'|'.$change->row_uuid)
            ->map(function (object $change): array {
                $row = DB::table($change->table_name)->where('uuid', $change->row_uuid)->first();

                return $row === null ? $this->codec->deletion($change->table_name, $change->row_uuid) : $this->codec->encode($change->table_name, $row);
            })->values()->all();

        return [
            'changes' => $items,
            'next_cursor' => (int) ($changes->last()->id ?? $cursor),
            'has_more' => $changes->count() === $limit,
        ];
    }

    private function settled(): Builder
    {
        return DB::table('sync_changes')->where('created_at', '<=', now()->subSeconds(self::SETTLE_SECONDS));
    }
}
