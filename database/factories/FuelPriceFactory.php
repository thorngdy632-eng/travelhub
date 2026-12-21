<?php

namespace Database\Factories;

use App\Enums\FuelType;
use App\Models\FuelPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FuelPrice>
 */
class FuelPriceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'province' => fake()->randomElement(config('travel.provinces')),
            'fuel_type' => fake()->randomElement(FuelType::cases()),
            'price' => fake()->numberBetween(3000, 5500),
            'record_date' => fake()->dateTimeBetween('-30 days')->format('Y-m-d'),
        ];
    }
}
