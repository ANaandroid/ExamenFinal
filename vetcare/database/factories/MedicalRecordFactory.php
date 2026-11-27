<?php

namespace Database\Factories;

use App\Models\MedicalRecord;
use App\Models\Pet;
use App\Models\Veterinarian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MedicalRecord>
 */
class MedicalRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'pet_id' => Pet::factory(),
            'veterinarian_id' => Veterinarian::factory(),
            'visit_date' => now()->subDays(fake()->numberBetween(1, 60)),
            'reason' => fake()->randomElement(['Control anual', 'Vómitos', 'Cojera', 'Revisión de piel']),
            'diagnosis' => fake()->sentence(),
            'treatment' => fake()->sentence(),
            'weight' => fake()->randomFloat(2, 2, 40),
            'temperature' => fake()->randomFloat(1, 37.5, 39.5),
        ];
    }
}
