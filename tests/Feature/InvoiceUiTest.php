<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\PatientBill;
use App\Models\PatientBillEntry;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use App\VisitStatus;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InvoiceUiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_filter_search_and_tenant_isolation_work_without_legacy_url_changes(): void
    {
        [$clinic, $staff, $draft, $paid, $foreign] = $this->fixtures();

        $this->actingAs($staff)
            ->get(route('patient-billing.index'))
            ->assertOk()
            ->assertSeeText($draft->patient->name)
            ->assertSeeText($paid->patient->name);

        $this->actingAs($staff)
            ->get(route('patient-billing.index', ['status' => 'draft']))
            ->assertOk()
            ->assertSeeText($draft->bill_number)
            ->assertDontSeeText($paid->bill_number);

        $this->actingAs($staff)
            ->get(route('patient-billing.index', ['status' => 'lunas']))
            ->assertOk()
            ->assertSeeText($paid->bill_number)
            ->assertDontSeeText($draft->bill_number);

        $this->actingAs($staff)
            ->get(route('patient-billing.index', ['search' => $draft->patient->name]))
            ->assertOk()
            ->assertSeeText($draft->bill_number)
            ->assertDontSeeText($paid->bill_number);

        $this->actingAs($staff)
            ->get(route('patient-billing.show', $foreign))
            ->assertForbidden();

        $this->assertSame($clinic->id, $draft->clinic_id);
    }

    public function test_access_roles_and_detail_metadata_are_authorized(): void
    {
        [$clinic, $staff, $draft, $paid, $foreign] = $this->fixtures();

        $this->actingAs($staff)
            ->get(route('patient-billing.show', $paid))
            ->assertOk()
            ->assertSeeText('Identitas dan kunjungan')
            ->assertSeeText('Rincian layanan')
            ->assertSeeText('Poli')
            ->assertSeeText('Satu layanan utama')
            ->assertSeeText('Rp 1.000')
            ->assertSeeText('Spesialisasi dokter');

        $platform = User::factory()->platformAdmin()->create();
        $this->actingAs($platform)
            ->get(route('patient-billing.show', $paid))
            ->assertForbidden();

        [$clinic, $staff, $draft, $paid, $foreign, $foreignStaff] = $this->fixtures();
        $this->actingAs($foreignStaff)
            ->get(route('patient-billing.show', $paid))
            ->assertForbidden();
    }

    /** @return array{Clinic,User,PatientBill,PatientBill,PatientBill,User}
     */
    private function fixtures(): array
    {
        $clinic = Clinic::factory()->create(['name' => 'Invoice Clinic']);
        $foreignClinic = Clinic::factory()->create(['name' => 'Foreign Invoice Clinic']);

        $staff = User::factory()->forClinic($clinic)->create(['name' => 'Staf Invoice']);
        $staff->assignRole('Receptionist');
        $foreignStaff = User::factory()->forClinic($foreignClinic)->create(['name' => 'Staf Asing']);
        $foreignStaff->assignRole('Receptionist');

        $draft = $this->billForClinic($clinic, 'Siti Pencarian', 'INV-DRAFT-001', null);
        $paid = $this->billForClinic($clinic, 'Budi Lunas', 'INV-LUNAS-001', 100000);
        $foreign = $this->billForClinic($foreignClinic, 'Pasien Asing', 'INV-ASING-001', null);

        return [$clinic, $staff, $draft, $paid, $foreign, $foreignStaff];
    }

    private function billForClinic(Clinic $clinic, string $patientName, string $billNumber, ?int $paidMinor): PatientBill
    {
        $patient = Patient::factory()->for($clinic)->create(['name' => $patientName]);

        $doctorUser = User::factory()->forClinic($clinic)->create(['name' => 'Dokter Invoice']);
        $doctorUser->assignRole('Doctor');
        $doctor = Doctor::factory()->for($clinic)->for($doctorUser)->create(['specialization' => 'Dokter Umum']);
        $serviceName = 'Konsultasi Invoice '.$billNumber;
        $service = Service::factory()->for($clinic)->create(['name' => $serviceName, 'price' => 1000]);
        $doctor->services()->attach($service);
        $schedule = DoctorSchedule::factory()->for($doctor)->create(['day_of_week' => now()->dayOfWeek]);

        $appointment = Appointment::factory()
            ->for($clinic)
            ->for($doctor)
            ->for($patient)
            ->for($service)
            ->create([
                'doctor_schedule_id' => $schedule->id,
                'appointment_date' => now()->toDateString(),
                'service_name' => $serviceName,
                'service_price' => 1000,
            ]);

        $visit = Visit::factory()
            ->for($clinic)
            ->for($appointment)
            ->for($patient)
            ->for($doctor)
            ->for($service)
            ->create([
                'started_by_user_id' => $doctorUser->id,
                'status' => VisitStatus::Completed,
                'service_name' => $serviceName,
                'service_price' => 1000,
                'total_amount' => 1000,
                'started_at' => now()->subHour(),
                'completed_at' => now(),
            ]);

        $bill = PatientBill::create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'root_appointment_id' => $appointment->id,
            'bill_number' => $billNumber,
            'service_name' => $serviceName,
            'original_basis_minor' => 100000,
            'finalized_at' => $paidMinor === null ? null : now(),
        ]);
        $bill->appointments()->syncWithoutDetaching([$appointment->id]);

        if ($paidMinor !== null) {
            PatientBillEntry::create([
                'clinic_id' => $clinic->id,
                'patient_bill_id' => $bill->id,
                'actor_user_id' => $doctorUser->id,
                'kind' => 'BILL_FINALIZED',
                'billed_delta_minor' => 100000,
                'paid_delta_minor' => 0,
                'writeoff_delta_minor' => 0,
                'cash_delta_minor' => 0,
                'details' => ['fixture' => 'Finalized invoice'],
                'occurred_at' => now(),
                'request_id' => (string) Str::uuid(),
                'request_fingerprint' => hash('sha256', $billNumber.'-billed'),
            ]);
            PatientBillEntry::create([
                'clinic_id' => $clinic->id,
                'patient_bill_id' => $bill->id,
                'actor_user_id' => $doctorUser->id,
                'kind' => 'CASH_RECEIVED',
                'billed_delta_minor' => 0,
                'paid_delta_minor' => $paidMinor,
                'writeoff_delta_minor' => 0,
                'cash_delta_minor' => $paidMinor,
                'details' => ['fixture' => 'Paid invoice'],
                'occurred_at' => now(),
                'request_id' => (string) Str::uuid(),
                'request_fingerprint' => hash('sha256', $billNumber.'-paid'),
            ]);
        }

        return $bill;
    }
}
