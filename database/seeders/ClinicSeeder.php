<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\ClinicBranch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class ClinicSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $clinic = Clinic::query()->updateOrCreate(
            ['slug' => 'klinik-sehat-sentosa'],
            [
                'name' => 'Klinik Sehat Sentosa',
                'address' => 'Jl. Merdeka No. 10, Jakarta',
                'phone' => '021-555-0123',
                'email' => 'halo@kliniksehat.test',
                'description' => 'Klinik keluarga dengan layanan kesehatan yang mudah diakses.',
                'is_active' => true,
            ],
        );

        User::query()
            ->whereIn('email', [
                'admin@clinicos.test',
                'doctor@clinicos.test',
                'receptionist@clinicos.test',
                'pediatrician@clinicos.test',
                'receptionist.dago@clinicos.test',
            ])
            ->update(['clinic_id' => $clinic->id]);

        $clinic->update([
            'owner_user_id' => User::query()->where('email', 'admin@clinicos.test')->value('id'),
        ]);

        $branches = $this->seedBranches($clinic);
        $assignments = [
            'doctor@clinicos.test' => ['cabang-utama'],
            'pediatrician@clinicos.test' => ['dago'],
            'receptionist@clinicos.test' => ['cabang-utama', 'dago'],
            'receptionist.dago@clinicos.test' => ['dago'],
        ];

        foreach ($assignments as $email => $slugs) {
            User::query()->where('email', $email)->first()?->branches()->sync($branches->whereIn('slug', $slugs)->modelKeys());
        }
    }

    /**
     * Main branch on the clinic address, a second branch with its own opening hours, and one inactive branch still being prepared.
     *
     * @return Collection<string, ClinicBranch>
     */
    private function seedBranches(Clinic $clinic): Collection
    {
        foreach ([
            'cabang-utama' => ['name' => 'Cabang Utama', 'address' => $clinic->address, 'phone' => $clinic->phone, 'opening_time' => null, 'closing_time' => null, 'is_active' => true],
            'dago' => ['name' => 'Cabang Dago', 'address' => 'Jl. Ir. H. Juanda No. 88, Dago, Kota Bandung', 'phone' => '022-555-0188', 'opening_time' => '07:00', 'closing_time' => '21:00', 'is_active' => true],
            'cimahi' => ['name' => 'Cabang Cimahi', 'address' => 'Jl. Amir Machmud No. 21, Kota Cimahi', 'phone' => '022-555-0199', 'opening_time' => '08:00', 'closing_time' => '16:00', 'is_active' => false],
        ] as $slug => $attributes) {
            ClinicBranch::query()->updateOrCreate(['clinic_id' => $clinic->id, 'slug' => $slug], $attributes);
        }

        return $clinic->branches()->get()->keyBy('slug');
    }
}
