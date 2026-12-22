<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreServiceRequest;
use App\Http\Requests\UpdateServiceRequest;
use App\Models\ClinicBranch;
use App\Models\Service;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Service::class);

        $services = Service::query()
            ->where('clinic_id', request()->user()->clinic_id)
            ->withCount('doctors')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.services.index', compact('services'));
    }

    public function create(): View
    {
        $this->authorize('create', Service::class);

        return view('admin.services.form', ['branches' => $this->clinicBranches()]);
    }

    public function store(StoreServiceRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        DB::transaction(function () use ($request, $auditLogger): void {
            $service = Service::query()->create($request->safe()->except('branch_ids') + [
                'clinic_id' => $request->user()->clinic_id,
            ]);
            $service->branches()->sync($request->validated('branch_ids', []));
            $service->markSyncChanged();
            $auditLogger->record($request->user(), 'service.created', $service, ['branch_ids' => $request->validated('branch_ids', [])]);
        });

        return $this->redirectToIndexOrSetup($request, 'admin.services.index')
            ->with('status', 'Layanan berhasil ditambahkan.');
    }

    public function edit(Service $service): View
    {
        $this->authorize('update', $service);

        return view('admin.services.form', ['service' => $service->load('branches:id'), 'branches' => $this->clinicBranches()]);
    }

    public function update(
        UpdateServiceRequest $request,
        Service $service,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        DB::transaction(function () use ($request, $service, $auditLogger): void {
            $service->update($request->safe()->except('branch_ids'));
            $service->branches()->sync($request->validated('branch_ids', []));
            $service->markSyncChanged();
            $auditLogger->record($request->user(), 'service.updated', $service, ['branch_ids' => $request->validated('branch_ids', [])]);
        });

        return redirect()->route('admin.services.index')
            ->with('status', 'Layanan berhasil diperbarui.');
    }

    /** @return Collection<int, ClinicBranch> */
    private function clinicBranches(): Collection
    {
        return ClinicBranch::query()
            ->where('clinic_id', request()->user()->clinic_id)
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);
    }
}
