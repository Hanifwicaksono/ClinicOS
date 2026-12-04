<?php

namespace Tests\Feature\Concerns;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\EdgeNode;
use App\Models\Patient;
use App\Models\Service;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Support\Str;

/** Fixture mandiri untuk test Edge: klinik, resepsionis, dokter, dan antrean hari ini. */
trait BuildsEdgeQueueContext
{
    /** @return array{clinic: Clinic, receptionist: User, admin: User, queues: array} */
    protected function edgeQueueContext(int $queueCount = 1): array
    {
        $clinic = Clinic::factory()->create();
        $receptionist = User::factory()->forClinic($clinic)->create(['name' => 'Resepsionis Edge']);
        $receptionist->assignRole('Receptionist');
        $admin = User::factory()->forClinic($clinic)->create(['name' => 'Admin Klinik']);
        $admin->assignRole('Clinic Admin');
        $doctorUser = User::factory()->forClinic($clinic)->create(['name' => 'dr. Edge']);
        $doctorUser->assignRole('Doctor');
        $doctor = Doctor::factory()->for($clinic)->for($doctorUser)->create();
        $service = Service::factory()->for($clinic)->create();
        $doctor->services()->attach($service);
        $date = now('Asia/Jakarta')->startOfDay();
        $schedule = DoctorSchedule::factory()->for($doctor)->create([
            'day_of_week' => $date->dayOfWeek,
            'start_time' => '00:00',
            'end_time' => '23:59',
            'quota' => max(10, $queueCount),
        ]);
        $queues = [];

        foreach (range(1, $queueCount) as $index) {
            $patient = Patient::factory()->for($clinic)->create(['name' => "Pasien Edge {$index}"]);
            $result = app(BookingService::class)->book($clinic, [
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'service_id' => $service->id,
                'doctor_schedule_id' => $schedule->id,
                'appointment_date' => $date->toDateString(),
                'idempotency_key' => Str::uuid()->toString(),
            ], $receptionist, 'RECEPTIONIST');
            $queues[] = $result['appointment']->queue;
        }

        return compact('clinic', 'receptionist', 'admin', 'queues');
    }

    protected function enableEdgeMode(string $secret = 'rahasia-edge-test'): void
    {
        config([
            'edge.enabled' => true,
            'edge.node_key' => 'edge_test_node',
            'edge.node_secret' => $secret,
            'edge.cloud_url' => 'https://cloud.clinicos.test',
            'edge.node_name' => 'PC Resepsionis',
        ]);
    }

    protected function registerEdgeNode(Clinic $clinic, string $secret = 'rahasia-edge-test', string $key = 'edge_test_node'): EdgeNode
    {
        return EdgeNode::query()->create([
            'clinic_id' => $clinic->id,
            'name' => 'PC Resepsionis',
            'node_key' => $key,
            'secret' => $secret,
        ]);
    }
}
