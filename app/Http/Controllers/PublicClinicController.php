<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use Illuminate\View\View;

class PublicClinicController extends Controller
{
    public function show(Clinic $clinic): View
    {
        abort_unless($clinic->is_active && ! in_array($clinic->slug, Clinic::RESERVED_SUBDOMAINS, true), 404);

        $clinic->load([
            'settings',
            'branches' => fn ($query) => $query->where('is_active', true)->orderBy('id'),
            'services' => fn ($query) => $query->where('is_active', true)->orderBy('name'),
            'doctors' => fn ($query) => $query
                ->where('is_active', true)
                ->whereHas('user', fn ($userQuery) => $userQuery->where('is_active', true))
                ->with([
                    'user:id,name',
                    'services' => fn ($serviceQuery) => $serviceQuery->where('is_active', true),
                    'schedules' => fn ($scheduleQuery) => $scheduleQuery->where('is_active', true)->orderBy('day_of_week')->orderBy('start_time'),
                ])
                ->orderBy('id'),
        ]);

        $schedulesByBranch = $clinic->doctors
            ->flatMap(fn ($doctor) => $doctor->schedules->map(fn ($schedule) => ['doctor' => $doctor, 'schedule' => $schedule]))
            ->sortBy(fn (array $row): string => $row['schedule']->day_of_week.$row['schedule']->start_time)
            ->groupBy(fn (array $row) => $row['schedule']->clinic_branch_id);

        return view('public.clinic', compact('clinic', 'schedulesByBranch'));
    }
}
