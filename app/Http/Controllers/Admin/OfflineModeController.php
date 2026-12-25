<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicBranch;
use App\Services\Edge\BranchOfflineStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman "Mode offline": PC cabang tiap cabang, dipantau dari cloud. */
class OfflineModeController extends Controller
{
    public function index(Request $request, BranchOfflineStatus $status): View
    {
        $this->authorize('viewAny', ClinicBranch::class);

        return view('admin.offline.index', [
            'branches' => $status->forClinic($request->user()->clinic_id),
            'installerUrl' => config('edge.installer_url'),
        ]);
    }

    /** Polled by the page, so a copy at 60% turns into "Siap" without a reload. */
    public function cards(Request $request, BranchOfflineStatus $status): View
    {
        $this->authorize('viewAny', ClinicBranch::class);

        return view('admin.offline.cards', ['branches' => $status->forClinic($request->user()->clinic_id)]);
    }
}
