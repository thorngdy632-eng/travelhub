<?php
namespace Database\Factories;

use App\Enums\FuelType;
use App\Models\Province;
use Illuminate\Database\Eloquent\Factories\Factory;

class FuelPriceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'province_id' => fn () => Province::inRandomOrder()->value('id'),
            'fuel_type' => fake()->randomElement(FuelType::cases()),
            'price' => fake()->numberBetween(3000, 5500),
            'price_date' => fake()->dateTimeBetween('-30 days')->format('Y-m-d'),
        ];
    }
}
