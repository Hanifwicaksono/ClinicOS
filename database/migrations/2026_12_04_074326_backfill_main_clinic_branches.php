<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Give every clinic without a branch a "Cabang Utama" and attach its unassigned schedules to it.
     */
    public function up(): void
    {
        $now = now();

        DB::table('clinics')
            ->whereNotExists(fn ($query) => $query->from('clinic_branches')->whereColumn('clinic_branches.clinic_id', 'clinics.id'))
            ->orderBy('id')
            ->each(function (object $clinic) use ($now): void {
                $branchId = DB::table('clinic_branches')->insertGetId([
                    'clinic_id' => $clinic->id,
                    'name' => 'Cabang Utama',
                    // The slug column arrives in a later migration; include it only when re-run after that one.
                    ...(Schema::hasColumn('clinic_branches', 'slug') ? ['slug' => 'cabang-utama'] : []),
                    ...(Schema::hasColumn('clinic_branches', 'code') ? ['code' => 'C1'] : []),
                    ...(Schema::hasColumn('clinic_branches', 'uuid') ? ['uuid' => (string) Str::uuid7()] : []),
                    'address' => $clinic->address,
                    'phone' => $clinic->phone,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                DB::table('doctor_schedules')
                    ->whereNull('clinic_branch_id')
                    ->whereIn('doctor_id', DB::table('doctors')->select('id')->where('clinic_id', $clinic->id))
                    ->update(['clinic_branch_id' => $branchId]);
            });
    }

    /**
     * Data-only migration; the schema rollback drops the branches.
     */
    public function down(): void {}
};
