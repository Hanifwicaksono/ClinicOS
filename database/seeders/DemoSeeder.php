<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\ClinicBranch;
use App\Models\DoctorSchedule;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    /**
     * Seed a complete, deterministic ClinicOS demonstration workspace.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('DemoSeeder hanya dapat dijalankan pada environment local.');

            return;
        }

        $this->call([
            RoleAndPermissionSeeder::class,
            SubscriptionPlanSeeder::class,
            AddonPriceSeeder::class,
            DemoUserSeeder::class,
            ClinicSeeder::class,
            ClinicSettingSeeder::class,
            ServiceSeeder::class,
            DoctorSeeder::class,
            DoctorScheduleSeeder::class,
            PatientSeeder::class,
            AppointmentSeeder::class,
            QueueSeeder::class,
            MedicalVisitSeeder::class,
            DemoOperationalSeeder::class,
            DemoClinicalSeeder::class,
            DemoCommercialSeeder::class,
            DemoBranchSeeder::class,
            DemoActivitySeeder::class,
        ]);

        $this->assignBranches();
        $this->call(DemoBillingSeeder::class);
    }

    /**
     * Demo seeders write clinics and schedules directly, so give every clinic its "Cabang Utama" and
     * branch assignments the same way registration and the branch backfill migrations would.
     */
    private function assignBranches(): void
    {
        foreach (Clinic::query()->get() as $clinic) {
            $main = ClinicBranch::query()->firstOrCreate(['clinic_id' => $clinic->id, 'slug' => 'cabang-utama'], [
                'name' => 'Cabang Utama', 'address' => $clinic->address, 'phone' => $clinic->phone,
            ]);
            DoctorSchedule::query()->whereNull('clinic_branch_id')->whereHas('doctor', fn ($query) => $query->where('clinic_id', $clinic->id))
                ->update(['clinic_branch_id' => $main->id]);

            // Staff seeded with explicit branches keep them; only unassigned staff fall back to the backfill rules.
            foreach (User::query()->where('clinic_id', $clinic->id)->role(['Doctor', 'Receptionist'])->whereDoesntHave('branches')->get() as $staff) {
                $branchIds = $staff->hasRole('Doctor')
                    ? DoctorSchedule::query()->whereHas('doctor', fn ($query) => $query->where('user_id', $staff->id))->pluck('clinic_branch_id')->push($main->id)->unique()->all()
                    : $clinic->branches()->where('is_active', true)->pluck('id')->all();
                $staff->branches()->syncWithoutDetaching($branchIds);
            }
        }
    }
}
