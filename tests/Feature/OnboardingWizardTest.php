<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicBranch;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Service;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ClinicRegistrationService;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class OnboardingWizardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleAndPermissionSeeder::class, SubscriptionPlanSeeder::class]);
    }

    public function test_setup_hub_shows_the_next_step_from_the_owners_own_clinic_only(): void
    {
        [$owner, $clinic] = $this->subscribedOwner();
        ClinicBranch::factory()->for($clinic)->create();
        $otherClinic = $this->fullySetUpClinic();

        $this->actingAs($owner)->get(route('onboarding.setup'))
            ->assertOk()
            ->assertSee('Langkah 5 dari 8')
            ->assertSee(route('admin.services.create', ['from_setup' => 1]), false)
            ->assertSee('Lewati, lanjutkan nanti dari dashboard')
            ->assertDontSee('siap menerima pasien')
            ->assertDontSee($otherClinic->services()->first()->name);
    }

    public function test_setup_hub_shows_completion_when_every_step_is_done(): void
    {
        [$owner, $clinic] = $this->subscribedOwner();
        $this->fullySetUpClinic($clinic);

        $this->actingAs($owner)->get(route('onboarding.setup'))
            ->assertOk()
            ->assertSee('Langkah 8 dari 8')
            ->assertSee($clinic->name.' siap menerima pasien')
            ->assertSee(route('public.clinic.show', $clinic), false);
    }

    public function test_setup_hub_requires_an_owner_with_an_active_plan(): void
    {
        $clinic = Clinic::factory()->create();
        $ownerWithoutPlan = User::factory()->clinicOwner($clinic)->create();
        $receptionist = User::factory()->forClinic($clinic)->create();
        $receptionist->assignRole('Receptionist');

        $this->actingAs($ownerWithoutPlan)->get(route('onboarding.setup'))
            ->assertRedirect(route('onboarding.plans.index'));
        $this->actingAs($receptionist)->get(route('onboarding.setup'))->assertForbidden();
    }

    public function test_saving_a_step_from_the_wizard_returns_the_owner_to_the_hub(): void
    {
        [$owner, $clinic] = $this->subscribedOwner();
        $staffAdmin = User::factory()->forClinic($clinic)->create();
        $staffAdmin->assignRole('Clinic Admin');
        $service = ['description' => null, 'price' => 75000, 'duration_minutes' => 30, 'is_active' => true];

        $this->actingAs($owner)->get(route('admin.services.create', ['from_setup' => 1]))
            ->assertOk()
            ->assertSee('<input type="hidden" name="from_setup" value="1">', false)
            ->assertSee('href="'.route('onboarding.setup').'"', false);
        $this->post(route('admin.services.store'), [...$service, 'name' => 'Konsultasi', 'from_setup' => 1])
            ->assertRedirect(route('onboarding.setup'));
        $this->post(route('admin.services.store'), [...$service, 'name' => 'Kontrol'])
            ->assertRedirect(route('admin.services.index'));
        $this->actingAs($staffAdmin)->post(route('admin.services.store'), [...$service, 'name' => 'Tindakan', 'from_setup' => 1])
            ->assertRedirect(route('admin.services.index'));

        $this->assertSame(3, $clinic->services()->count());

        foreach (['admin.branches.create', 'admin.staff.create', 'admin.doctor-schedules.create'] as $createRoute) {
            $this->actingAs($owner)->get(route($createRoute, ['from_setup' => 1]))
                ->assertOk()
                ->assertSee('<input type="hidden" name="from_setup" value="1">', false);
        }
    }

    public function test_server_failure_while_registering_the_clinic_keeps_the_input_and_offers_a_retry(): void
    {
        $owner = User::factory()->clinicOwnerCandidate()->create();
        $this->mock(ClinicRegistrationService::class)->shouldReceive('create')->andThrow(new RuntimeException('disk penuh'));

        $payload = [
            'name' => 'Klinik Pulih', 'slug' => 'klinik-pulih', 'is_active' => true,
            'opening_time' => '08:00', 'closing_time' => '17:00', 'timezone' => 'Asia/Jakarta', 'queue_prefix' => 'KP',
        ];

        $this->actingAs($owner)->from(route('onboarding.clinic.create'))->post(route('onboarding.clinic.store'), $payload)
            ->assertRedirect(route('onboarding.clinic.create'))
            ->assertSessionHasErrors(['save' => 'Data belum tersimpan karena gangguan sistem. Isian Anda masih ada, silakan coba simpan lagi.'])
            ->assertSessionHasInput('name', 'Klinik Pulih');

        $this->followingRedirects()->from(route('onboarding.clinic.create'))->post(route('onboarding.clinic.store'), $payload)
            ->assertOk()
            ->assertSee('Data belum tersimpan karena gangguan sistem.')
            ->assertSee('value="Klinik Pulih"', false);
        $this->assertDatabaseCount('clinics', 0);
    }

    public function test_server_failure_on_a_wizard_step_rolls_back_and_only_wizard_saves_are_recovered(): void
    {
        [$owner, $clinic] = $this->subscribedOwner();
        $this->mock(AuditLogger::class)->shouldReceive('record')->andThrow(new RuntimeException('audit gagal'));
        $service = ['name' => 'Konsultasi', 'price' => 75000, 'duration_minutes' => 30, 'is_active' => true];

        $this->actingAs($owner)->from(route('admin.services.create', ['from_setup' => 1]))
            ->post(route('admin.services.store'), [...$service, 'from_setup' => 1])
            ->assertRedirect(route('admin.services.create', ['from_setup' => 1]))
            ->assertSessionHasErrors('save')
            ->assertSessionHasInput('name', 'Konsultasi');
        $this->post(route('admin.services.store'), $service)->assertServerError();

        $this->assertSame(0, $clinic->services()->count());
    }

    /** @return array{User, Clinic} */
    private function subscribedOwner(): array
    {
        $clinic = Clinic::factory()->create();
        $owner = User::factory()->clinicOwner($clinic)->create();
        $this->actingAs($owner)->post(route('onboarding.plans.free'))->assertRedirect(route('onboarding.setup'));

        return [$owner, $clinic];
    }

    private function fullySetUpClinic(?Clinic $clinic = null): Clinic
    {
        $clinic ??= Clinic::factory()->create();
        $doctor = Doctor::factory()->for($clinic)->create();
        Service::factory()->for($clinic)->create(['name' => 'Layanan Klinik '.$clinic->id]);
        DoctorSchedule::factory()->for($doctor)->create();

        return $clinic;
    }
}
