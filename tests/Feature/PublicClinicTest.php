<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicBranch;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Service;
use App\Models\User;
use App\UserAccountType;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicClinicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_active_clinic_public_page_lists_only_active_services_and_doctors(): void
    {
        $clinic = Clinic::factory()->create();
        Service::factory()->for($clinic)->create(['name' => 'Konsultasi Umum', 'is_active' => true]);
        Service::factory()->for($clinic)->create(['name' => 'Layanan Rahasia', 'is_active' => false]);
        $doctorUser = User::factory()->forClinic($clinic)->create(['name' => 'dr. Aktif']);
        $doctor = Doctor::factory()->for($clinic)->for($doctorUser)->create();
        DoctorSchedule::factory()->for($doctor)->create(['day_of_week' => 1]);

        $this->get(route('public.clinic.show', $clinic))
            ->assertOk()
            ->assertSee('Konsultasi Umum')
            ->assertSee('dr. Aktif')
            ->assertDontSee('Layanan Rahasia');
    }

    public function test_inactive_clinic_public_page_is_not_accessible(): void
    {
        $clinic = Clinic::factory()->create(['is_active' => false]);

        $this->get(route('public.clinic.show', $clinic))->assertNotFound();
    }

    public function test_public_urls_resolve_only_the_clinic_named_by_the_subdomain(): void
    {
        $first = Clinic::factory()->create(['name' => 'Klinik Pertama', 'slug' => 'pertama']);
        $second = Clinic::factory()->create(['name' => 'Klinik Kedua', 'slug' => 'kedua']);
        $baseDomain = parse_url(config('app.url'), PHP_URL_HOST);
        $clinicDomain = filter_var($baseDomain, FILTER_VALIDATE_IP) ? 'localhost' : $baseDomain;

        $this->assertSame('pertama.'.$clinicDomain, parse_url(route('public.clinic.show', $first), PHP_URL_HOST));
        $this->get(route('public.clinic.show', $first))
            ->assertOk()
            ->assertSee('Klinik Pertama')
            ->assertDontSee('Klinik Kedua')
            ->assertSee(route('public.booking.create', $first), false);
        $this->get(route('public.clinic.show', $second))
            ->assertOk()
            ->assertSee('Klinik Kedua')
            ->assertDontSee('Klinik Pertama');
        $this->get(route('public.clinic.show', ['clinic' => 'tidak-ada']))->assertNotFound();
        $this->get(rtrim(route('public.clinic.show', $first), '/').'/login')->assertNotFound();
        $this->get(rtrim(route('welcome'), '/').'/clinic/pertama')->assertNotFound();
    }

    public function test_reserved_clinic_subdomain_is_not_public(): void
    {
        Clinic::factory()->create(['slug' => 'www']);

        $this->get(route('public.clinic.show', ['clinic' => 'www']))->assertNotFound();
    }

    public function test_public_page_displays_the_clinic_logo_when_available(): void
    {
        $clinic = Clinic::factory()->create(['logo_path' => 'clinic-logos/clinic-logo.png']);

        $this->get(route('public.clinic.show', $clinic))
            ->assertOk()
            ->assertSee('storage/clinic-logos/clinic-logo.png');
    }

    public function test_clinic_page_links_guests_to_login_and_patients_to_their_dashboard(): void
    {
        $clinic = Clinic::factory()->create();

        $this->get(route('public.clinic.show', $clinic))
            ->assertOk()
            ->assertSee('Masuk untuk booking');

        $patient = User::factory()->create(['account_type' => UserAccountType::Patient]);
        $patient->assignRole('Patient');

        $this->actingAs($patient)->get(route('public.clinic.show', $clinic))
            ->assertOk()
            ->assertSee('Buat booking')
            ->assertSee('Dashboard pasien');
    }

    public function test_clinic_page_lists_active_branches_with_their_sessions_and_booking_links(): void
    {
        $clinic = Clinic::factory()->create();
        $clinic->settings()->create(['opening_time' => '08:00', 'closing_time' => '17:00', 'timezone' => 'Asia/Jakarta', 'queue_prefix' => 'A']);
        $main = ClinicBranch::factory()->for($clinic)->create(['name' => 'Cabang Utama', 'slug' => 'utama']);
        $east = ClinicBranch::factory()->for($clinic)->create(['name' => 'Cabang Timur', 'slug' => 'timur', 'opening_time' => '16:00', 'closing_time' => '21:00']);
        ClinicBranch::factory()->for($clinic)->create(['name' => 'Cabang Tutup', 'is_active' => false]);
        $doctor = Doctor::factory()->for($clinic)->for(User::factory()->forClinic($clinic)->create(['name' => 'dr. Keliling']))->create();
        DoctorSchedule::factory()->for($doctor)->create(['clinic_branch_id' => $east->id, 'day_of_week' => 2, 'start_time' => '17:00', 'end_time' => '20:00']);

        $this->get(route('public.clinic.show', $clinic))
            ->assertOk()
            ->assertSeeInOrder(['BUKA 08:00 – 17:00', 'Cabang Utama', 'Jadwal praktik di cabang ini belum tersedia.', 'BUKA 16:00 – 21:00', 'Cabang Timur', 'Selasa · dr. Keliling', '17:00 – 20:00'])
            ->assertSee(route('public.booking.create', ['clinic' => $clinic, 'cabang' => 'timur']), false)
            ->assertSee(route('public.booking.create', ['clinic' => $clinic, 'cabang' => 'utama']), false)
            ->assertDontSee('Cabang Tutup');

        $east->update(['is_active' => false]);
        DoctorSchedule::query()->update(['clinic_branch_id' => $main->id]);

        $this->get(route('public.clinic.show', $clinic))
            ->assertOk()
            ->assertDontSee('CABANG KLINIK');
    }
}
