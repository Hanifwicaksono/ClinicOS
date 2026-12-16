<?php

namespace Database\Seeders;

use App\Models\ClinicBranch;
use App\Models\Doctor;
use Illuminate\Database\Seeder;

class DoctorScheduleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $doctor = Doctor::query()->whereHas('user', fn ($query) => $query->where('email', 'doctor@clinicos.test'))->first();

        if ($doctor === null) {
            return;
        }

        $branchIds = ClinicBranch::query()->where('clinic_id', $doctor->clinic_id)->pluck('id', 'slug');

        foreach (range(0, 6) as $dayOfWeek) {
            $doctor->schedules()->updateOrCreate(
                ['day_of_week' => $dayOfWeek],
                [
                    'clinic_branch_id' => $branchIds['cabang-utama'],
                    'start_time' => '00:00',
                    'end_time' => '23:59',
                    'quota' => 16,
                    'is_active' => true,
                ],
            );
        }

        $pediatrician = Doctor::query()->whereHas('user', fn ($query) => $query->where('email', 'pediatrician@clinicos.test'))->first();

        // Within Cabang Dago's own opening hours (07:00-21:00).
        foreach (range(0, 6) as $dayOfWeek) {
            $pediatrician?->schedules()->updateOrCreate(
                ['day_of_week' => $dayOfWeek],
                ['clinic_branch_id' => $branchIds['dago'], 'start_time' => '08:00', 'end_time' => '20:00', 'quota' => 20, 'is_active' => true],
            );
        }
    }
}
