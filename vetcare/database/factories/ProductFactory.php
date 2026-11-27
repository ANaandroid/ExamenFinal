<?php

namespace Database\Factories;

use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Meloxicam 1 mg', 'Antirrábica', 'Séxtuple canina', 'Jeringa 3 ml', 'Collar antipulgas', 'Shampoo dermatológico', 'Amoxicilina 250 mg', 'Gasa estéril']).' '.fake()->unique()->numberBetween(1, 9999),
            'type' => ProductType::Medication,
            'unit' => 'unidad',
            'sale_price' => fake()->randomFloat(2, 5, 120),
            'min_stock' => 5,
        ];
    }

    public function type(ProductType $type): static
    {
        return $this->state(['type' => $type]);
    }
}
