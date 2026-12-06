<?php

namespace App\Policies;

use App\Models\ClinicBranch;
use App\Models\User;

/** Cabang adalah bagian dari profil klinik, jadi memakai permission clinic.*. */
class ClinicBranchPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('clinic.view') && $user->clinic_id !== null;
    }

    public function create(User $user): bool
    {
        return $user->can('clinic.update') && $user->clinic_id !== null;
    }

    public function update(User $user, ClinicBranch $branch): bool
    {
        return $user->can('clinic.update') && $user->clinic_id === $branch->clinic_id;
    }

    /** Whether the branch is still in use is checked by the controller so the owner gets a reason, not a 403. */
    public function delete(User $user, ClinicBranch $branch): bool
    {
        return $this->update($user, $branch);
    }
}
