<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Pet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pet>
 */
class PetFactory extends Factory
{
    public function definition(): array
    {
        $species = fake()->randomElement(['perro', 'perro', 'gato', 'gato', 'conejo', 'ave']);

        $breeds = [
            'perro' => ['Mestizo', 'Labrador', 'Poodle', 'Shih Tzu', 'Pastor Alemán', 'Bulldog'],
            'gato' => ['Mestizo', 'Persa', 'Siamés', 'Angora'],
            'conejo' => ['Cabeza de león', 'Belier'],
            'ave' => ['Periquito', 'Canario', 'Loro'],
        ];

        return [
            'client_id' => Client::factory(),
            'name' => fake()->randomElement(['Toby', 'Luna', 'Max', 'Nala', 'Rocky', 'Kira', 'Simba', 'Coco', 'Lola', 'Bruno', 'Pelusa', 'Manchas']),
            'species' => $species,
            'breed' => fake()->randomElement($breeds[$species]),
            'sex' => fake()->randomElement(['macho', 'hembra']),
            'birth_date' => fake()->dateTimeBetween('-12 years', '-2 months'),
            'weight' => fake()->randomFloat(2, 0.5, 35),
            'color' => fake()->randomElement(['Negro', 'Blanco', 'Marrón', 'Atigrado', 'Gris', 'Bicolor']),
            'sterilized' => fake()->boolean(),
        ];
    }
}
