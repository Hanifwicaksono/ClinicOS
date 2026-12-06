<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Assign doctors to the branches they already practise at (or their clinic's first active branch)
     * and receptionists to every active branch, so nobody loses access when branch scoping starts.
     */
    public function up(): void
    {
        DB::table('doctors')->whereNotNull('user_id')->orderBy('id')->each(function (object $doctor): void {
            $branchIds = DB::table('doctor_schedules')->where('doctor_id', $doctor->id)
                ->whereNotNull('clinic_branch_id')->distinct()->pluck('clinic_branch_id');

            if ($branchIds->isEmpty()) {
                $branchIds = DB::table('clinic_branches')->where('clinic_id', $doctor->clinic_id)
                    ->where('is_active', true)->orderBy('id')->limit(1)->pluck('id');
            }

            $this->assign($doctor->user_id, $branchIds->all());
        });

        DB::table('users')
            ->whereNotNull('users.clinic_id')
            ->whereExists(fn ($query) => $query->from('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->whereColumn('model_has_roles.model_id', 'users.id')
                ->where('model_has_roles.model_type', 'App\\Models\\User')
                ->where('roles.name', 'Receptionist'))
            ->orderBy('users.id')
            ->select(['users.id', 'users.clinic_id'])
            ->each(function (object $user): void {
                $this->assign($user->id, DB::table('clinic_branches')->where('clinic_id', $user->clinic_id)
                    ->where('is_active', true)->pluck('id')->all());
            });
    }

    /**
     * Data-only migration; the schema rollback drops the pivot.
     */
    public function down(): void {}

    /** @param  list<int>  $branchIds */
    private function assign(int $userId, array $branchIds): void
    {
        DB::table('clinic_branch_user')->insertOrIgnore(
            array_map(fn (int $branchId): array => ['clinic_branch_id' => $branchId, 'user_id' => $userId], $branchIds),
        );
    }
};
