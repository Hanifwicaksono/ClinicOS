<?php

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicBranch;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_clinic_admin_can_create_service_for_own_clinic(): void
    {
        $clinic = Clinic::factory()->create();
        $admin = User::factory()->forClinic($clinic)->create();
        $admin->assignRole('Clinic Admin');

        $response = $this->actingAs($admin)->post(route('admin.services.store'), [
            'name' => 'Konsultasi Umum',
            'description' => 'Konsultasi dengan dokter umum.',
            'price' => 75000,
            'duration_minutes' => 30,
            'is_active' => true,
        ]);

        $response->assertRedirect(route('admin.services.index'));
        $this->assertDatabaseHas('services', [
            'clinic_id' => $clinic->id,
            'name' => 'Konsultasi Umum',
            'price' => 75000,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'clinic_id' => $clinic->id,
            'action' => 'service.created',
        ]);
    }

    public function test_service_branches_are_limited_to_the_admins_clinic_and_empty_means_all(): void
    {
        $clinic = Clinic::factory()->create();
        $admin = User::factory()->forClinic($clinic)->create();
        $admin->assignRole('Clinic Admin');
        $main = ClinicBranch::factory()->for($clinic)->create(['name' => 'Cabang Utama']);
        ClinicBranch::factory()->for($clinic)->create(['name' => 'Cabang Timur']);
        $foreign = ClinicBranch::factory()->create();
        $payload = ['name' => 'Scaling Gigi', 'price' => 200000, 'duration_minutes' => 45, 'is_active' => true];

        $this->actingAs($admin)->get(route('admin.services.create'))
            ->assertOk()->assertSee('Cabang Timur')->assertDontSee($foreign->name);
        $this->post(route('admin.services.store'), [...$payload, 'branch_ids' => [$foreign->id]])
            ->assertSessionHasErrors('branch_ids.0');
        $this->post(route('admin.services.store'), [...$payload, 'branch_ids' => [$main->id]])
            ->assertSessionHasNoErrors();

        $service = Service::query()->where('clinic_id', $clinic->id)->sole();
        $this->assertSame([$main->id], $service->branches()->pluck('clinic_branches.id')->all());

        $this->put(route('admin.services.update', $service), $payload)->assertSessionHasNoErrors();
        $this->assertSame(0, $service->branches()->count());
    }

    public function test_clinic_admin_cannot_edit_service_from_another_clinic(): void
    {
        $clinic = Clinic::factory()->create();
        $admin = User::factory()->forClinic($clinic)->create();
        $admin->assignRole('Clinic Admin');
        $otherService = Service::factory()->for(Clinic::factory()->create())->create();

        $this->actingAs($admin)
            ->get(route('admin.services.edit', $otherService))
            ->assertForbidden();
    }
}
