<?php

namespace Database\Factories;

use App\Enums\VaccinationType;
use App\Models\Pet;
use App\Models\Vaccination;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vaccination>
 */
class VaccinationFactory extends Factory
{
    public function definition(): array
    {
        $appliedAt = today()->subMonths(fake()->numberBetween(1, 11));

        return [
            'pet_id' => Pet::factory(),
            'type' => VaccinationType::Vaccine,
            'name' => fake()->randomElement(['Séxtuple canina', 'Antirrábica', 'Triple felina']),
            'batch_number' => fake()->bothify('L-####'),
            'applied_at' => $appliedAt,
            'next_dose_at' => $appliedAt->copy()->addYear(),
        ];
    }
}
