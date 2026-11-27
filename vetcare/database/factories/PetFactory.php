<?php

namespace Database\Factories;

use App\Enums\PetSex;
use App\Enums\PetSpecies;
use App\Models\Client;
use App\Models\Pet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pet>
 */
class PetFactory extends Factory
{
    private const BREEDS = [
        'perro' => ['Mestizo', 'Labrador', 'Poodle', 'Shih Tzu', 'Pastor Alemán', 'Bulldog'],
        'gato' => ['Mestizo', 'Persa', 'Siamés', 'Angora'],
        'conejo' => ['Cabeza de león', 'Belier'],
        'ave' => ['Periquito', 'Canario', 'Loro'],
    ];

    private const NAMES = ['Toby', 'Luna', 'Max', 'Nala', 'Rocky', 'Kira', 'Simba', 'Coco', 'Lola', 'Bruno', 'Pelusa', 'Manchas'];

    public function definition(): array
    {
        $species = fake()->randomElement([PetSpecies::Dog, PetSpecies::Dog, PetSpecies::Cat, PetSpecies::Cat, PetSpecies::Rabbit, PetSpecies::Bird]);

        return [
            'client_id' => Client::factory(),
            'name' => fake()->randomElement(self::NAMES),
            'species' => $species,
            'breed' => fake()->randomElement(self::BREEDS[$species->value]),
            'sex' => fake()->randomElement(PetSex::cases()),
            'birth_date' => fake()->dateTimeBetween('-12 years', '-2 months'),
            'weight' => fake()->randomFloat(2, 0.5, 35),
            'color' => fake()->randomElement(['Negro', 'Blanco', 'Marrón', 'Atigrado', 'Gris', 'Bicolor']),
            'sterilized' => fake()->boolean(),
        ];
    }
}
