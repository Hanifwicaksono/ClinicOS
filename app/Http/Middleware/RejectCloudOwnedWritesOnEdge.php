<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * On an Edge Node, clinic settings, staff, services, schedules, subscriptions and cash closings are copies of the cloud and
 * the next pull overwrites them, so changes to them are refused here with a pointer to the cloud.
 */
class RejectCloudOwnedWritesOnEdge
{
    /** @var list<string> */
    public const CLOUD_OWNED_ROUTES = [
        'admin.branches.*', 'admin.clinic.*', 'admin.doctor-schedules.*', 'admin.services.*', 'admin.staff.*',
        'doctor-absences.store', 'doctor-absences.change',
        'onboarding.*', 'platform.*', 'subscription.*', 'patient-billing.closings.*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('edge.enabled') || $request->isMethodSafe() || ! $request->routeIs(self::CLOUD_OWNED_ROUTES)) {
            return $next($request);
        }

        $message = self::message();

        return $request->expectsJson()
            ? response()->json(['message' => $message], 409)
            : back()->withErrors(['edge' => $message]);
    }

    public static function message(): string
    {
        $cloud = config('edge.cloud_url') ?: 'ClinicOS cloud';

        return "Data ini dikelola di cloud. Ubah lewat {$cloud}; PC cabang akan menyalin perubahannya otomatis.";
    }
}
