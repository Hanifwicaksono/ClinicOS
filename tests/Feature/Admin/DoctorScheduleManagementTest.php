<?php

namespace Tests\Feature\Admin;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\ClinicBranch;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DoctorScheduleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_clinic_admin_can_create_schedule_within_operating_hours(): void
    {
        [$admin, $doctor] = $this->clinicTeam();

        $response = $this->actingAs($admin)->post(route('admin.doctor-schedules.store'), [
            'doctor_id' => $doctor->id,
            'clinic_branch_id' => $this->mainBranch($doctor)->id,
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '12:00',
            'quota' => 15,
            'is_active' => true,
        ]);

        $response->assertRedirect(route('admin.doctor-schedules.index'));
        $this->assertDatabaseHas('doctor_schedules', [
            'doctor_id' => $doctor->id,
            'clinic_branch_id' => $this->mainBranch($doctor)->id,
            'day_of_week' => 1,
            'quota' => 15,
        ]);
    }

    public function test_overlapping_schedule_is_rejected(): void
    {
        [$admin, $doctor] = $this->clinicTeam();
        DoctorSchedule::factory()->for($doctor)->create([
            'day_of_week' => 1,
            'start_time' => '09:00',
            'end_time' => '12:00',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.doctor-schedules.create'))
            ->post(route('admin.doctor-schedules.store'), [
                'doctor_id' => $doctor->id,
                'clinic_branch_id' => $this->mainBranch($doctor)->id,
                'day_of_week' => 1,
                'start_time' => '11:00',
                'end_time' => '13:00',
                'quota' => 10,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.doctor-schedules.create'))
            ->assertSessionHasErrors('start_time');
    }

    /** @return array<string, array{string}> */
    public static function bookedStatuses(): array
    {
        return ['booked' => ['BOOKED'], 'cancelled history' => ['CANCELLED'], 'completed history' => ['COMPLETED']];
    }

    #[DataProvider('bookedStatuses')]
    public function test_used_sessions_keep_their_doctor_while_quota_can_be_updated(string $status): void
    {
        [$admin, $doctor] = $this->clinicTeam();
        $schedule = DoctorSchedule::factory()->for($doctor)->create([
            'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '12:00', 'quota' => 10,
        ]);
        $replacementUser = User::factory()->forClinic($doctor->clinic)->create();
        $replacementUser->assignRole('Doctor');
        $replacement = Doctor::factory()->for($doctor->clinic)->for($replacementUser, 'user')->create();
        $schedule->branch->users()->attach($replacementUser);
        $appointment = Appointment::factory()->for($doctor->clinic)->for($doctor)
            ->for(Patient::factory()->for($doctor->clinic))->for(Service::factory()->for($doctor->clinic))
            ->for($schedule, 'schedule')->create(['status' => $status]);
        $payload = ['doctor_id' => $replacement->id, 'clinic_branch_id' => $schedule->clinic_branch_id, 'day_of_week' => 1,
            'start_time' => '09:00', 'end_time' => '12:00', 'quota' => 17, 'is_active' => true,
        ];
        $this->actingAs($admin)->putJson(route('admin.doctor-schedules.update', $schedule), $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('doctor_id');
        $this->assertSame($doctor->id, $schedule->refresh()->doctor_id);
        $this->assertSame(10, $schedule->quota);
        $this->assertSame($doctor->id, $appointment->refresh()->doctor_id);
        $this->putJson(route('admin.doctor-schedules.update', $schedule), [...$payload, 'doctor_id' => $doctor->id])
            ->assertRedirect(route('admin.doctor-schedules.index'));
        $this->assertSame(17, $schedule->refresh()->quota);
    }

    public function test_unused_session_can_be_reassigned_only_by_its_clinic_admin(): void
    {
        [$admin, $doctor] = $this->clinicTeam();
        $schedule = DoctorSchedule::factory()->for($doctor)->create([
            'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '12:00',
        ]);
        $replacementUser = User::factory()->forClinic($doctor->clinic)->create();
        $replacementUser->assignRole('Doctor');
        $replacement = Doctor::factory()->for($doctor->clinic)->for($replacementUser, 'user')->create();
        $payload = ['doctor_id' => $replacement->id, 'clinic_branch_id' => $schedule->clinic_branch_id, 'day_of_week' => 1,
            'start_time' => '09:00', 'end_time' => '12:00', 'quota' => 17, 'is_active' => true,
        ];
        foreach (['Doctor', 'Receptionist', 'Patient', 'Platform Admin'] as $role) {
            $actor = User::factory()->forClinic($doctor->clinic)->create();
            $actor->assignRole($role);
            $this->actingAs($actor)->putJson(route('admin.doctor-schedules.update', $schedule), $payload)->assertForbidden();
        }
        [$foreignAdmin, $foreignDoctor] = $this->clinicTeam();
        $this->actingAs($foreignAdmin)->putJson(route('admin.doctor-schedules.update', $schedule), $payload)->assertForbidden();
        $this->actingAs($admin)->putJson(route('admin.doctor-schedules.update', $schedule), [...$payload, 'doctor_id' => $foreignDoctor->id])
            ->assertUnprocessable()->assertJsonValidationErrors('doctor_id');
        $this->assertSame($doctor->id, $schedule->refresh()->doctor_id);
        $this->putJson(route('admin.doctor-schedules.update', $schedule), $payload)
            ->assertJsonValidationErrors(['clinic_branch_id' => 'Dokter belum ditugaskan di cabang ini. Tambahkan cabang ini di data staf dokter terlebih dahulu.']);
        $replacementUser->branches()->attach($schedule->clinic_branch_id);
        $this->putJson(route('admin.doctor-schedules.update', $schedule), $payload)->assertRedirect();
        $this->assertSame($replacement->id, $schedule->refresh()->doctor_id);
    }

    public function test_schedule_branch_must_be_an_active_branch_of_the_same_clinic(): void
    {
        [$admin, $doctor] = $this->clinicTeam();
        $payload = ['doctor_id' => $doctor->id, 'day_of_week' => 1,
            'start_time' => '09:00', 'end_time' => '12:00', 'quota' => 10, 'is_active' => true,
        ];

        $foreignBranch = ClinicBranch::factory()->create(['name' => 'Cabang Klinik Lain']);
        $inactiveBranch = ClinicBranch::factory()->for($doctor->clinic)->create(['name' => 'Cabang Tutup', 'is_active' => false]);

        $this->actingAs($admin)->get(route('admin.doctor-schedules.create'))
            ->assertOk()
            ->assertSee('Cabang Utama')
            ->assertDontSee($foreignBranch->name)
            ->assertDontSee($inactiveBranch->name);

        foreach ([null, $foreignBranch->id, $inactiveBranch->id] as $branchId) {
            $this->actingAs($admin)->postJson(route('admin.doctor-schedules.store'), [...$payload, 'clinic_branch_id' => $branchId])
                ->assertUnprocessable()->assertJsonValidationErrors('clinic_branch_id');
        }

        $this->assertDatabaseCount('doctor_schedules', 0);
    }

    public function test_used_session_keeps_its_branch(): void
    {
        [$admin, $doctor] = $this->clinicTeam();
        $schedule = DoctorSchedule::factory()->for($doctor)->create([
            'day_of_week' => 1, 'start_time' => '09:00', 'end_time' => '12:00',
        ]);
        Appointment::factory()->for($doctor->clinic)->for($doctor)
            ->for(Patient::factory()->for($doctor->clinic))->for(Service::factory()->for($doctor->clinic))
            ->for($schedule, 'schedule')->create();
        $otherBranch = ClinicBranch::factory()->for($doctor->clinic)->create();

        $this->actingAs($admin)->putJson(route('admin.doctor-schedules.update', $schedule), [
            'doctor_id' => $doctor->id, 'clinic_branch_id' => $otherBranch->id, 'day_of_week' => 1,
            'start_time' => '09:00', 'end_time' => '12:00', 'quota' => 10, 'is_active' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('clinic_branch_id');

        $this->assertNotSame($otherBranch->id, $schedule->refresh()->clinic_branch_id);
    }

    public function test_schedule_must_fit_its_branch_hours_or_the_clinic_hours_when_the_branch_has_none(): void
    {
        [$admin, $doctor] = $this->clinicTeam();
        $eveningBranch = ClinicBranch::factory()->for($doctor->clinic)->create(['opening_time' => '16:00', 'closing_time' => '21:00']);
        $eveningBranch->users()->attach($doctor->user_id);
        $payload = ['doctor_id' => $doctor->id, 'day_of_week' => 1, 'quota' => 10, 'is_active' => true];

        $this->actingAs($admin)->postJson(route('admin.doctor-schedules.store'), [...$payload, 'clinic_branch_id' => $this->mainBranch($doctor)->id, 'start_time' => '18:00', 'end_time' => '20:00'])
            ->assertJsonValidationErrors(['start_time' => 'Jadwal harus berada di dalam jam operasional cabang (08:00–17:00).']);
        $this->postJson(route('admin.doctor-schedules.store'), [...$payload, 'clinic_branch_id' => $eveningBranch->id, 'start_time' => '09:00', 'end_time' => '12:00'])
            ->assertJsonValidationErrors(['start_time' => 'Jadwal harus berada di dalam jam operasional cabang (16:00–21:00).']);
        $this->postJson(route('admin.doctor-schedules.store'), [...$payload, 'clinic_branch_id' => $eveningBranch->id, 'start_time' => '18:00', 'end_time' => '20:00'])
            ->assertRedirect(route('admin.doctor-schedules.index'));

        $this->assertDatabaseHas('doctor_schedules', ['clinic_branch_id' => $eveningBranch->id, 'start_time' => '18:00:00']);
    }

    public function test_doctor_can_be_scheduled_only_at_assigned_branches_and_editing_an_existing_session_is_not_blocked(): void
    {
        [$admin, $doctor] = $this->clinicTeam();
        $north = ClinicBranch::factory()->for($doctor->clinic)->create(['name' => 'Cabang Utara']);
        $south = ClinicBranch::factory()->for($doctor->clinic)->create(['name' => 'Cabang Selatan']);
        $north->users()->attach($doctor->user_id);
        $payload = ['doctor_id' => $doctor->id, 'day_of_week' => 2, 'start_time' => '09:00', 'end_time' => '12:00', 'quota' => 10, 'is_active' => true];

        $this->actingAs($admin)->postJson(route('admin.doctor-schedules.store'), [...$payload, 'clinic_branch_id' => $north->id])->assertRedirect();
        $this->postJson(route('admin.doctor-schedules.store'), [...$payload, 'day_of_week' => 3, 'clinic_branch_id' => $this->mainBranch($doctor)->id])->assertRedirect();
        $this->postJson(route('admin.doctor-schedules.store'), [...$payload, 'day_of_week' => 4, 'clinic_branch_id' => $south->id])
            ->assertJsonValidationErrors('clinic_branch_id');

        $legacy = DoctorSchedule::factory()->for($doctor)->create(['clinic_branch_id' => $south->id, 'day_of_week' => 5, 'start_time' => '09:00', 'end_time' => '12:00']);
        $this->putJson(route('admin.doctor-schedules.update', $legacy), [...$payload, 'day_of_week' => 5, 'clinic_branch_id' => $south->id, 'quota' => 25])->assertRedirect();
        $this->assertSame(25, $legacy->refresh()->quota);
        $this->assertSame(2, DoctorSchedule::query()->whereIn('clinic_branch_id', [$north->id, $this->mainBranch($doctor)->id])->count());
    }

    private function mainBranch(Doctor $doctor): ClinicBranch
    {
        return $doctor->clinic->branches()->where('name', 'Cabang Utama')->sole();
    }

    /** @return array{User, Doctor} */
    private function clinicTeam(): array
    {
        $clinic = Clinic::factory()->create();
        $clinic->settings()->create([
            'opening_time' => '08:00',
            'closing_time' => '17:00',
            'timezone' => 'Asia/Jakarta',
            'queue_prefix' => 'A',
        ]);
        $admin = User::factory()->forClinic($clinic)->create();
        $admin->assignRole('Clinic Admin');
        $doctorUser = User::factory()->forClinic($clinic)->create();
        $doctorUser->assignRole('Doctor');
        $doctor = Doctor::factory()->for($clinic)->for($doctorUser, 'user')->create();
        ClinicBranch::factory()->for($clinic)->create(['name' => 'Cabang Utama'])->users()->attach($doctorUser);

        return [$admin, $doctor];
    }
}
