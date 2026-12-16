<?php

namespace App\Http\Controllers\Onboarding;

use App\Http\Controllers\Controller;
use App\Services\ClinicSetupProgress;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SetupController extends Controller
{
    public function show(Request $request, ClinicSetupProgress $clinicSetupProgress): View
    {
        $clinic = $request->user()->clinic;
        $steps = $clinicSetupProgress->steps($clinic);
        $nextStep = collect($steps)->firstWhere('done', false);

        return view('onboarding.setup', [
            'clinic' => $clinic,
            'steps' => $steps,
            'nextStep' => $nextStep,
            'doneStepNumbers' => [1, 2, 3, ...collect($steps)->filter(fn (array $step): bool => $step['done'])->keys()->map(fn (int $index): int => $index + 4)->all()],
            'currentStepNumber' => $nextStep === null ? 8 : array_search($nextStep, $steps, true) + 4,
        ]);
    }
}
