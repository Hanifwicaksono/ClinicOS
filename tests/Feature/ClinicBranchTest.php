<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicBranch;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicBranchTest extends TestCase
{
    use RefreshDatabase;

    public function test_backfill_gives_each_clinic_one_main_branch_and_assigns_its_schedules(): void
    {
        $schedule = DoctorSchedule::factory()->create(['clinic_branch_id' => null]);
        $otherSchedule = DoctorSchedule::factory()->create(['clinic_branch_id' => null]);
        $clinic = $schedule->doctor->clinic;
        $clinicWithBranch = ClinicBranch::factory()->create()->clinic;

        $backfill = require database_path('migrations/2026_12_04_074326_backfill_main_clinic_branches.php');
        $backfill->up();
        $backfill->up();

        $branch = $clinic->branches()->sole();
        $this->assertSame('Cabang Utama', $branch->name);
        $this->assertSame('cabang-utama', $branch->slug);
        $this->assertSame($clinic->address, $branch->address);
        $this->assertSame($branch->id, $schedule->fresh()->clinic_branch_id);
        $this->assertSame(
            $otherSchedule->doctor->clinic->branches()->sole()->id,
            $otherSchedule->fresh()->clinic_branch_id,
        );
        $this->assertSame(1, $clinicWithBranch->branches()->count());
        $this->assertSame(3, ClinicBranch::query()->count());
    }

    public function test_new_branches_get_a_slug_that_is_unique_within_their_clinic(): void
    {
        $clinic = Clinic::factory()->create();
        $otherClinic = Clinic::factory()->create();

        $first = ClinicBranch::factory()->for($clinic)->create(['name' => 'Cabang Kota Baru']);
        $clash = ClinicBranch::factory()->for($clinic)->create(['name' => 'Cabang kota-baru']);
        $otherClinicBranch = ClinicBranch::factory()->for($otherClinic)->create(['name' => 'Cabang Kota Baru']);
        $chosen = ClinicBranch::factory()->for($clinic)->create(['name' => 'Cabang Timur', 'slug' => 'timur']);

        $this->assertSame('cabang-kota-baru', $first->slug);
        $this->assertSame('cabang-kota-baru-2', $clash->slug);
        $this->assertSame('cabang-kota-baru', $otherClinicBranch->slug);
        $this->assertSame('timur', $chosen->slug);
    }

    public function test_staff_backfill_keeps_current_access_and_is_idempotent(): void
    {
        $this->seed(RoleAndPermissionSeeder::class);
        $clinic = Clinic::factory()->create();
        $main = ClinicBranch::factory()->for($clinic)->create(['name' => 'Cabang Utama']);
        $east = ClinicBranch::factory()->for($clinic)->create(['name' => 'Cabang Timur']);
        $closed = ClinicBranch::factory()->for($clinic)->create(['name' => 'Cabang Tutup', 'is_active' => false]);
        $otherClinicBranch = ClinicBranch::factory()->create();

        $travellingDoctor = Doctor::factory()->for($clinic)->create();
        DoctorSchedule::factory()->for($travellingDoctor)->create(['clinic_branch_id' => $east->id, 'day_of_week' => 1]);
        DoctorSchedule::factory()->for($travellingDoctor)->create(['clinic_branch_id' => $closed->id, 'day_of_week' => 2]);
        $newDoctor = Doctor::factory()->for($clinic)->create();
        $receptionist = User::factory()->forClinic($clinic)->create();
        $receptionist->assignRole('Receptionist');
        $admin = User::factory()->forClinic($clinic)->create();
        $admin->assignRole('Clinic Admin');

        $backfill = require database_path('migrations/2026_12_05_103956_backfill_branch_staff_assignments.php');
        $backfill->up();
        $backfill->up();

        $this->assertEqualsCanonicalizing([$east->id, $closed->id], $travellingDoctor->user->branches()->pluck('clinic_branches.id')->all());
        $this->assertSame([$main->id], $newDoctor->user->branches()->pluck('clinic_branches.id')->all());
        $this->assertEqualsCanonicalizing([$main->id, $east->id], $receptionist->branches()->pluck('clinic_branches.id')->all());
        $this->assertSame(0, $admin->branches()->count());
        $this->assertSame(0, $otherClinicBranch->users()->count());
        $this->assertDatabaseCount('clinic_branch_user', 5);
    }
}
