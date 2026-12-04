<?php

namespace App\Http\Controllers\Edge;

use App\Http\Controllers\Controller;
use App\Services\Edge\EdgeSyncReceiver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Endpoint cloud yang menerima backlog transaksi dari Edge Node. */
class EdgeSyncPushController extends Controller
{
    public function __invoke(Request $request, EdgeSyncReceiver $receiver): JsonResponse
    {
        $validated = $request->validate([
            'operations' => ['required', 'array', 'max:200'],
            'operations.*.idempotency_key' => ['required', 'uuid'],
        ]);

        $node = $request->attributes->get('edge_node');
        $results = collect($validated['operations'])
            ->map(fn (array $operation, int $index) => $receiver->apply($node, $request->input("operations.{$index}")))
            ->values();

        return response()->json(['results' => $results]);
    }
}
