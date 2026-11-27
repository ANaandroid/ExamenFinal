<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Veterinarian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Veterinarian>
 */
class VeterinarianFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'license_number' => 'CMVP-'.fake()->numerify('#####'),
            'specialty' => 'Medicina general',
            'color' => '#4f46e5',
            'active' => true,
        ];
    }

    /** Horario de lunes a sábado de 09:00 a 18:00. */
    public function withFullSchedule(): static
    {
        return $this->afterCreating(function (Veterinarian $vet) {
            foreach (range(1, 6) as $day) {
                $vet->schedules()->create(['day_of_week' => $day, 'start_time' => '09:00', 'end_time' => '18:00']);
            }
        });
    }
}
