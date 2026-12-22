<?php

namespace App\Http\Controllers\Edge;

use App\Http\Controllers\Controller;
use App\Services\Edge\EdgePullSource;
use App\Services\Edge\SyncRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Endpoint cloud tempat Edge Node menyalin data kliniknya (diamankan HMAC, bukan sesi). */
class EdgeSyncPullController extends Controller
{
    public function snapshot(Request $request, EdgePullSource $source): JsonResponse
    {
        $validated = $request->validate([
            'table' => ['required', 'string', Rule::in(SyncRegistry::pulledTables())],
            'after_id' => ['required', 'integer', 'min:0'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:1000'],
        ]);

        return response()->json($source->snapshot($request->attributes->get('edge_node'), $validated['table'], $validated['after_id'], $validated['limit'] ?? 500));
    }

    public function changes(Request $request, EdgePullSource $source): JsonResponse
    {
        $validated = $request->validate([
            'cursor' => ['required', 'integer', 'min:0'],
            'limit' => ['sometimes', 'integer', 'min:1', 'max:1000'],
        ]);

        return response()->json($source->changes($request->attributes->get('edge_node'), $validated['cursor'], $validated['limit'] ?? 500));
    }
}
