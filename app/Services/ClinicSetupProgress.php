<?php

namespace App\Services;

use App\Models\Clinic;
use App\Models\ClinicBranch;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use App\Models\Service;

class ClinicSetupProgress
{
    /**
     * Setup steps after the clinic and plan exist, in data-dependency order (step 4-7 of the onboarding wizard).
     *
     * @return list<array{key: string, label: string, description: string, done: bool, route: string, create_route: string, create_label: string}>
     */
    public function steps(Clinic $clinic): array
    {
        return [
            [
                'key' => 'branches', 'label' => 'Cabang praktik',
                'description' => 'Cabang Utama sudah dibuat dari profil klinik. Periksa alamatnya atau tambah lokasi lain.',
                'done' => ClinicBranch::query()->where('clinic_id', $clinic->id)->where('is_active', true)->exists(),
                'route' => 'admin.branches.index', 'create_route' => 'admin.branches.create', 'create_label' => 'Tambah cabang',
            ],
            [
                'key' => 'services', 'label' => 'Daftar layanan',
                'description' => 'Tentukan layanan, tarif, dan durasi yang bisa dipilih pasien.',
                'done' => Service::query()->where('clinic_id', $clinic->id)->where('is_active', true)->exists(),
                'route' => 'admin.services.index', 'create_route' => 'admin.services.create', 'create_label' => 'Tambah layanan',
            ],
            [
                'key' => 'doctors', 'label' => 'Akun dokter',
                'description' => 'Buat akun dokter dan hubungkan dengan layanan yang ditangani.',
                'done' => Doctor::query()->where('clinic_id', $clinic->id)->where('is_active', true)->exists(),
                'route' => 'admin.staff.index', 'create_route' => 'admin.staff.create', 'create_label' => 'Tambah dokter',
            ],
            [
                'key' => 'schedules', 'label' => 'Jadwal praktik',
                'description' => 'Atur hari, jam, kuota, dan cabang tempat dokter praktik.',
                'done' => DoctorSchedule::query()
                    ->whereHas('doctor', fn ($query) => $query->where('clinic_id', $clinic->id))
                    ->where('is_active', true)
                    ->exists(),
                'route' => 'admin.doctor-schedules.index', 'create_route' => 'admin.doctor-schedules.create', 'create_label' => 'Buat jadwal',
            ],
        ];
    }
}
