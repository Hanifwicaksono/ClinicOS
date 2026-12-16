<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\DoctorSchedule;
use App\Models\MedicalRecord;
use App\Models\PatientAllergy;
use App\Models\PatientBill;
use App\Models\Queue;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use App\PaymentStatus;
use App\QueueStatus;
use App\Services\PatientBillingService;
use App\SubscriptionStatus;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_builds_a_complete_idempotent_and_tenant_consistent_workspace(): void
    {
        $this->runDemoSeeder();

        foreach (QueueStatus::cases() as $status) {
            $this->assertDatabaseHas('queues', ['status' => $status->value]);
        }

        foreach (PaymentStatus::cases() as $status) {
            $this->assertDatabaseHas('payments', ['status' => $status->value]);
        }

        foreach (SubscriptionStatus::cases() as $status) {
            $this->assertDatabaseHas('subscriptions', ['status' => $status->value]);
        }

        $clinic = Clinic::query()->where('slug', 'klinik-sehat-sentosa')->firstOrFail();
        $dago = $clinic->branches()->where('slug', 'dago')->firstOrFail();
        $this->assertEquals(['cabang-utama' => true, 'dago' => true, 'cimahi' => false], $clinic->branches()->pluck('is_active', 'slug')->map(fn ($active): bool => (bool) $active)->all());
        $this->assertSame([$dago->id], User::query()->where('email', 'receptionist.dago@clinicos.test')->firstOrFail()->branches()->pluck('clinic_branches.id')->all());
        $this->assertSame(2, User::query()->where('email', 'dentist@clinicos.test')->firstOrFail()->branches()->count());
        $this->assertSame(7, Queue::query()->whereDate('queue_date', today('Asia/Jakarta'))->whereHas('schedule', fn ($query) => $query->whereKey($dago->doctorSchedules()->pluck('id')))->where('display_number', 'like', '%-D%')->count());
        $this->assertSame(5, Visit::query()->where('status', 'COMPLETED')->whereHas('appointment', fn ($query) => $query->where('booking_code', 'like', 'DEMO-DGO-H%'))->count());
        $this->assertSame(6, Appointment::query()->where('idempotency_key', 'like', '40000000-%')->count());
        $this->assertSame(['Imunisasi Anak', 'Konsultasi Anak'], Service::query()->whereHas('branches', fn ($query) => $query->whereKey($dago->id))->orderBy('name')->pluck('name')->all());
        $this->assertSame(0, DoctorSchedule::query()->whereNull('clinic_branch_id')->count());
        $this->assertSame(0, User::query()->role(['Doctor', 'Receptionist'])->whereNotNull('clinic_id')->whereDoesntHave('branches')->count());

        $billing = app(PatientBillingService::class);
        $bills = PatientBill::query()->where('clinic_id', $clinic->id)->get();
        $this->assertEqualsCanonicalizing(
            ['DRAFT', 'UNPAID', 'UNPAID', 'UNPAID', 'PARTIALLY_PAID', 'PAID', 'SETTLED'],
            $bills->map(fn (PatientBill $bill): string => $billing->balances($bill)['status'])->all(),
        );
        foreach (['PENDING_VERIFICATION', 'VERIFIED', 'FAILED'] as $transactionStatus) {
            $this->assertDatabaseHas('patient_transactions', ['clinic_id' => $clinic->id, 'status' => $transactionStatus]);
        }
        $this->assertTrue($bills->contains(fn (PatientBill $bill): bool => $bill->patient->user?->email === 'patient@clinicos.test'));

        $dentist = User::query()->where('email', 'dentist@clinicos.test')->firstOrFail();
        $this->assertTrue($dentist->hasRole('Doctor'));
        $this->assertTrue(Hash::check('password', $dentist->password));
        $this->assertNotNull(MedicalRecord::query()->whereNotNull('odontogram')->first());
        $this->assertTrue(PatientAllergy::query()->where('severity', 'CRITICAL')->exists());

        foreach ($this->requiredTables() as $table) {
            $this->assertGreaterThan(0, DB::table($table)->count(), "Tabel {$table} harus memiliki fixture demo.");
        }

        $this->assertSame(0, DB::table('appointments as appointments')
            ->join('patients', 'patients.id', '=', 'appointments.patient_id')
            ->whereColumn('appointments.clinic_id', '<>', 'patients.clinic_id')
            ->count());
        $this->assertSame(0, DB::table('appointments as appointments')
            ->join('doctors', 'doctors.id', '=', 'appointments.doctor_id')
            ->whereColumn('appointments.clinic_id', '<>', 'doctors.clinic_id')
            ->count());
        $this->assertSame(0, DB::table('visits as visits')
            ->join('patients', 'patients.id', '=', 'visits.patient_id')
            ->whereColumn('visits.clinic_id', '<>', 'patients.clinic_id')
            ->count());
        $this->assertSame(0, DB::table('visits as visits')
            ->join('doctors', 'doctors.id', '=', 'visits.doctor_id')
            ->whereColumn('visits.clinic_id', '<>', 'doctors.clinic_id')
            ->count());

        $counts = collect($this->requiredTables())
            ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()]);

        $this->runDemoSeeder();

        $counts->each(function (int $count, string $table): void {
            $this->assertSame($count, DB::table($table)->count(), "Seeder tidak idempotent untuk tabel {$table}.");
        });
    }

    private function runDemoSeeder(): void
    {
        $originalEnvironment = $this->app->environment();
        $this->app->detectEnvironment(fn (): string => 'local');

        try {
            $this->seed(DemoSeeder::class);
        } finally {
            $this->app->detectEnvironment(fn (): string => $originalEnvironment);
        }
    }

    /** @return list<string> */
    private function requiredTables(): array
    {
        return [
            'users',
            'clinics',
            'clinic_settings',
            'doctors',
            'doctor_schedules',
            'services',
            'patients',
            'appointments',
            'queues',
            'visits',
            'medical_records',
            'vital_signs',
            'diagnoses',
            'treatments',
            'prescriptions',
            'prescription_items',
            'patient_allergies',
            'medical_record_revisions',
            'subscriptions',
            'subscription_periods',
            'payments',
            'payment_events',
            'subscription_reminders',
            'notifications',
            'audit_logs',
            'patient_bills',
            'patient_transactions',
            'patient_billing_documents',
        ];
    }
}
