<?php

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicBranch;
use App\Models\ClinicReportExport;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicBranchManagementTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);

        $this->clinic = Clinic::factory()->create();
        $this->admin = User::factory()->forClinic($this->clinic)->create();
        $this->admin->assignRole('Clinic Admin');
    }

    public function test_clinic_admin_can_create_and_list_branch_for_own_clinic(): void
    {
        $otherBranch = ClinicBranch::factory()->create(['name' => 'Cabang Klinik Lain']);

        $this->actingAs($this->admin)->post(route('admin.branches.store'), [
            'name' => 'Cabang Selatan',
            'address' => 'Jl. Selatan 1',
            'phone' => '0211234567',
            'is_active' => true,
        ])->assertRedirect(route('admin.branches.index'));

        $this->assertDatabaseHas('clinic_branches', ['clinic_id' => $this->clinic->id, 'name' => 'Cabang Selatan']);
        $this->assertDatabaseHas('audit_logs', ['clinic_id' => $this->clinic->id, 'action' => 'branch.created']);

        $this->get(route('admin.branches.index'))
            ->assertOk()
            ->assertSee('Cabang Selatan')
            ->assertDontSee($otherBranch->name);
    }

    public function test_branch_name_is_unique_per_clinic_only(): void
    {
        ClinicBranch::factory()->for($this->clinic)->create(['name' => 'Cabang Utama']);
        ClinicBranch::factory()->create(['name' => 'Cabang Barat']);

        $this->actingAs($this->admin)
            ->post(route('admin.branches.store'), ['name' => 'Cabang Utama', 'is_active' => true])
            ->assertSessionHasErrors('name');
        $this->post(route('admin.branches.store'), ['name' => 'Cabang Barat', 'is_active' => true])
            ->assertSessionHasNoErrors();
    }

    public function test_clinic_admin_cannot_open_or_update_branch_from_another_clinic(): void
    {
        $otherBranch = ClinicBranch::factory()->create();

        $this->actingAs($this->admin)->get(route('admin.branches.edit', $otherBranch))->assertForbidden();
        $this->put(route('admin.branches.update', $otherBranch), ['name' => 'Diambil alih', 'is_active' => true])
            ->assertForbidden();

        $this->assertNotSame('Diambil alih', $otherBranch->fresh()->name);
    }

    public function test_branch_cannot_be_deactivated_while_it_has_active_schedules_or_is_the_last_active_branch(): void
    {
        $branch = ClinicBranch::factory()->for($this->clinic)->create();
        $schedule = DoctorSchedule::factory()->create([
            'doctor_id' => Doctor::factory()->for($this->clinic),
            'clinic_branch_id' => $branch->id,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.branches.update', $branch), ['name' => $branch->name, 'is_active' => false])
            ->assertSessionHasErrors(['is_active' => 'Cabang masih dipakai jadwal aktif. Nonaktifkan atau pindahkan jadwalnya terlebih dahulu.']);

        $schedule->update(['is_active' => false]);

        $this->put(route('admin.branches.update', $branch), ['name' => $branch->name, 'is_active' => false])
            ->assertSessionHasErrors(['is_active' => 'Klinik harus memiliki minimal satu cabang aktif.']);

        ClinicBranch::factory()->for($this->clinic)->create();

        $this->put(route('admin.branches.update', $branch), ['name' => $branch->name, 'is_active' => false])
            ->assertRedirect(route('admin.branches.index'));
        $this->assertFalse($branch->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['clinic_id' => $this->clinic->id, 'action' => 'branch.updated']);
    }

    public function test_branch_slug_is_generated_kept_or_validated(): void
    {
        ClinicBranch::factory()->for($this->clinic)->create(['name' => 'Cabang Utama', 'slug' => 'utama']);
        ClinicBranch::factory()->create(['slug' => 'barat']);

        $this->actingAs($this->admin)
            ->post(route('admin.branches.store'), ['name' => 'Cabang Barat', 'slug' => '', 'is_active' => true])
            ->assertSessionHasNoErrors();
        $branch = ClinicBranch::query()->where('clinic_id', $this->clinic->id)->where('name', 'Cabang Barat')->sole();
        $this->assertSame('cabang-barat', $branch->slug);

        $this->put(route('admin.branches.update', $branch), ['name' => 'Cabang Barat Baru', 'slug' => '', 'is_active' => true])
            ->assertSessionHasNoErrors();
        $this->assertSame('cabang-barat', $branch->fresh()->slug);

        $this->put(route('admin.branches.update', $branch), ['name' => 'Cabang Barat Baru', 'slug' => 'Barat', 'is_active' => true])
            ->assertSessionHasNoErrors();
        $this->assertSame('barat', $branch->fresh()->slug);

        foreach (['utama', 'ada spasi', 'akhir-'] as $slug) {
            $this->put(route('admin.branches.update', $branch), ['name' => 'Cabang Barat Baru', 'slug' => $slug, 'is_active' => true])
                ->assertSessionHasErrors('slug');
        }

        $this->get(route('admin.branches.edit', $branch))
            ->assertOk()
            ->assertSee(route('public.booking.create', ['clinic' => $this->clinic->slug, 'cabang' => 'barat']), false);
    }

    public function test_branch_hours_need_both_ends_and_cannot_exclude_active_schedules(): void
    {
        $this->clinic->settings()->create(['opening_time' => '08:00', 'closing_time' => '17:00', 'timezone' => 'Asia/Jakarta', 'queue_prefix' => 'A']);
        $branch = ClinicBranch::factory()->for($this->clinic)->create(['name' => 'Cabang Utama']);
        DoctorSchedule::factory()->create([
            'doctor_id' => Doctor::factory()->for($this->clinic),
            'clinic_branch_id' => $branch->id,
            'day_of_week' => 1, 'start_time' => '08:00', 'end_time' => '12:00',
        ]);
        $payload = ['name' => $branch->name, 'is_active' => true];

        $this->actingAs($this->admin)->put(route('admin.branches.update', $branch), [...$payload, 'opening_time' => '08:00'])
            ->assertSessionHasErrors('closing_time');
        $this->put(route('admin.branches.update', $branch), [...$payload, 'opening_time' => '13:00', 'closing_time' => '10:00'])
            ->assertSessionHasErrors(['opening_time', 'closing_time']);
        $this->put(route('admin.branches.update', $branch), [...$payload, 'opening_time' => '09:00', 'closing_time' => '20:00'])
            ->assertSessionHasErrors(['opening_time' => 'Jam baru tidak mencakup jadwal aktif berikut: Senin 08:00–12:00 ('.DoctorSchedule::query()->sole()->doctor->user->name.'). Ubah atau nonaktifkan jadwalnya terlebih dahulu.']);

        $this->put(route('admin.branches.update', $branch), [...$payload, 'opening_time' => '07:00', 'closing_time' => '20:00'])
            ->assertSessionHasNoErrors();
        $this->assertSame(['07:00', '20:00'], $branch->fresh()->hours($this->clinic->settings));

        $this->put(route('admin.branches.update', $branch), [...$payload, 'opening_time' => '', 'closing_time' => ''])->assertSessionHasNoErrors();
        $this->assertSame(['08:00', '17:00'], $branch->fresh()->hours($this->clinic->fresh()->settings));
    }

    public function test_unused_branch_can_be_deleted_with_its_assignments(): void
    {
        $main = ClinicBranch::factory()->for($this->clinic)->create(['name' => 'Cabang Utama']);
        $unused = ClinicBranch::factory()->for($this->clinic)->create(['name' => 'Cabang Salah Ketik']);
        $receptionist = User::factory()->forClinic($this->clinic)->create();
        $unused->users()->attach($receptionist);

        $this->actingAs($this->admin)->get(route('admin.branches.index'))
            ->assertOk()
            ->assertSee('action="'.route('admin.branches.destroy', $unused).'"', false);

        // Deleting the only assignment would silently widen the receptionist's access to every branch.
        $this->delete(route('admin.branches.destroy', $unused))
            ->assertSessionHasErrors(['branch' => 'Cabang ini satu-satunya cabang tugas sebagian staf. Pindahkan tugas mereka terlebih dahulu di menu Staf.']);
        $main->users()->attach($receptionist);

        $this->delete(route('admin.branches.destroy', $unused))
            ->assertRedirect(route('admin.branches.index'))
            ->assertSessionHasNoErrors();

        $this->assertModelMissing($unused);
        $this->assertSame([$main->id], $receptionist->branches()->pluck('clinic_branches.id')->all());
        $this->assertDatabaseHas('audit_logs', ['clinic_id' => $this->clinic->id, 'action' => 'branch.deleted']);
    }

    public function test_branch_used_by_any_schedule_or_the_last_active_branch_cannot_be_deleted(): void
    {
        $main = ClinicBranch::factory()->for($this->clinic)->create(['name' => 'Cabang Utama']);
        $used = ClinicBranch::factory()->for($this->clinic)->create(['is_active' => false]);
        DoctorSchedule::factory()->create([
            'doctor_id' => Doctor::factory()->for($this->clinic),
            'clinic_branch_id' => $used->id,
            'is_active' => false,
        ]);

        $this->actingAs($this->admin)->get(route('admin.branches.index'))
            ->assertOk()
            ->assertDontSee('action="'.route('admin.branches.destroy', $used).'"', false)
            ->assertDontSee('action="'.route('admin.branches.destroy', $main).'"', false);

        $this->delete(route('admin.branches.destroy', $used))
            ->assertSessionHasErrors(['branch' => 'Cabang sudah pernah dipakai jadwal dokter. Nonaktifkan cabang ini, jangan dihapus.']);
        $this->delete(route('admin.branches.destroy', $main))
            ->assertSessionHasErrors(['branch' => 'Klinik harus memiliki minimal satu cabang aktif.']);
        $reported = ClinicBranch::factory()->for($this->clinic)->create();
        ClinicReportExport::factory()->create(['clinic_id' => $this->clinic->id, 'clinic_branch_id' => $reported->id]);
        $this->delete(route('admin.branches.destroy', $reported))
            ->assertSessionHasErrors(['branch' => 'Cabang sudah dipakai di laporan klinik. Nonaktifkan cabang ini, jangan dihapus.']);

        $this->assertModelExists($used);
        $this->assertModelExists($main);
        $this->assertModelExists($reported);
    }

    public function test_clinic_admin_cannot_delete_branch_from_another_clinic(): void
    {
        $otherBranch = ClinicBranch::factory()->create();
        ClinicBranch::factory()->for($otherBranch->clinic)->create();

        $this->actingAs($this->admin)->delete(route('admin.branches.destroy', $otherBranch))->assertForbidden();

        $this->assertModelExists($otherBranch);
    }
}
