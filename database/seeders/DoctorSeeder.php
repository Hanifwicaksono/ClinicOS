<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Seeder;

class DoctorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $clinic = Clinic::query()->where('slug', 'klinik-sehat-sentosa')->first();
        $user = User::query()->where('email', 'doctor@clinicos.test')->first();

        if ($clinic === null || $user === null) {
            return;
        }

        $doctor = Doctor::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'clinic_id' => $clinic->id,
                'specialization' => 'Dokter Umum',
                'license_number' => 'SIP-DEMO-001',
                'bio' => 'Dokter layanan primer untuk pasien dewasa dan keluarga.',
                'is_active' => true,
            ],
        );

        $doctor->services()->sync($clinic->services()->whereIn('name', ['Konsultasi Umum', 'Pemeriksaan Kesehatan', 'Cek Gula Darah', 'Perawatan Luka', 'Konsultasi Anak'])->pluck('id'));

        $pediatricianUser = User::query()->where('email', 'pediatrician@clinicos.test')->first();

        if ($pediatricianUser === null) {
            return;
        }

        $pediatrician = Doctor::query()->updateOrCreate(
            ['user_id' => $pediatricianUser->id],
            [
                'clinic_id' => $clinic->id,
                'specialization' => 'Dokter Spesialis Anak',
                'license_number' => 'SIP-DEMO-PED-001',
                'bio' => 'Dokter spesialis anak untuk tumbuh kembang, imunisasi, dan keluhan anak sehari-hari.',
                'is_active' => true,
            ],
        );
        $pediatrician->services()->sync($clinic->services()->whereIn('name', ['Konsultasi Umum', 'Konsultasi Anak', 'Imunisasi Anak'])->pluck('id'));
    }
}
