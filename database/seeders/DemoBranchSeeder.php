<?php

namespace Database\Seeders;

use App\AppointmentStatus;
use App\MedicalRecordStatus;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Queue;
use App\Models\Service;
use App\Models\User;
use App\Models\Visit;
use App\QueueStatus;
use App\Services\BookingService;
use App\VisitStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DemoBranchSeeder extends Seeder
{
    /**
     * Seed Cabang Dago's pediatric day, its recent visit history, and upcoming bookings across branches.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $clinic = Clinic::query()->where('slug', 'klinik-sehat-sentosa')->with('settings')->first();
        $doctors = Doctor::query()->where('clinic_id', $clinic?->id)->with(['user', 'schedules', 'services'])->get()
            ->keyBy(fn (Doctor $doctor): string => $doctor->user->email);
        $receptionist = User::query()->where('email', 'receptionist.dago@clinicos.test')->first();

        if ($clinic === null || $receptionist === null || ! $doctors->has('pediatrician@clinicos.test')) {
            return;
        }

        $patients = Patient::query()->where('clinic_id', $clinic->id)->get()->keyBy('name');
        $today = CarbonImmutable::now($clinic->settings?->timezone ?? 'Asia/Jakarta')->startOfDay();
        $pediatrician = $doctors->get('pediatrician@clinicos.test');

        $this->seedPastVisits($clinic, $pediatrician, $receptionist, $patients, $today);
        $this->seedTodayQueue($clinic, $pediatrician, $receptionist, $patients, $today);
        $this->seedUpcomingBookings($clinic, $doctors, $patients, $today);
    }

    /** @param Collection<string, Patient> $patients */
    private function seedPastVisits(Clinic $clinic, Doctor $doctor, User $receptionist, Collection $patients, CarbonImmutable $today): void
    {
        foreach ([
            ['Kirana Ayu', 3, 'Konsultasi Anak', 'Batuk pilek sejak tiga hari.', 'J06.9', 'Infeksi saluran napas atas akut', 'Paracetamol sirup bila demam, cukup cairan, kontrol bila sesak.'],
            ['Raffa Aditya', 6, 'Imunisasi Anak', 'Jadwal imunisasi lanjutan.', 'Z23.8', 'Imunisasi lanjutan', 'Imunisasi diberikan, observasi 30 menit tanpa reaksi.'],
            ['Alya Zahra', 9, 'Konsultasi Anak', 'Diare dua hari tanpa darah.', 'A09', 'Gastroenteritis akut', 'Oralit dan zinc, lanjutkan makan, kontrol bila tanda dehidrasi.'],
            ['Bima Saputra', 13, 'Imunisasi Anak', 'Jadwal imunisasi campak-rubela.', 'Z24.4', 'Imunisasi campak-rubela', 'Imunisasi diberikan, edukasi demam ringan pascaimunisasi.'],
            ['Keisha Amanda', 17, 'Konsultasi Anak', 'Gatal dan ruam di lipatan siku.', 'L20.9', 'Dermatitis atopik', 'Pelembap rutin, hindari sabun pewangi, kontrol dua minggu.'],
        ] as $index => [$patientName, $daysAgo, $serviceName, $complaint, $code, $diagnosis, $plan]) {
            $patient = $patients->get($patientName);
            $service = $doctor->services->firstWhere('name', $serviceName);
            $date = $today->subDays($daysAgo);
            $schedule = $doctor->schedules->firstWhere('day_of_week', $date->dayOfWeek);

            if ($patient === null || $service === null || $schedule === null) {
                continue;
            }

            DB::transaction(function () use ($clinic, $doctor, $receptionist, $patient, $service, $schedule, $date, $index, $complaint, $code, $diagnosis, $plan): void {
                $startedAt = $date->setTime(9, 0)->addMinutes($index * 20);
                $completedAt = $startedAt->addMinutes(20);
                $appointment = $this->appointment($clinic, $doctor, $receptionist, $patient, $service, $schedule->id, $date, "20000000-0000-4000-8000-0000000000{$index}1", sprintf('DEMO-DGO-H%02d', $index + 1), AppointmentStatus::Completed);
                Queue::query()->updateOrCreate(['appointment_id' => $appointment->id], [
                    ...$this->queueScope($clinic, $doctor, $schedule->id, $date, $index + 1),
                    'status' => QueueStatus::Completed,
                    'checked_in_at' => $startedAt->subMinutes(15),
                    'called_at' => $startedAt,
                    'completed_at' => $completedAt,
                ]);
                $visit = Visit::query()->updateOrCreate(['appointment_id' => $appointment->id], [
                    'clinic_id' => $clinic->id,
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor->id,
                    'service_id' => $service->id,
                    'started_by_user_id' => $doctor->user_id,
                    'completed_by_user_id' => $doctor->user_id,
                    'status' => VisitStatus::Completed,
                    'service_name' => $service->name,
                    'service_price' => $service->price,
                    'total_amount' => $service->price,
                    'started_at' => $startedAt,
                    'completed_at' => $completedAt,
                ]);
                $record = MedicalRecord::query()->updateOrCreate(['visit_id' => $visit->id], [
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor->id,
                    'created_by_user_id' => $doctor->user_id,
                    'status' => MedicalRecordStatus::Final,
                    'chief_complaint' => $complaint,
                    'subjective' => $complaint.' Didampingi orang tua.',
                    'objective' => 'Anak aktif, tanda vital dalam batas normal untuk usia.',
                    'assessment' => $diagnosis.'.',
                    'plan' => $plan,
                    'physical_examination' => 'Keadaan umum baik, hidrasi cukup.',
                    'doctor_notes' => 'Riwayat kunjungan Cabang Dago untuk demo laporan per cabang.',
                    'finalized_at' => $completedAt,
                ]);
                $record->diagnoses()->updateOrCreate(['sort_order' => 0], ['code' => $code, 'name' => $diagnosis, 'notes' => null, 'is_primary' => true]);
            });
        }
    }

    /** @param Collection<string, Patient> $patients */
    private function seedTodayQueue(Clinic $clinic, Doctor $doctor, User $receptionist, Collection $patients, CarbonImmutable $today): void
    {
        $schedule = $doctor->schedules->firstWhere('day_of_week', $today->dayOfWeek);
        $service = $doctor->services->firstWhere('name', 'Konsultasi Anak');

        if ($schedule === null || $service === null) {
            return;
        }

        foreach ([
            ['Daffa Ramadhan', QueueStatus::Booked],
            ['Naura Salsabila', QueueStatus::Waiting],
            ['Gilang Permana', QueueStatus::Waiting],
            ['Kirana Ayu', QueueStatus::Called],
            ['Raffa Aditya', QueueStatus::Skipped],
            ['Alya Zahra', QueueStatus::NoShow],
            ['Bima Saputra', QueueStatus::Cancelled],
        ] as $index => [$patientName, $status]) {
            $patient = $patients->get($patientName);

            if ($patient === null) {
                continue;
            }

            $eventTime = $today->setTime(8, 30)->addMinutes($index * 20);
            $appointmentStatus = match ($status) {
                QueueStatus::NoShow => AppointmentStatus::NoShow,
                QueueStatus::Cancelled => AppointmentStatus::Cancelled,
                default => AppointmentStatus::Booked,
            };

            DB::transaction(function () use ($clinic, $doctor, $receptionist, $patient, $service, $schedule, $today, $index, $status, $appointmentStatus, $eventTime): void {
                $appointment = $this->appointment($clinic, $doctor, $receptionist, $patient, $service, $schedule->id, $today, "30000000-0000-4000-8000-0000000000{$index}1", sprintf('DEMO-DGO-Q%02d', $index + 1), $appointmentStatus);
                if ($status === QueueStatus::Cancelled) {
                    $appointment->update(['cancelled_at' => $eventTime, 'cancel_reason' => 'Orang tua menjadwalkan ulang ke minggu depan.']);
                }
                Queue::query()->updateOrCreate(['appointment_id' => $appointment->id], [
                    ...$this->queueScope($clinic, $doctor, $schedule->id, $today, $index + 1),
                    'status' => $status,
                    'checked_in_at' => in_array($status, [QueueStatus::Waiting, QueueStatus::Called, QueueStatus::Skipped, QueueStatus::NoShow], true) ? $eventTime->subMinutes(10) : null,
                    'called_at' => in_array($status, [QueueStatus::Called, QueueStatus::Skipped, QueueStatus::NoShow], true) ? $eventTime : null,
                    'skipped_at' => $status === QueueStatus::Skipped ? $eventTime->addMinutes(5) : null,
                    'no_show_at' => $status === QueueStatus::NoShow ? $eventTime->addMinutes(10) : null,
                    'cancelled_at' => $status === QueueStatus::Cancelled ? $eventTime : null,
                ]);
            });
        }
    }

    /**
     * Upcoming bookings go through BookingService, so branch hours and per-branch services are enforced as in production.
     *
     * @param  Collection<string, Doctor>  $doctors
     * @param  Collection<string, Patient>  $patients
     */
    private function seedUpcomingBookings(Clinic $clinic, Collection $doctors, Collection $patients, CarbonImmutable $today): void
    {
        foreach ([
            ['Ratna Sari', 'doctor@clinicos.test', 'Pemeriksaan Kesehatan', 1, null],
            ['Agus Salim', 'doctor@clinicos.test', 'Cek Gula Darah', 2, null],
            ['Keisha Amanda', 'pediatrician@clinicos.test', 'Imunisasi Anak', 1, null],
            ['Naura Salsabila', 'pediatrician@clinicos.test', 'Konsultasi Anak', 3, null],
            ['Hendra Gunawan', 'dentist@clinicos.test', 'Pemeriksaan Gigi Umum', 2, null],
            ['Soedarto', 'dentist@clinicos.test', 'Scaling Gigi', 1, 'cabang-utama'],
        ] as $index => [$patientName, $email, $serviceName, $daysAhead, $branchSlug]) {
            $doctor = $doctors->get($email);
            $patient = $patients->get($patientName);
            $service = $doctor?->services->firstWhere('name', $serviceName);
            $date = $today->addDays($daysAhead);
            $schedule = $doctor?->schedules->firstWhere('day_of_week', $date->dayOfWeek);

            // Scaling is only offered at Cabang Utama, so move to the dentist's next day there.
            while ($branchSlug !== null && $schedule !== null && $schedule->branch?->slug !== $branchSlug) {
                $date = $date->addDay();
                $schedule = $doctor->schedules->firstWhere('day_of_week', $date->dayOfWeek);
            }

            if ($patient === null || $service === null || $schedule === null) {
                continue;
            }

            app(BookingService::class)->book($clinic, [
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'service_id' => $service->id,
                'doctor_schedule_id' => $schedule->id,
                'appointment_date' => $date->toDateString(),
                'idempotency_key' => "40000000-0000-4000-8000-0000000000{$index}1",
                'notes' => 'Booking demo mendatang di '.$schedule->branch?->name.'.',
            ], source: 'SEEDER');
        }
    }

    private function appointment(Clinic $clinic, Doctor $doctor, User $creator, Patient $patient, Service $service, int $scheduleId, CarbonImmutable $date, string $idempotencyKey, string $bookingCode, AppointmentStatus $status): Appointment
    {
        return Appointment::query()->updateOrCreate(['idempotency_key' => $idempotencyKey], [
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'service_id' => $service->id,
            'doctor_schedule_id' => $scheduleId,
            'created_by_user_id' => $creator->id,
            'appointment_date' => $date->toDateString(),
            'booking_code' => $bookingCode,
            'access_token_hash' => hash('sha256', 'clinicos-demo-'.$bookingCode),
            'status' => $status,
            'source' => 'SEEDER',
            'service_name' => $service->name,
            'service_price' => $service->price,
            'notes' => 'Data demo Cabang Dago.',
        ]);
    }

    /** @return array<string, mixed> */
    private function queueScope(Clinic $clinic, Doctor $doctor, int $scheduleId, CarbonImmutable $date, int $number): array
    {
        return [
            'clinic_id' => $clinic->id,
            'doctor_id' => $doctor->id,
            'doctor_schedule_id' => $scheduleId,
            'queue_date' => $date->toDateString(),
            'queue_number' => $number,
            'display_number' => sprintf('%s-D%02d', $clinic->settings?->queue_prefix ?? 'KS', $number),
        ];
    }
}
