<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Consulta '.fake()->word(),
            'price' => fake()->randomFloat(2, 20, 300),
            'duration_minutes' => 30,
            'active' => true,
        ];
    }
}
