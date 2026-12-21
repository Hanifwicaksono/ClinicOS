<?php

namespace App\Http\Controllers;

use App\Models\ClinicBranch;
use App\Models\Doctor;
use App\Models\Queue;
use App\QueueStatus;
use App\Services\Edge\EdgeConnectionState;
use App\Services\Edge\PendingSyncCounter;
use App\Services\QueueActionRunner;
use App\Services\QueueWorkflowService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QueueController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Queue::class);
        $user = $request->user();
        $assignedBranchIds = $user->branchIds();
        $validated = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists(ClinicBranch::class, 'id')->where('clinic_id', $user->clinic_id), ...($assignedBranchIds === null ? [] : [Rule::in($assignedBranchIds)])],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'doctor_id' => ['nullable', 'integer'],
            'doctor_schedule_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(QueueStatus::class)],
        ]);
        $visibleBranchIds = isset($validated['branch_id']) ? [(int) $validated['branch_id']] : $assignedBranchIds;
        $timezone = $user->clinic?->settings?->timezone ?? 'Asia/Jakarta';
        $date = isset($validated['date'])
            ? CarbonImmutable::parse($validated['date'], $timezone)->toDateString()
            : CarbonImmutable::now($timezone)->toDateString();

        $baseQuery = Queue::query()
            ->where('clinic_id', $user->clinic_id)
            ->whereDate('queue_date', $date)
            ->when($user->hasRole('Doctor'), function ($query) use ($user): void {
                $query->whereHas('doctor', fn ($doctorQuery) => $doctorQuery->where('user_id', $user->id));
            })
            ->when(! $user->hasRole('Doctor') && isset($validated['doctor_id']), fn ($query) => $query->where('doctor_id', $validated['doctor_id']))
            ->when($visibleBranchIds !== null, fn ($query) => $query->whereHas('schedule', fn ($scheduleQuery) => $scheduleQuery->whereIn('clinic_branch_id', $visibleBranchIds)))
            ->when(isset($validated['doctor_schedule_id']), fn ($query) => $query->where('doctor_schedule_id', $validated['doctor_schedule_id']));

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');
        $queues = $baseQuery
            ->when(isset($validated['status']), fn ($query) => $query->where('status', $validated['status']))
            ->with(['appointment.patient', 'appointment.visit', 'doctor.user:id,name', 'schedule'])
            ->orderBy('doctor_schedule_id')
            ->orderBy('queue_number')
            ->paginate(20)
            ->withQueryString();
        $doctors = Doctor::query()
            ->where('clinic_id', $user->clinic_id)
            ->where('is_active', true)
            ->when($user->hasRole('Doctor'), fn ($query) => $query->where('user_id', $user->id))
            ->with(['user:id,name', 'schedules'])
            ->orderBy('id')
            ->get();

        $branches = $user->hasRole('Doctor') ? collect() : ClinicBranch::query()
            ->where('clinic_id', $user->clinic_id)
            ->where('is_active', true)
            ->when($assignedBranchIds !== null, fn ($query) => $query->whereKey($assignedBranchIds))
            ->orderBy('id')
            ->pluck('name', 'id');

        $edgeSummary = app(PendingSyncCounter::class)->forClinic($user->clinic_id);
        $edgeEnabled = (bool) config('edge.enabled');
        $wanOnline = app(EdgeConnectionState::class)->wanOnline();

        return view('queues.index', compact('queues', 'doctors', 'date', 'statusCounts', 'timezone', 'branches', 'edgeSummary', 'edgeEnabled', 'wanOnline'));
    }

    public function checkIn(Request $request, Queue $queue, QueueWorkflowService $workflow, QueueActionRunner $runner): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $queue);

        return $this->runAction($request, $queue, $runner, 'check-in', "Antrean {$queue->display_number} sudah check-in.",
            fn (): Queue => $workflow->checkIn($queue, $request->user()));
    }

    public function call(Request $request, Queue $queue, QueueWorkflowService $workflow, QueueActionRunner $runner): RedirectResponse|JsonResponse
    {
        $this->authorize('call', $queue);

        return $this->runAction($request, $queue, $runner, 'call', "Antrean {$queue->display_number} sedang dipanggil.",
            fn (): Queue => $workflow->call($queue, $request->user()));
    }

    public function skip(Request $request, Queue $queue, QueueWorkflowService $workflow, QueueActionRunner $runner): RedirectResponse|JsonResponse
    {
        $this->authorize('call', $queue);

        return $this->runAction($request, $queue, $runner, 'skip', "Antrean {$queue->display_number} dilewati sementara.",
            fn (): Queue => $workflow->skip($queue, $request->user()));
    }

    public function returnToWaiting(Request $request, Queue $queue, QueueWorkflowService $workflow, QueueActionRunner $runner): RedirectResponse|JsonResponse
    {
        $this->authorize('call', $queue);

        return $this->runAction($request, $queue, $runner, 'return', "Antrean {$queue->display_number} dikembalikan ke daftar tunggu.",
            fn (): Queue => $workflow->returnToWaiting($queue, $request->user()));
    }

    public function cancel(Request $request, Queue $queue, QueueWorkflowService $workflow, QueueActionRunner $runner): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $queue);
        $validated = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $reason = $validated['reason'] ?? null;

        return $this->runAction($request, $queue, $runner, 'cancel', "Antrean {$queue->display_number} dibatalkan.",
            fn (): Queue => $workflow->cancel($queue, $request->user(), $reason), ['reason' => $reason]);
    }

    public function markNoShow(Request $request, Queue $queue, QueueWorkflowService $workflow, QueueActionRunner $runner): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $queue);

        return $this->runAction($request, $queue, $runner, 'no-show', "Antrean {$queue->display_number} ditandai tidak hadir.",
            fn (): Queue => $workflow->markNoShow($queue, $request->user()));
    }

    /**
     * Idempotency-Key dikirim Staff Web lewat header (fetch) atau field
     * tersembunyi _idempotency_key (form biasa). Request ulang dengan key
     * yang sama mengembalikan hasil pertama tanpa mengubah status lagi.
     */
    private function runAction(Request $request, Queue $queue, QueueActionRunner $runner, string $action, string $message, \Closure $apply, array $payload = []): RedirectResponse|JsonResponse
    {
        $key = $request->header('Idempotency-Key') ?? $request->input('_idempotency_key');
        $key = is_string($key) && preg_match('/^[A-Za-z0-9_-]{8,100}$/', $key) ? $key : null;

        $result = $runner->run($queue, $request->user(), $action, $key, $message, $apply, $payload);

        $response = $this->actionResponse($request, $result['message']);

        return $result['replayed'] ? $response->header('Idempotency-Replayed', 'true') : $response;
    }

    private function actionResponse(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return back()->with('status', $message);
    }
}
