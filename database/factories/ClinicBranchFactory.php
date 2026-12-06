<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\ClinicBranch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClinicBranch>
 */
class ClinicBranchFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'name' => 'Cabang '.fake()->unique()->city(),
            'address' => fake()->address(),
            'phone' => fake()->numerify('08##########'),
            'is_active' => true,
        ];
    }
}
