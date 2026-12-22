<?php

namespace App\Http\Controllers\Edge;

use App\Http\Controllers\Controller;
use App\Services\Edge\EdgeRowReceiver;
use App\Services\Edge\SyncRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Endpoint cloud yang menerima baris yang diubah di Edge Node (diamankan HMAC, bukan sesi). */
class EdgeSyncPushController extends Controller
{
    public function __invoke(Request $request, EdgeRowReceiver $receiver): JsonResponse
    {
        $validated = $request->validate([
            'rows' => ['required', 'array', 'max:500'],
            'rows.*.table' => ['required', 'string', Rule::in(array_keys(SyncRegistry::TABLES))],
            'rows.*.uuid' => ['required', 'uuid'],
            'rows.*.op' => ['required', Rule::in(['upsert', 'delete'])],
            'rows.*.data' => ['present', 'array'],
            'rows.*.previous' => ['nullable', 'array'],
            'rows.*.pivots' => ['sometimes', 'array'],
        ]);

        $node = $request->attributes->get('edge_node');
        $order = array_flip(SyncRegistry::applyOrder());
        // The raw body, because the global input middleware trims strings and turns '' into null, which would alter the rows.
        $rows = collect(json_decode($request->getContent(), true)['rows'])->sortBy(fn (array $row): int => $row['op'] === 'delete' ? PHP_INT_MAX - $order[$row['table']] : $order[$row['table']]);

        return response()->json(['results' => $rows->map(fn (array $row): array => $receiver->receive($node, $row))->values()]);
    }
}
