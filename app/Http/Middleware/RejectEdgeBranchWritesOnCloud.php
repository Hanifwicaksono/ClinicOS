<?php

namespace App\Http\Middleware;

use App\Models\EdgeNode;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * On the cloud, the daily work of a branch that runs an Edge Node (queue, visits, billing) is done on that
 * branch's PC, so staff writes to it here are refused: one writer per branch, no double path (plan 2.4).
 * The patient portal and online booking stay open; their changes reach the branch PC through the pull.
 */
class RejectEdgeBranchWritesOnCloud
{
    /** @var list<string> */
    public const BRANCH_ROUTES = [
        'queues.*', 'receptionist.appointments.*', 'appointments.replace.*', 'doctor.visits.*', 'doctor.voice.*',
        'patient-billing.*', 'care-continuity.*', 'follow-ups.*', 'clinical-documents.*', 'doctor-absences.contact',
    ];

    /**
     * How a route model reaches the appointment whose schedule names the branch: column and parent table.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const PATH_TO_APPOINTMENT = [
        'visits' => ['appointment_id', 'appointments'],
        'patient_bills' => ['root_appointment_id', 'appointments'],
        'follow_ups' => ['source_visit_id', 'visits'],
        'visit_continuations' => ['from_visit_id', 'visits'],
        'issued_prescriptions' => ['visit_id', 'visits'],
        'patient_transactions' => ['patient_bill_id', 'patient_bills'],
        'patient_bill_requests' => ['patient_bill_id', 'patient_bills'],
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (config('edge.enabled') || $request->isMethodSafe() || ! $request->routeIs(self::BRANCH_ROUTES)) {
            return $next($request);
        }

        $scheduleIds = collect($request->route()?->parameters() ?? [])
            ->filter(fn (mixed $parameter): bool => $parameter instanceof Model)
            ->map(fn (Model $model): ?int => $this->scheduleId($model->getTable(), $model->getAttributes()))
            ->push($request->integer('doctor_schedule_id') ?: null)
            ->filter()->unique();

        // shortcut: a route without a branch-bound model (cash closings) stays writable on the cloud; add a path when one matters.
        $branchIds = DB::table('doctor_schedules')->whereIn('id', $scheduleIds)->pluck('clinic_branch_id');

        if ($branchIds->isEmpty() || ! EdgeNode::query()->where('is_active', true)->whereIn('clinic_branch_id', $branchIds)->exists()) {
            return $next($request);
        }

        $message = 'Cabang ini dilayani PC cabang. Lakukan perubahan dari PC cabang agar data tidak tercatat ganda.';

        return $request->expectsJson()
            ? response()->json(['message' => $message], 409)
            : back()->withErrors(['edge' => $message]);
    }

    /** @param array<string, mixed> $attributes */
    private function scheduleId(string $table, array $attributes): ?int
    {
        if (array_key_exists('doctor_schedule_id', $attributes)) {
            return $attributes['doctor_schedule_id'] === null ? null : (int) $attributes['doctor_schedule_id'];
        }

        if (! isset(self::PATH_TO_APPOINTMENT[$table], $attributes[self::PATH_TO_APPOINTMENT[$table][0]])) {
            return null;
        }

        [$column, $parent] = self::PATH_TO_APPOINTMENT[$table];
        $parentRow = DB::table($parent)->where('id', $attributes[$column])->first();

        return $parentRow === null ? null : $this->scheduleId($parent, (array) $parentRow);
    }
}
