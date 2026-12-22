<?php

namespace App\Services\Edge;

use Illuminate\Support\Facades\DB;

/**
 * Durable key-value bookkeeping of an Edge Node: pull cursor, snapshot progress and push watermark.
 */
class EdgeState
{
    public static function get(string $key, mixed $default = null): mixed
    {
        $value = DB::table('edge_sync_state')->where('key', $key)->value('value');

        return $value === null ? $default : json_decode($value, true);
    }

    public static function put(string $key, mixed $value): void
    {
        DB::table('edge_sync_state')->updateOrInsert(['key' => $key], ['value' => json_encode($value), 'updated_at' => now()]);
    }
}
