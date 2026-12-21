<?php

namespace Database\Seeders;

use App\Models\Clinic;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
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

        if ($clinic === null) {
            return;
        }

        $branchIds = $clinic->branches()->pluck('id', 'slug');

        // An empty branch list means the service is offered at every branch.
        foreach ([
            ['Konsultasi Umum', 75000, 30, []],
            ['Pemeriksaan Kesehatan', 125000, 45, []],
            ['Cek Gula Darah', 45000, 15, []],
            ['Perawatan Luka', 90000, 30, ['cabang-utama']],
            ['Konsultasi Anak', 100000, 30, ['dago']],
            ['Imunisasi Anak', 185000, 20, ['dago']],
        ] as [$name, $price, $duration, $branchSlugs]) {
            $service = $clinic->services()->updateOrCreate(
                ['name' => $name],
                [
                    'description' => 'Layanan '.$name.' di Klinik Sehat Sentosa.',
                    'price' => $price,
                    'duration_minutes' => $duration,
                    'is_active' => true,
                ],
            );
            $service->branches()->sync($branchIds->only($branchSlugs)->values());
        }
    }
}
