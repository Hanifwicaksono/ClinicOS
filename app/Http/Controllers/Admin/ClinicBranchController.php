<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClinicBranchRequest;
use App\Http\Requests\UpdateClinicBranchRequest;
use App\Models\ClinicBranch;
use App\Models\ClinicReportExport;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClinicBranchController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', ClinicBranch::class);

        $branches = ClinicBranch::query()
            ->where('clinic_id', request()->user()->clinic_id)
            ->with(['edgeNodes' => fn ($query) => $query->where('is_active', true)])
            ->withCount([
                'doctorSchedules' => fn ($query) => $query->where('is_active', true),
                'doctorSchedules as all_doctor_schedules_count',
            ])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15);
        $activeBranchCount = ClinicBranch::query()
            ->where('clinic_id', request()->user()->clinic_id)
            ->where('is_active', true)
            ->count();

        return view('admin.branches.index', compact('branches', 'activeBranchCount'));
    }

    public function create(): View
    {
        $this->authorize('create', ClinicBranch::class);

        return view('admin.branches.form');
    }

    public function store(StoreClinicBranchRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        DB::transaction(function () use ($request, $auditLogger): void {
            $branch = ClinicBranch::query()->create($request->validated() + [
                'clinic_id' => $request->user()->clinic_id,
            ]);
            $auditLogger->record($request->user(), 'branch.created', $branch);
        });

        return $this->redirectToIndexOrSetup($request, 'admin.branches.index')
            ->with('status', 'Cabang berhasil ditambahkan.');
    }

    public function edit(ClinicBranch $branch): View
    {
        $this->authorize('update', $branch);

        return view('admin.branches.form', compact('branch'));
    }

    public function update(
        UpdateClinicBranchRequest $request,
        ClinicBranch $branch,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        $branch->update($request->validated());
        $auditLogger->record($request->user(), 'branch.updated', $branch);

        return redirect()->route('admin.branches.index')
            ->with('status', 'Cabang berhasil diperbarui.');
    }

    public function destroy(Request $request, ClinicBranch $branch, AuditLogger $auditLogger): RedirectResponse
    {
        $this->authorize('delete', $branch);

        $blocker = DB::transaction(function () use ($request, $branch, $auditLogger): ?string {
            // Lock the clinic's branches so two deletes cannot both pass the "last active branch" check.
            $activeBranchCount = ClinicBranch::query()
                ->where('clinic_id', $branch->clinic_id)
                ->lockForUpdate()
                ->get(['id', 'is_active'])
                ->where('is_active', true)
                ->count();

            $blocker = match (true) {
                $branch->doctorSchedules()->exists() => 'Cabang sudah pernah dipakai jadwal dokter. Nonaktifkan cabang ini, jangan dihapus.',
                ClinicReportExport::query()->where('clinic_branch_id', $branch->id)->exists() => 'Cabang sudah dipakai di laporan klinik. Nonaktifkan cabang ini, jangan dihapus.',
                $branch->is_active && $activeBranchCount <= 1 => 'Klinik harus memiliki minimal satu cabang aktif.',
                $branch->users()->whereDoesntHave('branches', fn ($query) => $query->whereKeyNot($branch->id))->exists() => 'Cabang ini satu-satunya cabang tugas sebagian staf. Pindahkan tugas mereka terlebih dahulu di menu Staf.',
                default => null,
            };

            if ($blocker === null) {
                $auditLogger->record($request->user(), 'branch.deleted', $branch, ['name' => $branch->name]);
                $branch->delete();
            }

            return $blocker;
        });

        if ($blocker !== null) {
            return redirect()->route('admin.branches.index')->withErrors(['branch' => $blocker]);
        }

        return redirect()->route('admin.branches.index')
            ->with('status', 'Cabang berhasil dihapus.');
    }
}
