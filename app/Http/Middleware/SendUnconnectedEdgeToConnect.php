<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Edge side: a freshly installed PC has no identity yet, so every page leads to "Hubungkan PC ini".
 */
class SendUnconnectedEdgeToConnect
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('edge.enabled') || filled(config('edge.node_key')) || $request->routeIs('edge.connect.*')) {
            return $next($request);
        }

        return redirect()->route('edge.connect.show');
    }
}
