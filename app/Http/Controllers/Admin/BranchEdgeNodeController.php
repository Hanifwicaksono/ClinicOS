<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicBranch;
use App\Services\Edge\EdgeNodeRegistrar;
use Illuminate\Http\RedirectResponse;

/** Pasang dan cabut PC cabang (Edge Node) dari halaman Cabang di cloud. */
class BranchEdgeNodeController extends Controller
{
    public function issueCode(ClinicBranch $branch, EdgeNodeRegistrar $registrar): RedirectResponse
    {
        $this->authorize('update', $branch);
        $code = $registrar->issueCode($branch, request()->user());

        return back()->with('edge_activation', ['branch' => $branch->name, 'code' => $code, 'hours' => EdgeNodeRegistrar::CODE_TTL_HOURS]);
    }

    public function revoke(ClinicBranch $branch, EdgeNodeRegistrar $registrar): RedirectResponse
    {
        $this->authorize('update', $branch);
        $registrar->revoke($branch);

        return back()->with('status', "PC cabang {$branch->name} dicabut. PC itu tidak bisa lagi mengirim atau menarik data.");
    }
}
