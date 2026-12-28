<?php

use App\Http\Middleware\CheckUserIsActive;
use App\Http\Middleware\EnsureClinicOwner;
use App\Http\Middleware\EnsureOnboardingComplete;
use App\Http\Middleware\EnsureSubscriptionWritable;
use App\Http\Middleware\RefreshRealtimeSession;
use App\Http\Middleware\RejectCloudOwnedWritesOnEdge;
use App\Http\Middleware\RejectEdgeBranchWritesOnCloud;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SendUnconnectedEdgeToConnect;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Cloud sits behind Cloudflare; trusting its edges gives the visitor's real IP for throttling and finding the branch PC.
        // shortcut: Cloudflare's published ranges (cloudflare.com/ips) copied by hand, Dec 2026; refresh if Cloudflare announces new ones.
        $middleware->trustProxies(at: [
            '127.0.0.1', '::1',
            '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18',
            '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
            '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
            '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
        ]);
        // A branch PC is opened as localhost, by its LAN IP (which DHCP may change) or as http://clinicos; the cloud keeps APP_URL only.
        $middleware->trustHosts(at: fn (): array => config('edge.enabled')
            ? ['^localhost$', '^clinicos$', '^(\d{1,3}\.){3}\d{1,3}$']
            : []);
        $middleware->validateCsrfTokens(except: ['payments/doku/notification', 'edge-sync/*']);
        $middleware->redirectGuestsTo(fn (Request $request): string => route(config('edge.enabled') || $request->is(
            'admin/*', 'doctor/*', 'receptionist/*', 'platform/*', 'onboarding/*', 'subscription/*', 'queues/*'
        ) ? 'admin.login' : 'login'));

        $middleware->web(append: [
            CheckUserIsActive::class,
            AuthenticateSession::class,
            RefreshRealtimeSession::class,
            SecurityHeaders::class,
            RejectCloudOwnedWritesOnEdge::class,
            RejectEdgeBranchWritesOnCloud::class,
            SendUnconnectedEdgeToConnect::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'clinic_owner' => EnsureClinicOwner::class,
            'onboarding.complete' => EnsureOnboardingComplete::class,
            'subscription.writable' => EnsureSubscriptionWritable::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->reportable(function (QueryException $exception): ?bool {
            if (request()->routeIs('doctor.voice.*')) {
                Log::error('voice_database_failed', ['route' => request()->route()->getName()]);

                return false;
            }

            return null;
        });
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if ($request->routeIs('doctor.voice.*') && $response->getStatusCode() >= 500) {
                return response()->json(['message' => 'ClinicOS Voice sedang mengalami gangguan. Coba lagi atau gunakan RME manual.'], $response->getStatusCode())
                    ->header('Cache-Control', 'private, no-store');
            }

            $isWizardSave = in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)
                && ($request->routeIs('onboarding.*') || $request->boolean('from_setup'));

            if ($isWizardSave && $response->getStatusCode() >= 500 && ! $request->expectsJson()) {
                return back()
                    ->withInput($request->except(['_token', 'password', 'password_confirmation']))
                    ->withErrors(['save' => 'Data belum tersimpan karena gangguan sistem. Isian Anda masih ada, silakan coba simpan lagi.'
                        .($request->allFiles() === [] ? '' : ' File yang dipilih perlu diunggah ulang.')]);
            }

            return $response;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
