<?php

namespace App\Http\Controllers\Edge;

use App\Http\Controllers\Controller;
use App\Models\ClinicBranch;
use App\Models\EdgeNode;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Edge\EdgeNodeRegistrar;
use App\Services\SubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Cloud side of connecting a branch PC with the owner's login instead of an activation code.
 * The PC relays the login straight here and keeps only the short-lived token this hands back.
 */
class EdgeConnectController extends Controller
{
    public const TOKEN_MINUTES = 10;

    private const ATTEMPTS_PER_MINUTE = 5;

    /** Step 1: check the login, then list the clinic's branches to pick from. */
    public function branches(Request $request, SubscriptionService $subscriptions): JsonResponse
    {
        $credentials = $request->validate(['email' => ['required', 'string', 'email', 'max:255'], 'password' => ['required', 'string', 'max:255']]);
        $limiter = 'edge-connect:'.Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($limiter, self::ATTEMPTS_PER_MINUTE)) {
            return response()->json(['message' => 'Terlalu banyak percobaan. Tunggu satu menit lalu coba lagi.'], 429);
        }

        $user = User::query()->where('email', $credentials['email'])->first();

        if ($user === null || $user->password === null || ! Hash::check($credentials['password'], $user->password)) {
            RateLimiter::hit($limiter, 60);

            return response()->json(['message' => 'Email atau password salah. Bila Anda biasa masuk dengan Google, pakai kode pasang PC dari halaman Mode offline.'], 422);
        }

        RateLimiter::clear($limiter);

        if ($refusal = $this->refusal($user, $subscriptions)) {
            return response()->json(['message' => $refusal], 403);
        }

        $token = Str::random(48);
        Cache::put($this->tokenKey($token), $user->id, now()->addMinutes(self::TOKEN_MINUTES));
        $nodes = EdgeNode::query()->where('clinic_id', $user->clinic_id)->where('is_active', true)->pluck('name', 'clinic_branch_id');

        return response()->json([
            'token' => $token,
            'clinic_name' => $user->clinic->name,
            'branches' => ClinicBranch::query()->where('clinic_id', $user->clinic_id)->where('is_active', true)->orderBy('code')->get()
                ->map(fn (ClinicBranch $branch): array => ['id' => $branch->id, 'code' => $branch->code, 'name' => $branch->name, 'pc_name' => $nodes->get($branch->id)])
                ->all(),
        ]);
    }

    /** Step 2: register this PC for the chosen branch, replacing its old PC only when asked to. */
    public function connect(Request $request, EdgeNodeRegistrar $registrar, AuditLogger $audit, SubscriptionService $subscriptions): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'size:48'],
            'branch_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:100'],
            'replace' => ['sometimes', 'boolean'],
        ]);

        $user = User::query()->find(Cache::get($this->tokenKey($validated['token'])));

        if ($user === null) {
            return response()->json(['message' => 'Sesi menghubungkan PC sudah habis. Masuk lagi dengan akun owner.'], 422);
        }

        if ($refusal = $this->refusal($user, $subscriptions)) {
            return response()->json(['message' => $refusal], 403);
        }

        $branch = ClinicBranch::query()->where('clinic_id', $user->clinic_id)->where('is_active', true)->find($validated['branch_id']);

        if ($branch === null) {
            return response()->json(['message' => 'Cabang tidak ditemukan.'], 422);
        }

        $old = EdgeNode::query()->where('clinic_branch_id', $branch->id)->where('is_active', true)->value('name');

        if ($old !== null && ! ($validated['replace'] ?? false)) {
            return response()->json(['message' => "Cabang {$branch->name} sudah memakai PC \"{$old}\". Pilih ganti PC lama untuk memakai PC ini.", 'pc_name' => $old], 409);
        }

        $registered = DB::transaction(function () use ($registrar, $branch, $validated, $user, $audit, $old): array {
            $registrar->revoke($branch);
            $registered = $registrar->register($branch, $validated['name']);
            $audit->record($user, 'edge.node.connected', $registered['node'], ['branch' => $branch->code, 'replaced' => $old]);

            return $registered;
        });
        Cache::forget($this->tokenKey($validated['token']));

        return response()->json(EdgeNodeRegistrar::identity($registered));
    }

    /** Why this account may not connect a branch PC, or null when it may. */
    private function refusal(User $user, SubscriptionService $subscriptions): ?string
    {
        return match (true) {
            ! $user->is_active => 'Akun ini nonaktif.',
            $user->email_verified_at === null => 'Verifikasi email akun ini dulu.',
            $user->clinic_id === null || ! $user->hasRole('Clinic Admin') || ! $user->can('clinic.update') => 'Hanya admin klinik yang bisa menghubungkan PC cabang.',
            ! $subscriptions->allowsOperationalWrites($user->clinic) => 'Langganan klinik tidak aktif, jadi PC cabang belum bisa dihubungkan.',
            default => null,
        };
    }

    private function tokenKey(string $token): string
    {
        return 'edge-connect:'.hash('sha256', $token);
    }
}
