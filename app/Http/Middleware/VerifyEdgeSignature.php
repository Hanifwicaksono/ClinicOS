<?php

namespace App\Http\Middleware;

use App\Models\EdgeNode;
use App\Services\Edge\EdgeSignature;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keamanan endpoint sinkronisasi: hanya Edge Node terdaftar dan aktif,
 * dengan tanda tangan HMAC yang valid dan timestamp yang masih segar.
 */
class VerifyEdgeSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $node = EdgeNode::query()
            ->where('node_key', (string) $request->header('X-Edge-Node'))
            ->where('is_active', true)
            ->first();

        $timestamp = (int) $request->header('X-Edge-Timestamp');
        $signature = (string) $request->header('X-Edge-Signature');

        if ($node === null || ! EdgeSignature::verify($node->secret, $timestamp, $request->getContent(), $signature, now()->getTimestamp(), config('edge.signature_tolerance_seconds'))) {
            return response()->json(['message' => 'Edge Node tidak dikenali atau tanda tangan tidak valid.'], 401);
        }

        $node->forceFill(['last_seen_at' => now()])->save();
        $request->attributes->set('edge_node', $node);

        return $next($request);
    }
}
