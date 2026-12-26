<?php

namespace Database\Factories;

use App\Enums\CostType;
use App\Models\Trip;
use App\Models\TripCost;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TripCost>
 */
class TripCostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'trip_id' => Trip::factory(),
            'type' => CostType::Fuel,
            'amount' => fake()->randomFloat(2, 20, 900),
            'creator_id' => User::factory(),
        ];
    }
}
