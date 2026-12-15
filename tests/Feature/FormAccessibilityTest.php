<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Livewire\Volt\Volt;
use Tests\TestCase;

class FormAccessibilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_login_errors_are_linked_to_their_fields(): void
    {
        Volt::test('pages.auth.login')
            ->assertDontSeeHtml('aria-invalid="true"')
            ->call('login')
            ->assertSeeHtml('aria-invalid="true" aria-describedby="email-error"')
            ->assertSeeHtml('aria-invalid="true" aria-describedby="password-error"')
            ->assertSeeHtmlInOrder(['id="email-error"', 'Email wajib diisi.', 'id="password-error"', 'Kata sandi wajib diisi.']);
    }

    public function test_failed_form_exposes_indonesian_errors_by_field(): void
    {
        $this->actingAs($this->staff('Clinic Admin'))
            ->followingRedirects()
            ->from(route('admin.services.create'))
            ->post(route('admin.services.store'), ['duration_minutes' => 1])
            ->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('data-field-errors="{&quot;name&quot;:[&quot;Nama wajib diisi.&quot;]', false)
            ->assertSee('Durasi harus bernilai minimal 5.');
    }

    public function test_nested_field_names_are_translated(): void
    {
        $validator = Validator::make(['diagnoses' => [['name' => '']]], ['diagnoses.*.name' => ['required']]);

        $this->assertSame(['Nama diagnosis wajib diisi.'], $validator->errors()->all());
    }

    public function test_page_titles_are_distinct_without_exposing_patient_names(): void
    {
        $receptionist = $this->staff('Receptionist');
        $patient = Patient::factory()->for($receptionist->clinic)->create(['name' => 'Nadia Rahasia']);

        $this->actingAs($receptionist)->get(route('receptionist.patients.create'))
            ->assertSee('<title>Pasien baru · ', false);
        $this->get(route('receptionist.patients.show', $patient))
            ->assertSee('<title>Detail pasien · ', false)
            ->assertSee('Nadia Rahasia');
    }

    private function staff(string $role): User
    {
        $user = User::factory()->forClinic(Clinic::factory()->create())->create();
        $user->assignRole($role);

        return $user;
    }
}
