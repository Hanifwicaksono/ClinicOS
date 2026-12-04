<?php

namespace App\Http\Controllers\Edge;

use App\Http\Controllers\Controller;
use App\Models\EdgeSyncOperation;
use App\Services\Edge\EdgeConflictResolver;
use App\Services\Edge\EdgeConnectionState;
use App\Services\Edge\EdgeSyncAgent;
use App\Services\Edge\PendingSyncCounter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Halaman Sinkronisasi Edge di Staff Web + endpoint status untuk polling. */
class EdgeSyncController extends Controller
{
    public function index(Request $request, PendingSyncCounter $counter, EdgeConnectionState $connection): View
    {
        $clinicId = $request->user()->clinic_id;
        $operations = EdgeSyncOperation::query()
            ->where('clinic_id', $clinicId)
            ->with(['user:id,name', 'queue:id,display_number'])
            ->latest('id')
            ->paginate(20);
        $conflicts = EdgeSyncOperation::query()
            ->where('clinic_id', $clinicId)
            ->whereIn('status', [EdgeSyncOperation::CONFLICT, EdgeSyncOperation::FAILED])
            ->with(['user:id,name', 'queue:id,display_number'])
            ->oldest('id')
            ->get();

        return view('edge.sync', [
            'summary' => $counter->forClinic($clinicId),
            'operations' => $operations,
            'conflicts' => $conflicts,
            'edgeEnabled' => (bool) config('edge.enabled'),
            'nodeName' => config('edge.node_name'),
            'wanOnline' => $connection->wanOnline(),
            'lastContactAt' => $connection->lastContactAt(),
        ]);
    }

    public function status(Request $request, PendingSyncCounter $counter, EdgeConnectionState $connection): JsonResponse
    {
        $summary = $counter->forClinic($request->user()->clinic_id);

        return response()->json([
            'mode' => config('edge.enabled') ? 'edge' : 'cloud',
            'node' => config('edge.enabled') ? config('edge.node_name') : null,
            'wan_online' => config('edge.enabled') ? $connection->wanOnline() : true,
            'last_contact_at' => $connection->lastContactAt()?->toIso8601String(),
            'pending' => $summary['pending'],
            'conflict' => $summary['conflict'],
            'failed' => $summary['failed'],
            'is_stale' => $summary['is_stale'],
            'server_time' => now()->toIso8601String(),
        ])->header('Cache-Control', 'no-store');
    }

    public function run(EdgeSyncAgent $agent): RedirectResponse
    {
        abort_unless(config('edge.enabled'), 404);
        $stats = $agent->run();

        $message = $stats['wan'] === false
            ? 'WAN belum tersedia. '.$stats['retried'].' transaksi tetap tersimpan di Edge dan akan dicoba lagi.'
            : "Sinkronisasi selesai: {$stats['synced']} terkirim, {$stats['conflicts']} konflik, {$stats['failed']} gagal.";

        return back()->with('status', $message);
    }

    public function resolve(Request $request, EdgeSyncOperation $operation, EdgeConflictResolver $resolver): RedirectResponse
    {
        abort_unless($operation->clinic_id === $request->user()->clinic_id, 404);
        $validated = $request->validate(['choice' => ['required', Rule::in(['cloud', 'retry'])]]);

        $resolver->resolve($operation, $validated['choice'], $request->user());

        return back()->with('status', $validated['choice'] === 'cloud'
            ? 'Antrean lokal disamakan dengan data cloud.'
            : 'Transaksi dijadwalkan untuk dikirim ulang.');
    }
}
