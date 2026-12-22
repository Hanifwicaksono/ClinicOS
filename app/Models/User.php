<?php

namespace App\Models;

use App\Models\Concerns\Syncable;
use App\Services\Realtime\AccessMutations;
use App\UserAccountType;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use LogicException;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['clinic_id', 'account_type', 'name', 'email', 'google_id', 'phone', 'is_active', 'password', 'email_verified_at', 'terms_accepted_at'])]
#[Hidden(['password', 'remember_token', 'realtime_auth_version'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    use HasRoles {
        assignRole as private assignRoleWithoutRevocation;
        removeRole as private removeRoleWithoutRevocation;
        syncRoles as private syncRolesWithoutRevocation;
        givePermissionTo as private givePermissionWithoutRevocation;
        revokePermissionTo as private revokePermissionWithoutRevocation;
        syncPermissions as private syncPermissionsWithoutRevocation;
    }
    use Syncable;

    protected $attributes = [
        'is_active' => true,
        'realtime_auth_version' => 1,
    ];

    public function save(array $options = []): bool
    {
        return DB::transaction(function () use ($options): bool {
            if ($this->exists && $this->isDirty('realtime_auth_version')) {
                throw new LogicException('Authorization version is managed by the access mutation boundary.');
            }
            $securityChanged = $this->exists && $this->isDirty(['password', 'is_active', 'clinic_id', 'account_type', 'email', 'email_verified_at']);
            if ($securityChanged) {
                $current = DB::table('users')->where('id', $this->id)->lockForUpdate()->firstOrFail();
                $this->setAttribute('realtime_auth_version', (int) $current->realtime_auth_version);
                $this->syncOriginalAttribute('realtime_auth_version');
                $this->setAttribute('realtime_auth_version', (int) $current->realtime_auth_version + 1);
            }
            $saved = parent::save($options);
            if ($saved && $securityChanged) {
                app(AccessMutations::class)->record($this->id, $this->clinic_id, (int) $this->realtime_auth_version);
            }

            return $saved;
        });
    }

    public function delete(): ?bool
    {
        return DB::transaction(function (): ?bool {
            if ($this->exists) {
                $current = DB::table('users')->where('id', $this->id)->lockForUpdate()->firstOrFail();
                app(AccessMutations::class)->record($this->id, $this->clinic_id, (int) $current->realtime_auth_version + 1);
            }

            return parent::delete();
        });
    }

    public function assignRole(...$roles): static
    {
        return $this->changeAccess(fn () => $this->assignRoleWithoutRevocation(...$roles));
    }

    public function removeRole(...$roles): static
    {
        return $this->changeAccess(fn () => $this->removeRoleWithoutRevocation(...$roles));
    }

    public function syncRoles(...$roles): static
    {
        return $this->changeAccess(fn () => $this->syncRolesWithoutRevocation(...$roles));
    }

    public function givePermissionTo(...$permissions): static
    {
        return $this->changeAccess(fn () => $this->givePermissionWithoutRevocation(...$permissions));
    }

    public function revokePermissionTo($permission): static
    {
        return $this->changeAccess(fn () => $this->revokePermissionWithoutRevocation($permission));
    }

    public function syncPermissions(...$permissions): static
    {
        return $this->changeAccess(fn () => $this->syncPermissionsWithoutRevocation(...$permissions));
    }

    /**
     * Role and permission links live in pivot tables, so the user row is marked for sync after they change.
     */
    private function changeAccess(\Closure $mutation): static
    {
        $result = app(AccessMutations::class)->change($this, $mutation);
        $this->markSyncChanged();

        return $result;
    }

    public function dashboardRouteName(): string
    {
        if ($this->account_type === UserAccountType::ClinicOwner) {
            if ($this->clinic_id === null) {
                return 'onboarding.clinic.create';
            }

            if (! $this->subscriptionExists()) {
                return 'onboarding.plans.index';
            }
        }

        foreach ([
            'Platform Admin' => 'platform.dashboard',
            'Clinic Admin' => 'admin.dashboard',
            'Doctor' => 'doctor.dashboard',
            'Receptionist' => 'receptionist.dashboard',
            'Patient' => 'patient.dashboard',
        ] as $role => $route) {
            if ($this->hasRole($role)) {
                return $route;
            }
        }

        return 'dashboard';
    }

    public function isClinicOwner(): bool
    {
        return $this->account_type === UserAccountType::ClinicOwner;
    }

    public function subscriptionExists(): bool
    {
        return $this->clinic_id !== null && $this->clinic()->whereHas('subscription')->exists();
    }

    public function receivesBroadcastNotificationsOn(): string
    {
        return 'users.'.$this->id;
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /** Branches a doctor or receptionist is assigned to; clinic admins are not scoped by this. */
    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(ClinicBranch::class);
    }

    /**
     * Branches whose queues and bookings this user may operate.
     *
     * @return list<int>|null Null means every branch of the clinic (owner, admin, doctor, patient).
     */
    public function branchIds(): ?array
    {
        if (! $this->hasRole('Receptionist') || $this->hasRole('Clinic Admin')) {
            return null;
        }

        // shortcut: a receptionist without any assignment (pre-branch data) keeps clinic-wide access; the staff form always requires one and branch deletion refuses to leave staff without one.
        return $this->branches->isEmpty() ? null : array_map('intval', $this->branches->modelKeys());
    }

    public function worksAtBranch(?int $branchId): bool
    {
        $branchIds = $this->branchIds();

        return $branchIds === null || in_array($branchId, $branchIds, true);
    }

    /** The schedule is only loaded for branch-scoped users, so admin lists stay free of extra queries. */
    public function worksAtBranchOf(Queue|Appointment $record): bool
    {
        return $this->branchIds() === null || $this->worksAtBranch($record->schedule?->clinic_branch_id);
    }

    public function ownedClinic(): HasOne
    {
        return $this->hasOne(Clinic::class, 'owner_user_id');
    }

    public function grantedSubscriptionPeriods(): HasMany
    {
        return $this->hasMany(SubscriptionPeriod::class, 'granted_by_user_id');
    }

    public function doctor(): HasOne
    {
        return $this->hasOne(Doctor::class);
    }

    public function patientProfiles(): HasMany
    {
        return $this->hasMany(Patient::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'reminder_preferences' => 'array',
            'terms_accepted_at' => 'datetime',
            'account_type' => UserAccountType::class,
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
