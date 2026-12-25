<?php

namespace App\Http\Controllers\Edge;

use App\Http\Controllers\Controller;
use App\Models\EdgeNode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Endpoint cloud tempat PC cabang melaporkan kondisinya (diamankan HMAC, bukan sesi). */
class EdgeHeartbeatController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $status = $request->validate([
            'level' => ['required', 'in:green,yellow,red'],
            'headline' => ['required', 'string', 'max:100'],
            'reasons' => ['present', 'array', 'max:10'],
            'reasons.*' => ['string', 'max:300'],
            'lan_urls' => ['present', 'array', 'max:5'],
            'lan_urls.*' => ['string', 'max:100', 'regex:#^http://[0-9A-Za-z.:\-\[\]]+$#'],
            'snapshot_progress' => ['required', 'integer', 'between:0,100'],
            'pending' => ['required', 'integer', 'min:0'],
            'disk_free_percent' => ['nullable', 'integer', 'between:0,100'],
            'last_backup_at' => ['nullable', 'date'],
            'protocol' => ['required', 'integer'],
            'release' => ['nullable', 'string', 'max:40'],
        ]);

        /** @var EdgeNode $node */
        $node = $request->attributes->get('edge_node');
        $node->forceFill(['status' => [...$status, 'reported_at' => now()->toIso8601String()], 'public_ip' => $request->ip()])->save();

        return response()->json(['ok' => true]);
    }
}
