<?php

namespace App\Services;

use App\Models\Clinic;
use App\Models\User;
use App\Services\Realtime\AccessMutations;
use DomainException;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StaffAccountService
{
    public function __construct(
        private AuditLogger $auditLogger,
        private SubscriptionService $subscriptionService,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(User $actor, array $data): User
    {
        $user = DB::transaction(function () use ($actor, $data): User {
            $clinic = Clinic::query()->lockForUpdate()->findOrFail($actor->clinic_id);

            try {
                $this->subscriptionService->assertSeatAvailable($clinic, $data['role']);
            } catch (DomainException $exception) {
                throw ValidationException::withMessages(['role' => $exception->getMessage()]);
            }

            $user = User::query()->create([
                ...Arr::only($data, ['name', 'email', 'phone']),
                'clinic_id' => $actor->clinic_id,
                'password' => Hash::make($data['password']),
                'is_active' => true,
            ]);

            $user->assignRole($data['role']);

            if ($data['role'] === 'Doctor') {
                $doctor = $user->doctor()->create(Arr::only($data, [
                    'specialization',
                    'license_number',
                    'bio',
                ]) + [
                    'clinic_id' => $actor->clinic_id,
                    'is_active' => true,
                ]);

                $doctor->services()->sync($data['service_ids'] ?? []);
                $doctor->markSyncChanged();
            }

            $user->branches()->sync($data['branch_ids']);
            $user->markSyncChanged();

            $this->auditLogger->record($actor, 'staff.created', $user, [
                'role' => $data['role'],
                'branch_ids' => array_map('intval', $data['branch_ids']),
            ]);

            return $user;
        });

        rescue(fn () => event(new Registered($user)));

        return $user->load('doctor.services', 'roles');
    }

    /** @param array<string, mixed> $data */
    public function update(User $actor, User $staff, array $data): User
    {
        return DB::transaction(function () use ($actor, $staff, $data): User {
            $clinic = Clinic::query()->lockForUpdate()->findOrFail($actor->clinic_id);
            $staff = User::query()->lockForUpdate()->findOrFail($staff->id);
            $deactivationOnly = false;
            $blockReason = $this->subscriptionService->operationalBlockReason($clinic);

            if ($blockReason !== null) {
                if (! $actor->isClinicOwner() || ! $staff->is_active || (bool) $data['is_active']) {
                    throw ValidationException::withMessages([
                        'is_active' => 'Akses operasional klinik sedang hanya-baca.',
                    ]);
                }

                $data = ['is_active' => false];
                $deactivationOnly = true;
            } elseif (! $staff->is_active && (bool) $data['is_active']) {
                try {
                    $this->subscriptionService->assertSeatAvailable(
                        $clinic,
                        (string) $staff->roles()->value('name'),
                    );
                } catch (DomainException $exception) {
                    throw ValidationException::withMessages(['is_active' => $exception->getMessage()]);
                }
            }

            $emailChanged = array_key_exists('email', $data) && $data['email'] !== $staff->email;

            $staff->fill(Arr::only($data, ['name', 'email', 'phone', 'is_active']));

            if (! empty($data['password'])) {
                $staff->password = Hash::make($data['password']);
                $staff->remember_token = Str::random(60);
            }

            if ($emailChanged) {
                $staff->email_verified_at = null;
            }

            $staff->save();

            if ($staff->hasRole('Doctor')) {
                $doctor = $staff->doctor()->updateOrCreate(
                    ['user_id' => $staff->id],
                    Arr::only($data, ['specialization', 'license_number', 'bio']) + [
                        'clinic_id' => $actor->clinic_id,
                        'is_active' => $staff->is_active,
                    ],
                );

                if (! $deactivationOnly) {
                    $doctor->services()->sync($data['service_ids'] ?? []);
                    $doctor->markSyncChanged();
                }
            }

            if (! $deactivationOnly) {
                $this->syncBranches($actor, $staff, array_map('intval', $data['branch_ids']));
            }

            $this->auditLogger->record($actor, 'staff.updated', $staff, [
                'role' => $staff->roles()->value('name'),
                'is_active' => $staff->is_active,
            ]);

            if ($emailChanged) {
                DB::afterCommit(fn () => rescue(fn () => $staff->sendEmailVerificationNotification()));
            }

            return $staff->load('doctor.services', 'roles');
        });
    }

    /**
     * Branch access is part of what the staff member may see, so a change also invalidates their realtime grants.
     *
     * @param  list<int>  $branchIds
     */
    private function syncBranches(User $actor, User $staff, array $branchIds): void
    {
        $before = $staff->branches()->orderBy('clinic_branches.id')->pluck('clinic_branches.id')->all();
        sort($branchIds);

        if ($before === $branchIds) {
            return;
        }

        $staff->branches()->sync($branchIds);
        $staff->markSyncChanged();
        app(AccessMutations::class)->bump($staff->id);
        $this->auditLogger->record($actor, 'staff.branches_updated', $staff, ['from' => $before, 'to' => $branchIds]);
    }
}
