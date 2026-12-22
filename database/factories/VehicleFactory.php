<?php

namespace Database\Factories;

use App\Enums\SeatType;
use App\Enums\VehicleType;
use App\Models\Vehicle;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'prefix' => fake()->unique()->numberBetween(1, 9999),
            'name' => 'Ônibus '.fake()->numberBetween(100, 999),
            'plate' => fake()->unique()->regexify('[A-Z]{3}[0-9]{4}'),
            'model' => fake()->randomElement(['Marcopolo', 'Comil', 'Busscar']),
            'chassis' => fake()->randomElement(['Scania', 'Volvo', 'Mercedes-Benz']),
            'capacity' => fake()->numberBetween(15, 60),
            'type' => fake()->randomElement(VehicleType::cases()),
            'seat_type' => fake()->randomElement(SeatType::cases()),
            'year' => fake()->numberBetween(2000, 2026),
            'amenities' => [],
        ];
    }
}
