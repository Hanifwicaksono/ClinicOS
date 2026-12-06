<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\PatientBill;
use App\Models\User;
use App\Models\Visit;
use App\Services\PatientBillingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoBillingSeeder extends Seeder
{
    /**
     * Seed one patient bill per cashier state through PatientBillingService, so statuses and amounts match the real flow.
     */
    public function run(PatientBillingService $billing): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $clinic = Clinic::query()->where('slug', 'klinik-sehat-sentosa')->first();
        $receptionist = User::query()->where('email', 'receptionist@clinicos.test')->first();
        $admin = User::query()->where('email', 'admin@clinicos.test')->first();

        if ($clinic === null || $receptionist === null || $admin === null) {
            return;
        }

        /** @var array<string, callable(PatientBill): void> $scenarios Booking code => what happened at the cashier. */
        $scenarios = [
            // Patient demo account: part paid in cash, the rest sent by transfer and still unchecked.
            'KLI-RM-001' => function (PatientBill $bill) use ($billing, $receptionist): void {
                $billing->recordTransaction($bill, $receptionist, $this->payment('25000', 'CASH'));
                $billing->recordTransaction($bill, $receptionist, $this->payment('50000', 'TRANSFER'));
            },
            'KLI-RM-002' => fn (PatientBill $bill) => null,
            'KLI-RM-003' => fn (PatientBill $bill) => $billing->recordTransaction($bill, $receptionist, $this->payment('45000', 'CASH')),
            'KLI-RM-004' => fn (PatientBill $bill) => $billing->recordTransaction($bill, $receptionist, $this->payment('90000', 'QRIS')),
            'KLI-RM-005' => function (PatientBill $bill) use ($billing, $receptionist): void {
                $transfer = $billing->recordTransaction($bill, $receptionist, $this->payment('100000', 'TRANSFER'));
                $billing->verifyTransaction($transfer, $receptionist, 'fail', ['reason' => 'Dana transfer tidak ditemukan di mutasi rekening klinik.']);
            },
            'KLI-RM-006' => function (PatientBill $bill) use ($billing, $receptionist, $admin): void {
                $billing->recordTransaction($bill, $receptionist, $this->payment('50000', 'CASH'));
                $writeOff = $billing->submitRequest($bill, $receptionist, [
                    'request_id' => (string) Str::uuid(), 'kind' => 'WRITE_OFF', 'amount' => '25000',
                    'reason' => 'Pasien lansia tidak mampu melunasi sisa; disetujui pemilik klinik.',
                ]);
                $billing->decideRequest($writeOff, $admin, 'approve', []);
            },
        ];

        $visits = Visit::query()->where('clinic_id', $clinic->id)->with(['appointment', 'medicalRecord'])
            ->whereHas('appointment', fn ($query) => $query->whereIn('booking_code', array_keys($scenarios)))->get();

        foreach ($visits as $visit) {
            $billing->visitCompleted($visit, $receptionist);
            $bill = $billing->forAppointment($visit->appointment);

            if ($bill->transactions()->doesntExist() && $bill->requests()->doesntExist()) {
                $scenarios[$visit->appointment->booking_code]($bill);
            }
        }

        // An upcoming booking has a bill that stays a draft until the doctor validates the service.
        $upcoming = Appointment::query()->where('clinic_id', $clinic->id)->where('idempotency_key', 'like', '40000000-%')->orderBy('idempotency_key')->first();

        if ($upcoming !== null) {
            $billing->forAppointment($upcoming);
        }
    }

    /** @return array{request_id: string, kind: string, amount: string, method: string, funds_received_confirmed: bool} */
    private function payment(string $amount, string $method): array
    {
        return ['request_id' => (string) Str::uuid(), 'kind' => 'PAYMENT', 'amount' => $amount, 'method' => $method, 'funds_received_confirmed' => true];
    }
}
