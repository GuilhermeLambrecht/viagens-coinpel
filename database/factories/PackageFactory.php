<?php

namespace Database\Factories;

use App\Enums\PackageItem;
use App\Models\Package;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Pacote '.fake()->unique()->numberBetween(1, 9999),
            'trip_id' => Trip::factory(),
            'price' => fake()->randomFloat(2, 80, 900),
            'items' => [PackageItem::Lodging],
        ];
    }
}
