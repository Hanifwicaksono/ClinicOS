<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePublicBookingRequest;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Scopes\ClinicScope;
use App\Services\BookingService;
use App\Services\QueueEtaService;
use App\Services\SubscriptionService;
use App\UserAccountType;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PublicBookingController extends Controller
{
    public function create(Request $request, Clinic $clinic, SubscriptionService $subscriptionService): View
    {
        abort_unless($request->user()?->account_type === UserAccountType::Patient, 403);
        abort_unless($clinic->is_active && $subscriptionService->canCreateBooking($clinic), 404);

        $branchSlug = $request->validate(['cabang' => ['nullable', 'string', 'max:80']])['cabang'] ?? null;
        $branch = $branchSlug === null ? null
            : $clinic->branches()->where('is_active', true)->where('slug', $branchSlug)->firstOrFail();
        $inBranch = fn ($scheduleQuery) => $scheduleQuery->where('is_active', true)
            ->when($branch, fn ($query) => $query->where('clinic_branch_id', $branch->id));

        $clinic->load([
            'services' => fn ($query) => $query->where('is_active', true)->orderBy('name'),
            'doctors' => fn ($query) => $query
                ->where('is_active', true)
                ->whereHas('user', fn ($userQuery) => $userQuery->where('is_active', true))
                ->when($branch, fn ($doctorQuery) => $doctorQuery->whereHas('schedules', $inBranch))
                ->with([
                    'user:id,name',
                    'services' => fn ($serviceQuery) => $serviceQuery->where('is_active', true),
                    'schedules' => fn ($scheduleQuery) => $inBranch($scheduleQuery)->orderBy('day_of_week')->orderBy('start_time'),
                ]),
        ]);

        return view('public.booking', [
            'clinic' => $clinic,
            'branch' => $branch,
            'idempotencyKey' => Str::uuid()->toString(),
            'patientProfile' => $request->user()->patientProfiles()->where('clinic_id', $clinic->id)->first(),
        ]);
    }

    public function store(
        StorePublicBookingRequest $request,
        Clinic $clinic,
        BookingService $bookingService,
    ): RedirectResponse {
        $result = $bookingService->book($clinic, $request->validated(), $request->user());

        return redirect()->route('public.booking.status', [
            'appointment' => $result['appointment'],
            'token' => $result['access_token'],
        ]);
    }

    public function status(Request $request, Appointment $appointment, BookingService $bookingService, QueueEtaService $etaService): View
    {
        $token = (string) $request->query('token');
        abort_unless($token !== '' && $bookingService->tokenMatches($appointment, $token), 404);

        return view('public.booking-status', [
            'appointment' => $appointment->load([
                'clinic',
                'patient' => fn (BelongsTo $query): BelongsTo => $query->withoutGlobalScope(ClinicScope::class)->where('patients.clinic_id', $appointment->clinic_id),
                'doctor.user', 'schedule', 'queue',
            ]),
            'token' => $token,
            'eta' => $etaService->forAppointment($appointment),
        ]);
    }

    public function cancel(Request $request, Appointment $appointment, BookingService $bookingService): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'size:64'],
            'cancel_reason' => ['nullable', 'string', 'max:500'],
        ]);
        $appointment = $bookingService->cancel(
            $appointment,
            $request->user(),
            $validated['token'],
            $validated['cancel_reason'] ?? null,
        );

        return redirect()->route('public.booking.status', [
            'appointment' => $appointment,
            'token' => $validated['token'],
        ])->with('status', 'Booking berhasil dibatalkan.');
    }
}
